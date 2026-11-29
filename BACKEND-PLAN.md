# Rencana Backend: Laravel REST API

## Context

Frontend React sudah jadi dan berjalan dengan mock API (`frontend/src/api/mock.js`).
Auspify sudah menyetujui stack Laravel (PHP) REST API, MySQL, dan React (10 Nov 2026).
Tujuan tahap ini: membangun backend yang memenuhi semua FR di `PRD.md` dan kontrak data di `DESIGN.md` §8, lalu mengganti mock API dengan API asli.

**Acuan:** `PRD.md` (fitur), `DESIGN.md` §8 (kontrak endpoint dan format galat), `database/schema.sql` (skema).
**Aturan:** Claude tidak menyentuh GitHub (commit, push, merge, dan lain-lain).

## Keputusan (dipilih 10 Nov 2026)

| No | Pertanyaan | Keputusan |
|---|---|---|
| K-1 | OQ-10: transaksi bertanggal masa depan | Boleh, tetapi tidak dihitung di saldo, dashboard, dan laporan sampai tanggalnya tiba |
| K-2 | OQ-13: hapus akun | Masuk v2, bukan MVP |
| K-3 | Cara login (Sanctum) | Token Bearer, karena frontend dan backend kemungkinan di-hosting di domain berbeda saat deploy gratis. Konsekuensinya: token disimpan di browser, sehingga perlindungan dari XSS bergantung pada React yang meng-escape output |
| K-4 | Cara belajar | Claude menulis kode per fase dan menjelaskan konsep Laravel-nya; kamu me-review dan mencoba menjalankan sebelum lanjut ke fase berikutnya |

## Struktur folder

```
Expense Tracker Web App/
├── PRD.md, DESIGN.md, BACKEND-PLAN.md
├── database/schema.sql      → dijadikan acuan migration, lalu ditandai "referensi"
├── backend/                 → project Laravel baru
└── frontend/                → React (sudah ada)
```

## Fase pengerjaan

Perkiraan total sekitar 3 hari kerja. Setiap fase ditutup dengan tes yang lolos.

### Fase 1: Setup (± ½ hari)
1. Buat project Laravel versi stabil terbaru di `backend/` dan pasang API serta Sanctum (`php artisan install:api`).
2. Buat database MySQL `dompetku` dan user khusus aplikasi. **Butuh kamu:** password MySQL kamu yang mengisi sendiri di `.env`, Claude tidak mengetik password.
3. Terjemahkan `schema.sql` menjadi migration Laravel: tabel, foreign key, unique, dan index yang sama.
4. Atur CORS agar frontend `localhost:5173` boleh mengakses API.
5. Ubah format galat validasi menjadi seperti kontrak: `{ message, errors: { field: "pesan" } }`.

### Fase 2: Auth (FR-1, ± ½ hari)
- `POST /api/register`, `POST /api/login`, `POST /api/logout`, `GET /api/me`.
- Password di-hash (bcrypt bawaan Laravel). Login dibatasi 5 percobaan per menit per email+IP, dengan respons 429.
- Pesan gagal login tidak membedakan email terdaftar atau tidak.

### Fase 3: Dompet dan kategori (FR-2, FR-3, ± ½ hari)
- Controller resource dengan Form Request untuk validasi.
- Semua query dibatasi `user_id` pengguna yang login; data milik pengguna lain menghasilkan 404.
- Hapus dompet atau kategori yang masih dipakai menghasilkan 409 dengan pesan dari DESIGN.md.
- Saldo dompet dihitung dengan satu query SQL (subquery `SUM`), tidak disimpan di tabel.

### Fase 4: Transaksi dan transfer (FR-4, FR-4A, ± ½ hari)
- Daftar transaksi dengan filter `month`, `wallet_id`, `category_id`, serta paginasi 10 per halaman.
- Validasi: nominal bilangan bulat > 0, kategori sesuai tipe, dompet milik sendiri, dompet asal ≠ tujuan.
- Respons simpan berisi `warning` jika saldo dompet menjadi negatif.

