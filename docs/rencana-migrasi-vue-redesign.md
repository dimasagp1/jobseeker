# Rencana Implementasi: Redesign Full Vue 3, Theme Engine, Email Google SMTP & Penghapusan Role Company

Dokumen ini merangkum arsitektur, inventaris lengkap seluruh view saat ini, serta rencana eksekusi bertahap untuk pembaruan portal rekrutmen **HerbaTech Job Portal**.

---

## 1. Keputusan Utama yang Sudah Ditetapkan

1. **Stack Frontend**: **Laravel + Inertia.js + Vue 3 + Tailwind CSS** (migrasi bertahap per modul; backend Laravel, middleware role, Eloquent, dan generator PDF tetap digunakan).
2. **Penyederhanaan Role (2 Role: `admin` & `seeker`)**:
   - Role `company` **dihapus** sebagai akun login/panel terpisah.
   - Seluruh fitur manajemen HR yang sebelumnya berada di panel Company (update status cepat, tab jadwal wawancara, download cover letter, dan pratinjau/export PDF psikotes) digabungkan ke panel **Admin**.
   - Model/tabel `companies` tetap dipertahankan secara internal sebagai penyimpanan identitas & branding portal (`Company::first()` / `$siteSettings`) serta relasi `jobs.company_id`.
3. **Dark Mode & Palet Warna Pribadi per User**:
   - Setiap user (`admin` maupun `seeker`) dapat memilih mode tampilan (**Light / Dark / System**) dan **palet warna pribadi** (preset maupun *custom color picker*) yang tersimpan di profil user + `localStorage`.
4. **Pengaturan Notifikasi Email & SMTP Gmail**:
   - Pengaturan email dikelola dari halaman **Admin Settings** dan disimpan di database dengan **Google App Password** terenkripsi (`encrypted` cast), dilengkapi switch aktif/nonaktif per event notifikasi dan tombol **Kirim Email Tes**.
5. **Template Non-UI Tetap Blade Server-Side**:
   - Template PDF **DomPDF** dan template **Email** tetap dirender di server menggunakan Blade.

---

## 2. Rekap Lengkap Seluruh View (`resources/views/`) — Total 102 File

| Kategori | Jumlah | Migrasi ke Vue | Tetap Blade (Server) | Dihapus |
| --- | ---: | ---: | ---: | ---: |
| Public, Auth & Akun Bersama | 13 | 13 | 0 | 0 |
| Panel Seeker | 22 | 22 | 0 | 0 |
| Panel Admin | 29 | 27 | 0 | 2 |
| Panel Company (termasuk PDF) | 13 | 0 | 5 | 8 |
| Template Email | 1 | 0 | 1 | 0 |
| Layouts, Partials, Components & Legacy | 24 | 12 | 0 | 12 |
| **Total** | **102** | **74** | **6** | **22** |

> *Catatan jumlah:* Pada kelompok Layouts/Partials/Components (24 file): `layouts/public`, `layouts/guest`, `layouts/seeker`, `layouts/admin`, `layouts/app`, `layouts/navigation`, `partials/navbar`, `partials/footer`, `partials/application-references` digantikan oleh layout & komponen Vue (9 file), sedangkan `layouts/company`, `dashboard.blade.php`, dan 13 file `components/*.blade.php` Breeze (15 file) dihapus setelah seluruh halaman termigrasi—sehingga proporsi ringkasannya: 71–74 file diganti komponen Vue, 6 file tetap Blade (PDF + Email), dan sisanya dibersihkan/dihapus.

### 2.1 Public, Auth & Profil Akun Bersama (13 File → Migrasi ke Vue)
- **Public (`3`)**:
  - `welcome.blade.php` → `Public/Home.vue`
  - `public/jobs/index.blade.php` → `Public/Jobs/Index.vue`
  - `public/jobs/show.blade.php` → `Public/Jobs/Show.vue`
- **Auth (`6`)**:
  - `auth/login.blade.php` → `Auth/Login.vue`
  - `auth/register.blade.php` → `Auth/Register.vue`
  - `auth/forgot-password.blade.php` → `Auth/ForgotPassword.vue`
  - `auth/reset-password.blade.php` → `Auth/ResetPassword.vue`
  - `auth/verify-email.blade.php` → `Auth/VerifyEmail.vue`
  - `auth/confirm-password.blade.php` → `Auth/ConfirmPassword.vue`
