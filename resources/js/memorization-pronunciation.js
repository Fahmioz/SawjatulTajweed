import { TajweedClient } from '@quran-lab/tajweedformer';
import { evaluateTake, HEADS, END_PADDING_MS } from './quranlab-evaluate.js';
import { extractSiteFindings } from './quranlab-findings.js';

// Advisory site classes for Memorisation Mode: short-vowel changes (a / i / u),
// vowel deletion/insertion, vowel length and consonant differences. Qalqalah,
// Madd and Ghunnah stay in the Practice flow and are not part of this check.
const SITE_OPT_IN = [
    'vowel_sub',
    'vowel_del',
    'vowel_ins',
    'short_to_long',
    'long_to_short',
    'cons_sub',
    'cons_del',
];

const state = {
    client: null,
    model: null,
    error: null,
    initializing: null,
    ready: Promise.resolve(false),
    readyResolved: false,
    readyValue: false,
    capture: null,
    queue: Promise.resolve(),
};

async function checkOrigin(key) {
    const endpoint = new URL('https://api.quranlab.ai/v1/origin-check');
    endpoint.searchParams.set('key', key);
    const response = await fetch(endpoint, { headers: { Accept: 'application/json' } });
    const body = await response.json();

    if (!response.ok) throw new Error(`Origin check failed (HTTP ${response.status}).`);
    if (body.allowed !== true || body.why !== 'listed') {
        throw new Error(`This site origin is not approved (${body.why || 'not allowed'}).`);
    }
}

async function initialize() {
    const key = import.meta.env.VITE_QURANLAB_KEY;
    if (!key) {
        throw new Error('No QuranLab key is configured for this build.');
    }
    if (!state.client) {
        await checkOrigin(key);
        state.client = await TajweedClient.create({ key });
    }
    await state.client.prefetch();
    state.model = await state.client.model();

    if (!state.model.calibration || !state.model.reference) {
        throw new Error('The pronunciation check data is unavailable.');
    }
    return true;
}

function initializeSafely() {
    if (state.initializing) return state.initializing;

    state.readyResolved = false;
    state.readyValue = false;
    state.error = null;

    const attempt = initialize()
        .then((ready) => {
            state.readyResolved = true;
            state.readyValue = ready;
            return ready;
        })
        .catch((error) => {
            state.readyResolved = true;
            state.readyValue = false;
            state.error = error instanceof Error ? error.message : String(error);
            console.error('Memorisation pronunciation check initialization failed:', error);
            return false;
        })
        .finally(() => {
            state.initializing = null;
        });

    state.initializing = attempt;
    state.ready = attempt;
    return attempt;
}

// ── Microphone capture (one continuous AudioContext per memorisation session) ──

function beginCapture(stream) {
    stopCapture();
    const AudioContextClass = window.AudioContext || window.webkitAudioContext;
    if (!AudioContextClass) throw new Error('This browser does not support audio processing.');

    const context = new AudioContextClass({ sampleRate: 16000 });
    const source = context.createMediaStreamSource(stream);
    const processor = context.createScriptProcessor(4096, 1, 1);
    const mutedOutput = context.createGain();
    mutedOutput.gain.value = 0;

    const capture = {
        context,
        source,
        processor,
        mutedOutput,
        sampleRate: context.sampleRate || 16000,
        chunks: [],
        totalSamples: 0,
    };

    processor.onaudioprocess = (event) => {
        if (state.capture !== capture) return;
        const chunk = event.inputBuffer.getChannelData(0).slice();
        capture.chunks.push(chunk);
        capture.totalSamples += chunk.length;
    };

    source.connect(processor);
    processor.connect(mutedOutput);
    mutedOutput.connect(context.destination);
    context.resume().catch(() => {});

    state.capture = capture;
    return true;
}

function resetAyah() {
    if (!state.capture) return;
    state.capture.chunks = [];
    state.capture.totalSamples = 0;
}

function endAyah() {
    const capture = state.capture;
    if (!capture) return null;
    const chunks = capture.chunks;
    capture.chunks = [];
    capture.totalSamples = 0;

    if (!chunks.length) return null;
    const samples = new Float32Array(chunks.reduce((sum, chunk) => sum + chunk.length, 0));
    let offset = 0;
    for (const chunk of chunks) {
        samples.set(chunk, offset);
        offset += chunk.length;
    }
    return { samples, sampleRate: capture.sampleRate };
}

function stopCapture() {
    const capture = state.capture;
    state.capture = null;
    if (!capture) return;

    try { capture.processor.onaudioprocess = null; } catch (_) { /* ignore */ }
    try { capture.source.disconnect(); } catch (_) { /* ignore */ }
    try { capture.processor.disconnect(); } catch (_) { /* ignore */ }
    try { capture.mutedOutput.disconnect(); } catch (_) { /* ignore */ }
    if (capture.context && capture.context.state !== 'closed') {
        capture.context.close().catch(() => {});
    }
}

