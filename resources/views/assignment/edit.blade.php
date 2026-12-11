@extends('layouts.teacher')

@section('title', 'Edit Assignment')
@section('user-role', 'Teacher • Edit Assignment')

@section('navigation')
    @include('partials.teacher-nav')
@endsection

@section('page-styles')
    <link rel="stylesheet" href="{{ asset('css/assignment-create.css') }}?v=3">
@endsection

@section('content')
@php
    $surahs = [
        1 => 'Al-Fatiha', 2 => 'Al-Baqarah', 3 => "Ali 'Imran", 4 => 'An-Nisa', 5 => "Al-Ma'idah",
        6 => "Al-An'am", 7 => "Al-A'raf", 8 => 'Al-Anfal', 9 => 'At-Tawbah', 10 => 'Yunus',
        11 => 'Hud', 12 => 'Yusuf', 13 => "Ar-Ra'd", 14 => 'Ibrahim', 15 => 'Al-Hijr',
        16 => 'An-Nahl', 17 => 'Al-Isra', 18 => 'Al-Kahf', 19 => 'Maryam', 20 => 'Ta-Ha',
        21 => 'Al-Anbiya', 22 => 'Al-Hajj', 23 => "Al-Mu'minun", 24 => 'An-Nur', 25 => 'Al-Furqan',
        26 => "Ash-Shu'ara", 27 => 'An-Naml', 28 => 'Al-Qasas', 29 => "Al-'Ankabut", 30 => 'Ar-Rum',
        31 => 'Luqman', 32 => 'As-Sajdah', 33 => 'Al-Ahzab', 34 => 'Saba', 35 => 'Fatir',
        36 => 'Ya-Sin', 37 => 'As-Saffat', 38 => 'Sad', 39 => 'Az-Zumar', 40 => 'Ghafir',
        41 => 'Fussilat', 42 => 'Ash-Shura', 43 => 'Az-Zukhruf', 44 => 'Ad-Dukhan', 45 => 'Al-Jathiyah',
        46 => 'Al-Ahqaf', 47 => 'Muhammad', 48 => 'Al-Fath', 49 => 'Al-Hujurat', 50 => 'Qaf',
        51 => 'Adh-Dhariyat', 52 => 'At-Tur', 53 => 'An-Najm', 54 => 'Al-Qamar', 55 => 'Ar-Rahman',
        56 => "Al-Waqi'ah", 57 => 'Al-Hadid', 58 => 'Al-Mujadila', 59 => 'Al-Hashr', 60 => 'Al-Mumtahanah',
        61 => 'As-Saf', 62 => "Al-Jumu'ah", 63 => 'Al-Munafiqun', 64 => 'At-Taghabun', 65 => 'At-Talaq',
        66 => 'At-Tahrim', 67 => 'Al-Mulk', 68 => 'Al-Qalam', 69 => 'Al-Haqqah', 70 => "Al-Ma'arij",
        71 => 'Nuh', 72 => 'Al-Jinn', 73 => 'Al-Muzzammil', 74 => 'Al-Muddaththir', 75 => 'Al-Qiyamah',
        76 => 'Al-Insan', 77 => 'Al-Mursalat', 78 => 'An-Naba', 79 => "An-Nazi'at", 80 => "'Abasa",
        81 => 'At-Takwir', 82 => 'Al-Infitar', 83 => 'Al-Mutaffifin', 84 => 'Al-Inshiqaq', 85 => 'Al-Buruj',
        86 => 'At-Tariq', 87 => "Al-A'la", 88 => 'Al-Ghashiyah', 89 => 'Al-Fajr', 90 => 'Al-Balad',
        91 => 'Ash-Shams', 92 => 'Al-Layl', 93 => 'Ad-Duha', 94 => 'Ash-Sharh', 95 => 'At-Tin',
        96 => "Al-'Alaq", 97 => 'Al-Qadr', 98 => 'Al-Bayyinah', 99 => 'Az-Zalzalah', 100 => "Al-'Adiyat",
        101 => "Al-Qari'ah", 102 => 'At-Takathur', 103 => "Al-'Asr", 104 => 'Al-Humazah', 105 => 'Al-Fil',
        106 => 'Quraysh', 107 => "Al-Ma'un", 108 => 'Al-Kawthar', 109 => 'Al-Kafirun', 110 => 'An-Nasr',
        111 => 'Al-Masad', 112 => 'Al-Ikhlas', 113 => 'Al-Falaq', 114 => 'An-Nas',
    ];

    $normalizeName = function ($value) {
        return strtolower(preg_replace('/[^a-z0-9]+/', '', (string) $value));
    };
    $selectedSurah = old('surah_number', $assignment->surah_number ?? '');
    if (!$selectedSurah && $assignment->surah) {
        foreach ($surahs as $number => $name) {
            if ($normalizeName($name) === $normalizeName($assignment->surah)) {
                $selectedSurah = $number;
                break;
            }
        }
    }

    $titleValue = (string) old('surah', $assignment->surah ?? '');
    if ($titleValue === '' || preg_match('/^\s*(asd+|qwe+|abc+|test(ing)?(\s*\d+)?|mad\s+testing(\s*\d+)?)\s*$/i', $titleValue)) {
        $titleValue = 'Tajweed recitation assignment';
    }

    $instructionsValue = (string) old('instructions', $assignment->instructions ?? '');
    if ($instructionsValue === '' || preg_match('/^\s*(asd+|qwe+|abc+|test(ing)?(\s*\d+)?)\s*$/i', $instructionsValue)) {
        $instructionsValue = 'Recite the assigned verses with clear articulation, correct Madd elongation, and proper Idgham. Submit your recording for teacher review.';
    }

    $dueVisible = old('due_date', optional($assignment->due_date)->format('Y-m-d\TH:i'));
    $dueHidden = old('due_date', optional($assignment->due_date)->format('Y-m-d H:i:s'));
    $selectedMaterial = old('material_id', $assignment->material_id);
