<?php
    $categories = ['Madd Rules', 'Idgham Billa Ghunnah', 'Idgham Bi Ghunnah', 'Others'];
    $selectedCategory = request('category');
    $hasFilters = filled(request('search')) || filled($selectedCategory);
?>

<div class="materials-page materials-rebuild">
    <header class="student-page-header">
        <div>
            <span class="student-page-eyebrow">LEARNING RESOURCES</span>
            <h2>Materials</h2>
            <p>Reference sheets, guides, audio and video materials for your Tajweed learning.</p>
        </div>
        <span class="stat-badge"><i class="fas fa-layer-group"></i> <?php echo e(number_format($materials->total())); ?> material<?php echo e($materials->total() != 1 ? 's' : ''); ?></span>
    </header>

    <section class="materials-summary" aria-label="Material categories">
        <div class="stat-card material-summary-card">
            <span class="stat-value"><?php echo e(($categoryCounts['all'] ?? 0)); ?></span><span class="stat-label">All materials</span>
        </div>
        <div class="stat-card material-summary-card">
            <span class="stat-value"><?php echo e(($categoryCounts['Madd Rules'] ?? 0)); ?></span><span class="stat-label">Madd Rules</span>
        </div>
        <div class="stat-card material-summary-card">
            <span class="stat-value"><?php echo e(($categoryCounts['Idgham Billa Ghunnah'] ?? 0)); ?></span><span class="stat-label">Idgham Billa Ghunnah</span>
        </div>
        <div class="stat-card material-summary-card">
            <span class="stat-value"><?php echo e(($categoryCounts['Idgham Bi Ghunnah'] ?? 0)); ?></span><span class="stat-label">Idgham Bi Ghunnah</span>
        </div>
        <div class="stat-card material-summary-card">
            <span class="stat-value"><?php echo e(($categoryCounts['Others'] ?? 0)); ?></span><span class="stat-label">Others</span>
        </div>
    </section>

    <section class="materials-panel">
        <form method="GET" action="<?php echo e(route('materials.index')); ?>" class="materials-toolbar" data-page-loader>
            <div class="materials-search">
                <i class="fas fa-search"></i>
                <input type="search" name="search" value="<?php echo e(request('search')); ?>" placeholder="Search title, description, or category...">
            </div>
            <select name="category" aria-label="Filter by category">
                <option value="">All categories</option>
                <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($category); ?>" <?php echo e($selectedCategory === $category ? 'selected' : ''); ?>><?php echo e($category); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
            <button type="submit" class="btn-primary">Filter</button>
            <?php if($hasFilters): ?>
                <a href="<?php echo e(route('materials.index')); ?>" class="btn-secondary">Reset</a>
            <?php endif; ?>
        </form>

        <?php if($materials->count() > 0): ?>
            <div class="materials-grid" id="materialsContainer">
                <?php $__currentLoopData = $materials; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $material): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php
                        $materialId = $material->material_id ?? $material->id;
                        $thumbnailUrl = null;
                        if ($material->thumbnail) {
                            $thumbnailUrl = str_starts_with($material->thumbnail, 'http')
                                ? $material->thumbnail
                                : asset('storage/' . $material->thumbnail);
                        }
                        $type = $material->type ?? ($material->video_link ? 'video' : 'document');
                        $itemCount = ($material->items && $material->items->count() > 0) ? $material->items->count() : 0;
                    ?>
                    <article class="material-card student-material-card">
                        <div class="material-thumbnail">
                            <?php if($thumbnailUrl): ?>
                                <img src="<?php echo e($thumbnailUrl); ?>" alt="<?php echo e($material->title); ?>">
                            <?php else: ?>
                                <div class="material-placeholder">
                                    <i class="fas <?php echo e($type === 'video' ? 'fa-video' : ($type === 'audio' ? 'fa-volume-up' : ($type === 'pdf' ? 'fa-file-pdf' : 'fa-file-lines'))); ?>"></i>
                                </div>
                            <?php endif; ?>
                            <?php if($material->category): ?>
                                <span class="material-category"><?php echo e($material->category); ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="material-content">
                            <h3><?php echo e($material->title); ?></h3>
                            <p><?php echo e(Str::limit($material->description ?? 'No description available', 145)); ?></p>
                            <div class="material-card-footer">
                                <span><i class="fas fa-layer-group"></i> <?php echo e($itemCount ? $itemCount . ' item' . ($itemCount != 1 ? 's' : '') : ucfirst($type)); ?></span>
                                <?php if($material->created_at): ?>
                                    <span><i class="fas fa-calendar"></i> <?php echo e($material->created_at->format('M d, Y')); ?></span>
                                <?php endif; ?>
                            </div>
                            <a href="<?php echo e(route('materials.show', $materialId)); ?>" class="btn-view-class material-open-btn">Open material <i class="fas fa-arrow-right"></i></a>
                        </div>
                    </article>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>

            <div class="materials-pagination"><?php echo e($materials->withQueryString()->links()); ?></div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-folder-open empty-state-icon"></i>
                <h3>No materials found</h3>
                <p><?php echo e($hasFilters ? 'Try changing your search or filters.' : 'Your teacher has not added materials yet.'); ?></p>
                <?php if($hasFilters): ?>
                    <a href="<?php echo e(route('materials.index')); ?>" class="btn-secondary">Clear filters</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
<?php /**PATH C:\Users\mohdf\OneDrive\Desktop\SawjatulTajweed\resources\views/materials/student-index.blade.php ENDPATH**/ ?>