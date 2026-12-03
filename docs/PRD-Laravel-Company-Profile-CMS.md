# Product Requirements Document (PRD)

## Laravel Company Profile CMS

| Atribut Dokumen | Detail |
| :--- | :--- |
| **Nama Produk** | Laravel Company Profile CMS |
| **Versi Dokumen** | 1.0 (Optimized Edition) |
| **Status** | Siap untuk Implementasi (Ready for Engineering) |
| **Tanggal Pembaruan** | 3 Desember 2026 |
| **Platform** | Web Application (Monolith — Public Website & Custom Admin CMS) |
| **Target Implementasi** | Minimum Viable Product (MVP) |
| **Prinsip Teknis Utama** | Modular Monolith, Custom Blade Admin (No Filament), **Package-First (Open-Source Priority)** |

---

## Ringkasan Perubahan dari Versi 0.1 (Changelog Optimasi)

1. **Penambahan Kebijakan & Matriks Library Open-Source (Bagian 5):** Mengatur tata kelola pemilihan *package* dan memetakan seluruh fungsi komoditas (Auth, RBAC, Slug, Media & Image Processing, SEO, Sitemap, Settings, HTML Sanitizer, Anti-Spam, Tree/Adjacency List, Sortable, Redirect, Activity Log, Backup) ke library open-source teruji agar tim tidak menulis kode dari nol.
2. **Penyelarasan Skema Database (Bagian 7):** Memisahkan tabel domain bisnis custom dari tabel yang dikelola otomatis oleh migrasi library (*vendor migrations*), serta menambahkan pola `media_assets` + `media_usages` untuk mendukung *reusable media library* yang aman dari penghapusan file aktif.
3. **Kelengkapan Traceability Requirement (Bagian 6):** Menambahkan modul **User & Role Management (`USER-*`)** yang sebelumnya belum memiliki daftar requirement fungsional, serta menstandarkan ID pada seluruh modul (`SECT-*`, `RTE-*`, `CAT-*`, `NAV-*`, `SET-*`, `CONT-*`).
4. **Penyempurnaan Celah Teknis & Keamanan:** Menyelaraskan 11 tipe section secara konsisten, menetapkan mekanisme penentuan *Homepage* dinamis (`is_homepage`), mekanisme preview draft berbasis *Laravel Signed URL*, sanitasi SVG/HTML, pencegahan *N+1 query* otomatis (`preventLazyLoading`), serta metrik performa kuantitatif.
5. **Standardisasi Format Dokumen:** Mengubah seluruh tabel format Pandoc ke *GitHub Flavored Markdown (GFM)* dan menambahkan diagram alur arsitektur berbasis Mermaid.

---

## 1. Ringkasan Produk

### 1.1 Deskripsi

**Laravel Company Profile CMS** adalah aplikasi web terpadu untuk mengelola konten, struktur halaman, aset media, navigasi, metadata SEO, dan tampilan website profil perusahaan melalui dashboard admin.

Sistem dibangun di atas **Laravel** dengan **Blade**, **Tailwind CSS**, dan **Alpine.js** sebagai *presentation layer*. Dashboard admin dibangun dengan antarmuka Blade custom yang ringan dan terkontrol penuh (**tanpa menggunakan Filament**), sementara fungsi-fungsi infrastruktur di balik layar memaksimalkan **library open-source matang di ekosistem Laravel** agar pengembangan cepat, aman, dan mudah dirawat.

### 1.2 Visi Produk

Menyediakan fondasi CMS *company profile* yang cepat diimplementasikan, intuitif bagi tim non-teknis, aman secara *default*, unggul dalam SEO teknis, dan dapat digunakan ulang (*reusable boilerplate*) untuk berbagai proyek website perusahaan berikutnya.

### 1.3 Tujuan Bisnis

- Memangkas waktu pembuatan website *company profile* baru melalui pendekatan *Package-First* dan komponen *section* siap pakai.
- Menghilangkan ketergantungan tim operasional/marketing pada developer untuk pembaruan halaman, artikel, menu, dan metadata SEO harian.
- Menjamin standar kualitas SEO teknis (meta tag, Open Graph, Schema.org JSON-LD, sitemap XML, canonical, redirect) sejak hari pertama rilis.
- Menjaga konsistensi identitas visual (*design system*) melalui sistem *Section-Based Page Editor* yang terstruktur—bukan *freeform drag-and-drop* yang rentan merusak tata letak.

### 1.4 Tujuan Pengguna

- **Super Admin & Admin** dapat mengelola pengguna, struktur navigasi, pengaturan perusahaan, SEO global, dan seluruh konten tanpa menyentuh kode.
- **Editor** dapat menulis artikel, menyusun halaman, dan mengunggah media sesuai batas hak aksesnya.
- **Pengunjung Website** dapat mengakses informasi profil perusahaan, layanan, artikel terbaru, dan menghubungi perusahaan dengan cepat di perangkat desktop maupun seluler.

### 1.5 Indikator Keberhasilan MVP (Success Metrics)

| Indikator | Target MVP |
| :--- | :--- |
| **Kemandirian Konten** | 100% perubahan teks, gambar, urutan section, artikel, dan menu dapat dilakukan melalui `/admin` tanpa deploy kode. |
| **Performa Halaman Publik** | TTFB `< 200 ms` (cache aktif), skor Google Lighthouse Performance `>= 90` dan SEO `>= 95` pada halaman utama. |
| **Efisiensi Query** | `0` *N+1 query* pada seluruh *route* publik. |
| **Cakupan Pengujian** | 100% alur kritikal (Auth, RBAC, CRUD Page/Post, Media Upload, SEO Output, Contact Form) tercakup oleh *automated feature tests*. |

---

## 2. Ruang Lingkup Produk

### 2.1 Dalam Ruang Lingkup MVP (In-Scope)

1. Autentikasi admin (login, logout, password reset, rate limiting, status akun aktif/nonaktif).
2. Manajemen pengguna serta otorisasi berbasis Role & Permission (RBAC).
3. Dashboard ringkasan konten dan *quick actions*.
4. Manajemen halaman dinamis (*Pages*) termasuk pengaturan *Homepage* dan *parent-child hierarchy*.
5. *Section-Based Page Editor* dengan 11 tipe section standar, pengurutan ulang (*drag-and-drop*), dan toggle aktif/nonaktif.
6. *Rich Text Editor* terstruktur dengan sanitasi HTML sisi server.
7. Manajemen artikel (*Blog/Posts*) dan kategori berjenjang (*Categories*).
8. *Centralized Media Library* yang dapat digunakan ulang lintas konten, lengkap dengan konversi gambar otomatis (WebP/thumbnail) dan pelacakan penggunaan (*usage check*).
9. Manajemen menu navigasi berjenjang berdasarkan lokasi (*header*, *footer*, dll.).
10. Manajemen SEO per halaman/artikel (Meta tags, Open Graph, Canonical, Robots, JSON-LD Schema.org) dan *URL Redirect* (301/302).
11. Pengaturan umum website (*General, Company Info, Social Media, SEO Defaults*).
12. Formulir kontak publik dengan proteksi anti-spam (*honeypot* + *rate limit*) dan manajemen *submission* di admin.
13. Rendering website publik responsif menggunakan Laravel Blade.
14. Generator otomatis `sitemap.xml` dan pengaturan `robots.txt`.
15. Pencatatan log aktivitas dasar (*audit trail*), prosedur backup terjadwal, dan *automated testing*.

### 2.2 Di Luar Ruang Lingkup MVP (Out-of-Scope)

- Arsitektur *Multi-tenant SaaS* atau satu dashboard untuk banyak domain website.
- *Visual free-form builder* (menggeser piksel/kolom CSS bebas seperti Elementor/Webflow).
- Sistem *plugin/theme marketplace* dinamis.
- Fitur *E-commerce*, keranjang belanja, dan *payment gateway*.
- Manajemen konten multi-bahasa (*multi-language / localization* konten database).
- Alur persetujuan bertingkat (*multi-step editorial approval workflow*).
- Pembuatan konten otomatis berbasis AI (*AI writing assistant*).
- Dashboard analitik trafik internal (digantikan integrasi script pihak ketiga seperti Google Analytics / Plausible bila diperlukan).
- *Visual diff revision history* dan *rollback* per baris.

---

## 3. Target Pengguna dan Hak Akses (RBAC)

### 3.1 User Persona

| Persona | Deskripsi & Kebutuhan Utama |
| :--- | :--- |
| **Super Admin** | Pemilik sistem / IT Lead. Mengelola seluruh konfigurasi teknis, pengguna, role/permission, redirect, dan seluruh modul konten. |
| **Admin** | Pengelola website / Marketing Manager. Mengelola halaman, artikel, media, navigasi, SEO, pengaturan perusahaan, serta pengguna level Editor. |
| **Editor** | Penulis konten / Staff komunikasi. Membuat serta memperbarui draf halaman, artikel, dan aset media; mempublikasikan konten hanya jika diberi izin eksplisit. |
| **Website Visitor** | Calon klien, mitra, atau publik yang membaca profil perusahaan, layanan, artikel, dan mengirimkan pesan melalui formulir kontak. |

### 3.2 Matriks Role dan Permission

| Modul / Aksi | Permission Key (Standar) | Super Admin | Admin | Editor |
| :--- | :--- | :---: | :---: | :---: |
| Akses Dashboard Admin | `dashboard.view` | Ya | Ya | Ya |
| Kelola Pengguna (Admin & Editor) | `users.manage` | Ya | Hanya Editor | Tidak |
| Kelola Role & Permission | `roles.manage` | Ya | Tidak | Tidak |
| Buat & Edit Halaman (Draft) | `pages.create`, `pages.update` | Ya | Ya | Ya |
| Publikasi & Hapus Halaman | `pages.publish`, `pages.delete` | Ya | Ya | Opsional (Izin) |
| Buat & Edit Artikel (Draft) | `posts.create`, `posts.update` | Ya | Ya | Ya |
| Publikasi & Hapus Artikel | `posts.publish`, `posts.delete` | Ya | Ya | Opsional (Izin) |
| Kelola Kategori Artikel | `categories.manage` | Ya | Ya | Ya |
| Unggah & Edit Media | `media.upload`, `media.update` | Ya | Ya | Ya |
| Hapus Media | `media.delete` | Ya | Ya | Tidak |
| Kelola Menu Navigasi | `menus.manage` | Ya | Ya | Tidak |
| Kelola SEO Halaman/Artikel | `seo.manage_content` | Ya | Ya | Ya |
| Kelola Redirect & Robots | `seo.manage_technical` | Ya | Ya | Tidak |
| Kelola Pengaturan Website | `settings.manage` | Ya | Ya | Tidak |
| Lihat & Ubah Status Kontak | `contacts.manage` | Ya | Ya | Tidak |
| Lihat Activity Log | `activity_logs.view` | Ya | Tidak | Tidak |

