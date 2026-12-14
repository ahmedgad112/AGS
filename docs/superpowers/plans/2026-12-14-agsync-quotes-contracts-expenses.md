# Expenses, quotations and contracts — implementation plan

**Goal:** finish stage 5 as described in
`docs/superpowers/specs/2026-12-14-agsync-quotes-contracts-expenses-design.md`.

**Architecture:** same shape as invoices — models with `Auditable`, money changes in services inside
transactions, permission middleware in `routes/admin.php`, Inertia pages under `resources/js/pages/admin`.

**Execution:** native, in this session (the owner said to start), on branch `feat/finance-stage-5`.
No push: a push to `main` deploys.

## Constraints

DECIMAL + bcmath; never add currencies together; nothing issued is deleted; no new dependencies;
Arabic and English for every string; dates compared with `Invoice::today()` (Cairo).

## Review focus

- Editing or re-sending a quotation or contract that is no longer a draft → refused.
- Converting an accepted quotation twice → one project only.
- A quotation or project belonging to another client chosen on a contract → validation error.
- Expense on a project with a different currency typed in → the project's currency wins.
- A receipt of one expense requested through another expense's URL, or without the permission → refused.

## Tasks

1. **Permissions.** `Permission`: `ExpensesView/Manage`, `QuotationsView/Manage`, `ContractsView/Manage`
   (`x.view`, `x.manage`); Accountant defaults; labels in `resources/js/i18n/{ar,en}.json`.
2. **Expenses.** Migration `expenses`; `Expense` model + `ExpenseCategory` enum; `ExpenseRequest`;
   `ExpenseController` (index with per-currency totals and filters, store, update, void, receipt);
   page `admin/expenses/Index.vue`; project page profit; `ProjectRequest` currency lock.
   Test `tests/Feature/Admin/ExpenseTest.php`.
3. **Quotations.** Migrations `quotations`, `quotation_items`; models + `QuotationStatus`;
   `QuotationService::save/send/accept/reject/cancel/convert`; `QuotationController`; pages
   `admin/quotations/{Index,Form,Show,Print}.vue`. Test `tests/Feature/Admin/QuotationTest.php`.
4. **Contracts.** Migration `contracts`; model + `ContractStatus`; `ContractController`; pages
   `admin/contracts/{Index,Form,Show,Print}.vue`. Test `tests/Feature/Admin/ContractTest.php`.
5. **Verify.** `php artisan test --compact`, `vendor/bin/pint --dirty`, `vendor/bin/phpstan`,
   `npm run types:check`, `npm run lint:check`, `npm run build`; migrate on Laragon MySQL; look at the
   pages in the browser.

Each of tasks 2–4: write the feature test first, see it fail, implement, see it pass.
