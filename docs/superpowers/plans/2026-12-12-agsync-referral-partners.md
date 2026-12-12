# Referral partners implementation plan

**Spec:** docs/superpowers/specs/2026-12-12-agsync-referral-partners-design.md
**Execution:** inline, test first.

1. Tests: `tests/Feature/Admin/PartnerTest.php` (default copied, permission, archived partner, amounts, filter).
2. Data and logic: `partners` table + `projects.partner_id`, `partner_commission_percent`; `Partner` model;
   `Project::commissionAmount()/netAmount()`; `ProjectRequest::columns()`; `PartnerController` at `admin/partners`
   behind `projects.financials`; `ProjectController` list column, filter, form options, show details.
3. Screens: `admin/partners/Index.vue`, project Form/Index/Show, sidebar, ar/en strings.
4. Checks: Pest, Pint, PHPStan, types, lint, build, try it in the browser.

No push: a push deploys.
