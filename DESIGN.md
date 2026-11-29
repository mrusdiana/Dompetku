# Kontrak Desain: Expense Tracker

Status: **DISETUJUI (9 Nov 2026).** Semua kode UI wajib mengikuti kontrak ini.
Acuan fitur: `PRD.md`. Jika kontrak ini dan PRD berbeda, PRD yang berlaku dan kontrak ini harus diperbarui.

Aturan perubahan: setiap perubahan tampilan atau alur dicatat di kontrak ini **sebelum** kodenya diubah.

---

## 1. Prinsip

1. **Angka dulu.** Saldo, pemasukan, dan pengeluaran adalah informasi terpenting di setiap layar.
2. **Cepat mencatat.** Tombol "Tambah transaksi" bisa dicapai dalam satu klik dari setiap layar utama.
3. **Tidak menebak.** Setiap aksi yang mengubah data memberi umpan balik: berhasil, gagal, atau peringatan.
4. **Warna bukan satu-satunya penanda.** Nominal selalu memakai tanda `+`/`−` dan label teks.
5. **Gaya:** Minimalism & Swiss (bersih, berbasis grid, kontras tinggi), hasil seleksi dari skill `ui-ux-pro-max`.

---

## 2. Design token

Semua warna, ukuran, dan jarak di komponen **wajib** memakai token, bukan nilai mentah.

### 2.1 Warna

| Token | Terang | Gelap | Dipakai untuk |
|---|---|---|---|
| `--primary` | `#1E40AF` | `#3B82F6` | Tombol utama, link, menu aktif |
| `--on-primary` | `#FFFFFF` | `#0B1220` | Teks di atas primary |
| `--income` | `#047857` | `#34D399` | Nominal pemasukan, budget aman |
| `--expense` | `#B91C1C` | `#F87171` | Nominal pengeluaran, galat, budget terlampaui |
| `--warn` | `#B45309` | `#FBBF24` | Peringatan budget, saldo negatif |
| `--bg` | `#F1F5F9` | `#0F172A` | Latar halaman (tidak putih polos) |
| `--card` | `#FFFFFF` | `#192134` | Kartu, modal, sidebar |
| `--text` | `#0F172A` | `#F1F5F9` | Teks utama |
| `--muted` | `#475569` | `#94A3B8` | Teks sekunder, label |
| `--border` | `#E2E8F0` | `rgba(255,255,255,.10)` | Garis pemisah |
| `--soft` | `#E8EEF7` | `#22304A` | Hover, latar badge, track progress |
| `--ring` | `#1E40AF` | `#93C5FD` | Outline fokus keyboard |

- Mode gelap mengikuti pengaturan sistem (`prefers-color-scheme`), tanpa tombol ganti tema di MVP.
- Semua pasangan teks dan latar wajib kontras ≥ 4.5:1.

### 2.2 Tipografi

Font: **IBM Plex Sans** (400, 500, 600), dengan cadangan `system-ui`.

| Token | Ukuran / bobot | Dipakai untuk |
|---|---|---|
| `h1` | 24px / 600 | Judul halaman, satu per halaman |
| `h2` | 18px / 600 | Judul kartu atau bagian |
| `body` | 16px / 400, line-height 1.5 | Teks umum dan input |
| `small` | 14px / 400 | Keterangan, metadata, label field |
| `caption` | 12px / 500 | Label navigasi bawah, badge |
| `stat` | 24px / 600 | Angka besar di kartu ringkasan |

- Semua nominal memakai `tabular-nums` dan tidak boleh terpotong ke baris baru.
- Teks tidak pernah lebih kecil dari 12px.

### 2.3 Jarak, bentuk, dan gerak

| Token | Nilai |
|---|---|
| Skala jarak | 4, 8, 12, 16, 24, 32px |
| Padding kartu | 20px (desktop), 16px (mobile) |
| Radius | 8px untuk tombol dan input; 12px untuk kartu dan modal |
| Bayangan | Sangat tipis di mode terang; tanpa bayangan di mode gelap |
| Transisi | 150–250ms untuk warna dan opacity; mati saat `prefers-reduced-motion` |
| Tinggi elemen interaktif | Minimal 44px |

