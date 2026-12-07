import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

document.addEventListener('DOMContentLoaded', () => {
    const page = document.querySelector('[data-landing]');
    if (!page) return;

    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    // Reduced motion only softens automatic movement. Scroll-driven transitions
    // still run so the page never loses its interactive reveal behaviour.
    const m = reduced ? 0.35 : 1;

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

    /* ---------- Quote parallax ---------- */
    gsap.to('.quote-arabic', {
        yPercent: -18,
        ease: 'none',
        scrollTrigger: { trigger: '.quote-section', start: 'top bottom', end: 'bottom top', scrub: true },
    });

    window.addEventListener('load', () => ScrollTrigger.refresh());
});
