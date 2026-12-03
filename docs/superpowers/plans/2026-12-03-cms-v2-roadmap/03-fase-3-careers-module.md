# Fase 3 — Careers / Lowongan Kerja *(Opsional)* Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use `superpowers:subagent-driven-development` (recommended) or `superpowers:executing-plans` to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Membangun modul Careers (daftar lowongan kerja terbuka + detail lowongan dengan JSON-LD `JobPosting` + form lamaran publik dengan upload CV aman di private storage + Admin Applicants Inbox).

**Architecture:** Modul independen yang dapat dilewati tanpa memengaruhi fase lain. Terdiri dari `JobOpening` (CRUD admin, status Open/Closed/Draft, deadline opsional) dan `JobApplication` (form publik ber-Honeypot & rate limiter, upload CV ke disk `local`/private, email notifikasi ke HR + auto-reply ke pelamar, serta inbox status pipeline di admin).

**Tech Stack:** Laravel 13, Spatie Sluggable, Spatie Honeypot, Spatie SchemaOrg (`JobPosting`), Spatie Permission, Stevebauman Purify, Laravel Filesystem (`local` private disk), PHPUnit 12.

**Spec / Roadmap:** [00-master-roadmap.md](./00-master-roadmap.md)

## Global Constraints

- Ikuti seluruh Global Constraints pada [00-master-roadmap.md](./00-master-roadmap.md).
- Tambahkan `'careers'` ke `App\Rules\NotReservedSlug` dan regex catch-all `routes/web.php`.
- File CV pelamar (`pdf`, `doc`, `docx`, max `5MB`) **wajib** disimpan di disk private (`local` di bawah `private/resumes/`), **tidak pernah** di disk `public`.

## Review Focus

- **Private Resume Security:** File CV tidak dapat diakses lewat `/storage/...`; endpoint `GET /admin/job-applications/{application}/resume` wajib memeriksa permission `careers.manage` dan mengembalikan `403` untuk guest/user tanpa izin.
- **Lamaran ke Lowongan Tertutup / Expired:** `POST /careers/{job:slug}/apply` ke lowongan berstatus `Draft`, `Closed`, atau `closes_at < now()` wajib ditolak dengan `404` atau `422`.
- **Anti-Spam & Rate Limiting:** Form lamaran wajib memakai `ProtectAgainstSpam` (Honeypot) dan rate limiter `career-apply` (mis. 5 request/jam per IP).
- **Clean File Deletion:** Menghapus `JobApplication` dari admin inbox wajib menghapus file CV fisiknya dari storage agar tidak meninggalkan file yatim.
- **JSON-LD `JobPosting` Validity:** Hanya lowongan berstatus `Open` yang mengeluarkan `JobPosting` schema dan masuk `SitemapGeneratorService`.

---

### Task 1: Job Openings Module (Admin CRUD, Public Listing & Detail, SEO)

**Files:**
- Create: `app/Enums/JobStatus.php` (`Draft`, `Open`, `Closed`)
- Create: `app/Enums/EmploymentType.php` (`FullTime`, `PartTime`, `Contract`, `Internship`, `Freelance`)
- Create: `database/migrations/2026_12_04_200001_create_job_openings_table.php`
- Create: `app/Models/JobOpening.php`
- Create: `database/factories/JobOpeningFactory.php`
- Create: `app/Policies/JobOpeningPolicy.php`
- Create: `app/Services/Careers/JobOpeningService.php`
- Create: `app/Http/Requests/Admin/SaveJobOpeningRequest.php`
- Create: `app/Http/Controllers/Admin/JobOpeningController.php`
- Create: `app/Http/Controllers/Public/CareerController.php`
- Create: `resources/views/admin/careers/jobs/index.blade.php`
- Create: `resources/views/admin/careers/jobs/form.blade.php`
- Create: `resources/views/public/careers/index.blade.php`
- Create: `resources/views/public/careers/show.blade.php`
- Modify: `database/seeders/RolePermissionSeeder.php` (add `careers.manage`)
- Modify: `app/Rules/NotReservedSlug.php` (add `'careers'`)
- Modify: `app/Services/Seo/StructuredDataService.php` (add `forJobOpening(JobOpening $job): array`)
- Modify: `app/Services/Seo/SitemapGeneratorService.php` (include `/careers` and open jobs)
- Modify: `routes/admin.php`, `routes/web.php`, `resources/views/components/admin/sidebar.blade.php`
- Test: `tests/Feature/Admin/JobOpeningManagementTest.php`
- Test: `tests/Feature/Public/CareersPublicTest.php`

**Interfaces:**
- Consumes: `HtmlSanitizerService`, `StructuredDataService`, `SitemapGeneratorService`
- Produces:
  - `JobOpening` (`scopeOpen()` checking `status = Open` and `closes_at is null or > now()`)
  - `JobOpeningService::save(array $data, User $actor, ?JobOpening $job = null): JobOpening`
  - `JobOpeningService::delete(JobOpening $job, User $actor): void`
  - `StructuredDataService::forJobOpening(JobOpening $job): array` (`JobPosting` + `BreadcrumbList`)
  - Public routes `GET /careers` (`public.careers.index`), `GET /careers/{job:slug}` (`public.careers.show`)

- [ ] **Step 1: Write the failing tests**

Create `tests/Feature/Admin/JobOpeningManagementTest.php`:
- `test_admin_can_create_update_and_close_job_opening()`
- `test_user_without_careers_manage_permission_is_forbidden()`

