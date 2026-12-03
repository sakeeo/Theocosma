# Laravel Company Profile CMS — Master Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use `superpowers:subagent-driven-development` (recommended) or `superpowers:executing-plans` to implement each phase plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Membangun MVP **Laravel Company Profile CMS** (Public Website + Custom Blade Admin CMS tanpa Filament) secara bertahap mengikuti prinsip *Modular Monolith* dan *Package-First (Open-Source Priority)*.

**Architecture:** Satu aplikasi Laravel monolith dengan pemisahan ketat *Controllers (thin)*, *Form Requests*, *Services/Actions (DB transactions & cache invalidation)*, *Models*, *Policies*, dan *Blade Components*. Seluruh fungsi komoditas menggunakan paket open-source teruji (Spatie, Laravel Breeze, Purify, Adjacency List, RalphJSmit SEO, Tiptap, SortableJS), sedangkan logika domain custom dibatasi pada `PageSectionRegistry` (11 section whitelist), `SectionHydratorService` (batch eager-load anti-N+1), `MediaUsageService`, Admin Blade UI ("Clean Editorial Admin"), dan template publik.

**Tech Stack:** PHP `^8.3`, Laravel `^13.17` (aktual di `composer.json`), MySQL 8.0+ / MariaDB 10.11+ (SQLite untuk local/test bila kompatibel, MySQL untuk verifikasi Recursive CTE & JSON), Blade + Tailwind CSS v4 (`@tailwindcss/vite`) + Alpine.js v3 + Vite 8, Tiptap, SortableJS, Pest PHP, Larastan (Level 5+), Laravel Pint.

**Specs & References:**
- PRD Utama: [docs/PRD-Laravel-Company-Profile-CMS.md](../../../PRD-Laravel-Company-Profile-CMS.md)
- UI/UX Spec: [docs/design/cms-dashboard-uiux-spec.md](../../../design/cms-dashboard-uiux-spec.md)
- Interactive Mockup: [docs/design/cms-dashboard-mockup.html](../../../design/cms-dashboard-mockup.html)
- Knowledge Graph Report: [graphify-out/GRAPH_REPORT.md](../../../../graphify-out/GRAPH_REPORT.md)

---

## Global Constraints (Berlaku untuk Semua Fase)

1. **Runtime & Repo Baseline:** Proyek menggunakan `php: ^8.3`, `laravel/framework: ^13.17`, `tailwindcss: ^4.0.0`, `vite: ^8.0.0`. Sebelum menambah paket Composer, pastikan versi kompatibel dengan Laravel 13 (fallback ke rilis kompatibel terbaru berlisensi MIT/BSD/ISC/Apache-2.0).
2. **Package-First, No Filament:** Dilarang menggunakan Filament/Nova. Dilarang menulis ulang fitur yang sudah dicakup paket wajib pada PRD Bagian 5 (`spatie/laravel-permission`, `spatie/laravel-sluggable`, `spatie/laravel-medialibrary`, `enshrined/svg-sanitize`, `stevebauman/purify`, `staudenmeir/laravel-adjacency-list`, `spatie/eloquent-sortable`, `ralphjsmit/laravel-seo`, `spatie/schema-org`, `spatie/laravel-sitemap`, `spatie/laravel-missing-page-redirector`, `spatie/laravel-settings`, `spatie/laravel-honeypot`, `spatie/laravel-query-builder`, `spatie/laravel-activitylog`, `spatie/laravel-backup`).
3. **Canonical 11 Section Types (PRD 6.5 & 8.2 — Single Source of Truth):**
   `hero`, `about`, `services`, `features`, `statistics`, `testimonials`, `clients_partners`, `gallery`, `faq`, `cta`, `contact`.
   *(Catatan: Gunakan 11 kode kanonis PRD ini, bukan alias draft di UI/UX Spec 3.3 seperti `services_grid`/`rich_text`/`team`.)*
4. **Server-Side Authorization Mandatory:** Semua endpoint `/admin/*` dilindungi `auth`, `active_user`, serta Laravel `Policy` + Form Request `authorize()` + `spatie/laravel-permission`. Super Admin bypass melalui `Gate::before`.
5. **Zero Dynamic View Injection & Zero Raw XSS:** Dilarang `@include('components.sections.' . $section->type)` — wajib via `PageSectionRegistry::resolvePublicView()`. Dilarang `{!! !!}` kecuali pada HTML hasil `Purify::clean()` atau JSON-LD `spatie/schema-org`.
6. **Zero N+1 Queries:** `Model::preventLazyLoading(! app()->isProduction())` aktif sejak Fase 1; seluruh media pada section publik di-hydrate dalam 1 batch query melalui `SectionHydratorService`.
7. **Design System Tokens ("Clean Editorial Admin"):** Canvas `#FAFAFA`, Surface `#FFFFFF`, Border `#E4E4E7`, Primary CTA `#18181B`, Brand Accent `#4F46E5`, Font `Inter` (`tabular-nums`) + `JetBrains Mono`, Sidebar `240px`, Topbar `56px`.
8. **Quality Gates Setiap Akhir Fase:** `php artisan test`, `vendor/bin/pint --test`, dan `vendor/bin/phpstan analyse` (setelah Larastan terpasang di Fase 1) wajib hijau sebelum lanjut ke fase berikutnya.

