# AI Visibility Checker: plan

**Branch:** `feat/ai-visibility-checker`
**Written:** 28 December 2026
**Status:** plan, nothing built yet

## Decisions made

| Question | Decision |
|---|---|
| What it checks | The visitor's website **and** live answers from AI assistants |
| What is free | **Everything** shows on screen. An optional "free review" form creates a Lead |
| Google Business Profile lookup | **Not in v1.** Add later |

## 1. What it is for

A free tool at `/ai-visibility-check` that answers one question for a business owner: *when my customers ask an AI assistant or Google for what I do, am I in the answer, and if not, why not?*

It does three jobs:

1. Gives the owner something useful even if they never contact us, the same promise as the blog.
2. Shows the gap in a way the AI visibility service page can only describe.
3. Brings in leads that already know their problem, through the optional review.

**The honesty rule.** The service page says "No one can promise a mention." The checker must keep that promise. It reports **what the assistants said today** and **the conditions on the website** that make a mention more likely. It never presents a score as a ranking, never predicts a mention, and labels the AI answers as a snapshot that changes from day to day.

## 2. What the visitor does

1. **Enters four things:** website address, business name, main service ("plumber", "accounting firm") and area ("Milnerton", "Cape Town").
2. **Presses Check.** A short progress list fills in as each part finishes: *reading your site, checking AI access, asking ChatGPT, asking Perplexity, asking Gemini*. The scan takes a few seconds; the AI answers take 10 to 30.
3. **Sees the results**, all on screen:
   - **What AI said.** For each assistant: named you / did not name you, the businesses it named instead, and a short extract of its answer.
   - **Six scores**, the same six the service page lists: Technology, Relevance, Answers, Proof, Area, Clarity. Each has pass / needs work / missing checks, in plain words, with what to fix and why it matters.
   - **Your first three fixes**, the highest-weight failures in order.
4. **Optionally asks for a free review:** name, email, phone. This becomes a Lead with the whole result attached.
5. **Gets a link** to their result (`/ai-visibility-check/{id}`) so they can come back to it or share it.

## 3. The website scan

One fetch of the homepage, plus `robots.txt`, `sitemap.xml` and `llms.txt`. Each check is pass / needs work / missing, with a weight. Weights and wording live in `config/ai-visibility-check.php`, so they can be tuned without code changes.

| Area | Checks |
|---|---|
| **Technology** | Site loads over HTTPS. Not blocked by `noindex`. `robots.txt` lets AI crawlers in (GPTBot, OAI-SearchBot, ClaudeBot, PerplexityBot, Google-Extended). `sitemap.xml` exists. Page speed on mobile (PageSpeed Insights API, which is free with a Google key; skipped with a note if it times out). |
| **Relevance** | Title and main heading mention the service. The service is described in body text, not only in images. |
| **Answers** | Question-shaped headings or an FAQ section. `FAQPage` structured data. |
| **Proof** | Testimonials or reviews on the page. Review or rating structured data. Links to case studies or past work. |
| **Area** | The area appears on the page. A phone number is present. `LocalBusiness` structured data with an address or `areaServed`. |
| **Clarity** | `Organization` or `LocalBusiness` structured data with the business name. A meta description that says what the business does. `sameAs` links to profiles. `llms.txt` (small weight: it helps a little, it is not a trick). |

What the scan deliberately does **not** do in v1: crawl beyond the homepage, check backlinks, look up the Google Business Profile.

## 4. The live AI check

**Prompts.** Two questions, written the way a customer asks:

- "Who are the best [service] in [area]?"
- "Can you recommend a [service] near [area]?"

**Assistants.** ChatGPT, Perplexity and Gemini, each through its API with web search or grounding turned on, so the answer reflects what each one finds on the web today. Each provider is a small driver class behind one interface, so one can be added or dropped without touching the rest.

**Detecting a mention.** Match the business name (tolerant of case, "(Pty) Ltd", "&" versus "and") and the website domain in the answer text and in any cited sources. Every business the answer names is extracted so we can show "named instead".

**Cost control:**

- Runs as a queued job; the page polls for the result.
- Results cached per domain + service + area for 7 days. A repeat check within a week shows the cached answer with its date.
- A per-visitor limit (3 checks a day per IP) and a site-wide daily cap. When the cap is reached, the scan still runs and the AI section says it will be back tomorrow.
- **Prices are not in this plan on purpose.** Confirm each provider's current price per request before building, then set the daily cap from the monthly budget you choose.