@endphp

<div class="ac-studio">
    <header class="ac-masthead">
        <div>
            <nav class="ac-crumb" aria-label="Breadcrumb">
                <span>Classes</span>
                <i class="fas fa-chevron-right" aria-hidden="true"></i>
                <span>{{ $classroom->class_name }}</span>
                <i class="fas fa-chevron-right" aria-hidden="true"></i>
                <span>Edit assignment</span>
            </nav>
            <p class="ac-overline">Assignment editor</p>
            <h1>Edit assignment</h1>
            <p class="ac-subtitle">Refine the recitation task for {{ $classroom->class_name }}.</p>
        </div>
        <div class="ac-masthead__actions">
            <a href="{{ route('classroom.show', $classroom->id) }}" class="ac-text-action">
                <i class="fas fa-arrow-left" aria-hidden="true"></i> Cancel
            </a>
            <button type="submit" form="assignmentForm" class="ac-primary-action">
                Update Assignment
                <i class="fas fa-arrow-right" aria-hidden="true"></i>
            </button>
        </div>
    </header>

    <form id="assignmentForm" action="{{ route('assignment.update', $assignment->assignment_id) }}" method="POST" class="ac-form" data-no-page-loader>
        @csrf
        @method('PUT')
        <input type="hidden" name="due_date" id="dueDateHidden" value="{{ $dueHidden }}">
        <input type="hidden" name="total_marks" value="{{ $assignment->total_marks ?: 100 }}">
        <input type="hidden" name="is_voice_submission" value="{{ $assignment->is_voice_submission ? 1 : 0 }}">
        <input type="hidden" id="surahNumberHidden" name="surah_number" value="{{ $selectedSurah }}" required>

        <section class="ac-section">
            <div class="ac-section__head">
                <span class="ac-index">01</span>
                <div>
                    <p class="ac-overline">Brief</p>
                    <h2>Assignment details</h2>
                </div>
            </div>
            <div class="ac-section__body">
                <div class="ac-field">
                    <label for="assignmentTitle" class="ac-label">Assignment Title *</label>
                    <input
                        id="assignmentTitle"
                        type="text"
                        name="surah"
                        value="{{ $titleValue }}"
                        required
                        class="ac-input"
                        placeholder="e.g. Surah Al-Ikhlas — Madd practice"
                    >
                    @error('surah')
                        <p class="ac-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="ac-field">
                    <label for="instructions" class="ac-label">Instructions for Students *</label>
                    <textarea
                        id="instructions"
                        name="instructions"
                        rows="5"
                        required
                        class="ac-input ac-textarea"
                        placeholder="Explain what students should practise and how to submit their recitation."
                    >{{ $instructionsValue }}</textarea>
                    <p class="ac-help">You can insert the selected verse range into these instructions from the Quran section below.</p>
                    @error('instructions')
                        <p class="ac-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="ac-field ac-field--narrow">
                    <label for="dueDateInput" class="ac-label">Due Date &amp; Time *</label>
                    <input
                        id="dueDateInput"
                        type="datetime-local"
                        name="due_date_temp"
                        value="{{ $dueVisible }}"
                        required
                        class="ac-input"
                    >
                    <p class="ac-help">Students will see this deadline in their classroom.</p>
                    @error('due_date')
                        <p class="ac-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </section>

        <section class="ac-section">
            <div class="ac-section__head">
                <span class="ac-index">02</span>
                <div>
                    <p class="ac-overline">Recitation source</p>
                    <h2>Quran verses</h2>
                </div>
            </div>
            <div class="ac-section__body">
                <div class="ac-field">
                    <label for="surahSelect" class="ac-label">Select Surah *</label>
                    <select id="surahSelect" class="ac-input" required>
                        <option value="">Choose a surah (1–114)</option>
                        @foreach($surahs as $number => $name)
                            <option
                                value="{{ $number }}"
                                data-name="{{ $name }}"
                                {{ (string) $selectedSurah === (string) $number ? 'selected' : '' }}
                            >
                                {{ $number }}. {{ $name }}
                            </option>
                        @endforeach
                    </select>
                    @error('surah_number')
                        <p class="ac-error">{{ $message }}</p>
                    @enderror
                </div>

                <div id="verseRangeSection" class="ac-field">
                    <span class="ac-label">Verse Range *</span>
                    <div class="ac-range">
                        <div>
                            <label for="ayahStart" class="ac-sub-label">From verse</label>
                            <input id="ayahStart" type="number" name="start_verse" min="1" value="{{ old('start_verse', $assignment->start_verse) }}" class="ac-input" placeholder="1" required>
                            @error('start_verse')
                                <p class="ac-error">{{ $message }}</p>
                            @enderror
                        </div>
                        <span class="ac-range__dash" aria-hidden="true">—</span>
                        <div>
                            <label for="ayahEnd" class="ac-sub-label">To verse</label>
                            <input id="ayahEnd" type="number" name="end_verse" min="1" value="{{ old('end_verse', $assignment->end_verse) }}" class="ac-input" placeholder="4">
                            @error('end_verse')
                                <p class="ac-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <div id="versePreview" class="ac-verse-preview" hidden>
                    <div class="ac-verse-preview__head">
                        <span class="ac-overline">Preview</span>
                        <button type="button" id="insertVerseBtn" class="ac-inline-action">
                            Insert into instructions
                            <i class="fas fa-arrow-down" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div id="verseArabic" class="ac-arabic" dir="rtl" lang="ar"></div>
                    <p id="verseTranslation" class="ac-translation"></p>
                </div>
            </div>
        </section>

        <section class="ac-section">
            <div class="ac-section__head">
                <span class="ac-index">03</span>
                <div>
                    <p class="ac-overline">Optional resource</p>
                    <h2>Reference material</h2>
                </div>
            </div>
            <div class="ac-section__body">
                <div class="ac-field">
                    <span class="ac-label">Filter by category</span>
                    <div class="ac-filters" id="categoryFilters">
                        <button type="button" class="ac-filter is-active" data-category="all">All Materials</button>
                        <button type="button" class="ac-filter" data-category="Madd Rules">Madd Rules</button>
                        <button type="button" class="ac-filter" data-category="Idgham Billa Ghunnah">Idgham Billa Ghunnah</button>
                        <button type="button" class="ac-filter" data-category="Idgham Bi Ghunnah">Idgham Bi Ghunnah</button>
                        <button type="button" class="ac-filter" data-category="Others">Others</button>
                    </div>
                </div>

                <div class="ac-field">
                    <label for="materialSelect" class="ac-label">Available Materials</label>
                    <select name="material_id" id="materialSelect" class="ac-input">
                        <option value="">No material</option>
                        @foreach($materials as $material)
                            <option
                                value="{{ $material->material_id }}"
                                data-category="{{ $material->category ?? 'Others' }}"
                                {{ $selectedMaterial == $material->material_id ? 'selected' : '' }}
                            >
                                {{ $material->title }}@if($material->category) — {{ $material->category }}@endif
                            </option>
                        @endforeach
                    </select>
                    @error('material_id')
                        <p class="ac-error">{{ $message }}</p>
                    @enderror
                    <p class="ac-help">
                        Need something new? Open the
                        <a href="{{ route('materials.index') }}" class="ac-link">Learning Materials</a>
                        library first.
                    </p>
                </div>

                <div id="materialPreview" class="ac-material-preview" hidden>
                    <p class="ac-overline">Selected material</p>
                    <div id="previewContent"></div>
                </div>
            </div>
        </section>

        <footer class="ac-footer">
            <a href="{{ route('classroom.show', $classroom->id) }}" class="ac-text-action">
                <i class="fas fa-arrow-left" aria-hidden="true"></i> Cancel
            </a>
            <button type="submit" class="ac-primary-action">
                Update Assignment
                <i class="fas fa-arrow-right" aria-hidden="true"></i>
            </button>
        </footer>
    </form>