- **Akun Bersama (`4` → digabung ke `Profile/Edit.vue`)**:
  - `profile/edit.blade.php`
  - `profile/partials/update-profile-information-form.blade.php`
  - `profile/partials/update-password-form.blade.php`
  - `profile/partials/delete-user-form.blade.php`

### 2.2 Panel Seeker / Pelamar (22 File → Migrasi ke Vue)
- **Dashboard, Lowongan & Lamaran (`8`)**:
  - `seeker/dashboard/index.blade.php` → `Seeker/Dashboard.vue`
  - `seeker/saved-jobs/index.blade.php` → `Seeker/SavedJobs/Index.vue`
  - `seeker/jobs/index.blade.php` → `Seeker/Jobs/Index.vue`
  - `seeker/jobs/show.blade.php` → `Seeker/Jobs/Show.vue`
  - `seeker/jobs/apply.blade.php` + `seeker/jobs/partials/reference-item.blade.php` → `Seeker/Jobs/Apply.vue` + `Components/WorkReferenceCard.vue`
  - `seeker/applications/index.blade.php` → `Seeker/Applications/Index.vue`
  - `seeker/applications/show.blade.php` → `Seeker/Applications/Show.vue`
- **Profil Pelamar (`4` → digabung ke `Seeker/Profile/Edit.vue` + modal Vue)**:
  - `seeker/profile/edit.blade.php`
  - `seeker/profile/partials/modal-education.blade.php`
  - `seeker/profile/partials/modal-experience.blade.php`
  - `seeker/profile/partials/modal-skill.blade.php`
- **Tes Psikotes (`10`)**:
  - `seeker/kraepelin/instructions.blade.php`, `test.blade.php`, `completed.blade.php`
  - `seeker/disc/instructions.blade.php`, `test.blade.php`
  - `seeker/msdt/instructions.blade.php`, `test.blade.php`
  - `seeker/papi/instructions.blade.php`, `test.blade.php`
  - `seeker/psychological_completed.blade.php`

### 2.3 Panel Admin (29 File → 27 Migrasi ke Vue, 2 Dihapus)
- **Dashboard (`1`)**: `admin/dashboard/index.blade.php` → `Admin/Dashboard.vue`
- **Lowongan (`4`)**: `admin/jobs/{index,create,edit,show}.blade.php` → `Admin/Jobs/{Index,Create,Edit,Show}.vue`
- **Lamaran (`4`)**: `admin/applications/{index,create,edit,show}.blade.php` → `Admin/Applications/{Index,Create,Edit,Show}.vue` *(digabung dengan fitur HR eks-Company)*
- **Pengguna (`4`)**: `admin/users/{index,create,edit,show}.blade.php` → `Admin/Users/{Index,Create,Edit,Show}.vue`
- **Data Master (`10`)**:
  - `admin/categories/{index,create,edit}.blade.php`
  - `admin/locations/{index,create,edit}.blade.php`
  - `admin/reference-types/{index,create,edit,_form}.blade.php`
- **Laporan (`3`)**: `admin/reports/{jobs,applications,users}.blade.php`
- **Pengaturan (`1`)**: `admin/settings/index.blade.php` → `Admin/Settings/Index.vue` *(ditambah tab SMTP Gmail / App Password & notifikasi email)*
- **Dihapus (`2`)**:
  - `admin/companies/index.blade.php`
  - `admin/companies/show.blade.php`

### 2.4 Panel Company (13 File → 8 Dihapus, 5 Tetap Blade untuk PDF)
- **Dihapus (`8`)**:
  - `company/dashboard/index.blade.php`
  - `company/profile/edit.blade.php`
  - `company/jobs/{index,create,edit,show}.blade.php`
  - `company/applications/{index,show}.blade.php` *(fitur review & wawancara dipindah ke Admin)*
- **Tetap Blade di Server — DomPDF (`5`, dipindahkan ke `resources/views/pdf/applications/`)**:
  - `company/applications/all_psychological_pdf.blade.php`
  - `company/applications/kraepelin_pdf.blade.php`
  - `company/applications/disc_pdf.blade.php`
  - `company/applications/msdt_pdf.blade.php`
  - `company/applications/papi_pdf.blade.php`

