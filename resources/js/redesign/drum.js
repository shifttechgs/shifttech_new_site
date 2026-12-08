/* ShiftTech redesign v2: the case-study drum hero (after Übernatural's).
 *
 * One continuous ribbon of real project screens, curved, wound round a tall drum
 * as a helix, a few turns deep. The drum leans and turns slowly on its own; the
 * inside of the ribbon shows through on the far side, dark and mirrored.
 * The section is pinned for about two screens. Scrolling turns the drum, swings it
 * from the left of the screen to the right, leans it the other way and brings it
 * closer, while the headline gives way to a second block of copy on the left.
 * The pointer can drag it round; a screen under the pointer shows its project's
 * name and opens its case study on click.
 * At the end the drum collapses into a single point of light; world.js carries that
 * light down onto Cape Town on the globe in the next section.
 * Without WebGL, or with reduced motion: a still screen (headline + project links).
 *
 * This module only builds and updates the scene; world.js owns the one renderer, the
 * one canvas and the frame loop for every 3D section.
 * Source: resources/js/redesign/drum.js   Build: npm run build:3d
 */
import {
    Scene, PerspectiveCamera, Group, Mesh, BufferGeometry, Float32BufferAttribute,
    MeshBasicMaterial, DoubleSide, TextureLoader, SRGBColorSpace, Raycaster, Vector2, Vector3, LinearMipmapLinearFilter,
} from 'three';
import { makeStars } from './stars.js';

const clamp = (v, a = 0, b = 1) => Math.min(b, Math.max(a, v));
const lerp = (a, b, t) => a + (b - a) * t;
const smooth = (a, b, v) => { const t = clamp((v - a) / (b - a)); return t * t * (3 - 2 * t); };

/* ---------------- the ribbon ---------------- */
const R = 4.6;              // drum radius
const BAND = 2.4;           // screen height
const SCREEN = BAND * 1.6;  // screen width along the ribbon (16:10)
const GAP = 0.06;           // seam between screens, along the ribbon
const PITCH = BAND * 1.1;   // rise per turn: band height plus a sliver of black
const SPAN = SCREEN / R;    // angle one screen covers
const STEP = (SCREEN + GAP) / R;

// one screen: a curved patch of the helix, from angle a0 to a0 + SPAN
function screenGeometry(a0) {
    const SEG = 28;
    const pos = [], nor = [], uv = [], idx = [];
    for (let i = 0; i <= SEG; i++) {
        const u = i / SEG;
        const a = a0 + u * SPAN;
        const y = -(a / (Math.PI * 2)) * PITCH;      // the helix: lower as it goes round
        const x = Math.sin(a) * R, z = Math.cos(a) * R;
        for (const v of [0, 1]) {
            pos.push(x, y + (v - 0.5) * BAND, z);
            nor.push(Math.sin(a), 0, Math.cos(a));
            uv.push(u, v);
        }
    }
    for (let i = 0; i < SEG; i++) {
        const a = i * 2, b = a + 1, c = a + 2, d = a + 3;
        idx.push(a, c, b, b, c, d);
    }
    const g = new BufferGeometry();
    g.setAttribute('position', new Float32BufferAttribute(pos, 3));
    g.setAttribute('normal', new Float32BufferAttribute(nor, 3));
    g.setAttribute('uv', new Float32BufferAttribute(uv, 2));
    g.setIndex(idx);
    return g;
}

// screens lit from the front: full brightness facing us, falling off round the sides;
// the inside of the ribbon (the back faces) much darker
function screenMaterial(map) {
    const m = new MeshBasicMaterial({ map, side: DoubleSide });
    // focus: uFocus lights this screen (0 → 1, eased by the drum) as it rises toward the viewer;
    // uDim darkens it while another screen is in focus
    m.userData.focus = { value: 0 };
    m.userData.dim = { value: 0 };
    m.onBeforeCompile = (sh) => {
        sh.uniforms.uFocus = m.userData.focus;
        sh.uniforms.uDim = m.userData.dim;
        sh.vertexShader = sh.vertexShader
            .replace('#include <common>', '#include <common>\nvarying vec3 vWN;\nvarying vec3 vWP;')
            .replace('#include <project_vertex>', '#include <project_vertex>\nvWP = (modelMatrix * vec4(transformed, 1.0)).xyz;\nvWN = normalize(mat3(modelMatrix) * normal);');
        sh.fragmentShader = sh.fragmentShader
            .replace('#include <common>', '#include <common>\nvarying vec3 vWN;\nvarying vec3 vWP;\nuniform float uFocus;\nuniform float uDim;')
            .replace('#include <map_fragment>', `#include <map_fragment>
                float f = dot(normalize(vWN), normalize(cameraPosition - vWP));
                float lit = gl_FrontFacing ? (0.22 + 0.78 * pow(max(f, 0.0), 0.75)) : (0.13 + 0.12 * max(-f, 0.0));
                lit = mix(lit, max(lit, 0.97), uFocus);
                diffuseColor.rgb *= lit * (1.0 - 0.55 * uDim);`);
    };
    return m;
}

