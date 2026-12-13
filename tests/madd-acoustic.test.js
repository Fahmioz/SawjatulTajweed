import assert from 'node:assert/strict';
import { test } from 'node:test';
import { enrichMaddWithAcoustics } from '../resources/js/madd-acoustic.js';

const SR = 16000;

function makeSamples(durationSeconds = 1.2) {
    return new Float32Array(Math.round(durationSeconds * SR));
}

function fillSine(samples, startS, endS, amplitude, freq = 140) {
    const start = Math.round(startS * SR);
    const end = Math.min(samples.length, Math.round(endS * SR));
    for (let i = start; i < end; i++) {
        samples[i] += amplitude * Math.sin(2 * Math.PI * freq * (i / SR));
    }
}

// Three 100 ms short vowels (unit), then a Madd vowel starting at 0.44 s.
// Path tokens: 31 (short), 31, 31, 34 (long). Spans are 20 ms frames.
const BASE_SPANS = [[0, 5, 10], [1, 11, 16], [2, 16, 21]];

function buildSignal(maddEndS) {
    const samples = makeSamples(Math.max(1.2, maddEndS + 0.3));
    fillSine(samples, 0.10, 0.20, 0.5);
    fillSine(samples, 0.20, 0.22, 0.05, 90);
    fillSine(samples, 0.22, 0.32, 0.5);
    fillSine(samples, 0.32, 0.34, 0.05, 90);
    fillSine(samples, 0.34, 0.42, 0.5);
    fillSine(samples, 0.42, 0.44, 0.05, 90);
    fillSine(samples, 0.44, maddEndS, 0.5);
    fillSine(samples, maddEndS, maddEndS + 0.03, 0.05, 90); // following consonant gap
    fillSine(samples, maddEndS + 0.03, maddEndS + 0.23, 0.3, 120);
    return samples;
}

function maddResult(maddEndS, itemOverrides = {}) {
    const endFrame = Math.round((maddEndS * 1000) / 20);
    return {
        path: [31, 31, 31, 34],
        path_word: [0, 0, 0, 0],
        spans: [...BASE_SPANS, [3, 22, endFrame]],
        madd: {
            short_vowel_median_frames: 5,
            items: [{
                i: 3,
                class: 'fixed2',
                scoring: [2],
                aared_at_stop: false,
                ratio: 2,
                count: { strict: 2 },
                flagged: { strict: false },
                ...itemOverrides,
            }],
        },
        has_flags: false,
    };
}

test('2-count Madd held at least 0.45s passes', () => {
    const samples = buildSignal(1.04); // 600 ms hold
    const result = maddResult(1.04);
    enrichMaddWithAcoustics(result, samples, SR, { frameMs: 20 });
    const item = result.madd.items[0];
    assert.equal(item.verdict, 'pass', JSON.stringify(item.acoustic));
    assert.equal(item.verdict_reason, 'accurate');
    assert.ok(item.acoustic.held_s >= 0.45, JSON.stringify(item.acoustic));
    assert.equal(item.acoustic.required_min_s, 0.45);
    assert.equal(item.acoustic.required_max_s, 1.25);
});

test('2-count Madd held 0.47s passes the 0.45s minimum', () => {
    const samples = buildSignal(0.91); // 470 ms hold
    const result = maddResult(0.91);
    enrichMaddWithAcoustics(result, samples, SR, { frameMs: 20 });
    const item = result.madd.items[0];
    assert.equal(item.verdict, 'pass', JSON.stringify(item.acoustic));
    assert.equal(item.flagged.strict, false);
});

test('normal short vowel under 0.45s at a Madd spot is missed', () => {
    const samples = buildSignal(0.74); // 300 ms — a short harakah, not a hold
    const result = maddResult(0.74);
    enrichMaddWithAcoustics(result, samples, SR, { frameMs: 20 });
    const item = result.madd.items[0];
    assert.equal(item.verdict, 'weak');
    assert.equal(item.verdict_reason, 'missed');
});

