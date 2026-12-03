# Fase 3: Pages Management & Section-Based Page Builder — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use `superpowers:subagent-driven-development` (recommended) or `superpowers:executing-plans` to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Membangun manajemen Halaman dinamis (`Pages`) lengkap dengan *reserved slug guard*, hierarki *parent-child*, penanda *Homepage* atomik, *Draft Preview Signed URL*, `PageSectionRegistry` untuk 11 tipe section kanonis, editor 2-kolom dengan drag-and-drop `sortablejs`, dan sinkronisasi `media_usages` dari JSON sections.

**Architecture:** `PageSectionRegistry` bertindak sebagai satu-satunya *whitelist* dan penyedia skema validasi + ekstraktor media ID untuk 11 tipe section. `PageEditorService` menyimpan `Page`, `PageSection[]` (dengan `spatie/eloquent-sortable`), sanitasi HTML pada field rich text section (`about.content_html`, `faq.items.*.answer_html`), dan sinkronisasi `MediaUsageService` dalam satu `DB::transaction()`.

**Tech Stack:** `spatie/eloquent-sortable`, `staudenmeir/laravel-adjacency-list`, `spatie/laravel-sluggable`, `sortablejs`, Alpine.js v3.

**Spec:** [docs/PRD-Laravel-Company-Profile-CMS.md](../../../PRD-Laravel-Company-Profile-CMS.md) (Bagian 6.4, 6.5, 7.2, 8.1, 8.2, 9.2, 10.3, 12.2) & [docs/design/cms-dashboard-uiux-spec.md](../../../design/cms-dashboard-uiux-spec.md) (§3.3) · **Master Plan:** [00-master-plan.md](./00-master-plan.md)

---

## Global Constraints
Ikuti seluruh Global Constraints pada [00-master-plan.md](./00-master-plan.md), khususnya 11 kode section kanonis:
`hero`, `about`, `services`, `features`, `statistics`, `testimonials`, `clients_partners`, `gallery`, `faq`, `cta`, `contact`.

## Review Focus (Fase 3)
- Slug root yang termasuk *reserved slugs* (`admin`, `login`, `blog`, `preview`, `sitemap.xml`, `robots.txt`, `api`, dll.) wajib ditolak (`PAGE-04`).
- Halaman yang menjadi *Homepage* aktif tidak boleh dihapus sebelum *Homepage* dipindahkan ke halaman lain (`PAGE-02`), dan halaman berstatus `draft` tidak boleh ditandai sebagai *Homepage* (`PAGE-05`).
- Parent page tidak boleh menunjuk dirinya sendiri atau turunannya (mencegah *circular parent reference*, `PAGE-08`).
- Tipe section di luar whitelist `PageSectionRegistry` wajib ditolak saat validasi (`SECT-07`).
- Semua `*_media_id` di dalam JSON `page_sections.content` (termasuk nested `items[]`) wajib tersinkronisasi ke `media_usages` (`MEDIA-07`).

---

### Task 3.1: `pages` & `page_sections` Migrations, Models, `NotReservedSlug` Rule & `PagePolicy`

**Files:**
- Create: `database/migrations/XXXX_create_pages_table.php`, `database/migrations/XXXX_create_page_sections_table.php`
- Create: `app/Models/Page.php`, `app/Models/PageSection.php`
- Create: `database/factories/PageFactory.php`, `database/factories/PageSectionFactory.php`
- Create: `app/Rules/NotReservedSlug.php`, `app/Policies/PagePolicy.php`
- Test: `tests/Unit/NotReservedSlugTest.php`, `tests/Unit/PageModelTest.php`

**Interfaces:**
- Consumes: `ContentStatus`, `User`
- Produces:
  - `Page` (`HasSlug`, `HasRecursiveRelationships`, `SoftDeletes`, `scopePublished()`, `scopeHomepage()`, relasi `sections()`, `activeSections()`, `creator()`, `updater()`)
  - `PageSection` (`Sortable` / `SortableTrait` grouped by `page_id`, casts `content => 'array'`, `is_active => 'boolean'`)
  - `NotReservedSlug` (validates against exact 19 reserved slugs from PRD 10.3).

- [ ] **Step 1: Install `spatie/eloquent-sortable` & `sortablejs`**
  Run:
  ```bash
  composer require spatie/eloquent-sortable
  npm install sortablejs
  ```

