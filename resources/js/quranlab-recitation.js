import { TajweedClient } from '@quran-lab/tajweedformer';
import { judgeTake } from './quranlab-engine.js';
import { enrichQalqalahWithAcoustics } from './qalqalah-acoustic.js';
import { enrichMaddWithAcoustics } from './madd-acoustic.js';
import { enrichGhunnahWithAcoustics } from './ghunnah-acoustic.js';

const panel = document.getElementById('quranLabRecitation');
const status = document.getElementById('quranLabStatus');
const heard = document.getElementById('quranLabHeard');
const resultElement = document.getElementById('quranLabResult');
const retryButton = document.getElementById('quranLabRetry');
const retryHint = document.getElementById('quranLabRetryHint');
const sampleButton = document.getElementById('quranLabSample');
const debugPanel = document.getElementById('quranLabDebug');
const diagnosis = document.getElementById('quranLabDiagnosis');
const HEADS = ['log_probs', 'inter1_log_probs', 'timing_log_probs', 'attr_qalqalah', 'attr_ghunna', 'gem'];
const END_PADDING_MS = 150;
const OPT_IN = ['qalqalah', 'madd'];
const MAX_AYAH_RANGE = 50; // longest assignment range we judge in one take

const state = {
    client: null,
    model: null,
    active: null,
    starting: false,
    finishing: null,
    initializing: null,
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

function heardTextGroups(text) {
    const words = String(text || '').trim().split(/\s+/).filter(Boolean);
    if (!words.length) return [];

    const groups = [];
    let current = [];

    for (const word of words) {
        const candidate = [...current, word].join(' ');
        if (current.length && (current.length >= 3 || candidate.length > 18)) {
            groups.push(current);
            current = [word];
        } else {
            current.push(word);
        }
    }
    if (current.length) groups.push(current);

    // Keep the final line balanced instead of leaving a lone short fragment.
    if (groups.length > 1 && groups[groups.length - 1].join('').length <= 3) {
        groups[groups.length - 2].push(...groups.pop());
    }

    return groups;
}

function setHeardText(text, callback) {
    if (typeof text !== 'string') return;
    state.heardText = text;

    if (heard) {
        heard.replaceChildren();
        for (const words of heardTextGroups(text)) {
            const span = document.createElement('span');
            span.className = 'quranlab-heard-group';
            span.dir = 'rtl';
            span.textContent = words.join(' ');
            heard.appendChild(span);
        }
    }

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
    if (key) {
        // Fingerprint only (never the full key): the correct portal app
        // (web:local:kqxpomzvdcgu) ends with the tail shown for the VITE key.
        console.debug('[QuranLab] key fingerprint', `${key.slice(0, 3)}…${key.slice(-4)}`, 'appMatch=', key.includes('kqxpomzvdcgu'));
    }
    if (!key) {
        setStatus('Recitation feedback is not set up on this page. You can still save your recording.');
        return false;
    }

    setStatus('Preparing your recitation feedback…');
    if (!state.client) {
        await checkOrigin(key);
        state.client = await TajweedClient.create({ key });
    }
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
    if (Number.isInteger(info.surah) && info.surah >= 1 && info.surah <= 114
        && Number.isInteger(info.ayahFrom) && Number.isInteger(info.ayahTo)
        && info.ayahFrom >= 1 && info.ayahFrom <= info.ayahTo) {
        try {
            session.reportRecited(info.surah, info.ayahFrom, info.ayahTo);
        } catch (error) {
            // Reporting is optional telemetry; never let it leak the session.
            console.warn('Quran Lab reportRecited failed; continuing without it.', error);
        }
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

async function evaluate(heads, info, audio = null) {
    if (!Number.isInteger(info.surah) || info.surah < 1 || info.surah > 114
        || !Number.isInteger(info.ayahFrom) || !Number.isInteger(info.ayahTo)
        || info.ayahFrom < 1 || info.ayahFrom > info.ayahTo
        || info.ayahTo - info.ayahFrom + 1 > MAX_AYAH_RANGE) {
        return baseReport('heard-only', 'This assignment does not have a recognized surah and verse range for automated checking.');
    }

    const reference = state.model.reference;
    await reference.fetch();
    // Concatenate the reference units of every ayah in the range (word
    // indexes offset per ayah) so one judged take can span a whole
    // assignment, exactly like the single-verse practice flow.
    async function buildInput(from, to) {
        const built = { units: [], words: [] };
        let wordOffset = 0;
        for (let ayah = from; ayah <= to; ayah++) {
            const units = await reference.units(info.surah, ayah);
            built.units.push(...units.units);
            built.words.push(...units.words.map((word) => (typeof word === 'number' ? word + wordOffset : word)));
            const numericWords = units.words.filter((word) => typeof word === 'number');
            wordOffset += units.wordCount ?? (numericWords.length ? Math.max(...numericWords) + 1 : 0);
        }
        return built;
    }
    const calibration = {
        ...state.model.calibration.json,
        sha256: state.model.calibration.sha256,
    };
    let result;
    try {
        const fullInput = await buildInput(info.ayahFrom, info.ayahTo);
        // Long verses: per-site/per-word alternative scoring recomputes
        // full-path likelihoods and can freeze the page. For long takes,
        // skip the word readout and score sites only at Qalqalah
        // consonants (needed for identity) — Madd/Qalqalah/Ghunnah results
        // are unaffected.
        const normalizedPath = fullInput.units.filter((unit) => unit !== 1);
        const timingHeadForLength = heads.get ? heads.get('timing_log_probs') : heads.timing_log_probs;
        const isLongTake = normalizedPath.length > 140 || (timingHeadForLength?.frames ?? 0) > 1500;
        const qalqalahLetters = new Set([3, 6, 9, 17, 22]);
        const sitesForUnits = isLongTake
            ? normalizedPath
                .map((token, index) => (qalqalahLetters.has(token) ? index : -1))
                .filter((index) => index >= 0)
            : undefined;
        result = judgeTake({
            heads,
            calibration,
            contextName: state.model.defaultContext,
            input: fullInput,
            tokens: state.model.tokens,
            set: 'strict',
            optIn: OPT_IN,
            skipWordReadout: isLongTake,
            sitesForUnits,
        });
    } catch (rangeError) {
        if (info.ayahTo <= info.ayahFrom) throw rangeError;
        // A multi-ayah failure must not lose the whole check: fall back to
        // judging the first ayah and say so in the report.
        console.warn('Multi-ayah judging failed; falling back to the first ayah.', rangeError);
        result = judgeTake({
            heads,
            calibration,
            contextName: state.model.defaultContext,
            input: await buildInput(info.ayahFrom, info.ayahFrom),
            tokens: state.model.tokens,
            set: 'strict',
            optIn: OPT_IN,
        });
        result.fallback_ayahs = [info.ayahFrom, info.ayahTo];
    }

    // Gate Qalqalah on the waveform: a recognised consonant only passes when
    // the take also shows a closure dip followed by a release burst before the
    // next unit. Frame timing is derived from the timing head so the spans
    // line up with the retained samples.
    if (audio?.samples?.length) {
        const timingHead = heads.get ? heads.get('timing_log_probs') : heads.timing_log_probs;
        const derivedFrameMs = timingHead?.frames
            ? ((audio.samples.length / audio.sampleRate) * 1000) / timingHead.frames
            : 20;
        const frameMs = Number.isFinite(timingHead?.frameMs)
            ? timingHead.frameMs
            : derivedFrameMs >= 5 && derivedFrameMs <= 60 ? derivedFrameMs : 20;
        // Acoustic enrichment is best-effort: a failure here must never
        // discard the judged result.
        try {
            enrichQalqalahWithAcoustics(result, audio.samples, audio.sampleRate, {
                frameMs,
                enabled: (calibration.contexts[state.model.defaultContext].qalqalah?.status ?? 'off') !== 'off',
            });
        } catch (error) {
            console.error('Qalqalah acoustic check failed; keeping model result.', error);
        }
        try {
            enrichMaddWithAcoustics(result, audio.samples, audio.sampleRate, {
                frameMs,
                expectedText: info.expectedText || info.tajweedText || '',
                enabled: (calibration.contexts[state.model.defaultContext].madd?.status ?? 'off') !== 'off',
            });
        } catch (error) {
            console.error('Madd acoustic check failed; keeping model result.', error);
        }
        try {
            enrichGhunnahWithAcoustics(result, audio.samples, audio.sampleRate, {
                frameMs,
                expectedText: info.expectedText || info.tajweedText || '',
                ghunnaHead: heads.get ? heads.get('attr_ghunna') : heads.attr_ghunna,
                enabled: (calibration.contexts[state.model.defaultContext].madd?.status ?? 'off') !== 'off',
            });
        } catch (error) {
            console.error('Ghunnah acoustic check failed; keeping model result.', error);
        }
    }

    return {
        ...baseReport('judged'),
        context: state.model.defaultContext,
        validation: 'unverified',
        expected_text: info.expectedText || info.tajweedText || '',
        check_status: {
            qalqalah: calibration.contexts[state.model.defaultContext].qalqalah?.status ?? 'off',
            qalqalah_acoustic: result.acoustic_qalqalah?.available ? 'verified' : 'unavailable',
            madd: calibration.contexts[state.model.defaultContext].madd?.status ?? 'off',
            madd_acoustic: result.acoustic_madd?.available ? 'verified' : 'unavailable',
            ghunnah_acoustic: result.acoustic_ghunnah?.available ? 'verified' : 'unavailable',
        },
        result,
    };
}

async function finish(active) {
    const sampleRate = active.sampleRate || active.context?.sampleRate || 16000;
    const padding = new Float32Array(Math.round(sampleRate * END_PADDING_MS / 1000));
    active.session.push(padding);
    const heads = await active.session.finish();
    if (active.context) await active.context.close();

    // Reassemble the exact mono samples that produced the heads so the
    // acoustic Qalqalah check measures the same timeline the spans came from.
    const chunks = [...(active.chunks || []), padding];
    const totalLength = chunks.reduce((sum, chunk) => sum + chunk.length, 0);
    const samples = new Float32Array(totalLength);
    let offset = 0;
    for (const chunk of chunks) {
        samples.set(chunk, offset);
        offset += chunk.length;
    }

    const report = await evaluate(heads, active.info, { samples, sampleRate });
    report.heard_text = state.heardText;
    state.report = report;
    if (resultElement) renderResult(report, resultElement);
    setStatus(report.status === 'judged'
        ? 'Your recitation check is ready. Review the notes below.'
        : 'Your recording is ready, but feedback is not available for this take.');
    return report;
}

async function start(stream, info, callback) {
    if (state.starting || state.active) {
        throw new Error('A Quran Lab take is already running.');
    }
    state.starting = true;
    try {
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

        // A previous take may still be finishing (e.g. Stop → Delete →
        // Record again quickly). The SDK allows only one open session, so
        // wait for that finish to release it before opening a new one.
        if (state.finishing) {
            try { await state.finishing; } catch { /* previous finish already reported */ }
            state.finishing = null;
        }

        const context = audioContext();
        await context.resume();
        const session = createSession(info, callback, context.sampleRate);
        const source = context.createMediaStreamSource(stream);
        const processor = context.createScriptProcessor(4096, 1, 1);
        const mutedOutput = context.createGain();
        const chunks = [];
        mutedOutput.gain.value = 0;
        processor.onaudioprocess = (event) => {
            const chunk = event.inputBuffer.getChannelData(0).slice();
            session.push(chunk.slice());
            chunks.push(chunk);
        };
        source.connect(processor);
        processor.connect(mutedOutput);
        mutedOutput.connect(context.destination);
        state.active = { session, context, source, processor, mutedOutput, info, chunks, sampleRate: context.sampleRate };
        setStatus('Listening to your recitation…');
        return null;
    } finally {
        state.starting = false;
    }
}

async function startSafely(stream, info, callback) {
    try {
        // Wait for the model instead of failing the take if the student
        // presses record while the checker is still initializing.
        await state.ready;
        return await start(stream, info, callback);
    } catch (error) {
        showFailure('recording check unavailable', error);
        state.report = baseReport('unavailable', error instanceof Error ? error.message : 'Recitation feedback is unavailable right now.');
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

    let finishingPromise = null;
    try {
        finishingPromise = finish(active);
        state.finishing = finishingPromise;
        return await finishingPromise;
    } catch (error) {
        if (active.context && active.context.state !== 'closed') await active.context.close();
        showFailure('judgment unavailable', error);
        const report = baseReport('unavailable', error instanceof Error ? error.message : 'We could not finish the recitation check.');
        state.report = report;
        if (resultElement) renderResult(report, resultElement);
        return report;
    } finally {
        if (finishingPromise && state.finishing === finishingPromise) {
            state.finishing = null;
        }
    }
}

async function analyzeBlob(blob, info, callback) {
    await state.ready;
    if (!state.readyResolved || !state.readyValue || !state.model) {
        const report = baseReport('unavailable', 'Recitation feedback is not ready right now.');
        state.report = report;
        if (resultElement) renderResult(report, resultElement);
        setStatus('Recitation feedback is unavailable right now. You can still save your recording.');
        return report;
    }

    if (state.active || state.starting) {
        const report = baseReport('unavailable', 'A Quran Lab take is already running.');
        state.report = report;
        if (resultElement) renderResult(report, resultElement);
        return report;
    }

    let context;
    try {
        if (state.finishing) {
            try { await state.finishing; } catch { /* previous finish already reported */ }
            state.finishing = null;
        }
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
        const report = await finish({ session, context, info, chunks: [samples], sampleRate: context.sampleRate });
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
            ? (report.reason || 'Record the assigned verse(s) in one take to receive feedback.')
            : `We could not check this recitation${report.reason ? ` (${report.reason})` : ''}. You can still save your recording.`;
        target.append(heading, message);
        return;
    }

    const result = report.result;
    const findings = [];
    const locationFor = (index) => {
        const wordIndex = result.path_word[index];
        return Number.isInteger(wordIndex) && wordIndex >= 0
            ? `word ${wordIndex + 1}`
            : 'this part';
    };
    const arabicWordAt = (index) => {
        const wordIndex = result.path_word[index];
        const plain = String(report.expected_text || '')
            .replace(/<[^>]*>/g, ' ')
            .replace(/[﴿﴾۝]/g, ' ');
        const words = plain.split(/\s+/).filter((word) => word && !/^[\u0660-\u0669\d]+$/.test(word));
        return Number.isInteger(wordIndex) && words[wordIndex]
            ? words[wordIndex]
            : locationFor(index);
    };
    const unchecked = (result.qalqalah || []).filter((item) => item.verdict === 'unchecked').length;
    const maddRequiredMinS = (item) => {
        const acoustic = item.acoustic || {};
        if (Number.isFinite(acoustic.required_min_s)) return acoustic.required_min_s;
        if (Number.isFinite(acoustic.required_counts) && acoustic.required_counts >= 6) return 1.8;
        if (Number.isFinite(acoustic.required_counts) && acoustic.required_counts >= 4) return 1.0;
        return 0.45;
    };
    const maddRequiredMaxS = (item) => {
        const acoustic = item.acoustic || {};
        if (Number.isFinite(acoustic.required_max_s)) return acoustic.required_max_s;
        if (Number.isFinite(acoustic.required_counts) && acoustic.required_counts >= 4) return 2.5;
        return 1.25;
    };
    const maddHoldText = (item) => {
        const acoustic = item.acoustic || {};
        // Unavailable (near-silence) acoustics carry no measured hold; the
        // effective held value they were gated on is 0, never a raw run.
        const heldS = acoustic.available === false ? 0 : acoustic.held_s;
        if (!Number.isFinite(heldS)) return '';
        if (item.verdict_reason === 'too_long') {
            return ` (held ${heldS.toFixed(2)}s, max ${maddRequiredMaxS(item).toFixed(2)}s)`;
        }
        return ` (held ${heldS.toFixed(2)}s, needs at least ${maddRequiredMinS(item).toFixed(2)}s)`;
    };
    const maddIssueLabel = (item) => {
        if (item.verdict_reason === 'missed') return 'missed';
        if (item.verdict_reason === 'too_long') return 'too long';
        return 'too short';
    };

    let qalqalahWeak = 0;
    for (const item of result.qalqalah) {
        if (!item.flagged?.strict && item.verdict !== 'weak') continue;
        qalqalahWeak++;
        findings.push(`Weak or missing Qalqalah bounce detected near ${arabicWordAt(item.i)}. Listen again for a clear, light bounce before the next sound.`);
    }

    let maddWeak = 0;
    const maddBadLocations = [];
    for (const item of result.madd?.items || []) {
        if (!item.flagged?.strict && item.verdict !== 'weak') continue;
        maddWeak++;
        maddBadLocations.push(`${arabicWordAt(item.i)} (${maddIssueLabel(item)})`);
        if (item.verdict_reason === 'missed') {
            const heldPart = Number.isFinite(item.acoustic?.held_s) && item.acoustic.available !== false
                ? ` (held ${item.acoustic.held_s.toFixed(2)}s, needs at least ${maddRequiredMinS(item).toFixed(2)}s)`
                : ` (needs at least ${maddRequiredMinS(item).toFixed(2)}s)`;
            findings.push(`Missed Madd near ${arabicWordAt(item.i)}${heldPart} — hold the vowel for its full count.`);
        } else if (item.verdict_reason === 'too_long') {
            findings.push(`Madd held too long near ${arabicWordAt(item.i)}${maddHoldText(item)} — shorten it to the required count.`);
        } else {
            findings.push(`Madd too short near ${arabicWordAt(item.i)}${maddHoldText(item)} — hold the vowel slightly longer.`);
        }
    }
    // Ghunnah / Ikhfa findings (same concise format, rule-tagged).
    const ghunnahItems = result.ghunnah || [];
    const ghunnahBadLocations = [];
    for (const item of ghunnahItems) {
        if (!item.flagged?.strict && item.verdict !== 'weak') continue;
        const word = arabicWordAt(item.i);
        ghunnahBadLocations.push(`${word} (${item.rule} - ${maddIssueLabel(item)})`);
        if (item.verdict_reason === 'missed') {
            findings.push(`Missed ${item.rule} near ${word}${Number.isFinite(item.acoustic?.held_s) && item.acoustic.available !== false ? ` (held ${item.acoustic.held_s.toFixed(2)}s, needs at least 0.45s)` : ' (needs at least 0.45s)'} — hold the nasal sound for 2 harakah.`);
        } else if (item.verdict_reason === 'too_long') {
            findings.push(`${item.rule} held too long near ${word} (held ${item.acoustic?.held_s?.toFixed(2)}s, max ${(item.acoustic?.required_max_s ?? 1.35).toFixed(2)}s) — shorten the nasal hold.`);
        } else {
            findings.push(`${item.rule} too short near ${word} (held ${item.acoustic?.held_s?.toFixed(2)}s, needs at least 0.45s) — hold the nasal sound for 2 harakah.`);
        }
    }
    const maddTotal = (result.madd?.items || [])
        .filter((item) => item.verdict_reason !== 'lazim_disabled').length;
    const maddPassedCount = (result.madd?.items || [])
        .filter((item) => item.verdict === 'pass').length;
    const ghunnahTotal = ghunnahItems.length;
    const ghunnahPassedCount = ghunnahItems.filter((item) => item.verdict === 'pass').length;
    const accurateTotal = maddTotal + ghunnahTotal;
    const accurateCount = maddPassedCount + ghunnahPassedCount;

    heading.textContent = (result.madd?.items || []).length || ghunnahItems.length ? 'Recitation feedback' : 'Qalqalah feedback';
    const summaryParts = [];
    if (qalqalahWeak) summaryParts.push(`Weak or missing Qalqalah bounce detected in ${qalqalahWeak} place(s).`);
    const detectedHolds = [
        ...(result.madd?.items || []),
        ...ghunnahItems,
    ]
        .filter((item) => item.verdict === 'pass' && Number.isFinite(item.acoustic?.held_s))
        .map((item) => `${arabicWordAt(item.i)} ${item.acoustic.held_s.toFixed(2)}s`);
    if (accurateTotal > 0) {
        const badList = [...new Set([
            ...maddBadLocations.map((text) => text.replace(/^(.+) \(/, '$1 (Madd - ')),
            ...ghunnahBadLocations,
        ])];
        summaryParts.push(
            `Accurate: ${accurateCount}/${accurateTotal}. Issues: ${badList.length ? badList.join(', ') : 'none'}. `
            + `Detected holds: ${detectedHolds.length ? detectedHolds.join(', ') : 'none'}.`,
        );
    }
    message.textContent = summaryParts.length
        ? summaryParts.join(' ')
        : unchecked
            ? `${unchecked} place(s) could not be acoustically checked. That does not confirm every bounce was correct.`
            : 'No weak bounce or short Madd was flagged. That does not confirm every sound was recited correctly.';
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

function initializeSafely() {
    if (state.initializing) return state.initializing;

    state.readyResolved = false;
    state.readyValue = false;
    if (retryButton) {
        retryButton.hidden = true;
        retryButton.disabled = true;
    }
    if (retryHint) retryHint.hidden = true;

    const attempt = initialize()
        .then((ready) => {
            state.readyResolved = true;
            state.readyValue = ready;
            return ready;
        })
        .catch(async (error) => {
            state.readyResolved = true;
            state.readyValue = false;
            showFailure('initialization failed', error);
            await showDiagnosis();
            if (retryButton) {
                retryButton.hidden = false;
                retryButton.disabled = false;
            }
            if (retryHint) retryHint.hidden = false;
            return false;
        })
        .finally(() => {
            state.initializing = null;
        });

    state.initializing = attempt;
    state.ready = attempt;
    api.ready = attempt;
    return attempt;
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
    retry: initializeSafely,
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

retryButton?.addEventListener('click', initializeSafely);
api.ready = state.ready = initializeSafely();
sampleButton?.addEventListener('click', playSampleClip);
window.QuranLabRecitation = api;
