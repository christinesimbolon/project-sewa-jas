# Panduan Upload ke Hosting (Rumahweb — Shared Hosting)

## 1. Siapkan local sebelum upload

```bash
php artisan view:clear
php artisan route:clear
php artisan config:clear
php artisan test
composer install --no-dev --optimize-autoloader
```

Pastikan `.env` **tidak** ikut ter-upload. Yang di-upload adalah `.env.example` lalu diisi di hosting.

## 2. Pengaturan PHP di cPanel

Pilih **PHP 8.2** (sesuai requirement `composer.json`). Aktifkan ekstensi:
`openssl`, `pdo_mysql`, `mbstring`, `xml`, `curl`, `zip`, `gd`, `intl`, `fileinfo`.

## 3. Upload file

- Upload **seluruh isi folder project**, kecuali: `node_modules`, `.git`, `tests`, `storage/framework/cache/*`, `storage/logs/*`.
- **Document Root diarahkan ke folder `public`**.
  - Di cPanel: *Domains → Domain → Document Root* → ubah ke `/public_html/nama-domain/public`.
  - Alternatif: pindahkan isi folder `public` ke `public_html`, lalu ubah `index.php`:
    ```php
    require __DIR__.'/../project/public/index.php';
    ```

## 4. Isi `.env` di hosting

```dotenv
APP_NAME="Sewa Jas Tanjungpinang"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://namadomain.com

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=nama_database
DB_USERNAME=nama_user
DB_PASSWORD=password_database

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database

MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_SCHEME=null
MAIL_USERNAME=sewajas.tanjungpinang@gmail.com
MAIL_PASSWORD=APP_PASSWORD_16_KARAKTER
MAIL_FROM_ADDRESS="sewajas.tanjungpinang@gmail.com"
MAIL_FROM_NAME="Sewa Jas Tanjungpinang"

SEWAJAS_EFORM_URL=https://sewajastanjungpinang.github.io/sewajastanjungpinang/
SEWAJAS_EFORM_API=https://script.google.com/macros/s/AKfycbyR3CwYHgBfM1TyzL6ETACdwYXcpt_nVcGQ8dvSGRDzgMoIGqkKszZJRWosfPcJyZ9bCg/exec
SEWAJAS_EFORM_PIN=1234
```

## 5. Jalankan di hosting

Lewat *Terminal/cPanel SSH* (atau file `deploy.php` sementara):

```bash
php artisan key:generate
php artisan migrate --force
php artisan db:seed --force
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## 6. Izin folder

Pastikan **writable (755 / 775)**:
- `storage/framework/`
- `storage/logs/`
- `bootstrap/cache/`

## 7. Gmail App Password

Gmail menolak password akun biasa untuk SMTP. Cara dapat App Password:
1. https://myaccount.google.com/security → aktifkan **2-Step Verification**
2. Buka https://myaccount.google.com/apppasswords
3. Pilih *Mail* + *Other (Custom name)* → misal `SewaJas Website`
4. Salin 16 karakter (tanpa spasi) ke `MAIL_PASSWORD`

## 8. Cek setelah upload

- `/` → beranda tampil
- `/masuk` → login admin
- `/admin` → dashboard sheet (jika error 500, cek `storage/logs/laravel.log`)
- Klik **Sinkron DB → Spreadsheet** → harus muncul “data berhasil masuk”
- Lupa kata sandi → email reset harus benar-benar sampai

## 9. Penting

- Jangan jalankan `migrate:fresh` setelah ada data pelanggan (sessions & pesanan ikut hilang).
- Jangan ganti `APP_KEY` setelah aplikasi dipakai (semua sesi & data terenkripsi tidak bisa dibaca).
- Pakai HTTPS dan konsisten `www` / tanpa `www`.
- Simpan backup database sebelum update besar.
- Paket **Medium ke atas** dengan periode **1 tahun** mendapat **domain `.com` gratis tahun pertama** (perpanjangan harga normal). Kalau beli domain terpisah, promo `.com` sekitar Rp 137rb–163rb/tahun pertama, perpanjangan Rp 219rb–225rb/tahun.
- Ganti QRIS placeholder di `public/img/qris-sewajas.jpg` dengan QRIS asli sebelum live.