test('connected (4-count) Madd needs at least 1.00s', () => {
    const held = buildSignal(1.54); // 1.10 s hold
    const resultHeld = maddResult(1.54, {
        class: 'muttasil', scoring: [4, 5, 6], count: { strict: 4 },
    });
    enrichMaddWithAcoustics(resultHeld, held, SR, { frameMs: 20 });
    assert.equal(resultHeld.madd.items[0].verdict, 'pass', JSON.stringify(resultHeld.madd.items[0].acoustic));
    assert.equal(resultHeld.madd.items[0].acoustic.required_min_s, 1.0);

    const rushed = buildSignal(1.14); // 700 ms — fine for 2 counts, too short for 4
    const resultRushed = maddResult(1.14, {
        class: 'muttasil', scoring: [4, 5, 6], count: { strict: 2 },
        flagged: { strict: true },
    });
    enrichMaddWithAcoustics(resultRushed, rushed, SR, { frameMs: 20 });
    assert.equal(resultRushed.madd.items[0].verdict, 'weak');
    assert.equal(resultRushed.madd.items[0].verdict_reason, 'too_short');
    assert.equal(resultRushed.madd.items[0].flagged.model_strict, true);
});

test('Madd spots are synthesized from long-vowel tokens when unannotated', () => {
    const samples = buildSignal(0.88); // 440 ms — under the 0.45s minimum
    const result = maddResult(0.88);
    result.madd.items = []; // SDK reference left this verse unannotated
    enrichMaddWithAcoustics(result, samples, SR, { frameMs: 20 });
    assert.equal(result.madd.items.length, 1);
    assert.equal(result.madd.items[0].synthesized, true);
    assert.equal(result.madd.items[0].class, 'free'); // word-final long vowel
    assert.equal(result.madd.items[0].verdict, 'weak');
});

test('silent take cannot pass Madd', () => {
    const samples = makeSamples();
    fillSine(samples, 0.0, 1.2, 0.002, 90); // room tone only, no recitation
    const result = maddResult(0.66);
    enrichMaddWithAcoustics(result, samples, SR, { frameMs: 20 });
    const item = result.madd.items[0];
    assert.notEqual(item.verdict, 'pass', JSON.stringify(item.acoustic));
    assert.equal(item.verdict, 'weak');
    assert.equal(item.verdict_reason, 'missed');
    // Displayed seconds must be the gated value: near-silence reports 0,
    // never the raw noise-run length (no "(held 0.87s, needs at least 0.45s)").
    assert.equal(item.acoustic.held_s, 0, JSON.stringify(item.acoustic));
});

test('quiet vowel tail held 0.87s passes on duration alone (no secondary veto)', () => {
    const samples = makeSamples(1.6);
    fillSine(samples, 0.10, 0.20, 0.5);
    fillSine(samples, 0.20, 0.22, 0.05, 90);
    fillSine(samples, 0.22, 0.32, 0.5);
    fillSine(samples, 0.32, 0.34, 0.05, 90);
    fillSine(samples, 0.34, 0.42, 0.5);
    fillSine(samples, 0.42, 0.44, 0.05, 90);
    fillSine(samples, 0.44, 1.31, 0.01); // 0.87 s hold at very low volume (tail of a long take)
    const result = maddResult(1.31);
    enrichMaddWithAcoustics(result, samples, SR, { frameMs: 20 });
    const item = result.madd.items[0];
    assert.equal(item.verdict, 'pass', JSON.stringify(item.acoustic));
    assert.ok(item.acoustic.held_s >= 0.45 && item.acoustic.held_s <= 1.25, JSON.stringify(item.acoustic));
});

test('exaggerated hold past the aligned span still passes', () => {
    const samples = makeSamples(2.0);
    fillSine(samples, 0.10, 0.20, 0.5);
    fillSine(samples, 0.20, 0.22, 0.05, 90);
    fillSine(samples, 0.22, 0.32, 0.5);
    fillSine(samples, 0.32, 0.34, 0.05, 90);
    fillSine(samples, 0.34, 0.42, 0.5);
    fillSine(samples, 0.42, 0.44, 0.05, 90);
    fillSine(samples, 0.44, 1.64, 0.5); // held ~1.2 s, span only covers 60 ms
    const result = {
        path: [31, 31, 31, 34],
        path_word: [0, 0, 0, 0],
        spans: [[0, 5, 10], [1, 11, 16], [2, 16, 21], [3, 22, 25]],
        madd: {
            short_vowel_median_frames: 5,
            items: [{
                i: 3, class: 'muttasil', scoring: [4, 5, 6], aared_at_stop: false,
                ratio: 0.6, count: { strict: 2 }, flagged: { strict: true },
            }],
        },
        has_flags: false,
    };
    enrichMaddWithAcoustics(result, samples, SR, { frameMs: 20 });
    const item = result.madd.items[0];
    assert.equal(item.verdict, 'pass', JSON.stringify(item.acoustic));
    assert.ok(item.acoustic.held_s >= 0.6, JSON.stringify(item.acoustic));
});

