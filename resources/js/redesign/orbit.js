/* ShiftTech redesign v2: "systems in orbit" hero.
 *
 * A pinned scroll scene. The section is several screens tall; its stage sticks
 * to the viewport while scroll progress (0..1) drives a Three.js scene:
 *   - Cape Town at dusk: Table Mountain, Devil's Peak and Lion's Head behind
 *     a city of lights (procedural terrain, lit low from the west),
 *   - a vertical beam of light standing on it,
 *   - one faceted meteor per project, orbiting the beam.
 * Chapters: 0 = hero copy, 1..N = one project each (its meteor swings to the
 * front), N+1 = closing panel. Every meteor has a real <a> label projected onto
 * it, and clicking a meteor opens its case study.
 *
 * The landscape is generated here: no images, no models. Each meteor wears its
 * project's homepage screenshot.
 * Source: resources/js/redesign/orbit.js
 * Build:  npm run build:orbit  ->  public/redesign/v2/orbit.js
 */
import {
    WebGLRenderer, Scene, PerspectiveCamera, Group, Mesh, PlaneGeometry, SphereGeometry, BufferGeometry,
    Float32BufferAttribute, MeshStandardMaterial, MeshBasicMaterial, ShaderMaterial, LineSegments,
    LineBasicMaterial, LineLoop, Points, PointsMaterial, AmbientLight, DirectionalLight, PointLight, Vector3,
    Vector2, Color, Fog, CanvasTexture, SRGBColorSpace, PMREMGenerator, Raycaster,
    ACESFilmicToneMapping, Quaternion, Matrix4, Euler, PCFShadowMap, RepeatWrapping, MirroredRepeatWrapping, NoColorSpace, TextureLoader, CustomBlending, OneFactor, ZeroFactor, AddEquation,
} from 'three';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';

/* ---------------- small math ---------------- */
const clamp = (v, a = 0, b = 1) => Math.min(b, Math.max(a, v));
const lerp = (a, b, t) => a + (b - a) * t;
const smooth = (a, b, v) => { const t = clamp((v - a) / (b - a)); return t * t * (3 - 2 * t); };
const easeOutBack = (t) => { const c = 1.3; return 1 + (c + 1) * Math.pow(t - 1, 3) + c * Math.pow(t - 1, 2); };

