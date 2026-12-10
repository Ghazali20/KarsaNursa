<div align="center">
  <h1>KarsaNusa</h1>
  <p>
    <strong>Platform Digital Micro-Tasking &amp; Manajemen Operasional UMKM Berbasis Web</strong>
    <br />
    <em>Mendukung Pemberdayaan UMKM dan Tenaga Kerja Harian Lokal (SDG 8: Decent Work and Economic Growth)</em>
  </p>

  <p>
    <img src="https://img.shields.io/badge/Laravel-11.x%2F12.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel" />
    <img src="https://img.shields.io/badge/PHP-8.3-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.3" />
    <img src="https://img.shields.io/badge/React-TypeScript-61DAFB?style=for-the-badge&logo=react&logoColor=111827" alt="React TypeScript" />
    <img src="https://img.shields.io/badge/Inertia.js-SPA-9553E9?style=for-the-badge&logo=inertia&logoColor=white" alt="Inertia.js" />
    <img src="https://img.shields.io/badge/Tailwind_CSS-UI-38B2AC?style=for-the-badge&logo=tailwind-css&logoColor=white" alt="Tailwind CSS" />
    <img src="https://img.shields.io/badge/MySQL-Database-4479A1?style=for-the-badge&logo=mysql&logoColor=white" alt="MySQL" />
  </p>
</div>

---

## 📌 Tentang KarsaNusa

**KarsaNusa** diserap dari kata _"Karsa"_ (niat murni, kehendak, dan daya cipta) serta _"Nusa"_ (Nusantara). Aplikasi ini dirancang sebagai solusi berbasis web untuk menjembatani pelaku **Usaha Mikro, Kecil, dan Menengah (UMKM)** yang membutuhkan tenaga bantuan operasional harian (_micro-tasks_) secara mendadak dengan pencari kerja paruh waktu lokal (mahasiswa maupun masyarakat sekitar) secara adil, transparan, dan terstruktur.

Platform ini hadir untuk mengatasi tantangan fragmentasi perekrutan tenaga kerja harian informal, ketidakpastian pembayaran upah, serta pencatatan operasional UMKM yang masih dilakukan secara manual.

---

## 🎯 Tujuan & Dampak Platform

- **Efisiensi Operasional UMKM:** Memudahkan pemilik usaha merekrut tenaga bantuan harian berdasarkan lokasi terdekat dan kuota pekerja yang terukur.
- **Kepastian Upah & Perlindungan Pekerja:** Menerapkan sistem pencatatan dana (_escrow ledger_) dan transparansi upah bersih yang diterima pekerja tanpa potongan tersembunyi.
- **Akuntabilitas Kerja Berbasis Lokasi:** Memastikan kehadiran pekerja di titik lokasi UMKM melalui validasi koordinat GPS (`latitude` & `longitude`) dan radius presensi.
- **Ekosistem Terpercaya:** Menjaga kualitas mitra UMKM maupun pekerja melalui verifikasi identitas admin, moderasi tugas, audit log sistem, dan sistem penilaian dua arah.

---

## 👥 Pembagian Peran & Fitur Utama

KarsaNusa membagi hak akses pengguna ke dalam **3 peran utama (Role-Based Access Control)** dengan alur kerja yang saling terintegrasi:

### 1. Pelaku UMKM (`Employer`)

- **Manajemen Micro-Task (CRUD):** Membuat, menyunting, menyimpan draf, dan memublikasikan tugas harian lengkap dengan kategori, jadwal & durasi kerja, batas akhir lamaran, kuota pekerja, upah bersih, serta persyaratan & instruksi tambahan.
- **Pemilihan Titik Lokasi & Radius Presensi:** Penentuan alamat lengkap dan pin koordinat peta interaktif (`latitude` & `longitude`) beserta batas radius presensi pekerja (dalam meter).
- **Kelola Pelamar (`Applicant Management`):** Meninjau profil pelamar, menerima/menolak lamaran dengan pengelolaan kuota otomatis, memantau status pengerjaan, hingga mengonfirmasi penyelesaian tugas.
- **Pembayaran & Bukti Transfer:** Mengunggah bukti transfer total komitmen upah + biaya layanan platform untuk divalidasi oleh admin sebelum pekerjaan dilaksanakan.

