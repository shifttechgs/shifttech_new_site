# Architecture

Laravel, Blade and plain JavaScript, in the same app and database as Luminii. No new packages.

## Data

- `discoveries`: one invitation with its answers, progress, decision and CRM sync state. `answers` is the working copy; `submission` is the questions and answers as worded, frozen on submit.
- `discovery_reports`: every version of the report is kept.
- `discovery_messages`: each email and its result. `dedupe_key` is unique, so the same email can't go twice.
- `discovery_events`: audit trail and funnel numbers. Never answers, names, contact details or links.
- `leads.discovery_status`: separate from the sales status.

Statuses: NotSent → Invited → Started → InProgress → Completed → UnderReview → Reviewed, or Expired / Revoked.

## The link

- 48 random characters, looked up by SHA-256 hash. An encrypted copy lets reminders and staff reuse the same link.
- Opening it stores the discovery in the session and redirects to `/discovery`. It changes nothing, so email scanners do no harm. "Started" is recorded when the client presses the button.
- A new link ends the old one, and any session opened with it, but keeps the answers.
- Every save carries the reference, so a second invitation in the same browser can't receive the wrong answers.

## Security

- Private pages: no-store, noindex, no-referrer, and a content security policy that blocks anything off-site. No analytics or cookie notice.
- CSRF, rate limits, server-side validation of every value, escaped output.
- Staff access: the `discovery` gate (roles in config, active users only). Every query is limited to the user's `business_id`. The `leads` table itself has no business column, so leads are shared as before.
- Submission locks the row and is safe to repeat.

Known limits: the token appears in the web server's own access log on first open. Changing `APP_KEY` makes the encrypted copies unreadable, so open invitations need a new link.

## Funnel

Shown on `/luminii/discovery` from `discovery_events`. "Call booked" is marked by staff, because following the booking link isn't proof of a booking. Revenue is the total of accepted quotes made after the discovery was completed.
