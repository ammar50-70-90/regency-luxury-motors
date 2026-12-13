/**
 * 3D Studio, part 3 of 4: draws the car with WebGL 2.
 *
 * The studio is not a picture but a formula: soft light panels on the ceiling and
 * the walls, which every surface reflects according to its material.
 */
(() => {
    'use strict';

    const { mat, M } = window.Studio;

    /* ================================================================
       Materials: [red, green, blue, roughness, reflection, metal, varnish, glow]
       Colours are linear. Paint, wheels and leather are replaced by the visitor's choice.
       ================================================================ */
    const LOOK = {
        paint: [0.01, 0.01, 0.011, 0.35, 0.05, 0, 0.2, 0],
        satin: [0.013, 0.013, 0.014, 0.42, 0.05, 0, 0, 0],
        gloss: [0.004, 0.004, 0.005, 0.04, 0.05, 0, 0, 0],
        chrome: [0.78, 0.79, 0.81, 0.07, 1, 1, 0, 0],
        darkChrome: [0.2, 0.205, 0.215, 0.16, 1, 1, 0, 0],
        rubber: [0.012, 0.012, 0.0125, 0.62, 0.04, 0, 0, 0],
        tread: [0.01, 0.01, 0.0105, 0.72, 0.035, 0, 0, 0],
        rim: [0.016, 0.016, 0.018, 0.2, 0.06, 0, 0, 0],
        disc: [0.36, 0.36, 0.37, 0.3, 1, 1, 0, 0],
        caliper: [0.055, 0.056, 0.06, 0.24, 0.06, 0, 0, 0],
        ring: [0.75, 0.76, 0.78, 0.25, 0.05, 0, 0, 1],
        projector: [0.008, 0.009, 0.012, 0.03, 0.09, 0, 0, 0.5],
        tail: [0.22, 0.004, 0.006, 0.08, 0.06, 0, 0, 1],
        amber: [0.2, 0.07, 0.012, 0.2, 0.05, 0, 0, 0],
        glass: [0.006, 0.007, 0.008, 0.02, 0.05, 0, 0, 0],
        leather: [0.02, 0.02, 0.021, 0.5, 0.045, 0, 0, 0],
        quilt: [0.02, 0.02, 0.021, 0.46, 0.045, 0, 0, 0],
        dash: [0.014, 0.014, 0.015, 0.6, 0.04, 0, 0, 0],
        screen: [0.004, 0.004, 0.005, 0.06, 0.05, 0, 0, 1],
        carpet: [0.012, 0.012, 0.013, 0.95, 0.02, 0, 0, 0],
        mesh: [0.01, 0.01, 0.011, 0.35, 0.05, 0, 0, 0],
        cavity: [0.0025, 0.0025, 0.003, 0.9, 0.01, 0, 0, 0],
        letter: [0.75, 0.75, 0.74, 0.5, 0.04, 0, 0, 0],
        metal: [0.36, 0.365, 0.375, 0.3, 1, 1, 0, 0],
        clear: [0.3, 0.3, 0.31, 0.02, 0.06, 0, 0, 0],
        lining: [0.03, 0.03, 0.031, 0.95, 0.02, 0, 0, 0],
        carbon: [0.012, 0.012, 0.013, 0.1, 0.05, 0, 0, 0],
    };
    const NAMES = Object.keys(M);
    const COUNT = NAMES.length;

    /* ================================================================
       Shaders
       ================================================================ */
    const VERTEX = `#version 300 es
        layout(location = 0) in vec3 aPosition;
        layout(location = 1) in vec3 aNormal;
        layout(location = 2) in float aMaterial;
        uniform mat4 uModel, uCamera;
        centroid out vec3 vWorld, vNormal, vLocal, vLocalNormal;
        flat out int vMaterial;
        void main() {
            vec4 world = uModel * vec4(aPosition, 1.0);
            vWorld = world.xyz;
            vLocal = aPosition;
            vLocalNormal = aNormal;
            vNormal = mat3(uModel) * aNormal;
            vMaterial = int(aMaterial + 0.5);
            gl_Position = uCamera * world;
        }`;

    /* The studio: what a surface at p sees in direction r. blur goes from 0 (mirror) to 1 (matte). */
    const STUDIO = `
        uniform vec3 uEye;
        uniform float uBright;
        float panel(vec2 q, vec2 size, float soft) {
            vec2 d = smoothstep(size + soft, size - soft, abs(q));
            vec2 keep = size / (size + soft * 0.55);
            return d.x * d.y * keep.x * keep.y;
        }
        vec3 studio(vec3 p, vec3 r, float blur) {
            float k = blur * blur;
            vec3 wall = mix(vec3(0.030, 0.031, 0.034), vec3(0.085, 0.087, 0.093), smoothstep(-0.2, 0.9, r.y));
            /* the lit floor: dark close to the car, brightest a few steps away */
            float away = 0.0;
            if (r.y < -0.01) {
                vec2 g = p.xz - r.xz * (p.y / r.y);
                float d = length(g * vec2(0.72, 1.0));
                away = smoothstep(0.7, 2.2, d) * (1.0 - smoothstep(3.0, 8.5, d));
            }
            vec3 ground = vec3(0.016, 0.0165, 0.018) + vec3(0.15, 0.151, 0.155) * mix(away, 0.45, k);
            vec3 light = mix(ground, wall, smoothstep(-0.06 - k, 0.06 + k, r.y));
            if (r.y > 0.01) {
                vec2 q = p.xz + r.xz * ((3.7 - p.y) / r.y);
                float soft = 0.05 + k * 3.2;
                float lamp = panel(q - vec2(0.0, 0.0), vec2(3.4, 0.55), soft) * 3.8;
                lamp += (panel(q - vec2(0.0, 2.75), vec2(3.4, 0.28), soft) + panel(q - vec2(0.0, -2.75), vec2(3.4, 0.28), soft)) * 4.2;
                lamp += (panel(q - vec2(5.6, 0.0), vec2(0.5, 2.6), soft) + panel(q - vec2(-5.6, 0.0), vec2(0.5, 2.6), soft)) * 3.4;
                light += lamp * vec3(1.0, 0.995, 0.985) * smoothstep(0.01, 0.12, r.y);
            }
            /* tall panels left and right, and one at each end */
            float a = abs(r.z) + 1e-4;
            vec2 q = vec2(p.x, p.y) + r.xy * ((6.0 - sign(r.z) * p.z) / a);
            light += panel(q - vec2(0.4, 1.95), vec2(4.6, 0.8), 0.06 + k * 3.0) * 2.6 * smoothstep(0.02, 0.2, a);
            a = abs(r.x) + 1e-4;
            q = vec2(p.z, p.y) + r.zy * ((7.5 - sign(r.x) * p.x) / a);
            light += panel(q - vec2(0.0, 2.1), vec2(3.0, 0.6), 0.06 + k * 3.0) * 1.5 * smoothstep(0.02, 0.2, a);
            return light * uBright;
        }
        vec3 film(vec3 c) {                                   /* soft shoulder, then screen gamma */
            c = (c * (2.51 * c + 0.03)) / (c * (2.43 * c + 0.59) + 0.14);
            return pow(clamp(c, 0.0, 1.0), vec3(1.0 / 2.2));
        }`;

    const FRAGMENT = `#version 300 es
        precision highp float;
        precision highp int;
        precision highp sampler2DShadow;
        centroid in vec3 vWorld, vNormal, vLocal, vLocalNormal;
        flat in int vMaterial;
        uniform vec4 uColor[${COUNT}];
        uniform vec4 uSurface[${COUNT}];
        uniform sampler2DShadow uShadowMap;
        uniform mat4 uLight;
        uniform vec3 uSun;
        uniform float uLamps, uInside, uCabin, uMirror, uFlake;
        out vec4 outColor;
        ${STUDIO}

        float shadow(vec3 n) {
            float slope = 1.0 - max(dot(n, uSun), 0.0);
            vec3 s = (uLight * vec4(vWorld + n * (0.008 + 0.014 * slope), 1.0)).xyz * 0.5 + 0.5;
            if (any(greaterThan(abs(s - 0.5), vec3(0.5)))) return 1.0;
            s.z -= 0.0008;
            float sum = 0.0;
            for (int i = -1; i <= 1; i++) for (int j = -1; j <= 1; j++)
                sum += texture(uShadowMap, vec3(s.xy + vec2(i, j) * 0.0011, s.z));
            return sum / 9.0;
        }
        float line(float v, float width) {                    /* thin line where v is near a whole number */
            float d = abs(fract(v - 0.5) - 0.5);
            return 1.0 - smoothstep(width, width + fwidth(v) * 1.2, d);
        }
        float hash(vec3 p) { return fract(sin(dot(p, vec3(12.9898, 78.233, 37.719))) * 43758.5453); }

        void main() {
            vec3 view = normalize(uEye - vWorld);
            vec3 n = normalize(vNormal);
            /* a narrow rounded edge covers many directions in one pixel: blur its reflection, or it flickers */
            vec3 dx = dFdx(n);
            vec3 dy = dFdy(n);
            float bend = min(0.45, 0.6 * (dot(dx, dx) + dot(dy, dy)));
            if (dot(n, view) < 0.0) n = -n;
            vec3 color = uColor[vMaterial].rgb;
            float rough = uColor[vMaterial].a;
            float f0 = uSurface[vMaterial].x;
            float metal = uSurface[vMaterial].y;
            float varnish = uSurface[vMaterial].z;
            float glow = uSurface[vMaterial].w;
            float cover = 1.0;
            vec3 own = vec3(0.0);                             /* light the surface gives off itself */

            /* ---------- Details drawn on the surface ---------- */
            if (vMaterial == ${M.tread}) {
                float around = atan(vLocal.y, vLocal.x) * 0.3975 / 0.0295;
                float across = abs(vLocal.z);
                float grooves = max(1.0 - smoothstep(0.0035, 0.0052, abs(across - 0.026)), 1.0 - smoothstep(0.0035, 0.0052, abs(across - 0.068)));
                float cuts = line(around + across * 14.0, 0.085) * step(0.03, across) + line(around * 2.0 + 0.25, 0.06) * step(across, 0.022);
                cover = 1.0 - 0.85 * max(grooves, min(cuts, 1.0));
            } else if (vMaterial == ${M.disc}) {
                float r = length(vLocal.xy);
                float a = atan(vLocal.y, vLocal.x);
                vec2 hole = vec2(fract(a * 36.0 / 6.28318 + floor(r / 0.02) * 0.35) - 0.5, fract(r / 0.02) - 0.5);
                hole.x *= r * 6.28318 / 36.0 / 0.02;
                cover = mix(1.0, 0.08, 1.0 - smoothstep(0.15, 0.2, length(hole)));
                color *= 0.9 + 0.1 * sin(r * 2600.0);
            } else if (vMaterial == ${M.mesh}) {
                vec2 q = vLocal.zy / 0.0185;
                vec2 s = vec2(1.0, 1.7320508);
                vec2 a = mod(q, s) - s * 0.5;
                vec2 b = mod(q - s * 0.5, s) - s * 0.5;
                vec2 c = dot(a, a) < dot(b, b) ? a : b;
                float edge = 0.5 - max(abs(c.x), dot(abs(c), normalize(s)));
                float wire = 1.0 - smoothstep(0.07, 0.11, edge);
                cover = 0.05 + 0.95 * wire;
            } else if (vMaterial == ${M.quilt}) {
                vec3 l = abs(normalize(vLocalNormal));
                vec2 q = l.z > 0.6 ? vLocal.xy : vec2(vLocal.z, l.y > 0.6 ? vLocal.x : vLocal.y);
                q *= vec2(13.0, 9.0);
                vec2 d = vec2(q.x + q.y, q.x - q.y);
                vec2 f = abs(fract(d) - 0.5);
                float seam = smoothstep(0.36, 0.5, max(f.x, f.y));
                cover = 1.0 - 0.6 * seam;
                color *= 1.0 + 0.35 * (1.0 - seam);
                rough = mix(rough, 0.75, seam);
            } else if (vMaterial == ${M.leather} || vMaterial == ${M.dash}) {
                float grain = hash(floor(vLocal * 900.0));
                n = normalize(n + (vec3(grain, hash(floor(vLocal.zxy * 900.0)), hash(floor(vLocal.yzx * 900.0))) - 0.5) * 0.06);
            } else if (vMaterial == ${M.carbon}) {
                vec2 q = (abs(vLocalNormal.y) > 0.7 ? vLocal.xz : vLocal.zy) * 260.0;
                float weave = step(0.5, fract((floor(q.x) + floor(q.y)) * 0.25));
                color *= 0.6 + 2.6 * weave * (0.5 + 0.5 * sin(q.x * 3.14159) * sin(q.y * 3.14159));
            } else if (vMaterial == ${M.screen}) {
                vec2 q = vec2(vLocal.z, vLocal.y - 1.187);
                float dial = 0.0;
                for (int i = 0; i < 2; i++) {
                    vec2 c = q - vec2(i == 0 ? -0.515 : -0.325, 0.0);
                    float r = length(c);
                    float a = atan(c.x, c.y);
                    dial += (1.0 - smoothstep(0.0008, 0.0016, abs(r - 0.06))) * step(abs(a), 2.3) * 0.5;
                    dial += line(a * 9.0 / 2.3, 0.05) * step(abs(r - 0.053), 0.004) * step(abs(a), 2.35);
                    vec2 hand = normalize(vec2(sin(-1.5 + float(i) * 0.4), cos(-1.5 + float(i) * 0.4)));
                    dial += (1.0 - smoothstep(0.0008, 0.0016, abs(dot(c, vec2(hand.y, -hand.x))))) * step(0.018, dot(c, hand)) * step(r, 0.05);
                }
                vec2 m = q - vec2(0.02, 0.0);
                float map = step(abs(m.x), 0.145) * step(abs(m.y), 0.062);
                float road = max(1.0 - smoothstep(0.001, 0.002, abs(m.y - 0.02 * sin(m.x * 28.0))), max(line(m.x * 17.0 + m.y * 5.0, 0.02), line(m.y * 26.0 - m.x * 4.0, 0.02)) * 0.28);
                own = vec3(0.8, 0.84, 0.9) * dial * 0.9 + map * (vec3(0.02, 0.026, 0.034) + vec3(0.5, 0.56, 0.62) * road * 0.8);
                own *= step(0.0, vLocalNormal.x * -1.0 + 1.5);
            } else if (vMaterial == ${M.carpet}) {
                color *= 0.7 + 0.6 * hash(floor(vLocal * 420.0));
            }

            rough = sqrt(min(1.0, rough * rough + bend));

            /* ---------- Light ---------- */
            float facing = max(dot(n, view), 0.0);
            float edge = pow(1.0 - facing, 5.0);
            vec3 reflected = reflect(-view, n);
            float lit = shadow(n);
            /* low parts and the underside receive less light */
            float open = mix(0.3, 1.0, smoothstep(0.1, 0.95, vWorld.y + n.y * 0.25));
            bool isCabin = uCabin > 0.5;
            if (isCabin) open = mix(0.75, 1.0, lit);

            vec3 soft = vec3(0.07, 0.071, 0.075) + vec3(0.60, 0.595, 0.58) * pow(0.5 + 0.5 * n.y, 1.8) + vec3(0.17) * abs(n.z) * smoothstep(0.2, 1.7, vWorld.y) + vec3(0.08) * abs(n.x);
            soft *= open * uBright;
            vec3 sun = vec3(1.25, 1.23, 1.18) * max(dot(n, uSun), 0.0) * lit * uBright;
            vec3 diffuse = color * (1.0 - metal) * (soft + sun) * cover;

            float hidden = isCabin ? 0.4 : mix(0.45, 1.0, smoothstep(0.15, 0.8, vWorld.y)) * mix(0.72, 1.0, mix(1.0, lit, smoothstep(0.2, 0.6, dot(n, uSun))));
            vec3 mirror = studio(vWorld, reflected, rough) * hidden * cover;
            vec3 tint = mix(vec3(f0), color, metal);
            vec3 strength = tint + (max(vec3(1.0 - rough), tint) - tint) * edge;
            vec3 result = diffuse + mirror * strength;

            if (vMaterial == ${M.paint}) {
                /* metallic flakes under the varnish, then the varnish itself */
                vec3 flakes = studio(vWorld, reflected, 0.62) * color * uFlake * 1.5;
                float coat = 0.045 + 0.955 * edge;
                result = diffuse + flakes * hidden + mirror * mix(0.085 + 0.5 * edge, coat, varnish);
            }

            if (vMaterial == ${M.ring}) own = vec3(1.0, 0.98, 0.95) * 2.6 * uLamps;
            if (vMaterial == ${M.projector}) own = vec3(1.0, 0.98, 0.94) * 1.3 * uLamps * smoothstep(0.75, 1.0, facing);
            if (vMaterial == ${M.tail}) own = vec3(0.30, 0.006, 0.008) * uLamps * (0.35 + 0.65 * step(0.5, fract(vLocal.y * 110.0)));
            if (vMaterial == ${M.amber}) own = vec3(0.35, 0.12, 0.01) * uLamps * 0.6;
            result += own;

            float alpha = 1.0;
            if (vMaterial == ${M.glass}) {
                /* the windows behind the driver are darker */
                alpha = vLocal.x < -0.07 ? 0.8 : 0.36;
                float f = 0.05 + 0.95 * edge;
                if (uInside > 0.5) { alpha *= 0.62; f *= 0.12; }
                vec3 shine = studio(vWorld, reflected, 0.02) * f;
                alpha = clamp(alpha + f * 0.6, 0.0, 1.0);
                result = color * soft * alpha + shine;
            } else if (vMaterial == ${M.clear}) {
                float f = 0.05 + 0.95 * edge;
                alpha = 0.14 + f * 0.6;
                result = color * soft * 0.22 + studio(vWorld, reflected, 0.02) * f + vec3(1.0, 0.98, 0.95) * uLamps * 0.06;
            }
            outColor = vec4(film(result), alpha);
            if (vMaterial == ${M.glass} || vMaterial == ${M.clear}) outColor.rgb = film(result);
        }`;

    const FLOOR_VERTEX = `#version 300 es
        layout(location = 0) in vec3 aPosition;
        uniform mat4 uCamera, uLight;
        out vec3 vWorld;
        out vec4 vShadow;
        void main() {
            vWorld = aPosition;
            vShadow = uLight * vec4(aPosition, 1.0);
            gl_Position = uCamera * vec4(aPosition, 1.0);
        }`;

    const FLOOR_FRAGMENT = `#version 300 es
        precision highp float;
        precision highp sampler2DShadow;
        in vec3 vWorld;
        in vec4 vShadow;
        uniform sampler2DShadow uShadowMap;
        uniform vec3 uStage;
        uniform float uFloor, uLamps;
        out vec4 outColor;
        ${STUDIO}
        float soft(vec2 p, vec2 size, float s) {
            vec2 d = smoothstep(size + s, size - s, abs(p));
            return d.x * d.y;
        }
        void main() {
            vec2 p = vWorld.xz;
            vec3 s = vShadow.xyz * 0.5 + 0.5;
            float lit = 0.0;
            for (int i = -2; i <= 2; i++) for (int j = -2; j <= 2; j++)
                lit += texture(uShadowMap, vec3(s.xy + vec2(i, j) * 0.0075, s.z - 0.002));
            lit /= 25.0;
            /* the dark under the car, darkest at the tyres */
            float under = 1.0 - 0.78 * soft(p, vec2(2.15, 0.82), 0.55);
            for (int i = 0; i < 4; i++) {
                vec2 c = vec2(i < 2 ? 1.445 : -1.445, i % 2 == 0 ? 0.82 : -0.82);
                under *= 1.0 - 0.7 * soft(p - c, vec2(0.13, 0.13), 0.17);
            }
            float far = length(p * vec2(0.82, 1.0));
            float pool = 1.0 - smoothstep(0.4, 6.0, far);
            vec3 color = vec3(0.92, 0.925, 0.95) * uFloor * (0.15 + 0.85 * pool * pool) * mix(0.34, 1.0, lit) * under;
            /* light thrown forward by the lamps */
            float beam = smoothstep(2.2, 3.4, p.x) * (1.0 - smoothstep(3.2, 7.0, p.x));
            beam *= exp(-pow((abs(p.y) - 0.62) / (0.25 + (p.x - 2.2) * 0.22), 2.0));
            color += vec3(1.0, 0.98, 0.94) * beam * uLamps * 0.10;
            vec3 view = normalize(uEye - vWorld);
            float edge = pow(1.0 - max(view.y, 0.0), 4.0);
            float clear = mix(0.07, 0.24, edge) * (1.0 - smoothstep(1.6, 3.6, far));
            float fade = smoothstep(2.4, 5.6, far);
            outColor = vec4(mix(film(color), uStage, fade), mix(1.0 - clear, 1.0, fade));
        }`;

    const SHADOW_VERTEX = `#version 300 es
        layout(location = 0) in vec3 aPosition;
        uniform mat4 uModel, uLight;
        void main() { gl_Position = uLight * uModel * vec4(aPosition, 1.0); }`;

    const SHADOW_FRAGMENT = `#version 300 es
        precision mediump float;
        void main() {}`;

    /* ================================================================
       Renderer
       ================================================================ */
    const SHADOW_SIZE = 2048;
    const SUN = window.Studio.vector.normalize([0.16, 1, 0.3]);

    /** Returns { draw, resize, placeOf, cameraOf, gl } or null when the browser has no WebGL 2. */
    const createRenderer = (canvas, parts) => {
        const gl = canvas.getContext('webgl2', { antialias: true, alpha: false, powerPreference: 'high-performance' });
        if (!gl) return null;

        const program = (vertex, fragment) => {
            const id = gl.createProgram();
            [[gl.VERTEX_SHADER, vertex], [gl.FRAGMENT_SHADER, fragment]].forEach(([type, source]) => {
                const shader = gl.createShader(type);
                gl.shaderSource(shader, source);
                gl.compileShader(shader);
                gl.attachShader(id, shader);
            });
            gl.linkProgram(id);
            if (!gl.getProgramParameter(id, gl.LINK_STATUS)) {
                const notes = gl.getAttachedShaders(id).map((shader) => gl.getShaderInfoLog(shader)).join('\n');
                throw new Error(`Studio shader: ${gl.getProgramInfoLog(id)}\n${notes}`);
            }
            const uniforms = {};
            for (let i = 0; i < gl.getProgramParameter(id, gl.ACTIVE_UNIFORMS); i += 1) {
                const name = gl.getActiveUniform(id, i).name.replace('[0]', '');
                uniforms[name] = gl.getUniformLocation(id, name);
            }
            return { id, uniforms };
        };
        const carProgram = program(VERTEX, FRAGMENT);
        const floorProgram = program(FLOOR_VERTEX, FLOOR_FRAGMENT);
        const shadowProgram = program(SHADOW_VERTEX, SHADOW_FRAGMENT);

        /* ---------- Geometry on the graphics card ---------- */
        const buffers = new Map();              // wheels share one mesh
        const upload = (mesh) => {
            if (!mesh || !mesh.count) return null;
            if (buffers.has(mesh)) return buffers.get(mesh);
            const data = new Float32Array(mesh.count * 7);
            for (let i = 0; i < mesh.count; i += 1) {
                data.set(mesh.positions.slice(i * 3, i * 3 + 3), i * 7);
                data.set(mesh.normals.slice(i * 3, i * 3 + 3), i * 7 + 3);
                data[i * 7 + 6] = mesh.materials[i];
            }
            const array = gl.createVertexArray();
            gl.bindVertexArray(array);
            gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
            gl.bufferData(gl.ARRAY_BUFFER, data, gl.STATIC_DRAW);
            [[0, 3, 0], [1, 3, 12], [2, 1, 24]].forEach(([slot, size, offset]) => {
                gl.enableVertexAttribArray(slot);
                gl.vertexAttribPointer(slot, size, gl.FLOAT, false, 28, offset);
            });
            gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, gl.createBuffer());
            gl.bufferData(gl.ELEMENT_ARRAY_BUFFER, new Uint32Array(mesh.indices), gl.STATIC_DRAW);
            gl.bindVertexArray(null);
            const buffer = { array, count: mesh.indices.length };
            buffers.set(mesh, buffer);
            return buffer;
        };
        const items = parts.map((part) => ({ part, solid: upload(part.solid), glass: upload(part.glass) }));

        const floor = gl.createVertexArray();
        gl.bindVertexArray(floor);
        gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
        gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-30, 0, -30, 30, 0, -30, -30, 0, 30, 30, 0, 30]), gl.STATIC_DRAW);
        gl.enableVertexAttribArray(0);
        gl.vertexAttribPointer(0, 3, gl.FLOAT, false, 0, 0);
        gl.bindVertexArray(null);

        /* ---------- Shadow map ---------- */
        const shadowMap = gl.createTexture();
        gl.bindTexture(gl.TEXTURE_2D, shadowMap);
        gl.texStorage2D(gl.TEXTURE_2D, 1, gl.DEPTH_COMPONENT24, SHADOW_SIZE, SHADOW_SIZE);
        [
            [gl.TEXTURE_MIN_FILTER, gl.LINEAR], [gl.TEXTURE_MAG_FILTER, gl.LINEAR],
            [gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE], [gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE],
            [gl.TEXTURE_COMPARE_MODE, gl.COMPARE_REF_TO_TEXTURE], [gl.TEXTURE_COMPARE_FUNC, gl.LEQUAL],
        ].forEach(([name, value]) => gl.texParameteri(gl.TEXTURE_2D, name, value));
        const shadowTarget = gl.createFramebuffer();
        gl.bindFramebuffer(gl.FRAMEBUFFER, shadowTarget);
        gl.framebufferTexture2D(gl.FRAMEBUFFER, gl.DEPTH_ATTACHMENT, gl.TEXTURE_2D, shadowMap, 0);
        gl.drawBuffers([gl.NONE]);
        gl.bindFramebuffer(gl.FRAMEBUFFER, null);

        const lightMatrix = mat.multiply(
            mat.orthographic(3.7, 3.7, 1, 14),
            mat.lookAt(window.Studio.vector.add([0, 0.6, 0], SUN, 7), [0, 0.6, 0], [1, 0, 0]),
        );

        const colors = new Float32Array(COUNT * 4);
        const surfaces = new Float32Array(COUNT * 4);
        const setLooks = (changes) => NAMES.forEach((name, i) => {
            const look = changes[name] ?? LOOK[name];
            colors.set(look.slice(0, 4), i * 4);
            surfaces.set(look.slice(4), i * 4);
        });

        /** Where a part stands, given how far it is open (0 to 1) and how far the wheels have turned. */
        const placeOf = (part, state) => {
            if (part.place) return part.isWheel ? mat.multiply(part.place, mat.rotateZ(state.wheelAngle ?? 0)) : part.place;
            const open = state.open[part.name] ?? 0;
            if (!part.hinge || open === 0) return mat.identity();
            const turn = part.axis === 'y' ? mat.rotateY(part.angle * open) : mat.rotateZ(part.angle * open);
            const [x, y, z] = part.hinge;
            return mat.chain(mat.translate(x, y, z), turn, mat.translate(-x, -y, -z));
        };

        const submit = (buffer) => {
            gl.bindVertexArray(buffer.array);
            gl.drawElements(gl.TRIANGLES, buffer.count, gl.UNSIGNED_INT, 0);
        };

        /** Projection and view together, from a description of the camera. */
        const cameraOf = ({ eye, target, fov, shift = 0, inside = false }) => mat.multiply(
            mat.perspective(fov, canvas.clientWidth / Math.max(1, canvas.clientHeight), inside ? 0.04 : 0.12, 60, shift),
            mat.lookAt(eye, target),
        );

        /**
         * state: eye, target, fov, shift, open {part: 0..1}, looks {material: values},
         *        flake, lamps, bright, stage [r, g, b], floor, inside
         */
        let shadowFor = '';                     // which parts the shadow map was drawn for
        const draw = (state) => {
            const places = items.map(({ part }) => placeOf(part, state));
            const camera = cameraOf(state);
            setLooks(state.looks);

            gl.enable(gl.DEPTH_TEST);
            gl.disable(gl.BLEND);
            gl.depthMask(true);

            /* 1. Shadows, seen from the light. Drawn again only when a part has moved. */
            const open = JSON.stringify(state.open);
            if (open !== shadowFor) {
                shadowFor = open;
                gl.bindFramebuffer(gl.FRAMEBUFFER, shadowTarget);
                gl.viewport(0, 0, SHADOW_SIZE, SHADOW_SIZE);
                gl.clear(gl.DEPTH_BUFFER_BIT);
                gl.useProgram(shadowProgram.id);
                gl.uniformMatrix4fv(shadowProgram.uniforms.uLight, false, lightMatrix);
                items.forEach(({ solid }, i) => {
                    if (!solid) return;
                    gl.uniformMatrix4fv(shadowProgram.uniforms.uModel, false, places[i]);
                    submit(solid);
                });
                gl.bindFramebuffer(gl.FRAMEBUFFER, null);
            }

            gl.viewport(0, 0, canvas.width, canvas.height);
            gl.clearColor(...state.stage, 1);
            gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT);
            gl.activeTexture(gl.TEXTURE0);
            gl.bindTexture(gl.TEXTURE_2D, shadowMap);

            const u = carProgram.uniforms;
            const start = () => {
                gl.useProgram(carProgram.id);
                gl.uniform4fv(u.uColor, colors);
                gl.uniform4fv(u.uSurface, surfaces);
                gl.uniform1i(u.uShadowMap, 0);
                gl.uniform3fv(u.uSun, SUN);
                gl.uniform3fv(u.uEye, state.eye);
                gl.uniform1f(u.uLamps, state.lamps);
                gl.uniform1f(u.uBright, state.bright);
                gl.uniform1f(u.uInside, state.inside ? 1 : 0);
                gl.uniform1f(u.uFlake, state.flake);
                gl.uniformMatrix4fv(u.uCamera, false, camera);
                gl.uniformMatrix4fv(u.uLight, false, lightMatrix);
            };
            const drawItems = (kind, flip = null) => items.forEach((item, i) => {
                if (!item[kind]) return;
                if (flip && (item.part.name === 'cabin' || item.part.name === 'engine')) return;
                gl.uniformMatrix4fv(u.uModel, false, flip ? mat.multiply(flip, places[i]) : places[i]);
                gl.uniform1f(u.uCabin, item.part.name === 'cabin' ? 1 : 0);
                submit(item[kind]);
            });

            /* Depth first, then colour: every point is lit once, however many surfaces lie behind it. */
            const drawSolid = (flip = null) => {
                gl.colorMask(false, false, false, false);
                drawItems('solid', flip);
                gl.colorMask(true, true, true, true);
                gl.depthFunc(gl.LEQUAL);
                drawItems('solid', flip);
                gl.depthFunc(gl.LESS);
            };

            /* 2. The reflection in the polished floor, then the floor over it */
            if (!state.inside) {
                start();
                drawSolid(mat.scale(1, -1, 1));
                gl.clear(gl.DEPTH_BUFFER_BIT);
            }
            gl.enable(gl.BLEND);
            gl.blendFunc(gl.SRC_ALPHA, gl.ONE_MINUS_SRC_ALPHA);
            const f = floorProgram.uniforms;
            gl.useProgram(floorProgram.id);
            gl.uniformMatrix4fv(f.uCamera, false, camera);
            gl.uniformMatrix4fv(f.uLight, false, lightMatrix);
            gl.uniform1i(f.uShadowMap, 0);
            gl.uniform3fv(f.uEye, state.eye);
            gl.uniform3fv(f.uStage, state.stage);
            gl.uniform1f(f.uFloor, state.floor);
            gl.uniform1f(f.uLamps, state.lamps);
            gl.uniform1f(f.uBright, 1);
            gl.bindVertexArray(floor);
            gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4);
            gl.disable(gl.BLEND);

            /* 3. The car, then its glass */
            start();
            drawSolid();
            gl.enable(gl.BLEND);
            gl.depthMask(false);
            drawItems('glass');
            gl.depthMask(true);
            gl.disable(gl.BLEND);
            gl.bindVertexArray(null);
        };

        /** Match the canvas to its size on the page, with so many pixels per page pixel. Returns true when it changed. */
        const resize = (ratio = 2) => {
            const width = Math.max(1, Math.round(canvas.clientWidth * ratio));
            const height = Math.max(1, Math.round(canvas.clientHeight * ratio));
            if (canvas.width === width && canvas.height === height) return false;
            canvas.width = width;
            canvas.height = height;
            return true;
        };

        return { draw, resize, placeOf, cameraOf, gl };
    };

    Object.assign(window.Studio, { createRenderer, LOOK });
})();
