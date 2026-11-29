# PRD: Expense Tracker Web App

## Context

Task 3 (Menengah) program magang Auspify. PRD ini menjadi acuan pembuatan aplikasi.
Setelah disetujui, PRD disimpan ke `Expense Tracker Web App/PRD.md`. Implementasi baru dimulai setelah pertanyaan terbuka berlabel **Pemblokir** dijawab.

**Stack yang disepakati:** Laravel (PHP), MySQL, Laravel Sanctum, React + Vite, Recharts.
**Batasan:** IDR saja, UI bahasa Indonesia, satu akun untuk satu orang.
**Aturan kerja:** Claude dilarang melakukan apa pun yang berkaitan dengan GitHub (commit, push, merge, dan lain-lain).

## 1. Problem statement

Mahasiswa yang bekerja dan karyawan menerima uang secara berkala, tetapi membelanjakannya dari beberapa tempat (tunai, rekening bank, e-wallet) dan menanggung tagihan rutin. Catatan keuangan mereka tersebar, sehingga:

- Mereka tidak tahu total saldo dan total pengeluaran yang sebenarnya.
- Mereka baru sadar pengeluaran berlebih setelah uangnya habis, karena tidak ada batas per kategori.
- Tagihan rutin harus dicatat manual berulang kali dan mudah terlupa.

Yang paling dirugikan adalah pengguna berpenghasilan terbatas dengan pos pengeluaran yang banyak, karena kesalahan kecil langsung terasa pada sisa uang sebelum gajian berikutnya.

## 2. Target user dan persona

**Target:** mahasiswa yang sekaligus bekerja sebagai karyawan, dan karyawan penuh waktu, di Indonesia, bertransaksi dalam IDR.

Persona berikut adalah ilustrasi, bukan hasil riset pengguna.

**Persona 1: Rani, 21 tahun, mahasiswa sekaligus karyawan paruh waktu**
- Uang masuk: gaji paruh waktu, ditambah kiriman keluarga.
- Uang disimpan di: tunai, satu rekening bank, satu e-wallet.
- Masalah: biaya kuliah dan biaya hidup bercampur, dan uang sering habis sebelum akhir bulan.
- Butuh: pencatatan cepat dan peringatan budget.

**Persona 2: Dimas, 28 tahun, karyawan penuh waktu**
- Uang masuk: gaji bulanan.
- Uang keluar: sewa, cicilan, langganan, dan pengeluaran harian.
- Masalah: tahu gajinya berapa, tetapi tidak tahu porsi tiap kategori.
- Butuh: transaksi berulang dan laporan bulanan.

## 3. Goals dan non-goals

**Goals**
1. Pengguna dapat mencatat pemasukan dan pengeluaran per dompet.
2. Pengguna dapat melihat saldo per dompet dan total saldo secara akurat.
3. Pengguna dapat menetapkan budget bulanan per kategori dan diperingatkan saat mendekati atau melewatinya.
4. Transaksi rutin tercatat otomatis sesuai jadwal.
5. Pengguna dapat melihat laporan keuangan bulanan dalam angka dan grafik.
6. Project memenuhi syarat Task 3 Auspify: live, disertai bahan submit dan video demo.

**Non-goals**
- Integrasi rekening bank, e-wallet, atau pembayaran.
- Multi-mata uang dan multi-bahasa.
- Akun bersama atau keluarga.
- Aplikasi mobile native.
- Saran finansial atau investasi.

## 4. User stories

- **Akun:** Sebagai pengguna, saya ingin mendaftar, masuk, dan keluar agar data saya hanya bisa saya akses.
- **Dompet:** Sebagai pengguna, saya ingin membuat dompet tunai, bank, dan e-wallet agar saldonya terpisah.
- **Pengeluaran:** Sebagai pengguna, saya ingin mencatat pengeluaran dengan nominal, tanggal, kategori, dan dompet agar saya tahu ke mana uang pergi.
- **Pemasukan:** Sebagai pengguna, saya ingin mencatat pemasukan ke dompet tertentu agar saldo akurat.
- **Koreksi:** Sebagai pengguna, saya ingin mengubah dan menghapus transaksi agar kesalahan input bisa diperbaiki.
- **Budget:** Sebagai pengguna, saya ingin menetapkan batas bulanan per kategori dan melihat peringatan agar tidak belanja berlebihan.
- **Berulang:** Sebagai pengguna, saya ingin menjadwalkan gaji dan tagihan agar tidak perlu mencatatnya berulang kali.
- **Laporan:** Sebagai pengguna, saya ingin melihat total dan grafik per bulan dan per kategori agar bisa mengevaluasi pengeluaran.