> [!IMPORTANT]
> **Aturan Keamanan Otorisasi:** Seluruh pemeriksaan hak akses wajib ditegakkan di sisi server (*server-side*) melalui **Laravel Policy**, **Form Request `authorize()`**, dan **Route Middleware** berbasis `spatie/laravel-permission`. Menyembunyikan tombol/menu di Blade UI semata-mata adalah fitur UX, **bukan** mekanisme keamanan. Super Admin diberikan akses penuh melalui `Gate::before`.

---

## 4. Arsitektur Sistem dan Stack Teknologi

### 4.1 Pendekatan Arsitektur

Sistem menggunakan pola **Modular Monolith dengan Service Layer**:

- **Single Codebase & Single Database:** Website publik dan dashboard admin berada dalam satu aplikasi Laravel untuk menyederhanakan deployment dan berbagi model/cache secara langsung.
- **Pemisahan Tanggung Jawab (Separation of Concerns):**
  - **Controllers (`Http/Controllers`):** Tipis (*thin controllers*); hanya menerima HTTP request, memanggil Form Request / Policy / Service, dan mengembalikan Blade view atau redirect response.
  - **Form Requests (`Http/Requests`):** Menangani seluruh validasi struktur input, termasuk validasi dinamis JSON *section* dan *reserved slugs*.
  - **Services / Actions (`Services/`):** Menangani logika bisnis lintas model, transaksi database, sinkronisasi penggunaan media, dan invalidasi cache.
  - **Models (`Models/`):** Mengelola relasi Eloquent, *query scopes* (`published()`), *casts*, dan integrasi *traits* dari library open-source.
  - **Policies (`Policies/`):** Menegakkan aturan otorisasi per entitas.
  - **Blade Components (`resources/views/components`):** Menangani presentasi UI reusable untuk panel admin maupun section halaman publik.

### 4.2 Technology Stack Utama

| Lapisan | Teknologi Standar | Keterangan |
| :--- | :--- | :--- |
| **Backend Framework** | Laravel 12.x (atau LTS aktif terbaru) | Framework utama aplikasi |
| **Runtime** | PHP 8.3+ | Mendukung *typed properties*, *enums*, dan performa JIT modern |
| **Database** | MySQL 8.0+ / MariaDB 10.11+ | Mendukung kolom JSON native, *Common Table Expressions (CTE)*, dan *foreign keys* |
| **Public & Admin UI** | Laravel Blade + Blade Components | Tanpa SPA framework berat; tanpa Filament pada panel admin |
| **Styling** | Tailwind CSS v3/v4 (`forms`, `typography`) | *Utility-first CSS* terkompilasi melalui Vite |
| **Frontend Interactivity** | Alpine.js v3 | State ringan di browser (modal, dropdown, tab, editor wrapper) |
| **Asset Bundler** | Vite (`laravel-vite-plugin`) | Kompilasi CSS/JS dengan *hot reload* dan *hash versioning* |
| **Cache & Queue** | Laravel Cache & Queue (`database` / `redis`) | Default MVP kompatibel dengan `database` driver; siap beralih ke `redis` di produksi |
| **File Storage** | Laravel Filesystem (`public` / S3-compatible) | Abstraksi disk lokal atau *object storage* (AWS S3 / Cloudflare R2) |
| **Testing & QA** | Pest PHP + Larastan + Laravel Pint | Pengujian fitur otomatis, analisis statis, dan pemformat kode |

### 4.3 Area Aplikasi

| Area | Prefix URL | Middleware Utama | Keterangan |
| :--- | :--- | :--- | :--- |
| **Public Website** | `/` | `web`, `redirector` | Halaman publik yang diakses pengunjung dan mesin pencari |
| **Authentication** | `/login`, `/forgot-password` | `web`, `guest`, `throttle` | Autentikasi pengguna internal CMS |
| **Admin Dashboard** | `/admin/*` | `web`, `auth`, `active_user` | Panel pengelolaan konten, media, SEO, dan sistem |
| **Draft Preview** | `/preview/pages/{page}` | `web`, `signed` (atau `auth`) | Pratinjau halaman berstatus draf yang dilindungi tanda tangan kriptografis |

### 4.4 Alur Request Tingkat Tinggi (Request Flow)

```mermaid
flowchart TD
    subgraph Public["Alur Request Pengunjung (Public)"]
        V["Visitor / Search Bot"] --> R1["Route & Redirect Middleware"]
        R1 -->|URL pindah| RED["301/302 Redirect"]
        R1 -->|URL aktif| PC["Public Controller"]
        PC --> CACHE["Cache Layer (Settings, Menu, Page)"]
        CACHE -->|Cache Miss| DB[("MySQL Database")]
        PC --> REG["PageSectionRegistry + HTML Purifier"]
        REG --> BLADE["Blade Template + SEO/Schema Render"]
        BLADE --> V
    end

    subgraph Admin["Alur Request Pengelola (Admin)"]
        ADM["Admin / Editor"] --> MW["Auth + Active User + Spatie Permission"]
        MW --> FR["Form Request Validation + Policy"]
        FR --> SVC["Domain Service (DB Transaction)"]
        SVC --> PKG["Open-Source Libraries (Slug, Media, SEO, ActivityLog)"]
        PKG --> DB
        SVC --> INV["Cache & Sitemap Invalidation"]
        INV --> ADM
    end
```

---

## 5. Kebijakan & Standar Library Open-Source (Package-First Policy)

> [!IMPORTANT]
> **Mandat Arsitektur (Prioritas Library di Atas Kode Custom):**
> Tim pengembang **wajib memprioritaskan penggunaan library open-source yang sudah matang** dibandingkan membangun fungsi dari nol (*from scratch*). Penulisan kode custom hanya diizinkan untuk logika domain spesifik yang tidak tersedia sebagai paket standar atau ketika kustomisasi antarmuka memang menjadi syarat produk (seperti Admin UI Blade tanpa Filament dan komponen visual *Page Sections*).

### 5.1 Prinsip Utama ("Package-First, Custom-Last")

1. **Jangan Menulis Ulang Komoditas (*No Reinventing the Wheel*):** Fitur infrastruktur umum seperti RBAC, pembuatan slug unik, konversi/kompresi gambar, sanitasi XSS HTML, pohon hierarki rekursif (*parent-child*), pengurutan *sort order*, pembuatan XML sitemap, hingga *backup* database tidak boleh ditulis manual.
2. **Gunakan Migrasi & Konvensi Bawaan Paket:** Jika sebuah paket open-source sudah menyediakan skema tabel teruji (contoh: `spatie/laravel-permission` atau `spatie/laravel-settings`), gunakan migrasi resmi paket tersebut daripada membuat tabel serupa secara manual.
3. **Bungkus Ketergantungan Eksternal Secara Tipis (*Thin Integration*):** Konfigurasi library diletakkan pada file `config/*.php` atau dibungkus tipis di dalam `Service` / `Trait` domain agar kode aplikasi tetap bersih dan mudah di-upgrade saat rilis mayor Laravel berikutnya.

### 5.2 Kriteria Tata Kelola & Seleksi Library

Setiap library pihak ketiga yang ditambahkan ke `composer.json` atau `package.json` wajib memenuhi seluruh kriteria berikut:

- **Lisensi Open-Source Permisif:** Wajib berlisensi `MIT`, `BSD-2/3-Clause`, `ISC`, atau `Apache-2.0`. Dilarang memasukkan paket berlisensi *copyleft* ketat (`GPL`/`AGPL`) atau paket berbayar tanpa persetujuan tertulis pemilik proyek.
- **Kesehatan Reputasi & Pemeliharaan:** Memiliki reputasi ekosistem kuat (seperti *Laravel Official Packages*, *Spatie*, *The PHP League*), kompatibel resmi dengan versi Laravel & PHP proyek, aktif menerima pembaruan keamanan dalam 12 bulan terakhir, dan memiliki *automated test suite*.
- **Tidak Mengambil Alih Arsitektur UI yang Dibatasi:** Library tidak boleh memaksakan framework admin penuh seperti Filament/Nova (sesuai batasan arsitektur Blade custom proyek ini).
- **Audit Keamanan Berkala:** Seluruh dependensi wajib lolos pemeriksaan `composer audit` dan `npm audit` (tanpa kerentanan tingkat *High/Critical*) sebelum rilis.

### 5.3 Matriks Library Backend (Composer / Ekosistem Laravel)

Tabel berikut menetapkan library standar yang **wajib diprioritaskan** untuk masing-masing kapabilitas sistem:

