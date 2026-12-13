// Acoustic Ghunnah / Ikhfa verification (2-harakah nasal hold).
//
// Spots are triggered from the Uthmani expected text:
//   - Ghunnah mushaddadah: noon/meem carrying shaddah (e.g. إِنَّ, ثُمَّ)
//   - Ikhfa haqiqi: noon sakinah or tanween before an ikhfa letter
//     (ت ث ج د ذ ز س ش ص ض ط ظ ف ق ك, e.g. مِن شَرِّ, عَن قَوْمِكَ)
//   - Ikhfa shafawi: meem sakinah before ba (e.g. يَعْلَمُ بِأَنَّ)
// Each spot's nasal resonance is measured on the waveform with the same
// voiced-run tracking as Madd, then gated at 0.45-1.25 s.
import { buildEnvelope } from './qalqalah-acoustic.js';

export const GHUNNAH_THRESHOLDS = {
    ignoreBelow: 0.35, // brief nasal transitions — not a hold
    min: 0.45, // 2 harakah minimum
    max: 1.35, // 2 harakah maximum (with natural buffer for deliberate holds)
    nasalMinScore: 0.42, // low-band dominance required for nasal resonance (softened from 0.50)
    nasalMinContrast: 0.12, // segment score must exceed flanking vowels by this much
    nasalHangoverMs: 150, // bridge pitch/volume dips inside one nasal hold
    headMinProb: 0.35, // attr_ghunna core-segment probability threshold
    headEdgeProb: 0.25, // weak-evidence threshold for extending the core segment edges
    headHangoverMs: 100, // bridge dips in the head's probability too
    headMaxExtendMs: 200, // max edge extension beyond the core segment, per side
    spectralUnionExtendMs: 250, // max spectral extension beyond the head segment, per side
    unionMinHeadProb: 0.1, // spectral union may only extend into frames with at least this median head evidence (anti vowel spillover)
    idghamSearchBeforeMs: 900, // word-initial idgham: search 300 ms further back across the word boundary
};

const IKHFA_LETTERS = new Set([...'تثجذزسشصضطظفقك']);
const IDGHAM_GHUNNA_LETTERS = new Set([...'ينمو']);
const SHADDA = 'ّ';
const SUKUN = 'ْ';
const TANWEEN = new Set(['ً', 'ٍ', 'ٌ']);
const VOWEL_MARKS = new Set(['َ', 'ِ', 'ُ', 'ً', 'ٍ', 'ٌ', 'ْ']);

function isArabicLetter(ch) {
    const code = ch.codePointAt(0);
    return (code >= 0x0621 && code <= 0x064a) || (code >= 0x0671 && code <= 0x06d3);
}

function isDiacritic(ch) {
    const code = ch.codePointAt(0);
    return (code >= 0x064b && code <= 0x065f) || code === 0x0670 || (code >= 0x06d6 && code <= 0x06ed);
}

/**
 * Parse Uthmani text into Ghunnah/Ikhfa spots.
 * Returns [{ wordIndex, letterIndex, rule, subtype }] where letterIndex is
 * the spot letter's position among the word's base letters.
 */