## 5. Daftar fitur

| Fase | Fitur |
|---|---|
| **MVP** | Autentikasi; dompet; kategori; pencatatan pengeluaran dan pemasukan; transfer antar dompet; budget per kategori; transaksi berulang; dashboard; laporan keuangan |
| **v2** | Pencarian dan filter lanjutan; ekspor CSV |
| **Nanti** | Target tabungan; lampiran struk; notifikasi email; mode gelap |

Filter dasar per bulan, kategori, dan dompet tetap masuk MVP karena dibutuhkan untuk daftar transaksi dan laporan.

## 6. Functional requirements MVP

Semua API, kecuali daftar dan masuk, mewajibkan autentikasi. Pengguna hanya bisa mengakses datanya sendiri; akses ke data milik pengguna lain mengembalikan 404. Semua UI responsif.

### FR-1 Autentikasi
1. Daftar dengan nama, email unik, dan password yang memenuhi aturan minimum (OQ-5).
2. Masuk dan keluar. Sesi berakhir saat pengguna keluar.
3. Password disimpan dalam bentuk hash.
4. Percobaan masuk dibatasi untuk mengurangi brute force.
5. Pesan gagal masuk tidak mengungkap apakah email terdaftar.

### FR-2 Dompet
1. CRUD dompet dengan nama, jenis (`tunai`, `bank`, `e-wallet`), dan saldo awal.
2. Nama dompet unik per pengguna.
3. Saldo = saldo awal + total pemasukan − total pengeluaran + transfer masuk − transfer keluar. Saldo boleh negatif, dan menandakan pengeluaran melebihi uang yang tercatat.
4. Dashboard menampilkan saldo tiap dompet dan total semua dompet.
5. Dompet yang sudah punya transaksi atau transfer tidak bisa dihapus.
6. Jika sebuah pengeluaran membuat saldo negatif, transaksi tetap tersimpan dan peringatan ditampilkan.

### FR-3 Kategori
1. Pengguna dapat membuat, mengubah, dan menghapus kategori bertipe `pemasukan` atau `pengeluaran`.
2. Nama unik per pengguna dan per tipe.
3. Daftar kategori bawaan: lihat OQ-6.
4. Kategori yang sudah dipakai tidak boleh dihapus sebelum transaksi, budget, dan jadwal terkait dipindahkan.

### FR-4 Transaksi
1. Field wajib: tipe, nominal, tanggal, dompet, kategori. Catatan bersifat opsional.
2. Nominal berupa bilangan bulat rupiah lebih besar dari 0. Tipe kategori harus sama dengan tipe transaksi.
3. Pengguna dapat mengubah dan menghapus transaksi; saldo, budget, dan laporan ikut menyesuaikan.
4. Daftar transaksi diurutkan dari terbaru, memakai paginasi, dan dapat difilter per bulan, kategori, dan dompet.
5. Penghapusan meminta konfirmasi terlebih dahulu.

### FR-4A Transfer antar dompet
1. Field wajib: dompet asal, dompet tujuan, nominal, tanggal. Catatan bersifat opsional.
2. Dompet asal dan tujuan harus berbeda dan milik pengguna yang sama. Nominal berupa bilangan bulat rupiah lebih besar dari 0.
3. Transfer mengubah saldo kedua dompet, tetapi tidak dihitung sebagai pemasukan, pengeluaran, budget, atau laporan.
4. Pengguna dapat melihat, mengubah, dan menghapus transfer.
5. Transfer yang membuat saldo asal negatif tetap tersimpan dengan peringatan.

