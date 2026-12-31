# Deployment

1. `php artisan migrate --force`. It adds four tables and one nullable column on `leads`.
2. Set the variables below, then `php artisan config:cache` and reload the web server.
3. **Cron must run the scheduler.** Without it no discovery email is sent and no report is made:
   `* * * * * cd /app && php artisan schedule:run >> /dev/null 2>&1`
   `deploy.sh` doesn't set this up, so check it on the server with `php artisan schedule:list`.
4. Send yourself an invitation from the CRM and complete it.
5. Then set `DISCOVERY_AUTO_INVITE=true`.

| Variable | Default | Use |
|---|---|---|
| `DISCOVERY_AUTO_INVITE` | false | Invite after each contact form |
| `DISCOVERY_BOOKING_URL` | empty | Booking page; empty shows WhatsApp, phone and email |
| `DISCOVERY_EXPIRES_DAYS` | 14 | Life of a link |
| `DISCOVERY_REMINDER_HOURS`, `DISCOVERY_FINAL_REMINDER_HOURS` | 48, 120 | Reminders |
| `DISCOVERY_KEEP_UNFINISHED_DAYS` | 90 | Deleted this long after expiry |
| `DISCOVERY_KEEP_COMPLETED_DAYS` | empty | Empty keeps them |
| `DISCOVERY_AI_PROVIDER`, `DISCOVERY_AI_MODEL`, `ANTHROPIC_API_KEY` | none | See AI_ANALYSIS.md |

`APP_URL` must be the public https address: links in emails are built from it.

To switch off: set `DISCOVERY_AUTO_INVITE=false` and revoke open invitations. Rolling back the migration deletes all answers.

## POPIA: decisions for the business

- How long to keep completed answers. Until set, they are kept.
- Whether the reminder emails need an opt-out line.
- Before turning AI on: a processing agreement, the transfer outside South Africa, and naming the provider in the privacy notice.
- How long the web server's access logs are kept, as they contain links.
- Who handles requests to see or delete answers. Deleting has no button yet.
