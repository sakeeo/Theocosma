# Fase 5 — Multi-language (ID / EN) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use `superpowers:subagent-driven-development` (recommended) or `superpowers:executing-plans` to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menambahkan dukungan multi-bahasa **Indonesia (`id`) dan Inggris (`en`)** pada seluruh konten publik, navigasi, SEO (`hreflang`), pencarian, dan cache — dengan tetap menjaga kompatibilitas penuh dengan data existing tanpa migrasi destruktif.

**Architecture:** Menggunakan pendekatan **Non-Destructive JSON `translations` Column** (trait `App\Models\Concerns\HasTranslations`) alih-alih mengubah kolom teks existing menjadi JSON. Kolom existing (`title`, `excerpt`, `content`, `label`, dll.) tetap menyimpan konten dalam `default_locale` (sehingga query, factory, dan data lama tidak rusak), sementara kolom `translations` (JSON nullable) menyimpan override per-locale (`{"en": {"title": "...", "excerpt": "..."}}`). Di sisi URL publik, `default_locale` (mis. `id`) tetap tanpa prefix (`/about`, `/blog`), sedangkan locale sekunder menggunakan prefix (`/en/about`, `/en/blog`) — SEO-friendly dan backward-compatible 100%.

**Tech Stack:** Laravel 13 Localization (`lang/id.json`, `lang/en.json`), Native JSON `translations` column + `HasTranslations` trait (zero external breaking dependency), Alpine.js v3 tabs, Spatie Sitemap `addAlternate()`, PHPUnit 12.

**Spec / Roadmap:** [00-master-roadmap.md](./00-master-roadmap.md)

## Global Constraints

- Ikuti seluruh Global Constraints pada [00-master-roadmap.md](./00-master-roadmap.md).
- Tambahkan `'id'` dan `'en'` ke `App\Rules\NotReservedSlug` serta regex catch-all `routes/web.php`.
- Semua test existing dari Fase MVP & Fase 1–4 **harus tetap hijau tanpa diubah** (backward compatibility penuh untuk `default_locale`).

## Review Focus

- **Fallback Saat Terjemahan Kosong:** Jika pengunjung membuka `/en/about` dan `translations['en']['title']` kosong/null, `translated('title')` wajib mengembalikan nilai kolom default (`$model->title`), bukan string kosong.
- **Admin UI Tidak Terpengaruh Prefix Locale Publik:** Route `/admin/*` tetap pada URL asli tanpa prefix `/en/admin`, dan middleware `SetPublicLocale` hanya diterapkan pada route publik.
- **Cache Key & Search Isolation per Locale:** Cache halaman `/about` (`id`) tidak boleh tersaji pada `/en/about` (`en`), dan Global Search di `/en/search` harus mencocokkan teks terjemahan `en` (serta fallback default) dan mengembalikan URL ber-prefix `/en/...`.
- **`hreflang` & Canonical URL Consistency:** Setiap halaman publik harus merender `<link rel="alternate" hreflang="id" ...>`, `<link rel="alternate" hreflang="en" ...>`, dan `hreflang="x-default"` yang valid, termasuk di `/sitemap.xml`.
- **HTML Sanitization pada Konten Terjemahan:** Field HTML di dalam `translations[locale]` (seperti `content`, `challenge_html`, atau `content_html` pada `PageSection`) wajib melewati `HtmlSanitizerService::clean()` sama ketatnya dengan kolom utama.

---

### Task 1: Locale Infrastructure, Routing Prefix (`/en/...`), Switcher & Static UI Strings

**Files:**
- Create: `config/cms_locales.php` (`supported` => `['id' => 'Bahasa Indonesia', 'en' => 'English']`, `default` => `'id'`)
- Create: `app/Services/Localization/LocaleService.php`
- Create: `app/Http/Middleware/SetPublicLocale.php`
- Create: `lang/id.json`
- Create: `lang/en.json`
- Modify: `app/Rules/NotReservedSlug.php` (add `'id'`, `'en'`)
- Modify: `bootstrap/app.php` (register middleware alias `'public_locale' => SetPublicLocale::class`)
- Modify: `routes/web.php` (register public routes once via helper closure for default locale and `/en` prefixed group)
- Modify: `resources/views/layouts/public.blade.php` (language switcher ID/EN + `<link rel="alternate" hreflang="...">`)
- Test: `tests/Feature/Public/LocaleRoutingTest.php`

