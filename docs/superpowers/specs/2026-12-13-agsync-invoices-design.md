# Invoices and payments

## Intent
Bill each project, record what the client paid, and see what is still owed. For referred projects the
owner collects from the client and then pays the company its share.

## Scope
Invoices, client payments, payouts to referral companies. Not now: PDF, quotations, contracts,
expenses, installments, editing an issued invoice.

## Approaches
1. **One amount per invoice with payments against it (chosen).** Small and matches how the owner works.
2. Invoices with line items. More paperwork than needed until there is a PDF.

## Rules
- A project can have several invoices. The default amount is the contract value not yet invoiced.
- An invoice takes the project's currency. Currencies are never added together.
- Payments: above zero, at most what remains, dated today (Cairo) or earlier, with a method (cash,
  bank transfer, Vodafone Cash, InstaPay, other).
- Status is derived: cancelled, paid, overdue, partly paid, unpaid.
- A live payment or payout can be corrected within the same limits; the audit log keeps the old values.
- Nothing is deleted. A payment or payout is voided with a reason; an invoice is cancelled with a
  reason, only once it has no live payment.
- Company share = contract value × project percentage. Payouts cannot exceed what is left of it.

## Access
- `invoices.view` and `invoices.manage` (Admin and Accountant by default).
- Company share and payouts also need `projects.financials` (my call, same rule as the percentage).