---

## Review Focus (Top 5 Failure Modes Lintas Fase)

1. **Admin/Editor Nonaktif Masih Punya Session Aktif (`AUTH-05`):** Jika admin menonaktifkan user yang sedang login, middleware `EnsureUserIsActive` wajib memutus sesi pada request berikutnya dan redirect ke `/login`, bukan hanya memblokir saat form login.
2. **Last Super Admin Lockout (`USER-03`, `USER-04`):** Menghapus, menonaktifkan, atau menurunkan role satu-satunya Super Admin aktif harus ditolak di level Service/Policy.
3. **Broken Image via Section JSON & Settings (`MEDIA-07`, `MEDIA-08`):** Penghapusan `MediaAsset` yang hanya direferensikan di dalam JSON `page_sections.content` (nested `items[].logo_media_id`) atau `GeneralSettings` wajib ditolak karena `MediaUsageService` melacak semua referensi.
4. **Reserved Slug & Homepage Deletion/Collision (`PAGE-02`, `PAGE-04`, `PAGE-05`):** Membuat halaman dengan slug `admin`/`blog`/`sitemap.xml`, menghapus Homepage aktif, atau menandai halaman `draft` sebagai Homepage harus gagal validasi.
5. **Static `public/robots.txt` Membajak Route Dinamis (`SEO-05`) & Redirect Loop (`SEO-07`):** File statis `public/robots.txt` bawaan Laravel harus dihapus agar controller dinamis bekerja, dan validasi Redirect wajib menolak `source_path === destination_url` atau rantai A -> B -> A.

---

## Peta Fase & Daftar Rencana Detail

Setiap fase menghasilkan software yang berjalan, teruji secara otomatis (Pest), dan dapat di-review secara independen:

| Fase | File Plan Detail | Cakupan Requirement PRD | Jumlah Task | Deliverable Utama |
| :--- | :--- | :--- | :---: | :--- |
| **Fase 1** | [01-fase-1-foundation-auth-rbac-settings.md](./01-fase-1-foundation-auth-rbac-settings.md) | `AUTH-01..08`, `USER-01..05`, `SET-01..04`, `DASH-01..06` (shell) | 5 Tasks | Tooling QA (Pest/Larastan/Pint), Auth + `is_active`, RBAC + Users/Roles CRUD, Admin Shell UI, Settings & Activity Log |
| **Fase 2** | [02-fase-2-media-vault-blog-categories.md](./02-fase-2-media-vault-blog-categories.md) | `MEDIA-01..08`, `RTE-01..05`, `CAT-01..04`, `BLOG-01..07` | 4 Tasks | MediaAsset Vault + WebP + SVG Sanitize + Usage Guard + Media Picker Modal, Tiptap + Purify, Categories Tree, Blog Posts CRUD |
| **Fase 3** | [03-fase-3-pages-section-builder.md](./03-fase-3-pages-section-builder.md) | `PAGE-01..10`, `SECT-01..09` | 4 Tasks | Pages CRUD + Adjacency List + Homepage Toggle + Signed Draft Preview, `PageSectionRegistry` (11 tipe), Page Editor 2-kolom + SortableJS + MediaUsage sync |
| **Fase 4** | [04-fase-4-public-website-nav-contact.md](./04-fase-4-public-website-nav-contact.md) | `NAV-01..06`, `CONT-01..06`, `BLOG-05..07`, `CAT-04`, `DASH-01..06` (final) | 5 Tasks | Navigation Menus + Cache, Public Layout + 11 Section Components + `SectionHydratorService` (0 N+1), Public Pages & Blog routes, Contact Form (Honeypot + Rate Limit) + Admin Inbox, Dashboard KPI live |
| **Fase 5** | [05-fase-5-technical-seo-redirects.md](./05-fase-5-technical-seo-redirects.md) | `SEO-01..07` | 4 Tasks | `ralphjsmit/laravel-seo` + Fallback Chain, `StructuredDataService` (JSON-LD), Dynamic `/sitemap.xml` & `/robots.txt`, URL Redirects (`301`/`302`) + Loop Prevention |
| **Fase 6** | [06-fase-6-qa-security-backup-release.md](./06-fase-6-qa-security-backup-release.md) | `NFR 11.1..11.4`, `DoD 17` | 4 Tasks | Security Headers + Custom Error Pages, `spatie/laravel-backup` + Console Schedule, `DatabaseSeeder` lengkap (1-command boot), Full QA Gate (Pest, Larastan, Pint, Audit, Deployment Docs) |

**Total:** 6 Fase · 26 Task granular siap eksekusi TDD.
