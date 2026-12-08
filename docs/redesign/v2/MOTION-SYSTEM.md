# Redesign v2: Motion System

Everything runs in vanilla JS (`public/redesign/v2/redesign.js`) with CSS transitions. There is no GSAP. Lenis smooths page scrolling (wheel only; touch stays native; off for reduced motion), set up in `resources/js/redesign/world.js` with `lerp: 0.1` (the Lenis default, as on lpas.com; lower felt sluggish), and driven by the 3D frame loop (`npm run build:3d`). Every motion below fits in CSS transitions plus a single rAF loop, so a library would add weight without adding capability. There is one passive scroll listener, throttled with rAF. The hero loop pauses when the hero leaves the viewport.

## Easing and duration tokens (from Übernatural's `:root`)
| Token | Value | Used for |
|---|---|---|
| `--ease-out` | `cubic-bezier(.215,.61,.355,1)` | Micro tints, fades |
| `--ease-in` | `cubic-bezier(.55,.055,.675,.19)` | Loader exit |
| `--ease-expo` | `cubic-bezier(.16,1,.3,1)` | Text masks, image zooms, digit rolls |
| `--spring` | Übernatural `linear()` spring (slight overshoot) | Reveals, tag drift, the CTA dot |
| `--d-micro` | .18s | Hover tints |
| `--d-spring` | .81s | Reveal travel |

## Choreography

| # | Moment | Behaviour | Reference |
|---|---|---|---|
| 1 | Loader | White field. A black dot scales in, the counter runs 0→100 over 900ms (ease-out cubic), then the dot scales ×48 to flood the screen black (700ms ease-in). Shown once per session (`sessionStorage`). | Übernatural |
| 2 | Hero entrance | Caption lines rise out of `overflow:hidden` masks, staggered 60ms. Then the wordmark (+180ms), sub line (+280ms) and CTA pair (+360/420ms), 900ms ease-expo. The drum fades in over 1.2s. | Übernatural |
| 3 | Hero idle | Three rings of screenshots rotate continuously (0.006°/ms, each ring 12% faster than the one above, offset 23°). Per-face shade opacity comes from `cos(angle)`, so front faces are lit and the inside back faces are dim. The pointer adds a small parallax (14px × 10px, lerped). | Übernatural |
| 4 | Hero → manifesto | The hero is `175svh` tall with a sticky stage, and scroll progress `--p` (0→1) drives the transition. The black panel insets 0→12px and its radius goes 0→40px, so Übernatural's full bleed becomes a Mads panel. The drum slides right 30vw, lifts 6vh, untwists 6° and scales up 12%. The right column fades and rises. Scroll velocity also feeds the drum's spin. | Bridge between the two |
| 5 | Manifesto | Word-by-word reveal tied to scroll position. Words go from 16% to full opacity, all lit by the time the paragraph's bottom reaches 55% of the viewport. | Mads |
| 6 | Metrics | Odometer digit roll: each digit is a 0–9 column translated by `-Nem`, 1.8s ease-expo, staggered 120ms per digit. Starts when the card enters view. | Mads (its markup carries 0–9 digit columns) |
| 7 | Reveals | `.reveal`: 48px rise plus fade, spring easing. Siblings are staggered 0–160ms. Triggered once at 12% visibility. | Mads |
| 8 | Service cards | On hover the image zooms to 1.045 over 1.1s and the four tags drift 6px outward on the spring. A "see the service →" line fades up. On touch it is always visible. | Mads |
| 9 | Work | Giant "WORK" plus the script line stay sticky behind the grid. Once the first row reaches 62% of the viewport the giant word dims to 10% and the script to 30%, so captions stay readable. This dimming is an addition to the reference, made for legibility. On hover the image zooms to 1.05 and a lime "view case study" pill follows the cursor (fine pointers only). | Mads |
| 10 | Testimonials | 70s linear marquee. It pauses on hover and on keyboard focus. | Mads |
| 11 | Dock | The skin switches between dark and light depending on which section sits under it (400ms tint). Scrollspy marks the current link with `aria-current`. The arrow circle rotates 45° on hover. | Übernatural nav, Mads skin |
| 12 | Buttons | Pills lift 2px on hover and press to 0.97. The submit button changes text and state for sending, sent and error. | Both |

## Reduced motion (`prefers-reduced-motion: reduce`)
- No loader. Hero content is visible immediately.
- The drum is drawn once in a static, lit pose: no rotation, no parallax, no velocity.
- The manifesto is fully lit. Digits show their final values without rolling.
- The marquee becomes a horizontal scroll-snap row, and its duplicated items are removed.
- Every transition and animation duration is clamped to 0.01ms.

## Performance notes
- Per frame, the hero updates 3 ring transforms and 30 shade opacities (compositor-only properties). The loop skips work while the hero is off-screen.
- The scroll handler only writes one custom property plus class toggles.
- Images below the hero are lazy-loaded. The first three drum faces get `fetchpriority="high"`.
- Total transfer after a full scroll: about 442 KB, including both fonts.

