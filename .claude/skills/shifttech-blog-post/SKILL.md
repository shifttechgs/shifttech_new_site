---
name: shifttech-blog-post
description: The end-to-end process for writing, illustrating, checking and shipping a ShiftTech blog post (an Insights article on shifttechgs.com/blog). Use it whenever the user wants a new blog post or article, a "monthly/latest post", a post based on someone else's article or URL, a post rewritten or improved for SEO, keywords or AI answers, a picture/cover for a post, or asks whether a post will rank or get recommended, even if they don't say "skill". Covers keyword and search research through Composio, original writing rules (never translating or copying a source), the PostSeeder entry, a custom line drawing and link-preview card, local verification, the PR, and the production seeding step.
---

# ShiftTech blog post

A post is a row in `database/seeders/PostSeeder.php` (the `posts()` array), rendered by
`resources/views/redesign/blog-show.blade.php`. It reaches production only when someone runs the
seeder on the server, because `deploy.sh` does not run it. Everything below exists to get one post
from an idea to live, ranked and quotable, without inventing facts or copying anyone.

Work through the stages in order. Report briefly to the user between stages: they make the calls
on wording, claims and publishing, and the post goes out under Prosper's name.

## 1. Understand the brief

Establish the topic, and whether there is a source (another site's article, a call, an idea).

- **Source on another website:** read it with the `web-fetch` agent and ask for a paraphrased
  summary of the argument and structure, not the text. Use it for the topic only. Never translate
  it, mirror its headings or reuse its list: that republishes someone else's work, and an original
  post ranks better anyway. Say this to the user in one line.
- Read two or three recent posts in `PostSeeder.php` to pick up the voice before writing.

## 2. Research what people actually search and what already ranks

The user prefers Composio for live web and SEO data. See `references/research.md` for the exact
tools, arguments and costs. In short:

1. `COMPOSIO_SEARCH_TOOLS` once (session `generate_id: true`) to confirm the tools are available.
2. In one `COMPOSIO_MULTI_EXECUTE_TOOL` call, run both:
   - `GETANYAPI_SEO_KEYWORD_OVERVIEW`: 12 to 20 candidate phrasings, South Africa (`location: 2710`).
   - `SERPER_BATCH_SEARCH_WEB`: 3 to 5 of the phrasings with `country_code: "za"`.
3. Tell the user what it cost (the result's `instant_charge`; usually about two cents).

Read the results for decisions, not decoration:

- **The phrasing to use.** Which wording do people and competitors use ("traffic but no enquiries",
  "not generating leads")? That goes in the title, slug, opening answer and at least one FAQ.
- **The gap.** List what the top 10 all cover (you must cover it too, or the post looks
  incomplete) and what none of them have (that is the post's reason to exist). South African
  agencies often publish near-identical posts; the angle has to be ours.
- **Volume.** South African volumes for niche phrases often come back empty. That means small, not
  zero. Say so rather than inventing numbers.

If the user asks "will this rank / get recommended", answer from this data with a verdict per
question (keywords, user questions, AI recommendation) and the specific changes you would make.

## 3. Gather true material

Only use facts that are already true and on record:

- Case studies: `config/case-studies.php` (challenge, approach, value points). Quote what is there;
  do not add results, numbers or quotes a client never gave.
- Services and pages: `config/service-pages.php`, `/potential-check`, other posts' slugs.
- No statistics, benchmarks or "industry averages" without a source the user can stand behind.
  When a number would help, teach the reader to compute their own (for example enquiries ÷ visitors).

Note every claim that is opinion or judgement (for example "most buyers prefer WhatsApp"); you will
list them for the user at the end.

## 4. Write the post

Structure that works for search and for AI answer engines (they quote clear, self-contained answers):

- **Opening:** an `<h2>` phrased as the question people search, followed by a 2 to 4 sentence
  direct answer that stands on its own. Then a short paragraph that sets up the rest.
- **Body:** `<h2>`/`<h3>` sections in a logical order, each useful on its own. Include at least one
  list, one `<blockquote>` line worth quoting, and one real case study with a link to it.
- **Distinct angle:** put the part competitors lack early, and name it.
- **South African context:** rand prices, WhatsApp, local examples where they are genuinely true.
- **Internal links:** 2 to 4, relative (`/work/<slug>`, `/services/<slug>`, `/blog/<slug>`,
  `/potential-check`), every one checked later.
- **Close:** a `<div class="section-cta">` with an `<h2>`, one sentence and one
  `<a class="btn btn-lime" href="...">` pointing at the most relevant next step (often
  `/potential-check` or `/contact`).

Voice: plain, direct, first person plural ("we"), no hype, short sentences, British/South African
spelling (enquiry, optimise, colour). Write it fresh; do not paraphrase a source paragraph by paragraph.

Hard rules, checked before saving (the site must not read as AI-written):

- **No em dashes**, not `—` and not `&mdash;`, including quote attributions. Use two sentences,
  a comma or a colon.
- **No jargon:** leverage, utilize, seamless, robust, cutting-edge, unlock, elevate, empower,
  streamline, synergy, game-changing, actionable. Precise technical terms are fine.
- **Never call ShiftTech an "agency".** It is a founder-led studio.
- **Rand only, exact figures.** Example sums are labelled as examples for the reader to replace.
- Do not publish Peekaboo's R530,880 figure; it is not on the site.

## 5. Add the entry to PostSeeder

Append a new array to `posts()` in `database/seeders/PostSeeder.php`. Field rules and a skeleton are
in `references/post-entry.md`. The essentials:

- `title`: contains the main phrasing. `slug`: that phrasing, lowercase-hyphenated.
- `meta_title`: up to 60 characters, ending `| ShiftTech`.
- `meta_description`: 140 to 160 characters, contains the phrasing.
- `category`: one of `Post::CATEGORIES` (Engineering, Design, AI, Process, Company).
- `author_name`: `Prosper Tinarwo`. `published_at`: the publish date, `Y-m-d H:i:s`.
- `faqs`: 4 to 6, including one per alternative phrasing found in research, each answer
  self-contained (they become FAQPage schema and are what AI tools lift).
- `body`: a nowdoc (`<<<'HTML'` ... `HTML,`), so `$` and quotes need no escaping.

## 6. Give the post its own drawing

Every post shows a line drawing (on the post, on /blog, on the home page, and in the link-preview
card). By default it is the category's. A post should get one that shows its actual idea.
How to draw it, the style rules and the files to touch: `references/drawing.md`. In short: add an
SVG to `sketches` in `config/redesign-art.php`, map the slug in `posts`, then generate the card
with `node scripts/og-cards.mjs blog-<slug>`.

## 7. Check it locally

The steps and a ready-made Playwright script are in `references/verify.md`. Confirm:

- `php -l database/seeders/PostSeeder.php`, then seed with
  `php artisan db:seed --class=PostSeeder --force` (local database only).
- The page returns 200; the `<title>`, meta description length, FAQ count in the schema and reading
  time are as intended; the post is first on `/blog`.
- Every internal link returns 200, there are no page errors, and the drawing reads well on the post,
  the /blog card and the home page.

If you change the slug after seeding, delete the local row under the old slug so it does not linger.

## 8. Hand over, then ship

Tell the user, briefly: the title and slug, length, FAQs, links, what makes it different from what
ranks, the research cost, and **the judgement claims made in Prosper's name** for them to approve.

When they approve, the usual flow in this repo is branch, commit, push, PR, then merge on request:

- Branch from an up-to-date `master` (for example `feat/<month>-post-<topic>`).
- Commit only the files you changed (PostSeeder, art config, the card jpg, any partial).
  Write the commit message and PR body to files in the scratchpad and pass them with
  `git commit -F` and `gh pr create --body-file`: Windows PowerShell 5.1 splits arguments at
  embedded double quotes.
- End the commit message with the session's Co-Authored-By line and the PR body with its
  Generated-with line, when the session provides them.
- In the PR body, include the production step below.

**Production step (the one people forget):** the post is not live after a normal deploy. Give the
user this command for the hosting panel or server terminal:

```
cd /app && git fetch origin master && git reset --hard origin/master && bash deploy.sh && php artisan db:seed --class=PostSeeder --force
```

The seeder only creates missing posts and never overwrites ones edited in the admin, so it is safe
to run every time. Afterwards, offer to check the live post, its drawing and its preview card.
