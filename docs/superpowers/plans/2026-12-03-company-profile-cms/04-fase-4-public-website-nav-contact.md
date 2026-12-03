# Fase 4: Public Website, Navigation Menus, Contact Inbox & Live Dashboard — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use `superpowers:subagent-driven-development` (recommended) or `superpowers:executing-plans` to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Membangun manajemen Menu Navigasi berjenjang dengan caching otomatis, website publik responsif dengan 11 Blade component section bebas N+1 query (`SectionHydratorService`), routing publik Pages + Blog + Draft Preview, Formulir Kontak anti-spam (`spatie/laravel-honeypot` + rate limit) + Admin Inbox, serta melengkapi metrik live pada Dashboard Admin.

**Architecture:** `MenuCacheService` memuat pohon menu via `staudenmeir/laravel-adjacency-list` dalam 1 CTE query dan men-cache hasilnya dengan invalidasi otomatis saat menu atau slug halaman berubah. `SectionHydratorService` mengumpulkan seluruh `media_asset_id` pada semua active sections sebuah halaman lalu melakukan 1 query `MediaAsset::with('media')->whereIn(...)` sebelum Blade dirender.

**Tech Stack:** `staudenmeir/laravel-adjacency-list`, `spatie/eloquent-sortable`, `spatie/laravel-honeypot`, `sortablejs`, Blade Components, Tailwind CSS v4, Alpine.js v3.

**Spec:** [docs/PRD-Laravel-Company-Profile-CMS.md](../../../PRD-Laravel-Company-Profile-CMS.md) (Bagian 6.3, 6.10, 6.13, 8.1–8.3, 10.1, 12.2, 12.4, 12.7) · **Master Plan:** [00-master-plan.md](./00-master-plan.md)

---

## Global Constraints
Ikuti seluruh Global Constraints pada [00-master-plan.md](./00-master-plan.md).

## Review Focus (Fase 4)
- URL item menu dengan skema `javascript:` atau `data:` wajib ditolak; hanya `/path`, `http://`, `https://`, `mailto:`, `tel:` yang diizinkan (`NAV-05`).
- Perubahan slug halaman yang ditautkan via `menu_items.page_id` wajib otomatis tercermin di menu publik karena cache terinvalidasi (`NAV-06`).
- Section dengan tipe tak dikenal di DB tidak boleh memicu `500` — harus mencatat `Log::warning()` dan dilewati (`PRD 8.3`).
- Seluruh route publik wajib berjalan dengan `0` N+1 query (`preventLazyLoading` aktif); section pertama (`index === 0`) memakai `loading="eager" fetchpriority="high"`, sisanya `loading="lazy" decoding="async"`.
- Contact submission dengan honeypot terisi atau > 3 kali per 10 menit per IP wajib ditolak, dan data submission tidak boleh terekspos ke endpoint publik mana pun (`CONT-02`, `CONT-06`).

---

### Task 4.1: Navigation Menus (`menus` & `menu_items`), `MenuCacheService` & Admin Menu Builder

**Files:**
- Create: `database/migrations/XXXX_create_menus_table.php`, `database/migrations/XXXX_create_menu_items_table.php`
- Create: `app/Models/Menu.php`, `app/Models/MenuItem.php`
- Create: `app/Policies/MenuPolicy.php`, `app/Services/Navigation/MenuCacheService.php`
- Create: `app/Http/Controllers/Admin/MenuController.php`, `app/Http/Requests/Admin/UpdateMenuItemsRequest.php`
- Create: `resources/views/admin/menus/index.blade.php`, `resources/views/admin/menus/edit.blade.php`, `resources/js/admin/menu-builder.js`
- Modify: `app/Services/Pages/PageEditorService.php` (invalidasi menu cache saat slug/homepage berubah), `routes/admin.php`
- Test: `tests/Feature/Admin/NavigationMenuTest.php`