| Fungsi Sistem | Library Open-Source Terpilih | Lisensi | Menggantikan Kode Manual Apa? | Catatan Integrasi pada Proyek |
| :--- | :--- | :---: | :--- | :--- |
| **Authentication Scaffolding** | `laravel/breeze` (Blade + Alpine stack) | MIT | Form & controller login, logout, lupa password, session security, dan rate-limiting dasar. | Sesuaikan tampilan Blade auth dengan desain admin; tambahkan pengecekan `is_active` pada `LoginRequest`. |
| **Roles & Permissions (RBAC)** | `spatie/laravel-permission` | MIT | Tabel manual `roles`, `role_user`, `permissions`, middleware role, dan pengecekan Gate manual. | Dipadukan dengan Laravel `Policy` untuk setiap modul (`PagePolicy`, `PostPolicy`, dll.). |
| **Slug Otomatis & Unik** | `spatie/laravel-sluggable` | MIT | Fungsi regex pembuatan slug dan *looping query* penomoran slug duplikat (`slug-1`, `slug-2`). | Digunakan pada model `Page`, `Post`, dan `Category`. Jangan menimpa slug otomatis saat halaman sudah *published* kecuali diubah eksplisit oleh user. |
| **Media Processing & Varian Gambar** | `spatie/laravel-medialibrary` *(dengan engine `spatie/image`)* | MIT | Validasi file mentah, pembacaan dimensi gambar, konversi WebP, *thumbnail generator*, dan antrian pemrosesan gambar. | Dipasang pada model katalog `MediaAsset` (*Centralized Media Vault*) agar 1 gambar tetap dapat dipakai ulang oleh banyak halaman/artikel/section. |
| **Sanitasi File SVG** | `enshrined/svg-sanitize` | MIT | Filter manual XML/SVG saat upload logo atau ikon yang rawan injeksi `<script>` XSS. | Dijalankan otomatis pada service upload media khusus ketika MIME type adalah `image/svg+xml`. |
| **Sanitasi Rich Text HTML** | `stevebauman/purify` *(berbasis HTMLPurifier)* | MIT | Regex pembersih HTML atau `strip_tags()` manual yang berisiko ditembus payload XSS. | Konfigurasikan *whitelist* tag (`p, h2, h3, h4, strong, em, u, ul, ol, li, a, blockquote, img`) saat menyimpan atau merender konten rich text. |
| **Hierarki Pohon (Parent-Child)** | `staudenmeir/laravel-adjacency-list` | MIT | Fungsi rekursif PHP yang memicu *N+1 query* saat memuat sub-halaman, sub-kategori, dan *nested menu*. | Memanfaatkan *Recursive CTE* MySQL 8 untuk memuat pohon menu, breadcrumb, dan kategori dalam **1 query**. |
| **Pengurutan Urutan (Sort Order)** | `spatie/eloquent-sortable` | MIT | Kalkulasi penggeseran indeks angka `sort_order` manual saat menambah/memindah item. | Diterapkan pada `PageSection` dan `MenuItem`. |
| **SEO Metadata & Open Graph** | `ralphjsmit/laravel-seo` | MIT | Pembuatan tabel polimorfik SEO manual, *fallback logic* meta tag, dan komponen Blade `<meta>` manual. | Pasang trait `HasSEO` pada `Page` dan `Post`; dukung fallback otomatis dari pengaturan global website. |
| **Structured Data (JSON-LD)** | `spatie/schema-org` | MIT | Penyusunan array/string JSON-LD rawan salah ketik untuk Schema `Organization`, `WebSite`, `Article`, `FAQPage`, dan `BreadcrumbList`. | Dipanggil melalui *Service/Builder* SEO sesuai tipe halaman dan section aktif (misal section FAQ otomatis men-generate schema FAQ). |
| **Generator Sitemap XML** | `spatie/laravel-sitemap` | MIT | Pembuatan view XML sitemap manual dan pemformatan tag `<loc>` / `<lastmod>`. | Di-generate ulang via *queued job* saat halaman/artikel dipublikasikan dan dijadwalkan harian via scheduler. |
| **Manajemen Redirect 301/302** | `spatie/laravel-missing-page-redirector` | MIT | Middleware pencocokan URL lama ke URL baru dari nol. | Buat implementasi tipis `DatabaseRedirector` yang membaca tabel `redirects` dengan dukungan *cache*. |
| **Website Settings** | `spatie/laravel-settings` | MIT | Query key-value `settings` mentah tanpa tipe data dan *cache invalidation* manual. | Definisikan class bertipe kuat: `GeneralSettings`, `CompanySettings`, `SocialSettings`, dan `SeoDefaultSettings`. |
| **Anti-Spam Formulir Kontak** | `spatie/laravel-honeypot` | MIT | Pembuatan jebakan *hidden field* dan validasi *timestamp* kecepatan pengisian form manual. | Dipasang pada `<form>` kontak publik bersama `RateLimiter` bawaan Laravel, tanpa mengganggu UX pengunjung dengan CAPTCHA rumit. |
| **Filter & Sort Tabel Admin** | `spatie/laravel-query-builder` | MIT | Percabangan `if ($request->filled(...))` berulang di controller untuk filter status, kategori, dan urutan tabel admin. | Menstandarkan query pencarian dan filter pada daftar Pages, Posts, Media, dan Contact Submissions. |
| **Audit / Activity Log** | `spatie/laravel-activitylog` | MIT | Pembuatan tabel `activity_logs` dan *model observer* pencatat perubahan field manual. | Mencatat aksi penting admin (login, publish/unpublish, hapus data, perubahan settings/user). |
| **Backup Database & Media** | `spatie/laravel-backup` | MIT | Pembuatan script bash `mysqldump`, kompresi arsip storage, dan rotasi retensi backup manual. | Dijadwalkan otomatis melalui `routes/console.php` ke disk lokal/eksternal beserta notifikasi jika gagal. |

### 5.4 Matriks Library Frontend & Antarmuka (NPM & Blade UI)

| Kebutuhan UI / Interaksi | Library Open-Source Terpilih | Lisensi | Fungsi Utama |
| :--- | :--- | :---: | :--- |
| **CSS Framework & Tipografi** | `tailwindcss`, `@tailwindcss/forms`, `@tailwindcss/typography` | MIT | Styling konsisten untuk form admin dan pewarnaan otomatis konten artikel/rich text (`prose`). |
| **State & Interaktivitas Ringan** | `alpinejs`, `@alpinejs/focus`, `@alpinejs/collapse` | MIT | Mengelola modal *media picker*, *accordion* form section, tab SEO, konfirmasi hapus, dan navigasi mobile. |
| **Rich Text Editor (WYSIWYG)** | `@tiptap/core`, `@tiptap/starter-kit`, `@tiptap/extension-link`, `@tiptap/extension-underline`, `@tiptap/extension-image` | MIT | Editor teks modern *headless* yang dibungkus menjadi komponen Blade/Alpine `<x-admin.rich-editor>` (bebas batas kuota API cloud seperti TinyMCE modern). |
| **Drag-and-Drop Reordering** | `sortablejs` | MIT | Mengurutkan urutan *Page Sections* dan struktur *Navigation Menu Items* secara visual di panel admin. |
| **Sistem Ikon** | `mallardduck/blade-lucide-icons` *(Lucide Icons)* | ISC / MIT | Komponen SVG ikon konsisten untuk navigasi dashboard admin maupun pilihan ikon pada section *Features/Services*. |

### 5.5 Library Kualitas Kode, Pengujian & Diagnostik Developer (`require-dev`)

| Kebutuhan QA | Library Open-Source Terpilih | Fungsi Utama |
| :--- | :--- | :--- |
| **Automated Testing** | `pestphp/pest`, `pestphp/pest-plugin-laravel` | Penulisan *Feature Test* dan *Unit Test* yang ekspresif dan ringkas. |
| **Static Analysis** | `larastan/larastan` (PHPStan) | Menangkap bug tipe data, pemanggilan relasi/method tidak valid sebelum runtime (minimal Level 5). |
| **Code Style Formatter** | `laravel/pint` | Menjaga konsistensi standar penulisan kode PSR-12 / Laravel secara otomatis. |
| **N+1 & Query Profiler** | `barryvdh/laravel-debugbar` | Memantau jumlah query database, penggunaan memori, dan *cache hit* selama tahap pengembangan. |

### 5.6 Batasan Kode yang Tetap Dibuat Custom (Core Product Domain)

Agar batasan rekayasa jelas, kode yang memang dirancang secara *custom* oleh tim dibatasi pada:

1. **`PageSectionRegistry` & Skema Section:** Pendaftaran 11 tipe section, aturan validasi field per tipe section, serta komponen form input section di panel admin.
2. **Blade Templates & Komponen Visual Publik:** Seluruh desain antarmuka halaman publik (`resources/views/public/*` dan `resources/views/components/sections/*`) agar sesuai identitas brand perusahaan.
3. **Antarmuka Dashboard Admin Blade:** Layout admin, komponen tabel, modal pemilih media (*Media Picker Modal*), dan *Page Editor* yang merangkai library di atas tanpa menggunakan Filament.
4. **Pelacakan Pemakaian Media (`MediaUsageService`):** Pencatatan relasi pemakaian `MediaAsset` di dalam halaman, artikel, SEO, maupun JSON *page sections* untuk mencegah *broken images* saat media akan dihapus.

---

## 6. Functional Requirements

Prioritas menggunakan metode MoSCoW: **Must** (wajib untuk rilis MVP), **Should** (penting dan direkomendasikan masuk MVP), **Could** (opsional bila waktu mencukupi).

### 6.1 Authentication (`AUTH`)

**Implementasi Utama:** `laravel/breeze` (Blade) + custom middleware `EnsureUserIsActive`.

| ID | Requirement | Prioritas |
| :--- | :--- | :---: |
| `AUTH-01` | Sistem menyediakan halaman login khusus pengelola pada `/login`. | Must |
| `AUTH-02` | Sistem memverifikasi kredensial email dan password serta melakukan regenerasi session ID setelah login berhasil. | Must |
| `AUTH-03` | Sistem menyediakan mekanisme logout (`POST /logout`) yang menginvalidasi sesi dan CSRF token pengguna. | Must |
| `AUTH-04` | Sistem menolak akses seluruh route `/admin/*` bagi pengunjung yang belum terautentikasi dan mengarahkannya ke `/login`. | Must |
| `AUTH-05` | Sistem memblokir proses login serta menghentikan sesi berjalan secara otomatis apabila atribut `is_active` pengguna bernilai `false`. | Must |
| `AUTH-06` | Sistem menyediakan fitur lupa password dan *password reset* melalui tautan bertanda tangan yang dikirim ke email terdaftar. | Should |
| `AUTH-07` | Sistem menerapkan *rate limiting* ketat pada endpoint login dan lupa password (maksimal 5 percobaan gagal per menit per kombinasi email + IP). | Must |
| `AUTH-08` | Sistem mencatat waktu `last_login_at` dan entri log aktivitas setiap kali pengguna berhasil masuk. | Should |

### 6.2 User & Role Management (`USER`)

**Implementasi Utama:** `spatie/laravel-permission` + `UserPolicy`.

| ID | Requirement | Prioritas |
| :--- | :--- | :---: |
| `USER-01` | Super Admin dapat melihat daftar pengguna, menambah pengguna baru, mengubah profil/password, dan menetapkan role (`Super Admin`, `Admin`, `Editor`). | Must |
| `USER-02` | Pengguna dengan role `Admin` hanya dapat membuat atau mengelola akun dengan role `Editor` (tidak dapat memodifikasi sesama `Admin` atau `Super Admin`). | Must |
| `USER-03` | Pengguna berwenang dapat menonaktifkan/mengaktifkan kembali akun pengguna (`is_active`), tetapi sistem mencegah pengguna menonaktifkan atau menghapus akunnya sendiri. | Must |
| `USER-04` | Sistem menjamin selalu terdapat minimal satu akun `Super Admin` aktif di dalam database (mencegah *lockout* total). | Must |
| `USER-05` | Super Admin dapat mengonfigurasi izin granular (*permissions*) tambahan pada role `Editor` (misalnya izin `pages.publish` atau `posts.publish`). | Should |

### 6.3 Dashboard (`DASH`)

**Deskripsi:** Menampilkan ringkasan metrik konten dan pintasan kerja cepat setelah login.

| ID | Requirement | Prioritas |
| :--- | :--- | :---: |
| `DASH-01` | Menampilkan total halaman (beserta rincian *Published* vs *Draft*). | Must |
| `DASH-02` | Menampilkan total artikel blog (beserta rincian *Published* vs *Draft*). | Must |
| `DASH-03` | Menampilkan jumlah pesan formulir kontak baru (*status: unread/new*). | Must |
| `DASH-04` | Menampilkan daftar 5 artikel yang terakhir diperbarui atau dipublikasikan. | Should |
| `DASH-05` | Menampilkan daftar 5 *submission* kontak terbaru (hanya untuk role yang memiliki izin `contacts.manage`). | Should |
| `DASH-06` | Menyediakan tombol *Quick Action* (Buat Halaman Baru, Tulis Artikel Baru, Unggah Media, Lihat Website Publik) sesuai izin pengguna. | Should |

