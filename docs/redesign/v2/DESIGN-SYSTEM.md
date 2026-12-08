# Redesign v2: Design System

Prototype: `http://localhost:8000/redesign/home` (local only; the route is registered only when `APP_ENV=local`).

| File | Role |
|---|---|
| `resources/views/redesign/home.blade.php` | Markup and content data |
| `public/redesign/v2/redesign.css` | Tokens and every section style |
| `public/redesign/v2/redesign.js` | Motion, dock, contact form |
| `public/redesign/v2/fonts/` | Inter Tight (variable) and Sacramento, both SIL OFL, licences alongside |
| `public/redesign/v2/img/` | Generated AVIF/WebP crops (see "Images") |

The prototype is self-contained. It does not load `layouts.site`, `shifttech.css` or `shifttech-site.js`, so the live home page and its Phobos restyle are untouched.

## Decisions taken with the founder (2026-11-29)

1. Build as a separate prototype first. `welcome.blade.php` stays live until the two are compared.
2. Keep the no-gradient, no-glow, no-grain rule. Übernatural's WebGL drum is rebuilt in CSS 3D with flat shading.
3. Use the **reference colours**, not the pine and lime brand tokens.
4. (2026-12-04) The hero is ShiftTech's own scene, not a reference: Cape Town at dusk. Table Mountain, Devil's Peak and Lion's Head stand behind a city of lights; a beam rises from the city and the projects orbit it, each meteor wearing its homepage. The hero uses the **brand** pine (`#123D33`, `#060d09`) and lime (`#74B812`), which overrides decision 3 for the hero only. Source: `resources/js/redesign/orbit.js` (`RIDGE` holds the skyline).

Source hierarchy: the brief names `BUSINESS.md` and `BRAND.md`, which do not exist in this repo. Business facts came from the verified facts already recorded for the project: entity, founder, location, the two citable client results and the verbatim testimonials in `welcome.blade.php`. Brand identity came from the logo files in `public/assets/images/logo/`.

## Reference measurements (computed styles, 1440×778 viewport)

**Übernatural (hero):** Next.js, Lenis smooth scroll, two full-viewport `<canvas>` (WebGL), no GSAP global.
- Font: Instrument Sans 400/500/700. Caption 12/16, 500, uppercase. Nav 15/15, 500, -0.45px, lowercase. h2 48/56, -0.96px, lowercase. h0 92/92, -1.84px.
- Root tokens: `--bg-primary #000`, `--text-secondary #ffffffa3`, `--brand-01 #fffa6a`, `--brand-02 #b9fbef`, `--brand-03 #9568f9`, `--brand-04 #fe4183`, `--nav-fill #36363652`, `--nav-fill-current #a9a9a952`.
- Motion tokens: `--micro-tint .18s cubic-bezier(.215,.61,.355,1)`, `--micro-exit .3s cubic-bezier(.55,.055,.675,.19)`, `--spring .81s linear(...)`, `--flight .65s linear(...)`.
- Hero composition: drum occupies the left ~65%. Right column starts at x = 1023 (71%). Caption top at 13% of viewport height, wordmark centred vertically, CTA pill + dot at ~82%. Bottom-docked nav: logo left, segmented links centre, CTA pill right with a circular arrow.

**Mads Matters (body):** Framer site.
- Fonts: Inter Display (500/600/700/900), Inter Tight (400–900), Sacramento (script overlays).
- Colours: deep `#00302e`, green `#104134`, lime `#9ada00`, ice `#eff4f7`, near-black `#111`, white.
- Manifesto h1: 75/82.5, 500, -0.75px. Section and card headings: 56/56, 600, -0.56px. Stat number: 80/80, 700, -3.2px.
- Panels: 12px inset from the viewport, radius 48px (hero 40px/32px). Panel inner padding 32px.
- Stat cards 400×160, radius 24, white on an ice panel. Service cards 689×692 in a 2×2 grid, 16px gutter, radius 48. Service image 477×287 (5:3), pill tags `100px` radius with `0 0 16px rgba(0,0,0,.16)`.
- Project images ~540×315 (12:7), radius 24, two columns ~78px apart in a ~1160px track.

