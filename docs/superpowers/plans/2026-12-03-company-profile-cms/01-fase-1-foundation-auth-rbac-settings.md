# Fase 1: Foundation, Auth, RBAC, Admin Shell & Settings — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use `superpowers:subagent-driven-development` (recommended) or `superpowers:executing-plans` to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menyiapkan fondasi teknis (Pest, Larastan, Pint, strict lazy-loading), autentikasi admin dengan guard `is_active` & rate limiting, RBAC (`Super Admin`, `Admin`, `Editor`), layout Admin Blade ("Clean Editorial Admin"), manajemen Users/Roles, Website Settings bertipe kuat, serta Activity Log.

**Architecture:** Menggunakan `laravel/breeze` (Blade), `spatie/laravel-permission`, `spatie/laravel-settings`, dan `spatie/laravel-activitylog`. Semua route admin berada di `routes/admin.php` dengan prefix `/admin` dan middleware `['web', 'auth', 'active_user']`.

**Tech Stack:** Laravel 13, PHP 8.3+, Pest PHP, Larastan (Level 5), Tailwind CSS v4, Alpine.js v3, `mallardduck/blade-lucide-icons`.

**Spec:** [docs/PRD-Laravel-Company-Profile-CMS.md](../../../PRD-Laravel-Company-Profile-CMS.md) (Bagian 3, 4, 5, 6.1, 6.2, 6.12, 7.1, 7.2, 9.1) & [docs/design/cms-dashboard-uiux-spec.md](../../../design/cms-dashboard-uiux-spec.md) · **Master Plan:** [00-master-plan.md](./00-master-plan.md)

---

## Global Constraints
Ikuti seluruh Global Constraints pada [00-master-plan.md](./00-master-plan.md).

## Review Focus (Fase 1)
- User dengan `is_active = false` yang sudah punya session aktif wajib langsung logout dan diarahkan ke `/login` saat mengakses `/admin/*` (`AUTH-05`).
- Percobaan login gagal ke-6 dalam 1 menit mengembalikan `429 Too Many Requests` (`AUTH-07`).
- Admin tidak boleh mengedit/menghapus sesama `Admin` atau `Super Admin`, dan user tidak boleh menonaktifkan/menghapus dirinya sendiri (`USER-02`, `USER-03`).
- Menghapus/menonaktifkan/menurunkan role satu-satunya `Super Admin` aktif wajib ditolak (`USER-04`).

---

### Task 1.1: QA Tooling, Strict Eloquent Guard & Base Enums

**Files:**
- Modify: `composer.json`, `package.json`, `phpunit.xml`, `app/Providers/AppServiceProvider.php`
- Create: `phpstan.neon`, `tests/Pest.php`, `app/Enums/ContentStatus.php`, `app/Enums/SubmissionStatus.php`, `app/Enums/MenuTarget.php`
- Test: `tests/Unit/EnumsTest.php`

**Interfaces:**
- Produces:
  - `App\Enums\ContentStatus` (`Draft = 'draft'`, `Published = 'published'`)
  - `App\Enums\SubmissionStatus` (`New = 'new'`, `Read = 'read'`, `Replied = 'replied'`, `Spam = 'spam'`)
  - `App\Enums\MenuTarget` (`Self = '_self'`, `Blank = '_blank'`)
  - `AppServiceProvider::boot()` mengaktifkan `Model::preventLazyLoading(! app()->isProduction())` dan `Gate::before(...)` untuk `Super Admin`.

- [ ] **Step 1: Install QA packages & frontend base dependencies**
  Run:
  ```bash
  composer require --dev pestphp/pest pestphp/pest-plugin-laravel larastan/larastan barryvdh/laravel-debugbar
  composer require mallardduck/blade-lucide-icons
  npm install alpinejs @alpinejs/focus @alpinejs/collapse @tailwindcss/forms @tailwindcss/typography
  ```
  Expected: Instalasi sukses tanpa konflik dependensi Laravel 13.

- [ ] **Step 2: Configure Pest & Larastan Level 5**
  Initialize Pest (`tests/Pest.php` memakai `RefreshDatabase` untuk `Feature`) dan buat `phpstan.neon` dengan `level: 5`, `paths: [app]`.

- [ ] **Step 3: Write failing unit test for domain enums**
  Buat `tests/Unit/EnumsTest.php` yang memverifikasi seluruh backing values `ContentStatus`, `SubmissionStatus`, dan `MenuTarget`.

- [ ] **Step 4: Run test to verify failure**
  Run: `php artisan test tests/Unit/EnumsTest.php`
  Expected: FAIL (`Class "App\Enums\ContentStatus" not found`).

