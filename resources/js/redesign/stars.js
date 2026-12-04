/* The shared star field: tiny, far-off dots on a shell round the scene, so the hero
 * and the globe sit in the same space. Seeded, so it is the same on every load. */
import { BufferGeometry, Float32BufferAttribute, Points, PointsMaterial, Vector3 } from 'three';

export function makeStars({ count = 1400, near = 60, far = 90, seed = 7 } = {}) {
    const pos = [];
    let s = seed;
    const rnd = () => ((s = (s * 16807) % 2147483647) / 2147483647);
    const v = new Vector3();
    for (let i = 0; i < count; i++) {
        v.set(rnd() * 2 - 1, rnd() * 2 - 1, rnd() * 2 - 1).normalize().multiplyScalar(near + rnd() * (far - near));
        pos.push(v.x, v.y, v.z);
    }
    const g = new BufferGeometry();
    g.setAttribute('position', new Float32BufferAttribute(pos, 3));
    return new Points(g, new PointsMaterial({ color: 0xcfd8e0, size: 0.16, sizeAttenuation: true, transparent: true, opacity: 0.55, depthWrite: false }));
}
