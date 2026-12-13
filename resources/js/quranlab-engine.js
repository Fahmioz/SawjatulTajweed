const BLANK = 0;
const WORD_BAR = 1;
const CONSONANTS = Array.from({ length: 29 }, (_, index) => index + 2);
const SITE_CONSONANTS = Array.from({ length: 28 }, (_, index) => index + 2);
const VOWELS = [31, 32, 33, 34, 35, 36];
const QALQALAH_LETTERS = new Set([3, 6, 9, 17, 22]);
const LENGTH_PAIRS = new Map([[31, 34], [32, 35], [33, 36], [34, 31], [35, 32], [36, 33]]);
const EMPTY = Number.NEGATIVE_INFINITY;

function logAdd(a, b) {
    if (a === EMPTY) return b;
    if (b === EMPTY) return a;
    const high = Math.max(a, b);
    return high + Math.log1p(Math.exp(Math.min(a, b) - high));
}

function logAdd3(a, b, c) {
    return logAdd(logAdd(a, b), c);
}

function clip(value, limits) {
    return Math.max(limits[0], Math.min(limits[1], value));
}

function normalizedPath(input) {
    const units = [];
    const words = [];

    input.units.forEach((unit, index) => {
        if (unit === WORD_BAR) return;
        units.push(unit);
        words.push(input.words[index]);
    });

    if (units.length !== words.length || units.length === 0) {
        throw new Error('The Quran Lab reference must contain units with word indexes.');
    }

    return { units, words };
}

function makeHead(name, source) {
    if (!source || !Number.isInteger(source.frames) || !Number.isInteger(source.classes)
        || source.values.length !== source.frames * source.classes) {
        throw new Error(`The finished take is missing a valid ${name} head.`);
    }

    return { name, frames: source.frames, classes: source.classes, values: source.values };
}

function makeInter1(head) {
    const values = new Float64Array(head.frames * head.classes);

    for (let frame = 0; frame < head.frames; frame++) {
        const source = frame * head.classes;
        const target = source;
        values[target] = logAdd(head.values[source], head.values[source + WORD_BAR]);
        for (let token = 1; token < head.classes; token++) {
            values[target + token] = token === WORD_BAR ? EMPTY : head.values[source + token];
        }
    }

    return { name: 'inter1_log_probs', frames: head.frames, classes: head.classes, values };
}

function ctcLikelihood(head, units) {
    const states = new Int16Array(units.length * 2 + 1);
    for (let index = 0; index < units.length; index++) states[index * 2 + 1] = units[index];

    let previous = new Float64Array(states.length).fill(EMPTY);
    previous[0] = head.values[BLANK];
    if (states.length > 1) previous[1] = head.values[states[1]];

    for (let frame = 1; frame < head.frames; frame++) {
        const row = frame * head.classes;
        const current = new Float64Array(states.length).fill(EMPTY);

        for (let state = 0; state < states.length; state++) {
            let incoming = previous[state];
            if (state > 0) incoming = logAdd(incoming, previous[state - 1]);
            if (state > 1 && states[state] !== BLANK && states[state] !== states[state - 2]) {
                incoming = logAdd(incoming, previous[state - 2]);
            }
            current[state] = incoming + head.values[row + states[state]];
        }

        previous = current;
    }

    return states.length === 1
        ? previous[0]
        : logAdd(previous[states.length - 1], previous[states.length - 2]);
}

function logLikelihood(head, units, cache) {
    const key = units.join(',');
    if (!cache.has(key)) cache.set(key, ctcLikelihood(head, units));
    return cache.get(key);
}

