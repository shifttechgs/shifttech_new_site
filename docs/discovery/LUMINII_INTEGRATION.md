# Luminii integration

Luminii is this application, so there is no API: `LuminiiCrm` updates the database through the existing models. Another CRM would implement `CrmGateway` (`sync`, `qualify`) and be bound in `AppServiceProvider`.

| When | What happens in the CRM |
|---|---|
| Contact form | The lead is saved as before, then invited if `DISCOVERY_AUTO_INVITE=true`. A failure here never affects the form. Someone with an open invitation doesn't get another. |
| Status changes | `leads.discovery_status` and the activity log |
| Completed | Also a CRM notification and an email to sales |
| Marked qualified | Lead moves to Qualified, only from New or Contacted |
| Start proposal | Makes a Prospect client if needed and opens a blank quote. The lead isn't marked as won. |
| Lead converted | Counted as won in the funnel |

A failed update is tried four times in all, then shown on the discovery page with **Try again**. The client's answers are already saved by then. Failed emails work the same way.
