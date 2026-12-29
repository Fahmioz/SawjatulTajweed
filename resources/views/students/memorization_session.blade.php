@extends('layouts.student')

@section('title', 'Memorizing ' . $surahData['englishName'])
@section('user-role', 'Student • Memorization Test')

@section('navigation')
    @include('partials.student-nav')
@endsection

@section('content')
<div class="ms-wrap">

    {{-- Card Heading --}}
    <div class="ms-header">
        <div class="ms-header-row">
            <a href="{{ route('student.memorization.surah', $surahData['number']) }}" class="ms-back">
                <i class="fas fa-arrow-left"></i> Back
            </a>
            <div class="ms-surah-info">
                <div class="ms-surah-icon"><i class="fas fa-book-quran"></i></div>
                <div>
                    <div class="ms-surah-ar">{{ $surahData['name'] }}</div>
                    <div class="ms-surah-en">{{ $surahData['englishName'] }}</div>
                </div>
            </div>
            <div class="ms-ayah-badge">
                Ayah <span id="hdr-ayah">1</span> / {{ $surahData['totalAyahs'] }}
            </div>
        </div>

        <div class="ms-arabic-size-control">
            <label for="memorizationSessionArabicSize"><i class="fas fa-text-height"></i> Arabic Text Size</label>
            <input type="range" id="memorizationSessionArabicSize" min="1.9" max="4.2" step="0.1" value="2.3" aria-label="Adjust Arabic text size">
            <span class="ms-arabic-size-value" id="memorizationSessionArabicSizeValue">2.3rem</span>
        </div>
    </div>

    {{-- Ayah dots --}}
    <div class="ms-dots" id="ms-dots">
        @foreach ($ayahs as $i => $ayah)
            <div class="ms-dot" id="dot-{{ $i }}" title="Ayah {{ $ayah['number'] }}"></div>
        @endforeach
    </div>

    {{-- Progress bar --}}
    <div class="ms-progress-bar">
        <div class="ms-progress-fill" id="ms-prog"></div>
    </div>

    {{-- ── Idle screen ─────────────────────────────────────────────────── --}}
    <div class="ms-screen" id="scr-idle">
        <div class="idle-icon"><i class="fas fa-mosque"></i></div>
        <h2 style="margin:0; font-size:1.3rem; font-weight:900; color:#1a1a1a;">
            Ready to Memorize?
        </h2>
        <p style="margin:0; color:#4b5563; font-size:0.95rem; max-width:360px;">
            Recite <strong>{{ $surahData['englishName'] }}</strong> from memory —
            the text is hidden. Speak clearly and the app will follow along.
        </p>
        <p class="idle-hint">
            <i class="fas fa-info-circle"></i>
            If you say a wrong word, the session stops instantly and shows your mistake.
        </p>
        <p class="idle-hint ms-two-stage-hint">
            <i class="fas fa-wave-square"></i>
            Each ayah is checked in two stages: <strong>word recall</strong> while you recite
            (Web Speech), then a separate <strong>pronunciation check</strong> after the ayah
            (QuranLab). Pronunciation findings are advisory and unverified.
        </p>
        <p class="ms-pron-status is-loading" id="ms-pron-status" role="status" aria-live="polite">
            <i class="fas fa-spinner fa-spin"></i> Preparing pronunciation check…
        </p>
        <button class="btn-begin" id="btn-begin" onclick="startSession()" disabled>
            <i class="fas fa-microphone mic-icon"></i> Begin Recitation
        </button>
    </div>

    {{-- ── Active screen ───────────────────────────────────────────────── --}}
    <div class="ms-screen" id="scr-active" style="display:none; align-items:flex-start; text-align:right;">
        <div style="display:flex; align-items:center; justify-content:space-between; width:100%;">
            <div class="listening-bar">
                <div class="pulse-ring"></div> Listening
            </div>
            <div class="ayah-label">Ayah <span id="act-ayah">1</span></div>
        </div>
        <div class="transcript-box" id="transcript-box"></div>
        <div class="interim-box" id="interim-box"></div>
    </div>

    {{-- ── Post-ayah pronunciation check screen ─────────────────────────── --}}
    <div class="ms-screen ms-check-screen" id="scr-check" style="display:none; align-items:stretch; text-align:left;">
        <div class="ms-check-head">
            <div>
                <span class="ms-check-eyebrow">Post-ayah check</span>
                <h2 class="ms-check-title">Ayah <span id="chk-ayah">1</span> complete</h2>
            </div>
            <span class="ms-check-badge"><i class="fas fa-flask"></i> Unverified practice signal</span>
        </div>

        <div class="ms-check-row ms-check-recall">
            <i class="fas fa-check-circle"></i>
            <div>
                <strong>Word recall passed</strong>
                <span>All words and their order matched — checked live with Web Speech.</span>
            </div>
        </div>

        <div class="ms-check-card">
            <div class="ms-check-card-head">
                <div class="ms-check-card-title">
                    <i class="fas fa-wave-square"></i>
                    <div>
                        <strong>Pronunciation check</strong>
                        <small>QuranLab TajweedFormer V4 — vowel, tashkeel &amp; sound differences</small>
                    </div>
                </div>
                <span class="ms-check-status is-loading" id="chk-status">Checking pronunciation…</span>
            </div>
            <div class="ms-check-ayah" id="chk-ayah-display" dir="rtl" lang="ar"></div>
            <div class="ms-check-result" id="chk-result" aria-live="polite"></div>
            <p class="ms-check-disclaimer">
                <i class="fas fa-circle-info"></i>
                Possible pronunciation differences are an advisory practice signal, not a grade.
                This checker can miss some vowel/tashkeel mistakes; your teacher’s feedback is the only official assessment.
            </p>
        </div>

        <div class="ms-check-actions">
            <button type="button" class="btn-retry" id="chk-retry" onclick="retryAyahFromCheck()" hidden>
                <i class="fas fa-step-backward"></i> Retry Ayah
            </button>
            <button type="button" class="btn-begin" id="chk-continue" onclick="continueAfterCheck()" disabled>
                <span id="chk-continue-label">Continue to next ayah</span>
                <i class="fas fa-arrow-right"></i>
            </button>
        </div>
    </div>

    {{-- ── Error screen ────────────────────────────────────────────────── --}}
    <div class="ms-screen" id="scr-error" style="display:none; align-items:flex-start;">
        <div style="width:100%; text-align:center;">
            <div class="error-header-icon"><i class="fas fa-times-circle"></i></div>
            <p class="error-title">Mistake — Ayah <span id="err-ayah-num"></span></p>
        </div>
        {{-- Full ayah: green = correct words, red = mistake position, gray = remaining --}}
        <div class="err-ayah-display" id="err-ayah-display" dir="rtl"></div>
        <p class="err-detail" id="err-detail"></p>
        <p class="err-retry-guidance" id="err-retry-guidance"></p>
        <div class="err-actions" style="width:100%; justify-content:center; margin-top:10px;">
            <button class="btn-retry" onclick="retryWord()" title="Retry only the current word; correctly recited words in this ayah are kept.">
                <i class="fas fa-redo"></i> Try Again
            </button>
            <button class="btn-retry" onclick="retryAyah()" style="background:#f59e0b; border-color:#d97706;" title="Restart this ayah from word 1; previous ayahs are kept.">
                <i class="fas fa-step-backward"></i> Retry Ayah
            </button>
            <button class="btn-restart" onclick="restartSurah()">
                <i class="fas fa-sync"></i> Restart Surah
            </button>
        </div>
    </div>

    {{-- ── Success screen ──────────────────────────────────────────────── --}}
    <div class="ms-screen" id="scr-success" style="display:none;">
        <div class="success-icon"><i class="fas fa-check-circle"></i></div>
        <h2 class="success-title">Ma Sha Allah! 🌿</h2>
        <p class="success-sub">
            You've completed <strong>{{ $surahData['englishName'] }}</strong> —
            all {{ $surahData['totalAyahs'] }} ayahs recited correctly.
        </p>
        <p class="success-sub success-pron-note" id="success-pronunciation-note"></p>
        <a href="{{ route('student.memorization.surah', $surahData['number']) }}" class="btn-back-surah">
            <i class="fas fa-arrow-left"></i> Back to Surah
        </a>
    </div>

    {{-- Stop button (visible while active) --}}
    <div class="ms-stop-bar" id="stop-bar" style="display:none;">
        <button class="btn-stop" onclick="stopSession()">
            <i class="fas fa-stop-circle"></i> Stop
        </button>
    </div>

    {{-- Browser warning shown if no SR support --}}
    <div id="no-sr" style="display:none;" class="no-sr-warn">
        <i class="fas fa-exclamation-triangle"></i>
        Arabic speech recognition is not supported in this browser.
        Please use <strong>Chrome</strong> or <strong>Edge</strong> for the memorization feature.
    </div>