function alternativesForWindow(window) {
    const alternatives = [];

    window.forEach((token, position) => {
        const group = token >= 2 && token <= 30
            ? CONSONANTS
            : token >= 31 && token <= 36
                ? VOWELS
                : [];

        group.forEach((replacement) => {
            if (replacement === token) return;
            const units = window.slice();
            units[position] = replacement;
            const lengthMate = LENGTH_PAIRS.get(token);
            const type = token >= 31 && token <= 36
                ? replacement === lengthMate
                    ? (token <= 33 ? 'short_to_long' : 'long_to_short')
                    : 'vowel_sub'
                : 'cons_sub';
            alternatives.push({ units, type, label: `sub${position}:${replacement}` });
        });

        const deleted = window.slice();
        deleted.splice(position, 1);
        alternatives.push({
            units: deleted,
            type: token >= 31 && token <= 36 ? 'vowel_del' : 'cons_del',
            label: `del${position}`,
        });

        if (token >= 2 && token <= 30 && !window.slice(position + 1).some((next) => VOWELS.includes(next))) {
            VOWELS.forEach((vowel) => {
                const inserted = window.slice();
                inserted.splice(position + 1, 0, vowel);
                alternatives.push({
                    units: inserted,
                    type: 'vowel_ins',
                    label: `ins${position}:${vowel}`,
                });
            });
        }
    });

    return alternatives;
}

function statusAllows(status, check, optIn) {
    return status === 'validated' || (status !== 'off' && optIn.has(check));
}

function statusAt(context, check) {
    if (check === 'madd' || check === 'lazim') {
        return context.madd?.status ?? 'off';
    }
    if (check === 'qalqalah') return context.qalqalah?.status ?? 'off';
    if (check === 'gemination') return context.gemination?.status ?? 'off';
    if (check === 'word') return context.word?.status ?? 'off';
    return context.sites?.[check]?.status ?? 'off';
}

function thresholdForSite(context, check, set) {
    return context.sites?.[check]?.thresholds?.[set];
}

function editResult(headA, headB, baselineA, baselineB, alternative, fusion, caches) {
    const llrA = logLikelihood(headA, alternative.units, caches.a) - baselineA;
    const llrB = logLikelihood(headB, alternative.units, caches.b) - baselineB;
    const weights = fusion.a || {};
    const weight = weights[alternative.type] ?? weights.default;
    let fused = Number.isFinite(weight) ? weight * llrA + (1 - weight) * llrB : EMPTY;
    if (!Number.isFinite(fused)) fused = -30;
    fused = clip(fused, fusion.clip || [-30, 30]);

    return {
        alternative: alternative.reportedUnits ?? alternative.units,
        label: alternative.label,
        llr_log_probs: clip(Number.isFinite(llrA) ? llrA : -30, [-30, 30]),
        llr_inter1: clip(Number.isFinite(llrB) ? llrB : -30, [-30, 30]),
        fused,
    };
}

function chooseBest(target, type, value) {
    if (!target[type] || value.fused > target[type].fused) target[type] = value;
}

function viterbiSpans(path, words, timing) {
    const states = [BLANK];
    const unitStates = [];

    path.forEach((unit, index) => {
        if (index > 0 && words[index] !== words[index - 1]) states.push(BLANK);
        unitStates.push(states.length);
        states.push(unit);
    });
    states.push(BLANK);

    const stateCount = states.length;
    const back = Array.from({ length: timing.frames }, () => new Int32Array(stateCount).fill(-1));
    let previous = new Float64Array(stateCount).fill(EMPTY);
    previous[0] = timing.values[BLANK];
    if (stateCount > 1) previous[1] = timing.values[states[1]];

    for (let frame = 1; frame < timing.frames; frame++) {
        const row = frame * timing.classes;
        const current = new Float64Array(stateCount).fill(EMPTY);

        for (let state = 0; state < stateCount; state++) {
            let best = previous[state];
            let from = state;
            if (state > 0 && previous[state - 1] > best) {
                best = previous[state - 1];
                from = state - 1;
            }
            if (state > 1
                && states[state - 1] === BLANK
                && states[state] !== states[state - 2]
                && previous[state - 2] > best) {
                best = previous[state - 2];
                from = state - 2;
            }
            current[state] = best + timing.values[row + states[state]];
            back[frame][state] = from;
        }

        previous = current;
    }

    let state = stateCount - 1;
    if (previous[stateCount - 2] > previous[state]) state--;
    const aligned = new Int32Array(timing.frames);

    for (let frame = timing.frames - 1; frame >= 0; frame--) {
        aligned[frame] = state;
        if (frame > 0) state = back[frame][state];
    }

    return unitStates.map((stateIndex, unitIndex) => {
        let first = -1;
        let end = -1;
        for (let frame = 0; frame < aligned.length; frame++) {
            if (aligned[frame] === stateIndex) {
                if (first < 0) first = frame;
                end = frame + 1;
            }
        }
        return [unitIndex, first, end];
    });
}

