---
name: shifttech-blog
description: Write, edit or publish a ShiftTech blog post (shifttechgs.com/blog). Use whenever the user asks for a blog post, article, insight piece or post idea for the ShiftTech site, or to rewrite or review an existing post. Covers structure, voice, facts that are safe to cite, internal links, the PostSeeder format, and how to preview and verify it locally.
---

# ShiftTech blog posts

Every post on shifttechgs.com/blog is written to do three jobs at once: answer one real buyer question well enough that Google and AI assistants quote it, send authority to a service page, and sound like Prosper Tinarwo talking, not like generated content. The reader should finish knowing what to do even if they never hire ShiftTech.

The full strategy behind this is in `docs/BLOG-SEO-PLAN.md`. Read it if a decision here seems arbitrary.

## 1. Before writing

Confirm or work out, without asking for what the brief already gives:

- **The one question** the post answers. Phrase it the way a buyer would ask it on a call or type it into ChatGPT.
- **The hub service page** it links up to (section 5).
- **The proof** it can use. Only facts from section 4. If the brief asks for a number that is not there, use a clearly labelled example instead, or ask.
- **The call to action** (section 6).

## 2. Structure

In this order:

1. **Answer-first opening.** The first `<h2>` is the question itself. The paragraph under it answers it completely in 40 to 60 words, before any story or context. Never open with a scene, an intro or "In this post". This is the block AI engines lift.
2. **Hook or context.** Now the story, the scenario or the test the reader can run on their own business.
3. **Body sections.** Every `<h2>` is question-shaped or a plain statement of what the section does ("Step two: decide what data actually needs to move"). No vague labels like "Pricing considerations". Where a section answers a question, its first sentence answers it.
4. **A real example.** One named client case where it fits (section 4), linked to its case study.
5. **Close.** A short summary of the argument, no new ideas.
6. **CTA block** as the last element of the body (section 6).
7. **FAQs** in the `faqs` field, not the body: 4 to 5 real questions a buyer would ask, each answer 40 to 80 words, answer first. They render as the accordion and as FAQPage schema.

**Length:** 1,200 to 1,800 words of body. Up to about 2,000 for a big guide. Stop when the question is answered; do not pad.

**Numbers:** Rand only, never USD. Exact figures (R22,500, not "over twenty thousand"). When working an example sum, say they are example numbers and the reader should use their own.

## 3. Voice and writing rules

These are hard rules. Check every post against them before saving.

- **No em dashes.** Not `—`, not `&mdash;`, not even in a quote attribution. Rewrite as two sentences, or use a comma or colon.
- **No jargon or corporate filler:** leverage, utilize, seamless, robust, cutting-edge, unlock, elevate, empower, streamline, synergy, game-changing, game changer, actionable, solutions-driven, best-in-class. Precise technical words (migration, API, Laravel) are fine.
- **Never call ShiftTech an "agency".** It is a founder-led studio.
- **Plain, direct sentences.** Short paragraphs. Say the thing. If a line sounds like a landing page, rewrite it as something said to a business owner over coffee.
- **Point of view:** "we" for what ShiftTech does and believes. "I" is fine for Prosper's own judgement or tests ("Here is the test I use"). Never "most businesses make this mistake" framing that lectures the reader.
- **Small businesses are the reader and the proof.** Use real South African places where they help (Milnerton, Table View, Durbanville), and Cape Town for local intent.
- **Be specific and datable:** named tools, real numbers, actual timeframes. Every specific claim is a citation hook; every generic one is filler.

## 4. Facts that are safe to cite

Use only these, exactly as stated. **Never invent client metrics, testimonials or results.**

- **Trax Boats & Trailers:** spreadsheets replaced with a custom CRM and inventory system; sales up 40% since launch. No case study page, so no link.
- **Western Cape Blood Service (WCBS):** AI-assisted monitoring for background services, delivered 4x faster than their internal team's estimate.
- **Peekaboo Daycare & Preschool:** twenty years of paper admissions moved to an admissions dashboard, plus a website that gets found. Case study: `/work/peekaboo-daycare`. Do **not** publish the R530,880 figure; it is not on the site.
- **BSL Auction Services:** `/work/bsl-auction-services`. **SpringKleaners:** `/work/springkleaners`. **Luminii SaaS:** `/work/luminii-saas-platform`.
- **Default stack:** C# and Angular. Laravel, Flutter and others are brought in per project. Never present Laravel as the default.
- **Company:** ShiftTech Global Solutions, founder Prosper Tinarwo, Cape Town (Milnerton). Never publish the street address.

