<?php $__env->startSection('title', 'Surah Details'); ?>
<?php $__env->startSection('user-role', 'Student • Memorization'); ?>

<?php $__env->startSection('navigation'); ?>
    <?php echo $__env->make('partials.student-nav', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<div class="surah-header">
    <div class="sd-header-main">
        <div class="sd-header-icon"><i class="fas fa-book-quran"></i></div>
        <div class="sd-header-text">
            <h1 class="surah-title"><?php echo e($surahData['name']); ?></h1>
            <p class="surah-meta"><?php echo e($surahData['englishName']); ?> • <?php echo e($surahData['revelationType']); ?> • <?php echo e($surahData['numberOfAyahs']); ?> Ayahs</p>
        </div>
        <a href="<?php echo e(route('student.memorization.start', $surahData['number'])); ?>" class="sd-start-btn">
            <i class="fas fa-play-circle"></i> Start Memorizing
        </a>
    </div>
    <div class="arabic-size-control">
        <label for="memorizationArabicSize"><i class="fas fa-text-height"></i> Arabic Text Size</label>
        <input type="range" id="memorizationArabicSize" min="2.0" max="4.5" step="0.1" value="2.6" aria-label="Adjust Arabic text size">
        <span class="arabic-size-value" id="memorizationArabicSizeValue">2.6rem</span>
    </div>
</div>

<div class="ayah-grid">
    <?php $__currentLoopData = $surahData['ayahs']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $ayah): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php $currentStatus = $statuses[$ayah['numberInSurah']] ?? 'not_memorized'; ?>
        <div class="ayah-card" data-ayah="<?php echo e($ayah['numberInSurah']); ?>">
            <p class="ayah-text"><?php echo $ayah['text']; ?> <span class="ayah-number"><?php echo e($ayah['numberInSurah']); ?></span></p>
            <div class="ayah-actions">
                <button class="play-btn" data-audio-src="<?php echo e($ayah['audio'] ?? '#'); ?>" <?php echo e(!isset($ayah['audio']) ? 'disabled' : ''); ?>>
                    <i class="fas fa-play"></i>
                    <span>Play</span>
                </button>
                <div class="status-buttons">
                    <button class="status-toggle status-not-memorized <?php echo e($currentStatus === 'not_memorized' ? 'active-status' : ''); ?>"
                        data-ayah="<?php echo e($ayah['numberInSurah']); ?>" data-status="not_memorized">✗ Not Memorized</button>
                    <button class="status-toggle status-in-progress <?php echo e($currentStatus === 'in_progress' ? 'active-status' : ''); ?>"
                        data-ayah="<?php echo e($ayah['numberInSurah']); ?>" data-status="in_progress">⟳ In Progress</button>
                    <button class="status-toggle status-memorized <?php echo e($currentStatus === 'memorized' ? 'active-status' : ''); ?>"
                        data-ayah="<?php echo e($ayah['numberInSurah']); ?>" data-status="memorized">✓ Memorized</button>
                </div>
            </div>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>

<?php $__env->stopSection(); ?>

<?php $__env->startSection('extra-scripts'); ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const sizeSlider = document.getElementById('memorizationArabicSize');
    const sizeValue = document.getElementById('memorizationArabicSizeValue');
    if (sizeSlider && sizeValue) {
        const saved = localStorage.getItem('memorizationArabicSizeRem');
        const initial = saved ? parseFloat(saved) : parseFloat(sizeSlider.value);
        if (!isNaN(initial)) {
            sizeSlider.value = initial.toFixed(1);
            document.documentElement.style.setProperty('--memorization-arabic-size', initial.toFixed(1) + 'rem');
            sizeValue.textContent = initial.toFixed(1) + 'rem';
        }
        sizeSlider.addEventListener('input', function() {
            const next = parseFloat(this.value);
            if (isNaN(next)) return;
            document.documentElement.style.setProperty('--memorization-arabic-size', next.toFixed(1) + 'rem');
            sizeValue.textContent = next.toFixed(1) + 'rem';
            localStorage.setItem('memorizationArabicSizeRem', next.toFixed(1));
        });
    }

    const audio = new Audio();
    let currentPlayingButton = null;

    document.querySelectorAll('.play-btn').forEach(button => {
        button.addEventListener('click', function () {
            const audioSrc = this.dataset.audioSrc;
            if (!audioSrc || audioSrc === '#') {
                console.error('Audio source is not available.');
                return;
            }

            // If this button is already playing, pause it
            if (this === currentPlayingButton && !audio.paused) {
                audio.pause();
                this.innerHTML = '<i class="fas fa-play"></i> <span>Play</span>';
                this.classList.remove('playing');
                currentPlayingButton = null;
            } else {
                // If another button is playing, stop it first
                if (currentPlayingButton) {
                    currentPlayingButton.innerHTML = '<i class="fas fa-play"></i> <span>Play</span>';
                    currentPlayingButton.classList.remove('playing');
                }
                
                // Play the new audio
                audio.src = audioSrc;
                audio.play();
                this.innerHTML = '<i class="fas fa-pause"></i> <span>Pause</span>';
                this.classList.add('playing');
                currentPlayingButton = this;
            }
        });
    });

    audio.addEventListener('ended', function() {
        if (currentPlayingButton) {
            currentPlayingButton.innerHTML = '<i class="fas fa-play"></i> <span>Play</span>';
            currentPlayingButton.classList.remove('playing');
            currentPlayingButton = null;
        }
    });

    // Memorization status toggle
    const surahNumber = <?php echo e($surahData['number']); ?>;
    document.querySelectorAll('.status-toggle').forEach(btn => {
        btn.addEventListener('click', async function () {
            const ayahNumber = this.dataset.ayah;
            const status = this.dataset.status;
            const card = this.closest('.ayah-card');

            // Update UI optimistically
            card.querySelectorAll('.status-toggle').forEach(b => b.classList.remove('active-status'));
            this.classList.add('active-status');

            try {
                await fetch('<?php echo e(route('student.memorization.status')); ?>', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '<?php echo e(csrf_token()); ?>',
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        surah_number: surahNumber,
                        ayah_number: parseInt(ayahNumber),
                        status: status,
                    })
                });
            } catch (error) {
                console.error('Failed to save memorization status:', error);
            }
        });
    });
});
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.student', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\mohdf\OneDrive\Desktop\SawjatulTajweed\resources\views/students/surah_details.blade.php ENDPATH**/ ?>