test('long span centred on a gap still measures the held vowel', () => {
    const samples = makeSamples(1.8);
    fillSine(samples, 0.10, 0.20, 0.5);
    fillSine(samples, 0.20, 0.22, 0.05, 90);
    fillSine(samples, 0.22, 0.32, 0.5);
    fillSine(samples, 0.32, 0.34, 0.05, 90);
    fillSine(samples, 0.34, 0.42, 0.5);
    fillSine(samples, 0.42, 0.44, 0.05, 90);
    fillSine(samples, 0.44, 1.04, 0.5); // held vowel 0.44-1.04 (0.60 s)
    // Span stretches to 1.80 s, so its centre (1.12 s) sits in the gap after.
    const result = {
        path: [31, 31, 31, 34],
        path_word: [0, 0, 0, 0],
        spans: [[0, 5, 10], [1, 11, 16], [2, 16, 21], [3, 22, 90]],
        madd: {
            short_vowel_median_frames: 5,
            items: [{
                i: 3, class: 'fixed2', scoring: [2], aared_at_stop: false,
                ratio: 5, count: { strict: 2 }, flagged: { strict: false },
            }],
        },
        has_flags: false,
    };
    enrichMaddWithAcoustics(result, samples, SR, { frameMs: 20 });
    const item = result.madd.items[0];
    assert.equal(item.verdict, 'pass', JSON.stringify(item.acoustic));
    assert.ok(item.acoustic.held_s >= 0.5, JSON.stringify(item.acoustic));
});

test('2-count hold over 1.25s is flagged too long', () => {
    const samples = makeSamples(3.0);
    fillSine(samples, 0.10, 0.20, 0.5);
    fillSine(samples, 0.20, 0.22, 0.05, 90);
    fillSine(samples, 0.22, 0.32, 0.5);
    fillSine(samples, 0.32, 0.34, 0.05, 90);
    fillSine(samples, 0.34, 0.42, 0.5);
    fillSine(samples, 0.42, 0.44, 0.05, 90);
    fillSine(samples, 0.44, 2.60, 0.5); // ~2.16 s hold for a 2-count Madd
    const result = maddResult(2.60);
    result.madd.short_vowel_median_frames = 14; // 280 ms baseline -> Hadr tier
    enrichMaddWithAcoustics(result, samples, SR, { frameMs: 20 });
    const item = result.madd.items[0];
    assert.equal(item.verdict, 'weak', JSON.stringify(item.acoustic));
    assert.equal(item.verdict_reason, 'too_long');
    assert.equal(item.acoustic.speed_tier, 'hadr');
    assert.equal(item.acoustic.too_long, true);
    assert.equal(item.acoustic.required_max_s, 1.25);
});

test('normal 2-count hold above the 0.45s minimum passes', () => {
    const samples = buildSignal(0.99); // 550 ms hold
    const result = maddResult(0.99);
    result.madd.short_vowel_median_frames = 6; // 120 ms baseline
    enrichMaddWithAcoustics(result, samples, SR, { frameMs: 20 });
    const item = result.madd.items[0];
    assert.equal(item.verdict, 'pass', JSON.stringify(item.acoustic));
    assert.equal(item.acoustic.too_long, false);
});

test('wave-sign Madd (ya ayyuha) requires at least 1.00s', () => {
    // 600ms would pass a natural 2-count Madd, but the wave sign demands 4-5.
    const quick = buildSignal(1.04);
    const quickResult = maddResult(1.04);
    quickResult.path_word = [0, 0, 0, 0];
    enrichMaddWithAcoustics(quickResult, quick, SR, {
        frameMs: 20,
        expectedText: 'يَـٰٓأَيُّهَا بِاسْمِ رَبِّكَ',
    });
    const quickItem = quickResult.madd.items[0];
    assert.equal(quickItem.wave_madd, true);
    assert.equal(quickItem.acoustic.required_min_s, 1.0);
    assert.equal(quickItem.acoustic.required_max_s, 4.0); // 4-6 harakah ceiling
    assert.equal(quickItem.verdict, 'weak');
    assert.equal(quickItem.verdict_reason, 'too_short');

    const proper = buildSignal(1.64); // 1.20 s hold
    const properResult = maddResult(1.64);
    properResult.path_word = [0, 0, 0, 0];
    enrichMaddWithAcoustics(properResult, proper, SR, {
        frameMs: 20,
        expectedText: 'يَـٰٓأَيُّهَا بِاسْمِ رَبِّكَ',
    });
    assert.equal(properResult.madd.items[0].verdict, 'pass', JSON.stringify(properResult.madd.items[0].acoustic));
});

