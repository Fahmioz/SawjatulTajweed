// Acoustic Qalqalah verification.
//
// The QuranLab engine aligns the *expected* reference path to the take and a
// learned head estimates a burst probability. On its own that is not enough:
// a stop can be recognised (the expected consonant is aligned) while being
// swallowed or released with no bounce. This module gates the verdict on the
// waveform itself, using the engine's timing spans (20 ms timing frames by
// default) to locate each Qalqalah consonant in the recorded samples.
//
// A pass requires all of the following:
//   1. Identity: the aligned token is a Qalqalah letter and the consonant was
//      not flagged as a substitution at that site.
//   2. Closure: a measurable energy dip inside the consonant span.
//   3. Release: a distinct rebound/burst in the release zone at the end of the
//      consonant, at (or fractionally after) the next unit boundary, without
//      being merely the sustained energy of that next sound.
// An unreleased stop (flat decay into the next sound) or a burst that only
// appears as the next consonant sustains is flagged as weak. A strong
// waveform burst passes on its own; a moderate (voiced-stop) burst passes
// when the learned burst head also agrees.

const QALQALAH_TOKENS = new Set([3, 6, 9, 17, 22]);

export const QALQALAH_BURST_THRESHOLDS = {
    minClosureDropDb: 6,
    minReboundDb: 7,
    minBurstToPreRatio: 0.3,
    minClosureMs: 12,
    maxRiseMs: 90,
    nextToleranceMs: 40,
    moderateClosureDropDb: 3,
    moderateReboundDb: 3.5,
    moderateBurstToPreRatio: 0.18,
    moderateClosureMs: 8,
    moderateMaxRiseMs: 160,
    sustainedAfterNextRatio: 0.8,
};

function median(values) {
    if (!values.length) return null;
    const sorted = values.slice().sort((a, b) => a - b);
    const middle = Math.floor(sorted.length / 2);
    return sorted.length % 2 === 0
        ? (sorted[middle - 1] + sorted[middle]) / 2
        : sorted[middle];
}

function round(value, digits = 3) {
    return Number.isFinite(value) ? Number(value.toFixed(digits)) : null;
}

function dbRatio(numerator, denominator) {
    if (!Number.isFinite(numerator) || !Number.isFinite(denominator) || numerator <= 0 || denominator <= 0) {
        return null;
    }
    return 20 * Math.log10(numerator / denominator);
}

export function buildEnvelope(samples, sampleRate) {
    const hop = Math.max(1, Math.round(sampleRate * 0.002));
    const window = Math.max(hop, Math.round(sampleRate * 0.008));
    const prefix = new Float64Array(samples.length + 1);
    for (let i = 0; i < samples.length; i++) {
        const value = Number(samples[i]) || 0;
        prefix[i + 1] = prefix[i] + value * value;
    }

    const times = [];
    const values = [];
    for (let end = window; end <= samples.length; end += hop) {
        const start = end - window;
        values.push(Math.sqrt(Math.max(0, prefix[end] - prefix[start]) / window));
        times.push(end / sampleRate);
    }

    // Light smoothing (keeps a real burst, removes single-hop clicks).
    const smoothed = values.map((value, index) => {
        const previous = values[index - 1] ?? value;
        const next = values[index + 1] ?? value;
        return (previous + value * 2 + next) / 4;
    });

    return { times, values: smoothed, hopSeconds: hop / sampleRate };
}

function indexAtOrAfter(times, seconds) {
    for (let i = 0; i < times.length; i++) {
        if (times[i] >= seconds) return i;
    }
    return times.length;
}

function indexAtOrBefore(times, seconds) {
    for (let i = times.length - 1; i >= 0; i--) {
        if (times[i] <= seconds) return i;
    }
    return -1;
}

function medianInRange(envelope, startSeconds, endSeconds) {
    const from = indexAtOrAfter(envelope.times, startSeconds);
    const to = indexAtOrBefore(envelope.times, endSeconds);
    if (from > to || from >= envelope.times.length || to < 0) return null;
    return median(envelope.values.slice(from, to + 1));
}

function argminInRange(envelope, startSeconds, endSeconds) {
    const from = indexAtOrAfter(envelope.times, startSeconds);
    const to = indexAtOrBefore(envelope.times, endSeconds);
    if (from > to || from >= envelope.times.length || to < 0) return -1;
    let best = from;
    for (let i = from + 1; i <= to; i++) {
        if (envelope.values[i] < envelope.values[best]) best = i;
    }
    return best;
}