### 2. Pencari Kerja / Mitra Lokal (`Worker`)

- **Katalog Tugas Harian (`Task Marketplace`):** Menjelajahi daftar lowongan _micro-task_ yang telah lolos moderasi admin secara _real-time_ lengkap dengan informasi upah, jadwal, kuota tersisa, dan lokasi.
- **Pengajuan Lamaran & Pelaporan Tugas:** Melamar pekerjaan yang tersedia, memantau status lamaran, dan melakukan pelaporan bukti penyelesaian tugas (_task completion_).
- **Riwayat Kerja & Dompet Pendapatan (`Earnings & History`):** Melihat rekapitulasi pekerjaan yang telah diselesaikan, mengunduh rekap pendapatan (CSV), serta melihat bukti transfer pencairan upah dari admin.

### 3. Administrator (`Admin Console`)

- **Verifikasi Identitas Akun:** Memeriksa dan memvalidasi dokumen pendaftaran akun UMKM maupun Pencari Kerja.
- **Moderasi Tugas UMKM:** Meninjau kelayakan seluruh rincian tugas yang diajukan UMKM (deskripsi, persyaratan, instruksi kerja, jadwal & durasi, titik koordinat GPS, radius presensi, dan rincian kompensasi) sebelum disetujui atau ditolak dengan catatan.
- **Validasi Pembayaran & Pencairan Dana:** Memverifikasi bukti transfer masuk dari UMKM dan meneruskan pencairan upah kepada pekerja setelah tugas dinyatakan selesai.
- **Pusat Resolusi Sengketa & Laporan:** Menangani laporan kendala yang diajukan oleh UMKM maupun pekerja secara terstruktur.
- **Log Aktivitas & Audit Sistem:** Mencatat seluruh jejak audit perubahan status, verifikasi akun, moderasi tugas, resolusi sengketa, dan transaksi ledger lengkap dengan pelaksana, waktu WIB, alamat IP, serta metadata perubahan.

### 4. Fitur Lintas Peran (Cross-Module Features)

- **Autentikasi Multi-Metode:** Registrasi dan login standar serta integrasi **Google OAuth** dengan alur pelengkapan profil peran.
- **Sistem Penilaian Dua Arah (`Mutual Rating System`):** Pemberian rating bintang (1–5) dan ulasan timbal balik antara UMKM dan Pekerja setelah tugas diselesaikan.
- **Notifikasi Platform:** Pemberitahuan otomatis untuk setiap perubahan status tugas, lamaran, verifikasi, dan pembayaran.

---

## 🔄 Alur Kerja Sistem (End-to-End Workflow)

```text
[1. UMKM Membuat Tugas] ──► [2. Moderasi & Persetujuan Admin] ──► [3. Validasi Pembayaran UMKM]
                                                                               │
[6. Pencairan Upah & Rating] ◄── [5. Pelaksanaan & Konfirmasi Selesai] ◄── [4. Worker Melamar & Diterima]
```

---

## 🛠️ Tech Stack

| Lapisan                   | Teknologi yang Digunakan                                             |
| :------------------------ | :------------------------------------------------------------------- |
| **Backend Framework**     | Laravel (PHP 8.3), Laravel Fortify, Laravel Socialite (Google OAuth) |
| **Frontend Framework**    | React, TypeScript, Inertia.js                                        |
| **Styling & UI**          | Tailwind CSS, Lucide React Icons                                     |
| **Database**              | MySQL / MariaDB                                                      |
| **Build & Quality Tools** | Vite / Vite+ (`vp`), Laravel Pint, PHPStan, Pest / PHPUnit           |

---

## 📂 Struktur Direktori Utama