export function parseUthmaniGhunnahSpots(expectedText) {
    const spots = [];
    if (!expectedText) return spots;

    const plain = String(expectedText)
        .replace(/<[^>]*>/g, ' ')
        .replace(/[﴿﴾۝]/g, ' ')
        .replace(/ـ/g, ''); // tatweel: visual only
    const words = plain.split(/\s+/).filter((w) => w && !/^[\u0660-\u0669\d]+$/.test(w));

    const parsedWords = words.map((word) => {
        const letters = [];
        for (const ch of word) {
            if (isArabicLetter(ch)) {
                letters.push({ ch, marks: [] });
            } else if (isDiacritic(ch) && letters.length) {
                letters[letters.length - 1].marks.push(ch);
            }
        }
        return letters;
    });

    const add = (wordIndex, letterIndex, rule, subtype) => {
        if (!spots.some((s) => s.wordIndex === wordIndex && s.letterIndex === letterIndex)) {
            spots.push({
                wordIndex,
                letterIndex,
                letter: parsedWords[wordIndex]?.[letterIndex]?.ch || null,
                rule,
                subtype,
                // Word-final spots (tanween / noon sakinah at a word end):
                // the nasal murmur sounds AFTER this letter's span, often
                // inside the following token's span when alignment drifts.
                wordFinalLetter: letterIndex === (parsedWords[wordIndex]?.length || 0) - 1,
            });
        }
    };

    parsedWords.forEach((letters, wi) => {
        letters.forEach((letter, li) => {
            const next = letters[li + 1];
            const nextWordFirst = parsedWords[wi + 1]?.[0];

            // Ghunnah mushaddadah: نّ / مّ. A word-initial shaddah noon/meem
            // right after a tanween/noon-sakinah word end is Idgham bi
            // Ghunnah (kitābum-mina): the nasal hold bridges the word
            // boundary, so it is measured with the head's idgham class (4)
            // and a backward-extended search window.
            if ((letter.ch === 'ن' || letter.ch === 'م') && letter.marks.includes(SHADDA)) {
                const prevWord = parsedWords[wi - 1];
                const prevLast = prevWord?.[prevWord.length - 1];
                const prevBridges = li === 0 && prevLast && (
                    prevLast.marks.some((m) => TANWEEN.has(m))
                    || (prevLast.ch === 'ن' && (prevLast.marks.includes(SUKUN)
                        || !prevLast.marks.some((m) => VOWEL_MARKS.has(m))))
                );
                add(wi, li, 'Ghunnah', prevBridges ? 'idgham_ghunna' : 'ghunnah_mushaddadah');
                return;
            }

            const hasVowel = letter.marks.some((m) => VOWEL_MARKS.has(m));
            const hasSukun = letter.marks.includes(SUKUN);

            // Ikhfa haqiqi: noon sakinah (sukun or unvowelled) before ikhfa letter
            const followingLetterObj = next || nextWordFirst;
            const followingLetter = followingLetterObj?.ch;
            if (letter.ch === 'ن' && !letter.marks.includes(SHADDA)
                && (hasSukun || !hasVowel)
                && followingLetter && IKHFA_LETTERS.has(followingLetter)) {
                add(wi, li, 'Ikhfa', 'ikhfa_haqiqi');
                return;
            }

            // Idgham bi Ghunnah (naqis): noon sakinah before ي ن م و — no
            // shaddah is printed on the following ي/و, yet a 2-harakah nasal
            // hold is required. Skipped when the following ن/م carries a
            // printed shaddah (covered by the shaddah branch on that letter).
            if (letter.ch === 'ن' && !letter.marks.includes(SHADDA)
                && (hasSukun || !hasVowel)
                && followingLetter && IDGHAM_GHUNNA_LETTERS.has(followingLetter)
                && !(followingLetterObj.marks?.includes(SHADDA)
                    && (followingLetter === 'ن' || followingLetter === 'م'))) {
                add(wi, li, 'Ghunnah', 'idgham_ghunna');
                return;
            }

            // Ikhfa shafawi: meem sakinah before ba.
            // Word-final meem before a ba-initial next word always counts
            // (e.g. يَعْلَمُ بِأَنَّ), even when the meem carries its own vowel.
            if (letter.ch === 'م') {
                const following = next?.ch === 'ب' ? next : (li === letters.length - 1 ? nextWordFirst : null);
                const isWordFinal = li === letters.length - 1;
                if (following?.ch === 'ب' && (isWordFinal || hasSukun || !hasVowel)) {
                    add(wi, li, 'Ikhfa', 'ikhfa_shafawi');
                    return;
                }
            }
        });

        // Ikhfa haqiqi via tanween on the word's last letter + ikhfa letter next word
        const last = letters[letters.length - 1];
        const nextFirst = parsedWords[wi + 1]?.[0];
        if (last && nextFirst && last.marks.some((m) => TANWEEN.has(m))) {
            if (IKHFA_LETTERS.has(nextFirst.ch)) {
                add(wi, letters.length - 1, 'Ikhfa', 'ikhfa_haqiqi');
            } else if (IDGHAM_GHUNNA_LETTERS.has(nextFirst.ch)
                && !(nextFirst.marks?.includes(SHADDA)
                    && (nextFirst.ch === 'ن' || nextFirst.ch === 'م'))) {
                // Idgham Naqis bi Ghunnah without printed shaddah (شَأْنٌ يُغْنِيهِ).
                add(wi, letters.length - 1, 'Ghunnah', 'idgham_ghunna');
            }
        }
    });

    return spots;
}

function goertzelPower(samples, start, length, freq, sampleRate) {
    const omega = (2 * Math.PI * freq) / sampleRate;
    const coeff = 2 * Math.cos(omega);
    let s0 = 0;
    let s1 = 0;
    let s2 = 0;
    for (let i = 0; i < length; i++) {
        // Hann window: without it, a 700 Hz vowel leaks across the low band.
        const hann = 0.5 - 0.5 * Math.cos((2 * Math.PI * i) / Math.max(1, length - 1));
        s0 = samples[start + i] * hann + coeff * s1 - s2;
        s2 = s1;
        s1 = s0;
    }
    return s1 * s1 + s2 * s2 - coeff * s1 * s2;
}

// Nasal band probes. The low band is widened upward (…340, 420 Hz) so a
// murmur whose pitch/harmonics drift during the hold still registers, but
// deliberately stops below 500 Hz: on typical mics the oral "a" vowel's
// first formant region (500 Hz probe) otherwise scores as nasal as the
// murmur itself (measured 0.95 vs 0.66 for the old band on a real take).
// Fricative-band probes (>=1800 Hz) are down-weighted (0.5): a nasal murmur
// sliding into soft fricative hiss (ش س ص ز ف ث) stays voiced-nasal and must
// not be penalised as oral merely for the accompanying hiss.
const NASAL_LOW_FREQS = [120, 180, 260, 340, 420];
const NASAL_HIGH_FREQS = [500, 700, 900, 1200, 1800, 2800];
const FRICATIVE_WEIGHT = 0.5;
function highBandPower(powerAt) {
    let high = 0;
    for (const f of NASAL_HIGH_FREQS) high += powerAt(f) * (f >= 1800 ? FRICATIVE_WEIGHT : 1);
    return high;
}

/**
 * Nasal resonance score over a span: share of low-band (120-420 Hz) energy
 * versus high-band (500-2800 Hz). Nasal murmur is low-band dominant with
 * dampened oral harmonics; oral vowels carry much more high-band energy.
 */