## Tokens

All tokens are CSS custom properties on `:root` in `redesign.css`.

### Colour
| Token | Value | Use |
|---|---|---|
| `--black` | `#000` | Hero ground (Übernatural) |
| `--night` | `#111111` | Work panel, Mobile service card |
| `--deep` | `#00302e` | Primary text on light, footer, service card 1 |
| `--lime` | `#9ada00` | The single accent: CTAs, script overlays, stat suffixes, tags |
| `--lime-ink` | `#5e8c00` | Lime darkened for large text on ice (3.7:1). Added for accessibility; Mads uses raw lime there (1.6:1) |
| `--ice` | `#eff4f7` | Light panels, form fields, giant type |
| `--muted` | `rgb(0 48 46 / .56)` | Labels and secondary text on light |

The hero takes Übernatural's black ground but **not** its violet/pink/yellow brand set. Mads lime replaces Übernatural violet on the hero CTA so the two halves read as one system.

### Type
One sans family (Inter Tight variable) covers both references: Übernatural's Instrument Sans and Mads Matters' Inter Display are both neo-grotesques with very close metrics. Sacramento is the script overlay.

| Token | Value | Source |
|---|---|---|
| `--t-caption` | 12px / 16px, 500, uppercase | Übernatural caption |
| `--t-nav` | 15px, 500, -0.03em, lowercase | Übernatural nav |
| `--t-display` | `clamp(34px, 5.2vw, 75px)` / 1.1, 500, -0.01em | Mads manifesto |
| `--t-h` | `clamp(32px, 3.9vw, 56px)` / 1, 600, -0.01em | Mads headings |
| `--t-stat` | `clamp(52px, 5.6vw, 80px)` / 1, 700, -0.04em | Mads stats |
| `--t-proj` | `clamp(20px, 1.95vw, 28px)` / 1.15, 600 | Mads project captions |
| Script overlay | Sacramento at 1.25 × the heading size, lime, rotated -3° | Mads |

### Layout
| Token | Desktop | ≤760px |
|---|---|---|
| `--inset` | 12px | 8px |
| `--gap` | 16px | 8px |
| `--r-panel` | 48px | 28px |
| `--r-hero` | 40px | 24px |
| `--r-card` | 24px | 16px |
| `--pad` | 32px | 20px |
| `--r-field` | 8px | 8px |

Sections are not forced into one centred container. Panels run edge to edge inside the 12px inset, the work grid has its own 1160px track, and the footer wordmark is sized in `vw` to span the full panel.

## Components
- `.panel` (+ `--ice`, `--night`, `--deep`): inset, rounded section ground.
- `.ttl` with `.ttl__main` + `.ttl__script`: heading with the Sacramento overlay. The script is `aria-hidden`; the real heading carries the meaning.
- `.pill` (`--lime`, `--ice`): 40px CTA, radius 20.
- `.card` (`--deep`, `--lime`, `--ice`, `--night`): service card. The whole card is the link to its service page.
- `.tag`: floating capability chip on service images.
- `.proj`: project card (12:7 image, lime name, white outcome line, lime tags).
- `.quote`: testimonial in the marquee.
- `.dock`: the fixed bottom navigation, with `data-skin="dark|light"`.
- `.form` + `.field`: contact form.

## Images
`public/redesign/v2/img/` is generated by a one-off PHP GD script (cover-crop, top-anchored):
- `cyl/*.webp`: 640×400, q70, 14 files, 192 KB total. Used in the hero drum.
- `work/*.{avif,webp}`: 1200×700 and 720×420, AVIF q55 + WebP q76–78. Served with `<picture>` and `srcset`/`sizes`.

All are real project screenshots from `public/assets/images/thumbs/work/`. No stock photography and no generated imagery.

## Anti-AI rules applied
No gradients, glows, grain, glassmorphism or blur. Übernatural's nav uses a 4px backdrop blur; here it is a flat translucent fill instead. No star ratings on testimonials, because no ratings were ever given. No icon grids. Copy has no em dashes and no jargon.
