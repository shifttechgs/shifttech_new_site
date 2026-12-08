/* ShiftTech redesign v2: smooth scrolling for the pages without 3D (work, case studies).
 * The same Lenis settings as the home page (world.js), without three.js, so these pages
 * load a ~20KB script instead of the 3D bundle. Off for reduced motion; touch keeps the
 * phone's own scrolling (Lenis default).
 *
 * Source: resources/js/redesign/smooth.js   Build: npm run build:3d (builds both)
 */
import Lenis from 'lenis';

if (!matchMedia('(prefers-reduced-motion: reduce)').matches) {
    window.lenis = new Lenis({ lerp: 0.1, wheelMultiplier: 1, anchors: true, autoRaf: true });
}