</div>

{{-- Hidden verse data for JS comparison (NOT shown to user) --}}
<script id="verse-data" type="application/json">@json($ayahs)</script>

@endsection

@section('extra-scripts')
@vite('resources/js/memorization-pronunciation.js')
<script>
// ── Verse data ──────────────────────────────────────────────────────────────
const VERSES = JSON.parse(document.getElementById('verse-data').textContent);

// ── Arabic size control ─────────────────────────────────────────────────────
const msSizeSlider = document.getElementById('memorizationSessionArabicSize');
const msSizeValue = document.getElementById('memorizationSessionArabicSizeValue');
if (msSizeSlider && msSizeValue) {
    const saved = localStorage.getItem('memorizationArabicSizeRem');
    const initial = saved ? parseFloat(saved) : parseFloat(msSizeSlider.value);
    if (!isNaN(initial)) {
        msSizeSlider.value = initial.toFixed(1);
        document.documentElement.style.setProperty('--memorization-session-arabic-size', initial.toFixed(1) + 'rem');
        msSizeValue.textContent = initial.toFixed(1) + 'rem';
    }

    msSizeSlider.addEventListener('input', function () {
        const next = parseFloat(this.value);
        if (isNaN(next)) return;
        document.documentElement.style.setProperty('--memorization-session-arabic-size', next.toFixed(1) + 'rem');
        msSizeValue.textContent = next.toFixed(1) + 'rem';
        localStorage.setItem('memorizationArabicSizeRem', next.toFixed(1));
    });
}

// ── Muqatta'at lexicon ───────────────────────────────────────────────────────
const LETTER_NAMES = {
    'ا':'الف','ل':'لام','م':'ميم','ح':'حا','ي':'يا',
    'ط':'طا','س':'سين','ك':'كاف','ه':'ها','ع':'عين',
    'ر':'را','ص':'صاد','ق':'قاف','ن':'نون',
};

const MUQATTAAT_CANONICAL = new Set([
    'الم', 'المص', 'الر', 'المر', 'كهيعص', 'طه', 'طسم', 'طس',
    'يس', 'ص', 'حم', 'عسق', 'ق', 'ن'
]);

const MUQATTAAT_PHRASE_PATTERNS = [
    { parts: ['الف','لام','ميم','صاد'], canonical: 'المص' },
    { parts: ['الف','لام','ميم','راء'], canonical: 'المر' },
    { parts: ['الف','لام','ميم'], canonical: 'الم' },
    { parts: ['الف','لام','راء'], canonical: 'الر' },
    { parts: ['الم','ص'], canonical: 'المص' },
    { parts: ['الم','ر'], canonical: 'المر' },
    { parts: ['كاف','ها','يا','عين','صاد'], canonical: 'كهيعص' },
    { parts: ['طا','سين','ميم'], canonical: 'طسم' },
    { parts: ['طا','سين'], canonical: 'طس' },
    { parts: ['طا','ها'], canonical: 'طه' },
    { parts: ['يا','سين'], canonical: 'يس' },
    { parts: ['حا','ميم'], canonical: 'حم' },
    { parts: ['عين','سين','قاف'], canonical: 'عسق' },
    { parts: ['صاد'], canonical: 'ص' },
    { parts: ['قاف'], canonical: 'ق' },
    { parts: ['نون'], canonical: 'ن' }
];