### FR-5 Budget per kategori
1. Satu budget untuk tiap kombinasi kategori pengeluaran dan bulan.
2. Terpakai = total pengeluaran kategori itu pada bulan tersebut, dari semua dompet.
3. Tampilkan batas, terpakai, sisa, dan persentase.
4. Peringatan tampil di dalam aplikasi pada ambang yang ditetapkan (OQ-7) dan saat budget terlampaui.
5. Budget tidak memblokir pencatatan transaksi.
6. Perilaku antarbulan: lihat OQ-8.

### FR-6 Transaksi berulang
1. Jadwal berisi tipe, nominal, dompet, kategori, catatan, frekuensi, tanggal mulai, tanggal akhir opsional, dan status aktif.
2. Frekuensi hanya bulanan. Jika tanggal jadwal tidak ada pada suatu bulan, transaksi memakai hari terakhir bulan itu.
3. Pengguna dapat mengubah, menjeda, dan menghapus jadwal. Transaksi yang sudah terbentuk tidak ikut berubah.
4. Transaksi dibuat otomatis oleh proses terjadwal server dan tampil sebagai transaksi biasa dengan penanda "berulang".
5. Satu jadwal hanya menghasilkan satu transaksi untuk satu tanggal jatuh tempo, walaupun proses berjalan ulang.
6. Jika proses sempat tidak berjalan, transaksi yang terlewat dibuat saat proses berjalan kembali, dengan tanggal jatuh tempo aslinya.

### FR-7 Dashboard
Menampilkan bulan berjalan: total saldo, pemasukan, pengeluaran, selisih, status budget, dan transaksi terbaru.

### FR-8 Laporan keuangan
1. Pengguna memilih bulan.
2. Menampilkan total pemasukan, total pengeluaran, dan selisih.
3. Grafik pengeluaran per kategori dan grafik tren bulanan.
4. Angka laporan harus sama dengan total transaksi pada periode dan filter yang sama.
5. Agregasi dikerjakan di SQL (`SUM`, `GROUP BY`, `JOIN`), bukan di frontend.
6. Periode tanpa data menampilkan empty state, bukan grafik rusak.

## 7. Sketsa data model

| Entitas | Field kunci |
|---|---|
| **users** | id, name, email (unik), password_hash, timestamps |
| **wallets** | id, user_id, name, type, initial_balance, timestamps; unik (user_id, name) |
| **categories** | id, user_id, name, type; unik (user_id, type, name) |
| **transactions** | id, user_id, wallet_id, category_id, type, amount, transaction_date, note, recurring_rule_id (nullable), due_date (nullable); unik (recurring_rule_id, due_date); index (user_id, transaction_date) |
| **transfers** | id, user_id, from_wallet_id, to_wallet_id, amount, transfer_date, note |
| **budgets** | id, user_id, category_id, month, limit_amount; unik (user_id, category_id, month) |
| **recurring_rules** | id, user_id, wallet_id, category_id, type, amount, note, frequency, start_date, end_date (nullable), next_due_date, is_active |

Relasi: satu user memiliki banyak wallets, categories, transactions, transfers, budgets, dan recurring_rules. Semua nominal disimpan sebagai `DECIMAL`, bukan `FLOAT`.

## 8. Edge case dan failure state

| Kasus | Perilaku |
|---|---|
| Nominal 0, negatif, bukan angka, atau melebihi batas kolom | Ditolak dengan pesan per field |
| Kategori bertipe salah atau dompet milik pengguna lain | Ditolak; data tidak tersimpan |
| Tanggal transaksi di masa depan | Tersimpan; tidak dihitung di saldo, dashboard, dan laporan sampai tanggalnya tiba |
| Pengeluaran atau transfer membuat saldo dompet negatif | Tetap tersimpan; peringatan ditampilkan |
| Transfer ke dompet yang sama | Ditolak dengan pesan per field |
| Menghapus dompet yang punya transaksi atau transfer | Ditolak dengan pesan penyebabnya |
| Transaksi diubah ke bulan atau kategori lain | Budget kedua periode atau kategori dihitung ulang |
| Jadwal tanggal 29, 30, atau 31 pada bulan yang lebih pendek | Memakai hari terakhir bulan itu |
| Proses terjadwal berjalan dua kali | Constraint unik mencegah transaksi ganda |
| Dompet atau kategori jadwal berulang dihapus | Penghapusan ditolak selama jadwal aktif masih memakainya |
| Tombol simpan ditekan dua kali | Tombol nonaktif saat request berjalan; transaksi tidak ganda |
| Sesi habis | Diarahkan ke halaman masuk; input yang belum tersimpan tidak dijanjikan pulih |
| Jaringan atau server gagal | Pesan galat dan tombol coba lagi; input formulir tetap ada |
| Database gagal di tengah operasi | Transaksi database dibatalkan; tidak ada data setengah tersimpan |
| Pengguna baru tanpa data | Empty state dengan ajakan membuat dompet pertama |