function argmaxInRange(envelope, startSeconds, endSeconds) {
    const from = indexAtOrAfter(envelope.times, startSeconds);
    const to = indexAtOrBefore(envelope.times, endSeconds);
    if (from > to || from >= envelope.times.length || to < 0) return -1;
    let best = from;
    for (let i = from + 1; i <= to; i++) {
        if (envelope.values[i] > envelope.values[best]) best = i;
    }
    return best;
}

function analyzeOne(envelope, sampleRate, span, nextStartSeconds, frameMs, thresholds) {
    const duration = envelope.times.length ? envelope.times[envelope.times.length - 1] : 0;
    const startSeconds = (span[1] * frameMs) / 1000;
    const endSeconds = (span[2] * frameMs) / 1000;
    const deadline = nextStartSeconds !== null && Number.isFinite(nextStartSeconds)
        ? Math.min(duration, nextStartSeconds + thresholds.nextToleranceMs / 1000)
        : Math.min(duration, endSeconds + 0.22);

    const base = {
        available: false,
        span_start_s: round(startSeconds),
        span_end_s: round(endSeconds),
        next_unit_start_s: nextStartSeconds !== null && Number.isFinite(nextStartSeconds)
            ? round(nextStartSeconds)
            : null,
    };

    if (!envelope.times.length || endSeconds <= startSeconds || deadline <= startSeconds) {
        return { ...base, passed: false, moderate: false, reason: 'insufficient_audio' };
    }

    const pre = medianInRange(envelope, startSeconds - 0.14, startSeconds - 0.015)
        ?? medianInRange(envelope, Math.max(0, startSeconds - 0.3), startSeconds);
    if (!pre || pre <= 0) {
        return { ...base, passed: false, moderate: false, reason: 'insufficient_signal' };
    }

    function evaluateCandidate(dipIndex, burstIndex) {
        const burstSeconds = envelope.times[burstIndex];
        const burst = envelope.values[burstIndex];
        const dip = envelope.values[dipIndex];
        const closureLevel = median(envelope.values.slice(dipIndex, burstIndex + 1)) ?? dip;

        const contiguousCeiling = Math.max(dip * 3, pre * 0.5, closureLevel * 1.2);
        let lastLowIndex = dipIndex;
        for (let i = burstIndex - 1; i >= dipIndex; i--) {
            if (envelope.values[i] <= contiguousCeiling) {
                lastLowIndex = i;
                break;
            }
        }
        let closureStartIndex = lastLowIndex;
        while (closureStartIndex > dipIndex && envelope.values[closureStartIndex - 1] <= contiguousCeiling) {
            closureStartIndex--;
        }
        const closureMs = (envelope.times[lastLowIndex] - envelope.times[closureStartIndex]) * 1000
            + envelope.hopSeconds * 1000;
        const riseMs = (burstSeconds - envelope.times[lastLowIndex]) * 1000;
        const closureSegmentLevel = median(envelope.values.slice(dipIndex, lastLowIndex + 1)) ?? dip;

        const postBurst = medianInRange(envelope, burstSeconds + 0.03, burstSeconds + 0.09);
        const postBurstRatio = postBurst !== null && burst > 0 ? postBurst / burst : null;
        const afterNext = nextStartSeconds !== null && Number.isFinite(nextStartSeconds)
            && burstSeconds > nextStartSeconds + 0.01;
        const sustainedAfterNext = afterNext && postBurstRatio !== null
            && postBurstRatio >= thresholds.sustainedAfterNextRatio;

        const closureDropDb = dbRatio(pre, Math.max(dip, 1e-6));
        const reboundDb = dbRatio(burst, Math.max(dip, 1e-6));
        const burstToPreRatio = burst / pre;

        const moderate = !sustainedAfterNext
            && closureDropDb !== null && closureDropDb >= thresholds.moderateClosureDropDb
            && closureMs >= thresholds.moderateClosureMs
            && reboundDb !== null && reboundDb >= thresholds.moderateReboundDb
            && burstToPreRatio >= thresholds.moderateBurstToPreRatio
            && riseMs <= thresholds.moderateMaxRiseMs;
        const strong = moderate
            && closureDropDb >= thresholds.minClosureDropDb
            && closureMs >= thresholds.minClosureMs
            && reboundDb >= thresholds.minReboundDb
            && burstToPreRatio >= thresholds.minBurstToPreRatio
            && riseMs <= thresholds.maxRiseMs;

        const metrics = {
            ...base,
            available: true,
            passed: strong,
            moderate,
            pre_rms: round(pre, 5),
            dip_rms: round(dip, 5),
            closure_rms: round(closureSegmentLevel, 5),
            burst_rms: round(burst, 5),
            dip_s: round(envelope.times[dipIndex]),
            burst_s: round(burstSeconds),
            closure_drop_db: round(closureDropDb, 1),
            rebound_db: round(reboundDb, 1),
            burst_to_pre: round(burstToPreRatio),
            closure_ms: round(closureMs, 1),
            rise_ms: round(riseMs, 1),
            post_burst_ratio: round(postBurstRatio),
        };

        if (closureDropDb === null || closureDropDb < thresholds.moderateClosureDropDb || closureMs < thresholds.moderateClosureMs) {
            return { ...metrics, passed: false, moderate: false, reason: 'no_closure_swallowed' };
        }
        if (reboundDb === null || reboundDb < thresholds.moderateReboundDb || burstToPreRatio < thresholds.moderateBurstToPreRatio || riseMs > thresholds.moderateMaxRiseMs) {
            return { ...metrics, passed: false, moderate: false, reason: 'flat_no_release_burst' };
        }
        if (sustainedAfterNext) {
            return { ...metrics, passed: false, moderate: false, reason: 'swallowed_into_next' };
        }
        return { ...metrics, passed: strong, moderate: true, reason: strong ? 'release_burst_detected' : 'moderate_release_burst' };
    }

    // Find dip -> rise pairs. A release can be quieter (in RMS) than the vowel
    // before the closure, and a word-final span can extend into trailing
    // silence whose floor is lower than the closure itself — so neither the
    // global maximum nor the global minimum identifies the bounce. Instead,
    // walk the envelope tracking the running minimum and collect local peaks
    // that rebound from a preceding dip.
    const searchStart = indexAtOrAfter(envelope.times, Math.max(0, startSeconds - 0.02));
    const searchEnd = indexAtOrBefore(envelope.times, deadline);
    const candidates = [];
    if (searchStart >= 0 && searchEnd > searchStart) {
        let minIndex = searchStart;
        for (let i = searchStart + 1; i <= searchEnd; i++) {
            if (envelope.values[i] < envelope.values[minIndex]) minIndex = i;
            const isPeak = envelope.values[i] >= (envelope.values[i - 1] ?? 0)
                && envelope.values[i] >= (envelope.values[i + 1] ?? 0);
            if (!isPeak) continue;
            const dipValue = envelope.values[minIndex];
            if (dipValue <= 0 || envelope.values[i] < dipValue * 1.35) continue;
            if (envelope.times[i] - envelope.times[minIndex] < 0.005) continue;
            candidates.push({ dipIndex: minIndex, burstIndex: i });
            minIndex = i;
        }
    }

    if (candidates.length) {
        let best = null;
        let bestScore = Number.NEGATIVE_INFINITY;
        for (const candidate of candidates) {
            const evaluated = evaluateCandidate(candidate.dipIndex, candidate.burstIndex);
            if (evaluated.moderate) return evaluated;
            const score = (evaluated.rebound_db ?? 0) + (evaluated.burst_to_pre ?? 0) * 10
                + (evaluated.closure_drop_db ?? 0);
            if (score > bestScore) {
                bestScore = score;
                best = evaluated;
            }
        }
        if (best) return best;
    }

    // No dip->rise pair at all: score the best available dip with zero rebound
    // so the stop is flagged weak rather than left unchecked.
    const dipSearchEnd = Math.min(
        duration,
        nextStartSeconds !== null && Number.isFinite(nextStartSeconds)
            ? nextStartSeconds + 0.01
            : endSeconds + 0.18,
        endSeconds + 0.04,
    );
    const dipIndex = argminInRange(envelope, Math.max(0, startSeconds - 0.02), dipSearchEnd);
    if (dipIndex < 0) {
        return { ...base, passed: false, moderate: false, reason: 'insufficient_audio' };
    }
    return evaluateCandidate(dipIndex, dipIndex);
}