Create `tests/Feature/Public/CareersPublicTest.php`:
- `test_public_careers_lists_only_open_and_unexpired_jobs()`
- `test_public_career_detail_renders_job_posting_json_ld_and_hides_closed_jobs()`

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test --compact tests/Feature/Admin/JobOpeningManagementTest.php tests/Feature/Public/CareersPublicTest.php`
Expected: FAIL.

- [ ] **Step 3: Implement Job Openings CRUD, Public views, Sitemap, and `JobPosting` JSON-LD**

Schema `job_openings`:
- `id`, `title`, `slug` (unique), `department` (nullable), `location` (string — e.g. `'Jakarta / Hybrid'`), `employment_type` (string enum), `salary_range` (nullable), `summary` (text nullable), `description_html` (longText), `requirements_html` (longText nullable), `status` (string enum default `'draft'`), `published_at` (timestamp nullable), `closes_at` (timestamp nullable), `created_by`, `updated_by`, `timestamps`.

- [ ] **Step 4: Run tests to verify they pass**

Run: `php artisan test --compact tests/Feature/Admin/JobOpeningManagementTest.php tests/Feature/Public/CareersPublicTest.php`
Expected: PASS.

- [ ] **Step 5: Format & Commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/ database/ resources/ routes/ tests/Feature/Admin/JobOpeningManagementTest.php tests/Feature/Public/CareersPublicTest.php
git commit -m "feat(careers): add job openings management and public careers pages"
```

---

### Task 2: Job Applications, Private Resume Upload & Admin Applicants Inbox

**Files:**
- Create: `app/Enums/ApplicationStatus.php` (`New`, `Reviewing`, `Shortlisted`, `Rejected`, `Hired`)
- Create: `database/migrations/2026_12_04_200002_create_job_applications_table.php`
- Create: `app/Models/JobApplication.php`
- Create: `database/factories/JobApplicationFactory.php`
- Create: `app/Http/Requests/Public/JobApplicationRequest.php`
- Create: `app/Notifications/NewJobApplicationNotification.php`
- Create: `app/Notifications/JobApplicationAutoReplyNotification.php`
- Create: `app/Http/Controllers/Admin/JobApplicationController.php`
- Create: `resources/views/admin/careers/applications/index.blade.php`
- Create: `resources/views/admin/careers/applications/show.blade.php`
- Modify: `app/Http/Controllers/Public/CareerController.php` (add `apply(JobApplicationRequest $request, JobOpening $job): RedirectResponse`)
- Modify: `app/Providers/AppServiceProvider.php` (register `career-apply` RateLimiter)
- Modify: `routes/web.php`, `routes/admin.php`
- Test: `tests/Feature/Public/JobApplicationTest.php`
- Test: `tests/Feature/Admin/JobApplicationInboxTest.php`

**Interfaces:**
- Consumes: `JobOpening::scopeOpen()`, `CompanySettings`, `ProtectAgainstSpam`
- Produces:
  - `POST /careers/{job:slug}/apply` (`public.careers.apply`, middleware `[ProtectAgainstSpam::class, 'throttle:career-apply']`)
  - Admin routes: `admin.careers.applications.index`, `show`, `status`, `resume`, `destroy`

- [ ] **Step 1: Write the failing tests**

Create `tests/Feature/Public/JobApplicationTest.php`:
- `test_applicant_can_submit_application_with_pdf_resume_stored_on_local_disk_and_queues_notifications()`: uses `Storage::fake('local')` + `Notification::fake()`, uploads fake PDF, asserts DB record created, file stored under `private/resumes/`, HR notification & applicant auto-reply queued.
- `test_applying_to_closed_or_expired_job_returns_404()`
- `test_invalid_resume_mime_type_is_rejected_with_validation_error()`

Create `tests/Feature/Admin/JobApplicationInboxTest.php`:
- `test_admin_can_update_application_status_download_resume_and_delete_application_with_file()`
- `test_guest_or_unauthorized_user_cannot_download_resume()`

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test --compact tests/Feature/Public/JobApplicationTest.php tests/Feature/Admin/JobApplicationInboxTest.php`
Expected: FAIL.

- [ ] **Step 3: Implement Job Applications flow, Private Storage upload/download, and Notifications**

Schema `job_applications`:
- `id`, `job_opening_id` (FK cascadeOnDelete), `name`, `email`, `phone` (nullable), `portfolio_url` (nullable), `cover_letter` (text nullable), `resume_path` (string), `resume_original_name` (string), `status` (string enum default `'new'`), `notes` (text nullable), `ip_address` (nullable), `timestamps`.

Validation in `JobApplicationRequest`:
- `resume`: `['required', 'file', 'mimes:pdf,doc,docx', 'max:5120']`
- Store via `$request->file('resume')->store('private/resumes', 'local')`.
- Download via `Storage::disk('local')->download($application->resume_path, $application->resume_original_name)`.

- [ ] **Step 4: Run tests & Fase 3 Quality Gate**

Run:
```bash
php artisan test --compact tests/Feature/Admin/JobOpeningManagementTest.php tests/Feature/Public/CareersPublicTest.php tests/Feature/Public/JobApplicationTest.php tests/Feature/Admin/JobApplicationInboxTest.php
vendor/bin/pint --dirty --format agent
vendor/bin/phpstan analyse
```
Expected: All PASS, Pint clean, PHPStan 0 errors.

- [ ] **Step 5: Commit**

```bash
git add app/ database/ resources/ routes/ tests/Feature/Public/JobApplicationTest.php tests/Feature/Admin/JobApplicationInboxTest.php
git commit -m "feat(careers): add public job application form, private resume storage, and admin inbox"
```
