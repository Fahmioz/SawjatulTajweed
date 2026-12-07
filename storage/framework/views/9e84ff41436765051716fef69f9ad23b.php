<?php $__env->startSection('title', 'Student Dashboard'); ?>
<?php $__env->startSection('user-role', 'Student · Learning Portal'); ?>

<?php $__env->startSection('navigation'); ?>
    <?php echo $__env->make('partials.student-nav', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<div class="student-dashboard">
    <section class="student-intro">
        <div>
            <span class="dash-eyebrow">YOUR RECITATION SPACE</span>
            <h2>Assalamu'alaikum,<br><em><?php echo e($student->name); ?></em>.</h2>
            <p>Keep your practice close, consistent, and intentional.</p>
        </div>
        <a class="dash-primary-action" href="<?php echo e(route('student.practice')); ?>"><i class="fas fa-microphone"></i> Begin a practice</a>
    </section>

    <section class="student-focus">
        <div class="focus-copy">
            <span class="dash-eyebrow">TODAY'S FOCUS</span>
            <h3>One clear session<br>is enough for today.</h3>
            <p>Build your rhythm with a short recitation, then review what your voice is teaching you.</p>
            <a href="<?php echo e(route('student.memorization')); ?>">Open memorization <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="focus-number"><strong><?php echo e(number_format($averageScore, 0)); ?></strong><span>average<br>score</span></div>
    </section>

    <div class="student-metrics">
        <div><span class="metric-icon"><i class="fas fa-layer-group"></i></span><b><?php echo e($enrolledClassesCount); ?></b><small>Enrolled classes</small></div>
        <div><span class="metric-icon"><i class="fas fa-hourglass-half"></i></span><b><?php echo e($pendingAssignments); ?></b><small>To complete</small></div>
        <div><span class="metric-icon"><i class="fas fa-circle-check"></i></span><b><?php echo e($completedAssignments); ?></b><small>Completed</small></div>
    </div>

    <div class="student-columns">
        <section class="dash-panel">
            <div class="panel-heading"><div><span class="dash-eyebrow">YOUR LEARNING</span><h3>Classes in motion</h3></div><a href="<?php echo e(route('student.classes')); ?>">View all</a></div>
            <?php $__empty_1 = true; $__currentLoopData = $student->classrooms->sortByDesc('pivot.date_joined')->take(4); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $classroom): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <a href="<?php echo e(route('classroom.show', $classroom->id)); ?>" class="student-list-row">
                    <span class="row-symbol"><i class="fas fa-book-open"></i></span>
                    <span><b><?php echo e($classroom->class_name); ?></b><small><?php echo e($classroom->teacher->name); ?> · <?php echo e($classroom->assignments->count()); ?> assignments</small></span>
                    <i class="fas fa-arrow-up-right-from-square row-arrow"></i>
                </a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <div class="dash-empty"><i class="fas fa-compass"></i><p>Your first class is waiting.</p><a href="<?php echo e(route('student.classes')); ?>">Browse classes</a></div>
            <?php endif; ?>
        </section>

        <section class="dash-panel">
            <div class="panel-heading"><div><span class="dash-eyebrow">RECENT FEEDBACK</span><h3>Latest grades</h3></div><a href="<?php echo e(route('student.progress')); ?>">Progress</a></div>
            <?php $__empty_1 = true; $__currentLoopData = $student->scores->sortByDesc('created_at')->take(4); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $score): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <?php $scoreTone = $score->score >= 80 ? 'good' : ($score->score >= 60 ? 'mid' : 'low'); ?>
                <div class="student-list-row grade-row">
                    <span class="row-symbol <?php echo e($scoreTone); ?>"><i class="fas fa-star"></i></span>
                    <span><b><?php echo e(Str::limit($score->assignment->title ?? 'Assignment', 28)); ?></b><small><?php echo e($score->created_at->diffForHumans()); ?></small></span>
                    <strong class="grade-number <?php echo e($scoreTone); ?>"><?php echo e(number_format($score->score, 0)); ?>%</strong>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <div class="dash-empty"><i class="fas fa-seedling"></i><p>Your first result will appear here.</p></div>
            <?php endif; ?>
        </section>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.student', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\mohdf\OneDrive\Desktop\SawjatulTajweed\resources\views/students/index.blade.php ENDPATH**/ ?>