// Acoustic Madd (vowel elongation) verification.
//
// The QuranLab engine locates Madd spots (reference lengthening entries) and
// estimates a count from timing-head spans relative to the clip's short
// vowels. This module cross-checks that timing claim on the waveform itself:
// it measures how long the vowel is actually sustained in the retained
// samples and compares it with the reciter's own short-vowel unit and with
// the minimum length the Madd class requires.
//
// Absolute duration rules (coach standard):
//   - under 0.45 s is a normal short vowel, not a Madd hold -> missed
//   - 2 harakah:        0.50 s to 1.25 s                    -> accurate
//   - 4-5 harakah:      1.00 s to 2.50 s                    -> accurate
//   - 6 harakah:        at least 1.80 s (no maximum)        -> accurate
// Below the minimum -> "too short"; over the maximum -> "too long"; an
// expected Madd with no qualifying hold -> "missed". Only holds inside
// their min/max range count as accurate.
import { buildEnvelope } from './qalqalah-acoustic.js';

const SHORT_VOWEL_TOKENS = new Set([31, 32, 33]);

// Approximate seconds per harakah count, by recitation speed tier.
export const MADD_SPEED_TABLE = {
    hadr: {
        baseline: [0.25, 0.30],
        counts: { 1: [0.25, 0.30], 2: [0.50, 0.60], 4: [1.00, 1.20], 5: [1.25, 1.50], 6: [1.50, 2.00] },
    },
    tadwir: {
        baseline: [0.40, 0.50],
        counts: { 1: [0.40, 0.50], 2: [0.80, 1.00], 4: [1.60, 2.00], 5: [2.00, 2.50], 6: [2.50, 3.00] },
    },
    tahqiq: {
        baseline: [0.55, 0.65],
        counts: { 1: [0.55, 0.65], 2: [1.10, 1.30], 4: [2.20, 2.60], 5: [2.75, 3.25], 6: [3.30, 4.00] },
    },
};

export const MADD_MIN_SECONDS = {
    ignoreBelow: 0.44, // normal short vowels — not a Madd hold
    two: 0.45, // Madd Asli / Silah (2 harakah) minimum
    fourFive: 1.0, // Madd Ja'iz / Wajib (4-5 harakah) minimum
    six: 1.8, // Madd Lazim / 'Arid (6 harakah) minimum
    twoMax: 1.25, // 2 harakah maximum
    fourFiveMax: 2.5, // 4-5 harakah maximum
};

export const MADD_THRESHOLDS = {
    // Waveform run length / short-vowel unit, by required minimum.
    minRatioFixed2: 0.9,
    minRatioLong: 2.8, // muttasil / lazim (4+ counts)
    moderateFactor: 0.95,
    strongFactor: 1.3,
    // Over-elongation info (reported only; verdicts use minimums above):
    // measured counts beyond the class maximum, plus an absolute guard at
    // 1.6x the table maximum for the inferred tier.
    overLongFactor: 1.25,
    overLongMinExcess: 1.5,
    tableGuardFactor: 1.6,
    bridgeMs: 300, // breath/volume dips inside one hold do not split it
    peakFloorRatio: 0.35,
};

function requiredMinSeconds(item, requiredCounts) {
    // Madd 'Arid Lissukun allows 2 harakah at a stop.
    if (item.arid_madd) return MADD_MIN_SECONDS.two;
    if (item.class === 'lazim' || requiredCounts >= 6) return MADD_MIN_SECONDS.six;
    if (requiredCounts >= 4) return MADD_MIN_SECONDS.fourFive;
    return MADD_MIN_SECONDS.two;
}

function requiredMaxSeconds(item, requiredCounts) {
    // Wave Madd runs 4-6 harakah; its ceiling is the Tahqiq 6-harakah table
    // maximum (4.00 s) — beyond that even the slowest 6-count reading is over.
    if (item.wave_madd) return 4.0;
    // Madd 'Arid Lissukun (2/4/6 harakah at a stop): 0.45-2.50 s window.
    if (item.arid_madd) return MADD_MIN_SECONDS.fourFiveMax;
    if (item.class === 'lazim' || requiredCounts >= 6) return null; // no maximum
    if (requiredCounts >= 4) return MADD_MIN_SECONDS.fourFiveMax;
    return MADD_MIN_SECONDS.twoMax;
}

