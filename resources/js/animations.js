/**
 * ═══════════════════════════════════════════════════════════════
 * POSTZY — High-Performance Animation Engine
 * Smooth reveals, GSAP ScrollTrigger, counters & micro-interactions
 * ═══════════════════════════════════════════════════════════════
 */

document.addEventListener('DOMContentLoaded', () => {
    'use strict';

    const hasGSAP = typeof window.gsap !== 'undefined';
    const hasScrollTrigger = typeof window.ScrollTrigger !== 'undefined' && hasGSAP;

    if (hasScrollTrigger) {
        window.gsap.registerPlugin(window.ScrollTrigger);
    }

    /* ─── 1. Navbar Glassmorphism & Scroll Transition ─── */
    const navbar = document.getElementById('mainNavbar') || document.querySelector('.navbar');
    if (navbar) {
        let lastScrollY = window.scrollY;
        const updateNavbar = () => {
            const currentScrollY = window.scrollY;
            if (currentScrollY > 20) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
            lastScrollY = currentScrollY;
        };
        window.addEventListener('scroll', updateNavbar, { passive: true });
        updateNavbar();
    }

    /* ─── 2. Numeric Counter Animation ─── */
    const animateCounter = (el) => {
        if (el.dataset.animated === 'true') return;
        el.dataset.animated = 'true';

        const rawValue = el.getAttribute('data-counter') || el.innerText.trim();
        const cleanedNumber = parseFloat(rawValue.replace(/[^0-9.-]/g, ''));
        if (isNaN(cleanedNumber)) return;

        const isInt = Number.isInteger(cleanedNumber);
        const prefix = rawValue.match(/^[^0-9.-]+/)?.[0] || '';
        const suffix = rawValue.match(/[^0-9.-]+$/)?.[0] || '';
        const duration = 1400; // ms
        const startTime = performance.now();

        const updateCount = (now) => {
            const progress = Math.min((now - startTime) / duration, 1);
            // Ease-out cubic
            const easeOut = 1 - Math.pow(1 - progress, 3);
            const currentVal = cleanedNumber * easeOut;

            const formatted = isInt
                ? Math.round(currentVal).toLocaleString()
                : currentVal.toFixed(1);

            el.innerText = `${prefix}${formatted}${suffix}`;

            if (progress < 1) {
                requestAnimationFrame(updateCount);
            } else {
                el.innerText = rawValue;
            }
        };

        requestAnimationFrame(updateCount);
    };

    /* ─── 3. Intersection Observer for Scroll Reveals ─── */
    const revealElements = document.querySelectorAll(
        '.animated-card, .category-card, .dash-stat-card, .dash-panel, .reveal-on-scroll, .fade-in-up, [data-counter]'
    );

    if ('IntersectionObserver' in window && revealElements.length > 0) {
        const revealObserver = new IntersectionObserver(
            (entries, observer) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        const target = entry.target;
                        target.classList.add('in-view');

                        // Animate counters if present
                        if (target.hasAttribute('data-counter') || target.classList.contains('counter-value')) {
                            animateCounter(target);
                        }
                        const nestedCounters = target.querySelectorAll('[data-counter]');
                        nestedCounters.forEach(animateCounter);

                        observer.unobserve(target);
                    }
                });
            },
            {
                rootMargin: '0px 0px -50px 0px',
                threshold: 0.12,
            }
        );

        revealElements.forEach((el) => revealObserver.observe(el));
    } else {
        // Fallback if IntersectionObserver not available
        revealElements.forEach((el) => {
            el.classList.add('in-view');
            if (el.hasAttribute('data-counter')) animateCounter(el);
        });
    }

    /* ─── 4. GSAP Enhanced Scroll & Stagger (When Available) ─── */
    if (hasGSAP) {
        const gsap = window.gsap;

        // Hero Entrance
        const heroTitle = document.querySelector('.hero-title');
        const heroSubtitle = document.querySelector('.hero-subtitle');
        const heroActions = document.querySelector('.hero-content .btn, .hero-content .d-flex');
        const heroBadge = document.querySelector('.hero-badge');

        const heroTimeline = gsap.timeline({ defaults: { ease: 'power3.out' } });

        if (heroBadge) {
            heroTimeline.fromTo(heroBadge, { opacity: 0, y: -20, scale: 0.9 }, { opacity: 1, y: 0, scale: 1, duration: 0.6 });
        }
        if (heroTitle) {
            heroTimeline.fromTo(heroTitle, { opacity: 0, y: 30 }, { opacity: 1, y: 0, duration: 0.8 }, '-=0.3');
        }
        if (heroSubtitle) {
            heroTimeline.fromTo(heroSubtitle, { opacity: 0, y: 20 }, { opacity: 1, y: 0, duration: 0.7 }, '-=0.5');
        }
        if (heroActions) {
            heroTimeline.fromTo(heroActions, { opacity: 0, y: 20 }, { opacity: 1, y: 0, duration: 0.6 }, '-=0.4');
        }

        // Section Title Reveals
        if (hasScrollTrigger) {
            document.querySelectorAll('.section-title').forEach((title) => {
                gsap.fromTo(
                    title,
                    { opacity: 0, y: 25 },
                    {
                        opacity: 1,
                        y: 0,
                        duration: 0.7,
                        scrollTrigger: {
                            trigger: title,
                            start: 'top 85%',
                            toggleActions: 'play none none none',
                        },
                    }
                );
            });
        }
    }

    /* ─── 5. Interactive Card Hover Lift & Magnetic Tilt ─── */
    const interactiveCards = document.querySelectorAll('.animated-card, .category-card, .dash-stat-card');
    interactiveCards.forEach((card) => {
        card.addEventListener('mouseenter', () => {
            card.style.transition = 'transform 0.3s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.3s ease';
        });

        card.addEventListener('mouseleave', () => {
            card.style.transform = '';
        });
    });

    /* ─── 6. Back to Top Button ─── */
    let backToTopBtn = document.getElementById('backToTopBtn');
    if (!backToTopBtn && document.querySelector('footer')) {
        backToTopBtn = document.createElement('button');
        backToTopBtn.id = 'backToTopBtn';
        backToTopBtn.className = 'back-to-top-btn';
        backToTopBtn.setAttribute('aria-label', 'Back to top');
        backToTopBtn.innerHTML = `
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="18 15 12 9 6 15"></polyline>
            </svg>
        `;
        document.body.appendChild(backToTopBtn);

        window.addEventListener('scroll', () => {
            if (window.scrollY > 350) {
                backToTopBtn.classList.add('visible');
            } else {
                backToTopBtn.classList.remove('visible');
            }
        }, { passive: true });

        backToTopBtn.addEventListener('click', () => {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    /* ─── 7. Image Error Graceful Fallback (Pure SVG) ─── */
    document.querySelectorAll('img').forEach((img) => {
        img.addEventListener('error', function () {
            if (this.dataset.fallbackApplied) return;
            this.dataset.fallbackApplied = 'true';

            const width = this.naturalWidth || this.width || 600;
            const height = this.naturalHeight || this.height || 400;
            const title = (this.alt || 'Postzy Content').replace(/</g, '').replace(/>/g, '');

            const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="${width}" height="${height}" viewBox="0 0 ${width} ${height}">
                <defs>
                    <linearGradient id="g" x1="0%" y1="0%" x2="100%" y2="100%">
                        <stop offset="0%" stop-color="#4f46e5" />
                        <stop offset="100%" stop-color="#7c3aed" />
                    </linearGradient>
                </defs>
                <rect width="100%" height="100%" fill="url(#g)" />
                <circle cx="${width / 2}" cy="${height / 2 - 15}" r="28" fill="rgba(255,255,255,0.2)" />
                <text x="${width / 2}" y="${height / 2 + 35}" fill="#ffffff" font-family="-apple-system,BlinkMacSystemFont,Inter,sans-serif" font-size="14" font-weight="600" text-anchor="middle" opacity="0.95">${title}</text>
            </svg>`;

            this.src = `data:image/svg+xml;charset=utf-8,${encodeURIComponent(svg)}`;
            this.classList.add('img-fallback-loaded');
        }, { once: true });
    });
});
