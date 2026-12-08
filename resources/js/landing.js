import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { ScrollSmoother } from 'gsap/ScrollSmoother';
import { MotionPathPlugin } from 'gsap/MotionPathPlugin';
import { SplitText } from 'gsap/SplitText';

gsap.registerPlugin(ScrollTrigger, ScrollSmoother, MotionPathPlugin, SplitText);

document.addEventListener('DOMContentLoaded', () => {
    const page = document.querySelector('[data-landing]');
    if (!page) return;

    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    // Reduced motion only softens automatic movement. Scroll-driven transitions
    // still run so the page never loses its interactive reveal behaviour.
    const m = reduced ? 0.35 : 1;

    /* ---------- Smooth scrolling (GSAP ScrollSmoother, like the reference pen) ---------- */
    const smoothWrapper = document.querySelector('#smooth-wrapper');
    const smoothContent = document.querySelector('#smooth-content');
    let smoother = null;

    if (smoothWrapper && smoothContent) {
        smoother = ScrollSmoother.create({
            wrapper: smoothWrapper,
            content: smoothContent,
            smooth: reduced ? 0 : 1.2,
            smoothTouch: 0,
            effects: true,
        });

        // Route in-page anchor links through the smoother so they glide, not jump.
        document.querySelectorAll('a[href^="#"]').forEach((link) => {
            link.addEventListener('click', (event) => {
                const href = link.getAttribute('href');
                if (!href || href === '#') return;
                const target = document.querySelector(href);
                if (!target) return;
                event.preventDefault();
                smoother.scrollTo(target, true, 'top 10%');
            });
        });
    }

    // Split display text into words so each one can rise independently.
    document.querySelectorAll('[data-split]').forEach((el) => {
        const words = el.textContent.trim().split(/\s+/);
        el.innerHTML = words
            .map((word) => `<span class="word-mask"><span class="word">${word}</span></span>`)
            .join(' ');
    });

    /* ---------- Intro ---------- */
    const speed = reduced ? 0.45 : 1;
    const intro = gsap.timeline({ defaults: { ease: 'power3.out' } });

    intro
        .from('.nav-shell', { y: -40 * m, opacity: 0, duration: 0.9 * speed })
        .from('.hero .eyebrow', { y: 20 * m, opacity: 0, duration: 0.7 * speed }, '-=0.5')
        .from('.hero .word', { yPercent: 115 * m, duration: 1.05 * speed, stagger: 0.075 }, '-=0.45')
        .from('.hero-lead', { y: 30 * m, opacity: 0, duration: 0.8 * speed }, '-=0.6')
        .from('.hero-actions > *', { y: 25 * m, opacity: 0, duration: 0.7 * speed, stagger: 0.12 }, '-=0.5')
        .from('.hero-visual', { y: 60 * m, opacity: 0, scale: 0.9, rotate: -4 * m, duration: 1.2 * speed }, '-=1.1')
        .from('.orbit-ring', { scale: 0.4, opacity: 0, duration: 1.3 * speed, stagger: 0.12 }, '-=1.0')
        .from('.float-card', { y: 70 * m, opacity: 0, rotate: 8 * m, duration: 1 * speed, stagger: 0.18 }, '-=0.8')
        .from('.scroll-cue', { opacity: 0, y: 15 * m, duration: 0.6 * speed }, '-=0.3');

    /* ---------- Ambient motion ---------- */
    if (!reduced) {
        gsap.to('.aurora-one', { xPercent: 18, yPercent: 12, scale: 1.15, duration: 12, repeat: -1, yoyo: true, ease: 'sine.inOut' });
        gsap.to('.aurora-two', { xPercent: -16, yPercent: -10, scale: 1.2, duration: 14, repeat: -1, yoyo: true, ease: 'sine.inOut' });
        gsap.to('.float-card', {
            y: (i) => (i % 2 === 0 ? -16 : 14),
            rotation: (i) => (i % 2 === 0 ? 2 : -2),
            duration: 3.4 + Math.random(),
            repeat: -1,
            yoyo: true,
            ease: 'sine.inOut',
            stagger: 0.4,
        });
        gsap.to('.wave-bar', {
            scaleY: () => gsap.utils.random(0.35, 1),
            duration: 0.9,
            repeat: -1,
            yoyo: true,
            ease: 'sine.inOut',
            stagger: { each: 0.08, from: 'random' },
        });
        gsap.to('.orbit-dot', { rotation: 360, duration: 18, repeat: -1, ease: 'none', transformOrigin: '50% 50%' });
    }

    /* ---------- Nav state ---------- */
    const nav = document.querySelector('.nav-shell');
    const onScroll = () => nav?.classList.toggle('is-scrolled', window.scrollY > 40);
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });

    /* ---------- Pebble drop that carries you into the next section ---------- */
    const pebble = document.querySelector('.pebble');
    if (pebble) {
        const pebbleTl = gsap.timeline({
            scrollTrigger: {
                trigger: '.hero',
                start: 'top top',
                end: 'bottom top',
                scrub: 1,
            },
        });
        pebbleTl
            .fromTo('.pebble',
                { y: -240, scale: 0.5, opacity: 0 },
                { y: 40, scale: 1, opacity: 1, duration: 0.5, ease: 'power2.in' })
            .to('.pebble', { y: 470, scale: 0.8, opacity: 0.9, duration: 0.4, ease: 'none' })
            .to('.pebble-ring.one', { scale: 3, opacity: 0.6, duration: 0.25 }, '-=0.12')
            .to('.pebble-ring.two', { scale: 3, opacity: 0.35, duration: 0.35 }, '-=0.22')
            .to('.pebble-ring', { opacity: 0, scale: 4, duration: 0.25 }, '+=0.05')
            .to('.pebble', { opacity: 0, duration: 0.15 }, '-=0.2');
    }

    /* ---------- Hero parallax ---------- */
    gsap.to('.hero-inner', {
        yPercent: 18,
        opacity: 0.15,
        ease: 'none',
        scrollTrigger: { trigger: '.hero', start: 'top top', end: 'bottom top', scrub: true },
    });
    gsap.to('.hero-visual', {
        yPercent: -22,
        ease: 'none',
        scrollTrigger: { trigger: '.hero', start: 'top top', end: 'bottom top', scrub: true },
    });
    gsap.to('.aurora-field', {
        yPercent: 30,
        ease: 'none',
        scrollTrigger: { trigger: '.hero', start: 'top top', end: 'bottom top', scrub: true },
    });

    /* ---------- Generic reveals ---------- */
    gsap.utils.toArray('[data-reveal]').forEach((el) => {
        gsap.from(el, {
            y: 70 * m,
            opacity: 0,
            duration: 1.1 * speed,
            ease: 'power3.out',
            scrollTrigger: { trigger: el, start: 'top 88%', once: true },
        });
    });

    gsap.utils.toArray('[data-stagger]').forEach((group) => {
        gsap.from(group.children, {
            y: 60 * m,
            opacity: 0,
            duration: 0.9 * speed,
            stagger: 0.13,
            ease: 'power3.out',
            scrollTrigger: { trigger: group, start: 'top 85%', once: true },
        });
    });

    /* ---------- Section 2 — Built for real practice ---------- */
    // Continuous scroll-linked parallax — NOT a one-off reveal. Progress runs from
    // 0 (grid just entering at the bottom of the viewport) to 1 (grid leaving at the
    // top), scrubbed straight to the scrollbar, so it follows the page in BOTH
    // directions: scroll down and the columns drift one way, scroll back up and they
    // reverse exactly. At the midpoint the offsets pass through zero, so when the
    // grid is centred for reading the 3×2 layout snaps back into perfect alignment.
    const featureGrid = document.querySelector('#features .feature-grid');
    const featureCards = gsap.utils.toArray('#features .feature-grid > .tilt-card');

    if (featureGrid && featureCards.length) {
        const pass = {
            trigger: featureGrid,
            start: 'top bottom',
            end: 'bottom top',
            scrub: true,
            invalidateOnRefresh: true,
        };

        // The whole grid drifts as one block for a strong, unmistakable motion.
        gsap.fromTo(featureGrid, { yPercent: 6 }, { yPercent: -6, ease: 'none', scrollTrigger: pass });

        // Group cards by grid column so every column moves as one rigid piece. Cards
        // in a column share the exact same offset, so their vertical spacing never
        // collapses; the columns simply travel at different depths (parallax).
        const columns = [];
        featureCards.forEach((card) => {
            const left = Math.round(card.getBoundingClientRect().left);
            let column = columns.find((entry) => entry.left === left);
            if (!column) {
                column = { left, cards: [] };
                columns.push(column);
            }
            column.cards.push(card);
        });

        const depthFactors = [1, 0.68, 0.84, 1.08, 0.76, 0.92];
        columns.forEach((column, index) => {
            const base = (window.innerWidth < 720 ? 34 : 110) * m;
            const amplitude = base * depthFactors[index % depthFactors.length];

            gsap.fromTo(
                column.cards,
                { y: amplitude },
                { y: -amplitude, ease: 'none', scrollTrigger: pass }
            );
        });
    }

    /* ---------- Statement word highlight ---------- */
    gsap.to('.statement .accent-word', {
        color: '#e9b96e',
        stagger: 0.25,
        ease: 'none',
        scrollTrigger: {
            trigger: '.statement',
            start: 'top 78%',
            end: 'bottom 45%',
            scrub: true,
        },
    });

    /* ---------- Section 1: cursor-driven perspective tilt ---------- */
    const statement = document.querySelector('.statement-cursor-tilt');
    if (statement && !reduced) {
        const maxTilt = 10;
        const clamp = gsap.utils.clamp(-1, 1);
        let bounds = statement.getBoundingClientRect();

        gsap.set(statement, {
            transformPerspective: 1200,
            transformOrigin: 'center center',
            rotationX: 0,
            rotationY: 0,
        });

        const rotateXTo = gsap.quickTo(statement, 'rotationX', { duration: 0.45, ease: 'power3.out' });
        const rotateYTo = gsap.quickTo(statement, 'rotationY', { duration: 0.45, ease: 'power3.out' });

        const measure = () => { bounds = statement.getBoundingClientRect(); };
        const resetTilt = () => { rotateXTo(0); rotateYTo(0); };

        statement.addEventListener('pointerenter', measure);
        statement.addEventListener('pointermove', (event) => {
            if (event.pointerType === 'touch') return;
            if (!bounds.width || !bounds.height) measure();

            const x = clamp((event.clientX - (bounds.left + bounds.width / 2)) / (bounds.width / 2));
            const y = clamp((event.clientY - (bounds.top + bounds.height / 2)) / (bounds.height / 2));

            // Cursor toward an edge tilts that edge toward the viewer.
            rotateXTo(-y * maxTilt);
            rotateYTo(x * maxTilt);
        });
        statement.addEventListener('pointerleave', resetTilt);
        window.addEventListener('resize', measure);
    }

    /* ---------- Journey: card dealer — cards from both sides, stacked ---------- */
    const steps = document.querySelector('.steps-section');
    const cards = gsap.utils.toArray('.step-panel');
    if (steps && cards.length) {
        // Inner track is only a stage; GSAP owns card transforms.
        const track = steps.querySelector('.steps-track');
        if (track) gsap.set(track, { x: 0, y: 0, width: '100%', height: '100%' });

        const clamp = (v, lo, hi) => Math.max(lo, Math.min(hi, v));
        cards.forEach((card, i) => {
            card.style.setProperty('--stack-index', String(i + 1));
            gsap.set(card, { xPercent: -50, yPercent: -50, zIndex: i + 1 });
        });

        const deck = gsap.timeline({
            scrollTrigger: {
                trigger: steps,
                start: 'top top',
                end: () => `+=${cards.length * 900}`,
                scrub: 1,
                pin: true,
                anticipatePin: 1,
                invalidateOnRefresh: true,
            },
        });

        cards.forEach((card, i) => {
            const fromLeft = i % 2 === 0;
            const side = fromLeft ? -1 : 1;
            // Responsive resting scatter for the pile (tighter on small screens).
            const restX = () => side * (window.innerWidth < 560 ? 1 : 3 + i * 3);
            const restY = () => -i * (window.innerWidth < 560 ? 3 : 7);
            const restRotation = () => clamp(
                side * (window.innerWidth < 560 ? 1 + i * 0.4 : 2 + i * 1.4),
                -8,
                8
            );

            // Each card is handed in, one at a time, alternating left/right,
            // landing on top of the growing stack like a dealer.
            deck.fromTo(
                card,
                {
                    x: () => side * (window.innerWidth * 0.55 + 140),
                    y: 0,
                    rotation: fromLeft ? -18 : 18,
                    opacity: 0,
                    scale: 0.88,
                },
                {
                    x: restX,
                    y: restY,
                    rotation: restRotation,
                    opacity: 1,
                    scale: 1,
                    duration: 1,
                    ease: 'power3.out',
                },
                i
            );
        });
    }

    
