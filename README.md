# Dompetku: Expense Tracker Web App

Aplikasi web untuk mencatat pemasukan, pengeluaran, dan ringkasan keuangan pribadi dalam rupiah.
Dibuat untuk **Task 3 (Medium) – Expense Tracker Web Application**, Auspify Technologies Full Stack Development Internship.

![Dashboard](docs/screenshots/02-dashboard.jpg)

## Fitur

| Fitur | Keterangan |
|---|---|
| Autentikasi | Daftar, masuk, keluar dengan token (Laravel Sanctum); password di-hash; login dibatasi 5 percobaan per menit |
| Dompet | Tunai, bank, e-wallet; saldo dihitung otomatis dari transaksi dan transfer |
| Kategori | Kategori pemasukan dan pengeluaran milik sendiri |
| Transaksi | Catat, ubah, hapus pemasukan/pengeluaran; filter bulan, dompet, kategori; paginasi |
| Transfer antar dompet | Memindahkan uang tanpa dihitung sebagai pemasukan/pengeluaran |
| Budget per kategori | Batas bulanan dengan status Aman, Hampir habis (≥ 80%), dan Terlampaui |
| Transaksi berulang | Jadwal bulanan (misalnya gaji, langganan) yang tercatat otomatis, bisa dijeda |
| Dashboard | Total saldo, pemasukan, pengeluaran, selisih bulan ini, budget, transaksi terbaru |
| Laporan | Total bulanan, grafik pengeluaran per kategori, tren 6 bulan |

Aturan penting:
- Setiap pengguna hanya bisa melihat dan mengubah datanya sendiri.
- Saldo boleh negatif dan memunculkan peringatan.
- Transaksi bertanggal masa depan baru dihitung setelah tanggalnya tiba.
- Dompet atau kategori yang masih dipakai tidak bisa dihapus.

Spesifikasi lengkap: [PRD.md](PRD.md) · Kontrak desain dan API: [DESIGN.md](DESIGN.md) · Rencana backend: [BACKEND-PLAN.md](BACKEND-PLAN.md)

## Teknologi dan tools

| Bagian | Teknologi |
|---|---|
| Backend | PHP 8.3+, Laravel 13 (REST API), Laravel Sanctum |
| Database | MySQL 8.4/9.x; skema lewat migration Laravel. Tes otomatis memakai SQLite in-memory (bawaan Laravel) |
| Frontend | React 19, Vite 6, React Router 7 |
| Grafik dan ikon | Recharts, lucide-react |
| Tes | PHPUnit (feature test Laravel), Node test runner |
| Tools | Composer, npm, VS Code, DBeaver (melihat database), skill `ui-ux-pro-max` untuk arah desain |

## Struktur folder

```
Expense Tracker Web App/
├── backend/            Laravel REST API
│   ├── app/Http/Controllers/   Controller tiap fitur
│   ├── app/Http/Requests/      Validasi input (Form Request)
│   ├── app/Models/             Model Eloquent
│   ├── app/Services/           FinanceSummary (ringkasan), RecurringRunner (transaksi berulang)
│   ├── database/migrations/    Skema database
│   ├── database/seeders/       Data demo
│   └── tests/Feature/          Feature test API
├── frontend/           React + Vite
│   └── src/  api/client.js · components/ · pages/ · lib/
├── docs/screenshots/   Screenshot aplikasi
├── PRD.md · DESIGN.md · BACKEND-PLAN.md
└── database/schema.sql (referensi skema)
```

## Cara menjalankan (lokal)

Kebutuhan: PHP 8.3+ dengan ekstensi `pdo_mysql` (dan `pdo_sqlite` untuk tes), MySQL, Composer, dan Node.js 20+ dengan npm.

> MySQL 9 hanya menerima login `caching_sha2_password`. Driver `pdo_mysql` PHP harus mendukungnya. Di macOS dengan PHP dari MacPorts, pasang driver dengan library MySQL 9: `sudo port install php85-mysql +mysql9`.