test('wave-sign spot is synthesized even when unannotated', () => {
    const samples = buildSignal(0.91); // 470 ms — far too short for a wave Madd
    const result = maddResult(0.91);
    result.madd.items = [];
    result.path_word = [0, 0, 0, 0];
    enrichMaddWithAcoustics(result, samples, SR, {
        frameMs: 20,
        expectedText: 'يَـٰٓأَيُّهَا',
    });
    assert.equal(result.madd.items.length, 1);
    assert.equal(result.madd.items[0].wave_madd, true);
    assert.equal(result.madd.items[0].verdict, 'weak');
    assert.equal(result.madd.items[0].verdict_reason, 'too_short');
});

test('dagger alif is a full 2-harakah Madd, never a short vowel', () => {
    const held = buildSignal(1.04); // 600 ms
    const heldResult = maddResult(1.04);
    heldResult.path_word = [0, 0, 0, 0];
    enrichMaddWithAcoustics(heldResult, held, SR, {
        frameMs: 20,
        expectedText: 'الْكِتَـٰبِ',
    });
    const heldItem = heldResult.madd.items[0];
    assert.equal(heldItem.dagger_madd, true);
    assert.equal(heldItem.acoustic.required_min_s, 0.45);
    assert.equal(heldItem.acoustic.required_max_s, 1.25);
    assert.equal(heldItem.verdict, 'pass', JSON.stringify(heldItem.acoustic));

    const rushed = buildSignal(0.74); // 300 ms — short-vowel length
    const rushedResult = maddResult(0.74);
    rushedResult.path_word = [0, 0, 0, 0];
    enrichMaddWithAcoustics(rushedResult, rushed, SR, {
        frameMs: 20,
        expectedText: 'الْكِتَـٰبِ',
    });
    assert.equal(rushedResult.madd.items[0].verdict, 'weak');
    assert.equal(rushedResult.madd.items[0].verdict_reason, 'missed');
});

test('subscript waw after pronoun is a 2-harakah Madd Silah', () => {
    const held = buildSignal(1.04); // 600 ms
    const heldResult = maddResult(1.04);
    heldResult.path_word = [0, 0, 0, 0];
    enrichMaddWithAcoustics(heldResult, held, SR, {
        frameMs: 20,
        expectedText: 'فِيهِۥ',
    });
    const heldItem = heldResult.madd.items[0];
    assert.equal(heldItem.silah_madd, true);
    assert.equal(heldItem.acoustic.required_min_s, 0.45);
    assert.equal(heldItem.acoustic.required_max_s, 1.25);
    assert.equal(heldItem.verdict, 'pass', JSON.stringify(heldItem.acoustic));

    const rushed = buildSignal(0.88); // 440 ms — below the 0.45s minimum
    const rushedResult = maddResult(0.88);
    rushedResult.path_word = [0, 0, 0, 0];
    enrichMaddWithAcoustics(rushedResult, rushed, SR, {
        frameMs: 20,
        expectedText: 'عَلَيْهِۦ',
    });
    assert.equal(rushedResult.madd.items[0].verdict, 'weak');
    assert.equal(rushedResult.madd.items[0].verdict_reason, 'too_short');
});

test('decaying 4-second hold is measured in full and flagged too long', () => {
    const samples = makeSamples(5.0);
    fillSine(samples, 0.10, 0.20, 0.5);
    fillSine(samples, 0.20, 0.22, 0.05, 90);
    fillSine(samples, 0.22, 0.32, 0.5);
    fillSine(samples, 0.32, 0.34, 0.05, 90);
    fillSine(samples, 0.34, 0.42, 0.5);
    fillSine(samples, 0.42, 0.44, 0.05, 90);
    // Madd vowel held ~4 s while volume decays steadily (breath running out).
    const start = Math.round(0.44 * SR);
    const end = Math.round(4.44 * SR);
    for (let i = start; i < end; i++) {
        const t = (i - start) / SR;
        const amplitude = 0.5 * Math.exp(-t / 1.4) + 0.03;
        samples[i] += amplitude * Math.sin(2 * Math.PI * 140 * (i / SR));
    }
    const result = maddResult(4.44);
    result.madd.short_vowel_median_frames = 14; // Hadr baseline
    enrichMaddWithAcoustics(result, samples, SR, { frameMs: 20 });
    const item = result.madd.items[0];
    assert.ok(item.acoustic.held_s >= 3.5, JSON.stringify(item.acoustic));
    assert.equal(item.verdict, 'weak');
    assert.equal(item.verdict_reason, 'too_long');
    assert.ok(item.acoustic.start_s >= 0.3 && item.acoustic.start_s <= 0.6, JSON.stringify(item.acoustic));
    assert.ok(item.acoustic.end_s >= 4.0, JSON.stringify(item.acoustic));
});

