import './bootstrap';

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}

window.toggleSampahKitaTheme = function () {
    const isDark = document.documentElement.classList.toggle('theme-dark');
    try {
        localStorage.setItem('sampahkita-theme', isDark ? 'dark' : 'light');
    } catch (_) {}

    document.querySelector('[data-theme-toggle]')?.setAttribute('aria-pressed', String(isDark));
};

document.querySelector('[data-theme-toggle]')?.setAttribute(
    'aria-pressed',
    String(document.documentElement.classList.contains('theme-dark')),
);

document.querySelectorAll('.alert').forEach((alert) => {
    const isError = alert.classList.contains('alert-error');
    alert.setAttribute('role', isError ? 'alert' : 'status');
    alert.setAttribute('aria-live', isError ? 'assertive' : 'polite');
    alert.setAttribute('aria-atomic', 'true');
});

document.querySelectorAll('form').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (form.dataset.noLoading === 'true' || ! form.checkValidity()) return;

        const button = event.submitter || form.querySelector('button[type="submit"]');
        if (! button || button.disabled) return;

        button.classList.add('is-loading');
        button.disabled = true;
        button.setAttribute('aria-label', 'Sedang diproses, mohon tunggu');
        form.setAttribute('aria-busy', 'true');

        const label = Array.from(button.childNodes).find((node) => node.nodeType === Node.TEXT_NODE && node.textContent.trim());
        if (label) label.textContent = ' Memproses… ';
    });
});

document.querySelectorAll('input[type="password"]').forEach((input) => {
    if (/pin/i.test(input.name)) return;

    const wrapper = document.createElement('span');
    wrapper.className = 'password-control';
    input.parentNode.insertBefore(wrapper, input);
    wrapper.append(input);

    const toggle = document.createElement('button');
    toggle.className = 'password-toggle';
    toggle.type = 'button';
    toggle.setAttribute('aria-label', 'Tampilkan kata sandi');
    toggle.setAttribute('aria-pressed', 'false');
    toggle.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.7"/></svg>';

    toggle.addEventListener('click', () => {
        const isVisible = input.type === 'text';
        input.type = isVisible ? 'password' : 'text';
        toggle.setAttribute('aria-pressed', String(! isVisible));
        toggle.setAttribute('aria-label', isVisible ? 'Tampilkan kata sandi' : 'Sembunyikan kata sandi');
        toggle.innerHTML = isVisible
            ? '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.7"/></svg>'
            : '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 6.1A10.6 10.6 0 0 1 12 6c6.1 0 9.5 6 9.5 6a16 16 0 0 1-3 3.5M6.2 6.3C3.8 8 2.5 12 2.5 12s3.4 6 9.5 6c1.1 0 2.1-.2 3-.5"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>';
    });

    wrapper.append(toggle);
});

const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

