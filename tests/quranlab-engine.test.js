import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import { judgeTake } from '../resources/js/quranlab-engine.js';

const vectors = JSON.parse(readFileSync(new URL('./fixtures/quranlab-engine-v4.1.5.json', import.meta.url), 'utf8'));
const calibrationSource = JSON.parse(vectors.calibration);

function decodeHead(head) {
    const bytes = Buffer.from(head.float32le_base64, 'base64');
    const view = new DataView(bytes.buffer, bytes.byteOffset, bytes.byteLength);
    const values = new Float32Array(bytes.byteLength / Float32Array.BYTES_PER_ELEMENT);
    for (let index = 0; index < values.length; index++) {
        values[index] = view.getFloat32(index * Float32Array.BYTES_PER_ELEMENT, true);
    }
    return { frames: head.frames, classes: head.classes, values };
}

function setPath(target, path, value) {
    const keys = path.split('.');
    let node = target;
    for (const key of keys.slice(0, -1)) node = node[key] ??= {};
    node[keys.at(-1)] = value;
}

function close(actual, expected, tolerance, label) {
    assert.ok(
        actual === null || expected === null
            ? actual === expected
            : Number.isFinite(actual) && Number.isFinite(expected) && Math.abs(actual - expected) <= tolerance,
        `${label}: expected ${expected}, got ${actual} (tolerance ${tolerance})`,
    );
}

function compareObjectNumbers(actual, expected, tolerance, label) {
    for (const [key, expectedValue] of Object.entries(expected)) {
        if (typeof expectedValue === 'number' || expectedValue === null) {
            close(actual?.[key], expectedValue, tolerance, `${label}.${key}`);
        } else if (expectedValue && typeof expectedValue === 'object' && !Array.isArray(expectedValue)) {
            compareObjectNumbers(actual?.[key], expectedValue, tolerance, `${label}.${key}`);
        } else {
            assert.deepEqual(actual?.[key], expectedValue, `${label}.${key}`);
        }
    }
}

