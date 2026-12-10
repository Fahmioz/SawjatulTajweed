import assert from 'node:assert/strict';
import { test } from 'node:test';
import {
    analyzeQalqalahBursts,
    enrichQalqalahWithAcoustics,
} from '../resources/js/qalqalah-acoustic.js';

const SR = 16000;
const FRAME_MS = 20;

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

function fillNoise(samples, startS, endS, amplitude) {
    const start = Math.round(startS * SR);
    const end = Math.min(samples.length, Math.round(endS * SR));
    let seed = 123456789;
    for (let i = start; i < end; i++) {
        seed = (seed * 1103515245 + 12345) & 0x7fffffff;
        samples[i] += amplitude * ((seed / 0x7fffffff) * 2 - 1);
    }
}

// Token path: [أَ, بْ, رَ] — units 0..2. The ب span is 0.40–0.60 s, ر starts 0.60 s.
const SPANS = [[0, 0, 20], [1, 20, 30], [2, 30, 60]];
const ITEMS = [{ i: 1, p_burst: 0.9, flagged: { strict: false } }];

function verdictFor(samples) {
    const verdicts = analyzeQalqalahBursts(samples, SR, {
        spans: SPANS,
        items: ITEMS,
        frameMs: FRAME_MS,
    });
    return verdicts.get(1);
}

test('released burst after a closure passes', () => {
    const samples = makeSamples();
    fillSine(samples, 0.0, 0.40, 0.5);          // preceding vowel
    fillSine(samples, 0.40, 0.52, 0.02);        // closure (near silence)
    fillNoise(samples, 0.52, 0.56, 0.45);       // release burst
    fillSine(samples, 0.56, 0.60, 0.25, 110);   // release tail
    fillSine(samples, 0.60, 1.0, 0.3, 120);     // next consonant ر
    const verdict = verdictFor(samples);
    assert.equal(verdict.available, true);
    assert.equal(verdict.passed, true, JSON.stringify(verdict));
    assert.equal(verdict.reason, 'release_burst_detected');
    assert.ok(verdict.closure_drop_db >= 6, JSON.stringify(verdict));
    assert.ok(verdict.rebound_db >= 7, JSON.stringify(verdict));
});

test('flat, unreleased stop into the next consonant is flagged', () => {
    const samples = makeSamples();
    fillSine(samples, 0.0, 0.40, 0.5);
    // ب decays flatly into ر — no closure dip-and-burst inside the span.
    for (let t = 0.40; t < 0.60; t += 1 / SR) {
        const index = Math.round(t * SR);
        const decay = 0.5 - (t - 0.40) * 1.4; // 0.5 -> 0.22
        samples[index] += Math.max(0.12, decay) * Math.sin(2 * Math.PI * 130 * t);
    }
    fillSine(samples, 0.60, 1.0, 0.45, 120);
    const verdict = verdictFor(samples);
    assert.equal(verdict.available, true);
    assert.equal(verdict.passed, false, JSON.stringify(verdict));
});

test('swallowed stop with no closure is flagged', () => {
    const samples = makeSamples();
    fillSine(samples, 0.0, 0.40, 0.5);
    fillSine(samples, 0.40, 0.60, 0.42, 135);   // continuous voicing, no dip
    fillSine(samples, 0.60, 1.0, 0.4, 120);
    const verdict = verdictFor(samples);
    assert.equal(verdict.passed, false, JSON.stringify(verdict));
    assert.equal(verdict.reason, 'no_closure_swallowed');
});

test('burst that only arrives with the next consonant is flagged', () => {
    const samples = makeSamples();
    fillSine(samples, 0.0, 0.40, 0.5);
    fillSine(samples, 0.40, 0.60, 0.02);        // closure, no release in span
    fillSine(samples, 0.60, 0.72, 0.15, 120);   // next consonant starts quietly
    fillNoise(samples, 0.72, 0.78, 0.6);        // late burst, after next unit
    const verdict = verdictFor(samples);
    assert.equal(verdict.passed, false, JSON.stringify(verdict));
});