- [ ] **Step 2: Write failing unit tests in `tests/Unit/NotReservedSlugTest.php` and `tests/Unit/PageModelTest.php`**
  Verifikasi seluruh 19 reserved slugs ditolak (case-insensitive), slug normal lulus, dan `Page::published()` mengecualikan `draft` serta `published_at > now()`.

- [ ] **Step 3: Run tests to verify failure**
  Run: `php artisan test tests/Unit/NotReservedSlugTest.php tests/Unit/PageModelTest.php`
  Expected: FAIL.

- [ ] **Step 4: Implement migrations, models, factories, `NotReservedSlug`, and `PagePolicy`**
  - Tambah composite index `(page_id, is_active, sort_order)` pada `page_sections`.

- [ ] **Step 5: Run tests & PHPStan**
  Run: `php artisan test tests/Unit/NotReservedSlugTest.php tests/Unit/PageModelTest.php && vendor/bin/phpstan analyse`
  Expected: PASS.

- [ ] **Step 6: Commit**
  `git commit -m "feat(pages): add pages and page_sections schema, models, and reserved slug rule"`

---

### Task 3.2: `PageSectionRegistry` (11 Canonical Section Types, Validation Rules & Media Extractor)

**Files:**
- Create: `app/Support/PageSectionRegistry.php`
- Test: `tests/Unit/PageSectionRegistryTest.php`

**Interfaces:**
- Consumes: `HtmlSanitizerService`
- Produces:
  - `PageSectionRegistry::all(): array` (metadata label, deskripsi, ikon Lucide, view publik, form partial admin, default payload untuk semua 11 tipe)
  - `PageSectionRegistry::isRegistered(string $type): bool`
  - `PageSectionRegistry::resolvePublicView(string $type): ?string` (mengembalikan `null` jika tidak terdaftar — zero dynamic view injection)
  - `PageSectionRegistry::resolveAdminPartial(string $type): ?string`
  - `PageSectionRegistry::rulesFor(string $type, string $prefix = 'content'): array` (aturan validasi exact PRD 6.5 termasuk `https://` validation untuk `contact.map_embed_url`)
  - `PageSectionRegistry::sanitizeContent(string $type, array $content): array` (membersihkan `about.content_html` dan `faq.items.*.answer_html` lewat `HtmlSanitizerService`)
  - `PageSectionRegistry::extractMediaUsages(string $type, array $content): array` (mengembalikan `field_key => media_asset_id` untuk `background_media_id`, `media_id`, `items.*.media_id`, `items.*.avatar_media_id`, `items.*.logo_media_id`)

- [ ] **Step 1: Write failing unit tests in `tests/Unit/PageSectionRegistryTest.php`**
  Test cases:
  1. `test_registers_exact_11_canonical_section_types()`
  2. `test_returns_null_for_unregistered_or_traversal_section_type()` (`../../etc/passwd`, `unknown`)
  3. `test_validates_required_fields_for_each_of_the_11_section_types()`
  4. `test_sanitizes_html_in_about_and_faq_sections()`
  5. `test_extracts_nested_media_asset_ids_from_hero_services_testimonials_clients_and_gallery()`

- [ ] **Step 2: Run test to verify failure**
  Run: `php artisan test tests/Unit/PageSectionRegistryTest.php`
  Expected: FAIL.

- [ ] **Step 3: Implement `PageSectionRegistry`**

- [ ] **Step 4: Run tests & PHPStan**
  Run: `php artisan test tests/Unit/PageSectionRegistryTest.php && vendor/bin/phpstan analyse`
  Expected: PASS.

- [ ] **Step 5: Commit**
  `git commit -m "feat(sections): add PageSectionRegistry with 11 canonical schemas, sanitizer, and media extractor"`

---

### Task 3.3: `PageEditorService`, Pages CRUD Controller & Signed Draft Preview

**Files:**
- Create: `app/Services/Pages/PageEditorService.php`
- Create: `app/Http/Controllers/Admin/PageController.php`
- Create: `app/Http/Requests/Admin/StorePageRequest.php`, `app/Http/Requests/Admin/UpdatePageRequest.php`
- Modify: `routes/admin.php`
- Test: `tests/Feature/Admin/PageManagementTest.php`

