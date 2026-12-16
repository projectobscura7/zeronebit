import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

export function initCounters(root, { motionAllowed }) {
    if (!motionAllowed()) {
        return undefined;
    }

    const elements = Array.from(root.querySelectorAll('[data-count]')).filter(
        (element) => !element.hasAttribute('data-count-skip')
    );

    if (!elements.length) {
        return undefined;
    }

    const tweens = [];

    elements.forEach((element) => {
        const target = Number.parseInt(element.dataset.count, 10);

        if (!Number.isFinite(target)) {
            return;
        }

        const state = { value: 0 };
        element.textContent = '0';

        const tween = gsap.to(state, {
            value: target,
            duration: 1.6,
            ease: 'power2.out',
            paused: true,
            onUpdate: () => {
                element.textContent = Math.round(state.value).toLocaleString();
            },
            onComplete: () => {
                element.textContent = target.toLocaleString();
            },
        });

        tweens.push(tween);

        ScrollTrigger.create({
            trigger: element,
            start: 'top 88%',
            once: true,
            onEnter: () => tween.play(),
        });
    });

    return () => {
        tweens.forEach((tween) => tween.kill());
        elements.forEach((element) => {
            const target = Number.parseInt(element.dataset.count, 10);
            if (Number.isFinite(target)) {
                element.textContent = target.toLocaleString();
            }
        });
    };
}
