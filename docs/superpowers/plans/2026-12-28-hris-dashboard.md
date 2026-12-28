# HRIS Dashboard & MD Context / Skills Pack Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Deliver a complete Laravel 13 HRIS employee data collection dashboard (Merah–Putih theme, Admin & Karyawan roles, 6-section My Profile with ≤ 2MB server image compression, User Management with PDF & multi-sheet Excel exports, and 7-tab Master Data Management) together with a synchronized `docs/*.md` Context Pack and `.agents/skills/` ecosystem.

**Architecture:** Laravel 13 monolith using `Route → Middleware → Controller → FormRequest → Policy → Action/Service → Eloquent Model`, Blade Components + Alpine.js + Tailwind CSS v4 (`@theme`), private local storage for employee photos and KTP scans served via policy-authorized routes, OpenSpout for `.xlsx` exports, and DomPDF for PDF biodata exports.

**Tech Stack:** PHP 8.3 (`gd`, `pdo_mysql`, `zip`), Laravel 13.49, MySQL (`hris_db`), Tailwind CSS v4, Alpine.js, Vite 8, PHPUnit 12.5, Laravel Pint 1.33, Laravel Boost, Intervention Image v3, OpenSpout v4, DomPDF.

**Spec:** `docs/superpowers/specs/2026-12-28-hris-dashboard-design.md`

## Global Constraints

- PHP 8.3+, Laravel 13.49, Tailwind CSS v4, Vite 8, MySQL (`hris_db` in `.env`, SQLite `:memory:` in `phpunit.xml`).
- `declare(strict_types=1);` in all new PHP files; formatted with `./vendor/bin/pint`.
- UI theme is Merah–Putih (`#C81E1E` primary crimson red, `#FFFFFF` pure white surfaces, `#F8FAFC` subtle slate app canvas).
- UI labels, navigation, and validation messages are in Bahasa Indonesia; code identifiers and table/column names are in English.
- No public `/register` route; accounts are created exclusively by Admins.
- All employee photos and KTP scans MUST be stored on private disk `local` (`storage/app/private/employees/{user_id}/`) and served only through policy-authorized controller endpoints (`owner` or `admin`).
- Uploaded photos and KTP scans accept up to 10MB raw input and MUST be compressed server-side to ≤ 2,097,152 bytes (2MB).
- Master Data covers 6 primary entities (`genders`, `religions`, `nationalities`, `ethnicities`, `marital-statuses`, `education-levels`) plus `countries` (240 WNA countries), seeded from Sheet `Master Karyawan`.
- `My Profile` has 6 sections shared between `/profile` and `/users/{user}/profile/edit`.
- Family member names MUST be normalized to UPPERCASE (`mb_strtoupper`) in addition to UI auto-uppercase.

## Review Focus

1. **IDOR on private employee documents & profile edits:** A `karyawan` attempting to view/download another user's Foto/KTP (`/employees/{other}/files/ktp`) or edit another user's profile must receive `403 Forbidden`, never a redirect or file leak.
2. **Last-admin & self-lockout protection:** An Admin trying to delete themselves, deactivate themselves, demote themselves to `karyawan`, or delete/deactivate the sole remaining active Admin must be blocked with a clear error message.
3. **Referential integrity on Master Data deletion & inactive historical values:** Deleting a master record used by any `employee_profiles` or `employee_family_members` row must be rejected gracefully (no 500 SQL error), while deactivating a master record must still render that value in existing employee forms so saving does not wipe historical data.
4. **Conditional field clearing & validation:** Switching Agama away from `Lainnya` must clear `religion_other`; switching Kewarganegaraan from `WNA` to `WNI` must clear `country_id`; setting `has_vision_impairment = false` or `has_severe_illness = false` must clear their detail texts.
5. **Large/oversized image upload & non-image disguised files:** Uploading a >2MB high-resolution JPEG/PNG must compress cleanly to ≤ 2MB and replace any previous file without orphan files, while uploading a fake `.jpg` (e.g. PHP/text payload) must be rejected by MIME validation.

---

### Task 1: Project Foundation, Git Init, Laravel Boost & Dependencies

**Files:**
- Modify: `composer.json`, `package.json`, `AGENTS.md` (via `boost:install`), `app/Providers/AppServiceProvider.php`, `.gitignore`
- Create: `resources/css/app.css` (Merah–Putih Tailwind v4 `@theme` tokens), `resources/js/app.js` (Alpine.js boot)

