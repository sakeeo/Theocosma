# UI/UX Research & Design System Spec — Laravel Company Profile CMS

Dokumen ini merangkum hasil riset UI/UX dashboard CMS modern (referensi: **Linear, Vercel, Payload CMS, Filament, Directus**) dan memetakannya langsung ke kebutuhan [PRD-Laravel-Company-Profile-CMS.md](../PRD-Laravel-Company-Profile-CMS.md) agar siap diimplementasikan di **Figma** maupun **Blade + Tailwind CSS v4 + Alpine.js**.

---

## 1. Karakter & Prinsip Desain ("Clean Editorial Admin")

1. **Monochrome-First, Semantic Accent Only**
   - Permukaan netral berbasis Zinc/Slate (`#FAFAFA` canvas, `#FFFFFF` card, `#E4E4E7` hairline border `1px`).
   - Warna aksen tunggal (`Indigo #4F46E5` atau `Zinc-900 #18181B`) untuk aksi utama; warna semantik (`Emerald`, `Amber`, `Rose`) hanya untuk status (*Published*, *Draft*, *Unread/New*, *Destructive*).
2. **Information Density Tanpa Clutter**
   - Grid 4 kolom untuk metrik ringkas (`DASH-01..03`), tipografi `tabular-nums` untuk semua angka & tanggal agar sejajar vertikal.
   - Tidak ada shadow tebal atau gradient berlebihan; hierarki dibangun lewat kontras tipografi, spacing konsisten (`4px` base unit), dan border tipis `1px`.
3. **Keyboard-First & Low Friction**
   - Global search / Command Palette (`⌘K`) di topbar untuk lompat cepat ke halaman, artikel, media, atau pengaturan.
   - Indikator *unsaved changes*, preview *Signed URL* satu klik, dan *Media Picker Modal* tanpa reload halaman (`9.3`).

---

## 2. Figma Variables & Design Tokens

### 2.1 Color Tokens (Light Mode — Default Clean CMS)

| Token Name (Figma Variable) | Hex | Penggunaan |
| :--- | :--- | :--- |
| `bg/canvas` | `#FAFAFA` | Background utama area konten |
| `bg/surface` | `#FFFFFF` | Card, tabel, sidebar, modal |
| `bg/subtle` | `#F4F4F5` | Hover row, input search, pill netral |
| `border/default` | `#E4E4E7` | Hairline divider (`1px`), card border |
| `border/strong` | `#D4D4D8` | Input border saat default/hover |
| `text/primary` | `#09090B` | Heading, judul tabel, nilai KPI |
| `text/secondary` | `#52525B` | Label, metadata, subtitle |
| `text/muted` | `#71717A` | Placeholder, timestamp, helper text |
| `accent/primary` | `#18181B` | Primary CTA button (clean Vercel style) |
| `accent/brand` | `#4F46E5` | Focus ring, active nav indicator, link |
| `status/published-bg` | `#ECFDF5` | Badge *Published* background |
| `status/published-fg` | `#047857` | Badge *Published* text & dot |
| `status/draft-bg` | `#FEF3C7` | Badge *Draft* background |
| `status/draft-fg` | `#B45309` | Badge *Draft* text & dot |
| `status/unread-bg` | `#EEF2FF` | Badge pesan kontak baru (`new`) |
| `status/unread-fg` | `#4338CA` | Teks badge pesan kontak baru |
| `status/danger-fg` | `#DC2626` | Aksi destruktif (Hapus) & validasi error |

### 2.2 Typography Scale

- **Primary Font**: `Inter` (UI, tabel, form, KPI dengan `font-variant-numeric: tabular-nums`)
- **Monospace Font**: `JetBrains Mono` (slug `/about-us`, redirect path, activity log ID)

| Role | Size / Line-Height | Weight | Tracking |
| :--- | :--- | :--- | :--- |
| Page Title (`H1`) | `20px / 28px` | `600` (SemiBold) | `-0.02em` |
| Section Heading (`H2`) | `14px / 20px` | `600` (SemiBold) | `-0.01em` |
| KPI Metric Value | `28px / 32px` | `600` (SemiBold) | `-0.03em` (`tabular-nums`) |
| Body / Table Cell | `13px / 20px` | `400` / `500` | `0` |
| Sidebar Group Label | `11px / 16px` | `600` (Uppercase) | `+0.06em` |
| Micro / Meta / Badge | `12px / 16px` | `500` (Medium) | `0` |

