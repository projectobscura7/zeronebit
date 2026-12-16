import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { initAmbient } from './home/ambient-canvas';
import { initCarousel } from './home/carousel';
import { initCounters } from './home/counters';
import { initHero } from './home/hero';
import { initReveal } from './home/reveal';
import { initTilt } from './home/tilt';

gsap.registerPlugin(ScrollTrigger);

const ROOT_SELECTOR = '[data-hx-home]';
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

// Drop-in group modules: resources/js/home/groups/{slug}.js
// Each module may export init(section, { root }) and return a cleanup function.
const groupModules = import.meta.glob('./home/groups/*.js', { eager: true });

let teardown = null;

function safe(label, fn) {
    try {
        return fn();
    } catch (error) {
        console.warn(`[hx] ${label} failed to initialise`, error);
        return undefined;
    }
}

function initGroupModules(root) {
    const cleanups = [];

    Object.entries(groupModules).forEach(([path, module]) => {
        const slug = path.split('/').pop()?.replace(/\.js$/, '');
        const section = slug ? root.querySelector(`[data-hx-group="${slug}"]`) : null;

        if (!section || typeof module.init !== 'function') {
            return;
        }

        const cleanup = safe(`group:${slug}`, () => module.init(section, { root }));

        if (typeof cleanup === 'function') {
            cleanups.push(cleanup);
        }
    });

    return () => cleanups.reverse().forEach((fn) => safe('group cleanup', fn));
}

function initNewsletter(root) {
    const form = root.querySelector('[data-hx-newsletter]');
    if (!form) {
        return undefined;
    }

    const status = form.querySelector('[data-hx-newsletter-status]');

    const onSubmit = (event) => {
        event.preventDefault();
        if (!status) {
            return;
        }
        status.textContent = 'Coming soon — we are still wiring up the newsletter.';
        status.classList.add('is-visible');
    };

    form.addEventListener('submit', onSubmit);

    return () => form.removeEventListener('submit', onSubmit);
}

function boot() {
    const root = document.querySelector(ROOT_SELECTOR);
    if (!root || window.__hxHome) {
        return;
    }

    const motionAllowed = () => !reducedMotion.matches;
    const cleanups = [];
    const add = (value) => {
        if (typeof value === 'function') {
            cleanups.push(value);
        }
    };

    add(safe('newsletter', () => initNewsletter(root)));

    const ctx = gsap.context(() => {
        add(safe('counters', () => initCounters(root, { motionAllowed })));
        add(safe('reveal', () => initReveal(root, { motionAllowed })));
        add(safe('hero', () => initHero(root, { motionAllowed })));
        add(safe('tilt', () => initTilt(root, { motionAllowed })));
        add(safe('carousel', () => initCarousel(root, { motionAllowed })));
        add(safe('ambient', () => initAmbient(root, { motionAllowed })));
        add(safe('group-modules', () => initGroupModules(root)));
    }, root);

    const refresh = () => safe('refresh', () => ScrollTrigger.refresh());

    if (document.fonts?.ready) {
        document.fonts.ready.then(refresh);
    }

    window.addEventListener('load', refresh, { once: true });

    const onMotionPreferenceChange = () => {
        destroy();
        boot();
    };
    reducedMotion.addEventListener('change', onMotionPreferenceChange);

    teardown = () => {
        reducedMotion.removeEventListener('change', onMotionPreferenceChange);
        window.removeEventListener('load', refresh);
        cleanups.reverse().forEach((fn) => safe('cleanup', fn));
        ctx.revert();
    };

    window.__hxHome = { destroy };
}

function destroy() {
    if (!teardown) {
        return;
    }

    teardown();
    teardown = null;
    delete window.__hxHome;
}

document.addEventListener('livewire:navigate', destroy);
document.addEventListener('livewire:navigated', () => {
    if (document.querySelector(ROOT_SELECTOR)) {
        boot();
    }
});

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot, { once: true });
} else {
    boot();
}