**Interfaces:**
- Produces: Installed `laravel/boost`, `intervention/image`, `openspout/openspout`, `barryvdh/laravel-dompdf` (or `dompdf/dompdf`), `alpinejs`; strict Eloquent mode in non-production; initialized Git repository.

- [ ] **Step 1: Initialize Git repository and create initial baseline commit**
  Run: `git init; git add .; git commit -m "chore: initialize Laravel 13 project skeleton"`
  Expected: Clean initial commit on `main`.
- [ ] **Step 2: Install Laravel Boost (per `AGENTS.md`) and application dependencies**
  Run: `composer require laravel/boost --dev; php artisan boost:install --no-interaction`
  Re-read updated `AGENTS.md`.
  Run: `composer require intervention/image openspout/openspout barryvdh/laravel-dompdf` (fallback to `dompdf/dompdf` if `barryvdh/laravel-dompdf` rejects Laravel 13).
  Run: `npm install; npm install alpinejs`
  Expected: All Composer & NPM packages install cleanly without conflicts.
- [ ] **Step 3: Configure strict Eloquent defaults in `app/Providers/AppServiceProvider.php` and Tailwind v4 Merah–Putih tokens in `resources/css/app.css` + Alpine.js in `resources/js/app.js`**
  Verify: `npm run build` exits 0 and `php artisan test` passes default tests.
- [ ] **Step 4: Commit setup**
  Run: `git add -A; git commit -m "chore: install Laravel Boost, core packages, Alpine.js, and Merah-Putih theme tokens"`

---

### Task 2: MD Context Documentation Pack (`docs/*.md`) & Agent Skills (`.agents/skills/`)

**Files:**
- Create: `docs/INDEX.md`, `docs/PRD.md`, `docs/FEATURES.md`, `docs/ARCHITECTURE.md`, `docs/DATABASE.md`, `docs/DESIGN_SYSTEM.md`, `docs/LARAVEL_BEST_PRACTICES.md`, `docs/TESTING.md`, `docs/CICD_GUIDE.md`
- Create: `.agents/skills/hris-domain/SKILL.md`, `.agents/skills/hris-merah-putih-ui/SKILL.md`, `.agents/skills/hris-file-compression/SKILL.md`, `.agents/skills/hris-rbac-testing/SKILL.md`
- Install open-source skills into `.agents/skills/`: `frontend-design` (`anthropics/skills`), `tailwind-design-system` (`wshobson/agents`)

**Interfaces:**
- Produces: Full navigable MD Context documentation pack and Antigravity-discoverable `.agents/skills/*/SKILL.md` files with valid YAML frontmatter (`name`, `description`).

- [ ] **Step 1: Create all 9 MD Context documents under `docs/` aligned 100% with the approved design spec**
  Ensure `docs/INDEX.md` links every document, `docs/DATABASE.md` includes Mermaid ERD and exact column definitions for all 14 tables, `docs/DESIGN_SYSTEM.md` documents Tailwind v4 `@theme` Merah–Putih tokens and Blade components, `docs/LARAVEL_BEST_PRACTICES.md` reflects Laravel 13 & Boost conventions, and `docs/TESTING.md` & `docs/CICD_GUIDE.md` specify exact commands and workflows.
- [ ] **Step 2: Install open-source skills (`frontend-design`, `tailwind-design-system`) and author 4 custom HRIS skills in `.agents/skills/`**
  Verify every `.agents/skills/*/SKILL.md` has valid YAML frontmatter (`name` lowercase-hyphenated, clear trigger `description`).
- [ ] **Step 3: Commit documentation and skills**
  Run: `git add docs/ .agents/; git commit -m "docs: add MD Context documentation pack and HRIS Agent Skills"`

---

### Task 3: Database Schema, Enums, Models, Factories & Master Data Seeders