## 9. Success metrics

Project ini belum memiliki pengguna nyata, jadi keberhasilannya diukur dengan pengujian, bukan metrik adopsi. Target kinerja berikut adalah usulan.

**Kelengkapan**
- 100% FR MVP lolos uji manual.
- Aplikasi live; video demo, source code, screenshot, dan README lengkap.

**Akurasi**
- 100% skenario uji: saldo, budget, dan laporan sama dengan perhitungan manual.
- 0 transaksi ganda saat proses berulang dijalankan dua kali.

**Keamanan**
- 0 kasus pengguna dapat mengakses data pengguna lain pada uji otorisasi.

**Pengalaman dan kinerja (usulan)**
- Transaksi baru dapat dicatat dalam waktu kurang dari 30 detik.
- Tidak ada scroll horizontal halaman pada lebar 375 px dan 1440 px.
- API dashboard dan laporan merespons dalam kurang dari 1 detik dengan 10.000 transaksi uji.

## 10. Open questions

**Pemblokir (harus dijawab sebelum implementasi)**
- **OQ-1, Izin stack:** Terjawab (10 Nov 2026): Auspify menyetujui Laravel (PHP) REST API, MySQL, dan React.
- **OQ-2, Hapus dompet:** Terjawab: ditolak jika dompet sudah punya transaksi atau transfer.
- **OQ-3, Transfer antar dompet:** Terjawab: masuk MVP.
- **OQ-4, Saldo negatif:** Terjawab: diizinkan dengan peringatan, tanpa fitur pencatatan utang.
- **OQ-9, Frekuensi berulang:** Terjawab: bulanan. Aturan hari terakhir untuk tanggal 29-31 mengikuti usulan yang perlu dikonfirmasi.
- **OQ-11, Deploy:** Hosting wajib gratis total dan tanpa risiko tagihan, serta mendukung PHP, MySQL, dan proses terjadwal. Pilihan hosting diriset saat tahap deploy. Claude tidak boleh memakai GitHub, sehingga jalur deploy lewat GitHub dijalankan sendiri oleh pemilik project atau diganti.
- **OQ-12, Tenggat:** Terjawab: target selesai dalam satu minggu.

**Bisa diputuskan selama implementasi**
- **OQ-5, Password:** Berapa panjang minimum? Apakah lupa password masuk MVP? Fitur ini butuh layanan pengiriman email.
- **OQ-6, Kategori bawaan:** Apakah ada kategori bawaan? Jika ada, apa saja daftarnya?
- **OQ-7, Ambang peringatan:** Berapa persen ambang peringatan budget (misalnya 80%)?
- **OQ-8, Budget antarbulan:** Apakah budget otomatis disalin ke bulan berikutnya? Apakah sisa budget terbawa?
- **OQ-10, Tanggal masa depan:** Terjawab: boleh, tetapi tidak dihitung di saldo, dashboard, dan laporan sampai tanggalnya tiba.
- **OQ-13, Hapus akun:** Terjawab: masuk v2.
- **OQ-14, Docker:** Apakah Docker Compose tetap dipakai? Sebelumnya bersifat opsional dan tidak termasuk definisi selesai.

## Verifikasi PRD terhadap syarat Auspify

- Fitur wajib tercakup: expense tracking (FR-4), income management (FR-4), financial reports (FR-8), user authentication (FR-1).
- Alur Task 3 tercakup: dashboard (FR-7), API dan database (FR-2 sampai FR-6, bagian 7), laporan (FR-8), autentikasi (FR-1).
- Definisi selesai: seluruh FR MVP lolos uji, aplikasi live, source code, screenshot, README, dan video demo siap. Pengumpulan dan semua aktivitas GitHub dilakukan sendiri oleh pengguna.
