<div align="center">

<img src="assets/theocosma-logo.png" alt="Theocosma — Yoursite under control" width="320" />

# Theocosma

**Yoursite under control** — Production-ready Company Profile Website & Custom Editorial Admin CMS  
Built with Laravel 13, Tailwind CSS v4, Alpine.js v3, and open-source Spatie packages — **zero Filament, zero N+1 queries, 100% tested.**

<p>
  <img src="https://img.shields.io/badge/Laravel-13-FF2D20?style=flat-square&logo=laravel&logoColor=white" alt="Laravel 13" />
  <img src="https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=flat-square&logo=php&logoColor=white" alt="PHP 8.3+" />
  <img src="https://img.shields.io/badge/Tailwind_CSS-v4-06B6D4?style=flat-square&logo=tailwindcss&logoColor=white" alt="Tailwind CSS v4" />
  <img src="https://img.shields.io/badge/Alpine.js-v3-8BC0D0?style=flat-square&logo=alpinedotjs&logoColor=white" alt="Alpine.js v3" />
  <img src="https://img.shields.io/badge/Tests-100_Passed-10B981?style=flat-square&logo=pestphp&logoColor=white" alt="100 Tests Passed" />
  <img src="https://img.shields.io/badge/PHPStan-0_Errors-4F46E5?style=flat-square" alt="PHPStan 0 Errors" />
  <img src="https://img.shields.io/badge/License-Apache_2.0-18181B?style=flat-square" alt="Apache 2.0 License" />
</p>

<p>
  <a href="#-live-preview">Preview</a> •
  <a href="#-key-features">Features</a> •
  <a href="#-architecture">Architecture</a> •
  <a href="#-tech-stack">Tech Stack</a> •
  <a href="#-quick-start">Quick Start</a> •
  <a href="docs/DEPLOYMENT.md">Deployment</a>
</p>

</div>

---

## 🖼️ Live Preview

### Public Company Profile Website
<p align="center">
  <img src="docs/screenshots/public-homepage.png" alt="Public Company Profile Homepage" width="100%" />
</p>

### Admin CMS & Editorial Workspace

<table>
  <tr>
    <td width="50%" align="center">
      <strong>Clean Editorial Admin Dashboard</strong><br /><br />
      <img src="docs/screenshots/admin-dashboard.png" alt="Admin Dashboard with Live KPIs" width="100%" />
    </td>
    <td width="50%" align="center">
      <strong>2-Column Section-Based Page Builder</strong><br /><br />
      <img src="docs/screenshots/admin-page-editor.png" alt="2-Column Page Builder with SortableJS" width="100%" />
    </td>
  </tr>
  <tr>
    <td width="50%" align="center">
      <strong>Public Blog & Category Publishing</strong><br /><br />
      <img src="docs/screenshots/public-blog.png" alt="Public Blog Index" width="100%" />
    </td>
    <td width="50%" align="center">
      <strong>Contact Inbox & Media Vault Design</strong><br /><br />
      <img src="docs/design/cms-05-contact-inbox-figma.svg" alt="Admin Contact Inbox Split-Pane" width="100%" />
    </td>
  </tr>
</table>

<details>
<summary>📐 View Additional UI/UX System Screens (Pages Table & Media Library)</summary>
<br />
<table>
  <tr>
    <td width="50%" align="center">
      <strong>Pages Management Table</strong><br /><br />
      <img src="docs/design/cms-03-pages-table-figma.svg" alt="Pages Table UI" width="100%" />
    </td>
    <td width="50%" align="center">
      <strong>Media Library Vault & Inspector</strong><br /><br />
      <img src="docs/design/cms-04-media-library-figma.svg" alt="Media Library UI" width="100%" />
    </td>
  </tr>
</table>
</details>

---

## ✨ Key Features

| Module | Capabilities |
| :--- | :--- |
| **Page Builder (11 Canonical Sections)** | Drag-and-drop section stack (`SortableJS`) with `hero`, `about`, `services`, `features`, `statistics`, `testimonials`, `clients_partners`, `gallery`, `faq`, `cta`, and `contact`. Reserved slug guard, atomic Homepage toggle, and temporary signed Draft Preview URLs. |
| **Editorial Blog & Categories** | Tiptap rich text editor with `HTMLPurifier` XSS sanitization, recursive category trees (`laravel-adjacency-list`), scheduled publishing, search, and related posts. |
| **Media Library Vault** | Automatic WebP conversions (`thumb`, `medium`, `large`, `og`), SVG sanitization (`enshrined/svg-sanitize`), Alpine Media Picker modal, and `media_usages` reference tracking to prevent broken images on delete. |
| **Navigation Menus** | Up to 3-level hierarchical header & footer menus with forever caching (`MenuCacheService`), automatic cache invalidation when linked page slugs change, and unsafe URL scheme blocking (`javascript:`, `data:`). |
| **Technical SEO & Redirects** | Per-page/post SEO & Open Graph fallback chain (`ralphjsmit/laravel-seo`), JSON-LD structured data (`Organization`, `WebSite`, `WebPage`, `Article`, `BreadcrumbList`, `FAQPage`), automated `/sitemap.xml`, dynamic `/robots.txt`, and cached `301`/`302` URL redirects with loop prevention. |
| **Anti-Spam Contact & Inbox** | Honeypot protection (`spatie/laravel-honeypot`), IP rate limiting (`3/10 min`), queued email alerts, and a split-pane Admin Inbox with status workflow (`new` → `read` → `replied` / `spam`). |
| **RBAC, Security & Operations** | `Super Admin`, `Admin`, and `Editor` roles with 21 granular permissions, active-user session enforcement, audit activity logs, HTTP security headers, custom error pages (`403`/`404`/`419`/`429`/`500`), and scheduled daily backups (`spatie/laravel-backup`). |

