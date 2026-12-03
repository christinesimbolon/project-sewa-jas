# SewaJas — Website Penyewaan Jas

Aplikasi web penyewaan jas untuk **PW Sewa Jas Tanjungpinang**. Pelanggan dapat melihat katalog, memilih ukuran dan tanggal sewa, melakukan checkout, membayar (QRIS atau cash), lalu memantau pesanannya. Admin mengelola produk, memverifikasi pembayaran, memproses pesanan sampai jas dikembalikan, dan melihat laporan pendapatan.

Dibuat sebagai proyek mata kuliah **Pemrograman Web** menggunakan Laravel 12.

## Fitur

### Pengunjung (tanpa login)
- **Beranda** dengan kategori, produk best seller, dan testimoni terbaru.
- **Katalog** dengan pencarian dan filter kategori.
- **Detail jas** berisi deskripsi, ukuran tersedia, harga, stok, dan ulasan.
- **Testimoni publik**: pengunjung bisa menulis testimoni langsung dari beranda. Dibatasi 5 kiriman per menit dan dilindungi *honeypot* anti-spam.
- Tombol **WhatsApp** dan peta **Google Maps** lokasi toko.

### Customer
- Registrasi dan login. Nomor HP wajib diawali `08` (10–15 digit), kata sandi minimal 8 karakter.
- **Lupa kata sandi**: minta link reset melalui email, lalu buat kata sandi baru dari halaman reset.
- **Keranjang**: tambah item, ubah jumlah, hapus item, dan kosongkan keranjang.
- **Checkout** dengan satu pesanan dibuat per item keranjang.
- **Pesanan saya**: daftar pesanan, detail, dan pembatalan selama belum dikirim.
- **Pembayaran** dengan dua metode: QRIS dan Cash di Toko. Untuk QRIS, customer mengunggah bukti bayar.
- **Testimoni** untuk jas yang pernah disewa, hanya setelah pesanan berstatus *selesai*.

### Admin (`/admin`)
- **Dashboard**: total pesanan, pesanan bulan ini, jumlah customer, pembayaran menunggu verifikasi, total pendapatan, grafik pendapatan 6 bulan, pesanan terbaru, dan peringatan stok rendah (stok ≤ 2).
- **Kelola jas**: tambah, ubah, hapus, aktif/nonaktif, dan unggah gambar.
- **Kelola kategori**.
- **Verifikasi pembayaran**: setujui atau tolak (dengan catatan), dengan filter metode.
- **Data pengguna**: lihat detail customer dan reset kata sandi customer jika lupa.
- **Ekspor Excel**: unduh data pesanan, pengguna, pembayaran, dan laporan transaksi sebagai file Excel (`.xlsx`) yang sudah diformat rapi.
- **Kelola pesanan**: cari berdasarkan kode atau nama, filter status, lalu tandai *dikirim*, *selesai*, atau *batal*.
- **Pengguna**: daftar customer beserta riwayat pesanannya.
- **Testimoni manual**: tambah atau hapus testimoni yang tampil di beranda.
- **Laporan** pesanan dan pendapatan per rentang tanggal.

---

## Teknologi

| Komponen | Keterangan |
|---|---|
| Backend | PHP ^8.2, Laravel ^12 |
| Database | MySQL (XAMPP), SQLite juga didukung |
| Frontend | Blade Template, CSS kustom (`public/css/style.css`), JavaScript, Google Fonts (Playfair Display & Poppins) |
| Autentikasi | Session-based dengan middleware `admin` dan `customer` |
| Testing | PHPUnit 11 |
| Lainnya | Eloquent ORM, Form Request validation, Enum PHP |

> Vite dan Tailwind ikut terpasang dari template bawaan Laravel, tetapi tampilan aplikasi ini memakai `public/css/style.css`, jadi `npm run build` tidak wajib dijalankan.

---

## Alur Pemesanan

```
Customer                                   Admin
────────                                   ─────
Pilih jas + ukuran + tanggal sewa
        │
Masukkan ke keranjang → Checkout
        │   (stok langsung berkurang)
        ▼
 Pesanan: PENDING
        │
Pilih metode bayar + unggah bukti
        │
        ▼
 Pembayaran: PENDING ───────────────────►  Verifikasi pembayaran
                                              │
                          ┌───────────────────┴──────────────────┐
                       Disetujui                              Ditolak
                          │                                      │
                   Pesanan: DISETUJUI                  Pesanan kembali PENDING,
                          │                            customer unggah bukti baru
                   Admin: "Kirim"
                          │
                   Pesanan: DIKIRIM (sedang disewa)
                          │
                   Admin: "Selesai" (jas dikembalikan)
                          │
                   Pesanan: SELESAI  → stok kembali
                          │
              Customer boleh memberi testimoni
```

