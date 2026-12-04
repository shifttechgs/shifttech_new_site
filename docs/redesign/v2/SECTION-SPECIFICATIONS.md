# Redesign v2: Section Specifications

Order: Hero → Manifesto + Metrics → Services → Selected Work → Testimonials + Contact → Footer.
The fixed dock (bottom) is present throughout.

## 01 Hero (Übernatural)
- Black panel. A grid of `71fr / 29fr`: the drum stage spans both columns, and the copy sits in the right column.
- Right column, top to bottom: the `h1` as a 3-line uppercase caption ("Custom software / for businesses / that run on it"), the ShiftTech logo (150–230px), a one-sentence sub line, and a lime "start a project" pill with an ice dot that links to the work.
- **Deviation:** Übernatural hides its `h1` and has no sub line. Here the h1 is visible and a sub line was added, so the page says what the business does within the first second (brief §13).
- Drum: 3 rings × 10 faces, `--fw = clamp(200px, 19.5vw, 380px)` at 16:10, radius `fw·1.05 / (2·tan(π/n))`, tilted `rotateZ(-20°) rotateX(-24°)`, perspective 2400px.
- ≤900px: single column. The drum is centred behind the copy, and the copy sits on a flat 78% black block (no gradient).

## 02 Manifesto (Mads "about")
- Ice panel, 32px padding, statement at `--t-display`, max 18.5em wide.
- Copy: "At ShiftTech, the person you brief is the person who builds it. No account managers, no handoffs, just software that replaces the spreadsheet, the paper trail and the five tools that never talked to each other."

## 03 Metrics (inside the manifesto panel, as on Mads)
Only figures that are already public in verbatim client testimonials or existing site copy:
| Figure | Label | Source |
|---|---|---|
| 40% | More sales for Boats & Trailers since launch | Dirk Nel testimonial |
| 4× | Faster than the Blood Service's own estimate | Ian (WCBS) testimonial |
| 2+ | Cities we build from: Cape Town & Harare | Current site meta description |

The live home page's `10+ systems shipped` and `90%+ repeat partnerships` are **not** used: the code comment there says they still need verifying.

## 04 Services (Mads 2×2)
- Centred heading "Building Systems" with the script "that last".
- Four cards, one per tone, each a link to its real service page:

| Card | Tone | Image | Tags | Link |
|---|---|---|---|---|
| Software that runs **Operations** | deep | BSL site | Quoting & invoicing, Inventory & stock, Admin dashboards, Workflow automation | `/services/custom-software-development` |
| Web Platforms **& AI** | lime | Luminii SaaS | Client portals, Booking systems, AI integrations, Service monitoring | `/services/web-application-development` |
| Websites that **Win Work** | ice | SpringKleaners | Lead generation, Instant quotes, Local SEO, Hosting & care | `/services/web-design` |
| Mobile Apps **& Cloud** | night | zimAlert | iOS & Android, Live tracking, In-app payments, DevOps & AWS | `/services/mobile-app-development` |

- Superseded: see "Revision 2026-11-29" below.
- ≤900px: one column, image at 80% width.

## 05 Selected Work (Mads sticky "WORKS")
- Night panel. Sticky giant "WORK" (25vw, 700) with the lime script "selected projects" behind a 2-column grid (max 1160px).
- Six real case studies, each linking to `/work/{slug}`: BSL Auction Services, Payhouse Finance, Luminii, Peekaboo Daycare, SpringKleaners, zimAlert. Outcome lines are short restatements of `config/case-studies.php` summaries.
- "see all case studies" pill → `/work`.
- ≤900px: one column.

## 06 Testimonials (Mads)
- Ice panel with a giant white "Say" script in the background. The heading "Testimonials" carries the script "what clients".
- All six testimonials, verbatim, with initials avatars. There are no client photos on file, and none were invented.
- **Deviation:** no star ratings (Mads shows 5 stars). No ratings were ever given, so stars would be fabricated.

