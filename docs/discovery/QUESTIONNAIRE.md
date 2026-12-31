# Questionnaire

Everything is in `config/discovery-questions.php`; the comment at the top explains the format.

- **To change it:** once clients have answered a version, copy it to a new number and set `questionnaire` in `config/discovery.php`. Existing invitations keep their version.
- **Branching:** `if` rules, evaluated by `discovery.js` in the browser and `Questionnaire.php` on the server. The server has the last word. A new kind of rule must be added to both.
- **Changed answers:** answers to questions that no longer apply stay in the draft but are left out of the submission, the sums and the report.
- **Numbers:** exact, estimate or not sure. "Not sure" is never treated as zero.
- **Wording:** ask about things that happened, not opinions or what-ifs, and never name a service.

| Main challenge | Extra questions |
|---|---|
| Getting found, winning customers | Website, enquiries, tracking, reply time |
| Following up | Enquiries, tracking, reply time |
| Admin, operations, connecting systems | The task, its time, double typing |
| Demand, performance | Busiest period, what struggled first |
| New product | The problem, evidence of demand |
| Other, not sure | Their own words |

The 5 to 8 minutes is an estimate. Check it against "Usual time taken" on the dashboard once real clients have used it.
