# Laravel Company Profile CMS v2 — Master Roadmap & Phased Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use `superpowers:subagent-driven-development` (recommended) or `superpowers:executing-plans` to implement each phase plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Memperluas fondasi MVP Company Profile CMS menjadi CMS perusahaan yang lengkap — mencakup modul Portfolio/Case Studies, Team/Leadership, Careers *(opsional)*, peningkatan UX Editor (Post Draft Preview, Duplicate Page/Section), Auto-Reply Contact, Global Public Search, Public Page Caching + Auto-Invalidation, dan Multi-language (ID / EN).

**Architecture:** Tetap mempertahankan *Modular Monolith* Laravel 13 dengan pemisahan *Thin Controllers*, *Form Requests*, *Services (DB transactions + activity log + cache/sitemap invalidation)*, *Models*, *Policies*, dan *Blade + Tailwind v4 + Alpine.js* ("Clean Editorial Admin"). Setiap fase dirancang berdiri sendiri (*independently shippable & testable*) dengan urutan dari *quick wins* berisiko rendah menuju fitur lintas-modul (*cross-cutting*) seperti caching dan multi-bahasa.

**Tech Stack:** PHP `^8.3` (runtime PHP 8.5), Laravel `^13.17`, Blade + Tailwind CSS v4 + Alpine.js v3 + SortableJS + Tiptap, `spatie/laravel-permission`, `spatie/laravel-medialibrary`, `spatie/laravel-sluggable`, `spatie/laravel-settings`, `spatie/schema-org`, `spatie/laravel-sitemap`, `spatie/laravel-honeypot`, `ralphjsmit/laravel-seo`, `stevebauman/purify`, PHPUnit 12, Larastan, Laravel Pint.

**Baseline Audit (Sudah Ada vs Belum Ada di Codebase):**
- **Sudah ada (tidak dibangun ulang, cukup diperluas):**
  - **JSON-LD Structured Data:** `app/Services/Seo/StructuredDataService.php` sudah mendukung `Organization`, `WebSite`, `WebPage`, `Article`, `FAQPage`, dan `BreadcrumbList`. Di v2 akan diperluas untuk `CreativeWork` (Portfolio), `Person` (Team), dan `JobPosting` (Careers).
  - **Page Draft Preview (Signed URL):** `PageEditorService::generatePreviewUrl()` + `GET /preview/pages/{page}` sudah aktif. Yang tersisa adalah **Blog Post Draft Preview**.
  - **Contact Admin Email Notification:** `ContactController::submit()` + `NewContactSubmissionNotification` sudah mengirim email ke `CompanySettings::$company_email`. Yang tersisa adalah **Auto-Reply ke pengirim**.
  - **Menu & Sitemap Caching:** `MenuCacheService` & `SitemapGeneratorService` sudah ada. Yang tersisa adalah **Public Page Response Caching + Auto-Invalidation**.
- **Belum ada sama sekali (target v2):**
  - Blog Post Draft Preview, Duplicate Page & Duplicate Section, Contact Auto-Reply
  - Portfolio / Case Studies (+ Section Builder `portfolio_showcase`)
  - Team / Leadership (+ Section Builder `team_grid`)
  - Careers / Lowongan Kerja + Form Lamaran *(opsional, self-contained)*
  - Global Public Search
  - Public Page Caching + Auto-Invalidation
  - Multi-language (ID / EN)

---

## Global Constraints (Berlaku untuk Semua Fase v2)

1. **Zero Filament / Package-First Discipline:** Tetap gunakan Custom Blade Admin ("Clean Editorial Admin") + Alpine.js v3 + Tailwind v4. Jangan menambah dependency Composer/NPM baru tanpa alasan kuat dan verifikasi kompatibilitas Laravel 13.
2. **PHP & Laravel Conventions:** Wajib strict return types & parameter type hints, curly braces pada semua control structure, PHP 8 constructor property promotion, TitleCase untuk Enum keys, dan PHPDoc array shapes.
3. **Server-Side Authorization & Policies:** Semua resource baru di `/admin/*` dilindungi `auth`, `active_user`, Spatie Permissions (`RolePermissionSeeder`), Laravel `Policy`, dan Form Request `authorize()`.
4. **Media Integrity (`MediaUsageService`):** Setiap referensi `media_asset_id` baru (Portfolio cover/gallery, Team photo, Section baru) wajib didaftarkan ke `MediaUsageService::sync()` dan dibersihkan saat delete agar media yang sedang dipakai tidak bisa dihapus.
5. **Reserved Slugs & Catch-All Route Safety:** Setiap prefix route publik baru (`portfolio`, `team`, `careers`, `search`, `id`, `en`) wajib ditambahkan ke `App\Rules\NotReservedSlug` dan negative lookahead di `routes/web.php` (`/{slug}`).
6. **Zero N+1 & Zero Raw XSS:** `Model::preventLazyLoading(! app()->isProduction())` tetap aktif. Semua rich text disanitasi lewat `HtmlSanitizerService` (Purify); dilarang `{!! !!}` kecuali output Purify atau JSON-LD `spatie/schema-org`.
7. **Quality Gates Setiap Akhir Fase:** `php artisan test --compact`, `vendor/bin/pint --dirty --format agent`, dan `vendor/bin/phpstan analyse` wajib hijau sebelum lanjut ke fase berikutnya.