### 6.4 Page Management (`PAGE`)

**Implementasi Utama:** `spatie/laravel-sluggable`, `staudenmeir/laravel-adjacency-list`, Laravel Signed URLs.

| ID | Requirement | Prioritas |
| :--- | :--- | :---: |
| `PAGE-01` | Pengguna berwenang dapat membuat, melihat daftar, mencari, memfilter, dan memperbarui halaman. | Must |
| `PAGE-02` | Pengguna berwenang dapat menghapus halaman (*soft delete* opsional atau konfirmasi ketat; halaman yang ditetapkan sebagai *Homepage* aktif tidak boleh dihapus sebelum *Homepage* dipindahkan). | Must |
| `PAGE-03` | Sistem menghasilkan `slug` URL-friendly secara otomatis dari judul saat pembuatan awal, serta mengizinkan kustomisasi slug manual. | Must |
| `PAGE-04` | Sistem memvalidasi keunikan `slug` dan menolak penggunaan kata kunci *reserved routes* (`admin`, `login`, `blog`, `preview`, dll.). | Must |
| `PAGE-05` | Pengguna dapat menandai satu halaman *Published* sebagai **Homepage** utama (`/`), yang otomatis mencabut penanda *Homepage* dari halaman sebelumnya dalam satu transaksi. | Must |
| `PAGE-06` | Pengguna dapat mengatur status halaman (`draft` atau `published`) serta atribut waktu `published_at`. Halaman hanya tampil ke publik jika `status = published` dan `published_at <= now()`. | Must |
| `PAGE-07` | Pengguna dapat memilih *Page Template* yang terdaftar di sistem (`default`, `home`, `about`, `services`, `contact`). | Must |
| `PAGE-08` | Pengguna dapat mengatur *parent page* untuk membentuk hierarki halaman dan *breadcrumb* (mencegah *circular parent reference*). | Should |
| `PAGE-09` | Sistem menyediakan fitur **Preview Halaman Draft** menggunakan *Temporary Signed URL* (berlaku terbatas, misal 60 menit) atau sesi login admin aktif, tanpa mengekspos draf ke publik umum. | Should |
| `PAGE-10` | Pengguna dapat mengelola daftar, isi, urutan, dan status aktif *section* di dalam halaman pada satu alur kerja editor terpadu. | Must |

### 6.5 Section-Based Page Editor (`SECT`)

**Implementasi Utama:** `PageSectionRegistry` (Custom Domain), `spatie/eloquent-sortable`, `sortablejs`, Alpine.js.

#### Daftar 11 Tipe Section Standar MVP

| Kode Tipe (`type`) | Nama Section | Skema Field Utama (`content` JSON) |
| :--- | :--- | :--- |
| `hero` | Hero Banner | `heading` (req), `subheading`, `description`, `background_media_id`, `primary_cta_label`, `primary_cta_url`, `secondary_cta_label`, `secondary_cta_url` |
| `about` | About Summary | `badge_text`, `heading` (req), `content_html` (rich text), `media_id`, `image_position` (`left`/`right`), `highlights[]` |
| `services` | Services Grid | `heading` (req), `description`, `items[]` (`icon`, `title` [req], `description`, `media_id`, `link_url`) |
| `features` | Key Features | `heading` (req), `description`, `columns` (`2`/`3`/`4`), `items[]` (`icon` [req], `title` [req], `description`) |
| `statistics` | Company Statistics | `heading`, `items[]` (`value` [req], `suffix`, `label` [req]) |
| `testimonials` | Client Testimonials | `heading` (req), `items[]` (`quote` [req], `author_name` [req], `author_role`, `company_name`, `avatar_media_id`) |
| `clients_partners` | Clients / Partners | `heading`, `display_style` (`grid`/`marquee`), `items[]` (`company_name` [req], `logo_media_id` [req], `website_url`) |
| `gallery` | Media Gallery | `heading`, `description`, `items[]` (`media_id` [req], `caption`) |
| `faq` | Frequently Asked Questions | `heading` (req), `description`, `enable_faq_schema` (bool), `items[]` (`question` [req], `answer_html` [req]) |
| `cta` | Call to Action Banner | `heading` (req), `description`, `button_label` (req), `button_url` (req), `theme_variant` (`primary`/`dark`/`light`) |
| `contact` | Contact Info & Form | `heading` (req), `description`, `show_company_info` (bool), `show_contact_form` (bool), `map_embed_url` (validated HTTPS iframe URL) |

#### Kebutuhan Fungsional Section Editor

| ID | Requirement | Prioritas |
| :--- | :--- | :---: |
| `SECT-01` | Admin/Editor dapat menambahkan satu atau beberapa section ke halaman dari daftar tipe section yang terdaftar pada `PageSectionRegistry`. | Must |
| `SECT-02` | Admin/Editor dapat mengisi dan memperbarui field setiap section melalui form terstruktur (termasuk *repeatable items* seperti daftar layanan/FAQ melalui Alpine.js). | Must |
| `SECT-03` | Admin/Editor dapat mengubah urutan section secara *drag-and-drop* (`sortablejs`) maupun tombol naik/turun yang memperbarui `sort_order`. | Must |
| `SECT-04` | Admin/Editor dapat menonaktifkan sementara (`is_active = false`) atau mengaktifkan kembali section tanpa menghapus datanya. | Must |
| `SECT-05` | Admin/Editor dapat menghapus section dari halaman dengan konfirmasi. | Must |
| `SECT-06` | Sistem memvalidasi struktur dan tipe data JSON `content` secara spesifik sesuai aturan `rules()` masing-masing tipe section di `PageSectionRegistry`. | Must |
| `SECT-07` | Sistem hanya menerima dan merender tipe section yang terdaftar dalam *whitelist* `PageSectionRegistry` (menolak injeksi nama view bebas). | Must |
| `SECT-08` | Setiap Blade component section wajib memiliki *graceful fallback* tampilan apabila field opsional (seperti gambar sekunder atau subjudul) dikosongkan. | Must |
| `SECT-09` | Page editor MVP **tidak** mengizinkan injeksi kode CSS bebas, `<script>` JavaScript, atau markup layout mentah dari panel admin. | Must |

### 6.6 Rich Text Content (`RTE`)

**Implementasi Utama:** Tiptap JS (`@tiptap/*`) di sisi klien + `stevebauman/purify` di sisi server.

| ID | Requirement | Prioritas |
| :--- | :--- | :---: |
| `RTE-01` | Menyediakan komponen editor teks terformat untuk isi artikel (`Post::content`) dan field rich text tertentu pada section (`about`, `faq`). | Must |
| `RTE-02` | Mendukung pemformatan standar: *Bold, Italic, Underline, Heading (`H2`–`H4`), Bullet List, Ordered List, Blockquote*, dan *Hyperlink* (`href`, `target`, `rel`). | Must |
| `RTE-03` | Mendukung penyisipan gambar dari *Media Library* ke dalam isi artikel lengkap dengan atribut `alt`. | Should |
| `RTE-04` | Seluruh input rich text **wajib** disanitasi di sisi server menggunakan `stevebauman/purify` sebelum disimpan/dirender untuk menghapus `<script>`, `onerror`, `javascript:` URI, dan atribut berbahaya lainnya. | Must |
| `RTE-05` | Tautan eksternal dengan `target="_blank"` otomatis ditambahkan atribut keamanan `rel="noopener noreferrer"`. | Must |

### 6.7 Blog / Post Management (`BLOG`)

**Implementasi Utama:** `spatie/laravel-sluggable`, `spatie/laravel-query-builder`.

| ID | Requirement | Prioritas |
| :--- | :--- | :---: |
| `BLOG-01` | Pengguna berwenang dapat membuat, mengedit, mencari, memfilter (berdasarkan status/kategori), dan menghapus artikel. | Must |
| `BLOG-02` | Mengatur judul, `slug` unik (otomatis dari judul atau manual), `excerpt` ringkasan, dan `content` rich text. | Must |
| `BLOG-03` | Mengaitkan artikel dengan satu kategori utama (`category_id`) dan satu gambar sampul (`featured_media_id`) dari Media Library. | Must |
| `BLOG-04` | Mengatur status publikasi (`draft` / `published`) serta tanggal publikasi (`published_at`). | Must |
| `BLOG-05` | Menampilkan halaman indeks blog publik (`/blog`) dengan *pagination*, urutan terbaru, nama kategori, gambar sampul, dan ringkasan. | Must |
| `BLOG-06` | Menampilkan halaman detail artikel publik (`/blog/{slug}`) lengkap dengan informasi penulis, tanggal rilis, kategori, dan navigasi *breadcrumb*. | Must |
| `BLOG-07` | Artikel berstatus `draft` atau dengan `published_at > now()` dilarang tampil di daftar publik, daftar kategori, maupun `sitemap.xml` (menghasilkan `404` jika diakses publik). | Must |

### 6.8 Category Management (`CAT`)

**Implementasi Utama:** `spatie/laravel-sluggable`, `staudenmeir/laravel-adjacency-list`.

| ID | Requirement | Prioritas |
| :--- | :--- | :---: |
| `CAT-01` | Pengguna berwenang dapat membuat, mengubah, dan menghapus kategori artikel. | Must |
| `CAT-02` | Mengatur nama kategori, `slug` unik otomatis/manual, deskripsi opsional, dan `parent_id` untuk sub-kategori. | Must |
| `CAT-03` | Saat kategori dihapus, sistem mencegah penghapusan jika masih memiliki artikel aktif atau memindahkan `category_id` artikel terkait menjadi `null` (`ON DELETE SET NULL`) dengan pemberitahuan jelas. | Must |
| `CAT-04` | Menampilkan halaman daftar artikel publik berdasarkan slug kategori (`/blog/category/{slug}`) dengan *pagination*. | Must |

### 6.9 Media Library & Asset Vault (`MEDIA`)

**Implementasi Utama:** Model `MediaAsset` + `spatie/laravel-medialibrary` + `enshrined/svg-sanitize` + `MediaUsageService`.

