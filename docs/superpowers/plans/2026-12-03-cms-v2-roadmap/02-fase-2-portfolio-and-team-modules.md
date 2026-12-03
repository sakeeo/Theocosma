# Fase 2 — Portfolio / Case Studies & Team / Leadership Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use `superpowers:subagent-driven-development` (recommended) or `superpowers:executing-plans` to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Membangun modul inti company profile — **Portfolio / Case Studies** dan **Team / Leadership** — lengkap dengan CRUD Admin, halaman publik, Sitemap, JSON-LD, MediaUsage tracking, serta dua section baru di Page Builder (`portfolio_showcase` dan `team_grid`).

**Architecture:** Mengikuti pola `PostService` dan `PageSectionRegistry`. Portfolio memiliki `PortfolioCategory` + `PortfolioProject` (mendukung gallery media IDs, client, challenge, solution, results, metrics, featured flag, SEO via `ralphjsmit/laravel-seo`). Team memiliki `TeamMember` (sortable order, department, bio, social links JSON, photo `MediaAsset`). Kedua modul dapat ditampilkan di halaman khusus (`/portfolio`, `/portfolio/{slug}`, `/team`) sekaligus di-embed ke halaman mana pun lewat Page Builder.

**Tech Stack:** Laravel 13, Spatie Sluggable, Spatie Permission, Spatie Activitylog, Spatie SchemaOrg, RalphJSmit Laravel SEO, Stevebauman Purify, Alpine.js v3, SortableJS, PHPUnit 12.

**Spec / Roadmap:** [00-master-roadmap.md](./00-master-roadmap.md)

## Global Constraints

- Ikuti seluruh Global Constraints pada [00-master-roadmap.md](./00-master-roadmap.md).
- Tambahkan `'portfolio'` dan `'team'` ke `App\Rules\NotReservedSlug` serta regex catch-all `routes/web.php`.
- Semua relasi media (`featured_media_id`, `gallery_media_ids`, `photo_media_id`, `seo_og_media_id`) wajib disinkronkan melalui `MediaUsageService`.

## Review Focus

- **Draft Portfolio Tidak Bocor ke Publik / Sitemap / Section Builder:** `PortfolioProject::published()` wajib menyaring `status = Published` dan `published_at <= now()` baik di `/portfolio`, `/portfolio/{slug}`, `portfolio_showcase` section, maupun `SitemapGeneratorService`.
- **N+1 Query pada Section `portfolio_showcase` & `team_grid`:** Data proyek/tim yang dirender di dalam Page Builder wajib di-eager-load melalui `SectionHydratorService` (termasuk `featuredMedia.media` / `photoMedia.media`) agar `preventLazyLoading` tidak pernah meledak.
- **Media Deletion Guard untuk Gallery Portfolio & Foto Tim:** Menghapus `MediaAsset` yang dipakai di `gallery_media_ids` (JSON array) atau `photo_media_id` harus ditolak oleh `MediaVaultService` karena tercatat di `media_usages`.
- **Reserved Slug Collision:** Admin tidak boleh membuat Page dengan slug `portfolio` atau `team`.
- **Empty State Graceful:** Jika belum ada Portfolio atau Team Member yang aktif, section `portfolio_showcase` dan `team_grid` tidak boleh error dan menampilkan state kosong yang rapi (atau tersembunyi rapi di publik).

---

### Task 1: Portfolio / Case Studies Module (Backend, Admin CRUD, Public Pages, SEO)

**Files:**
- Create: `database/migrations/2026_12_04_100001_create_portfolio_categories_table.php`
- Create: `database/migrations/2026_12_04_100002_create_portfolio_projects_table.php`
- Create: `app/Models/PortfolioCategory.php`
- Create: `app/Models/PortfolioProject.php`
- Create: `database/factories/PortfolioCategoryFactory.php`
- Create: `database/factories/PortfolioProjectFactory.php`
- Create: `app/Policies/PortfolioProjectPolicy.php`
- Create: `app/Services/Portfolio/PortfolioService.php`
- Create: `app/Http/Requests/Admin/SavePortfolioProjectRequest.php`
- Create: `app/Http/Controllers/Admin/PortfolioCategoryController.php`
- Create: `app/Http/Controllers/Admin/PortfolioProjectController.php`
- Create: `app/Http/Controllers/Public/PortfolioController.php`
- Create: `resources/views/admin/portfolio/index.blade.php`
- Create: `resources/views/admin/portfolio/form.blade.php`
- Create: `resources/views/admin/portfolio/categories.blade.php`
- Create: `resources/views/public/portfolio/index.blade.php`
- Create: `resources/views/public/portfolio/show.blade.php`
- Modify: `database/seeders/RolePermissionSeeder.php` (add `portfolio.create`, `portfolio.update`, `portfolio.publish`, `portfolio.delete`)
- Modify: `app/Rules/NotReservedSlug.php` (add `'portfolio'`)
- Modify: `app/Services/Seo/StructuredDataService.php` (add `forPortfolioProject(PortfolioProject $project): array`)
- Modify: `app/Services/Seo/SitemapGeneratorService.php` (include `/portfolio` and published projects)
- Modify: `routes/admin.php`, `routes/web.php`, `resources/views/components/admin/sidebar.blade.php`
- Test: `tests/Feature/Admin/PortfolioProjectManagementTest.php`
- Test: `tests/Feature/Public/PortfolioPublicTest.php`