**Files:**
- Create: `app/Enums/UserRole.php`, `app/Enums/FamilyGroup.php`, `app/Enums/FamilyRelation.php`, `app/Enums/FamilyMaritalStatus.php`, `app/Enums/EducationLevel.php`, `app/Enums/CertificateStatus.php`, `app/Enums/LanguageType.php`, `app/Enums/LanguageProficiency.php`
- Create migrations:
  - `database/migrations/2026_12_28_000001_add_role_and_status_to_users_table.php`
  - `database/migrations/2026_12_28_000002_create_master_data_tables.php` (all 7 master tables)
  - `database/migrations/2026_12_28_000003_create_employee_profiles_table.php`
  - `database/migrations/2026_12_28_000004_create_employee_detail_tables.php` (`employee_family_members`, `employee_educations`, `employee_courses`, `employee_languages`, `employee_work_histories`, `employee_organizations`)
- Create models: `app/Models/MasterGender.php`, `MasterReligion.php`, `MasterNationality.php`, `MasterCountry.php`, `MasterEthnicity.php`, `MasterMaritalStatus.php`, `MasterEducationLevel.php`, `EmployeeProfile.php`, `EmployeeFamilyMember.php`, `EmployeeEducation.php`, `EmployeeCourse.php`, `EmployeeLanguage.php`, `EmployeeWorkHistory.php`, `EmployeeOrganization.php`
- Modify: `app/Models/User.php`, `database/factories/UserFactory.php`, `database/seeders/DatabaseSeeder.php`
- Create seeders: `database/seeders/MasterDataSeeder.php`, `database/seeders/AdminUserSeeder.php`
- Test: `tests/Feature/DatabaseSchemaAndSeederTest.php`

**Interfaces:**
- Produces:
  - `User` with `role: UserRole`, `is_active: bool`, `isAdmin(): bool`, `isKaryawan(): bool`, relations `profile()`, `familyMembers()`, `educations()`, `courses()`, `languages()`, `workHistories()`, `organizations()`.
  - 7 Master models with `scopeActive($query)` and `scopeOrdered($query)`.
  - `MasterDataSeeder` idempotent (`updateOrCreate`) seeding exact Excel data: 2 genders, 7 religions (`Lainnya` has `requires_custom_text = true`), 2 nationalities (`WNA` has `requires_country = true`), 240 countries, 75 unique ethnicities, 4 marital statuses, 10 education levels.

- [ ] **Step 1: Write failing test `tests/Feature/DatabaseSchemaAndSeederTest.php`**
  Assert: `MasterDataSeeder` creates exact counts (2, 7, 2, 240, 75, 4, 10), `Lainnya` has `requires_custom_text === true`, `WNA` has `requires_country === true`, running seeder twice is idempotent, `User` relations persist and eager-load without lazy-load violation.
- [ ] **Step 2: Run test to verify it fails**
  Run: `php artisan test tests/Feature/DatabaseSchemaAndSeederTest.php`
  Expected: FAIL (missing classes/tables).
- [ ] **Step 3: Implement Enums, Migrations, Models, Factories, and Seeders**
- [ ] **Step 4: Run test to verify it passes**
  Run: `php artisan test tests/Feature/DatabaseSchemaAndSeederTest.php`
  Expected: PASS.
- [ ] **Step 5: Commit**
  Run: `git add -A; git commit -m "feat: add HRIS database schema, enums, models, and Excel master data seeders"`

---

### Task 4: Merah–Putih UI Design System, Authentication & RBAC

**Files:**
- Create: `resources/views/components/layouts/guest.blade.php`, `resources/views/components/layouts/app.blade.php`
- Create UI components: `resources/views/components/ui/card.blade.php`, `button.blade.php`, `badge.blade.php`, `alert.blade.php`, `input.blade.php`, `select.blade.php`, `textarea.blade.php`, `modal.blade.php`
- Create views: `resources/views/auth/login.blade.php`, `resources/views/auth/change-password-modal.blade.php`
- Create middleware: `app/Http/Middleware/EnsureUserIsActive.php`, `app/Http/Middleware/EnsureUserIsAdmin.php`
- Modify: `bootstrap/app.php` (register middleware aliases `active`, `admin`), `routes/web.php`
- Create controllers & requests: `app/Http/Controllers/Auth/AuthenticatedSessionController.php`, `app/Http/Controllers/Auth/PasswordController.php`, `app/Http/Requests/Auth/LoginRequest.php`, `app/Http/Requests/Auth/UpdatePasswordRequest.php`
- Create policies: `app/Policies/EmployeeProfilePolicy.php`, `app/Policies/UserPolicy.php`
- Test: `tests/Feature/Auth/AuthenticationTest.php`, `tests/Feature/Auth/PasswordUpdateTest.php`