```text
KarsaNusa/
├── app/
│   ├── Actions/Fortify/        # Logika registrasi dan autentikasi pengguna
│   ├── Enums/                  # Definisi status tugas, lamaran, pembayaran, dan peran
│   ├── Http/Controllers/
│   │   ├── Admin/              # Verifikasi, moderasi tugas, validasi bayar, sengketa, log audit
│   │   ├── Employer/           # Manajemen tugas, pelamar, dan pembayaran UMKM
│   │   └── Worker/             # Eksplorasi tugas, lamaran, riwayat, dan pendapatan pekerja
│   ├── Models/                 # Model Eloquent (User, Business, Task, TaskApplication, ActivityLog, dll.)
│   ├── Notifications/          # Notifikasi internal platform
│   └── Services/               # Layanan pencatatan log aktivitas & proses bisnis
├── database/
│   ├── migrations/             # Skema tabel relasional database
│   └── seeders/                # Data awal pengujian (Admin, UMKM, Worker, Tugas)
├── resources/
│   ├── js/
│   │   ├── components/         # Komponen UI reusable (modal laporan, picker lokasi, dsb.)
│   │   ├── layouts/            # Layout khusus Admin, Employer, Worker, dan Auth
│   │   └── pages/              # Halaman Inertia React per modul (admin, employer, worker, auth)
│   └── views/                  # Root template Blade (app.blade.php)
├── routes/
│   └── web.php                 # Definisi rute web berbasis middleware peran
└── tests/
    └── Feature/                # Automated feature tests (alur tugas, notifikasi, rating)
```

---

## 🚀 Panduan Instalasi & Menjalankan Proyek

Ikuti langkah-langkah berikut untuk menjalankan **KarsaNusa** di komputer lokal:

### Prasyarat Sistem

- **PHP** >= 8.3 & **Composer**
- **Node.js** >= 20 & **NPM**
- **MySQL** / **MariaDB** (misalnya melalui XAMPP atau Laragon)

### 1. Clone Repository

```bash
git clone [https://github.com/Ghazali20/KarsaNusa.git](https://github.com/Ghazali20/KarsaNusa.git)
cd KarsaNusa
```

### 2. Instalasi Dependensi Backend & Frontend

```bash
composer install
npm install
```

### 3. Konfigurasi Environment (`.env`)

Salin file `.env.example` menjadi `.env` dan generate application key:

```bash
cp .env.example .env
php artisan key:generate
```

Sesuaikan konfigurasi database pada file `.env`:

```env
APP_NAME=KarsaNusa
APP_URL=[http://127.0.0.1:8000](http://127.0.0.1:8000)

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=karsanusa
DB_USERNAME=root
DB_PASSWORD=
```

_(Opsional)_ Jika ingin mengaktifkan login Google OAuth, isi kredensial berikut pada `.env`:

```env
GOOGLE_CLIENT_ID=your_google_client_id
GOOGLE_CLIENT_SECRET=your_google_client_secret
GOOGLE_REDIRECT_URI=[http://127.0.0.1:8000/auth/google/callback](http://127.0.0.1:8000/auth/google/callback)
```

### 4. Migrasi Database & Seeding Data Awal

Pastikan layanan MySQL sudah berjalan, lalu jalankan perintah:

```bash
php artisan migrate --seed
php artisan storage:link
```

### 5. Menjalankan Server Pengembangan

Buka dua terminal terpisah untuk menjalankan backend Laravel dan compiler aset Vite:

**Terminal 1 (Backend Laravel):**

```bash
php artisan serve
```

**Terminal 2 (Frontend Vite):**

```bash
npm run dev
```

Akses aplikasi melalui browser pada alamat **`http://127.0.0.1:8000`**.

---

## 🧪 Pengujian & Pemeriksaan Kualitas Kode (CI Checks)

Untuk memastikan seluruh fitur berjalan baik dan memenuhi standar gaya kode sebelum melakukan `commit`/`push`:

```bash
# Menjalankan seluruh pemeriksaan CI (Format, Lint, TypeScript, Pint, PHPStan, & PHPUnit)
composer ci:check

# Atau menjalankan build aset produksi Vite
npm run build
```

---

## 👨‍💻 Tim Pengembang

Dikembangkan sebagai proyek pengembangan perangkat lunak untuk mendukung digitalisasi operasional UMKM dan pemberdayaan tenaga kerja harian lokal (**Program Studi S1 Sistem Informasi — Telkom University Surabaya**).

| Nama                         | Peran / Kontribusi                                                                                           |
| :--------------------------- | :----------------------------------------------------------------------------------------------------------- |
| **Tim Pengembang KarsaNusa** | Analisis Kebutuhan, Desain UI/UX, Pengembangan Full-Stack (Laravel + React Inertia), Pengujian & Dokumentasi |

---

<p align="center">
  <sub>Dibuat dengan dedikasi untuk memajukan UMKM dan tenaga kerja lokal Nusantara.</sub>
</p>
