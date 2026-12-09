# Future development: Invoices and Recurring Invoices

Planned improvements to the Luminii CRM invoice module (`/luminii/invoices`, `/luminii/recurring`).
Written 9 December 2026, from a review of the code as it stands. Nothing here is built yet.

## Where the module stands

Already in place:

- Invoices with PDFs (`/useluminii/pdf/invoice/{id}`) and emailed invoices (`InvoiceMail`)
- Recorded payments, including part payments
- A client invoice page (`ClientHubController`, by `view_token`) with PayPal checkout
- Recurring schedules, invoiced daily at 06:00 (`crm:recurring-invoices`), and
  **Generate invoice now** on each schedule (`RecurringInvoice::generateInvoice()`)
- Unpaid invoices marked Overdue daily at 07:00 (`crm:overdue-invoices`)
- Due dates of 3 working days after issue (`Invoice::DUE_WORKING_DAYS`, `Invoice::dueDateFrom()`)

Gaps found in the review:

- Overdue invoices are only re-labelled: no one is told, and the client gets no reminder.
- Online payment is PayPal only.
- Invoice numbers are random (`INV-CEB3D0`); the "Invoice Number Prefix" setting is not used.
- VAT is always 0 (`total_tax => 0`).
- A sent invoice can still be edited; there are no credit notes or voids.
- The daily recurring run always emails the client; there is no "draft first" option.
- Due dates skip weekends but not public holidays.

## Plan

### Phase 1: getting paid faster (do first)

1. **Payment reminders.** A daily command that emails the client the day before the due date, on
   the due date, and 3 and 7 days after it, each with the "View and pay" link. Stop when paid.
   Add a reminders on/off switch per client, and log each reminder on the invoice.
2. **Bank details and payment reference.** Show the banking details and "Use INV-0042 as your
   reference" on the PDF, the email and the client invoice page.
3. **Numbers in order.** Number invoices `{prefix}-{year}-{0001}` from the Invoice Number Prefix
   setting, with no gaps and no repeats (allocate inside a transaction). Existing numbers stay.

### Phase 2: easier payment

4. **Local payment gateway.** Add PayFast, Yoco or Ozow (card and instant EFT) to the client invoice
   page; mark the invoice Paid from the gateway's confirmation (webhook), and record the payment.
5. **Receipts.** When a payment is recorded, email the client a receipt with the amount received and
   the balance left.

### Phase 3: recurring invoices that run themselves

6. **Send or draft, per schedule.** A setting on each schedule: "email automatically" or "create as
   draft and notify sales@".
7. **History on each schedule.** List every invoice a schedule made (they carry
   `recurring_invoice_id`), with status, on the recurring invoice page.
8. **Heads-up the day before.** Email sales@ the day before a recurring invoice goes out, with links
   to pause or edit the schedule.
9. **Debit order.** Let a retainer client sign up for automatic monthly payment (PayFast or Peach).

### Phase 4: correct, professional invoices (when VAT-registered)

10. **VAT.** Use the default tax rate setting (15%): show VAT per invoice, title it "Tax Invoice",
    and show our VAT number and the client's.
11. **Credit notes and voids.** Lock an invoice once sent; correct it with a credit note (its own
    numbering) or void it, keeping a record of what the client was sent.
12. **Public holidays.** Skip South African public holidays when working out due dates.

### Phase 5: seeing where you stand

13. **Money dashboard.** Money owed, overdue amount, average days to pay, expected recurring income
    per month, and an aged list of who owes what (current, 1 to 30, 31 to 60, 60+ days).
14. **Client statements.** A one-page statement per client (invoices, payments, balance), emailed in
    a click.
15. **Accounting export.** CSV export first; later a sync with Xero or Sage.
