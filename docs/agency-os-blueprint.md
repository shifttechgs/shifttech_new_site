# ShiftTech CRM → Agency OS: blueprint

How to turn the Luminii CRM into the operating system of a software development house:
leads, proposals, projects, delivery, SOPs and KPIs in one place. Written 9 December 2026,
from a review of the current code and research into how leading agencies and agency platforms
(Productive, Kantata, Scoro, Accelo) run this work. Sources at the end.

---

## 1. Where the CRM is today

The CRM was built on a **field-service model** (think plumber or cleaner booking app), not a software house:

| Today | What it assumes | What a software house needs |
|---|---|---|
| **Jobs** (`Job`, `JobItem`, `ScheduledJob`) | One visit on one date (`job_date_time`), one person assigned, a location | **Projects** that run for weeks: phases, milestones, tasks, a team with roles, a budget |
| **Client Requests** | A customer asks for a service visit | Belongs in **Leads** (new work) or **Change requests** (more work on a live project) |
| **Job Calendar** | Visits booked into time slots | **Milestones and deadlines** over time, plus who is busy when |
| **Quotes** | A price list of services | **Proposals / SOWs**: pricing model, phases with payment milestones, assumptions, exclusions, acceptance criteria |
| **Team** | Name, role, phone | **Rates and capacity**: cost per hour, billable rate, hours per week, skills |
| Nothing | — | **Time tracking**, **change requests**, **SOPs/checklists**, **project health**, **agency KPIs**, **retainers with SLAs** |

What is already good and stays: unified **Leads** + **Pipeline** board, **Clients**, **Invoices**
(due in 3 working days), **Recurring invoices**, **Expenses**, **Services catalogue**, the new
dashboard and design system.

---

## 2. The lifecycle we are building for

```
Lead ─► Discovery call ─► (Paid discovery) ─► Proposal / SOW ─► Accepted
                                                                  │
         ┌────────────────────────────────────────────────────────┘
         ▼
     Project: Kick-off ─► Build (milestones, tasks, time) ─► UAT ─► Launch ─► Handover
         │                    │                                              │
         │              Change requests (priced, approved)                   ▼
         │                                                      Support retainer (SLA)
         └── Invoices: deposit ─► per milestone / monthly T&M ─► final ──► monthly retainer
```

Industry practice behind this shape:
- **Paid discovery first** when scope is unclear (2–4 weeks), then price the build on what discovery found.
- **Payments tied to delivered milestones**, not dates; a modest deposit (≈20%) then per-milestone.
- **Pick the pricing model per project**: fixed price (defined scope, needs acceptance criteria and exclusions),
  time & materials (uncertain scope, needs timesheets and burn reports), T&M with a monthly cap, or retainer.
- **Change requests in writing**: logged, estimated (hours, cost, timeline), approved by a named client
  person before work starts, kept in a change log.
- **Handover is itemised**: code and repos, docs, credentials handed over through a password manager,
  infrastructure access, warranty period. The support retainer starts on the handover sign-off date.

---

## 3. Modules

### 3.1 Leads and sales (extend what exists)
- Add **deal value**, **probability** (by stage), **expected close date**, **lost reason**, **owner**.
- Stages stay: New → Contacted → Qualified → Proposal Sent → Converted / Closed. Add a *Discovery* flag.
- Weighted pipeline value = Σ value × probability.
- "Converted" creates the client **and** opens a draft proposal.

### 3.2 Proposals (upgrade Quotes)
- **Pricing model**: Fixed price · Time & materials · T&M with cap · Retainer · Discovery.
- **Sections**: summary, scope, deliverables, **assumptions**, **exclusions**, **acceptance criteria**, timeline
  (week ranges), team, **payment schedule** (deposit + milestones in % or amount), validity (e.g. 14 days),
  rate card for changes, terms.
- **Versions** (v1, v2…) with what changed; client accepts online (the `accepted_token` flow exists).
- Accepting a proposal **creates the project**: phases, milestones, budget and payment schedule copied over.

### 3.3 Projects (replaces Jobs)
- **Fields**: code (PRJ-…), client, name, type (Build · Discovery · Retainer · Support · Internal),
  pricing model, budget (money and hours), start, target launch, status
  (Planned → Active → On hold → UAT → Launched → Closed), project lead, repo URL, staging URL, live URL.
