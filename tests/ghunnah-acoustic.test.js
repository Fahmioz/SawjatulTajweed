import assert from 'node:assert/strict';
import { test } from 'node:test';
import {
    enrichGhunnahWithAcoustics,
    parseUthmaniGhunnahSpots,
} from '../resources/js/ghunnah-acoustic.js';

const SR = 16000;

function makeSamples(durationSeconds = 2.0) {
    return new Float32Array(Math.round(durationSeconds * SR));
}

function fillSine(samples, startS, endS, amplitude, freq = 140) {
    const start = Math.round(startS * SR);
    const end = Math.min(samples.length, Math.round(endS * SR));
    for (let i = start; i < end; i++) {
        samples[i] += amplitude * Math.sin(2 * Math.PI * freq * (i / SR));
    }
}

test('text triggers: shaddah noon/meem, ikhfa haqiqi, ikhfa shafawi', () => {
    const spots = parseUthmaniGhunnahSpots('إِنَّ ثُمَّ مِن شَرِّ عَن قَوْمِكَ يَعْلَمُ بِأَنَّ');
    const kinds = spots.map((s) => `${s.wordIndex}:${s.letterIndex}:${s.rule}/${s.subtype}`);
    // إِنَّ (0) ghunnah, ثُمَّ (1) ghunnah, مِن (2) ikhfa before ش, عَن (3) ikhfa before ق,
    // يَعْلَمُ (5) ikhfa shafawi before بِأَنَّ
    assert.ok(kinds.some((k) => k.startsWith('0:') && k.includes('Ghunnah/ghunnah_mushaddadah')), kinds.join(','));
    assert.ok(kinds.some((k) => k.startsWith('1:') && k.includes('Ghunnah/ghunnah_mushaddadah')), kinds.join(','));
    assert.ok(kinds.some((k) => k.startsWith('2:') && k.includes('Ikhfa/ikhfa_haqiqi')), kinds.join(','));
    assert.ok(kinds.some((k) => k.startsWith('4:') && k.includes('Ikhfa/ikhfa_haqiqi')), kinds.join(','));
    assert.ok(kinds.some((k) => k.startsWith('6:') && k.includes('Ikhfa/ikhfa_shafawi')), kinds.join(','));
});

function ghunnahResult() {
    return {
        path: [24, 31, 7, 24, 33],
        path_word: [0, 0, 0, 1, 1],
        spans: [[0, 5, 8], [1, 8, 12], [2, 12, 30], [3, 30, 34], [4, 34, 38]],
        has_flags: false,
    };
}

test('nasal hold of 0.60s at a shaddah noon is accurate', () => {
    const samples = makeSamples();
    fillSine(samples, 0.10, 0.24, 0.5, 700);
    fillSine(samples, 0.24, 0.26, 0.05, 90);
    fillSine(samples, 0.26, 0.86, 0.45, 120); // nasal murmur ~0.60 s
    fillSine(samples, 0.86, 0.88, 0.05, 90);
    fillSine(samples, 0.88, 1.08, 0.5, 700);
    const result = ghunnahResult();
    result.spans[2] = [2, 12, 43];
    result.spans[3] = [3, 43, 47];
    result.spans[4] = [4, 47, 51];
    enrichGhunnahWithAcoustics(result, samples, SR, {
        frameMs: 20,
        expectedText: 'إِنَّهُمْ',
        enabled: true,
    });
    assert.equal(result.ghunnah.length, 1);
    assert.equal(result.ghunnah[0].rule, 'Ghunnah');
    assert.equal(result.ghunnah[0].verdict, 'pass', JSON.stringify(result.ghunnah[0].acoustic));
    assert.ok(result.ghunnah[0].acoustic.held_s >= 0.45);
});

