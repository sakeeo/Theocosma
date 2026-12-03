# Fase 1 — Editor UX & Contact Auto-Reply Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use `superpowers:subagent-driven-development` (recommended) or `superpowers:executing-plans` to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Melengkapi pengalaman editor CMS (Signed Draft Preview untuk Blog Post, Duplicate Page & Duplicate Section) serta menambahkan Auto-Reply email ke pengirim pesan Contact.

**Architecture:** Memanfaatkan pola yang sudah ada di codebase — `URL::temporarySignedRoute()` seperti di `PageEditorService`, transaksi DB + `MediaUsageService::sync()` untuk kloning halaman/section, serta `ShouldQueue` Notification + toggle di `CompanySettings` untuk auto-reply contact.

**Tech Stack:** Laravel 13, PHPUnit 12, Alpine.js v3, Spatie Laravel Settings, Laravel Notifications (Queued), Laravel Pint, Larastan.

**Spec / Roadmap:** [00-master-roadmap.md](./00-master-roadmap.md)

## Global Constraints

- Ikuti seluruh Global Constraints pada [00-master-roadmap.md](./00-master-roadmap.md).
- Semua test ditulis menggunakan gaya PHPUnit (`Tests\TestCase`, `RefreshDatabase`) sesuai konvensi `tests/Feature/`.
- Setelah selesai setiap perubahan PHP, jalankan `vendor/bin/pint --dirty --format agent`.

## Review Focus

- **Signed Preview Post Expired / Tampered:** Request ke `/preview/posts/{post}` tanpa signature valid atau sudah kedaluwarsa wajib mengembalikan HTTP `403`, dan preview tidak boleh muncul di sitemap atau index blog publik.
- **Duplicate Homepage Safety:** Mengkloning halaman yang memiliki `is_homepage = true` wajib menghasilkan halaman baru dengan `is_homepage = false`, `status = ContentStatus::Draft`, `published_at = null`, dan slug unik baru.
- **MediaUsage Integrity Saat Duplicate:** Setiap `PageSection` hasil kloning wajib memiliki entri `media_usages` sendiri agar penghapusan halaman asal tidak membebaskan media yang masih dipakai halaman kloning.
- **Auto-Reply Toggle & Queue Isolation:** Auto-reply tidak boleh dikirim jika dinonaktifkan di `CompanySettings`, dan harus di-queue agar tidak memperlambat response form publik.
- **Authorization Duplicate Page:** Hanya user dengan izin `pages.create` (dan `pages.update` untuk membaca source) yang boleh memanggil endpoint `POST /admin/pages/{page}/duplicate`.

---

### Task 1: Blog Post Draft Preview (Signed URL)

**Files:**
- Modify: `app/Services/Blog/PostService.php`
- Modify: `app/Http/Controllers/Admin/PostController.php`
- Modify: `app/Http/Controllers/Public/BlogController.php`
- Modify: `routes/admin.php`
- Modify: `routes/web.php`
- Modify: `resources/views/admin/posts/form.blade.php`
- Modify: `resources/views/public/blog/show.blade.php`
- Test: `tests/Feature/Admin/PostPreviewTest.php`

**Interfaces:**
- Consumes: `App\Models\Post`, `App\Services\Seo\StructuredDataService::forPost(Post $post)`
- Produces:
  - `PostService::generatePreviewUrl(Post $post, int $ttlMinutes = 60): array` (`array{preview_url: string, expires_at: string}`)
  - Route `POST /admin/posts/{post}/preview-link` (`admin.posts.preview-link`)
  - Route `GET /preview/posts/{post}` (`public.posts.preview`, middleware `signed`)

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/Admin/PostPreviewTest.php` with tests:
- `test_editor_can_generate_signed_preview_url_for_draft_post()`: authenticates Editor, calls `POST route('admin.posts.preview-link', $post)`, asserts `200` JSON with `preview_url` & `expires_at`, visits `preview_url` as guest, asserts `200` and sees draft title + preview banner text.
- `test_unsigned_or_expired_post_preview_url_returns_403()`: calls `GET route('public.posts.preview', $post)` without signature and with expired timestamp, asserts `403`.
- `test_draft_post_remains_404_on_normal_blog_route()`: calls `GET route('public.blog.show', $post->slug)`, asserts `404`.

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact tests/Feature/Admin/PostPreviewTest.php`
Expected: FAIL (route `admin.posts.preview-link` / `public.posts.preview` not defined).

- [ ] **Step 3: Implement signed preview in service, controllers, routes, and views**