// Gentle normalization for letter-name tokens: strips diacritics, keeps medial alef
// intact (so لام stays لام), drops hamza (راء→را) and collapses elongated madd letters.
function normLetter(tok) {
    return (tok || '')
        .replace(/[\u064B-\u065F\u0610-\u061A]/g, '')
        .replace(/[\u0671أإآٱ]/g, 'ا')
        .replace(/ى/g, 'ي')
        .replace(/ة/g, 'ه')
        .replace(/\u0640/g, '')
        .replace(/ء/g, '')
        .replace(/[\u06D6-\u06FF]/g, '')
        .replace(/([\u0600-\u06FF])\1+/g, '$1')
        .replace(/[^\u0600-\u06FF]/g, '')
        .trim();
}

// Detect a Muqatta'at word (U+0653 Maddah Above marks each letter) and return ONE display unit.
// The student recites the letter names, but we display the full compact text (e.g. يسٓ)
// instead of separated letters once the whole phrase is matched.
function expandIfMuqattaat(word) {
    if (!word.includes('\u0653')) return null;
    const base = word
        .replace(/[\u064B-\u065F\u0610-\u061A\u0640\u0653\u0670]/g, '')
        .replace(/[\u0671أإآٱء]/g, 'ا');
    // Only treat this as a Muqatta'at phrase if it is a KNOWN disjoint-letter
    // sequence (e.g. المٓ, يسٓ, حمٓ). Ordinary words also contain the maddah
    // above (لَآ, مَآ) and must be matched as normal words instead.
    if (!MUQATTAAT_CANONICAL.has(base)) return null;
    const names = [...base].map(c => LETTER_NAMES[c]);
    if (names.length > 0 && names.every(n => n !== undefined)) {
        return {
            isMuqattaat: true,
            disp: word,            // full Arabic text to display
            seq: base,
            rawPhrase: names,      // letter names (human readable)
            phrase: names.map(normLetter), // normalized for matching
        };
    }
    return null;
}

// Expand a spoken compact Muqatta'at (e.g. يس, المص) back into letter names so it
// can be matched against the expected phrase.
function expandSpokenMuqattaat(tok) {
    if (!tok) return null;
    const isKnown = MUQATTAAT_CANONICAL.has(tok) ||
        MUQATTAAT_PHRASE_PATTERNS.some(p => p.canonical === tok);
    if (!isKnown) return null;
    const names = [...tok].map(c => LETTER_NAMES[c]);
    if (names.length > 0 && names.every(n => n !== undefined)) return names;
    return null;
}

// Pre-process each verse into a list of display/comparison units.
const processed = VERSES.map(v => {
    const units = [];
    v.text.trim().split(/\s+/).filter(w => w.length > 0).forEach(w => {
        const m = expandIfMuqattaat(w);
        if (m) {
            units.push(m);
        } else {
            const norm = normalizeAr(w);
            if (norm) {
                const unit = { isMuqattaat: false, disp: w, phrase: [norm], rawPhrase: [w] };
                const alts = [];
                // Hamzat al-wasl (ٱ) is a "dead" alef: when continuing (wasl) it is
                // elided, whether it leads the word (ٱلْحَكِيمِ) or follows a
                // connector (وَٱلْقُرْءَانِ). Also allow the form without it.
                if (w.includes('\u0671')) {
                    const elided = normalizeAr(w.replace(/\u0671/g, ''));
                    if (elided && elided !== norm) alts.push(elided);
                }
                // Small alif (superscript alef ٰ) is read as a long "aa". Accept the
                // common transcriptions so it is never wrongly flagged: the alif
                // maqsura kept as a plain ya (عَلَىٰ → على → علي) and an explicit alef.
                if (w.includes('\u0670')) {
                    const asYa = normalizeAr(w.replace(/[ىي]\u0670/g, function (m) { return m.charAt(0); }));
                    if (asYa && asYa !== norm && alts.indexOf(asYa) === -1) alts.push(asYa);
                    const withAlef = normalizeAr(w.replace(/\u0670/g, 'ا'));
                    if (withAlef && withAlef !== norm && alts.indexOf(withAlef) === -1) alts.push(withAlef);
                }
                if (alts.length) unit.alternatives = alts;
                units.push(unit);
            }
        }
    });
    return { number: v.number, units };
});

// Attempt to match the upcoming spoken tokens against one display unit.
// Returns the number of spoken tokens consumed if the unit fully matches, otherwise 0.
function matchUnit(unit, spoken, start) {
    const expected = unit.phrase;
    const rem = spoken.slice(start);
    const normFn = unit.isMuqattaat ? normLetter : normalizeAr;

    // A word with a leading wasl alef may be recited with the alef elided
    // (continuation/wasl), so match the whole unit against that form too.
    if (unit.alternatives && unit.alternatives.length && rem.length > 0) {
        const spokenNorm = normFn(rem[0]);
        if (unit.alternatives.indexOf(spokenNorm) !== -1) return 1;
    }

    let e = 0;
    let used = 0;

    while (e < expected.length) {
        if (used >= rem.length) return 0;
        const sp = normFn(rem[used]);
        const exp = expected[e];

        // 1) exact token match
        if (sp === exp) { e++; used++; continue; }

        // 2) spoken token is a compact Muqatta'at expanding to the expected letters
        const expanded = expandSpokenMuqattaat(sp);
        if (expanded && expanded.length > 0) {
            let ok = true;
            for (let k = 0; k < expanded.length; k++) {
                if (normLetter(expanded[k]) !== expected[e + k]) { ok = false; break; }
            }
            if (ok) { e += expanded.length; used++; continue; }
        }

        // 3) spoken token == concatenation of the next expected tokens (e.g. ياسين)
        let concat = '';
        let k = e;
        let joined = false;
        while (k < expected.length) {
            concat += expected[k];
            if (concat === sp) { e = k + 1; used++; joined = true; break; }
            if (concat.length > sp.length) break;
            k++;
        }
        if (joined) continue;

        // 4) spoken single letter equals the root letter of the expected name (e.g. ي vs يا)
        if (sp.length === 1 && exp.charAt(0) === sp) { e++; used++; continue; }

        return 0;
    }
    return used;
}