test('rushed nasal hold under 0.45s is too short; under 0.35s is missed', () => {
    const rushed = makeSamples();
    fillSine(rushed, 0.10, 0.24, 0.5, 700);
    fillSine(rushed, 0.24, 0.26, 0.05, 90);
    fillSine(rushed, 0.26, 0.66, 0.45, 120); // 0.40 s
    fillSine(rushed, 0.66, 0.68, 0.05, 90);
    fillSine(rushed, 0.68, 0.88, 0.5, 700);
    const r1 = ghunnahResult();
    r1.spans[2] = [2, 12, 33];
    r1.spans[3] = [3, 33, 37];
    r1.spans[4] = [4, 37, 41];
    enrichGhunnahWithAcoustics(r1, rushed, SR, { frameMs: 20, expectedText: 'إِنَّهُمْ', enabled: true });
    assert.equal(r1.ghunnah[0].verdict_reason, 'too_short', JSON.stringify(r1.ghunnah[0].acoustic));

    const brief = makeSamples();
    fillSine(brief, 0.10, 0.24, 0.5, 700);
    fillSine(brief, 0.24, 0.26, 0.05, 90);
    fillSine(brief, 0.26, 0.46, 0.45, 120); // 0.20 s — brief transition
    fillSine(brief, 0.46, 0.48, 0.05, 90);
    fillSine(brief, 0.48, 0.68, 0.5, 700);
    const r2 = ghunnahResult();
    r2.spans[2] = [2, 12, 23];
    r2.spans[3] = [3, 23, 27];
    r2.spans[4] = [4, 27, 31];
    enrichGhunnahWithAcoustics(r2, brief, SR, { frameMs: 20, expectedText: 'إِنَّهُمْ', enabled: true });
    assert.equal(r2.ghunnah[0].verdict_reason, 'missed');
});

test('oral vowel sound at a Ghunnah spot is missed even if long enough', () => {
    const samples = makeSamples();
    fillSine(samples, 0.10, 0.24, 0.5, 700);
    fillSine(samples, 0.24, 0.26, 0.05, 90);
    fillSine(samples, 0.26, 0.86, 0.45, 700); // oral vowel, no nasal resonance
    fillSine(samples, 0.86, 0.88, 0.05, 90);
    fillSine(samples, 0.88, 1.08, 0.5, 700);
    const result = ghunnahResult();
    result.spans[2] = [2, 12, 43];
    result.spans[3] = [3, 43, 47];
    result.spans[4] = [4, 47, 51];
    enrichGhunnahWithAcoustics(result, samples, SR, { frameMs: 20, expectedText: 'إِنَّهُمْ', enabled: true });
    assert.equal(result.ghunnah[0].verdict, 'weak', JSON.stringify(result.ghunnah[0].acoustic));
    assert.equal(result.ghunnah[0].verdict_reason, 'missed');
    assert.ok(result.ghunnah[0].acoustic.nasal_score < 0.5, JSON.stringify(result.ghunnah[0].acoustic));
});

test('ordinal token wins over a later token with the same letter name', () => {
    const samples = makeSamples();
    fillSine(samples, 0.10, 0.24, 0.5, 700);
    fillSine(samples, 0.24, 0.26, 0.05, 90);
    fillSine(samples, 0.26, 0.86, 0.45, 120);
    fillSine(samples, 0.86, 0.88, 0.05, 90);
    fillSine(samples, 0.88, 1.08, 0.5, 700);
    const result = ghunnahResult();
    result.spans[2] = [2, 12, 43];
    result.spans[3] = [3, 43, 47];
    result.spans[4] = [4, 47, 51];
    // A later consonant token also claims the spot letter's name; the
    // ordinal (second consonant) token must still be the target.
    result.tokenName = (id) => (id === 24 ? 'ن' : 'x');
    enrichGhunnahWithAcoustics(result, samples, SR, { frameMs: 20, expectedText: 'إِنَّهُمْ', enabled: true });
    assert.equal(result.ghunnah[0].i, 2);
});