**Interfaces:**
- Consumes: `User`, `UserRole`.
- Produces: Routes `login` (`GET/POST /login`), `logout` (`POST /logout`), `password.update` (`PUT /password`); middleware aliases `active` and `admin`; `EmployeeProfilePolicy` (`view`, `update`, `viewDocument`) and `UserPolicy`; Merah–Putih layout & UI Blade components.

- [ ] **Step 1: Write failing tests `tests/Feature/Auth/AuthenticationTest.php` and `PasswordUpdateTest.php`**
  Assert: login page renders Merah–Putih form; `/register` returns 404; admin logs in and redirects to `/users`; karyawan logs in and redirects to `/profile`; inactive user cannot log in; active user deactivated mid-session is logged out on next request; rate limiter blocks after 5 failed attempts; authenticated user can change password with valid `current_password` and fails with wrong `current_password`.
- [ ] **Step 2: Run tests to verify failure**
  Run: `php artisan test tests/Feature/Auth/`
  Expected: FAIL.
- [ ] **Step 3: Implement Middleware, Policies, Auth Controllers, Requests, Merah–Putih Layouts & Blade UI components, and routes**
- [ ] **Step 4: Run tests to verify pass**
  Run: `php artisan test tests/Feature/Auth/`
  Expected: PASS.
- [ ] **Step 5: Commit**
  Run: `git add -A; git commit -m "feat: add Merah-Putih UI design system, login auth, password update, and RBAC"`

---

### Task 5: Master Data Management Module (Admin Only)

**Files:**
- Create: `app/Support/MasterDataRegistry.php`
- Create: `app/Services/MasterDataService.php`
- Create: `app/Http/Controllers/Admin/MasterDataController.php`
- Create: `app/Http/Requests/Admin/StoreMasterDataRequest.php`, `app/Http/Requests/Admin/UpdateMasterDataRequest.php`
- Create views: `resources/views/admin/master-data/index.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/Admin/MasterDataManagementTest.php`

**Interfaces:**
- Consumes: All 7 `Master*` models, `admin` & `active` middleware, `EmployeeProfile`, `EmployeeFamilyMember`.
- Produces: Routes `admin.master-data.index`, `store`, `update`, `toggle-status`, `destroy` under `/master-data/{type}` for types `genders`, `religions`, `nationalities`, `countries`, `ethnicities`, `marital-statuses`, `education-levels`.

- [ ] **Step 1: Write failing test `tests/Feature/Admin/MasterDataManagementTest.php`**
  Assert: `karyawan` receives 403 on all `/master-data/*` routes; `admin` can list/search/paginate all 7 types; `admin` can create, update, toggle `is_active`, and delete unused item; duplicate `name` fails validation; deleting an item referenced by `employee_profiles` or `employee_family_members` is blocked with error flash (no 500) and record remains in DB; `requires_custom_text` / `requires_country` flag works on `religions` / `nationalities`.
- [ ] **Step 2: Run test to verify failure**
  Run: `php artisan test tests/Feature/Admin/MasterDataManagementTest.php`
  Expected: FAIL.
- [ ] **Step 3: Implement `MasterDataRegistry`, `MasterDataService`, Requests, Controller, Views, and Routes**
- [ ] **Step 4: Run test to verify pass**
  Run: `php artisan test tests/Feature/Admin/MasterDataManagementTest.php`
  Expected: PASS.
- [ ] **Step 5: Commit**
  Run: `git add -A; git commit -m "feat: add Admin Master Data Management for 7 HRIS lookup tables"`

---

### Task 6: My Profile (6 Sections + Image Compression ≤ 2MB + Private Storage + Completeness)

**Files:**
- Create services: `app/Services/ImageCompressionService.php`, `app/Services/ProfileCompletenessService.php`
- Create actions:
  - `app/Actions/Profile/UpdateIdentityAction.php`
  - `app/Actions/Profile/SyncFamilyMembersAction.php`
  - `app/Actions/Profile/SyncEducationSkillsAction.php`
  - `app/Actions/Profile/SyncWorkHistoriesAction.php`
  - `app/Actions/Profile/SyncOrganizationsAction.php`
  - `app/Actions/Profile/UpdateAdditionalInfoAction.php`
