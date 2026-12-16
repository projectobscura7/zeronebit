import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

export function initReveal(root, { motionAllowed }) {
    if (!motionAllowed()) {
        return undefined;
    }

    const headings = Array.from(root.querySelectorAll('[data-hx-reveal-heading]'));
    const cards = Array.from(root.querySelectorAll('[data-hx-reveal]'));

    if (!headings.length && !cards.length) {
        return undefined;
    }

    const headingParts = [];

    headings.forEach((heading) => {
        const parts = heading.querySelectorAll('[data-hx-reveal-part]');
        const targets = parts.length ? Array.from(parts) : [heading];

        headingParts.push(...targets);
        gsap.set(targets, { opacity: 0, y: 18 });

        ScrollTrigger.create({
            trigger: heading,
            start: 'top 86%',
            once: true,
            onEnter: () => {
                gsap.to(targets, {
                    opacity: 1,
                    y: 0,
                    duration: 0.7,
                    ease: 'power3.out',
                    stagger: 0.08,
                    overwrite: true,
                    onComplete: () => gsap.set(targets, { clearProps: 'transform' }),
                });
            },
        });
    });

    if (cards.length) {
        gsap.set(cards, { opacity: 0, y: 28, scale: 0.98 });

        ScrollTrigger.batch(cards, {
            start: 'top 90%',
            once: true,
            onEnter: (batch) => {
                gsap.to(batch, {
                    opacity: 1,
                    y: 0,
                    scale: 1,
                    duration: 0.7,
                    ease: 'power2.out',
                    stagger: 0.06,
                    overwrite: true,
                    onComplete: () => {
                        const clearable = batch.filter(
                            (element) => !element.hasAttribute('data-hx-tilt')
                        );

                        if (clearable.length) {
                            gsap.set(clearable, { clearProps: 'transform' });
                        }
                    },
                });
            },
        });
    }

    return () => {
        gsap.set([...headingParts, ...cards], { clearProps: 'opacity,transform' });
    };
}
