# Fase 6: Security Hardening, Automated Backup, Full Seeder & Release QA — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use `superpowers:subagent-driven-development` (recommended) or `superpowers:executing-plans` to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menyelesaikan seluruh *Non-Functional Requirements* & *Definition of Done* MVP: HTTP Security Headers, halaman error custom (`403`, `404`, `419`, `429`, `500`), backup otomatis harian (`spatie/laravel-backup`), `DatabaseSeeder` lengkap agar project baru langsung jalan dalam satu perintah (`php artisan migrate --seed`), dokumentasi deployment/operasional, serta audit akhir (Pest 100%, Larastan, Pint, `composer audit`, `npm audit`).

**Architecture:** Middleware `SecurityHeaders` dipasang global pada web routes. `spatie/laravel-backup` dijadwalkan di `routes/console.php` (`backup:clean` & `backup:run`). `DatabaseSeeder` bersifat idempoten untuk initial bootstrap.

**Tech Stack:** `spatie/laravel-backup`, Pest PHP, Larastan, Laravel Pint, Composer Audit, NPM Audit.

**Spec:** [docs/PRD-Laravel-Company-Profile-CMS.md](../../../PRD-Laravel-Company-Profile-CMS.md) (Bagian 11, 12, 17) · **Master Plan:** [00-master-plan.md](./00-master-plan.md)

---

## Global Constraints
Ikuti seluruh Global Constraints pada [00-master-plan.md](./00-master-plan.md).

## Review Focus (Fase 6)
- Halaman error `403`, `404`, `419`, `429`, `500` tidak boleh membocorkan stack trace saat `APP_DEBUG=false` (`NFR 11.1`).
- `php artisan migrate:fresh --seed` harus berhasil bersih dan menghasilkan website publik + dashboard admin yang langsung bisa dikunjungi tanpa error atau broken image (`NFR 11.4`).
- `composer audit` dan `npm audit` bebas dari kerentanan tingkat High/Critical (`PRD 5.2`).

---

### Task 6.1: Security Headers Middleware & Custom Error Pages (`403`, `404`, `419`, `429`, `500`)

**Files:**
- Create: `app/Http/Middleware/SecurityHeaders.php`
- Create: `resources/views/errors/{403,404,419,429,500}.blade.php`
- Modify: `bootstrap/app.php`
- Test: `tests/Feature/Security/SecurityHeadersAndErrorsTest.php`

**Interfaces:**
- Produces:
  - Header pada seluruh response web: `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`.
  - 5 custom Blade error pages yang ramah pengguna.

- [ ] **Step 1: Write failing feature tests in `tests/Feature/Security/SecurityHeadersAndErrorsTest.php`**
  Verifikasi keberadaan 3 security headers pada route publik & admin, serta rendering custom view pada status `403` dan `404`.

- [ ] **Step 2: Run test to verify failure**
  Run: `php artisan test tests/Feature/Security/SecurityHeadersAndErrorsTest.php`
  Expected: FAIL.

- [ ] **Step 3: Implement `SecurityHeaders` middleware, register in `bootstrap/app.php`, and create 5 custom error views**

- [ ] **Step 4: Run tests & PHPStan**
  Run: `php artisan test tests/Feature/Security/SecurityHeadersAndErrorsTest.php && vendor/bin/phpstan analyse`
  Expected: PASS.

- [ ] **Step 5: Commit**
  `git commit -m "feat(security): add SecurityHeaders middleware and custom error pages"`

---

### Task 6.2: Automated Backup (`spatie/laravel-backup`) & Console Schedule

**Files:**
- Create: `config/backup.php`
- Modify: `routes/console.php`, `.env.example`
- Test: `tests/Feature/Console/ScheduleRegistrationTest.php`

**Interfaces:**
- Produces:
  - Konfigurasi `config/backup.php` (mencakup DB dump + `storage/app/public`, mengecualikan `vendor`/`node_modules`).
  - Jadwal harian di `routes/console.php`: `backup:clean` (01:00), `backup:run` (01:30), dan `SitemapGeneratorService` (02:00).

- [ ] **Step 1: Install & publish `spatie/laravel-backup`**
  Run:
  ```bash
  composer require spatie/laravel-backup
  php artisan vendor:publish --provider="Spatie\Backup\BackupServiceProvider"
  ```

