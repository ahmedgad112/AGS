# AGSync Stage 1 (Foundation) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: superpowers:executing-plans, task by task, test first.

**Goal:** A secured, bilingual, branded admin foundation with roles, settings, media and audit log.

**Architecture:** Existing Laravel 13 + Inertia 3 + Vue 3 starter. Thin controllers, Form Requests,
Services, `permission:` middleware on `/admin` routes. vue-i18n on the client, `lang/{en,ar}` on the server.

**Spec:** `docs/superpowers/specs/2026-12-12-agsync-foundation-design.md`

## Global Constraints

- Every visible string goes through translations, in both `en` and `ar`.
- Permissions are enforced server-side; names are `resource.ability`.
- Default roles: Super Admin, Admin, Project Manager, Developer, Designer, Accountant, Support Employee, Client.
- Logo file is never modified. Colours: #09090B #18181B #FFFFFF #F4F4F5 #71717A #E4E4E7. Fonts: Inter, Cairo.
- Follow `.cursor/skills` rules; run `vendor/bin/pint --dirty --format agent` before each commit.

## Review Focus

1. A role manager grants permissions they do not hold (escalation) → refused (Task 3).
2. The last Super Admin is deactivated or demoted → refused (Task 3).
3. A user is deactivated while signed in → next request signs them out (Task 2).
4. A tampered locale value → falls back to `en`, no error (Task 4).
5. A non-image or oversized file named `.png` uploaded as logo → validation error (Task 5).

---

### Task 1: Permission catalogue and roles

Files: `app/Enums/{RoleName,Permission}.php`, spatie config/migration, `database/seeders/{RolePermissionSeeder,DatabaseSeeder}.php`,
`app/Console/Commands/CreateSuperAdmin.php` (`agsync:create-admin`, prompts for the password; no seeded password in production).
Produces: `Permission::values(): array<string>`, `RoleName::SuperAdmin|Client`, `User::isStaff(): bool`.
Tests: seeder creates the eight roles and is idempotent; Super Admin passes an arbitrary ability; Client has no `admin.access`.

### Task 2: Accounts

Files: users migration (`is_active`, `locale`, `theme`), `config/fortify.php` (registration off),
`app/Http/Middleware/EnsureAccountIsActive.php`, `FortifyServiceProvider` (`authenticateUsing` + passkey login check).
Tests: `/register` is 404; inactive user cannot log in; deactivated session is logged out.

### Task 3: User and role management (backend)

Files: `routes/admin.php`, `app/Http/Controllers/Admin/{DashboardController,UserController,RoleController}.php`,
`app/Http/Requests/Admin/{User,Role}Request.php`, `app/Services/{UserService,RoleService}.php`.
Routes `admin.dashboard|users.*|roles.*`. New users get a password-reset notification.
Tests: each route 403 without its permission; Client 403 on `/admin`; create/update user; custom role CRUD; Review Focus 1 and 2.

### Task 4: Localisation

Files: `app/Http/Middleware/SetLocale.php`, `PreferenceController` (`PATCH /preferences`: `locale`, `theme`),
`lang/{en,ar}/*.php`, `resources/js/i18n/{index.ts,en.json,ar.json}`, shared props `locale`, `direction`, `permissions`, `flash`.
Tests: preference saved on user and cookie; Arabic response renders `dir="rtl"`; Review Focus 4; `en.json` and `ar.json` have identical keys.

### Task 5: Settings, media, audit log

Files: `settings`, `media`, `audit_logs` migrations and models; `app/Services/{SettingsService,MediaService}.php`;
`app/Models/Concerns/Auditable.php`; `Admin/{SettingController,AuditLogController}.php`.
Produces: `SettingsService::get(string $key, mixed $default = null): mixed`, `set(array $values): void`;
`MediaService::storeImage(UploadedFile $file, string $directory): Media`, `delete(Media $media): void`.
Tests: settings update and permission; logo upload stores WebP + thumbnail; Review Focus 5; audit rows never contain password or 2FA secrets.

### Task 6: Interface

Files: brand tokens in `resources/css/app.css`, fonts in `vite.config.ts`, `AppLogo*`, `AppSidebar.vue`,
`components/{LanguageSwitcher,ConfirmDialog,EmptyState,DataPagination}.vue`, `pages/admin/**`, `pages/Error.vue`,
translated auth/settings/welcome pages (Register page removed).
Verify: `npm run types:check`, `npm run check`, `npm run build`, then click through in the browser in both languages and themes.

### Task 7: Final verification

`php artisan test`, `vendor/bin/phpstan analyse`, and `php artisan migrate --seed` on MySQL (needs `DB_PASSWORD` in `.env`).