- **Phases & milestones**: name, due date, amount to invoice, status, client sign-off (who, when).
- **Tasks**: kanban per project (Backlog → To do → In progress → Review → Done), assignee, estimate, due date,
  linked milestone. Same drag-and-drop as the pipeline board.
- **Team**: who is on it, role, billable rate.
- **Health (RAG)**, computed, not typed:
  - Budget: % of budget used vs % of work done (EAC = actual + remaining estimate).
  - Schedule: overdue milestones / tasks.
  - Money: milestones delivered but not invoiced, invoices overdue.
  - Green / Amber / Red with the reason shown ("Budget 82% used, 55% done").
- **Change requests** tab, **Risks** tab (short register), **Files & links**, **Activity**.
- **Invoicing from the project**: invoice a milestone, invoice T&M hours for a month, deposit.

### 3.4 Time tracking
- Time entry: person, project, task (optional), date, hours, billable yes/no, note. Timer + weekly timesheet.
- Team member gets **cost rate**, **billable rate**, **capacity (hours/week)**.
- Feeds: project budget burn, T&M invoices, utilisation, effective hourly rate, project margin.

### 3.5 Change requests
- CR-number, project, title, description, requested by, **impact** (hours, cost, days), price,
  status (Logged → Estimated → Sent → Approved / Rejected), approved by and when.
- Approved CRs add to the project budget and can be invoiced. Target: estimate within 3 working days.

### 3.6 SOPs and checklists
- **SOP library**: markdown pages (how we do discovery, code review, deployment, client comms, handover, offboarding).
- **Checklist templates** attached to stages, auto-added to each new project, e.g.:
  - *Kick-off*: contract and POPIA operator agreement signed, deposit paid, repo created, staging set up,
    kick-off call held, comms channel agreed.
  - *Before UAT*: QA pass, accessibility check, performance budget, backups, error monitoring on.
  - *Launch*: DNS, SSL, analytics, uptime monitor, rollback plan, client sign-off.
  - *Handover*: itemised handover list, credentials via password manager, docs, warranty starts, retainer offered.
- Project page shows checklist progress; a launch can't be marked done with open must-do items.

### 3.7 Retainers and support
- Support plans (e.g. Essential / Growth / Priority): hours per month, response-time SLA, what's included,
  overflow rate. Linked to **Recurring invoices** (exists).
- Hours used vs included per month; overflow billed.
- Later: support tickets with SLA timers, client portal.

### 3.8 KPIs (dashboard + reports)

| Area | KPI | Definition | Target to start with |
|---|---|---|---|
| Sales | Win rate | proposals accepted ÷ proposals decided | 50–70% |
| Sales | Weighted pipeline | Σ deal value × stage probability | ≥ 3× next quarter's revenue target |
| Sales | Lead response time | first contact − lead received | < 1 working day |
| Sales | Sales cycle | days from lead to accepted proposal | track |
| Delivery | Utilisation | billable hours ÷ available hours (per person) | 70–80% for makers; > 90% = burnout risk |
| Delivery | Effective hourly rate | project revenue ÷ hours logged | ≥ standard rate |
| Delivery | Project margin | (revenue − delivery cost) ÷ revenue | 35%+ (industry average ≈ 38%) |
| Delivery | Budget variance / EAC | forecast cost at completion vs budget | within 10% |
| Delivery | On-time milestones | milestones signed off by due date ÷ all | 85%+ |
| Delivery | Change-request revenue | approved CR value | track |
| Finance | Revenue, collected, owed, overdue | from invoices and payments | — |
| Finance | Days sales outstanding | owed ÷ revenue × days | < 30 |
| Finance | Recurring revenue share | retainer MRR ÷ monthly revenue | 25%+ |
| Clients | Retention / repeat work | clients with work in the last 12 months who bought again | track |

Benchmarks are directional (mostly vendor-published); tune them after 3 months of our own data.

### 3.9 Compliance (South Africa)
- **POPIA**: when we process a client's customers' personal data we are their *operator*; section 21 requires
  a written operator agreement. Add an "Operator agreement signed" item to the kick-off checklist and a
  template in the SOP library (have a SA privacy lawyer review it).
- **Never store client passwords in the CRM**: link to the password-manager vault instead.
- VAT: if/when registered, proposals and invoices become tax invoices (see `future-development-invoices.md`).

---

## 4. Mapping from the current code

