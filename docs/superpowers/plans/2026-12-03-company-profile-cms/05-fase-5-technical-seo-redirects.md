# Fase 5: Technical SEO, Structured Data (JSON-LD), Sitemap, Robots & Redirects — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use `superpowers:subagent-driven-development` (recommended) or `superpowers:executing-plans` to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Melengkapi seluruh kapabilitas SEO teknis CMS: metadata SEO & Open Graph per halaman/artikel dengan rantai *fallback* cerdas (`ralphjsmit/laravel-seo`), *Structured Data* JSON-LD (`spatie/schema-org`), generator otomatis `/sitemap.xml` (`spatie/laravel-sitemap`), `/robots.txt` dinamis, serta manajemen URL Redirect `301`/`302` (`spatie/laravel-missing-page-redirector`) dengan cache & pencegahan loop.

**Architecture:** `Page` dan `Post` menggunakan trait `HasSEO` dengan method `getDynamicSEOData()` yang mengimplementasikan rantai fallback (`content SEO -> content title/excerpt/media -> SeoDefaultSettings`). `StructuredDataService` menghasilkan JSON-LD valid sesuai konteks halaman. `DatabaseRedirector` membaca tabel `redirects` yang ter-cache untuk `spatie/laravel-missing-page-redirector`.

**Tech Stack:** `ralphjsmit/laravel-seo`, `spatie/schema-org`, `spatie/laravel-sitemap`, `spatie/laravel-missing-page-redirector`.

**Spec:** [docs/PRD-Laravel-Company-Profile-CMS.md](../../../PRD-Laravel-Company-Profile-CMS.md) (Bagian 6.11, 7.1, 7.2, 10.1, 12.6) · **Master Plan:** [00-master-plan.md](./00-master-plan.md)

---

## Global Constraints
Ikuti seluruh Global Constraints pada [00-master-plan.md](./00-master-plan.md).

## Review Focus (Fase 5)
- Jika field SEO halaman/artikel kosong, `<title>`, `<meta name="description">`, `<link rel="canonical">`, dan `og:image` wajib jatuh ke fallback konten lalu `SeoDefaultSettings` (`SEO-03`).
- Konten `draft`, `published_at > now()`, atau `robots` mengandung `noindex` dilarang masuk ke `/sitemap.xml` (`SEO-04`).
- File statis `public/robots.txt` bawaan Laravel wajib dihapus agar endpoint dinamis `GET /robots.txt` yang menyajikan `Sitemap:` dan aturan custom benar-benar melayani request (`SEO-05`).
- Redirect `source_path === destination_url` atau circular chain (`A -> B` saat sudah ada `B -> A`) wajib ditolak saat validasi (`SEO-07`).
- OG Image yang dipilih pada panel SEO Page/Post wajib tersinkronisasi ke `media_usages` (`MEDIA-07`).

---

### Task 5.1: `ralphjsmit/laravel-seo` Integration, Fallback Chain & Admin SEO Panel

**Files:**
- Modify: `app/Models/Page.php`, `app/Models/Post.php` (trait `HasSEO` + `getDynamicSEOData()`)
- Modify: `app/Services/Pages/PageEditorService.php`, `app/Services/Blog/PostService.php` (simpan SEO data & sync `og_media_id` ke `media_usages`)
- Create: `resources/views/components/admin/seo-panel.blade.php` (meta title 50–60 char counter, meta description 150–160 char counter, canonical URL, robots select, OG title/desc/image picker)
- Modify: `resources/views/admin/pages/form.blade.php`, `resources/views/admin/posts/form.blade.php`, `resources/views/layouts/public.blade.php`
- Test: `tests/Feature/Public/SeoMetaTagsTest.php`

**Interfaces:**
- Consumes: `SeoDefaultSettings`, `GeneralSettings`, `MediaAsset`, `MediaUsageService`
- Produces:
  - Komponen Blade `<x-admin.seo-panel :model="$page" />`
  - Rendering otomatis `<title>`, `<meta name="description">`, `<link rel="canonical">`, `<meta name="robots">`, Open Graph, dan Twitter Card (`summary_large_image`) di `layouts/public.blade.php`.

- [ ] **Step 1: Install & publish `ralphjsmit/laravel-seo`**
  Run:
  ```bash
  composer require ralphjsmit/laravel-seo
  php artisan vendor:publish --tag="seo-migrations"
  php artisan vendor:publish --tag="seo-config"
  ```