### 2.4 Breakpoint

| Nama | Lebar | Layout |
|---|---|---|
| Mobile | < 900px | Header atas, navigasi bawah, konten satu kolom |
| Desktop | ≥ 900px | Sidebar 240px di kiri, konten maksimal 1120px |

Wajib diuji pada lebar 375, 768, 1024, dan 1440px, tanpa scroll horizontal halaman.

---

## 3. Komponen

Setiap komponen wajib menangani semua state yang tercantum.

| Komponen | Varian | State wajib | Aturan |
|---|---|---|---|
| **Button** | `primary`, `secondary`, `danger`, `icon` | default, hover, focus, disabled, loading | Saat loading, teks berubah ("Menyimpan…") dan tombol nonaktif. Tombol ikon wajib punya `aria-label`. |
| **Field** | text, email, password, number, date, month, select | default, focus, error, disabled | Label selalu terlihat di atas input. Galat ditulis tepat di bawah field. Hint di bawah field jika ada. |
| **NumberInput (Rp)** | — | sama dengan Field | Hanya bilangan bulat > 0; keyboard angka di mobile. |
| **Segmented** | Pengeluaran / Pemasukan | terpilih, tidak terpilih, focus | Dipakai untuk memilih tipe transaksi; mengganti tipe mengosongkan kategori. |
| **Card** | biasa, stat | — | Latar `--card`, border `--border`, radius 12px. |
| **StatCard** | — | loading (skeleton), terisi | Label `small` dan nilai `stat`. |
| **ListItem transaksi** | pemasukan, pengeluaran, berulang | default, hover | Kiri: kategori, lalu tanggal · dompet · catatan. Kanan: nominal bertanda, lalu aksi; turun ke baris kedua (rata kanan) jika tidak muat. Ikon "berulang" untuk transaksi otomatis. |
| **Badge** | jenis dompet | — | Teks `caption`, latar `--soft`. |
| **BudgetProgress** | aman, peringatan, terlampaui | — | Bar 8px. Aman < ambang = `--income`; ≥ ambang = `--warn`; > 100% = `--expense`. Selalu disertai teks "Terpakai Rp X dari Rp Y (Z%)". |
| **Modal form** | tambah, ubah | terbuka, menyimpan, galat | Judul, field, lalu tombol Batal dan Simpan di kanan bawah. Fokus masuk ke field pertama dan kembali ke pemicu saat ditutup. Esc menutup modal. Input tidak hilang jika simpan gagal. |
| **ConfirmDialog** | hapus | — | Menyebut apa yang dihapus dan bahwa tindakan tidak bisa dibatalkan. Tombol "Hapus" berwarna danger. |
| **Alert** | error, warning, info | — | Error memakai `role="alert"`, sedangkan warning dan info memakai `role="status"`. |
| **Toast** | sukses | muncul 3 detik | Untuk "Transaksi tersimpan" dan sejenisnya. Tidak menutupi tombol utama. |
| **EmptyState** | — | — | Ikon, satu kalimat, dan satu tombol aksi jika relevan. |
| **Pagination** | — | awal, tengah, akhir | Tombol Sebelumnya dan Berikutnya, dengan teks "Halaman X dari Y". |
| **MonthPicker** | — | — | Default bulan berjalan. Label "Bulan". |

**Ikon:** lucide-react (SVG), dekoratif dengan `aria-hidden`, tanpa emoji.

---

## 4. Navigasi dan layout

### 4.1 Menu