// tells the page loader (redesign.js) how much of the drum has loaded
export function report(v) {
    window.__drumProgress = v;
    dispatchEvent(new CustomEvent('drum:progress', { detail: v }));
}

export function createDrum(root, { renderer, reduced }) {
    const stage = root.querySelector('.dr__stage');
    const canvas = root.querySelector('.dr__canvas');
    const tip = root.querySelector('.dr__tip');
    const tipName = root.querySelector('.dr__tip-name');
    const copyA = root.querySelector('.dr__hero');
    const copyB = root.querySelector('.dr__work');
    const fixes = [...root.querySelectorAll('.dr__fixes li')];
    const workCta = copyB && copyB.querySelector('.dr__cta');
    const setR = (el, r) => {
        const v = r.toFixed(3);
        if (el._r !== v) { el._r = v; el.style.setProperty('--r', v); }
    };
    const shots = [...root.querySelectorAll('.dr__shots a')].map((a) => ({ href: a.href, name: a.dataset.name, img: a.dataset.img }));
    const finePointer = matchMedia('(hover: hover) and (pointer: fine)').matches;

    if (reduced) root.classList.add('dr--still');

    const scene = new Scene();
    const camera = new PerspectiveCamera(32, 1, 0.1, 200);

    // drum -> lean -> spin: `spin` turns it about its own axis, `lean` tilts that axis
    const place = new Group();
    const lean = new Group();
    const spin = new Group();
    place.add(lean); lean.add(spin); scene.add(place);
    // the same far-off stars as the globe's, so both sit in one space
    const stars = makeStars();
    scene.add(stars);

    // as many screens as it takes for about 3.6 turns, cycling through the shots
    const TURNS = 3.6;
    const count = Math.ceil((TURNS * Math.PI * 2) / STEP);
    const loader = new TextureLoader();
    const maxAniso = renderer.capabilities.getMaxAnisotropy();
    const textures = new Map();
    const tex = (url) => {
        if (!textures.has(url)) {
            const t = loader.load(url, () => { loaded++; report(loaded / textures.size); }, undefined, () => { loaded++; report(loaded / textures.size); });
            t.colorSpace = SRGBColorSpace;
            t.anisotropy = Math.min(8, maxAniso);
            t.minFilter = LinearMipmapLinearFilter;
            textures.set(url, t);
        }
        return textures.get(url);
    };
    let loaded = 0;
    const meshes = [];
    for (let j = 0; j < count; j++) {
        const s = shots[(j * 5) % shots.length];   // stride 5, so neighbours on the ribbon differ
        const mesh = new Mesh(screenGeometry(j * STEP), screenMaterial(tex(s.img)));
        const a = j * STEP + SPAN / 2;
        mesh.userData = { ...s, dir: new Vector3(Math.sin(a), 0, Math.cos(a)), f: 0 };
        spin.add(mesh);
        meshes.push(mesh);
    }
    // centre the ribbon on the drum's height
    spin.position.y = ((count * STEP) / (Math.PI * 2)) * PITCH * 0.5;

    /* ---------- scroll, pointer, drag ---------- */
    let progress = 0, p = 0;
    const readScroll = () => {
        const range = root.offsetHeight - innerHeight;
        progress = clamp(-root.getBoundingClientRect().top / Math.max(1, range));
    };

    let mx = 0, my = 0, mxs = 0, mys = 0, dragging = false, lastX = 0, moved = 0, dragSpin = 0, dragVel = 0;
    const ndc = new Vector2(), ray = new Raycaster();
    let hover = null, pointerIn = false, tapped = null, lastPX = 0, lastPY = 0;
    // the screen at a point on the page, counting only the near (outside) face of the ribbon
    const pick = (x, y) => {
        const r = canvas.getBoundingClientRect();
        ndc.set(((x - r.left) / r.width) * 2 - 1, -((y - r.top) / r.height) * 2 + 1);
        ray.setFromCamera(ndc, camera);
        const hit = ray.intersectObjects(meshes, false)[0];
        if (!hit) return null;
        const l = spin.worldToLocal(hit.point.clone());
        const n = new Vector3(l.x, 0, l.z).transformDirection(spin.matrixWorld);
        return n.dot(camera.position.clone().sub(hit.point)) > 0 ? hit.object : null;
    };
    canvas.addEventListener('pointermove', (e) => {
        const r = canvas.getBoundingClientRect();
        ndc.set(((e.clientX - r.left) / r.width) * 2 - 1, -((e.clientY - r.top) / r.height) * 2 + 1);
        mx = ndc.x; my = ndc.y; pointerIn = true; lastPX = e.clientX; lastPY = e.clientY;
        if (tip) tip.style.translate = `${e.clientX}px ${e.clientY}px`;
        if (dragging) {
            const dx = e.clientX - lastX;
            lastX = e.clientX; moved += Math.abs(dx);
            dragVel = dx * 0.0042; dragSpin += dragVel;
        }
    });
    canvas.addEventListener('pointerleave', () => { pointerIn = false; hover = null; });
    canvas.addEventListener('pointerdown', (e) => {
        dragging = true; moved = 0; lastX = e.clientX;
        canvas.setPointerCapture(e.pointerId);
        root.classList.add('is-dragging');
    });
    const release = () => { dragging = false; root.classList.remove('is-dragging'); };
    canvas.addEventListener('pointerup', (e) => {
        const wasDrag = moved > 6;
        release();
        if (wasDrag || e.button !== 0) return;
        if (e.pointerType === 'mouse') { if (hover) location.href = hover.userData.href; return; }
        // touch and pen: a tap lights the screen and shows its name, then opens its case study
        const hit = pick(e.clientX, e.clientY);
        if (!hit || tapped) return;
        tapped = hit;
        if (tip) tip.style.translate = `${e.clientX}px ${e.clientY}px`;
        setTimeout(() => { location.href = hit.userData.href; }, reduced ? 0 : 420);
    });
    canvas.addEventListener('pointercancel', release);

    addEventListener('pageshow', () => { tapped = null; });   // back from the case study: nothing held
    let turn = 0, fadeIn = 0, introStart = 0;
    const html = document.documentElement;
    const centre = new Vector3();
    const out = { light: 0, x: 0, y: 0 };   // the collapsing drum as a point of light, in viewport px
    const update = (now, dt, rect) => {
        readScroll();
        p += (progress - p) * 0.12;
        if (camera.aspect !== rect.width / rect.height) { camera.aspect = rect.width / rect.height; camera.updateProjectionMatrix(); }
        mxs += (mx - mxs) * 0.05; mys += (my - mys) * 0.05;
        const portrait = stage.clientWidth < 760 || stage.clientWidth / stage.clientHeight < 0.9;
        const k = smooth(0, 1, p);

        // the entrance: as the loader opens, the drum spins in from further away and settles
        if (!introStart && html.classList.contains('is-ready')) introStart = now;
        const it = reduced ? 1 : introStart ? clamp((now - introStart) / 2600) : 0;
        const ie = 1 - Math.pow(1 - it, 4);          // fast, then a long settle
        const intro = 1 - ie;

        // turn: a slow drift, scroll turns it further, a drag carries on a little after release
        if (!reduced && !hover) turn += dt * 0.00006;
        if (!dragging) { dragVel *= 0.94; dragSpin += dragVel; }
        // the end of the hero: the drum spins up and collapses into one point of light
        const shrink = smooth(0.78, 0.97, p);
        spin.rotation.y = turn + dragSpin + k * Math.PI * 1.1 - intro * Math.PI * 1.6 + shrink * shrink * Math.PI * 3;
        place.scale.setScalar(lerp(0.55, 1, ie) * (1 - shrink * 0.992));
        place.visible = shrink < 0.995;

        // where the drum stands: left of the headline, then over to the right, leaning the other way
        if (portrait) {
            place.position.set(0, lerp(4.6, 3.6, k), 0);
            lean.rotation.set(lerp(0.32, 0.22, k) + intro * 0.5, 0, lerp(-0.16, 0.16, k) - intro * 0.3);
            camera.position.set(0, 2.4, lerp(29, 26, k));
            camera.lookAt(0, 0.6, 0);
        } else {
            // at the very end it glides back to the centre as it collapses, so the point of light starts mid-screen
            const home = smooth(0.8, 0.95, p);
            place.position.set(lerp(lerp(-3.7, 6.4, k), 0, home), lerp(lerp(-0.4, -0.9, k), 0.2, home), lerp(-1, 0.6, k));
            lean.rotation.set(lerp(0.34, 0.2, k) + mys * 0.03 + intro * 0.5, 0, lerp(-0.4, 0.3, k) + mxs * 0.03 - intro * 0.35);
            camera.position.set(mxs * 0.4, 2.2 + mys * 0.2, lerp(17, 15.5, k));
            camera.lookAt(0, 0.2, 0);
        }

        // copy: headline out, the work line in
        copyA.style.opacity = (1 - smooth(0.12, 0.38, p)).toFixed(3);
        copyA.style.visibility = p > 0.4 ? 'hidden' : '';
        const workIn = smooth(0.42, 0.62, p) * (1 - smooth(0.8, 0.9, p));
        copyB.style.opacity = workIn.toFixed(3);
        copyB.style.visibility = workIn < 0.01 ? 'hidden' : 'visible';
        copyB.style.translate = `0 ${((1 - smooth(0.42, 0.7, p)) * 40).toFixed(1)}px`;
        // the three fixes build with the scroll, as "What you get" does: each row's hairline draws
        // and its words rise in, one row after another, then the button (CSS reads --r)
        fixes.forEach((el, i) => setR(el, reduced ? 1 : smooth(0.5 + i * 0.06, 0.64 + i * 0.06, p)));
        if (workCta) setR(workCta, reduced ? 1 : smooth(0.66, 0.76, p));
        // no fold at the end: the globe section below carries on in the same black

        // show the drum once its pictures are here
        if (!fadeIn && loaded >= textures.size) { fadeIn = 1; root.classList.add('is-loaded'); }

        // the screen under the pointer
        if (tapped) hover = tapped;
        else if (finePointer && pointerIn && !dragging) hover = pick(lastPX, lastPY);
        else if (!dragging) hover = null;
        // the screen in focus rises toward you and lights up; the rest dim
        const ease = reduced ? 1 : 1 - Math.pow(0.002, Math.min(dt, 64) / 1000);
        for (const m of meshes) {
            const d = m.userData, u = m.material.userData;
            d.f += ((m === hover ? 1 : 0) - d.f) * ease;
            u.focus.value = d.f;
            u.dim.value += ((hover && m !== hover ? 1 : 0) - u.dim.value) * ease;
            // rises out of the ribbon toward you, and a touch upward, like a card lifted off a stack
            const lift = d.f * d.f * (3 - 2 * d.f);
            m.position.copy(d.dir).multiplyScalar(lift * 0.85);
            m.position.y = lift * 0.18;
        }
        if (tip) {
            tip.classList.toggle('is-on', !!hover);
            if (hover) tipName.textContent = hover.userData.name;
        }
        canvas.style.cursor = dragging ? 'grabbing' : hover ? 'pointer' : 'grab';

        // the stars drift a touch with scroll and the pointer, for depth
        stars.rotation.set(mys * 0.02 + k * 0.05, k * 0.18 + mxs * 0.03, 0);

        // where the light is: the drum's centre on screen
        place.updateMatrixWorld();
        centre.set(0, 0, 0).applyMatrix4(place.matrixWorld).project(camera);
        out.x = rect.left + (centre.x * 0.5 + 0.5) * rect.width;
        out.y = rect.top + (-centre.y * 0.5 + 0.5) * rect.height;
        out.light = smooth(0.82, 0.95, p);
    };

    readScroll();
    p = progress;
    return { root, stage, scene, camera, update, out, background: 0x07181a };   // the page's night: Mads green blended with black
}
