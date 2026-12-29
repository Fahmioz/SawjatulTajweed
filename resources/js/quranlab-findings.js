export const SITE_CLASS_LABELS = {
    vowel_sub: 'Possible vowel difference',
    vowel_del: 'Possible missing vowel',
    vowel_ins: 'Possible extra vowel',
    short_to_long: 'Possible short vowel held too long',
    long_to_short: 'Possible long vowel held too short',
    cons_sub: 'Possible consonant difference',
    cons_del: 'Possible missing consonant',
};

export const VOWEL_INFO = {
    31: { kind: 'short', letter: 'a', name: 'short fatha (a)' },
    32: { kind: 'short', letter: 'i', name: 'short kasra (i)' },
    33: { kind: 'short', letter: 'u', name: 'short damma (u)' },
    34: { kind: 'long', letter: 'ā', name: 'long ā (fatha + alif)' },
    35: { kind: 'long', letter: 'ī', name: 'long ī (kasra + ya)' },
    36: { kind: 'long', letter: 'ū', name: 'long ū (damma + waw)' },
};

function expectedWords(expectedText) {
    return String(expectedText || '')
        .replace(/<[^>]*>/g, ' ')
        .replace(/[﴿﴾۝]/g, ' ')
        .split(/\s+/)
        .filter((word) => word && !/^[\u0660-\u0669\d]+$/.test(word));
}

function tokenLabel(result, id) {
    if (VOWEL_INFO[id]) return VOWEL_INFO[id].name;
    const name = typeof result?.tokenName === 'function' ? result.tokenName(id) : null;
    return name ? String(name) : `sound ${id}`;
}

function findVowelPosition(window, alternative) {
    const length = Math.min(window.length, alternative.length);
    for (let index = 0; index < length; index++) {
        const expected = window[index];
        const heard = alternative[index];
        if (VOWEL_INFO[expected] && VOWEL_INFO[heard] && expected !== heard) return index;
    }
    return -1;
}

function findConsonantPosition(window, alternative) {
    const length = Math.min(window.length, alternative.length);
    for (let index = 0; index < length; index++) {
        const expected = window[index];
        const heard = alternative[index];
        if (expected !== heard && !VOWEL_INFO[expected] && !VOWEL_INFO[heard]) return index;
    }
    return -1;
}

// The one token present in `left` but not matched in `right` (multiset).
function unmatchedToken(left, right) {
    const counts = new Map();
    for (const token of right) counts.set(token, (counts.get(token) || 0) + 1);
    for (const token of left) {
        const count = counts.get(token) || 0;
        if (count > 0) counts.set(token, count - 1);
        else return token;
    }
    return null;
}

/**
 * Turn one flagged site class into a human-readable, word-level finding.
 * Pure function: safe to unit test without the SDK or browser.
 */