function meanClassValues(head, classIndexes, start, end) {
    if (start >= end || start >= head.frames) return null;
    const to = Math.min(end, head.frames);
    let sum = 0;

    for (let frame = start; frame < to; frame++) {
        const row = frame * head.classes;
        for (const classIndex of classIndexes) sum += head.values[row + classIndex];
    }

    return sum / (to - start);
}

function median(values) {
    if (values.length === 0) return null;
    const sorted = values.slice().sort((a, b) => a - b);
    const middle = Math.floor(sorted.length / 2);
    return sorted.length % 2 === 0
        ? (sorted[middle - 1] + sorted[middle]) / 2
        : sorted[middle];
}

function pathSpans(path, spans) {
    return new Map(spans.map((span) => [span[0], [span[1], span[2]]]));
}

function runMadd(context, input, path, spans, selectedSets, optIn) {
    const items = [];
    const byIndex = pathSpans(path, spans);
    const shortMedian = median(path
        .map((token, index) => VOWELS.slice(0, 3).includes(token) ? byIndex.get(index) : null)
        .filter(Boolean)
        .map(([start, end]) => end - start));
    const minShort = context.madd?.min_short_vowels ?? Number.POSITIVE_INFINITY;
    const hasEnoughShortVowels = path.filter((token) => token >= 31 && token <= 33).length >= minShort;

    for (const entry of input.lengthening || []) {
        const span = byIndex.get(entry.unit);
        const aaredAtStop = entry.aared_at_stop === true;
        let className = entry.class;
        let scoring = entry.scoring.slice();

        if (aaredAtStop && (className === 'fixed2' || !className)) {
            className = 'free';
            scoring = [2, 4, 6];
        }

        const ratio = span && hasEnoughShortVowels && shortMedian
            ? (span[1] - span[0]) / shortMedian
            : null;
        const flagged = {};
        const count = {};

        for (const set of selectedSets.lengthening) {
            if (ratio === null) {
                count[set] = null;
                flagged[set] = false;
                continue;
            }

            const cuts = context.madd?.preset_cuts?.[set]?.[className]
                ?? context.madd?.cuts?.[className]
                ?? context.madd?.preset_cuts?.[set]?.free
                ?? context.madd?.cuts?.free;
            if (!cuts) {
                count[set] = null;
                flagged[set] = false;
                continue;
            }

            const firstCut = cuts['2|4'];
            const secondCut = Math.max(cuts['4|6'] ?? firstCut, firstCut);
            const selectedCount = ratio < firstCut ? 2 : ratio < secondCut ? 4 : 6;
            count[set] = selectedCount;

            const status = className === 'lazim'
                ? (statusAt(context, 'lazim') === 'off' ? 'off' : statusAt(context, 'madd'))
                : statusAt(context, 'madd');
            const canShow = statusAllows(status, 'madd', optIn)
                && (className !== 'lazim' || statusAllows(context.madd?.cuts?.lazim?.status ?? 'off', 'lazim', optIn));
            flagged[set] = canShow && !scoring.includes(selectedCount);
        }

        items.push({
            i: entry.unit,
            class: className,
            scoring,
            aared_at_stop: aaredAtStop,
            ratio,
            count,
            flagged,
        });
    }

    return { short_vowel_median_frames: shortMedian, items };
}

function runQalqalah(context, path, pathWord, spans, attrHead, selectedSets, optIn) {
    if (!attrHead) return [];
    const byIndex = pathSpans(path, spans);
    const items = [];

    path.forEach((token, index) => {
        const nextIsVowelInWord = pathWord[index + 1] === pathWord[index]
            && path[index + 1] >= 31
            && path[index + 1] <= 36;
        if (!QALQALAH_LETTERS.has(token) || nextIsVowelInWord) return;
        const span = byIndex.get(index);
        if (!span) return;
        const start = span[1] + 2;
        const pBurst = meanClassValues(attrHead, [1, 2], start, start + 12);
        const flagged = {};

        for (const set of selectedSets.other) {
            const tau = context.qalqalah?.preset_tau?.[set] ?? context.qalqalah?.tau;
            flagged[set] = pBurst !== null
                && Number.isFinite(tau)
                && statusAllows(statusAt(context, 'qalqalah'), 'qalqalah', optIn)
                && pBurst < tau;
        }
        items.push({ i: index, p_burst: pBurst, flagged });
    });

    return items;
}

