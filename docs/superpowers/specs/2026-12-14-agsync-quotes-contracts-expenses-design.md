# Expenses, quotations and contracts

Approved by the owner on 2026-12-14. Finishes roadmap stage 5.

## Intent

Price work for a client before it starts, record that the client agreed, and see what each project
actually earns after its costs.

## Scope

Expenses, quotations with line items, contracts with a recorded acceptance, print pages for both.
Not now: installments, currency conversion, mPDF, the client accepting online (needs the portal, stage 7).

## Approaches

1. **Screens in the invoices style, quotations with line items (chosen).** The client reads a price item
   by item, and nothing new is installed.
2. One amount per quotation, like an invoice. Quicker, but the client sees no detail.
3. PDF files with mPDF. A new dependency; the browser's "save as PDF" already works for invoices.

## Rules

Money is DECIMAL and bcmath. Currencies are never added together. Nothing issued is deleted.

**Expenses**

- Amount above zero, currency, date (today in Cairo or earlier), category, description, optional project,
  optional receipt (private disk).
- An expense on a project takes the project's currency. A project with expenses keeps its currency.
- A live expense can be corrected (audit log keeps the old values) or voided with a reason.
- Project profit = contract value − company share − live expenses. It can be negative.

**Quotations** (`QUO-00001`)

- For a client. Title, currency, optional "valid until", notes, one or more items (description,
  quantity, unit price). Each line is rounded to the cent; the total is their sum.
- draft → sent → accepted or rejected. Draft and sent can be cancelled with a reason.
- Only a draft can be edited. A sent quotation past "valid until" shows as expired and cannot be accepted.
- An accepted quotation creates one project (name = title, value = total, same client and currency).

**Contracts** (`CON-00001`)

- For a client, optionally linked to one of their quotations or projects. Title and terms text.
- draft → sent → accepted. Draft and sent can be cancelled with a reason. Only a draft can be edited.
- Staff record the acceptance: who agreed, on what date, how. The record keeps the staff user and IP.
  This is not a legal electronic signature, and the screen says so.

## Access

- `expenses.*`, `quotations.*`, `contracts.*`, each `view` and `manage`. Admin and Accountant by default.
- Profit on the project page needs `expenses.view` and `projects.financials`, because it includes the
  company share.
- Creating a project from a quotation also needs `projects.create`.

## Left to the builder

File layout and component names, following the invoices screens. Print pages use one layout with a
language switch (the invoice templates are not repeated).
