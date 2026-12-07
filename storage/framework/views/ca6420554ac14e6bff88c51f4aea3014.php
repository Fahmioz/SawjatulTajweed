<!doctype html>
<html lang="<?php echo e(str_replace('_', '-', app()->getLocale())); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TajTrainer — Recite with intention</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo e(asset('css/redesign.css')); ?>">
    <style>
        .new-landing { overflow-x: hidden; overflow-y: auto; background: #f4f1eb; color: #17233b; }
        .new-landing .landing-nav { display:flex; align-items:center; justify-content:space-between; max-width:1240px; margin:auto; padding:25px 28px; }
        .new-landing .landing-brand { color:#17233b; text-decoration:none; font:800 1.2rem 'Plus Jakarta Sans',sans-serif; letter-spacing:-.06em; }
        .new-landing .landing-brand b { color:#f26b5e; }
        .new-landing .brand-dot { display:inline-grid; place-items:center; width:28px; height:28px; margin-right:7px; color:#fff; border-radius:9px; background:#17233b; font-size:.75rem; }
        .new-landing .landing-links { display:flex; gap:28px; align-items:center; }
        .new-landing .landing-links a { color:#5d6981; text-decoration:none; font-size:.78rem; font-weight:600; }
        .new-landing .landing-links a:hover { color:#f26b5e; }
        .new-landing .landing-actions { display:flex; align-items:center; gap:15px; }
        .new-landing .landing-actions a { text-decoration:none; font-size:.78rem; font-weight:700; }
        .new-landing .landing-login { color:#17233b; }
        .new-landing .landing-join { padding:11px 17px; color:#fff; border-radius:10px; background:#f26b5e; box-shadow:0 8px 18px rgba(242,107,94,.2); }
        .new-landing .landing-hero { max-width:1240px; min-height:645px; margin:auto; padding:70px 28px 95px; display:grid; grid-template-columns:1.06fr .94fr; align-items:center; gap:80px; }
        .new-landing .eyebrow { display:inline-flex; gap:9px; align-items:center; color:#f26b5e; font-size:.67rem; font-weight:800; letter-spacing:.17em; }
        .new-landing .eyebrow::before { content:''; display:block; width:28px; height:2px; background:#f26b5e; }
        .new-landing h1 { max-width:670px; margin:22px 0; color:#17233b; font-size:clamp(3.5rem,7.2vw,6.8rem); line-height:.95; letter-spacing:-.09em; }
        .new-landing h1 em { color:#f26b5e; font-style:normal; }
        .new-landing .hero-copy { max-width:500px; color:#69748a; font-size:1rem; line-height:1.7; }
        .new-landing .hero-buttons { display:flex; gap:14px; margin-top:30px; align-items:center; }
        .new-landing .primary-cta, .new-landing .secondary-cta { padding:14px 19px; border-radius:11px; text-decoration:none; font-size:.78rem; font-weight:800; }
        .new-landing .primary-cta { color:#fff; background:#17233b; box-shadow:0 10px 20px rgba(23,35,59,.16); }
        .new-landing .secondary-cta { color:#17233b; border:1px solid #d8d7d2; background:#fff; }
        .new-landing .hero-art { position:relative; min-height:450px; }
        .new-landing .art-orbit { position:absolute; inset:14% 6%; border:1px solid #d8d7d2; border-radius:50%; transform:rotate(-18deg); }
        .new-landing .art-orbit::before { content:''; position:absolute; inset:10%; border:1px dashed #d8d7d2; border-radius:50%; }
        .new-landing .art-card { position:absolute; padding:23px; color:#fff; border-radius:20px; background:#17233b; box-shadow:0 25px 50px rgba(23,35,59,.2); }
        .new-landing .art-card.main { top:16%; right:10%; width:280px; height:310px; transform:rotate(6deg); }
        .new-landing .art-card.main::before { content:'وَرَتِّلِ الْقُرْآنَ تَرْتِيلًا'; display:block; margin-top:24px; color:#fff; font:2.2rem/1.8 'Amiri',serif; text-align:right; }
        .new-landing .art-card.main::after { content:'Recite the Quran with measured recitation'; position:absolute; bottom:26px; left:23px; max-width:170px; color:rgba(255,255,255,.55); font-size:.67rem; line-height:1.5; }
        .new-landing .art-card.note { left:3%; bottom:14%; width:190px; padding:17px; color:#17233b; background:#fff; transform:rotate(-8deg); }
        .new-landing .note-label { color:#f26b5e; font-size:.6rem; font-weight:800; letter-spacing:.12em; }
        .new-landing .note-score { margin:12px 0 3px; font:800 2.5rem 'Plus Jakarta Sans',sans-serif; letter-spacing:-.08em; }
        .new-landing .note-copy { color:#7b8493; font-size:.65rem; }
        .new-landing .landing-strip { display:grid; grid-template-columns:repeat(3,1fr); max-width:1184px; margin:0 auto 75px; border-top:1px solid #dcdad4; border-bottom:1px solid #dcdad4; }
        .new-landing .strip-item { padding:20px; display:flex; gap:13px; align-items:center; }
        .new-landing .strip-item + .strip-item { border-left:1px solid #dcdad4; }
        .new-landing .strip-icon { color:#f26b5e; font-size:1.1rem; }
        .new-landing .strip-item b, .new-landing .strip-item span { display:block; }
        .new-landing .strip-item b { font-size:.78rem; }
        .new-landing .strip-item span { color:#7d8493; font-size:.68rem; margin-top:3px; }
        .new-landing .landing-section { max-width:1184px; margin:0 auto; padding:50px 28px 110px; }
        .new-landing .section-head { display:flex; justify-content:space-between; align-items:end; margin-bottom:30px; }
        .new-landing .section-head h2 { max-width:450px; margin:10px 0 0; color:#17233b; font-size:clamp(1.8rem,3vw,3rem); line-height:1; letter-spacing:-.07em; }
        .new-landing .feature-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:16px; }
        .new-landing .feature-tile { min-height:210px; padding:25px; border-radius:18px; background:#fff; border:1px solid #e4e2dc; }
        .new-landing .feature-tile:nth-child(2) { background:#e8e6ff; border-color:#e8e6ff; }
        .new-landing .feature-tile:nth-child(3) { background:#dff4eb; border-color:#dff4eb; }
        .new-landing .feature-tile i { color:#f26b5e; font-size:1.1rem; }
        .new-landing .feature-tile h3 { margin:35px 0 9px; font-size:1rem; letter-spacing:-.04em; }
        .new-landing .feature-tile p { margin:0; color:#68748a; font-size:.75rem; line-height:1.6; }
        .new-landing footer { padding:30px 28px; color:rgba(255,255,255,.55); background:#17233b; font-size:.72rem; }
        .new-landing footer > div { max-width:1184px; margin:auto; display:flex; justify-content:space-between; }
        @media(max-width:800px){ .new-landing .landing-links{display:none}.new-landing .landing-hero{grid-template-columns:1fr;gap:20px;padding-top:45px}.new-landing .hero-art{min-height:390px}.new-landing .landing-strip,.new-landing .feature-grid{grid-template-columns:1fr}.new-landing .strip-item+.strip-item{border-left:0;border-top:1px solid #dcdad4}.new-landing .hero-buttons{flex-wrap:wrap}.new-landing footer>div{display:block}.new-landing footer span{display:block;margin-top:8px}}
    </style>
</head>
<body class="new-landing">
    <nav class="landing-nav">
        <a class="landing-brand" href="<?php echo e(url('/')); ?>"><span class="brand-dot"><i class="fas fa-book-quran"></i></span><b>Taj</b>Trainer</a>
        <div class="landing-links"><a href="#method">The method</a><a href="#practice">Practice</a><a href="#for-you">For learners</a></div>
        <div class="landing-actions"><a class="landing-login" href="<?php echo e(route('login')); ?>">Sign in</a><a class="landing-join" href="<?php echo e(route('register')); ?>">Start learning</a></div>
    </nav>
    <main>
        <section class="landing-hero">
            <div>
                <span class="eyebrow">A quieter way to improve</span>
                <h1>Make every <em>letter</em> count.</h1>
                <p class="hero-copy">TajTrainer turns recitation practice into a clear, personal rhythm — listen, recite, understand, and grow with feedback that feels human.</p>
                <div class="hero-buttons"><a class="primary-cta" href="<?php echo e(route('register')); ?>">Build your practice <i class="fas fa-arrow-right"></i></a><a class="secondary-cta" href="#method">See how it works</a></div>
            </div>
            <div class="hero-art" aria-hidden="true"><div class="art-orbit"></div><div class="art-card main"></div><div class="art-card note"><div class="note-label">THIS WEEK</div><div class="note-score">12<span style="font-size:1rem"> min</span></div><div class="note-copy">of focused recitation</div></div></div>
        </section>
        <section class="landing-strip" id="method">
            <div class="strip-item"><i class="strip-icon fas fa-wave-square"></i><div><b>Hear the detail</b><span>Audio-led practice that slows down the hard parts.</span></div></div>
            <div class="strip-item"><i class="strip-icon fas fa-sparkles"></i><div><b>See your pattern</b><span>Feedback that shows where your recitation is changing.</span></div></div>
            <div class="strip-item"><i class="strip-icon fas fa-seedling"></i><div><b>Keep your rhythm</b><span>Small sessions designed to become a habit.</span></div></div>
        </section>
        <section class="landing-section" id="practice">
            <div class="section-head"><div><span class="eyebrow">Your practice, reimagined</span><h2>Less noise. More presence.</h2></div></div>
            <div class="feature-grid" id="for-you">
                <article class="feature-tile"><i class="fas fa-microphone-lines"></i><h3>Practice out loud</h3><p>Record recitation naturally and receive a focused view of your timing, clarity, and Tajweed rules.</p></article>
                <article class="feature-tile"><i class="fas fa-chart-simple"></i><h3>Understand progress</h3><p>Replace vague scores with a calm picture of what is improving and what to revisit next.</p></article>
                <article class="feature-tile"><i class="fas fa-users"></i><h3>Learn with guidance</h3><p>Teachers can shape assignments, listen to submissions, and give feedback in one shared space.</p></article>
            </div>
        </section>
    </main>
    <footer><div><b>TajTrainer</b><span>Practice with intention · © <?php echo e(date('Y')); ?> TajTrainer</span></div></footer>
</body>
</html>
<?php /**PATH C:\Users\mohdf\OneDrive\Desktop\SawjatulTajweed\resources\views/welcome.blade.php ENDPATH**/ ?>