Pesanan dapat dibatalkan oleh customer atau admin selama statusnya **Pending** atau **Disetujui**. Stok dikembalikan otomatis.

### Status

| Status Pesanan | Arti |
|---|---|
| `pending` | Menunggu pembayaran |
| `disetujui` | Pembayaran disetujui |
| `dikirim` | Sedang disewa |
| `selesai` | Selesai, jas sudah kembali |
| `dibatalkan` | Dibatalkan |

| Status Pembayaran | Arti |
|---|---|
| `pending` | Menunggu verifikasi admin |
| `diverifikasi` | Lunas |
| `ditolak` | Ditolak, customer perlu mengunggah ulang |

---

## Aturan Bisnis

- **Harga** = `(harga sewa + tambahan ukuran) × jumlah × lama sewa (hari)`.
- **Tambahan ukuran**: ukuran **XL dan XXL** dikenakan **Rp 10.000 per item per hari**.
- **Lama sewa** dihitung dari selisih tanggal mulai dan selesai, minimal 1 hari.
- **Tanggal mulai** tidak boleh sebelum hari ini, dan tanggal selesai tidak boleh sebelum tanggal mulai.
- **Stok** berkurang saat checkout (dengan *row lock* di dalam transaksi database agar aman dari pemesanan bersamaan), lalu bertambah lagi saat pesanan dibatalkan atau selesai.
- **Kode pesanan** dibuat otomatis dengan format `PJ-YYYYMMDD-XXXXX`, misalnya `PJ-20261116-A7K2Q`.
- **Pembayaran Cash** tidak memerlukan bukti, tetapi tetap diverifikasi admin.
- **Unggah gambar** (bukti bayar dan foto jas) berformat JPG, JPEG, PNG, atau WEBP dengan ukuran maksimal 2 MB.
- Satu customer hanya dapat memberi **satu testimoni per jas**.
- Customer hanya dapat melihat dan mengubah pesanannya sendiri (akses ke pesanan orang lain ditolak dengan 403).

---

## Struktur Proyek

```
project_sewajas_pemweb/
├── app/
│   ├── Enums/                    # Role, StatusPesanan, StatusPembayaran, MetodePembayaran
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/            # Dashboard, Jas, Kategori, Pesanan, Verifikasi,
│   │   │   │                     # Pengguna, Testimoni, Laporan
│   │   │   ├── AuthController.php
│   │   │   ├── KatalogController.php
│   │   │   ├── KeranjangController.php
│   │   │   ├── PesananController.php
│   │   │   ├── PembayaranController.php
│   │   │   ├── TestimoniController.php
│   │   │   └── TestimoniPublikController.php
│   │   ├── Middleware/           # EnsureAdmin, EnsureCustomer
│   │   └── Requests/             # Validasi form (Auth, Admin, Checkout, dll.)
│   └── Models/                   # User, Kategori, Jas, Keranjang, Pesanan,
│                                 # Pembayaran, Testimoni, TestimoniManual
├── config/
│   └── sewajas.php               # Kontak WhatsApp dan Google Maps toko
├── database/
│   ├── migrations/
│   └── seeders/DatabaseSeeder.php   # Data contoh
├── public/
│   ├── css/style.css
│   └── img/                      # Logo, foto jas, QRIS, foto momen
├── resources/views/
│   ├── layouts/                  # app, admin, pesan
│   ├── admin/                    # Halaman admin
│   ├── partials/                 # Kartu jas, ikon WhatsApp
│   └── *.blade.php               # Beranda, katalog, detail, keranjang, dll.
├── routes/web.php
├── tests/Feature/AlurPenyewaanTest.php
└── jalankan-website.bat          # Shortcut menyalakan XAMPP di Windows
```

---

## Struktur Database

```
users ──┬──< keranjang >── jas >── kategori
        ├──< pesanan >──── jas
        │       └── 1:1 ── pembayaran
        └──< testimoni >── jas

testimoni_manual   (berdiri sendiri, diisi pengunjung atau admin)
```

| Tabel | Kolom utama |
|---|---|
| `users` | name, email, password, `role` (admin/customer), nomor_hp |
| `kategori` | nama, slug |
| `jas` | kategori_id, nama, deskripsi, ukuran (mis. `S,M,L,XL`), harga_sewa, stok, gambar, is_aktif |
| `keranjang` | user_id, jas_id, ukuran, jumlah, tanggal_mulai, tanggal_selesai (unik per user + jas + ukuran) |
| `pesanan` | kode_pesanan, user_id, jas_id, admin_id, tanggal_pesan/mulai/selesai/dikembalikan, ukuran, jumlah, total_harga, status, catatan |
| `pembayaran` | pesanan_id (unik), metode, bukti_pembayaran, status, tanggal_bayar, tanggal_verifikasi, diverifikasi_oleh, catatan_admin |
| `testimoni` | user_id, jas_id, rating (1–5), komentar (unik per user + jas) |
| `testimoni_manual` | nama, rating, komentar, jas, tanggal |