### Fase 5: Budget, dashboard, dan laporan (FR-5, FR-7, FR-8, ± ½ hari)
- `PUT /api/budgets` menyimpan atau memperbarui budget (upsert per kategori per bulan).
- `GET /api/dashboard` dan `GET /api/reports?month` dengan agregasi `SUM`, `GROUP BY`, dan `JOIN` di SQL.
- Transfer tidak dihitung sebagai pemasukan atau pengeluaran.

### Fase 6: Transaksi berulang (FR-6, ± ½ hari)
- Service `RecurringRunner` dan command `php artisan recurring:run`, dijadwalkan harian lewat Laravel Scheduler.
- Transaksi terlewat dibuat sesuai tanggal jatuh temponya; tanggal 29–31 jatuh ke hari terakhir bulan pendek.
- Unique key (`recurring_rule_id`, `due_date`) mencegah duplikat walaupun command berjalan dua kali.
- Tambahan: middleware `RunDueRecurring` memproses jadwal milik pengguna setiap kali ia membuka aplikasi, sebagai cadangan jika hosting gratis tidak menyediakan cron.
- Jadwal yang dijeda lalu dilanjutkan tidak membuat transaksi untuk masa jeda.

### Fase 7: Integrasi frontend (± ½ hari)
- Ganti isi `frontend/src/api/mock.js` dengan pemanggil `fetch` ke API asli, dengan nama dan bentuk fungsi yang sama, sehingga halaman tidak perlu diubah.
- URL API diambil dari variabel `VITE_API_URL`.
- Uji ulang semua layar di browser.
- Catatan: `php artisan serve` membuang variabel `DB_*` dari environment (nilai di `.env` tetap terbaca).
- Catatan MySQL: driver `pdo_mysql` bawaan MacPorts (`mysqlnd`) tidak mendukung `caching_sha2_password` MySQL 9. Diselesaikan dengan `php85-mysql +mysql9`. Driver ini mengembalikan angka sebagai teks, jadi semua kolom id relasi di model diberi cast `integer`.
- Semua 43 tes lolos di MySQL (`dompetku_test`) dan SQLite.

### Fase 8: Seeder dan README
- Seeder data demo untuk screenshot dan video.
- README: teknologi yang dipakai, cara setup backend dan frontend, cara menjalankan tes dan scheduler, serta daftar fitur. README ini wajib menurut email Auspify.

## Tes

Feature test Laravel (PHPUnit) untuk tiap FR, dijalankan dengan `php artisan test`:

| Area | Yang diuji |
|---|---|
| Auth | Daftar, login, logout, rate limit 429, endpoint terlindungi tanpa token menghasilkan 401 |
| Kepemilikan | Akses data pengguna lain menghasilkan 404 di semua resource |
| Validasi | Nominal 0 atau negatif, kategori salah tipe, transfer ke dompet yang sama |
| Saldo | Saldo awal + pemasukan − pengeluaran ± transfer, termasuk saldo negatif dengan warning |
| Hapus | Dompet atau kategori terpakai menghasilkan 409 |
| Budget | Terpakai, sisa, rasio, dan upsert |
| Laporan | Total sama dengan jumlah transaksi; transfer tidak masuk laporan |
| Berulang | Transaksi terlewat dibuat, command dua kali tanpa duplikat, tanggal 31 ke akhir Februari |

Tes memakai SQLite in-memory (bawaan `phpunit.xml`), jadi tidak perlu database tes. Karena itu query laporan wajib memakai SQL standar (misalnya `CASE WHEN`, bukan `IF()`), dan alur utama tetap dicek manual di MySQL.

## Di luar rencana ini

- **Deploy:** riset hosting gratis dilakukan setelah aplikasi selesai, sesuai PRD OQ-11.
- **Docker:** tidak dipakai di project ini, dan dipelajari di Task 4.
- **Video demo dan screenshot:** dibuat setelah deploy.