| Current | Becomes | How |
|---|---|---|
| `Job` / `jobs` table | `Project` | New `projects` table + migration that copies jobs across (keep `job_id` as a legacy reference); `/luminii/jobs/*` redirects to `/luminii/projects/*` |
| `JobItem` | Project budget lines / milestones | migrated into the first milestone |
| `ScheduledJob`, Job Calendar | Milestones + timeline view | calendar shows milestones, launches, invoice due dates |
| `ClientRequest` | Leads (new work) or Change requests (existing project) | keep read-only until migrated, then retire |
| `Quote` | Proposal | add pricing model, sections, payment schedule, versions; keep `QUO-` numbers |
| `TeamMember` | + rates and capacity | add `cost_rate`, `bill_rate`, `capacity_hours`, `skills` |
| Filament admin (`/useluminii`) | retire later | nothing new is built there |

---

## 5. Build plan

| Phase | What ships | Done when |
|---|---|---|
| **1. Projects** | Jobs → Projects (model, migration, routes, redirects), project page with phases & milestones, team, links, status, task board, computed health | Every old job shows as a project; a project can be run day to day |
| **2. Time & budgets** | Time entries (timer + timesheet), team rates & capacity, budget burn, EAC, T&M invoicing from hours | A T&M project can be invoiced from logged hours |
| **3. Proposals & change requests** | Pricing models, SOW sections, payment schedule, versions, accept → project; change-request log with approval | A signed proposal creates the project with its milestones and payment plan |
| **4. SOPs & checklists** | SOP library, checklist templates per stage, gating on launch | New projects get kick-off/launch/handover checklists automatically |
| **5. KPIs** | Agency KPI dashboard (sales, delivery, finance), per-person utilisation, project margin report | The table in 3.8 is live |
| **6. Retainers & support** | Support plans with hours and SLAs, usage vs included, overflow billing; later tickets and a client portal | Retainer clients see hours used; overflow is invoiced |

Each phase is a separate pull request, built and tested like the CRM redesign (#14).

---

## Sources
- Productive.io: [platform](https://productive.io/), [IT project management](https://productive.io/industries/it-project-management-software/), [project management](https://productive.io/project-management/)
- KPIs and benchmarks: [The Slide Factory — utilisation](https://www.theslidefactory.com/post/agency-utilization-rate), [Pike — agency KPIs](https://usepike.com/blog/agency-kpis-metrics), [Pike — project profitability](https://usepike.com/blog/project-profitability-guide), [Operating — PS KPIs](https://www.operating.app/blog-posts/top-agency-metrics-to-follow), [AgencyKit benchmarks 2026](https://agencykit.tech/agency-benchmarks-2026/), [AgencyAnalytics — win rate](https://agencyanalytics.com/kpi-definitions/sales-win-rate), [Pipedrive — pipeline metrics](https://www.pipedrive.com/en/blog/sales-pipeline-metrics)
- Process, SOW, change requests, handover: [MITS — SOW checklist](https://mitstech.co/news/software-development-statement-of-work), [Rapid Developers — process & sign-offs](https://www.rapidevelopers.com/blog/custom-software-development-process), [Nymble — SOW for agencies](https://nymble.io/blog/statement-of-work-template-agencies), [Articsledge — discovery phase](https://www.articsledge.com/post/software-development-discovery-phase)
- Pricing models: [Diffwise — FP vs T&M vs capacity](https://www.diffwise.app/blog/fixed-price-vs-time-and-materials-software-contracts), [Let's Build My App — T&M with cap](https://letsbuildmyapp.com/blog/fixed-price-vs-time-and-materials), [Devtimate — proposals](https://devtimate.com/blog/how-to-write-a-software-development-proposal/)
- Project health: [Deltek — RAG status](https://www.deltek.com/resources/articles/rag-status/), [NetSuite — overall status criteria](https://docs.oracle.com/en/cloud/saas/netsuite/ns-online-help/subsect_165052296973.html)
- Retainers: [Rocket.net — agency MRR](https://rocket.net/blog/top-6-ways-for-agencies-to-build-mrr/), [Pressable — maintenance plans](https://pressable.com/blog/build-recurring-revenue-with-wordpress-maintenance-plans/)
- POPIA: [MJK — data processing agreements](https://mjkinc.co.za/software-technology-law/data-processing-agreements), [Fasken — operator contracts](https://www.fasken.com/en/knowledge/2023/09/beware-of-the-operator-contract-a-necessity-for-popia-compliance), [Michalsons — operators](https://www.michalsons.com/focus-areas/privacy-and-data-protection/does-someone-else-process-your-personal-information)