- Create form requests:
  - `app/Http/Requests/Profile/UpdateIdentityRequest.php`
  - `app/Http/Requests/Profile/SyncFamilyMembersRequest.php`
  - `app/Http/Requests/Profile/SyncEducationSkillsRequest.php`
  - `app/Http/Requests/Profile/SyncWorkHistoriesRequest.php`
  - `app/Http/Requests/Profile/SyncOrganizationsRequest.php`
  - `app/Http/Requests/Profile/UpdateAdditionalInfoRequest.php`
- Create controllers: `app/Http/Controllers/ProfileController.php`, `app/Http/Controllers/EmployeeDocumentController.php`
- Create views: `resources/views/profiles/edit.blade.php` + shared partials `resources/views/profiles/partials/_editor.blade.php`, `_tab-identity.blade.php`, `_tab-family.blade.php`, `_tab-education.blade.php`, `_tab-work-history.blade.php`, `_tab-organizations.blade.php`, `_tab-additional.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Unit/Services/ImageCompressionServiceTest.php`, `tests/Feature/Profile/MyProfileTest.php`, `tests/Feature/Profile/EmployeeDocumentSecurityTest.php`

**Interfaces:**
- Consumes: `EmployeeProfilePolicy`, all 7 Master models (showing `active` options + currently selected inactive option so historical values aren't lost), `Employee*` models.
- Produces:
  - `ImageCompressionService::compressAndStore(UploadedFile $file, int $userId, string $type, ?string $oldPath = null): string`
  - `ProfileCompletenessService::recalculate(User $user): EmployeeProfile`
  - 6 Profile Actions taking `(User $targetUser, array $validated, ?UploadedFile ...)` reusable by both `ProfileController` and Task 7 `AdminEmployeeProfileController`.
  - Shared Blade partial `profiles.partials._editor` accepting `$targetUser`, `$routes`, `$masters`, `$activeTab`.
  - Route `employees.files.show` (`GET /employees/{user}/files/{type}`).

- [ ] **Step 1: Write failing unit & feature tests**
  - `ImageCompressionServiceTest`: large high-res image (>2MB or large dimensions) compresses to ≤ 2,097,152 bytes on private disk `local`; replacing file deletes previous file.
  - `EmployeeDocumentSecurityTest`: owner can view own photo/KTP (200); admin can view any employee's photo/KTP (200); another karyawan receives 403 (IDOR check); guest redirects to login; disguised non-image file is rejected on upload.
  - `MyProfileTest`: karyawan saves each of the 6 sections independently; Agama=`Lainnya` requires `religion_other` and switching away clears it; Kewarganegaraan=`WNA` requires `country_id` and switching to `WNI` clears it; family member names auto-uppercase on server (`budi santoso` → `BUDI SANTOSO`); `has_vision_impairment=true` requires detail and `false` clears it; `has_severe_illness=true` requires detail and `false` clears it; completeness progresses 0% → 55% → 70% → 85% → 100% (`is_profile_complete = true`) without requiring work history or organizations; inactive historical master value remains selectable on form.
- [ ] **Step 2: Run tests to verify failure**
  Run: `php artisan test tests/Unit/Services/ImageCompressionServiceTest.php tests/Feature/Profile/`
  Expected: FAIL.
- [ ] **Step 3: Implement Services, Actions, Requests, Controllers, Shared Blade Partials, and Routes**
- [ ] **Step 4: Run tests to verify pass**
  Run: `php artisan test tests/Unit/Services/ImageCompressionServiceTest.php tests/Feature/Profile/`
  Expected: PASS.
- [ ] **Step 5: Commit**
  Run: `git add -A; git commit -m "feat: implement 6-section My Profile with 2MB compression, private storage, and completeness tracking"`

---

### Task 7: User Management (CRUD + Profile Detail/Edit + PDF & Multi-Sheet Excel Export)

**Files:**
- Create queries/services:
  - `app/Queries/UserFilterQuery.php` (shared by `/users` index & filtered bulk Excel export)
  - `app/Actions/Users/DeleteUserAction.php` (hard delete + purge `storage/app/private/employees/{user_id}/` + guards)
  - `app/Services/Exports/EmployeePdfExportService.php`
  - `app/Services/Exports/EmployeeExcelExportService.php`
- Create controllers & requests:
  - `app/Http/Controllers/Admin/UserController.php`
  - `app/Http/Controllers/Admin/AdminEmployeeProfileController.php`
  - `app/Http/Controllers/Admin/EmployeeExportController.php`
  - `app/Http/Requests/Admin/StoreUserRequest.php`, `app/Http/Requests/Admin/UpdateUserRequest.php`
- Create views:
  - `resources/views/admin/users/index.blade.php` (KPI cards, filters, user table, action buttons)
  - `resources/views/admin/users/create.blade.php`, `edit.blade.php`
  - `resources/views/admin/users/profile-show.blade.php` (read-only 6-section detail + photo & KTP preview modal + export buttons)
  - `resources/views/admin/users/profile-edit.blade.php` (reuses `profiles.partials._editor`)
  - `resources/views/exports/employee-profile-pdf.blade.php` (Merah–Putih formal 6-section PDF template)
- Modify: `routes/web.php`
- Test: `tests/Feature/Admin/UserManagementTest.php`, `tests/Feature/Admin/EmployeeExportTest.php`

**Interfaces:**
- Consumes: Task 6 Actions (`UpdateIdentityAction`, `SyncFamilyMembersAction`, etc.), `profiles.partials._editor`, `ProfileCompletenessService`, `UserPolicy`.
- Produces: Full Admin `/users` CRUD, `/users/{user}/profile`, `/users/{user}/profile/edit`, `/users/{user}/export/pdf`, `/users/{user}/export/excel`, `/users/export/excel`.

- [ ] **Step 1: Write failing tests `UserManagementTest.php` and `EmployeeExportTest.php`**
  - `UserManagementTest`: karyawan gets 403; admin sees KPI counts & filters (search name/email/KTP, role, status, completeness); admin creates/updates/toggles/deletes user; deleting user deletes private storage folder; admin CANNOT delete/deactivate/demote self or delete/deactivate sole active admin; admin views read-only 6-section profile and edits employee profile via shared actions.
  - `EmployeeExportTest`: karyawan gets 403; admin downloads single employee PDF (`200`, `application/pdf`, `%PDF` header); admin downloads single employee `.xlsx` (valid OpenSpout workbook with 7 sheets & expected employee data); admin downloads bulk `.xlsx` respecting active filters (e.g. `?role=karyawan` excludes admin rows).
- [ ] **Step 2: Run tests to verify failure**
  Run: `php artisan test tests/Feature/Admin/UserManagementTest.php tests/Feature/Admin/EmployeeExportTest.php`
  Expected: FAIL.
- [ ] **Step 3: Implement UserFilterQuery, DeleteUserAction, Export Services, Controllers, Requests, Views, and Routes**
- [ ] **Step 4: Run tests to verify pass**
  Run: `php artisan test tests/Feature/Admin/UserManagementTest.php tests/Feature/Admin/EmployeeExportTest.php`
  Expected: PASS.
- [ ] **Step 5: Commit**
  Run: `git add -A; git commit -m "feat: add Admin User Management, employee profile view/edit, and PDF/Excel exports"`

---

### Task 8: CI/CD Workflow, Pint Formatting, Live MySQL Verification & Final Review

**Files:**
- Create: `.github/workflows/ci.yml`
- Update: any docs in `docs/` if route/schema names adjusted during implementation (keep docs 100% in sync).

- [ ] **Step 1: Add `.github/workflows/ci.yml`** (PHP 8.3, Composer validate & install, `./vendor/bin/pint --test`, `php artisan test`, Node 22 + `npm ci && npm run build`).
- [ ] **Step 2: Run Laravel Pint & full verification suite**
  Run: `./vendor/bin/pint; php artisan test; npm run build`
  Expected: Pint clean (0 issues), 100% PHPUnit tests passing, Vite production build succeeds.
- [ ] **Step 3: Verify MySQL `hris_db` migration & seeding**
  Ensure MySQL `hris_db` database exists, run `php artisan migrate:fresh --seed`, and verify seeded admin/karyawan accounts & master data counts.
- [ ] **Step 4: Commit CI/CD & final polish**
  Run: `git add -A; git commit -m "chore: add GitHub Actions CI workflow and verify full test suite"`
- [ ] **Step 5: Dispatch fresh final code reviewer subagent** across the full branch against the spec + Review Focus, fix any Critical/Important findings with TDD, and run final full verification.
