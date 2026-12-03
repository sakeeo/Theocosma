# Fase 4 — Global Public Search & Public Page Caching Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use `superpowers:subagent-driven-development` (recommended) or `superpowers:executing-plans` to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menyediakan pencarian cepat lintas konten publik (`/search`) serta caching halaman publik otomatis dengan auto-invalidation saat `Page`, `Post`, `Portfolio`, `Team`, `Careers`, `Menu`, atau `Settings` diubah.

**Architecture:**
1. **Global Search:** `GlobalSearchService` melakukan pencarian terstruktur lintas `Page`, `Post`, `PortfolioProject`, dan (bila tabel ada) `JobOpening` yang berstatus `Published`/`Open`, mengembalikan DTO/array terstandardisasi (`type`, `title`, `excerpt`, `url`, `meta`) tanpa dependency engine eksternal (kompatibel SQLite & MySQL, mudah di-upgrade ke Scout nanti).
2. **Public Page Caching:** `PublicPageCacheService` menggunakan **cache version token (`cms.public_cache.version`)** sehingga auto-invalidation bekerja 100% andal di semua driver (`file`, `database`, `redis`) tanpa bergantung pada Redis Cache Tags. Middleware `CachePublicResponse` hanya meng-cache `GET` anonymous `200 OK` yang bukan preview, tidak membawa flash session, dan tidak mengandung CSRF form dinamis (atau halaman yang di-flag `no-cache`).

**Tech Stack:** Laravel 13, Laravel Cache, Blade + Alpine.js v3, PHPUnit 12.

**Spec / Roadmap:** [00-master-roadmap.md](./00-master-roadmap.md)

## Global Constraints

- Ikuti seluruh Global Constraints pada [00-master-roadmap.md](./00-master-roadmap.md).
- Tambahkan `'search'` ke `App\Rules\NotReservedSlug` dan regex catch-all `routes/web.php`.
- Cache invalidation **wajib** bekerja pada driver cache `array` (test), `file`, `database`, dan `redis` (tidak boleh memakai `Cache::tags()` secara eksklusif).

## Review Focus

- **Draft Content Leakage in Global Search:** Query ke `/search?q=...` tidak boleh pernah mengembalikan `Page`, `Post`, `PortfolioProject`, atau `JobOpening` yang berstatus `Draft`, `Closed`, atau terjadwal di masa depan (`published_at > now()`).
- **Wildcard & Empty Query Abuse:** Pencarian dengan string kosong, spasi, `< 2` karakter, atau karakter `%`/`_` harus ditangani aman (escape wildcard LIKE, tidak dump seluruh database).
- **Stale CSRF Token pada Halaman dengan Form Contact:** Halaman yang mengandung section `contact` (atau halaman `/careers/{slug}` dengan form lamaran) wajib dilewati dari full-page HTML cache agar token CSRF tidak stale bagi pengunjung berbeda.
- **Authenticated / Preview / Flash Bypass:** Middleware `CachePublicResponse` wajib bypass jika `auth()->check()`, route adalah `public.*.preview`, request punya query string non-cacheable, atau response bukan `200` / membawa `Set-Cookie` flash message.
- **Complete Auto-Invalidation:** Perubahan pada `Page`, `Post`, `Category`, `PortfolioProject`, `TeamMember`, `JobOpening`, `Menu`, atau `Settings` wajib memanggil `PublicPageCacheService::flush()` sehingga request berikutnya langsung membangun HTML baru.

---

### Task 1: Global Public Search (`/search` + Live Suggest)

**Files:**
- Create: `app/Services/Search/GlobalSearchService.php`
- Create: `app/Http/Controllers/Public/SearchController.php`
- Create: `resources/views/public/search/index.blade.php`
- Modify: `app/Rules/NotReservedSlug.php` (add `'search'`)
- Modify: `routes/web.php` (add `GET /search` & `GET /search/suggest`, exclude `search` from `/{slug}`)
- Modify: `resources/views/layouts/public.blade.php` (add search trigger / Alpine modal or header search bar)
- Test: `tests/Feature/Public/GlobalSearchTest.php`

**Interfaces:**
- Consumes: `Page::published()`, `Post::published()`, `PortfolioProject::published()`, `JobOpening::open()` (optional check via `class_exists`/`Schema::hasTable`)
- Produces:
  - `GlobalSearchService::search(string $query, ?string $type = null, int $limitPerType = 10): array` (`array{query: string, total: int, groups: array<string, list<array{type: string, title: string, excerpt: string, url: string, meta: ?string}>>}`)
  - Routes `GET /search` (`public.search.index`) and `GET /search/suggest` (`public.search.suggest`, throttled)

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/Public/GlobalSearchTest.php`:
- `test_global_search_returns_only_published_pages_posts_and_portfolio_projects()`: creates published + draft items across models, requests `GET /search?q=Cloud`, asserts `200`, sees published matches across groups, does not see draft matches.
- `test_global_search_filter_by_type_limits_results()`
- `test_global_search_suggest_returns_json_with_max_results_and_handles_short_query()`: requests `GET /search/suggest?q=a` (returns empty `[]`) and `GET /search/suggest?q=Cloud` (returns JSON list).

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact tests/Feature/Public/GlobalSearchTest.php`
Expected: FAIL.

- [ ] **Step 3: Implement `GlobalSearchService`, `SearchController`, routes, and Public UI**