---

## 🏗️ Architecture

```mermaid
flowchart LR
    Visitor["Public Visitor / Crawler"] --> Middleware["SecurityHeaders + RedirectsMissingPages"]
    Middleware --> PublicCtrl["Public Controllers (Page / Blog / Contact / Sitemap)"]
    PublicCtrl --> Hydrator["SectionHydratorService (Batch Media Eager-Load)"]
    PublicCtrl --> MenuCache["MenuCacheService (Recursive CTE + Cache)"]
    PublicCtrl --> Schema["StructuredDataService (JSON-LD)"]

    Admin["Admin / Editor"] --> Auth["Auth + EnsureUserIsActive + Spatie RBAC"]
    Auth --> AdminCtrl["Admin Controllers (Thin)"]
    AdminCtrl --> Services["Domain Services (PageEditor / Post / MediaUsage / Redirect)"]
    Services --> DB[("MySQL / SQLite + Storage")]
    Services --> Queue["Queue & Scheduler (Sitemap, Alerts, Daily Backups)"]
```

- **Zero N+1 Guarantee:** `Model::preventLazyLoading(! app()->isProduction())` enabled globally; all media referenced inside JSON page sections are hydrated in a single batch query.
- **Zero Dynamic View Injection:** Sections resolve strictly via `PageSectionRegistry::resolvePublicView()`; unknown types log a warning and skip gracefully without `500`.

---

## 🛠️ Tech Stack

- **Backend:** PHP 8.3+, Laravel 13, Spatie (`permission`, `medialibrary`, `settings`, `activitylog`, `sluggable`, `eloquent-sortable`, `query-builder`, `honeypot`, `schema-org`, `sitemap`, `missing-page-redirector`, `backup`), `ralphjsmit/laravel-seo`, `staudenmeir/laravel-adjacency-list`, `stevebauman/purify`, `enshrined/svg-sanitize`.
- **Frontend:** Blade Components, Tailwind CSS v4 (`@tailwindcss/vite`), Alpine.js v3, Vite 8, Tiptap, SortableJS, Lucide Icons.
- **Quality & Verification:** Pest PHP (`100/100` tests, `692` assertions), Larastan / PHPStan (`0` errors), Laravel Pint (`PASS`).

---

## 🚀 Quick Start

Bootstrap the entire application (schema, roles, permissions, Super Admin, homepage with 7 sections, navigation menus, and sample blog posts) in minutes:

```bash
git clone https://github.com/sakeeo/laravel-company-profile-cms.git
cd laravel-company-profile-cms

cp .env.example .env
composer install
npm install
php artisan key:generate
php artisan storage:link
php artisan migrate --seed
npm run build
```

Run the development server:

```bash
composer run dev
```

### Default Super Admin Credentials

| Field | Value |
| :--- | :--- |
| **Login URL** | `http://localhost:8000/login` (Admin CMS at `/admin`) |
| **Email** | `admin@company.test` (`CMS_ADMIN_EMAIL`) |
| **Password** | `password` (`CMS_ADMIN_PASSWORD`) |

> ⚠️ Change the default Super Admin password immediately in staging/production environments.

---

## ⚙️ Queue Worker & Daily Scheduler

```bash
# Process contact alert notifications & sitemap regeneration
php artisan queue:work --tries=3 --timeout=90

# Run scheduled jobs (01:00 backup:clean, 01:30 backup:run, 02:00 GenerateSitemapJob)
php artisan schedule:work
```

---

## ✅ Quality Assurance & Verification

```bash
php artisan test                 # 100 passed (692 assertions)
vendor/bin/pint --test           # Code style check
vendor/bin/phpstan analyse       # Static analysis (0 errors)
npm run build                    # Production asset bundle
composer audit                   # PHP dependency audit
npm audit --audit-level=high     # JS dependency audit
```

---

## 📦 Production Deployment

See [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) for production `.env`, Redis cache/queue, Supervisor worker, cron scheduler, and Nginx/PHP-FPM security hardening rules.
