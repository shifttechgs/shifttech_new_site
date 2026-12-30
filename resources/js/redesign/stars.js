/* The shared star field: tiny, far-off dots on a shell round the scene, so the hero
 * and the globe sit in the same space. Many faint, a few bright, as in a real night sky.
 * Seeded, so it is the same on every load. */
import { BufferGeometry, Float32BufferAttribute, Points, PointsMaterial, Vector3 } from 'three';

export function makeStars({ count = 3200, near = 60, far = 90, seed = 7 } = {}) {
    const pos = [], col = [];
    let s = seed;
    const rnd = () => ((s = (s * 16807) % 2147483647) / 2147483647);
    const v = new Vector3();
    for (let i = 0; i < count; i++) {
        v.set(rnd() * 2 - 1, rnd() * 2 - 1, rnd() * 2 - 1).normalize().multiplyScalar(near + rnd() * (far - near));
        pos.push(v.x, v.y, v.z);
        const b = 0.1 + 0.9 * rnd() ** 5;   // brightness: mostly faint
        col.push(b, b, b);
    }
    const g = new BufferGeometry();
    g.setAttribute('position', new Float32BufferAttribute(pos, 3));
    g.setAttribute('color', new Float32BufferAttribute(col, 3));
    return new Points(g, new PointsMaterial({ color: 0xf4f2ea, size: 0.24, vertexColors: true, sizeAttenuation: true, transparent: true, opacity: 0.95, depthWrite: false }));
}