test('vowel timbre through the spot without nasal contrast is missed', () => {
    const samples = makeSamples();
    fillSine(samples, 0.10, 0.24, 0.5, 300);
    fillSine(samples, 0.24, 0.26, 0.05, 90);
    fillSine(samples, 0.26, 0.86, 0.45, 300); // same vowel timbre, no nasal murmur
    fillSine(samples, 0.86, 0.88, 0.05, 90);
    fillSine(samples, 0.88, 1.08, 0.5, 300);
    const result = ghunnahResult();
    result.spans[2] = [2, 12, 43];
    result.spans[3] = [3, 43, 47];
    result.spans[4] = [4, 47, 51];
    enrichGhunnahWithAcoustics(result, samples, SR, { frameMs: 20, expectedText: 'إِنَّهُمْ', enabled: true });
    assert.equal(result.ghunnah[0].verdict, 'weak', JSON.stringify(result.ghunnah[0].acoustic));
    assert.equal(result.ghunnah[0].verdict_reason, 'missed');
    assert.ok(result.ghunnah[0].acoustic.nasal_contrast < 0.12, JSON.stringify(result.ghunnah[0].acoustic));
});

function fakeGhunnaHead(expectedClassProb, activeRange = null) {
    const frames = 100;
    const classes = 5;
    const values = new Float32Array(frames * classes).fill(0.02);
    for (let f = 0; f < frames; f++) {
        const active = !activeRange || (f >= activeRange[0] && f <= activeRange[1]);
        if (active) {
            values[f * classes + expectedClassProb[0]] = expectedClassProb[1];
            values[f * classes + 0] = 1 - expectedClassProb[1];
        } else {
            values[f * classes + 0] = 0.9;
        }
    }
    return { frames, classes, values, frameMs: 20 };
}

test('attr_ghunna head confirms nasal hold despite zero spectral contrast', () => {
    const samples = makeSamples();
    fillSine(samples, 0.10, 0.24, 0.5, 300);
    fillSine(samples, 0.24, 0.26, 0.05, 90);
    fillSine(samples, 0.26, 0.86, 0.45, 300);
    fillSine(samples, 0.86, 0.88, 0.05, 90);
    fillSine(samples, 0.88, 1.08, 0.5, 300);
    const result = ghunnahResult();
    result.spans[2] = [2, 12, 43];
    result.spans[3] = [3, 43, 47];
    result.spans[4] = [4, 47, 51];
    enrichGhunnahWithAcoustics(result, samples, SR, {
        frameMs: 20,
        expectedText: 'إِنَّهُمْ',
        enabled: true,
        ghunnaHead: fakeGhunnaHead([2, 0.9], [13, 43]), // frames for 0.26-0.86 s
    });
    assert.equal(result.ghunnah[0].verdict, 'pass', JSON.stringify(result.ghunnah[0].acoustic));
    assert.ok(result.ghunnah[0].acoustic.ghunna_head_score >= 0.35);
});

test('attr_ghunna head rejects oral pass-through despite duration', () => {
    const samples = makeSamples();
    fillSine(samples, 0.10, 0.24, 0.5, 700);
    fillSine(samples, 0.24, 0.26, 0.05, 90);
    fillSine(samples, 0.26, 0.86, 0.45, 120);
    fillSine(samples, 0.86, 0.88, 0.05, 90);
    fillSine(samples, 0.88, 1.08, 0.5, 700);
    const result = ghunnahResult();
    result.spans[2] = [2, 12, 43];
    result.spans[3] = [3, 43, 47];
    result.spans[4] = [4, 47, 51];
    enrichGhunnahWithAcoustics(result, samples, SR, {
        frameMs: 20,
        expectedText: 'إِنَّهُمْ',
        enabled: true,
        ghunnaHead: fakeGhunnaHead([0, 0.9]),
    });
    assert.equal(result.ghunnah[0].verdict, 'weak', JSON.stringify(result.ghunnah[0].acoustic));
    assert.equal(result.ghunnah[0].verdict_reason, 'missed');
});

