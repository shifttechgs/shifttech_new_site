/* ShiftTech redesign v2: the globe section after the hero (after hamol.studio's Earth).
 *
 * A lit Earth (day side, and city lights on the night side) beside the headline, with
 * Cape Town marked, and arcs from Cape Town to every continent. Scrolling pulls
 * the camera back to the whole world, and it settles as a band: headline left, a small
 * globe in the middle, a line and the calls to action right.
 * Drag turns the globe while it sits beside the headline.
 * Without WebGL or with reduced motion: the copy alone, no pin.
 *
 * It arrives with the hero's light: world.js flies the collapsed drum down onto Cape Town,
 * and the marker lights up as it lands. All of it in the same dark, starry space as the hero.
 * This module only builds and updates the scene; world.js renders it.
 * Source: resources/js/redesign/globe.js   Build: npm run build:3d
 * Earth textures: Solar System Scope (CC BY 4.0), from NASA imagery.
 */
import {
    Scene, Color, PerspectiveCamera, Group, Mesh, SphereGeometry, ShaderMaterial, ImageBitmapLoader, Texture, DataTexture,
    SRGBColorSpace, Vector3, BufferGeometry, Float32BufferAttribute, Points, PointsMaterial, Line,
    LineBasicMaterial, MeshBasicMaterial, RingGeometry, BackSide, AdditiveBlending, QuadraticBezierCurve3,
    DoubleSide,
} from 'three';
import { makeStars } from './stars.js';

const clamp = (v, a = 0, b = 1) => Math.min(b, Math.max(a, v));
const lerp = (a, b, t) => a + (b - a) * t;
const smooth = (a, b, v) => { const t = clamp((v - a) / (b - a)); return t * t * (3 - 2 * t); };
const D2R = Math.PI / 180;

// lat/lon to a point on three's SphereGeometry (u = 0 at 180°W)
function toVec(lat, lon, r = 1) {
    const phi = ((lon + 180) / 360) * Math.PI * 2;
    const th = (90 - lat) * D2R;
    return new Vector3(-Math.cos(phi) * Math.sin(th) * r, Math.cos(th) * r, Math.sin(phi) * Math.sin(th) * r);
}

const PLACES = [
    { key: 'cpt', lat: -33.92, lon: 18.42 },
    { key: 'hre', lat: -17.83, lon: 31.05 },
];

const earthVert = /* glsl */`
    varying vec2 vUv;
    varying vec3 vN;
    varying vec3 vP;
    void main() {
        vUv = uv;
        vN = normalize(mat3(modelMatrix) * normal);
        vec4 wp = modelMatrix * vec4(position, 1.0);
        vP = wp.xyz;
        gl_Position = projectionMatrix * viewMatrix * wp;
    }`;
const earthFrag = /* glsl */`
    uniform sampler2D uDay;
    uniform sampler2D uNight;
    uniform sampler2D uClouds;
    uniform float uCloudOn;
    uniform float uCloudShift;
    uniform vec3 uSun;
    varying vec2 vUv;
    varying vec3 vN;
    varying vec3 vP;
    void main() {
        vec3 n = normalize(vN);
        vec3 L = normalize(uSun);
        vec3 V = normalize(cameraPosition - vP);
        float d = dot(n, L);
        vec3 day = texture2D(uDay, vUv).rgb;
        vec3 night = texture2D(uNight, vUv).rgb;
        float lit = smoothstep(-0.12, 0.28, d);
        // photographic: real colour, only a touch calmer than the raw map
        float g = dot(day, vec3(0.299, 0.587, 0.114));
        vec3 col = mix(vec3(g), day, 0.86);
        // water: the map's blue areas take a soft sun glint
        float ocean = smoothstep(0.02, 0.10, day.b - max(day.r, day.g * 0.92));
        vec3 H = normalize(L + V);
        float glint = pow(max(dot(n, H), 0.0), 70.0) * ocean * 0.55;
        // cloud shadow on the ground, offset towards the night side
        float cs = uCloudOn * texture2D(uClouds, vUv + vec2(uCloudShift - 0.0015, 0.0)).r;
        vec3 dayCol = col * (0.06 + 0.94 * max(d, 0.0)) * (1.0 - cs * 0.28) + vec3(1.0, 0.96, 0.88) * glint * max(d, 0.0);
        vec3 nightCol = pow(night, vec3(1.4)) * vec3(1.0, 0.82, 0.58) * 1.25;
        vec3 outc = mix(nightCol, dayCol, lit);
        // a thin, faint atmosphere at the lit edge only: what a photo from orbit shows
        float limb = pow(1.0 - max(dot(n, V), 0.0), 3.0) * smoothstep(-0.1, 0.5, d);
        outc += vec3(0.42, 0.58, 0.82) * limb * 0.35;
        gl_FragColor = vec4(outc, 1.0);
        #include <colorspace_fragment>
    }`;