**Interfaces:**
- Consumes: `Page`, `MenuTarget`, `staudenmeir/laravel-adjacency-list`, `spatie/eloquent-sortable`
- Produces:
  - `MenuCacheService::getTree(string $location): Collection` (`Cache::rememberForever("cms.menu.{$location}", ...)`, eager-loads `page:id,slug,is_homepage,status`)
  - `MenuCacheService::flush(?string $location = null): void`
  - `MenuItem::resolvedUrl(): string` (jika `page_id` ada -> `/` bila homepage atau `/{page->slug}`, else `url`).

- [ ] **Step 1: Write failing feature tests in `tests/Feature/Admin/NavigationMenuTest.php`**
  Test cases:
  1. `test_admin_can_manage_nested_menu_items_up_to_3_levels_and_reorder_them()` (`NAV-01..04`)
  2. `test_rejects_unsafe_url_schemes_like_javascript_or_data()` (`NAV-05`)
  3. `test_updating_linked_page_slug_invalidates_menu_cache_and_updates_resolved_url()` (`NAV-06`)
  4. `test_editor_gets_403_on_menu_management()`

- [ ] **Step 2: Run test to verify failure**
  Run: `php artisan test tests/Feature/Admin/NavigationMenuTest.php`
  Expected: FAIL.

- [ ] **Step 3: Implement migrations, models, `MenuCacheService`, controller, request validation, and Admin Menu Builder UI**

- [ ] **Step 4: Run tests & PHPStan**
  Run: `php artisan test tests/Feature/Admin/NavigationMenuTest.php && vendor/bin/phpstan analyse`
  Expected: PASS.

- [ ] **Step 5: Commit**
  `git commit -m "feat(navigation): add hierarchical menus, MenuCacheService, and admin menu builder"`

---

### Task 4.2: `SectionHydratorService`, Public Layout Shell & 11 Public Blade Section Components

**Files:**
- Create: `app/Services/Pages/SectionHydratorService.php`
- Create: `resources/css/public.css`, `resources/js/public/app.js`
- Create: `resources/views/layouts/public.blade.php`
- Create: `resources/views/components/public/header.blade.php`, `resources/views/components/public/footer.blade.php`, `resources/views/components/public/breadcrumbs.blade.php`
- Create: `resources/views/components/sections/{hero,about,services,features,statistics,testimonials,clients-partners,gallery,faq,cta,contact}.blade.php` (11 public section components)
- Modify: `vite.config.js`
- Test: `tests/Unit/SectionHydratorServiceTest.php`

**Interfaces:**
- Consumes: `PageSectionRegistry`, `MediaAsset`, `MenuCacheService`, `GeneralSettings`, `CompanySettings`, `SocialSettings`
- Produces:
  - `SectionHydratorService::hydrate(Collection $sections): Collection` -> mengembalikan koleksi media `Collection<int, MediaAsset>` berindeks `id` hasil 1 batch query `MediaAsset::with('media')->whereIn('id', $ids)->get()->keyBy('id')`.
  - 11 Blade components dengan props `(:content, :mediaMap, :isFirst)` yang menerapkan graceful fallback untuk field opsional, `width`/`height` pada `<img>` (CLS < 0.1), serta `loading="eager" fetchpriority="high"` saat `$isFirst === true`.

- [ ] **Step 1: Write failing unit test in `tests/Unit/SectionHydratorServiceTest.php`**
  Verifikasi:
  - Halaman dengan 5 section yang mereferensikan 8 media ID berbeda hanya mengeksekusi batch query konstan (tidak bertambah seiring jumlah section).
  - Section tanpa media mengembalikan koleksi kosong tanpa query `WHERE IN ()`.

- [ ] **Step 2: Run test to verify failure**
  Run: `php artisan test tests/Unit/SectionHydratorServiceTest.php`
  Expected: FAIL.

- [ ] **Step 3: Implement `SectionHydratorService`, Public Layout (`public.css` + `public.js`), Header/Footer, and all 11 Section Components**

- [ ] **Step 4: Build assets & run tests**
  Run: `npm run build && php artisan test tests/Unit/SectionHydratorServiceTest.php && vendor/bin/phpstan analyse`
  Expected: PASS.