test('attr_ghunna edge hysteresis rescues a core-clipped hold', () => {
    const samples = makeSamples();
    fillSine(samples, 0.10, 0.24, 0.5, 700);
    fillSine(samples, 0.24, 0.26, 0.05, 90);
    fillSine(samples, 0.26, 0.86, 0.45, 120); // ~0.60 s murmur
    fillSine(samples, 0.86, 0.88, 0.05, 90);
    fillSine(samples, 0.88, 1.08, 0.5, 700);
    const result = ghunnahResult();
    result.spans[2] = [2, 12, 43];
    result.spans[3] = [3, 43, 47];
    result.spans[4] = [4, 47, 51];
    // Head: strong only for frames 20-34 (0.40-0.70 s, a 0.30 s core that
    // alone would be too short), weak-but-present (0.25) over 13-43.
    const frames = 100;
    const classes = 5;
    const values = new Float32Array(frames * classes).fill(0.02);
    for (let f = 0; f < frames; f++) {
        if (f >= 13 && f <= 43) {
            values[f * classes + 2] = f >= 20 && f <= 34 ? 0.9 : 0.25;
            values[f * classes + 0] = 1 - values[f * classes + 2];
        } else {
            values[f * classes + 0] = 0.9;
        }
    }
    enrichGhunnahWithAcoustics(result, samples, SR, {
        frameMs: 20,
        expectedText: 'إِنَّهُمْ',
        enabled: true,
        ghunnaHead: { frames, classes, values, frameMs: 20 },
    });
    assert.equal(result.ghunnah[0].verdict, 'pass', JSON.stringify(result.ghunnah[0].acoustic));
    assert.ok(result.ghunnah[0].acoustic.held_s >= 0.45, JSON.stringify(result.ghunnah[0].acoustic));
    assert.ok(result.ghunnah[0].acoustic.ghunna_core_s < 0.45, JSON.stringify(result.ghunnah[0].acoustic));
    assert.ok(result.ghunnah[0].acoustic.ghunna_head_score >= 0.35);
});

test('head available but hearing no nasal reports held 0s (no spectral borrowing)', () => {
    const samples = makeSamples();
    fillSine(samples, 0.10, 0.24, 0.5, 700);
    fillSine(samples, 0.24, 0.26, 0.05, 90);
    fillSine(samples, 0.26, 0.86, 0.45, 120); // spectrally nasal-looking, but head hears none
    fillSine(samples, 0.86, 0.88, 0.05, 90);
    fillSine(samples, 0.88, 1.08, 0.5, 700);
    const result = ghunnahResult();
    result.spans[2] = [2, 12, 43];
    result.spans[3] = [3, 43, 47];
    result.spans[4] = [4, 47, 51];
    enrichGhunnahWithAcoustics(result, samples, SR, {
        frameMs: 20,
        expectedText: 'إِنَّهُمْ',
        enabled: true,
        ghunnaHead: fakeGhunnaHead([0, 0.9]),
    });
    assert.equal(result.ghunnah[0].verdict, 'weak', JSON.stringify(result.ghunnah[0].acoustic));
    assert.equal(result.ghunnah[0].verdict_reason, 'missed');
    assert.equal(result.ghunnah[0].acoustic.held_s, 0, JSON.stringify(result.ghunnah[0].acoustic));
});

test('spectral hangover bridges a 120ms dip inside a nasal hold (head unavailable)', () => {
    const samples = makeSamples();
    fillSine(samples, 0.10, 0.24, 0.5, 700);
    fillSine(samples, 0.24, 0.26, 0.05, 90);
    fillSine(samples, 0.26, 0.55, 0.45, 120);
    fillSine(samples, 0.55, 0.67, 0.45, 700); // 120 ms pitch dip mid-hold
    fillSine(samples, 0.67, 0.96, 0.45, 120);
    fillSine(samples, 0.96, 0.98, 0.05, 90);
    fillSine(samples, 0.98, 1.18, 0.5, 700);
    const result = ghunnahResult();
    result.spans[2] = [2, 12, 48];
    result.spans[3] = [3, 48, 52];
    result.spans[4] = [4, 52, 56];
    enrichGhunnahWithAcoustics(result, samples, SR, { frameMs: 20, expectedText: 'إِنَّهُمْ', enabled: true });
    assert.equal(result.ghunnah[0].verdict, 'pass', JSON.stringify(result.ghunnah[0].acoustic));
    assert.ok(result.ghunnah[0].acoustic.held_s >= 0.45, JSON.stringify(result.ghunnah[0].acoustic));
});