| Urutan | Menu | Route | Desktop (sidebar) | Mobile (navigasi bawah) |
|---|---|---|---|---|
| 1 | Dashboard | `/` | ✓ | ✓ |
| 2 | Transaksi | `/transaksi` | ✓ | ✓ |
| 3 | Laporan | `/laporan` | ✓ | ✓ |
| 4 | Budget | `/budget` | ✓ | ✓ |
| 5 | Transfer | `/transfer` | ✓ | di menu "Lainnya" |
| 6 | Dompet | `/dompet` | ✓ | di menu "Lainnya" |
| 7 | Kategori | `/kategori` | ✓ | di menu "Lainnya" |
| 8 | Berulang | `/berulang` | ✓ | di menu "Lainnya" |
| — | Keluar | — | bawah sidebar | ikon di header |

Navigasi bawah mobile maksimal 5 item: empat menu pertama ditambah "Lainnya".

### 4.2 Kerangka halaman

```
Desktop                                   Mobile
┌──────────┬──────────────────────────┐   ┌────────────────────────┐
│ Logo     │ Judul h1        [+ Aksi] │   │ Logo            [Keluar]│
│ Menu     │ Filter / ringkasan       │   ├────────────────────────┤
│ ...      │ Konten (kartu)           │   │ Judul h1       [+ Aksi]│
│          │                          │   │ Konten satu kolom      │
│ Keluar   │                          │   ├────────────────────────┤
└──────────┴──────────────────────────┘   │ 4 menu + Lainnya       │
                                          └────────────────────────┘
```

---

## 5. Spesifikasi layar

Setiap layar data wajib punya 4 state: **memuat** (skeleton), **kosong** (EmptyState), **galat** (Alert + "Coba lagi"), dan **terisi**.

### 5.1 Masuk `/masuk` dan Daftar `/daftar`
- **Layout:** satu kartu di tengah layar, lebar maksimal 420px.
- **Masuk:** email, password, tombol "Masuk", lalu link "Belum punya akun? Daftar".
- **Daftar:** nama, email, password (hint "Minimal 8 karakter"), tombol "Daftar", lalu link ke Masuk.
- **Galat masuk:** "Email atau password salah." (tidak membedakan email tidak terdaftar).
- **Terlalu banyak percobaan:** "Terlalu banyak percobaan. Coba lagi nanti."
- **Setelah berhasil:** diarahkan ke Dashboard.

### 5.2 Dashboard `/`
- **Header:** "Halo, {nama}" dan "Ringkasan {bulan tahun}".
- **Baris 1:** 4 StatCard: Total saldo, Pemasukan bulan ini, Pengeluaran bulan ini, Selisih.
- **Baris 2:** dua kartu berdampingan (bertumpuk di mobile):
  - Dompet: nama, badge jenis, dan saldo. Saldo negatif berwarna `--warn` dengan tanda `−`.
  - Budget bulan ini: BudgetProgress per kategori.
- **Baris 3:** 5 transaksi terbaru, dengan link "Lihat semua".
- **Aksi:** tombol "Tambah transaksi" di header.
- **Kosong (belum ada dompet):** "Mulai dengan membuat dompet pertamamu." dan tombol "Buat dompet".

### 5.3 Transaksi `/transaksi`
- **Filter:** bulan (default bulan berjalan), dompet, dan kategori, dalam satu baris yang turun ke bawah di mobile.
- **Daftar:** ListItem transaksi, 10 per halaman, terbaru di atas, dengan aksi ubah dan hapus.
- **Form tambah/ubah:** tipe (Segmented), nominal, kategori (hanya sesuai tipe), dompet, tanggal (default hari ini), catatan (opsional).
- **Setelah simpan:** toast sukses. Jika saldo dompet jadi negatif, tampilkan Alert warning "Saldo {dompet} sekarang negatif."
- **Kosong:** "Tidak ada transaksi untuk filter ini."
- **Belum ada kategori untuk tipe terpilih:** hint di field kategori beserta link ke Kategori.

