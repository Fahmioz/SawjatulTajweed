<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') — SawtulTajweed</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600;700&family=Reem+Kufi+Fun:wght@400;500;600;700&family=El+Messiri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            /* Front-page palette */
            --ink: #060810;
            --ink-2: #0b1020;
            --paper: #f4f1e8;
            --gold: #e9b96e;
            --gold-soft: #f6d9a8;
            --mint: #58e3b0;
            --violet: #8b7cf6;
            --muted: #98a2bb;
            --line: rgba(255, 255, 255, .10);
            --danger: #ff8b8b;

            /* Legacy aliases so inline styles in child views stay themed */
            --primary-green: var(--gold);
            --light-green: var(--mint);
            --gold-legacy: #d4af37;
            --cream: var(--paper);
            --dark-green: var(--paper);
            --white: var(--paper);
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        html, body { min-height: 100%; }
        html { overflow-x: hidden; }

        body {
            background: var(--ink);
            color: var(--paper);
            font-family: 'Inter', sans-serif;
            -webkit-font-smoothing: antialiased;
            overflow-x: hidden;
        }
        a { text-decoration: none; color: inherit; }
        h1, h2, h3, h4 { font-family: 'Space Grotesk', sans-serif; font-weight: 600; }
        .arabic { font-family: 'Amiri', serif; }

        /* ---------- Ambient aurora + grid (matches landing) ---------- */
        .page-glow {
            position: fixed; inset: 0; pointer-events: none; z-index: 0;
            background:
                radial-gradient(900px 600px at 8% 8%, rgba(88, 227, 176, .12), transparent 60%),
                radial-gradient(820px 700px at 92% 28%, rgba(139, 124, 246, .12), transparent 60%),
                radial-gradient(760px 560px at 55% 100%, rgba(233, 185, 110, .10), transparent 65%);
        }
        .auth-grid {
            position: fixed; inset: 0; pointer-events: none; z-index: 0; opacity: .30;
            background-image:
                linear-gradient(var(--line) 1px, transparent 1px),
                linear-gradient(90deg, var(--line) 1px, transparent 1px);
            background-size: 76px 76px;
            mask-image: radial-gradient(ellipse at 60% 45%, #000 10%, transparent 78%);
        }
        .auth-shell {
            position: relative; z-index: 1;
            min-height: 100vh; display: flex; align-items: stretch;
        }

        /* ---------- Left branding panel ---------- */
        .auth-aside {
            position: relative; flex: 1 1 50%; min-height: 100vh;
            padding: 42px 56px; display: flex; flex-direction: column;
            justify-content: space-between; overflow: hidden;
            border-right: 1px solid var(--line);
        }
        .aside-ring {
            position: absolute; border: 1px solid rgba(233, 185, 110, .22);
            border-radius: 50%; pointer-events: none;
        }
        .aside-ring.one { width: 520px; height: 520px; right: -170px; top: 12%; }
        .aside-ring.two { width: 380px; height: 380px; right: -100px; top: 22%; border-style: dashed; border-color: rgba(255,255,255,.12); }
        .aside-orb {
            position: absolute; width: 300px; height: 300px; border-radius: 50%;
            background: rgba(88, 227, 176, .18); filter: blur(80px); top: 18%; left: 10%;
            pointer-events: none;
        }

        .brand { position: relative; display: inline-flex; align-items: center; gap: 11px; font-family: 'Space Grotesk', sans-serif; font-weight: 700; letter-spacing: -.05em; font-size: 1.15rem; color: var(--paper); }
        .brand-mark {
            width: 40px; height: 40px; display: grid; place-items: center; border-radius: 12px;
            background: linear-gradient(145deg, var(--gold), #c98d43); color: #171009;
            box-shadow: 0 0 28px rgba(233, 185, 110, .35); font-size: 1rem;
        }
        .brand small { color: var(--muted); font-weight: 500; letter-spacing: 0; }

        .aside-main { position: relative; max-width: 520px; }
        .eyebrow {
            display: inline-flex; align-items: center; gap: 10px; color: var(--gold);
            font-size: .68rem; font-weight: 700; letter-spacing: .22em; text-transform: uppercase;
        }
        .eyebrow::before { content: ''; width: 34px; height: 1px; background: var(--gold); }

        .aside-title {
            font-size: clamp(2.8rem, 5vw, 5rem); line-height: .98; letter-spacing: -.07em;
            margin: 26px 0 22px; font-weight: 700;
        }
        .aside-title .fill {
            background: linear-gradient(100deg, var(--gold-soft), var(--gold) 45%, var(--mint));
            -webkit-background-clip: text; background-clip: text; color: transparent;
        }
        .aside-lead { color: var(--muted); font-size: 1rem; line-height: 1.8; max-width: 440px; }

        .aside-aya {
            margin-top: 38px; padding: 22px 26px; border-radius: 20px; max-width: 440px;
            background: linear-gradient(145deg, rgba(24,31,52,.82), rgba(10,14,26,.86));
            border: 1px solid rgba(233, 185, 110, .26);
            box-shadow: 0 24px 60px rgba(0,0,0,.4), inset 0 1px 0 rgba(255,255,255,.06);
        }
        .aside-aya .aya { font-size: 1.9rem; color: var(--gold-soft); line-height: 1.9; text-shadow: 0 0 30px rgba(233,185,110,.28); }
        .aside-aya .caption { margin-top: 8px; font-size: .62rem; letter-spacing: .16em; color: var(--muted); text-transform: uppercase; }

        .wave { display: flex; align-items: flex-end; gap: 5px; height: 36px; margin-top: 22px; }
        .wave i {
            display: block; width: 3px; border-radius: 3px; background: linear-gradient(var(--gold), var(--mint));
            animation: wave 1.1s ease-in-out infinite alternate;
        }
        .wave i:nth-child(1) { height: 30%; animation-delay: 0s; }
        .wave i:nth-child(2) { height: 60%; animation-delay: .12s; }
        .wave i:nth-child(3) { height: 40%; animation-delay: .24s; }
        .wave i:nth-child(4) { height: 85%; animation-delay: .36s; }
        .wave i:nth-child(5) { height: 55%; animation-delay: .48s; }
        .wave i:nth-child(6) { height: 100%; animation-delay: .6s; }
        .wave i:nth-child(7) { height: 45%; animation-delay: .72s; }
        .wave i:nth-child(8) { height: 70%; animation-delay: .84s; }
        .wave i:nth-child(9) { height: 35%; animation-delay: .96s; }
        @keyframes wave { from { transform: scaleY(.35); } to { transform: scaleY(1); } }

        .aside-foot { position: relative; color: var(--muted); font-size: .72rem; letter-spacing: .04em; }

        /* ---------- Right form panel ---------- */
        .auth-main {
            flex: 1 1 50%; display: flex; align-items: center; justify-content: center;
            padding: 48px 24px;
        }
        .modal-container {
            width: 100%; max-width: 470px; padding: 44px;
            border-radius: 28px; position: relative;
            background: linear-gradient(145deg, rgba(24,31,52,.94), rgba(10,14,26,.96));
            border: 1px solid rgba(233, 185, 110, .26);
            box-shadow: 0 40px 90px rgba(0,0,0,.55), inset 0 1px 0 rgba(255,255,255,.07);
            backdrop-filter: blur(18px);
            animation: cardIn .7s cubic-bezier(.16,1,.3,1) both;
        }
        @keyframes cardIn {
            from { opacity: 0; transform: translateY(28px) scale(.97); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        .logo-section { text-align: center; margin-bottom: 26px; }
        .logo { display: inline-flex; align-items: center; gap: 12px; }
        .logo-icon {
            width: 44px; height: 44px; display: grid; place-items: center; border-radius: 13px;
            background: linear-gradient(145deg, var(--gold), #c98d43); color: #171009; font-size: 1.1rem;
            box-shadow: 0 0 26px rgba(233,185,110,.35);
        }
        .logo-text { font-family: 'Space Grotesk', sans-serif; font-size: 1.6rem; font-weight: 700; letter-spacing: -.05em; color: var(--paper); }
        .logo-text span { color: var(--gold); }

        /* Form head */
        .form-head { margin-bottom: 30px; }
        .form-title { font-size: 2.1rem; line-height: 1.08; letter-spacing: -.055em; margin: 16px 0 10px; color: var(--paper); }
        .form-title .grad {
            background: linear-gradient(100deg, var(--gold-soft), var(--gold) 55%, var(--mint));
            -webkit-background-clip: text; background-clip: text; color: transparent;
        }
        .form-sub { color: var(--muted); font-size: .9rem; line-height: 1.7; }

        /* Form fields */
        .form-group { margin-bottom: 18px; }
        .form-group label {
            display: block; margin-bottom: 9px; font-size: .76rem; font-weight: 600;
            color: var(--paper); letter-spacing: .07em; text-transform: uppercase;
        }
        .input-wrap { position: relative; }
        .input-icon {
            position: absolute; left: 16px; top: 50%; transform: translateY(-50%);
            color: var(--gold); font-size: .9rem; opacity: .85; pointer-events: none;
        }
        .form-group input, .form-group select {
            width: 100%; padding: 14px 16px 14px 44px;
            background: rgba(255,255,255,.04); color: var(--paper);
            border: 1px solid var(--line); border-radius: 12px;
            font-size: .95rem; font-family: 'Inter', sans-serif;
            transition: border-color .25s, box-shadow .25s, background .25s;
        }
        .form-group select { padding-left: 16px; }
        .form-group select option { background: var(--ink-2); color: var(--paper); }
        .form-group input::placeholder { color: rgba(152,162,187,.55); }
        .form-group input:focus, .form-group select:focus {
            border-color: rgba(233,185,110,.7); outline: none;
            box-shadow: 0 0 0 3px rgba(233,185,110,.12); background: rgba(255,255,255,.06);
        }
        .error-message { color: var(--danger); font-size: .8rem; margin-top: 7px; }

        .form-row {
            display: flex; align-items: center; justify-content: space-between;
            gap: 12px; margin: 4px 0 26px; flex-wrap: wrap;
        }
        .check { display: inline-flex; align-items: center; gap: 9px; cursor: pointer; color: var(--muted); font-size: .82rem; }
        .check input { width: 16px; height: 16px; accent-color: var(--gold); cursor: pointer; }
        .form-row a { color: var(--gold); font-size: .82rem; font-weight: 600; transition: color .25s; }
        .form-row a:hover { color: var(--gold-soft); }

        .submit-btn {
            width: 100%; padding: 15px 20px; display: inline-flex; align-items: center; justify-content: center; gap: 10px;
            background: linear-gradient(120deg, var(--gold), #f4cf95); color: #181206;
            border: none; border-radius: 12px; font-size: .9rem; font-weight: 800;
            font-family: 'Space Grotesk', sans-serif; cursor: pointer;
            box-shadow: 0 12px 30px rgba(233,185,110,.25);
            transition: transform .25s, box-shadow .25s;
        }
        .submit-btn:hover { transform: translateY(-3px); box-shadow: 0 18px 40px rgba(233,185,110,.42); }
        .submit-btn:active { transform: translateY(-1px); }

        .divider {
            display: flex; align-items: center; gap: 14px; margin: 26px 0 20px;
            color: var(--muted); font-size: .65rem; letter-spacing: .2em; text-transform: uppercase;
        }
        .divider::before, .divider::after { content: ''; flex: 1; height: 1px; background: var(--line); }

        .form-footer { text-align: center; color: var(--muted); font-size: .85rem; }
        .form-footer p { margin-bottom: 8px; }
        .form-footer a { color: var(--gold); font-weight: 700; transition: color .25s; }
        .form-footer a:hover { color: var(--gold-soft); }

        .back-link { text-align: center; margin-top: 24px; }
        .back-link a {
            color: var(--muted); font-size: .78rem; font-weight: 600;
            display: inline-flex; align-items: center; gap: 8px; transition: all .25s;
        }
        .back-link a:hover { color: var(--gold); transform: translateX(-4px); }

        .status-msg {
            background: rgba(88,227,176,.10); color: var(--mint); border: 1px solid rgba(88,227,176,.28);
            border-radius: 10px; padding: 12px 14px; margin-bottom: 18px; font-size: .85rem;
        }

        /* ---------- Responsive ---------- */
        @media (max-width: 900px) {
            .auth-aside { display: none; }
            .auth-main { flex-basis: 100%; }
            .modal-container { padding: 34px 24px; }
        }
        @media (max-width: 480px) {
            .auth-main { padding: 28px 16px; }
            .modal-container { padding: 28px 20px; border-radius: 22px; }
            .form-title { font-size: 1.7rem; }
        }
    </style>

    <link rel="stylesheet" href="{{ asset('css/page-loader.css') }}?v=1">
    <script src="{{ asset('js/page-loader.js') }}?v=1" defer></script>
</head>
<body>
    @include('partials.page-loader')

    <div class="auth-shell">
        <div class="page-glow" aria-hidden="true"></div>
        <div class="auth-grid" aria-hidden="true"></div>

        <aside class="auth-aside">
            <div class="aside-orb" aria-hidden="true"></div>
            <div class="aside-ring one" aria-hidden="true"></div>
            <div class="aside-ring two" aria-hidden="true"></div>

            <a href="{{ url('/') }}" class="brand">
                <span class="brand-mark"><i class="fas fa-book-quran"></i></span>
                <span>SawtulTajweed <small>— recite with intention</small></span>
            </a>

            <div class="aside-main">
                <span class="eyebrow">Quran Tajweed Academy</span>
                <h1 class="aside-title">Let your voice be <span class="fill">heard.</span></h1>
                <p class="aside-lead">Record your recitation, hear it back, and discover the beauty in every verse — guided by intelligent Tajweed feedback.</p>

                <div class="aside-aya">
                    <div class="aya arabic">وَالتَّجْوِيدُ حُسنُ الأَدَاءِ وَالبَيَانِ</div>
                    <div class="caption">Beauty of recitation begins with clarity</div>
                </div>

                <div class="wave" aria-hidden="true">
                    <i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i>
                </div>
            </div>

            <div class="aside-foot">Practice with intention · © {{ date('Y') }} SawtulTajweed</div>
        </aside>

        <main class="auth-main">
            <div class="modal-container">
                <div class="logo-section">
                    <a href="{{ url('/') }}" class="logo">
                        <span class="logo-icon"><i class="fas fa-book-quran"></i></span>
                        <span class="logo-text"><span>Sawtul</span>Tajweed</span>
                    </a>
                </div>

                @yield('modal-content')

                <div class="back-link">
                    <a href="{{ url('/') }}"><i class="fas fa-arrow-left"></i> Back to Home</a>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