test('spectral union extends a head-confirmed but span-clipped segment', () => {
    const samples = makeSamples();
    fillSine(samples, 0.10, 0.24, 0.5, 700);
    fillSine(samples, 0.24, 0.26, 0.05, 90);
    fillSine(samples, 0.26, 0.86, 0.45, 120); // ~0.60 s murmur
    fillSine(samples, 0.86, 0.88, 0.05, 90);
    fillSine(samples, 0.88, 1.08, 0.5, 700);
    const result = ghunnahResult();
    result.spans[2] = [2, 12, 43];
    result.spans[3] = [3, 43, 47];
    result.spans[4] = [4, 47, 51];
    // Head core is only frames 18-27 (0.36-0.56 s); outside it the head
    // weakly credits nasal (0.18: below edge extension, above the union
    // gate), so hysteresis alone measures 0.20 s while the overlapping
    // spectral segment extends the union to ~0.60 s.
    const frames = 100;
    const classes = 5;
    const values = new Float32Array(frames * classes).fill(0.02);
    for (let f = 0; f < frames; f++) {
        if (f >= 13 && f <= 43) {
            values[f * classes + 2] = f >= 18 && f <= 27 ? 0.9 : 0.18;
            values[f * classes + 0] = 1 - values[f * classes + 2];
        } else {
            values[f * classes + 0] = 0.9;
        }
    }
    enrichGhunnahWithAcoustics(result, samples, SR, {
        frameMs: 20,
        expectedText: 'إِنَّهُمْ',
        enabled: true,
        ghunnaHead: { frames, classes, values, frameMs: 20 },
    });
    assert.equal(result.ghunnah[0].verdict, 'pass', JSON.stringify(result.ghunnah[0].acoustic));
    assert.ok(result.ghunnah[0].acoustic.ghunna_core_s < 0.45, JSON.stringify(result.ghunnah[0].acoustic));
    assert.ok(result.ghunnah[0].acoustic.held_s >= 0.45, JSON.stringify(result.ghunnah[0].acoustic));
});

test('word-initial shaddah after tanween is idgham bi ghunna (head class 4, backward search)', () => {
    const spots = parseUthmaniGhunnahSpots('كِتَـٰبٌ مِّنَ ٱللَّهِ');
    const idgham = spots.find((s) => s.wordIndex === 1 && s.letterIndex === 0);
    assert.ok(idgham, JSON.stringify(spots));
    assert.equal(idgham.subtype, 'idgham_ghunna');

    const samples = makeSamples();
    fillSine(samples, 0.10, 0.30, 0.5, 700);
    fillSine(samples, 0.30, 0.90, 0.45, 120); // bridged murmur across the word boundary
    fillSine(samples, 0.90, 0.92, 0.05, 90);
    fillSine(samples, 0.92, 1.12, 0.5, 700);
    const result = ghunnahResult();
    // Target the meem token (index 3) whose span sits late in the murmur.
    result.spans[3] = [3, 30, 34];
    result.spans[4] = [4, 34, 38];
    // Head hears idgham class 4 (not geminate class 2) over 0.30-0.92 s.
    const frames = 100;
    const classes = 5;
    const values = new Float32Array(frames * classes).fill(0.02);
    for (let f = 0; f < frames; f++) {
        if (f >= 15 && f <= 45) {
            values[f * classes + 4] = 0.9;
            values[f * classes + 0] = 0.1;
        } else {
            values[f * classes + 0] = 0.9;
        }
    }
    enrichGhunnahWithAcoustics(result, samples, SR, {
        frameMs: 20,
        expectedText: 'كِتَـٰبٌ مِّنَ',
        enabled: true,
        ghunnaHead: { frames, classes, values, frameMs: 20 },
    });
    assert.equal(result.ghunnah[0].subtype, 'idgham_ghunna', JSON.stringify(result.ghunnah));
    assert.equal(result.ghunnah[0].verdict, 'pass', JSON.stringify(result.ghunnah[0].acoustic));
    assert.ok(result.ghunnah[0].acoustic.held_s >= 0.45, JSON.stringify(result.ghunnah[0].acoustic));
    assert.ok(result.ghunnah[0].acoustic.start_s < 0.6, JSON.stringify(result.ghunnah[0].acoustic));
});

