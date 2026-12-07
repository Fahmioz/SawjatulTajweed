@php
    $categories = ['Madd Rules', 'Idgham Billa Ghunnah', 'Idgham Bi Ghunnah', 'Others'];
    $selectedCategory = request('category');
    $hasFilters = filled(request('search')) || filled($selectedCategory);
@endphp

<div class="materials-page materials-rebuild">
    <header class="student-page-header">
        <div>
            <span class="student-page-eyebrow">LEARNING RESOURCES</span>
            <h2>Materials</h2>
            <p>Reference sheets, guides, audio and video materials for your Tajweed learning.</p>
        </div>
        <span class="stat-badge"><i class="fas fa-layer-group"></i> {{ number_format($materials->total()) }} material{{ $materials->total() != 1 ? 's' : '' }}</span>
    </header>

    <section class="materials-summary" aria-label="Material categories">
        <div class="stat-card material-summary-card">
            <span class="stat-value">{{ ($categoryCounts['all'] ?? 0) }}</span><span class="stat-label">All materials</span>
        </div>
        <div class="stat-card material-summary-card">
            <span class="stat-value">{{ ($categoryCounts['Madd Rules'] ?? 0) }}</span><span class="stat-label">Madd Rules</span>
        </div>
        <div class="stat-card material-summary-card">
            <span class="stat-value">{{ ($categoryCounts['Idgham Billa Ghunnah'] ?? 0) }}</span><span class="stat-label">Idgham Billa Ghunnah</span>
        </div>
        <div class="stat-card material-summary-card">
            <span class="stat-value">{{ ($categoryCounts['Idgham Bi Ghunnah'] ?? 0) }}</span><span class="stat-label">Idgham Bi Ghunnah</span>
        </div>
        <div class="stat-card material-summary-card">
            <span class="stat-value">{{ ($categoryCounts['Others'] ?? 0) }}</span><span class="stat-label">Others</span>
        </div>
    </section>

    <section class="materials-panel">
        <form method="GET" action="{{ route('materials.index') }}" class="materials-toolbar" data-page-loader>
            <div class="materials-search">
                <i class="fas fa-search"></i>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Search title, description, or category...">
            </div>
            <select name="category" aria-label="Filter by category">
                <option value="">All categories</option>
                @foreach($categories as $category)
                    <option value="{{ $category }}" {{ $selectedCategory === $category ? 'selected' : '' }}>{{ $category }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn-primary">Filter</button>
            @if($hasFilters)
                <a href="{{ route('materials.index') }}" class="btn-secondary">Reset</a>
            @endif
        </form>

        @if($materials->count() > 0)
            <div class="materials-grid" id="materialsContainer">
                @foreach($materials as $material)
                    @php
                        $materialId = $material->material_id ?? $material->id;
                        $thumbnailUrl = null;
                        if ($material->thumbnail) {
                            $thumbnailUrl = str_starts_with($material->thumbnail, 'http')
                                ? $material->thumbnail
                                : asset('storage/' . $material->thumbnail);
                        }
                        $type = $material->type ?? ($material->video_link ? 'video' : 'document');
                        $itemCount = ($material->items && $material->items->count() > 0) ? $material->items->count() : 0;
                    @endphp
                    <article class="material-card student-material-card">
                        <div class="material-thumbnail">
                            @if($thumbnailUrl)
                                <img src="{{ $thumbnailUrl }}" alt="{{ $material->title }}">
                            @else
                                <div class="material-placeholder">
                                    <i class="fas {{ $type === 'video' ? 'fa-video' : ($type === 'audio' ? 'fa-volume-up' : ($type === 'pdf' ? 'fa-file-pdf' : 'fa-file-lines')) }}"></i>
                                </div>
                            @endif
                            @if($material->category)
                                <span class="material-category">{{ $material->category }}</span>
                            @endif
                        </div>
                        <div class="material-content">
                            <h3>{{ $material->title }}</h3>
                            <p>{{ Str::limit($material->description ?? 'No description available', 145) }}</p>
                            <div class="material-card-footer">
                                <span><i class="fas fa-layer-group"></i> {{ $itemCount ? $itemCount . ' item' . ($itemCount != 1 ? 's' : '') : ucfirst($type) }}</span>
                                @if($material->created_at)
                                    <span><i class="fas fa-calendar"></i> {{ $material->created_at->format('M d, Y') }}</span>
                                @endif
                            </div>
                            <a href="{{ route('materials.show', $materialId) }}" class="btn-view-class material-open-btn">Open material <i class="fas fa-arrow-right"></i></a>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="materials-pagination">{{ $materials->withQueryString()->links() }}</div>
        @else
            <div class="empty-state">
                <i class="fas fa-folder-open empty-state-icon"></i>
                <h3>No materials found</h3>
                <p>{{ $hasFilters ? 'Try changing your search or filters.' : 'Your teacher has not added materials yet.' }}</p>
                @if($hasFilters)
                    <a href="{{ route('materials.index') }}" class="btn-secondary">Clear filters</a>
                @endif
            </div>
        @endif
    </section>
</div>