**Interfaces:**
- Consumes: `Page`, `PageSection`, `PageSectionRegistry`, `MediaUsageService`, `NotReservedSlug`, `PagePolicy`
- Produces:
  - `PageEditorService::save(array $data, User $actor, ?Page $page = null): Page` (atomic transaction: simpan page, toggle `is_homepage` tunggal, sync sections dengan `sort_order` berurutan, sanitasi konten, sync `media_usages` per `PageSection`, catat activity log)
  - `PageEditorService::delete(Page $page, User $actor): void` (tolak jika `is_homepage === true`, bersihkan `media_usages` milik sections-nya)
  - `PageEditorService::generatePreviewUrl(Page $page): string` (`URL::temporarySignedRoute('public.pages.preview', now()->addMinutes(60), ['page' => $page])`)
  - Routes: resource `/admin/pages` + `POST /admin/pages/{page}/preview-link`.

- [ ] **Step 1: Write failing feature tests in `tests/Feature/Admin/PageManagementTest.php`**
  Test cases:
  1. `test_creates_page_with_ordered_sections_and_syncs_media_usages()`
  2. `test_rejects_reserved_slug_and_circular_parent_reference()` (`PAGE-04`, `PAGE-08`)
  3. `test_setting_new_homepage_unsets_previous_homepage_atomically()` (`PAGE-05`)
  4. `test_cannot_set_draft_page_as_homepage_or_delete_active_homepage()` (`PAGE-02`, `PAGE-05`)
  5. `test_rejects_unregistered_section_type_payload()` (`SECT-07`)
  6. `test_generates_temporary_signed_preview_url_for_draft_page()` (`PAGE-09`)
  7. `test_editor_without_publish_permission_cannot_publish_or_delete_page()` (`403`)

- [ ] **Step 2: Run test to verify failure**
  Run: `php artisan test tests/Feature/Admin/PageManagementTest.php`
  Expected: FAIL.

- [ ] **Step 3: Implement `PageEditorService`, Form Requests (dynamic section rules), and `PageController`**

- [ ] **Step 4: Run tests & PHPStan**
  Run: `php artisan test tests/Feature/Admin/PageManagementTest.php && vendor/bin/phpstan analyse`
  Expected: PASS.

- [ ] **Step 5: Commit**
  `git commit -m "feat(pages): add PageEditorService, atomic homepage toggle, and signed preview URLs"`

---

### Task 3.4: Pages Table UI & 2-Column Section-Based Page Editor (11 Admin Form Partials + SortableJS)

**Files:**
- Create: `resources/views/admin/pages/index.blade.php` (mengacu `cms-03-pages-table-figma.svg`)
- Create: `resources/views/admin/pages/form.blade.php` (mengacu `cms-02-page-editor-figma.svg` — 2/3 Section Stack + 1/3 Publishing/Attributes/SEO)
- Create: `resources/views/admin/pages/sections/{hero,about,services,features,statistics,testimonials,clients-partners,gallery,faq,cta,contact}.blade.php` (11 partials)
- Create: `resources/js/admin/page-editor.js` (Alpine state, `sortablejs` drag-and-drop, add/duplicate/remove/toggle section, repeatable items, `beforeunload` unsaved changes guard)
- Modify: `resources/js/admin/app.js`
- Test: `tests/Feature/Admin/PageEditorViewTest.php`

**Interfaces:**
- Consumes: `PageSectionRegistry`, `<x-admin.media-picker>`, `<x-admin.rich-editor>`
- Produces:
  - Halaman `/admin/pages`, `/admin/pages/create`, `/admin/pages/{page}/edit` siap pakai dengan semua 11 form section & preservation `old()` saat validasi gagal.

- [ ] **Step 1: Write failing feature tests in `tests/Feature/Admin/PageEditorViewTest.php`**
  Test cases:
  1. `test_pages_index_renders_status_filter_pills_and_homepage_badge()`
  2. `test_page_editor_renders_all_11_section_types_in_picker_modal_and_existing_sections_in_order()`
  3. `test_validation_error_preserves_old_section_inputs()` (`PRD 9.3`)

- [ ] **Step 2: Run test to verify failure**
  Run: `php artisan test tests/Feature/Admin/PageEditorViewTest.php`
  Expected: FAIL.

- [ ] **Step 3: Implement Pages Index, 2-Column Page Editor, 11 Section Admin Partials, and `page-editor.js`**

- [ ] **Step 4: Build assets & run full Phase 3 verification gate**
  Run: `npm run build && php artisan test && vendor/bin/pint --test && vendor/bin/phpstan analyse`
  Expected: 100% PASS.

- [ ] **Step 5: Commit**
  `git commit -m "feat(page-editor-ui): add 2-column page editor, 11 section partials, and SortableJS reordering"`
