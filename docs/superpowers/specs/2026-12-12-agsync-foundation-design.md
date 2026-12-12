# AGSync DEVELOPMENT — Platform roadmap and Stage 1 (Foundation) design

Approved by the owner on 2026-12-12 (roadmap, approach and packages).

## Intent

One production-ready platform for a software development company: a public website, an internal
management system and a client portal. Arabic (RTL) and English (LTR). Every feature works against
the database; no static mock pages.

## Approaches

| Approach                                             | Trade-off                                                                            |
| ---------------------------------------------------- | ------------------------------------------------------------------------------------ |
| One Laravel monolith with Inertia + Vue (**chosen**) | Matches the requested stack and the existing starter kit; screens are built by hand. |
| Filament admin panel plus a Vue website              | Faster CRUD screens, but breaks the Vue 3 + Inertia requirement.                     |

## Roadmap (each stage ships working and tested)

1. **Foundation** — MySQL, roles/permissions, Arabic/English + RTL, theme, layouts, settings, media, audit log.
2. Public website, CMS (draft/publish, preview, SEO), services, portfolio, technologies, testimonials, FAQs, contact and project-request forms (rate limit, spam protection, secure uploads).
3. Clients (CRM, auto code, portal invitation, export) and employees.
4. Projects (statuses, tabs, weighted progress with audited manual override), milestones, tasks (kanban, list, calendar, dependencies, time entries).
5. Quotations, contracts (acceptance with audit data, not a legal e-signature), invoices, payments and allocation, installments, expenses, currencies. Default EGP; never sum currencies without a configured rate; DECIMAL + bcmath, never floats; issued records are cancelled/adjusted, not edited. Arabic/English PDFs (mPDF).
6. Hosting and domains, renewals, reminders 30/15/7/1 days (configurable); encrypted sensitive values; no automatic purchases.
7. Client portal (strict per-client isolation), change requests (approved paid changes are audited adjustments), support tickets (internal notes never reach clients), leads and conversion without duplicate clients.
8. Notifications (database + mail, queued, idempotent, preferences), calendar, dashboard charts (Chart.js), reports with Excel (openspout) and PDF export.

Cross-cutting: Form Requests, Policies, Services, Enums, soft deletes where apt, transactions for
multi-record writes, pagination and eager loading, private storage for confidential files, no fake
testimonials or statistics.

## Stage 1 design

**Brand.** Logo `public/image/AGSlogo.png`, never edited. Its checkerboard background is baked in,
so the UI clips it to the circle with CSS. Palette: #09090B, #18181B, #FFFFFF, #F4F4F5, #71717A,
#E4E4E7. Fonts: Inter (English), Cairo (Arabic). Light and dark; reduced motion respected.

**Accounts.** Public registration off; accounts are created by authorised staff, who trigger a
password-setup link. Users have `is_active`; inactive users cannot sign in and are signed out on
their next request. Passkeys, 2FA, reset and email verification stay.

**Permissions.** spatie/laravel-permission. Permission names are `resource.ability`, declared in one
enum-backed catalogue. Default roles: Super Admin, Admin, Project Manager, Developer, Designer,
Accountant, Support Employee, Client. Super Admin passes every check. Admin screens manage custom
roles and users. Enforced on the server by middleware and policies; the Vue side only hides links.
Nobody can grant a permission they do not hold, edit the Super Admin role, or remove the last Super
Admin. Clients cannot reach `/admin`.

**Languages.** vue-i18n for the interface, Laravel `lang/{en,ar}` for server text. Locale saved on
the user and in a cookie; `<html lang dir>` set server-side. Bilingual content uses `*_en` / `*_ar`
values. Dates and numbers use `Intl` with the active locale.

**Settings, media, audit.** A `settings` key/value table behind a cached service (company name,
contacts, socials, default currency). A `MediaService` stores images on the public disk with random
names, type/size validation, WebP conversion and a thumbnail; the private disk is reserved for
confidential files. An `audit_logs` table records who changed what (secrets excluded), with a
read-only admin screen.

**UI kit.** Collapsible, permission-aware sidebar; toasts, confirm dialog, empty state, loading
skeletons, translated error pages.

**Testing.** Pest on in-memory SQLite; migrations are also verified on MySQL before the stage is
called done.

## Left to the builder

File layout, component names and test grouping, following the starter kit's conventions.