| ID | Requirement | Prioritas |
| :--- | :--- | :---: |
| `MEDIA-01` | Pengguna dapat mengunggah file gambar melalui halaman Media Library maupun melalui *Media Picker Modal* langsung dari dalam form Page/Section/Post/Settings. | Must |
| `MEDIA-02` | Membatasi tipe MIME yang diizinkan secara ketat (`image/jpeg`, `image/png`, `image/webp`, `image/svg+xml`) dan ukuran maksimal file (default `5 MB`, dapat dikonfigurasi). | Must |
| `MEDIA-03` | File bertipe `image/svg+xml` wajib disanitasi menggunakan `enshrined/svg-sanitize` sebelum disimpan, dan hanya role `Super Admin` / `Admin` yang diizinkan mengunggah SVG. | Must |
| `MEDIA-04` | Sistem menghasilkan varian gambar teroptimasi secara otomatis menggunakan `spatie/laravel-medialibrary` dalam format **WebP** (`thumb` 300px, `medium` 800px, `large` 1600px, dan `og` 1200x630px). | Should |
| `MEDIA-05` | Menampilkan katalog media dalam tampilan *grid* dengan fitur pencarian nama/ALT text, pratinjau gambar, dimensi piksel, tipe MIME, dan ukuran file. | Must |
| `MEDIA-06` | Pengguna dapat mengedit metadata `title` dan `alt_text` pada aset media kapan saja, dan perubahan `alt_text` otomatis tercermin pada halaman yang menggunakannya. | Must |
| `MEDIA-07` | Sistem melacak penggunaan setiap `MediaAsset` pada tabel `media_usages` (mencakup Featured Image, Section JSON, OG Image, dan Logo/Favicon Settings). | Must |
| `MEDIA-08` | Sistem **menolak penghapusan** aset media yang masih tercatat aktif di `media_usages` dan menampilkan daftar halaman/artikel/pengaturan mana saja yang sedang memakainya. | Must |

### 6.10 Navigation Management (`NAV`)

**Implementasi Utama:** `staudenmeir/laravel-adjacency-list`, `spatie/eloquent-sortable`, `sortablejs`, Laravel Cache.

| ID | Requirement | Prioritas |
| :--- | :--- | :---: |
| `NAV-01` | Admin dapat mengelola menu berdasarkan lokasi penempatan yang terdaftar (minimal `header_primary` dan `footer_primary`). | Must |
| `NAV-02` | Admin dapat menambah, mengedit, dan menghapus item menu dengan pilihan sumber tautan: memilih dari Halaman internal yang ada, atau memasukkan URL custom/eksternal. | Must |
| `NAV-03` | Mendukung struktur menu bersarang (*parent-child* maksimal 2–3 level kedalaman untuk menjaga kerapian UI publik). | Must |
| `NAV-04` | Mendukung pengurutan ulang item menu secara visual (*drag-and-drop*) dan toggle status aktif/nonaktif (`is_active`). | Must |
| `NAV-05` | Mendukung pengaturan target pembukaan tautan (`_self` atau `_blank`) dengan validasi skema URL yang aman (hanya `/path`, `http://`, `https://`, `mailto:`, `tel:` — menolak `javascript:`). | Must |
| `NAV-06` | Struktur pohon navigasi disimpan di dalam *cache* dan otomatis di-invalidasi setiap kali menu atau slug halaman terkait diperbarui. | Must |

### 6.11 SEO Manager & Redirects (`SEO`)

**Implementasi Utama:** `ralphjsmit/laravel-seo`, `spatie/schema-org`, `spatie/laravel-sitemap`, `spatie/laravel-missing-page-redirector`.

| ID | Requirement | Prioritas |
| :--- | :--- | :---: |
| `SEO-01` | Menyediakan panel pengaturan SEO pada setiap Halaman dan Artikel untuk mengatur `meta_title`, `meta_description`, `canonical_url`, dan direktif `robots` (`index,follow`, `noindex,follow`, dll.). | Must |
| `SEO-02` | Menyediakan pengaturan Open Graph (`og_title`, `og_description`, `og_image` dari Media Library) beserta dukungan otomatis Twitter Card (`summary_large_image`). | Should |
| `SEO-03` | Menerapkan rantai *fallback* cerdas: jika field SEO spesifik halaman kosong, sistem otomatis menurunkan nilai dari judul/ringkasan/gambar konten, lalu ke *SEO Defaults* di General Settings. | Must |
| `SEO-04` | Menghasilkan `/sitemap.xml` secara otomatis menggunakan `spatie/laravel-sitemap` yang hanya memuat halaman dan artikel *Published* dengan direktif `index` (mengecualikan konten `draft` dan `noindex`). | Must |
| `SEO-05` | Menyediakan endpoint `/robots.txt` dinamis yang menyertakan lokasi `Sitemap:` dan dapat disesuaikan aturan *Disallow*-nya melalui pengaturan SEO teknis. | Must |
| `SEO-06` | Merender *Structured Data* JSON-LD valid menggunakan `spatie/schema-org`: `Organization` & `WebSite` di beranda, `WebPage` & `BreadcrumbList` di halaman dalam, `Article` di detail blog, dan `FAQPage` bila halaman memuat section FAQ aktif. | Should |
| `SEO-07` | Menyediakan modul pengelolaan URL Redirect (`source_path` -> `destination_url`, kode status `301` atau `302`, status aktif) dengan pencegahan *redirect loop* sederhana. | Should |

### 6.12 General Website Settings (`SET`)

**Implementasi Utama:** `spatie/laravel-settings` (otomatis ter-cache & bertipe kuat).

| ID | Kelompok Settings | Daftar Atribut Konfigurasi | Prioritas |
| :--- | :--- | :--- | :---: |
| `SET-01` | **General** | `site_name`, `site_tagline`, `logo_media_id`, `logo_dark_media_id` (opsional), `favicon_media_id`, `default_locale` (`id`), `timezone` (`Asia/Jakarta`). | Must |
| `SET-02` | **Company Info** | `company_legal_name`, `company_email`, `company_phone`, `company_whatsapp` (opsional), `company_address`, `business_description`, `operating_hours`. | Must |
| `SET-03` | **Social Media** | URL tervalidasi untuk `instagram_url`, `linkedin_url`, `facebook_url`, `youtube_url`, `x_url`, `tiktok_url`. | Should |
| `SET-04` | **SEO & Technical** | `default_meta_title_suffix`, `default_meta_description`, `default_og_media_id`, `robots_txt_custom_rules`. | Must |

### 6.13 Contact Form & Submissions (`CONT`)

**Implementasi Utama:** `spatie/laravel-honeypot` + Laravel `RateLimiter` + Notification (opsional email).

| ID | Requirement | Prioritas |
| :--- | :--- | :---: |
| `CONT-01` | Pengunjung dapat mengirimkan pesan melalui formulir kontak dengan field: `name` (req), `email` (req, valid email), `phone` (opsional), `subject` (req), dan `message` (req, maks 5000 karakter). | Must |
| `CONT-02` | Melindungi endpoint pengiriman dari bot otomatis menggunakan `spatie/laravel-honeypot` (jebakan *hidden input* + batas minimum waktu pengisian form) serta *rate limit* maksimal 3 pengiriman per 10 menit per alamat IP. | Must |
| `CONT-03` | Menyimpan setiap pengiriman valid ke tabel `contact_submissions` lengkap dengan stempel waktu `submitted_at`, `ip_address` (atau hash), dan `user_agent` untuk audit spam. | Must |
| `CONT-04` | Admin dapat melihat daftar *submission*, memfilter berdasarkan status, membaca detail pesan, mengubah status (`new`, `read`, `replied`, `archived`/`spam`), dan menghapus pesan spam. | Must |
| `CONT-05` | Mengirimkan notifikasi email asinkron (*queued*) ke alamat `company_email` saat pesan kontak baru masuk (jika SMTP telah dikonfigurasi). | Should |
| `CONT-06` | Data *submission* bersifat privat dan dilarang keras dapat diakses dari endpoint publik mana pun. | Must |

---

## 7. Arsitektur Database

Sesuai kebijakan **Package-First (Bagian 5)**, skema database dibagi menjadi dua kelompok tegas agar tidak terjadi duplikasi tabel antara kode aplikasi dan library open-source.

### 7.1 Tabel yang Dikelola oleh Library Open-Source (Vendor Migrations)

Developer **tidak membuat migrasi manual** untuk tabel-tabel berikut, melainkan mempublikasikan dan menjalankan migrasi resmi dari masing-masing paket:

| Paket Open-Source | Tabel yang Dihasilkan | Fungsi Utama |
| :--- | :--- | :--- |
| `spatie/laravel-permission` | `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions` | Menyimpan definisi role, permission granular, dan relasi ke model `User` *(menggantikan tabel manual `roles`, `role_user`, `permissions`, `permission_role` pada Draft 0.1)*. |
| `spatie/laravel-medialibrary` | `media` | Menyimpan informasi fisik file, disk, MIME type, ukuran byte, serta daftar varian konversi WebP yang terhubung ke `MediaAsset`. |
| `ralphjsmit/laravel-seo` | `seo` | Menyimpan metadata SEO polimorfik (`model_type`, `model_id`, `title`, `description`, `image`, `author`, `robots`, `canonical_url`) untuk `Page` dan `Post` *(menggantikan tabel manual `seo_metadata` pada Draft 0.1)*. |
| `spatie/laravel-settings` | `settings` | Menyimpan konfigurasi website bertipe (`group`, `name`, `locked`, `payload`) dengan mekanisme *auto-caching*. |
| `spatie/laravel-activitylog` | `activity_log` | Menyimpan jejak audit aktivitas pengguna admin (`causer`, `subject`, `event`, `properties`). |

### 7.2 Tabel Domain Aplikasi (Custom Migrations)

Tabel-tabel berikut spesifik terhadap domain CMS dan dibuat melalui migrasi proyek:

#### 1. `users` (Perluasan Migrasi Default Laravel)
- `id` (BIGINT, PK)
- `name` (VARCHAR 150)
- `email` (VARCHAR 191, UNIQUE)
- `password` (VARCHAR 255)
- `is_active` (BOOLEAN, default `true`, INDEX)
- `last_login_at` (TIMESTAMP, nullable)
- `email_verified_at` (TIMESTAMP, nullable)
- `remember_token`, `created_at`, `updated_at`

#### 2. `media_assets` (Katalog Media Terpusat / Reusable Vault)
*Model ini mengimplementasikan `HasMedia` dari `spatie/laravel-medialibrary` sehingga 1 aset gambar dapat direferensikan berkali-kali oleh berbagai entitas.*
- `id` (BIGINT, PK)
- `title` (VARCHAR 200)
- `alt_text` (VARCHAR 255, nullable)
- `caption` (TEXT, nullable)
- `width` (INT UNSIGNED, nullable)
- `height` (INT UNSIGNED, nullable)
- `uploaded_by` (FK -> `users.id`, `ON DELETE SET NULL`, nullable)
- `created_at`, `updated_at`

#### 3. `media_usages` (Pelacak Pemakaian Media Lintas Konten & JSON)
- `id` (BIGINT, PK)
- `media_asset_id` (FK -> `media_assets.id`, `ON DELETE RESTRICT`, INDEX)
- `usable_type` (VARCHAR 100) — mis. `App\Models\PageSection`, `App\Models\Post`, `Settings`
- `usable_id` (BIGINT UNSIGNED)
- `field_key` (VARCHAR 100) — mis. `featured_media_id`, `content.background_media_id`
- `created_at`, `updated_at`
- *Composite Index:* `(usable_type, usable_id)`