function mulberry32(a) {
    return () => {
        a |= 0; a = (a + 0x6D2B79F5) | 0;
        let t = Math.imul(a ^ (a >>> 15), 1 | a);
        t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
        return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
}

function valueNoise(rng) {
    const P = new Uint16Array(512), V = new Float32Array(256);
    const p = Array.from({ length: 256 }, (_, i) => i);
    for (let i = 255; i > 0; i--) { const j = Math.floor(rng() * (i + 1)); [p[i], p[j]] = [p[j], p[i]]; }
    for (let i = 0; i < 512; i++) P[i] = p[i & 255];
    for (let i = 0; i < 256; i++) V[i] = rng() * 2 - 1;
    const f = (t) => t * t * (3 - 2 * t);
    return (x, y) => {
        const xi = Math.floor(x), yi = Math.floor(y), u = f(x - xi), v = f(y - yi);
        const X = xi & 255, Y = yi & 255;
        const a = V[P[X + P[Y]]], b = V[P[X + 1 + P[Y]]], c = V[P[X + P[Y + 1]]], d = V[P[X + 1 + P[Y + 1]]];
        return a + (b - a) * u + (c - a) * v + (a - b - c + d) * u * v;
    };
}

// Additive light that leaves the canvas alpha alone, so the CSS sky behind the
// transparent canvas still shows through the beam.
const ADD = { blending: CustomBlending, blendEquation: AddEquation, blendSrc: OneFactor, blendDst: OneFactor,
    blendSrcAlpha: ZeroFactor, blendDstAlpha: OneFactor, transparent: true, depthWrite: false };

/* ---------------- Cape Town at dusk ---------------- */
// The ground is a big plane bent down very slightly away from the camera, so the
// far edge sits just under the eye line. The city lies on it; the mountain stands
// behind the city.
const Y0 = -2.4, ZC = 9, RC = 600;
const curve = (x, z) => Y0 - (0.5 * x * x + (z - ZC) * (z - ZC)) / (2 * RC);

// Table Mountain as seen from the city bowl, left to right: Devil's Peak, the
// saddle, the flat table, Kloof Nek, Lion's Head, then the low line of Signal Hill.
// Heights are in scene units above the ground, before MOUNTAIN_SCALE.
const RIDGE = [
    [-70, 0.2], [-46, 0.8], [-38, 2.0], [-32, 4.2], [-29, 6.6], [-27.4, 8.1], [-26.4, 7.9],
    [-24.3, 6.9], [-22.8, 6.8], [-21.2, 8.3], [-20.4, 8.7], [-8, 8.8], [5.6, 8.75],
    [6.8, 8.2], [8.2, 6.0], [9.8, 4.1], [11.4, 3.3], [13.4, 4.2], [15, 5.4], [16.2, 6.1],
    [17, 6.3], [17.8, 6.05], [19.4, 4.6], [21.6, 3.0], [24, 2.4], [30, 2.6], [37, 2.2],
    [46, 1.0], [70, 0.2],
];
const MOUNTAIN_SCALE = 0.95, RIDGE_W = 0.62, RIDGE_X = 6;   // height; width; the table sits behind the orbit
const ridge = (xs) => {
    const x = (xs - RIDGE_X) / RIDGE_W;
    for (let i = 1; i < RIDGE.length; i++) {
        const [x1, h1] = RIDGE[i];
        if (x <= x1) {
            const [x0, h0] = RIDGE[i - 1];
            return lerp(h0, h1, clamp((x - x0) / (x1 - x0))) * MOUNTAIN_SCALE;
        }
    }
    return RIDGE[RIDGE.length - 1][1] * MOUNTAIN_SCALE;
};
// the foot of the cliffs; Lion's Head stands a little closer to the city
const front = (xs) => -40 + 3 * smooth(9, 15, (xs - RIDGE_X) / RIDGE_W);
// height of the flat top (no noise there), for standing the beam on it
const tableTop = (x, z) => curve(x, z) + ridge(x) - 0.35;
const isTable = (xs) => { const x = (xs - RIDGE_X) / RIDGE_W; return smooth(-21.5, -20, x) * (1 - smooth(5.5, 7.5, x)); };

function buildMountain(rng, small) {
    const n = valueNoise(rng);
    const X0 = -50, X1 = 60, Z0 = -76, Z1 = -26;
    const geo = new PlaneGeometry(X1 - X0, Z1 - Z0, small ? 260 : 520, small ? 100 : 200);
    geo.rotateX(-Math.PI / 2);
    geo.translate((X0 + X1) / 2, 0, (Z0 + Z1) / 2);

    const pos = geo.attributes.position;
    const col = new Float32Array(pos.count * 3);
    const veg = new Color(0x0b1812), rock = new Color(0x3a3832), tmp = new Color();
    for (let i = 0; i < pos.count; i++) {
        const x = pos.getX(i), z = pos.getZ(i);
        const P = ridge(x);
        const zf = front(x) + n(x * 0.3, 3.1) * 0.7 + n(x * 1.1, 8.3) * 0.2;   // buttresses: the cliff line wanders
        const table = isTable(x);
        let f;
        if (z > zf) {
            // lower slopes run down toward the city, cut by gullies
            const t = clamp((z - zf) / 7.5);
            const gully = 1 - Math.abs(n(x * 0.7, z * 0.22 + 40));
            f = 0.46 * Math.pow(1 - t, 1.6) * (1 - 0.35 * gully * gully);
        } else {
            // the cliff: steep for the table, softer for the peaks; then the summit falls away behind
            const u = (zf - z) / lerp(3.2, 1.4, table);
            f = 0.46 + 0.54 * smooth(0, 1, u);
            f *= 1 - smooth(1.5, 10, zf - z) * (1 - table) * 0.65;
            f *= 1 - smooth(14, 34, zf - z) * 0.6;
        }
        let h = P * f;
        h += n(x * 0.7 + 10, z * 0.7) * 0.18 * (1 - table * smooth(0.95, 1, f)) + n(x * 2.6, z * 2.6) * 0.05;
        pos.setY(i, curve(x, z) + h - 0.35);                       // sunk a little so its edges meet the ground cleanly

        // fynbos on the slopes, bare sandstone on the cliffs and the top
        const r = smooth(0.4, 0.62, f) + n(x * 1.3, z * 1.3 + 7) * 0.15;
        tmp.copy(veg).lerp(rock, clamp(r)).multiplyScalar(0.85 + n(x * 0.8 + 3, z * 0.8) * 0.2);
        col[i * 3] = tmp.r; col[i * 3 + 1] = tmp.g; col[i * 3 + 2] = tmp.b;
    }
    geo.setAttribute('color', new Float32BufferAttribute(col, 3));
    geo.computeVertexNormals();
    const mesh = new Mesh(geo, new MeshStandardMaterial({ vertexColors: true, roughness: 1, metalness: 0 }));
    mesh.castShadow = mesh.receiveShadow = true;
    return mesh;
}

function buildGround(rng, small) {
    const n = valueNoise(rng);
    const W = 180, D = 96, CZ = -30;                        // z runs from -78 to 18
    const geo = new PlaneGeometry(W, D, small ? 120 : 220, small ? 60 : 110);
    geo.rotateX(-Math.PI / 2);
    geo.translate(0, 0, CZ);
    const pos = geo.attributes.position;
    const col = new Float32Array(pos.count * 3);
    for (let i = 0; i < pos.count; i++) {
        const x = pos.getX(i), z = pos.getZ(i);
        pos.setY(i, curve(x, z) + n(x * 0.08, z * 0.08) * 0.14 + n(x * 0.5, z * 0.5) * 0.03);
        const m = 0.02 + n(x * 0.05 + 50, z * 0.05) * 0.005;
        col[i * 3] = m * 0.4; col[i * 3 + 1] = m * 1.15; col[i * 3 + 2] = m * 1.0;
    }
    geo.setAttribute('color', new Float32BufferAttribute(col, 3));
    geo.computeVertexNormals();
    const mesh = new Mesh(geo, new MeshStandardMaterial({ vertexColors: true, roughness: 1, metalness: 0 }));
    mesh.receiveShadow = true;
    return mesh;
}

// The city at the foot of the mountain: lights strung along a grid of streets,
// thickest against the mountain and thinning toward the camera. Mostly warm
// street light, some white, a few in the brand lime.
function buildCity(rng, small) {
    const n = valueNoise(rng);
    const COUNT = small ? 6000 : 12000;
    const p = new Float32Array(COUNT * 3), c = new Float32Array(COUNT * 3);
    const A = 0.32, ca = Math.cos(A), sa = Math.sin(A), GRID = 0.75;
    let k = 0;
    for (let tries = 0; k < COUNT && tries < COUNT * 20; tries++) {
        const x = (rng() - 0.5) * 110, z = -40 + rng() * 46;
        const foot = front(x) + 2.5 + ridge(x) * 0.25;            // stop where the slopes start
        if (z > 5 || z < foot - 4) continue;
        // denser toward the mountain, with neighbourhoods and dark parks
        const near = Math.pow(smooth(5, -34, z), 1.3);
        const hood = smooth(-0.2, 0.45, n(x * 0.12, z * 0.12));
        if (rng() > (0.12 + 0.88 * near) * hood) continue;
        // snap to a street
        let u = x * ca + z * sa, v = -x * sa + z * ca;
        if (rng() < 0.5) u = Math.round(u / GRID) * GRID; else v = Math.round(v / GRID) * GRID;
        const px = u * ca - v * sa, pz = u * sa + v * ca;
        if (pz < foot - 2.5 + (rng() * 2)) continue;                // the odd house up the slope
        const up = Math.max(0, ridge(px) * 0.46 * Math.pow(1 - clamp((pz - (front(px))) / 7.5), 1.6) - 0.35);
        p.set([px, curve(px, pz) + 0.06 + (pz < front(px) + 7.5 ? up : 0), pz], k * 3);
        const r = rng(), b = (0.45 + rng() * 0.55) * (0.65 + 0.35 * near);
        const rgb = r < 0.06 ? [0.45, 0.72, 0.07] : r < 0.3 ? [0.85, 0.88, 0.95] : [1.0, 0.68, 0.36];
        c.set(rgb.map((v2) => v2 * b), k * 3);
        k++;
    }
    const cv = document.createElement('canvas');
    cv.width = cv.height = 32;
    const g = cv.getContext('2d');
    const grd = g.createRadialGradient(16, 16, 0, 16, 16, 16);
    grd.addColorStop(0, 'rgba(255,255,255,1)');
    grd.addColorStop(0.25, 'rgba(255,255,255,.55)');
    grd.addColorStop(1, 'rgba(255,255,255,0)');
    g.fillStyle = grd;
    g.fillRect(0, 0, 32, 32);
    const geo = new BufferGeometry();
    geo.setAttribute('position', new Float32BufferAttribute(p.subarray(0, k * 3), 3));
    geo.setAttribute('color', new Float32BufferAttribute(c.subarray(0, k * 3), 3));
    return new Points(geo, new PointsMaterial({
        size: 0.075, sizeAttenuation: true, map: new CanvasTexture(cv), vertexColors: true, fog: false, ...ADD,
    }));
}

/* ---------------- beam ---------------- */
const BEAM_COLOR = new Color(0xc2dc94).multiplyScalar(0.5);   // brand lime, softened so it reads as light, not neon

function buildBeam(rng) {
    const g = new Group();
    const H = 28, N = 64;

    // thin vertical filaments, brightest at the ground, fading upward
    const pos = [], col = [];
    for (let i = 0; i < N; i++) {
        const r = Math.pow(rng(), 1.4) * 0.6, a = rng() * Math.PI * 2;
        const x = Math.cos(a) * r, z = Math.sin(a) * r;
        const b = (0.06 + rng() * 0.24) * (1 - r / 0.7);
        const top = H * (0.5 + rng() * 0.5), mid = top * 0.4;
        const c0 = BEAM_COLOR.clone().multiplyScalar(b), c1 = BEAM_COLOR.clone().multiplyScalar(b * 0.6);
        pos.push(x, 0, z, x, mid, z, x, mid, z, x, top, z);
        col.push(c0.r, c0.g, c0.b, c1.r, c1.g, c1.b, c1.r, c1.g, c1.b, 0, 0, 0);
    }
    const lineGeo = new BufferGeometry();
    lineGeo.setAttribute('position', new Float32BufferAttribute(pos, 3));
    lineGeo.setAttribute('color', new Float32BufferAttribute(col, 3));
    const lines = new LineSegments(lineGeo, new LineBasicMaterial({
        vertexColors: true, ...ADD, fog: false,
    }));
    g.add(lines);

    // soft column of light: a camera-facing plane with a horizontal falloff
    const glowMat = new ShaderMaterial({
        uniforms: { uColor: { value: BEAM_COLOR }, uI: { value: 1 } },
        vertexShader: 'varying vec2 vUv; void main(){ vUv = uv; gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0); }',
        fragmentShader: `
            uniform vec3 uColor; uniform float uI; varying vec2 vUv;
            void main(){
                float x = (vUv.x - 0.5) * 2.0;
                float y = vUv.y;
                float core = (exp(-x * x * 200.0) * 0.2 + exp(-x * x * 22.0) * 0.05 + exp(-x * x * 3.0) * 0.02) * (1.0 - smoothstep(0.6, 1.0, abs(x)));
                float fy = smoothstep(0.0, 0.02, y) * (1.0 - smoothstep(0.2, 1.0, y));
                float foot = (exp(-y * 26.0) * exp(-x * x * 4.0) * 0.9 + exp(-y * 90.0) * exp(-x * x * 1.2) * 0.6)   // the splash where it lands
                    * (1.0 - smoothstep(0.55, 1.0, abs(x)));                                         // fades out before the plane's edge
                gl_FragColor = vec4(uColor * (core * fy + foot) * uI, 1.0);
            }`,
        ...ADD,
    });
    const glow = new Mesh(new PlaneGeometry(5, H), glowMat);
    glow.position.y = H / 2;
    g.add(glow);

    // where it meets the ground
    const pool = new Mesh(new PlaneGeometry(7, 7), new ShaderMaterial({
        uniforms: { uColor: { value: BEAM_COLOR } },
        vertexShader: 'varying vec2 vUv; void main(){ vUv = uv; gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0); }',
        fragmentShader: `
            uniform vec3 uColor; varying vec2 vUv;
            void main(){ float d = length(vUv - 0.5) * 2.0; gl_FragColor = vec4(uColor * (exp(-d * d * 9.0) * 1.1 + exp(-d * d * 70.0) * 1.6), 1.0); }`,
        ...ADD,
    }));
    pool.rotation.x = -Math.PI / 2;
    pool.position.y = 0.05;
    g.add(pool);

    return { group: g, glow, lines };
}

/* ---------------- meteors ---------------- */
// A Goldberg-style shell: every vertex of a subdivided icosahedron becomes a
// hexagonal (or pentagonal) plate, raised to a random height, with a chamfered
// edge and a dark core showing through the gaps. The project's homepage is
// wrapped over the plates.
function icosphere(detail) {
    const t = (1 + Math.sqrt(5)) / 2;
    const verts = [[-1, t, 0], [1, t, 0], [-1, -t, 0], [1, -t, 0], [0, -1, t], [0, 1, t], [0, -1, -t], [0, 1, -t],
        [t, 0, -1], [t, 0, 1], [-t, 0, -1], [-t, 0, 1]].map((v) => new Vector3(...v).normalize());
    let faces = [[0, 11, 5], [0, 5, 1], [0, 1, 7], [0, 7, 10], [0, 10, 11], [1, 5, 9], [5, 11, 4], [11, 10, 2], [10, 7, 6], [7, 1, 8],
        [3, 9, 4], [3, 4, 2], [3, 2, 6], [3, 6, 8], [3, 8, 9], [4, 9, 5], [2, 4, 11], [6, 2, 10], [8, 6, 7], [9, 8, 1]];
    for (let d = 0; d < detail; d++) {
        const cache = new Map();
        const mid = (a, b) => {
            const k = a < b ? a + '_' + b : b + '_' + a;
            if (!cache.has(k)) { verts.push(new Vector3().addVectors(verts[a], verts[b]).normalize()); cache.set(k, verts.length - 1); }
            return cache.get(k);
        };
        faces = faces.flatMap(([a, b, c]) => {
            const ab = mid(a, b), bc = mid(b, c), ca = mid(c, a);
            return [[a, ab, ca], [b, bc, ab], [c, ca, bc], [ab, bc, ca]];
        });
    }
    return { verts, faces };
}

const SHELL = icosphere(2);   // 162 plates

// How much of the sphere one copy of the screenshot covers: about 235° around and
// 140° top to bottom, so the whole page sits on the side that faces the camera.
const SPAN_U = 1.3 * Math.PI, SPAN_V = 0.78 * Math.PI;

// The project's homepage screenshot, wrapped over the plates like a mosaic: each
// plate shows its piece of the page, the gaps show the dark core.
function buildMeteor(rng, hex, tex, envMap) {
    const { verts, faces } = SHELL;
    const vf = verts.map(() => []);
    faces.forEach((f, fi) => f.forEach((v) => vf[v].push(fi)));
    const cent = faces.map((f) => new Vector3().add(verts[f[0]]).add(verts[f[1]]).add(verts[f[2]]).normalize());

    const tint = new Color(hex);
    const pos = [], col = [], uv = [];
    const lumpy = (v) => 1 + 0.08 * Math.sin(v.x * 2.3 + 1.1) * Math.cos(v.y * 1.7) + 0.05 * Math.sin(v.z * 3.1 + v.y * 1.3);
    const e1 = new Vector3(), e2 = new Vector3(), nn = new Vector3(), ctr = new Vector3(), dn = new Vector3();

    // uv from direction; the longitude is unwrapped around the plate centre, so no plate straddles the seam
    const uvOf = (p, ac) => {
        dn.copy(p).normalize();
        let a = Math.atan2(dn.x, dn.z);
        if (a - ac > Math.PI) a -= Math.PI * 2;
        if (a - ac < -Math.PI) a += Math.PI * 2;
        return [0.5 + a / SPAN_U, 0.5 + Math.asin(clamp(dn.y, -1, 1)) / SPAN_V];
    };

    const tri = (a, b, d, rgb, out, ac) => {
        e1.subVectors(b, a); e2.subVectors(d, a); nn.crossVectors(e1, e2);
        if (nn.dot(out) < 0) [b, d] = [d, b];
        for (const p of [a, b, d]) {
            pos.push(p.x, p.y, p.z);
            col.push(rgb[0], rgb[1], rgb[2]);
            uv.push(...uvOf(p, ac));
        }
    };

    verts.forEach((c, vi) => {
        const t1 = new Vector3().crossVectors(c, Math.abs(c.y) < 0.9 ? new Vector3(0, 1, 0) : new Vector3(1, 0, 0)).normalize();
        const t2 = new Vector3().crossVectors(c, t1);
        const ring = vf[vi].map((fi) => cent[fi])
            .sort((a, b) => Math.atan2(a.dot(t2), a.dot(t1)) - Math.atan2(b.dot(t2), b.dot(t1)));
        const s = lumpy(c);
        const raise = rng() < 0.16 ? -0.05 : rng() * 0.11;
        const rTop = s * (1 + raise), rCh = rTop - 0.03, rIn = s * 0.82;
        const at = (p, k, r) => new Vector3().lerpVectors(c, p, k).normalize().multiplyScalar(r);
        const A = ring.map((p) => at(p, 0.93, rCh));     // chamfer foot
        const B = ring.map((p) => at(p, 0.86, rTop));    // plate face
        const Q = ring.map((p) => at(p, 0.93, rIn));     // plate foot, inside the shell
        const C = c.clone().multiplyScalar(rTop);
        const ac = Math.atan2(c.x, c.z);

        // plates show the page at slightly different exposures; one in eight carries the project colour
        const k = 0.78 + rng() * 0.22;
        const top = rng() < 0.12
            ? [lerp(k, tint.r * 1.6, 0.45), lerp(k, tint.g * 1.6, 0.45), lerp(k, tint.b * 1.6, 0.45)]
            : [k, k, k];
        const edge = top.map((x) => Math.min(1, x * 1.12));
        const side = [tint.r * 0.25, tint.g * 0.25, tint.b * 0.25];

        for (let j = 0; j < ring.length; j++) {
            const j1 = (j + 1) % ring.length;
            tri(C, B[j], B[j1], top, c, ac);
            tri(B[j], A[j], A[j1], edge, c, ac);
            tri(B[j], A[j1], B[j1], edge, c, ac);
            ctr.addVectors(A[j], A[j1]).multiplyScalar(0.5);
            const out = ctr.clone().sub(c.clone().multiplyScalar(ctr.dot(c)));
            tri(A[j], Q[j], Q[j1], side, out, ac);
            tri(A[j], Q[j1], A[j1], side, out, ac);
        }
    });

    const geo = new BufferGeometry();
    geo.setAttribute('position', new Float32BufferAttribute(pos, 3));
    geo.setAttribute('color', new Float32BufferAttribute(col, 3));
    geo.setAttribute('uv', new Float32BufferAttribute(uv, 2));
    geo.computeVertexNormals();

    // the page also glows a little, like a screen, so it stays readable on the shadow side
    const shell = new Mesh(geo, new MeshStandardMaterial({
        vertexColors: true, flatShading: true, metalness: 0.25, roughness: 0.42, envMapIntensity: 0.35,
        map: tex, emissive: 0xffffff, emissiveMap: tex, emissiveIntensity: 0.3, fog: false, envMap,
    }));
    const core = new Mesh(new SphereGeometry(0.8, 24, 24), new MeshBasicMaterial({ color: 0x030405, fog: false }));
    const group = new Group();
    group.add(core, shell);
    return { group, shell };
}

/* ---------------- scene ---------------- */
function webglAvailable() {
    try {
        const c = document.createElement('canvas');
        return !!(window.WebGLRenderingContext && (c.getContext('webgl2') || c.getContext('webgl')));
    } catch {
        return false;
    }
}

async function init(root) {
    if (!webglAvailable()) {
        root.classList.add('orb--static');
        return;
    }
    root.classList.add('orb--3d');

    const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const finePointer = matchMedia('(hover: hover) and (pointer: fine)').matches;
    const $$ = (s) => Array.from(root.querySelectorAll(s));

    const stage = root.querySelector('.orb__stage');
    const canvas = root.querySelector('.orb__canvas');
    const labels = $$('.orb__label');
    const chapters = $$('[data-chapter]').sort((a, b) => a.dataset.chapter - b.dataset.chapter);
    const skies = $$('.orb__sky');
    const counter = root.querySelector('.orb__count');
    const now = root.querySelector('.orb__now');
    const kbd = root.querySelector('.orb__kbd');

    const N = labels.length;
    const LAST = N + 1;
    const STEP = (Math.PI * 2) / N;
    const RX = 3.0, RZ = 5.0, R = RZ;   // orbit radii around the beam (deep rather than wide)

    const small = Math.min(innerWidth, innerHeight) < 600;
    const renderer = new WebGLRenderer({ canvas, antialias: true, alpha: true, powerPreference: 'high-performance' });
    renderer.setClearColor(0x000000, 0);
    renderer.outputColorSpace = SRGBColorSpace;
    renderer.toneMapping = ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.05;
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = PCFShadowMap;

    const scene = new Scene();
    scene.fog = new Fog(0x08130f, 40, 150);   // a little pine haze on the mountain
    const pmrem = new PMREMGenerator(renderer);
    const envMap = pmrem.fromScene(new RoomEnvironment(), 0.04).texture;   // reflections for the meteors only
    const camera = new PerspectiveCamera(34, 1, 0.1, 160);

    // light: the last of the sun, low in the west (screen right), raking across the cliffs so every
    // buttress and gully reads; a cool twilight fill from the sky; a weak key keeps the meteors readable
    scene.add(new AmbientLight(0x9fb8ad, 0.14));
    const sun = new DirectionalLight(0xffc28a, 2.6);
    sun.target.position.set(0, 0, -32);
    sun.position.set(70, 13, -18);
    sun.castShadow = true;
    sun.shadow.mapSize.set(small ? 1024 : 2048, small ? 1024 : 2048);
    Object.assign(sun.shadow.camera, { left: -45, right: 45, top: 30, bottom: -30, near: 1, far: 170 });
    sun.shadow.bias = -0.0004;
    sun.shadow.normalBias = 0.04;
    scene.add(sun, sun.target);
    const key = new DirectionalLight(0xffffff, 0.45);
    key.position.set(-7, 6, 12);
    scene.add(key);

    const rng = mulberry32(20261204);
    scene.add(buildGround(rng, small), buildMountain(rng, small), buildCity(rng, small));

    // orbit centre sits on the beam
    // the beam lands on the table top and the orbit rings the summit. The whole system sits far
    // back on the mountain, so it is built at scale K to keep its size on screen.
    const K = 3.4;
    const BEAM_Z = -43.5;   // close to the front edge, so its light spills over onto the cliffs
    const center = new Vector3(6.5, 0, BEAM_Z);
    center.y = tableTop(center.x, center.z) + 4.6;   // high enough that the far side of the ring clears the rock
    const beam = buildBeam(rng);
    beam.group.scale.setScalar(K);
    beam.group.position.set(center.x, tableTop(center.x, center.z) - 0.05, center.z);
    scene.add(beam.group);
    // the light spilling onto the rock around the foot of the beam
    const beamLight = new PointLight(BEAM_COLOR, 7 * K * K, 12 * K, 2);
    beamLight.position.set(center.x, tableTop(center.x, center.z) + 0.8 * K, center.z);
    scene.add(beamLight);

    // stars: few, the city washes most of them out
    const STARS = small ? 350 : 700;
    const sp = new Float32Array(STARS * 3);
    for (let i = 0; i < STARS; i++) {
        const t = rng() * Math.PI * 2, u = rng() * 0.9 + 0.05, d = 60 + rng() * 40;
        sp.set([Math.cos(t) * Math.sqrt(1 - u * u) * d, u * d * 0.8 - 4, Math.sin(t) * Math.sqrt(1 - u * u) * d - 30], i * 3);
    }
    const stars = new Points(
        new BufferGeometry().setAttribute('position', new Float32BufferAttribute(sp, 3)),
        new PointsMaterial({ color: 0xd6dccf, size: 0.15, transparent: true, opacity: 0.45, depthWrite: false, fog: false }),
    );
    scene.add(stars);

    const system = new Group();
    system.position.copy(center);
    system.scale.setScalar(K);
    system.rotation.set(0.26, 0, 0.3);
    scene.add(system);
    system.add(new LineLoop(
        new BufferGeometry().setFromPoints(Array.from({ length: 200 }, (_, i) => {
            const a = (i / 200) * Math.PI * 2;
            return new Vector3(Math.sin(a) * RX, 0, Math.cos(a) * RZ);
        })),
        new LineBasicMaterial({ color: 0xc4dca0, transparent: true, opacity: 0.14, fog: false }),
    ));
    const orbit = new Group();
    system.add(orbit);

    // each meteor wears its project's homepage screenshot
    const loader = new TextureLoader();
    const maxAniso = renderer.capabilities.getMaxAnisotropy();
    const pageTexture = (url) => {
        const tex = loader.load(url);
        tex.colorSpace = SRGBColorSpace;
        tex.wrapS = tex.wrapT = MirroredRepeatWrapping;
        tex.anisotropy = maxAniso;
        return tex;
    };

    const meteors = labels.map((label, i) => {
        const m = buildMeteor(mulberry32(i * 977 + 13), label.dataset.color || '#3a5a50', pageTexture(label.dataset.img), envMap);
        const pivot = new Group();
        const a = i * STEP;
        pivot.position.set(Math.sin(a) * RX, Math.sin(a * 2) * 0.35, Math.cos(a) * RZ);
        pivot.add(m.group);
        orbit.add(pivot);
        m.shell.userData.index = i;
        return { pivot, body: m.group, shell: m.shell, label, seed: rng() * 6 };
    });
    const shells = meteors.map((m) => m.shell);

    root.classList.add('is-loaded');
    const introStart = performance.now();

    /* ---------- state ---------- */
    let progress = 0, cTarget = 0, c = 0;
    let dragTarget = 0, drag = 0, dragging = false, lastX = 0, downX = 0, moved = 0;
    let mx = 0, my = 0, mxs = 0, mys = 0;
    let visible = true, active = -1, hover = -1;
    let last = performance.now();

    const readScroll = () => {
        const r = root.getBoundingClientRect();
        progress = clamp(-r.top / Math.max(1, r.height - innerHeight));
        const u = progress * LAST;
        const k = Math.floor(u);
        cTarget = Math.min(LAST, k + smooth(0.22, 0.78, u - k));
        root.style.setProperty('--p', progress.toFixed(4));
        stage.style.setProperty('--e', smooth(0.95, 1, progress).toFixed(3));
    };

    const setActive = (k) => {
        if (k === active) return;
        active = k;
        chapters.forEach((el, i) => {
            const on = i === k;
            el.classList.toggle('is-active', on);
            el.toggleAttribute('inert', !on);
            if (on) el.removeAttribute('aria-hidden'); else el.setAttribute('aria-hidden', 'true');
        });
        if (counter) counter.textContent = chapters[k]?.dataset.label || '';
        if (now) now.textContent = String(clamp(k, 1, N)).padStart(2, '0');
        if (k >= 1 && k <= N) stage.style.setProperty('--tint', labels[k - 1].dataset.color);
    };

    const resize = () => {
        const w = stage.clientWidth, h = stage.clientHeight;
        renderer.setPixelRatio(Math.min(devicePixelRatio || 1, small ? 1.5 : 1.75));
        renderer.setSize(w, h, false);
        camera.aspect = w / h;
        camera.updateProjectionMatrix();
    };

    /* ---------- input ---------- */
    addEventListener('resize', resize, { passive: true });
    addEventListener('scroll', readScroll, { passive: true });

    const raycaster = new Raycaster();
    const ndc = new Vector2();
    const pick = (e) => {
        const r = canvas.getBoundingClientRect();
        ndc.set(((e.clientX - r.left) / r.width) * 2 - 1, -((e.clientY - r.top) / r.height) * 2 + 1);
        raycaster.setFromCamera(ndc, camera);
        const hit = raycaster.intersectObjects(shells, false)[0];
        return hit ? hit.object.userData.index : -1;
    };

    stage.addEventListener('pointermove', (e) => {
        mx = (e.clientX / innerWidth - 0.5) * 2;
        my = (e.clientY / innerHeight - 0.5) * 2;
        if (dragging) {
            dragTarget += (e.clientX - lastX) * 0.006;
            moved += Math.abs(e.clientX - lastX);
            lastX = e.clientX;
        } else if (finePointer && e.target === canvas) {
            hover = pick(e);
            canvas.style.cursor = hover >= 0 ? 'pointer' : '';
        }
    }, { passive: true });

    canvas.addEventListener('pointerdown', (e) => {
        downX = lastX = e.clientX;
        moved = 0;
        if (e.pointerType === 'touch') return;          // touch keeps scrolling the page
        dragging = true;
        root.classList.add('is-dragging');
        canvas.setPointerCapture(e.pointerId);
    });
    const release = () => { dragging = false; root.classList.remove('is-dragging'); };
    canvas.addEventListener('pointerup', release);
    canvas.addEventListener('pointercancel', release);
    canvas.addEventListener('click', (e) => {
        if (moved > 6 || Math.abs(e.clientX - downX) > 6) return;   // that was a drag
        const i = pick(e);
        if (i >= 0) location.href = labels[i].href;
    });

    kbd?.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowLeft') { dragTarget -= 0.5; e.preventDefault(); }
        if (e.key === 'ArrowRight') { dragTarget += 0.5; e.preventDefault(); }
    });

    new IntersectionObserver(([e]) => { visible = e.isIntersecting; }, { threshold: 0 }).observe(root);

    /* ---------- frame ---------- */
    const v = new Vector3(), w3 = new Vector3(), centerWorld = new Vector3(), probe = new Vector3(), dir = new Vector3();
    const mat4 = new Matrix4(), qFace = new Quaternion(), qDrift = new Quaternion(), qParent = new Quaternion(), euler = new Euler();
    const UP = new Vector3(0, 1, 0);
    const tanHalf = Math.tan((camera.fov * Math.PI) / 360);

    const frame = (time) => {
        requestAnimationFrame(frame);
        const dt = Math.min(64, time - last);
        last = time;
        if (!visible) return;

        const k = (rate) => (reduced ? 1 : 1 - Math.pow(1 - rate, dt / 16.67));
        c += (cTarget - c) * k(0.07);
        if (Math.abs(cTarget - c) < 0.0005) c = cTarget;
        if (!dragging) dragTarget *= Math.pow(0.95, dt / 16.67);
        drag += (dragTarget - drag) * k(0.12);
        mxs += (mx - mxs) * k(0.04);
        mys += (my - mys) * k(0.04);

        setActive(Math.round(c));

        const hero = 1 - clamp(c);
        const more = clamp(c - N);
        const mid = 1 - hero - more;
        const portrait = camera.aspect < 0.85;
        const t = reduced ? 0 : time;
        const intro = reduced ? 1 : clamp((time - introStart) / 1800);

        // camera: in the project chapters it tilts up a little, so the horizon sinks
        if (portrait) {
            camera.position.set(0, 9.5, lerp(23.5, 25, hero));
            camera.lookAt(0.6, lerp(5.6, 5.0, hero), 0);
        } else {
            // above the city and a little higher than the table, so the top of the mountain shows
            camera.position.set(mxs * 0.5, 9 - mys * 0.3, lerp(lerp(14.5, 15.2, hero), 16.5, more));
            camera.lookAt(0, lerp(lerp(9.15, 7.8, hero), 8.05, more), 0);
        }

        // orbit: project k comes to the front; the hero shows project 1 just arriving
        const FRONT = portrait ? 0.1 : 0.3;
        system.position.x = portrait ? 0 : center.x + 0.25 * K * hero;
        beam.group.position.x = beamLight.position.x = system.position.x;
        beam.group.position.y = tableTop(system.position.x, center.z) - 0.05;
        beamLight.position.y = beam.group.position.y + 0.8 * K;
        const seq = c >= 1 ? c - 1 : (1 - c) * 0.18;
        const sway = Math.sin(t * 0.00012) * 0.25 * (hero + more);
        orbit.rotation.y = FRONT - seq * STEP + sway + drag;

        beam.group.rotation.y = t * 0.00005;
        beam.glow.rotation.y = Math.atan2(camera.position.x - beam.group.position.x, camera.position.z - beam.group.position.z) - beam.group.rotation.y;
        beam.glow.material.uniforms.uI.value = 0.85 + Math.sin(t * 0.0013) * 0.08;
        beamLight.intensity = (14 + Math.sin(t * 0.0013) * 1.2) * K * K;
        stars.rotation.y = progress * 0.25;

        scene.updateMatrixWorld();
        system.getWorldPosition(centerWorld);
        const centerDist = camera.position.distanceTo(centerWorld);
        const W = stage.clientWidth, H = stage.clientHeight;

        // pass 1: size and screen footprint of every meteor (labels need to know who covers whom)
        meteors.forEach((o, i) => {
            const w = Math.max(0, 1 - Math.abs(c - (i + 1)));
            o.focus = Math.max(w, i === 0 ? hero * 0.6 : 0);
            const enter = reduced ? 1 : easeOutBack(clamp(intro * 1.4 - i * 0.09));
            o.s = Math.max(0.001, enter * (0.6 + 0.72 * o.focus));
            o.body.getWorldPosition(w3);
            o.dist = camera.position.distanceTo(w3);
            v.copy(w3).project(camera);
            o.sx = (v.x * 0.5 + 0.5) * W;
            o.sy = (-v.y * 0.5 + 0.5) * H;
            o.rpx = (o.s * 1.05 * K) / (o.dist * tanHalf) * (H / 2);
        });
        const covered = (px, py, self) => meteors.some((m) => m !== self && m.dist < self.dist && Math.hypot(px - m.sx, py - m.sy) < m.rpx);

        meteors.forEach((o, i) => {
            const focus = o.focus, s = o.s;
            o.body.scale.setScalar(s);

            // the page faces the camera, level with the world (not with the slanted orbit);
            // out of focus a meteor turns away and drifts; dragging spins every meteor
            o.body.getWorldPosition(w3);
            mat4.lookAt(camera.position, w3, UP);
            qFace.setFromRotationMatrix(mat4);
            const driftYaw = Math.sin(t * 0.00016 + o.seed) * 1.5 * (1 - focus) + Math.sin(t * 0.0004 + o.seed) * 0.14 * focus + drag * 2;
            const driftPitch = Math.sin(t * 0.0003 + o.seed) * 0.22 * (1 - focus) + Math.sin(t * 0.00035 + o.seed) * 0.05 * focus;
            qDrift.setFromEuler(euler.set(driftPitch, driftYaw, 0));
            o.body.parent.getWorldQuaternion(qParent);
            o.body.quaternion.copy(qParent.invert()).multiply(qFace).multiply(qDrift);
            o.shell.material.emissiveIntensity = 0.18 + 0.32 * Math.max(focus, hero * 0.4, more * 0.4);

            // label: under the meteor, to the right; on the hero and closing chapters
            const dist = o.dist, rpx = o.rpx, cx = o.sx;
            const facing = clamp((centerDist - dist) / (R * K) * 2.2 + 0.35);
            const flip = cx > W * 0.7;                        // right-hand meteors carry their label on the left
            const x = flip ? cx - rpx * 0.35 : cx + rpx * 0.55;
            const y = o.sy + rpx * 0.95;
            // keep labels off the copy column and clear of the rail, and hide them when another meteor is in the way
            const clear = (portrait ? 1 : smooth(0.46, 0.52, (flip ? x - 220 : x) / W)) * (flip ? 1 : 1 - smooth(W - 230, W - 170, x));
            let seen = 1;
            if (clear > 0 && facing > 0) {
                raycaster.set(camera.position, dir.subVectors(w3, camera.position).normalize());
                const first = raycaster.intersectObjects(shells, false)[0];
                if (first && first.object !== o.shell) seen = 0;
            }
            const lx = flip ? x - 90 : x + 90;                // middle of the label text
            if (covered(lx, y + 10, o) || covered(x, y + 10, o)) seen = 0;
            const show = Math.max(hero, more) * facing * intro * clear * seen;
            o.label.style.transform = `translate3d(${x.toFixed(1)}px, ${y.toFixed(1)}px, 0)${flip ? ' translateX(-100%)' : ''}`;
            o.label.style.opacity = show.toFixed(3);
            o.label.classList.toggle('is-on', show > 0.35);
            o.label.classList.toggle('is-hover', hover === i);
        });

        // horizon height on screen, for the sky glow behind it
        let hy = H;
        for (let z = camera.position.z - 4; z > -46; z -= 1) {
            probe.set(0, curve(0, z), z).project(camera);
            hy = Math.min(hy, (-probe.y * 0.5 + 0.5) * H);
        }
        stage.style.setProperty('--hy', hy.toFixed(0) + 'px');

        if (skies.length === 3) {
            skies[0].style.opacity = hero.toFixed(3);
            skies[1].style.opacity = mid.toFixed(3);
            skies[2].style.opacity = more.toFixed(3);
        }

        renderer.render(scene, camera);
    };

    resize();
    readScroll();
    setActive(Math.round(cTarget));
    c = cTarget;
    requestAnimationFrame(frame);
}

const root = document.querySelector('.orb');
if (root) init(root);