Before linking any `/work/...` page, confirm it returns 200 locally; retired projects redirect.

## 5. Internal links

- **Hub link in the first third of the body,** with descriptive anchor text, never "click here". The hubs:
  - `/services/web-design`: websites, conversion, redesigns
  - `/services/ai-visibility`: Google, Business Profile, ChatGPT/Gemini/Perplexity visibility
  - `/services/custom-software-development`: internal tools, CRMs, automation, apps
  - `/services/strategy-workshops`: planning, scoping, deciding what to build
- **One or two links to related posts** (check `PostSeeder::posts()` for slugs) and **a case study link** where a client is mentioned.
- Retired paths that redirect and must not be linked: `/services/ai`, `/services/mobile-app-development`, `/services/web-application-development`, `/services/devops-cloud`.

## 6. Call to action

The body ends with this block. Pick the target that fits the post:

- `/potential-check` (free 2-minute check: "where are customers slipping away?") for posts about getting found, converting visitors, or follow-up and admin.
- `/contact` ("Book a Discovery Call", fixed price and timeline within 48 hours) for posts about building software or a specific project.

```html
<div class="section-cta">
<h2>[Short question or offer]</h2>
<p>[One or two sentences on what they get.]</p>
<a class="btn btn-lime" href="/contact">Book a Discovery Call <span aria-hidden="true">&rarr;</span></a>
</div>
```

## 7. Formatting blocks available

Styled in `public/redesign/v2/work.css` under `.bp__body`. Use only these; anything else is unstyled.

- `h2`, `h3`, `p`, `ul`/`ol`, `strong`, `a`, `blockquote`, `img`, `code`
- `<div class="qa-steps">` with `h3` + `p`/`ul` inside: white card. Use for checklists, worked sums and numbered question steps.
- `<div class="mini-cases">` containing `<div class="mini-case">` cards: short client examples side by side.
- `<div class="section-cta">`: the closing CTA.

No tables (unstyled). No embeds unless the user gives a real URL; if one is added, it needs CSS first.

## 8. Where the post lives

Posts are entries in `database/seeders/PostSeeder.php`, appended to the array in `posts()`. Shape:

```php
[
    'title'            => 'Full headline',
    'meta_title'       => 'Shorter search title | ShiftTech',   // aim ≤ 65 chars
    'slug'             => 'short-keyword-slug',
    'category'         => 'Process',                            // Engineering, Design, AI, Process, Company
    'author_name'      => 'Prosper Tinarwo',
    'excerpt'          => 'Two or three sentences for the card and header.',
    'meta_description' => '≤ 160 chars, says what the reader gets.',
    'published_at'     => 'YYYY-MM-DD 09:15:00',
    'is_published'     => true,
    'faqs'             => [ ['question' => '...', 'answer' => '...'], ... ],
    'body'             => <<<'HTML'
...
HTML,
],
```

- The seeder uses `firstOrCreate` on the slug, so it never overwrites a post that already exists. To push edits onto an existing post, run `php artisan posts:refresh-content`, or update the row directly when working locally.
- Publishing fires IndexNow and updates `sitemap.xml` and `llms.txt` automatically.
- A cover is optional. Without `cover_image` the category cover is used. Custom covers go in `public/assets/images/blog/covers/` as flat SVG: solid `#0C2B24` background, line-art only, **no gradients, grain or glow**.

## 9. Check, preview, verify

PHP binary: `/c/wamp64_3.3.4/bin/php/php8.3.14/php.exe`. There is no Apache vhost for this project, so preview with `php artisan serve --port=8123`.

1. `php -l database/seeders/PostSeeder.php`
2. Scan the new entry's body and FAQs for em dashes and the banned words in section 3, and count body words.
3. `php artisan db:seed --class=PostSeeder`
4. The public route 404s for drafts and for a future `published_at`. To preview, temporarily set the local row to published with `published_at` in the past, then restore it.
5. Open `http://127.0.0.1:8123/blog/<slug>` and check headings, cards, CTA link and FAQ accordion. Measure with JS, not only a screenshot.
6. `curl` every internal link in the body and confirm 200.
7. Tell the user the word count, the hub and CTA targets, any fact you left out, and anything still needed from them.
