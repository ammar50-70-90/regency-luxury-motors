/**
 * 3D Studio, part 2 of 4: the G 63, drawn part by part from its real proportions
 * (2.89 m between the axles, 1.97 m high, 22-inch wheels).
 *
 * Only the right-hand side is drawn where both sides match; mirror() does the left.
 * Studio.buildCar() returns the parts, and how each one moves.
 */
(() => {
    'use strict';

    const { mat, Mesh, rounded, rectangle, circle, plate, box, beam, lathe, tube, sweep, patch, lettering } = window.Studio;

    /* Material numbers. Their look is set in renderer.js, in the same order. */
    const M = Object.fromEntries([
        'paint', 'satin', 'gloss', 'chrome', 'darkChrome', 'rubber', 'tread', 'rim', 'disc', 'caliper',
        'ring', 'projector', 'tail', 'amber', 'glass', 'leather', 'quilt', 'dash', 'screen', 'carpet',
        'mesh', 'cavity', 'letter', 'metal', 'clear', 'lining', 'carbon',
    ].map((name, i) => [name, i]));

    /* Main measurements */
    const SIDE = 0.885;                 // half the width of the body
    const BELT = 1.25;                  // the line under the windows
    const FRONT_AXLE = 1.445;
    const REAR_AXLE = -1.445;
    const WHEEL_RADIUS = 0.3975;
    const WHEEL_Z = 0.82;

    const smooth = (a, b, v) => {
        const t = Math.max(0, Math.min(1, (v - a) / (b - a)));
        return t * t * (3 - 2 * t);
    };

    /* Parts drawn flat in x and y, then turned to face the front or the back */
    const facingFront = mat.basis([0, 0, -1], [0, 1, 0], [1, 0, 0]);
    const facingBack = mat.basis([0, 0, 1], [0, 1, 0], [-1, 0, 0]);
    const facingLeft = mat.basis([-1, 0, 0], [0, 1, 0], [0, 0, -1]);

    /** The glass house leans in towards the roof. */
    const lean = ([x, y, z]) => [x, y, y > BELT ? z - (y - BELT) * 0.11 : z];
    const steel = { bevel: 0.006, barrel: [0, 0.93, 0.02, 0.42] };
    const steelAt = (x) => ({ bevel: 0.006, barrel: [x, 0.93, 0.03, 0.42] });

    /** The angular G-Class wheel arch, from the rear to the front. */
    const arch = (x, from = 0, to = 6) => rounded([
        [x - 0.53, 0.5, 0], [x - 0.475, 0.72, 0.4], [x - 0.33, 0.92, 0.24],
        [x + 0.33, 0.92, 0.24], [x + 0.475, 0.72, 0.4], [x + 0.53, 0.5, 0],
    ].slice(from, to), 0, 7);

    /* ================================================================
       Wheel: centred on 0, facing z
       ================================================================ */
    const buildWheel = () => {
        const wheel = new Mesh();
        const sidewall = [[0.284, 0.122], [0.297, 0.139], [0.315, 0.1455], [0.318, 0.1475], [0.332, 0.1475], [0.335, 0.1455], [0.355, 0.146], [0.376, 0.139], [0.388, 0.127]];
        wheel.add(
            lathe(sidewall, 72, M.rubber),
            lathe(sidewall.map(([r, z]) => [r, -z]), 72, M.rubber),
            lathe([[0.388, 0.127], [0.3955, 0.108], [WHEEL_RADIUS, 0.085], [WHEEL_RADIUS, -0.085], [0.3955, -0.108], [0.388, -0.127]], 96, M.tread),
            /* rim: polished lip, then the barrel */
            lathe([[0.287, 0.124], [0.292, 0.134], [0.288, 0.139], [0.279, 0.137], [0.272, 0.125]], 72, M.rim),
            lathe([[0.272, 0.125], [0.262, 0.105], [0.256, 0.04], [0.252, -0.1], [0.284, -0.124]], 60, M.rim),
        );

        /* Seven split spokes */
        const arms = 0.285;
        const end = (angle, r, s) => [Math.cos(angle) * r - Math.sin(angle) * s, Math.sin(angle) * r + Math.cos(angle) * s];
        const spoke = rounded([
            [0.03, -0.024], [0.118, -0.0185, 0.03], end(-arms, 0.268, -0.0135), end(-arms, 0.268, 0.0135),
            [0.158, 0, 0.004], end(arms, 0.268, -0.0135), end(arms, 0.268, 0.0135), [0.118, 0.0185, 0.03], [0.03, 0.024],
        ], 0, 4);
        const bent = plate(spoke, 0.062, 0.112, M.rim, { bevel: 0.0075 }).refine(0.035)
            .bend(([x, y, z]) => [x, y, z - 0.034 * (1 - smooth(0.04, 0.25, Math.hypot(x, y)))]);
        for (let i = 0; i < 7; i += 1) wheel.add(bent.transform(mat.rotateZ((i / 7) * Math.PI * 2 + Math.PI / 2)));

        /* hub, nuts, centre cap */
        wheel.add(
            lathe([[0.062, 0.03], [0.062, 0.078], [0.054, 0.084], [0.04, 0.084], [0, 0.084]], 36, M.rim),
            lathe([[0.031, 0.08], [0.031, 0.092], [0.027, 0.097], [0.012, 0.099], [0, 0.099]], 30, M.darkChrome),
            lathe([[0.019, 0.0985], [0.0165, 0.1005], [0.014, 0.0985]], 30, M.chrome),
        );
        for (let i = 0; i < 5; i += 1) {
            const a = (i / 5) * Math.PI * 2;
            wheel.add(lathe([[0.008, 0.07], [0.008, 0.088], [0.005, 0.09], [0, 0.09]], 6, M.metal, 0.99).move(Math.cos(a) * 0.046, Math.sin(a) * 0.046, 0));
        }
        /* tyre valve */
        wheel.add(tube([[0.245, 0.02, 0.095], [0.238, 0.02, 0.118]], 0.0035, M.metal, { sides: 8 }));
        return wheel;
    };

    /** Brake disc and caliper: they stay still while the wheel turns. */
    const buildBrake = (isFront) => {
        const brake = new Mesh();
        const r = isFront ? 0.2 : 0.185;
        brake.add(
            lathe([[0.075, 0.01], [0.075, 0.034], [0.11, 0.034]], 48, M.satin),
            lathe([[0.11, 0.02], [0.11, 0.036], [r, 0.036], [r, 0.002], [0.11, 0.002]], 72, M.disc, 0.95),
            lathe([[0.25, -0.1], [0.25, -0.12], [0, -0.12]], 40, M.cavity),
        );
        const start = isFront ? Math.PI - 0.5 : -0.5;
        const outline = [...circle(0, 0, r + 0.024, 12, start, start + 1), ...circle(0, 0, r - 0.07, 12, start, start + 1).reverse()];
        brake.add(plate(outline, -0.03, 0.056, M.caliper, { bevel: 0.012 }));
        const middle = start + 0.5;
        const ribs = [...circle(0, 0, r + 0.008, 8, middle - 0.32, middle + 0.32), ...circle(0, 0, r - 0.045, 8, middle - 0.32, middle + 0.32).reverse()];
        brake.add(plate(ribs, 0.05, 0.0605, M.caliper, { bevel: 0.004 }));
        return brake;
    };

    /* ================================================================
       Doors
       ================================================================ */
    const strip = (x0, x1) => [
        box([x0, x1], [1.028, 1.086], [SIDE - 0.004, SIDE + 0.019], 0.007, M.satin),
        box([x0 + 0.012, x1 - 0.012], [1.047, 1.068], [SIDE + 0.012, SIDE + 0.0235], 0.004, M.darkChrome),
    ];

    const handle = (x) => [
        lathe([[0.043, SIDE - 0.001], [0.041, SIDE + 0.004], [0.034, SIDE + 0.001], [0, SIDE - 0.004]], 28, M.cavity).move(x + 0.083, 1.057, 0),
        box([x, x + 0.175], [1.038, 1.077], [SIDE + 0.024, SIDE + 0.046], 0.011, M.paint),
        box([x + 0.006, x + 0.036], [1.04, 1.075], [SIDE - 0.004, SIDE + 0.03], 0.008, M.paint),
        box([x + 0.139, x + 0.169], [1.04, 1.075], [SIDE - 0.004, SIDE + 0.03], 0.008, M.paint),
        lathe([[0.0125, SIDE + 0.03], [0.0125, SIDE + 0.051], [0.01, SIDE + 0.053], [0, SIDE + 0.053]], 20, M.chrome).move(x + 0.02, 1.057, 0),
    ];

    const hinge = (x, y) => [
        tube([[x, y - 0.045, SIDE + 0.008], [x, y + 0.045, SIDE + 0.008]], 0.011, M.satin, { sides: 10 }),
        box([x - 0.028, x + 0.028], [y - 0.03, y + 0.03], [SIDE - 0.006, SIDE + 0.006], 0.004, M.satin),
    ];

    /** Frame and glass of a side window. */
    const sideWindow = (outline, opening) => ({
        solid: new Mesh().add(
            plate(outline, SIDE - 0.05, SIDE, M.paint, { bevel: 0.007, holes: [opening], barrel: [0, 1.5, 0.02, 0.2] }),
            sweep(opening, [[-0.006, SIDE - 0.02], [0.013, SIDE - 0.02], [0.013, SIDE + 0.002], [0.006, SIDE + 0.007], [-0.006, SIDE + 0.004]], M.darkChrome, { closed: true }),
        ).bend(lean),
        glass: plate(opening, SIDE - 0.016, SIDE - 0.012, M.glass, { bevel: 0, back: false, barrel: [0, 1.58, 0.05, 0.3] }).bend(lean),
    });

    const doorCard = (x0, x1, quilt) => [
        box([x0, x1], [0.64, 1.262], [0.815, 0.866], 0.018, M.leather),
        box([x0 + 0.06, x1 - 0.06], [1.0, 1.19], [0.8, 0.83], 0.014, quilt),
        box([x0 + 0.03, x1 - 0.03], [1.195, 1.222], [0.803, 0.825], 0.006, M.carbon),
        box([x0 + 0.1, x1 - 0.1], [0.9, 0.955], [0.735, 0.83], 0.022, M.leather),
        box([x0 + 0.05, x1 - 0.05], [0.67, 0.79], [0.77, 0.83], 0.02, M.satin),
        box([x1 - 0.26, x1 - 0.12], [1.098, 1.122], [0.782, 0.796], 0.006, M.chrome),
        lathe([[0.07, 0.806], [0.066, 0.8], [0.06, 0.804], [0, 0.806]], 36, M.metal).bend(([x, y, z]) => [x, y, 1.61 - z]).move(x1 - 0.2, 0.84, 0),
    ];

    const buildFrontDoor = () => {
        const solid = new Mesh();
        const lower = rounded([[-0.066, 0.56], [0.928, 0.56], [0.928, 1.244], [-0.066, 1.244]], 0.012, 3);
        const upper = rounded([[-0.066, 1.254], [0.922, 1.254], [0.905, 1.29, 0.03], [0.572, 1.878, 0.04], [-0.066, 1.878, 0.02]], 0.006, 5);
        const opening = rounded([[-0.004, 1.33, 0.03], [0.79, 1.33, 0.03], [0.515, 1.828, 0.07], [-0.004, 1.828, 0.05]], 0, 6);
        const { solid: frame, glass } = sideWindow(upper, opening);
        solid.add(
            plate(lower, SIDE - 0.022, SIDE, M.paint, steelAt(0.43)), frame,
            strip(0.155, 0.915), handle(-0.045), hinge(0.934, 0.72), hinge(0.934, 1.15),
            doorCard(-0.02, 0.9, M.quilt),
        );

        /* Mirror on its two arms */
        const shell = box([0.665, 0.84], [1.335, 1.505], [0.955, 1.2], 0.055, M.gloss, 5, 0.05).bend(([x, y, z]) => [
            x - 0.05 * smooth(0.98, 1.2, z) + 0.03 * smooth(0.72, 0.84, x) * (1 - smooth(1.0, 1.18, z)),
            y - 0.03 * smooth(1.0, 1.2, z) * smooth(1.42, 1.5, y),
            z,
        ]);
        solid.add(
            shell,
            box([0.6, 0.8], [1.395, 1.405], [0.975, 1.196], 0.004, M.chrome).bend(([x, y, z]) => [x + 0.032 - 0.05 * smooth(0.98, 1.2, z), y, z]),
            box([0.652, 0.67], [1.352, 1.488], [0.972, 1.172], 0.02, M.chrome).bend(([x, y, z]) => [x - 0.035 * smooth(0.98, 1.2, z), y, z]),
            beam([0.79, 1.31, 0.87], [0.76, 1.365, 0.985], 0.055, 0.032, 0.012, M.satin),
            box([0.74, 0.85], [1.278, 1.335], [0.86, 0.9], 0.014, M.satin),
        );
        return { solid, glass };
    };

    const buildRearDoor = () => {
        const solid = new Mesh();
        const lower = [
            ...rounded([[-0.895, 0.56], [-0.078, 0.56, 0.012], [-0.078, 1.244, 0.012], [-0.984, 1.244, 0.012], [-0.984, 0.8, 0.14], [-0.93, 0.68, 0.1]], 0.004, 5),
        ];
        const upper = rounded([[-0.984, 1.254], [-0.078, 1.254], [-0.078, 1.878, 0.02], [-0.984, 1.878, 0.02]], 0.006, 4);
        const opening = rounded([[-0.925, 1.33], [-0.14, 1.33], [-0.14, 1.828], [-0.925, 1.828]], 0.055, 6);
        const { solid: frame, glass } = sideWindow(upper, opening);
        solid.add(
            plate(lower, SIDE - 0.022, SIDE, M.paint, steelAt(-0.5)), frame,
            strip(-0.765, -0.095), handle(-0.965), hinge(-0.072, 0.72), hinge(-0.072, 1.15),
            doorCard(-0.9, -0.11, M.quilt),
        );
        return { solid, glass };
    };

    /* ================================================================
       Rear door with the spare wheel
       ================================================================ */
    const buildTailgate = () => {
        const solid = new Mesh();
        const opening = rectangle(-0.53, 0.53, 1.4, 1.775, 0.06, 6);
        solid.add(
            plate(rounded([[-0.65, 0.81], [0.65, 0.81], [0.65, 1.27], [0.615, 1.85], [-0.615, 1.85], [-0.65, 1.27]], 0.015, 3), 2.17, 2.213, M.paint, { bevel: 0.007, holes: [opening], barrel: [0, 1.1, 0.05, 0.2] }),
            sweep(opening, [[-0.008, 2.2], [0.014, 2.2], [0.014, 2.214], [-0.008, 2.219]], M.satin, { closed: true }),
            box([-0.6, 0.6], [0.84, 1.3], [2.13, 2.17], 0.015, M.lining),
            box([-0.22, 0.22], [1.805, 1.83], [2.205, 2.228], 0.007, M.tail),
            /* hinges and latch */
            ...[0.95, 1.22, 1.66].map((y) => tube([[0.652, y - 0.045, 2.22], [0.652, y + 0.045, 2.22]], 0.013, M.satin)),
            box([-0.63, -0.5], [1.02, 1.06], [2.21, 2.24], 0.011, M.satin),
            /* wiper */
            beam([0.12, 1.392, 2.226], [-0.3, 1.405, 2.226], 0.012, 0.02, 0.005, M.satin, [0, 0, 1]),
        );
        /* the spare wheel under its cover */
        const cover = new Mesh().add(
            lathe([[0.3, 2.2], [0.36, 2.215], [0.388, 2.25], [0.394, 2.3], [0.394, 2.4], [0.386, 2.432], [0.366, 2.45]], 80, M.paint, 0.7),
            lathe([[0.366, 2.45], [0.36, 2.456], [0.345, 2.456], [0.339, 2.45]], 80, M.chrome),
            lathe([[0.339, 2.45], [0.33, 2.447], [0.2, 2.454], [0, 2.458]], 80, M.paint, 0.7),
            box([-0.075, 0.075], [-0.024, 0.024], [2.45, 2.468], 0.01, M.gloss),
            lettering('G 63', 0.026, 0.003, M.chrome).move(0, 0, 2.467),
        ).move(0.03, 1.15, 0);
        solid.add(cover);
        const glass = plate(opening, 2.192, 2.196, M.glass, { bevel: 0, back: false, barrel: [0, 1.58, 0.1, 0.1] });
        return { solid: solid.transform(facingBack), glass: glass.transform(facingBack) };
    };

    /* ================================================================
       Bonnet and engine
       ================================================================ */
    const buildBonnet = () => {
        const shape = ([x, y, z]) => {
            const top = smooth(1.268, 1.296, y);
            const edge = Math.abs(z);
            const raised = 0.04 * smooth(0.635, 0.545, edge) * smooth(2.128, 2.02, x);
            const dip = -0.007 * smooth(0.4, 0.36, edge) * smooth(1.98, 1.9, x);
            const crown = 0.014 * (1 - (z / 0.72) ** 2) - 0.02 * smooth(1.7, 2.13, x) ** 2;
            return [x - 0.035 * (edge / 0.72) ** 2 * smooth(1.6, 2.12, x), y + top * (raised + dip + crown) - 0.028 * smooth(0.9, 2.13, x), z];
        };
        return new Mesh().add(
            box([0.9, 2.135], [1.268, 1.303], [-0.715, 0.715], 0.016, M.paint, 3, 0.05).bend(shape),
            new Mesh().add(
                box([0.96, 2.08], [1.236, 1.262], [-0.66, 0.66], 0.01, M.cavity, 2, 0.2),
                ...[-0.42, 0.42].map((z) => box([1.0, 1.98], [1.222, 1.24], [z - 0.02, z + 0.02], 0.008, M.satin, 2, 0.2)),
            ).bend(([x, y, z]) => [x, y - 0.028 * smooth(0.9, 2.13, x), z]),
        );
    };

    const buildEngine = () => {
        const bay = new Mesh().add(
            box([0.9, 0.955], [0.6, 1.245], [-0.72, 0.72], 0.01, M.cavity),
            box([0.94, 2.03], [0.58, 0.62], [-0.72, 0.72], 0.01, M.cavity),
            ...[-1, 1].map((s) => box([0.94, 2.03], [0.6, 1.235], s < 0 ? [-0.74, -0.71] : [0.71, 0.74], 0.01, M.cavity)),
            /* the V8 under its cover, air boxes left and right */
            box([1.06, 1.76], [0.72, 1.08], [-0.34, 0.34], 0.05, M.satin),
            box([1.1, 1.72], [1.06, 1.15], [-0.25, 0.25], 0.035, M.gloss),
            box([1.2, 1.62], [1.145, 1.168], [-0.11, 0.11], 0.012, M.carbon),
            ...[-1, 1].flatMap((s) => [
                box([1.2, 1.95], [0.95, 1.17], s < 0 ? [-0.67, -0.4] : [0.4, 0.67], 0.04, M.satin),
                ...[0, 1, 2, 3, 4].map((i) => box([1.32 + i * 0.11, 1.36 + i * 0.11], [1.165, 1.18], s < 0 ? [-0.62, -0.45] : [0.45, 0.62], 0.006, M.satin)),
                ...[0, 1, 2, 3].map((i) => box([1.17 + i * 0.14, 1.23 + i * 0.14], [1.14, 1.162], s < 0 ? [-0.23, -0.14] : [0.14, 0.23], 0.008, M.metal)),
                tube([[1.7, 1.1, s * 0.2], [1.82, 1.1, s * 0.24], [1.86, 1.07, s * 0.36], [1.8, 1.05, s * 0.46]], 0.036, M.satin, { sides: 14 }),
                lathe([[0.05, 0], [0.05, 0.02], [0.038, 0.032], [0, 0.034]], 28, M.metal).transform(mat.chain(mat.translate(1.1, 1.14, s * 0.56), mat.rotateX(-Math.PI / 2))),
            ]),
            tube([[1.1, 1.185, -0.56], [1.13, 1.2, -0.3], [1.13, 1.2, 0.3], [1.1, 1.185, 0.56]], 0.016, M.metal, { sides: 12 }),
            box([1.84, 2.03], [1.1, 1.2], [-0.5, 0.5], 0.02, M.satin),
        );
        bay.add(lettering('V8', 0.085, 0.004, M.letter).transform(mat.chain(mat.translate(1.41, 1.167, 0), mat.basis([0, 0, -1], [-1, 0, 0], [0, 1, 0]))));
        return bay;
    };

    /* ================================================================
       Front: mask, lamps, grille, bumper
       ================================================================ */
    const buildFront = () => {
        const solid = new Mesh();
        const glass = new Mesh();
        const grille = rectangle(-0.485, 0.485, 0.845, 1.2, 0.05, 6);
        const lampX = 0.68;
        const lampY = 1.035;

        solid.add(plate(rectangle(-0.884, 0.884, 0.79, 1.238, 0.05, 5), 1.95, 2.1, M.paint, {
            bevel: 0.045, holeBevel: 0.012, steps: 5, barrel: [0, 1.0, 0.04, 0.35], holes: [grille, circle(lampX, lampY, 0.137, 48), circle(-lampX, lampY, 0.137, 48)],
        }));

        /* Lamps */
        [-1, 1].forEach((s) => {
            const lamp = new Mesh().add(
                lathe([[0.14, 2.062], [0.134, 2.098], [0.127, 2.1], [0.123, 2.092], [0.121, 2.07]], 56, M.satin),
                lathe([[0.121, 2.072], [0.1, 2.06], [0.062, 2.03], [0, 2.02]], 48, M.gloss),
                lathe([[0.058, 2.03], [0.06, 2.062], [0.054, 2.068], [0.049, 2.064], [0.047, 2.04]], 40, M.chrome),
                lathe([[0.048, 2.045], [0.04, 2.066], [0.022, 2.078], [0, 2.081]], 32, M.projector),
                ...[0.35, 0.72, Math.PI - 0.35, Math.PI - 0.72].map((a) => box([0.062, 0.098], [-0.003, 0.003], [2.03, 2.066], 0.002, M.darkChrome).transform(mat.rotateZ(a))),
                /* the light ring, in two halves */
                ...[0, 1].map((half) => {
                    const a0 = half * Math.PI + 0.045;
                    const outline = [...circle(0, 0, 0.1165, 40, a0, a0 + Math.PI - 0.09), ...circle(0, 0, 0.1035, 40, a0, a0 + Math.PI - 0.09).reverse()];
                    return plate(outline, 2.06, 2.082, M.ring, { bevel: 0.004 });
                }),
            ).move(s * lampX, lampY, 0);
            solid.add(lamp);
            glass.add(lathe([[0.123, 2.088], [0.1, 2.103], [0.06, 2.113], [0, 2.117]], 40, M.clear, 0.5).move(s * lampX, lampY, 0));
            /* parking sensor and washer cap beside each lamp */
            solid.add(lathe([[0.011, 2.1], [0.009, 2.103], [0, 2.103]], 18, M.satin).move(s * 0.525, 0.875, 0));
        });

        /* Grille: a frame, upright fins, two fine cross bars, a dark mesh behind */
        solid.add(
            plate(rectangle(-0.49, 0.49, 0.84, 1.205, 0.05, 5), 1.985, 1.99, M.mesh, { bevel: 0 }),
            sweep(grille, [[-0.004, 2.05], [0.016, 2.05], [0.016, 2.104], [0.007, 2.113], [-0.006, 2.108]], M.darkChrome, { closed: true }),
            ...[0.93, 1.022, 1.114].map((y) => box([-0.478, 0.478], [y - 0.0035, y + 0.0035], [2.03, 2.066], 0.003, M.gloss)),
        );
        for (let i = -7; i <= 7; i += 1) {
            const x = i * 0.0605;
            solid.add(
                box([x - 0.0075, x + 0.0075], [0.858, 1.187], [2.03, 2.098], 0.007, M.gloss, 2, 0.04)
                    .bend(([a, b, c]) => [a, b, c + (c > 2.06 ? 0.022 * Math.cos(((b - 1.022) / 0.165) * 1.45) : 0)]),
                box([x - 0.0035, x + 0.0035], [0.87, 1.175], [2.092, 2.1025], 0.003, M.chrome, 2, 0.04)
                    .bend(([a, b, c]) => [a, b, c + 0.022 * Math.cos(((b - 1.022) / 0.165) * 1.45)]),
            );
        }
        /* The house's own R where the maker's emblem would sit */
        solid.add(new Mesh().add(
            lathe([[0.082, 2.07], [0.084, 2.122]], 56, M.satin),
            lathe([[0.084, 2.122], [0.0825, 2.131], [0.079, 2.134], [0.074, 2.126], [0.074, 2.114]], 56, M.chrome),
            lathe([[0.075, 2.116], [0.05, 2.121], [0, 2.123]], 48, M.gloss, 0.5),
            lettering('R', 0.074, 0.005, M.chrome).move(0.006, 0, 2.12),
        ).move(0, 1.022, 0));
        return { solid, glass };
    };

    const buildBumper = () => {
        const wrap = ([x, y, w]) => {
            const d = Math.max(0, Math.abs(x) - 0.6);
            return [x, y, w - d * d * 1.75];
        };
        const intake = (s) => rounded([[s * 0.5, 0.505], [s * 0.775, 0.525], [s * 0.845, 0.6], [s * 0.82, 0.705], [s * 0.5, 0.705]], 0.025, 5);
        const centre = rounded([[-0.43, 0.49], [0.43, 0.49], [0.4, 0.635], [-0.4, 0.635]], 0.02, 5);
        const face = rounded([[-0.8, 0.425, 0.04], [0.8, 0.425, 0.04], [0.935, 0.53, 0.06], [0.935, 0.79, 0.03], [-0.935, 0.79, 0.03], [-0.935, 0.53, 0.06]], 0, 5);
        const solid = new Mesh().add(
            plate(face, 1.99, 2.255, M.paint, { bevel: 0.032, steps: 4, holes: [centre, intake(1), intake(-1)] }),
            plate(centre, 2.15, 2.155, M.mesh, { bevel: 0 }),
            ...[-1, 1].flatMap((s) => [
                plate(intake(s), 2.14, 2.145, M.mesh, { bevel: 0 }),
                sweep(intake(s), [[-0.004, 2.2], [0.009 * 1, 2.2], [0.009, 2.236], [-0.002, 2.24]], M.gloss, { closed: true }),
                box(s > 0 ? [0.505, 0.815] : [-0.815, -0.505], [0.596, 0.622], [2.17, 2.236], 0.009, M.darkChrome),
                /* the two upright bands either side of the plate */
                box(s > 0 ? [0.425, 0.485] : [-0.485, -0.425], [0.5, 0.8], [2.2, 2.2665], 0.012, M.gloss),
                lathe([[0.0115, 2.25], [0.0095, 2.2575], [0, 2.2575]], 18, M.satin).move(s * 0.56, 0.748, 0),
            ]),
        ).refine(0.075).bend(wrap);
        solid.add(
            /* underrun guard */
            box([-0.62, 0.62], [0.335, 0.44], [2.05, 2.19], 0.03, M.metal, 3, 0.1).bend(([x, y, w]) => [x, y, w - (0.44 - y) * 1.1 - Math.max(0, Math.abs(x) - 0.45) * 0.4]),
            ...[-3, -2, -1, 0, 1, 2, 3].map((i) => box([i * 0.12 - 0.012, i * 0.12 + 0.012], [0.365, 0.43], [2.13, 2.2], 0.008, M.satin).bend(([x, y, w]) => [x, y, w - (0.44 - y) * 1.1])),
            /* number plate */
            box([-0.262, 0.262], [0.645, 0.762], [2.24, 2.268], 0.008, M.gloss),
            sweep(rectangle(-0.254, 0.254, 0.653, 0.754, 0.008, 3), [[-0.0015, 2.267], [0.0015, 2.267], [0.0015, 2.2695], [-0.0015, 2.2695]], M.letter, { closed: true }),
            lettering('REGENCY', 0.056, 0.002, M.letter).move(0, 0.7035, 2.268),
        );
        return solid;
    };

    /* ================================================================
       The body that stays still
       ================================================================ */
    const buildBody = () => {
        const solid = new Mesh();
        const glass = new Mesh();

        /* ---------- One side, then both ---------- */
        const half = new Mesh();
        const quarterOpening = rounded([[-2.045, 1.33], [-1.055, 1.33], [-1.055, 1.828], [-2.02, 1.828]], 0.055, 6);
        const quarter = sideWindow(rounded([[-2.2, 1.254], [-0.996, 1.254], [-0.996, 1.878, 0.02], [-2.17, 1.878, 0.02]], 0.006, 4), quarterOpening);
        half.add(
            /* front wing and rear quarter */
            plate([...rounded([[2.07, 0.6], [2.07, 1.244], [0.942, 1.244], [0.942, 0.62]], 0.008, 3), ...arch(FRONT_AXLE, 1, 5)], SIDE - 0.025, SIDE, M.paint, steelAt(1.5)),
            plate([...rounded([[-0.996, 0.76], [-0.996, 1.244], [-2.2, 1.244], [-2.2, 0.6]].reverse(), 0.008, 3), ...arch(REAR_AXLE, 1, 5)], SIDE - 0.025, SIDE, M.paint, steelAt(-1.5)),
            quarter.solid,
            /* wheel arches and the dark space inside them */
            ...[FRONT_AXLE, REAR_AXLE].flatMap((x) => [
                sweep(arch(x), [[0.004, 0.86], [0.004, 0.986], [-0.012, 0.9945], [-0.05, 0.988], [-0.088, 0.95], [-0.112, 0.888], [-0.112, 0.86]], M.paint),
                sweep(arch(x), [[0.006, 0.42], [0.006, 0.975], [-0.004, 0.975], [-0.004, 0.42]], M.cavity),
            ]),
            /* the bumper's shoulder, closing the space ahead of the arch */
            box([1.93, 2.11], [0.5, 0.785], [0.7, 0.93], 0.03, M.paint),
            /* top of the wing with the indicator */
            box([0.942, 2.06], [1.232, 1.262], [0.722, 0.884], 0.012, M.paint),
            box([1.765, 1.985], [1.258, 1.272], [0.742, 0.842], 0.007, M.satin),
            strip(1.085, 1.94), strip(-2.14, -1.02),
            /* badge plate at the start of the strip */
            box([0.975, 1.065], [1.034, 1.08], [SIDE - 0.002, SIDE + 0.012], 0.006, M.gloss),
            box([0.987, 1.053], [1.052, 1.062], [SIDE + 0.008, SIDE + 0.0145], 0.002, M.chrome),
            /* sill, running board, gutter */
            box([-0.925, 0.93], [0.49, 0.555], [0.66, 0.872], 0.015, M.paint),
            box([-0.935, 0.935], [0.452, 0.502], [0.8, 1.005], 0.02, M.satin),
            ...[0.885, 0.915, 0.945, 0.975].map((z) => box([-0.9, 0.9], [0.499, 0.506], [z - 0.0065, z + 0.0065], 0.003, M.metal)),
            box([-2.2, 0.585], [1.878, 1.888], [0.765, 0.838], 0.008, M.paint),
            /* pillars seen when the doors are open */
            box([-0.118, -0.026], [0.55, 1.87], [0.74, 0.858], 0.015, M.paint, 3, 0.3).bend(lean),
            box([-1.04, -0.965], [0.8, 1.87], [0.74, 0.858], 0.015, M.paint, 3, 0.3).bend(lean),
            box([0.885, 0.95], [0.5, 1.27], [0.7, 0.858], 0.015, M.paint),
            /* front pillar beside the windscreen */
            beam([0.925, 1.285, 0.826], [0.578, 1.875, 0.772], 0.085, 0.05, 0.014, M.paint),
            /* rear corner, lower and upper */
            box([-2.212, -2.13], [0.6, 1.244], [0.658, 0.882], 0.016, M.paint),
            box([-2.212, -2.13], [1.252, 1.878], [0.66, 0.882], 0.016, M.paint, 3, 0.3).bend(([x, y, z]) => [x, y, z - (y - BELT) * (z > 0.78 ? 0.11 : 0.06)]),
        );
        /* side exhaust: two tips just ahead of the rear wheel */
        [-0.79, -0.685].forEach((x) => half.add(
            lathe([[0.036, 0.7], [0.036, 0.975], [0.04, 0.985], [0.041, 0.99], [0.037, 0.992], [0.034, 0.986], [0.034, 0.8]], 28, M.chrome).bend(([a, b, c]) => [a * 1.2, b * 0.92, c]).move(x, 0.385, 0),
            lathe([[0.034, 0.9], [0, 0.9]], 20, M.cavity).bend(([a, b, c]) => [a * 1.2, b * 0.92, c]).move(x, 0.385, 0),
        ));
        half.add(tube([[-0.3, 0.37, 0.62], [-0.55, 0.37, 0.64], [-0.72, 0.38, 0.72]], 0.05, M.metal, { sides: 14 }));
        solid.add(half.both());
        glass.add(quarter.glass.both());

        /* indicators on the wings */
        const indicator = new Mesh().add(
            box([1.785, 1.965], [1.27, 1.316], [0.757, 0.827], 0.02, M.clear, 4, 0.05).bend(([x, y, z]) => {
                const up = (y - 1.27) / 0.046;
                return [x - up * 0.035 * smooth(1.82, 1.965, x) + up * 0.02 * smooth(1.85, 1.785, x), y, 0.792 + (z - 0.792) * (1 - 0.35 * up)];
            }),
        );
        glass.add(indicator.both());
        solid.add(new Mesh().add(
            box([1.81, 1.93], [1.27, 1.283], [0.772, 0.812], 0.006, M.amber),
            ...[0, 1, 2, 3].map((i) => box([1.82 + i * 0.028, 1.826 + i * 0.028], [1.272, 1.296], [0.77, 0.814], 0.002, M.chrome)),
        ).both());

        /* badges: they must read the right way round on both sides */
        const badge = lettering('V8', 0.044, 0.004, M.chrome).move(0.985, 0.978, SIDE);
        solid.add(badge, lettering('V8', 0.044, 0.004, M.chrome).move(-0.985, 0.978, SIDE).transform(facingLeft));

        /* fuel flap, right side only */
        solid.add(sweep(rectangle(-1.43, -1.27, 1.102, 1.228, 0.035, 5), [[-0.0018, SIDE], [0.0018, SIDE], [0.0018, SIDE + 0.0012], [-0.0018, SIDE + 0.0012]], M.cavity, { closed: true }));

        /* ---------- Roof, windscreen ---------- */
        solid.add(
            box([-2.205, 0.6], [1.878, 1.925], [-0.79, 0.79], 0.026, M.paint, 3, 0.16).bend(([x, y, z]) => {
                const top = smooth(1.89, 1.92, y);
                return [x, y + top * (0.028 * (1 - (z / 0.79) ** 2) - 0.012 * smooth(0.25, 0.6, x) ** 2), z];
            }),
            box([-2.1, 0.5], [1.85, 1.876], [-0.77, 0.77], 0.01, M.lining),
            box([0.505, 0.592], [1.848, 1.886], [-0.765, 0.765], 0.012, M.paint),
            box([0.79, 0.94], [1.235, 1.3], [-0.83, 0.83], 0.02, M.satin),
            /* antenna */
            box([-1.98, -1.8], [1.94, 1.985], [-0.03, 0.03], 0.02, M.paint).bend(([x, y, z]) => [x, y - 0.035 * smooth(-1.92, -1.8, x) * smooth(1.94, 1.98, y), z * (1 - 0.5 * smooth(1.94, 1.985, y))]),
        );
        const screen = (inset) => (u, v) => {
            const z = (u * 2 - 1) * (0.782 - inset - v * 0.052);
            return [0.918 - v * 0.336 + 0.03 * (1 - (z / 0.78) ** 2) - inset * 0.1, 1.306 + v * 0.556, z];
        };
        glass.add(patch(screen(0), 16, 10, M.glass));
        solid.add(
            /* black edge round the glass, wipers */
            patch((u, v) => screen(0.004)(u, v * 0.07), 16, 2, M.gloss),
            patch((u, v) => screen(0.004)(u, 0.94 + v * 0.06), 16, 2, M.gloss),
            ...[-0.62, 0.02].flatMap((z) => [
                beam([0.945, 1.312, z], [0.915, 1.365, z + 0.3], 0.014, 0.012, 0.005, M.satin),
                beam([0.952, 1.334, z + 0.02], [0.926, 1.362, z + 0.58], 0.008, 0.022, 0.004, M.satin),
                lathe([[0.016, 0], [0.016, 0.018], [0, 0.024]], 16, M.satin).transform(mat.chain(mat.translate(0.935, 1.298, z), mat.rotateX(-Math.PI / 2))),
            ]),
            /* inside mirror */
            box([0.5, 0.535], [1.735, 1.8], [-0.125, 0.125], 0.018, M.gloss),
            box([0.496, 0.502], [1.742, 1.793], [-0.115, 0.115], 0.003, M.chrome),
            beam([0.53, 1.79, 0], [0.585, 1.85, 0], 0.03, 0.02, 0.008, M.gloss),
        );

        /* ---------- Underside ---------- */
        solid.add(
            box([-2.15, 2.02], [0.4, 0.56], [-0.46, 0.46], 0.03, M.cavity),
            box([-0.95, 0.95], [0.42, 0.56], [-0.78, 0.78], 0.02, M.cavity),
            box([-2.19, 0.93], [0.56, 0.615], [-0.83, 0.83], 0.01, M.carpet),
            ...[FRONT_AXLE, REAR_AXLE].flatMap((x) => [
                tube([[x, WHEEL_RADIUS, -0.74], [x, WHEEL_RADIUS, 0.74]], 0.045, M.cavity, { sides: 14 }),
                lathe([[0, -0.13], [0.09, -0.11], [0.13, 0], [0.09, 0.11], [0, 0.13]], 24, M.cavity, 0.3).move(x, WHEEL_RADIUS, x > 0 ? 0.16 : 0),
            ]),
            box([0.92, 2.0], [0.62, 0.8], [-0.46, 0.46], 0.02, M.cavity),
        );

        /* ---------- Rear ---------- */
        const rear = new Mesh().add(
            box([-0.91, 0.91], [0.435, 0.69], [2.02, 2.335], 0.04, M.paint, 4, 0.08).bend(([x, y, w]) => {
                const d = Math.max(0, Math.abs(x) - 0.62);
                return [x, y, 2.02 + (w - 2.02) * (1 - d * 1.5)];
            }),
            box([-0.6, 0.6], [0.686, 0.7], [2.2, 2.31], 0.006, M.satin),
            ...Array.from({ length: 9 }, (_, i) => box([-0.56 + i * 0.13, -0.48 + i * 0.13], [0.698, 0.704], [2.215, 2.295], 0.003, M.metal)),
            box([-0.45, 0.45], [0.455, 0.53], [2.3, 2.345], 0.015, M.satin),
            box([-0.262, 0.262], [0.555, 0.665], [2.325, 2.346], 0.008, M.gloss),
            lettering('REGENCY', 0.054, 0.002, M.letter).move(0, 0.61, 2.346),
            /* lamps */
            ...[-1, 1].flatMap((s) => {
                const at = (a, b) => (s > 0 ? [a, b] : [-b, -a]);
                return [
                    box(at(0.672, 0.882), [0.695, 0.845], [2.12, 2.232], 0.016, M.gloss),
                    box(at(0.684, 0.87), [0.707, 0.833], [2.2, 2.241], 0.012, M.tail),
                    box(at(0.71, 0.844), [0.748, 0.792], [2.225, 2.2445], 0.008, M.clear),
                    sweep(rectangle(...at(0.697, 0.857), 0.72, 0.82, 0.012, 4), [[-0.004, 2.23], [0.004, 2.23], [0.004, 2.246], [-0.004, 2.246]], M.tail, { closed: true }),
                    lathe([[0.0115, 2.32], [0.0095, 2.3375], [0, 2.3375]], 18, M.satin).move(s * 0.5, 0.59, 0),
                ];
            }),
            /* frame around the rear door */
            box([-0.66, 0.66], [0.7, 0.805], [2.12, 2.205], 0.012, M.paint),
            box([-0.66, 0.66], [1.852, 1.885], [2.1, 2.21], 0.01, M.paint),
        );
        solid.add(rear.transform(facingBack));

        /* ---------- Front ---------- */
        const front = buildFront();
        solid.add(
            front.solid.transform(facingFront),
            buildBumper().transform(facingFront),
            box([1.9, 2.06], [0.8, 1.236], [-0.55, 0.55], 0.01, M.cavity),
        );
        glass.add(front.glass.transform(facingFront));
        return { solid, glass };
    };

    /* ================================================================
       Cabin
       ================================================================ */
    const seat = (width, quilted = 1) => {
        const w = width / 2;
        const bolster = (amount) => ([x, y, z]) => [x, y + amount * smooth(w * 0.62, w * 0.95, Math.abs(z)), z];
        const back = new Mesh().add(
            box([-0.15, -0.015], [0, 0.66], [-w, w], 0.055, M.leather, 4, 0.09).bend(([x, y, z]) => [
                x + 0.05 * smooth(w * 0.62, w * 0.95, Math.abs(z)) * smooth(-0.1, -0.02, x), y, z * (1 - 0.13 * smooth(0.45, 0.66, y)),
            ]),
            ...Array.from({ length: quilted }, (_, i) => {
                const part = (width * 0.66) / quilted;
                const z = -width * 0.33 + part * i;
                return box([-0.05, 0.008], [0.07, 0.59], [z + 0.006, z + part - 0.006], 0.02, M.quilt, 3);
            }),
        );
        const cushion = new Mesh().add(
            box([-0.02, 0.5], [-0.13, 0.04], [-w, w], 0.055, M.leather, 4, 0.09).bend(bolster(0.035)),
            ...Array.from({ length: quilted }, (_, i) => {
                const part = (width * 0.66) / quilted;
                const z = -width * 0.33 + part * i;
                return box([0.03, 0.47], [0, 0.052], [z + 0.006, z + part - 0.006], 0.02, M.quilt, 3);
            }),
        );
        const rest = (z) => new Mesh().add(
            box([-0.13, -0.035], [0.715, 0.88], [z - 0.125, z + 0.125], 0.045, M.leather, 4),
            ...[-0.055, 0.055].map((s) => tube([[-0.085, 0.64, z + s], [-0.085, 0.73, z + s]], 0.007, M.chrome, { sides: 8 })),
        );
        const heads = quilted > 1 ? [rest(-width * 0.33), rest(0), rest(width * 0.33)] : [rest(0)];
        return new Mesh().add(new Mesh().add(back, heads).transform(mat.rotateZ(0.2)), cushion);
    };

    const vent = (x, y, z, r) => {
        const part = new Mesh().add(
            lathe([[r, -0.02], [r, 0.012], [r * 0.93, 0.018], [r * 0.84, 0.012], [r * 0.82, -0.015]], 36, M.chrome),
            lathe([[r * 0.82, -0.012], [0, -0.014]], 30, M.cavity),
            lathe([[r * 0.2, -0.01], [r * 0.2, 0.01], [0, 0.012]], 20, M.chrome),
        );
        for (let i = 0; i < 12; i += 1) {
            part.add(box([r * 0.2, r * 0.82], [-0.0016, 0.0016], [-0.008, 0.007], 0.001, M.metal, 1).transform(mat.rotateZ((i / 12) * Math.PI * 2)));
        }
        return part.transform(mat.multiply(mat.translate(x, y, z), facingBack));
    };

    const buildCabin = () => {
        const cabin = new Mesh();
        /* Dashboard */
        cabin.add(
            box([0.43, 0.9], [1.15, 1.262], [-0.815, 0.815], 0.04, M.dash, 4),
            box([0.5, 0.9], [0.9, 1.16], [-0.815, 0.815], 0.03, M.leather),
            box([0.425, 0.5], [1.06, 1.152], [-0.8, 0.8], 0.02, M.carbon),
            box([0.44, 0.5], [0.97, 1.06], [-0.18, 0.18], 0.018, M.carbon),
            vent(0.425, 1.104, 0.7, 0.043), vent(0.425, 1.104, -0.7, 0.043),
            vent(0.44, 1.017, 0.085, 0.038), vent(0.44, 1.017, -0.085, 0.038),
            /* the two joined screens */
            box([0.415, 0.436], [1.1, 1.272], [-0.64, 0.2], 0.01, M.gloss),
            plate(rectangle(-0.625, 0.185, 1.113, 1.26, 0.008, 3), 0, 0.002, M.screen, { bevel: 0 }).transform(mat.basis([0, 0, 1], [0, 1, 0], [-1, 0, 0], [0.4145, 0, 0])),
            /* grab handle in front of the passenger */
            tube([[0.44, 1.19, 0.3], [0.4, 1.19, 0.32], [0.395, 1.19, 0.36], [0.395, 1.19, 0.56], [0.4, 1.19, 0.6], [0.44, 1.19, 0.62]], 0.014, M.chrome, { sides: 12 }),
            /* row of switches for the three locks */
            ...[-0.07, 0, 0.07].map((z) => box([0.432, 0.45], [1.066, 1.09], [z - 0.028, z + 0.028], 0.005, M.chrome)),
        );

        /* Centre console */
        cabin.add(
            box([-0.36, 0.56], [0.6, 0.86], [-0.15, 0.15], 0.03, M.leather),
            box([-0.06, 0.53], [0.852, 0.872], [-0.125, 0.125], 0.01, M.carbon),
            box([-0.36, -0.08], [0.85, 0.94], [-0.135, 0.135], 0.035, M.leather, 4),
            box([0.17, 0.31], [0.868, 0.888], [-0.052, 0.052], 0.01, M.gloss),
            box([0.36, 0.5], [0.868, 0.882], [-0.1, 0.1], 0.006, M.gloss),
            lathe([[0.034, 0], [0.034, 0.02], [0.028, 0.026], [0, 0.026]], 30, M.chrome).transform(mat.chain(mat.translate(0.1, 0.868, 0), mat.rotateX(-Math.PI / 2))),
            ...[-0.055, 0.055].map((z) => lathe([[0.042, 0], [0.042, 0.008], [0.037, 0.008], [0.037, -0.03], [0, -0.03]], 28, M.chrome).transform(mat.chain(mat.translate(0.0, 0.87, z), mat.rotateX(-Math.PI / 2)))),
        );

        /* Steering wheel, on the left */
        const rim = Array.from({ length: 64 }, (_, i) => {
            const a = (i / 64) * Math.PI * 2;
            return [Math.cos(a) * 0.185, Math.max(Math.sin(a) * 0.185, -0.158), 0];
        });
        const wheel = new Mesh().add(
            tube(rim, 0.0165, M.dash, { closed: true, sides: 14 }),
            box([-0.07, 0.07], [-0.062, 0.05], [-0.03, 0.012], 0.028, M.dash, 4),
            lathe([[0.027, 0.01], [0.026, 0.0145], [0.023, 0.0145], [0.022, 0.011]], 30, M.chrome),
            lettering('R', 0.026, 0.002, M.chrome).move(0.002, 0, 0.0118),
            ...[-1, 1].flatMap((s) => [
                box(s > 0 ? [0.06, 0.18] : [-0.18, -0.06], [-0.022, 0.024], [-0.018, 0.004], 0.009, M.darkChrome),
                box(s > 0 ? [0.078, 0.135] : [-0.135, -0.078], [-0.014, 0.018], [0.002, 0.009], 0.004, M.gloss),
                beam([s * 0.03, -0.055, -0.006], [s * 0.05, -0.15, -0.006], 0.014, 0.02, 0.006, M.darkChrome, [0, 0, 1]),
                box(s > 0 ? [0.095, 0.165] : [-0.165, -0.095], [0.03, 0.095], [-0.04, -0.034], 0.003, M.metal),
            ]),
        );
        cabin.add(
            wheel.transform(mat.chain(mat.translate(0.235, 1.055, -0.41), facingBack, mat.rotateX(-0.38))),
            beam([0.25, 1.05, -0.41], [0.5, 0.95, -0.41], 0.09, 0.09, 0.035, M.satin),
            /* pedals */
            box([0.62, 0.64], [0.68, 0.8], [-0.35, -0.29], 0.006, M.metal),
            box([0.62, 0.64], [0.72, 0.79], [-0.48, -0.38], 0.006, M.metal),
        );

        /* Seats */
        cabin.add(
            ...[-0.42, 0.42].flatMap((z) => [
                seat(0.52).move(-0.36, 0.9, z),
                box([-0.34, 0.1], [0.6, 0.79], [z - 0.2, z + 0.2], 0.03, M.satin),
            ]),
            seat(1.36, 3).move(-1.3, 0.94, 0),
            box([-1.3, -0.86], [0.6, 0.83], [-0.66, 0.66], 0.03, M.satin),
            /* luggage area */
            box([-2.12, -1.5], [0.61, 0.8], [-0.8, 0.8], 0.02, M.carpet),
            box([-2.14, -1.5], [0.8, 1.27], [0.8, 0.86], 0.02, M.lining).both(),
            box([0.5, 0.55], [1.7, 1.83], [-0.6, -0.3], 0.015, M.lining),
            box([0.5, 0.55], [1.7, 1.83], [0.3, 0.6], 0.015, M.lining),
            box([0.1, 0.3], [1.825, 1.852], [-0.1, 0.1], 0.012, M.gloss),
        );
        return cabin;
    };

    /* ================================================================
       Put together
       ================================================================ */

    /**
     * Parts: { name, solid, glass, hinge, angle, axis, box }
     * hinge, axis and angle describe how a part opens; box is the area that
     * answers to a click.
     */
    const buildCar = () => {
        const body = buildBody();
        const frontDoor = buildFrontDoor();
        const rearDoor = buildRearDoor();
        const mirrored = ({ solid, glass }) => ({ solid: solid.mirror(), glass: glass.mirror() });

        const parts = [
            { name: 'body', ...body },
            { name: 'cabin', solid: buildCabin() },
            { name: 'engine', solid: buildEngine() },
            { name: 'bonnet', solid: buildBonnet(), hinge: [0.91, 1.28, 0], axis: 'z', angle: 0.92, box: [[0.95, 1.2, -0.7], [2.12, 1.36, 0.7]] },
            { name: 'tailgate', ...buildTailgate(), hinge: [-2.2, 0, 0.655], axis: 'y', angle: 1.25, box: [[-2.5, 0.75, -0.62], [-2.15, 1.85, 0.62]] },
        ];
        [['right', 1, (door) => door], ['left', -1, mirrored]].forEach(([side, s, turn]) => {
            const area = (x0, x1) => (s > 0 ? [[x0, 0.56, 0.8], [x1, 1.87, 0.93]] : [[x0, 0.56, -0.93], [x1, 1.87, -0.8]]);
            parts.push(
                { name: `${side}-front-door`, ...turn(frontDoor), hinge: [0.93, 0, s * (SIDE + 0.008)], axis: 'y', angle: s * 1.08, box: area(-0.06, 0.92) },
                { name: `${side}-rear-door`, ...turn(rearDoor), hinge: [-0.07, 0, s * (SIDE + 0.008)], axis: 'y', angle: s * 1.08, box: area(-0.98, -0.08) },
            );
        });

        const wheel = buildWheel();
        [['front', FRONT_AXLE], ['rear', REAR_AXLE]].forEach(([name, x]) => {
            const brake = buildBrake(name === 'front');
            [1, -1].forEach((s) => {
                const place = mat.multiply(mat.translate(x, WHEEL_RADIUS, s * WHEEL_Z), s > 0 ? mat.identity() : mat.rotateY(Math.PI));
                parts.push({ name: `wheel-${name}-${s}`, solid: wheel, place, isWheel: true });
                parts.push({ name: `brake-${name}-${s}`, solid: brake, place });
            });
        });
        return parts;
    };

    Object.assign(window.Studio, { M, buildCar, WHEEL_RADIUS });
})();