**Interfaces:**
- Consumes: `ContentStatus`, `HtmlSanitizerService`, `MediaUsageService`, `SitemapGeneratorService`, `StructuredDataService`
- Produces:
  - `PortfolioProject` (`scopePublished`, `scopeFeatured`, relations `category`, `featuredMedia`, `seo`; casts `gallery_media_ids: array`, `results_metrics: array`, `status: ContentStatus`)
  - `PortfolioService::save(array $data, User $actor, ?PortfolioProject $project = null): PortfolioProject`
  - `PortfolioService::delete(PortfolioProject $project, User $actor): void`
  - `StructuredDataService::forPortfolioProject(PortfolioProject $project): array`
  - Public routes `GET /portfolio` (`public.portfolio.index`), `GET /portfolio/{project:slug}` (`public.portfolio.show`)

- [ ] **Step 1: Write the failing tests**

Create `tests/Feature/Admin/PortfolioProjectManagementTest.php`:
- `test_admin_can_create_and_publish_portfolio_project_with_gallery_media_usage()`
- `test_editor_cannot_publish_portfolio_project_without_publish_permission()`
- `test_deleting_portfolio_project_clears_media_usages()`

Create `tests/Feature/Public/PortfolioPublicTest.php`:
- `test_public_portfolio_index_lists_only_published_projects_and_filters_by_category()`
- `test_public_portfolio_show_renders_case_study_and_json_ld_and_hides_drafts()`
- `test_sitemap_includes_published_portfolio_projects()`

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test --compact tests/Feature/Admin/PortfolioProjectManagementTest.php tests/Feature/Public/PortfolioPublicTest.php`
Expected: FAIL (classes/tables/routes not found).

- [ ] **Step 3: Implement Migrations, Models, Factories, Permissions, Policy, Service, Controllers, Views, and SEO hooks**

Schema `portfolio_projects`:
- `id`, `portfolio_category_id` (nullable FK), `title`, `slug` (unique), `client_name` (nullable), `project_year` (nullable smallInteger), `project_url` (nullable), `summary` (text nullable), `challenge_html` (longText nullable), `solution_html` (longText nullable), `result_html` (longText nullable), `results_metrics` (json nullable — `[{label, value}]`), `featured_media_id` (nullable FK `media_assets`), `gallery_media_ids` (json nullable — `list<int>`), `is_featured` (boolean default false), `sort_order` (unsignedInteger default 0), `status` (string default `'draft'`), `published_at` (timestamp nullable), `created_by`, `updated_by`, `timestamps`.

Key implementation points:
- `PortfolioService::save()` sanitizes `challenge_html`, `solution_html`, `result_html` via `HtmlSanitizerService`, checks `portfolio.publish` when publishing, syncs `featured_media_id`, `seo_og_media_id`, and indexed `gallery_{i}` media IDs to `MediaUsageService`, logs activity `'portfolio'`, and forgets/dispatches sitemap.
- `StructuredDataService::forPortfolioProject()` emits `Schema::creativeWork()` + `Schema::breadcrumbList()`.
- Add `portfolio` to `NotReservedSlug` and `routes/web.php` catch-all exclusion.

- [ ] **Step 4: Run tests to verify they pass**

Run: `php artisan test --compact tests/Feature/Admin/PortfolioProjectManagementTest.php tests/Feature/Public/PortfolioPublicTest.php`
Expected: PASS.

- [ ] **Step 5: Format & Commit**

```bash
vendor/bin/pint --dirty --format agent
git add database/ app/ resources/ routes/ tests/Feature/Admin/PortfolioProjectManagementTest.php tests/Feature/Public/PortfolioPublicTest.php
git commit -m "feat(portfolio): add portfolio and case studies module with public views and SEO"
```

---

### Task 2: Portfolio Showcase Section di Page Builder

**Files:**
- Modify: `app/Support/PageSectionRegistry.php`
- Modify: `app/Services/Pages/SectionHydratorService.php`
- Create: `resources/views/admin/pages/sections/portfolio-showcase.blade.php`
- Create: `resources/views/components/sections/portfolio-showcase.blade.php`
- Test: `tests/Feature/Public/PortfolioSectionRenderTest.php`

**Interfaces:**
- Consumes: `PortfolioProject::published()`, `PageSectionRegistry`, `SectionHydratorService`
- Produces:
  - Registered section type `'portfolio_showcase'` in `PageSectionRegistry::all()` with defaults `['heading' => '', 'subheading' => '', 'mode' => 'featured', 'category_id' => null, 'limit' => 6, 'cta_label' => 'View All Projects', 'cta_url' => '/portfolio']`
  - `SectionHydratorService::hydrateDynamicData(Collection $sections): array` (batch-loads portfolio projects for `portfolio_showcase` sections without N+1)

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/Public/PortfolioSectionRenderTest.php`:
- `test_page_with_portfolio_showcase_section_renders_published_projects_without_lazy_loading()`: creates published page with `portfolio_showcase` section (`mode = featured`, `limit = 3`), creates 2 featured published projects + 1 draft project, visits page, asserts `200`, sees published titles, does not see draft title.

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact tests/Feature/Public/PortfolioSectionRenderTest.php`
Expected: FAIL (`portfolio_showcase` not registered).

- [ ] **Step 3: Register `portfolio_showcase` section and hydrate in `SectionHydratorService` + `Public\PageController`**

1. Register `'portfolio_showcase'` in `PageSectionRegistry::all()` and sanitize its fields (`heading`, `subheading`, `mode` in `['featured', 'latest', 'category']`, `category_id`, `limit` clamped 1..12, `cta_label`, `cta_url`).
2. Add `hydrateDynamicData(Collection $sections): array` on `SectionHydratorService` (and pass `$sectionData` from `Public\PageController::renderPage()`) to query `PortfolioProject::published()->with(['category:id,name,slug', 'featuredMedia.media'])` in a single query per section mode.
3. Build admin partial `resources/views/admin/pages/sections/portfolio-showcase.blade.php` and public component `resources/views/components/sections/portfolio-showcase.blade.php`.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --compact tests/Feature/Public/PortfolioSectionRenderTest.php`
Expected: PASS.

