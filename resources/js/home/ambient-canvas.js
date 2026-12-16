const COLORS = ['0, 255, 157', '34, 211, 238', '167, 139, 250', '250, 204, 21'];
const FRAME_INTERVAL = 33;

function createSprite(color) {
    const sprite = document.createElement('canvas');
    sprite.width = 64;
    sprite.height = 64;

    const context = sprite.getContext('2d');
    if (!context) {
        return null;
    }

    const gradient = context.createRadialGradient(32, 32, 0, 32, 32, 32);
    gradient.addColorStop(0, `rgba(${color}, 0.95)`);
    gradient.addColorStop(0.3, `rgba(${color}, 0.4)`);
    gradient.addColorStop(1, `rgba(${color}, 0)`);

    context.fillStyle = gradient;
    context.fillRect(0, 0, 64, 64);

    return sprite;
}

export function initAmbient(root, { motionAllowed }) {
    const canvas = root.querySelector('[data-hx-ambient]');

    if (!canvas || navigator.connection?.saveData) {
        return undefined;
    }

    const context = canvas.getContext('2d');

    if (!context) {
        return undefined;
    }

    const hero = canvas.closest('[data-hx-hero]') || canvas.parentElement;
    const reduced = !motionAllowed();
    const sprites = COLORS.map(createSprite).filter(Boolean);

    let width = 0;
    let height = 0;
    let particles = [];
    let frame = 0;
    let lastFrame = 0;
    let running = false;
    let inView = true;

    const seed = () => {
        const target = Math.max(18, Math.min(48, Math.round(width / 28)));

        particles = Array.from({ length: target }, () => ({
            x: Math.random() * width,
            y: Math.random() * height,
            radius: 0.8 + Math.random() * 2.4,
            velocityX: (Math.random() - 0.5) * 0.18,
            velocityY: -0.08 - Math.random() * 0.22,
            alpha: 0.18 + Math.random() * 0.45,
            sprite: Math.floor(Math.random() * sprites.length),
            phase: Math.random() * Math.PI * 2,
            speed: 0.001 + Math.random() * 0.002,
        }));
    };

    const draw = () => {
        context.clearRect(0, 0, width, height);
        context.globalCompositeOperation = 'lighter';

        particles.forEach((particle) => {
            if (running) {
                particle.x += particle.velocityX;
                particle.y += particle.velocityY;
                particle.phase += particle.speed * 16;

                if (particle.y < -12) {
                    particle.y = height + 12;
                    particle.x = Math.random() * width;
                }
                if (particle.x < -12) {
                    particle.x = width + 12;
                }
                if (particle.x > width + 12) {
                    particle.x = -12;
                }
            }

            const twinkle = 0.7 + Math.sin(particle.phase) * 0.3;
            const sprite = sprites[particle.sprite];
            const size = particle.radius * 6;

            context.globalAlpha = particle.alpha * twinkle;

            if (sprite) {
                context.drawImage(
                    sprite,
                    particle.x - size / 2,
                    particle.y - size / 2,
                    size,
                    size
                );
            }
        });

        context.globalAlpha = 1;
        context.globalCompositeOperation = 'source-over';
    };

    const loop = (time) => {
        if (!running) {
            return;
        }

        frame = requestAnimationFrame(loop);

        if (time - lastFrame < FRAME_INTERVAL) {
            return;
        }

        lastFrame = time;
        draw();
    };

    const start = () => {
        if (reduced) {
            draw();
            return;
        }

        if (running) {
            return;
        }

        running = true;
        lastFrame = 0;
        frame = requestAnimationFrame(loop);
    };

    const stop = () => {
        running = false;

        if (frame) {
            cancelAnimationFrame(frame);
            frame = 0;
        }
    };

    const resize = () => {
        const rect = canvas.getBoundingClientRect();

        width = rect.width;
        height = rect.height;

        if (!width || !height) {
            return;
        }

        const ratio = Math.min(window.devicePixelRatio || 1, 1.5);
        canvas.width = Math.round(width * ratio);
        canvas.height = Math.round(height * ratio);
        context.setTransform(ratio, 0, 0, ratio, 0, 0);

        seed();
        draw();
    };

    const resizeObserver = new ResizeObserver(() => resize());
    resizeObserver.observe(canvas);

    const intersectionObserver = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                inView = entry.isIntersecting;

                if (inView && !document.hidden) {
                    start();
                } else {
                    stop();
                }
            });
        },
        { threshold: 0 }
    );

    if (hero) {
        intersectionObserver.observe(hero);
    }

    const onVisibilityChange = () => {
        if (document.hidden) {
            stop();
        } else if (inView) {
            start();
        }
    };

    document.addEventListener('visibilitychange', onVisibilityChange);

    resize();
    start();

    return () => {
        stop();
        resizeObserver.disconnect();
        intersectionObserver.disconnect();
        document.removeEventListener('visibilitychange', onVisibilityChange);
    };
}