- [ ] **Step 2: Write failing test in `tests/Feature/Console/ScheduleRegistrationTest.php`**
  Verifikasi `Schedule` memuat event `backup:clean`, `backup:run`, dan sitemap generator.

- [ ] **Step 3: Run test to verify failure**
  Run: `php artisan test tests/Feature/Console/ScheduleRegistrationTest.php`
  Expected: FAIL.

- [ ] **Step 4: Configure `config/backup.php` and register schedules in `routes/console.php`**

- [ ] **Step 5: Run tests & PHPStan**
  Run: `php artisan test tests/Feature/Console/ScheduleRegistrationTest.php && vendor/bin/phpstan analyse`
  Expected: PASS.

- [ ] **Step 6: Commit**
  `git commit -m "feat(backup): configure spatie/laravel-backup and daily console schedules"`

---

### Task 6.3: Complete `DatabaseSeeder` (`InitialContentSeeder`) for One-Command Bootstrap

**Files:**
- Create: `database/seeders/InitialContentSeeder.php`
- Modify: `database/seeders/DatabaseSeeder.php`
- Test: `tests/Feature/Seeders/DatabaseSeederTest.php`

**Interfaces:**
- Consumes: `RolePermissionSeeder`, `GeneralSettings`, `CompanySettings`, `Page`, `PageSection`, `Category`, `Post`, `Menu`, `MenuItem`
- Produces:
  - Satu perintah `php artisan migrate --seed` menghasilkan: 3 roles + 21 permissions, 1 akun Super Admin awal (kredensial dari env/default dev yang didokumentasikan), default settings, menu `header_primary` & `footer_primary`, halaman Homepage (`is_homepage = true`) dengan section contoh (`hero`, `about`, `services`, `statistics`, `faq`, `cta`, `contact`), serta 1 kategori & 2 artikel contoh.

- [ ] **Step 1: Write failing test in `tests/Feature/Seeders/DatabaseSeederTest.php`**
  Verifikasi setelah menjalankan `DatabaseSeeder`, request `GET /`, `GET /blog`, `GET /sitemap.xml`, `GET /robots.txt`, dan login Super Admin ke `GET /admin` semuanya mengembalikan `200 OK` tanpa lazy loading error.

- [ ] **Step 2: Run test to verify failure**
  Run: `php artisan test tests/Feature/Seeders/DatabaseSeederTest.php`
  Expected: FAIL.

- [ ] **Step 3: Implement `InitialContentSeeder` and wire into `DatabaseSeeder`**

- [ ] **Step 4: Run tests & PHPStan**
  Run: `php artisan test tests/Feature/Seeders/DatabaseSeederTest.php && vendor/bin/phpstan analyse`
  Expected: PASS.

- [ ] **Step 5: Commit**
  `git commit -m "feat(seeder): add InitialContentSeeder for one-command CMS bootstrap"`

---

### Task 6.4: Production Deployment Documentation & Final MVP DoD Gate

**Files:**
- Modify: `README.md` (panduan instalasi, `.env`, `storage:link`, queue worker, cron scheduler, backup, dan kredensial awal)
- Create: `docs/DEPLOYMENT.md` (checklist produksi: `APP_DEBUG=false`, `config:cache`, `route:cache`, `view:cache`, Redis cache/queue, Supervisor worker, Nginx/PHP-FPM security rule larangan eksekusi PHP di `storage/app/public`)

**Interfaces:**
- Consumes: Seluruh aplikasi Fase 1–6
- Produces: Rilis MVP terverifikasi 100% sesuai PRD Bagian 17 (Definition of Done).

- [ ] **Step 1: Write `README.md` and `docs/DEPLOYMENT.md`**

- [ ] **Step 2: Run full QA, static analysis, formatting, build, and security audit gate**
  Run:
  ```bash
  php artisan migrate:fresh --seed
  php artisan test
  vendor/bin/pint --test
  vendor/bin/phpstan analyse
  npm run build
  composer audit
  npm audit --audit-level=high
  ```
  Expected:
  - `php artisan test`: 100% green, 0 failures, 0 lazy-loading violations.
  - `vendor/bin/pint --test`: PASS.
  - `vendor/bin/phpstan analyse`: 0 errors (Level 5+).
  - `npm run build`: clean production bundle.
  - `composer audit` & `npm audit --audit-level=high`: 0 high/critical vulnerabilities.

- [ ] **Step 3: Commit**
  `git commit -m "docs(release): add setup and production deployment guide for MVP release"`
