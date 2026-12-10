# 🏡 SafeAsset — Secure Property Marketplace

**SafeAsset** adalah aplikasi web marketplace properti yang dirancang untuk membantu proses jual beli properti secara lebih aman, terstruktur, dan transparan.

SafeAsset menyediakan fitur pengelolaan akun berdasarkan role pengguna, pengajuan dan verifikasi properti, penawaran harga, pengelolaan transaksi, serta sistem escrow untuk mendukung keamanan proses transaksi antara pembeli dan penjual.

Project ini dikembangkan dengan memperhatikan aspek **keamanan aplikasi dan database**, termasuk pengelolaan hak akses, perlindungan data pengguna, pencatatan aktivitas, dan pengelolaan transaksi.

---

## 📌 Daftar Isi

1. [Tentang Project](#-tentang-project)
2. [Fitur Utama](#-fitur-utama)
3. [Role Pengguna](#-role-pengguna)
4. [Teknologi yang Digunakan](#-teknologi-yang-digunakan)
5. [Struktur Repository](#-struktur-repository)
6. [Struktur Database](#-struktur-database)
7. [Persyaratan Instalasi](#-persyaratan-instalasi)
8. [Cara Instalasi](#-cara-instalasi)
9. [Konfigurasi Database](#-konfigurasi-database)
10. [Keamanan Sistem](#-keamanan-sistem)
11. [Pengembangan](#-pengembangan)
12. [Kontributor](#-kontributor)

---

## 📖 Tentang Project

SafeAsset dikembangkan sebagai platform marketplace properti yang menghubungkan beberapa pihak dalam proses jual beli properti, yaitu pembeli, penjual, agen, dan administrator.

Berbeda dengan marketplace biasa, SafeAsset dirancang dengan memperhatikan keamanan data dan transaksi. Sistem menyediakan proses verifikasi akun dan properti, pengelolaan penawaran, serta pencatatan transaksi melalui mekanisme escrow.

Tujuan utama pengembangan SafeAsset adalah:

- Mempermudah proses pencarian dan penawaran properti.
- Menyediakan pengelolaan akun berdasarkan hak akses pengguna.
- Mendukung proses verifikasi identitas penjual dan dokumen properti.
- Membantu pengelolaan transaksi secara terstruktur.
- Meningkatkan keamanan data pribadi dan informasi transaksi.
- Menyediakan pencatatan aktivitas untuk kebutuhan audit.

## ✨ Fitur Utama

### 1. Autentikasi dan Manajemen Akun
- Registrasi dan login pengguna.
- Pengelolaan profil pengguna.
- Pengajuan aktivasi akun.
- Permintaan reset password.
- Pengelolaan role dan status akun.
- Pembatasan percobaan login untuk membantu mencegah brute-force.

### 2. Manajemen Properti
- Menampilkan katalog properti.
- Menambahkan listing properti.
- Mengelola informasi dan harga properti.
- Mengunggah dokumen sertifikat.
- Proses verifikasi properti.
- Pengelolaan status properti.

### 3. Pengajuan dan Verifikasi Seller
- Pengajuan perubahan role menjadi Seller.
- Pengiriman dokumen identitas.
- Pemeriksaan pengajuan oleh Admin.
- Persetujuan atau penolakan pengajuan.
- Pengelolaan status pengajuan Seller.

### 4. Sistem Penawaran
- Pembeli dapat mengajukan penawaran harga.
- Seller dapat menerima atau menolak penawaran.
- Mendukung penawaran balik (counter offer).
- Pengelolaan status penawaran.
- Penarikan penawaran oleh pembeli.

### 5. Manajemen Transaksi dan Escrow
- Pengelolaan data transaksi.
- Pencatatan status pembayaran escrow.
- Pengelolaan rekening escrow.
- Pencatatan arus dana melalui escrow ledger.
- Mendukung pencatatan distribusi dana kepada pihak terkait.
- Pencatatan referensi transaksi untuk membantu mencegah pemrosesan berulang.

### 6. Dashboard Agent
- Dashboard khusus Agent.
- Melihat listing properti yang perlu diperiksa.
- Menyetujui atau menolak listing.
- Melihat informasi transaksi.

### 7. Dashboard Admin
- Dashboard statistik pengguna dan aktivitas sistem.
- Pengajuan aktivasi akun.
- Permintaan reset password.
- Manajemen daftar akun.
- Verifikasi Seller.
- Verifikasi Properti.
- Pengelolaan Agent.
- Audit Log.
- Pengelolaan notifikasi.

### 8. Sistem Notifikasi
- Notifikasi dalam aplikasi.
- Menampilkan informasi aktivitas pengguna.
- Menandai notifikasi yang sudah dibaca.
- Membuka halaman terkait notifikasi.

---

## 👥 Role Pengguna

SafeAsset memiliki empat role utama:

| Role | Deskripsi |
|---|---|
| BUYER | Pengguna yang mencari properti dan melakukan penawaran harga. |
| SELLER | Pengguna yang mengajukan dan mengelola listing properti. |
| AGENT | Pengguna yang membantu pemeriksaan listing dan proses transaksi. |
| ADMIN | Pengelola sistem yang memiliki akses administrasi dan verifikasi. |

Setiap role memiliki hak akses dan fitur yang disesuaikan dengan tanggung jawabnya.

## 🛠 Teknologi yang Digunakan

### Backend
- PHP 8.3+
- Laravel 13
- Composer

### Frontend
- Blade Template
- Tailwind CSS
- JavaScript
- Vite
- Font Awesome

### Database
- MySQL 8.0+ / MariaDB
- HeidiSQL (opsional untuk pengelolaan database)

### Development Environment
- Laragon
- Git
- GitHub
- Visual Studio Code (opsional)

---

## 📁 Struktur Repository

```text
Project_KBD_SafeAset_Utama/
│
├── backend/
│   ├── app/
│   │   ├── Http/
│   │   │   └── Controllers/
│   │   ├── Models/
│   │   └── ...
│   │
│   ├── bootstrap/
│   ├── config/
│   ├── database/
│   │   ├── migrations/
│   │   ├── factories/
│   │   └── seeders/
│   │
│   ├── public/
│   ├── resources/
│   │   └── views/
│   ├── routes/
│   │   └── web.php
│   ├── storage/
│   ├── tests/
│   ├── composer.json
│   ├── package.json
│   └── .env.example
│
├── frontend/
│   └── views/
│
├── docs/
│
├── safeaset.sql
├── safeaset_clean.sql
├── safeaset_final.sql
├── safeaset_one_role.sql
├── safeaset_privileges.sql
├── safeaset_schema_upgrade.sql
├── safeaset_seller_applications.sql
├── safeaset_drop_email_verifications.sql
├── safeaset_test.sql
│
└── README.md
```

**Keterangan:**
- `backend/` berisi aplikasi Laravel, controller, model, routing, konfigurasi, dan tampilan Blade.
- `frontend/views/` berisi direktori tampilan frontend.
- `docs/` digunakan untuk dokumentasi project.
- File SQL berisi skema database, pembaruan struktur, dan konfigurasi pendukung.

## 🗄 Struktur Database

Database utama menggunakan nama `safeaset_db`.

Beberapa tabel utama yang digunakan:

| Tabel | Fungsi |
|---|---|
| users | Menyimpan data pengguna. |
| roles | Menyimpan daftar role. |
| user_roles | Menghubungkan pengguna dengan role. |
| bank_accounts | Menyimpan informasi rekening bank. |
| user_identities | Menyimpan data identitas pengguna. |
| uploaded_files | Mengelola dokumen yang diunggah. |
| seller_applications | Menyimpan pengajuan menjadi Seller. |
| properties | Menyimpan data properti. |
| offers | Menyimpan data penawaran harga. |
| transactions | Menyimpan data transaksi. |
| escrow_accounts | Menyimpan data rekening escrow. |
| escrow_ledger | Mencatat arus dana escrow. |
| transaction_logs | Mencatat aktivitas dan perubahan transaksi. |
| notifications | Menyimpan notifikasi pengguna. |

## 💻 Persyaratan Instalasi

Pastikan perangkat sudah memiliki:

- PHP 8.3 atau lebih baru.
- Composer.
- MySQL 8.0+ atau MariaDB.
- Node.js dan NPM.
- Laragon atau web server lokal lainnya.
- Git.

## 🚀 Cara Instalasi

### 1. Clone Repository

```bash
git clone https://github.com/Joanzz04/Project_KBD_SafeAset_Utama.git
```

Masuk ke direktori project:

```bash
cd Project_KBD_SafeAset_Utama
```

### 2. Masuk ke Backend

```bash
cd backend
```

### 3. Install Dependency Laravel

```bash
composer install
```

### 4. Konfigurasi Environment

Salin file `.env.example` menjadi `.env`.

Windows CMD:

```cmd
copy .env.example .env
```

### 5. Generate Application Key

```bash
php artisan key:generate
```

### 6. Install Dependency Frontend

```bash
npm install
```

### 7. Build Asset

```bash
npm run build
```

## 🗄 Konfigurasi Database

### 1. Buat Database

Buat database dengan nama:

```sql
CREATE DATABASE safeaset_db
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;
```

### 2. Konfigurasi File .env

Sesuaikan konfigurasi database pada file `.env`:

```env
APP_NAME=SafeAsset
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=safeaset_db
DB_USERNAME=root
DB_PASSWORD=
```

Sesuaikan username dan password database dengan konfigurasi MySQL masing-masing.

### 3. Import Database

Repository menyediakan beberapa file SQL untuk pembuatan dan pembaruan struktur database.

Gunakan file SQL yang sesuai dengan versi skema project. Jangan menjalankan seluruh file SQL secara bersamaan karena beberapa file merupakan alternatif skema atau pembaruan database.

Untuk kebutuhan awal, periksa `safeaset_final.sql` sebagai salah satu file skema utama.

File `safeaset_seller_applications.sql` merupakan skrip tambahan untuk membuat tabel pengajuan Seller.

Import dapat dilakukan melalui HeidiSQL atau phpMyAdmin.

### 4. Jalankan Aplikasi

Pastikan konfigurasi database sudah sesuai, kemudian jalankan:

```bash
php artisan serve
```

Buka browser:

```text
http://127.0.0.1:8000
```

---

## 🔐 Keamanan Sistem

Keamanan merupakan salah satu aspek penting dalam pengembangan SafeAsset.

Beberapa mekanisme keamanan yang terdapat dalam rancangan dan implementasi database project:

### 1. Password Hashing
Password pengguna disimpan dalam bentuk hash, bukan plaintext.

### 2. Enkripsi Data Sensitif
Data sensitif seperti informasi rekening, identitas, dan alamat properti menggunakan mekanisme perlindungan data.

### 3. Blind Index
Penggunaan blind index berbasis HMAC untuk mendukung pencarian data sensitif tanpa harus menyimpan nilai asli sebagai indeks.

### 4. Role-Based Access Control (RBAC)
Hak akses dibatasi berdasarkan role pengguna, seperti BUYER, SELLER, AGENT, dan ADMIN.

### 5. Login Protection
Sistem memiliki pencatatan percobaan login gagal dan mekanisme penguncian akun sementara.

### 6. Rate Limiting
Pembatasan jumlah request diterapkan pada beberapa aktivitas sensitif untuk membantu mengurangi penyalahgunaan endpoint.

### 7. Audit Log
Aktivitas pengguna dan transaksi dicatat untuk membantu proses pemeriksaan dan pelacakan perubahan.

### 8. Escrow Ledger
Pencatatan arus dana dilakukan melalui tabel ledger dengan referensi unik untuk mendukung konsistensi pencatatan transaksi.

---

## 👨‍💻 Pengembangan

Project ini dikembangkan secara kolaboratif menggunakan Git dan GitHub.

Untuk berkontribusi:

1. Clone repository.
2. Buat branch baru untuk fitur atau perbaikan.
3. Lakukan perubahan kode.
4. Uji fitur sebelum melakukan commit.
5. Push branch ke GitHub.
6. Buat Pull Request untuk proses pemeriksaan perubahan.

Contoh:

```bash
git checkout -b feature/nama-fitur

git add .

git commit -m "Menambahkan fitur baru"

git push origin feature/nama-fitur
```

---

## 📌 Catatan

- Pastikan konfigurasi `.env` disesuaikan dengan lingkungan masing-masing.
- Jangan mengunggah file `.env` yang berisi kredensial atau secret ke repository publik.
- Lakukan backup database sebelum menjalankan skrip perubahan struktur.
- Gunakan file SQL sesuai versi database yang digunakan.
- Pastikan setiap perubahan fitur telah diuji sebelum diterapkan ke lingkungan produksi.

---

## 👥 Kontributor

**Project:** SafeAsset – Secure Property Marketplace

**Repository:** [Project_KBD_SafeAset_Utama](https://github.com/Joanzz04/Project_KBD_SafeAset_Utama)


---

© 2026 SafeAsset. All Rights Reserved.