## Services title: image trail (added 2026-11-29)
Reproduces the hover effect on Mads' "Making Brands" screen, measured by sampling their live tiles:
- A tile spawns every **150px** of pointer travel, **centred on the cursor**, newest on top. A pool of 10 elements is reused.
- Each tile: scale **0.5 → 1** and opacity **0 → 1** by ~400ms (ease-out), held to ~650ms, faded out by ~920ms (Web Animations API, compositor-only). Sampled side by side at ~245ms: Mads 0.77 opacity / 222px wide, ours 0.78 / 222px.
- Tiles are 250×312 (4:5) portrait crops of real project screens, `public/redesign/v2/img/trail/` (9 files). They are created and fetched only on the first hover, so they cost nothing until used.
- The layer sits above the title (as on Mads) and is `pointer-events: none`. It only runs on fine pointers, without reduced motion. Touch devices and reduced-motion users see the plain title.

## Project card hover (revised 2026-11-29 to match Mads)
Measured on madsmatters.com and matched by sampling both sites:
- The image layer (`picture`) rests at **1.10×** and springs to **~1.048×** on hover or keyboard focus. It springs back on leave. The `--spring` curve gives ~0.7s with a tiny overshoot (ours 1.0472 / 1.1008; Mads 0.9976 / 1.0023 relative).
- The picture inside sits at **1.25×** and drifts vertically with scroll, `--py` from -45px to +45px as the card crosses the viewport (ours 18px near the top, Mads 17px). Only on-screen cards are updated.
- The "view case study" cursor pill is **removed** from project cards (Mads has none). The service cards keep theirs.
- Not reproduced: Mads' 4px backdrop blur on the card (no glassmorphism rule).

## Testimonial hover (revised 2026-11-29 to match Mads)
Measured on madsmatters.com and matched by sampling both sites:
- Each quote carries a hidden **client logo badge**: white, 127×72, radius 12, centred ~64% across and ~49% down the quote. The logos are real ones from `public/assets/images/logo/clients/`, resized to 240px WebP in `public/redesign/v2/img/logos/` (31 KB for all six).
- Hover: the badge rises 40px and swings **-12° → +12°** while fading in, on the `--spring` curve (~0.9s; ours overshoots to 12.4°, Mads to ~13°). Leave: the same path back with ease-out (~0.45s).
- The marquee **keeps moving under the pointer**, as on Mads, at ~20px/s (129s per loop of 6 quotes). Keyboard focus still pauses it (WCAG 2.2.2). Reduced motion turns it into a static scroll-snap row.

## Card motion (added 2026-12-07, after lpas.com's homeHero cards)
Applies to `.sel__item`, `.ins__lead`, `.ins__card`. Code: `journey.js` ("cards"), CSS block "CARD MOTION" at the end of `redesign.css`.
- **Triggered, as lpas does on phones** (play on arrival, `timeScale(2).reverse()` on leaving): an IntersectionObserver adds `.is-in` once a card is 20% up the screen and removes it only when the card is wholly below the fold again. JS does nothing per frame.
- On `.is-in`: the card lifts 90px → 0 and fades in (1.3s ease-expo); a paper-coloured cover (`::after`, `scaleY(1 → 0)`, origin top) slides up off the picture or word panel, so it is unmasked from the bottom edge up, inside the static cut-corner `clip-path`; on the big project shot a dark shade (`::before`, .5 → 0) lifts and the photo settles from `scale(1.15)`; then the main words (name, sub line, quote, headline, excerpt) rise 14px, 90ms apart. Cards side by side start 120ms apart, left to right (`--lag`). Leaving: all of it reverses in ~.3–.5s.
- Everything animated is `transform` or `opacity` (compositor-run). **Measured, don't add back**: a scroll-scrubbed version (per-frame `clip-path`, `filter: brightness`, inline styles), a zoom on every small picture, a stagger on every line of text and `blur()` on text each cost visible dropped frames at 4× CPU throttle. At normal speed the current version drops no more frames than the page with no card motion.
- Low-end devices (`hardwareConcurrency` ≤ 4 or `deviceMemory` ≤ 4) get `html.no-card-motion`: cards shown, no entrance.
- Hover zooms stay on the `scale` property; the entrance uses `transform`, so the two compose.
- Reduced motion: `.is-in` set, no transitions.

## How we work (revised 2026-12-07)
Before: the four steps faded up 28px together, once, at 20% visibility; nothing else moved (the earlier pinned "light up as you scroll" version was gone, and its `is-lit`/`is-cur` CSS is left inert). Now (`journey.js` "how we work", CSS block "HOW WE WORK MOTION"): `.ap__steps.is-in` is added when the list is 20% up the screen and removed once it is wholly below the fold, so it replays and reverses (quicker) like the cards. In order: top and bottom hairlines draw across (`scaleX`, 1.4s), column dividers draw down (`scaleY`, from .3s), then per column, 120ms apart left to right (`--d`): number and label rise, the line drawing sketches itself (`stroke-dashoffset` from a per-stroke `--len` that `journey.js` sets with `getTotalLength()`, 1.6s), the accent shapes pop in (overshoot), and heading and text rise. Transform and opacity only, apart from the four small drawings' strokes. Reduced motion: shown complete, no transitions.