const haloFrag = /* glsl */`
    uniform vec3 uSun;
    varying vec3 vN;
    varying vec3 vP;
    void main() {
        vec3 n = normalize(vN);
        vec3 v = normalize(cameraPosition - vP);
        float rim = pow(1.0 - abs(dot(n, v)), 4.0);
        float lit = 0.35 + 0.65 * smoothstep(-0.4, 0.6, dot(n, normalize(uSun)));
        gl_FragColor = vec4(vec3(0.3, 0.55, 1.0) * rim * lit, rim * lit);
    }`;

const cloudFrag = /* glsl */`
    uniform sampler2D uClouds;
    uniform vec3 uSun;
    uniform float uOn;
    varying vec2 vUv;
    varying vec3 vN;
    void main() {
        float a = texture2D(uClouds, vUv).r;
        float d = dot(normalize(vN), normalize(uSun));
        float lit = smoothstep(-0.1, 0.35, d);
        gl_FragColor = vec4(vec3(0.97, 0.97, 0.95) * (0.12 + 0.88 * max(d, 0.0)), a * 0.85 * lit * uOn);
        #include <colorspace_fragment>
    }`;

export function createGlobe(root, { renderer, handoff }) {
    const stage = root.querySelector('.gl__stage');
    const canvas = root.querySelector('.gl__canvas');
    const rail = root.querySelector('.gl__rail-fill');
    const hint = root.querySelector('.gl__hint');
    const copy = root.querySelector('.gl__copy');
    const band = root.querySelector('.gl__band');
    const stops = [...root.querySelectorAll('.gl__band .gl__stops li')];
    const vals = [...root.querySelectorAll('.gl__band .gl__vals li')];
    const bandCta = root.querySelector('.gl__band .gl__band-cta');
    const setR = (el, r) => {
        const v = r.toFixed(3);
        if (el._r !== v) { el._r = v; el.style.setProperty('--r', v); }
    };
    const explore = root.querySelector('.gl__explore');
    const labels = Object.fromEntries([...root.querySelectorAll('[data-place]')].map((el) => [el.dataset.place, el]));

    const scene = new Scene();
    const camera = new PerspectiveCamera(30, 1, 0.01, 200);

    // the Earth sits in two groups: `tilt` brings a latitude to the equator line, `spin` turns longitude
    const place = new Group();
    const tilt = new Group();
    const spin = new Group();
    place.add(tilt); tilt.add(spin); scene.add(place);

    // The maps are decoded off the main thread and handed to the graphics card one at a time, a few
    // frames apart. Decoding them during a draw froze scrolling for seconds as the globe came into view.
    const loader = new ImageBitmapLoader();
    loader.setOptions({ imageOrientation: 'flipY', premultiplyAlpha: 'none', colorSpaceConversion: 'none' });
    const frames = (n) => new Promise((done) => { const step = () => (n-- > 0 ? requestAnimationFrame(step) : done()); step(); });
    let queue = Promise.resolve();
    const map = (url, aniso, use, srgb = true) => {
        const bitmap = loader.loadAsync(url);
        queue = queue.then(() => bitmap).then(async (image) => {
            const t = new Texture(image);
            t.flipY = false;   // already flipped while decoding
            if (srgb) t.colorSpace = SRGBColorSpace;
            t.anisotropy = Math.min(aniso, renderer.capabilities.getMaxAnisotropy());
            t.needsUpdate = true;
            renderer.initTexture(t);
            await frames(6);
            use(t);
        }).catch(() => {});   // a map that fails to load leaves the rest working
    };
    const base = root.dataset.earth;
    const sun = new Vector3(-0.9, 0.35, 0.75).normalize();   // from the upper left, a little in front
    const blank = new DataTexture(new Uint8Array([0, 0, 0, 255]), 1, 1);
    blank.needsUpdate = true;
    const earthMat = new ShaderMaterial({
        uniforms: {
            uDay: { value: blank }, uNight: { value: blank },   // filled in by wake() below, when the section is near
            uClouds: { value: blank }, uCloudOn: { value: 0 }, uCloudShift: { value: 0 }, uSun: { value: sun },
        },
        vertexShader: earthVert, fragmentShader: earthFrag,
    });
    const earth = new Mesh(new SphereGeometry(1, 160, 120), earthMat);
    spin.add(earth);
    const cloudMat = new ShaderMaterial({
        uniforms: { uClouds: { value: blank }, uSun: { value: sun }, uOn: { value: 0 } },
        vertexShader: earthVert, fragmentShader: cloudFrag, transparent: true, depthWrite: false,
    });
    const clouds = new Mesh(new SphereGeometry(1.006, 128, 96), cloudMat);
    spin.add(clouds);
    // the cloud layer: not on small or data-saving screens
    const big = innerWidth > 900 && !(navigator.connection && navigator.connection.saveData);
    // Nothing of the Earth is fetched with the page, where it would compete with the hero: the maps
    // load once the section is within a screen of view. 4096 wide is enough: the camera never dives in.
    let awake = false;
    const wake = () => {
        if (awake) return;
        awake = true;
        renderer.compileAsync(scene, camera).catch(() => {});   // shaders ready before the first draw
        map(base + '/earth_day_4096.jpg', 16, (t) => { earthMat.uniforms.uDay.value = t; });
        map(base + '/earth_night_4096.jpg', 16, (t) => { earthMat.uniforms.uNight.value = t; root.classList.add('is-loaded'); });
        if (big) map(base + '/earth_clouds_4k.webp', 16, (t) => {
            earthMat.uniforms.uClouds.value = t; cloudMat.uniforms.uClouds.value = t;
            earthMat.uniforms.uCloudOn.value = 1; cloudMat.uniforms.uOn.value = 1;
        }, false);
    };
    const near = new IntersectionObserver((es) => {
        if (!es.some((e) => e.isIntersecting)) return;
        near.disconnect(); wake();
    }, { rootMargin: '100% 0px' });
    near.observe(root);
    // with a mouse: start at its first move once the hero is up, so the work is done before the scroll
    const early = (e) => {
        if (awake) return removeEventListener('pointermove', early);
        if (e.pointerType === 'mouse' && document.documentElement.classList.contains('is-ready')) { near.disconnect(); wake(); }
    };
    addEventListener('pointermove', early, { passive: true });
    // the glow round the edge (the sun stays fixed in the world, so it is passed in world space)
    const halo = new Mesh(
        new SphereGeometry(1.06, 64, 48),
        new ShaderMaterial({
            uniforms: { uSun: { value: sun } }, vertexShader: earthVert, fragmentShader: haloFrag,
            side: BackSide, transparent: true, blending: AdditiveBlending, depthWrite: false,
        }),
    );
    void halo;   // no glowing atmosphere: it reads as a render, not a photograph

    // markers: a dot each, a pulsing ring on Cape Town
    const pts = Object.fromEntries(PLACES.map((p) => [p.key, toVec(p.lat, p.lon, 1.002)]));
    const markers = {};
    for (const p of PLACES) {
        const dot = new Mesh(new SphereGeometry(p.key === 'cpt' ? 0.012 : 0.009, 16, 12), new MeshBasicMaterial({ color: p.key === 'cpt' ? 0x84b63a : 0xf4f2ea }));
        dot.position.copy(pts[p.key]);
        spin.add(dot);
        markers[p.key] = dot;
    }
    const ring = new Mesh(new RingGeometry(0.02, 0.026, 48), new MeshBasicMaterial({ color: 0x84b63a, transparent: true, side: DoubleSide, depthWrite: false }));
    ring.position.copy(pts.cpt);
    ring.lookAt(pts.cpt.clone().multiplyScalar(2));
    spin.add(ring);

    // the arc between them, and a light that travels along it
    const mid = pts.cpt.clone().add(pts.hre).multiplyScalar(0.5).normalize().multiplyScalar(1.16);
    const curve = new QuadraticBezierCurve3(pts.cpt, mid, pts.hre);
    const arc = new Line(new BufferGeometry().setFromPoints(curve.getPoints(64)), new LineBasicMaterial({ color: 0xf4f2ea, transparent: true, opacity: 0.4 }));
    void arc;   // Cape Town only now: no second city, no arc between
    const runner = new Mesh(new SphereGeometry(0.007, 12, 8), new MeshBasicMaterial({ color: 0xf4f2ea }));
    spin.add(runner);

    // from Cape Town to the rest of the world: unlabelled arcs that draw out at the end
    // Cape Town to every continent: Africa, Europe, the Middle East, Asia, Oceania and the Americas
    const WORLD = [
        [-1.29, 36.82],    // Nairobi
        [6.52, 3.38],      // Lagos
        [51.51, -0.13],    // London
        [52.52, 13.40],    // Berlin
        [25.2, 55.27],     // Dubai
        [19.08, 72.88],    // Mumbai
        [1.35, 103.82],    // Singapore
        [35.68, 139.69],   // Tokyo
        [-33.87, 151.21],  // Sydney
        [40.71, -74.0],    // New York
        [37.77, -122.42],  // San Francisco
        [-23.55, -46.63],  // São Paulo
    ];
    const SEG = 96;
    // a great-circle arc that rises off the surface, higher the further it goes,
    // so even the longest routes (Tokyo, San Francisco) clear the globe
    const greatArc = (from, to) => {
        const a = from.clone().normalize(), b = to.clone().normalize();
        const ang = a.angleTo(b), sinA = Math.sin(ang) || 1;
        const h = 0.02 + 0.14 * (ang / Math.PI);
        const out = [];
        for (let i = 0; i <= SEG; i++) {
            const t = i / SEG;
            const v = a.clone().multiplyScalar(Math.sin((1 - t) * ang) / sinA).add(b.clone().multiplyScalar(Math.sin(t * ang) / sinA));
            out.push(v.normalize().multiplyScalar(1.002 + h * Math.sin(Math.PI * t)));
        }
        return out;
    };
    const world = WORLD.map(([lat, lon]) => {
        const to = toVec(lat, lon, 1.002);
        const path = greatArc(pts.cpt, to);
        const c = { getPoint: (k) => path[Math.min(SEG, Math.round(k * SEG))] };
        const line = new Line(new BufferGeometry().setFromPoints(path), new LineBasicMaterial({ color: 0xf4f2ea, transparent: true, opacity: 0 }));
        line.geometry.setDrawRange(0, 0);
        const dot = new Mesh(new SphereGeometry(0.009, 12, 8), new MeshBasicMaterial({ color: 0xf4f2ea }));
        dot.position.copy(to);
        const run = new Mesh(new SphereGeometry(0.006, 10, 6), new MeshBasicMaterial({ color: 0xf4f2ea }));
        spin.add(line, dot, run);
        return { curve: c, line, dot, run };
    });

    // stars, far off (the same field as the hero's)
    scene.add(makeStars());

    // the turn that puts Cape Town in front of us
    const cptAngle = Math.atan2(pts.cpt.x, pts.cpt.z);
    const FACE_YAW = -cptAngle, FACE_TILT = -33.92 * D2R;

    /* ---------- scroll, drag ---------- */
    let progress = 0, p = 0, reveal = 0;
    const readScroll = () => {
        const range = root.offsetHeight - innerHeight;
        progress = clamp(-root.getBoundingClientRect().top / Math.max(1, range));
    };

    let dragging = false, lastX = 0, lastY = 0, yawDrag = 0, pitchDrag = 0, vx = 0;
    canvas.addEventListener('pointerdown', (e) => {
        if (p > 0.3) return;
        dragging = true; lastX = e.clientX; lastY = e.clientY;
        canvas.setPointerCapture(e.pointerId);
        root.classList.add('is-dragging');
    });
    canvas.addEventListener('pointermove', (e) => {
        if (!dragging) return;
        vx = (e.clientX - lastX) * 0.005;
        yawDrag += vx;
        pitchDrag = clamp(pitchDrag + (e.clientY - lastY) * 0.003, -0.5, 0.5);
        lastX = e.clientX; lastY = e.clientY;
    });
    const release = () => { dragging = false; root.classList.remove('is-dragging'); };
    canvas.addEventListener('pointerup', release);
    canvas.addEventListener('pointercancel', release);
    // "Explore Earth": a spin, as if dragged
    if (explore) explore.addEventListener('click', () => { vx += 0.09; });

    const v = new Vector3(), w = new Vector3();
    const out = { x: 0, y: 0, fold: 0, background: new Color(0x020e09) };   // the page’s night: --space in redesign.css
    let drift = 0, landed = false, flash = -1e9;
    const update = (now, dt, rect) => {
        readScroll();
        p += (progress - p) * 0.12;
        const W = rect.width, H = rect.height;
        if (camera.aspect !== W / H) { camera.aspect = W / H; camera.updateProjectionMatrix(); }
        const portrait = W < 760 || W / H < 0.9;

        // two acts: beside the copy, then straight out to the whole world, settling as the
        // band with a small globe (no dive into Cape Town)
        const dive = 0, close = 0;
        const back = smooth(0.22, 0.6, p);
        if (!dragging) { vx *= 0.93; yawDrag += vx; }
        drift += dt * 0.00004 * (1 - dive + back);
        // yaw: a view of Africa, drifting, until the dive brings Cape Town round to face us;
        // pulling back out, the globe turns slowly east again
        const yawFree = FACE_YAW + 0.25 + Math.sin(drift * 3) * 0.25 + yawDrag;
        const yawFace = FACE_YAW + Math.round((yawFree - FACE_YAW) / (Math.PI * 2)) * Math.PI * 2;
        spin.rotation.y = lerp(yawFree, yawFace, dive) - back * 0.55 - back * drift * 2;
        clouds.rotation.y = (performance.now() / 1000) * 0.004;   // the cloud layer drifts slowly on its own
        earthMat.uniforms.uCloudShift.value = -clouds.rotation.y / (Math.PI * 2);
        tilt.rotation.x = lerp(lerp(-0.1 + pitchDrag, FACE_TILT, dive), -0.32, back);
        if (!dragging) pitchDrag *= 0.97;

        // where the globe sits, and how close we are
        if (portrait) {
            place.position.set(0, lerp(1.45, 2.05, back), 0);
            camera.position.set(0, 0, lerp(9.6, 14.5, back));
        } else {
            place.position.set(lerp(1.15, 0, back), lerp(0, 0.4, back), 0);
            camera.position.set(0, 0, lerp(lerp(6.9, 1.95, dive) - close * 0.12, 15, back));
        }
        camera.lookAt(0, 0, 0);

        // markers keep their size on screen as we close in
        const ms = clamp((camera.position.z - 1) / 4.8, 0.22, 1);
        markers.cpt.scale.setScalar(ms); markers.hre.scale.setScalar(ms); runner.scale.setScalar(ms);
        if (hint) hint.style.opacity = (1 - smooth(0.08, 0.18, p)).toFixed(3);
        if (explore) { const eo = 1 - smooth(0.08, 0.16, p); explore.style.opacity = eo.toFixed(3); explore.style.visibility = eo < 0.01 ? 'hidden' : 'visible'; }

        // the arc's light, and Cape Town's ring
        const t = (now * 0.00025) % 1;
        runner.visible = false;
        const pulse = (now * 0.0008) % 1;
        // the hero's light lands here: the marker grows in as it arrives, with one wide flash
        const arrive = handoff.t;
        if (arrive >= 1 && !landed) { landed = true; flash = now; }
        if (arrive < 0.9) landed = false;
        const grow = smooth(0.85, 1, arrive);
        const fl = clamp((now - flash) / 900);
        markers.cpt.scale.setScalar(ms * grow * (1 + (1 - fl) * 1.2 * (fl < 1 ? 1 : 0)));
        ring.scale.setScalar(ms * grow * (1 + pulse * 2.4) + (fl < 1 ? ms * fl * 7 : 0));
        ring.visible = false;   // no pulsing ring
        arc.material.opacity = 0.4 * Math.max(1 - close, back);
        markers.hre.visible = false;
        // from Cape Town to every continent: the arcs draw out one after another once the
        // hero's light has landed, and stay for the rest of the section
        if (handoff.t > 0.9) reveal = Math.min(1, reveal + dt / 3200);
        for (let i = 0; i < world.length; i++) {
            const a = world[i];
            const grow = Math.max(smooth(0.1 + i * 0.05, 0.4 + i * 0.05, reveal), smooth(0.3, 0.5, p));
            a.line.geometry.setDrawRange(0, Math.floor(grow * (SEG + 1)));
            a.line.material.opacity = 0.28 * grow;
            a.dot.visible = grow > 0.98;
            a.dot.scale.setScalar(ms);
            const k = ((now * 0.00018) + i * 0.13) % 1;
            a.run.visible = false;   // no lights running along the routes
            a.run.position.copy(a.curve.getPoint(k));
            a.run.scale.setScalar(ms);
        }


        // the headline out as we pull back; the band in as the world settles
        copy.style.opacity = (1 - smooth(0.12, 0.26, p)).toFixed(3);
        copy.style.visibility = p > 0.36 ? 'hidden' : 'visible';
        const bandIn = smooth(0.46, 0.62, p);
        band.style.opacity = bandIn.toFixed(3);
        band.style.visibility = bandIn < 0.01 ? 'hidden' : 'visible';
        band.style.setProperty('--in', bandIn.toFixed(4));
        // the three values light up in turn, on the line and in the list beside it
        const lit = (i) => bandIn > 0.2 + i * 0.25 || smooth(0.62, 0.86, p) > (i + 0.5) / 3;
        stops.forEach((el, i) => el.classList.toggle('is-on', lit(i)));
        vals.forEach((el, i) => el.classList.toggle('is-on', smooth(0.62, 0.86, p) > i / 3 + 0.02 || p > 0.97));
        // the right side builds with the scroll: each row's hairline draws and its words rise in,
        // one row after another, then the buttons (CSS reads --r; written only when it changes)
        vals.forEach((el, i) => setR(el, smooth(0.5 + i * 0.07, 0.66 + i * 0.07, p)));
        if (bandCta) setR(bandCta, smooth(0.7, 0.82, p));

        // pin the HTML labels to their places, hidden when round the back
        for (const key of Object.keys(labels)) {
            markers[key].getWorldPosition(v);
            w.copy(v).sub(place.position).normalize();
            const facing = w.dot(camera.position.clone().sub(v).normalize());
            v.project(camera);
            const el = labels[key];
            el.style.translate = `${((v.x * 0.5 + 0.5) * W).toFixed(1)}px ${((-v.y * 0.5 + 0.5) * H).toFixed(1)}px`;
            el.classList.toggle('is-left', (v.x * 0.5 + 0.5) * W > W - 170);   // near the right edge: put the name on the left of the dot
            const fade = 1;
            el.style.opacity = (facing > 0.05 ? fade * (key === 'cpt' ? smooth(0.9, 1, handoff.t) : 1) : 0).toFixed(3);
            if (key === 'cpt') { out.x = rect.left + (v.x * 0.5 + 0.5) * W; out.y = rect.top + (-v.y * 0.5 + 0.5) * H; }
        }

        // copy: the headline out as the dive starts; "Cape Town." as we arrive; the band as we pull out
        // at the very end the stage folds into the panel below
        out.fold = smooth(0.97, 1, progress);
        stage.style.setProperty('--e', out.fold.toFixed(4));
        if (rail) rail.style.scale = `1 ${p.toFixed(4)}`;
    };

    readScroll();
    p = progress;
    return { root, stage, scene, camera, update, out };
}
