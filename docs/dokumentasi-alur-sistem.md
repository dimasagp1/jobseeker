# Dokumentasi Alur Data dan Menu Job Portal

Dokumen ini menjelaskan perilaku aplikasi berdasarkan implementasi saat ini. Dokumentasi berfokus pada alur pengguna, alur data utama, menu per peran, dan hubungan data. Rujukan kode dicantumkan pada bagian akhir.

## 1. Ringkasan sistem

Job Portal adalah aplikasi berbasis Laravel yang mempertemukan pencari kerja dengan perusahaan:

- Pengunjung dapat melihat dan mencari lowongan yang sudah diterbitkan.
- Pencari kerja dapat mengelola profil, menyimpan lowongan, dan mengirim lamaran.
- Perusahaan dapat mengelola profil perusahaan dan lowongan, serta meninjau lamaran untuk lowongan miliknya.
- Admin dapat mengelola data operasional, master data, pengaturan situs, dan laporan.

Permintaan web diproses oleh route dan middleware Laravel, diteruskan ke controller, lalu membaca atau memperbarui model Eloquent. Data terstruktur disimpan di database sesuai konfigurasi aplikasi; berkas seperti resume, foto profil, sertifikat, logo, dan gambar disimpan melalui disk `public`.

## 2. Peran dan hak akses

| Peran | Hak akses utama |
|---|---|
| Pengunjung | Beranda, daftar lowongan publik, detail lowongan, daftar akun, masuk, dan pemulihan kata sandi. |
| Seeker (pencari kerja) | Fitur publik setelah masuk, dashboard, profil pencari kerja, lowongan tersimpan, serta pengelolaan lamaran sendiri. |
| Company (perusahaan) | Dashboard perusahaan, profil perusahaan, pengelolaan lowongan, serta peninjauan lamaran untuk lowongan perusahaan tersebut. |
| Admin | Dashboard dan fungsi administrasi yang dilindungi middleware `role:admin`. |

Pendaftaran mandiri membuat akun dengan peran `seeker`. Setelah autentikasi, dashboard mengarahkan akun ke dashboard sesuai peran. Rute dashboard dan fitur privat mensyaratkan autentikasi dan verifikasi email; rute panel admin, perusahaan, dan seeker juga memeriksa peran masing-masing.

## 3. Menu aplikasi

Daftar berikut membedakan menu yang benar-benar ditampilkan pada layout dengan fungsi yang hanya tersedia melalui route.

### Pengunjung

| Menu | Fungsi |
|---|---|
| Beranda / logo situs | Membuka beranda. |
| Cari Lowongan | Membuka daftar lowongan publik. |
| Masuk | Membuka form login. |
| Daftar | Membuka form pendaftaran akun seeker. |

### Seeker

| Menu | Fungsi |
|---|---|
| Dashboard | Ringkasan aktivitas seeker. |
| Cari Lowongan | Mencari dan membuka detail lowongan. |
| Lamaran Saya | Melihat status lamaran yang dikirim. |
| Lowongan Tersimpan | Melihat lowongan yang disimpan. |
| Profil Saya | Mengelola informasi diri, resume, pendidikan, pengalaman, skill, dan sertifikat. |
| Keluar | Mengakhiri sesi. |
| Ganti tema | Mengganti tema tampilan; preferensi tema disimpan di local storage browser. |

Dashboard dan Profil Saya berada pada dropdown akun, sementara menu lowongan, lamaran, dan lowongan tersimpan ditampilkan di navigasi utama.

### Company

| Menu | Fungsi |
|---|---|
| Dashboard | Ringkasan aktivitas perusahaan. |
| Lowongan | Membuat, melihat, mengubah, menerbitkan, menutup, dan menghapus lowongan. |
| Lamaran | Melihat lamaran pada lowongan perusahaan, melihat detail, memperbarui status, dan mengunduh CV. |
| Profil Perusahaan | Mengubah data dan tampilan profil perusahaan. |
| Keluar | Mengakhiri sesi. |

### Admin

| Menu sidebar | Fungsi |
|---|---|
| Dashboard | Ringkasan dan statistik administrasi. |
| Pengguna | Mengelola akun pengguna dan status akun. |
| Pengaturan | Mengelola pengaturan situs/perusahaan tunggal. |
| Lowongan | Mengelola lowongan, termasuk persetujuan atau penolakan. |
| Lamaran | Mengelola data lamaran dan statusnya. |
| Kategori | Mengelola kategori lowongan. |
| Lokasi | Mengelola lokasi lowongan. |
| Laporan Lowongan | Melihat laporan lowongan. |
| Laporan Lamaran | Melihat laporan lamaran. |
| Keluar | Mengakhiri sesi. |

Menu dropdown admin juga menyediakan **Profil**.

**Catatan navigasi admin:** route dan halaman pengelolaan perusahaan (`admin.companies.*`) serta laporan pengguna (`admin.reports.users`) tersedia di aplikasi, tetapi tautannya belum ditampilkan pada sidebar admin saat ini.