- [ ] **Step 5: Implement Enums & `AppServiceProvider::boot()` guards**
  Buat 3 backed string enums di `app/Enums/` dan tambahkan `Model::preventLazyLoading(! app()->isProduction())` di `AppServiceProvider::boot()`.

- [ ] **Step 6: Verify tests, Pint & PHPStan**
  Run: `php artisan test && vendor/bin/pint --test && vendor/bin/phpstan analyse`
  Expected: PASS 100%, 0 errors.

- [ ] **Step 7: Commit**
  `git commit -m "chore(foundation): setup pest, larastan, alpine, enums, and strict lazy loading"`

---

### Task 1.2: Users Migration Extension, Auth Scaffolding & `EnsureUserIsActive` Middleware

**Files:**
- Create: `database/migrations/XXXX_add_cms_columns_to_users_table.php`
- Create: `app/Http/Middleware/EnsureUserIsActive.php`
- Create: `routes/auth.php`, `routes/admin.php`
- Modify: `app/Models/User.php`, `bootstrap/app.php`, `app/Http/Requests/Auth/LoginRequest.php`
- Create: `resources/views/layouts/guest.blade.php`, `resources/views/auth/login.blade.php`, `resources/views/auth/forgot-password.blade.php`, `resources/views/auth/reset-password.blade.php`
- Test: `tests/Feature/Auth/AdminAuthenticationTest.php`

**Interfaces:**
- Consumes: `App\Models\User`
- Produces:
  - Kolom `users.is_active` (bool default `true`, indexed) & `users.last_login_at` (timestamp nullable)
  - Middleware alias `active_user` -> `App\Http\Middleware\EnsureUserIsActive`
  - Route group `/admin/*` di `routes/admin.php` terdaftar di `bootstrap/app.php`

- [ ] **Step 1: Install Breeze Blade & Activity Log package**
  Run:
  ```bash
  composer require spatie/laravel-activitylog
  php artisan vendor:publish --provider="Spatie\Activitylog\ActivitylogServiceProvider" --tag="activitylog-migrations"
  ```
  *(Pasang scaffolding auth Breeze atau controller auth tipis standar Laravel untuk `/login`, `/logout`, `/forgot-password`, `/reset-password` tanpa route `/register` publik).*