### 5.4 Transfer `/transfer`
- **Keterangan:** "Memindahkan uang tidak dihitung sebagai pemasukan atau pengeluaran."
- **Daftar:** "{asal} → {tujuan}", tanggal, catatan, nominal tanpa tanda, serta aksi ubah dan hapus.
- **Form:** dari dompet, ke dompet, nominal, tanggal, catatan.
- **Kurang dari 2 dompet:** tombol nonaktif dan info "Butuh minimal 2 dompet untuk transfer."
- **Dompet asal sama dengan tujuan:** galat di field tujuan.

### 5.5 Dompet `/dompet`
- **Tampilan:** grid kartu berisi nama, badge jenis, saldo saat ini, dan saldo awal (teks kecil).
- **Form:** nama, jenis (tunai / bank / e-wallet), saldo awal.
- **Hapus ditolak:** Alert error "Dompet tidak bisa dihapus karena sudah punya transaksi, transfer, atau jadwal berulang."

### 5.6 Kategori `/kategori`
- **Tampilan:** dua kartu, Pengeluaran dan Pemasukan, masing-masing berisi daftar nama dengan aksi ubah dan hapus.
- **Form:** nama, tipe.
- **Hapus ditolak:** "Kategori masih dipakai transaksi, budget, atau jadwal berulang. Pindahkan dulu sebelum menghapus."

### 5.7 Budget `/budget`
- **Header:** MonthPicker dan tombol "Atur budget".
- **Daftar:** per kategori, BudgetProgress dengan batas, terpakai, sisa, dan persen.
- **Status:** "Aman", "Hampir habis" (≥ ambang), atau "Terlampaui" (> 100%), selalu dengan teks, bukan warna saja.
- **Form:** kategori pengeluaran dan batas (Rp). Menyimpan kategori yang sudah punya budget di bulan itu akan memperbarui batasnya.

### 5.8 Berulang `/berulang`
- **Daftar:** kategori, nominal bertanda, dompet, "Setiap tanggal {d}", jatuh tempo berikutnya, dan status Aktif/Dijeda.
- **Aksi:** ubah, jeda/lanjutkan, hapus.
- **Form:** field yang sama dengan transaksi, tetapi tanggal menjadi "Tanggal mulai", ditambah "Tanggal akhir (opsional)".
- **Keterangan form:** "Jika tanggal tidak ada di bulan tertentu (29–31), transaksi dicatat di hari terakhir bulan itu."
- **Hapus jadwal:** konfirmasi menyebut bahwa transaksi yang sudah tercatat tidak ikut terhapus.

### 5.9 Laporan `/laporan`
- **Header:** MonthPicker.
- **Baris 1:** 3 StatCard: Pemasukan, Pengeluaran, Selisih.
- **Grafik 1:** pengeluaran per kategori dalam bentuk bar horizontal, diurutkan terbesar, dengan nominal di tooltip.
- **Grafik 2:** tren 6 bulan dalam bentuk bar berkelompok pemasukan vs pengeluaran, dengan legenda.
- **Tabel ringkas di bawah grafik 1:** kategori, nominal, dan persen (alternatif teks untuk grafik).
- **Kosong:** "Belum ada data untuk {bulan}." tanpa grafik kosong.
- **Gerak:** grafik tampil tanpa animasi (sesuai gerak minimal di §2.3).

---

## 6. Format dan teks

| Hal | Aturan | Contoh |
|---|---|---|
| Uang | `Intl.NumberFormat('id-ID')`, tanpa desimal | `Rp 1.250.000` |
| Pemasukan | Tanda `+`, warna `--income` | `+ Rp 500.000` |
| Pengeluaran | Tanda `−`, warna `--expense` | `− Rp 75.000` |
| Tanggal | Hari, bulan singkat, tahun | `9 Nov 2026` |
| Bulan | Bulan panjang dan tahun | `November 2026` |
| Bahasa | Bahasa Indonesia, kalimat pendek, menyapa dengan "kamu" | "Mulai dengan membuat dompet pertamamu." |
| Tombol | Kata kerja | Simpan, Tambah, Hapus, Batal |

---

## 7. Aksesibilitas (wajib lolos sebelum dianggap selesai)