## 4. Diagram alur data

```mermaid
flowchart TD
    Visitor[Pengunjung] -->|Cari dan lihat lowongan| PublicRoutes[Rute publik]
    Seeker[Seeker] -->|Profil, simpan, lamar| SeekerRoutes[Rute seeker]
    Company[Company] -->|Profil, lowongan, lamaran| CompanyRoutes[Rute company]
    Admin[Admin] -->|Pengelolaan dan laporan| AdminRoutes[Rute admin]

    PublicRoutes --> Middleware[Middleware autentikasi, verifikasi, dan peran]
    SeekerRoutes --> Middleware
    CompanyRoutes --> Middleware
    AdminRoutes --> Middleware

    Middleware --> Controllers[Controller: validasi dan proses bisnis]
    Controllers --> DB[(Database melalui model Eloquent)]
    Controllers --> Storage[(Penyimpanan berkas: disk public)]
    DB --> Controllers
    Storage --> Controllers
    Controllers --> Views[Blade view / respons]
    Views --> Visitor
    Views --> Seeker
    Views --> Company
    Views --> Admin
```

Alur umum untuk operasi data:

1. Browser mengirim permintaan GET, POST, PUT/PATCH, atau DELETE ke route.
2. Middleware memeriksa sesi login, verifikasi email, dan peran jika route membutuhkannya.
3. Controller memvalidasi input dan menjalankan aturan fitur.
4. Model Eloquent membaca atau menulis data pada database. Berkas diunggah atau diunduh melalui disk `public`.
5. Controller mengembalikan Blade view, redirect, atau respons berkas. Pesan hasil operasi ditampilkan di halaman.

## 5. Alur proses utama

### 5.1 Pendaftaran dan masuk

1. Pengunjung mendaftar dengan nama, email, dan kata sandi.
2. Sistem memvalidasi data, memastikan email unik, membuat akun dengan peran `seeker`, dan memicu proses verifikasi email.
3. Setelah login dan verifikasi email, `/dashboard` mengarahkan pengguna ke dashboard berdasarkan perannya: admin, company, atau seeker.
4. Pengguna dapat meminta tautan reset kata sandi jika lupa kata sandi.

### 5.2 Pencarian lowongan

1. Pengunjung atau seeker membuka daftar lowongan.
2. Sistem mengambil lowongan dengan status `published` dan tanggal tenggat yang masih berlaku, beserta informasi perusahaan.
3. Kata kunci, kategori, dan lokasi dapat dipakai untuk menyaring daftar; hasil ditampilkan dengan paginasi.
4. Membuka detail lowongan menambah nilai penghitung tayangan (`views`).
5. Seeker yang login dapat menyimpan atau menghapus lowongan dari daftar tersimpan.

Pada pencarian publik, kata kunci mencakup judul, deskripsi, dan nama perusahaan. Pada pencarian seeker, pencocokan kata kunci dilakukan terhadap judul atau nama perusahaan. Query seeker saat ini tidak mengelompokkan kondisi OR kata kunci; karena itu hasil yang cocok dengan nama perusahaan dapat melewati sebagian kondisi status/tenggat atau filter lain.

### 5.3 Pengelolaan profil seeker

1. Seeker memperbarui informasi profil dan foto; profil dibuat saat pertama kali dibuka bila belum ada.
2. Resume diunggah ke penyimpanan `public`, sedangkan lokasi berkasnya dicatat pada `seeker_profiles.resume_path`.
3. Pendidikan, pengalaman, skill, dan sertifikat dicatat sebagai data terkait profil seeker. Berkas sertifikat, jika ada, disimpan terpisah di disk `public`.
4. Penggantian resume menghapus berkas resume lama sebelum menyimpan berkas baru.

### 5.4 Pembuatan lowongan

1. Company memilih kategori dan lokasi aktif, lalu mengisi informasi lowongan.
2. Sistem memvalidasi data form dan membuat record lowongan yang terhubung dengan perusahaan, kategori, dan lokasi.
3. Pembuatan melalui form company menetapkan status awal `published`; perusahaan juga dapat menutup atau menerbitkan ulang lowongan melalui tindakan khusus.
4. Admin dapat mengelola status lowongan, termasuk aksi approve yang mengubah status menjadi `published` dan reject yang mengubah status menjadi `closed`.
5. Lowongan berstatus `published` yang belum melewati tenggat dapat ditampilkan pada daftar publik.

**Catatan implementasi company:** aplikasi menyediakan pengaturan situs mode satu perusahaan. Form pembuatan lowongan company saat ini mengaitkan lowongan dengan record `Company::first()`, sedangkan daftar lowongan company tidak menyaring berdasarkan perusahaan dari akun yang sedang login. Di sisi lain, daftar dan perubahan status lamaran company dibatasi pada lowongan yang terkait dengan perusahaan akun tersebut.

### 5.5 Pengiriman dan peninjauan lamaran