**Interfaces:**
- Consumes: `GeneralSettings::$default_locale`
- Produces:
  - `LocaleService::supportedLocales(): array` (`array<string, string>`)
  - `LocaleService::defaultLocale(): string`
  - `LocaleService::currentLocale(): string`
  - `LocaleService::localizedUrl(string $path, ?string $locale = null): string`
  - `LocaleService::alternateUrls(Request $request): array` (`array<string, string>`)

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/Public/LocaleRoutingTest.php`:
- `test_default_locale_serves_root_without_prefix_and_sets_app_locale()`
- `test_en_prefix_sets_app_locale_to_en_and_renders_hreflang_alternates()`
- `test_reserved_slug_rule_rejects_id_and_en()`

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact tests/Feature/Public/LocaleRoutingTest.php`
Expected: FAIL.

- [ ] **Step 3: Implement `LocaleService`, `SetPublicLocale`, localized route grouping, `lang/*.json`, and header switcher**

Key implementation points:
- `LocaleService::localizedUrl('/about', 'id')` -> `url('/about')` (when `id` is default); `localizedUrl('/about', 'en')` -> `url('/en/about')`.
- `SetPublicLocale` reads route prefix or defaults to `GeneralSettings::$default_locale`, sets `app()->setLocale($locale)` and `URL::defaults(['locale' => ...])` if needed.
- Add clean ID | EN language switcher pill in `resources/views/layouts/public.blade.php` preserving current path.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --compact tests/Feature/Public/LocaleRoutingTest.php`
Expected: PASS.

- [ ] **Step 5: Format & Commit**

```bash
vendor/bin/pint --dirty --format agent
git add config/cms_locales.php app/Services/Localization/LocaleService.php app/Http/Middleware/SetPublicLocale.php lang/ app/Rules/NotReservedSlug.php bootstrap/app.php routes/web.php resources/views/layouts/public.blade.php tests/Feature/Public/LocaleRoutingTest.php
git commit -m "feat(i18n): add locale routing, hreflang alternates, and language switcher"
```

---

### Task 2: Translatable Content Layer (`HasTranslations` Trait & Migrations)

**Files:**
- Create: `app/Models/Concerns/HasTranslations.php`
- Create: `database/migrations/2026_12_04_300001_add_translations_columns_to_cms_tables.php`
- Modify: `app/Models/Page.php`
- Modify: `app/Models/PageSection.php`
- Modify: `app/Models/Post.php`
- Modify: `app/Models/Category.php`
- Modify: `app/Models/MenuItem.php`
- Modify: `app/Models/PortfolioCategory.php`
- Modify: `app/Models/PortfolioProject.php`
- Modify: `app/Models/TeamMember.php`
- Modify: `app/Models/JobOpening.php` (if Fase 3 enabled)
- Test: `tests/Unit/HasTranslationsTest.php`

**Interfaces:**
- Consumes: `LocaleService::currentLocale()`, `LocaleService::defaultLocale()`
- Produces:
  - `HasTranslations::translated(string $attribute, ?string $locale = null): mixed`
  - `HasTranslations::setTranslation(string $locale, string $attribute, mixed $value): static`
  - `HasTranslations::setTranslationsForLocale(string $locale, array $attributes): static`
  - Nullable JSON `translations` column on all translatable CMS tables

- [ ] **Step 1: Write the failing test**

Create `tests/Unit/HasTranslationsTest.php`:
- `test_translated_returns_locale_override_when_present_and_falls_back_to_default_column_when_missing_or_empty()`
- `test_page_section_translated_content_merges_locale_fields_over_default_content()`

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact tests/Unit/HasTranslationsTest.php`
Expected: FAIL.

- [ ] **Step 3: Implement `HasTranslations` trait, single additive migration, and wire into Models**

Key implementation points:
- Migration adds nullable `json('translations')` column to `pages`, `page_sections`, `posts`, `categories`, `menu_items`, `portfolio_categories`, `portfolio_projects`, `team_members`, and (guarded with `Schema::hasTable('job_openings')`) `job_openings`.
- On `PageSection`, `translatedContent(?string $locale = null): array` merges non-empty translated text keys over `$this->content` while keeping media IDs and structural config shared unless overridden.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --compact tests/Unit/HasTranslationsTest.php`
Expected: PASS.

- [ ] **Step 5: Format & Commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Models/ database/migrations/2026_12_04_300001_add_translations_columns_to_cms_tables.php tests/Unit/HasTranslationsTest.php
git commit -m "feat(i18n): add non-destructive JSON translations layer to CMS models"
```

---

### Task 3: Admin Translation Tabs (Pages, Sections, Posts, Portfolio, Team, Menus) & Public Rendering

