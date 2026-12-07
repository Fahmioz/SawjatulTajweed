<div class="nav-bar" data-navbar>
    <button type="button" class="nav-bar-toggle" data-navbar-toggle aria-label="Toggle navigation">
        <i class="fas fa-bars"></i>
    </button>

    <div class="nav-bar-links" data-navbar-links>
        <a href="<?php echo e(route('home')); ?>" class="nav-item <?php echo e(request()->routeIs('home') ? 'active' : ''); ?>">
            <div class="nav-icon"><i class="fas fa-home"></i></div>
            <div class="nav-label">Dashboard</div>
        </a>
        <a href="<?php echo e(route('student.classes')); ?>" class="nav-item <?php echo e(request()->routeIs('student.classes') || request()->routeIs('classroom.*') ? 'active' : ''); ?>">
            <div class="nav-icon"><i class="fas fa-chalkboard"></i></div>
            <div class="nav-label">My Classes</div>
        </a>
        <a href="<?php echo e(route('student.progress')); ?>" class="nav-item <?php echo e(request()->routeIs('student.progress') ? 'active' : ''); ?>">
            <div class="nav-icon"><i class="fas fa-chart-line"></i></div>
            <div class="nav-label">Progress</div>
        </a>
        <a href="<?php echo e(route('materials.index')); ?>" class="nav-item <?php echo e(request()->routeIs('materials.*') ? 'active' : ''); ?>">
            <div class="nav-icon"><i class="fas fa-book-open"></i></div>
            <div class="nav-label">Materials</div>
        </a>
        <a href="<?php echo e(route('student.practice')); ?>" class="nav-item <?php echo e(request()->routeIs('student.practice') ? 'active' : ''); ?>">
            <div class="nav-icon"><i class="fas fa-microphone"></i></div>
            <div class="nav-label">Practice</div>
        </a>
        <a href="<?php echo e(route('student.memorization')); ?>" class="nav-item <?php echo e(request()->routeIs('student.memorization') ? 'active' : ''); ?>">
            <div class="nav-icon"><i class="fas fa-brain"></i></div>
            <div class="nav-label">Memorization</div>
        </a>
    </div>
</div>

<script>
(function () {
    const bar = document.querySelector('[data-navbar]');
    if (!bar) return;
    const toggle = bar.querySelector('[data-navbar-toggle]');
    const links = bar.querySelector('[data-navbar-links]');
    if (!toggle || !links) return;

    function close() {
        bar.classList.remove('open');
        const icon = toggle.querySelector('i');
        icon.classList.remove('fa-times');
        icon.classList.add('fa-bars');
    }

    toggle.addEventListener('click', function (e) {
        e.stopPropagation();
        const isOpen = bar.classList.toggle('open');
        const icon = toggle.querySelector('i');
        if (isOpen) {
            icon.classList.remove('fa-bars');
            icon.classList.add('fa-times');
        } else {
            icon.classList.remove('fa-times');
            icon.classList.add('fa-bars');
        }
    });

    links.querySelectorAll('.nav-item').forEach(function (item) {
        item.addEventListener('click', close);
    });

    document.addEventListener('click', function (e) {
        if (!bar.contains(e.target)) close();
    });
})();
</script>
<?php /**PATH C:\Users\mohdf\OneDrive\Desktop\SawjatulTajweed\resources\views/partials/student-nav.blade.php ENDPATH**/ ?>