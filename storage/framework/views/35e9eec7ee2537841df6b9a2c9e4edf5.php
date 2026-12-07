<?php $__env->startSection('title', 'Quran Practice'); ?>
<?php $__env->startSection('user-role', 'Student • Practice Mode'); ?>

<?php $__env->startSection('navigation'); ?>
    <?php echo $__env->make('partials.student-nav', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('extra-styles'); ?>
<style>
    :root {
        --practice-arabic-size: 3.2rem;
    }

    .practice-container {
        max-width: 1920px;
        margin: 0 auto;
        padding: 14px 12px;
    }

    .practice-header {
        background: linear-gradient(135deg, #0a5c36, #1abc9c);
        border-radius: 25px;
        padding: 40px;
        margin-bottom: 30px;
        color: #ffffff;
        position: relative;
        overflow: hidden;
        box-shadow: 0 15px 35px rgba(10, 92, 54, 0.25);
        border: 3px solid #2a2a2a;
        text-align: center;
    }
    
    .practice-header:before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: url("data:image/svg+xml,%3Csvg width='100' height='100' viewBox='0 0 100 100' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M11 18c3.866 0 7-3.134 7-7s-3.134-7-7-7-7 3.134-7 7 3.134 7 7 7zm48 25c3.866 0 7-3.134 7-7s-3.134-7-7-7-7 3.134-7 7 3.134 7 7 7zm-43-7c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zm63 31c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zM34 90c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zm56-76c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zM12 86c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm28-65c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm23-11c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm-6 60c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm29 22c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zM32 63c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm57-13c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm-9-21c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM60 91c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM35 41c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM12 60c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2z' fill='%23ffffff' fill-opacity='0.1' fill-rule='evenodd'/%3E%3C/svg%3E");
        opacity: 0.4;
    }

    .practice-header h1 {
        font-size: 2.5rem;
        color: #ffffff;
        margin-bottom: 10px;
        font-weight: 700;
        position: relative;
        z-index: 2;
        text-shadow: 0 2px 5px rgba(0, 0, 0, 0.3);
    }

    .practice-header p {
        font-size: 1.25rem;
        color: #ffffff;
        opacity: 0.95;
        line-height: 1.6;
        position: relative;
        z-index: 2;
    }

    .practice-grid {
        display: grid;
        grid-template-columns: 0.9fr 1fr 1fr 1fr;
        gap: 18px;
        margin-bottom: 26px;
        align-items: stretch;
    }

    @media (max-width: 1500px) {
        .practice-grid { grid-template-columns: 1fr 1fr; }
    }

    @media (max-width: 992px) {
        .practice-grid { grid-template-columns: 1fr; }
    }

    .card {
        background: white;
        border-radius: 20px;
        padding: 22px;
        box-shadow: 0 10px 30px rgba(10, 92, 54, 0.1);
        border: 2px solid rgba(10, 92, 54, 0.1);
        display: flex;
        flex-direction: column;
        height: 100%;
    }

    /* Reference column (leftmost, always visible) */
    .reference-card .tajweed-colors {
        grid-template-columns: 1fr;
        gap: 10px;
        margin-top: 16px;
    }
    .reference-card .tajweed-color-item {
        font-size: 1.05rem;
        gap: 10px;
    }
    .reference-card .color-box {
        width: 24px;
        height: 24px;
        border-radius: 6px;
    }
    .reference-card .audio-player {
        margin: 10px 0 0;
    }

    .card h3 {
        color: var(--primary-green);
        margin-bottom: 25px;
        display: flex;
        align-items: center;
        gap: 12px;
        font-size: 1.5rem;
        font-weight: 700;
    }

    .verse-arabic {
        font-family: 'Amiri', serif;
        font-size: var(--practice-arabic-size);
        text-align: center;
        direction: rtl;
        line-height: 2.2;
        color: #000000;
        margin: 30px 0;
        padding: 25px;
        background: rgba(10, 92, 54, 0.05);
        border-radius: 15px;
        min-height: 120px;
    }

    .arabic-size-control {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        margin: 8px 0 16px;
        padding: 10px 14px;
        border-radius: 12px;
        border: 2px solid rgba(10, 92, 54, 0.15);
        background: rgba(10, 92, 54, 0.04);
    }

    .arabic-size-control label {
        font-size: 0.95rem;
        font-weight: 700;
        color: #0a5c36;
        white-space: nowrap;
    }

    .arabic-size-control input[type="range"] {
        flex: 1;
        accent-color: #0a5c36;
    }

    .arabic-size-value {
        min-width: 52px;
        text-align: right;
        font-weight: 800;
        color: #0a5c36;
        font-size: 0.95rem;
    }

    /* Tajweed colour key (requested scheme) */
    .verse-arabic tajweed,
    .verse-arabic [class] {
        /* default: inherit (unstyled rules remain readable) */
    }

    /* Grey: silent letters */
    .verse-arabic tajweed.ham_wasl,
    .verse-arabic tajweed.laam_shamsiyah,
    .verse-arabic tajweed.lam_shamsiyah,
    .verse-arabic tajweed.silent,
    .verse-arabic tajweed.slnt { color: #9e9e9e; }

    /* Olive / yellow-green: normal madd (2) */
    .verse-arabic tajweed.madda_normal { color: #9cad32; }

    /* Orange: separated madd (2/4/6) */
    .verse-arabic tajweed.madda_permissible { color: #f39c12; }

    /* Red: connected madd (4/5) */
    .verse-arabic tajweed.madda_obligatory,
    .verse-arabic tajweed.madda_prolonged { color: #e53935; }

    /* Dark red / maroon: necessary madd (6) */
    .verse-arabic tajweed.madda_necessary { color: #7b1f1f; }

    /* Green: ghunnah / ikhfa' */
    .verse-arabic tajweed.ghunnah,
    .verse-arabic tajweed.ghn,
    .verse-arabic tajweed.idgham_ghunnah,
    .verse-arabic tajweed.idgham_bi_ghunnah,
    .verse-arabic tajweed.ikhfa,
    .verse-arabic tajweed.ikhfa_shafawi,
    .verse-arabic tajweed.iqlab { color: #1f8f45; }

    /* Light blue: qalqalah (echo) */
    .verse-arabic tajweed.qalaqah,
    .verse-arabic tajweed.qalqalah { color: #5bc0eb; }

    /* Dark blue: tafkhim (heavy letters) */
    .verse-arabic tajweed.tafkheem,
    .verse-arabic tajweed.tafkhim,
    .verse-arabic tajweed.heavy,
    .verse-arabic tajweed.mufakham,
    .verse-arabic tajweed.full_mouth,
    .verse-arabic tajweed.isti_la { color: #0f3d91; }

    /* Additional non-ghunnah idgham variant */
    .verse-arabic tajweed.idgham_no_ghunnah,
    .verse-arabic tajweed.idgham_shafawi { color: #8b6b00; }

    .verse-arabic span.end { display: none; }

    .verse-info {
        display: flex;
        justify-content: center;
        gap: 30px;
        margin: 20px 0;
    }

    .verse-info-item {
        text-align: center;
    }

    .verse-info-label {
        font-size: 1rem;
        color: #666;
        margin-bottom: 5px;
        font-weight: 500;
    }

    .verse-info-value {
        font-size: 1.4rem;
        font-weight: 700;
        color: var(--primary-green);
    }

    .btn {
        padding: 15px 30px;
        border-radius: 25px;
        border: none;
        font-size: 1.1rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        gap: 10px;
    }

    .btn-primary {
        background: linear-gradient(135deg, var(--primary-green), var(--light-green));
        color: white;
    }

    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(10, 92, 54, 0.3);
    }

    .btn-secondary {
        background: var(--gold);
        color: var(--primary-green);
    }

    .btn-secondary:hover {
        background: #c19b2e;
    }

    .btn-record {
        width: 120px;
        height: 120px;
        border-radius: 50%;
        background: linear-gradient(135deg, #e74c3c, #c0392b);
        color: white;
        font-size: 3rem;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 30px auto;
        cursor: pointer;
        transition: all 0.3s ease;
        border: 5px solid white;
        box-shadow: 0 10px 30px rgba(231, 76, 60, 0.3);
    }

    .btn-record:hover {
        transform: scale(1.05);
    }

    .btn-record.recording {
        background: linear-gradient(135deg, #27ae60, #229954);
        animation: pulse 1.5s infinite;
    }

    @keyframes pulse {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.05); }
    }

    .recording-status {
        text-align: center;
        margin: 20px 0;
        font-size: 1.3rem;
        color: #666;
        font-weight: 500;
    }

    .recording-status.active {
        color: #e74c3c;
        font-weight: 700;
    }

    .recording-timer {
        font-size: 2.5rem;
        font-weight: 700;
        color: var(--primary-green);
        text-align: center;
        margin: 15px 0;
    }

    .audio-player {
        width: 100%;
        margin: 20px 0;
    }

    .reference-section {
        display: none;
        margin-top: 20px;
        padding: 20px;
        background: rgba(26, 188, 156, 0.05);
        border-radius: 15px;
        border: 2px solid rgba(26, 188, 156, 0.2);
    }

    .reference-section.show {
        display: block;
    }

    .tajweed-colors {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 10px;
        margin-top: 15px;
    }

    .tajweed-color-item {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 0.9rem;
    }

    .color-box {
        width: 20px;
        height: 20px;
        border-radius: 4px;
    }

    .loading {
        text-align: center;
        color: #999;
        font-style: italic;
    }

    .error {
        background: rgba(231, 76, 60, 0.1);
        border: 2px solid #e74c3c;
        border-radius: 10px;
        padding: 15px;
        color: #c0392b;
        margin: 20px 0;
    }

    .analyzing-overlay {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.8);
        display: none;
        align-items: center;
        justify-content: center;
        z-index: 9999;
    }

    .analyzing-overlay.show {
        display: flex;
    }

    .analyzing-content {
        background: white;
        padding: 40px;
        border-radius: 20px;
        text-align: center;
    }

    .analyzing-spinner {
        width: 60px;
        height: 60px;
        border: 5px solid #f3f3f3;
        border-top: 5px solid var(--primary-green);
        border-radius: 50%;
        animation: spin 1s linear infinite;
        margin: 0 auto 20px;
    }

    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }

    .control-buttons {
        display: flex;
        gap: 15px;
        justify-content: center;
        margin: 20px 0;
    }
</style>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<div class="practice-container">
    <!-- Header -->
    <div class="practice-header">
        <h1>Quran Practice</h1>
        <p>Practice your Quranic recitation with real-time AI feedback</p>
    </div>

    <!-- Practice Grid -->
    <div class="practice-grid">
        <!-- Practice Verse Card (full row) -->
        <div class="card practice-verse-card practice-verse-wide">
            <h3><i class="fas fa-book-quran"></i> Practice Verse</h3>

            <div class="arabic-size-control">
                <label for="practiceArabicSize">Arabic Text Size</label>
                <input type="range" id="practiceArabicSize" min="2.2" max="4.6" step="0.1" value="3.2" aria-label="Adjust Arabic text size">
                <span class="arabic-size-value" id="practiceArabicSizeValue">3.2rem</span>
            </div>
            
            <div class="verse-arabic" id="ayahArabic">
                <div class="loading">Loading verse...</div>
            </div>

            <div class="verse-info">
                <div class="verse-info-item">
                    <div class="verse-info-label">Surah</div>
                    <div class="verse-info-value" id="surahInfo">---</div>
                </div>
                <div class="verse-info-item">
                    <div class="verse-info-label">Ayah</div>
                    <div class="verse-info-value" id="ayahInfo">---</div>
                </div>
            </div>

            <div class="control-buttons">
                <button class="btn btn-primary" onclick="loadNewVerse()">
                    <i class="fas fa-sync-alt"></i> New Verse
                </button>
            </div>
        </div>

                <!-- Recitation + Reference remain available directly beneath this card. -->

        <!-- Reference Column (leftmost, always visible) -->
        <div class="card reference-card">
            <h3><i class="fas fa-headphones"></i> Reference</h3>

            <h4 style="color: var(--primary-green); margin-bottom: 10px;">
                <i class="fas fa-volume-up"></i> Reference Audio
            </h4>
            <p style="color: #444; margin-bottom: 10px; font-size: 0.95rem;">Sheikh Mishary Alafasy</p>
            <audio id="referenceAudio" controls class="audio-player"></audio>

            <h4 style="color: var(--primary-green); margin: 20px 0 10px;">
                <i class="fas fa-palette"></i> Tajweed Colors
            </h4>
            <div class="tajweed-colors">
                <div class="tajweed-color-item">
                    <div class="color-box" style="background: #9e9e9e;"></div>
                    <span>Silent Letter</span>
                </div>
                <div class="tajweed-color-item">
                    <div class="color-box" style="background: #9cad32;"></div>
                    <span>Normal Madd (2)</span>
                </div>
                <div class="tajweed-color-item">
                    <div class="color-box" style="background: #f39c12;"></div>
                    <span>Separated Madd (2/4/6)</span>
                </div>
                <div class="tajweed-color-item">
                    <div class="color-box" style="background: #e53935;"></div>
                    <span>Connected Madd (4/5)</span>
                </div>
                <div class="tajweed-color-item">
                    <div class="color-box" style="background: #7b1f1f;"></div>
                    <span>Necessary Madd (6)</span>
                </div>
                <div class="tajweed-color-item">
                    <div class="color-box" style="background: #1f8f45;"></div>
                    <span>Ghunnah / Ikhfa'</span>
                </div>
                <div class="tajweed-color-item">
                    <div class="color-box" style="background: #5bc0eb;"></div>
                    <span>Qalqalah (Echo)</span>
                </div>
                <div class="tajweed-color-item">
                    <div class="color-box" style="background: #0f3d91;"></div>
                    <span>Tafkhim (Heavy)</span>
                </div>
            </div>
        </div>

        <!-- Recording Card -->
        <div class="card">
            <h3><i class="fas fa-microphone"></i> Record Your Recitation</h3>
            
            <div class="recording-status" id="recordingStatus">
                Ready to record
            </div>

            <div class="recording-timer" id="recordingTimer">00:00</div>

            <button class="btn-record" id="recordBtn" onclick="toggleRecording()">
                <i class="fas fa-microphone" id="recordIcon"></i>
            </button>

            <div id="audioPlayback" style="display: none;">
                <h4 style="color: var(--primary-green); text-align: center; margin-bottom: 15px;">
                    <i class="fas fa-check-circle"></i> Your Recording
                </h4>
                <audio id="audioPlayer" controls class="audio-player"></audio>
                <div class="control-buttons">
                    <button class="btn btn-secondary" onclick="deleteRecording()">
                        <i class="fas fa-trash"></i> Delete & Re-record
                    </button>
                    <button class="btn btn-primary" onclick="analyzeRecording()">
                        <i class="fas fa-brain"></i> Analyze with AI
                    </button>
                </div>
            </div>

            <div class="check-result-row" id="checkResultRow" hidden>
                <button type="button" id="checkResultBtn" class="btn btn-secondary check-result-btn" onclick="openAnalysisModal()">
                    <i class="fas fa-chart-column"></i> Check result
                </button>
            </div>
        </div>
        
</div>


<div class="analysis-modal" id="analysisModal" hidden>
    <div class="analysis-modal-panel" role="dialog" aria-modal="true" aria-labelledby="analysisModalTitle">
        <div class="analysis-modal-header">
            <div>
                <span class="student-page-eyebrow">TAJWEED ANALYSIS</span>
                <h2 id="analysisModalTitle">Your recitation results</h2>
                <p>Review your transcription, accuracy, strengths and next practice steps.</p>
            </div>
            <button type="button" class="analysis-modal-close" onclick="closeAnalysisModal()" aria-label="Close results">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="analysis-modal-body">
            <div id="detailedBreakdown" class="analysis-breakdown"></div>
            <div id="analysisResults" class="analysis-results"></div>
        </div>
        <div class="analysis-modal-footer">
            <button type="button" class="btn btn-primary" onclick="closeAnalysisModal()">Close results</button>
        </div>
    </div>
</div>

<!-- Analyzing Overlay -->
<div class="analyzing-overlay" id="analyzingOverlay">
    <div class="analyzing-content">
        <div class="analyzing-spinner"></div>
        <h3 style="color: var(--primary-green);">Analyzing Your Recitation</h3>
        <p style="color: #666;">Please wait while our AI evaluates your Tajweed...</p>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('extra-scripts'); ?>
<script>
(function() {
    'use strict';
    
    console.log('=== Practice Page Initializing ===');

    // Global variables
    var currentSurah = null;
    var currentAyah = null;
    var currentAudioUrl = null;
    var mediaRecorder = null;
    var audioChunks = [];
    var recordingTimer = null;
    var recordingSeconds = 0;
    var recordedBlob = null;
    var currentExpectedText = null;
    var currentTajweedText = null;

    // Load random verse on page load
    document.addEventListener('DOMContentLoaded', function() {
        initArabicSizeControl();
        console.log('DOM Content Loaded');
        console.log('Starting to load verse...');
        loadNewVerse();
    });

    function initArabicSizeControl() {
        var slider = document.getElementById('practiceArabicSize');
        var valueEl = document.getElementById('practiceArabicSizeValue');
        if (!slider || !valueEl) return;

        var savedSize = localStorage.getItem('practiceArabicSizeRem');
        var initial = savedSize ? parseFloat(savedSize) : parseFloat(slider.value);
        if (!isNaN(initial)) {
            slider.value = initial.toFixed(1);
            document.documentElement.style.setProperty('--practice-arabic-size', initial.toFixed(1) + 'rem');
            valueEl.textContent = initial.toFixed(1) + 'rem';
        }

        slider.addEventListener('input', function() {
            var size = parseFloat(this.value);
            if (isNaN(size)) return;
            document.documentElement.style.setProperty('--practice-arabic-size', size.toFixed(1) + 'rem');
            valueEl.textContent = size.toFixed(1) + 'rem';
            localStorage.setItem('practiceArabicSizeRem', size.toFixed(1));
        });
    }

    function loadNewVerse() {
        console.log('=== loadNewVerse() called ===');
        
        console.log('Step 1: Show loading state');
        document.getElementById('ayahArabic').innerHTML = '<div class="loading">Loading verse...</div>';
        document.getElementById('surahInfo').textContent = '---';
        document.getElementById('ayahInfo').textContent = '---';
        
        console.log('Step 2: Fetch verse from backend QDC endpoint');
        fetch('<?php echo e(route("student.practice.verse")); ?>', {
            headers: {
                'Accept': 'application/json'
            }
        })
                .then(function(response) {
                    console.log('Step 3: Verse response received, status:', response.status);
                    if (!response.ok) {
                        throw new Error('Practice verse API failed: ' + response.status);
                    }
                    return response.json();
                })
                .then(function(payload) {
                    console.log('Step 4: Verse payload parsed:', payload);

                    if (!payload.success || !payload.verse) {
                        throw new Error(payload.message || 'Practice verse API returned invalid payload');
                    }

                    var verse = payload.verse;
                    currentSurah = verse.surahNumber;
                    currentAyah = verse.ayahNumber;
                    currentAudioUrl = verse.audio || null;
                    currentExpectedText = (verse.textPlain || '').trim();
                    currentTajweedText = (verse.textTajweed || '').trim();

                    document.getElementById('ayahArabic').innerHTML = verse.textTajweed || verse.textPlain || '';
                    document.getElementById('surahInfo').textContent = verse.surahNameEnglish + (verse.surahNameArabic ? ' (' + verse.surahNameArabic + ')' : '');
                    document.getElementById('ayahInfo').textContent = 'Ayah ' + verse.ayahNumber;

                    if (!currentExpectedText) {
                        currentExpectedText = (document.getElementById('ayahArabic').textContent || '').trim();
                    }

                    if (currentAudioUrl) {
                        document.getElementById('referenceAudio').src = currentAudioUrl;
                        console.log('Step 5: Audio URL set:', currentAudioUrl);
                    } else {
                        document.getElementById('referenceAudio').removeAttribute('src');
                        console.warn('No audio available for this ayah');
                    }

                    console.log('=== Verse loaded successfully! ===');
                })
                .catch(function(error) {
                    console.error('ERROR in loadNewVerse:', error);
                    console.error('Error message:', error.message);
                    console.error('Error stack:', error.stack);
                    
                    var errorDiv = document.createElement('div');
                    errorDiv.className = 'error';
                    errorDiv.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Failed to load verse. Please try again.<br><small>' + error.message + '</small>';
                    
                    document.getElementById('ayahArabic').innerHTML = '';
                    document.getElementById('ayahArabic').appendChild(errorDiv);
                });
    }

    window.loadNewVerse = loadNewVerse;

    function toggleRecording() {
        console.log('toggleRecording() called');
        if (mediaRecorder && mediaRecorder.state === 'recording') {
            stopRecording();
        } else {
            navigator.mediaDevices.getUserMedia({ 
            audio: {
                echoCancellation: true,
                noiseSuppression: true,
                sampleRate: 44100
            }
        })
        .then(function(stream) {
            console.log('Microphone access granted');
            
            var mimeType = 'audio/webm;codecs=opus';
            if (!MediaRecorder.isTypeSupported(mimeType)) {
                mimeType = 'audio/webm';
                console.log('Using fallback MIME type:', mimeType);
            }
            
            mediaRecorder = new MediaRecorder(stream, { mimeType: mimeType });
            audioChunks = [];
            recordingSeconds = 0;
            
            mediaRecorder.ondataavailable = function(event) {
                if (event.data.size > 0) {
                    audioChunks.push(event.data);
                }
            };
            
            mediaRecorder.onstop = function() {
                console.log('Recording stopped');
                var audioBlob = new Blob(audioChunks, { type: mimeType });
                recordedBlob = audioBlob;
                
                var audioUrl = URL.createObjectURL(audioBlob);
                var audioPlayer = document.getElementById('audioPlayer');
                audioPlayer.src = audioUrl;
                
                document.getElementById('audioPlayback').style.display = 'block';
                
                stream.getTracks().forEach(function(track) {
                    track.stop();
                });
            };
            
            mediaRecorder.start(1000);
            
            document.getElementById('recordBtn').classList.add('recording');
            document.getElementById('recordIcon').className = 'fas fa-stop';
            document.getElementById('recordingStatus').textContent = 'Recording in progress...';
            document.getElementById('recordingStatus').classList.add('active');
            
            recordingTimer = setInterval(function() {
                recordingSeconds++;
                var minutes = Math.floor(recordingSeconds / 60).toString();
                var seconds = (recordingSeconds % 60).toString();
                if (minutes.length < 2) minutes = '0' + minutes;
                if (seconds.length < 2) seconds = '0' + seconds;
                document.getElementById('recordingTimer').textContent = minutes + ':' + seconds;
            }, 1000);
            
            console.log('Recording started');
        })
        .catch(function(error) {
            console.error('Error starting recording:', error);
            alert('Could not access microphone. Please check permissions.');
        });
        }
    }

    window.toggleRecording = toggleRecording;

    function stopRecording() {
        console.log('stopRecording() called');
        if (mediaRecorder && mediaRecorder.state === 'recording') {
            mediaRecorder.stop();
            clearInterval(recordingTimer);
            
            document.getElementById('recordBtn').classList.remove('recording');
            document.getElementById('recordIcon').className = 'fas fa-microphone';
            document.getElementById('recordingStatus').textContent = 'Recording complete';
            document.getElementById('recordingStatus').classList.remove('active');
        }
    }

    window.stopRecording = stopRecording;

    function deleteRecording() {
        console.log('deleteRecording() called');
        var audioPlayback = document.getElementById('audioPlayback');
        if (audioPlayback) audioPlayback.style.display = 'none';
        var audioPlayer = document.getElementById('audioPlayer');
        if (audioPlayer && audioPlayer.src) {
            if (audioPlayer.src.indexOf('blob:') === 0) URL.revokeObjectURL(audioPlayer.src);
            audioPlayer.removeAttribute('src');
            audioPlayer.load();
        }

        closeAnalysisModal();
        var checkResultRow = document.getElementById('checkResultRow');
        if (checkResultRow) checkResultRow.hidden = true;
        var checkResultBtn = document.getElementById('checkResultBtn');
        if (checkResultBtn) checkResultBtn.hidden = true;
        var resultsDiv = document.getElementById('analysisResults');
        if (resultsDiv) resultsDiv.innerHTML = '';
        var breakdownDiv = document.getElementById('detailedBreakdown');
        if (breakdownDiv) breakdownDiv.innerHTML = '';

        document.getElementById('recordingTimer').textContent = '00:00';
        document.getElementById('recordingStatus').textContent = 'Ready to record';
        recordedBlob = null;
        audioChunks = [];
    }

    window.deleteRecording = deleteRecording;

    function showAnalysisError(message) {
        var resultsDiv = document.getElementById('analysisResults');
        if (resultsDiv) {
            resultsDiv.innerHTML = '<div class="empty-state"><i class="fas fa-exclamation-triangle empty-state-icon"></i><h3>Analysis failed</h3><p></p></div>';
            resultsDiv.querySelector('p').textContent = message || 'Please try again.';
        }
        var breakdownDiv = document.getElementById('detailedBreakdown');
        if (breakdownDiv) breakdownDiv.innerHTML = '';
        var status = document.getElementById('recordingStatus');
        if (status) status.textContent = 'Analysis failed. Please try again.';
        openAnalysisModal();
    }

    function analyzeRecording() {
        console.log('=== ANALYSIS STARTED ===');
        console.log('analyzeRecording() called');
        
        if (!recordedBlob) {
            var emptyMessage = 'No recording to analyze. Record your recitation first, then press Analyze with AI.';
            var status = document.getElementById('recordingStatus');
            if (status) status.textContent = emptyMessage;
            var results = document.getElementById('analysisResults');
            if (results) results.innerHTML = '<div class="empty-state"><p></p></div>';
            if (results && results.querySelector('p')) results.querySelector('p').textContent = emptyMessage;
            alert(emptyMessage);
            return;
        }
        
        console.log('✓ Recording blob validated');
        console.log('Blob size:', recordedBlob.size, 'bytes');
        console.log('Blob type:', recordedBlob.type);
        
        console.log('Starting AI analysis...');
        document.getElementById('analyzingOverlay').classList.add('show');

        var expectedText = (currentExpectedText || document.getElementById('ayahArabic').textContent || '').trim();
        
        console.log('Building request data:');
        console.log('  - Surah:', currentSurah);
        console.log('  - Ayah:', currentAyah);
        console.log('  - Expected text:', expectedText.substring(0, 50) + '...');
        console.log('  - Reference audio:', currentAudioUrl);
        
        var formData = new FormData();
        formData.append('audio_file', recordedBlob, 'recording.webm');
        formData.append('surah_number', currentSurah);
        formData.append('ayah_number', currentAyah);
        formData.append('expected_text', expectedText);
        formData.append('reference_audio_url', currentAudioUrl);
        formData.append('tajweed_text', currentTajweedText || '');
        formData.append('_token', document.querySelector('meta[name="csrf-token"]').content);
        
        console.log('✓ FormData prepared, sending to server...');
        
        fetch('<?php echo e(route("student.practice.submit")); ?>', {
            method: 'POST',
            body: formData
        })
        .then(function(response) {
            console.log('=== SERVER RESPONSE RECEIVED ===');
            console.log('Response status:', response.status);
            console.log('Response OK:', response.ok);
            return response.json();
        })
        .then(function(result) {
            console.log('=== ANALYSIS COMPLETE ===');
            console.log('Full result:', result);
            console.log('Success:', result.success);
            console.log('Audio saved to:', result.audio_path);
            
            document.getElementById('analyzingOverlay').classList.remove('show');
            
            if (result.success) {
                console.log('✓ Analysis successful!');
                console.log('Accuracy score:', result.analysis.accuracy_score + '%');
                if (result.analysis.python_analysis && result.analysis.python_analysis.whisper_transcription) {
                    console.log('Transcribed text:', result.analysis.python_analysis.whisper_transcription);
                }
                displayAnalysisResults(result.analysis);
            } else {
                console.error('✗ Analysis failed:', result.message);
                showAnalysisError(result.message || 'Unknown error');
                alert('Analysis failed: ' + (result.message || 'Unknown error'));
            }
        })
        .catch(function(error) {
            console.error('=== ANALYSIS ERROR ===');
            console.error('Error:', error);
            console.error('Error message:', error.message);
            document.getElementById('analyzingOverlay').classList.remove('show');
            showAnalysisError(error.message || 'Please try again.');
            alert('Analysis failed. Please try again.');
        });
    }

    window.analyzeRecording = analyzeRecording;

    function escapeAnalysisHtml(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function openAnalysisModal() {
        var modal = document.getElementById('analysisModal');
        if (!modal) return;
        modal.hidden = false;
        document.body.classList.add('analysis-modal-open');
        var body = modal.querySelector('.analysis-modal-body');
        if (body) body.scrollTop = 0;
        var closeBtn = modal.querySelector('.analysis-modal-close');
        if (closeBtn) closeBtn.focus();
    }

    function closeAnalysisModal() {
        var modal = document.getElementById('analysisModal');
        if (!modal) return;
        modal.hidden = true;
        document.body.classList.remove('analysis-modal-open');
    }

    window.openAnalysisModal = openAnalysisModal;
    window.closeAnalysisModal = closeAnalysisModal;

    document.addEventListener('keydown', function(event) {
        var modal = document.getElementById('analysisModal');
        if (event.key === 'Escape' && modal && !modal.hidden) closeAnalysisModal();
    });

    var analysisModalElement = document.getElementById('analysisModal');
    if (analysisModalElement) {
        analysisModalElement.addEventListener('click', function(event) {
            if (event.target === analysisModalElement) closeAnalysisModal();
        });
    }

    function displayAnalysisResults(analysis) {
        console.log('=== DISPLAYING RESULTS ===');
        console.log('displayAnalysisResults() called with:', analysis);

        var resultsDiv = document.getElementById('analysisResults');
        var breakdownDiv = document.getElementById('detailedBreakdown');
        if (!resultsDiv) return;

        var numericScore = Number(analysis.accuracy_score || (analysis.overall_score && analysis.overall_score.score) || 0);
        var accuracyScore = Math.max(0, Math.min(100, Math.round(isFinite(numericScore) ? numericScore : 0)));

        // Prioritize AI feedback over generic acoustic feedback.
        var feedback = 'Analysis complete';
        var aiFeedback = null;
        if (analysis.python_analysis && analysis.python_analysis.ai_feedback) {
            aiFeedback = analysis.python_analysis.ai_feedback;
            feedback = aiFeedback.summary || feedback;
        } else if (analysis.feedback) {
            feedback = analysis.feedback;
        } else if (analysis.overall_score && analysis.overall_score.feedback) {
            feedback = analysis.overall_score.feedback;
        }

        // Full transcription + breakdown, rendered inside the popup only.
        var breakdownHtml = '';
        if (analysis.python_analysis && analysis.python_analysis.whisper_transcription) {
            var transcription = String(analysis.python_analysis.whisper_transcription)
                .replace(/<\|[^|]+\|>/g, '')
                .replace(/<[^>]*>/g, '')
                .trim();
            if (transcription) {
                breakdownHtml += '<section class="analysis-section transcription-section">';
                breakdownHtml += '<h3><i class="fas fa-microphone"></i> Recitation transcription</h3>';
                breakdownHtml += '<p class="transcription-text" dir="rtl">' + escapeAnalysisHtml(transcription) + '</p>';
                breakdownHtml += '</section>';
            }
        }

        if (analysis.details) {
            breakdownHtml += '<section class="analysis-section"><h3><i class="fas fa-list-check"></i> Detailed breakdown</h3>';
            breakdownHtml += '<div class="analysis-detail-grid">';
            for (var key in analysis.details) {
                if (key === 'makharij') continue;
                var rawValue = Number(analysis.details[key] || 0);
                var value = Math.round(isFinite(rawValue) ? rawValue : 0);
                var label = key.replace(/_/g, ' ').replace(/\b\w/g, function(l){ return l.toUpperCase(); });
                breakdownHtml += '<div class="analysis-detail-card">';
                breakdownHtml += '<span>' + escapeAnalysisHtml(label) + '</span>';
                breakdownHtml += '<strong>' + value + '%</strong>';
                breakdownHtml += '</div>';
            }
            breakdownHtml += '</div></section>';
        }
        if (breakdownDiv) breakdownDiv.innerHTML = breakdownHtml;

        var html = '<section class="analysis-summary">';
        html += '<div class="analysis-score"><strong>' + accuracyScore + '%</strong><span>Accuracy score</span></div>';
        html += '<div class="analysis-summary-copy"><h3>Summary</h3><p>' + escapeAnalysisHtml(feedback) + '</p></div></section>';

        if (aiFeedback) {
            if (aiFeedback.strengths && aiFeedback.strengths.length > 0) {
                html += '<section class="analysis-section"><h3><i class="fas fa-check-circle"></i> Strengths</h3><ul class="analysis-list">';
                aiFeedback.strengths.forEach(function(strength) {
                    html += '<li>' + escapeAnalysisHtml(strength) + '</li>';
                });
                html += '</ul></section>';
            }

            if (aiFeedback.improvements && aiFeedback.improvements.length > 0) {
                html += '<section class="analysis-section"><h3><i class="fas fa-exclamation-triangle"></i> Areas for improvement</h3><div class="improvement-list">';
                aiFeedback.improvements.forEach(function(improvement) {
                    var issue = typeof improvement === 'string' ? improvement : (improvement.issue || improvement.problem || 'Review this point');
                    var suggestion = typeof improvement === 'string' ? '' : (improvement.suggestion || improvement.recommendation || '');
                    html += '<article class="improvement-card">';
                    html += '<p><span class="improvement-label">Issue</span>' + escapeAnalysisHtml(issue) + '</p>';
                    if (suggestion) html += '<p><span class="improvement-label suggestion">Suggestion</span>' + escapeAnalysisHtml(suggestion) + '</p>';
                    html += '</article>';
                });
                html += '</div></section>';
            }

            if (aiFeedback.next_steps) {
                html += '<section class="analysis-section analysis-next"><h3><i class="fas fa-forward"></i> Next steps</h3>';
                html += '<p>' + escapeAnalysisHtml(aiFeedback.next_steps) + '</p></section>';
            }
        }

        resultsDiv.innerHTML = html;
        var checkResultRow = document.getElementById('checkResultRow');
        if (checkResultRow) checkResultRow.hidden = false;
        var checkResultBtn = document.getElementById('checkResultBtn');
        if (checkResultBtn) checkResultBtn.hidden = false;
        openAnalysisModal();
        console.log('✓ Results displayed in popup');
    }

    window.displayAnalysisResults = displayAnalysisResults;

    console.log('=== Practice page initialization complete ===');
    console.log('Available functions:', Object.keys(window).filter(function(key) {
        return typeof window[key] === 'function' && (
            key === 'loadNewVerse' || 
            key === 'toggleRecording' ||
            key === 'deleteRecording' ||
            key === 'analyzeRecording'
        );
    }));

})();
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.student', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\mohdf\OneDrive\Desktop\SawjatulTajweed\resources\views/practice/index.blade.php ENDPATH**/ ?>