function runGemination(context, path, input, spans, gemHead, selectedSets, optIn) {
    if (!gemHead) return [];
    const byIndex = pathSpans(path, spans);
    const items = [];

    for (const index of input.geminate || []) {
        const span = byIndex.get(index);
        if (!span) continue;
        const pHeld = meanClassValues(gemHead, [1], span[0], span[1]);
        const flagged = {};

        for (const set of selectedSets.other) {
            const tau = context.gemination?.preset_tau?.[set] ?? context.gemination?.tau;
            flagged[set] = pHeld !== null
                && Number.isFinite(tau)
                && statusAllows(statusAt(context, 'gemination'), 'gemination', optIn)
                && pHeld < tau;
        }
        items.push({ i: index, p_held: pHeld, flagged });
    }

    return items;
}

function chooseSets(calibration, context) {
    const presets = Object.keys(calibration.presets || {});
    const siteSets = context.sites
        ? Object.values(context.sites)[0]?.thresholds
        : null;
    const lengthening = Object.keys(context.madd?.preset_cuts || {});
    return {
        sites: presets.filter((set) => siteSets?.[set] !== undefined),
        lengthening,
        other: presets,
    };
}

function runWordReadout(context, input, path, words, headA, headB, baselines, caches, optIn) {
    if (!context.word) return [];
    const grouped = [];
    path.forEach((token, index) => {
        const wordIndex = words[index];
        if (!grouped[wordIndex]) grouped[wordIndex] = [];
        grouped[wordIndex].push({ token, index });
    });

    return grouped.map((word, wordIndex) => {
        const units = word.map((unit) => unit.token);
        let best = null;
        let bestClass = null;
        let bestLabel = null;

        alternativesForWindow(units).forEach((alternative) => {
            if (alternative.units.length === 0) return;
            const value = editResult(headA, headB, baselines.a, baselines.b, alternative, context.fusion, caches);
            if (!best || value.fused > best.fused) {
                best = value;
                bestClass = alternative.type;
                bestLabel = alternative.label;
            }
        });

        const flagged = {};
        for (const set of context.word.presets ? Object.keys(context.word.presets) : []) {
            const preset = context.word.presets[set];
            const tau = Math.max(preset.tau, context.word.floor ?? EMPTY);
            flagged[set] = !!best
                && statusAllows(context.word.status, 'word', optIn)
                && best.fused >= tau;
        }

        return {
            i: wordIndex,
            fused: best?.fused ?? null,
            label: bestLabel,
            class: bestClass,
            flagged,
        };
    });
}