#### 4. `pages`
- `id` (BIGINT, PK)
- `parent_id` (FK -> `pages.id`, `ON DELETE SET NULL`, nullable)
- `title` (VARCHAR 200)
- `slug` (VARCHAR 200, UNIQUE)
- `is_homepage` (BOOLEAN, default `false`, INDEX)
- `template` (VARCHAR 50, default `'default'`)
- `status` (VARCHAR 20: `'draft'` | `'published'`, INDEX)
- `sort_order` (INT UNSIGNED, default `0`)
- `published_at` (TIMESTAMP, nullable, INDEX)
- `created_by` (FK -> `users.id`, `ON DELETE SET NULL`, nullable)
- `updated_by` (FK -> `users.id`, `ON DELETE SET NULL`, nullable)
- `created_at`, `updated_at`, `deleted_at` (Soft Deletes)

#### 5. `page_sections`
- `id` (BIGINT, PK)
- `page_id` (FK -> `pages.id`, `ON DELETE CASCADE`)
- `type` (VARCHAR 50, INDEX)
- `content` (JSON)
- `sort_order` (INT UNSIGNED, default `0`)
- `is_active` (BOOLEAN, default `true`)
- `created_at`, `updated_at`
- *Composite Index:* `(page_id, is_active, sort_order)`

#### 6. `categories`
- `id` (BIGINT, PK)
- `parent_id` (FK -> `categories.id`, `ON DELETE SET NULL`, nullable)
- `name` (VARCHAR 150)
- `slug` (VARCHAR 160, UNIQUE)
- `description` (TEXT, nullable)
- `created_at`, `updated_at`

#### 7. `posts`
- `id` (BIGINT, PK)
- `author_id` (FK -> `users.id`, `ON DELETE RESTRICT`)
- `category_id` (FK -> `categories.id`, `ON DELETE SET NULL`, nullable)
- `featured_media_id` (FK -> `media_assets.id`, `ON DELETE SET NULL`, nullable)
- `title` (VARCHAR 200)
- `slug` (VARCHAR 200, UNIQUE)
- `excerpt` (TEXT, nullable)
- `content` (LONGTEXT)
- `status` (VARCHAR 20: `'draft'` | `'published'`, INDEX)
- `published_at` (TIMESTAMP, nullable, INDEX)
- `created_at`, `updated_at`, `deleted_at` (Soft Deletes)
- *Composite Index:* `(status, published_at)`

#### 8. `menus` & `menu_items`
- **`menus`:** `id`, `name` (VARCHAR 100), `location` (VARCHAR 50, UNIQUE — mis. `header_primary`, `footer_primary`), `timestamps`.
- **`menu_items`:** `id`, `menu_id` (FK -> `menus.id`, `ON DELETE CASCADE`), `parent_id` (FK -> `menu_items.id`, `ON DELETE CASCADE`, nullable), `page_id` (FK -> `pages.id`, `ON DELETE SET NULL`, nullable — agar URL otomatis mengikuti jika slug halaman berubah), `title` (VARCHAR 120), `url` (VARCHAR 500, nullable jika `page_id` terisi), `target` (`'_self'` | `'_blank'`, default `'_self'`), `sort_order` (INT UNSIGNED), `is_active` (BOOLEAN, default `true`), `timestamps`.

#### 9. `redirects`
- `id` (BIGINT, PK)
- `source_path` (VARCHAR 255, UNIQUE — dinormalisasi diawali `/`)
- `destination_url` (VARCHAR 500)
- `status_code` (SMALLINT UNSIGNED: `301` | `302`, default `301`)
- `is_active` (BOOLEAN, default `true`, INDEX)
- `created_at`, `updated_at`

#### 10. `contact_submissions`
- `id` (BIGINT, PK)
- `name` (VARCHAR 150)
- `email` (VARCHAR 191)
- `phone` (VARCHAR 40, nullable)
- `subject` (VARCHAR 200)
- `message` (TEXT)
- `status` (VARCHAR 20: `'new'` | `'read'` | `'replied'` | `'spam'`, default `'new'`, INDEX)
- `ip_address` (VARCHAR 45, nullable)
- `user_agent` (VARCHAR 255, nullable)
- `submitted_at` (TIMESTAMP, INDEX)
- `created_at`, `updated_at`

### 7.3 Aturan Desain Database

1. **Integritas Referensial:** Seluruh relasi utama wajib menggunakan *foreign key constraints* di level database.
2. **Transaksi Atomik:** Penyimpanan halaman beserta daftar *sections*, *SEO metadata*, dan sinkronisasi `media_usages` wajib dibungkus dalam `DB::transaction()`.
3. **Disiplin Penggunaan JSON:** Kolom JSON hanya digunakan untuk `page_sections.content` (karena variasi skema antar tipe section) dan payload paket vendor. Data yang perlu difilter atau di-join pada query utama dilarang disimpan di dalam JSON.
4. **Penautan Menu Dinamis (`page_id`):** Jika item menu menautkan ke halaman internal melalui `page_id`, perubahan slug pada halaman tersebut tidak akan menyebabkan *broken link* pada menu navigasi.

---

## 8. Arsitektur Rendering Halaman dan Template

### 8.1 Daftar Page Template Awal

Template menentukan kerangka luar halaman (*shell*, *header variant*, *sidebar/breadcrumb*), sedangkan *Page Sections* menyusun blok konten di dalamnya:

- `default` — Halaman informasi umum dengan header standar dan *breadcrumb*.
- `home` — Kerangka khusus beranda (mendukung *full-bleed hero* di atas lipatan pertama dan Schema `Organization` + `WebSite`).
- `about` — Kerangka halaman profil perusahaan.
- `services` — Kerangka halaman daftar/detail layanan.
- `contact` — Kerangka halaman kontak perusahaan.

### 8.2 Section Registry (Whitelist Pattern)

`App\Support\PageSectionRegistry` adalah satu-satunya sumber kebenaran (*single source of truth*) yang memetakan kode tipe section ke komponen Blade publik, komponen form admin, dan aturan validasinya:

| Section Type (`type`) | Public Blade Component | Admin Form Partial |
| :--- | :--- | :--- |
| `hero` | `components.sections.hero` | `admin.pages.sections.hero` |
| `about` | `components.sections.about` | `admin.pages.sections.about` |
| `services` | `components.sections.services` | `admin.pages.sections.services` |
| `features` | `components.sections.features` | `admin.pages.sections.features` |
| `statistics` | `components.sections.statistics` | `admin.pages.sections.statistics` |
| `testimonials` | `components.sections.testimonials` | `admin.pages.sections.testimonials` |
| `clients_partners` | `components.sections.clients-partners` | `admin.pages.sections.clients-partners` |
| `gallery` | `components.sections.gallery` | `admin.pages.sections.gallery` |
| `faq` | `components.sections.faq` | `admin.pages.sections.faq` |
| `cta` | `components.sections.cta` | `admin.pages.sections.cta` |
| `contact` | `components.sections.contact` | `admin.pages.sections.contact` |

> [!CAUTION]
> **Larangan Dynamic View Injection:** Dilarang memanggil `@include('components.sections.' . $section->type)` secara mentah dari nilai database. Selalu ambil nama komponen melalui lookup *whitelist* `PageSectionRegistry::resolveView($section->type)`.

### 8.3 Aturan Rendering Publik & Pencegahan N+1

1. **Batch Media Hydration:** Sebelum halaman dirender, seluruh ID `media_asset_id` yang direferensikan oleh daftar JSON *sections* pada halaman tersebut dikumpulkan dan di-*eager load* dalam **satu query `WHERE IN`** (`MediaAsset::with('media')->whereIn('id', $ids)->get()->keyBy('id')`), sehingga komponen section tidak pernah menjalankan query database di dalam *loop* Blade!
2. **Isolasi Kegagalan Section:** Jika terdapat kode `type` section lama/tidak dikenal di database, sistem mencatat peringatan ke log (`Log::warning()`) dan melewati section tersebut tanpa menyebabkan halaman publik mengalami *500 Internal Server Error*.
3. **Optimasi Gambar LCP vs Lazy Load:** Section urutan pertama (`index === 0`, umumnya `hero`) merender gambar utama dengan `loading="eager"` dan `fetchpriority="high"` untuk mengoptimalkan *Largest Contentful Paint (LCP)*; seluruh gambar pada section berikutnya otomatis menggunakan `loading="lazy"` dan `decoding="async"`.

---

## 9. Kebutuhan Antarmuka Admin (Admin UI/UX)

### 9.1 Struktur Navigasi Sidebar Admin

- **Overview**
  - Dashboard (`/admin`)
- **Content**
  - Pages (`/admin/pages`)
  - Blog Posts (`/admin/posts`)
  - Categories (`/admin/categories`)
  - Media Library (`/admin/media`)
- **Website**
  - Navigation Menus (`/admin/menus`)
  - URL Redirects (`/admin/redirects`)
  - Contact Submissions (`/admin/contact-submissions`) *(dengan badge jumlah pesan `new`)*
- **System** *(ditampilkan sesuai permission pengguna)*
  - Users (`/admin/users`)
  - Roles & Permissions (`/admin/roles`)
  - Website Settings (`/admin/settings`)
  - Activity Logs (`/admin/activity-logs`)

### 9.2 Tata Letak Page Editor (Dua Kolom Responsif)

1. **Kolom Utama (Kiri — 2/3 Lebar):**
   - Input `Page Title` dan `Slug` (dengan generator otomatis dan tombol edit slug).
   - **Daftar Section (Accordion + Drag Handle `sortablejs`):**
     - Header tiap kartu section menampilkan ikon tipe, ringkasan judul section, toggle `Active/Inactive`, tombol duplikat/hapus, dan tombol buka/tutup form.
     - Tombol **"+ Tambah Section"** membuka modal pemilih 11 tipe section lengkap dengan deskripsi singkat fungsinya.
2. **Sidebar Pengaturan (Kanan — 1/3 Lebar):**
   - Panel Publikasi: pemilih `Status` (`Draft` / `Published`), input `Publish Date`, toggle `Set as Homepage`, tombol `Save`, dan tombol `Preview` (membuka tab baru menggunakan Signed URL).
   - Pemilih `Page Template` dan `Parent Page`.
   - Panel/Tab **SEO Settings** (Meta Title dengan indikator panjang karakter 50–60 char, Meta Description 150–160 char, Canonical URL, Robots Directive, dan Open Graph Image Picker).

### 9.3 Standar UX dan Aksesibilitas Admin

- Form selalu mempertahankan nilai input terakhir (`old()`) dan menyorot pesan error tepat di bawah field terkait ketika validasi gagal, termasuk di dalam item section.
- Peringatan *unsaved changes* (`beforeunload`) ketika pengguna mencoba meninggalkan editor halaman/artikel yang belum disimpan.
- Modal pemilih media (*Media Picker Modal* berbasis Alpine.js) memungkinkan pengguna memilih gambar yang sudah ada atau mengunggah gambar baru tanpa me-*reload* halaman editor dan kehilangan progres ketikan.
- Seluruh aksi destruktif (hapus halaman, artikel, media, user, redirect) wajib melalui dialog konfirmasi yang jelas.
- Responsif penuh pada layar desktop dan tablet (`>= 768px`) serta tetap dapat dioperasikan pada layar mobile untuk pengeditan darurat.