### 2.5 Email Template (1 File → Tetap Blade di Server)
- `emails/applications/status_updated.blade.php`

### 2.6 Layouts, Partials, Components & Legacy (24 File)
- **Diganti Vue Layouts (`6`)**:
  - `layouts/public.blade.php` → `Layouts/PublicLayout.vue`
  - `layouts/guest.blade.php` → `Layouts/GuestAuthLayout.vue`
  - `layouts/seeker.blade.php` → `Layouts/SeekerLayout.vue`
  - `layouts/admin.blade.php` → `Layouts/AdminLayout.vue`
  - `layouts/app.blade.php`, `layouts/navigation.blade.php` → diganti layout Vue + root `app.blade.php` Inertia
- **Partials → Komponen Vue (`3`)**:
  - `partials/navbar.blade.php`, `partials/footer.blade.php`, `partials/application-references.blade.php`
- **Dihapus (`15`)**:
  - `layouts/company.blade.php`
  - `dashboard.blade.php`
  - `components/*.blade.php` (`application-logo`, `auth-session-status`, `danger-button`, `dropdown`, `dropdown-link`, `input-error`, `input-label`, `modal`, `nav-link`, `primary-button`, `responsive-nav-link`, `secondary-button`, `text-input`)

---

## 3. Rencana Eksekusi Bertahap (5 Fase)

### Fase 1 — Penghapusan Role `company` & Konsolidasi ke Admin
1. **Migrasi Database & Role User**:
   - Konversi akun `role = 'company'` lama (sesuai keputusan: dikonversi ke `admin` atau dinonaktifkan/dihapus).
   - Ubah enum `users.role` menjadi `['admin', 'seeker']`.
2. **Relokasi Controller & View Bersama**:
   - Pindahkan `Company\Kraepelin\KraepelinController` ke `Seeker\KraepelinController` (dan fungsi PDF ke service/Admin).
   - Pindahkan `Company\ApplicationController::downloadPsychologicalPdf` ke `Admin\ApplicationController` / `PsychologicalPdfService`.
   - Pindahkan 5 view `*_pdf.blade.php` ke `resources/views/pdf/applications/`.
3. **Pembersihan Route, Middleware, Model & Controller Company**:
   - Hapus grup route `company.*` dan `admin.companies.*` di `routes/web.php`.
   - Hapus `Company\DashboardController`, `Company\JobController`, `Company\ProfileController`, `Company\ApplicationController`, `Admin\CompanyController`, dan `CheckCompanyProfile`.
   - Hapus `isCompany()` / `scopeCompany()` di `App\Models\User`.
   - Pada `Admin\JobController`, otomatis isi `company_id` dari `Company::firstOrFail()->id`.
   - Pada `Admin\UserController` & `Admin\DashboardController`, hapus filter/opsi/metrik akun role `company`.
4. **Gabungkan Fitur HR Eks-Company ke Admin**:
   - Tambahkan endpoint & UI update status cepat (JSON/Inertia), manajemen jadwal wawancara (`notes`), download cover letter, serta akses penuh semua hasil psikotes & PDF di `Admin\ApplicationController`.

### Fase 2 — Fondasi Vue 3, Inertia.js, Tailwind & Personal Theme Engine
1. **Instalasi Stack**:
   - Composer: `inertiajs/inertia-laravel`
   - NPM: `vue`, `@vitejs/plugin-vue`, `@inertiajs/vue3`, `lucide-vue-next`, `chart.js`, `vue-chartjs`.
   - Konfigurasi `HandleInertiaRequests`, `resources/views/app.blade.php`, `vite.config.js`, dan `resources/js/app.js`.
2. **Skema Preferensi Tema Per-User & Default Portal**:
   - Tambah kolom di tabel `users`: `theme_mode` (`light|dark|system`), `theme_palette` (preset key), `theme_custom_color` (nullable hex).
   - Tambah kolom tema default di tabel `companies` (untuk tamu & fallback).
   - Endpoint `PATCH /preferences/theme` untuk menyimpan tema & palet pribadi user ke DB + sinkronisasi `localStorage` melalui composable `useTheme.js` (anti-FOUC).
