import { judgeTake } from './quranlab-engine.js';
import { enrichQalqalahWithAcoustics } from './qalqalah-acoustic.js';
import { enrichMaddWithAcoustics } from './madd-acoustic.js';
import { enrichGhunnahWithAcoustics } from './ghunnah-acoustic.js';

export const HEADS = ['log_probs', 'inter1_log_probs', 'timing_log_probs', 'attr_qalqalah', 'attr_ghunna', 'gem'];
export const END_PADDING_MS = 150;
export const DEFAULT_MAX_AYAH_RANGE = 50;

export function makeBaseReport(model, statusValue, reason = null, heardText = '') {
    return {
        status: statusValue,
        reason,
        model_id: model?.id ?? null,
        model_version: model?.version ?? null,
        heard_text: heardText,
        calibration_sha256: model?.calibration?.sha256 ?? null,
        result: null,
    };
}

/**
 * Judge a take with the QuranLab engine and (optionally) enrich it with the
 * app's acoustic checks. Shared by Practice and Memorisation Mode so both use
 * the exact same engine path.
 */
export async function evaluateTake({
    model,
    heads,
    info,
    audio = null,
    optIn = [],
    maxAyahRange = DEFAULT_MAX_AYAH_RANGE,
    set = 'strict',
    heardText = '',
}) {
    const baseReport = (statusValue, reason = null) => makeBaseReport(model, statusValue, reason, heardText);

    if (!Number.isInteger(info.surah) || info.surah < 1 || info.surah > 114
        || !Number.isInteger(info.ayahFrom) || !Number.isInteger(info.ayahTo)
        || info.ayahFrom < 1 || info.ayahFrom > info.ayahTo
        || info.ayahTo - info.ayahFrom + 1 > maxAyahRange) {
        return baseReport('heard-only', 'This assignment does not have a recognized surah and verse range for automated checking.');
    }

    const reference = model.reference;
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
        ...model.calibration.json,
        sha256: model.calibration.sha256,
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
            contextName: model.defaultContext,
            input: fullInput,
            tokens: model.tokens,
            set,
            optIn,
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
            contextName: model.defaultContext,
            input: await buildInput(info.ayahFrom, info.ayahFrom),
            tokens: model.tokens,
            set,
            optIn,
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
                enabled: (calibration.contexts[model.defaultContext].qalqalah?.status ?? 'off') !== 'off',
            });
        } catch (error) {
            console.error('Qalqalah acoustic check failed; keeping model result.', error);
        }
        try {
            enrichMaddWithAcoustics(result, audio.samples, audio.sampleRate, {
                frameMs,
                expectedText: info.expectedText || info.tajweedText || '',
                enabled: (calibration.contexts[model.defaultContext].madd?.status ?? 'off') !== 'off',
            });
        } catch (error) {
            console.error('Madd acoustic check failed; keeping model result.', error);
        }
        try {
            enrichGhunnahWithAcoustics(result, audio.samples, audio.sampleRate, {
                frameMs,
                expectedText: info.expectedText || info.tajweedText || '',
                ghunnaHead: heads.get ? heads.get('attr_ghunna') : heads.attr_ghunna,
                enabled: (calibration.contexts[model.defaultContext].madd?.status ?? 'off') !== 'off',
            });
        } catch (error) {
            console.error('Ghunnah acoustic check failed; keeping model result.', error);
        }
    }

    return {
        ...baseReport('judged'),
        context: model.defaultContext,
        validation: 'unverified',
        expected_text: info.expectedText || info.tajweedText || '',
        check_status: {
            qalqalah: calibration.contexts[model.defaultContext].qalqalah?.status ?? 'off',
            qalqalah_acoustic: result.acoustic_qalqalah?.available ? 'verified' : 'unavailable',
            madd: calibration.contexts[model.defaultContext].madd?.status ?? 'off',
            madd_acoustic: result.acoustic_madd?.available ? 'verified' : 'unavailable',
            ghunnah_acoustic: result.acoustic_ghunnah?.available ? 'verified' : 'unavailable',
        },
        result,
    };
}