---

## 10. Struktur URL dan Routing

### 10.1 Struktur URL Publik

| Halaman / Fungsi | Pola URL | Urutan Prioritas Route |
| :--- | :--- | :---: |
| Homepage | `/` | 1 |
| Sitemap & Robots | `/sitemap.xml`, `/robots.txt` | 2 |
| Pengiriman Kontak | `POST /contact/submit` | 3 |
| Draft Preview | `/preview/pages/{page}` | 4 |
| Blog Index | `/blog` | 5 |
| Blog per Kategori | `/blog/category/{category:slug}` | 6 |
| Blog Detail | `/blog/{post:slug}` | 7 |
| Halaman Dinamis (Catch-All) | `/{slug}` *(atau berjenjang `/{slug}`)* | **Terakhir (Fallback sebelum 404/Redirector)** |

### 10.2 Struktur URL Admin

| Modul | Pola URL Resource |
| :--- | :--- |
| Dashboard | `/admin` |
| Pages | `/admin/pages`, `/admin/pages/create`, `/admin/pages/{page}/edit` |
| Posts | `/admin/posts`, `/admin/posts/create`, `/admin/posts/{post}/edit` |
| Categories | `/admin/categories` |
| Media Library | `/admin/media` (+ JSON endpoint `/admin/media/picker` untuk modal internal) |
| Navigation Menus | `/admin/menus`, `/admin/menus/{menu}/edit` |
| Redirects | `/admin/redirects` |
| Contact Submissions | `/admin/contact-submissions`, `/admin/contact-submissions/{submission}` |
| Users & Roles | `/admin/users`, `/admin/roles` |
| Settings | `/admin/settings/{group?}` (`general`, `company`, `social`, `seo`) |
| Activity Logs | `/admin/activity-logs` |

### 10.3 Daftar Reserved Slugs

Validasi `NotReservedSlug` wajib menolak slug halaman pada level root yang sama dengan daftar berikut:
`admin`, `login`, `logout`, `register`, `password`, `forgot-password`, `reset-password`, `verify-email`, `blog`, `contact/submit`, `preview`, `sitemap.xml`, `robots.txt`, `storage`, `build`, `assets`, `up`, `api`, `livewire`.

---

## 11. Non-Functional Requirements (NFR)

### 11.1 Keamanan (Security)

- **Password & Session:** Hashing menggunakan `bcrypt` / `argon2id`, session cookie `HttpOnly`, `SameSite=Lax`, dan `Secure` pada HTTPS produksi.
- **Perlindungan XSS Berlapis:** Escaping otomatis Blade `{{ }}` untuk seluruh teks biasa; ekspresi `{!! !!}` **hanya** boleh dipanggil pada konten yang telah melewati service `Purify::clean()` (`stevebauman/purify`) atau output builder `spatie/schema-org`.
- **Keamanan File Upload:** Validasi ekstensi sekaligus *real MIME type* dari header biner file (bukan sekadar ekstensi nama file), penamaan ulang file secara aman oleh `spatie/laravel-medialibrary`, larangan eksekusi script PHP pada direktori `storage/app/public`, dan sanitasi wajib untuk SVG (`enshrined/svg-sanitize`).
- **Security Headers:** Menerapkan middleware HTTP headers standar di produksi (`X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`).
- **Error Handling Produksi:** `APP_DEBUG=false` wajib pada produksi; halaman error `403`, `404`, `419`, `429`, dan `500` menggunakan tampilan custom ramah pengguna tanpa membocorkan *stack trace*.

### 11.2 Performa (Performance)

- **Strict Lazy Loading Guard:** Mengaktifkan `Model::preventLazyLoading(! app()->isProduction())` di `AppServiceProvider` agar setiap *N+1 query* langsung terdeteksi dan digagalkan sejak tahap coding/testing.
- **Strategi Caching & Invalidation:**
  - Settings dicache otomatis oleh `spatie/laravel-settings`.
  - Pohon menu navigasi dan tabel *redirects* dicache menggunakan `Cache::rememberForever()` dan dihapus otomatis melalui *Model Observer / Service* saat terjadi perubahan.
- **Target Baseline Performa:**
  - *Time to First Byte (TTFB)* halaman publik dengan cache aktif: `< 200 ms`.
  - *Largest Contentful Paint (LCP)*: `< 2.5 detik`; *Cumulative Layout Shift (CLS)*: `< 0.1` (dengan selalu menyertakan atribut `width` dan `height` pada elemen `<img>`).

### 11.3 Reliabilitas & Backup

- Jadwal backup otomatis harian menggunakan `spatie/laravel-backup` (mencakup dump database MySQL dan folder media `storage/app/public`), lengkap dengan pembersihan arsip kedaluwarsa (`backup:clean`).
- Seluruh pemrosesan konversi gambar berukuran besar dan pengiriman email kontak dijalankan melalui **Laravel Queue** agar respons HTTP pengguna tetap instan dan tahan kegagalan sementara (*retryable*).

### 11.4 Maintainability

- Kode wajib lulus `vendor/bin/pint --test` (gaya penulisan standar Laravel) dan `vendor/bin/phpstan analyse` (Larastan minimal Level 5) tanpa error.
- Tersedia `DatabaseSeeder` lengkap yang menyiapkan role, permission standar, akun Super Admin awal, pengaturan default perusahaan, menu contoh, dan halaman *Homepage* contoh beserta section awal agar proyek baru dapat langsung dijalankan dengan satu perintah `php artisan migrate --seed`.

---

## 12. Pengujian dan Kriteria Penerimaan (Testing & Acceptance Criteria)

Seluruh kriteria di bawah wajib dibuktikan melalui *automated test* menggunakan **Pest PHP** (`php artisan test`):

### 12.1 Authentication & RBAC
- Pengguna aktif dengan kredensial valid berhasil masuk ke `/admin`; pengguna dengan `is_active = false` ditolak meskipun password benar.
- Percobaan login gagal ke-6 dalam 1 menit ditolak dengan status `429 Too Many Requests`.
- Pengguna dengan role `Editor` mendapat status `403 Forbidden` saat mengakses endpoint `/admin/settings`, `/admin/users`, `/admin/menus`, atau mencoba mempublikasikan konten tanpa permission `*.publish`.

### 12.2 Page & Section Editor
- Pembuatan halaman menghasilkan slug unik secara otomatis; percobaan memakai *reserved slug* (seperti `admin` atau `blog`) ditolak oleh validasi.
- Penandaan halaman baru sebagai *Homepage* otomatis menjadikan halaman tersebut merespons pada `/`, dan halaman *Homepage* sebelumnya berpindah menjadi halaman slug biasa.
- Halaman `draft` mengembalikan `404` pada URL publik, tetapi dapat dilihat melalui *Signed Preview URL* yang valid.
- Section tampil persis mengikuti urutan `sort_order`, hanya merender section dengan `is_active = true`, dan tidak memicu *N+1 query* ketika memuat gambar dari Media Library.

### 12.3 Rich Text & Keamanan XSS
- Payload berbahaya seperti `<script>alert(1)</script>` atau `<img src=x onerror=alert(1)>` pada isi artikel maupun rich text section bersih terhapus setelah melewati pipeline penyimpanan/rendering (`stevebauman/purify`).

### 12.4 Blog & Kategori
- Artikel `published` muncul pada `/blog`, `/blog/category/{slug}`, dan `/blog/{slug}`, sedangkan artikel `draft` atau terjadwal di masa depan (`published_at > now()`) menghasilkan `404`.

### 12.5 Media Library
- Upload file JPG/PNG/WebP di bawah batas ukuran berhasil membuat `MediaAsset` dan varian konversinya; upload file `.php`/`.exe` atau melebihi batas ukuran ditolak.
- Percobaan menghapus `MediaAsset` yang sedang dipakai di dalam JSON `page_sections` atau `Post::featured_media_id` ditolak dengan pesan informatif lokasi penggunaannya.

### 12.6 SEO, Sitemap & Redirect
- Tag `<title>`, `<meta name="description">`, `<link rel="canonical">`, `<meta name="robots">`, Open Graph, dan `<script type="application/ld+json">` tampil akurat sesuai data atau aturan *fallback* settings.
- Endpoint `/sitemap.xml` hanya memuat URL publik `published` berstatus `index`.
- Aturan aktif pada modul Redirect mengarahkan pengunjung dari URL lama ke URL tujuan dengan kode HTTP `301` atau `302` yang sesuai.

### 12.7 Contact Form
- Pengiriman form valid tersimpan ke database dengan status `new`; isian *honeypot* yang terisi oleh bot atau pengiriman beruntun melebihi batas *rate limit* ditolak.

---

## 13. Roadmap Pengembangan MVP (Dioptimasi dengan Package-First)

Dengan memaksimalkan library open-source untuk fungsi komoditas, estimasi pengerjaan oleh **1 developer berpengalaman adalah 4–5 minggu efektif** (atau **6 minggu** termasuk *buffer* desain UI publik dan *hardening* produksi):

| Fase | Durasi | Fokus Pekerjaan & Integrasi Library | Deliverable Utama |
| :--- | :---: | :--- | :--- |
| **M1 — Foundation & RBAC** | Minggu 1 | Setup Laravel 12, Vite, Tailwind, Alpine; instalasi `breeze`, `spatie/laravel-permission`, `spatie/laravel-settings`, `spatie/laravel-activitylog`; pembuatan layout Admin Blade, manajemen User/Role, dan halaman Website Settings. | Admin login aman, RBAC berfungsi, Settings & Audit Log siap. |
| **M2 — Media Vault & Content Core** | Minggu 2 | Implementasi `MediaAsset` + `spatie/laravel-medialibrary` + `enshrined/svg-sanitize` + *Media Picker Modal*; CRUD Categories & Posts dengan `spatie/laravel-sluggable`, Tiptap editor, dan `stevebauman/purify`. | Media Library reusable, Blog & Kategori siap pakai. |
| **M3 — Pages & Section Builder** | Minggu 3 | Implementasi CRUD Pages (`staudenmeir/laravel-adjacency-list`, Signed Preview URL, Homepage toggle), `PageSectionRegistry` (11 section), pengurutan `spatie/eloquent-sortable` + `sortablejs`, dan `MediaUsageService`. | Page Builder berbasis section selesai & tervalidasi. |
| **M4 — Public Website, Nav & Contact** | Minggu 4 | Pembuatan Blade layout publik & 11 komponen visual section (eager-loaded media), manajemen Menu (`menus` + `sortablejs`), dan Contact Form (`spatie/laravel-honeypot` + `RateLimiter` + Inbox Admin). | Website publik utuh, responsif, bebas N+1 query. |
| **M5 — Technical SEO & Redirects** | Minggu 5 | Integrasi `ralphjsmit/laravel-seo` pada form Page/Post, builder JSON-LD `spatie/schema-org`, generator `spatie/laravel-sitemap`, `robots.txt`, dan modul Redirect (`spatie/laravel-missing-page-redirector`). | CMS siap indeks mesin pencari (SEO-complete). |
| **M6 — QA, Security & Release** | Minggu 6 | Penulisan *Pest Feature Tests* menyeluruh, audit statis Larastan & Pint, konfigurasi `spatie/laravel-backup`, pengujian Lighthouse/Core Web Vitals, dokumentasi deployment, dan rilis produksi. | MVP Production Release. |