1. Add `generatePreviewUrl(Post $post, int $ttlMinutes = 60): array` to `app/Services/Blog/PostService.php` mirroring `PageEditorService::generatePreviewUrl()`.
2. Add `previewLink(Post $post): JsonResponse` to `app/Http/Controllers/Admin/PostController.php` (authorize `update` on `$post`, return JSON).
3. Add `preview(Post $post): View` to `app/Http/Controllers/Public/BlogController.php` loading `['category:id,name,slug', 'author:id,name', 'featuredMedia.media', 'seo']`, passing `'isPreview' => true` to `public.blog.show`.
4. Register `POST posts/{post}/preview-link` in `routes/admin.php` and `GET /preview/posts/{post}` (`middleware('signed')`) in `routes/web.php`.
5. Add "Preview Draft" button (Alpine fetch + copy/open link) in `resources/views/admin/posts/form.blade.php` (for existing posts) and preview banner (`@if(!empty($isPreview))`) in `resources/views/public/blog/show.blade.php`.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --compact tests/Feature/Admin/PostPreviewTest.php`
Expected: PASS (3 tests passing).

- [ ] **Step 5: Format & Commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Services/Blog/PostService.php app/Http/Controllers/Admin/PostController.php app/Http/Controllers/Public/BlogController.php routes/admin.php routes/web.php resources/views/admin/posts/form.blade.php resources/views/public/blog/show.blade.php tests/Feature/Admin/PostPreviewTest.php
git commit -m "feat(blog): add signed URL draft preview for posts"
```

---

### Task 2: Duplicate Page & Duplicate Section

**Files:**
- Modify: `app/Services/Pages/PageEditorService.php`
- Modify: `app/Http/Controllers/Admin/PageController.php`
- Modify: `routes/admin.php`
- Modify: `resources/views/admin/pages/index.blade.php`
- Modify: `resources/views/admin/pages/form.blade.php`
- Test: `tests/Feature/Admin/PageDuplicateTest.php`

**Interfaces:**
- Consumes: `PageEditorService`, `PageSectionRegistry::extractMediaUsages()`, `MediaUsageService::sync()`
- Produces:
  - `PageEditorService::duplicate(Page $page, User $actor): Page`
  - Route `POST /admin/pages/{page}/duplicate` (`admin.pages.duplicate`)
  - Alpine method `duplicateSection(index)` inside Page Builder in `resources/views/admin/pages/form.blade.php`

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/Admin/PageDuplicateTest.php` with tests:
- `test_admin_can_duplicate_page_with_sections_seo_and_media_usages()`: creates published Homepage with 2 sections referencing `MediaAsset` + SEO record; posts to `route('admin.pages.duplicate', $page)`; asserts redirect to `admin.pages.edit` of the new page; asserts new page has `status === ContentStatus::Draft`, `is_homepage === false`, `published_at === null`, unique slug (`{$slug}-copy` or suffixed), title suffixed with ` (Copy)`, 2 cloned sections with same `type`/`content`/`sort_order`, cloned SEO row, and `media_usages` entries for the cloned section IDs.
- `test_user_without_pages_create_permission_cannot_duplicate_page()`: asserts `403`.
- `test_activity_log_records_page_duplication()`: asserts activity log entry `duplicated` on the new page with `source_page_id`.

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact tests/Feature/Admin/PageDuplicateTest.php`
Expected: FAIL (route `admin.pages.duplicate` not defined).

- [ ] **Step 3: Implement `PageEditorService::duplicate()`, controller action, and Alpine `duplicateSection()`**

1. In `app/Services/Pages/PageEditorService.php`, implement `public function duplicate(Page $page, User $actor): Page` inside `DB::transaction()`:
   - Replicate `$page` with `title = $page->title . ' (Copy)'`, `slug = null` (let `spatie/laravel-sluggable` generate unique slug), `status = ContentStatus::Draft`, `is_homepage = false`, `published_at = null`, `created_by = $actor->id`, `updated_by = $actor->id`.
   - Clone each `PageSection` ordered by `sort_order`, syncing `MediaUsageService` via `$this->registry->extractMediaUsages($section->type, $section->content)`.
   - Clone `seo` relation if present and sync `seo_og_media_id` to `MediaUsageService`.
   - Log activity `'duplicated'` with `['source_page_id' => $page->id]`.