- [ ] **Step 5: Format & Commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Support/PageSectionRegistry.php app/Services/Pages/SectionHydratorService.php app/Http/Controllers/Public/PageController.php resources/views/admin/pages/sections/portfolio-showcase.blade.php resources/views/components/sections/portfolio-showcase.blade.php tests/Feature/Public/PortfolioSectionRenderTest.php
git commit -m "feat(pages): add portfolio_showcase section to page builder"
```

---

### Task 3: Team / Leadership Module (Backend, Admin CRUD, Public Page, JSON-LD)

**Files:**
- Create: `database/migrations/2026_12_04_100003_create_team_members_table.php`
- Create: `app/Models/TeamMember.php`
- Create: `database/factories/TeamMemberFactory.php`
- Create: `app/Policies/TeamMemberPolicy.php`
- Create: `app/Services/Team/TeamMemberService.php`
- Create: `app/Http/Requests/Admin/SaveTeamMemberRequest.php`
- Create: `app/Http/Controllers/Admin/TeamMemberController.php`
- Create: `app/Http/Controllers/Public/TeamController.php`
- Create: `resources/views/admin/team/index.blade.php`
- Create: `resources/views/admin/team/form.blade.php`
- Create: `resources/views/public/team/index.blade.php`
- Modify: `database/seeders/RolePermissionSeeder.php` (add `team.manage`)
- Modify: `app/Rules/NotReservedSlug.php` (add `'team'`)
- Modify: `app/Services/Seo/StructuredDataService.php` (add `forTeam(Collection $members): array`)
- Modify: `app/Services/Seo/SitemapGeneratorService.php` (include `/team` when active members exist)
- Modify: `routes/admin.php`, `routes/web.php`, `resources/views/components/admin/sidebar.blade.php`
- Test: `tests/Feature/Admin/TeamMemberManagementTest.php`
- Test: `tests/Feature/Public/TeamPublicTest.php`

**Interfaces:**
- Consumes: `MediaUsageService`, `StructuredDataService`, `SitemapGeneratorService`
- Produces:
  - `TeamMember` (`scopeActive`, `scopeLeadership`, `scopeOrdered`, relation `photoMedia`; casts `social_links: array`, `is_leadership: bool`, `is_active: bool`)
  - `TeamMemberService::save(array $data, User $actor, ?TeamMember $member = null): TeamMember`
  - `TeamMemberService::reorder(array $orderedIds, User $actor): void`
  - `TeamMemberService::delete(TeamMember $member, User $actor): void`
  - Public route `GET /team` (`public.team.index`)

- [ ] **Step 1: Write the failing tests**

Create `tests/Feature/Admin/TeamMemberManagementTest.php`:
- `test_admin_can_create_update_reorder_and_delete_team_member_with_media_usage()`
- `test_editor_without_team_manage_permission_is_forbidden()`

Create `tests/Feature/Public/TeamPublicTest.php`:
- `test_public_team_page_renders_only_active_members_in_sort_order_with_person_schema()`

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test --compact tests/Feature/Admin/TeamMemberManagementTest.php tests/Feature/Public/TeamPublicTest.php`
Expected: FAIL.

