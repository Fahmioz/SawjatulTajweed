import { TajweedClient } from '@quran-lab/tajweedformer';
import { judgeTake } from './quranlab-engine.js';

const panel = document.getElementById('quranLabRecitation');
const status = document.getElementById('quranLabStatus');
const heard = document.getElementById('quranLabHeard');
const resultElement = document.getElementById('quranLabResult');
const sampleButton = document.getElementById('quranLabSample');
const debugPanel = document.getElementById('quranLabDebug');
const diagnosis = document.getElementById('quranLabDiagnosis');
const HEADS = ['log_probs', 'inter1_log_probs', 'timing_log_probs', 'attr_qalqalah', 'gem'];
const END_PADDING_MS = 150;
const OPT_IN = [
    'vowel_sub', 'vowel_del', 'vowel_ins', 'short_to_long', 'long_to_short',
    'cons_sub', 'cons_del', 'madd', 'qalqalah', 'gemination', 'word',
];

const state = {
    client: null,
    model: null,
    active: null,
    report: null,
    heardText: '',
    ready: Promise.resolve(false),
    readyResolved: false,
    readyValue: false,
};

function setStatus(message) {
    if (status) status.textContent = message;
}

function showFailure(label, error) {
    setStatus('Recitation feedback is unavailable right now. You can still save your recording.');
    console.error(`Quran Lab ${label.toLowerCase()}:`, error);
}

function setHeardText(text, callback) {
    if (typeof text !== 'string') return;
    state.heardText = text;
    if (heard) heard.textContent = text;
    callback?.(text);
}

function onChunk(callback) {
    return (chunk) => {
        const text = chunk?.decoded?.text;
        if (typeof text === 'string') setHeardText(text, callback);
    };
}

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
    if (!panel) return false;
    const key = import.meta.env.VITE_QURANLAB_KEY;
    if (!key) {
        setStatus('Recitation feedback is not set up on this page. You can still save your recording.');
        return false;
    }

    setStatus('Preparing your recitation feedback…');
    await checkOrigin(key);
    state.client = await TajweedClient.create({ key });
    setStatus('Getting the recitation checker ready…');
    await state.client.prefetch();
    state.model = await state.client.model();

    if (!state.model.calibration || !state.model.reference) {
        throw new Error('The recitation feedback data is unavailable.');
    }
    if (sampleButton && debugPanel && import.meta.env.DEV) {
        sampleButton.hidden = false;
        debugPanel.hidden = false;
    }
    setStatus('Ready to check your recitation.');
    return true;
}

function audioContext() {
    const AudioContextClass = window.AudioContext || window.webkitAudioContext;
    if (!AudioContextClass) throw new Error('This browser does not support audio processing.');
    return new AudioContextClass({ sampleRate: 16000 });
}

function createSession(info, callback, sampleRate) {
    const session = state.model.session({
        sampleRate,
        heads: HEADS,
        onChunk: onChunk(callback),
    });
    if (Number.isInteger(info.surah) && Number.isInteger(info.ayahFrom) && info.ayahFrom === info.ayahTo) {
        session.reportRecited(info.surah, info.ayahFrom, info.ayahTo);
    }
    return session;
}

function baseReport(statusValue, reason = null) {
    return {
        status: statusValue,
        reason,
        model_id: state.model?.id ?? null,
        model_version: state.model?.version ?? null,
        heard_text: state.heardText,
        calibration_sha256: state.model?.calibration?.sha256 ?? null,
        result: null,
    };
}

async function evaluate(heads, info) {
    if (!Number.isInteger(info.surah) || !Number.isInteger(info.ayahFrom)
        || !Number.isInteger(info.ayahTo) || info.ayahFrom !== info.ayahTo) {
        return baseReport('heard-only', 'Record one verse at a time to receive recitation feedback.');
    }

    const reference = state.model.reference;
    await reference.fetch();
    const [units, words] = await Promise.all([
        reference.units(info.surah, info.ayahFrom),
        reference.words(info.surah, info.ayahFrom),
    ]);
    const lengthening = [];
    const geminate = [];
    for (const word of words) {
        word.flags.forEach((flags, index) => {
            if (flags.geminate) geminate.push(word.offset + index);
        });
        for (const madd of word.madd) {
            lengthening.push({
                unit: word.offset + madd.unit,
                class: madd.maddClass,
                scoring: madd.accepted,
                aared_at_stop: false,
            });
        }
    }

    const input = {
        units: [...units.units],
        words: [...units.words],
        lengthening,
        geminate,
    };
    const calibration = {
        ...state.model.calibration.json,
        sha256: state.model.calibration.sha256,
    };
    const result = judgeTake({
        heads,
        calibration,
        contextName: state.model.defaultContext,
        input,
        tokens: state.model.tokens,
        set: 'strict',
        optIn: OPT_IN,
    });

    return {
        ...baseReport('judged'),
        context: state.model.defaultContext,
        validation: 'unverified',
        result,
    };
}