document.querySelectorAll('[data-photo-carousel]').forEach((carousel) => {
    const slides = Array.from(carousel.querySelectorAll('[data-carousel-slide]'));
    const dots = Array.from(carousel.querySelectorAll('[data-carousel-dot]'));
    const counter = carousel.querySelector('[data-carousel-counter]');
    const previousButton = carousel.querySelector('[data-carousel-previous]');
    const nextButton = carousel.querySelector('[data-carousel-next]');
    const rotationButton = carousel.querySelector('[data-carousel-rotation]');

    if (slides.length < 2 || ! counter || ! previousButton || ! nextButton) return;

    let activeIndex = Math.max(0, slides.findIndex((slide) => slide.classList.contains('is-active')));
    let swipeStart = null;
    let autoplayPaused = reducedMotion;
    let pointerInside = false;
    let autoplayTimer = null;

    const updateRotationButton = () => {
        if (! rotationButton) return;
        rotationButton.textContent = autoplayPaused ? '▶' : 'Ⅱ';
        rotationButton.setAttribute('aria-label', autoplayPaused ? 'Putar otomatis' : 'Jeda putar otomatis');
        rotationButton.setAttribute('aria-pressed', String(autoplayPaused));
    };

    const scheduleAutoplay = () => {
        window.clearTimeout(autoplayTimer);
        autoplayTimer = null;

        if (reducedMotion || autoplayPaused || pointerInside || document.hidden) return;

        autoplayTimer = window.setTimeout(() => {
            updateSlide(activeIndex + 1);
        }, 5000);
    };

    const updateSlide = (index) => {
        activeIndex = (index + slides.length) % slides.length;

        slides.forEach((slide, slideIndex) => {
            const isActive = slideIndex === activeIndex;
            slide.classList.toggle('is-active', isActive);
            slide.setAttribute('aria-hidden', String(! isActive));
        });

        dots.forEach((dot, dotIndex) => {
            dot.setAttribute('aria-pressed', String(dotIndex === activeIndex));
        });

        counter.textContent = `${String(activeIndex + 1).padStart(2, '0')} / ${String(slides.length).padStart(2, '0')}`;
        scheduleAutoplay();
    };

    previousButton.addEventListener('click', () => {
        updateSlide(activeIndex - 1);
    });

    nextButton.addEventListener('click', () => {
        updateSlide(activeIndex + 1);
    });

    dots.forEach((dot) => {
        dot.addEventListener('click', () => {
            updateSlide(Number(dot.dataset.carouselDot));
        });
    });

    if (rotationButton) {
        rotationButton.hidden = reducedMotion;
        rotationButton.addEventListener('click', () => {
            autoplayPaused = ! autoplayPaused;
            updateRotationButton();
            scheduleAutoplay();
        });
    }

    carousel.addEventListener('pointerenter', () => {
        pointerInside = true;
        scheduleAutoplay();
    });

    carousel.addEventListener('pointerleave', () => {
        pointerInside = false;
        scheduleAutoplay();
    });

    carousel.addEventListener('focusin', () => {
        autoplayPaused = true;
        updateRotationButton();
        scheduleAutoplay();
    });

    document.addEventListener('visibilitychange', scheduleAutoplay);

    carousel.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowLeft') {
            event.preventDefault();
            updateSlide(activeIndex - 1);
        } else if (event.key === 'ArrowRight') {
            event.preventDefault();
            updateSlide(activeIndex + 1);
        }
    });

    carousel.addEventListener('pointerdown', (event) => {
        if (event.pointerType !== 'touch' || (event.target instanceof Element && event.target.closest('button'))) return;
        swipeStart = { x: event.clientX, y: event.clientY };
    }, { passive: true });

    carousel.addEventListener('pointerup', (event) => {
        if (! swipeStart) return;

        const deltaX = event.clientX - swipeStart.x;
        const deltaY = event.clientY - swipeStart.y;
        swipeStart = null;

        if (Math.abs(deltaX) < 45 || Math.abs(deltaX) <= Math.abs(deltaY)) return;

        updateSlide(activeIndex + (deltaX < 0 ? 1 : -1));
    });

    carousel.addEventListener('pointercancel', () => {
        swipeStart = null;
    });

    updateRotationButton();
    updateSlide(activeIndex);
});

if (! reducedMotion && 'IntersectionObserver' in window) {
    const revealObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach((entry) => {
            if (! entry.isIntersecting) return;

            entry.target.classList.add('is-revealed');
            observer.unobserve(entry.target);
        });
    }, {
        threshold: 0.08,
        rootMargin: '0px 0px -16px',
    });

    document.querySelectorAll('[data-reveal]').forEach((element, index) => {
        element.style.animationDelay = `${(index % 4) * 35}ms`;
        revealObserver.observe(element);
    });
} else {
    document.querySelectorAll('[data-reveal]').forEach((element) => {
        element.classList.add('is-revealed');
    });
}

document.querySelectorAll('a[href^="#"]').forEach((link) => {
    link.addEventListener('click', (event) => {
        const targetId = link.getAttribute('href');
        if (! targetId || targetId === '#') return;

        const target = document.querySelector(targetId);
        if (! target) return;

        event.preventDefault();
        target.scrollIntoView({
            behavior: reducedMotion ? 'auto' : 'smooth',
            block: 'start',
        });
    });
});

const parallaxScene = document.querySelector('[data-parallax-scene]');
const supportsParallax = ! reducedMotion
    && window.matchMedia('(min-width: 761px) and (pointer: fine)').matches;

if (parallaxScene && supportsParallax) {
    let parallaxFrame = 0;

    let currentOffset = 0;
    let targetOffset = 0;

    const animateParallax = () => {
        currentOffset += (targetOffset - currentOffset) * 0.16;
        if (Math.abs(targetOffset - currentOffset) < 0.08) currentOffset = targetOffset;
        parallaxScene.style.setProperty('--scene-parallax-y', `${currentOffset.toFixed(2)}px`);

        if (currentOffset !== targetOffset) {
            parallaxFrame = window.requestAnimationFrame(animateParallax);
        } else {
            parallaxFrame = 0;
        }
    };

    const updateParallax = () => {
        const bounds = parallaxScene.getBoundingClientRect();
        const distanceFromCenter = (bounds.top + bounds.height / 2 - window.innerHeight / 2) / window.innerHeight;
        targetOffset = Math.max(-1, Math.min(1, distanceFromCenter)) * -14;

        if (! parallaxFrame) parallaxFrame = window.requestAnimationFrame(animateParallax);
    };

    const requestParallaxUpdate = () => {
        if (parallaxFrame) return;
        parallaxFrame = window.requestAnimationFrame(updateParallax);
    };

    parallaxScene.classList.add('has-parallax');
    requestParallaxUpdate();
    window.addEventListener('scroll', requestParallaxUpdate, { passive: true });
    window.addEventListener('resize', requestParallaxUpdate, { passive: true });
}
