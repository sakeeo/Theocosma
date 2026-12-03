# Fase 2: Media Vault, Rich Text Pipeline, Categories & Blog Posts — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use `superpowers:subagent-driven-development` (recommended) or `superpowers:executing-plans` to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Membangun *Centralized Media Library* reusable (`MediaAsset` + WebP conversions + SVG sanitizer + `media_usages` guard + Alpine Media Picker Modal), komponen *Rich Text Editor* Tiptap dengan sanitasi server-side `stevebauman/purify`, manajemen Kategori berjenjang, dan CRUD Artikel Blog.

**Architecture:** `MediaAsset` mengimplementasikan `HasMedia` (`spatie/laravel-medialibrary`) sehingga satu file bisa dipakai di banyak tempat. `MediaUsageService` menyinkronkan referensi media ke tabel `media_usages` dengan FK `ON DELETE RESTRICT` dan pesan error informatif. Artikel (`Post`) dan Kategori (`Category`) memakai `spatie/laravel-sluggable`, `staudenmeir/laravel-adjacency-list`, dan `spatie/laravel-query-builder`.

**Tech Stack:** `spatie/laravel-medialibrary`, `enshrined/svg-sanitize`, `stevebauman/purify`, `spatie/laravel-sluggable`, `staudenmeir/laravel-adjacency-list`, `spatie/laravel-query-builder`, `@tiptap/*`.

**Spec:** [docs/PRD-Laravel-Company-Profile-CMS.md](../../../PRD-Laravel-Company-Profile-CMS.md) (Bagian 5.3, 6.6–6.9, 7.2, 9.3, 12.3–12.5) · **Master Plan:** [00-master-plan.md](./00-master-plan.md)

---

## Global Constraints
Ikuti seluruh Global Constraints pada [00-master-plan.md](./00-master-plan.md).

## Review Focus (Fase 2)
- Upload file `.php`/`.exe` (atau file `.jpg` palsu berisi script PHP) wajib ditolak berdasarkan real MIME type & ukuran > 5 MB (`MEDIA-02`).
- Upload SVG oleh role `Editor` ditolak (`403`), sedangkan oleh `Admin`/`Super Admin` wajib melewati `enshrined/svg-sanitize` sehingga tag `<script>`/`onload` terhapus (`MEDIA-03`).
- Menghapus `MediaAsset` yang dipakai oleh `Post::featured_media_id` atau `Settings` wajib ditolak dan menampilkan daftar pemakainya (`MEDIA-08`).
- Payload XSS `<script>alert(1)</script>` dan `<img src=x onerror=alert(1)>` pada `Post::content` wajib bersih setelah disimpan (`RTE-04`), dan link `target="_blank"` otomatis mendapat `rel="noopener noreferrer"` (`RTE-05`).
- Menghapus kategori yang masih punya artikel menetapkan `category_id = null` dengan pemberitahuan jelas (`CAT-03`).

---

### Task 2.1: Media Vault (`MediaAsset`, WebP Conversions, SVG Sanitizer & `MediaUsageService`)

**Files:**
- Create: `database/migrations/XXXX_create_media_assets_table.php`, `database/migrations/XXXX_create_media_usages_table.php`
- Create: `app/Models/MediaAsset.php`, `app/Models/MediaUsage.php`
- Create: `app/Services/Media/SvgSanitizerService.php`, `app/Services/Media/MediaVaultService.php`, `app/Services/Media/MediaUsageService.php`
- Create: `app/Policies/MediaAssetPolicy.php`
- Create: `database/factories/MediaAssetFactory.php`
- Test: `tests/Feature/Admin/MediaVaultServiceTest.php`

**Interfaces:**
- Consumes: `User` (Fase 1)
- Produces:
  - `MediaAsset` (`HasMedia`, conversions: `thumb` 300px, `medium` 800px, `large` 1600px, `og` 1200x630px WebP)
  - `MediaVaultService::upload(UploadedFile $file, User $uploader, array $meta = []): MediaAsset`
  - `MediaVaultService::delete(MediaAsset $asset): void` (throws `DomainException` / `ValidationException` dengan daftar usage jika masih terpakai)
  - `MediaUsageService::sync(string $usableType, int $usableId, array $usages): void` (`$usages` = `array<string, int|null>` map `field_key => media_asset_id`)
  - `MediaUsageService::getUsages(MediaAsset $asset): Collection`

- [ ] **Step 1: Install Media & SVG packages**
  Run:
  ```bash
  composer require spatie/laravel-medialibrary enshrined/svg-sanitize
  php artisan vendor:publish --provider="Spatie\MediaLibrary\MediaLibraryServiceProvider" --tag="medialibrary-migrations"
  php artisan vendor:publish --provider="Spatie\MediaLibrary\MediaLibraryServiceProvider" --tag="medialibrary-config"
  ```

