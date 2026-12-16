import { gsap } from 'gsap';

const AUTO_ADVANCE_MS = 5500;
const SWIPE_THRESHOLD = 40;

export function initCarousel(root, { motionAllowed }) {
    const cleanups = [];

    root.querySelectorAll('[data-hx-carousel]').forEach((carousel) => {
        const count = Number.parseInt(carousel.dataset.hxCount, 10) || 0;
        const viewport = carousel.querySelector('[data-hx-viewport]');
        const track = carousel.querySelector('[data-hx-track]');

        if (!viewport || !track || count < 1) {
            return;
        }

        const slides = Array.from(track.children);

        if (slides.length < count) {
            return;
        }

        const hasClones = slides.length >= count * 2;
        const previousButton = carousel.querySelector('[data-hx-prev]');
        const nextButton = carousel.querySelector('[data-hx-next]');
        const pauseButton = carousel.querySelector('[data-hx-pause]');
        const pauseLabel = carousel.querySelector('[data-hx-pause-label]');
        const indicators = Array.from(carousel.querySelectorAll('[data-hx-goto]'));
        const liveRegion = carousel.querySelector('[data-hx-live]');

        let logicalIndex = 0;
        let physicalIndex = 0;
        let step = 0;
        let timer = null;
        let activeTween = null;
        let manualPaused = false;
        let hoverPaused = false;
        let focusPaused = false;
        let inView = true;
        let dragging = false;
        let didDrag = false;
        let startX = 0;
        let startY = 0;
        let resizeFrame = 0;

        carousel.classList.add('is-ready');

        const measure = () => {
            step = slides[0]?.offsetWidth || viewport.clientWidth || 1;
        };

        const setTrackPosition = (physical, onComplete) => {
            physicalIndex = physical;

            if (activeTween) {
                activeTween.kill();
                activeTween = null;
            }

            if (!motionAllowed()) {
                gsap.set(track, { x: -physical * step });
                onComplete?.();
                return;
            }

            activeTween = gsap.to(track, {
                x: -physical * step,
                duration: 0.72,
                ease: 'power3.inOut',
                overwrite: true,
                onComplete: () => {
                    activeTween = null;
                    onComplete?.();
                },
            });
        };

        const updateIndicators = () => {
            indicators.forEach((indicator, index) => {
                const active = index === logicalIndex;
                indicator.classList.toggle('is-active', active);
                indicator.setAttribute('aria-current', active ? 'true' : 'false');
            });
        };

        const announce = () => {
            if (!liveRegion) {
                return;
            }

            const label = indicators[logicalIndex]?.textContent?.trim() || '';
            liveRegion.textContent = label
                ? `${label} — slide ${logicalIndex + 1} of ${count}`
                : `Slide ${logicalIndex + 1} of ${count}`;
        };

        const moveTo = (requestedIndex, { announceChange = true } = {}) => {
            const target = ((requestedIndex % count) + count) % count;

            if (!hasClones) {
                logicalIndex = target;
                setTrackPosition(target);
                updateIndicators();
                if (announceChange) {
                    announce();
                }
                return;
            }

            if (target === 0 && logicalIndex === count - 1 && physicalIndex === count - 1) {
                logicalIndex = 0;
                setTrackPosition(count, () => {
                    physicalIndex = 0;
                    gsap.set(track, { x: 0 });
                });
            } else if (target === count - 1 && logicalIndex === 0 && physicalIndex === 0) {
                logicalIndex = count - 1;
                physicalIndex = count * 2 - 1;
                gsap.set(track, { x: -physicalIndex * step });
                setTrackPosition(count - 1);
            } else {
                logicalIndex = target;
                setTrackPosition(target);
            }

            updateIndicators();

            if (announceChange) {
                announce();
            }
        };

        const isPaused = () =>
            manualPaused || hoverPaused || focusPaused || !inView || dragging || document.hidden;

        const clearTimer = () => {
            if (timer) {
                clearTimeout(timer);
                timer = null;
            }
        };

        const schedule = () => {
            clearTimer();

            if (!motionAllowed() || count < 2 || manualPaused) {
                return;
            }

            timer = setTimeout(() => {
                timer = null;

                if (!isPaused()) {
                    moveTo(logicalIndex + 1, { announceChange: false });
                }

                schedule();
            }, AUTO_ADVANCE_MS);
        };

        const restart = () => {
            clearTimer();
            schedule();
        };

        const onPauseToggle = () => {
            manualPaused = !manualPaused;
            pauseButton?.setAttribute('aria-pressed', String(manualPaused));

            if (pauseLabel) {
                pauseLabel.textContent = manualPaused ? 'Play' : 'Pause';
            }

            pauseButton?.setAttribute(
                'aria-label',
                manualPaused ? 'Resume slideshow' : 'Pause slideshow'
            );

            restart();
        };

        const onPrevious = () => {
            moveTo(logicalIndex - 1);
            restart();
        };

        const onNext = () => {
            moveTo(logicalIndex + 1);
            restart();
        };

        const onIndicatorClick = (event) => {
            const index = Number.parseInt(event.currentTarget.dataset.hxGoto, 10);

            if (!Number.isFinite(index)) {
                return;
            }

            moveTo(index);
            restart();
        };

        const onMouseEnter = () => {
            hoverPaused = true;
            clearTimer();
        };

        const onMouseLeave = () => {
            hoverPaused = false;
            schedule();
        };

        const onFocusIn = () => {
            focusPaused = true;
            clearTimer();
        };

        const onFocusOut = (event) => {
            if (!carousel.contains(event.relatedTarget)) {
                focusPaused = false;
                schedule();
            }
        };

        const onVisibilityChange = () => {
            if (document.hidden) {
                clearTimer();
            } else {
                schedule();
            }
        };

        const onPointerDown = (event) => {
            if (event.pointerType === 'mouse' && event.button !== 0) {
                return;
            }

            dragging = true;
            didDrag = false;
            startX = event.clientX;
            startY = event.clientY;
            clearTimer();
        };

        const onPointerMove = (event) => {
            if (!dragging) {
                return;
            }

            const deltaX = event.clientX - startX;
            const deltaY = event.clientY - startY;

            if (Math.abs(deltaX) > 10 && Math.abs(deltaX) > Math.abs(deltaY)) {
                didDrag = true;
            }
        };

        const onPointerUp = (event) => {
            if (!dragging) {
                return;
            }

            dragging = false;

            const deltaX = event.clientX - startX;
            const deltaY = event.clientY - startY;

            if (Math.abs(deltaX) > SWIPE_THRESHOLD && Math.abs(deltaX) > Math.abs(deltaY)) {
                moveTo(deltaX < 0 ? logicalIndex + 1 : logicalIndex - 1);
            }

            setTimeout(() => {
                didDrag = false;
            }, 0);

            schedule();
        };

        const onClickCapture = (event) => {
            if (!didDrag) {
                return;
            }

            event.preventDefault();
            event.stopPropagation();
            didDrag = false;
        };

        const onKeyDown = (event) => {
            if (event.key === 'ArrowLeft') {
                event.preventDefault();
                moveTo(logicalIndex - 1);
                restart();
            } else if (event.key === 'ArrowRight') {
                event.preventDefault();
                moveTo(logicalIndex + 1);
                restart();
            }
        };

        const resizeObserver = new ResizeObserver(() => {
            cancelAnimationFrame(resizeFrame);
            resizeFrame = requestAnimationFrame(() => {
                if (activeTween) {
                    activeTween.kill();
                    activeTween = null;
                }

                measure();
                logicalIndex = ((logicalIndex % count) + count) % count;
                physicalIndex = logicalIndex;
                gsap.set(track, { x: -physicalIndex * step });
            });
        });

        const intersectionObserver = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    inView = entry.isIntersecting && entry.intersectionRatio >= 0.15;

                    if (inView) {
                        schedule();
                    } else {
                        clearTimer();
                    }
                });
            },
            { threshold: [0, 0.15, 0.5] }
        );

        previousButton?.addEventListener('click', onPrevious);
        nextButton?.addEventListener('click', onNext);
        pauseButton?.addEventListener('click', onPauseToggle);
        indicators.forEach((indicator) => indicator.addEventListener('click', onIndicatorClick));
        carousel.addEventListener('mouseenter', onMouseEnter);
        carousel.addEventListener('mouseleave', onMouseLeave);
        carousel.addEventListener('focusin', onFocusIn);
        carousel.addEventListener('focusout', onFocusOut);
        carousel.addEventListener('keydown', onKeyDown);
        viewport.addEventListener('pointerdown', onPointerDown);
        viewport.addEventListener('click', onClickCapture, true);
        window.addEventListener('pointermove', onPointerMove);
        window.addEventListener('pointerup', onPointerUp);
        document.addEventListener('visibilitychange', onVisibilityChange);

        resizeObserver.observe(viewport);
        intersectionObserver.observe(carousel);

        measure();
        gsap.set(track, { x: 0 });
        updateIndicators();
        schedule();

        cleanups.push(() => {
            clearTimer();
            cancelAnimationFrame(resizeFrame);
            if (activeTween) {
                activeTween.kill();
            }

            previousButton?.removeEventListener('click', onPrevious);
            nextButton?.removeEventListener('click', onNext);
            pauseButton?.removeEventListener('click', onPauseToggle);
            indicators.forEach((indicator) =>
                indicator.removeEventListener('click', onIndicatorClick)
            );
            carousel.removeEventListener('mouseenter', onMouseEnter);
            carousel.removeEventListener('mouseleave', onMouseLeave);
            carousel.removeEventListener('focusin', onFocusIn);
            carousel.removeEventListener('focusout', onFocusOut);
            carousel.removeEventListener('keydown', onKeyDown);
            viewport.removeEventListener('pointerdown', onPointerDown);
            viewport.removeEventListener('click', onClickCapture, true);
            window.removeEventListener('pointermove', onPointerMove);
            window.removeEventListener('pointerup', onPointerUp);
            document.removeEventListener('visibilitychange', onVisibilityChange);

            resizeObserver.disconnect();
            intersectionObserver.disconnect();

            carousel.classList.remove('is-ready');
            gsap.set(track, { clearProps: 'transform' });
        });
    });

    return () => cleanups.forEach((fn) => fn());
}