/* ---------- Counters ---------- */
    gsap.utils.toArray('[data-count]').forEach((el) => {
        const target = Number(el.dataset.count || 0);
        const counter = { value: 0 };
        gsap.to(counter, {
            value: target,
            duration: 2.1,
            ease: 'power2.out',
            snap: { value: 1 },
            onUpdate: () => { el.textContent = Math.round(counter.value).toLocaleString(); },
            scrollTrigger: { trigger: el, start: 'top 88%', once: true },
        });
    });

    /* ---------- Card tilt ---------- */
    gsap.utils.toArray('.tilt-card').forEach((card) => {
        card.addEventListener('mousemove', (event) => {
            const rect = card.getBoundingClientRect();
            const x = (event.clientX - rect.left) / rect.width - 0.5;
            const y = (event.clientY - rect.top) / rect.height - 0.5;
            gsap.to(card, { rotateY: x * 10, rotateX: -y * 10, duration: 0.5, ease: 'power2.out', transformPerspective: 900 });
        });
        card.addEventListener('mouseleave', () => {
            gsap.to(card, { rotateY: 0, rotateX: 0, duration: 0.8, ease: 'elastic.out(1, 0.5)' });
        });
    });

    /* ---------- MotionPath Waypoints: a scroll-scrubbed path inside every section ---------- */
    const motionPathPatterns = [
        [[0.06, 0.22], [0.24, 0.10], [0.48, 0.30], [0.72, 0.12], [0.94, 0.34]],
        [[0.94, 0.68], [0.72, 0.88], [0.48, 0.62], [0.24, 0.84], [0.06, 0.66]],
        [[0.08, 0.76], [0.32, 0.44], [0.54, 0.84], [0.76, 0.48], [0.94, 0.78]],
        [[0.92, 0.24], [0.68, 0.52], [0.46, 0.20], [0.22, 0.56], [0.08, 0.28]],
    ];

    page.querySelectorAll('section').forEach((section, sectionIndex) => {
        if (section.querySelector('.motion-path-waypoint')) return;

        const motionPathStage = document.createElement('div');
        motionPathStage.className = 'motion-path-waypoint';
        motionPathStage.setAttribute('aria-hidden', 'true');

        const motionPathDot = document.createElement('span');
        motionPathDot.className = 'motion-path-waypoint__dot';
        motionPathStage.appendChild(motionPathDot);
        section.appendChild(motionPathStage);

        const pattern = motionPathPatterns[sectionIndex % motionPathPatterns.length];
        const waypoints = [];
        const updateWaypoints = () => {
            const rect = section.getBoundingClientRect();
            const width = Math.max(rect.width, 1);
            const height = Math.max(rect.height, 1);
            const nextWaypoints = pattern.map(([x, y]) => ({ x: x * width, y: y * height }));
            waypoints.splice(0, waypoints.length, ...nextWaypoints);
        };

        updateWaypoints();

        let motionPathTween;
        motionPathTween = gsap.to(motionPathDot, {
            motionPath: {
                path: waypoints,
                curviness: 1.5,
                fromCurrent: false,
                relative: false,
            },
            duration: 1,
            ease: 'none',
            scrollTrigger: {
                trigger: section,
                start: 'top bottom',
                end: 'bottom top',
                scrub: true,
                invalidateOnRefresh: true,
                onRefresh: () => {
                    updateWaypoints();
                    motionPathTween?.invalidate();
                },
            },
        });
    });

    /* ---------- Quote reveal ---------- */
    const quoteSection = document.querySelector('.quote-section');
    if (quoteSection) {
        // Arabic is a connected script: splitting it into individual characters
        // breaks the letter joins and scrambles the word, so the Arabic line is
        // revealed as one intact block instead of per-character.
        const arabicQuote = quoteSection.querySelector('.quote-arabic');
        if (arabicQuote) {
            gsap.fromTo(
                arabicQuote,
                { opacity: 0, clipPath: 'inset(0% 0% 100% 0%)' },
                {
                    opacity: 1,
                    clipPath: 'inset(0% 0% 0% 0%)',
                    ease: 'none',
                    scrollTrigger: {
                        trigger: quoteSection,
                        start: 'top 82%',
                        end: 'center 55%',
                        scrub: reduced ? true : 1,
                    },
                }
            );
        }

        // The Latin caption can safely be split per character.
        const caption = quoteSection.querySelector('.quote-caption');
        if (caption) {
            const originalVisibility = caption.style.visibility;
            const clone = caption.cloneNode(true);
            clone.removeAttribute('id');
            clone.removeAttribute('aria-label');
            clone.setAttribute('aria-hidden', 'true');
            clone.style.position = 'absolute';
            clone.style.inset = '0';
            clone.style.width = 'auto';
            clone.style.height = 'auto';
            clone.style.margin = '0';
            clone.style.visibility = 'visible';
            clone.style.pointerEvents = 'none';

            caption.style.visibility = 'hidden';
            caption.appendChild(clone);

            let split;
            const restoreOnFailure = () => {
                try {
                    if (split?.isSplit) split.revert();
                } finally {
                    clone.remove();
                    caption.style.visibility = originalVisibility;
                }
            };

            try {
                split = SplitText.create(clone, { type: 'chars', aria: 'auto' });
                gsap.from(split.chars, {
                    x: reduced ? 0 : 90,
                    opacity: 0,
                    duration: reduced ? 0.45 : 0.7,
                    ease: 'power4',
                    stagger: reduced ? 0 : 0.03,
                    scrollTrigger: {
                        trigger: quoteSection,
                        start: 'top 85%',
                        end: 'bottom 55%',
                        scrub: reduced ? true : 1,
                    },
                });
            } catch (error) {
                restoreOnFailure();
                throw error;
            }
        }
    }

    /* ---------- Quote parallax ---------- */
    gsap.to('.quote-arabic', {
        yPercent: -18,
        ease: 'none',
        scrollTrigger: { trigger: '.quote-section', start: 'top bottom', end: 'bottom top', scrub: true },
    });

    window.addEventListener('load', () => ScrollTrigger.refresh());
    if (document.fonts?.ready) {
        document.fonts.ready.then(() => ScrollTrigger.refresh());
    }

    /* ---------- CTA scroll animation ---------- */
    const cta = document.querySelector('.cta');
    if (cta && !reduced) {
        gsap.fromTo(cta, {
            y: 0,
            opacity: 1,
            scale: 1,
        }, {
            y: -30,
            opacity: 1,
            scale: 1.05,
            ease: 'power2.inOut',
            duration: 1.5,
            scrollTrigger: {
                trigger: cta,
                start: 'top bottom',
                end: 'bottom top',
                scrub: 2,
            },
        });
    }

    /* ---------- CTA TEXT — scrubbed scroll animation (reversible, both directions) ---------- */
    const ctaTag = cta?.querySelector('.cta-tag');
    const ctaHeading = cta?.querySelector('.cta-heading');
    const ctaCopy = cta?.querySelector('.cta-copy');

    if (cta && ctaHeading && ctaTag && ctaCopy) {
        // Split the headline into words so each one can flip in independently.
        // SplitText is already registered at the top of this file.
        const split = SplitText.create(ctaHeading, { type: 'words', aria: 'auto' });
        gsap.set(split.words, { transformPerspective: 700, transformOrigin: '50% 100%' });

        // NO `once` — scrub ties progress straight to the scrollbar, so the
        // exact same animation plays forward scrolling down AND in reverse
        // scrolling back up. It is not a one-time reveal.
        const textTl = gsap.timeline({
            scrollTrigger: {
                trigger: cta,
                start: 'top 90%',
                end: 'center 40%',
                scrub: 1,
                invalidateOnRefresh: true,
            },
        });

        // Softened amplitude for reduced-motion users, full power otherwise.
        const amt = reduced ? 0.35 : 1;

        textTl
            .fromTo(ctaTag,
                { x: -90 * amt, opacity: 0 },
                { x: 0, opacity: 1, ease: 'power2.out', duration: 0.5 },
                0
            )
            .fromTo(split.words,
                {
                    yPercent: 130 * amt,
                    opacity: 0,
                    rotationX: -85 * amt,
                    scale: 1 - 0.2 * amt,
                },
                {
                    yPercent: 0,
                    opacity: 1,
                    rotationX: 0,
                    scale: 1,
                    ease: 'power3.out',
                    duration: 1,
                    stagger: 0.12,
                },
                0.05
            )
            .fromTo(ctaCopy,
                { y: 55 * amt, opacity: 0 },
                { y: 0, opacity: 1, ease: 'power2.out', duration: 0.6 },
                0.45
            );
    }

    /* ---------- Magnetic button (GSAP overwrite demo pattern) ---------- */
    const magneticStrength = 0.4;       // button pull strength
    const magneticLabelStrength = 0.24; // text pull strength (slightly behind)

    document.querySelectorAll('[data-magnetic]').forEach((zone) => {
        const btn = zone.querySelector('.btn-magnetic');
        const label = zone.querySelector('.btn-label');
        if (!btn) return;

        zone.addEventListener('mousemove', (e) => {
            const rect = zone.getBoundingClientRect();
            const x = gsap.utils.mapRange(rect.left, rect.right, -rect.width / 2, rect.width / 2, e.clientX);
            const y = gsap.utils.mapRange(rect.top, rect.bottom, -rect.height / 2, rect.height / 2, e.clientY);

            // Magnetic pull on the button — overwrite: true kills ALL other tweens on target
            gsap.to(btn, {
                x: x * magneticStrength,
                y: y * magneticStrength,
                duration: 0.4,
                ease: 'power2.out',
                overwrite: true, // kills ALL other tweens on target as requested
            });

            // Text inside the button is pulled too (less distance = natural lag)
            if (label) {
                gsap.to(label, {
                    x: x * magneticLabelStrength,
                    y: y * magneticLabelStrength,
                    duration: 0.4,
                    ease: 'power2.out',
                    overwrite: true,
                });
            }
        });

        zone.addEventListener('mouseleave', () => {
            gsap.to(btn, {
                x: 0, y: 0,
                duration: 0.7,
                ease: 'elastic.out(1, 0.4)',
                overwrite: true,
            });
            if (label) {
                gsap.to(label, {
                    x: 0, y: 0,
                    duration: 0.7,
                    ease: 'elastic.out(1, 0.4)',
                    overwrite: true,
                });
            }
        });
    });
});
