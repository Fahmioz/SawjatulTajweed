<?php $__env->startSection('title', 'Memorizing ' . $surahData['englishName']); ?>
<?php $__env->startSection('user-role', 'Student • Memorization Test'); ?>

<?php $__env->startSection('navigation'); ?>
    <?php echo $__env->make('partials.student-nav', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<style>
    :root {
        --memorization-session-arabic-size: 2.3rem;
    }

    .ms-wrap {
        max-width: 780px;
        margin: 0 auto;
        padding: 0 12px 40px;
        font-family: 'Cairo', sans-serif;
    }

    /* ── Card Heading ───────────────────────────────────────────────────── */
    .ms-header {
        padding: 16px 20px;
        margin: 0 0 14px;
        background: #ffffff;
        border: 3px solid #2a2a2a;
        border-radius: 18px;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.06);
    }
    .ms-header-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        flex-wrap: wrap;
    }
    .ms-back {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        color: #0a5c36;
        text-decoration: none;
        font-weight: 800;
        font-size: 1rem;
        padding: 10px 18px;
        border-radius: 50px;
        border: 2px solid #0a5c36;
        background: #fff;
        transition: all 0.22s ease;
    }
    .ms-back:hover {
        background: #0a5c36;
        color: #fff;
        transform: translateX(-3px);
    }
    .ms-surah-info {
        text-align: center;
        flex: 1;
        min-width: 180px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 14px;
    }
    .ms-surah-icon {
        width: 52px;
        height: 52px;
        border-radius: 15px;
        background: linear-gradient(135deg, #0a5c36, #2e8b57);
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.35rem;
        box-shadow: 0 8px 18px rgba(10, 92, 54, 0.28);
        flex-shrink: 0;
    }
    .ms-surah-ar   { font-family: 'Amiri', serif; font-size: calc(var(--memorization-session-arabic-size) * 1.15); font-weight: 900; color: #0a5c36; line-height: 1; }
    .ms-surah-en   { font-size: 0.95rem; color: #333; font-weight: 700; margin-top: 3px; }
    .ms-ayah-badge {
        background: linear-gradient(135deg, #0a5c36, #1abc9c);
        color: white;
        padding: 10px 20px;
        border-radius: 50px;
        font-weight: 800;
        font-size: 0.95rem;
        white-space: nowrap;
        box-shadow: 0 6px 14px rgba(10, 92, 54, 0.25);
    }

    .ms-arabic-size-control {
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        margin-top: 14px;
        padding-top: 14px;
        border-top: 2px solid #f5f5dc;
        flex-wrap: wrap;
    }
    .ms-arabic-size-control label {
        font-size: 0.92rem;
        font-weight: 800;
        color: #0a5c36;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .ms-arabic-size-control input[type="range"] {
        width: 220px;
        accent-color: #0a5c36;
    }
    .ms-arabic-size-value {
        min-width: 52px;
        text-align: right;
        font-weight: 800;
        color: #0a5c36;
        font-size: 0.92rem;
    }

    /* ── Progress dots ───────────────────────────────────────────────────── */
    .ms-dots {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        justify-content: center;
        margin: 8px 0 4px;
    }
    .ms-dot {
        width: 12px;
        height: 12px;
        border-radius: 50%;
        background: #e5e7eb;
        border: 2px solid #d1d5db;
        transition: all 0.3s;
        cursor: default;
    }
    .ms-dot.active   { background: #f59e0b; border-color: #d97706; transform: scale(1.3); }
    .ms-dot.ok       { background: #22c55e; border-color: #16a34a; }
    .ms-dot.error    { background: #ef4444; border-color: #dc2626; }

    /* ── Progress bar ────────────────────────────────────────────────────── */
    .ms-progress-bar {
        height: 6px;
        background: #e5e7eb;
        border-radius: 99px;
        margin: 10px 0 18px;
        overflow: hidden;
    }
    .ms-progress-fill {
        height: 100%;
        background: linear-gradient(90deg, #0a5c36, #1abc9c);
        border-radius: 99px;
        transition: width 0.6s ease;
        width: 0%;
    }

    /* ── Screens ─────────────────────────────────────────────────────────── */
    .ms-screen {
        background: white;
        border-radius: 20px;
        border: 3px solid #e5e7eb;
        box-shadow: 0 4px 20px rgba(0,0,0,0.06);
        padding: 36px 28px;
        text-align: center;
        min-height: 260px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 16px;
    }

    /* Idle */
    .idle-icon { font-size: 4rem; color: #0a5c36; margin-bottom: 4px; }
    .idle-hint { font-size: 0.9rem; color: #9ca3af; max-width: 380px; line-height: 1.6; }
    .btn-begin {
        display: inline-flex;
        align-items: center;
        gap: 12px;
        padding: 16px 40px;
        background: linear-gradient(135deg, #0a5c36, #1abc9c);
        color: white;
        border: none;
        border-radius: 50px;
        font-size: 1.1rem;
        font-weight: 800;
        cursor: pointer;
        box-shadow: 0 6px 20px rgba(10,92,54,0.3);
        transition: all 0.3s;
        font-family: 'Cairo', sans-serif;
    }
    .btn-begin:hover { transform: translateY(-2px); box-shadow: 0 10px 28px rgba(10,92,54,0.4); }
    .btn-begin .mic-icon { font-size: 1.3rem; }

    /* Active */
    .listening-bar {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 0.9rem;
        font-weight: 700;
        color: #22c55e;
        margin-bottom: 8px;
    }
    .pulse-ring {
        width: 14px; height: 14px;
        border-radius: 50%;
        background: #22c55e;
        animation: pulseRing 1.2s ease-in-out infinite;
    }
    @keyframes pulseRing {
        0%,100% { box-shadow: 0 0 0 0 rgba(34,197,94,.6); }
        50%      { box-shadow: 0 0 0 8px rgba(34,197,94,0); }
    }
    .transcript-box {
        width: 100%;
        min-height: 120px;
        font-family: 'Amiri', serif;
        font-size: var(--memorization-session-arabic-size);
        line-height: 2.4;
        direction: rtl;
        text-align: right;
        word-break: break-word;
        color: #000000;
    }
    .word-ok    { color: #16a34a; }
    .word-bad   { color: #dc2626; text-decoration: line-through; }
    .word-sep   { color: #9ca3af; font-size: 1.4rem; padding: 0 6px; }
    .interim-box {
        width: 100%;
        direction: rtl;
        text-align: right;
        font-family: 'Amiri', serif;
        font-size: calc(var(--memorization-session-arabic-size) * 0.78);
        color: #9ca3af;
        font-style: italic;
        min-height: 2rem;
    }
    .ayah-label {
        font-size: 0.85rem;
        font-weight: 700;
        color: #6b7280;
        background: #f3f4f6;
        padding: 4px 14px;
        border-radius: 50px;
    }

    /* Error */
    .error-header-icon { font-size: 3rem; color: #ef4444; }
    .error-title { font-size: 1.1rem; font-weight: 800; color: #1a1a1a; margin: 0 0 4px; }
    /* Full ayah display with mistake highlighted */
    .err-ayah-display {
        width: 100%;
        font-family: 'Amiri', serif;
        font-size: calc(var(--memorization-session-arabic-size) * 0.92);
        line-height: 2.6;
        direction: rtl;
        text-align: right;
        background: #f9fafb;
        border: 2px solid #e5e7eb;
        border-radius: 14px;
        padding: 14px 18px;
        word-break: break-word;
        margin: 6px 0;
        box-shadow: inset 0 1px 4px rgba(0,0,0,0.04);
    }
    .err-w-ok  { color: #16a34a; }
    .err-w-rem { color: #9ca3af; }
    .err-w-bad {
        display: inline-block;
        background: #fef2f2;
        color: #dc2626;
        border: 2px solid #fca5a5;
        border-radius: 8px;
        padding: 0 7px;
        text-decoration: underline wavy #dc2626;
    }
    .err-detail {
        font-size: 0.88rem;
        color: #4b5563;
        text-align: center;
        margin: 2px 0;
        width: 100%;
    }
    .err-detail .said-hl { color: #dc2626; font-weight: 800; font-family: 'Amiri', serif; font-size: 1.1em; }
    .err-detail .want-hl { color: #16a34a; font-weight: 800; font-family: 'Amiri', serif; font-size: 1.1em; }
    .btn-retry, .btn-restart {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 12px 26px;
        border-radius: 50px;
        font-size: 0.95rem;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.2s;
        border: 2px solid;
        font-family: 'Cairo', sans-serif;
    }
    .btn-retry   { background: #16a34a; color: white; border-color: #15803d; }
    .btn-retry:hover { background: #15803d; }
    .btn-restart { background: #f3f4f6; color: #374151; border-color: #d1d5db; }
    .btn-restart:hover { background: #e5e7eb; }
    .err-actions { display: flex; gap: 12px; flex-wrap: wrap; justify-content: center; }

    /* Success */
    .success-icon { font-size: 4.5rem; color: #22c55e; }
    .success-title { font-size: 1.5rem; font-weight: 900; color: #1a1a1a; margin: 0; }
    .success-sub { color: #6b7280; font-size: 0.95rem; }
    .btn-back-surah {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 12px 28px;
        background: linear-gradient(135deg, #0a5c36, #1abc9c);
        color: white;
        border-radius: 50px;
        text-decoration: none;
        font-weight: 700;
        transition: all 0.2s;
    }
    .btn-back-surah:hover { opacity: 0.9; transform: translateY(-1px); }

    /* Stop button */
    .ms-stop-bar {
        display: flex;
        justify-content: center;
        margin-top: 18px;
    }
    .btn-stop {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 26px;
        background: #fef2f2;
        color: #dc2626;
        border: 2px solid #fca5a5;
        border-radius: 50px;
        font-size: 0.95rem;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.2s;
        font-family: 'Cairo', sans-serif;
    }
    .btn-stop:hover { background: #fee2e2; }

    /* Browser warning */
    .no-sr-warn {
        background: #fffbeb;
        border: 2px solid #fcd34d;
        border-radius: 12px;
        padding: 16px 20px;
        text-align: center;
        font-size: 0.9rem;
        color: #92400e;
        margin-top: 16px;
    }
</style>

<div class="ms-wrap">

    
    <div class="ms-header">
        <div class="ms-header-row">
            <a href="<?php echo e(route('student.memorization.surah', $surahData['number'])); ?>" class="ms-back">
                <i class="fas fa-arrow-left"></i> Back
            </a>
            <div class="ms-surah-info">
                <div class="ms-surah-icon"><i class="fas fa-book-quran"></i></div>
                <div>
                    <div class="ms-surah-ar"><?php echo e($surahData['name']); ?></div>
                    <div class="ms-surah-en"><?php echo e($surahData['englishName']); ?></div>
                </div>
            </div>
            <div class="ms-ayah-badge">
                Ayah <span id="hdr-ayah">1</span> / <?php echo e($surahData['totalAyahs']); ?>

            </div>
        </div>

        <div class="ms-arabic-size-control">
            <label for="memorizationSessionArabicSize"><i class="fas fa-text-height"></i> Arabic Text Size</label>
            <input type="range" id="memorizationSessionArabicSize" min="1.9" max="4.2" step="0.1" value="2.3" aria-label="Adjust Arabic text size">
            <span class="ms-arabic-size-value" id="memorizationSessionArabicSizeValue">2.3rem</span>
        </div>
    </div>

    
    <div class="ms-dots" id="ms-dots">
        <?php $__currentLoopData = $ayahs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $ayah): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div class="ms-dot" id="dot-<?php echo e($i); ?>" title="Ayah <?php echo e($ayah['number']); ?>"></div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>

    
    <div class="ms-progress-bar">
        <div class="ms-progress-fill" id="ms-prog"></div>
    </div>

    
    <div class="ms-screen" id="scr-idle">
        <div class="idle-icon"><i class="fas fa-mosque"></i></div>
        <h2 style="margin:0; font-size:1.3rem; font-weight:900; color:#1a1a1a;">
            Ready to Memorize?
        </h2>
        <p style="margin:0; color:#4b5563; font-size:0.95rem; max-width:360px;">
            Recite <strong><?php echo e($surahData['englishName']); ?></strong> from memory —
            the text is hidden. Speak clearly and the app will follow along.
        </p>
        <p class="idle-hint">
            <i class="fas fa-info-circle"></i>
            If you say a wrong word, the session stops instantly and shows your mistake.
        </p>
        <button class="btn-begin" onclick="startSession()">
            <i class="fas fa-microphone mic-icon"></i> Begin Recitation
        </button>
    </div>

    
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

    
    <div class="ms-screen" id="scr-error" style="display:none; align-items:flex-start;">
        <div style="width:100%; text-align:center;">
            <div class="error-header-icon"><i class="fas fa-times-circle"></i></div>
            <p class="error-title">Mistake — Ayah <span id="err-ayah-num"></span></p>
        </div>
        
        <div class="err-ayah-display" id="err-ayah-display" dir="rtl"></div>
        <p class="err-detail" id="err-detail"></p>
        <div class="err-actions" style="width:100%; justify-content:center; margin-top:10px;">
            <button class="btn-retry" onclick="retryWord()">
                <i class="fas fa-redo"></i> Try Again
            </button>
            <button class="btn-retry" onclick="retryAyah()" style="background:#f59e0b; border-color:#d97706;">
                <i class="fas fa-step-backward"></i> Retry Ayah
            </button>
            <button class="btn-restart" onclick="restartSurah()">
                <i class="fas fa-sync"></i> Restart Surah
            </button>
        </div>
    </div>

    
    <div class="ms-screen" id="scr-success" style="display:none;">
        <div class="success-icon"><i class="fas fa-check-circle"></i></div>
        <h2 class="success-title">Ma Sha Allah! 🌿</h2>
        <p class="success-sub">
            You've completed <strong><?php echo e($surahData['englishName']); ?></strong> —
            all <?php echo e($surahData['totalAyahs']); ?> ayahs recited correctly.
        </p>
        <a href="<?php echo e(route('student.memorization.surah', $surahData['number'])); ?>" class="btn-back-surah">
            <i class="fas fa-arrow-left"></i> Back to Surah
        </a>
    </div>

    
    <div class="ms-stop-bar" id="stop-bar" style="display:none;">
        <button class="btn-stop" onclick="stopSession()">
            <i class="fas fa-stop-circle"></i> Stop
        </button>
    </div>

    
    <div id="no-sr" style="display:none;" class="no-sr-warn">
        <i class="fas fa-exclamation-triangle"></i>
        Arabic speech recognition is not supported in this browser.
        Please use <strong>Chrome</strong> or <strong>Edge</strong> for the memorization feature.
    </div>
</div>


<script id="verse-data" type="application/json"><?php echo json_encode($ayahs, 15, 512) ?></script>

<?php $__env->stopSection(); ?>

<?php $__env->startSection('extra-scripts'); ?>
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
    phase:      'idle',   // idle | active | error | done
    ayahIdx:    0,
    wordIdx:    0,
    display:    [],       // [{t: word, ok: bool}]
    errInfo:    null,
};

// ── UI helpers ──────────────────────────────────────────────────────────────
function show(id) {
    ['scr-idle','scr-active','scr-error','scr-success'].forEach(s => {
        document.getElementById(s).style.display = (s === id) ? 'flex' : 'none';
    });
}

function updateProgress() {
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
                // Ayah finished
                setDot(st.ayahIdx, 'ok');
                st.display.push({ sep: true });
                st.ayahIdx++;
                st.wordIdx = 0;

                if (st.ayahIdx >= processed.length) {
                    // Surah complete
                    st.phase = 'done';
                    if (recog) recog.stop();
                    renderTranscript();
                    document.getElementById('ms-prog').style.width = '100%';
                    document.getElementById('stop-bar').style.display = 'none';
                    document.querySelectorAll('.ms-dot').forEach(d => d.className = 'ms-dot ok');
                    show('scr-success');
                    return;
                }

                updateProgress();
                setDot(st.ayahIdx, 'active');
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
    document.getElementById('stop-bar').style.display   = 'none';
    show('scr-error');
}

// ── Controls ────────────────────────────────────────────────────────────────
function startSession() {
    if (!recog) {
        document.getElementById('no-sr').style.display = 'block';
        return;
    }
    st = { phase: 'active', ayahIdx: 0, wordIdx: 0, display: [], errInfo: null };
    document.getElementById('transcript-box').innerHTML = '';
    document.getElementById('interim-box').textContent  = '';
    document.querySelectorAll('.ms-dot').forEach(d => d.className = 'ms-dot');
    updateProgress();
    setDot(0, 'active');
    show('scr-active');
    document.getElementById('stop-bar').style.display = 'flex';
    try { recog.start(); }
    catch(e) { alert('Could not start mic: ' + e.message); st.phase = 'idle'; show('scr-idle'); }
}

function stopSession() {
    st.phase = 'idle';
    if (recog) { try { recog.stop(); } catch(e) {} }
    document.getElementById('stop-bar').style.display  = 'none';
    document.getElementById('interim-box').textContent = '';
    show('scr-idle');
}

function retryWord() {
    // Remove the wrong display word, stay at same position
    st.display = st.display.filter(w => !w.ok === false || w.ok); // keep only ok words
    st.display = st.display.filter(w => w.ok || w.sep);           // remove wrong word
    st.phase   = 'active';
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
    setDot(st.ayahIdx, 'active');
    document.getElementById('interim-box').textContent = '';
    show('scr-active');
    document.getElementById('stop-bar').style.display = 'flex';
    renderTranscript();
    if (recog) { try { recog.start(); } catch(e) {} }
}

function restartSurah() {
    st = { phase: 'idle', ayahIdx: 0, wordIdx: 0, display: [], errInfo: null };
    document.getElementById('transcript-box').innerHTML = '';
    document.getElementById('interim-box').textContent  = '';
    document.getElementById('ms-prog').style.width      = '0%';
    document.getElementById('hdr-ayah').textContent     = '1';
    document.querySelectorAll('.ms-dot').forEach(d => d.className = 'ms-dot');
    show('scr-idle');
}
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.dashboard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\TajTrainer\resources\views\students\memorization_session.blade.php ENDPATH**/ ?>