test('consecutive idgham spots split one continuous nasal instead of double-counting it', () => {
    const samples = makeSamples(5.0);
    fillSine(samples, 0.10, 1.20, 0.5, 700);
    fillSine(samples, 1.20, 3.20, 0.45, 120); // one continuous murmur, 2.0 s
    fillSine(samples, 3.20, 3.22, 0.05, 90);
    fillSine(samples, 3.22, 3.80, 0.5, 700);
    const result = {
        path: [8, 24, 33, 25, 32, 26, 25, 31, 13, 33],
        path_word: [0, 0, 0, 1, 1, 1, 2, 2, 2, 2],
        spans: [[0, 5, 10], [1, 10, 14], [2, 14, 17], [3, 80, 90], [4, 90, 95], [5, 95, 100], [6, 140, 150], [7, 150, 155], [8, 155, 160], [9, 160, 165]],
        has_flags: false,
    };
    // Head class 4 (idgham) is high across the whole murmur (frames 60-160).
    const frames = 250;
    const classes = 5;
    const values = new Float32Array(frames * classes).fill(0.02);
    for (let f = 0; f < frames; f++) {
        if (f >= 60 && f <= 160) {
            values[f * classes + 4] = 0.9;
            values[f * classes + 0] = 0.1;
        } else {
            values[f * classes + 0] = 0.9;
        }
    }
    enrichGhunnahWithAcoustics(result, samples, SR, {
        frameMs: 20,
        expectedText: 'حَبْلٌ مِّنْ مَّسَدٍ',
        enabled: true,
        ghunnaHead: { frames, classes, values, frameMs: 20 },
    });
    assert.equal(result.ghunnah.length, 2, JSON.stringify(result.ghunnah));
    const [first, second] = result.ghunnah;
    assert.equal(first.subtype, 'idgham_ghunna');
    assert.equal(second.subtype, 'idgham_ghunna');
    // Segments must not overlap, and neither may count the whole murmur.
    assert.ok(first.acoustic.end_s <= second.acoustic.start_s + 0.001,
        `overlap: ${first.acoustic.end_s} > ${second.acoustic.start_s}`);
    assert.ok(first.acoustic.held_s < 1.25, JSON.stringify(first.acoustic));
    assert.ok(second.acoustic.held_s < 1.25, JSON.stringify(second.acoustic));
    assert.equal(first.verdict, 'pass', JSON.stringify(first.acoustic));
    assert.equal(second.verdict, 'pass', JSON.stringify(second.acoustic));
    assert.ok(first.acoustic.shared_nasal_split_s !== undefined);
});