---

## Review Focus (Top 5 Failure Modes Lintas Fase v2)

1. **Duplicate Page Mencuri Status `is_homepage` atau Bentrok Slug:** Mengkloning halaman Homepage harus selalu menghasilkan copy berstatus `Draft`, `is_homepage = false`, slug unik baru, serta menyalin `MediaUsage` untuk setiap section hasil kloning (bukan memindahkan kepemilikan media dari halaman asal).
2. **Public Page Cache Bocor ke Draft / Admin / Flash Message:** Middleware cache halaman publik tidak boleh menyimpan atau menyajikan cache untuk request terautentikasi, URL `/preview/*`, method non-GET, response non-200, atau halaman yang membawa session flash/CSRF contact form yang stale (atau form CSRF harus tetap valid / exempt halaman ber-form contact & search).
3. **Upload CV / Resume pada Modul Careers Diekspos Publik:** File lamaran (PDF/DOCX) wajib disimpan di disk `local`/`private` (bukan `public`), divalidasi MIME + ekstensi + ukuran maks, dan hanya bisa diunduh lewat endpoint admin yang dilindungi Policy.
4. **Catch-All `/{slug}` Membajak Route Baru atau Prefix Locale:** Menambahkan `/portfolio`, `/careers`, `/search`, atau `/en/*` tanpa memperbarui regex `routes/web.php` dan `NotReservedSlug` akan menyebabkan 404 atau tabrakan slug halaman.
5. **Fallback Multi-Language Mengembalikan Field Kosong:** Saat pengunjung memilih `en` tetapi konten tertentu belum diterjemahkan, model wajib fallback ke `default_locale` (mis. `id`), bukan menampilkan string kosong atau `null` pada judul, slug, atau section.

---

## Peta Roadmap & Urutan Eksekusi

| Fase | File Plan Detail | Cakupan Fitur | Jumlah Task | Deliverable Utama |
| :--- | :--- | :--- | :---: | :--- |
| **Fase 1** | [01-fase-1-editor-ux-and-contact-autoreply.md](./01-fase-1-editor-ux-and-contact-autoreply.md) | Post Draft Preview, Duplicate Page/Section, Contact Auto-Reply | 3 Tasks | Signed Preview untuk Blog Post, tombol Duplicate Page & Section (deep-clone + media usage), Auto-Reply email ke pengirim Contact |
| **Fase 2** | [02-fase-2-portfolio-and-team-modules.md](./02-fase-2-portfolio-and-team-modules.md) | Portfolio/Case Studies, Team/Leadership, 2 Section Builder baru | 4 Tasks | CRUD Admin + Public Pages + Sitemap + JSON-LD untuk Portfolio & Team, plus section `portfolio_showcase` & `team_grid` |
| **Fase 3** | [03-fase-3-careers-module.md](./03-fase-3-careers-module.md) | Careers / Lowongan Kerja + Form Lamaran *(Opsional)* | 2 Tasks | CRUD Lowongan + Public `/careers` + JSON-LD `JobPosting`, Form Lamaran + Private CV Upload + Applicants Inbox |
| **Fase 4** | [04-fase-4-global-search-and-public-caching.md](./04-fase-4-global-search-and-public-caching.md) | Global Public Search, Public Page Caching + Auto-Invalidation | 2 Tasks | Pencarian lintas Page/Post/Portfolio/Careers (`/search`), Response Cache publik aman lintas driver + auto-invalidation |
| **Fase 5** | [05-fase-5-multilanguage-id-en.md](./05-fase-5-multilanguage-id-en.md) | Multi-language (ID / EN) | 4 Tasks | Routing `/en/...` + `SetPublicLocale` + `hreflang`, JSON translation layer + fallback, Admin ID/EN tabs, locale-aware Sitemap/Search/Cache |

**Total:** 5 Fase · 15 Task granular siap eksekusi TDD (PHPUnit).
*(Catatan: Fase 3 bersifat opsional dan dapat dilewati tanpa memengaruhi Fase 4 maupun Fase 5.)*
