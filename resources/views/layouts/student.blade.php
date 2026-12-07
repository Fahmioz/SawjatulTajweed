<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Student') · SawtulTajweed</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Intentionally no legacy dashboard or page-level styles: this layout is a clean reconstruction. -->
    <link rel="stylesheet" href="{{ asset('css/student-portal.css') }}?v=6">
    <link rel="stylesheet" href="{{ asset('css/page-loader.css') }}?v=1">
    <script src="{{ asset('js/page-loader.js') }}?v=1" defer></script>
</head>
<body class="student-portal">
    @include('partials.page-loader')
    <a class="sp-skip-link" href="#sp-main">Skip to content</a>
    <div class="sp-shell">
        <aside class="sp-sidebar" aria-label="Student navigation">
            <a href="{{ route('home') }}" class="sp-brand">
                <span class="sp-brand-mark"><i class="fas fa-book-quran"></i></span>
                <span><strong>Sawtul</strong>Tajweed</span>
            </a>

            <div class="sp-nav-section">Student workspace</div>
            <nav class="sp-nav">
                <a href="{{ route('home') }}" class="sp-nav-link {{ request()->routeIs('home', 'student.dashboard') ? 'is-active' : '' }}">
                    <i class="fas fa-house"></i><span>Dashboard</span>
                </a>
                <a href="{{ route('student.classes') }}" class="sp-nav-link {{ request()->routeIs('student.classes', 'classroom.*') ? 'is-active' : '' }}">
                    <i class="fas fa-chalkboard"></i><span>My Classes</span>
                </a>
                <a href="{{ route('student.progress') }}" class="sp-nav-link {{ request()->routeIs('student.progress') ? 'is-active' : '' }}">
                    <i class="fas fa-chart-line"></i><span>Progress</span>
                </a>
                <a href="{{ route('materials.index') }}" class="sp-nav-link {{ request()->routeIs('materials.*') ? 'is-active' : '' }}">
                    <i class="fas fa-book-open"></i><span>Materials</span>
                </a>
                <a href="{{ route('student.practice') }}" class="sp-nav-link {{ request()->routeIs('student.practice') ? 'is-active' : '' }}">
                    <i class="fas fa-microphone"></i><span>Practice</span>
                </a>
                <a href="{{ route('student.memorization') }}" class="sp-nav-link {{ request()->routeIs('student.memorization') ? 'is-active' : '' }}">
                    <i class="fas fa-brain"></i><span>Memorization</span>
                </a>
            </nav>

            <div class="sp-sidebar-quote">
                <span>“</span>
                <p>And those who strive for Us — We will surely guide them to Our ways.</p>
                <small>Al-‘Ankabut 29:69</small>
            </div>

            <form action="{{ route('logout') }}" method="POST" class="sp-logout" data-page-loader>
                @csrf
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
                    <h1>@yield('title', 'Student')</h1>
                    <p>@yield('user-role', 'Personal learning space')</p>
                </div>

                <div class="sp-user">
                    <div class="sp-avatar">
                        @if(Auth::user()->profile_picture_url)
                            <img src="{{ Auth::user()->profile_picture_url }}" alt="Profile">
                        @else
                            {{ strtoupper(substr(Auth::user()->name ?? 'U', 0, 2)) }}
                        @endif
                    </div>
                    <div><b>{{ Auth::user()->name ?? 'Learner' }}</b><small>{{ Auth::user()->email ?? '' }}</small></div>
                    <i class="fas fa-chevron-down"></i>
                </div>
            </header>

            <main id="sp-main" class="sp-content">
                @if (session('success'))
                    <div class="sp-alert sp-alert-success"><i class="fas fa-check-circle"></i><div>{{ session('success') }}</div></div>
                @endif
                @if (session('error'))
                    <div class="sp-alert sp-alert-error"><i class="fas fa-exclamation-circle"></i><div>{{ session('error') }}</div></div>
                @endif
                @if ($errors->any())
                    <div class="sp-alert sp-alert-error"><i class="fas fa-exclamation-circle"></i><div>@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div></div>
                @endif

                @yield('content')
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

    @yield('extra-scripts')
</body>
</html>
