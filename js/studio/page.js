/**
 * 3D Studio, part 4 of 4: the page itself. Turning, zooming, opening doors,
 * choosing colours and walking through the details.
 *
 * Nothing is drawn while the car stands still, is out of sight or the tab is hidden.
 */
(() => {
    'use strict';

    const { $, $$, t, isRtl, toast, openModal } = window.Regency;
    const { mat, vector, buildCar, createRenderer } = window.Studio;

    const stage = $('[data-studio]');
    if (!stage) return;

    const canvas = $('[data-studio-canvas]', stage);
    const panel = $('[data-studio-panel]', stage);
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* ================================================================
       Finishes. Each one changes a few materials, see LOOK in renderer.js.
       ================================================================ */
    const PAINTS = {
        'night-black': { paint: [0.0105, 0.0105, 0.0115, 0.36, 0.05, 0, 0, 0], flake: 0.2 },
        'obsidian-black': { paint: [0.004, 0.004, 0.0048, 0.03, 0.05, 0, 1, 0], flake: 0.5 },
        'graphite-grey': { paint: [0.055, 0.057, 0.062, 0.04, 0.05, 0, 1, 0], flake: 1 },
        'polar-white': { paint: [0.46, 0.46, 0.45, 0.04, 0.05, 0, 1, 0], flake: 0.05 },
        'cedar-green': { paint: [0.009, 0.03, 0.02, 0.04, 0.05, 0, 1, 0], flake: 0.9 },
        'desert-sand': { paint: [0.3, 0.235, 0.16, 0.38, 0.05, 0, 0, 0], flake: 0.1 },
    };
    const WHEELS = {
        black: [0.016, 0.016, 0.018, 0.2, 0.06, 0, 0, 0],
        silver: [0.5, 0.505, 0.515, 0.22, 1, 1, 0, 0],
        bronze: [0.2, 0.125, 0.06, 0.3, 1, 1, 0, 0],
    };
    const LEATHERS = {
        black: [0.02, 0.02, 0.021],
        saddle: [0.19, 0.075, 0.03],
        burgundy: [0.085, 0.011, 0.017],
        ivory: [0.44, 0.4, 0.33],
    };

    const DOORS = ['left-front-door', 'right-front-door', 'left-rear-door', 'right-rear-door'];
    const STAGE_COLOR = [13 / 255, 14 / 255, 16 / 255];
    const HOME = { yaw: 0.72, pitch: 0.13, distance: 7.7, target: [0, 1.02, 0] };
    const DRIVER = { eye: [-0.3, 1.49, -0.41], yaw: 0.18, pitch: 0.32 };

    /* ================================================================
       State: what is wanted, and what is on screen while it moves there
       ================================================================ */
    const choice = { paint: 'night-black', wheels: 'black', leather: 'saddle' };
    const wanted = { ...HOME, target: [...HOME.target], open: {}, lamps: 1, inside: 0, zoom: 1 };
    const shown = { ...HOME, target: [...HOME.target], open: {}, lamps: 1, inside: 0, zoom: 1 };
    let turning = !reducedMotion;
    let inside = false;
    let wheelAngle = 0;
    let renderer = null;
    let parts = [];
    let visible = true;
    let frame = 0;
    const SHARP = Math.max(2, Math.min(3, window.devicePixelRatio || 1));
    let quality = 1.5;                  // pixels per page pixel while something moves
    let slow = 0;

    const clamp = (value, low, high) => Math.max(low, Math.min(high, value));

    /** Width covered by the controls when they stand beside the car, 0 when they stand below it. */
    const covered = () => (panel.offsetWidth < canvas.clientWidth * 0.6 && !stage.matches(':fullscreen') ? panel.offsetWidth + 24 : 0);

    /** A narrow screen needs more distance to show the whole car. */
    const fit = () => Math.max(1, 1.42 / ((canvas.clientWidth - covered()) / Math.max(1, canvas.clientHeight)));

    /* ================================================================
       Camera
       ================================================================ */
    const orbit = ({ yaw, pitch, distance, target }) => [
        target[0] + Math.cos(yaw) * Math.cos(pitch) * distance,
        Math.max(0.12, target[1] + Math.sin(pitch) * distance),
        target[2] + Math.sin(yaw) * Math.cos(pitch) * distance,
    ];

    const cameraNow = () => {
        const shift = (covered() / canvas.clientWidth) * (isRtl ? 1 : -1);      // the car stands in the free part
        if (inside) {
            const { yaw, pitch } = shown;
            const eye = DRIVER.eye;
            return {
                eye,
                target: [eye[0] + Math.cos(yaw) * Math.cos(pitch), eye[1] - Math.sin(pitch), eye[2] + Math.sin(yaw) * Math.cos(pitch)],
                fov: 1.12 / shown.zoom,
                shift,
                inside,
            };
        }
        const reach = shown.distance * (shown.close ? Math.max(1, fit() * 0.8) : fit());
        return { eye: orbit({ ...shown, distance: reach }), target: shown.target, fov: 0.5, shift, inside };
    };

    /* ================================================================
       Drawing
       ================================================================ */
    const looks = () => {
        const leather = LEATHERS[choice.leather];
        return {
            paint: PAINTS[choice.paint].paint,
            rim: WHEELS[choice.wheels],
            leather: [...leather, 0.48, 0.045, 0, 0, 0],
            quilt: [...leather, 0.44, 0.045, 0, 0, 0],
        };
    };

    const render = (ratio) => {
        renderer.resize(ratio);
        renderer.draw({
            ...cameraNow(),
            open: shown.open,
            looks: looks(),
            flake: PAINTS[choice.paint].flake,
            lamps: shown.lamps,
            bright: 1,
            stage: STAGE_COLOR,
            floor: 0.1,
            wheelAngle,
        });
        placePoints();
    };

    /** Move what is shown a step towards what is wanted. Returns true while there is a way to go. */
    const approach = (seconds) => {
        const ease = reducedMotion ? 1 : 1 - Math.exp(-seconds * 5.5);
        let moving = false;
        const step = (from, to) => {
            const next = from + (to - from) * ease;
            if (Math.abs(to - next) < 0.0006) return to;
            moving = true;
            return next;
        };
        ['yaw', 'pitch', 'distance', 'lamps', 'zoom'].forEach((key) => { shown[key] = step(shown[key], wanted[key]); });
        shown.close = wanted.close;
        shown.target = shown.target.map((value, i) => step(value, wanted.target[i]));
        parts.forEach(({ name, hinge }) => {
            if (hinge) shown.open[name] = step(shown.open[name] ?? 0, wanted.open[name] ?? 0);
        });
        return moving;
    };

    let last = 0;
    const tick = (now) => {
        frame = 0;
        if (!visible || document.hidden) return;
        const seconds = Math.min(0.05, (now - last) / 1000 || 0.016);
        const started = last && now - last < 250;
        if (started) {
            /* lower the resolution while moving when the device cannot keep up */
            slow = now - last > 30 ? slow + 1 : Math.max(0, slow - 1);
            if (slow > 8 && quality > 0.75) {
                quality = Math.max(0.75, quality - 0.25);
                slow = 0;
            }
        }
        last = now;
        if (turning && !inside && !drag) wanted.yaw += seconds * 0.16;
        const moving = approach(seconds) || (turning && !inside) || Boolean(drag);
        render(moving ? quality : SHARP);               // a still picture is drawn in full sharpness
        if (moving) request();
        else last = 0;
    };
    const request = () => {
        if (renderer && !frame) frame = requestAnimationFrame(tick);
    };

    /* ================================================================
       Detail points: numbered buttons that follow the car
       ================================================================ */
    const points = $$('[data-point]', stage).map((button) => ({
        button,
        name: button.dataset.point,
        at: JSON.parse(button.dataset.at),
        normal: JSON.parse(button.dataset.normal),
        view: JSON.parse(button.dataset.view),
        part: button.dataset.opens ?? null,
    }));
    const caption = $('[data-studio-caption]', stage);
    let current = null;

    function placePoints() {
        const view = cameraNow();
        const { eye } = view;
        const width = canvas.clientWidth;
        const height = canvas.clientHeight;
        const camera = renderer.cameraOf(view);
        points.forEach(({ button, at, normal }) => {
            const w = camera[3] * at[0] + camera[7] * at[1] + camera[11] * at[2] + camera[15];
            const x = (camera[0] * at[0] + camera[4] * at[1] + camera[8] * at[2] + camera[12]) / w;
            const y = (camera[1] * at[0] + camera[5] * at[1] + camera[9] * at[2] + camera[13]) / w;
            const faces = vector.dot(vector.normalize(vector.sub(eye, at)), normal) > 0.15;
            const seen = !inside && w > 0 && faces && Math.abs(x) < 0.97 && Math.abs(y) < 0.94;
            button.classList.toggle('is-hidden', !seen);
            button.tabIndex = seen ? 0 : -1;
            button.style.transform = `translate(${((x + 1) / 2) * width}px, ${((1 - y) / 2) * height}px) translate(-50%, -50%)`;
        });
    }

    const setPressed = (button, pressed) => button.setAttribute('aria-pressed', String(pressed));

    const showCaption = (point) => {
        current = point;
        points.forEach(({ button, name }) => setPressed(button, name === point?.name));
        caption.hidden = !point;
        stage.classList.toggle('is-close', Boolean(point));
        if (!point) return;
        const index = points.indexOf(point);
        $('[data-caption-count]', caption).textContent = `${index + 1} / ${points.length}`;
        $('[data-caption-title]', caption).textContent = point.button.dataset.title;
        $('[data-caption-text]', caption).textContent = point.button.dataset.text;
    };

    /* ================================================================
       What the buttons do
       ================================================================ */
    const toggles = Object.fromEntries($$('[data-toggle]', stage).map((button) => [button.dataset.toggle, button]));

    const syncToggles = () => {
        setPressed(toggles.doors, DOORS.some((name) => wanted.open[name]));
        setPressed(toggles.bonnet, Boolean(wanted.open.bonnet));
        setPressed(toggles.tailgate, Boolean(wanted.open.tailgate));
        setPressed(toggles.lamps, wanted.lamps > 0);
        setPressed(toggles.turn, turning);
        $$('[data-side]', stage).forEach((button) => setPressed(button, (button.dataset.side === 'inside') === inside));
        stage.classList.toggle('is-inside', inside);
    };

    const setOpen = (names, open) => {
        names.forEach((name) => { wanted.open[name] = open ? 1 : 0; });
        syncToggles();
        request();
    };

    const setTurning = (value) => {
        turning = value;
        syncToggles();
        request();
    };

    /** Turn to a view the short way round. */
    const lookFrom = ({ yaw, pitch, distance, target }, close = false) => {
        const full = Math.PI * 2;
        const difference = ((((yaw - shown.yaw) % full) + full * 1.5) % full) - Math.PI;
        Object.assign(wanted, { yaw: shown.yaw + difference, pitch, distance, target: [...target], close, zoom: 1 });
        request();
    };

    const setInside = (value) => {
        if (inside === value) return;
        inside = value;
        showCaption(null);
        const view = inside ? { yaw: DRIVER.yaw, pitch: DRIVER.pitch } : HOME;
        Object.assign(wanted, { ...HOME, target: [...HOME.target], ...view, zoom: 1, close: false });
        Object.assign(shown, { ...wanted, target: [...wanted.target], open: shown.open, lamps: shown.lamps });
        if (inside) setOpen(DOORS, false);
        syncToggles();
        request();
    };

    const openPoint = (point) => {
        if (inside) setInside(false);
        if (current?.part && current.part !== point.part) setOpen([current.part], false);
        turning = false;
        if (point.part) wanted.open[point.part] = 1;
        showCaption(point);
        lookFrom(point.view, true);
        syncToggles();
    };

    const closePoint = () => {
        if (!current) return;
        const { part, button } = current;
        if (part) setOpen([part], false);
        showCaption(null);
        lookFrom({ ...HOME, yaw: shown.yaw });
        button.focus({ preventScroll: true });
    };

    const reset = () => {
        if (inside) setInside(false);
        showCaption(null);
        DOORS.concat('bonnet', 'tailgate').forEach((name) => { wanted.open[name] = 0; });
        wanted.lamps = 1;
        lookFrom(HOME);
        setTurning(!reducedMotion);
    };

    const zoomBy = (factor) => {
        if (inside) wanted.zoom = clamp(wanted.zoom / factor, 0.85, 2.2);
        else wanted.distance = clamp(wanted.distance * factor, wanted.close ? 1.1 : 3.2, 9);
        request();
    };

    points.forEach((point) => point.button.addEventListener('click', () => openPoint(point)));
    $('[data-caption-close]', caption).addEventListener('click', closePoint);
    $$('[data-caption-step]', caption).forEach((button) => button.addEventListener('click', () => {
        const next = (points.indexOf(current) + Number(button.dataset.captionStep) + points.length) % points.length;
        openPoint(points[next]);
    }));

    toggles.doors.addEventListener('click', () => {
        if (inside) setInside(false);
        setOpen(DOORS, !DOORS.some((name) => wanted.open[name]));
    });
    toggles.bonnet.addEventListener('click', () => {
        if (inside) setInside(false);
        setOpen(['bonnet'], !wanted.open.bonnet);
    });
    toggles.tailgate.addEventListener('click', () => {
        if (inside) setInside(false);
        setOpen(['tailgate'], !wanted.open.tailgate);
        if (wanted.open.tailgate) {
            turning = false;
            lookFrom({ ...HOME, yaw: 2.55 });
            syncToggles();
        }
    });
    toggles.lamps.addEventListener('click', () => {
        wanted.lamps = wanted.lamps > 0 ? 0 : 1;
        syncToggles();
        request();
    });
    toggles.turn.addEventListener('click', () => {
        if (inside) setInside(false);
        setTurning(!turning);
    });
    $$('[data-side]', stage).forEach((button) => button.addEventListener('click', () => setInside(button.dataset.side === 'inside')));
    $$('[data-zoom]', stage).forEach((button) => button.addEventListener('click', () => zoomBy(Number(button.dataset.zoom))));
    $('[data-studio-reset]', stage).addEventListener('click', reset);

    stage.addEventListener('change', ({ target }) => {
        if (!(target.name in choice)) return;
        choice[target.name] = target.value;
        $(`[data-choice="${target.name}"]`, stage).textContent = target.dataset.label;
        request();
    });

    /* Full screen, where the browser offers it */
    const full = $('[data-studio-full]', stage);
    if (document.fullscreenEnabled) {
        full.hidden = false;
        full.addEventListener('click', () => (document.fullscreenElement ? document.exitFullscreen() : stage.requestFullscreen()));
        document.addEventListener('fullscreenchange', () => {
            const isFull = document.fullscreenElement === stage;
            setPressed(full, isFull);
            stage.classList.toggle('is-full', isFull);
            request();
        });
    }

    $('[data-studio-enquire]').addEventListener('click', () => {
        const label = (name) => $(`[data-choice="${name}"]`, stage).textContent;
        openModal('enquiry', {
            subject: 'sourcing',
            car: stage.dataset.car,
            message: t('I would like a G 63 in this finish.\nPaint: %s\nWheels: %s\nLeather: %s', label('paint'), label('wheels'), label('leather')),
        });
    });

    /* ================================================================
       Mouse, touch and keyboard
       ================================================================ */
    const pointers = new Map();
    let drag = null;
    let pinch = 0;

    /** The part of the car under the pointer, for doors that open with a click. */
    const partAt = (clientX, clientY) => {
        const area = canvas.getBoundingClientRect();
        const { eye, target, fov, shift } = cameraNow();
        const forward = vector.normalize(vector.sub(target, eye));
        const right = vector.normalize(vector.cross(forward, [0, 1, 0]));
        const up = vector.cross(right, forward);
        const reach = Math.tan(fov / 2);
        const x = (((clientX - area.left) / area.width) * 2 - 1 - shift) * reach * (area.width / area.height);
        const y = (1 - ((clientY - area.top) / area.height) * 2) * reach;
        const direction = vector.normalize(vector.add(vector.add(forward, right, x), up, y));
        let found = null;
        const solid = { name: 'body', box: [[-2.2, 0.5, -0.8], [2.1, 1.85, 0.8]] };     // hides the far side
        [...parts.filter((part) => part.box), solid].forEach((part) => {
            const back = mat.invertRigid(part.hinge ? renderer.placeOf(part, shown) : mat.identity());
            const from = mat.point(back, eye);
            const along = mat.direction(back, direction);
            let near = 0;
            let far = Infinity;
            [0, 1, 2].forEach((i) => {
                const a = (part.box[0][i] - from[i]) / (along[i] || 1e-9);
                const b = (part.box[1][i] - from[i]) / (along[i] || 1e-9);
                near = Math.max(near, Math.min(a, b));
                far = Math.min(far, Math.max(a, b));
            });
            if (near < far && (!found || near < found.near)) found = { near, name: part.name };
        });
        return found && found.name !== 'body' ? found.name : null;
    };

    const spread = () => {
        const [a, b] = [...pointers.values()];
        return Math.hypot(a.x - b.x, a.y - b.y);
    };

    canvas.addEventListener('pointerdown', (event) => {
        if (event.button !== 0) return;
        canvas.setPointerCapture(event.pointerId);
        pointers.set(event.pointerId, { x: event.clientX, y: event.clientY });
        if (pointers.size === 2) pinch = spread();
        drag = { x: event.clientX, y: event.clientY, moved: 0 };
        canvas.classList.add('is-dragging');
    });
    canvas.addEventListener('pointermove', (event) => {
        if (!pointers.has(event.pointerId)) {
            if (renderer && event.pointerType === 'mouse' && !inside) canvas.classList.toggle('is-over-part', Boolean(partAt(event.clientX, event.clientY)));
            return;
        }
        const before = pointers.get(event.pointerId);
        pointers.set(event.pointerId, { x: event.clientX, y: event.clientY });
        if (pointers.size === 2) {
            const now = spread();
            zoomBy(clamp(pinch / Math.max(1, now), 0.8, 1.25));
            pinch = now;
            drag.moved = 99;
            return;
        }
        const dx = event.clientX - before.x;
        const dy = event.clientY - before.y;
        drag.moved += Math.abs(dx) + Math.abs(dy);
        if (drag.moved < 5) return;
        const speed = inside ? -0.0032 : 0.0062;
        wanted.yaw += dx * speed;
        wanted.pitch = inside ? clamp(wanted.pitch - dy * 0.0026, -0.6, 0.95) : clamp(wanted.pitch + dy * 0.004, -0.06, 1.3);
        if (turning) setTurning(false);
        request();
    });
    const release = (event) => {
        if (!pointers.delete(event.pointerId)) return;
        if (event.type === 'pointerup' && drag && drag.moved < 5 && !inside && renderer) {
            const name = partAt(event.clientX, event.clientY);
            if (name) {
                if (turning) setTurning(false);
                setOpen([name], !wanted.open[name]);
            }
        }
        if (!pointers.size) {
            drag = null;
            canvas.classList.remove('is-dragging');
            request();
        }
    };
    canvas.addEventListener('pointerup', release);
    canvas.addEventListener('pointercancel', release);

    /* The wheel zooms once the visitor is working with the car; otherwise the page scrolls. */
    canvas.addEventListener('wheel', (event) => {
        if (document.activeElement !== canvas && !event.ctrlKey && !document.fullscreenElement) return;
        event.preventDefault();
        zoomBy(Math.exp(clamp(event.deltaY, -120, 120) * 0.0011));
    }, { passive: false });

    canvas.addEventListener('keydown', (event) => {
        const turn = { ArrowLeft: [-0.16, 0], ArrowRight: [0.16, 0], ArrowUp: [0, 0.08], ArrowDown: [0, -0.08] }[event.key];
        if (turn) {
            event.preventDefault();
            if (turning) setTurning(false);
            wanted.yaw += turn[0] * (inside ? 1 : -1);
            wanted.pitch = clamp(wanted.pitch + turn[1] * (inside ? -1 : 1), inside ? -0.6 : -0.06, inside ? 0.95 : 1.3);
            request();
        } else if (event.key === '+' || event.key === '=') zoomBy(0.88);
        else if (event.key === '-') zoomBy(1.14);
    });
    stage.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && current && !document.fullscreenElement) closePoint();
    });

    /* ================================================================
       Start
       ================================================================ */
    const fail = () => {
        stage.classList.remove('is-loading');
        stage.classList.add('is-unavailable');
        $('[data-studio-loading]', stage).hidden = true;
        $('[data-studio-unavailable]', stage).hidden = false;
    };

    const build = () => {
        try {
            parts = buildCar();
            renderer = createRenderer(canvas, parts);
        } catch {
            renderer = null;
        }
        if (!renderer) {
            fail();
            return;
        }
        parts.forEach((part) => { part.solid = null; part.glass = null; });     // now on the graphics card
        canvas.addEventListener('webglcontextlost', (event) => {
            event.preventDefault();
            renderer = null;
            toast(t('The 3D view stopped. Please refresh the page.'));
        });
        new ResizeObserver(request).observe(canvas);
        new IntersectionObserver(([entry]) => {
            visible = entry.isIntersecting;
            last = 0;
            request();
        }).observe(canvas);
        document.addEventListener('visibilitychange', () => { last = 0; request(); });

        const asked = new URLSearchParams(location.search).get('view');
        if (asked === 'inside') setInside(true);
        syncToggles();
        render(quality);
        stage.classList.remove('is-loading');
        $('[data-studio-loading]', stage).hidden = true;
        request();
    };

    /* Let the page appear before the work begins */
    requestAnimationFrame(() => setTimeout(build, 30));
})();