### 1. Backend

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
# Buat database dan user MySQL dulu (lihat bawah), lalu isi DB_PASSWORD di .env
php artisan migrate --seed
php artisan serve
```

API berjalan di `http://localhost:8000/api`. Perintah `--seed` mengisi data demo (lihat [Akun demo](#akun-demo)).

### 2. Frontend (terminal kedua)

```bash
cd frontend
npm install
cp .env.example .env.local
npm run dev
```

Buka `http://localhost:5173`.

### Membuat database MySQL

Jalankan sebagai root MySQL (misalnya lewat DBeaver atau `mysql -u root -p`), ganti `PASSWORD_KAMU`:

```sql
CREATE DATABASE dompetku CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'dompetku'@'localhost' IDENTIFIED BY 'PASSWORD_KAMU';
CREATE USER 'dompetku'@'127.0.0.1' IDENTIFIED BY 'PASSWORD_KAMU';
GRANT ALL PRIVILEGES ON dompetku.* TO 'dompetku'@'localhost', 'dompetku'@'127.0.0.1';
```

Isi password yang sama di `DB_PASSWORD` pada `backend/.env`.

## Akun demo

Setelah `php artisan migrate --seed`:

- Email: `demo@dompetku.test`
- Password: `demo12345`

Akun ini hanya untuk lokal atau demo. Jangan dipakai di server produksi.

## Tes

```bash
cd backend && php artisan test                                            # 43 feature test, SQLite in-memory
cd backend && DB_CONNECTION=mysql DB_DATABASE=dompetku_test php artisan test  # tes yang sama di MySQL
cd frontend && npm test                                                   # tes format tanggal dan rupiah
```

Untuk tes di MySQL, buat database kosong `dompetku_test` lebih dulu. Jangan arahkan tes ke `dompetku`, karena tes menghapus dan membuat ulang semua tabel.

## Transaksi berulang

Transaksi berulang dibuat otomatis dengan dua cara:

- **Scheduler:** `php artisan recurring:run` dijadwalkan tiap hari pukul 00:05. Di server, tambahkan satu baris cron: `* * * * * cd /path/ke/backend && php artisan schedule:run`.
- **Cadangan tanpa cron:** jadwal milik pengguna juga diproses setiap kali ia membuka aplikasi, sehingga fitur tetap berjalan di hosting yang tidak menyediakan cron.

## API

Semua endpoint di bawah `/api`, memakai JSON, dan butuh header `Authorization: Bearer <token>` (kecuali daftar dan masuk).

| Area | Endpoint |
|---|---|
| Auth | `POST /register`, `POST /login`, `POST /logout`, `GET /me` |
| Dompet | `GET/POST /wallets`, `PUT/DELETE /wallets/{id}` |
| Kategori | `GET/POST /categories`, `PUT/DELETE /categories/{id}` |
| Transaksi | `GET /transactions?month&wallet_id&category_id&page`, `POST`, `PUT/DELETE /transactions/{id}` |
| Transfer | `GET/POST /transfers`, `PUT/DELETE /transfers/{id}` |
| Budget | `GET /budgets?month`, `PUT /budgets`, `DELETE /budgets/{id}` |
| Berulang | `GET/POST /recurring-rules`, `PUT/DELETE /recurring-rules/{id}`, `PATCH /recurring-rules/{id}/toggle` |
| Ringkasan | `GET /dashboard`, `GET /reports?month` |

Format galat: `422 { message, errors: { field: "pesan" } }`, `401`, `404`, `409`, `429`. Detail di [DESIGN.md](DESIGN.md) §8.

## Screenshot

| | |
|---|---|
| ![Masuk](docs/screenshots/01-masuk.jpg) | ![Transaksi](docs/screenshots/03-transaksi.jpg) |
| ![Laporan](docs/screenshots/04-laporan.jpg) | ![Budget](docs/screenshots/05-budget.jpg) |
| ![Berulang](docs/screenshots/06-berulang.jpg) | ![Kategori](docs/screenshots/07-kategori.jpg) |
| ![Dompet](docs/screenshots/08-dompet.jpg) | ![Mobile](docs/screenshots/09-mobile-dashboard.jpg) |

---

#Auspify #AuspifyTechnologies #AuspifyInternship #AuspifyProjects