- [ ] **Step 2: Write failing tests in `tests/Feature/Admin/MediaVaultServiceTest.php`**
  Test cases:
  1. `test_uploads_valid_image_records_dimensions_and_registers_conversions()`
  2. `test_rejects_disallowed_mime_type_and_oversized_file()` (`MEDIA-02`)
  3. `test_sanitizes_svg_and_restricts_svg_upload_to_admin_or_super_admin()` (`MEDIA-03`)
  4. `test_blocks_deleting_media_asset_that_has_active_usages_and_returns_usage_list()` (`MEDIA-07`, `MEDIA-08`)
  5. `test_allows_deleting_media_asset_once_usages_are_cleared()`

- [ ] **Step 3: Run test to verify failure**
  Run: `php artisan test tests/Feature/Admin/MediaVaultServiceTest.php`
  Expected: FAIL.

- [ ] **Step 4: Implement migrations, models, conversions, SVG sanitizer, `MediaVaultService`, `MediaUsageService`, and `MediaAssetPolicy`**
  - Pastikan `media_usages.media_asset_id` menggunakan `foreignId()->constrained('media_assets')->restrictOnDelete()` dan composite index `(usable_type, usable_id)`.
  - Hubungkan juga sinkronisasi `MediaUsageService` ke `SettingsController` (Fase 1) untuk `logo_media_id`, `logo_dark_media_id`, `favicon_media_id`, dan `default_og_media_id`.

- [ ] **Step 5: Run tests & PHPStan**
  Run: `php artisan test tests/Feature/Admin/MediaVaultServiceTest.php && vendor/bin/phpstan analyse`
  Expected: PASS.

- [ ] **Step 6: Commit**
  `git commit -m "feat(media): add MediaAsset vault, WebP conversions, SVG sanitizer, and usage tracking"`

---

### Task 2.2: Media Library Admin UI & Alpine Media Picker Modal

**Files:**
- Create: `app/Http/Controllers/Admin/MediaController.php`
- Create: `app/Http/Requests/Admin/MediaUploadRequest.php`, `app/Http/Requests/Admin/UpdateMediaRequest.php`
- Create: `resources/views/admin/media/index.blade.php`
- Create: `resources/views/components/admin/media-picker.blade.php`, `resources/js/admin/media-picker.js`
- Modify: `routes/admin.php`, `resources/js/admin/app.js`
- Test: `tests/Feature/Admin/MediaLibraryControllerTest.php`

**Interfaces:**
- Consumes: `MediaVaultService`, `MediaUsageService`, `MediaAssetPolicy`
- Produces:
  - Routes: `GET/POST /admin/media`, `PATCH/DELETE /admin/media/{mediaAsset}`, `GET /admin/media/picker` (JSON paginated grid + search by title/alt_text)
  - Blade Component: `<x-admin.media-picker name="featured_media_id" :value="$assetId" />` (pilih media existing atau upload baru via `fetch` tanpa reload halaman editor).

- [ ] **Step 1: Write failing feature tests in `tests/Feature/Admin/MediaLibraryControllerTest.php`**
  Test cases:
  1. `test_authorized_user_can_view_search_upload_and_update_alt_text_in_media_library()` (`MEDIA-05`, `MEDIA-06`)
  2. `test_picker_endpoint_returns_json_items_with_thumb_url_and_usage_count()` (`MEDIA-01`)
  3. `test_editor_cannot_delete_media_asset()` (`media.delete` -> `403`)
  4. `test_deleting_in_use_media_returns_error_message_with_usage_locations()` (`MEDIA-08`)

- [ ] **Step 2: Run test to verify failure**
  Run: `php artisan test tests/Feature/Admin/MediaLibraryControllerTest.php`
  Expected: FAIL.

- [ ] **Step 3: Implement `MediaController`, Form Requests, Grid + Inspector UI (mengacu `cms-04-media-library-figma.svg`), and Alpine `<x-admin.media-picker>`**

- [ ] **Step 4: Build assets & run tests**
  Run: `npm run build && php artisan test tests/Feature/Admin/MediaLibraryControllerTest.php && vendor/bin/phpstan analyse`
  Expected: PASS.

- [ ] **Step 5: Commit**
  `git commit -m "feat(media-ui): add media library grid, inspector, and Alpine media picker modal"`

---

### Task 2.3: Tiptap Rich Text Component & Server-Side HTML Purifier (`RTE`)

**Files:**
- Create: `config/purify.php`, `app/Services/Content/HtmlSanitizerService.php`
- Create: `resources/js/admin/rich-editor.js`, `resources/views/components/admin/rich-editor.blade.php`
- Modify: `resources/js/admin/app.js`
- Test: `tests/Unit/HtmlSanitizerServiceTest.php`

**Interfaces:**
- Consumes: `<x-admin.media-picker>` (untuk sisip gambar ke artikel)
- Produces:
  - `HtmlSanitizerService::clean(?string $html): string` (whitelist: `p, h2, h3, h4, strong, em, u, ul, ol, li, a[href|target|rel], blockquote, img[src|alt|width|height]`, auto-inject `rel="noopener noreferrer"` pada `target="_blank"`)
  - Blade Component: `<x-admin.rich-editor name="content" :value="old('content', $post->content)" />`

- [ ] **Step 1: Install `stevebauman/purify` & Tiptap NPM packages**
  Run:
  ```bash
  composer require stevebauman/purify
  php artisan vendor:publish --provider="Stevebauman\Purify\PurifyServiceProvider"
  npm install @tiptap/core @tiptap/starter-kit @tiptap/extension-link @tiptap/extension-underline @tiptap/extension-image
  ```

