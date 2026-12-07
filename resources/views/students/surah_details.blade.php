@extends('layouts.student')

@section('title', 'Surah Details')
@section('user-role', 'Student • Memorization')

@section('navigation')
    @include('partials.student-nav')
@endsection

@section('content')
<div class="surah-header">
    <div class="sd-header-main">
        <div class="sd-header-icon"><i class="fas fa-book-quran"></i></div>
        <div class="sd-header-text">
            <h1 class="surah-title">{{ $surahData['name'] }}</h1>
            <p class="surah-meta">{{ $surahData['englishName'] }} • {{ $surahData['revelationType'] }} • {{ $surahData['numberOfAyahs'] }} Ayahs</p>
        </div>
        <a href="{{ route('student.memorization.start', $surahData['number']) }}" class="sd-start-btn">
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
    @foreach ($surahData['ayahs'] as $ayah)
        @php $currentStatus = $statuses[$ayah['numberInSurah']] ?? 'not_memorized'; @endphp
        <div class="ayah-card" data-ayah="{{ $ayah['numberInSurah'] }}">
            <p class="ayah-text">{!! $ayah['text'] !!} <span class="ayah-number">{{ $ayah['numberInSurah'] }}</span></p>
            <div class="ayah-actions">
                <button class="play-btn" data-audio-src="{{ $ayah['audio'] ?? '#' }}" {{ !isset($ayah['audio']) ? 'disabled' : '' }}>
                    <i class="fas fa-play"></i>
                    <span>Play</span>
                </button>
                <div class="status-buttons">
                    <button class="status-toggle status-not-memorized {{ $currentStatus === 'not_memorized' ? 'active-status' : '' }}"
                        data-ayah="{{ $ayah['numberInSurah'] }}" data-status="not_memorized">✗ Not Memorized</button>
                    <button class="status-toggle status-in-progress {{ $currentStatus === 'in_progress' ? 'active-status' : '' }}"
                        data-ayah="{{ $ayah['numberInSurah'] }}" data-status="in_progress">⟳ In Progress</button>
                    <button class="status-toggle status-memorized {{ $currentStatus === 'memorized' ? 'active-status' : '' }}"
                        data-ayah="{{ $ayah['numberInSurah'] }}" data-status="memorized">✓ Memorized</button>
                </div>
            </div>
        </div>
    @endforeach
</div>

@endsection

@section('extra-scripts')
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
    const surahNumber = {{ $surahData['number'] }};
    document.querySelectorAll('.status-toggle').forEach(btn => {
        btn.addEventListener('click', async function () {
            const ayahNumber = this.dataset.ayah;
            const status = this.dataset.status;
            const card = this.closest('.ayah-card');

            // Update UI optimistically
            card.querySelectorAll('.status-toggle').forEach(b => b.classList.remove('active-status'));
            this.classList.add('active-status');

            try {
                await fetch('{{ route('student.memorization.status') }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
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
@endsection