- [ ] **Step 5: Commit**
  `git commit -m "feat(public-ui): add SectionHydratorService, public layout, and 11 responsive section components"`

---

### Task 4.3: Public Pages, Templates, Draft Preview & Public Blog/Category Routes

**Files:**
- Create: `app/Http/Controllers/Public/PageController.php`, `app/Http/Controllers/Public/BlogController.php`
- Create: `resources/views/public/pages/{default,home,about,services,contact}.blade.php`
- Create: `resources/views/public/blog/index.blade.php`, `resources/views/public/blog/show.blade.php`, `resources/views/public/blog/category.blade.php`
- Modify: `routes/web.php` (urutan prioritas exact PRD 10.1: `/` -> `/contact/submit` -> `/preview/pages/{page}` -> `/blog` -> `/blog/category/{category:slug}` -> `/blog/{post:slug}` -> `/{slug}` catch-all terakhir)
- Test: `tests/Feature/Public/PublicWebsiteRenderingTest.php`

**Interfaces:**
- Consumes: `Page`, `Post`, `Category`, `PageSectionRegistry`, `SectionHydratorService`
- Produces:
  - Named routes: `public.home`, `public.pages.preview`, `public.blog.index`, `public.blog.category`, `public.blog.show`, `public.pages.show`.

- [ ] **Step 1: Write failing feature tests in `tests/Feature/Public/PublicWebsiteRenderingTest.php`**
  Test cases:
  1. `test_homepage_renders_active_sections_in_sort_order_without_n_plus_1_queries()`
  2. `test_unknown_section_type_is_skipped_gracefully_and_logged_without_500()` (`PRD 8.3`)
  3. `test_draft_page_returns_404_publicly_but_renders_via_valid_signed_preview_url()` (`PAGE-09`)
  4. `test_expired_or_tampered_signed_preview_url_returns_403()`
  5. `test_published_posts_render_on_blog_index_category_and_detail_while_draft_or_future_returns_404()` (`BLOG-05..07`, `CAT-04`)

- [ ] **Step 2: Run test to verify failure**
  Run: `php artisan test tests/Feature/Public/PublicWebsiteRenderingTest.php`
  Expected: FAIL.

- [ ] **Step 3: Implement `PageController`, `BlogController`, 5 page templates, 3 blog views, and ordered `routes/web.php`**

- [ ] **Step 4: Run tests & PHPStan**
  Run: `php artisan test tests/Feature/Public/PublicWebsiteRenderingTest.php && vendor/bin/phpstan analyse`
  Expected: PASS.

- [ ] **Step 5: Commit**
  `git commit -m "feat(public-routes): add public page rendering, signed draft preview, and blog routes"`

---

### Task 4.4: Contact Form (`spatie/laravel-honeypot` + Rate Limit), Queued Notification & Admin Inbox (`CONT`)

**Files:**
- Create: `database/migrations/XXXX_create_contact_submissions_table.php`
- Create: `app/Models/ContactSubmission.php`, `database/factories/ContactSubmissionFactory.php`
- Create: `app/Policies/ContactSubmissionPolicy.php`, `app/Notifications/NewContactSubmissionNotification.php`
- Create: `app/Http/Requests/Public/ContactSubmissionRequest.php`
- Create: `app/Http/Controllers/Public/ContactController.php`, `app/Http/Controllers/Admin/ContactSubmissionController.php`
- Create: `resources/views/admin/contact-submissions/index.blade.php` (mengacu `cms-05-contact-inbox-figma.svg` split-pane inbox)
- Modify: `routes/web.php`, `routes/admin.php`, `resources/views/components/sections/contact.blade.php`
- Test: `tests/Feature/Public/ContactFormTest.php`, `tests/Feature/Admin/ContactInboxTest.php`