- [ ] **Step 2: Write failing feature tests in `tests/Feature/Auth/AdminAuthenticationTest.php`**
  Test cases:
  1. `test_active_user_can_login_and_updates_last_login_at_and_logs_activity()`
  2. `test_inactive_user_cannot_login_even_with_valid_password()`
  3. `test_deactivated_user_with_existing_session_is_logged_out_on_admin_request()` (Review Focus #1)
  4. `test_unauthenticated_visitor_is_redirected_to_login_from_admin()`
  5. `test_sixth_failed_login_attempt_within_one_minute_is_rate_limited()` (`AUTH-07`)
  6. `test_logout_invalidates_session()`

- [ ] **Step 3: Run test to verify failure**
  Run: `php artisan test tests/Feature/Auth/AdminAuthenticationTest.php`
  Expected: FAIL.

- [ ] **Step 4: Implement migration, `User` casts, `EnsureUserIsActive`, `LoginRequest`, auth views, and route registration**
  - Tambah `is_active` & `last_login_at` pada `users`.
  - Di `LoginRequest::authenticate()`: cek `is_active`, throttle 5/menit per `email|ip`, update `last_login_at`, catat `activity('auth')->causedBy($user)->log('login')`.
  - Di `EnsureUserIsActive`: jika `! $request->user()?->is_active`, panggil `Auth::logout()`, invalidate session, redirect ke `route('login')` dengan error.
  - Daftarkan alias `active_user` dan `routes/admin.php` (prefix `admin`, name `admin.`, middleware `['web', 'auth', 'active_user']`) di `bootstrap/app.php`.

- [ ] **Step 5: Run tests & static analysis**
  Run: `php artisan test tests/Feature/Auth/AdminAuthenticationTest.php && vendor/bin/phpstan analyse`
  Expected: PASS.

- [ ] **Step 6: Commit**
  `git commit -m "feat(auth): add admin auth, active_user middleware, rate limit, and login audit"`

---

### Task 1.3: RBAC (`spatie/laravel-permission`), `RolePermissionSeeder`, Users & Roles CRUD

**Files:**
- Create: `database/seeders/RolePermissionSeeder.php`
- Create: `app/Policies/UserPolicy.php`, `app/Services/Users/UserManagementService.php`
- Create: `app/Http/Controllers/Admin/UserController.php`, `app/Http/Controllers/Admin/RoleController.php`
- Create: `app/Http/Requests/Admin/StoreUserRequest.php`, `app/Http/Requests/Admin/UpdateUserRequest.php`, `app/Http/Requests/Admin/UpdateRolePermissionsRequest.php`
- Create: `resources/views/admin/users/index.blade.php`, `resources/views/admin/users/form.blade.php`, `resources/views/admin/roles/index.blade.php`
- Modify: `app/Models/User.php` (`HasRoles`), `app/Providers/AppServiceProvider.php` (`Gate::before`), `routes/admin.php`
- Test: `tests/Feature/Admin/UserAndRoleManagementTest.php`

**Interfaces:**
- Consumes: `EnsureUserIsActive`
- Produces:
  - 21 permission keys persis PRD 3.2: `dashboard.view`, `users.manage`, `roles.manage`, `pages.create`, `pages.update`, `pages.publish`, `pages.delete`, `posts.create`, `posts.update`, `posts.publish`, `posts.delete`, `categories.manage`, `media.upload`, `media.update`, `media.delete`, `menus.manage`, `seo.manage_content`, `seo.manage_technical`, `settings.manage`, `contacts.manage`, `activity_logs.view`.
  - 3 roles: `Super Admin`, `Admin`, `Editor`.
  - `UserManagementService::updateUser(User $actor, User $target, array $data): User` (menjaga minimal 1 Super Admin aktif & larangan self-deactivate).

- [ ] **Step 1: Install & publish `spatie/laravel-permission`**
  Run:
  ```bash
  composer require spatie/laravel-permission
  php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"
  ```

- [ ] **Step 2: Write failing feature tests in `tests/Feature/Admin/UserAndRoleManagementTest.php`**
  Test cases:
  1. `test_super_admin_can_create_update_and_assign_roles_to_users()`
  2. `test_admin_can_manage_editors_but_gets_403_for_admin_or_super_admin()` (`USER-02`)
  3. `test_user_cannot_deactivate_or_delete_self()` (`USER-03`)
  4. `test_cannot_deactivate_delete_or_demote_last_active_super_admin()` (`USER-04`)
  5. `test_editor_gets_403_on_users_and_roles_endpoints()`
  6. `test_super_admin_can_toggle_granular_permissions_on_editor_role()` (`USER-05`)

- [ ] **Step 3: Run test to verify failure**
  Run: `php artisan test tests/Feature/Admin/UserAndRoleManagementTest.php`
  Expected: FAIL.

- [ ] **Step 4: Implement `RolePermissionSeeder`, `UserPolicy`, `UserManagementService`, Controllers, Requests, and Views**
  - `Gate::before(fn (User $user) => $user->hasRole('Super Admin') ? true : null);` di `AppServiceProvider`.
  - `UserPolicy` menegakkan hierarki: `Admin` hanya boleh `create/update/delete` target yang ber-role `Editor`.
  - `UserManagementService` membungkus perubahan role/status dalam `DB::transaction()` dan melempar `ValidationException` bila melanggar invariant minimal 1 Super Admin aktif atau self-lockout.

- [ ] **Step 5: Run tests & static analysis**
  Run: `php artisan test tests/Feature/Admin/UserAndRoleManagementTest.php && vendor/bin/phpstan analyse`
  Expected: PASS.

- [ ] **Step 6: Commit**
  `git commit -m "feat(rbac): add spatie permissions, role seeder, user and role management"`

---

### Task 1.4: Admin Layout Shell ("Clean Editorial Admin") & Reusable Blade UI Components

**Files:**
- Create: `resources/css/admin.css`, `resources/js/admin/app.js`
- Create: `resources/views/layouts/admin.blade.php`
- Create: `resources/views/components/admin/sidebar.blade.php`, `resources/views/components/admin/topbar.blade.php`, `resources/views/components/admin/badge.blade.php`, `resources/views/components/admin/confirm-modal.blade.php`, `resources/views/components/admin/kpi-card.blade.php`
- Create: `app/Http/Controllers/Admin/DashboardController.php`, `resources/views/admin/dashboard.blade.php`
- Modify: `vite.config.js`, `routes/admin.php`
- Test: `tests/Feature/Admin/AdminShellTest.php`

**Interfaces:**
- Consumes: `spatie/laravel-permission` (`@can(...)` untuk visibilitas menu sidebar)
- Produces:
  - Layout `<x-layouts.admin :title="..." :breadcrumbs="...">` (Sidebar `240px`, Topbar `56px`, Canvas `#FAFAFA`, Surface `#FFFFFF`, Border `#E4E4E7`, Accent `#18181B` / `#4F46E5`, Font `Inter` + `JetBrains Mono`).
  - Route `GET /admin` (`admin.dashboard`).

- [ ] **Step 1: Write failing test in `tests/Feature/Admin/AdminShellTest.php`**
  Verifikasi:
  - Super Admin melihat 4 grup sidebar (`Overview`, `Content`, `Website`, `System`) di `/admin`.
  - Editor hanya melihat menu sesuai izinnya (tidak melihat link `Users`, `Roles`, `Settings`, `Activity Logs`).

- [ ] **Step 2: Run test to verify failure**
  Run: `php artisan test tests/Feature/Admin/AdminShellTest.php`
  Expected: FAIL.

- [ ] **Step 3: Implement `admin.css` tokens, Vite entrypoints, Admin Layout, Blade components, and Dashboard shell**
  - Daftarkan `resources/css/admin.css` dan `resources/js/admin/app.js` di `vite.config.js`.
  - Terapkan color tokens & typography scale dari [cms-dashboard-uiux-spec.md](../../../design/cms-dashboard-uiux-spec.md) §2.1–2.3.
  - Sediakan tombol Quick Actions di Dashboard sesuai `DASH-06` (guarded dengan `@can`).

- [ ] **Step 4: Build assets & run tests**
  Run: `npm run build && php artisan test tests/Feature/Admin/AdminShellTest.php`
  Expected: Build sukses & tests PASS.

- [ ] **Step 5: Commit**
  `git commit -m "feat(admin-ui): add clean editorial admin shell, tokens, and dashboard layout"`

---

### Task 1.5: Typed Website Settings (`spatie/laravel-settings`) & Activity Logs Viewer

**Files:**
- Create: `app/Settings/GeneralSettings.php`, `app/Settings/CompanySettings.php`, `app/Settings/SocialSettings.php`, `app/Settings/SeoDefaultSettings.php`
- Create: `database/settings/XXXX_create_initial_cms_settings.php`
- Create: `app/Http/Controllers/Admin/SettingsController.php`, `app/Http/Controllers/Admin/ActivityLogController.php`
- Create: `app/Http/Requests/Admin/UpdateSettingsRequest.php`
- Create: `resources/views/admin/settings/edit.blade.php`, `resources/views/admin/activity-logs/index.blade.php`
- Modify: `routes/admin.php`
- Test: `tests/Feature/Admin/SettingsAndActivityLogTest.php`

**Interfaces:**
- Produces:
  - `GeneralSettings` (`site_name`, `site_tagline`, `logo_media_id`, `logo_dark_media_id`, `favicon_media_id`, `default_locale`, `timezone`)
  - `CompanySettings` (`company_legal_name`, `company_email`, `company_phone`, `company_whatsapp`, `company_address`, `business_description`, `operating_hours`)
  - `SocialSettings` (`instagram_url`, `linkedin_url`, `facebook_url`, `youtube_url`, `x_url`, `tiktok_url`)
  - `SeoDefaultSettings` (`default_meta_title_suffix`, `default_meta_description`, `default_og_media_id`, `robots_txt_custom_rules`)
  - Routes: `GET/PUT /admin/settings/{group?}` (`settings.manage`), `GET /admin/activity-logs` (`activity_logs.view`).

- [ ] **Step 1: Install & publish `spatie/laravel-settings`**
  Run:
  ```bash
  composer require spatie/laravel-settings
  php artisan vendor:publish --provider="Spatie\LaravelSettings\LaravelSettingsServiceProvider" --tag="migrations"
  ```

- [ ] **Step 2: Write failing tests in `tests/Feature/Admin/SettingsAndActivityLogTest.php`**
  Test cases:
  1. `test_admin_can_update_general_company_social_and_seo_settings_and_logs_activity()`
  2. `test_social_settings_rejects_invalid_or_javascript_urls()`
  3. `test_editor_gets_403_on_settings_and_activity_logs()`
  4. `test_only_super_admin_can_view_activity_logs()`

- [ ] **Step 3: Run test to verify failure**
  Run: `php artisan test tests/Feature/Admin/SettingsAndActivityLogTest.php`
  Expected: FAIL.

- [ ] **Step 4: Implement 4 Settings classes, settings migration, controllers, validation, and Blade views**
  - Catat activity log setiap perubahan settings (`activity('settings')->causedBy($request->user())->withProperties(['group' => $group])->log('updated')`).

- [ ] **Step 5: Run full Phase 1 verification gate**
  Run: `php artisan test && vendor/bin/pint --test && vendor/bin/phpstan analyse`
  Expected: 100% PASS.

- [ ] **Step 6: Commit**
  `git commit -m "feat(settings): add spatie typed settings groups and activity log viewer"`
