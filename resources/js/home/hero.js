import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

const FINE_POINTER = '(hover: hover) and (pointer: fine)';

export function initHero(root, { motionAllowed }) {
    const hero = root.querySelector('[data-hx-hero]');

    if (!hero || !motionAllowed()) {
        return undefined;
    }

    const copyItems = hero.querySelectorAll('[data-hx-hero-item]');
    const stage = hero.querySelector('[data-hx-hero-stage]');
    const floaters = hero.querySelectorAll('[data-hx-hero-float]');
    const mesh = hero.querySelectorAll('[data-hx-mesh]');

    if (stage) {
        gsap.set(stage, { transformPerspective: 1200, transformStyle: 'preserve-3d' });
    }

    const timeline = gsap.timeline({ defaults: { ease: 'power3.out' } });

    if (copyItems.length) {
        timeline.from(copyItems, { y: 18, duration: 0.75, stagger: 0.08 }, 0);
    }

    if (stage) {
        timeline.from(stage, { opacity: 0, scale: 0.9, rotateY: -10, duration: 1.1 }, 0.2);
    }

    if (floaters.length) {
        timeline.from(floaters, { opacity: 0, y: 24, duration: 0.9, stagger: 0.1 }, 0.5);
    }

    const parallaxTweens = [];

    if (stage) {
        parallaxTweens.push(
            gsap.to(stage, {
                yPercent: -8,
                ease: 'none',
                scrollTrigger: {
                    trigger: hero,
                    start: 'top top',
                    end: 'bottom top',
                    scrub: 0.6,
                },
            })
        );
    }

    if (mesh.length) {
        parallaxTweens.push(
            gsap.to(mesh, {
                yPercent: 12,
                ease: 'none',
                scrollTrigger: {
                    trigger: hero,
                    start: 'top top',
                    end: 'bottom top',
                    scrub: 0.8,
                },
            })
        );
    }

    let removePointerTilt = () => {};

    if (stage && window.matchMedia(FINE_POINTER).matches) {
        const rotationX = gsap.quickTo(stage, 'rotationX', { duration: 0.6, ease: 'power2.out' });
        const rotationY = gsap.quickTo(stage, 'rotationY', { duration: 0.6, ease: 'power2.out' });

        const onPointerMove = (event) => {
            const rect = hero.getBoundingClientRect();
            const x = (event.clientX - rect.left) / rect.width - 0.5;
            const y = (event.clientY - rect.top) / rect.height - 0.5;

            rotationX(y * -10);
            rotationY(x * 14);
        };

        const onPointerLeave = () => {
            rotationX(0);
            rotationY(0);
        };

        hero.addEventListener('pointermove', onPointerMove);
        hero.addEventListener('pointerleave', onPointerLeave);

        removePointerTilt = () => {
            hero.removeEventListener('pointermove', onPointerMove);
            hero.removeEventListener('pointerleave', onPointerLeave);
            rotationX(0);
            rotationY(0);
        };
    }

    return () => {
        removePointerTilt();
        timeline.kill();
        parallaxTweens.forEach((tween) => {
            tween.scrollTrigger?.kill();
            tween.kill();
        });
        if (stage) {
            gsap.set(stage, { clearProps: 'transform,opacity' });
        }
        if (copyItems.length) {
            gsap.set(copyItems, { clearProps: 'transform,opacity' });
        }
        if (floaters.length) {
            gsap.set(floaters, { clearProps: 'transform,opacity' });
        }
    };
}
