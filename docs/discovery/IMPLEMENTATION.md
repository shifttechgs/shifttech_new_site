# Client discovery: overview

A lead fills in a 5 to 8 minute questionnaire before the first call. Staff get a report with the real problem, its size, the smallest offer that fits and what to ask on the call. A person always decides; nothing is quoted automatically.

| Part | Where |
|---|---|
| Client pages | `/discovery/{token}` then `/discovery`: `DiscoveryController`, `resources/views/discovery/`, `public/redesign/v2/discovery.{css,js}` |
| Staff pages | `/luminii/discovery`: `Crm\DiscoveryController`, `resources/views/crm/discovery/`, plus a card on the lead page |
| Logic | `app/Services/Discovery/` |
| Jobs and commands | `app/Jobs/*Discovery*`, `discovery:tick`, `discovery:prune` |
| Settings | `config/discovery.php`, `discovery-questions.php`, `discovery-offers.php` |
| Tests | `tests/Feature/Discovery*Test.php`, scenarios in `DiscoveryScenarios.php` |

## Try it locally

1. `php artisan migrate`
2. Set `MAIL_MAILER=array` so nothing is emailed. Don't use `log` with real clients: it writes their links to the log file.
3. Run `php artisan queue:work --queue=discovery` (or set `QUEUE_CONNECTION=sync`).
4. In the CRM open **Discovery → New invitation → Just make a link → Copy link**, and open it in a private window.

Tests: `php artisan test --filter=Discovery`

## Differences between the business documents

The 2027 Pricing Playbook and Offer Guide were used. To settle:

- The older versions of both documents still exist with different prices and timelines. Archive them.
- "Growth" is the name of both a website and a monthly plan.
- There are no US dollar prices, so dollar clients type an amount.
- "Search and AI visibility" has no once-off price.
- The site promises a reply in "one working day"; this questionnaire says "within 24 hours", as specified. Weekends differ.
- The contact form's budget ranges don't match the 2027 price points.
- The brief's greens differ from the site's. The site's own colours were used.