- [ ] Kontras teks ≥ 4.5:1 di mode terang dan gelap.
- [ ] Semua fungsi bisa dipakai dengan keyboard, dengan fokus selalu terlihat.
- [ ] Tombol ikon punya `aria-label`; ikon dekoratif memakai `aria-hidden`.
- [ ] Setiap input punya label dan galatnya terhubung lewat `aria-describedby`.
- [ ] Grafik punya alternatif teks (tabel ringkas).
- [ ] Target sentuh ≥ 44×44px.
- [ ] Tanpa scroll horizontal di 375px.
- [ ] `prefers-reduced-motion` dihormati.

---

## 8. Kontrak data (frontend ↔ backend)

Berlaku untuk backend apa pun (Laravel atau Express). Semua endpoint di bawah `/api`, memakai JSON.
Selain daftar dan masuk, semua endpoint butuh autentikasi.

### 8.1 Endpoint

| Layar | Method dan path | Respons utama |
|---|---|---|
| Auth | `POST /register` (201), `POST /login` | `{ user: { id, name, email }, token }` |
| | `POST /logout` (204), `GET /me` | `{ id, name, email }` |
| Dashboard | `GET /dashboard` | `{ month, total_balance, income, expense, net, wallets[], budgets[], recent[] }` |
| Transaksi | `GET /transactions?month&wallet_id&category_id&page` | `{ data[], page, last_page, total }` |
| | `POST /transactions`, `PUT /transactions/{id}`, `DELETE /transactions/{id}` | `{ data, warning }` |
| Transfer | `GET /transfers`, `POST`, `PUT /{id}`, `DELETE /{id}` | `{ data, warning }` |
| Dompet | `GET /wallets`, `POST`, `PUT /{id}`, `DELETE /{id}` | wallet + `balance` |
| Kategori | `GET /categories`, `POST`, `PUT /{id}`, `DELETE /{id}` | category |
| Budget | `GET /budgets?month`, `PUT /budgets` (simpan atau perbarui), `DELETE /budgets/{id}` | budget + `spent`, `remaining`, `ratio` |
| Berulang | `GET /recurring-rules`, `POST`, `PUT /{id}`, `PATCH /{id}/toggle`, `DELETE /{id}` | rule + `next_due_date`, `is_active`, `is_finished` |
| Laporan | `GET /reports?month` | `{ income, expense, net, by_category[], trend[6] }` |

### 8.2 Format data

- Nominal: bilangan bulat rupiah. Tanggal: `YYYY-MM-DD`. Bulan: `YYYY-MM`.
- `warning`: berisi teks jika saldo dompet menjadi negatif, selain itu `null`.
- Autentikasi: header `Authorization: Bearer <token>` di setiap request selain daftar dan masuk.

### 8.3 Galat

| Kode | Arti | Perilaku UI |
|---|---|---|
| 401 | Belum masuk atau sesi habis | Arahkan ke `/masuk` |
| 404 | Data tidak ada atau milik pengguna lain | Alert "Data tidak ditemukan." |
| 409 | Konflik, misalnya hapus dompet yang masih dipakai | Alert berisi `message` |
| 422 | Validasi gagal: `{ message, errors: { field: "pesan" } }` | Galat di bawah tiap field |
| 429 | Terlalu banyak percobaan masuk | Alert berisi `message` |
| 5xx / jaringan | Server atau jaringan gagal | Alert "Gagal terhubung. Coba lagi." dan input tetap ada |

---

## 9. Keputusan desain (sebelumnya pertanyaan terbuka)

- **D-1, Nama aplikasi:** sementara "Dompetku"; boleh diganti sebelum submit.
- **D-2, Logo:** ikon dompet ditambah teks nama.
- **D-3, Ambang peringatan budget:** 80%.
- **D-4, Mockup visual:** tidak dibuat; kontrak tertulis ini menjadi acuan.
- **D-5, Tema:** mengikuti pengaturan sistem, tanpa tombol manual.
