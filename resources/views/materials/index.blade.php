@php
    $currentUser = Auth::user();
    $isStudent = $currentUser->role_id == 2;
@endphp

@extends(Auth::user()->role_id == 2 ? 'layouts.student' : 'layouts.teacher')

@section('title', 'Learning Materials')
@section('user-role', $isStudent ? 'Student • Learning Resources' : 'Teacher • Materials Management')

@section('navigation')
    @if($isStudent)
        @include('partials.student-nav')
    @else
        @include('partials.teacher-nav')
    @endif
@endsection

@section('page-styles')
    <link rel="stylesheet" href="{{ asset('css/materials-page.css') }}?v=1">
@endsection

@section('content')
@if($isStudent)
    @include('materials.student-index')
@else
@php
    $totalMaterials = $materials->total();
    $categoryCount = collect($categoryCounts ?? [])->filter(function ($count, $key) {
        return $key !== 'all' && $count > 0;
    })->count();
    $myMaterials = $ownedCount ?? 0;
@endphp

<div class="materials-page">

    {{-- Banner --}}
    <section class="mat-banner">
        <div class="mat-banner-inner">
            <div>
                <span class="mat-eyebrow"><i class="fas fa-book-open"></i> Resource library</span>
                <h1 class="mat-title">Learning Materials</h1>
                <p class="mat-subtitle"><strong>{{ $totalMaterials }}</strong> material{{ $totalMaterials != 1 ? 's' : '' }} available</p>
            </div>
            <div class="mat-banner-actions">
                <div class="mat-toggle" role="group" aria-label="View mode">
                    <button type="button" class="mat-toggle-btn is-active" id="gridBtn" onclick="setView('grid')">
                        <i class="fas fa-grip"></i> Grid
                    </button>
                    <button type="button" class="mat-toggle-btn" id="listBtn" onclick="setView('list')">
                        <i class="fas fa-list"></i> List
                    </button>
                </div>
                <a href="{{ route('materials.create') }}" class="mat-btn mat-btn--primary">
                    <i class="fas fa-plus"></i> Upload Material
                </a>
            </div>
        </div>
    </section>

    {{-- Metrics --}}
    <section class="mat-metrics" aria-label="Library overview">
        <article class="mat-metric">
            <span class="mat-metric-icon"><i class="fas fa-book-open"></i></span>
            <div class="mat-metric-body">
                <span class="mat-metric-value">{{ $totalMaterials }}</span>
                <span class="mat-metric-label">Total materials</span>
            </div>
        </article>
        <article class="mat-metric">
            <span class="mat-metric-icon"><i class="fas fa-tags"></i></span>
            <div class="mat-metric-body">
                <span class="mat-metric-value">{{ $categoryCount }}</span>
                <span class="mat-metric-label">Categories</span>
            </div>
        </article>
        <article class="mat-metric">
            <span class="mat-metric-icon"><i class="fas fa-user-check"></i></span>
            <div class="mat-metric-body">
                <span class="mat-metric-value">{{ $myMaterials }}</span>
                <span class="mat-metric-label">My materials</span>
            </div>
        </article>
    </section>

    {{-- Filters --}}
    <section class="mat-filters">
        <h3 class="mat-filters-title"><i class="fas fa-filter"></i> Filter by Category</h3>
        <div class="mat-filters-row">
            <div class="mat-search">
                <i class="fas fa-magnifying-glass"></i>
                <input type="text" id="materialSearch" class="mat-input"
                       placeholder="Search materials..." oninput="filterMaterials()"
                       value="{{ request('search') }}">
            </div>
            <div class="mat-filter-buttons">
                <a href="{{ route('materials.index', array_filter(['category' => request('category'), 'search' => request('search'), 'owned' => request('owned') == '1' ? null : '1'])) }}"
                   class="mat-filter-btn {{ request('owned') == '1' ? 'is-active' : '' }}">
                    <i class="fas {{ request('owned') == '1' ? 'fa-circle-check' : 'fa-user-check' }}"></i>
                    <span>My Materials</span>
                    <span class="mat-badge-count">{{ $ownedCount ?? 0 }}</span>
                </a>
                <a href="{{ route('materials.index', array_filter(['search' => request('search'), 'owned' => request('owned')])) }}"
                   class="mat-filter-btn {{ !request('category') && !request('owned') ? 'is-active' : '' }}">
                    <i class="fas fa-grip"></i>
                    <span>All Materials</span>
                    <span class="mat-badge-count">{{ $categoryCounts['all'] ?? 0 }}</span>
                </a>
                <a href="{{ route('materials.index', array_filter(['category' => 'Madd Rules', 'search' => request('search'), 'owned' => request('owned')])) }}"
                   class="mat-filter-btn {{ request('category') == 'Madd Rules' ? 'is-active' : '' }}">
                    <i class="fas fa-circle"></i>
                    <span>Madd Rules</span>
                    <span class="mat-badge-count">{{ $categoryCounts['Madd Rules'] ?? 0 }}</span>
                </a>
                <a href="{{ route('materials.index', array_filter(['category' => 'Idgham Billa Ghunnah', 'search' => request('search'), 'owned' => request('owned')])) }}"
                   class="mat-filter-btn {{ request('category') == 'Idgham Billa Ghunnah' ? 'is-active' : '' }}">
                    <i class="fas fa-wave-square"></i>
                    <span>Idgham Billa Ghunnah</span>
                    <span class="mat-badge-count">{{ $categoryCounts['Idgham Billa Ghunnah'] ?? 0 }}</span>
                </a>
                <a href="{{ route('materials.index', array_filter(['category' => 'Idgham Bi Ghunnah', 'search' => request('search'), 'owned' => request('owned')])) }}"
                   class="mat-filter-btn {{ request('category') == 'Idgham Bi Ghunnah' ? 'is-active' : '' }}">
                    <i class="fas fa-water"></i>
                    <span>Idgham Bi Ghunnah</span>
                    <span class="mat-badge-count">{{ $categoryCounts['Idgham Bi Ghunnah'] ?? 0 }}</span>
                </a>
                <a href="{{ route('materials.index', array_filter(['category' => 'Others', 'search' => request('search'), 'owned' => request('owned')])) }}"
                   class="mat-filter-btn {{ request('category') == 'Others' ? 'is-active' : '' }}">
                    <i class="fas fa-ellipsis"></i>
                    <span>Others</span>
                    <span class="mat-badge-count">{{ $categoryCounts['Others'] ?? 0 }}</span>
                </a>
            </div>
        </div>
    </section>

    @if($materials->count() > 0)
        {{-- Material cards --}}
        <div class="mat-grid" id="materialsContainer">
            @foreach($materials as $material)
                @php
                    $thumbnailUrl = null;
                    if ($material->thumbnail) {
                        $thumbnailUrl = str_starts_with($material->thumbnail, 'http')
                            ? $material->thumbnail
                            : asset('storage/' . $material->thumbnail);
                    } elseif ($material->video_link && preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/ ]{11})/i', $material->video_link, $matches)) {
                        $thumbnailUrl = 'https://img.youtube.com/vi/' . $matches[1] . '/maxresdefault.jpg';
                    }

                    $fallbackIcon = $material->file_path ? 'fa-file-lines' : ($material->video_link ? 'fa-video' : 'fa-book-open');
                    $isOwner = auth()->user()->teacher && $material->teacher_id == auth()->user()->teacher->id;
                @endphp

                <article class="mat-card"
                         data-title="{{ strtolower($material->title) }}"
                         data-description="{{ strtolower($material->description ?? '') }}"
                         data-category="{{ strtolower($material->category ?? '') }}">

                    {{-- Thumbnail --}}
                    <div class="mat-thumb">
                        @if($thumbnailUrl)
                            <img src="{{ $thumbnailUrl }}" alt="{{ $material->title }}"
                                 onerror="this.style.display='none'; this.nextElementSibling.classList.add('is-visible');">
                            <div class="mat-thumb-fallback"><i class="fas {{ $fallbackIcon }}"></i></div>
                        @else
                            <div class="mat-thumb-fallback is-visible"><i class="fas {{ $fallbackIcon }}"></i></div>
                        @endif

                        <span class="mat-badge mat-badge--type">
                            @if($material->video_link)
                                <i class="fas fa-video"></i> Video
                            @elseif($material->file_path && Str::endsWith($material->file_path, '.pdf'))
                                <i class="fas fa-file-pdf"></i> PDF
                            @elseif($material->file_path && (Str::endsWith($material->file_path, '.mp3') || Str::endsWith($material->file_path, '.wav')))
                                <i class="fas fa-volume-up"></i> Audio
                            @else
                                <i class="fas fa-file"></i> Document
                            @endif
                        </span>

                        @if($material->is_public)
                            <span class="mat-badge mat-badge--public"><i class="fas fa-globe"></i> Public</span>
                        @endif
                    </div>

                    {{-- Body --}}
                    <div class="mat-body">
                        @if($material->category)
                            <span class="mat-category"><i class="fas fa-tag"></i> {{ $material->category }}</span>
                        @endif

                        <h3 class="mat-title">{{ $material->title }}</h3>

                        @if($material->items && $material->items->count() > 0)
                            <span class="mat-count">
                                <i class="fas fa-layer-group"></i> {{ $material->items->count() }} item{{ $material->items->count() != 1 ? 's' : '' }}
                            </span>
                        @endif

                        <p class="mat-desc">{{ $material->description ?? 'No description available' }}</p>

                        @if($material->file_path || $material->video_link)
                            <div class="mat-resources">
                                @if($material->file_path)
                                    @php
                                        $fileName = preg_replace('/^\d+_[a-f0-9]+\./', '', basename($material->file_path));
                                        $fileName = Str::limit($fileName, 24);
                                    @endphp
                                    <span class="mat-resource"><i class="fas fa-paperclip"></i> {{ $fileName }}</span>
                                @endif
                                @if($material->video_link)
                                    <span class="mat-resource"><i class="fas fa-play-circle"></i> Video Content</span>
                                @endif
                            </div>
                        @endif

                        <div class="mat-meta">
                            <i class="fas fa-calendar"></i> {{ $material->created_at->format('M d, Y') }}
                        </div>
                    </div>

                    {{-- Actions --}}
                    <div class="mat-actions">
                        <a href="{{ route('materials.show', $material->material_id) }}" class="mat-btn mat-btn--primary">
                            <i class="fas fa-eye"></i> View
                        </a>
                        @if($isOwner)
                            <a href="{{ route('materials.edit', $material->material_id) }}" class="mat-btn mat-btn--ghost">
                                <i class="fas fa-pen"></i> Edit
                            </a>
                            <form action="{{ route('materials.destroy', $material->material_id) }}" method="POST"
                                  onsubmit="return confirm('Delete this material? This cannot be undone.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="mat-btn mat-btn--danger" aria-label="Delete material">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>

        {{-- Pagination --}}
        <div class="mat-pagination">{{ $materials->links() }}</div>
    @else
        <div class="mat-empty">
            <span class="mat-empty-icon"><i class="fas fa-book-open"></i></span>
            <h2 class="mat-empty-title">No materials yet</h2>
            <p class="mat-empty-text">Start building your course library by uploading your first material.</p>
            <a href="{{ route('materials.create') }}" class="mat-btn mat-btn--primary">
                <i class="fas fa-plus"></i> Upload Material
            </a>
        </div>
    @endif
</div>
@endif
@endsection

@section('extra-scripts')
<script>
    function setView(view) {
        const container = document.getElementById('materialsContainer');
        const gridBtn = document.getElementById('gridBtn');
        const listBtn = document.getElementById('listBtn');

        if (container) {
            container.classList.toggle('materials-list-view', view === 'list');
        }
        gridBtn?.classList.toggle('is-active', view === 'grid');
        listBtn?.classList.toggle('is-active', view === 'list');

        try { localStorage.setItem('materialsView', view); } catch (e) {}
    }

    function filterMaterials() {
        const input = document.getElementById('materialSearch');
        const term = (input?.value || '').toLowerCase().trim();
        document.querySelectorAll('.mat-card').forEach(function (card) {
            const match = (card.dataset.title || '').includes(term)
                || (card.dataset.description || '').includes(term)
                || (card.dataset.category || '').includes(term);
            card.style.display = match ? '' : 'none';
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        let saved = 'grid';
        try { saved = localStorage.getItem('materialsView') || 'grid'; } catch (e) {}
        setView(saved);
    });
</script>
@endsection
