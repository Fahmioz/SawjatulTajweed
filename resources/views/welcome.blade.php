<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SawtulTajweed — Recite with intention</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --ink: #060810;
            --ink-2: #0b1020;
            --ink-3: #11101a;
            --paper: #f4f1e8;
            --gold: #e9b96e;
            --gold-soft: #f6d9a8;
            --mint: #58e3b0;
            --violet: #8b7cf6;
            --muted: #98a2bb;
            --line: rgba(255, 255, 255, .10);
        }

        * { box-sizing: border-box; }
        html { overflow-x: hidden; }
        body[data-landing] {
            margin: 0;
            background: var(--ink);
            color: var(--paper);
            font-family: 'Inter', sans-serif;
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
        }
        a { text-decoration: none; color: inherit; }
        h1, h2, h3, .display { font-family: 'Space Grotesk', sans-serif; margin: 0; }
        .arabic { font-family: 'Amiri', serif; }

        .page-glow {
            position: fixed; inset: 0; pointer-events: none; z-index: 0;
            background:
                radial-gradient(900px 600px at 12% 8%, rgba(88, 227, 176, .10), transparent 60%),
                radial-gradient(800px 700px at 88% 30%, rgba(139, 124, 246, .10), transparent 60%),
                radial-gradient(700px 500px at 50% 95%, rgba(233, 185, 110, .07), transparent 65%);
        }
        .content { position: relative; z-index: 1; }
        #smooth-wrapper { position: relative; z-index: 1; }
        #smooth-content { width: 100%; }

        /* ---------- NAV ---------- */
        .nav-wrap { position: fixed; top: 0; left: 0; right: 0; z-index: 50; padding: 18px 24px; }
        .nav-shell {
            max-width: 1240px; margin: auto; height: 68px; padding: 0 22px;
            display: flex; align-items: center; justify-content: space-between;
            border: 1px solid var(--line); border-radius: 20px;
            background: rgba(10, 14, 26, .55); backdrop-filter: blur(20px);
            transition: background .4s, border-color .4s, box-shadow .4s;
        }
        .nav-shell.is-scrolled { background: rgba(8, 11, 21, .88); box-shadow: 0 18px 50px rgba(0,0,0,.45); border-color: rgba(233,185,110,.22); }
        .brand { display: inline-flex; align-items: center; gap: 11px; font-family: 'Space Grotesk', sans-serif; font-weight: 700; letter-spacing: -.05em; font-size: 1.1rem; }
        .brand-mark {
            width: 36px; height: 36px; display: grid; place-items: center; border-radius: 12px;
            background: linear-gradient(145deg, var(--gold), #c98d43); color: #171009;
            box-shadow: 0 0 28px rgba(233,185,110,.35); font-size: .95rem;
        }
        .brand small { color: var(--muted); font-weight: 500; letter-spacing: 0; }
        .nav-links { display: flex; gap: 30px; font-size: .8rem; font-weight: 500; color: var(--muted); }
        .nav-links a { transition: color .25s; }
        .nav-links a:hover { color: var(--gold); }
        .nav-actions { display: flex; align-items: center; gap: 14px; }
        .nav-signin { font-size: .8rem; font-weight: 600; color: var(--paper); opacity: .85; }
        .btn-gold {
            display: inline-flex; align-items: center; gap: 9px; padding: 12px 20px; border-radius: 12px;
            background: linear-gradient(120deg, var(--gold), #f4cf95); color: #181206 !important;
            font-size: .8rem; font-weight: 800; box-shadow: 0 12px 30px rgba(233,185,110,.25);
            transition: transform .25s, box-shadow .25s;
        }
        .btn-gold:hover { transform: translateY(-3px); box-shadow: 0 18px 40px rgba(233,185,110,.4); }

        /* ---------- Magnetic button (GSAP overwrite demo) ---------- */
        .mag-zone {
            display: inline-flex; align-items: center; justify-content: center;
            padding: 60px; margin: -60px; cursor: pointer;
        }
        .btn-magnetic { will-change: transform; transition: none !important; }
        .btn-magnetic:hover { transform: none; box-shadow: 0 18px 40px rgba(233,185,110,.4); }
        .btn-label {
            display: inline-flex; align-items: center; gap: 9px;
            will-change: transform; pointer-events: none;
        }

        /* ---------- HERO ---------- */
        .hero { position: relative; min-height: 100vh; display: flex; align-items: center; overflow: hidden; padding: 130px 0 90px; background-color: var(--ink); }
        .hero-grid {
            position: absolute; inset: 0; opacity: .35;
            background-image: linear-gradient(var(--line) 1px, transparent 1px), linear-gradient(90deg, var(--line) 1px, transparent 1px);
            background-size: 76px 76px;
            mask-image: radial-gradient(ellipse at 60% 45%, #000 10%, transparent 72%);
        }
        .hero-inner { position: relative; max-width: 1240px; margin: auto; width: 100%; display: grid; grid-template-columns: 1.05fr .95fr; gap: 40px; align-items: center; }
        .eyebrow { display: inline-flex; align-items: center; gap: 10px; color: var(--gold); font-size: .68rem; font-weight: 700; letter-spacing: .22em; text-transform: uppercase; }
        .eyebrow::before { content: ''; width: 34px; height: 1px; background: var(--gold); }
        .hero h1 { font-size: clamp(3.4rem, 7.4vw, 7rem); line-height: .94; letter-spacing: -.075em; margin: 26px 0 24px; font-weight: 700; }
        .hero h1 .fill {
            background: linear-gradient(100deg, var(--gold-soft), var(--gold) 45%, var(--mint));
            -webkit-background-clip: text; background-clip: text; color: transparent;
        }
        .hero h1 .outline { color: transparent; -webkit-text-stroke: 1px rgba(244,241,232,.55); }
        .word-mask { display: inline-block; overflow: hidden; vertical-align: bottom; padding-bottom: .08em; }
        .word { display: inline-block; }
        .hero h1 .word-mask:nth-child(3) .word {
            background: linear-gradient(100deg, var(--gold-soft), var(--gold) 55%, var(--mint));
            -webkit-background-clip: text; background-clip: text; color: transparent;
        }
        .hero-lead { max-width: 520px; color: var(--muted); font-size: 1rem; line-height: 1.8; }
        .hero-actions { display: flex; flex-wrap: wrap; gap: 14px; margin-top: 34px; }
        .btn-ghost {
            display: inline-flex; align-items: center; gap: 10px; padding: 13px 20px; border-radius: 12px;
            border: 1px solid var(--line); color: var(--paper); font-size: .8rem; font-weight: 700;
            background: rgba(255,255,255,.03); transition: border-color .25s, background .25s, transform .25s;
        }
        .btn-ghost:hover { border-color: var(--gold); background: rgba(233,185,110,.08); transform: translateY(-3px); }

        .scroll-cue { position: absolute; left: 24px; bottom: 30px; display: flex; align-items: center; gap: 12px; color: var(--muted); font-size: .65rem; letter-spacing: .2em; text-transform: uppercase; }
        .scroll-cue i { position: relative; width: 1px; height: 46px; background: var(--line); overflow: hidden; }
        .scroll-cue i::after { content: ''; position: absolute; inset: 0; background: var(--gold); animation: cue 2s infinite ease-in-out; }
        @keyframes cue { 0% { transform: translateY(-100%);} 60%,100% { transform: translateY(100%);} }

        /* ---------- PEBBLE DROP ---------- */
        .pebble-stage { position: absolute; left: 50%; bottom: 0; width: 1px; height: 1px; z-index: 4; pointer-events: none; }
        .pebble {
            position: absolute; left: -11px; top: -11px; width: 22px; height: 22px; border-radius: 50%;
            background: radial-gradient(circle at 35% 30%, #fff4d9, var(--gold) 45%, #9c6229);
            box-shadow: 0 0 26px rgba(233,185,110,.75), 0 8px 18px rgba(0,0,0,.5); opacity: 0;
        }
        .pebble-ring {
            position: absolute; left: -70px; top: -70px; width: 140px; height: 140px; border-radius: 50%;
            border: 1px solid rgba(233,185,110,.55); opacity: 0;
        }
        .pebble-ring.two { left: -100px; top: -100px; width: 200px; height: 200px; border-color: rgba(88,227,176,.35); }

        /* ---------- HERO VISUAL ---------- */
        .hero-visual { position: relative; min-height: 540px; display: grid; place-items: center; perspective: 1200px; }
        .aurora-field { position: absolute; inset: -10%; pointer-events: none; }
        .aurora { position: absolute; border-radius: 50%; filter: blur(70px); opacity: .55; }
        .aurora-one { width: 340px; height: 340px; top: 5%; left: 8%; background: rgba(88,227,176,.35); }
        .aurora-two { width: 380px; height: 380px; bottom: 2%; right: 2%; background: rgba(139,124,246,.32); }
        .orbit-ring { position: absolute; border: 1px solid rgba(233,185,110,.25); border-radius: 50%; }
        .orbit-ring.one { width: 430px; height: 430px; }
        .orbit-ring.two { width: 320px; height: 320px; border-style: dashed; border-color: rgba(255,255,255,.18); }
        .orbit-dot { position: absolute; width: 430px; height: 430px; }
        .orbit-dot::after { content: ''; position: absolute; top: -5px; left: 50%; width: 10px; height: 10px; border-radius: 50%; background: var(--gold); box-shadow: 0 0 20px var(--gold); }
        .center-card {
            position: relative; width: 330px; padding: 34px 28px; border-radius: 28px; text-align: center;
            background: linear-gradient(145deg, rgba(24,31,52,.92), rgba(10,14,26,.92));
            border: 1px solid rgba(233,185,110,.28); box-shadow: 0 40px 90px rgba(0,0,0,.55), inset 0 1px 0 rgba(255,255,255,.08);
        }
        .center-card .aya { font-size: 2.5rem; color: var(--gold-soft); line-height: 1.9; text-shadow: 0 0 35px rgba(233,185,110,.3); }
        .center-card .caption { margin-top: 14px; font-size: .68rem; letter-spacing: .16em; color: var(--muted); text-transform: uppercase; }
        .float-card {
            position: absolute; padding: 18px 20px; border-radius: 18px; min-width: 180px;
            background: rgba(12,17,31,.85); border: 1px solid var(--line); backdrop-filter: blur(14px);
            box-shadow: 0 24px 60px rgba(0,0,0,.5);
        }
        .float-card.top { top: 8%; right: 0; transform: rotate(5deg); }
        .float-card.bottom { bottom: 8%; left: 0; transform: rotate(-5deg); }
        .float-label { font-size: .6rem; letter-spacing: .18em; color: var(--mint); text-transform: uppercase; }
        .float-value { font-family: 'Space Grotesk', sans-serif; font-size: 2.1rem; font-weight: 700; margin-top: 6px; letter-spacing: -.06em; }
        .float-value small { font-size: .8rem; color: var(--muted); letter-spacing: 0; }
        .wave { display: flex; align-items: flex-end; gap: 4px; height: 34px; margin-top: 12px; }
        .wave-bar { width: 4px; height: 100%; border-radius: 4px; background: linear-gradient(var(--gold), var(--mint)); transform-origin: bottom; }

        /* ---------- MARQUEE ---------- */
        .marquee { border-top: none; border-bottom: none; background-color: var(--ink); background-image: none; overflow: hidden; padding: 20px 0; }
        .marquee-track { display: flex; gap: 46px; width: max-content; animation: marquee 28s linear infinite; }
        .marquee span { font-family: 'Amiri', serif; font-size: 1.2rem; color: rgba(244,241,232,.55); white-space: nowrap; }
        .marquee span b { color: var(--gold); font-family: 'Inter', sans-serif; font-size: .7rem; letter-spacing: .2em; margin: 0 18px; }
        @keyframes marquee { to { transform: translateX(-50%); } }

        /* ---------- STATEMENT ---------- */
        .section { position: relative; width: 100%; max-width: none; margin: 0; padding: 130px 0; background-color: var(--ink); }
        .section-inner { width: 100%; max-width: 1240px; margin: 0 auto; padding-inline: 24px; }
        .section-tag { color: var(--mint); font-size: .68rem; font-weight: 700; letter-spacing: .22em; text-transform: uppercase; }
        .statement { font-family: 'Space Grotesk', sans-serif; font-size: clamp(2rem, 5vw, 4.6rem); line-height: 1.12; letter-spacing: -.055em; font-weight: 600; }
        .statement-cursor-tilt { transform-style: preserve-3d; will-change: transform; }
        .statement .accent-word { color: rgba(244,241,232,.35); }
        .statement-note { max-width: 560px; margin-top: 36px; color: var(--muted); line-height: 1.85; font-size: .95rem; letter-spacing: normal; font-weight: 400; }

        /* ---------- MOTION PATH WAYPOINTS ---------- */
        .motion-path-waypoint {
            position: absolute; inset: 0; z-index: 0; overflow: hidden; pointer-events: none;
        }
        .motion-path-waypoint__dot {
            position: absolute; left: 0; top: 0; width: 10px; height: 10px; margin: -5px;
            border-radius: 50%; background: var(--gold); box-shadow: 0 0 18px rgba(233,185,110,.45);
            opacity: .42; will-change: transform;
        }

        /* ---------- FEATURES ---------- */
        #features { background-color: var(--ink); }
        #features ~ *, footer { background-color: var(--ink); }
        .feature-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 18px; margin-top: 60px; }
        .tilt-card {
            position: relative; padding: 36px 30px 34px; min-height: 290px; border-radius: 24px; overflow: hidden;
            background: linear-gradient(160deg, rgba(20,27,46,.9), rgba(9,13,24,.9));
            border: 1px solid var(--line); transform-style: preserve-3d;
        }
        .tilt-card::before {
            content: ''; position: absolute; inset: -1px; opacity: 0; transition: opacity .35s;
            background: radial-gradient(500px circle at var(--mx,50%) var(--my,0%), rgba(233,185,110,.16), transparent 60%);
        }
        .tilt-card:hover::before { opacity: 1; }
        .tilt-card .icon {
            width: 56px; height: 56px; display: grid; place-items: center; border-radius: 16px; font-size: 1.3rem;
            color: var(--gold); background: rgba(233,185,110,.1); border: 1px solid rgba(233,185,110,.25);
        }
        .tilt-card h3 { font-size: 1.35rem; margin: 48px 0 12px; letter-spacing: -.04em; }
        .tilt-card p { color: var(--muted); font-size: .85rem; line-height: 1.7; margin: 0; }
        .tilt-card .num { position: absolute; top: 24px; right: 28px; font-family: 'Space Grotesk'; font-size: 3.2rem; font-weight: 700; color: rgba(255,255,255,.05); }

        /* ---------- STEPS (CARD DEALER DECK) ---------- */
        .steps-section { position: relative; height: 100vh; overflow: hidden; background-color: var(--ink); background-image: none; border-top: none; border-bottom: none; }
        .steps-head { position: absolute; top: 52px; left: 24px; right: 24px; z-index: 3; max-width: 1240px; margin: auto; text-align: center; }
        .steps-head.section-inner { width: auto; left: 0; right: 0; }
        .steps-head .section-tag { display: inline-block; margin-bottom: 12px; }
        .steps-head h2 { font-size: clamp(1.8rem, 3vw, 2.8rem); letter-spacing: -.05em; }
        .steps-track { position: absolute; inset: 0; width: 100%; height: 100%; display: block; }
        .step-panel {
            position: absolute; left: 50%; top: 50%; width: min(560px, 92vw); padding: 30px; border-radius: 26px; will-change: transform, opacity;
            background: linear-gradient(150deg, rgba(22,30,52,.96), rgba(9,13,24,.96)); border: 1px solid var(--line);
            box-shadow: 0 34px 90px rgba(0,0,0,.55), inset 0 1px 0 rgba(255,255,255,.08); z-index: var(--stack-index, 1);
        }
        .step-panel-top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; }
        .step-number { font-family: 'Space Grotesk'; font-size: 2.3rem; font-weight: 700; line-height: .8; color: var(--gold); letter-spacing: -.06em; }
        .step-title { font-size: clamp(1.5rem, 4vw, 2rem); letter-spacing: -.05em; line-height: 1.08; }
        .step-copy { color: var(--muted); line-height: 1.65; margin-top: 14px; font-size: .92rem; }
        .step-tag { display: inline-block; padding: 8px 14px; border-radius: 999px; border: 1px solid rgba(88,227,176,.3); color: var(--mint); font-size: .64rem; letter-spacing: .16em; text-transform: uppercase; }
        .step-visual { position: relative; height: 170px; border-radius: 20px; margin-top: 22px; border: 1px solid var(--line); background: linear-gradient(150deg, rgba(22,30,52,.9), rgba(8,12,22,.9)); display: grid; place-items: center; overflow: hidden; }
        .step-visual .arabic { font-size: clamp(1.8rem, 5vw, 3.2rem); color: var(--gold-soft); text-shadow: 0 0 50px rgba(233,185,110,.25); }
        .step-visual .ring { position: absolute; width: 240px; height: 240px; border-radius: 50%; border: 1px dashed rgba(255,255,255,.14); }

        /* ---------- STATS ---------- */
        .stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 18px; }
        .stat { padding: 34px 20px; text-align: center; border-radius: 22px; border: 1px solid var(--line); background: rgba(255,255,255,.02); }
        .stat .value { font-family: 'Space Grotesk'; font-size: clamp(2.6rem, 5vw, 4.2rem); font-weight: 700; letter-spacing: -.07em; background: linear-gradient(var(--gold-soft), var(--gold)); -webkit-background-clip: text; background-clip: text; color: transparent; }
        .stat .label { color: var(--muted); font-size: .75rem; margin-top: 8px; }

        /* ---------- QUOTE ---------- */
        .quote-section { position: relative; width: 100%; padding: 150px 0; text-align: center; overflow: hidden; border-top: none; background-color: var(--ink); }
        .quote-section::before { content: none; background: none; }
        .quote-arabic { position: relative; font-size: clamp(2.4rem, 7vw, 6rem); line-height: 1.7; color: var(--paper); }
        .quote-caption { position: relative; margin-top: 26px; color: var(--muted); font-size: .8rem; letter-spacing: .18em; text-transform: uppercase; }

        /* ---------- CTA ---------- */
        .cta {
            position: relative; width: 100%; overflow: hidden; padding: 80px 0; margin-bottom: 120px; text-align: center;
            background-color: var(--ink); border-top: none; border-bottom: none;
        }
        .cta > .section-inner { position: relative; z-index: 1; }
        .cta h2 { font-size: clamp(2.2rem, 5vw, 4.4rem); letter-spacing: -.06em; line-height: 1.05; }
        .cta p { color: var(--muted); max-width: 520px; margin: 22px auto 32px; line-height: 1.8; }
        .pulse-ring { position: absolute; width: 420px; height: 420px; border-radius: 50%; border: 1px solid rgba(233,185,110,.18); top: 50%; left: 50%; transform: translate(-50%,-50%); animation: pulse 4s infinite ease-out; }
        @keyframes pulse { 0% { transform: translate(-50%,-50%) scale(.6); opacity: .8;} 100% { transform: translate(-50%,-50%) scale(1.5); opacity: 0;} }

        footer { border-top: none; padding: 36px 24px; color: var(--muted); font-size: .78rem; }
        footer > div { max-width: 1240px; margin: auto; display: flex; justify-content: space-between; gap: 20px; align-items: center; }
        footer b { color: var(--paper); font-family: 'Space Grotesk'; }

        @media (max-width: 860px) {
            /* Tablet + mobile: single-column hero, stacked panels, tighter type */
            .nav-wrap { padding: 12px 14px; }
            .nav-shell { height: 60px; padding: 0 14px; border-radius: 16px; }
            .brand { font-size: .98rem; }
            .brand-mark { width: 32px; height: 32px; border-radius: 10px; }
            .brand small { display: none; }
            .nav-actions { gap: 10px; }
            .nav-links { display: none; }
            .btn-gold { padding: 11px 16px; }

            .hero-inner { grid-template-columns: 1fr; gap: 26px; }
            .hero { padding-top: 110px; padding-bottom: 70px; min-height: auto; }
            .hero-visual { min-height: 420px; }
            .hero-lead { font-size: .95rem; }
            .hero-actions { margin-top: 26px; }
            .orbit-ring.one, .orbit-dot { width: 330px; height: 330px; }
            .orbit-ring.two { width: 250px; height: 250px; }
            .center-card { width: 280px; }
            .float-card { min-width: 150px; padding: 14px 15px; }
            .float-value { font-size: 1.7rem; }
            .float-card.top { top: 4%; right: -6px; } .float-card.bottom { bottom: 4%; left: -6px; }

            .section { padding-top: 80px; padding-bottom: 80px; }
            .marquee { padding: 16px 0; }
            .marquee span { font-size: 1.05rem; }

            .feature-grid, .stats { grid-template-columns: 1fr 1fr; gap: 12px; }
            .tilt-card { min-height: 240px; padding: 30px 24px 28px; border-radius: 20px; }
            .tilt-card h3 { margin-top: 30px; font-size: 1.2rem; }
            .tilt-card p { font-size: .82rem; }
            .tilt-card .num { top: 20px; right: 22px; font-size: 2.4rem; }

            .steps-section { height: 100vh; overflow: hidden; }
            .steps-head { top: 34px; left: 18px; right: 18px; }
            .steps-head h2 { font-size: clamp(1.4rem, 5vw, 2rem); }
            .step-panel { width: min(460px, 92vw); padding: 24px; border-radius: 22px; }
            .step-panel-top { margin-bottom: 14px; }
            .step-number { font-size: 2rem; }
            .step-title { font-size: 1.4rem; }
            .step-copy { font-size: .86rem; line-height: 1.55; }
            .step-tag { font-size: .6rem; padding: 7px 12px; }
            .step-visual { height: 150px; margin-top: 18px; border-radius: 18px; }
            .step-visual .ring { width: 200px; height: 200px; }

            .stats { grid-template-columns: 1fr 1fr; }
            .stat { padding: 28px 14px; border-radius: 18px; }
            .quote-section { padding: 90px 0; }
            .cta { padding: 50px 0; margin-bottom: 80px; }
            .cta > .section-inner { padding-inline: 26px; }
            footer > div { flex-direction: column; align-items: flex-start; gap: 10px; }
        }
        @media (max-width: 560px) {
            /* Small mobile */
            .nav-signin { display: none; }
            .feature-grid, .stats { grid-template-columns: 1fr; }
            .hero h1 { font-size: clamp(2.6rem, 11vw, 3.1rem); }
            .scroll-cue { display: none; }

            .hero-visual { min-height: 380px; }
            .orbit-ring.one, .orbit-dot { width: 300px; height: 300px; }
            .orbit-ring.two { width: 230px; height: 230px; }
            .center-card { width: 250px; padding: 26px 20px; border-radius: 22px; }
            .center-card .aya { font-size: 2rem; }
            .float-card.top { right: 0; } .float-card.bottom { left: 0; }

            .hero-actions > * { width: 100%; justify-content: center; }
            .btn-ghost { padding: 13px 18px; }

            .steps-head { left: 16px; right: 16px; }
            .step-panel { width: 92vw; padding: 20px; }
            .step-copy { font-size: .84rem; }
            .step-visual { height: 125px; }
        }
    </style>
    <link rel="stylesheet" href="{{ asset('css/page-loader.css') }}?v=1">
    <script src="{{ asset('js/page-loader.js') }}?v=1" defer></script>
</head>
<body data-landing>
    @include('partials.page-loader')
    <div class="page-glow"></div>

    <div class="nav-wrap">
        <nav class="nav-shell">
            <a class="brand" href="{{ url('/') }}">
                <span class="brand-mark"><i class="fas fa-book-quran"></i></span>
                SawtulTajweed <small>recite with intention</small>
            </a>
            <div class="nav-links">
                <a href="#method">The method</a>
                <a href="#features">Features</a>
                <a href="#journey">Your journey</a>
            </div>
            <div class="nav-actions">
                <a class="nav-signin" href="{{ route('login') }}">Sign in</a>
                <a class="btn-gold" href="{{ route('register') }}">Start learning <i class="fas fa-arrow-up-right-from-square"></i></a>
            </div>
        </nav>
    </div>

    <div id="smooth-wrapper">
        <div id="smooth-content">
            <div class="content">
        <main>
            <section class="hero">
                <div class="hero-grid"></div>
                <div class="hero-inner section-inner">
                    <div class="hero-copy-wrap">
                        <span class="eyebrow">A quieter way to improve</span>
                        <h1 data-split>Make every letter count.</h1>
                        <p class="hero-lead">Listen closely. Recite freely. See exactly what your voice did — and what to do next. SawtulTajweed turns Tajweed practice into feedback you can actually use.</p>
                        <div class="hero-actions">
                            <a class="btn-gold" href="{{ route('register') }}">Begin your practice <i class="fas fa-arrow-right"></i></a>
                            <a class="btn-ghost" href="#method">See the method <i class="fas fa-arrow-down"></i></a>
                        </div>
                    </div>

                    <div class="hero-visual" aria-hidden="true">
                        <div class="aurora-field">
                            <div class="aurora aurora-one"></div>
                            <div class="aurora aurora-two"></div>
                        </div>
                        <div class="orbit-ring one"></div>
                        <div class="orbit-ring two"></div>
                        <div class="orbit-dot"></div>
                        <div class="center-card">
                            <div class="aya arabic">وَرَتِّلِ الْقُرْآنَ تَرْتِيلًا</div>
                            <div class="caption">Recite with measured calm</div>
                        </div>
                        <div class="float-card top">
                            <div class="float-label">Recognition</div>
                            <div class="float-value">94<small>%</small></div>
                            <div class="wave">
                                <span class="wave-bar"></span><span class="wave-bar"></span><span class="wave-bar"></span><span class="wave-bar"></span><span class="wave-bar"></span><span class="wave-bar"></span><span class="wave-bar"></span><span class="wave-bar"></span>
                            </div>
                        </div>
                        <div class="float-card bottom">
                            <div class="float-label">This week</div>
                            <div class="float-value">12<small> min</small></div>
                            <div style="color:var(--muted);font-size:.7rem;margin-top:6px">of focused recitation</div>
                        </div>
                    </div>
                </div>
                <div class="scroll-cue"><i></i> Scroll to explore</div>
                <div class="pebble-stage" aria-hidden="true">
                    <div class="pebble-ring one"></div>
                    <div class="pebble-ring two"></div>
                    <div class="pebble"></div>
                </div>
            </section>

            <div class="marquee" aria-hidden="true">
                <div class="marquee-track">
                    <span>أَتْبَعُوا مَا أُنزِلَ إِلَيْكُم</span><b>✦</b><span>وَرَتِّلِ الْقُرْآنَ تَرْتِيلًا</span><b>✦</b><span>فَاقْرَءُوا مَا تَيَسَّرَ مِنَ الْقُرْآنِ</span><b>✦</b><span>إِنَّ الَّذِينَ يَتْلُونَ كِتَابَ اللَّهِ</span><b>✦</b>
                    <span>أَتْبَعُوا مَا أُنزِلَ إِلَيْكُم</span><b>✦</b><span>وَرَتِّلِ الْقُرْآنَ تَرْتِيلًا</span><b>✦</b><span>فَاقْرَءُوا مَا تَيَسَّرَ مِنَ الْقُرْآنِ</span><b>✦</b><span>إِنَّ الَّذِينَ يَتْلُونَ كِتَابَ اللَّهِ</span><b>✦</b>
                </div>
            </div>

            <section class="section statement" id="method">
                <div class="section-inner statement-cursor-tilt">
                    <div class="section-tag" data-reveal>1 — The difference</div>
                    <p data-reveal style="margin:26px 0 0">
                        Most tools tell you a number. <span class="accent-word">SawtulTajweed listens</span> to the words you actually said, shows the <span class="accent-word">exact letter</span> that slipped, and helps you <span class="accent-word">fix it</span>.
                    </p>
                    <p class="statement-note" data-reveal>No vague scores. No guesswork. Just a clear, honest picture of your recitation — built around your voice, not a generic rubric.</p>
                </div>
            </section>

            <section class="section" id="features" style="padding-top:20px">
                <div class="section-inner">
                    <div class="section-tag" data-reveal>2 — Built for real practice</div>
                    <h2 data-reveal style="font-size:clamp(2rem,4vw,3.6rem);letter-spacing:-.06em;margin-top:18px">Everything you need. Nothing you don't.</h2>
                    <div class="feature-grid">
                        <article class="tilt-card">
                            <span class="num">1</span>
                            <div class="icon"><i class="fas fa-microphone-lines"></i></div>
                            <h3>Your voice, understood</h3>
                            <p>Record naturally. Speech recognition transcribes what you really recited and scores it word by word — not by guesswork.</p>
                        </article>
                        <article class="tilt-card">
                            <span class="num">2</span>
                            <div class="icon"><i class="fas fa-wave-square"></i></div>
                            <h3>See the detail</h3>
                            <p>Madd, Idgham and pronunciation are examined against your own recitation, with feedback that names the exact mistake.</p>
                        </article>
                        <article class="tilt-card">
                            <span class="num">3</span>
                            <div class="icon"><i class="fas fa-chart-line"></i></div>
                            <h3>Progress you can feel</h3>
                            <p>Watch accuracy rise session by session. Understand your patterns and know precisely what to revisit next.</p>
                        </article>
                        <article class="tilt-card">
                            <span class="num">4</span>
                            <div class="icon"><i class="fas fa-users"></i></div>
                            <h3>Guided by teachers</h3>
                            <p>Teachers create classes and assignments, listen to submissions and add a human touch where it matters most.</p>
                        </article>
                        <article class="tilt-card">
                            <span class="num">5</span>
                            <div class="icon"><i class="fas fa-book-open-reader"></i></div>
                            <h3>Every surah, ready</h3>
                            <p>Verses, tajweed-coloured text and reference audio are fetched automatically — your next lesson is always prepared.</p>
                        </article>
                        <article class="tilt-card">
                            <span class="num">6</span>
                            <div class="icon"><i class="fas fa-moon"></i></div>
                            <h3>Practice your way</h3>
                            <p>Free practice, memorisation tracking or teacher assignments. A calm space that fits around your day.</p>
                        </article>
                    </div>
                </div>
            </section>

            <section class="steps-section" id="journey">
                <div class="steps-head section-inner">
                    <div class="section-tag">3 — The journey</div>
                    <h2>Four steps. One better recitation.</h2>
                </div>
                <div class="steps-track">
                    <article class="step-panel">
                        <div class="step-panel-top"><span class="step-number">1</span><span class="step-tag">Choose</span></div>
                        <h3 class="step-title">Pick your verse</h3>
                        <p class="step-copy">Start with an assignment from your teacher, or choose any surah for free practice. The text and reference recitation are ready instantly.</p>
                        <div class="step-visual"><div class="ring"></div><div class="arabic">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</div></div>
                    </article>
                    <article class="step-panel">
                        <div class="step-panel-top"><span class="step-number">2</span><span class="step-tag">Recite</span></div>
                        <h3 class="step-title">Speak naturally</h3>
                        <p class="step-copy">Use your microphone or upload a recording. No special setup, no awkward prompts — just recite the way you normally would.</p>
                        <div class="step-visual"><div class="ring"></div><i class="fas fa-microphone" style="font-size:3.4rem;color:var(--gold)"></i></div>
                    </article>
                    <article class="step-panel">
                        <div class="step-panel-top"><span class="step-number">3</span><span class="step-tag">Understand</span></div>
                        <h3 class="step-title">See what happened</h3>
                        <p class="step-copy">Your recording is transcribed and compared to the expected text. Every wrong letter, missing word and Tajweed rule is shown clearly.</p>
                        <div class="step-visual"><div class="ring"></div><div style="font-family:'Space Grotesk';font-size:3rem;font-weight:700;letter-spacing:-.07em;color:var(--mint)">94%</div></div>
                    </article>
                    <article class="step-panel">
                        <div class="step-panel-top"><span class="step-number">4</span><span class="step-tag">Improve</span></div>
                        <h3 class="step-title">Come back stronger</h3>
                        <p class="step-copy">Follow focused guidance, repeat the difficult part and watch your accuracy climb. Teachers can review and cheer you on.</p>
                        <div class="step-visual"><div class="ring"></div><i class="fas fa-arrow-trend-up" style="font-size:3.4rem;color:var(--gold)"></i></div>
                    </article>
                </div>
            </section>

            <section class="section">
                <div class="section-inner">
                    <div class="section-tag" data-reveal>4 — In the numbers</div>
                    <div class="stats" data-stagger style="margin-top:40px">
                        <div class="stat"><div class="value" data-count="114">0</div><div class="label">Surahs available</div></div>
                        <div class="stat"><div class="value" data-count="3">0</div><div class="label">Tajweed rules analysed</div></div>
                        <div class="stat"><div class="value" data-count="100">0</div><div class="label">Percent voice-led scoring</div></div>
                        <div class="stat"><div class="value" data-count="1">0</div><div class="label">Voice that matters — yours</div></div>
                    </div>
                </div>
            </section>

            <section class="quote-section">
                <div class="section-inner">
                    <div class="quote-arabic arabic">وَالتَّجْوِيدُ حُسْنُ الْأَدَاءِ وَالْبَيَانِ</div>
                    <div class="quote-caption">Beauty of recitation begins with clarity</div>
                </div>
            </section>

            <section class="cta">
                <div class="pulse-ring"></div>
                <div class="section-inner">
                    <div class="section-tag cta-tag" style="color:var(--gold)">Your next recitation starts here</div>
                    <h2 class="cta-heading" style="margin-top:20px">Let your voice be heard.</h2>
                    <p class="cta-copy">Create your free account, pick a verse and hear what your recitation really sounds like.</p>
                    <div class="mag-zone" data-magnetic>
                        <a class="btn-magnetic btn-gold" href="{{ route('register') }}" style="font-size:.9rem;padding:16px 30px">
                            <span class="btn-label">Start practising <i class="fas fa-arrow-right"></i></span>
                        </a>
                    </div>
                </div>
            </section>
        </main>

        <footer>
            <div>
                <b>SawtulTajweed</b>
                <span>Practice with intention · © {{ date('Y') }} SawtulTajweed</span>
            </div>
        </footer>
            </div>
        </div>
    </div>

    @vite('resources/js/landing.js')
</body>
</html>