---

## 14. Struktur Direktori Proyek yang Direkomendasikan

```text
laravel-company-profile-cms/
├── app/
│   ├── Enums/                          # ContentStatus, SubmissionStatus, MenuTarget
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/                  # Thin controllers untuk area /admin
│   │   │   └── Public/                 # PageController, BlogController, ContactController, SitemapController
│   │   ├── Middleware/                 # EnsureUserIsActive, SecurityHeaders
│   │   └── Requests/
│   │       ├── Admin/                  # StorePageRequest, UpdatePageRequest, MediaUploadRequest, dll.
│   │       └── Public/                 # ContactSubmissionRequest
│   ├── Models/                         # User, Page, PageSection, Post, Category, MediaAsset, MediaUsage, Menu, MenuItem, Redirect, ContactSubmission
│   ├── Policies/                       # PagePolicy, PostPolicy, MediaAssetPolicy, UserPolicy, dll.
│   ├── Rules/                          # NotReservedSlug
│   ├── Services/
│   │   ├── Media/                      # MediaVaultService, MediaUsageService, SvgSanitizerService
│   │   ├── Navigation/                 # MenuCacheService
│   │   ├── Pages/                      # PageEditorService, SectionHydratorService
│   │   └── Seo/                        # StructuredDataService, SitemapGeneratorService, DatabaseRedirector
│   ├── Settings/                       # Class spatie/laravel-settings (GeneralSettings, CompanySettings, SocialSettings, SeoDefaultSettings)
│   └── Support/
│       └── PageSectionRegistry.php     # Whitelist definisi, skema validasi, dan pemetaan view 11 section
├── config/
│   ├── permission.php                  # Konfigurasi spatie/laravel-permission
│   ├── media-library.php               # Konfigurasi spatie/laravel-medialibrary
│   ├── purify.php                      # Whitelist tag HTML stevebauman/purify
│   ├── seo.php                         # Konfigurasi ralphjsmit/laravel-seo
│   ├── honeypot.php                    # Konfigurasi spatie/laravel-honeypot
│   └── backup.php                      # Konfigurasi spatie/laravel-backup
├── database/
│   ├── factories/
│   ├── migrations/
│   ├── seeders/                        # RolePermissionSeeder, InitialContentSeeder, DatabaseSeeder
│   └── settings/                       # Migrasi nilai default spatie/laravel-settings
├── docs/
│   └── PRD-Laravel-Company-Profile-CMS.md
├── resources/
│   ├── css/
│   │   ├── admin.css
│   │   └── public.css
│   ├── js/
│   │   ├── admin/                      # Inisialisasi Alpine, Tiptap wrapper, SortableJS, Media Picker
│   │   └── public/                     # Interaksi ringan website publik (mobile nav, FAQ accordion)
│   └── views/
│       ├── admin/                      # Halaman CRUD panel admin
│       ├── public/                     # Template halaman publik & blog
│       ├── components/
│       │   ├── admin/                  # Komponen UI admin (table, input, modal, rich-editor, media-picker)
│       │   └── sections/               # 11 Blade component section publik
│       └── layouts/                    # admin.blade.php, public.blade.php, guest.blade.php
├── routes/
│   ├── web.php                         # Route publik & preview
│   ├── admin.php                       # Route terproteksi /admin/*
│   ├── auth.php                        # Route autentikasi Breeze
│   └── console.php                     # Penjadwalan sitemap & backup harian
└── tests/
    ├── Feature/
    │   ├── Admin/
    │   └── Public/
    └── Unit/
```

---

## 15. Manajemen Risiko dan Mitigasi

| Risiko | Dampak | Strategi Mitigasi |
| :--- | :--- | :--- |
| **Scope Creep pada Page Builder** | Waktu pengembangan membengkak menjadi visual builder rumit | Kunci ruang lingkup MVP pada 11 section terstruktur tanpa *custom CSS/grid builder* bebas. |
| **Celah XSS dari Rich Text atau File SVG** | Pengambilalihan sesi admin / defacement | Wajibkan sanitasi server-side `stevebauman/purify` untuk HTML dan `enshrined/svg-sanitize` + pembatasan role untuk file SVG. |
| **Ketergantungan pada Library Pihak Ketiga (*Dependency Risk*)** | Hambatan saat *upgrade* mayor Laravel di masa depan | Hanya gunakan paket berstandar ekosistem tinggi (Spatie, Laravel Official, League) berlisensi MIT, batasi versi semver di `composer.json`, dan hindari memodifikasi file di dalam `vendor/`. |
| **Gambar Rusak (*Broken Images*) Akibat Media Dihapus** | Tampilan publik cacat pada section JSON atau OG image | Terapkan tabel `media_usages` yang disinkronkan saat simpan konten dan blokir penghapusan media selama masih bereferensi aktif. |
| **Penurunan Performa Akibat Query Berulang di Section** | Halaman lambat (*N+1 query*) saat section memuat banyak gambar | Gunakan `SectionHydratorService` untuk memuat seluruh `MediaAsset` halaman dalam 1 query batch dan aktifkan `Model::preventLazyLoading()`. |
| **Bentrok Slug dengan Route Sistem** | Halaman sistem seperti `/blog` atau `/admin` tertimpa atau error | Terapkan urutan registrasi route (route statis didaftarkan lebih dulu sebelum `/{slug}`) ditambah validasi `NotReservedSlug`. |
| **Konten Lama Tampil Akibat Cache Stale** | Pengunjung tidak melihat pembaruan menu/pengaturan | Pusatkan invalidasi cache pada Service/Observer setiap kali model `Menu`, `Page`, `Redirect`, atau `Settings` disimpan. |
| **Kehilangan Data Produksi** | Kerugian operasional apabila server bermasalah | Otomatiskan backup database + media harian melalui `spatie/laravel-backup` ke lokasi penyimpanan terpisah. |

---

## 16. Pengembangan Masa Depan (Post-MVP Roadmap)

Fitur-fitur berikut sengaja ditunda ke Fase 2+ setelah MVP stabil di produksi:

1. **Content Workflow & Versioning:** Riwayat revisi konten (*revision history & rollback* menggunakan paket seperti `overtrue/laravel-versionable`), penjadwalan rilis otomatis via cron, dan alur *review/approval* editor ke admin.
2. **Page Builder Lanjutan:** *Global reusable sections* (satu blok CTA diubah, seluruh halaman ikut berubah), *section presets*, duplikasi halaman sekali klik, dan *split-screen live preview*.
3. **Localization (Multi-Bahasa):** Dukungan konten dwibahasa (mis. Indonesia & Inggris) memanfaatkan `spatie/laravel-translatable` dan `mcamara/laravel-localization`.
4. **SEO & Integrasi Lanjutan:** Pemeriksa skor keterbacaan/SEO di editor, ekspor/impor CSV redirect massal, integrasi webhook/CRM pada formulir kontak, dan integrasi metrik Google Search Console.
5. **AI Editorial Assistant:** Pembuatan draf *meta description*, saran ringkasan artikel (*excerpt*), dan *alt text* otomatis berbasis API LLM.

---

## 17. Definition of Done (DoD) MVP

Rilis MVP dinyatakan **Selesai (Done)** apabila seluruh poin berikut terpenuhi:

1. Seluruh modul *Must-have* (`AUTH`, `USER`, `DASH`, `PAGE`, `SECT`, `RTE`, `BLOG`, `CAT`, `MEDIA`, `NAV`, `SEO`, `SET`, `CONT`) berfungsi dari ujung ke ujung tanpa error.
2. Kebijakan **Package-First** diterapkan secara konsisten; tidak ada duplikasi kode manual untuk fungsi yang sudah dicakup oleh library standar pada Bagian 5.
3. Seluruh 11 tipe section terdaftar pada `PageSectionRegistry`, dapat diurutkan di admin, tervalidasi, dan tampil responsif di website publik.
4. Pengecekan hak akses berjalan di sisi server untuk `Super Admin`, `Admin`, dan `Editor`.
5. Sitemap XML, `robots.txt`, metadata SEO, Open Graph, dan JSON-LD Schema dasar tervalidasi bersih.
6. Seluruh *Pest Feature Tests* lulus (`100% green`), analisis statis `Larastan` lulus, `Laravel Pint` bersih, dan `composer audit` / `npm audit` bebas dari celah keamanan kritikal.
7. Tidak ditemukan *N+1 query* pada seluruh halaman publik (`preventLazyLoading` aktif).
8. `DatabaseSeeder` awal serta dokumentasi instalasi, konfigurasi environment, queue, dan prosedur backup (`spatie/laravel-backup`) telah tersedia di repositori.

---

## 18. Catatan Keputusan Arsitektur (Architecture Decisions)

| Topik Keputusan | Ketetapan untuk MVP | Status |
| :--- | :--- | :---: |
| **Model Deployment** | *Single-website / single-tenant installation* per repositori/instansiasi | Ditetapkan (Asumsi Default) |
| **Strategi Kode vs Paket** | **Package-First (Open-Source Priority)** — wajib memakai paket teruji untuk fitur komoditas | **Ditetapkan** |
| **Antarmuka Admin** | Custom Laravel Blade + Tailwind CSS + Alpine.js (tanpa Filament) | **Ditetapkan** |
| **Pendekatan Page Builder** | *Structured Section-Based Editor* (11 section whitelist) + Tiptap Rich Text | **Ditetapkan** |
| **Database Utama** | MySQL 8.0+ / MariaDB 10.11+ (mendukung JSON & Recursive CTE) | Direkomendasikan |
| **Modul Blog** | Termasuk dalam cakupan inti MVP | Direkomendasikan |
| **Multi-bahasa & Revisi** | Ditunda ke Fase 2 (Post-MVP) untuk menjaga kecepatan rilis awal | Direkomendasikan |

> **Catatan Konfirmasi:** Apabila sebelum tahap migrasi database terdapat kebutuhan spesifik klien yang mengubah asumsi *single-website* atau membutuhkan dukungan multi-bahasa sejak hari pertama, keputusan pada tabel di atas perlu diperbarui terlebih dahulu karena berdampak langsung pada struktur kolom konten (`spatie/laravel-translatable`).

---

*End of PRD Version 1.0*