// Trim only trailing silence (keeping a natural 350 ms tail). If the student
// already started the next ayah during the speech-recognizer's final-result
// delay, this removes it whenever there was a pause at the ayah boundary.
function trimTrailingSilence(samples, sampleRate) {
    const frame = Math.max(1, Math.round(sampleRate * 0.02));
    const frames = Math.floor(samples.length / frame);
    if (frames < 2) return samples;

    const rms = new Float32Array(frames);
    let peak = 0;
    for (let f = 0; f < frames; f++) {
        let sum = 0;
        const start = f * frame;
        for (let i = 0; i < frame; i++) {
            const value = samples[start + i];
            sum += value * value;
        }
        const value = Math.sqrt(sum / frame);
        rms[f] = value;
        if (value > peak) peak = value;
    }

    const threshold = Math.max(0.003, peak * 0.04);
    let last = -1;
    for (let f = frames - 1; f >= 0; f--) {
        if (rms[f] >= threshold) {
            last = f;
            break;
        }
    }
    if (last < 0) return samples;

    const end = Math.min(samples.length, (last + 1) * frame + Math.round(sampleRate * 0.35));
    if (end >= samples.length) return samples;
    return samples.slice(0, end);
}

// ── Per-ayah QuranLab check ─────────────────────────────────────────────────

async function analyzeAyahNow(info) {
    const ayah = info.ayah;
    const unavailable = (reason) => ({
        status: 'unavailable',
        reason,
        ayah,
        findings: [],
        model_id: state.model?.id ?? null,
        model_version: state.model?.version ?? null,
        result: null,
    });

    await state.ready;
    if (!state.readyResolved || !state.readyValue || !state.model) {
        return unavailable(state.error || 'Pronunciation checker is not ready right now.');
    }
    if (!info.samples || !info.samples.length) {
        return unavailable('No audio was captured for this ayah.');
    }
    const sampleRate = info.sampleRate || 16000;
    if (info.samples.length < sampleRate * 0.25) {
        return unavailable('The recording for this ayah was too short to check.');
    }

    let session = null;
    try {
        const trimmed = trimTrailingSilence(info.samples, sampleRate);
        const padding = new Float32Array(Math.round(sampleRate * END_PADDING_MS / 1000));

        session = state.model.session({ sampleRate, heads: HEADS });
        if (Number.isInteger(info.surah) && info.surah >= 1 && info.surah <= 114
            && Number.isInteger(ayah) && ayah >= 1) {
            try {
                session.reportRecited(info.surah, ayah, ayah);
            } catch (error) {
                // Reporting is optional telemetry; never let it leak the session.
                console.warn('Quran Lab reportRecited failed; continuing without it.', error);
            }
        }

        for (let offset = 0; offset < trimmed.length; offset += 4096) {
            session.push(trimmed.slice(offset, Math.min(offset + 4096, trimmed.length)));
        }
        if (padding.length) session.push(padding);
        const heads = await session.finish();
        session = null;

        // Site-class checks need no acoustic gating, so audio is null here:
        // no custom Madd/Qalqalah/Ghunnah layer is applied in Memorisation Mode.
        const report = await evaluateTake({
            model: state.model,
            heads,
            info: {
                surah: info.surah,
                ayahFrom: ayah,
                ayahTo: ayah,
                expectedText: info.expectedText || '',
            },
            audio: null,
            optIn: SITE_OPT_IN,
            maxAyahRange: 1,
            set: 'strict',
            heardText: '',
        });

        const result = report.result;
        const findings = result
            ? extractSiteFindings(result, {
                set: 'strict',
                expectedText: info.expectedText || '',
                displayWords: info.displayWords || [],
            })
            : [];

        return {
            ...report,
            ayah,
            findings,
            checked: {
                sites: Boolean(result?.validation?.sites),
                classes: [...SITE_OPT_IN],
            },
        };
    } catch (error) {
        if (session) {
            try { await session.cancel?.(); } catch (_) { /* ignore */ }
        }
        console.error('Memorisation pronunciation check failed:', error);
        return unavailable(error instanceof Error ? error.message : 'Pronunciation check failed.');
    }
}

function analyzeAyah(info) {
    // The SDK allows one open session at a time; serialise analyses so a fast
    // student continuing to the next ayah cannot overlap two sessions.
    const run = () => analyzeAyahNow(info);
    const next = state.queue.then(run, run);
    state.queue = next.catch(() => {});
    return next;
}

const api = {
    get ready() { return state.ready; },
    get error() { return state.error; },
    get modelInfo() {
        return state.model
            ? { id: state.model.id, version: state.model.version }
            : null;
    },
    retry: initializeSafely,
    beginCapture,
    resetAyah,
    endAyah,
    stopCapture,
    analyzeAyah,
};

state.ready = initializeSafely();
window.MemorizationPronunciation = api;