---

## Daftar Route

### Publik
| Method | URL | Keterangan |
|---|---|---|
| GET | `/` | Beranda |
| GET | `/katalog` | Katalog jas |
| GET | `/jas/{jas}` | Detail jas |
| POST | `/testimoni-publik` | Kirim testimoni tanpa login |
| GET/POST | `/masuk`, `/daftar` | Login dan registrasi (khusus tamu) |
| POST | `/keluar` | Logout |

### Customer (login + role customer)
| Method | URL | Keterangan |
|---|---|---|
| GET/POST/PATCH/DELETE | `/keranjang` | Kelola keranjang |
| POST | `/checkout` | Buat pesanan dari keranjang |
| GET | `/pesanan-saya`, `/pesanan-saya/{pesanan}` | Daftar dan detail pesanan |
| POST | `/pesanan-saya/{pesanan}/batal` | Batalkan pesanan |
| GET/POST | `/pembayaran/{pesanan}` | Halaman dan kirim pembayaran |
| POST | `/testimoni` | Beri ulasan |

### Admin (login + role admin, prefix `/admin`)
| Method | URL | Keterangan |
|---|---|---|
| GET | `/admin` | Dashboard |
| Resource | `/admin/jas`, `/admin/kategori` | CRUD produk dan kategori |
| GET/POST | `/admin/verifikasi`, `.../{pembayaran}/setujui`, `.../tolak` | Verifikasi pembayaran |
| GET/POST | `/admin/pesanan`, `.../kirim`, `.../selesai`, `.../batal` | Kelola pesanan |
| GET | `/admin/pengguna` | Daftar customer |
| GET/POST/DELETE | `/admin/testimoni` | Testimoni manual |
| GET | `/admin/laporan` | Laporan |

---

## Instalasi

### Prasyarat
- PHP 8.2 atau lebih baru (ekstensi umum Laravel: `mbstring`, `openssl`, `pdo_mysql`, `fileinfo`, dll., plus `gd`, `zip`, `xml`, dan `xmlwriter` untuk ekspor Excel)
- Composer
- MySQL (misalnya lewat XAMPP). Alternatifnya SQLite, tanpa server database.

### Langkah

1. **Masuk ke folder project**
   ```bash
   cd project_sewajas_pemweb
   ```

2. **Pasang dependensi** (lewati jika folder `vendor/` sudah ada)
   ```bash
   composer install
   ```

3. **Siapkan file environment**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Atur database di `.env`**

   *Opsi A, MySQL (XAMPP):*
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=project_sewajas_pemweb
   DB_USERNAME=root
   DB_PASSWORD=
   ```
   Buat database kosong bernama `project_sewajas_pemweb` lewat phpMyAdmin terlebih dahulu.

   *Opsi B, SQLite:*
   ```env
   DB_CONNECTION=sqlite
   ```
   ```bash
   touch database/database.sqlite
   ```

5. **Migrasi dan isi data contoh**
   ```bash
   php artisan migrate --seed
   ```

6. **Hubungkan folder storage** (wajib agar bukti pembayaran dan gambar jas unggahan admin tampil)
   ```bash
   php artisan storage:link
   ```

7. **Jalankan server**
   ```bash
   php artisan serve
   ```
   Buka <http://127.0.0.1:8000>.

### Cara cepat di Windows + XAMPP
Klik dua kali `jalankan-website.bat`. Script ini menyalakan MySQL dan Apache XAMPP jika belum aktif, lalu membuka `http://localhost`. Script mengasumsikan XAMPP ada di `C:\xampp` dan project berada di `htdocs`.

### Deploy ke shared hosting (contoh: Rumahweb)
Paket yang disarankan adalah **Medium** atau lebih tinggi karena menyediakan akses SSH, space unlimited, PHP 8.0–8.2, dan RAM 2 GB. Paket Entry/Small tidak punya SSH sehingga deploy Laravel harus dilakukan manual lewat File Manager.