- [ ] **Step 2: Write failing feature tests in `tests/Feature/Public/SeoMetaTagsTest.php`**
  Test cases:
  1. `test_renders_custom_meta_title_description_canonical_robots_and_og_tags_for_page_and_post()` (`SEO-01`, `SEO-02`)
  2. `test_falls_back_to_content_fields_and_global_seo_defaults_when_page_seo_fields_are_empty()` (`SEO-03`)
  3. `test_syncs_seo_og_image_to_media_usages_to_prevent_accidental_deletion()` (`MEDIA-07`)

- [ ] **Step 3: Run test to verify failure**
  Run: `php artisan test tests/Feature/Public/SeoMetaTagsTest.php`
  Expected: FAIL.

- [ ] **Step 4: Implement `HasSEO`, fallback logic, `<x-admin.seo-panel>`, and `<head>` rendering**

- [ ] **Step 5: Run tests & PHPStan**
  Run: `php artisan test tests/Feature/Public/SeoMetaTagsTest.php && vendor/bin/phpstan analyse`
  Expected: PASS.

- [ ] **Step 6: Commit**
  `git commit -m "feat(seo): integrate ralphjsmit/laravel-seo with fallback chain and admin SEO panel"`

---

### Task 5.2: `StructuredDataService` (JSON-LD via `spatie/schema-org`)

**Files:**
- Create: `app/Services/Seo/StructuredDataService.php`
- Modify: `app/Http/Controllers/Public/PageController.php`, `app/Http/Controllers/Public/BlogController.php`, `resources/views/layouts/public.blade.php`
- Test: `tests/Unit/StructuredDataServiceTest.php`

**Interfaces:**
- Consumes: `GeneralSettings`, `CompanySettings`, `SocialSettings`, `Page`, `Post`
- Produces:
  - `StructuredDataService::forPage(Page $page): array<int, string>` -> `Organization` + `WebSite` (jika `is_homepage`), `WebPage` + `BreadcrumbList` (halaman dalam), ditambah `FAQPage` otomatis jika ada active section bertipe `faq` dengan `enable_faq_schema === true`.
  - `StructuredDataService::forPost(Post $post): array<int, string>` -> `Article` + `BreadcrumbList`.

- [ ] **Step 1: Install `spatie/schema-org`**
  Run: `composer require spatie/schema-org`

- [ ] **Step 2: Write failing unit tests in `tests/Unit/StructuredDataServiceTest.php`**
  Verifikasi JSON-LD valid (`json_decode` tanpa error) untuk:
  - Homepage (`Organization` & `WebSite`)
  - Inner page dengan parent (`WebPage` & `BreadcrumbList`)
  - Halaman dengan active FAQ section (`FAQPage` berisi semua Q&A)
  - Blog post (`Article` dengan author, datePublished, headline)

- [ ] **Step 3: Run test to verify failure**
  Run: `php artisan test tests/Unit/StructuredDataServiceTest.php`
  Expected: FAIL.

- [ ] **Step 4: Implement `StructuredDataService` and render `<script type="application/ld+json">` in `layouts/public.blade.php`**

- [ ] **Step 5: Run tests & PHPStan**
  Run: `php artisan test tests/Unit/StructuredDataServiceTest.php && vendor/bin/phpstan analyse`
  Expected: PASS.

- [ ] **Step 6: Commit**
  `git commit -m "feat(seo): add StructuredDataService for Organization, WebPage, Article, Breadcrumb, and FAQ JSON-LD"`

---

### Task 5.3: Automated `/sitemap.xml` (`spatie/laravel-sitemap`) & Dynamic `/robots.txt`

**Files:**
- Delete: `public/robots.txt` *(penting agar web server tidak membajak route dinamis)*
- Create: `app/Services/Seo/SitemapGeneratorService.php`, `app/Jobs/GenerateSitemapJob.php`
- Create: `app/Http/Controllers/Public/SitemapController.php`
- Modify: `routes/web.php`, `routes/console.php`, `app/Services/Pages/PageEditorService.php`, `app/Services/Blog/PostService.php`
- Test: `tests/Feature/Public/SitemapAndRobotsTest.php`

**Interfaces:**
- Consumes: `Page`, `Post`, `Category`, `SeoDefaultSettings`
- Produces:
  - `SitemapGeneratorService::generate(): string` (menulis ke `storage/app/public/sitemap.xml` atau cache, hanya menyertakan `published` + tidak mengandung `noindex`)
  - `GenerateSitemapJob` (dispatched setiap publish/unpublish/delete Page & Post, serta dijadwalkan harian di `routes/console.php`)
  - Routes: `GET /sitemap.xml` (`application/xml`), `GET /robots.txt` (`text/plain`, menyertakan `Sitemap: {url('/sitemap.xml')}` dan `robots_txt_custom_rules`).