test('enrichment requires identity plus burst and raises strict flag', () => {
    const samples = makeSamples();
    fillSine(samples, 0.0, 0.40, 0.5);
    fillSine(samples, 0.40, 0.52, 0.02);
    fillNoise(samples, 0.52, 0.56, 0.45);
    fillSine(samples, 0.56, 1.0, 0.3, 120);

    const result = {
        path: [31, 9, 31],
        path_word: [0, 0, 0],
        spans: SPANS,
        sites: [{ i: 1, flagged: { strict: { classes: [] } } }],
        qalqalah: [{ i: 1, p_burst: 0.9, flagged: { strict: false } }],
        has_flags: false,
    };
    enrichQalqalahWithAcoustics(result, samples, SR, { frameMs: FRAME_MS });
    assert.equal(result.qalqalah[0].verdict, 'pass');
    assert.equal(result.qalqalah[0].flagged.strict, false);
    assert.equal(result.acoustic_qalqalah.passed, 1);

    // Same waveform, but the site says the consonant was substituted -> weak.
    const result2 = {
        path: [31, 9, 31],
        path_word: [0, 0, 0],
        spans: SPANS,
        sites: [{ i: 1, flagged: { strict: { classes: ['cons_sub'] } } }],
        qalqalah: [{ i: 1, p_burst: 0.9, flagged: { strict: false } }],
        has_flags: false,
    };
    enrichQalqalahWithAcoustics(result2, samples, SR, { frameMs: FRAME_MS });
    assert.equal(result2.qalqalah[0].verdict, 'weak');
    assert.equal(result2.qalqalah[0].verdict_reason, 'consonant_not_confirmed');
    assert.equal(result2.qalqalah[0].flagged.strict, true);
});

test('light voiced bounce passes with model agreement, fails without it', () => {
    const samples = makeSamples();
    fillSine(samples, 0.0, 0.40, 0.5);
    fillSine(samples, 0.40, 0.52, 0.16, 90);    // voiced closure bar (ب)
    fillNoise(samples, 0.52, 0.545, 0.30);      // modest release burst
    fillSine(samples, 0.545, 0.60, 0.20, 110);
    fillSine(samples, 0.60, 1.0, 0.3, 120);

    const verdict = verdictFor(samples);
    assert.equal(verdict.available, true);
    assert.equal(verdict.moderate, true, JSON.stringify(verdict));

    const base = () => ({
        path: [31, 9, 31],
        path_word: [0, 0, 0],
        spans: SPANS,
        sites: [{ i: 1, flagged: { strict: { classes: [] } } }],
        qalqalah: [{ i: 1, p_burst: 0.9, flagged: { strict: false } }],
        has_flags: false,
    });

    const agreed = base();
    enrichQalqalahWithAcoustics(agreed, samples, SR, { frameMs: FRAME_MS });
    assert.equal(agreed.qalqalah[0].verdict, 'pass', JSON.stringify(agreed.qalqalah[0].acoustic));

    const disagreed = base();
    disagreed.qalqalah[0].p_burst = 0.1;
    disagreed.qalqalah[0].flagged.strict = true;
    enrichQalqalahWithAcoustics(disagreed, samples, SR, { frameMs: FRAME_MS });
    assert.equal(disagreed.qalqalah[0].verdict, 'weak');
    assert.equal(disagreed.qalqalah[0].verdict_reason, 'model_burst_weak');
});

test('word-final bounce before trailing silence is detected', () => {
    const samples = makeSamples();
    fillSine(samples, 0.0, 0.40, 0.5);
    fillSine(samples, 0.40, 0.52, 0.02);        // closure
    fillNoise(samples, 0.52, 0.545, 0.30);      // release burst
    fillSine(samples, 0.545, 0.56, 0.15, 110);
    fillSine(samples, 0.56, 1.2, 0.0008, 90);   // trailing silence, lower than closure

    const verdicts = analyzeQalqalahBursts(samples, SR, {
        spans: [[0, 0, 20], [1, 20, 35], [2, 35, 60]],
        items: [{ i: 1, p_burst: 0.9, flagged: { strict: false } }],
        frameMs: FRAME_MS,
    });
    const verdict = verdicts.get(1);
    assert.equal(verdict.moderate, true, JSON.stringify(verdict));
    assert.ok(verdict.burst_s < 0.58, JSON.stringify(verdict));
});

test('model pass with flat waveform is still flagged weak', () => {
    const samples = makeSamples();
    fillSine(samples, 0.0, 0.40, 0.5);
    fillSine(samples, 0.40, 0.60, 0.42, 135); // recognised word, no bounce
    fillSine(samples, 0.60, 1.0, 0.4, 120);

    const result = {
        path: [31, 9, 31],
        path_word: [0, 0, 0],
        spans: SPANS,
        sites: [{ i: 1, flagged: { strict: { classes: [] } } }],
        qalqalah: [{ i: 1, p_burst: 0.95, flagged: { strict: false } }],
        has_flags: false,
    };
    enrichQalqalahWithAcoustics(result, samples, SR, { frameMs: FRAME_MS });
    assert.equal(result.qalqalah[0].verdict, 'weak');
    assert.equal(result.qalqalah[0].flagged.strict, true);
    assert.equal(result.qalqalah[0].flagged.model_strict, false);
    assert.equal(result.has_flags, true);
});
