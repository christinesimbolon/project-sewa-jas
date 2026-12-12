# Checklist Persiapan Hosting — Sewa Jas Tanjungpinang

## A. Yang perlu kamu siapkan / beli

| No | Item | Keterangan |
|---|---|---|
| 1 | **Paket hosting** | Rumahweb **Medium**, pilih periode **1 tahun** (promo Rp 29.900/bln tahun pertama). Medium ke atas dapat **domain `.com` gratis tahun pertama**. |
| 2 | **Domain** | `sewajastanjungpinang.com` (tanpa spasi). Cek ketersediaannya di kolom pencarian domain Rumahweb. |
| 3 | **cPanel login** | URL cPanel, username, password. Dipakai untuk File Manager, MySQL Database, Email Account, PHP selector. |
| 4 | **Database MySQL** | Nama DB, DB user, DB password (buat di *cPanel → MySQL Databases*). User harus di-*Add* ke DB dengan *All Privileges*. |
| 5 | **Email admin** | Tetap `sewajas.tanjungpinang@gmail.com` — dipakai untuk login dan pengirim email. **Tidak perlu** buat email bisnis `admin@...`. |
| 6 | **SSL** | Aktifkan **Let's Encrypt** gratis di cPanel, lalu pakai `https://` di `APP_URL`. |
| 7 | **QRIS asli** | Ganti file `public/img/qris-sewajas.jpg` dengan QRIS asli Sewa Jas (file saat ini masih placeholder). |
| 8 | **PHP 8.2** | Di cPanel → *Select PHP Version*, pilih 8.2. Centang ekstensi: `openssl`, `pdo_mysql`, `mbstring`, `xml`, `curl`, `zip`, `gd`, `intl`, `fileinfo`. |

## B. Yang sudah siap dari sisi kode

- ✅ Kode Laravel lengkap, sudah di GitHub (`origin/main`, commit `c7372ed`)
- ✅ Migration lengkap (termasuk denda keterlambatan)
- ✅ Seeder: admin `sewajas.tanjungpinang@gmail.com` / `@dminwebsite123`, katalog 36 produk, pengeluaran
- ✅ Keamanan admin: **PIN rahasia** setelah login (tanpa QR/barcode, tanpa email) — isi `SEWAJAS_ADMIN_PIN` di `.env`
- ✅ SMTP Gmail sudah teruji (App Password sudah aktif)
- ✅ Apps Script Web App versi 6 + e-form GitHub Pages sudah aktif
- ✅ `PANDUAN-HOSTING.md` berisi langkah teknis lengkap
- ✅ Test **40 passed**

## C. Isi `.env` di hosting

Copy ke file `.env` di hosting, lalu ganti bagian `<...>`:

```dotenv
APP_NAME="Sewa Jas Tanjungpinang"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://sewajastanjungpinang.com

APP_TIMEZONE=Asia/Jakarta
APP_LOCALE=id
APP_FALLBACK_LOCALE=id

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=<nama_database>
DB_USERNAME=<db_user>
DB_PASSWORD=<db_password>

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database

MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_SCHEME=null
MAIL_USERNAME=sewajas.tanjungpinang@gmail.com
MAIL_PASSWORD=<app_password_16_karakter>
MAIL_FROM_ADDRESS="sewajas.tanjungpinang@gmail.com"
MAIL_FROM_NAME="Sewa Jas Tanjungpinang"

SEWAJAS_ADMIN_PIN=2568910
SEWAJAS_WHATSAPP=628139786718
SEWAJAS_ADMIN_EMAIL=sewajas.tanjungpinang@gmail.com
SEWAJAS_EFORM_URL=https://sewajastanjungpinang.github.io/sewajastanjungpinang/
SEWAJAS_EFORM_API=https://script.google.com/macros/s/AKfycbyR3CwYHgBfM1TyzL6ETACdwYXcpt_nVcGQ8dvSGRDzgMoIGqkKszZJRWosfPcJyZ9bCg/exec
SEWAJAS_EFORM_PIN=1234
```

Lalu jalankan:
```bash
php artisan key:generate
php artisan migrate --force
php artisan db:seed --force
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## D. Upload file

- Upload isi project ke hosting, **kecuali**: `.git`, `node_modules`, `tests`, `storage/logs/*`, `storage/framework/cache/*`, `.env` lokal.
- **Document Root → folder `public`**.
- Atau pakai fitur **Git** di cPanel (paket Medium mendukung private repo) → clone `https://github.com/christinesimbolon/project-sewa-jas`.

## E. Verifikasi setelah live

1. `https://sewajastanjungpinang.com/` → beranda tampil
2. `https://sewajastanjungpinang.com/masuk` → login admin
3. `/admin` → muncul halaman **Masukkan PIN Admin**
4. Masukkan PIN `2568910` → dashboard terbuka
5. Klik **Sinkron DB → Spreadsheet** → “data berhasil masuk ke spreadsheet”
6. Coba **Lupa kata sandi** dengan email customer → link reset sampai
7. Cek `storage/logs/laravel.log` kalau ada error 500

## F. Larangan penting

- ❌ Jangan `migrate:fresh` setelah ada data customer
- ❌ Jangan ganti `APP_KEY` setelah aplikasi dipakai
- ❌ Jangan upload `.env` lokal ke hosting
- ❌ Jangan matikan 2-Step Verification Gmail (App Password akan berhenti berfungsi)
- ✅ Selalu backup database sebelum update besar