test('word-final tanween ikhfa murmur credited late (next token span) is captured', () => {
    const samples = makeSamples(2.2);
    fillSine(samples, 0.10, 0.50, 0.5, 300); // preceding vowel (spectrally nasal-like)
    fillSine(samples, 0.50, 1.70, 0.45, 120); // tanween murmur running into next token
    fillSine(samples, 1.70, 1.72, 0.05, 90);
    fillSine(samples, 1.72, 2.00, 0.5, 700);
    const result = {
        path: [24, 33, 10, 32, 30],
        path_word: [0, 0, 0, 0, 1],
        spans: [[0, 5, 10], [1, 10, 20], [2, 25, 31], [3, 31, 85], [4, 85, 95]],
        has_flags: false,
    };
    // Head credits ikhfa (class 3) strongly only late, frames 65-77
    // (1.30-1.56 s) — beyond the old +600 ms search window from the
    // consonant span end — with weak evidence (0.18) over the murmur before it.
    const frames = 110;
    const classes = 5;
    const values = new Float32Array(frames * classes).fill(0.02);
    for (let f = 0; f < frames; f++) {
        if (f >= 25 && f <= 77) {
            values[f * classes + 3] = f >= 65 ? 0.9 : 0.18;
            values[f * classes + 0] = 1 - values[f * classes + 3];
        } else {
            values[f * classes + 0] = 0.9;
        }
    }
    enrichGhunnahWithAcoustics(result, samples, SR, {
        frameMs: 20,
        expectedText: 'يَوْمَئِذٍ شَأْنٌ',
        enabled: true,
        ghunnaHead: { frames, classes, values, frameMs: 20 },
    });
    assert.equal(result.ghunnah.length, 1, JSON.stringify(result.ghunnah));
    assert.equal(result.ghunnah[0].verdict, 'pass', JSON.stringify(result.ghunnah[0].acoustic));
    assert.ok(result.ghunnah[0].acoustic.held_s >= 0.45, JSON.stringify(result.ghunnah[0].acoustic));
});

test('idgham bi ghunna triggers without printed shaddah (tanween/noon before ينمو)', () => {
    // Tanween + ya (شَأْنٌ يُغْنِيهِ): spot on the tanween letter, idgham subtype.
    const spots1 = parseUthmaniGhunnahSpots('شَأْنٌ يُغْنِيهِ');
    const naqis = spots1.find((s) => s.wordIndex === 0 && s.subtype === 'idgham_ghunna');
    assert.ok(naqis, JSON.stringify(spots1));
    assert.equal(naqis.wordFinalLetter, true);

    // Noon sakinah word-final + ya next word.
    const spots2 = parseUthmaniGhunnahSpots('مِن يَوْمٍ');
    assert.ok(spots2.some((s) => s.wordIndex === 0 && s.subtype === 'idgham_ghunna'), JSON.stringify(spots2));

    // Printed-shaddah idgham (حَبْلٌ مِّنْ) stays a single spot on the meem —
    // no duplicate spot on the tanween letter.
    const spots3 = parseUthmaniGhunnahSpots('حَبْلٌ مِّنْ مَّسَدٍ');
    assert.ok(!spots3.some((s) => s.wordIndex === 0 && s.subtype === 'idgham_ghunna'), JSON.stringify(spots3));
    assert.ok(spots3.some((s) => s.wordIndex === 1 && s.letterIndex === 0 && s.subtype === 'idgham_ghunna'), JSON.stringify(spots3));
});

test('idgham naqis tanween spot measures the bridged nasal hold', () => {
    const samples = makeSamples(2.2);
    fillSine(samples, 0.10, 0.50, 0.5, 300);
    fillSine(samples, 0.50, 1.10, 0.45, 120); // tanween->ya nasal hold 0.60 s
    fillSine(samples, 1.10, 1.12, 0.05, 90);
    fillSine(samples, 1.12, 1.60, 0.5, 700);
    const result = {
        path: [30, 31, 26, 29, 33, 26, 33],
        path_word: [0, 0, 0, 1, 1, 1, 1],
        spans: [[0, 5, 10], [1, 10, 18], [2, 25, 31], [3, 31, 40], [4, 40, 48], [5, 48, 56], [6, 56, 64]],
        has_flags: false,
    };
    const frames = 110;
    const classes = 5;
    const values = new Float32Array(frames * classes).fill(0.02);
    for (let f = 0; f < frames; f++) {
        if (f >= 25 && f <= 55) {
            values[f * classes + 4] = 0.9;
            values[f * classes + 0] = 0.1;
        } else {
            values[f * classes + 0] = 0.9;
        }
    }
    enrichGhunnahWithAcoustics(result, samples, SR, {
        frameMs: 20,
        expectedText: 'شَأْنٌ يُغْنِيهِ',
        enabled: true,
        ghunnaHead: { frames, classes, values, frameMs: 20 },
    });
    assert.equal(result.ghunnah.length, 1, JSON.stringify(result.ghunnah));
    assert.equal(result.ghunnah[0].subtype, 'idgham_ghunna');
    assert.equal(result.ghunnah[0].verdict, 'pass', JSON.stringify(result.ghunnah[0].acoustic));
    assert.ok(result.ghunnah[0].acoustic.held_s >= 0.45, JSON.stringify(result.ghunnah[0].acoustic));
});

