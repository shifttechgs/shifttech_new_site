# Report and AI analysis

## Report (always)

Built by fixed rules, with no AI. `Metrics.php` does the sums and gives no figure when an input is missing, unknown or zero. `OfferEngine.php` picks the offer; a bigger budget never changes it. Labour cost appears only when staff enter an hourly figure.

## AI (optional, off by default)

`DISCOVERY_AI_PROVIDER=claude` and `ANTHROPIC_API_KEY` add a written analysis beside the report. It never changes the suggested offer.

- **Sent:** the answers, the original request and the calculated figures. Name, email, phone and company fields are left out, but clients can still name themselves in what they type.
- **Checked:** exact shape, offers from our list only, evidence that points at real answers. Figures not found in the input are flagged on the page.
- **Safe:** answers are passed as data. The result is only shown as text and can't trigger anything.
- **Failure:** the report stands without it, and the page says why.

The default model is `claude-opus-5-6`, which needs 30-day data retention at Anthropic. If it declines a request, Anthropic may answer with a fallback model.

Only tested against fake responses. No real request has been made.

To add a provider, implement `Ai\AnalysisProvider` and bind it in `AppServiceProvider`.