- [ ] **Step 3: Implement Team module end-to-end**

Schema `team_members`:
- `id`, `name`, `role_title`, `department` (nullable), `bio` (text nullable), `email` (nullable), `photo_media_id` (nullable FK `media_assets`), `social_links` (json nullable — `{linkedin, x, github, website}`), `is_leadership` (boolean default false), `is_active` (boolean default true), `sort_order` (unsignedInteger default 0), `timestamps`.

Key implementation points:
- `TeamMemberService::save()` validates/cleans social URLs, syncs `photo_media_id` via `MediaUsageService`, logs activity `'team'`.
- Admin index supports drag-and-drop SortableJS reorder via `PATCH /admin/team/reorder`.
- `StructuredDataService::forTeam()` emits `Person` schema items + `BreadcrumbList`.

- [ ] **Step 4: Run tests to verify they pass**

Run: `php artisan test --compact tests/Feature/Admin/TeamMemberManagementTest.php tests/Feature/Public/TeamPublicTest.php`
Expected: PASS.

- [ ] **Step 5: Format & Commit**

```bash
vendor/bin/pint --dirty --format agent
git add database/ app/ resources/ routes/ tests/Feature/Admin/TeamMemberManagementTest.php tests/Feature/Public/TeamPublicTest.php
git commit -m "feat(team): add team and leadership management module"
```

---

### Task 4: Team Grid Section di Page Builder

**Files:**
- Modify: `app/Support/PageSectionRegistry.php`
- Modify: `app/Services/Pages/SectionHydratorService.php`
- Create: `resources/views/admin/pages/sections/team-grid.blade.php`
- Create: `resources/views/components/sections/team-grid.blade.php`
- Test: `tests/Feature/Public/TeamSectionRenderTest.php`

**Interfaces:**
- Consumes: `TeamMember::active()->ordered()`, `PageSectionRegistry`, `SectionHydratorService::hydrateDynamicData()`
- Produces:
  - Registered section type `'team_grid'` with defaults `['heading' => '', 'subheading' => '', 'filter' => 'all', 'department' => '', 'limit' => 8, 'show_bio' => true, 'show_social' => true]`

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/Public/TeamSectionRenderTest.php`:
- `test_page_with_team_grid_section_renders_filtered_active_members_without_n_plus_1()`: tests `filter = leadership` renders leadership members only and hides inactive members.

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact tests/Feature/Public/TeamSectionRenderTest.php`
Expected: FAIL.

- [ ] **Step 3: Register `team_grid`, extend `SectionHydratorService::hydrateDynamicData()`, and create Blade views**

1. Register `'team_grid'` in `PageSectionRegistry::all()` with sanitization for `filter` (`all`, `leadership`, `department`), `department`, `limit` (1..24), booleans `show_bio`, `show_social`.
2. Hydrate `TeamMember::active()->ordered()->with('photoMedia.media')` inside `SectionHydratorService::hydrateDynamicData()`.
3. Create admin partial and public Blade component.

- [ ] **Step 4: Run tests & Fase 2 Quality Gate**

Run:
```bash
php artisan test --compact tests/Feature/Admin/PortfolioProjectManagementTest.php tests/Feature/Public/PortfolioPublicTest.php tests/Feature/Public/PortfolioSectionRenderTest.php tests/Feature/Admin/TeamMemberManagementTest.php tests/Feature/Public/TeamPublicTest.php tests/Feature/Public/TeamSectionRenderTest.php
vendor/bin/pint --dirty --format agent
vendor/bin/phpstan analyse
```
Expected: All PASS, Pint clean, PHPStan 0 errors.

- [ ] **Step 5: Commit**

```bash
git add app/Support/PageSectionRegistry.php app/Services/Pages/SectionHydratorService.php resources/views/admin/pages/sections/team-grid.blade.php resources/views/components/sections/team-grid.blade.php tests/Feature/Public/TeamSectionRenderTest.php
git commit -m "feat(pages): add team_grid section to page builder"
```