/**
 * Measure the acoustic release burst for every Qalqalah item.
 *
 * @param {Float32Array|number[]} samples mono samples
 * @param {number} sampleRate
 * @param {object} options { spans, items, frameMs, thresholds }
 * @returns {Map<number, object>} acoustic verdicts keyed by unit index
 */
export function analyzeQalqalahBursts(samples, sampleRate, options = {}) {
    const verdicts = new Map();
    const items = options.items || [];
    const spans = options.spans || [];
    const frameMs = Number.isFinite(options.frameMs) && options.frameMs > 0 ? options.frameMs : 20;
    const thresholds = { ...QALQALAH_BURST_THRESHOLDS, ...(options.thresholds || {}) };

    if (!samples || !samples.length || !Number.isFinite(sampleRate) || sampleRate <= 0 || !items.length) {
        return verdicts;
    }

    const envelope = buildEnvelope(samples, sampleRate);
    const byUnit = new Map(spans.map((span) => [span[0], span]));

    for (const item of items) {
        const span = byUnit.get(item.i);
        if (!span) continue;
        const nextSpan = byUnit.get(item.i + 1);
        const nextStartSeconds = nextSpan ? (nextSpan[1] * frameMs) / 1000 : null;
        verdicts.set(item.i, analyzeOne(envelope, sampleRate, span, nextStartSeconds, frameMs, thresholds));
    }

    return verdicts;
}