**Files:**
- Create: `resources/views/components/admin/locale-tabs.blade.php`
- Modify: `app/Services/Pages/PageEditorService.php` (save & sanitize `translations` on `Page` & `PageSection`)
- Modify: `app/Services/Blog/PostService.php` (save & sanitize `translations`)
- Modify: `app/Services/Portfolio/PortfolioService.php` (save & sanitize `translations`)
- Modify: `app/Services/Team/TeamMemberService.php` (save `translations`)
- Modify: `app/Services/Navigation/MenuCacheService.php` (serialize `translations` in cached menu tree + render `translated('label')`)
- Modify: `app/Http/Controllers/Public/PageController.php` (render `translatedContent()` per section)
- Modify: Admin forms (`pages/form`, `posts/form`, `portfolio/form`, `team/form`, `menus/edit`) & public views (`pages`, `blog`, `portfolio`, `team`)
- Test: `tests/Feature/Admin/MultilanguageContentTest.php`

**Interfaces:**
- Consumes: `HasTranslations`, `HtmlSanitizerService`, `PageSectionRegistry::sanitizeContent()`
- Produces:
  - Reusable Blade component `<x-admin.locale-tabs>` for switching ID / EN fields in admin forms
  - Sanitized persistence of `translations[en][...]` across Services

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/Admin/MultilanguageContentTest.php`:
- `test_admin_can_save_english_translations_for_page_and_sections_and_public_en_route_renders_them()`: saves page with Indonesian title + English `translations.en.title` and translated Hero headline (including `<script>` tag to verify Purify strips XSS), visits `/about` (sees Indonesian) and `/en/about` (sees sanitized English).
- `test_admin_can_save_english_translation_for_post_and_menu_item()`

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact tests/Feature/Admin/MultilanguageContentTest.php`
Expected: FAIL.

- [ ] **Step 3: Implement `<x-admin.locale-tabs>`, service persistence/sanitization, and public view bindings**

Key implementation points:
- Every HTML field inside `translations[locale]` runs through `HtmlSanitizerService::clean()` (and section translations run through `PageSectionRegistry::sanitizeContent()`).
- Update `MenuCacheService::REQUIRED_NODE_KEYS` to include `'translations'` and preserve it in `serializeTree()` / `hydrateTree()`.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --compact tests/Feature/Admin/MultilanguageContentTest.php`
Expected: PASS.

- [ ] **Step 5: Format & Commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Services/ app/Http/Controllers/ resources/views/ tests/Feature/Admin/MultilanguageContentTest.php
git commit -m "feat(i18n): add admin ID/EN translation tabs and localized public rendering"
```

---

### Task 4: Locale-Aware Sitemap (`hreflang`), Global Search & Public Cache Keys

**Files:**
- Modify: `app/Services/Seo/SitemapGeneratorService.php` (add `addAlternate($url, $locale)` for every supported locale)
- Modify: `app/Services/Search/GlobalSearchService.php` (search both default columns and `translations` for active locale, emit `LocaleService::localizedUrl()`)
- Modify: `app/Services/Cache/PublicPageCacheService.php` (confirm locale segment in cache key isolates `id` vs `en`)
- Test: `tests/Feature/Public/MultilanguageIntegrationTest.php`

**Interfaces:**
- Consumes: `LocaleService`, `SitemapGeneratorService`, `GlobalSearchService`, `PublicPageCacheService`
- Produces: Full multi-language consistency across Sitemap, Search, and Response Cache.

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/Public/MultilanguageIntegrationTest.php`:
- `test_sitemap_includes_xhtml_hreflang_alternates_for_id_and_en()`
- `test_english_global_search_matches_english_translations_and_links_to_en_urls()`
- `test_public_page_cache_isolates_id_and_en_responses()`

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact tests/Feature/Public/MultilanguageIntegrationTest.php`
Expected: FAIL.

- [ ] **Step 3: Update `SitemapGeneratorService`, `GlobalSearchService`, and `PublicPageCacheService`**

- [ ] **Step 4: Run full test suite & Final v2 Quality Gate**

Run:
```bash
php artisan test --compact
vendor/bin/pint --dirty --format agent
vendor/bin/phpstan analyse
```
Expected: Entire test suite PASS, Pint clean, PHPStan 0 errors.

- [ ] **Step 5: Commit**

```bash
git add app/Services/Seo/SitemapGeneratorService.php app/Services/Search/GlobalSearchService.php app/Services/Cache/PublicPageCacheService.php tests/Feature/Public/MultilanguageIntegrationTest.php
git commit -m "feat(i18n): make sitemap, global search, and public page cache locale-aware"
```
