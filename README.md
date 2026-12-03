# Laravel Company Profile CMS

A modular monolith **Company Profile Website & Custom Blade Admin CMS** built with Laravel 13, Tailwind CSS v4, Alpine.js v3, and open-source Spatie & Laravel ecosystem packages (no Filament/Nova).

## Key Features

- **Admin CMS ("Clean Editorial Admin"):** Role-based access control (`Super Admin`, `Admin`, `Editor` + 21 granular permissions), active-user session enforcement, user/role management, typed website settings, and audit activity logs.
- **Media Library Vault:** Image upload with automatic WebP conversions (`thumb`, `medium`, `large`, `og`), SVG sanitization (`enshrined/svg-sanitize`), Alpine Media Picker modal, and reference-tracked deletion guard (`media_usages`).
- **Section-Based Page Builder:** 11 canonical section types (`hero`, `about`, `services`, `features`, `statistics`, `testimonials`, `clients_partners`, `gallery`, `faq`, `cta`, `contact`) with SortableJS drag-and-drop reordering, reserved slug protection, atomic Homepage toggle, and temporary signed Draft Preview URLs.
- **Blog & Hierarchical Categories:** Tiptap rich text editor with HTMLPurifier sanitization, recursive category trees, scheduled publishing, and related posts.
- **Public Website & Navigation:** Zero-N+1 section rendering (`SectionHydratorService`), cached hierarchical header/footer navigation (`MenuCacheService`), anti-spam Contact Form (`spatie/laravel-honeypot` + rate limiting) with queued email alerts and split-pane Admin Inbox.
- **Technical SEO & Redirects:** Per-page/post SEO metadata & Open Graph fallback chain (`ralphjsmit/laravel-seo`), JSON-LD structured data (`spatie/schema-org`), automated `/sitemap.xml`, dynamic `/robots.txt`, and cached `301`/`302` URL redirects with loop prevention.
- **Security & Operations:** Security headers middleware, custom error pages (`403`, `404`, `419`, `429`, `500`), and automated daily backups (`spatie/laravel-backup`).

## Requirements

- PHP 8.3+ (tested on PHP 8.5)
- Composer 2+
- Node.js 20+ & npm
- MySQL 8.0+ / MariaDB 10.11+ (or SQLite for local development)

## Quick Start (One-Command Bootstrap)

```bash
cp .env.example .env
composer install
npm install
php artisan key:generate
php artisan storage:link
php artisan migrate --seed
npm run build
```

Start the local development server:

```bash
composer run dev
```

### Default Initial Super Admin Credentials

Configured via `.env` (`CMS_ADMIN_EMAIL` / `CMS_ADMIN_PASSWORD`) and seeded by `InitialContentSeeder`:

- **Login URL:** `/login` (Admin panel at `/admin`)
- **Email:** `admin@company.test`
- **Password:** `password`

> Change the default Super Admin password immediately after first login in any non-local environment.

## Queue Worker & Scheduler

Run the queue worker (for contact alert emails and sitemap generation):

```bash
php artisan queue:work --tries=3 --timeout=90
```

Run the Laravel scheduler (handles daily `backup:clean` at `01:00`, `backup:run` at `01:30`, and `GenerateSitemapJob` at `02:00`):

```bash
php artisan schedule:work
```

## Quality Assurance Commands

```bash
php artisan test
vendor/bin/pint --test
vendor/bin/phpstan analyse
npm run build
composer audit
npm audit --audit-level=high
```

## Production Deployment

See [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) for the complete production deployment and hardening checklist.
