import { gsap } from 'gsap';

const FINE_POINTER = '(hover: hover) and (pointer: fine)';

export function initTilt(root, { motionAllowed }) {
    if (!motionAllowed() || !window.matchMedia(FINE_POINTER).matches) {
        return undefined;
    }

    const targets = Array.from(root.querySelectorAll('[data-hx-tilt]'));
    const cleanups = [];

    targets.forEach((element) => {
        gsap.set(element, { transformPerspective: 900, transformStyle: 'preserve-3d' });

        const rotationX = gsap.quickTo(element, 'rotationX', {
            duration: 0.35,
            ease: 'power2.out',
        });
        const rotationY = gsap.quickTo(element, 'rotationY', {
            duration: 0.35,
            ease: 'power2.out',
        });

        const onPointerMove = (event) => {
            const rect = element.getBoundingClientRect();
            const x = (event.clientX - rect.left) / rect.width - 0.5;
            const y = (event.clientY - rect.top) / rect.height - 0.5;

            rotationX(y * -6);
            rotationY(x * 8);
        };

        const onPointerLeave = () => {
            rotationX(0);
            rotationY(0);
        };

        element.addEventListener('pointermove', onPointerMove);
        element.addEventListener('pointerleave', onPointerLeave);

        cleanups.push(() => {
            element.removeEventListener('pointermove', onPointerMove);
            element.removeEventListener('pointerleave', onPointerLeave);
            gsap.set(element, { clearProps: 'transform' });
        });
    });

    return () => cleanups.forEach((fn) => fn());
}