1. Seeker mengirim lamaran dari detail lowongan.
2. Sistem menolak lamaran ganda untuk seeker dan lowongan yang sama.
3. Seeker harus memiliki resume pada profil. Jika belum, sistem mengarahkan seeker ke halaman profil.
4. Jika valid, sistem membuat record lamaran dengan `job_id`, `user_id`, surat pengantar, status awal `pending`, dan `cv_path` yang menunjuk ke resume aktif saat pengiriman.
5. Company hanya dapat melihat dan memperbarui lamaran yang terkait dengan lowongan perusahaannya. Company dapat mengubah status menjadi `pending`, `shortlisted`, `rejected`, atau `accepted`, dan mengunduh CV jika berkasnya tersedia.
6. Seeker melihat lamaran serta statusnya melalui menu Lamaran Saya.

`cv_path` pada lamaran menyimpan path berkas, bukan salinan baru dari isi file. Karena proses penggantian resume profil menghapus berkas sebelumnya, berkas yang dirujuk oleh lamaran lama dapat ikut terhapus.

## 6. Entitas dan hubungan data

```mermaid
erDiagram
    USER ||--o| COMPANY : memiliki
    USER ||--o| SEEKER_PROFILE : memiliki
    USER ||--o{ JOB_APPLICATION : mengirim
    USER }o--o{ JOB : menyimpan
    COMPANY ||--o{ JOB : menerbitkan
    JOB_CATEGORY ||--o{ JOB : mengelompokkan
    JOB_LOCATION ||--o{ JOB : berlokasi
    JOB ||--o{ JOB_APPLICATION : menerima
    SEEKER_PROFILE ||--o{ EDUCATION : mencatat
    SEEKER_PROFILE ||--o{ EXPERIENCE : mencatat
    SEEKER_PROFILE ||--o{ SKILL : memiliki
    SEEKER_PROFILE ||--o{ CERTIFICATE : memiliki
```

| Entitas | Isi/fungsi utama |
|---|---|
| `users` | Akun, email, kata sandi, peran, dan status aktif. |
| `companies` | Informasi profil perusahaan, pemilik akun, identitas visual, dan status verifikasi. |
| `seeker_profiles` | Informasi pencari kerja, preferensi, foto profil, dan path resume. |
| `jobs` | Detail lowongan, status, tenggat, gaji, serta relasi perusahaan, kategori, dan lokasi. |
| `job_applications` | Lamaran seeker untuk lowongan, status, surat pengantar, catatan, dan path CV. |
| `saved_jobs` | Relasi many-to-many antara akun seeker dan lowongan yang disimpan. |
| `job_categories`, `job_locations` | Data master kategori dan lokasi yang digunakan lowongan. |
| `education`, `experiences`, `skills`, `certificates` | Riwayat pendidikan, pengalaman, skill, dan sertifikat milik seeker profile. |

Model `Job` dan `Company` menggunakan soft delete. Data profil seeker dan lampiran dikelola melalui model terkait dan disk penyimpanan `public`.

## 7. Status data penting

### Status lowongan

Nilai yang digunakan mencakup `draft`, `published`, `closed`, dan `expired`. Daftar lowongan publik hanya menampilkan status `published` dengan tenggat yang belum lewat.

### Status lamaran

Model lamaran mengenali `pending`, `reviewed`, `shortlisted`, `interview`, `rejected`, dan `accepted`. Form perubahan status pada panel company saat ini menerima `pending`, `shortlisted`, `rejected`, dan `accepted`; admin juga memiliki endpoint perubahan status tersendiri.

## 8. Rujukan implementasi

- Rute dan middleware fitur: [`routes/web.php`](../routes/web.php), [`routes/auth.php`](../routes/auth.php), [`bootstrap/app.php`](../bootstrap/app.php).
- Navigasi: [`resources/views/partials/navbar.blade.php`](../resources/views/partials/navbar.blade.php), [`resources/views/layouts/seeker.blade.php`](../resources/views/layouts/seeker.blade.php), [`resources/views/layouts/company.blade.php`](../resources/views/layouts/company.blade.php), [`resources/views/layouts/admin.blade.php`](../resources/views/layouts/admin.blade.php).
- Alur lowongan publik dan seeker: [`app/Http/Controllers/PublicJobController.php`](../app/Http/Controllers/PublicJobController.php), [`app/Http/Controllers/Seeker/JobController.php`](../app/Http/Controllers/Seeker/JobController.php).
- Alur lowongan dan lamaran company: [`app/Http/Controllers/Company/JobController.php`](../app/Http/Controllers/Company/JobController.php), [`app/Http/Controllers/Company/ApplicationController.php`](../app/Http/Controllers/Company/ApplicationController.php).
- Profil seeker: [`app/Http/Controllers/Seeker/ProfileController.php`](../app/Http/Controllers/Seeker/ProfileController.php).
- Entitas dan relasi: direktori [`app/Models`](../app/Models).