async function finish(active) {
    active.session.push(new Float32Array(Math.round(active.context.sampleRate * END_PADDING_MS / 1000)));
    const heads = await active.session.finish();
    if (active.context) await active.context.close();
    const report = await evaluate(heads, active.info);
    report.heard_text = state.heardText;
    state.report = report;
    if (resultElement) renderResult(report, resultElement);
    setStatus(report.status === 'judged'
        ? 'Your recitation check is ready. Review the notes below.'
        : 'Your recording is ready, but feedback is not available for this take.');
    return report;
}

async function start(stream, info, callback) {
    state.report = null;
    state.heardText = '';
    if (heard) heard.textContent = '';
    if (resultElement) resultElement.replaceChildren();

    if (!state.readyResolved || !state.readyValue || !state.model) {
        const report = baseReport('unavailable', 'Recitation feedback is not ready right now.');
        state.report = report;
        if (resultElement) renderResult(report, resultElement);
        setStatus('Recitation feedback is unavailable right now. You can still save your recording.');
        return report;
    }
    if (state.active) throw new Error('A Quran Lab take is already running.');

    const context = audioContext();
    await context.resume();
    const session = createSession(info, callback, context.sampleRate);
    const source = context.createMediaStreamSource(stream);
    const processor = context.createScriptProcessor(4096, 1, 1);
    const mutedOutput = context.createGain();
    mutedOutput.gain.value = 0;
    processor.onaudioprocess = (event) => {
        session.push(event.inputBuffer.getChannelData(0).slice());
    };
    source.connect(processor);
    processor.connect(mutedOutput);
    mutedOutput.connect(context.destination);
    state.active = { session, context, source, processor, mutedOutput, info };
    setStatus('Listening to your recitation…');
    return null;
}

async function startSafely(stream, info, callback) {
    try {
        return await start(stream, info, callback);
    } catch (error) {
        showFailure('recording check unavailable', error);
        state.report = baseReport('unavailable', 'Recitation feedback is unavailable right now.');
        return state.report;
    }
}

async function stop() {
    const active = state.active;
    if (!active) return state.report || baseReport('unavailable', 'No Quran Lab take was recorded.');
    state.active = null;
    active.processor.onaudioprocess = null;
    active.source.disconnect();
    active.processor.disconnect();
    active.mutedOutput.disconnect();
    setStatus('Finishing your recitation check…');

    try {
        return await finish(active);
    } catch (error) {
        if (active.context && active.context.state !== 'closed') await active.context.close();
        showFailure('judgment unavailable', error);
        const report = baseReport('unavailable', 'We could not finish the recitation check.');
        state.report = report;
        if (resultElement) renderResult(report, resultElement);
        return report;
    }
}

async function analyzeBlob(blob, info, callback) {
    if (!state.readyResolved || !state.readyValue || !state.model) {
        const report = baseReport('unavailable', 'Recitation feedback is not ready right now.');
        state.report = report;
        if (resultElement) renderResult(report, resultElement);
        setStatus('Recitation feedback is unavailable right now. You can still save your recording.');
        return report;
    }

    let context;
    try {
        context = audioContext();
        const buffer = await context.decodeAudioData(await blob.arrayBuffer());
        const session = createSession(info, callback, context.sampleRate);
        const samples = new Float32Array(buffer.length);
        for (let channel = 0; channel < buffer.numberOfChannels; channel++) {
            const channelSamples = buffer.getChannelData(channel);
            for (let index = 0; index < samples.length; index++) {
                samples[index] += channelSamples[index] / buffer.numberOfChannels;
            }
        }
        for (let offset = 0; offset < samples.length; offset += 4096) {
            session.push(samples.slice(offset, Math.min(offset + 4096, samples.length)));
        }
        const report = await finish({ session, context, info });
        return report;
    } catch (error) {
        if (context && context.state !== 'closed') await context.close();
        showFailure('file check unavailable', error);
        const report = baseReport('unavailable', error instanceof Error ? error.message : String(error));
        state.report = report;
        if (resultElement) renderResult(report, resultElement);
        return report;
    }
}