- [ ] **Step 1: Install `spatie/laravel-sitemap`**
  Run: `composer require spatie/laravel-sitemap`

- [ ] **Step 2: Write failing feature tests in `tests/Feature/Public/SitemapAndRobotsTest.php`**
  Test cases:
  1. `test_sitemap_includes_published_indexable_pages_and_posts_only()` (mengecualikan `draft`, future `published_at`, dan `noindex`)
  2. `test_robots_txt_returns_dynamic_rules_and_sitemap_directive()`
  3. `test_publishing_page_or_post_dispatches_generate_sitemap_job()`

- [ ] **Step 3: Run test to verify failure**
  Run: `php artisan test tests/Feature/Public/SitemapAndRobotsTest.php`
  Expected: FAIL.

- [ ] **Step 4: Remove static `public/robots.txt`, implement `SitemapGeneratorService`, `GenerateSitemapJob`, `SitemapController`, and schedule daily job**

- [ ] **Step 5: Run tests & PHPStan**
  Run: `php artisan test tests/Feature/Public/SitemapAndRobotsTest.php && vendor/bin/phpstan analyse`
  Expected: PASS.

- [ ] **Step 6: Commit**
  `git commit -m "feat(seo): add automated XML sitemap generator and dynamic robots.txt endpoint"`

---

### Task 5.4: URL Redirects (`301`/`302`) via `spatie/laravel-missing-page-redirector` + Loop Prevention

**Files:**
- Create: `database/migrations/XXXX_create_redirects_table.php`
- Create: `app/Models/Redirect.php`, `app/Policies/RedirectPolicy.php`
- Create: `app/Services/Seo/DatabaseRedirector.php`, `app/Services/Seo/RedirectService.php`
- Create: `app/Http/Controllers/Admin/RedirectController.php`, `app/Http/Requests/Admin/StoreRedirectRequest.php`, `app/Http/Requests/Admin/UpdateRedirectRequest.php`
- Create: `resources/views/admin/redirects/index.blade.php`, `resources/views/admin/redirects/form.blade.php`
- Modify: `config/missing-page-redirector.php`, `bootstrap/app.php` (pasang middleware `RedirectsMissingPages` pada group `web`), `routes/admin.php`
- Test: `tests/Feature/Public/UrlRedirectTest.php`

**Interfaces:**
- Consumes: `spatie/laravel-missing-page-redirector` (`Redirector` contract)
- Produces:
  - `DatabaseRedirector::getRedirectsFor(Request $request): array` (cached `Cache::rememberForever('cms.redirects', ...)`, flushed setiap perubahan di `RedirectService`)
  - Normalisasi `source_path` selalu diawali `/`, validasi menolak self-redirect dan loop 2-hop (`A -> B` & `B -> A`).

- [ ] **Step 1: Install & publish `spatie/laravel-missing-page-redirector`**
  Run:
  ```bash
  composer require spatie/laravel-missing-page-redirector
  php artisan vendor:publish --provider="Spatie\MissingPageRedirector\MissingPageRedirectorServiceProvider"
  ```

- [ ] **Step 2: Write failing feature tests in `tests/Feature/Public/UrlRedirectTest.php`**
  Test cases:
  1. `test_active_redirect_returns_301_or_302_to_destination_url()` (`SEO-07`)
  2. `test_inactive_redirect_returns_404()`
  3. `test_rejects_self_redirect_and_circular_redirect_loop()` (`SEO-07`)
  4. `test_updating_or_deleting_redirect_flushes_redirect_cache()`
  5. `test_editor_gets_403_on_redirects_management()` (`seo.manage_technical`)

- [ ] **Step 3: Run test to verify failure**
  Run: `php artisan test tests/Feature/Public/UrlRedirectTest.php`
  Expected: FAIL.

- [ ] **Step 4: Implement migration, model, `DatabaseRedirector`, `RedirectService`, controller, requests, and admin views**

- [ ] **Step 5: Run full Phase 5 verification gate**
  Run: `php artisan test && vendor/bin/pint --test && vendor/bin/phpstan analyse`
  Expected: 100% PASS.

- [ ] **Step 6: Commit**
  `git commit -m "feat(redirects): add cached DatabaseRedirector with 301/302 support and loop prevention"`