function compareEngineOutput(result, expected, caseId) {
    assert.deepEqual(result.path, expected.path, `${caseId}: path`);
    assert.deepEqual(result.path_word, expected.path_word, `${caseId}: word path`);

    assert.equal(result.sites.length, expected.sites.length, `${caseId}: site count`);
    expected.sites.forEach((site, siteIndex) => {
        const actual = result.sites[siteIndex];
        assert.equal(actual.i, site.i, `${caseId}: site ${siteIndex} unit`);
        assert.deepEqual(actual.window, site.window, `${caseId}: site ${siteIndex} window`);
        assert.equal(actual.word, site.word, `${caseId}: site ${siteIndex} word`);
        assert.deepEqual(Object.keys(actual.classes).sort(), Object.keys(site.classes).sort(), `${caseId}: site ${siteIndex} classes`);
        for (const [className, expectedClass] of Object.entries(site.classes)) {
            const actualClass = actual.classes[className];
            assert.deepEqual(actualClass.alternative, expectedClass.alternative, `${caseId}: site ${siteIndex} ${className} alternative`);
            close(actualClass.llr_log_probs, expectedClass.llr_log_probs, vectors.tolerance.llr, `${caseId}: site ${siteIndex} ${className} log_probs`);
            close(actualClass.llr_inter1, expectedClass.llr_inter1, vectors.tolerance.llr, `${caseId}: site ${siteIndex} ${className} inter1`);
            close(actualClass.fused, expectedClass.fused, vectors.tolerance.llr, `${caseId}: site ${siteIndex} ${className} fused`);
        }
        for (const [set, flags] of Object.entries(site.flagged)) {
            assert.deepEqual(actual.flagged[set], flags, `${caseId}: site ${siteIndex} ${set} flags`);
        }
    });

    assert.equal(result.spans.length, expected.spans.length, `${caseId}: span count`);
    for (let index = 0; index < expected.spans.length; index++) {
        assert.deepEqual(result.spans[index], expected.spans[index], `${caseId}: span ${index}`);
    }

    close(result.madd.short_vowel_median_frames, expected.madd.short_vowel_median_frames, vectors.tolerance.spans, `${caseId}: short-vowel median`);
    assert.equal(result.madd.items.length, expected.madd.items.length, `${caseId}: madd count`);
    expected.madd.items.forEach((item, index) => {
        const actual = result.madd.items[index];
        for (const key of ['i', 'class', 'scoring', 'aared_at_stop']) {
            assert.deepEqual(actual[key], item[key], `${caseId}: madd ${index} ${key}`);
        }
        close(actual.ratio, item.ratio, vectors.tolerance.ratio, `${caseId}: madd ${index} ratio`);
        compareObjectNumbers(actual.count, item.count, 0, `${caseId}: madd ${index} count`);
        for (const [set, flagged] of Object.entries(item.flagged)) {
            assert.equal(actual.flagged[set], flagged, `${caseId}: madd ${index} ${set} flag`);
        }
    });

    for (const [kind, tolerance] of [['qalqalah', vectors.tolerance.probability], ['gemination', vectors.tolerance.probability]]) {
        assert.equal(result[kind].length, expected[kind].length, `${caseId}: ${kind} count`);
        expected[kind].forEach((item, index) => {
            assert.equal(result[kind][index].i, item.i, `${caseId}: ${kind} ${index} unit`);
            close(result[kind][index][kind === 'qalqalah' ? 'p_burst' : 'p_held'], item[kind === 'qalqalah' ? 'p_burst' : 'p_held'], tolerance, `${caseId}: ${kind} ${index} probability`);
            for (const [set, flagged] of Object.entries(item.flagged)) {
                assert.equal(result[kind][index].flagged[set], flagged, `${caseId}: ${kind} ${index} ${set} flag`);
            }
        });
    }

    const mustFlag = {};
    for (const [set, sites] of Object.entries(expected.must_flag)) {
        mustFlag[set] = result.sites
            .filter((site) => site.flagged[set]?.site_class)
            .map((site) => [site.i, site.flagged[set].site_class]);
        assert.deepEqual(mustFlag[set], sites, `${caseId}: required ${set} flags`);
    }
}

const casesById = new Map(vectors.cases.map((entry) => [entry.id, entry]));
const casesWithHeads = vectors.cases.filter((entry) => entry.heads || entry.heads_from);

test('engine matches every published V4.1.5 vector with heads', async (t) => {
    assert.equal(vectors.format, 'quranlab.engine-vectors/1');
    assert.equal(vectors.model.calibration_sha256, 'aa1680f3aadb1183d4cc79cb4820e0b4c7b6199356d3491f4e5d7a3452f9f1b1');
    assert.ok(casesWithHeads.length > 0);

    const decodedHeads = new Map();
    for (const vectorCase of casesWithHeads) {
        const sourceCase = vectorCase.heads ? vectorCase : casesById.get(vectorCase.heads_from);
        assert.ok(sourceCase?.heads, `${vectorCase.id}: source heads exist`);

        if (!decodedHeads.has(sourceCase.id)) {
            decodedHeads.set(sourceCase.id, Object.fromEntries(
                Object.entries(sourceCase.heads).map(([name, head]) => [name, decodeHead(head)]),
            ));
        }

        const calibration = JSON.parse(JSON.stringify(calibrationSource));
        calibration.sha256 = vectors.model.calibration_sha256;
        for (const [path, value] of Object.entries(vectorCase.calibration_changes || {})) {
            setPath(calibration, path, value);
        }

        await t.test(vectorCase.id, () => {
            const result = judgeTake({
                heads: decodedHeads.get(sourceCase.id),
                calibration,
                contextName: vectorCase.context,
                input: vectorCase.input,
                tokens: { name: (id) => String(id) },
                set: 'strict',
                optIn: vectorCase.opt_in || [],
            });
            compareEngineOutput(result, vectorCase, vectorCase.id);
        });
    }
});
