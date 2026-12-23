import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import { judgeTake } from '../resources/js/quranlab-engine.js';
import { extractSiteFindings, groupFindingsByWord } from '../resources/js/quranlab-findings.js';

const vectors = JSON.parse(readFileSync(new URL('./fixtures/quranlab-engine-v4.1.5.json', import.meta.url), 'utf8'));
const calibrationSource = JSON.parse(vectors.calibration);
const casesById = new Map(vectors.cases.map((entry) => [entry.id, entry]));

const SITE_OPT_IN = [
    'vowel_sub',
    'vowel_del',
    'vowel_ins',
    'short_to_long',
    'long_to_short',
    'cons_sub',
    'cons_del',
];

function decodeHead(head) {
    const bytes = Buffer.from(head.float32le_base64, 'base64');
    const view = new DataView(bytes.buffer, bytes.byteOffset, bytes.byteLength);
    const values = new Float32Array(bytes.byteLength / Float32Array.BYTES_PER_ELEMENT);
    for (let index = 0; index < values.length; index++) {
        values[index] = view.getFloat32(index * Float32Array.BYTES_PER_ELEMENT, true);
    }
    return { frames: head.frames, classes: head.classes, values };
}

function judgeVector(caseId) {
    const vectorCase = casesById.get(caseId);
    assert.ok(vectorCase, `fixture case exists: ${caseId}`);
    const sourceCase = vectorCase.heads ? vectorCase : casesById.get(vectorCase.heads_from);
    assert.ok(sourceCase?.heads, `heads exist for ${caseId}`);

    const decodedHeads = new Map(
        Object.entries(sourceCase.heads).map(([name, head]) => [name, decodeHead(head)]),
    );
    const calibration = JSON.parse(JSON.stringify(calibrationSource));
    calibration.sha256 = vectors.model.calibration_sha256;

    return judgeTake({
        heads: decodedHeads,
        calibration,
        contextName: vectorCase.context,
        input: vectorCase.input,
        tokens: { name: (id) => String(id) },
        set: 'strict',
        optIn: SITE_OPT_IN,
    });
}

test('correct recitation produces no site findings when site classes are opted in', () => {
    const result = judgeVector('c16_l128/Husary_112001');
    const findings = extractSiteFindings(result, {
        set: 'strict',
        expectedText: 'قُلْ هُوَ ٱللَّهُ أَحَدٌ',
        displayWords: ['قُلْ', 'هُوَ', 'ٱللَّهُ', 'أَحَدٌ'],
    });
    assert.deepEqual(findings, []);
});

test('vowel substitution (31 -> 32, a -> i) is reported as one word-level finding', () => {
    const result = judgeVector('c16_l128/Husary_112001/unit6:31>32');
    const findings = extractSiteFindings(result, {
        set: 'strict',
        expectedText: 'قُلْ هُوَ ٱللَّهُ أَحَدٌ',
        displayWords: ['قُلْ', 'هُوَ', 'ٱللَّهُ', 'أَحَدٌ'],
    });

    assert.equal(findings.length, 1);
    const finding = findings[0];
    assert.equal(finding.type, 'vowel_sub');
    assert.equal(finding.label, 'Possible vowel difference');
    assert.equal(finding.wordIndex, 1);
    assert.equal(finding.wordText, 'هُوَ');
    assert.equal(finding.expectedToken, 32);
    assert.equal(finding.heardToken, 31);
    assert.equal(finding.expectedVowel, 'i');
    assert.equal(finding.heardVowel, 'a');
    assert.match(finding.message, /short kasra \(i\)/);
    assert.match(finding.message, /short fatha \(a\)/);
});

