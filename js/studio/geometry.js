/**
 * 3D Studio, part 1 of 4: matrices and the shapes the car is built from.
 * Everything is plain arithmetic. No library and no model file is involved.
 *
 * Axes: x points to the front of the car, y up, z to its right. Units are metres.
 */
window.Studio = {};

(() => {
    'use strict';

    /* ================================================================
       Vectors and matrices (4 x 4, column by column, as WebGL wants them)
       ================================================================ */
    const sub = (a, b) => [a[0] - b[0], a[1] - b[1], a[2] - b[2]];
    const add = (a, b, s = 1) => [a[0] + b[0] * s, a[1] + b[1] * s, a[2] + b[2] * s];
    const dot = (a, b) => a[0] * b[0] + a[1] * b[1] + a[2] * b[2];
    const cross = (a, b) => [a[1] * b[2] - a[2] * b[1], a[2] * b[0] - a[0] * b[2], a[0] * b[1] - a[1] * b[0]];
    const normalize = (a) => {
        const length = Math.hypot(a[0], a[1], a[2]) || 1;
        return [a[0] / length, a[1] / length, a[2] / length];
    };

    const mat = {
        identity: () => [1, 0, 0, 0, 0, 1, 0, 0, 0, 0, 1, 0, 0, 0, 0, 1],
        multiply(a, b) {
            const out = new Array(16);
            for (let c = 0; c < 4; c += 1) {
                for (let r = 0; r < 4; r += 1) {
                    out[c * 4 + r] = a[r] * b[c * 4] + a[4 + r] * b[c * 4 + 1] + a[8 + r] * b[c * 4 + 2] + a[12 + r] * b[c * 4 + 3];
                }
            }
            return out;
        },
        translate: (x, y, z) => [1, 0, 0, 0, 0, 1, 0, 0, 0, 0, 1, 0, x, y, z, 1],
        scale: (x, y, z) => [x, 0, 0, 0, 0, y, 0, 0, 0, 0, z, 0, 0, 0, 0, 1],
        rotateX(a) { const c = Math.cos(a), s = Math.sin(a); return [1, 0, 0, 0, 0, c, s, 0, 0, -s, c, 0, 0, 0, 0, 1]; },
        rotateY(a) { const c = Math.cos(a), s = Math.sin(a); return [c, 0, -s, 0, 0, 1, 0, 0, s, 0, c, 0, 0, 0, 0, 1]; },
        rotateZ(a) { const c = Math.cos(a), s = Math.sin(a); return [c, s, 0, 0, -s, c, 0, 0, 0, 0, 1, 0, 0, 0, 0, 1]; },
        /** Columns are the directions of the local axes, then the origin. */
        basis: (x, y, z, o = [0, 0, 0]) => [...x, 0, ...y, 0, ...z, 0, ...o, 1],
        chain: (...list) => list.reduce(mat.multiply),
        /** shift moves the picture sideways, as a share of half its width. */
        perspective(fov, aspect, near, far, shift = 0) {
            const f = 1 / Math.tan(fov / 2);
            return [f / aspect, 0, 0, 0, 0, f, 0, 0, -shift, 0, (far + near) / (near - far), -1, 0, 0, (2 * far * near) / (near - far), 0];
        },
        orthographic: (w, h, near, far) => [1 / w, 0, 0, 0, 0, 1 / h, 0, 0, 0, 0, -2 / (far - near), 0, 0, 0, -(far + near) / (far - near), 1],
        lookAt(eye, target, up = [0, 1, 0]) {
            const z = normalize(sub(eye, target));
            const x = normalize(cross(up, z));
            const y = cross(z, x);
            return [x[0], y[0], z[0], 0, x[1], y[1], z[1], 0, x[2], y[2], z[2], 0, -dot(x, eye), -dot(y, eye), -dot(z, eye), 1];
        },
        point: (m, p) => [0, 1, 2].map((r) => m[r] * p[0] + m[4 + r] * p[1] + m[8 + r] * p[2] + m[12 + r]),
        direction: (m, p) => [0, 1, 2].map((r) => m[r] * p[0] + m[4 + r] * p[1] + m[8 + r] * p[2]),
        /** Inverse of a rotation plus translation. */
        invertRigid(m) {
            const t = [m[12], m[13], m[14]];
            const c = [0, 1, 2].map((i) => [m[i * 4], m[i * 4 + 1], m[i * 4 + 2]]);
            return [c[0][0], c[1][0], c[2][0], 0, c[0][1], c[1][1], c[2][1], 0, c[0][2], c[1][2], c[2][2], 0, -dot(c[0], t), -dot(c[1], t), -dot(c[2], t), 1];
        },
    };

    /* ================================================================
       Mesh: positions, normals, one material number per vertex
       ================================================================ */
    class Mesh {
        constructor() {
            this.positions = [];
            this.normals = [];
            this.materials = [];
            this.indices = [];
        }

        get count() { return this.materials.length; }

        vertex(p, n, material) {
            this.positions.push(p[0], p[1], p[2]);
            this.normals.push(n[0], n[1], n[2]);
            this.materials.push(material);
            return this.materials.length - 1;
        }

        triangle(a, b, c) { this.indices.push(a, b, c); }

        quad(a, b, c, d) { this.indices.push(a, b, c, a, c, d); }

        point(i) { return this.positions.slice(i * 3, i * 3 + 3); }

        normal(i) { return this.normals.slice(i * 3, i * 3 + 3); }

        /** Add other meshes to this one. */
        add(...meshes) {
            meshes.flat(9).forEach((mesh) => {
                const start = this.count;
                for (let i = 0; i < mesh.positions.length; i += 1) {
                    this.positions.push(mesh.positions[i]);
                    this.normals.push(mesh.normals[i]);
                }
                mesh.materials.forEach((m) => this.materials.push(m));
                mesh.indices.forEach((i) => this.indices.push(i + start));
            });
            return this;
        }

        /** A moved or turned copy. Only for rotations, translations and even scales. */
        transform(matrix) {
            const copy = new Mesh();
            for (let i = 0; i < this.count; i += 1) {
                copy.vertex(mat.point(matrix, this.point(i)), normalize(mat.direction(matrix, this.normal(i))), this.materials[i]);
            }
            copy.indices = this.indices.slice();
            return copy;
        }

        move(x, y, z) { return this.transform(mat.translate(x, y, z)); }

        /** The same part on the other side of the car. */
        mirror() {
            const copy = new Mesh();
            for (let i = 0; i < this.count; i += 1) {
                const [x, y, z] = this.point(i);
                const [a, b, c] = this.normal(i);
                copy.vertex([x, y, -z], [a, b, -c], this.materials[i]);
            }
            copy.indices = this.indices.slice();
            return copy;
        }

        /** This part and its mirror image. */
        both() { return new Mesh().add(this, this.mirror()); }

        /** Bend the mesh with a function. Normals follow the surface. */
        bend(fn) {
            const step = 1e-4;
            const copy = new Mesh();
            for (let i = 0; i < this.count; i += 1) {
                const p = this.point(i);
                const n = this.normal(i);
                const t = normalize(cross(n, Math.abs(n[1]) < 0.9 ? [0, 1, 0] : [1, 0, 0]));
                const b = cross(n, t);
                const along = sub(fn(add(p, t, step)), fn(add(p, t, -step)));
                const across = sub(fn(add(p, b, step)), fn(add(p, b, -step)));
                let normal = normalize(cross(along, across));
                const outside = sub(fn(add(p, n, step)), fn(add(p, n, -step)));
                if (dot(normal, outside) < 0) normal = normal.map((v) => -v);
                copy.vertex(fn(p), normal, this.materials[i]);
            }
            copy.indices = this.indices.slice();
            return copy;
        }

        /** Split long edges, so that a later bend() has enough points to follow. */
        refine(longest) {
            const limit = longest * longest;
            for (let pass = 0; pass < 8; pass += 1) {
                const middles = new Map();
                const next = [];
                let changed = false;
                const middle = (a, b) => {
                    const pa = this.point(a);
                    const pb = this.point(b);
                    const d = sub(pa, pb);
                    if (dot(d, d) <= limit) return -1;
                    const key = a < b ? `${a}/${b}` : `${b}/${a}`;
                    if (!middles.has(key)) {
                        middles.set(key, this.vertex(add(pa, d, -0.5), normalize(add(this.normal(a), this.normal(b))), this.materials[a]));
                    }
                    return middles.get(key);
                };
                for (let i = 0; i < this.indices.length; i += 3) {
                    let [a, b, c] = this.indices.slice(i, i + 3);
                    let [ab, bc, ca] = [middle(a, b), middle(b, c), middle(c, a)];
                    const cuts = (ab >= 0) + (bc >= 0) + (ca >= 0);
                    changed ||= cuts > 0;
                    if (cuts === 0) {
                        next.push(a, b, c);
                    } else if (cuts === 3) {
                        next.push(a, ab, ca, ab, b, bc, ca, bc, c, ab, bc, ca);
                    } else if (cuts === 1) {
                        while (ab < 0) [a, b, c, ab, bc, ca] = [b, c, a, bc, ca, ab];
                        next.push(a, ab, c, ab, b, c);
                    } else {
                        while (ca >= 0) [a, b, c, ab, bc, ca] = [b, c, a, bc, ca, ab];
                        next.push(ab, b, bc, a, ab, bc, a, bc, c);
                    }
                }
                this.indices = next;
                if (!changed) break;
            }
            return this;
        }
    }

    /* ================================================================
       Outlines
       ================================================================ */

    /** Polygon from [x, y, radius] corners, every corner rounded. */
    const rounded = (corners, radius = 0, steps = 6) => {
        const out = [];
        corners.forEach(([x, y, r = radius], i) => {
            const a = corners.at(i - 1);
            const b = corners[(i + 1) % corners.length];
            const da = [a[0] - x, a[1] - y];
            const db = [b[0] - x, b[1] - y];
            const la = Math.hypot(...da);
            const lb = Math.hypot(...db);
            const cosine = (da[0] * db[0] + da[1] * db[1]) / (la * lb);
            const half = Math.acos(Math.max(-1, Math.min(1, cosine))) / 2;
            const cut = Math.min(r / Math.tan(half), la * 0.49, lb * 0.49);
            if (cut < 1e-5 || !Number.isFinite(cut)) { out.push([x, y]); return; }
            const from = [x + (da[0] / la) * cut, y + (da[1] / la) * cut];
            const to = [x + (db[0] / lb) * cut, y + (db[1] / lb) * cut];
            for (let s = 0; s <= steps; s += 1) {
                const t = s / steps;
                const [u, v, w] = [(1 - t) ** 2, 2 * t * (1 - t), t * t];
                out.push([from[0] * u + x * v + to[0] * w, from[1] * u + y * v + to[1] * w]);
            }
        });
        return out;
    };

    const rectangle = (x0, x1, y0, y1, r = 0, steps = 5) => rounded([[x0, y0], [x1, y0], [x1, y1], [x0, y1]], r, steps);

    const circle = (cx, cy, r, steps = 40, from = 0, to = Math.PI * 2) => {
        const closed = Math.abs(to - from - Math.PI * 2) < 1e-6;
        return Array.from({ length: closed ? steps : steps + 1 }, (_, i) => {
            const a = from + ((to - from) * i) / steps;
            return [cx + Math.cos(a) * r, cy + Math.sin(a) * r];
        });
    };

    const area = (poly) => poly.reduce((sum, [x, y], i) => {
        const [a, b] = poly[(i + 1) % poly.length];
        return sum + x * b - a * y;
    }, 0) / 2;

    const turned = (poly, positive) => ((area(poly) > 0) === positive ? poly : poly.slice().reverse());

    /* ================================================================
       Flat shapes to triangles: holes are joined to the outline, then ears are cut
       ================================================================ */
    const side = (a, b, c) => (b[0] - a[0]) * (c[1] - a[1]) - (b[1] - a[1]) * (c[0] - a[0]);
    const same = (a, b) => Math.abs(a[0] - b[0]) < 1e-9 && Math.abs(a[1] - b[1]) < 1e-9;

    const crosses = (a, b, c, d) => {
        if (same(a, c) || same(a, d) || same(b, c) || same(b, d)) return false;
        return side(a, b, c) * side(a, b, d) < 0 && side(c, d, a) * side(c, d, b) < 0;
    };

    /** Returns the points and the triangles. The outline runs anticlockwise, holes clockwise. */
    const fill = (outer, holes = []) => {
        const points = outer.slice();
        let ring = outer.map((_, i) => i);
        const edges = [outer, ...holes].flatMap((r) => r.map((p, i) => [p, r[(i + 1) % r.length]]));
        const order = holes
            .map((hole) => [hole, Math.max(...hole.map((p) => p[0]))])
            .sort((a, b) => b[1] - a[1]);
        order.forEach(([hole]) => {
            const start = points.length;
            hole.forEach((p) => points.push(p));
            let best = null;
            hole.forEach((p, h) => ring.forEach((r, at) => {
                const q = points[r];
                const distance = (p[0] - q[0]) ** 2 + (p[1] - q[1]) ** 2;
                if (best && distance >= best.distance) return;
                if (edges.some(([a, b]) => crosses(p, q, a, b))) return;
                best = { distance, h, at };
            }));
            const loop = hole.map((_, i) => start + ((best.h + i) % hole.length));
            edges.push([points[loop[0]], points[ring[best.at]]]);
            ring = [...ring.slice(0, best.at + 1), ...loop, loop[0], ...ring.slice(best.at)];
        });

        const triangles = [];
        const flat = (i) => Math.abs(side(points[ring.at(i - 1)], points[ring[i]], points[ring[(i + 1) % ring.length]])) <= 1e-12;
        while (ring.length > 3) {
            let cut = -1;
            let quality = -1;
            for (let i = 0; i < ring.length; i += 1) {
                const [a, b, c] = [points[ring.at(i - 1)], points[ring[i]], points[ring[(i + 1) % ring.length]]];
                const turn = side(a, b, c);
                if (turn <= 1e-12) continue;
                const score = turn / Math.max((a[0] - c[0]) ** 2 + (a[1] - c[1]) ** 2, 1e-9); // prefer well-shaped triangles
                if (score <= quality) continue;
                const blocked = ring.some((r) => {
                    const p = points[r];
                    return !same(p, a) && !same(p, b) && !same(p, c) && side(a, b, p) >= 0 && side(b, c, p) >= 0 && side(c, a, p) >= 0;
                });
                if (!blocked) { quality = score; cut = i; }
            }
            if (cut < 0) cut = ring.findIndex((_, i) => flat(i));
            if (cut < 0) break;
            triangles.push([ring.at(cut - 1), ring[cut], ring[(cut + 1) % ring.length]]);
            ring.splice(cut, 1);
        }
        if (ring.length === 3) triangles.push(ring);
        return { points, triangles };
    };

    /** Outward direction at every corner of a ring, lengthened at sharp corners. */
    const miters = (ring) => ring.map((p, i) => {
        const a = ring.at(i - 1);
        const b = ring[(i + 1) % ring.length];
        const n1 = [p[1] - a[1], a[0] - p[0]];
        const n2 = [b[1] - p[1], p[0] - b[0]];
        const l1 = Math.hypot(...n1) || 1;
        const l2 = Math.hypot(...n2) || 1;
        const sum = [n1[0] / l1 + n2[0] / l2, n1[1] / l1 + n2[1] / l2];
        const square = Math.max(sum[0] ** 2 + sum[1] ** 2, 0.7);
        return [(sum[0] * 2) / square, (sum[1] * 2) / square];
    });

    /* ================================================================
       Solids
       ================================================================ */

    /**
     * A plate with rounded edges: the outline in x and y, from z0 to z1.
     * options: bevel, holes, holeBevel, back (close the rear), barrel [cx, cy, kx, ky]
     * (a slight curve in the light, as pressed steel has)
     */
    const plate = (outline, z0, z1, material, { bevel = 0.004, holeBevel = bevel, holes = [], back = true, barrel = null, steps = 3 } = {}) => {
        const mesh = new Mesh();
        const rings = [turned(outline, true), ...holes.map((hole) => turned(hole, false))];
        const directions = rings.map((ring, r) => {
            const ratio = r > 0 && bevel > 0 ? holeBevel / bevel : 1;
            return miters(ring).map(([x, y]) => [x * ratio, y * ratio]);
        });
        const capNormal = (x, y) => (barrel
            ? normalize([(x - barrel[0]) * barrel[2], (y - barrel[1]) * (barrel[3] ?? barrel[2]), 1])
            : [0, 0, 1]);

        const cap = (shapes, z, isBack) => {
            const { points, triangles } = fill(shapes[0], shapes.slice(1));
            const start = mesh.count;
            points.forEach(([x, y]) => mesh.vertex([x, y, z], isBack ? [0, 0, -1] : capNormal(x, y), material));
            triangles.forEach(([a, b, c]) => mesh.triangle(start + a, start + b, start + c));
        };
        const inset = (amount) => rings.map((ring, r) => ring.map(([x, y], i) => [
            x - directions[r][i][0] * amount,
            y - directions[r][i][1] * amount,
        ]));
        cap(inset(bevel), z1, false);
        if (back) cap(rings, z0, true);

        /* From the front, over the rounded edge, down the side: [inset, z, outward, forward] */
        const levels = [];
        for (let s = 0; s <= steps && bevel > 0; s += 1) {
            const a = (s / steps) * (Math.PI / 2);
            levels.push([bevel * (1 - Math.sin(a)), z1 - bevel * (1 - Math.cos(a)), Math.sin(a), Math.cos(a)]);
        }
        if (!bevel) levels.push([0, z1, 1, 0]);
        levels.push([0, z0, 1, 0]);

        rings.forEach((ring, r) => {
            const normals = ring.map((p, i) => {
                const q = ring[(i + 1) % ring.length];
                return normalize([q[1] - p[1], p[0] - q[0], 0]);
            });
            const smooth = (n, other) => (dot(n, other) > 0.75 ? normalize(add(n, other)) : n);
            ring.forEach((_, i) => {
                const j = (i + 1) % ring.length;
                const na = smooth(normals[i], normals.at(i - 1));
                const nb = smooth(normals[i], normals[j]);
                let previous = null;
                levels.forEach(([amount, z, outward, forward]) => {
                    const make = (k, n) => mesh.vertex(
                        [ring[k][0] - directions[r][k][0] * amount, ring[k][1] - directions[r][k][1] * amount, z],
                        normalize([n[0] * outward, n[1] * outward, forward]),
                        material,
                    );
                    const pair = [make(i, na), make(j, nb)];
                    if (previous) mesh.quad(previous[0], previous[1], pair[1], pair[0]);
                    previous = pair;
                });
            });
        });
        return mesh;
    };

    /** Box with rounded edges. Each side is given as [from, to]. "spacing" adds points for a later bend(). */
    const box = ([x0, x1], [y0, y1], [z0, z1], radius, material, steps = 3, spacing = Infinity) => {
        const mesh = new Mesh();
        const centre = [(x0 + x1) / 2, (y0 + y1) / 2, (z0 + z1) / 2];
        const half = [(x1 - x0) / 2, (y1 - y0) / 2, (z1 - z0) / 2].map(Math.abs);
        const r = Math.min(radius, ...half);
        const lines = half.map((h) => {
            const list = [];
            for (let s = 0; s <= steps; s += 1) list.push(-h + r * Math.tan((s / steps) * (Math.PI / 4)));
            const flat = 2 * (h - r);
            const cuts = Math.ceil(flat / spacing);
            const between = Array.from({ length: Math.max(0, cuts - 1) }, (_, i) => -h + r + (flat * (i + 1)) / cuts);
            return [...list, ...between, ...list.map((v) => -v).reverse()].filter((v, i, all) => i === 0 || v - all[i - 1] > 1e-7);
        });
        [[0, 1, 2], [1, 2, 0], [2, 0, 1]].forEach(([u, v, w]) => [-1, 1].forEach((sign) => {
            const start = mesh.count;
            const [us, vs] = [lines[u], lines[v]];
            us.forEach((a) => vs.forEach((b) => {
                const q = [];
                q[u] = a;
                q[v] = b;
                q[w] = sign * half[w];
                const core = q.map((value, i) => Math.max(-half[i] + r, Math.min(half[i] - r, value)));
                const face = [0, 0, 0];
                face[w] = sign;
                const n = r > 1e-6 ? normalize(sub(q, core)) : face;
                mesh.vertex(add(centre, add(core, n, r)), n, material);
            }));
            for (let a = 0; a < us.length - 1; a += 1) {
                for (let b = 0; b < vs.length - 1; b += 1) {
                    const i = start + a * vs.length + b;
                    mesh.quad(i, i + vs.length, i + vs.length + 1, i + 1);
                }
            }
        }));
        return mesh;
    };

    /** Rounded bar from one point to another. "up" turns it around its own axis. */
    const beam = (from, to, width, height, radius, material, up = [0, 1, 0]) => {
        const x = normalize(sub(to, from));
        const z = normalize(cross(x, up));
        const y = cross(z, x);
        const length = Math.hypot(...sub(to, from));
        return box([0, length], [-height / 2, height / 2], [-width / 2, width / 2], radius, material).transform(mat.basis(x, y, z, from));
    };

    /** Turned part around the z axis, from [radius, z] points. */
    const lathe = (profile, segments, material, crease = 0.8) => {
        const mesh = new Mesh();
        const normals = profile.slice(1).map((p, i) => {
            const d = [p[0] - profile[i][0], p[1] - profile[i][1]];
            const l = Math.hypot(...d) || 1;
            return [d[1] / l, -d[0] / l];
        });
        normals.forEach((n, i) => {
            const soft = (other) => {
                if (!other || n[0] * other[0] + n[1] * other[1] < crease) return n;
                const s = [n[0] + other[0], n[1] + other[1]];
                const l = Math.hypot(...s);
                return [s[0] / l, s[1] / l];
            };
            const ends = [[profile[i], soft(normals[i - 1])], [profile[i + 1], soft(normals[i + 1])]];
            const start = mesh.count;
            for (let s = 0; s <= segments; s += 1) {
                const a = (s / segments) * Math.PI * 2;
                ends.forEach(([[r, z], [nr, nz]]) => mesh.vertex(
                    [Math.cos(a) * r, Math.sin(a) * r, z],
                    [Math.cos(a) * nr, Math.sin(a) * nr, nz],
                    material,
                ));
            }
            for (let s = 0; s < segments; s += 1) {
                const k = start + s * 2;
                mesh.quad(k, k + 1, k + 3, k + 2);
            }
        });
        return mesh;
    };

    /** Round pipe along 3D points. */
    const tube = (path, radius, material, { closed = false, sides = 10 } = {}) => {
        const mesh = new Mesh();
        const count = path.length;
        const at = (i) => (closed ? path[(i + count) % count] : path[Math.max(0, Math.min(count - 1, i))]);
        let normal = null;
        for (let i = 0; i < count + (closed ? 1 : 0); i += 1) {
            const direction = normalize(sub(at(i + 1), at(i - 1)));
            normal = normal ?? cross(direction, Math.abs(direction[1]) < 0.9 ? [0, 1, 0] : [1, 0, 0]);
            normal = normalize(add(normal, direction, -dot(normal, direction)));
            const other = cross(direction, normal);
            for (let s = 0; s <= sides; s += 1) {
                const a = (s / sides) * Math.PI * 2;
                const n = add(normal.map((v) => v * Math.cos(a)), other, Math.sin(a));
                mesh.vertex(add(at(i), n, radius), n, material);
            }
            if (i > 0) {
                for (let s = 0; s < sides; s += 1) {
                    const k = (i - 1) * (sides + 1) + s;
                    mesh.quad(k, k + 1, k + sides + 2, k + sides + 1);
                }
            }
        }
        return mesh;
    };

    /**
     * A section carried along a path in the x-y plane: wheel arches, window frames, trims.
     * The section lists [distance to the right of the path, z] points.
     */
    const sweep = (path, section, material, { closed = false } = {}) => {
        const mesh = new Mesh();
        const last = path.length - 1;
        const unit = (a, b) => {
            const d = [b[1] - a[1], a[0] - b[0]];
            const l = Math.hypot(...d);
            return l > 1e-9 ? [d[0] / l, d[1] / l] : null;
        };
        const frames = path.map((p, i) => {
            const a = closed ? path.at(i - 1) : path[Math.max(0, i - 1)];
            const b = closed ? path[(i + 1) % path.length] : path[Math.min(last, i + 1)];
            const n1 = unit(a, p) ?? unit(p, b);
            const n2 = unit(p, b) ?? n1;
            const s = [n1[0] + n2[0], n1[1] + n2[1]];
            const square = Math.max(s[0] ** 2 + s[1] ** 2, 0.6);
            return { offset: [(s[0] * 2) / square, (s[1] * 2) / square], normal: normalize([s[0], s[1], 0]) };
        });
        const facing = section.map((p, i) => unit(p, section[(i + 1) % section.length]) ?? [1, 0]);
        const outwards = area(section) > 0 ? 1 : -1;

        section.forEach((p, e) => {
            const q = section[(e + 1) % section.length];
            const n = facing[e];
            const soften = (other) => {
                if (n[0] * other[0] + n[1] * other[1] < 0.7) return n;
                const s = [n[0] + other[0], n[1] + other[1]];
                const l = Math.hypot(...s);
                return [s[0] / l, s[1] / l];
            };
            const ends = [[p, soften(facing.at(e - 1))], [q, soften(facing[(e + 1) % section.length])]];
            const start = mesh.count;
            const rows = path.length + (closed ? 1 : 0);
            for (let i = 0; i < rows; i += 1) {
                const k = i % path.length;
                const { offset, normal } = frames[k];
                ends.forEach(([[o, z], [no, nz]]) => mesh.vertex(
                    [path[k][0] + offset[0] * o, path[k][1] + offset[1] * o, z],
                    normalize([normal[0] * no * outwards, normal[1] * no * outwards, nz * outwards]),
                    material,
                ));
                if (i > 0) {
                    const v = start + (i - 1) * 2;
                    mesh.quad(v, v + 1, v + 3, v + 2);
                }
            }
        });
        if (!closed) {
            [0, last].forEach((k) => {
                const { triangles, points } = fill(turned(section, true));
                const [a, b] = k === 0 ? [path[0], path[1]] : [path[last], path[last - 1]];
                const n = normalize([a[0] - b[0], a[1] - b[1], 0]);
                const start = mesh.count;
                points.forEach(([o, z]) => mesh.vertex(
                    [path[k][0] + frames[k].offset[0] * o, path[k][1] + frames[k].offset[1] * o, z],
                    n,
                    material,
                ));
                triangles.forEach(([i, j, l]) => mesh.triangle(start + i, start + j, start + l));
            });
        }
        return mesh;
    };

    /** Surface from a function of two numbers between 0 and 1. */
    const patch = (fn, columns, rows, material) => {
        const mesh = new Mesh();
        const step = 1e-3;
        for (let i = 0; i <= columns; i += 1) {
            for (let j = 0; j <= rows; j += 1) {
                const [u, v] = [i / columns, j / rows];
                const du = sub(fn(u + step, v), fn(u - step, v));
                const dv = sub(fn(u, v + step), fn(u, v - step));
                mesh.vertex(fn(u, v), normalize(cross(du, dv)), material);
                if (i > 0 && j > 0) {
                    const k = i * (rows + 1) + j;
                    mesh.quad(k, k - 1, k - rows - 2, k - rows - 1);
                }
            }
        }
        return mesh;
    };

    /* ---------- Raised lettering for the badges and the number plate ---------- */
    const BOWL = [[0.6, 0.82], [0.45, 1], [0.15, 1], [0, 0.82], [0, 0.18], [0.15, 0], [0.45, 0], [0.6, 0.18]];
    const LETTERS = {
        R: [[[0, 0], [0, 1], [0.45, 1], [0.6, 0.88], [0.6, 0.62], [0.45, 0.5], [0, 0.5]], [[0.3, 0.5], [0.62, 0]]],
        E: [[[0.55, 0], [0, 0], [0, 1], [0.55, 1]], [[0, 0.5], [0.48, 0.5]]],
        G: [[...BOWL, [0.6, 0.48], [0.34, 0.48]]],
        N: [[[0, 0], [0, 1], [0.6, 0], [0.6, 1]]],
        C: [BOWL],
        Y: [[[0, 1], [0.32, 0.48], [0.64, 1]], [[0.32, 0.48], [0.32, 0]]],
        V: [[[0, 1], [0.32, 0], [0.64, 1]]],
        3: [[[0.02, 0.86], [0.16, 1], [0.44, 1], [0.58, 0.86], [0.58, 0.66], [0.44, 0.52], [0.24, 0.52]], [[0.44, 0.52], [0.6, 0.38], [0.6, 0.16], [0.44, 0], [0.16, 0], [0, 0.14]]],
        6: [[[0.56, 0.86], [0.42, 1], [0.15, 1], [0, 0.82], [0, 0.18], [0.15, 0], [0.45, 0], [0.6, 0.16], [0.6, 0.4], [0.45, 0.56], [0.15, 0.56], [0, 0.4]]],
        8: [[[0.15, 0.53], [0.03, 0.66], [0.03, 0.86], [0.16, 1], [0.44, 1], [0.57, 0.86], [0.57, 0.66], [0.45, 0.53], [0.15, 0.53], [0, 0.38], [0, 0.16], [0.15, 0], [0.45, 0], [0.6, 0.16], [0.6, 0.38], [0.45, 0.53]]],
    };

    /** Letters of the given height, centred on 0, standing on the x-y plane and facing z. */
    const lettering = (text, height, depth, material, weight = 0.085) => {
        const mesh = new Mesh();
        let x = 0;
        [...text].forEach((letter) => {
            if (letter === ' ') { x += 0.45; return; }
            LETTERS[letter].forEach((stroke) => {
                const path = stroke.map(([a, b]) => [(a + x) * height, (b - 0.5) * height]);
                const w = weight * height;
                mesh.add(sweep(path, [[-w, 0], [w, 0], [w, depth], [-w, depth]], material));
            });
            x += 0.92;
        });
        return mesh.move((-(x - 0.3) * height) / 2, 0, 0);
    };

    Object.assign(window.Studio, {
        mat, Mesh, rounded, rectangle, circle, plate, box, beam, lathe, tube, sweep, patch, lettering,
        vector: { add, sub, dot, cross, normalize },
    });
})();