function nasalScore(samples, sampleRate, startSeconds, endSeconds) {
    const win = Math.round(sampleRate * 0.025);
    const hop = Math.round(sampleRate * 0.01);
    const lowFreqs = NASAL_LOW_FREQS;
    const highFreqs = NASAL_HIGH_FREQS;
    const scores = [];
    const firstStart = Math.round(startSeconds * sampleRate);
    const lastStart = Math.round(endSeconds * sampleRate) - win;
    if (lastStart < firstStart || firstStart < 0 || lastStart + win > samples.length) return null;
    for (let start = firstStart; start <= lastStart; start += hop) {
        let low = 0;
        for (const f of lowFreqs) low += goertzelPower(samples, start, win, f, sampleRate);
        const high = highBandPower((f) => goertzelPower(samples, start, win, f, sampleRate));
        if (low + high > 0) scores.push(low / (low + high));
    }
    if (!scores.length) return null;
    scores.sort((a, b) => a - b);
    return scores[Math.floor(scores.length / 2)];
}

function nasalFrameScores(samples, sampleRate, fromSeconds, toSeconds, minRms = 0) {
    const win = Math.round(sampleRate * 0.025);
    const hop = Math.round(sampleRate * 0.01);
    const lowFreqs = NASAL_LOW_FREQS;
    const highFreqs = NASAL_HIGH_FREQS;
    const frames = [];
    const firstStart = Math.max(0, Math.round(fromSeconds * sampleRate));
    const lastStart = Math.min(samples.length - win, Math.round(toSeconds * sampleRate) - win);
    for (let start = firstStart; start <= lastStart; start += hop) {
        // Energy gate: near-silent frames carry no nasal evidence however
        // their (noise) spectrum happens to score.
        let rms = 0;
        if (minRms > 0) {
            let sum = 0;
            for (let i = start; i < start + win; i++) sum += samples[i] * samples[i];
            rms = Math.sqrt(sum / win);
        }
        let low = 0;
        for (const f of lowFreqs) low += goertzelPower(samples, start, win, f, sampleRate);
        const high = highBandPower((f) => goertzelPower(samples, start, win, f, sampleRate));
        frames.push({
            startSeconds: start / sampleRate,
            endSeconds: (start + win) / sampleRate,
            score: (low + high > 0 && rms >= minRms) ? low / (low + high) : 0,
        });
    }
    return frames;
}

/**
 * Contiguous nasal segment around a span: frames scoring >= minScore,
 * bridging dips of up to `hangoverMs` (pitch/volume fluctuations inside one
 * hold must not clip its start or end; trailing bridged frames below the
 * threshold are trimmed, so the hangover only joins real nasal frames),
 * anchored at the frame nearest the span centre (or the nearest nasal
 * frame within the search window).
 */