2. Add `duplicate(Page $page): RedirectResponse` to `app/Http/Controllers/Admin/PageController.php` (`$this->authorize('create', Page::class);`, redirect to `admin.pages.edit` with flash message) and register `POST pages/{page}/duplicate` in `routes/admin.php`.
3. Add a "Duplicate" action button in `resources/views/admin/pages/index.blade.php` (inside `@can('create', \App\Models\Page::class)`).
4. In `resources/views/admin/pages/form.blade.php`, add a "Duplicate" icon button on each section card calling Alpine `duplicateSection(index)` which deep-clones the section payload (`JSON.parse(JSON.stringify(...))`), strips `id: null` (so backend creates a new row), generates a fresh client `_uid`, and inserts it at `index + 1`.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --compact tests/Feature/Admin/PageDuplicateTest.php`
Expected: PASS.

- [ ] **Step 5: Format & Commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Services/Pages/PageEditorService.php app/Http/Controllers/Admin/PageController.php routes/admin.php resources/views/admin/pages/index.blade.php resources/views/admin/pages/form.blade.php tests/Feature/Admin/PageDuplicateTest.php
git commit -m "feat(pages): add page duplication and section builder clone action"
```

---

### Task 3: Contact Submission Auto-Reply Notification

**Files:**
- Create: `app/Notifications/ContactAutoReplyNotification.php`
- Create: `database/settings/2026_12_04_000001_add_contact_auto_reply_to_company_settings.php`
- Modify: `app/Settings/CompanySettings.php`
- Modify: `app/Http/Controllers/Public/ContactController.php`
- Modify: `app/Http/Controllers/Admin/SettingsController.php`
- Modify: `resources/views/admin/settings/edit.blade.php`
- Test: `tests/Feature/Public/ContactFormTest.php`

**Interfaces:**
- Consumes: `App\Models\ContactSubmission`, `App\Settings\CompanySettings`, `App\Settings\GeneralSettings`
- Produces:
  - `CompanySettings::$contact_auto_reply_enabled` (`bool`, default `true`)
  - `CompanySettings::$contact_auto_reply_subject` (`?string`, default `'Thank you for contacting us'`)
  - `CompanySettings::$contact_auto_reply_message` (`?string`)
  - `App\Notifications\ContactAutoReplyNotification` (`implements ShouldQueue`)

- [ ] **Step 1: Write the failing test**

Extend `tests/Feature/Public/ContactFormTest.php` with:
- `test_contact_submission_queues_auto_reply_to_sender_when_enabled()`: enables `contact_auto_reply_enabled = true`, submits valid contact form, asserts `Notification::assertSentOnDemand(ContactAutoReplyNotification::class)` routed to sender's email with configured subject.
- `test_contact_submission_skips_auto_reply_when_disabled()`: sets `contact_auto_reply_enabled = false`, submits valid contact form, asserts `Notification::assertNotSentTo` / `assertNothingSent` for `ContactAutoReplyNotification` while admin notification still fires.

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact tests/Feature/Public/ContactFormTest.php`
Expected: FAIL (`ContactAutoReplyNotification` not found).

- [ ] **Step 3: Implement Settings migration, Notification, and Controller hook**

1. Create settings migration `database/settings/2026_12_04_000001_add_contact_auto_reply_to_company_settings.php` adding `company.contact_auto_reply_enabled` (`true`), `company.contact_auto_reply_subject` (`'We have received your message'`), and `company.contact_auto_reply_message` (`'Thank you for reaching out. Our team will review your inquiry and get back to you shortly.'`).
2. Add the 3 typed properties to `app/Settings/CompanySettings.php`.
3. Create `app/Notifications/ContactAutoReplyNotification.php` (`implements ShouldQueue`, `via` returns `['mail']`, `toMail` uses subject/message from `CompanySettings` + site name from `GeneralSettings` + submission summary).
4. In `app/Http/Controllers/Public/ContactController.php`, when `$companySettings->contact_auto_reply_enabled` is true, dispatch `Notification::route('mail', $submission->email)->notify(new ContactAutoReplyNotification($submission))`.
5. Expose the toggle, subject, and message textarea in `SettingsController` validation/save and `resources/views/admin/settings/edit.blade.php` under the `company` tab.

- [ ] **Step 4: Run tests & Fase 1 Quality Gate**

Run:
```bash
php artisan migrate --no-interaction
php artisan test --compact tests/Feature/Public/ContactFormTest.php tests/Feature/Admin/PostPreviewTest.php tests/Feature/Admin/PageDuplicateTest.php
vendor/bin/pint --dirty --format agent
vendor/bin/phpstan analyse
```
Expected: All tests PASS, Pint clean, PHPStan 0 errors.

- [ ] **Step 5: Commit**

```bash
git add app/Notifications/ContactAutoReplyNotification.php database/settings/2026_12_04_000001_add_contact_auto_reply_to_company_settings.php app/Settings/CompanySettings.php app/Http/Controllers/Public/ContactController.php app/Http/Controllers/Admin/SettingsController.php resources/views/admin/settings/edit.blade.php tests/Feature/Public/ContactFormTest.php
git commit -m "feat(contact): add configurable queued auto-reply email to senders"
```
