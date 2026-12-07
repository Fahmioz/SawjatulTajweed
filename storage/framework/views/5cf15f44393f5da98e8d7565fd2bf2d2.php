<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $__env->yieldContent('title', 'TajTrainer Dashboard | Master Quranic Tajweed'); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Reem+Kufi+Fun:wght@400;500;600;700&family=Amiri:wght@400;700&family=El+Messiri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <style>
        :root {
            --primary-green: #0a5c36;
            --light-green: #2e8b57;
            --gold: #d4af37;
            --cream: #f5f5dc;
            --dark-green: #064e32;
            --white: #ffffff;
            --shadow: rgba(10, 92, 54, 0.15);
            --light-cream: #fafaf0;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Amiri', serif;
            color: #333;
            background-image: url("data:image/svg+xml,%3Csvg%20xmlns%3D%22http%3A//www.w3.org/2000/svg%22%20width%3D%22180%22%20height%3D%22180%22%20viewBox%3D%220%200%20180%20180%22%3E%0A%3Cg%20fill%3D%22none%22%20stroke%3D%22%237fd29a%22%20stroke-opacity%3D%220.12%22%20stroke-width%3D%221.6%22%3E%0A%3Crect%20x%3D%2250%22%20y%3D%2250%22%20width%3D%2280%22%20height%3D%2280%22%20transform%3D%22rotate%2845%2090%2090%29%22/%3E%0A%3Crect%20x%3D%2250%22%20y%3D%2250%22%20width%3D%2280%22%20height%3D%2280%22/%3E%0A%3Ccircle%20cx%3D%2290%22%20cy%3D%2290%22%20r%3D%2240%22/%3E%0A%3C/g%3E%0A%3Cg%20fill%3D%22%23d4af37%22%20fill-opacity%3D%220.05%22%3E%3Ccircle%20cx%3D%2290%22%20cy%3D%2290%22%20r%3D%225%22/%3E%3C/g%3E%0A%3Cg%20fill%3D%22none%22%20stroke%3D%22%23d4af37%22%20stroke-opacity%3D%220.08%22%20stroke-width%3D%221%22%3E%0A%3Cpath%20d%3D%22M90%200v180M0%2090h180%22/%3E%0A%3C/g%3E%0A%3C/svg%3E"), linear-gradient(160deg, #0b2417 0%, #123522 45%, #081b10 100%);
            background-size: 180px 180px, cover;
            background-repeat: repeat, no-repeat;
            background-position: center, center;
            background-attachment: fixed;
            background-color: #081b10;
            line-height: 1.7;
            overflow-x: hidden;
            min-height: 100vh;
            font-size: 16px;
        }
        
        h1, h2, h3, h4 {
            font-family: 'Reem Kufi Fun', sans-serif;
            color: var(--dark-green);
            font-weight: 600;
        }
        
        .logo-font {
            font-family: 'El Messiri', sans-serif;
            font-weight: 700;
        }
        
        .container {
            width: 100%;
            max-width: 1920px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        /* Header Styles */
        .dashboard-header {
            background: linear-gradient(to right, var(--primary-green), var(--light-green));
            color: var(--white);
            padding: 20px 0;
            box-shadow: 0 4px 12px var(--shadow);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 30px;
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 15px;
            text-decoration: none;
        }
        
        .logo-icon {
            font-size: 2.5rem;
            color: var(--gold);
        }
        
        .logo-text {
            font-size: 1.8rem;
            letter-spacing: 1px;
            color: var(--white);
        }
        
        .logo-text span {
            color: var(--gold);
        }
        
        .user-profile {
            display: flex;
            align-items: center;
            gap: 15px;
            position: relative;
            cursor: pointer;
            padding: 8px 15px;
            border-radius: 50px;
            transition: background 0.3s ease;
            background: rgba(255, 255, 255, 0.05);
        }
        
        .user-profile:hover {
            background: rgba(255, 255, 255, 0.15);
        }
        
        .user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--gold), var(--light-green));
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white);
            font-size: 1.5rem;
            font-weight: bold;
        }
        
        .user-info h3 {
            color: var(--white);
            font-size: 1.2rem;
            margin-bottom: 5px;
        }
        
        .user-info p {
            font-size: 1.05rem;
            opacity: 0.9;
        }
        
        /* Profile Dropdown */
        .profile-dropdown {
            position: absolute;
            top: 100%;
            right: 0;
            margin-top: 10px;
            background: #f5f5f5;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            min-width: 220px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: all 0.3s ease;
            z-index: 1000;
            overflow: hidden;
        }
        
        .user-profile.active .profile-dropdown {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }
        
        .dropdown-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 15px 20px;
            color: var(--dark-green);
            text-decoration: none;
            transition: background 0.2s ease;
            border: none;
            background: none;
            width: 100%;
            text-align: left;
            font-family: 'El Messiri', sans-serif;
            font-size: 1.15rem;
            cursor: pointer;
        }
        
        .dropdown-item:hover {
            background: rgba(10, 92, 54, 0.05);
        }
        
        .dropdown-item i {
            font-size: 1.2rem;
            color: var(--primary-green);
            width: 25px;
        }
        
        .dropdown-divider {
            height: 1px;
            background: rgba(10, 92, 54, 0.1);
            margin: 5px 0;
        }
        
        /* Innovative Navigation - Inside Header */
        .main-nav {
            flex: 1;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 10px;
            backdrop-filter: blur(10px);
        }
        
        .nav-container {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 5px;
            flex-wrap: wrap;
        }
        
        .nav-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            border-radius: 25px;
            transition: all 0.3s ease;
            position: relative;
            cursor: pointer;
            text-decoration: none;
            color: rgba(255, 255, 255, 0.8);
            font-family: 'El Messiri', sans-serif;
            font-weight: 600;
            font-size: 1.1rem;
        }
        
        .nav-item:hover {
            background: rgba(255, 255, 255, 0.15);
            color: var(--white);
        }
        
        .nav-item.active {
            background: rgba(212, 175, 55, 0.9);
            color: var(--dark-green);
        }
        
        .nav-icon {
            font-size: 1.2rem;
        }
        
        .nav-label {
            font-family: 'El Messiri', sans-serif;
            font-weight: 600;
        }
        
        /* Reactive Navigation Bar (rendered by the nav partials) */
        .nav-bar {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
        }

        .nav-bar-toggle {
            display: none;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.25);
            color: var(--white);
            width: 44px;
            height: 44px;
            border-radius: 12px;
            font-size: 1.25rem;
            cursor: pointer;
            align-items: center;
            justify-content: center;
            line-height: 1;
            padding: 0;
            transition: all 0.25s ease;
            flex-shrink: 0;
        }

        .nav-bar-toggle:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: scale(1.05);
        }

        .nav-bar-links {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 5px;
        }
        
        /* Dashboard Content */
        .dashboard-content {
            padding: 20px 0 60px;
        }
        
        /* Alert Messages */
        .alert {
            padding: 18px 25px;
            border-radius: 15px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 15px;
            font-size: 1.25rem;
            font-weight: 600;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
            border: 3px solid;
            animation: slideDown 0.3s ease-out;
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .alert i {
            font-size: 1.5rem;
        }
        
        .alert-success {
            background: linear-gradient(135deg, rgba(46, 204, 113, 0.95), rgba(39, 174, 96, 0.95));
            border-color: #27ae60;
            color: white;
        }
        
        .alert-error {
            background: linear-gradient(135deg, rgba(231, 76, 60, 0.95), rgba(192, 57, 43, 0.95));
            border-color: #c0392b;
            color: white;
        }
        
        /* Responsive Design - Reactive navigation bar lives in the nav partials */
        @media (max-width: 992px) {
            .header-container {
                flex-wrap: wrap;
                gap: 12px;
            }

            .main-nav {
                flex-basis: 100%;
            }

            /* Collapsible nav links (the toggle is part of the partial) */
            .nav-bar {
                flex-wrap: wrap;
                justify-content: center;
            }

            .nav-bar-toggle {
                display: inline-flex;
            }

            .nav-bar-links {
                flex-direction: column;
                align-items: stretch;
                gap: 6px;
                width: 100%;
                max-height: 0;
                overflow: hidden;
                opacity: 0;
                visibility: hidden;
                transition: max-height 0.35s ease, opacity 0.3s ease;
            }

            .nav-bar.open .nav-bar-links {
                max-height: 480px;
                opacity: 1;
                visibility: visible;
            }

            .nav-bar-links .nav-item {
                width: 100%;
                justify-content: center;
                padding: 12px 16px;
            }

            /* Compact user profile on mobile to save space */
            .user-info {
                display: none;
            }

            .user-profile {
                padding: 5px;
            }

            .user-avatar {
                width: 42px;
                height: 42px;
                font-size: 1.2rem;
            }
        }

        @media (max-width: 576px) {
            .logo-icon {
                font-size: 2rem;
            }

            .logo-text {
                font-size: 1.4rem;
            }
        }

        <?php echo $__env->yieldContent('extra-styles'); ?>
    </style>
    <link rel="stylesheet" href="<?php echo e(asset('css/redesign.css')); ?>?v=2">
</head>
<body class="workspace-body">
    <div class="workspace-shell">
        <aside class="workspace-sidebar">
            <a href="<?php echo e(route('home')); ?>" class="workspace-brand">
                <span class="workspace-brand-mark"><i class="fas fa-book-quran"></i></span>
                <span><b>Taj</b>Trainer</span>
            </a>
            <div class="workspace-label">Workspace</div>
            <nav class="workspace-nav">
                <?php if(Auth::user()->role_id == 3): ?>
                    <?php echo $__env->make('partials.teacher-nav', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                <?php else: ?>
                    <?php echo $__env->make('partials.student-nav', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                <?php endif; ?>
            </nav>
            <div class="workspace-quote">
                <span>“</span>
                <p>And those who strive for Us — We will surely guide them to Our ways.</p>
                <small>Al-‘Ankabut 29:69</small>
            </div>
            <form action="<?php echo e(route('logout')); ?>" method="POST" class="workspace-logout">
                <?php echo csrf_field(); ?>
                <button type="submit"><i class="fas fa-arrow-right-from-bracket"></i> Sign out</button>
            </form>
        </aside>
        <div class="workspace-main">
            <header class="workspace-topbar">
                <button type="button" class="workspace-menu-toggle" aria-label="Open navigation" aria-expanded="false">
                    <i class="fas fa-bars"></i>
                </button>
                <div>
                    <span class="workspace-kicker">TAJWEED LEARNING STUDIO</span>
                    <h1><?php echo $__env->yieldContent('title', 'Your learning space'); ?></h1>
                </div>
                <div class="workspace-user">
                    <div class="workspace-avatar">
                        <?php if(Auth::user()->profile_picture_url): ?>
                            <img src="<?php echo e(Auth::user()->profile_picture_url); ?>" alt="Profile">
                        <?php else: ?>
                            <?php echo e(strtoupper(substr(Auth::user()->name ?? 'U', 0, 2))); ?>

                        <?php endif; ?>
                    </div>
                    <div><b><?php echo e(Auth::user()->name ?? 'Learner'); ?></b><small><?php echo $__env->yieldContent('user-role', 'Student'); ?></small></div>
                    <i class="fas fa-chevron-down"></i>
                </div>
            </header>
            <main class="workspace-content">
                <div class="container">
                    <?php if(session('success')): ?>
                        <div class="alert alert-success"><i class="fas fa-check-circle"></i><?php echo e(session('success')); ?></div>
                    <?php endif; ?>
                    <?php if(session('error')): ?>
                        <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i><?php echo e(session('error')); ?></div>
                    <?php endif; ?>
                    <?php if($errors->any()): ?>
                        <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i><div><?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><div><?php echo e($error); ?></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div></div>
                    <?php endif; ?>
                    <?php echo $__env->yieldContent('content'); ?>
                </div>
            </main>
        </div>
    </div>
    <div class="workspace-nav-backdrop" aria-hidden="true"></div>
    <script>
        const workspaceMenuToggle = document.querySelector('.workspace-menu-toggle');
        const workspaceSidebar = document.querySelector('.workspace-sidebar');
        const workspaceNavBackdrop = document.querySelector('.workspace-nav-backdrop');

        const closeWorkspaceMenu = () => {
            document.body.classList.remove('workspace-menu-open');
            workspaceMenuToggle?.setAttribute('aria-expanded', 'false');
            workspaceMenuToggle?.setAttribute('aria-label', 'Open navigation');
        };

        workspaceMenuToggle?.addEventListener('click', () => {
            const isOpen = document.body.classList.toggle('workspace-menu-open');
            workspaceMenuToggle.setAttribute('aria-expanded', String(isOpen));
            workspaceMenuToggle.setAttribute('aria-label', isOpen ? 'Close navigation' : 'Open navigation');
        });

        workspaceNavBackdrop?.addEventListener('click', closeWorkspaceMenu);
        workspaceSidebar?.querySelectorAll('a').forEach((link) => {
            link.addEventListener('click', closeWorkspaceMenu);
        });
    </script>

    <?php echo $__env->yieldContent('extra-scripts'); ?>
</body>
</html>
<?php /**PATH C:\xampp\htdocs\TajTrainer\resources\views/layouts/dashboard.blade.php ENDPATH**/ ?>