function nasalSegment(samples, sampleRate, spanStartS, spanEndS, minScore, hangoverMs = 150, minRms = 0, searchBeforeS = 0.35, searchAfterS = 0.35) {
    const gapFrames = Math.max(2, Math.round(hangoverMs / 10)); // frame hop is 10 ms
    const frames = nasalFrameScores(samples, sampleRate, spanStartS - searchBeforeS, spanEndS + searchAfterS, minRms);
    if (!frames.length) return null;
    const center = (spanStartS + spanEndS) / 2;
    let anchor = frames.reduce((best, frame, index) => (
        Math.abs(frame.startSeconds - center) < Math.abs(frames[best].startSeconds - center) ? index : best
    ), 0);
    if (frames[anchor].score < minScore) {
        const nasalIndexes = frames.map((f, i) => (f.score >= minScore ? i : -1)).filter((i) => i >= 0);
        if (!nasalIndexes.length) return null;
        anchor = nasalIndexes.reduce((best, i) => (
            Math.abs(frames[i].startSeconds - center) < Math.abs(frames[best].startSeconds - center) ? i : best
        ), nasalIndexes[0]);
        if (Math.abs(frames[anchor].startSeconds - center) > 0.3) return null;
    }
    let left = anchor;
    let gap = 0;
    while (left > 0) {
        if (frames[left - 1].score >= minScore) {
            left--;
            gap = 0;
        } else if (++gap <= gapFrames) {
            left--;
        } else {
            left++;
            break;
        }
    }
    let right = anchor;
    gap = 0;
    while (right < frames.length - 1) {
        if (frames[right + 1].score >= minScore) {
            right++;
            gap = 0;
        } else if (++gap <= gapFrames) {
            right++;
        } else {
            right--;
            break;
        }
    }
    while (left < anchor && frames[left].score < minScore) left++;
    while (right > anchor && frames[right].score < minScore) right--;
    const segment = frames.slice(left, right + 1);
    if (!segment.length) return null;
    const scores = segment.map((f) => f.score).sort((a, b) => a - b);
    return {
        seconds: segment[segment.length - 1].endSeconds - segment[0].startSeconds,
        startSeconds: segment[0].startSeconds,
        endSeconds: segment[segment.length - 1].endSeconds,
        score: scores[Math.floor(scores.length / 2)],
    };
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

// attr_ghunna head classes: 0 none, 1 plain, 2 geminate (mushaddadah),
// 3 ikhfa, 4 idgham with ghunna.
function ghunnaExpectedClass(subtype) {
    if (subtype === 'ghunnah_mushaddadah') return 2;
    if (subtype === 'idgham_ghunna') return 4;
    return 3;
}

/**
 * Median probability of the expected ghunna class (2 geminate for
 * mushaddadah, 3 ikhfa, 4 idgham) over a time range, from the SDK
 * attr_ghunna head (5 softmax classes at 20 ms frames). Null when the
 * head is unavailable.
 */
function ghunnaHeadScore(head, subtype, startSeconds, endSeconds) {
    if (!head || !Number.isInteger(head.frames) || !Number.isInteger(head.classes) || head.classes < 5) {
        return null;
    }
    const expectedClass = ghunnaExpectedClass(subtype);
    const headFrameMs = Number.isFinite(head.frameMs) && head.frameMs > 0 ? head.frameMs : 20;
    const from = Math.max(0, Math.floor((startSeconds * 1000) / headFrameMs));
    const to = Math.min(head.frames - 1, Math.ceil((endSeconds * 1000) / headFrameMs));
    if (to < from) return null;
    const values = [];
    for (let frame = from; frame <= to; frame++) {
        const value = head.values[frame * head.classes + expectedClass];
        if (Number.isFinite(value)) values.push(value);
    }
    if (!values.length) return null;
    values.sort((a, b) => a - b);
    return values[Math.floor(values.length / 2)];
}

function isUsableGhunnaHead(head) {
    return Boolean(head)
        && Number.isInteger(head.frames) && head.frames > 0
        && Number.isInteger(head.classes) && head.classes >= 5
        && head.values && head.values.length >= head.frames * head.classes;
}

/**
 * Contiguous segment where the attr_ghunna head assigns at least `minProb`
 * probability to the expected class (2 geminate / 3 ikhfa), anchored at the
 * frame nearest the span centre. This is the model's own nasal evidence —
 * when present it defines the held duration, so a rapid oral pass-through
 * measures ~0 s instead of borrowing the surrounding vowels' duration.
 *
 * Edge hysteresis: a real hold's head probability fades gradually at its
 * start/end (and dips mid-hold with pitch/volume swings), so the core
 * segment is extended on each side while the probability stays at or above
 * `edgeProb`, bridging dips of up to `hangoverMs`, up to `maxExtendMs` per
 * side. The reported score remains the median over the core (>= minProb)
 * frames only, so the verdict evidence is unchanged — only the measured
 * duration stops clipping at the core's edges.
 */
function ghunnaHeadSegment(head, subtype, spanStartS, spanEndS, options = {}) {
    if (!isUsableGhunnaHead(head)) {
        return null;
    }
    const minProb = Number.isFinite(options.minProb) ? options.minProb : 0.35;
    const edgeProb = Number.isFinite(options.edgeProb) ? options.edgeProb : 0.2;
    const hangoverMs = Number.isFinite(options.hangoverMs) ? options.hangoverMs : 150;
    const maxExtendMs = Number.isFinite(options.maxExtendMs) ? options.maxExtendMs : 400;
    const searchBeforeS = (Number.isFinite(options.searchBeforeMs) ? options.searchBeforeMs : 600) / 1000;
    const searchAfterS = (Number.isFinite(options.searchAfterMs) ? options.searchAfterMs : 600) / 1000;
    const expectedClass = ghunnaExpectedClass(subtype);
    const headFrameMs = Number.isFinite(head.frameMs) && head.frameMs > 0 ? head.frameMs : 20;
    const frameSeconds = headFrameMs / 1000;
    const gapFrames = Math.max(1, Math.round(hangoverMs / headFrameMs));
    const maxExtendFrames = Math.max(0, Math.round(maxExtendMs / headFrameMs));
    const probAt = (frame) => {
        const value = head.values[frame * head.classes + expectedClass];
        return Number.isFinite(value) ? value : 0;
    };
    const from = Math.max(0, Math.floor(((spanStartS - searchBeforeS) * 1000) / headFrameMs));
    const to = Math.min(head.frames - 1, Math.ceil(((spanEndS + searchAfterS) * 1000) / headFrameMs));
    if (to < from) return null;

    const centerFrame = Math.round((((spanStartS + spanEndS) / 2) * 1000) / headFrameMs);
    let anchor = -1;
    let bestDistance = Infinity;
    for (let frame = from; frame <= to; frame++) {
        if (probAt(frame) < minProb) continue;
        const distance = Math.abs(frame - centerFrame);
        if (distance < bestDistance) {
            bestDistance = distance;
            anchor = frame;
        }
    }
    if (anchor < 0) return null;

    let left = anchor;
    let gap = 0;
    while (left > from) {
        if (probAt(left - 1) >= minProb) {
            left--;
            gap = 0;
        } else if (++gap <= gapFrames) {
            left--;
        } else {
            left++;
            break;
        }
    }
    let right = anchor;
    gap = 0;
    while (right < to) {
        if (probAt(right + 1) >= minProb) {
            right++;
            gap = 0;
        } else if (++gap <= gapFrames) {
            right++;
        } else {
            right--;
            break;
        }
    }
    while (left < anchor && probAt(left) < minProb) left++;
    while (right > anchor && probAt(right) < minProb) right--;

    const coreLeft = left;
    const coreRight = right;

    // Edge extension at the weaker threshold (capped per side).
    let extendedLeft = coreLeft;
    gap = 0;
    for (let frame = coreLeft - 1; frame >= from && coreLeft - frame <= maxExtendFrames; frame--) {
        if (probAt(frame) >= edgeProb) {
            extendedLeft = frame;
            gap = 0;
        } else if (++gap > gapFrames) {
            break;
        }
    }
    let extendedRight = coreRight;
    gap = 0;
    for (let frame = coreRight + 1; frame <= to && frame - coreRight <= maxExtendFrames; frame++) {
        if (probAt(frame) >= edgeProb) {
            extendedRight = frame;
            gap = 0;
        } else if (++gap > gapFrames) {
            break;
        }
    }

    const probs = [];
    for (let frame = coreLeft; frame <= coreRight; frame++) probs.push(probAt(frame));
    probs.sort((a, b) => a - b);
    return {
        seconds: (extendedRight - extendedLeft + 1) * frameSeconds,
        startSeconds: extendedLeft * frameSeconds,
        endSeconds: (extendedRight + 1) * frameSeconds,
        coreSeconds: (coreRight - coreLeft + 1) * frameSeconds,
        score: probs[Math.floor(probs.length / 2)] ?? null,
    };
}

/**
 * Measure each Ghunnah/Ikhfa spot's nasal hold and gate its verdict.
 * Mutates and returns the judgeTake result, adding `result.ghunnah`.
 */
export function enrichGhunnahWithAcoustics(result, samples, sampleRate, options = {}) {
    if (!result || !options.expectedText) {
        return result;
    }

    const spots = parseUthmaniGhunnahSpots(options.expectedText);
    if (!spots.length) {
        result.ghunnah = [];
        return result;
    }

    const frameMs = Number.isFinite(options.frameMs) && options.frameMs > 0 ? options.frameMs : 20;
    const thresholds = { ...GHUNNAH_THRESHOLDS, ...(options.thresholds || {}) };
    const spansByUnit = new Map((result.spans || []).map((span) => [span[0], span]).filter(([, s]) => Array.isArray(s)));
    const enabled = options.enabled !== false;

    let envelope = null;
    let noiseFloorValue = null;
    let speechFloor = null;
    if (samples?.length && Number.isFinite(sampleRate) && sampleRate > 0) {
        envelope = buildEnvelope(samples, sampleRate);
        noiseFloorValue = percentile(envelope.values, 0.1) ?? 0;
        // Absolute floor only (parity with Madd): a noise-scaled floor
        // vetoes quiet-but-real holds at the end of long takes.
        speechFloor = 0.004;
    }

    const items = [];
    const segmentRecords = [];
    let accurateCount = 0;
    let weakCount = 0;

    function judgeAcoustic(acoustic) {
        if (!enabled || !acoustic?.available) {
            if (!enabled) return { verdict: 'unchecked', reason: 'acoustic_unavailable' };
            return { verdict: 'weak', reason: acoustic?.reason === 'no_speech' ? 'missed' : 'acoustic_unavailable' };
        }
        if (acoustic.held_s < thresholds.ignoreBelow) return { verdict: 'weak', reason: 'missed' };
        if (acoustic.held_s < thresholds.min) return { verdict: 'weak', reason: 'too_short' };
        if (acoustic.held_s > thresholds.max) return { verdict: 'weak', reason: 'too_long' };
        if (acoustic.ghunna_head_score !== null && acoustic.ghunna_head_score < 0.35) {
            // The model's trained ghunna head does not see nasal resonance
            // here (oral pass-through), however long the voicing lasted.
            return { verdict: 'weak', reason: 'missed' };
        }
        if (acoustic.ghunna_head_score === null && acoustic.nasal_score !== null && acoustic.nasal_score < thresholds.nasalMinScore) {
            // Sustained voicing without nasal resonance (oral pass-through).
            return { verdict: 'weak', reason: 'missed' };
        }
        if (acoustic.ghunna_head_score === null && acoustic.nasal_contrast !== null && acoustic.nasal_contrast < thresholds.nasalMinContrast) {
            // No nasal contrast vs the flanking vowels: ordinary voicing
            // was measured, not a nasal hold.
            return { verdict: 'weak', reason: 'missed' };
        }
        return { verdict: 'pass', reason: 'accurate' };
    }

    for (const spot of spots) {
        // Target token: the spot letter's consonant token within its word.
        const wordTokenIndexes = [];
        (result.path || []).forEach((token, index) => {
            if ((result.path_word || [])[index] === spot.wordIndex && token >= 2 && token <= 30) {
                wordTokenIndexes.push(index);
            }
        });
        // Prefer the ordinal consonant token (phoneme order = letter order);
        // token-name search is only a fallback — picking the first token
        // *named* like the spot letter can grab a later identical letter
        // (e.g. the second noon in ٱنصُرْنِى) and measure the wrong vowel.
        const ordinalIndex = wordTokenIndexes[spot.letterIndex];
        const namedIndex = ordinalIndex === undefined && spot.letter
            ? wordTokenIndexes.find((index) => {
                try {
                    return result.tokenName?.(result.path[index]) === spot.letter;
                } catch {
                    return false;
                }
            })
            : undefined;
        const targetIndex = ordinalIndex
            ?? namedIndex
            ?? wordTokenIndexes[wordTokenIndexes.length - 1]
            ?? null;
        const span = targetIndex !== null ? spansByUnit.get(targetIndex) : null;

        let acoustic = null;
        let currentSegment = null;
        let currentCentre = null;
        if (enabled && envelope && span) {
            const spanStartS = (span[1] * frameMs) / 1000;
            const spanEndS = (span[2] * frameMs) / 1000;
            // Measure the nasal murmur itself, not the surrounding oral
            // vowels: the timing span for a nasal consonant can be a few
            // frames while the murmur runs on into neighbouring tokens.
            // When the attr_ghunna head is available it is authoritative:
            // its segment (with edge hysteresis) defines the duration, and
            // if it hears no nasal here the hold is 0 s — the spectral
            // segment must not borrow the neighbouring vowels' duration.
            // The spectral segment is only a fallback when the head itself
            // is unavailable.
            const headAvailable = isUsableGhunnaHead(options.ghunnaHead);
            const isIdgham = spot.subtype === 'idgham_ghunna';
            // Word-final tanween/noon spots: the murmur sounds after this
            // span and alignment can park it in the next token's span, well
            // past the usual window — search further forward there, but cap
            // the extension at the next word's main vowel onset (+250 ms
            // tolerance, >=450 ms past this span) so the search cannot run
            // away into the following word.
            let searchAfterMs = spot.wordFinalLetter ? 1000 : 600;
            let spectralAfterS = spot.wordFinalLetter ? 0.9 : 0.35;
            if (spot.wordFinalLetter && targetIndex !== null) {
                let nextVowelStartS = null;
                for (let idx = targetIndex + 1; idx < (result.path || []).length; idx++) {
                    const wi = (result.path_word || [])[idx];
                    if (wi > spot.wordIndex + 1) break;
                    if (wi === spot.wordIndex + 1 && result.path[idx] >= 31 && result.path[idx] <= 36) {
                        const sp = spansByUnit.get(idx);
                        if (sp) nextVowelStartS = (sp[1] * frameMs) / 1000;
                        break;
                    }
                }
                if (nextVowelStartS !== null) {
                    const capMs = Math.max(450, (nextVowelStartS - spanEndS) * 1000);
                    searchAfterMs = Math.min(searchAfterMs, capMs);
                    spectralAfterS = Math.min(spectralAfterS, capMs / 1000);
                }
            }
            // Backward bound for word-initial idgham: the murmur begins
            // after the previous word's last vowel, so do not search deeper
            // into that word than its final vowel's end (floor 450 ms for
            // alignment drift).
            let searchBeforeMs = isIdgham ? thresholds.idghamSearchBeforeMs : 600;
            if (isIdgham && targetIndex !== null) {
                for (let idx = targetIndex - 1; idx >= 0; idx--) {
                    const wi = (result.path_word || [])[idx];
                    if (wi < spot.wordIndex - 1) break;
                    if (wi === spot.wordIndex - 1 && result.path[idx] >= 31 && result.path[idx] <= 36) {
                        const sp = spansByUnit.get(idx);
                        if (sp) {
                            const prevVowelEndS = (sp[2] * frameMs) / 1000;
                            if (prevVowelEndS < spanStartS) {
                                searchBeforeMs = Math.min(
                                    searchBeforeMs,
                                    Math.max(450, (spanStartS - prevVowelEndS) * 1000),
                                );
                            }
                        }
                        break;
                    }
                }
            }
            const headSegment = headAvailable
                ? ghunnaHeadSegment(options.ghunnaHead, spot.subtype, spanStartS, spanEndS, {
                    minProb: thresholds.headMinProb,
                    edgeProb: thresholds.headEdgeProb,
                    hangoverMs: thresholds.headHangoverMs,
                    maxExtendMs: thresholds.headMaxExtendMs,
                    searchBeforeMs,
                    searchAfterMs,
                })
                : null;
            const spectralSegment = nasalSegment(
                samples, sampleRate, spanStartS, spanEndS,
                thresholds.nasalMinScore, thresholds.nasalHangoverMs, speechFloor ?? 0,
                isIdgham ? searchBeforeMs / 1000 : 0.35,
                spectralAfterS,
            );
            let segment = null;
            if (headSegment) {
                segment = { ...headSegment, fromHead: true };
                // Spectral-union extension: the head confirms a nasal hold
                // here (core exists), but timing-span misalignment can clip
                // its segment to a fraction of the real murmur while the
                // nasal spectrum audibly continues. When the spectral
                // segment overlaps the head segment, extend the measured
                // duration to their union, capped per side. A spot the head
                // does not confirm at all (no core) never reaches this —
                // oral pass-throughs still measure 0 s.
                if (spectralSegment) {
                    const overlap = Math.min(headSegment.endSeconds, spectralSegment.endSeconds)
                        - Math.max(headSegment.startSeconds, spectralSegment.startSeconds);
                    if (overlap > 0.05) {
                        const capS = thresholds.spectralUnionExtendMs / 1000;
                        let unionStart = Math.max(
                            Math.min(headSegment.startSeconds, spectralSegment.startSeconds),
                            headSegment.startSeconds - capS,
                        );
                        let unionEnd = Math.min(
                            Math.max(headSegment.endSeconds, spectralSegment.endSeconds),
                            headSegment.endSeconds + capS,
                        );
                        // Anti vowel spillover: the spectral segment may only
                        // extend the timer into frames the head at least
                        // weakly credits as nasal (median expected-class
                        // probability over the extension region), OR into a
                        // steady, strongly nasal plateau (low envelope
                        // variation + high nasal score) — the shape of a
                        // deliberate murmur the head mislabels as vowel.
                        // Rushed syllable transitions fail both tests:
                        // varying envelope/formants and no head credit.
                        const extensionAllowed = (fromS, toS) => {
                            const med = ghunnaHeadScore(options.ghunnaHead, spot.subtype, fromS, toS);
                            if (med !== null && med >= thresholds.unionMinHeadProb) return true;
                            const vals = [];
                            for (let i = 0; i < envelope.times.length; i++) {
                                if (envelope.times[i] >= fromS && envelope.times[i] <= toS) vals.push(envelope.values[i]);
                            }
                            if (vals.length < 10) return false;
                            const mean = vals.reduce((a, b) => a + b, 0) / vals.length;
                            if (!(mean > 0)) return false;
                            const variance = vals.reduce((a, b) => a + (b - mean) ** 2, 0) / vals.length;
                            const cv = Math.sqrt(variance) / mean;
                            if (cv > 0.25) return false;
                            const medNasal = nasalScore(samples, sampleRate, fromS, toS);
                            return medNasal !== null && medNasal >= 0.8;
                        };
                        if (unionStart < headSegment.startSeconds - 0.02
                            && !extensionAllowed(unionStart, headSegment.startSeconds)) {
                            unionStart = headSegment.startSeconds;
                        }
                        if (unionEnd > headSegment.endSeconds + 0.02
                            && !extensionAllowed(headSegment.endSeconds, unionEnd)) {
                            unionEnd = headSegment.endSeconds;
                        }
                        segment = {
                            ...segment,
                            seconds: unionEnd - unionStart,
                            startSeconds: unionStart,
                            endSeconds: unionEnd,
                        };
                    }
                }
            } else if (!headAvailable) {
                segment = spectralSegment;
            }
            if (segment) {
                currentSegment = segment;
                currentCentre = (spanStartS + spanEndS) / 2;
                let peak = 0;
                for (let i = 0; i < envelope.times.length; i++) {
                    if (envelope.times[i] >= segment.startSeconds && envelope.times[i] <= segment.endSeconds) {
                        peak = Math.max(peak, envelope.values[i]);
                    }
                }
                if (speechFloor !== null && peak < speechFloor) {
                    // Near-silence: report the effective held value (0) the
                    // verdict checked, keeping the raw segment for debug.
                    acoustic = {
                        available: false,
                        reason: 'no_speech',
                        held_s: 0,
                        raw_segment_s: round(segment.seconds),
                        start_s: round(segment.startSeconds),
                        end_s: round(segment.endSeconds),
                        nasal_score: round(segment.score, 2),
                        peak_rms: round(peak, 5),
                        speech_floor: round(speechFloor, 5),
                    };
                } else {
                    // Contrast vs the neighbouring vowels (immediate token
                    // spans): ordinary vowels (esp. i/u) are also low-band
                    // dominant through a typical mic, so an absolute score
                    // alone passes oral pass-throughs. A real nasal murmur
                    // stands out from its immediate neighbours.
                    const flankScores = [];
                    for (const neighbour of [spansByUnit.get(targetIndex - 1), spansByUnit.get(targetIndex + 1)]) {
                        if (!neighbour) continue;
                        const s = nasalScore(
                            samples,
                            sampleRate,
                            (neighbour[1] * frameMs) / 1000,
                            (neighbour[2] * frameMs) / 1000,
                        );
                        if (s !== null) flankScores.push(s);
                    }
                    if (!flankScores.length) {
                        const flankBefore = nasalScore(samples, sampleRate, segment.startSeconds - 0.25, segment.startSeconds - 0.03);
                        const flankAfter = nasalScore(samples, sampleRate, segment.endSeconds + 0.03, segment.endSeconds + 0.25);
                        if (flankBefore !== null) flankScores.push(flankBefore);
                        if (flankAfter !== null) flankScores.push(flankAfter);
                    }
                    const flankScore = flankScores.length
                        ? flankScores.reduce((a, b) => a + b, 0) / flankScores.length
                        : null;
                    const nasalScoreValue = segment.fromHead
                        ? nasalScore(samples, sampleRate, segment.startSeconds, segment.endSeconds)
                        : segment.score;
                    acoustic = {
                        available: true,
                        span_s: round(((span[2] - span[1]) * frameMs) / 1000),
                        start_s: round(segment.startSeconds),
                        end_s: round(segment.endSeconds),
                        held_s: round(segment.seconds),
                        nasal_score: round(nasalScoreValue, 2),
                        ghunna_head_score: round(segment.fromHead
                            ? segment.score
                            : ghunnaHeadScore(options.ghunnaHead, spot.subtype, segment.startSeconds, segment.endSeconds), 2),
                        ghunna_core_s: segment.fromHead ? round(segment.coreSeconds) : null,
                        nasal_flank_score: round(flankScore, 2),
                        nasal_contrast: round(flankScore !== null && nasalScoreValue !== null ? nasalScoreValue - flankScore : null, 2),
                        required_min_s: thresholds.min,
                        required_max_s: thresholds.max,
                    };
                }
            } else {
                const trim = spanEndS - spanStartS > 0.08 ? 0.02 : 0;
                const score = nasalScore(samples, sampleRate, spanStartS + trim, spanEndS - trim);
                acoustic = {
                    available: true,
                    span_s: round(((span[2] - span[1]) * frameMs) / 1000),
                    start_s: round(spanStartS),
                    end_s: round(spanStartS),
                    held_s: 0,
                    nasal_score: round(score, 2),
                    ghunna_head_score: round(ghunnaHeadScore(options.ghunnaHead, spot.subtype, spanStartS, spanEndS), 2),
                    required_min_s: thresholds.min,
                    required_max_s: thresholds.max,
                };
            }
        }

        const { verdict, reason } = judgeAcoustic(acoustic);

        const item = {
            i: targetIndex,
            wordIndex: spot.wordIndex,
            letterIndex: spot.letterIndex,
            rule: spot.rule,
            subtype: spot.subtype,
            acoustic,
            verdict,
            verdict_reason: reason,
            flagged: { strict: verdict === 'weak' },
        };
        items.push(item);
        if (currentSegment && acoustic?.available) {
            segmentRecords.push({ segment: currentSegment, centre: currentCentre, item });
        }

        if (acoustic?.available) {
            console.debug(
                `[Ghunnah] unit ${targetIndex} (${spot.rule}/${spot.subtype}) start=${acoustic.start_s}s end=${acoustic.end_s}s held=${acoustic.held_s}s verdict=${verdict}`,
            );
        }
        if (verdict === 'pass') accurateCount++;
        else if (verdict === 'weak') weakCount++;
    }

    // Consecutive nasal spots (e.g. tanween idgham into a word-initial
    // shaddah, then noon sakinah idgham into the next word) share one
    // continuous murmur: each spot's segment independently expands over the
    // whole stretch, so both double-count the overlap and can exceed the
    // maximum together. Split overlapping consecutive segments at the
    // valley of the head's nasal probability between their span centres
    // (the intervening short vowel), falling back to the centres' midpoint
    // when that probability is flat — each spot keeps its nearer portion
    // of the shared nasal — then re-judge the clipped durations.
    if (segmentRecords.length > 1) {
        const ordered = [...segmentRecords].sort((a, b) => a.centre - b.centre);
        const splitBoundaryBetween = (left, right) => {
            const midpoint = (left.centre + right.centre) / 2;
            const head = options.ghunnaHead;
            if (!isUsableGhunnaHead(head)) return midpoint;
            const headFrameMs = Number.isFinite(head.frameMs) && head.frameMs > 0 ? head.frameMs : 20;
            const frameSeconds = headFrameMs / 1000;
            const leftClass = ghunnaExpectedClass(left.item.subtype);
            const rightClass = ghunnaExpectedClass(right.item.subtype);
            const probAt = (cls, frame) => {
                const v = head.values[frame * head.classes + cls];
                return Number.isFinite(v) ? v : 0;
            };
            const fromFrame = Math.max(0, Math.round((left.centre * 1000) / headFrameMs));
            const toFrame = Math.min(head.frames - 1, Math.round((right.centre * 1000) / headFrameMs));
            if (toFrame <= fromFrame) return midpoint;
            let bestFrame = -1;
            let bestValue = Infinity;
            let maxValue = -Infinity;
            for (let f = fromFrame; f <= toFrame; f++) {
                const avg = (probAt(leftClass, f) + probAt(rightClass, f)) / 2;
                if (avg < bestValue) { bestValue = avg; bestFrame = f; }
                if (avg > maxValue) maxValue = avg;
            }
            if (bestFrame < 0 || maxValue - bestValue < 0.1) return midpoint;
            return (bestFrame + 0.5) * frameSeconds;
        };
        for (let k = 1; k < ordered.length; k++) {
            const left = ordered[k - 1];
            const right = ordered[k];
            if (left.segment.endSeconds <= right.segment.startSeconds) continue;
            let boundary = splitBoundaryBetween(left, right);
            if (boundary < right.segment.startSeconds || boundary > left.segment.endSeconds) {
                boundary = (left.centre + right.centre) / 2;
            }
            if (boundary < right.segment.startSeconds || boundary > left.segment.endSeconds) {
                boundary = (right.segment.startSeconds + left.segment.endSeconds) / 2;
            }
            left.segment = {
                ...left.segment,
                endSeconds: boundary,
                seconds: Math.max(0, boundary - left.segment.startSeconds),
                splitBoundaryS: boundary,
            };
            right.segment = {
                ...right.segment,
                startSeconds: boundary,
                seconds: Math.max(0, right.segment.endSeconds - boundary),
                splitBoundaryS: boundary,
            };
            for (const rec of [left, right]) {
                const a = rec.item.acoustic;
                if (!a?.available) continue;
                a.start_s = round(rec.segment.startSeconds);
                a.end_s = round(rec.segment.endSeconds);
                a.held_s = round(rec.segment.seconds);
                a.shared_nasal_split_s = round(rec.segment.splitBoundaryS);
                if (rec.segment.fromHead) {
                    a.nasal_score = round(nasalScore(samples, sampleRate, rec.segment.startSeconds, rec.segment.endSeconds), 2);
                    if (a.nasal_flank_score !== null && a.nasal_score !== null) {
                        a.nasal_contrast = round(a.nasal_score - a.nasal_flank_score, 2);
                    }
                }
                const judged = judgeAcoustic(a);
                rec.item.verdict = judged.verdict;
                rec.item.verdict_reason = judged.reason;
                rec.item.flagged = { strict: judged.verdict === 'weak' };
            }
        }
        accurateCount = items.filter((item) => item.verdict === 'pass').length;
        weakCount = items.filter((item) => item.verdict === 'weak').length;
    }

    result.ghunnah = items;
    result.acoustic_ghunnah = {
        available: Boolean(envelope),
        frame_ms: frameMs,
        total: items.length,
        accurate: accurateCount,
        weak: weakCount,
        thresholds,
    };
    if (weakCount > 0) result.has_flags = true;

    return result;
}