export function judgeTake({
    heads,
    calibration,
    contextName,
    input,
    tokens,
    set = 'strict',
    optIn = [],
    skipWordReadout = false,
    sitesForUnits = null,
}) {
    if (!calibration) throw new Error('The loaded model has no calibration; recitation feedback is unavailable.');
    const context = calibration.contexts?.[contextName];
    if (!context) throw new Error(`Calibration context "${contextName}" is not available.`);
    if (!input || !Array.isArray(input.units) || !Array.isArray(input.words)) {
        throw new Error('The Quran Lab reference units are unavailable for this take.');
    }

    const { units: path, words: pathWord } = normalizedPath(input);
    const headA = makeHead('log_probs', heads.get ? heads.get('log_probs') : heads.log_probs);
    const rawB = makeHead('inter1_log_probs', heads.get ? heads.get('inter1_log_probs') : heads.inter1_log_probs);
    const timing = makeHead('timing_log_probs', heads.get ? heads.get('timing_log_probs') : heads.timing_log_probs);
    const headB = makeInter1(rawB);
    const qalqalahHead = heads.get ? heads.get('attr_qalqalah') : heads.attr_qalqalah;
    const gemHead = heads.get ? heads.get('gem') : heads.gem;
    const caches = { a: new Map(), b: new Map() };
    const baselines = {
        a: logLikelihood(headA, path, caches.a),
        b: logLikelihood(headB, path, caches.b),
    };
    const spans = viterbiSpans(path, pathWord, timing);
    const selected = chooseSets(calibration, context);
    const selectedOptIn = new Set(optIn);
    const siteResults = [];
    const calibrationClassOrder = calibration.classes || [];

    const siteUnitSet = sitesForUnits ? new Set(sitesForUnits) : null;

    path.forEach((token, index) => {
        if (!SITE_CONSONANTS.includes(token)) return;
        // Long takes: only score sites the caller actually needs (e.g.
        // Qalqalah consonant identity). Each skipped site avoids ~60
        // full-path likelihood recomputations.
        if (siteUnitSet && !siteUnitSet.has(index)) return;
        const window = [token];
        if (VOWELS.includes(path[index + 1])) window.push(path[index + 1]);

        const bestByClass = {};
        alternativesForWindow(window).forEach((alternative) => {
            const candidate = {
                ...alternative,
                units: [
                    ...path.slice(0, index),
                    ...alternative.units,
                    ...path.slice(index + window.length),
                ],
                reportedUnits: alternative.units,
            };
            const value = editResult(headA, headB, baselines.a, baselines.b, candidate, context.fusion, caches);
            chooseBest(bestByClass, alternative.type, value);
        });

        const flagged = {};
        for (const preset of selected.sites) {
            const flaggedClasses = calibrationClassOrder.filter((siteClass) => {
                const best = bestByClass[siteClass];
                const threshold = thresholdForSite(context, siteClass, preset);
                return !!best
                    && Number.isFinite(threshold)
                    && statusAllows(statusAt(context, siteClass), siteClass, selectedOptIn)
                    && best.fused > threshold;
            });
            let siteClass = null;
            for (const candidate of flaggedClasses) {
                if (!siteClass || bestByClass[candidate].fused > bestByClass[siteClass].fused) siteClass = candidate;
            }
            flagged[preset] = { classes: flaggedClasses, site_class: siteClass };
        }

        siteResults.push({
            i: index,
            window,
            word: pathWord[index],
            classes: bestByClass,
            flagged,
        });
    });

    const madd = runMadd(context, input, path, spans, selected, selectedOptIn);
    const qalqalah = runQalqalah(context, path, pathWord, spans, qalqalahHead, selected, selectedOptIn);
    const gemination = runGemination(context, path, input, spans, gemHead, selected, selectedOptIn);
    const wordsResult = skipWordReadout
        ? []
        : runWordReadout(context, input, path, pathWord, headA, headB, baselines, caches, selectedOptIn);

    const sitesFlagged = siteResults.some((site) => site.flagged[set]?.classes.length);
    const maddFlagged = madd.items.some((item) => item.flagged[set]);
    const qalqalahFlagged = qalqalah.some((item) => item.flagged[set]);
    const geminationFlagged = gemination.some((item) => item.flagged[set]);
    const wordFlagged = wordsResult.some((word) => word.flagged[set]);

    return {
        path,
        path_word: pathWord,
        context: contextName,
        calibration_sha256: calibration.sha256 ?? null,
        set,
        opt_in: [...selectedOptIn],
        sites: siteResults,
        words: wordsResult,
        spans,
        madd,
        qalqalah,
        gemination,
        has_flags: sitesFlagged || maddFlagged || qalqalahFlagged || geminationFlagged || wordFlagged,
        validation: {
            sites: Object.keys(context.sites || {}).some((siteClass) => selectedOptIn.has(siteClass)),
            madd: selectedOptIn.has('madd') || selectedOptIn.has('lazim'),
            qalqalah: selectedOptIn.has('qalqalah'),
            gemination: selectedOptIn.has('gemination'),
            word: selectedOptIn.has('word'),
        },
        tokenName: (id) => tokens?.name?.(id) ?? String(id),
    };
}
