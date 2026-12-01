# 📘 DOKUMENTASI SISTEM: STRUKTUR MENU & FLOW DATA END-TO-END
## SISTEM JOB PORTAL (JOB PORTAL - HBT)

**Versi:** 1.0 (Lengkap & Terstruktur)  
**Framework & Platform:** Laravel 11.x / PHP 8.2+, MySQL (`jobportal`), Bootstrap 5, AdminLTE 3, Futuristic CSS  
**Klasifikasi Dokumen:** Arsitektur Perangkat Lunak & Panduan Operasional Sistem

---

## 📑 DAFTAR ISI
1. [Ringkasan Eksekutif & Karakteristik Sistem](#1-ringkasan-eksekutif--karakteristik-sistem)
2. [Matriks Peran Pengguna (Role-Based Access Control)](#2-matriks-peran-pengguna-role-based-access-control)
3. [Struktur Menu Navigasi Lengkap Berdasarkan Peran](#3-struktur-menu-navigasi-lengkap-berdasarkan-peran)
   - 3.1 [Menu Publik / Tamu (Guest)](#31-menu-publik--tamu-guest)
   - 3.2 [Menu Pencari Kerja (Job Seeker)](#32-menu-pencari-kerja-job-seeker)
   - 3.3 [Menu Perusahaan / HR Recruiter (Company)](#33-menu-perusahaan--hr-recruiter-company)
   - 3.4 [Menu Administrator (Admin Panel)](#34-menu-administrator-admin-panel)
4. [Flow Aliran Data Sistem End-to-End](#4-flow-aliran-data-sistem-end-to-end)
   - 4.1 [Alur 1: Autentikasi & Role-Based Redirection](#41-alur-1-autentikasi--role-based-redirection)
   - 4.2 [Alur 2: Pengelolaan Profil & Portofolio Pelamar (Seeker Profile)](#42-alur-2-pengelolaan-profil--portofolio-pelamar-seeker-profile)
   - 4.3 [Alur 3: Siklus Hidup Lowongan Kerja (Job Lifecycle & Moderasi)](#43-alur-3-siklus-hidup-lowongan-kerja-job-lifecycle--moderasi)
   - 4.4 [Alur 4: Pencarian & Eksplorasi Lowongan Kerja](#44-alur-4-pencarian--eksplorasi-lowongan-kerja)
   - 4.5 [Alur 5: Pengajuan Lamaran Pekerjaan (Job Application Flow)](#45-alur-5-pengajuan-lamaran-pekerjaan-job-application-flow)
   - 4.6 [Alur 6: Seleksi & Recruitment Pipeline (Review, Shortlist, Decision)](#46-alur-6-seleksi--recruitment-pipeline-review-shortlist-decision)
   - 4.7 [Alur 7: Bookmark Lowongan (Saved Jobs)](#47-alur-7-bookmark-lowongan-saved-jobs)
   - 4.8 [Alur 8: Pelaporan & Statistik Rekrutmen](#48-alur-8-pelaporan--statistik-rekrutmen)
5. [Skema Database & Relasi Entitas (ERD Model)](#5-skema-database--relasi-entitas-erd-model)
6. [Katalog Rute Web & Pengontrol (Route Directory)](#6-katalog-rute-web--pengontrol-route-directory)

---

## 1. RINGKASAN EKSEKUTIF & KARAKTERISTIK SISTEM

**Job Portal - HBT** adalah platform rekrutmen berbasis web yang dirancang untuk memfasilitasi proses rekrutmen tenaga kerja secara terpusat, transparan, dan efisien. Sistem mendukung mode multi-peran (*Multi-Tenancy Role*) yang menghubungkan pencari kerja (*Job Seeker*), penyedia lowongan (*Company / HR*), dan pengelola sistem (*Administrator*), serta mendukung **Single Company Mode** untuk portal karir internal instansi/korporasi Herbatech.

### 🌟 Fitur Unggulan Sistem:
* **Smart Dashboard Redirection**: Satu URL `/dashboard` yang secara otomatis mengarahkan pengguna ke panel kerja yang sesuai dengan perannya (*Admin, Company, Seeker*).
* **Komprehensif Profil Pelamar**: Dukungan resume snapshot, riwayat pendidikan, pengalaman kerja, daftar keahlian, dan sertifikasi.
* **Filter Multikriteria & Share Tautan Cepat**: Filter lowongan berdasarkan kata kunci, kategori, lokasi, rentang gaji, dan tombol salin tautan langsung (*clipboard*).
* **Pipeline Seleksi Terstruktur**: Status lamaran dinamis (`pending`, `reviewed`, `shortlisted`, `interview`, `accepted`, `rejected`).
* **Proteksi Privasi Gaji**: Pengaturan visibilitas gaji (*is_salary_visible*) untuk fleksibilitas strategi penawaran kerja.
* **Single Company Mode & Hero Customizer**: Admin dapat menyesuaikan logo, favicon, media sosial, dan banner landing page perusahaan.

---

## 2. MATRIKS PERAN PENGGUNA (ROLE-BASED ACCESS CONTROL)

Sistem menerapkan hak akses berbasis peran menggunakan middleware Laravel (`auth`, `verified`, `role:{role}`):

| Hak Akses / Fitur | Tamu (Guest) | Pelamar (Seeker) | Perusahaan (Company) | Admin (Superadmin) |
| :--- | :---: | :---: | :---: | :---: |
| **Lihat Landing Page & Cari Lowongan** | ✅ | ✅ | ✅ | ✅ |
| **Lihat Rincian Lowongan & Share Link** | ✅ | ✅ | ✅ | ✅ |
| **Daftar Akun / Masuk Sistem** | ✅ | ❌ (Sudah Login) | ❌ (Sudah Login) | ❌ (Sudah Login) |
| **Kelola Profil & Unggah Resume CV** | ❌ | ✅ Penuh | ❌ | ❌ |
| **Input Riwayat Pendidikan & Pengalaman** | ❌ | ✅ Penuh | ❌ | ❌ |
| **Bookmark Lowongan (Saved Jobs)** | ❌ | ✅ Penuh | ❌ | ❌ |
| **Lamar Pekerjaan (Submit Application)** | ❌ | ✅ Penuh | ❌ | ❌ |
| **Pantau Status Lamaran Saya** | ❌ | ✅ (Milik Sendiri) | ❌ | ❌ |
| **Kelola Profil & Branding Perusahaan** | ❌ | ❌ | ✅ (Milik Sendiri) | ✅ Penuh |
| **Buat & Sunting Lowongan Pekerjaan** | ❌ | ❌ | ✅ (Milik Sendiri) | ✅ (Semua Perusahaan) |
| **Terbitkan / Tutup Lowongan Sendiri** | ❌ | ❌ | ✅ | ✅ |
| **Moderasi Lowongan (Approve / Reject)** | ❌ | ❌ | ❌ | ✅ Penuh |
| **Review Lamaran & Unduh CV Pelamar** | ❌ | ❌ | ✅ (Pelamar Pekerjaannya) | ✅ (Semua Pelamar) |
| **Ubah Status Seleksi (Shortlist/Accept/Reject)** | ❌ | ❌ | ✅ | ✅ |
| **Kelola Data Master (Kategori & Lokasi)** | ❌ | ❌ | ❌ | ✅ Penuh |
| **Kelola Akun Pengguna & Status Aktif** | ❌ | ❌ | ❌ | ✅ Penuh |
| **Laporan & Statistik Analitik Rekrutmen** | ❌ | ❌ | ❌ | ✅ Penuh |
| **Pengaturan Web & Hero Banner Landing** | ❌ | ❌ | ❌ | ✅ Penuh |

---

## 3. STRUKTUR MENU NAVIGASI LENGKAP BERDASARKAN PERAN

```
📁 STRUKTUR NAVIGASI SISTEM JOB PORTAL
│
├── 🌐 3.1 MENU PUBLIK (GUEST / PENGUNJUNG UMUM)
│   ├── [Beranda / Welcome] (/) ➔ Hero section, lowongan unggulan, ringkasan instansi
│   ├── [Cari Lowongan] (/jobs) ➔ Katalog lowongan publik, filter pencarian
│   ├── [Detail Lowongan] (/job/{job:slug}) ➔ Rincian job, kualifikasi, deskripsi, share link
│   ├── [Masuk] (/login) ➔ Form autentikasi pengguna
│   └── [Daftar] (/register) ➔ Pendaftaran akun baru (Job Seeker / Company)
│
├── 🎓 3.2 MENU PENCARI KERJA (JOB SEEKER) — Layout Top Navbar Futuristic
│   ├── [Dashboard] (/seeker/dashboard) ➔ Ringkasan statistik lamaran & bookmark tersimpan
│   ├── [Cari Lowongan] (/seeker/jobs) ➔ Eksplorasi lowongan dengan tombol Lamar & Bookmark
│   ├── [Lamaran Saya] (/seeker/applications) ➔ Riwayat lamaran beserta status seleksi real-time
│   ├── [Lowongan Tersimpan] (/seeker/saved-jobs) ➔ Daftar lowongan yang dibookmark
│   ├── [Profil Saya] (/seeker/profile) ➔ Manajemen portofolio lengkap:
│   │   ├── Data Personal & Kontak (Telepon, Domisili, Ekspektasi Gaji)
│   │   ├── Unggah Berkas Resume / CV PDF
│   │   ├── Riwayat Pendidikan (Institusi, Jurusan, Tahun)
│   │   ├── Pengalaman Kerja (Perusahaan, Jabatan, Deskripsi)
│   │   ├── Daftar Keahlian / Skill
│   │   └── Sertifikasi Kompetensi
│   ├── [Pengaturan Akun] (/profile) ➔ Ubah kata sandi & hapus akun
│   └── [Keluar / Logout] (/logout) ➔ Terminasi sesi
│
├── 🏢 3.3 MENU PERUSAHAAN (COMPANY / HR) — Layout Dark Sidebar
│   ├── [Dashboard] (/company/dashboard) ➔ Ringkasan lowongan aktif, pelamar masuk, & status
│   ├── [Lowongan] (/company/jobs) ➔ Manajemen lowongan pekerjaan:
│   │   ├── Tambah Lowongan Baru
│   │   ├── Edit & Update Lowongan
│   │   ├── Terbitkan Lowongan (/company/jobs/{job}/publish)
│   │   └── Tutup Lowongan (/company/jobs/{job}/close)
│   ├── [Lamaran] (/company/applications) ➔ Screening pelamar pekerjaan:
│   │   ├── Rincian Berkas & Portofolio Pelamar (/company/applications/{application})
│   │   ├── Unduh Dokumen CV PDF (/company/applications/{application}/download-cv)
│   │   └── Seleksi Status (Pending, Shortlisted, Accepted, Rejected)
│   ├── [Profil Perusahaan] (/company/profile) ➔ Informasi instansi, logo, deskripsi, website
│   └── [Keluar / Logout] (/logout)
│
└── 🛡️ 3.4 MENU ADMINISTRATOR (ADMIN PANEL) — Layout AdminLTE 3
    ├── [Dashboard] (/admin/dashboard) ➔ Statistik global pengguna, lowongan, dan lamaran
    ├── 📁 PENGELOLAAN
    │   ├── [Pengguna] (/admin/users) ➔ CRUD user, aktifkan/nonaktifkan user (toggle-status)
    │   ├── [Pengaturan Situs] (/admin/settings) ➔ Single Company Mode, Hero title, logo, favicon
    │   ├── [Lowongan] (/admin/jobs) ➔ Moderasi lowongan, Approve, Reject, Hapus
    │   └── [Lamaran] (/admin/applications) ➔ Pemantauan seluruh pelamar & berkas CV
    ├── 📁 DATA MASTER
    │   ├── [Kategori] (/admin/categories) ➔ Master bidang pekerjaan (IT, Finance, Produksi, dll)
    │   └── [Lokasi] (/admin/locations) ➔ Master kota/wilayah penempatan kerja
    ├── 📁 LAPORAN
    │   ├── [Laporan Lowongan] (/admin/reports/jobs) ➔ Rekap status lowongan per kategori
    │   ├── [Laporan Lamaran] (/admin/reports/applications) ➔ Tren lamaran 30 hari & rasio seleksi
    │   └── [Laporan Pengguna] (/admin/reports/users) ➔ Rasio pertumbuhan Seeker vs Company
    └── 📁 SISTEM
        └── [Keluar / Logout] (/logout)
```

---

## 4. FLOW ALIRAN DATA SISTEM END-TO-END

```mermaid
flowchart TD
    subgraph A["1. Autentikasi & Registrasi"]
        REG["Pendaftaran Pengguna<br/>(Seeker / Company)"] --> LOG["Login Sistem"]
        LOG --> REDIR{"Smart Role Redirect<br/>/dashboard"}
    end

    subgraph B["2. Manajemen Lowongan (Job Lifecycle)"]
        COMP["Company / Admin"] --> CJOB["Input Lowongan Pekerjaan"]
        CJOB --> APPR{"Moderasi Admin<br/>Status Job"}
        APPR -- "Approve" --> PUB["Published (Tayang)"]
        APPR -- "Reject" --> REJ["Closed / Rejected"]
        PUB --> EXP{"Cek Batas Deadline"}
        EXP -- "Expired" --> CLS["Closed Otomatis"]
    end

    subgraph C["3. Pencari Kerja (Seeker Flow)"]
        SKR["Seeker Login"] --> PROF["Lengkapi Profil & Upload CV"]
        PROF --> SRCH["Cari & Filter Lowongan"]
        SRCH --> SAVE["Simpan Bookmark (Saved Jobs)"]
        SRCH --> APPLY["Kirim Lamaran (Apply)"]
    end

    subgraph D["4. Recruitment & Screening Pipeline"]
        APPLY --> STG["Lamaran Diterima (Status: Pending)"]
        STG --> REV["Screening HR / Review Profil"]
        REV --> DWN["Unduh CV Snapshot PDF"]
        REV --> ACT{"Keputusan Seleksi"}
        ACT -- "Shortlist" --> SHRT["Shortlisted / Interview"]
        ACT -- "Terima" --> ACC["Accepted (Diterima)"]
        ACT -- "Tolak" --> REJC["Rejected (Ditolak)"]
    end

    REDIR -->|Role: Seeker| C
    REDIR -->|Role: Company| B
    REDIR -->|Role: Admin| B
    PUB --> SRCH
    D -. Pembaruan Status Real-Time .-> C
```

---

### 4.1 Alur 1: Autentikasi & Role-Based Redirection

Sistem menggunakan alur masuk terpusat dengan pengecekan peran secara dinamis:

```mermaid
sequenceDiagram
    autonumber
    actor User as Pengguna (Seeker / Company / Admin)
    participant Auth as Auth Controller (/login)
    participant Core as Dashboard Dispatcher (/dashboard)
    participant View as View Panel Masing-Masing

    User->>Auth: 1. Input Email & Password
    Auth->>Auth: 2. Validasi Kredensial & Status Aktif (is_active == true)
    Auth-->>User: 3. Login Berhasil -> Redirect ke /dashboard
    User->>Core: 4. Request GET /dashboard
    
    alt User Role == 'admin'
        Core-->>View: 5a. Redirect ke /admin/dashboard (AdminLTE Panel)
    else User Role == 'company'
        Core-->>View: 5b. Redirect ke /company/dashboard (Company Dark Panel)
    else User Role == 'seeker'
        Core-->>View: 5c. Redirect ke /seeker/dashboard (Seeker Futuristic Panel)
    else Role Tidak Dikenal
        Core-->>View: 5d. Redirect ke Landing Page (/)
    end
```

---

### 4.2 Alur 2: Pengelolaan Profil & Portofolio Pelamar (Seeker Profile)

Sebelum dapat melamar pekerjaan, pencari kerja melengkapi data diri yang menjadi **portofolio digital**:

```mermaid
flowchart LR
    A["Biodata Personal<br/>(Telepon, Alamat, Ekspektasi Gaji)"] --> F["Portofolio Digital Seeker"]
    B["Upload Berkas Resume<br/>(PDF CV Snapshot)"] --> F
    C["Riwayat Pendidikan<br/>(Jenjang, Institusi, Tahun)"] --> F
    D["Pengalaman Kerja<br/>(Posisi, Perusahaan, Periode)"] --> F
    E["Keahlian & Sertifikasi<br/>(Skill Tags, Nomor Sertifikat)"] --> F
    
    F --> G["Tersimpan di seeker_profiles, educations, experiences, skills, certificates"]
    G --> H["Siap Digunakan untuk Melamar Pekerjaan"]
```

* **Validasi Penting**: Sistem mewajibkan pelamar mengunggah berkas CV (`resume_path`) sebelum diizinkan melamar lowongan. Jika berkas belum diunggah, pelamar otomatis dialihkan ke halaman profil.

---

### 4.3 Alur 3: Siklus Hidup Lowongan Kerja (Job Lifecycle & Moderasi)

Proses pembuatan hingga penayangan lowongan kerja:

```mermaid
stateDiagram-v2
    [*] --> Draft: 1. Company / Admin Input Data Lowongan
    Draft --> Published: 2a. Admin Membuat Langsung (Status: Published)
    Draft --> Moderasi: 2b. Company Membuat Lowongan
    
    state "Moderasi Admin" as Moderasi {
        Moderasi --> Published: Admin Klik "Approve"
        Moderasi --> Closed: Admin Klik "Reject"
    }
    
    Published --> Active: Tampil di Katalog Publik & Pencarian
    
    state "Masa Penayangan Lowongan" as Active {
        Active --> Closed: Ditutup Manual oleh Company / Admin
        Active --> Expired: Melewati Tanggal Batas Waktu (deadline < now())
    }
    
    Closed --> [*]
    Expired --> [*]
```

* **Atribut Kunci Lowongan**:
  - `title`, `slug`, `department`, `work_setting` (*on_site, hybrid, remote*).
  - `salary_min`, `salary_max`, `salary_type`, `is_salary_visible` (opsi privasi gaji).
  - `experience_level`, `education_level` (*SD s/d S3*), `deadline`, `vacancy`.
  - `is_featured` (lowongan unggulan di landing page), `is_remote`.

---

### 4.4 Alur 4: Pencarian & Eksplorasi Lowongan Kerja

Alur ketika pengunjung atau pelamar mencari lowongan:

```mermaid
sequenceDiagram
    autonumber
    actor User as Pengunjung / Pelamar
    participant Page as Halaman Lowongan (/jobs atau /seeker/jobs)
    participant Controller as JobController
    participant DB as Database (jobs, categories, locations)

    User->>Page: 1. Mengisi Kata Kunci, Kategori, atau Lokasi
    Page->>Controller: 2. GET /jobs?keyword=...&category=...&location=...
    Controller->>DB: 3. Query: where status = 'published' AND deadline >= now()
    DB-->>Controller: 4. Hasil Filter & Paginasi (12 per halaman)
    Controller-->>Page: 5. Render Daftar Kartu Lowongan
    User->>Page: 6. Klik Detail Salah Satu Lowongan (/job/{slug})
    Page->>Controller: 7. Hit Counter View: increment('views')
    Controller-->>User: 8. Tampilkan Halaman Deskripsi Lengkap + Tombol Share Clipboard
```

---

### 4.5 Alur 5: Pengajuan Lamaran Pekerjaan (Job Application Flow)

Mekanisme saat pencari kerja menekan tombol **"Lamar Sekarang"**:

```mermaid
sequenceDiagram
    autonumber
    actor Seeker as Pencari Kerja (Seeker)
    participant UI as Halaman Lowongan (/seeker/jobs/{id})
    participant AppCtrl as Seeker\JobController::apply()
    participant DB as Tabel job_applications & seeker_profiles

    Seeker->>UI: 1. Klik Tombol "Lamar Pekerjaan" & Isi Surat Lamaran (Cover Letter)
    UI->>AppCtrl: 2. POST /seeker/jobs/{job}/apply (Payload: cover_letter)
    
    AppCtrl->>DB: 3. Cek Apakah Sudah Pernah Melamar di Lowongan Ini?
    alt Sudah Pernah Melamar
        DB-->>AppCtrl: Ditemukan Record Eksisting
        AppCtrl-->>UI: 4a. Return Error: "Anda sudah pernah melamar pada lowongan ini."
    else Belum Melamar
        AppCtrl->>DB: 5. Cek Apakah Pelamar Memiliki File Resume CV di Profil?
        alt Belum Ada Resume CV
            DB-->>AppCtrl: resume_path == null
            AppCtrl-->>Seeker: 6a. Redirect ke /seeker/profile dengan pesan error upload CV
        else Resume CV Ada
            AppCtrl->>DB: 7. Buat Record Baru di job_applications:
            Note over AppCtrl,DB: job_id, user_id, cover_letter, status='pending',<br/>cv_path = seekerProfile->resume_path (SNAPSHOT RESUME)
            AppCtrl-->>UI: 8. Flash Message: "Lamaran berhasil dikirimkan."
        end
    end
```

> **Catatan Teknis Arsitektur CV Snapshot:**  
> File CV disalin acuannya (`cv_path = seekerProfile->resume_path`) pada saat lamaran dikirimkan. Hal ini memastikan bahwa berkas yang dilihat oleh recruiter adalah versi CV saat pelamar mendaftar, tidak terganggu jika pelamar memperbarui CV profilnya di kemudian hari.

---

### 4.6 Alur 6: Seleksi & Recruitment Pipeline (Review, Shortlist, Decision)

Alur peninjauan pelamar oleh pihak Perusahaan (Company) atau Administrator:

```mermaid
flowchart TD
    A["Pelamar Mengirim Lamaran"] --> B["Status: Pending (Menunggu Peninjauan)"]
    B --> C["HR / Recruiter Buka Menu Lamaran (/company/applications)"]
    C --> D["Klik Detail Pelamar (/company/applications/{id})"]
    D --> E["1. Tinjau Ringkasan: Pendidikan, Pengalaman, Skill<br/>2. Baca Cover Letter<br/>3. Unduh File CV Asli PDF (/download-cv)"]
    
    E --> F{"Keputusan Recruiter"}
    F -->|Kualifikasi Sesuai| G["Ubah Status ke: Shortlisted"]
    G --> H["Lolos ke Tahap Interview / Tes"]
    H --> I{"Hasil Akhir"}
    I -->|Diterima Bekerja| J["Ubah Status ke: Accepted (Diterima) 🎉"]
    I -->|Tidak Lolos| K["Ubah Status ke: Rejected (Ditolak) ❌"]
    F -->|Tidak Memenuhi Syarat| K
    
    J --> L["Status Terupdate Real-Time di Dashboard Pelamar"]
    K --> L
```

---

### 4.7 Alur 7: Bookmark Lowongan (Saved Jobs)

Fitur bagi pelamar untuk menandai lowongan yang ingin dilamar di waktu mendatang:

```mermaid
sequenceDiagram
    autonumber
    actor Seeker as Pencari Kerja
    participant UI as Kartu Lowongan
    participant Ctrl as Seeker\JobController
    participant Pivot as Tabel Pivot saved_jobs

    Seeker->>UI: 1. Klik Ikon Bookmark (Simpan Lowongan)
    UI->>Ctrl: 2. POST /seeker/jobs/{job}/save
    Ctrl->>Pivot: 3. syncWithoutDetaching([job_id])
    Ctrl-->>UI: 4. Lowongan Tersimpan ke Daftar Favorit
    
    Note over Seeker,Pivot: Saat Ingin Membuka Kembali:
    Seeker->>UI: 5. Buka Menu "Lowongan Tersimpan" (/seeker/saved-jobs)
    UI->>Ctrl: 6. GET /seeker/saved-jobs
    Ctrl->>Pivot: 7. Ambil Seluruh Job Terkait user_id
    Ctrl-->>UI: 8. Render Daftar Lowongan Tersimpan
```

---

### 4.8 Alur 8: Pelaporan & Statistik Rekrutmen

Administrator memantau metrik performa platform melalui modul laporan:

```mermaid
flowchart LR
    subgraph INPUT["Data Operasional Real-Time"]
        J["Tabel jobs"]
        A["Tabel job_applications"]
        U["Tabel users"]
    end

    INPUT --> ENGINE["Controller Laporan (/admin/reports/*)"]

    subgraph OUTPUT["Visualisasi & Analitik Admin"]
        R1["1. Laporan Lowongan (/reports/jobs)<br/>• Total Lowongan Aktif vs Expired<br/>• Distribusi Lowongan per Kategori"]
        R2["2. Laporan Lamaran (/reports/applications)<br/>• Rasio Status (Pending/Shortlist/Accepted/Rejected)<br/>• Grafik Tren Lamaran Masuk 30 Hari Terakhir"]
        R3["3. Laporan Pengguna (/reports/users)<br/>• Komparasi Pencari Kerja vs Perusahaan<br/>• Jumlah Pengguna Baru Bulan Ini"]
    end

    ENGINE --> R1 & R2 & R3
```

---

## 5. SKEMA DATABASE & RELASI ENTITAS (ERD MODEL)

```
┌─────────────────────────────────┐
│              users              │
├─────────────────────────────────┤
│ id (PK)                         │
│ name, email, password           │
│ role (admin, company, seeker)   │
│ is_active (boolean)             │
└─────────────────────────────────┘
         │ 1                   │ 1                  │ 1
         │                     │                    │
         │ 1                   │ 1                  │ N
┌──────────────────────┐ ┌──────────────────────┐ ┌──────────────────────┐
│      companies       │ │   seeker_profiles    │ │   job_applications   │
├──────────────────────┤ ├──────────────────────┤ ├──────────────────────┤
│ id (PK)              │ │ id (PK)              │ │ id (PK)              │
│ user_id (FK)         │ │ user_id (FK)         │ │ user_id (FK)         │
│ company_name, email  │ │ phone, address, city │ │ job_id (FK)          │
│ company_logo, favicon│ │ resume_path, bio     │ │ cv_path, cover_letter│
│ hero_title, hero_desc│ │ preferred_position   │ │ status (pending,     │
│ is_verified (boolean)│ │ expected_salary      │ │  shortlisted, dll)   │
└──────────────────────┘ └──────────────────────┘ └──────────────────────┘
         │ 1                       │ 1                      ▲
         │                         │                        │
         │ N                       ├─── 1:N educations      │
┌──────────────────────┐           ├─── 1:N experiences     │
│         jobs         │           ├─── 1:N skills          │
├──────────────────────┤           └─── 1:N certificates   │
│ id (PK)              │                                    │
│ company_id (FK)      │────────────────────────────────────┘
│ category_id (FK)     │
│ location_id (FK)     │           ┌──────────────────────┐
│ title, slug          │ 1       N │      saved_jobs      │
│ description, salary  │───────────│     (Tabel Pivot)    │
│ deadline, status     │           ├──────────────────────┤
│ views, is_featured   │           │ user_id, job_id      │
└──────────────────────┘           └──────────────────────┘
```

---

## 6. KATALOG RUTE WEB & PENGONTROL (ROUTE DIRECTORY)

### 6.1 Rute Publik & Tamu
| Method | URI | Nama Rute | Action Controller |
| :--- | :--- | :--- | :--- |
| `GET` | `/` | - | Closure (`welcome.blade.php`) |
| `GET` | `/jobs` | `public.jobs.index` | `PublicJobController@index` |
| `GET` | `/job/{job}` | `public.jobs.show` | `PublicJobController@show` |
| `GET` | `/login` | `login` | `AuthenticatedSessionController@create` |
| `POST`| `/login` | `login.attempt` | `AuthenticatedSessionController@store` |
| `GET` | `/register` | `register` | `RegisteredUserController@create` |
| `POST`| `/register` | `register.store` | `RegisteredUserController@store` |

### 6.2 Rute Pencari Kerja (`role:seeker`)
| Method | URI | Nama Rute | Action Controller |
| :--- | :--- | :--- | :--- |
| `GET` | `/seeker/dashboard` | `seeker.dashboard` | `Seeker\DashboardController@index` |
| `GET` | `/seeker/jobs` | `seeker.jobs.index` | `Seeker\JobController@index` |
| `GET` | `/seeker/jobs/{job}` | `seeker.jobs.show` | `Seeker\JobController@show` |
| `POST`| `/seeker/jobs/{job}/apply` | `seeker.jobs.apply` | `Seeker\JobController@apply` |
| `POST`| `/seeker/jobs/{job}/save` | `seeker.jobs.save` | `Seeker\JobController@save` |
| `DELETE`| `/seeker/jobs/{job}/unsave`| `seeker.jobs.unsave`| `Seeker\JobController@unsave` |
| `GET` | `/seeker/applications` | `seeker.applications.index` | `Seeker\ApplicationController@index` |
| `GET` | `/seeker/applications/{id}`| `seeker.applications.show` | `Seeker\ApplicationController@show` |
| `GET` | `/seeker/saved-jobs` | `seeker.saved-jobs.index` | `Seeker\SavedJobController@index` |
| `GET` | `/seeker/profile` | `seeker.profile.edit` | `Seeker\ProfileController@edit` |
| `PUT` | `/seeker/profile` | `seeker.profile.update` | `Seeker\ProfileController@update` |
| `POST`| `/seeker/profile/resume` | `seeker.profile.upload-resume` | `Seeker\ProfileController@uploadResume` |
| `POST`| `/seeker/profile/education` | `seeker.profile.education.store` | `Seeker\ProfileController@storeEducation` |
| `POST`| `/seeker/profile/experience` | `seeker.profile.experience.store` | `Seeker\ProfileController@storeExperience` |
| `POST`| `/seeker/profile/skill` | `seeker.profile.skill.store` | `Seeker\ProfileController@storeSkill` |
| `POST`| `/seeker/profile/certificate`| `seeker.profile.certificate.store` | `Seeker\ProfileController@storeCertificate` |

### 6.3 Rute Perusahaan (`role:company`)
| Method | URI | Nama Rute | Action Controller |
| :--- | :--- | :--- | :--- |
| `GET` | `/company/dashboard` | `company.dashboard` | `Company\DashboardController@index` |
| `GET` | `/company/profile` | `company.profile.edit` | `Company\ProfileController@edit` |
| `PUT` | `/company/profile` | `company.profile.update` | `Company\ProfileController@update` |
| `GET` | `/company/jobs` | `company.jobs.index` | `Company\JobController@index` |
| `POST`| `/company/jobs` | `company.jobs.store` | `Company\JobController@store` |
| `POST`| `/company/jobs/{job}/publish` | `company.jobs.publish` | `Company\JobController@publish` |
| `POST`| `/company/jobs/{job}/close` | `company.jobs.close` | `Company\JobController@close` |
| `GET` | `/company/applications` | `company.applications.index` | `Company\ApplicationController@index` |
| `GET` | `/company/applications/{id}` | `company.applications.show` | `Company\ApplicationController@show` |
| `PUT` | `/company/applications/{id}/status`| `company.applications.update-status`| `Company\ApplicationController@updateStatus` |
| `GET` | `/company/applications/{id}/download-cv`| `company.applications.download-cv`| `Company\ApplicationController@downloadCv` |

### 6.4 Rute Administrator (`role:admin`)
| Method | URI | Nama Rute | Action Controller |
| :--- | :--- | :--- | :--- |
| `GET` | `/admin/dashboard` | `admin.dashboard` | `Admin\DashboardController@index` |
| `GET` | `/admin/settings` | `admin.settings.index` | `Admin\SettingController@index` |
| `POST`| `/admin/settings` | `admin.settings.update` | `Admin\SettingController@update` |
| `RESOURCE`| `/admin/users` | `admin.users.*` | `Admin\UserController` |
| `POST`| `/admin/users/{user}/toggle-status`| `admin.users.toggle-status`| `Admin\UserController@toggleStatus` |
| `RESOURCE`| `/admin/jobs` | `admin.jobs.*` | `Admin\JobController` |
| `POST`| `/admin/jobs/{job}/approve` | `admin.jobs.approve` | `Admin\JobController@approve` |
| `POST`| `/admin/jobs/{job}/reject` | `admin.jobs.reject` | `Admin\JobController@reject` |
| `RESOURCE`| `/admin/applications` | `admin.applications.*` | `Admin\ApplicationController` |
| `RESOURCE`| `/admin/categories` | `admin.categories.*` | `Admin\CategoryController` |
| `RESOURCE`| `/admin/locations` | `admin.locations.*` | `Admin\LocationController` |
| `GET` | `/admin/reports/jobs` | `admin.reports.jobs` | `Admin\ReportController@jobs` |
| `GET` | `/admin/reports/applications`| `admin.reports.applications`| `Admin\ReportController@applications` |
| `GET` | `/admin/reports/users` | `admin.reports.users` | `Admin\ReportController@users` |

---

*Dokumen ini disusun sebagai panduan arsitektur sistem, struktur alur kerja data, dan manual navigasi modul untuk aplikasi **Job Portal - HBT**.*