function renderResult(report, target) {
    target.replaceChildren();
    const heading = document.createElement('strong');
    const message = document.createElement('p');
    if (report.status !== 'judged' || !report.result) {
        heading.textContent = 'Recitation feedback is unavailable';
        message.textContent = report.status === 'heard-only'
            ? 'Record one verse at a time to receive feedback.'
            : 'We could not check this recitation. You can still save your recording.';
        target.append(heading, message);
        return;
    }

    const result = report.result;
    const findings = [];
    for (const site of result.sites) {
        for (const category of site.flagged.strict?.classes || []) {
            findings.push(`A possible pronunciation difference was noticed at position ${site.i + 1}: ${category.replaceAll('_', ' ')}.`);
        }
    }
    for (const item of result.madd.items) {
        if (item.flagged.strict) findings.push(`The length of a madd may need review near position ${item.i + 1}.`);
    }
    for (const item of result.qalqalah) {
        if (item.flagged.strict) findings.push(`A Qalqalah bounce may need practice near position ${item.i + 1}.`);
    }
    for (const item of result.gemination) {
        if (item.flagged.strict) findings.push(`A doubled letter may need review near position ${item.i + 1}.`);
    }
    for (const item of result.words) {
        if (item.flagged.strict) findings.push(`Word ${item.i + 1} may need another listen.`);
    }

    heading.textContent = 'Recitation feedback';
    message.textContent = findings.length
        ? `${findings.length} place(s) to review.`
        : 'No issue was flagged by this check. That does not confirm every sound was recited correctly.';
    target.append(heading, message);
    if (findings.length) {
        const list = document.createElement('ul');
        for (const finding of findings) {
            const item = document.createElement('li');
            item.textContent = finding;
            list.append(item);
        }
        target.append(list);
    }
    const note = document.createElement('p');
    note.textContent = 'Use these notes for practice. Ask your teacher if you are unsure.';
    target.append(note);
}

async function showDiagnosis() {
    try {
        const report = await state.client.diagnose();
        if (diagnosis) {
            diagnosis.textContent = JSON.stringify(report, null, 2);
            diagnosis.hidden = false;
        }
        console.info('Quran Lab diagnosis:', report);
    } catch (error) {
        if (diagnosis) {
            diagnosis.textContent = `Diagnosis failed: ${error instanceof Error ? error.message : String(error)}`;
            diagnosis.hidden = false;
        }
        console.error('Quran Lab diagnosis failed:', error);
    }
}

async function playSampleClip() {
    if (!(await state.ready) || !state.model) return;
    const clip = state.model.sampleClips[0];
    if (!clip) {
        setStatus('No example recording is available.');
        return;
    }
    sampleButton.disabled = true;
    state.heardText = '';
    if (heard) heard.textContent = '';
    try {
        const session = await state.model.listen({ from: clip, heads: HEADS, onChunk: onChunk() });
        setStatus('Playing an example recording…');
        await session.finish();
        setStatus('Example recording complete. No feedback was made.');
        await showDiagnosis();
    } catch (error) {
        showFailure('sample clip failed', error);
    } finally {
        sampleButton.disabled = false;
    }
}

const api = {
    ready: null,
    start: startSafely,
    stop,
    analyzeBlob,
    getReport: () => state.report,
    renderResult,
    clear() {
        state.report = null;
        state.heardText = '';
        if (heard) heard.textContent = '';
        if (resultElement) resultElement.replaceChildren();
    },
};

api.ready = state.ready = initialize()
    .then((ready) => {
        state.readyResolved = true;
        state.readyValue = ready;
        return ready;
    })
    .catch((error) => {
        state.readyResolved = true;
        showFailure('initialization failed', error);
        return false;
    });

sampleButton?.addEventListener('click', playSampleClip);
window.QuranLabRecitation = api;