export function describeSiteFinding({ siteClass, window = [], alternative = [], result = null }) {
    const vowelPos = findVowelPosition(window, alternative);
    const expectedVowelId = vowelPos >= 0 ? window[vowelPos] : null;
    const heardVowelId = vowelPos >= 0 ? alternative[vowelPos] : null;
    const expectedVowel = expectedVowelId != null ? VOWEL_INFO[expectedVowelId] : null;
    const heardVowel = heardVowelId != null ? VOWEL_INFO[heardVowelId] : null;

    let message = 'Possible pronunciation difference in this sound.';
    let expectedToken = expectedVowelId;
    let heardToken = heardVowelId;

    if (siteClass === 'vowel_sub' && expectedVowel && heardVowel) {
        message = `Expected ${expectedVowel.name}, but the recitation sounded closer to ${heardVowel.name}.`;
    } else if (siteClass === 'vowel_del') {
        const removed = unmatchedToken(window, alternative);
        const info = VOWEL_INFO[removed];
        expectedToken = removed;
        heardToken = null;
        message = info
            ? `Expected ${info.name}, but the vowel was not clearly heard.`
            : 'A vowel expected here was not clearly heard.';
    } else if (siteClass === 'vowel_ins') {
        const added = unmatchedToken(alternative, window);
        const info = VOWEL_INFO[added];
        expectedToken = null;
        heardToken = added;
        message = info
            ? `An extra ${info.name} was heard here.`
            : 'An extra vowel was heard here.';
    } else if (siteClass === 'short_to_long' && expectedVowel && heardVowel) {
        message = `Expected ${expectedVowel.name}, but it sounded closer to ${heardVowel.name} (held too long).`;
    } else if (siteClass === 'long_to_short' && expectedVowel && heardVowel) {
        message = `Expected ${expectedVowel.name}, but it sounded closer to ${heardVowel.name} (not held long enough).`;
    } else if (siteClass === 'cons_sub') {
        const pos = findConsonantPosition(window, alternative);
        if (pos >= 0) {
            expectedToken = window[pos];
            heardToken = alternative[pos];
            message = `Expected ${tokenLabel(result, expectedToken)}, but the recitation sounded closer to ${tokenLabel(result, heardToken)}.`;
        }
    } else if (siteClass === 'cons_del') {
        const removed = unmatchedToken(window, alternative);
        if (removed != null) {
            expectedToken = removed;
            heardToken = null;
            message = `Expected ${tokenLabel(result, removed)}, but it was not clearly heard.`;
        }
    }

    return {
        message,
        expectedToken: expectedToken ?? null,
        heardToken: heardToken ?? null,
        expectedVowel: expectedVowel?.letter ?? null,
        heardVowel: heardVowel?.letter ?? null,
    };
}

/**
 * Read `result.sites` from judgeTake() and return one advisory finding per
 * flagged site (the engine's strongest site_class only, so a single vowel
 * mistake is not reported three times).
 */
export function extractSiteFindings(result, { set = 'strict', expectedText = '', displayWords = [] } = {}) {
    if (!result || !Array.isArray(result.sites)) return [];
    const fallbackWords = expectedWords(expectedText);
    const findings = [];

    for (const site of result.sites) {
        const flagged = site?.flagged?.[set];
        const siteClass = flagged?.site_class;
        if (!siteClass || !SITE_CLASS_LABELS[siteClass]) continue;
        const info = site.classes?.[siteClass];
        if (!info) continue;

        const wordIndex = Number.isInteger(site.word)
            ? site.word
            : (Number.isInteger(result.path_word?.[site.i]) ? result.path_word[site.i] : -1);
        const wordText = (wordIndex >= 0 && (displayWords[wordIndex] || fallbackWords[wordIndex])) || '';
        const described = describeSiteFinding({
            siteClass,
            window: Array.isArray(site.window) ? site.window : [],
            alternative: Array.isArray(info.alternative) ? info.alternative : [],
            result,
        });

        findings.push({
            type: siteClass,
            label: SITE_CLASS_LABELS[siteClass],
            wordIndex,
            wordText,
            message: described.message,
            expectedToken: described.expectedToken,
            heardToken: described.heardToken,
            expectedVowel: described.expectedVowel,
            heardVowel: described.heardVowel,
            fused: Number.isFinite(info.fused) ? info.fused : null,
            unitIndex: site.i,
        });
    }

    findings.sort((a, b) => a.wordIndex - b.wordIndex || a.unitIndex - b.unitIndex);
    return findings;
}

export function groupFindingsByWord(findings) {
    const groups = [];
    const byWord = new Map();
    for (const finding of Array.isArray(findings) ? findings : []) {
        const key = finding.wordIndex;
        if (!byWord.has(key)) {
            const group = { wordIndex: key, wordText: finding.wordText, findings: [] };
            byWord.set(key, group);
            groups.push(group);
        }
        byWord.get(key).findings.push(finding);
    }
    return groups;
}