</div>

<div id="viewModal" class="ac-modal" hidden>
    <div class="ac-modal__panel" role="dialog" aria-modal="true" aria-label="Material preview">
        <button type="button" class="ac-modal__close" onclick="closeViewModal()" aria-label="Close preview">&times;</button>
        <div id="viewModalBody"></div>
    </div>
</div>

<script>
    const materialsData = @json($materials);
    let currentVerseData = '';

    function setDueDate() {
        const visible = document.getElementById('dueDateInput');
        const hidden = document.getElementById('dueDateHidden');
        if (hidden && visible) hidden.value = visible.value;
    }

    function filterMaterials(category) {
        const select = document.getElementById('materialSelect');
        if (!select) return;

        const options = select.querySelectorAll('option[data-category]');
        document.querySelectorAll('.ac-filter').forEach(function (button) {
            button.classList.toggle('is-active', button.dataset.category === category);
        });
        options.forEach(function (option) {
            const visible = category === 'all' || option.dataset.category === category;
            option.hidden = !visible;
            option.disabled = !visible;
        });
        const current = select.value ? select.querySelector('option[value="' + select.value + '"]') : null;
        if (current && category !== 'all' && current.dataset.category !== category) select.value = '';
        renderMaterialPreview();
    }

    function updateSurah() {
        const select = document.getElementById('surahSelect');
        const option = select.options[select.selectedIndex];
        const hiddenNumber = document.getElementById('surahNumberHidden');
        const title = document.getElementById('assignmentTitle');
        const verseRange = document.getElementById('verseRangeSection');
        if (option && option.value) {
            hiddenNumber.value = option.value;
            verseRange.hidden = false;
            if (!title.value) title.value = option.dataset.name + ' recitation';
        } else {
            hiddenNumber.value = '';
            verseRange.hidden = true;
        }
        fetchVerse();
    }

    function debounce(fn, wait) {
        let timer;
        return function () {
            clearTimeout(timer);
            timer = setTimeout(fn, wait);
        };
    }

    async function fetchVerse() {
        const surah = document.getElementById('surahSelect').value;
        const start = document.getElementById('ayahStart').value;
        const end = document.getElementById('ayahEnd').value;
        const preview = document.getElementById('versePreview');
        if (!surah || !start) {
            preview.hidden = true;
            return;
        }
        try {
            const url = "{{ route('assignment.preview-verse') }}?surah_number=" + encodeURIComponent(surah)
                + "&start_verse=" + encodeURIComponent(start)
                + "&end_verse=" + encodeURIComponent(end || start);
            const response = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error(result.message || 'Unable to load verses.');
            const verse = result.verse || {};
            document.getElementById('verseArabic').innerHTML = verse.arabic_html || verse.arabic_plain || '';
            document.getElementById('verseTranslation').textContent = verse.translation || '';
            preview.hidden = false;
            const label = verse.surah_name || 'the selected surah';
            const range = (end && end !== start) ? start + ' to ' + end : start;
            currentVerseData = 'Please recite ' + label + ', verse ' + range + '. ';
        } catch (error) {
            console.error(error);
        }
    }

    function insertVerseToInstructions() {
        if (!currentVerseData) return;
        const field = document.getElementById('instructions');
        field.value = field.value + currentVerseData;
        const button = document.getElementById('insertVerseBtn');
        const original = button.innerHTML;
        button.textContent = 'Inserted';
        setTimeout(function () { button.innerHTML = original; }, 1600);
    }

    function renderMaterialPreview() {
        const select = document.getElementById('materialSelect');
        const preview = document.getElementById('materialPreview');
        const target = document.getElementById('previewContent');
        const material = materialsData.find(function (m) { return m.material_id == select.value; });
        if (!material) {
            preview.hidden = true;
            return;
        }
        let html = '<p class="ac-preview-title">' + material.title + '</p>';
        if (material.category) html += '<p class="ac-preview-meta">' + material.category + '</p>';
        if (material.description) html += '<p class="ac-preview-copy">' + material.description + '</p>';
        if (material.items && material.items.length) {
            html += '<div class="ac-preview-items">';
            material.items.forEach(function (item) {
                html += '<div class="ac-preview-item">'
                    + '<span class="ac-preview-type">' + item.type + '</span>'
                    + '<span class="ac-preview-name">' + (item.title || item.path || 'Attachment') + '</span>'
                    + '<button type="button" class="ac-inline-action" onclick="viewMaterialItem(' + material.material_id + ', ' + item.item_id + ', \'' + item.type + '\')">View</button>'
                    + '</div>';
            });
            html += '</div>';
        }
        target.innerHTML = html;
        preview.hidden = false;
    }

    function viewMaterialItem(materialId, itemId, itemType) {
        const material = materialsData.find(function (m) { return m.material_id == materialId; });
        if (!material) return;
        const item = (material.items || []).find(function (i) { return i.item_id == itemId; });
        if (!item) return;
        const body = document.getElementById('viewModalBody');
        const path = item.path || '';
        let content = '';
        if (itemType === 'image') {
            content = '<img src="/storage/' + path + '" class="ac-modal-media" alt="' + (item.title || 'Image') + '">';
        } else if (itemType === 'file') {
            content = '<iframe src="/storage/' + path + '" class="ac-modal-frame" title="' + (item.title || 'File') + '"></iframe>';
        } else if (itemType === 'youtube') {
            const match = path.match(/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/);
            if (match) content = '<iframe src="https://www.youtube.com/embed/' + match[1] + '" class="ac-modal-frame" allowfullscreen></iframe>';
        } else if (itemType === 'url' && path) {
            content = '<iframe src="' + path + '" class="ac-modal-frame"></iframe>';
        }
        body.innerHTML = '<h2 class="ac-modal-title">' + (item.title || material.title) + '</h2>' + content;
        document.getElementById('viewModal').hidden = false;
    }

    function closeViewModal() {
        document.getElementById('viewModal').hidden = true;
    }

    document.addEventListener('DOMContentLoaded', function () {
        setDueDate();
        document.getElementById('dueDateInput').addEventListener('change', setDueDate);
        document.getElementById('assignmentForm').addEventListener('submit', function () {
            setDueDate();
            if (typeof window.showPageLoader === 'function') {
                window.showPageLoader('Updating your assignment…');
            }
        });
        document.querySelectorAll('.ac-filter').forEach(function (button) {
            button.addEventListener('click', function () { filterMaterials(button.dataset.category); });
        });
        document.getElementById('surahSelect').addEventListener('change', updateSurah);
        document.getElementById('materialSelect').addEventListener('change', renderMaterialPreview);
        document.getElementById('ayahStart').addEventListener('input', debounce(fetchVerse, 600));
        document.getElementById('ayahEnd').addEventListener('input', debounce(fetchVerse, 600));
        updateSurah();
        renderMaterialPreview();
    });
</script>
@endsection
