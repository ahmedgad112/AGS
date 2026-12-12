# Referral partners: who brought the project, and their cut

## Intent
Some projects the owner lands alone, others come through a company that takes a percentage of the
price. Each project records which, and shows the company's cut and what is left.

## Goals
- A list of referral companies, each with a usual percentage.
- A project is either "mine" (no company) or belongs to one company with a percentage.
- Show the company's amount and the net amount, and filter projects by who brought them.

## Non-goals
Fixed-amount commissions, tracking payments to the company (belongs to the payments stage), totals
per company, and any company login.

## Approaches
1. **A list of companies (chosen).** Consistent names, a default percentage, reliable filtering.
   Costs one extra screen.
2. A free-text name and percentage on each project. Quicker, but spelling differences break filtering.

Reusing clients of type "company" was rejected: a client needs a unique email and carries portal and
CRM data, and a referrer is not a customer.

## Data
- `partners`: name (unique), phone (optional), `default_commission_percent decimal(5,2)` (0–100, optional),
  notes (optional), soft deletes. Archiving keeps old projects readable.
- `projects`: nullable `partner_id` (restrict on delete) and nullable `partner_commission_percent
  decimal(5,2)`. No partner means "mine", so existing projects need no data change.
- The percentage is stored per project, so changing a company's default leaves old projects alone.
- Amounts are not stored. Company amount = `contract_value` × percent / 100 (bcmath, 2 decimals);
  net = `contract_value` − company amount. No contract value, no amounts.

## Who sees and changes what
- Choosing the company: anyone who can create or edit the project. The company name is visible to
  anyone who can view the project.
- Percentage and amounts: `projects.financials` only, like internal cost. The percent is `$hidden`,
  so it is not serialised or audited.
- Without that permission, picking a company copies its default percentage on the server; clearing
  the company clears it. An existing project keeps its percentage if the company is unchanged.
- The company list itself needs `projects.financials`. No new permissions.
- Note: `contract_value` itself is currently visible to anyone who can view the project. Unchanged here.

## Screens
- "Referral companies" (شركات الإحالة) under the projects group in the sidebar: add, edit, archive.
- Project form: "Who brought it: me / a company"; company select; percentage (financial users).
- Project page: company name; percentage, company amount and net (financial users).
- Project list: a column (me / company name) and a filter.

## Tests
Default percentage copied; users without the permission neither see nor set it; archived company
rejected for a new choice (a project already on it can still be saved); amounts correct; filter works.