test('brief breath dip inside a long hold does not split it', () => {
    const samples = makeSamples(3.0);
    fillSine(samples, 0.10, 0.20, 0.5);
    fillSine(samples, 0.20, 0.22, 0.05, 90);
    fillSine(samples, 0.22, 0.32, 0.5);
    fillSine(samples, 0.32, 0.34, 0.05, 90);
    fillSine(samples, 0.34, 0.42, 0.5);
    fillSine(samples, 0.42, 0.44, 0.05, 90);
    fillSine(samples, 0.44, 1.20, 0.5);
    fillSine(samples, 1.20, 1.35, 0.02, 90); // 150 ms breath dip
    fillSine(samples, 1.35, 2.44, 0.5);
    const result = maddResult(2.44, { class: 'muttasil', scoring: [4, 5, 6], count: { strict: 4 } });
    enrichMaddWithAcoustics(result, samples, SR, { frameMs: 20 });
    const item = result.madd.items[0];
    assert.ok(item.acoustic.held_s >= 1.9, JSON.stringify(item.acoustic));
    assert.equal(item.verdict, 'pass', JSON.stringify(item.acoustic));
});

test('abrupt level step into a quieter following sound ends the run (no tail inflation)', () => {
    const samples = makeSamples(2.2);
    fillSine(samples, 0.10, 0.20, 0.5);
    fillSine(samples, 0.20, 0.22, 0.05, 90);
    fillSine(samples, 0.22, 0.32, 0.5);
    fillSine(samples, 0.32, 0.34, 0.05, 90);
    fillSine(samples, 0.34, 0.42, 0.5);
    fillSine(samples, 0.42, 0.44, 0.05, 90);
    fillSine(samples, 0.44, 1.54, 0.5); // 1.10 s vowel
    fillSine(samples, 1.54, 1.84, 0.12, 90); // quieter sustained consonant (e.g. noon murmur)
    const result = maddResult(1.54);
    enrichMaddWithAcoustics(result, samples, SR, { frameMs: 20 });
    const item = result.madd.items[0];
    assert.equal(item.verdict, 'pass', JSON.stringify(item.acoustic));
    assert.ok(item.acoustic.held_s < 1.25, JSON.stringify(item.acoustic));
});

test('wave and dagger marks in one word apply per token, not per word', () => {
    const samples = makeSamples(2.4);
    fillSine(samples, 0.10, 0.20, 0.5);
    fillSine(samples, 0.20, 0.22, 0.05, 90);
    fillSine(samples, 0.22, 1.42, 0.5); // wave arm: 1.20 s
    fillSine(samples, 1.42, 1.46, 0.05, 90);
    fillSine(samples, 1.46, 1.52, 0.2, 300);
    fillSine(samples, 1.52, 1.54, 0.05, 90);
    fillSine(samples, 1.54, 2.14, 0.5); // dagger arm: 0.60 s
    const result = {
        path: [31, 34, 2, 34, 31],
        path_word: [0, 0, 0, 0, 0],
        spans: [[0, 5, 10], [1, 11, 71], [2, 73, 76], [3, 77, 107], [4, 107, 112]],
        madd: { short_vowel_median_frames: 5, items: [] },
        has_flags: false,
    };
    enrichMaddWithAcoustics(result, samples, SR, {
        frameMs: 20,
        expectedText: 'ءَآلْـَٔـٰنَ',
    });
    const byIndex = new Map(result.madd.items.map((item) => [item.i, item]));
    assert.equal(byIndex.get(1)?.wave_madd, true, JSON.stringify(result.madd.items));
    assert.equal(byIndex.get(1)?.acoustic?.required_min_s, 1.0);
    assert.equal(byIndex.get(3)?.dagger_madd, true, JSON.stringify(result.madd.items));
    assert.equal(byIndex.get(3)?.acoustic?.required_min_s, 0.45);
    assert.equal(byIndex.get(3)?.acoustic?.required_max_s, 1.25);
    assert.equal(byIndex.get(3)?.verdict, 'pass', JSON.stringify(byIndex.get(3)?.acoustic));
});