**Interfaces:**
- Consumes: `SubmissionStatus`, `CompanySettings` (`company_email`), `spatie/laravel-honeypot`
- Produces:
  - `POST /contact/submit` (middleware `ProtectAgainstSpam` + `throttle:contact-form` 3/10 menit/IP)
  - Admin routes: `GET /admin/contact-submissions`, `GET /admin/contact-submissions/{submission}`, `PATCH /admin/contact-submissions/{submission}/status`, `DELETE /admin/contact-submissions/{submission}` (`contacts.manage`).

- [ ] **Step 1: Install & publish `spatie/laravel-honeypot`**
  Run:
  ```bash
  composer require spatie/laravel-honeypot
  php artisan vendor:publish --provider="Spatie\Honeypot\HoneypotServiceProvider" --tag="honeypot-config"
  ```

- [ ] **Step 2: Write failing tests in `tests/Feature/Public/ContactFormTest.php` and `tests/Feature/Admin/ContactInboxTest.php`**
  Test cases:
  1. `test_valid_contact_submission_is_stored_with_new_status_and_queues_email_notification()` (`CONT-01`, `CONT-03`, `CONT-05`)
  2. `test_honeypot_filled_submission_is_rejected_and_not_stored()` (`CONT-02`)
  3. `test_fourth_submission_within_10_minutes_from_same_ip_is_rate_limited_429()` (`CONT-02`)
  4. `test_admin_can_filter_read_update_status_and_delete_spam_submissions()` (`CONT-04`)
  5. `test_editor_and_guest_cannot_access_contact_submissions()` (`CONT-06`, `403`/`302`)

- [ ] **Step 3: Run tests to verify failure**
  Run: `php artisan test tests/Feature/Public/ContactFormTest.php tests/Feature/Admin/ContactInboxTest.php`
  Expected: FAIL.

- [ ] **Step 4: Implement migration, model, `RateLimiter::for('contact-form', ...)` in `AppServiceProvider`, controllers, notification, and split-pane Inbox UI**

- [ ] **Step 5: Run tests & PHPStan**
  Run: `php artisan test tests/Feature/Public/ContactFormTest.php tests/Feature/Admin/ContactInboxTest.php && vendor/bin/phpstan analyse`
  Expected: PASS.

- [ ] **Step 6: Commit**
  `git commit -m "feat(contact): add honeypot rate-limited contact form, queued alert, and admin inbox"`

---

### Task 4.5: Wire Live Dashboard KPI Metrics & Sidebar Unread Badge (`DASH-01..06`)

**Files:**
- Modify: `app/Http/Controllers/Admin/DashboardController.php`, `resources/views/admin/dashboard.blade.php`, `resources/views/components/admin/sidebar.blade.php`
- Test: `tests/Feature/Admin/DashboardMetricsTest.php`

**Interfaces:**
- Consumes: `Page`, `Post`, `ContactSubmission`, `MediaAsset`
- Produces: Dashboard menampilkan hitungan live Pages (`Published`/`Draft`), Posts (`Published`/`Draft`), Unread Contact Messages (`new`), Media Assets Vault count, 5 Artikel Terbaru (`DASH-04`), 5 Pesan Kontak Terbaru (`DASH-05`, khusus izin `contacts.manage`), serta badge unread pada sidebar.

- [ ] **Step 1: Write failing test in `tests/Feature/Admin/DashboardMetricsTest.php`**
  Verifikasi semua KPI card, 5 latest posts, dan 5 latest contacts (tampil untuk Admin, tersembunyi untuk Editor tanpa `contacts.manage`).

- [ ] **Step 2: Run test to verify failure**
  Run: `php artisan test tests/Feature/Admin/DashboardMetricsTest.php`
  Expected: FAIL.

- [ ] **Step 3: Implement live queries (eager-loaded) in `DashboardController` and update views**

- [ ] **Step 4: Run full Phase 4 verification gate**
  Run: `php artisan test && vendor/bin/pint --test && vendor/bin/phpstan analyse`
  Expected: 100% PASS.

- [ ] **Step 5: Commit**
  `git commit -m "feat(dashboard): wire live KPI metrics, recent posts, and contact inbox summary"`