3. **Design System Tokens**:
   - CSS variables terpusat (`--bg`, `--surface`, `--card`, `--border`, `--text`, `--muted`, `--brand`, `--brand-soft`, `--brand-fg`) agar semua halaman konsisten di Light Mode, Dark Mode, dan berbagai palet warna.

### Fase 3 — Settingan Notifikasi Email & SMTP Gmail (Admin Settings)
1. **Skema Pengaturan Mail di Database**:
   - Simpan `mail_enabled`, `mail_host` (default `smtp.gmail.com`), `mail_port` (`587`/`465`), `mail_encryption` (`tls`/`ssl`), `mail_username` (email Gmail), `mail_password` (Google App Password dengan cast `'encrypted'`), `mail_from_address`, `mail_from_name`, dan `notification_events` (JSON toggle per event: lamaran baru dikirim, status berubah, undangan psikotes, undangan wawancara, keputusan diterima/ditolak, notifikasi ke Admin HR).
2. **Runtime Mail Configurator**:
   - Buat `App\Services\MailConfigurationService` untuk memuat setting ter-cache, menyuntikkan ke `config('mail.*')`, dan memanggil `Mail::purge('smtp')` sebelum pengiriman email.
   - Cek toggle event di seluruh titik kirim email (`Seeker\JobController`, `Admin\ApplicationController`, dan notifikasi sistem).
3. **UI Pengaturan & Uji Koneksi**:
   - Di Admin Settings, sediakan form kredensial Gmail + Google App Password (masked, tidak mengirim plaintext ke frontend), panduan singkat aktivasi 2FA & App Password, switch per event, serta endpoint `POST /admin/settings/mail/test`.

### Fase 4 — Migrasi Halaman UI ke Vue 3 (Bertahap per Modul)
1. **Layouts & Shared Components**: `PublicLayout.vue`, `GuestAuthLayout.vue`, `SeekerLayout.vue`, `AdminLayout.vue`, `ThemeCustomizer.vue`, `DataTable.vue`, `Modal.vue`, `PdfPreviewModal.vue`.
2. **Public & Auth**: Landing page, katalog lowongan publik, dan halaman login/register/verifikasi/reset password.
3. **Seeker**: Dashboard, daftar & detail lowongan, saved jobs, form lamaran/kuesioner interaktif (`Apply.vue` + repeater Referensi Kerja + auto-save draft), riwayat lamaran, profil pelamar, serta **4 tes psikotes** (Kraepelin, DISC, MSDT, PAPI) beserta pengujian akurasi timer & autosave.
4. **Admin (HR & Portal)**: Dashboard, manajemen lowongan, review lamaran terpadu (CV, kuesioner, referensi kerja, jadwal wawancara, grafik psikotes), manajemen pengguna, data master (kategori, lokasi, jenis referensi), laporan, dan pengaturan portal/tema/email.

### Fase 5 — Pembersihan Legacy & Verifikasi Akhir
1. Hapus layout Bootstrap/Alpine/jQuery lama yang tidak lagi dipakai di UI.
2. Jalankan PHPUnit Feature Tests (MySQL `DatabaseTransactions`) untuk:
   - Otorisasi 2 role (`admin` & `seeker`) dan penghapusan akses `/company/*`.
   - Penyimpanan preferensi tema & palet per user.
   - Enkripsi App Password Google, runtime config SMTP, toggle event email, dan test kirim email.
   - Alur lengkap Seeker melamar (`Apply.vue` + Referensi Kerja), mengerjakan psikotes, dan Admin mereview hingga ekspor PDF.
3. Jalankan `npm run build` dan verifikasi responsivitas UI pada mode Light, Dark, dan variasi palet warna.

---

## 4. Poin Konfirmasi Sebelum Eksekusi Fase 1

1. **Akun lama ber-role `company` di tabel `users`**: dikonversi menjadi `admin` atau dihapus/dinonaktifkan?
2. **Urutan eksekusi**: mulai bertahap dari **Fase 1** terlebih dahulu agar perubahan tetap terkontrol dan teruji di tiap fase?