1. Pastikan PHP **8.2** aktif dan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`, `zip`, `xml`, `xmlwriter`, `dom`, dan `curl` tersedia.
2. Arahkan **document root** domain ke folder `public/` (di cPanel: *Change Document Root*). Upload source code di luar `public_html`, misalnya `~/project-sewa-jas`.
3. Buat database MySQL dan user baru, lalu isi `.env` di server:
   ```env
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://domainkamu.com
   APP_TIMEZONE=Asia/Jakarta
   DB_CONNECTION=mysql
   DB_HOST=localhost
   DB_PORT=3306
   DB_DATABASE=project_sewajas_pemweb
   DB_USERNAME=user_db
   DB_PASSWORD=rahasia
   ```
4. Lewat SSH, jalankan:
   ```bash
   composer install --optimize-autoloader --no-dev
   php artisan key:generate
   php artisan migrate --seed --force
   php artisan storage:link
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   ```
5. Pastikan `storage/` dan `bootstrap/cache/` writable oleh web server.
6. Tambahkan cron cPanel untuk ekspor harian:
   ```cron
   * * * * * cd /home/USER/project-sewa-jas && php artisan schedule:run >> /dev/null 2>&1
   ```
7. Sebelum live: ganti password akun demo, ganti QRIS placeholder di `public/img/qris-sewajas.jpg`, aktifkan SSL, dan konfigurasi SMTP untuk fitur lupa kata sandi.

File `.env` tidak pernah di-commit ke Git — itu sudah diabaikan oleh `.gitignore`.

### Ekspor harian otomatis
Ekspor Excel (`.xlsx`) dibuat otomatis setiap hari pukul **23.59 WIB** ke `storage/app/exports/YYYY-MM-DD/` (pesanan, pengguna, pembayaran, dan laporan harian). Setiap file sudah memakai header berwarna, border, lebar kolom otomatis, format rupiah, format tanggal, serta baris header yang terkunci. File juga bisa diunduh dari menu admin **Ekspor Harian**.

Agar jadwal berjalan, penjadwal Laravel harus terus aktif:

```bash
php artisan schedule:work
```

Di Windows, klik dua kali `jalankan-penjadwal.bat` lalu biarkan jendelanya terbuka. Di server produksi, tambahkan cron:

```bash
* * * * * cd /path/ke/project && php artisan schedule:run >> /dev/null 2>&1
```

Untuk membuat file di luar jadwal secara manual:

```bash
php artisan ekspor:harian
```

---

## Akun Demo

Dibuat oleh seeder untuk keperluan pengembangan.

| Role | Email | Kata sandi |
|---|---|---|
| Admin | `admin@sewajas.test` | `admin12345` |
| Customer | `user@sewajas.test` | `user12345` |
| Customer | `siti@sewajas.test` | `user12345` |

Seeder juga membuat 3 kategori (Jas Formal, Vest, Dasi), 7 produk contoh (Jas Hitam, Maroon, Navy, Cream, Vest Formal, Dasi Polos, Dasi Bermotif), beberapa pesanan dengan berbagai status, dan testimoni contoh.

---

## Menjalankan Test

Test memakai SQLite in-memory, jadi tidak menyentuh database asli.

```bash
php artisan test
```

`AlurPenyewaanTest` mencakup:
- Pengunjung dapat melihat halaman publik.
- Customer tidak dapat mengakses area admin.
- Admin dapat mengakses dashboard.
- Customer dapat menambah keranjang dan checkout.
- Admin dapat memverifikasi pembayaran.
- Customer tidak dapat melihat pesanan orang lain.
- Pembatalan pesanan mengembalikan stok.
- Testimoni hanya bisa dibuat setelah pesanan selesai.

---

## Konfigurasi Toko

Kontak dan lokasi toko diatur di `config/sewajas.php` dan bisa diubah lewat `.env`:

```env
SEWAJAS_WHATSAPP=628139786718           # format internasional, tanpa + dan spasi
SEWAJAS_WHATSAPP_TEXT="Halo Admin Sewa Jas Tanjungpinang, saya mau tanya soal sewa jas."
SEWAJAS_GOOGLE_MAPS_URL=...
SEWAJAS_GOOGLE_MAPS_REVIEW=...
SEWAJAS_GOOGLE_MAPS_EMBED=...
```

Ganti gambar QRIS di `public/img/qris-sewajas.jpg` dengan kode QRIS asli sebelum dipakai sungguhan.

---

## Catatan Keamanan

- Jangan membagikan atau meng-commit file `.env` ke repository publik.
- Untuk produksi, set `APP_DEBUG=false` dan `APP_ENV=production`, serta ganti kata sandi akun demo.
- Ganti `APP_NAME` di `.env` (saat ini masih `Laravel`) sesuai nama toko.

---

## Lisensi

Proyek ini dibuat untuk keperluan pembelajaran. Framework Laravel berlisensi [MIT](https://opensource.org/licenses/MIT).