- [ ] **Step 2: Write failing unit tests in `tests/Unit/HtmlSanitizerServiceTest.php`**
  Test cases:
  1. `test_strips_script_tags_and_inline_event_handlers()` (`<script>alert(1)</script>`, `<img src=x onerror=alert(1)>`)
  2. `test_strips_javascript_uris_from_links()`
  3. `test_preserves_whitelisted_formatting_tags()` (`h2-h4`, `strong`, `em`, `u`, `ul/ol/li`, `blockquote`, `img`)
  4. `test_adds_noopener_noreferrer_to_blank_target_links()` (`RTE-05`)

- [ ] **Step 3: Run test to verify failure**
  Run: `php artisan test tests/Unit/HtmlSanitizerServiceTest.php`
  Expected: FAIL.

- [ ] **Step 4: Configure `config/purify.php`, implement `HtmlSanitizerService`, and build Tiptap Alpine component**

- [ ] **Step 5: Build assets & run tests**
  Run: `npm run build && php artisan test tests/Unit/HtmlSanitizerServiceTest.php && vendor/bin/phpstan analyse`
  Expected: PASS.

- [ ] **Step 6: Commit**
  `git commit -m "feat(rte): add Tiptap rich text component and HTMLPurifier sanitizer service"`

---

### Task 2.4: Hierarchical Categories (`CAT`) & Blog Posts CRUD (`BLOG`)

**Files:**
- Create: `database/migrations/XXXX_create_categories_table.php`, `database/migrations/XXXX_create_posts_table.php`
- Create: `app/Models/Category.php`, `app/Models/Post.php`
- Create: `database/factories/CategoryFactory.php`, `database/factories/PostFactory.php`
- Create: `app/Policies/CategoryPolicy.php`, `app/Policies/PostPolicy.php`
- Create: `app/Services/Blog/PostService.php`
- Create: `app/Http/Controllers/Admin/CategoryController.php`, `app/Http/Controllers/Admin/PostController.php`
- Create: `app/Http/Requests/Admin/StoreCategoryRequest.php`, `app/Http/Requests/Admin/UpdateCategoryRequest.php`, `app/Http/Requests/Admin/StorePostRequest.php`, `app/Http/Requests/Admin/UpdatePostRequest.php`
- Create: `resources/views/admin/categories/index.blade.php`, `resources/views/admin/categories/form.blade.php`, `resources/views/admin/posts/index.blade.php`, `resources/views/admin/posts/form.blade.php`
- Modify: `routes/admin.php`
- Test: `tests/Feature/Admin/CategoryAndPostCrudTest.php`

**Interfaces:**
- Consumes: `MediaUsageService`, `HtmlSanitizerService`, `ContentStatus`, `<x-admin.rich-editor>`, `<x-admin.media-picker>`
- Produces:
  - `Category` (`HasSlug`, `HasRecursiveRelationships`)
  - `Post` (`HasSlug`, `SoftDeletes`, `scopePublished()`, relasi `author`, `category`, `featuredMedia`)
  - `PostService::save(array $data, User $actor, ?Post $post = null): Post` (sanitasi HTML, transaksi DB, sync `media_usages` untuk `featured_media_id`, catat activity log).

- [ ] **Step 1: Install Sluggable, Adjacency List & Query Builder packages**
  Run:
  ```bash
  composer require spatie/laravel-sluggable staudenmeir/laravel-adjacency-list spatie/laravel-query-builder
  ```

- [ ] **Step 2: Write failing feature tests in `tests/Feature/Admin/CategoryAndPostCrudTest.php`**
  Test cases:
  1. `test_can_create_nested_category_with_auto_unique_slug_and_rejects_circular_parent()` (`CAT-01`, `CAT-02`)
  2. `test_deleting_category_nullifies_posts_category_id_with_notice()` (`CAT-03`)
  3. `test_post_creation_sanitizes_xss_syncs_featured_media_usage_and_generates_slug()` (`BLOG-01..04`, `RTE-04`)
  4. `test_editor_without_publish_permission_cannot_publish_or_delete_post()` (`403`)
  5. `test_admin_posts_index_filters_by_status_category_and_search_via_query_builder()`

- [ ] **Step 3: Run test to verify failure**
  Run: `php artisan test tests/Feature/Admin/CategoryAndPostCrudTest.php`
  Expected: FAIL.

- [ ] **Step 4: Implement migrations, models, policies, `PostService`, controllers, requests, and admin views**
  - Konfigurasikan `spatie/laravel-sluggable` dengan `doNotGenerateSlugsOnUpdate()` agar slug post yang sudah terbit tidak berubah diam-diam.

- [ ] **Step 5: Run full Phase 2 verification gate**
  Run: `php artisan test && vendor/bin/pint --test && vendor/bin/phpstan analyse`
  Expected: 100% PASS.

- [ ] **Step 6: Commit**
  `git commit -m "feat(blog): add hierarchical categories and blog post CRUD with media usage sync"`