// ── Arabic normalization (diacritics stripped for comparison) ───────────────
function normalizeAr(s) {
    let t = s
        .replace(/[\u064B-\u065F\u0610-\u061A]/g, '')  // strip tashkeel (NOT \u0671) — also strips the maddah \u0653
        .replace(/\u0640/g, '')              // tatweel
        .replace(/[ىي]\u0670/g, 'ا')         // ىٰ / يٰ (alif maqsura/ya with superscript alef) = long "aa" → ا
        .replace(/\u0670/g, '')              // strip other small/superscript alif (ٰ)
        .replace(/[\u0671أإآٱء]/g, 'ا')      // alef wasla + variants + bare hamza → plain alef (hamzah recited as "aa" still matches)
        .replace(/ئ/g, 'ي')                 // hamza on ya → ya (Madd Wajib Muttasil: مَدّ followed by hamzah in one word)
        .replace(/ؤ/g, 'و')                 // hamza on waw → waw
        .replace(/ة/g,  'ه')                // ta marbuta
        .replace(/ى/g,  'ي')                // alef maqsura
        .replace(/[\u06E5\u06E6]/g, '')     // ۥ Small Waw / ۦ Small Ya → removed (optional long vowel, not interrupted by matching)
        .replace(/[\u06D6-\u06E4\u06E7-\u06FF]/g, ''); // strip Quranic annotation marks
    // Strip medial alef repeatedly. An alef is an optional long vowel; repeated
    // passes also collapse adjacent alefs from hamzah→alef (قرءان and قران both → قرن).
    let prev;
    do {
        prev = t;
        t = t.replace(/([\u0600-\u06FF])ا([\u0600-\u06FF])/g, '$1$2');
    } while (t !== prev);
    return t
        .replace(/^([وبفلك])ال(?=[تثدذرزسشصضطظن])/, '$1') // strip ال after connector before sun letter
        .replace(/ط/g, 'ت')                 // ط often transcribed as ت
        .replace(/[^\u0600-\u06FF]/g, '')   // keep Arabic only
        .trim();
}

// ── State ───────────────────────────────────────────────────────────────────
let st = {
    phase:      'idle',   // idle | active | checking | error | done
    ayahIdx:    0,
    wordIdx:    0,
    display:    [],       // [{t: word, ok: bool}]
    errInfo:    null,
    surahComplete: false,
};

// Pronunciation-check state (separate from word recall)
let pronunciationStream = null;
let pronunciationReports = [];
let pendingCheckToken = 0;
let sessionSeq = 0;
let ayahAudioIncomplete = false;
let pronunciationAvailable = false;

// ── UI helpers ──────────────────────────────────────────────────────────────
const memorizationSurahNumber = {{ (int) $surahData['number'] }};
const memorizationStatusUrl = '{{ route('student.memorization.status') }}';

async function markCurrentSurahMemorized() {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    for (const verse of processed) {
        try {
            await fetch(memorizationStatusUrl, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'Content-Type': 'application/json' },
                keepalive: true,
                body: JSON.stringify({
                    surah_number: memorizationSurahNumber,
                    ayah_number: verse.number,
                    status: 'memorized'
                })
            });
        } catch (e) { /* per-ayah saving must not hide recitation success */ }
    }
}

function show(id) {
    ['scr-idle','scr-active','scr-check','scr-error','scr-success'].forEach(s => {
        document.getElementById(s).style.display = (s === id) ? 'flex' : 'none';
    });
}

function showNotice(message) {
    const notice = document.getElementById('no-sr');
    if (notice) {
        notice.style.display = 'block';
        notice.textContent = message;
    }
    const stopBar = document.getElementById('stop-bar');
    if (stopBar) stopBar.style.display = 'none';
    show('scr-idle');
}

function micProblem(message) {
    st.phase = 'idle';
    showNotice(message);
}

function updateProgress() {
    if (!processed.length) return;
    const pct = (st.ayahIdx / processed.length) * 100;
    document.getElementById('ms-prog').style.width = pct + '%';
    const num = processed[Math.min(st.ayahIdx, processed.length - 1)].number;
    document.getElementById('hdr-ayah').textContent  = num;
    document.getElementById('act-ayah').textContent  = num;
}

function setDot(idx, cls) {
    const d = document.getElementById('dot-' + idx);
    if (d) d.className = 'ms-dot ' + cls;
}

function renderTranscript() {
    const box = document.getElementById('transcript-box');
    box.innerHTML = st.display.map(w => {
        if (w.sep) return `<span class="word-sep"> ۝ </span>`;
        return `<span class="${w.ok ? 'word-ok' : 'word-bad'}">${w.t}</span>`;
    }).join(' ');
    box.scrollTop = box.scrollHeight;
}

// ── Post-ayah pronunciation check (QuranLab, advisory) ──────────────────────
function pronApi() {
    return window.MemorizationPronunciation || null;
}

function setPronReadiness(kind, text) {
    const el = document.getElementById('ms-pron-status');
    if (!el) return;
    el.className = 'ms-pron-status is-' + kind;
    const icon = kind === 'ready'
        ? 'fa-circle-check'
        : kind === 'unavailable'
            ? 'fa-triangle-exclamation'
            : 'fa-spinner fa-spin';
    el.innerHTML = `<i class="fas ${icon}"></i> `;
    el.appendChild(document.createTextNode(text));
}

function setBeginEnabled(enabled) {
    const btn = document.getElementById('btn-begin');
    if (btn) btn.disabled = !enabled;
}