test('rushed transition with no nasal hold fails (no vowel spillover pass)', () => {
    // Rushed syllable transitions (varying formants/amplitude every 250 ms)
    // with only a fleeting head blip at the spot: duration must come from
    // head-supported frames only, not from the broadened spectral window
    // absorbing the surrounding vowels.
    const samples = makeSamples(2.0);
    fillSine(samples, 0.10, 0.35, 0.5, 300);
    fillSine(samples, 0.35, 0.60, 0.35, 600);
    fillSine(samples, 0.60, 0.85, 0.45, 450);
    fillSine(samples, 0.85, 1.10, 0.5, 300);
    fillSine(samples, 1.10, 1.35, 0.35, 600);
    fillSine(samples, 1.35, 1.60, 0.5, 300);
    fillSine(samples, 1.60, 1.62, 0.05, 90);
    fillSine(samples, 1.62, 1.90, 0.5, 700);
    const result = ghunnahResult();
    result.spans[2] = [2, 12, 18];
    result.spans[3] = [3, 18, 22];
    result.spans[4] = [4, 22, 26];
    const frames = 100;
    const classes = 5;
    const values = new Float32Array(frames * classes).fill(0.02);
    for (let f = 0; f < frames; f++) {
        if (f >= 15 && f <= 20) {
            values[f * classes + 2] = 0.9;
            values[f * classes + 0] = 0.1;
        } else {
            values[f * classes + 0] = 0.9;
        }
    }
    enrichGhunnahWithAcoustics(result, samples, SR, {
        frameMs: 20,
        expectedText: 'إِنَّهُمْ',
        enabled: true,
        ghunnaHead: { frames, classes, values, frameMs: 20 },
    });
    assert.equal(result.ghunnah[0].verdict, 'weak', JSON.stringify(result.ghunnah[0].acoustic));
    assert.equal(result.ghunnah[0].verdict_reason, 'missed');
    assert.ok(result.ghunnah[0].acoustic.held_s < 0.45, JSON.stringify(result.ghunnah[0].acoustic));
});

test('over-held nasal resonance over 1.35s is too long', () => {
    const samples = makeSamples(2.5);
    fillSine(samples, 0.10, 0.24, 0.5, 700);
    fillSine(samples, 0.24, 0.26, 0.05, 90);
    fillSine(samples, 0.26, 1.86, 0.45, 120); // 1.60 s
    fillSine(samples, 1.86, 1.88, 0.05, 90);
    fillSine(samples, 1.88, 2.08, 0.5, 700);
    const result = ghunnahResult();
    result.spans[2] = [2, 12, 93]; // timing head spans the full murmur
    result.spans[3] = [3, 93, 97];
    result.spans[4] = [4, 97, 101];
    enrichGhunnahWithAcoustics(result, samples, SR, { frameMs: 20, expectedText: 'إِنَّهُمْ', enabled: true });
    assert.equal(result.ghunnah[0].verdict_reason, 'too_long', JSON.stringify(result.ghunnah[0].acoustic));
});