### 2.3 Layout & Auto-Layout Grid (Figma Frame)

- **Desktop Artboard**: `1440 × 900 px`
- **Sidebar**: Fixed width `240 px`, padding `16 px 12 px`, gap `20 px` antar grup navigasi.
- **Topbar**: Height `56 px`, sticky, border-bottom `1px solid #E4E4E7`, berisi Breadcrumb (kiri), Search `⌘K` (tengah), Quick "+ New" & User Menu (kanan).
- **Main Container**: Max-width `1160 px`, padding `24 px 28 px`, vertical gap `20 px`.
- **Border Radius**: Card `10 px`, Button/Input `8 px`, Badge `9999 px` (pill).

---

## 3. Arsitektur Layar Utama (Sesuai PRD)

### 3.1 Sidebar Navigation (`PRD 9.1`)
- **Overview**: Dashboard (`/admin`)
- **Content**: Pages, Blog Posts, Categories, Media Library
- **Website**: Navigation Menus, URL Redirects, Contact Submissions *(badge jumlah `new`)*
- **System** *(RBAC-aware)*: Users, Roles & Permissions, Website Settings, Activity Logs

### 3.2 Dashboard Overview (`PRD 6.3 DASH-01..06`)
- **Row 1 — Header & Quick Actions (`DASH-06`)**: Salam ringkas + tombol *Lihat Website Publik*, *Unggah Media*, *Tulis Artikel*, dan CTA utama *+ Halaman Baru*.
- **Row 2 — 4 KPI Cards (`DASH-01..03`)**:
  1. Total Pages (`Published` vs `Draft` split bar)
  2. Total Blog Posts (`Published` vs `Draft` split bar)
  3. Unread Contact Messages (`status: new`, link langsung ke inbox)
  4. Media Assets Vault (total file & penggunaan storage)
- **Row 3 — Split 2 Kolom (7/12 + 5/12)**:
  - Kiri: **5 Artikel Terbaru** (`DASH-04`) — judul, kategori, status pill, waktu update, quick edit.
  - Kanan: **5 Pesan Kontak Terbaru** (`DASH-05`, hanya tampil jika punya izin `contacts.manage`) — nama pengirim, subjek, timestamp, badge `New`/`Read`.

### 3.3 Section-Based Page Editor (`PRD 9.2`)
- **Top Sticky Action Bar**: Back to Pages, Status Pill, indikator *Unsaved changes*, tombol **Preview (Signed URL)**, dan **Save Changes**.
- **Kolom Kiri (2/3)**:
  - Page Title + Slug editor (`/company-profile` dengan tombol edit inline).
  - **Section Stack (Sortable Accordion)**: Drag handle `⋮⋮`, ikon tipe section, judul ringkas, toggle `Active/Inactive`, aksi Duplicate/Delete, expand untuk edit field JSON.
  - Tombol **+ Tambah Section** membuka modal grid 11 tipe section (`hero`, `rich_text`, `features`, `services_grid`, `stats`, `testimonials`, `faq`, `cta`, `gallery`, `team`, `contact_block`).
- **Kolom Kanan (1/3)**:
  - **Publishing Card**: Status (`Draft`/`Published`), `published_at` datetime, toggle `Set as Homepage`.
  - **Page Attributes**: Template selector (`default`, `home`, `about`, `services`, `contact`) & Parent Page.
  - **SEO Card**: Meta Title (progress bar 50–60 char), Meta Description (150–160 char), OG Image picker.

---

## 4. Cara Import ke Figma

1. **Import Vector Frame langsung (Tercepat — 1 klik)**:
   - Buka file Figma kamu di browser/desktop, lalu drag & drop [cms-dashboard-figma-frame.svg](./cms-dashboard-figma-frame.svg) langsung ke kanvas Figma. Semua layer, teks, card, dan sidebar otomatis menjadi vector/text node yang bisa diedit!
2. **Import HTML dengan Auto-Layout penuh**:
   - Jalankan plugin Figma **html.to.design** dan import file [cms-dashboard-mockup.html](./cms-dashboard-mockup.html) untuk mengonversi seluruh HTML/CSS menjadi komponen Figma dengan Auto-Layout.