## 5. How it is built

Following the potential check's pattern: config-driven, a controller, a Blade page, a small JS file, and the same Lead + sales email at the end.

| Piece | Responsibility |
|---|---|
| `config/ai-visibility-check.php` | Checks, weights, wording, prompts, limits |
| `AiVisibilityCheckController` | Page, start a check, poll a check, show a saved result, review submit |
| `App\Services\AiVisibility\SiteScanner` | Fetches safely and runs the checks in section 3 |
| `App\Services\AiVisibility\AnswerProbe` + `Drivers\{OpenAi, Perplexity, Gemini}` | Section 4 |
| `RunAiVisibilityCheck` job | Runs the probe off the request |
| `ai_visibility_checks` table | UUID id, inputs, scan result (JSON), AI result (JSON), scores, IP, timestamps |
| `resources/views/redesign/ai-visibility-check.blade.php` + `public/redesign/v2/aivis.js` | The page, progress and results. Styles reuse the potential check's |

**Leads.** A review request creates a `Lead` (source `website`, service "AI visibility") whose message is the written-up result: the inputs, what each assistant said, the six scores and the first three fixes. Sales gets the usual `ContactFormNotification` email with a link to the saved result.

**Queue.** The job needs a queue worker in production. Check whether the pod runs one today. If not, either add one or run the probe synchronously with a hard timeout as a fallback.

## 6. Security

Fetching a URL a stranger typed in is the riskiest part of the feature.

- **Server-side request forgery.** Only `http`/`https`, only ports 80 and 443. Resolve the host first and refuse private, loopback, link-local and reserved addresses (this blocks `localhost`, `10.x`, `169.254.169.254` and similar). Re-check every redirect, at most 3. Connect to the resolved IP so DNS cannot change between the check and the fetch.
- **Limits.** 5 second timeout, 2 MB response cap, HTML only.
- **Abuse.** Honeypot and minimum-time check (as the potential check does), `RecaptchaService` on start, rate limits on start and poll.
- **Output.** AI answers and scraped text are escaped when shown; nothing from a scanned site is rendered as HTML.
- **Keys.** Provider keys only in `.env`, never in the repo, which is public.

## 7. Privacy (POPIA)

- The privacy notice at `/privacy` gets a paragraph: what the checker stores (the four inputs, the results, the IP for rate limiting), that the business name, service and area are sent to the AI providers, and how long results are kept.
- Saved results are deleted after 90 days by a scheduled command, unless the visitor asked for a review (then they live on the Lead).
- Nothing personal is needed to run a check. Name and email are asked only in the optional review.

## 8. Where it is linked

- The AI visibility service page: a "Check your AI visibility free" button near the top and in the closing section.
- The potential check: a link on the visibility result.
- Blog posts about visibility, including section 2 of the 2027 clients post.
- **Not the main menu yet.** That makes two free tools. At three, add a Tools dropdown (agreed 28 December).

## 9. Phases

| Phase | Scope | Needs |
|---|---|---|
| **1. Website scan** | Page, form, scanner, six scores, fix list, saved result link, review → Lead, security, privacy text | No paid keys (PageSpeed key optional) |
| **2. Live AI answers** | Probe, three drivers, job, cache, limits, "What AI said" panel | API keys, chosen daily budget, queue worker |
| **3. Polish** | Preview card for shared results, the 90-day cleanup, links from the service page and posts, a launch blog post | |

Phase 1 is useful on its own and can ship first.

## 10. Testing

- Scanner unit tests against fixture HTML pages: a strong site, a bare site, one blocking AI crawlers.
- SSRF tests: `localhost`, private IPs, a redirect to a private IP, a non-standard port. All must be refused.
- Drivers tested with faked HTTP responses; mention detection tested with name variants.
- A full local run against `shifttechgs.com` and two or three real local business sites before launch.

## 11. Open questions

1. Which accounts and API keys to set up (OpenAI, Perplexity, Google AI Studio, Google Cloud for PageSpeed), and the monthly budget, which sets the daily cap.
2. **Queue worker: probably not running.** `QUEUE_CONNECTION=database`, but nothing in the repo (`deploy.sh`, Docker files) starts `queue:work`, and no existing code queues a job. Phase 2 needs one added to the pod (a supervisor entry or the hosting panel's worker setting), or the synchronous fallback in section 5.
3. The page name and URL: "AI visibility check" at `/ai-visibility-check`?
4. Should a review request also send the visitor a copy of their result by email?
