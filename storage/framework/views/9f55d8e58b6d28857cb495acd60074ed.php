

<?php $__env->startSection('title', 'Teacher Dashboard'); ?>
<?php $__env->startSection('user-role', 'Teacher · ' . $stats['total_classes'] . ' Classes'); ?>

<?php $__env->startSection('navigation'); ?>
    <?php echo $__env->make('partials.teacher-nav', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<?php
    $recentSubmissions = \App\Models\AssignmentSubmission::whereHas('assignment.classroom', function($q) {
        $q->where('teacher_id', Auth::id());
    })->where('status', 'pending_review')->with('student.user', 'assignment.material', 'assignment.classroom')->latest()->take(10)->get();
?>
<div class="teacher-dashboard">
    <section class="teacher-intro">
        <div><span class="dash-eyebrow">TEACHING OVERVIEW</span><h2>Good to see you,<br><em><?php echo e($teacher->name); ?></em>.</h2><p>Your classroom is a place for small, meaningful progress.</p></div>
        <div class="teacher-quick-links"><a href="<?php echo e(route('classroom.create')); ?>"><i class="fas fa-plus"></i> New class</a><a href="<?php echo e(route('materials.create')); ?>"><i class="fas fa-arrow-up-from-bracket"></i> Add material</a></div>
    </section>

    <div class="teacher-metrics">
        <div class="teacher-lead-metric"><span class="dash-eyebrow">YOUR REACH</span><strong><?php echo e($stats['total_students']); ?></strong><p>students learning with you</p><i class="fas fa-users"></i></div>
        <div><span class="metric-icon"><i class="fas fa-chalkboard"></i></span><b><?php echo e($stats['total_classes']); ?></b><small>Active classes</small></div>
        <div><span class="metric-icon"><i class="fas fa-list-check"></i></span><b><?php echo e($stats['total_assignments']); ?></b><small>Assignments set</small></div>
        <div><span class="metric-icon"><i class="fas fa-book"></i></span><b><?php echo e($stats['total_materials']); ?></b><small>Materials shared</small></div>
    </div>

    <section class="teacher-review-panel">
        <div class="panel-heading"><div><span class="dash-eyebrow">NEEDS YOUR ATTENTION</span><h3>Review queue</h3></div><a href="<?php echo e(route('students.list')); ?>">View students</a></div>
        <?php $__empty_1 = true; $__currentLoopData = $recentSubmissions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $submission): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <?php
                $assignment = $submission->assignment;
                $assignmentName = trim(($assignment->surah ?? '') . ' ' . ($assignment->start_verse ?? '') . ($assignment->end_verse ? '-' . $assignment->end_verse : ''));
                $assignmentName = $assignmentName ?: ($assignment->material->title ?? 'Assignment');
                $studentName = $submission->student?->name ?? $submission->student?->user?->name ?? 'Student';
            ?>
            <div class="review-row">
                <span class="review-avatar"><?php echo e(strtoupper(substr($studentName, 0, 2))); ?></span>
                <span class="review-person"><b><?php echo e($studentName); ?></b><small><?php echo e(Str::limit($assignmentName, 34)); ?> · <?php echo e($submission->created_at->diffForHumans()); ?></small></span>
                <a href="<?php echo e(route('teacher.submission.grade', $submission->id)); ?>" class="review-action">Review <i class="fas fa-arrow-right"></i></a>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <div class="dash-empty"><i class="fas fa-check-double"></i><p>Everything is caught up.</p><small>New submissions will appear here.</small></div>
        <?php endif; ?>
    </section>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.dashboard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\TajTrainer\resources\views/teachers/index.blade.php ENDPATH**/ ?>