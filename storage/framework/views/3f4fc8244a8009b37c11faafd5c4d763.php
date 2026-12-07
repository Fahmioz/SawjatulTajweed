<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title><?php echo $__env->yieldContent('title', 'Student'); ?> · SawtulTajweed</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Intentionally no legacy dashboard or page-level styles: this layout is a clean reconstruction. -->
    <link rel="stylesheet" href="<?php echo e(asset('css/student-portal.css')); ?>?v=6">
    <link rel="stylesheet" href="<?php echo e(asset('css/page-loader.css')); ?>?v=1">
    <script src="<?php echo e(asset('js/page-loader.js')); ?>?v=1" defer></script>
</head>
<body class="student-portal">
    <?php echo $__env->make('partials.page-loader', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <a class="sp-skip-link" href="#sp-main">Skip to content</a>
    <div class="sp-shell">
        <aside class="sp-sidebar" aria-label="Student navigation">
            <a href="<?php echo e(route('home')); ?>" class="sp-brand">
                <span class="sp-brand-mark"><i class="fas fa-book-quran"></i></span>
                <span><strong>Sawtul</strong>Tajweed</span>
            </a>

            <div class="sp-nav-section">Student workspace</div>
            <nav class="sp-nav">
                <a href="<?php echo e(route('home')); ?>" class="sp-nav-link <?php echo e(request()->routeIs('home', 'student.dashboard') ? 'is-active' : ''); ?>">
                    <i class="fas fa-house"></i><span>Dashboard</span>
                </a>
                <a href="<?php echo e(route('student.classes')); ?>" class="sp-nav-link <?php echo e(request()->routeIs('student.classes', 'classroom.*') ? 'is-active' : ''); ?>">
                    <i class="fas fa-chalkboard"></i><span>My Classes</span>
                </a>
                <a href="<?php echo e(route('student.progress')); ?>" class="sp-nav-link <?php echo e(request()->routeIs('student.progress') ? 'is-active' : ''); ?>">
                    <i class="fas fa-chart-line"></i><span>Progress</span>
                </a>
                <a href="<?php echo e(route('materials.index')); ?>" class="sp-nav-link <?php echo e(request()->routeIs('materials.*') ? 'is-active' : ''); ?>">
                    <i class="fas fa-book-open"></i><span>Materials</span>
                </a>
                <a href="<?php echo e(route('student.practice')); ?>" class="sp-nav-link <?php echo e(request()->routeIs('student.practice') ? 'is-active' : ''); ?>">
                    <i class="fas fa-microphone"></i><span>Practice</span>
                </a>
                <a href="<?php echo e(route('student.memorization')); ?>" class="sp-nav-link <?php echo e(request()->routeIs('student.memorization') ? 'is-active' : ''); ?>">
                    <i class="fas fa-brain"></i><span>Memorization</span>
                </a>
            </nav>

            <div class="sp-sidebar-quote">
                <span>“</span>
                <p>And those who strive for Us — We will surely guide them to Our ways.</p>
                <small>Al-‘Ankabut 29:69</small>
            </div>

            <form action="<?php echo e(route('logout')); ?>" method="POST" class="sp-logout" data-page-loader>
                <?php echo csrf_field(); ?>
                <button type="submit"><i class="fas fa-arrow-right-from-bracket"></i> Sign out</button>
            </form>
        </aside>

        <div class="sp-main">
            <header class="sp-topbar">
                <button type="button" class="sp-menu-toggle" aria-label="Open navigation" aria-expanded="false">
                    <i class="fas fa-bars"></i>
                </button>

                <div class="sp-heading">
                    <span class="sp-kicker">TAJWEED LEARNING STUDIO</span>
                    <h1><?php echo $__env->yieldContent('title', 'Student'); ?></h1>
                    <p><?php echo $__env->yieldContent('user-role', 'Personal learning space'); ?></p>
                </div>

                <div class="sp-user">
                    <div class="sp-avatar">
                        <?php if(Auth::user()->profile_picture_url): ?>
                            <img src="<?php echo e(Auth::user()->profile_picture_url); ?>" alt="Profile">
                        <?php else: ?>
                            <?php echo e(strtoupper(substr(Auth::user()->name ?? 'U', 0, 2))); ?>

                        <?php endif; ?>
                    </div>
                    <div><b><?php echo e(Auth::user()->name ?? 'Learner'); ?></b><small><?php echo e(Auth::user()->email ?? ''); ?></small></div>
                    <i class="fas fa-chevron-down"></i>
                </div>
            </header>

            <main id="sp-main" class="sp-content">
                <?php if(session('success')): ?>
                    <div class="sp-alert sp-alert-success"><i class="fas fa-check-circle"></i><div><?php echo e(session('success')); ?></div></div>
                <?php endif; ?>
                <?php if(session('error')): ?>
                    <div class="sp-alert sp-alert-error"><i class="fas fa-exclamation-circle"></i><div><?php echo e(session('error')); ?></div></div>
                <?php endif; ?>
                <?php if($errors->any()): ?>
                    <div class="sp-alert sp-alert-error"><i class="fas fa-exclamation-circle"></i><div><?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><div><?php echo e($error); ?></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div></div>
                <?php endif; ?>

                <?php echo $__env->yieldContent('content'); ?>
            </main>
        </div>
    </div>

    <div class="sp-backdrop" aria-hidden="true"></div>

    <script>
    (function () {
        var body = document.body;
        var toggle = document.querySelector('.sp-menu-toggle');
        var backdrop = document.querySelector('.sp-backdrop');
        function close() { body.classList.remove('sp-menu-open'); toggle?.setAttribute('aria-expanded', 'false'); toggle?.setAttribute('aria-label', 'Open navigation'); }
        toggle?.addEventListener('click', function () {
            var open = body.classList.toggle('sp-menu-open');
            toggle.setAttribute('aria-expanded', String(open));
            toggle.setAttribute('aria-label', open ? 'Close navigation' : 'Open navigation');
        });
        backdrop?.addEventListener('click', close);
        document.querySelectorAll('.sp-nav-link').forEach(function (link) { link.addEventListener('click', close); });
    })();
    </script>

    <?php echo $__env->yieldContent('extra-scripts'); ?>
</body>
</html>
<?php /**PATH C:\Users\mohdf\OneDrive\Desktop\SawjatulTajweed\resources\views/layouts/student.blade.php ENDPATH**/ ?>