/**
 * Gate the engine's Qalqalah verdicts on the waveform.
 *
 * Mutates and returns the judgeTake result: each qalqalah item gains
 * `identity_ok`, `acoustic`, and `verdict` ('pass' | 'weak' | 'unchecked'),
 * and `flagged.strict` is raised for every weak item so existing consumers
 * (practice modal, saved reports, teacher/student views) surface the finding.
 */
export function enrichQalqalahWithAcoustics(result, samples, sampleRate, options = {}) {
    if (!result || !Array.isArray(result.qalqalah) || !result.qalqalah.length) {
        return result;
    }

    const frameMs = Number.isFinite(options.frameMs) && options.frameMs > 0 ? options.frameMs : 20;
    const acousticByIndex = analyzeQalqalahBursts(samples, sampleRate, {
        spans: result.spans || [],
        items: result.qalqalah,
        frameMs,
        thresholds: options.thresholds,
    });
    const sitesByIndex = new Map((result.sites || []).map((site) => [site.i, site]));
    const enabled = options.enabled !== false;

    let weakCount = 0;
    let passCount = 0;
    let uncheckedCount = 0;

    for (const item of result.qalqalah) {
        const token = Array.isArray(result.path) ? result.path[item.i] : undefined;
        const site = sitesByIndex.get(item.i);
        const substituted = site?.flagged?.strict?.classes?.includes('cons_sub') === true;
        const identityOk = enabled && QALQALAH_TOKENS.has(token) && !substituted;
        const modelFlagged = item.flagged?.strict === true;
        const modelOk = Number.isFinite(item.p_burst) ? !modelFlagged : true;
        const acoustic = acousticByIndex.get(item.i) || null;

        let verdict;
        let reason;
        if (!enabled || !acoustic?.available) {
            verdict = modelFlagged ? 'weak' : 'unchecked';
            reason = modelFlagged ? 'model_burst_weak' : 'acoustic_unavailable';
        } else if (!identityOk) {
            verdict = 'weak';
            reason = 'consonant_not_confirmed';
        } else if (acoustic.passed) {
            // Strong closure + rebound in the waveform passes on its own; the
            // learned head must not veto a clearly released stop.
            verdict = 'pass';
            reason = 'identity_and_burst_confirmed';
        } else if (acoustic.moderate && modelOk) {
            // Voiced stops (ب / د / ج) often show a smaller rebound. A moderate
            // waveform bounce plus agreement from the burst head is a pass.
            verdict = 'pass';
            reason = 'moderate_burst_with_model_confirmed';
        } else if (acoustic.moderate) {
            verdict = 'weak';
            reason = 'model_burst_weak';
        } else {
            verdict = 'weak';
            reason = acoustic.reason;
        }

        item.identity_ok = identityOk;
        item.acoustic = acoustic;
        item.verdict = verdict;
        item.verdict_reason = reason;
        item.flagged = {
            ...(item.flagged || {}),
            model_strict: modelFlagged,
            strict: verdict === 'weak',
        };

        if (verdict === 'weak') weakCount++;
        else if (verdict === 'pass') passCount++;
        else uncheckedCount++;
    }

    result.acoustic_qalqalah = {
        available: acousticByIndex.size > 0 && [...acousticByIndex.values()].some((v) => v.available),
        frame_ms: frameMs,
        checked: passCount + weakCount,
        passed: passCount,
        weak: weakCount,
        unchecked: uncheckedCount,
        thresholds: { ...QALQALAH_BURST_THRESHOLDS, ...(options.thresholds || {}) },
    };
    if (weakCount > 0) result.has_flags = true;

    return result;
}