function initPronReadiness() {
    const pron = pronApi();
    if (!pron) {
        pronunciationAvailable = false;
        setPronReadiness('unavailable', 'Pronunciation checker script did not load — word recall still works.');
        setBeginEnabled(true);
        return;
    }
    setPronReadiness('loading', 'Preparing pronunciation check (QuranLab V4)…');
    pron.ready.then(ok => {
        if (ok) {
            pronunciationAvailable = true;
            const info = pron.modelInfo;
            const version = info
                ? ` ${info.id}${info.version ? ' · engine ' + info.version : ''}`
                : '';
            setPronReadiness('ready', `Pronunciation check ready (QuranLab${version}).`);
        } else {
            pronunciationAvailable = false;
            setPronReadiness(
                'unavailable',
                `Pronunciation check unavailable${pron.error ? ' — ' + pron.error : ''}. Word recall still works.`
            );
        }
        setBeginEnabled(true);
    }).catch(() => {
        pronunciationAvailable = false;
        setPronReadiness('unavailable', 'Pronunciation check unavailable. Word recall still works.');
        setBeginEnabled(true);
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initPronReadiness, { once: true });
} else {
    initPronReadiness();
}

async function startPronunciationCapture() {
    stopPronunciationCapture();
    const pron = pronApi();
    if (!pron || !navigator.mediaDevices?.getUserMedia) return false;
    try {
        pronunciationStream = await navigator.mediaDevices.getUserMedia({
            audio: {
                echoCancellation: true,
                noiseSuppression: false,
                autoGainControl: false,
                sampleRate: 16000,
            },
        });
        pron.beginCapture(pronunciationStream);
        return true;
    } catch (error) {
        console.warn('Pronunciation microphone capture unavailable:', error);
        if (pronunciationStream) {
            pronunciationStream.getTracks().forEach(track => { try { track.stop(); } catch (_) {} });
            pronunciationStream = null;
        }
        return false;
    }
}

function stopPronunciationCapture() {
    const pron = pronApi();
    if (pron) pron.stopCapture();
    if (pronunciationStream) {
        pronunciationStream.getTracks().forEach(track => { try { track.stop(); } catch (_) {} });
        pronunciationStream = null;
    }
}

function renderCheckAyah(verse, flaggedWords) {
    const el = document.getElementById('chk-ayah-display');
    if (!el) return;
    el.innerHTML = verse.units.map((unit, index) => {
        const flagged = flaggedWords && flaggedWords.has(index);
        return `<span class="chk-word${flagged ? ' is-flagged' : ''}">${unit.disp}</span>`;
    }).join(' ');
}

function renderCheckReport(report, verse) {
    const statusEl = document.getElementById('chk-status');
    const resultEl = document.getElementById('chk-result');
    const findings = Array.isArray(report.findings) ? report.findings : [];
    const flaggedWords = new Set(findings.map(f => f.wordIndex).filter(Number.isInteger));
    renderCheckAyah(verse, flaggedWords);
    resultEl.replaceChildren();

    if (report.status === 'judged') {
        statusEl.className = 'ms-check-status ' + (findings.length ? 'is-flagged' : 'is-clear');
        statusEl.textContent = findings.length
            ? `${findings.length} possible ${findings.length === 1 ? 'difference' : 'differences'} flagged`
            : 'No differences flagged';

        const summary = document.createElement('p');
        summary.className = 'ms-check-summary';
        summary.textContent = findings.length
            ? `QuranLab flagged the following possible pronunciation ${findings.length === 1 ? 'difference' : 'differences'}. Listen to the highlighted word and check the vowel with your teacher.`
            : 'No possible vowel, tashkeel or sound differences were flagged in this ayah. This does not confirm every sound was perfect — the checker can miss some differences.';
        resultEl.appendChild(summary);

        if (findings.length) {
            const groups = [];
            const byWord = new Map();
            for (const finding of findings) {
                if (!byWord.has(finding.wordIndex)) {
                    const group = { wordText: finding.wordText, findings: [] };
                    byWord.set(finding.wordIndex, group);
                    groups.push(group);
                }
                byWord.get(finding.wordIndex).findings.push(finding);
            }

            const list = document.createElement('div');
            list.className = 'ms-finding-list';
            for (const group of groups) {
                const card = document.createElement('div');
                card.className = 'ms-finding';

                const word = document.createElement('span');
                word.className = 'ms-finding-word';
                word.dir = 'rtl';
                word.lang = 'ar';
                word.textContent = group.wordText || 'Word';

                const body = document.createElement('div');
                body.className = 'ms-finding-body';
                for (const finding of group.findings) {
                    const line = document.createElement('div');
                    line.className = 'ms-finding-line';
                    const label = document.createElement('strong');
                    label.textContent = finding.label;
                    const message = document.createElement('span');
                    message.textContent = finding.message;
                    line.append(label, message);
                    body.appendChild(line);
                }
                card.append(word, body);
                list.appendChild(card);
            }
            resultEl.appendChild(list);
        }

        const meta = document.createElement('p');
        meta.className = 'ms-check-meta';
        const model = [report.model_id, report.model_version].filter(Boolean).join(' ');
        meta.textContent = (model ? `Checked with QuranLab ${model} · ` : '')
            + 'Strict preset · Advisory and unverified.';
        resultEl.appendChild(meta);
        return;
    }

    statusEl.className = 'ms-check-status is-unavailable';
    statusEl.textContent = report.status === 'skipped' ? 'Check skipped' : 'Check unavailable';
    const note = document.createElement('p');
    note.className = 'ms-check-summary is-unavailable';
    note.textContent = report.status === 'skipped'
        ? (report.reason || 'Pronunciation check was skipped for this ayah.')
        : `Pronunciation check is unavailable for this ayah${report.reason ? ` (${report.reason})` : ''}. Word recall is complete and you can continue.`;
    resultEl.appendChild(note);
}

async function beginPostAyahCheck(completedIndex, isLast) {
    const verse = processed[completedIndex];
    const pron = pronApi();
    const token = ++pendingCheckToken;
    const sessionAtStart = sessionSeq;
    st.surahComplete = isLast;

    document.getElementById('chk-ayah').textContent = verse.number;
    document.getElementById('chk-status').className = 'ms-check-status is-loading';
    document.getElementById('chk-status').textContent = 'Checking pronunciation…';
    document.getElementById('chk-continue').disabled = true;
    document.getElementById('chk-retry').hidden = true;
    const nextAyah = processed[st.ayahIdx];
    document.getElementById('chk-continue-label').textContent = isLast
        ? 'Finish surah'
        : `Continue to Ayah ${nextAyah ? nextAyah.number : ''}`;
    renderCheckAyah(verse, null);
    const resultBox = document.getElementById('chk-result');
    resultBox.innerHTML = '<p class="ms-check-waiting"><i class="fas fa-spinner fa-spin"></i> Analysing vowel and tashkeel pronunciation for this ayah…</p>';

    updateProgress();
    document.getElementById('hdr-ayah').textContent = verse.number;
    document.getElementById('stop-bar').style.display = 'flex';
    // Keep the recitation screen visible while the check runs. A clean ayah
    // auto-continues without interruption; only findings/errors show this screen.
    document.getElementById('interim-box').textContent = 'Checking pronunciation…';

    // Always end the current ayah's audio segment so the next ayah starts clean.
    const audio = pron && typeof pron.endAyah === 'function' ? pron.endAyah() : null;
    // Read and clear the retry marker synchronously, before any await, so a
    // word retry on the next ayah cannot be cleared by this ayah's late result.
    const audioIncomplete = ayahAudioIncomplete;
    ayahAudioIncomplete = false;

    let report;
    if (!pron) {
        report = { status: 'unavailable', reason: 'Pronunciation checker is not loaded.', ayah: verse.number, findings: [] };
    } else if (audioIncomplete) {
        report = { status: 'skipped', reason: 'This ayah had a word retry, so a clean full-ayah recording was not available. Use Retry Ayah if you want a pronunciation check for it.', ayah: verse.number, findings: [] };
    } else if (!audio || !audio.samples || !audio.samples.length) {
        report = { status: 'unavailable', reason: 'The microphone audio for this ayah was not captured.', ayah: verse.number, findings: [] };
    } else {
        report = await pron.analyzeAyah({
            surah: memorizationSurahNumber,
            ayah: verse.number,
            expectedText: VERSES[completedIndex]?.text || '',
            displayWords: verse.units.map(unit => unit.disp),
            samples: audio.samples,
            sampleRate: audio.sampleRate,
        });
    }

    // Ignore results from a session that has since been stopped or restarted.
    if (sessionSeq !== sessionAtStart) return;
    pronunciationReports[completedIndex] = report;
    if (token !== pendingCheckToken || st.phase !== 'checking') {
        // The student continued early; if they have already reached the
        // success screen, refresh its summary with this late result.
        if (st.phase === 'done') updateSuccessSummary();
        return;
    }

    document.getElementById('interim-box').textContent = '';
    const findings = Array.isArray(report.findings) ? report.findings : [];
    // Smooth path: no findings, skipped after a word retry, or checker not
    // available for the whole session -> move on without interrupting.
    const isClean = report.status === 'judged' && findings.length === 0;
    const isSilentUnavailable = report.status !== 'judged'
        && (report.status === 'skipped' || !pronunciationAvailable);
    if (isClean || isSilentUnavailable) {
        continueAfterCheck();
        return;
    }

    // Findings or an unexpected checker error: show them and wait for Continue.
    renderCheckReport(report, verse);
    document.getElementById('chk-continue').disabled = false;
    // Offer a full-ayah retry only when pronunciation differences were found.
    document.getElementById('chk-retry').hidden = !(report.status === 'judged' && findings.length > 0);
    show('scr-check');
}

function retryAyahFromCheck() {
    if (st.phase !== 'checking') return;
    const completedIndex = st.ayahIdx - 1;
    if (completedIndex < 0) return;
    pendingCheckToken++;
    st.surahComplete = false;
    delete pronunciationReports[completedIndex];

    // Rewind to the checked ayah: remove its transcript and reset the audio
    // take so the student recites the whole ayah cleanly from word 1.
    let keepCount = 0;
    for (let i = 0; i < completedIndex; i++) {
        keepCount += processed[i].units.length + 1; // +1 for separator
    }
    st.display = st.display.slice(0, keepCount);
    st.ayahIdx = completedIndex;
    st.wordIdx = 0;
    st.phase = 'active';
    st.errInfo = null;
    ayahAudioIncomplete = false;
    const pron = pronApi();
    if (pron) pron.resetAyah();
    setDot(completedIndex, 'active');
    updateProgress();
    document.getElementById('interim-box').textContent = '';
    document.getElementById('stop-bar').style.display = 'flex';
    document.getElementById('chk-retry').hidden = true;
    document.getElementById('chk-continue').disabled = true;
    renderTranscript();
    show('scr-active');
    if (recog) { try { recog.start(); } catch (e) {} }
}

function continueAfterCheck() {
    if (st.phase !== 'checking') return;
    pendingCheckToken++; // ignore a late result if the student continues early
    document.getElementById('chk-continue').disabled = true;
    document.getElementById('chk-retry').hidden = true;

    if (st.surahComplete) {
        st.phase = 'done';
        st.surahComplete = false;
        if (recog) { try { recog.stop(); } catch (_) {} }
        stopPronunciationCapture();
        document.getElementById('ms-prog').style.width = '100%';
        document.getElementById('stop-bar').style.display = 'none';
        document.querySelectorAll('.ms-dot').forEach(d => d.className = 'ms-dot done');
        updateSuccessSummary();
        show('scr-success');
        markCurrentSurahMemorized();
        return;
    }

    st.phase = 'active';
    const pron = pronApi();
    if (pron) pron.resetAyah();
    setDot(st.ayahIdx, 'active');
    updateProgress();
    document.getElementById('interim-box').textContent = '';
    document.getElementById('stop-bar').style.display = 'flex';
    show('scr-active');
    if (recog) { try { recog.start(); } catch (e) {} }
}

function updateSuccessSummary() {
    const el = document.getElementById('success-pronunciation-note');
    if (!el) return;
    const total = processed.length;
    const reports = pronunciationReports.filter(Boolean);
    const judged = reports.filter(r => r.status === 'judged');
    const flagged = judged.filter(r => r.findings && r.findings.length);
    const skipped = reports.filter(r => r.status !== 'judged');
    let text;
    if (!judged.length) {
        text = 'Pronunciation check was not available for this session. '
            + 'Your teacher’s assessment remains the official grade.';
    } else {
        const flaggedAyahs = flagged.map(r => r.ayah);
        text = `Pronunciation check (advisory, unverified): ${judged.length}/${total} ayah(s) checked, `
            + `${flagged.length} with a possible difference flagged`;
        if (flaggedAyahs.length) text += ` (Ayah ${flaggedAyahs.join(', ')})`;
        if (skipped.length) text += `, ${skipped.length} skipped or unavailable`;
        text += '. This checker can miss some vowel/tashkeel differences — your teacher’s feedback is the official grade.';
    }
    el.textContent = text;
}

// ── Speech Recognition ──────────────────────────────────────────────────────
const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
let recog = null;

if (!SR) {
    document.getElementById('no-sr').style.display = 'block';
} else {
    recog = new SR();
    recog.lang            = 'ar-SA';
    recog.continuous      = true;
    recog.interimResults  = true;
    recog.maxAlternatives = 3;

    recog.onresult = evt => {
        for (let i = evt.resultIndex; i < evt.results.length; i++) {
            if (evt.results[i].isFinal) {
                // Pick the alternative that best matches the upcoming expected unit(s)
                const alts = evt.results[i];
                let best = alts[0].transcript.trim();
                let bestScore = -1;
                const curVerse = processed[st.ayahIdx];
                if (curVerse) {
                    const curUnit = curVerse.units[st.wordIdx];
                    for (let a = 0; a < alts.length; a++) {
                        const altWords = alts[a].transcript.trim().split(/\s+/).filter(Boolean);
                        let score = 0;
                        if (curUnit) score = matchUnit(curUnit, altWords, 0);
                        if (score > bestScore) { bestScore = score; best = alts[a].transcript.trim(); }
                    }
                }
                processFinal(best);
                console.log('[Recitation Debug] Chosen alt:', JSON.stringify(best), '| score:', bestScore, '| alts:', [...alts].map(a => a.transcript));
            } else {
                document.getElementById('interim-box').textContent = evt.results[i][0].transcript;
            }
        }
    };

    recog.onerror = e => {
        if (e.error === 'no-speech' || e.error === 'aborted') return;
        console.warn('SR error:', e.error);
        if (e.error === 'not-allowed') {
            micProblem('Microphone access was denied. Please allow microphone permission for this site, then press Begin Recitation again.');
            try { recog.stop(); } catch (_) {}
        } else if (e.error === 'service-not-allowed' || e.error === 'audio-capture' || e.error === 'network' || e.error === 'language-not-supported') {
            micProblem('Arabic speech recognition could not start. Check your microphone, internet connection, browser permissions, and supported-browser requirements.');
            try { recog.stop(); } catch (_) {}
        }
    };

    recog.onend = () => {
        if (st.phase === 'active') { try { recog.start(); } catch(e) {} }
    };
}

// ── Core comparison ─────────────────────────────────────────────────────────
function processFinal(text) {
    if (st.phase !== 'active') return;

    const spoken = text.trim().split(/\s+/).filter(Boolean);

    // ── Debug: open browser console (F12) to see full recitation vs expected ──
    console.group('[Recitation Debug] ' + new Date().toLocaleTimeString());
    console.log('Spoken raw   :', JSON.stringify(text));
    console.log('Spoken words :', spoken);
    const _v = processed[st.ayahIdx];
    if (_v) {
        const _ui = st.wordIdx;
        console.log('Expected units:', _v.units.slice(_ui, _ui + spoken.length + 2)
            .map(u => ({ disp: u.disp, phrase: u.phrase })));
        console.log('Ayah', _v.number, '| unit pos', _ui + 1, '/', _v.units.length);
    }
    console.groupEnd();
    // ── End Debug ────────────────────────────────────────────────────────────

    let consumed = 0;
    while (st.phase === 'active' && consumed < spoken.length) {
        const verse = processed[st.ayahIdx];
        const unit  = verse.units[st.wordIdx];
        if (!unit) break;

        const n = matchUnit(unit, spoken, consumed);

        if (n > 0) {
            // ✓ Correct unit — display the full expected text (compact Muqatta'at,
            //   NOT separated letters) for matched Muqatta'at phrases
            consumed += n;
            st.display.push({ t: unit.disp, ok: true });
            st.wordIdx++;

            if (st.wordIdx >= verse.units.length) {
                // Ayah finished — word recall passed. Hand over to the
                // separate post-ayah pronunciation check before continuing.
                const completedIndex = st.ayahIdx;
                setDot(completedIndex, 'done');
                st.display.push({ sep: true });
                st.ayahIdx++;
                st.wordIdx = 0;
                renderTranscript();

                const isLast = st.ayahIdx >= processed.length;
                st.phase = 'checking';
                if (recog) { try { recog.stop(); } catch (_) {} }
                beginPostAyahCheck(completedIndex, isLast);
                return;
            }

            renderTranscript();
        } else {
            // ✗ Wrong unit — stop immediately
            const saidWord = spoken[consumed] || '';
            st.display.push({ t: saidWord, ok: false });
            st.phase = 'error';
            st.errInfo = {
                said:    saidWord,
                want:    unit.isMuqattaat ? unit.disp : (unit.rawPhrase[0] || unit.disp),
                ayahNum: verse.number,
                wordPos: st.wordIdx + 1,
                total:   verse.units.length,
            };

            if (recog) recog.stop();
            renderTranscript();
            setDot(st.ayahIdx, 'error');
            showError();
            return;
        }
    }

    document.getElementById('interim-box').textContent = '';
}

function showError() {
    const e     = st.errInfo;
    const verse = processed[st.ayahIdx];

    // Build full ayah: green = correctly said, red = mistake unit (shows expected), gray = remaining
    const html = verse.units.map((u, i) => {
        if (i < st.wordIdx)   return `<span class="err-w-ok">${u.disp}</span>`;
        if (i === st.wordIdx) return `<span class="err-w-bad" title="${e.said}">${u.disp}</span>`;
        return `<span class="err-w-rem">${u.disp}</span>`;
    }).join(' ');

    document.getElementById('err-ayah-display').innerHTML = html;
    document.getElementById('err-detail').innerHTML =
        `Word ${e.wordPos} of ${e.total} &mdash; ` +
        `You said <span class="said-hl">${e.said}</span>, ` +
        `expected <span class="want-hl">${e.want}</span>`;
    document.getElementById('err-ayah-num').textContent = e.ayahNum;
    const retryGuidance = document.getElementById('err-retry-guidance');
    if (retryGuidance) {
        retryGuidance.textContent = e.wordPos > 1
            ? `Try Again retries only word ${e.wordPos}; Retry Ayah starts this ayah from word 1.`
            : 'At word 1, both retry choices start this ayah at the same place.';
    }
    // Keep Stop available on a mistake; Try Again / Retry Ayah must never
    // remove the way to end the session.
    document.getElementById('stop-bar').style.display   = 'flex';
    show('scr-error');
}

// ── Controls ────────────────────────────────────────────────────────────────
async function startSession() {
    if (!recog) {
        showNotice('Arabic speech recognition is not supported in this browser. Try Microsoft Edge, Chrome, or another supported browser.');
        return;
    }
    if (!processed.length) {
        showNotice('No verses could be loaded for this surah. Please try again.');
        return;
    }

    const notice = document.getElementById('no-sr');
    if (notice) { notice.style.display = 'none'; notice.textContent = ''; }
    st = { phase: 'active', ayahIdx: 0, wordIdx: 0, display: [], errInfo: null, surahComplete: false };
    pronunciationReports = [];
    ayahAudioIncomplete = false;
    sessionSeq++;
    pendingCheckToken++;
    document.getElementById('transcript-box').innerHTML = '';
    document.getElementById('interim-box').textContent  = '';
    document.querySelectorAll('.ms-dot').forEach(d => d.className = 'ms-dot');
    updateProgress();
    setDot(0, 'active');
    show('scr-active');
    document.getElementById('stop-bar').style.display = 'flex';

    // Request the microphone once for the QuranLab pronunciation capture, then
    // start Web Speech word recall. Capture failure never blocks word recall.
    await startPronunciationCapture();
    if (st.phase !== 'active') return;
    const pron = pronApi();
    if (pron) pron.resetAyah();

    try { recog.start(); }
    catch(e) { micProblem('Could not start mic: ' + e.message); }
}

function stopSession() {
    st.phase = 'idle';
    st.surahComplete = false;
    sessionSeq++;
    pendingCheckToken++;
    if (recog) { try { recog.stop(); } catch(e) {} }
    stopPronunciationCapture();
    document.getElementById('stop-bar').style.display  = 'none';
    document.getElementById('interim-box').textContent = '';
    show('scr-idle');
}

function retryWord() {
    // Remove the wrong display word, stay at same position
    st.display = st.display.filter(w => w.ok || w.sep);           // remove wrong word
    st.phase   = 'active';
    // A word retry breaks the full-ayah audio take; skip the pronunciation
    // check for this ayah rather than judge a partial recording.
    ayahAudioIncomplete = true;
    const pron = pronApi();
    if (pron) pron.resetAyah();
    setDot(st.ayahIdx, 'active');
    document.getElementById('interim-box').textContent = '';
    show('scr-active');
    document.getElementById('stop-bar').style.display = 'flex';
    renderTranscript();
    if (recog) { try { recog.start(); } catch(e) {} }
}

function retryAyah() {
    // Go back to the beginning of the current ayah
    // Remove all display words from current ayah onward
    // Count how many units belong to completed ayahs
    let keepCount = 0;
    for (let i = 0; i < st.ayahIdx; i++) {
        keepCount += processed[i].units.length + 1; // +1 for separator
    }
    st.display = st.display.slice(0, keepCount);
    st.wordIdx = 0;
    st.phase   = 'active';
    // Restarting the whole ayah gives a clean full-ayah audio take again.
    ayahAudioIncomplete = false;
    const pron = pronApi();
    if (pron) pron.resetAyah();
    setDot(st.ayahIdx, 'active');
    document.getElementById('interim-box').textContent = '';
    show('scr-active');
    document.getElementById('stop-bar').style.display = 'flex';
    renderTranscript();
    if (recog) { try { recog.start(); } catch(e) {} }
}

function restartSurah() {
    st = { phase: 'idle', ayahIdx: 0, wordIdx: 0, display: [], errInfo: null, surahComplete: false };
    sessionSeq++;
    pendingCheckToken++;
    pronunciationReports = [];
    ayahAudioIncomplete = false;
    if (recog) { try { recog.stop(); } catch(e) {} }
    stopPronunciationCapture();
    document.getElementById('transcript-box').innerHTML = '';
    document.getElementById('interim-box').textContent  = '';
    document.getElementById('stop-bar').style.display   = 'none';
    document.getElementById('ms-prog').style.width      = '0%';
    document.getElementById('hdr-ayah').textContent     = '1';
    document.querySelectorAll('.ms-dot').forEach(d => d.className = 'ms-dot');
    show('scr-idle');
}
</script>
@endsection
