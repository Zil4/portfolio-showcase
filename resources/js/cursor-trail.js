// Local Blade adaptation of CursorDotTrail (Framer revision iLyzK205nNCuHNDP5Nsc).
const reduced = matchMedia('(prefers-reduced-motion: reduce)');
const contrast = matchMedia('(forced-colors: active)');
const toggle = document.querySelector('#trail-toggle');
const trail = document.createElement('canvas');
trail.className = 'cursor-trail';
trail.setAttribute('aria-hidden', 'true');
const pen = trail.getContext('2d');

if (pen) {
    let enabled = !reduced.matches && !contrast.matches;

    function updateToggle() {
        if (!toggle) return;
        toggle.hidden = contrast.matches;
        toggle.setAttribute('aria-pressed', String(enabled));
        toggle.querySelector('span').textContent = enabled ? 'Aktif' : 'Nonaktif';
    }

    function applyPreferences() {
        enabled = !reduced.matches && !contrast.matches;
        reset();
        updateToggle();
    }

    toggle?.addEventListener('click', () => {
        enabled = !enabled && !contrast.matches;
        reset();
        updateToggle();
    });
    updateToggle();
    const lifetime = 230;
    const pulseDuration = 340;
    const tau = Math.PI * 2;
    let pulse, onProject, brand;
    const points = [];
    let mouse, dot, frame, previousTime;
    let radius = 4;
    let targetRadius = 4;
    let color;
    let ring = false;

    function reset() {
        cancelAnimationFrame(frame);
        frame = null;
        mouse = null;
        pulse = null;
        points.length = 0;
        trail.remove();
    }

    function start(x, y) {
        const scale = Math.min(window.devicePixelRatio || 1, 2);
        trail.width = Math.round(innerWidth * scale);
        trail.height = Math.round(innerHeight * scale);
        pen.scale(scale, scale);
        document.body.append(trail);
        brand = getComputedStyle(trail).color;
        dot = { x, y, vx: 0, vy: 0 };
        radius = 4;
    }

    function move(event) {
        // Use the actual pointer on laptops that also have a touchscreen.
        if (!enabled || event.pointerType !== 'mouse' || event.buttons) {
            reset();
            return;
        }
        follow(event.clientX, event.clientY, event.target);
    }

    function follow(x, y, element) {
        if (!element || element.closest('input, textarea, select, [contenteditable], dialog, [data-trail="hide"]')) {
            reset();
            return;
        }
        if (!mouse) start(x, y);
        mouse = { x, y };
        ring = !!element.closest('a, button, summary, [role="button"]');
        onProject = !!element.closest('.project-stage');
        targetRadius = onProject ? 23 : ring ? 16 : 4;
        color = element.closest('.contact, .action:not(.secondary), .action:hover, .work-controls [aria-pressed="true"], [data-trail="light"]')
            ? '#ffffff' : brand;
        if (!frame) {
            previousTime = performance.now();
            frame = requestAnimationFrame(draw);
        }
    }

    function arc(x, y, r, start = 0, end = tau) {
        pen.beginPath();
        pen.arc(x, y, r, start, end);
    }

    function sparkle(x, y, size) {
        pen.beginPath();
        pen.moveTo(x, y - size);
        pen.quadraticCurveTo(x, y, x + size * .8, y);
        pen.quadraticCurveTo(x, y, x, y + size);
        pen.quadraticCurveTo(x, y, x - size * .8, y);
        pen.quadraticCurveTo(x, y, x, y - size);
        pen.fill();
    }

    // Follow the curve's normal so the two fine strokes fan out on turns.
    function drawRibbon(time) {
        pen.lineCap = 'butt';
        for (const point of points) {
            const fade = 1 - (time - point.time) / lifetime;
            point.fade = fade;
            point.spread = point.speed * Math.sin(Math.PI * fade) * 11;
        }
        for (const side of [-1, 1, 0]) {
            pen.strokeStyle = side === 1 && color === brand ? '#ff506b' : color;
            let last, midX, midY;
            for (const point of points) {
                const x = point.x + side * point.nx * point.spread;
                const y = point.y + side * point.ny * point.spread;
                if (last) {
                    pen.beginPath();
                    pen.moveTo(midX, midY);
                    const tip = point === points.at(-1);
                    midX = tip ? x : (last.x + x) / 2;
                    midY = tip ? y : (last.y + y) / 2;
                    pen.quadraticCurveTo(last.x, last.y, midX, midY);
                    pen.globalAlpha = point.fade * (side ? .75 * point.speed : .86);
                    pen.lineWidth = side ? 1.15 : .5 + point.fade * (2 + point.speed * 4);
                    pen.stroke();
                } else {
                    midX = x;
                    midY = y;
                }
                last = { x, y };
            }
        }
        pen.lineCap = 'round';
        pen.fillStyle = color;
        for (const point of points) {
            if (!point.spark) continue;
            pen.globalAlpha = Math.sin(Math.PI * point.fade) * .92;
            const offset = point.spark * (10 + (1 - point.fade) * 15);
            sparkle(point.x + point.nx * offset, point.y + point.ny * offset, 4.5 * point.speed);
        }
    }

    function drawPulse(time) {
        const progress = Math.max(0, (time - pulse.time) / pulseDuration);
        if (progress >= 1) {
            pulse = null;
            return;
        }
        const reach = 1 - (1 - progress) ** 3;
        pen.strokeStyle = pen.fillStyle = pulse.color;
        pen.globalAlpha = (1 - progress) ** 2;
        pen.lineWidth = 2;
        arc(pulse.x, pulse.y, 6 + reach * 28);
        pen.stroke();
        for (let i = 0; i < 6; i++) {
            const angle = i * tau / 6 + .4;
            const distance = reach * (i % 2 ? 44 : 36);
            sparkle(pulse.x + Math.cos(angle) * distance, pulse.y + Math.sin(angle) * distance, 4);
        }
    }

    function draw(time) {
        const step = Math.min(2, Math.max(.1, (time - previousTime) / (1000 / 60)));
        previousTime = time;
        const damping = .62 ** step;
        dot.vx = (dot.vx + (mouse.x - dot.x) * .32 * step) * damping;
        dot.vy = (dot.vy + (mouse.y - dot.y) * .32 * step) * damping;
        dot.x += dot.vx * step;
        dot.y += dot.vy * step;
        radius += (targetRadius - radius) * (1 - .74 ** step);
        const moving = Math.hypot(mouse.x - dot.x, mouse.y - dot.y, dot.vx, dot.vy) > .2;
        const speed = Math.hypot(dot.vx, dot.vy);
        const last = points.at(-1);
        if (speed > .3 && (!last || time - last.time >= 7)) {
            const spark = speed > 10 && !points.some(p => p.spark && time - p.time < 48);
            points.push({
                x: dot.x, y: dot.y, time,
                nx: -dot.vy / speed, ny: dot.vx / speed,
                speed: Math.min(1, speed / 24),
                spark: spark ? (Math.floor(time / 50) % 2 ? 1 : -1) : 0,
            });
        }
        while (points.length && time - points[0].time > lifetime) points.shift();

        pen.clearRect(0, 0, innerWidth, innerHeight);
        pen.lineCap = 'round';
        if (points.length) drawRibbon(time);
        if (pulse) drawPulse(time);

        pen.fillStyle = pen.strokeStyle = color;
        pen.globalAlpha = .92;
        pen.lineWidth = 1.6;
        if (onProject) {
            // Four framing marks echo the screenshot viewer.
            for (let i = 0; i < 4; i++) {
                const angle = (i + .5) * tau / 4;
                arc(dot.x, dot.y, radius, angle - .46, angle + .46);
                pen.stroke();
            }
            arc(dot.x, dot.y, 2.5);
            pen.fill();
        } else if (ring) {
            arc(dot.x, dot.y, radius);
            pen.stroke();
        } else {
            pen.save();
            pen.translate(dot.x, dot.y);
            pen.rotate(Math.atan2(dot.vy, dot.vx));
            const stretch = Math.min(1.9, 1 + speed / 36);
            pen.scale(stretch, 1 / Math.sqrt(stretch));
            arc(0, 0, radius);
            pen.fill();
            pen.restore();
        }

        // Stop rendering once the trail has faded and the spring has settled.
        frame = pulse || moving || points.length || Math.abs(targetRadius - radius) > .1
            ? requestAnimationFrame(draw) : null;
    }

    document.addEventListener('pointermove', move, { passive: true });
    document.addEventListener('pointerleave', reset);
    document.addEventListener('pointerdown', event => {
        if (!mouse || event.pointerType !== 'mouse' || event.button !== 0) {
            reset();
            return;
        }
        pulse = { x: event.clientX, y: event.clientY, color, time: performance.now() };
        if (!frame) {
            previousTime = pulse.time;
            frame = requestAnimationFrame(draw);
        }
    });
    document.addEventListener('keydown', reset);
    window.addEventListener('scroll', () => {
        if (mouse) follow(mouse.x, mouse.y, document.elementFromPoint(mouse.x, mouse.y));
    }, { passive: true });
    window.addEventListener('resize', reset);
    window.addEventListener('blur', reset);
    reduced.addEventListener('change', applyPreferences);
    contrast.addEventListener('change', applyPreferences);
}