test('the V4.1.5 vsub2 vector reports a short-vowel substitution (u -> i)', () => {
    const result = judgeVector('c16_l128/Husary_112001_vsub2');
    const findings = extractSiteFindings(result, {
        set: 'strict',
        expectedText: 'قُلْ هُوَ ٱللَّهُ أَحَدٌ',
        displayWords: ['قُلْ', 'هُوَ', 'ٱللَّهُ', 'أَحَدٌ'],
    });

    const vowel = findings.find((finding) => finding.type === 'vowel_sub');
    assert.ok(vowel, 'vowel_sub finding exists');
    assert.equal(vowel.wordIndex, 1);
    assert.equal(vowel.expectedVowel, 'u');
    assert.equal(vowel.heardVowel, 'i');
    assert.ok(findings.some((finding) => finding.type === 'cons_sub'), 'consonant finding also surfaced');
    // The engine flags several classes on the same site; only the strongest
    // site_class is reported so one mistake is not listed three times.
    assert.equal(findings.filter((finding) => finding.unitIndex === vowel.unitIndex).length, 1);
});

test('long vowel shortened is reported as a vowel-length finding', () => {
    const result = judgeVector('c16_l128/Husary_112001/unit6:31>34');
    const findings = extractSiteFindings(result, {
        set: 'strict',
        expectedText: 'قُلْ هُوَ ٱللَّهُ أَحَدٌ',
        displayWords: ['قُلْ', 'هُوَ', 'ٱللَّهُ', 'أَحَدٌ'],
    });

    assert.equal(findings.length, 1);
    assert.equal(findings[0].type, 'long_to_short');
    assert.equal(findings[0].expectedVowel, 'ā');
    assert.equal(findings[0].heardVowel, 'a');
    assert.match(findings[0].message, /not held long enough/);
});

test('vowel deletion, insertion and grouping are handled from judgeTake-shaped sites', () => {
    const result = {
        path_word: [0, 0, 1, 1],
        sites: [
            {
                i: 1,
                word: 0,
                window: [28, 32],
                classes: { vowel_del: { alternative: [28], fused: 3.2 } },
                flagged: { strict: { classes: ['vowel_del'], site_class: 'vowel_del' } },
            },
            {
                i: 3,
                word: 1,
                window: [24, 31],
                classes: {
                    vowel_ins: { alternative: [24, 31, 33], fused: 2.4 },
                    vowel_sub: { alternative: [24, 32], fused: 1.1 },
                },
                flagged: { strict: { classes: ['vowel_ins', 'vowel_sub'], site_class: 'vowel_ins' } },
            },
        ],
    };

    const findings = extractSiteFindings(result, {
        set: 'strict',
        displayWords: ['بِ', 'لَ'],
    });

    assert.equal(findings.length, 2);
    assert.equal(findings[0].type, 'vowel_del');
    assert.equal(findings[0].message, 'Expected short kasra (i), but the vowel was not clearly heard.');
    assert.equal(findings[0].expectedToken, 32);
    assert.equal(findings[0].heardToken, null);

    assert.equal(findings[1].type, 'vowel_ins');
    assert.equal(findings[1].message, 'An extra short damma (u) was heard here.');
    assert.equal(findings[1].expectedToken, null);
    assert.equal(findings[1].heardToken, 33);

    const groups = groupFindingsByWord(findings);
    assert.equal(groups.length, 2);
    assert.equal(groups[0].wordText, 'بِ');
    assert.equal(groups[1].wordText, 'لَ');
});

test('word text falls back to expectedText when displayWords are not supplied', () => {
    const result = {
        path_word: [0, 0, 1, 1],
        sites: [{
            i: 3,
            word: 2,
            window: [28, 32],
            classes: { vowel_sub: { alternative: [28, 33], fused: 4.0 } },
            flagged: { strict: { classes: ['vowel_sub'], site_class: 'vowel_sub' } },
        }],
    };
    const findings = extractSiteFindings(result, {
        set: 'strict',
        expectedText: 'قُلْ هُوَ ٱللَّهُ أَحَدٌ',
    });
    assert.equal(findings.length, 1);
    assert.equal(findings[0].wordText, 'ٱللَّهُ');
    assert.equal(findings[0].expectedVowel, 'i');
    assert.equal(findings[0].heardVowel, 'u');
});