## 07 Contact (Mads overlapping form)
- A white card overlaps the right 31% of the testimonials panel and runs past its bottom edge, as on Mads. ≤1100px: stacked below.
- Heading "Tell us what's / slowing you down" with the script "say hello".
- Fields: first name*, last name, email*, phone, "What do you need?"* (live `business_services` list where `show_on_contact_form`, plus "Not sure yet"), "What's the problem?"*. There is also a honeypot and `form_start_time`.
- Posts JSON to the existing `/contact/submit`, so leads land in the CRM exactly like the live form. CSRF comes from the meta tag. First and last name are joined into `name`, and the service becomes `services[0]`.
- States: inline validation on blur and on submit (focus moves to the first error), server 422 errors mapped back to their fields, a 429 message, a generic error with the email fallback, and a success message.
- Analytics events (only if `gtag` exists): `cta_click {id}`, `form_start`, `generate_lead`, `form_error`.

## 08 Footer (Mads)
- Deep panel. Four top columns: Studio links, Services links, contact (email, phone, "Milnerton, Cape Town"; no street address, as decided), and copyright with the legal name.
- Full-width "ShiftTech" wordmark at 25.6vw in ice.
- Social row with hairline-divided cells: LinkedIn (company page), Email, Call, Back to top.

## SEO
- `noindex, nofollow` while it is a prototype.
- Title, description, OG tags, `ProfessionalService` JSON-LD (legal name, founder, Milnerton locality, area served, company LinkedIn).
- One `h1`, four `h2`s, alt text on every content image (decorative drum images use `alt=""`).

## Not done / open
- Side-by-side comparison screenshots were checked live in the browser during the build, not saved as files.
- The brief's `references/` folder (reference screenshots and video) was not saved to the repo, because those images are the reference studios' own artwork.
- Before it goes live: swap the route for the `/` view, drop `noindex`, add a Privacy/Legal link once such a page exists, and decide whether "2+ cities" stays.

## Revision 2026-11-29: cleaned to Mads Matters' structure
Measured Mads' section boxes (1440×778) and matched them: About 741 / ours 766, Services 2220 / 2208, Work 2576 / 2614, Footer 778 / 766.
- **Manifesto:** one panel, exactly one viewport tall. The statement sits at the top and the stat cards (fixed 160px) at the bottom.
- **Services:** the title now gets a full sticky screen of its own, and the cards scroll up over it on a white ground. Each card has only a 2-line heading (deliberate break), a 64%-wide framed 5:3 image (4px tinted frame) and four tags at Mads' positions. The description line and the "see the service" text are **removed**. The whole card is still the link, and a lime cursor pill says "see the service" on hover. The description stays in the link's `aria-label`.
- **Work:** "WORK" + script is shown alone for one full screen before the first card arrives. It dims only once a card reaches it.
- **Testimonials + contact:** the testimonials panel is sticky for a full screen while the white form card rises over its right side, as on Mads. The "optional" labels and the "Prefer email?" line are removed. The script heading is centred across both heading lines.
- **Footer:** the link columns are removed. One centred copyright line, the full-width wordmark and the social row, one viewport tall. Navigation lives in the dock.
- Mads' "Test 02" section (a 3D gradient blob) is deliberately **not** reproduced, because of the no-gradient rule.

## Contact form (revised 2026-11-29 to match Mads exactly)
Measured on madsmatters.com and checked on ours with the same script. Every box matches at 1440×778:

| Part | Mads | Ours |
|---|---|---|
| Card | 480×722, padding 24, square corners, shadow `0 0 24px #e5eaed` | same |
| Title | 2 lines, 75/82.5, 500, -0.75px, `#104134`, centred, block 165px | same ("Tell us / the problem") |
| Script | Sacramento 120px, lime, centred across both lines | same ("say hello") |
| Title → form | 40px | 40px |
| Labels | 14/600, 40% ink, inset 12px, 10px above the field | same |
| Fields | 42px, ice, radius 10, padding 12, text 14/600 | same; textarea 100px |
| Gaps | rows 24px, columns 12px | same (24px when stacked on mobile) |
| Submit | 40px, lime, radius 10, "Submit", 50% until every field is filled | same; stays clickable so an early click shows what's missing |
| Focus | 1px ring (Framer default blue) | 1px ring in brand ink |

Kept from before: last name and phone stay optional (Mads requires them), inline error messages, and the 422/429/network handling.
The heading changed from "Tell us what's slowing you down" because it cannot fit two lines at 75px in a 432px column.