function inferSpeedTier(baselineSeconds) {
    if (!Number.isFinite(baselineSeconds) || baselineSeconds <= 0) return 'tadwir';
    const midpoints = { hadr: 0.275, tadwir: 0.45, tahqiq: 0.60 };
    let best = 'tadwir';
    let bestDistance = Infinity;
    for (const [tier, midpoint] of Object.entries(midpoints)) {
        const distance = Math.abs(baselineSeconds - midpoint);
        if (distance < bestDistance) {
            bestDistance = distance;
            best = tier;
        }
    }
    return best;
}

function median(values) {
    if (!values.length) return null;
    const sorted = values.slice().sort((a, b) => a - b);
    const middle = Math.floor(sorted.length / 2);
    return sorted.length % 2 === 0
        ? (sorted[middle - 1] + sorted[middle]) / 2
        : sorted[middle];
}

function percentile(values, p) {
    if (!values.length) return null;
    const sorted = values.slice().sort((a, b) => a - b);
    const index = Math.min(sorted.length - 1, Math.max(0, Math.floor(p * sorted.length)));
    return sorted[index];
}

function round(value, digits = 3) {
    return Number.isFinite(value) ? Number(value.toFixed(digits)) : null;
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

/**
 * Length of the sustained voiced run containing a span, in seconds.
 * Anchors at the span's own loudest point (never the span centre — a long
 * or misaligned span can centre on a dip between sounds), then expands with
 * hysteresis: a low, noise-relative threshold keeps tracking a long hold as
 * its volume decays, and dips below that threshold are bridged for up to
 * `bridgeMs` so breath/volume fluctuations do not split one hold into
 * pieces. Never strays more than `maxExtendMs` beyond the span.
 */
export function voicedRunSeconds(envelope, span, frameMs, options = {}) {
    const startSeconds = (span[1] * frameMs) / 1000;
    const endSeconds = (span[2] * frameMs) / 1000;
    const maxExtendMs = options.maxExtendMs ?? 120;
    const maxExtendLeftMs = options.maxExtendLeftMs ?? maxExtendMs;
    const bridgeMs = options.bridgeMs ?? MADD_THRESHOLDS.bridgeMs;
    const peakFloorRatio = options.peakFloorRatio ?? MADD_THRESHOLDS.peakFloorRatio;

    let from = indexAtOrAfter(envelope.times, Math.max(0, startSeconds - maxExtendLeftMs / 1000));
    let to = indexAtOrBefore(envelope.times, endSeconds + maxExtendMs / 1000);
    if (Number.isFinite(options.minStartSeconds)) {
        from = Math.max(from, indexAtOrAfter(envelope.times, options.minStartSeconds));
    }
    if (Number.isFinite(options.maxEndSeconds)) {
        to = Math.min(to, indexAtOrBefore(envelope.times, options.maxEndSeconds));
    }
    if (from > to || from >= envelope.times.length || to < 0) return null;

    const spanFrom = Math.max(from, indexAtOrAfter(envelope.times, startSeconds));
    const spanTo = Math.min(to, indexAtOrBefore(envelope.times, endSeconds));
    let peak = 0;
    let peakIndex = spanFrom <= spanTo ? spanFrom : from;
    // Prefer an interior peak: the first/last span frames can bleed in from
    // the neighbouring vowel and anchor the run on the wrong syllable.
    const interiorFrom = spanFrom + 2;
    const interiorTo = spanTo - 2;
    const useInterior = spanFrom <= spanTo && interiorFrom <= interiorTo;
    const peakFrom = useInterior ? interiorFrom : (spanFrom <= spanTo ? spanFrom : from);
    const peakTo = useInterior ? interiorTo : (spanFrom <= spanTo ? spanTo : to);
    for (let i = peakFrom; i <= peakTo; i++) {
        if (envelope.values[i] > peak) {
            peak = envelope.values[i];
            peakIndex = i;
        }
    }
    if (peak <= 0) return null;

    const noiseFloor = Number.isFinite(options.noiseFloor) ? options.noiseFloor : 0;
    const coreThreshold = peak * peakFloorRatio;
    const lowThreshold = Math.min(
        coreThreshold,
        Math.max(noiseFloor * 2, peak * 0.04),
    );

    // Boundary-aware expansion from the anchor peak:
    //  - a short dip below core followed by recovery above core is a
    //    syllable boundary: stop at the pre-dip core level;
    //  - a long dip (>=100 ms) with recovery is a breath inside the hold:
    //    keep going;
    //  - an abrupt level step down (from well above core to a sustained
    //    lower plateau with no recovery above core within 250 ms) is the
    //    next sound, not the hold's tail (e.g. long ii vowel -> quieter
    //    noon murmur): stop at the pre-step core level. A gradually
    //    decaying tail never triggers this (its last core-level frames are
    //    near the core threshold, below the 1.5x requirement);
    //  - volume decaying below core with no recovery is the hold's tail:
    //    keep tracking it down to the low threshold;
    //  - silence below the low threshold for over `bridgeMs` ends the run.
    function isAbruptStepBoundary(coreIndex, step) {
        // The hold must already be established: require >=120 ms of
        // core-level sustain past the anchor peak. (A peak bleeding in
        // from the previous loud syllable can otherwise make a quiet
        // hold's own onset look like a step boundary.)
        if (Math.abs(envelope.times[coreIndex] - envelope.times[peakIndex]) * 1000 < 120) return false;
        // Plateau level ~60 ms before the drop (lastCore itself sits just
        // above the core threshold by construction, even for a sharp step
        // smeared over a few envelope frames).
        const backFrames = Math.max(1, Math.round(0.06 / envelope.hopSeconds));
        const plateauIndex = Math.min(to, Math.max(from, coreIndex - step * backFrames));
        const plateauValue = envelope.values[plateauIndex];
        if (!(plateauValue >= coreThreshold * 1.5)) return false;
        let minAfter = Infinity;
        for (let j = coreIndex + step; j >= from && j <= to; j += step) {
            const elapsedMs = Math.abs(envelope.times[j] - envelope.times[coreIndex]) * 1000;
            if (elapsedMs > 250) break;
            const v = envelope.values[j];
            if (v >= coreThreshold) return false; // recovered: dip/breath, not a step
            if (elapsedMs <= 60 && v < minAfter) minAfter = v;
        }
        return minAfter < plateauValue * 0.65;
    }

    function expand(direction) {
        let boundary = peakIndex;
        let lastCore = peakIndex;
        let lastLow = peakIndex;
        let dipStart = null;
        let dipMin = Infinity;
        const step = direction > 0 ? 1 : -1;
        for (let i = peakIndex + step; i >= from && i <= to; i += step) {
            const value = envelope.values[i];
            if (value >= coreThreshold) {
                if (dipStart !== null) {
                    const dipMs = Math.abs(envelope.times[i] - envelope.times[dipStart]) * 1000;
                    // Short dip well below core + recovery = a new syllable
                    // (fluent consonant valleys rarely reach silence). Shallow
                    // dips (decay oscillation) and long breath dips are the
                    // same hold continuing.
                    if (dipMs <= 120 && dipMin < coreThreshold * 0.75) {
                        boundary = lastCore;
                        return boundary;
                    }
                    dipStart = null;
                    dipMin = Infinity;
                }
                lastCore = i;
                lastLow = i;
                boundary = i;
            } else if (value >= lowThreshold) {
                if (dipStart === null && isAbruptStepBoundary(lastCore, step)) {
                    boundary = lastCore;
                    return boundary;
                }
                if (dipStart === null) dipStart = i;
                dipMin = Math.min(dipMin, value);
                lastLow = i;
                boundary = i;
            } else {
                if (dipStart === null && isAbruptStepBoundary(lastCore, step)) {
                    boundary = lastCore;
                    return boundary;
                }
                if (dipStart === null) dipStart = i;
                dipMin = Math.min(dipMin, value);
                if (Math.abs(envelope.times[i] - envelope.times[lastLow]) * 1000 > bridgeMs) {
                    boundary = lastLow;
                    return boundary;
                }
            }
        }
        return boundary;
    }

    const low = expand(-1);
    const high = expand(1);

    if (high < low) return null;
    return {
        seconds: (envelope.times[high] - envelope.times[low]) + envelope.hopSeconds,
        startSeconds: envelope.times[low],
        endSeconds: envelope.times[high] + envelope.hopSeconds,
        peak,
        peakIndex,
        lowThreshold,
    };
}

function isArabicBaseLetter(ch) {
    const code = ch.codePointAt(0);
    return (code >= 0x0621 && code <= 0x064a) || (code >= 0x0671 && code <= 0x06d3);
}

function isArabicDiacritic(ch) {
    const code = ch.codePointAt(0);
    return (code >= 0x064b && code <= 0x065f) || code === 0x0670 || (code >= 0x06d6 && code <= 0x06ed);
}

// Parse a (tatweel-free) Uthmani word into base letters with their marks.
function parseUthmaniWordLetters(word) {
    const letters = [];
    for (const ch of word) {
        if (isArabicBaseLetter(ch)) {
            letters.push({ ch, marks: [] });
        } else if (isArabicDiacritic(ch) && letters.length) {
            letters[letters.length - 1].marks.push(ch);
        }
    }
    return letters;
}

const MADD_BASE_LETTERS = new Set(['ا', 'و', 'ي', 'آ']);
const SHORT_VOWEL_MARKS = new Set(['َ', 'ِ', 'ُ']);

// Map each Madd letter's index within its word to its ordinal among the
// word's Madd letters (letters ا/و/ي/آ preceded by a short-voweled letter).
// The ordinal matches the long-vowel tokens (34/35/36) in path order, so a
// diacritic kind attaches to the token of the letter that carries it —
// e.g. in فِيمَآ the wave sits on the SECOND Madd letter (alif), not the
// first (the ya of فِي), keeping multiple Madds in one word in order.
function maddLetterOrdinals(letters) {
    const ordinals = new Map();
    let ordinal = 0;
    letters.forEach((letter, index) => {
        if (index === 0) return;
        const prev = letters[index - 1];
        if (MADD_BASE_LETTERS.has(letter.ch) && prev.marks.some((m) => SHORT_VOWEL_MARKS.has(m))) {
            ordinals.set(index, ordinal++);
        }
    });
    return ordinals;
}

function requiredMinRatio(item, thresholds) {
    const scoring = Array.isArray(item.scoring) ? item.scoring : [];
    const minCount = scoring.length ? Math.min(...scoring) : 2;
    if (item.class === 'fixed2') return thresholds.minRatioFixed2;
    if (item.class === 'muttasil' || item.class === 'lazim') return thresholds.minRatioLong;
    return minCount >= 4 ? thresholds.minRatioLong : thresholds.minRatioFixed2;
}

// Uthmani diacritic rules — these marks are never stripped:
//   - Maddah wave U+0653 (ٓ): always 4-6 harakah, at least 1.00 s.
//   - Dagger alif U+0670 (ـٰ): a full 2-harakah Madd letter (0.50-1.25 s),
//     never a normal short vowel.
//   - Subscript waw/ya U+06E5/U+06E6 after pronoun هـ: 2-harakah Madd
//     Silah (0.50-1.25 s) when continuing recitation.
//   - Tatweel U+0640 is ignored for word matching only (alignment safety);
//     the meaningful diacritics above are preserved and detected.
const WAVE_SIGN = /ٓ/;
const DAGGER_ALIF = /ٰ/;
const SUBSCRIPT_SILAH = /ه[ً-ْٰ]*[ۥۦ]/;
const YA_AYYUHA = /يَٰٓأَيُّهَا|يَٰٓأَيُّهَا/;

export function uthmaniMaddWordKinds(expectedText) {
    const kinds = new Map();
    if (!expectedText) return kinds;
    const plain = String(expectedText)
        .replace(/<[^>]*>/g, ' ')
        .replace(/[﴿﴾۝]/g, ' ')
        .replace(/ـ/g, ''); // tatweel: visual only, ignore for matching
    plain.split(/\s+/).filter(Boolean).forEach((word, index) => {
        if (WAVE_SIGN.test(word) || YA_AYYUHA.test(word)) {
            kinds.set(index, 'wave');
        } else if (SUBSCRIPT_SILAH.test(word)) {
            kinds.set(index, 'silah');
        } else if (DAGGER_ALIF.test(word)) {
            kinds.set(index, 'dagger');
        }
    });
    return kinds;
}

export function waveMaddWordIndexes(expectedText) {
    const indexes = new Set();
    uthmaniMaddWordKinds(expectedText).forEach((kind, index) => {
        if (kind === 'wave') indexes.add(index);
    });
    return indexes;
}

/**
 * Measure each Madd item's waveform hold and gate its verdict.
 * Mutates and returns the judgeTake result's `madd.items`.
 */
export function enrichMaddWithAcoustics(result, samples, sampleRate, options = {}) {
    const madd = result?.madd;
    if (!madd || !Array.isArray(madd.items)) {
        return result;
    }

    const frameMs = Number.isFinite(options.frameMs) && options.frameMs > 0 ? options.frameMs : 20;
    const thresholds = { ...MADD_THRESHOLDS, ...(options.thresholds || {}) };
    const spansByUnit = new Map((result.spans || []).map((span) => [span[0], span]));
    const enabled = options.enabled !== false;

    // The SDK reference only annotates lengthening spots on some verses.
    // Fall back to the long-vowel tokens themselves (34/35/36) so Madd spots
    // are detected on every verse: mid-word long vowels are natural Madd
    // (2 counts); word-final ones can be lengthened at a stop (free 2/4/6).
    const knownUnits = new Set(madd.items.map((item) => item.i));

    // Target token per special Uthmani mark, assigned PER TOKEN (not per
    // word) and PER LETTER: each wave/dagger kind attaches to the token of
    // the Madd letter that carries the mark (matched by Madd-letter
    // ordinal), so multiple Madds in one word keep their left-to-right
    // order — e.g. ءَآلْـَٔـٰنَ (wave آ first, dagger ـٰ second) and
    // فِيمَآ (فِي 2-harakah first, wave مَآ second). Wave wins over dagger
    // on the same letter (يَٰٓأَيُّهَا ligature). Silah uses the last vowel
    // token of the word (the vowel after the pronoun هـ).
    const specialKindByToken = new Map();
    const plainWords = String(options.expectedText || '')
        .replace(/<[^>]*>/g, ' ')
        .replace(/[﴿﴾۝]/g, ' ')
        .replace(/ـ/g, '') // tatweel: visual only, ignore for matching
        .split(/\s+/).filter(Boolean);
    plainWords.forEach((word, wordIndex) => {
        const inWord = [];
        (result.path || []).forEach((token, index) => {
            if ((result.path_word || [])[index] === wordIndex) inWord.push({ token, index });
        });
        if (!inWord.length) return;
        const longTokens = inWord.filter(({ token }) => token >= 34);
        const vowelTokens = inWord.filter(({ token }) => token >= 31);
        const assigned = new Set();
        const letters = parseUthmaniWordLetters(word);
        const ordinals = maddLetterOrdinals(letters);
        letters.forEach((letter, letterIndex) => {
            let kind = null;
            if (letter.marks.includes('ٓ') || letter.ch === 'آ') kind = 'wave';
            else if (letter.marks.includes('ٰ')) kind = 'dagger';
            if (!kind) return;
            const ordinal = ordinals.get(letterIndex);
            let target = ordinal !== undefined ? longTokens[ordinal] : undefined;
            if (!target || assigned.has(target.index)) {
                target = longTokens.find(({ index }) => !assigned.has(index))
                    || vowelTokens.find(({ index }) => !assigned.has(index))
                    || inWord.find(({ index }) => !assigned.has(index))
                    || inWord[0];
            }
            if (target) {
                specialKindByToken.set(target.index, kind);
                assigned.add(target.index);
            }
        });
        if (SUBSCRIPT_SILAH.test(word)) {
            const target = [...inWord].reverse().find(({ token, index }) => token >= 31 && !assigned.has(index))
                || [...inWord].reverse().find(({ token }) => token >= 31)
                || [...inWord].reverse()[0];
            if (target && !specialKindByToken.has(target.index)) {
                specialKindByToken.set(target.index, 'silah');
            }
        }
    });
    const specialTargets = new Set(specialKindByToken.keys());

    // Madd 'Arid Lissukun targets: a Madd letter followed by exactly one
    // final consonant on the last word of the ayah (e.g. عَظِيمٌ — ii
    // before final meem). At a stop that final consonant is sakin, so the
    // Madd may run 2/4/6 harakah (0.45-2.50 s) instead of the 1.25 s cap.
    const aridTargets = new Set();
    {
        const words = plainWords.filter((word) => !/^[\u0660-\u0669\d]+$/.test(word));
        const lastWordIndex = words.length - 1;
        if (lastWordIndex >= 0) {
            const letters = parseUthmaniWordLetters(words[lastWordIndex]);
            const ordinals = maddLetterOrdinals(letters);
            const inWord = [];
            (result.path || []).forEach((token, index) => {
                if ((result.path_word || [])[index] === lastWordIndex) inWord.push({ token, index });
            });
            const longTokens = inWord.filter(({ token }) => token >= 34);
            letters.forEach((letter, letterIndex) => {
                if (!ordinals.has(letterIndex)) return;
                if (letterIndex !== letters.length - 2) return;
                const finalLetter = letters[letterIndex + 1];
                if (!finalLetter || MADD_BASE_LETTERS.has(finalLetter.ch)) return;
                const target = longTokens[ordinals.get(letterIndex)];
                if (target && !specialKindByToken.has(target.index)) aridTargets.add(target.index);
            });
        }
    }

    (result.path || []).forEach((token, index) => {
        if (knownUnits.has(index)) return;
        if (token < 34 && !specialTargets.has(index)) return;
        const kind = specialKindByToken.get(index);
        const isArid = !kind && aridTargets.has(index);
        const wordFinal = index + 1 >= (result.path || []).length
            || (result.path_word || [])[index + 1] !== (result.path_word || [])[index];
        const span = spansByUnit.get(index);
        const shortMedian = madd.short_vowel_median_frames;
        madd.items.push({
            i: index,
            class: kind === 'wave' ? 'madd_wave' : (kind === 'silah' ? 'silah' : (kind === 'dagger' ? 'fixed2' : (isArid ? 'arid' : (wordFinal ? 'free' : 'fixed2')))),
            scoring: kind === 'wave' ? [4, 5, 6] : (kind ? [2] : (isArid ? [2, 4, 6] : (wordFinal ? [2, 3, 4, 5, 6] : [2]))),
            aared_at_stop: wordFinal,
            ratio: span && shortMedian ? (span[2] - span[1]) / shortMedian : null,
            count: { strict: null },
            flagged: { strict: false },
            synthesized: true,
            wave_madd: kind === 'wave',
            dagger_madd: kind === 'dagger',
            silah_madd: kind === 'silah',
            arid_madd: isArid,
        });
    });

    // Uthmani overrides (per target token only): wave tokens are always
    // 4-6 harakah (at least 1.00 s); dagger-alif and subscript-silah tokens
    // are always 2 harakah (0.50-1.25 s) — whatever the engine/reference
    // classified them as. Other items in the same word keep their own
    // classification. These items are never skipped silently.
    for (const item of madd.items) {
        const kind = specialKindByToken.get(item.i);
        if (kind === 'wave') {
            item.class = 'madd_wave';
            item.scoring = [4, 5, 6];
            item.wave_madd = true;
            item.dagger_madd = false;
            item.silah_madd = false;
            item.arid_madd = false;
        } else if (kind === 'silah') {
            item.class = 'silah';
            item.scoring = [2];
            item.silah_madd = true;
            item.wave_madd = false;
            item.dagger_madd = false;
            item.arid_madd = false;
        } else if (kind === 'dagger') {
            item.class = 'fixed2';
            item.scoring = [2];
            item.dagger_madd = true;
            item.wave_madd = false;
            item.silah_madd = false;
            item.arid_madd = false;
        } else if (aridTargets.has(item.i)) {
            item.class = 'arid';
            item.scoring = [2, 4, 6];
            item.arid_madd = true;
            item.wave_madd = false;
            item.dagger_madd = false;
            item.silah_madd = false;
        } else {
            // Not a special target: clear any stale special-kind flags/class
            // (e.g. from an earlier pass) so this token keeps its natural rule.
            item.wave_madd = false;
            item.dagger_madd = false;
            item.silah_madd = false;
            item.arid_madd = false;
            if (item.class === 'madd_wave') {
                item.class = 'fixed2';
                item.scoring = [2];
            } else if (item.class === 'arid') {
                item.class = 'fixed2';
                item.scoring = [2];
            }
        }
    }

    // Keep expected Madds in chronological (character/token index) order
    // within and across words so they pair left-to-right with detected holds.
    madd.items.sort((a, b) => a.i - b.i);

    let unitSeconds = null;
    let envelope = null;
    let speechFloor = null;
    let noiseFloorValue = null;
    if (samples?.length && Number.isFinite(sampleRate) && sampleRate > 0) {
        envelope = buildEnvelope(samples, sampleRate);
        // Speech-presence gate: on a silent take the relative-threshold run
        // search happily measures noise. Require an absolute minimum peak
        // level before anything can pass (see floor below).
        const noiseFloor = percentile(envelope.values, 0.1) ?? 0;
        noiseFloorValue = noiseFloor;
        // Absolute level only: a global noise-scaled floor rejects quiet
        // but valid vowel tails at the end of long takes (volume drops).
        // This floor is the ONLY speech gate: once a run clears it, the
        // verdict is decided solely by that same run's duration below, so
        // a measured hold inside the valid range can never be vetoed by a
        // secondary purity check after the fact.
        speechFloor = 0.004;
        const shortRuns = [];
        (result.path || []).forEach((token, index) => {
            if (!SHORT_VOWEL_TOKENS.has(token)) return;
            const span = spansByUnit.get(index);
            if (!span) return;
            const run = voicedRunSeconds(envelope, span, frameMs, { maxExtendMs: 80, noiseFloor: noiseFloorValue });
            if (run && run.seconds > 0.03 && run.seconds < 0.4 && run.peak >= speechFloor) shortRuns.push(run.seconds);
        });
        if (shortRuns.length >= 3) unitSeconds = median(shortRuns);
        if (unitSeconds === null && Number.isFinite(madd.short_vowel_median_frames)) {
            unitSeconds = (madd.short_vowel_median_frames * frameMs) / 1000;
        }
    }

    // Speed tier from the engine's short-vowel span median (closer to the
    // table's 1-harakah baseline than the loud-core waveform run).
    const baselineSpanSeconds = Number.isFinite(madd.short_vowel_median_frames)
        ? (madd.short_vowel_median_frames * frameMs) / 1000
        : unitSeconds;
    const speedTier = inferSpeedTier(baselineSpanSeconds ?? unitSeconds);

    let weakCount = 0;
    let passCount = 0;
    let uncheckedCount = 0;

    for (const item of madd.items) {
        if (item.class === 'lazim' && !options.includeLazim) {
            item.acoustic = null;
            item.verdict = 'unchecked';
            item.verdict_reason = 'lazim_disabled';
            uncheckedCount++;
            continue;
        }
        const span = spansByUnit.get(item.i);
        const modelFlagged = item.flagged?.strict === true;
        const engineCount = item.count?.strict ?? null;
        const engineOk = engineCount === null || !modelFlagged;
        const requiredCounts = Array.isArray(item.scoring) && item.scoring.length
            ? Math.min(...item.scoring)
            : null;
        const requiredRatio = requiredMinRatio(item, thresholds);
        const effectiveCounts = item.class === 'free' && engineCount >= 4 ? engineCount : requiredCounts;
        const requiredMinS = requiredMinSeconds(item, effectiveCounts);
        const requiredMaxS = requiredMaxSeconds(item, effectiveCounts);

        let acoustic = null;
        if (enabled && envelope && span && unitSeconds) {
            // Wide extension: an exaggerated hold can run far past the
            // aligned span (the timing head may assign most of it to
            // neighbouring states), so the run may follow the sustained
            // vowel up to 2.5 s beyond the span on either side.
            const prevSpan = spansByUnit.get(item.i - 1);
            const nextSpan = spansByUnit.get(item.i + 1);
            const run = voicedRunSeconds(envelope, span, frameMs, {
                maxExtendMs: 2500,
                maxExtendLeftMs: 120,
                noiseFloor: noiseFloorValue,
                // Segment boundaries from the alignment itself: the hold may
                // not run into the neighbouring tokens' territory (small
                // tolerance for frame quantisation only).
                minStartSeconds: prevSpan ? (prevSpan[2] * frameMs) / 1000 - 0.12 : undefined,
                maxEndSeconds: nextSpan ? (nextSpan[1] * frameMs) / 1000 + 0.12 : undefined,
            });
            if (run && speechFloor !== null && run.peak < speechFloor) {
                // Near-silence: the run length is noise, not a hold. Report
                // held_s as the effective (gated) value 0 so the displayed
                // seconds always match the value the verdict checked; the
                // raw run length is kept separately for debugging only.
                acoustic = {
                    available: false,
                    reason: 'no_speech',
                    held_s: 0,
                    raw_run_s: round(run.seconds),
                    start_s: round(run.startSeconds),
                    end_s: round(run.endSeconds),
                    peak_rms: round(run.peak, 5),
                    speech_floor: round(speechFloor, 5),
                };
            } else if (run) {
                const measuredRatio = run.seconds / unitSeconds;
                const maxCount = Array.isArray(item.scoring) && item.scoring.length
                    ? Math.max(...item.scoring)
                    : requiredCounts;
                const upperRatio = Math.max(
                    maxCount * thresholds.overLongFactor,
                    maxCount + thresholds.overLongMinExcess,
                );
                const tableMax = MADD_SPEED_TABLE[speedTier].counts[maxCount]
                    ?? MADD_SPEED_TABLE[speedTier].counts[6];
                const tooLong = requiredMaxS !== null && run.seconds > requiredMaxS;
                acoustic = {
                    available: true,
                    span_s: round(((span[2] - span[1]) * frameMs) / 1000),
                    start_s: round(run.startSeconds),
                    end_s: round(run.endSeconds),
                    held_s: round(run.seconds),
                    unit_s: round(unitSeconds),
                    baseline_span_s: round(baselineSpanSeconds),
                    speed_tier: speedTier,
                    peak_rms: round(run.peak, 5),
                    measured_ratio: round(measuredRatio, 2),
                    required_min_ratio: requiredRatio,
                    required_min_s: requiredMinS,
                    required_max_s: requiredMaxS,
                    required_counts: requiredCounts,
                    max_counts: maxCount,
                    upper_ratio: round(upperRatio, 2),
                    expected_max_s: requiredMaxS ?? tableMax[1],
                    too_long: tooLong,
                    engine_ratio: round(item.ratio, 2),
                    engine_count: engineCount,
                };
            }
        }

        let verdict;
        let reason;
        if (!enabled || !acoustic?.available) {
            if (enabled && acoustic?.reason === 'no_speech') {
                // Expected Madd with no speech at the spot: skipped.
                verdict = 'weak';
                reason = 'missed';
            } else {
                verdict = modelFlagged ? 'weak' : 'unchecked';
                reason = modelFlagged ? 'model_timing_weak' : 'acoustic_unavailable';
            }
        } else if (acoustic.held_s < MADD_MIN_SECONDS.ignoreBelow) {
            // Only a normal short vowel was produced — no Madd hold.
            verdict = 'weak';
            reason = 'missed';
        } else if (acoustic.held_s < requiredMinS) {
            verdict = 'weak';
            reason = 'too_short';
        } else if (requiredMaxS !== null && acoustic.held_s > requiredMaxS) {
            verdict = 'weak';
            reason = 'too_long';
        } else {
            verdict = 'pass';
            reason = 'accurate';
        }

        item.acoustic = acoustic;
        if (acoustic?.available) {
            console.debug(
                `[Madd] unit ${item.i} (${item.class}) start=${acoustic.start_s}s end=${acoustic.end_s}s held=${acoustic.held_s}s `
                + `min=${acoustic.required_min_s}s max=${acoustic.required_max_s ?? 'none'}s verdict=${verdict}`,
            );
        }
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

    result.acoustic_madd = {
        available: Boolean(envelope && unitSeconds),
        frame_ms: frameMs,
        unit_s: round(unitSeconds),
        baseline_span_s: round(baselineSpanSeconds),
        speed_tier: speedTier,
        speech_floor: round(speechFloor, 5),
        checked: passCount + weakCount,
        passed: passCount,
        weak: weakCount,
        unchecked: uncheckedCount,
        thresholds,
    };
    if (weakCount > 0) result.has_flags = true;

    return result;
}