test('fimaa: fi (2) first and wave maa (4-6) second keep their own rules', () => {
    const samples = makeSamples(3.3);
    fillSine(samples, 0.10, 0.20, 0.5);
    fillSine(samples, 0.20, 0.22, 0.05, 90);
    fillSine(samples, 0.22, 0.32, 0.5);
    fillSine(samples, 0.32, 0.34, 0.05, 90);
    fillSine(samples, 0.34, 0.42, 0.5);
    fillSine(samples, 0.42, 0.44, 0.05, 90);
    fillSine(samples, 0.44, 1.08, 0.5); // فِي: 0.64 s
    fillSine(samples, 1.08, 1.10, 0.05, 90);
    fillSine(samples, 1.10, 1.16, 0.5); // short meem vowel
    fillSine(samples, 1.16, 1.18, 0.05, 90);
    fillSine(samples, 1.18, 2.98, 0.5); // مَآ wave: 1.80 s
    const result = {
        path: [31, 35, 31, 34],
        path_word: [0, 0, 0, 0],
        spans: [[0, 5, 10], [1, 22, 54], [2, 55, 58], [3, 59, 149]],
        madd: { short_vowel_median_frames: 5, items: [] },
        has_flags: false,
    };
    enrichMaddWithAcoustics(result, samples, SR, { frameMs: 20, expectedText: 'فِيمَآ' });
    const byIndex = new Map(result.madd.items.map((item) => [item.i, item]));
    assert.equal(byIndex.get(1)?.wave_madd, false, JSON.stringify(result.madd.items));
    assert.equal(byIndex.get(1)?.acoustic?.required_min_s, 0.45);
    assert.equal(byIndex.get(1)?.acoustic?.required_max_s, 1.25);
    assert.equal(byIndex.get(1)?.verdict, 'pass', JSON.stringify(byIndex.get(1)?.acoustic));
    assert.equal(byIndex.get(3)?.wave_madd, true, JSON.stringify(result.madd.items));
    assert.equal(byIndex.get(3)?.acoustic?.required_min_s, 1.0);
    assert.equal(byIndex.get(3)?.verdict, 'pass', JSON.stringify(byIndex.get(3)?.acoustic));
});

test('verse-final madd + single consonant is arid lissukun (0.45-2.50s)', () => {
    const samples = makeSamples(2.2);
    fillSine(samples, 0.10, 0.20, 0.5);
    fillSine(samples, 0.20, 0.22, 0.05, 90);
    fillSine(samples, 0.22, 0.32, 0.5);
    fillSine(samples, 0.32, 0.34, 0.05, 90);
    fillSine(samples, 0.34, 0.42, 0.5);
    fillSine(samples, 0.42, 0.44, 0.05, 90);
    fillSine(samples, 0.44, 1.74, 0.5); // ii before final meem: 1.30 s
    fillSine(samples, 1.74, 1.94, 0.15, 120);
    const result = {
        path: [31, 33, 35, 25],
        path_word: [0, 0, 0, 0],
        spans: [[0, 5, 10], [1, 11, 16], [2, 22, 87], [3, 87, 97]],
        madd: { short_vowel_median_frames: 5, items: [] },
        has_flags: false,
    };
    enrichMaddWithAcoustics(result, samples, SR, { frameMs: 20, expectedText: 'عَظِيمٌ' });
    const item = result.madd.items.find((it) => it.i === 2);
    assert.equal(item?.arid_madd, true, JSON.stringify(result.madd.items));
    assert.equal(item?.acoustic?.required_min_s, 0.45);
    assert.equal(item?.acoustic?.required_max_s, 2.5);
    assert.equal(item?.verdict, 'pass', JSON.stringify(item?.acoustic));
});

test('strong waveform hold passes even when engine count disagrees', () => {
    const samples = buildSignal(1.04); // 600 ms hold
    const result = maddResult(1.04, { count: { strict: 4 }, flagged: { strict: true } });
    enrichMaddWithAcoustics(result, samples, SR, { frameMs: 20 });
    assert.equal(result.madd.items[0].verdict, 'pass');
    assert.equal(result.madd.items[0].flagged.model_strict, true);
});