1. In `GlobalSearchService::search()`, trim query, return empty result if `mb_strlen($query) < 2`, escape `%` and `_` for `LIKE`, search `Page` (`title`, `slug`, plus `activeSections` JSON text), `Post` (`title`, `excerpt`, `content`), `PortfolioProject` (`title`, `client_name`, `summary`), and `JobOpening` (if table exists).
2. Add `index()` (Blade view with filter tabs: All, Pages, Blog, Portfolio, Careers) and `suggest()` (JSON max 8 items, rate-limited `throttle:60,1`).
3. Add header search input / Cmd+K Alpine modal in `resources/views/layouts/public.blade.php`.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --compact tests/Feature/Public/GlobalSearchTest.php`
Expected: PASS.

- [ ] **Step 5: Format & Commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Services/Search/GlobalSearchService.php app/Http/Controllers/Public/SearchController.php app/Rules/NotReservedSlug.php resources/views/public/search/index.blade.php resources/views/layouts/public.blade.php routes/web.php tests/Feature/Public/GlobalSearchTest.php
git commit -m "feat(search): add public global search and live suggest endpoint"
```

---

### Task 2: Public Page Caching + Auto-Invalidation

**Files:**
- Create: `app/Services/Cache/PublicPageCacheService.php`
- Create: `app/Http/Middleware/CachePublicResponse.php`
- Create: `config/cms_cache.php` (`enabled` via env `CMS_PUBLIC_CACHE_ENABLED`, `ttl_seconds` default `3600`)
- Modify: `bootstrap/app.php` (register middleware alias `'public_cache' => CachePublicResponse::class`)
- Modify: `routes/web.php` (attach `public_cache` to cacheable public GET routes: `/`, `/blog`, `/blog/category/*`, `/blog/*`, `/portfolio`, `/portfolio/*`, `/team`, `/careers`, `/{slug}`)
- Modify: `app/Services/Pages/PageEditorService.php` (call `PublicPageCacheService::flush()` on save/delete)
- Modify: `app/Services/Blog/PostService.php` (call `flush()` on save/delete)
- Modify: `app/Http/Controllers/Admin/CategoryController.php` (call `flush()` on store/update/destroy)
- Modify: `app/Http/Controllers/Admin/MenuController.php` (call `flush()` on update)
- Modify: `app/Http/Controllers/Admin/SettingsController.php` (call `flush()` on update)
- Modify: `app/Services/Portfolio/PortfolioService.php` & `app/Services/Team/TeamMemberService.php` & `app/Services/Careers/JobOpeningService.php` (call `flush()` on save/delete/reorder)
- Test: `tests/Feature/Public/PublicPageCacheTest.php`

**Interfaces:**
- Consumes: `Illuminate\Support\Facades\Cache`
- Produces:
  - `PublicPageCacheService::version(): int`
  - `PublicPageCacheService::keyFor(Request $request): string` (`cms.public_page.v{version}.{locale}.{sha256(path+sortedQuery)}`)
  - `PublicPageCacheService::flush(): void` (increments/rotates `cms.public_cache.version` atomically)
  - Middleware `CachePublicResponse` adding debug header `X-CMS-Cache: HIT|MISS|BYPASS`

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/Public/PublicPageCacheTest.php`:
- `test_anonymous_public_page_request_is_cached_and_served_as_hit_on_second_request()`: enables `cms_cache.enabled = true`, calls `GET /about` twice, asserts first response has `X-CMS-Cache: MISS`, second has `X-CMS-Cache: HIT` with identical HTML.
- `test_updating_page_post_menu_or_settings_invalidates_public_page_cache()`: caches `/about`, updates page title via `PageEditorService::save()`, calls `GET /about`, asserts `X-CMS-Cache: MISS` and new title is rendered.
- `test_authenticated_user_preview_url_and_pages_with_contact_form_bypass_cache()`: verifies `X-CMS-Cache: BYPASS` for logged-in user, `/preview/pages/{id}`, and pages containing a `contact` section (`<form` with `_token` or marker header `X-CMS-Cache-Skip`).

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact tests/Feature/Public/PublicPageCacheTest.php`
Expected: FAIL.

- [ ] **Step 3: Implement `PublicPageCacheService`, `CachePublicResponse`, and Auto-Invalidation hooks**

Key implementation points:
- `CachePublicResponse`:
  - Bypass if `! config('cms_cache.enabled', true)`, `! $request->isMethod('GET')`, `$request->user() !== null`, `$request->hasSession() && ($request->session()->has('errors') || $request->session()->has('status') || $request->session()->has('contact_success'))`, or route name starts with `public.pages.preview` / `public.posts.preview`.
  - After generating response, skip storing if `$response->getStatusCode() !== 200`, `$response->headers->has('X-CMS-No-Cache')`, or body contains `name="_token"` (automatic CSRF form safety!).
  - Store `['content' => $response->getContent(), 'content_type' => $response->headers->get('Content-Type')]` for `config('cms_cache.ttl_seconds', 3600)` seconds.
- Call `app(PublicPageCacheService::class)->flush()` in all content/menu/settings mutation paths.

- [ ] **Step 4: Run tests & Fase 4 Quality Gate**

Run:
```bash
php artisan test --compact tests/Feature/Public/GlobalSearchTest.php tests/Feature/Public/PublicPageCacheTest.php
vendor/bin/pint --dirty --format agent
vendor/bin/phpstan analyse
```
Expected: All PASS, Pint clean, PHPStan 0 errors.

- [ ] **Step 5: Commit**

```bash
git add config/cms_cache.php app/Services/Cache/PublicPageCacheService.php app/Http/Middleware/CachePublicResponse.php bootstrap/app.php routes/web.php app/Services/ app/Http/Controllers/Admin/ tests/Feature/Public/PublicPageCacheTest.php
git commit -m "feat(cache): add public page response caching with automatic invalidation"
```
