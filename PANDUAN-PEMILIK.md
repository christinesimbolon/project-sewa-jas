# Panduan Pemilik — Sewa Jas Tanjungpinang

## 1. Lupa kata sandi customer

**Masih bisa, dan tidak terpengaruh PIN admin.**

Alurnya:
1. Customer buka `/lupa-kata-sandi`
2. Masukkan email yang terdaftar
3. Sistem kirim email berisi link reset dari `sewajas.tanjungpinang@gmail.com`
4. Customer klik link → ganti password baru

Kalau email tidak muncul, cek folder **Spam**.

> PIN `2568910` hanya dipakai admin untuk masuk dashboard. Customer tidak perlu PIN.

## Bukti pembayaran di Google Drive

Bukti bayar customer ikut tersimpan otomatis ke folder Drive yang sama dengan foto KTP/SIM:

```
Pendataan E-Form Sewa Jas Tanjungpinang
└── Bukti Pembayaran/
    └── BuktiBayar-SJ-XXXXXX-XXX.jpg
```

File dikirim saat tombol **Sinkron DB → Spreadsheet** atau otomatis setelah aksi admin (Kirim/Kembali/Batal/Verifikasi). Nama file memakai ID pesanan, jadi mudah dicari. Tidak perlu memasang link di sheet — cukup buka folder Drive tersebut.

## 2. Cara serahkan ke kakak (yang urus hosting)

Berikan 4 hal ini:

| Item | Cara |
|---|---|
| **Kode project** | Akses GitHub `https://github.com/christinesimbolon/project-sewa-jas`, atau kirim folder project (zip). |
| **File `.env`** | Salin `.env.example`, isi sesuai hosting. Jangan kirim password lewat chat bila bisa langsung diketik di cPanel. |
| **Database** | File backup ada di `database/backup/project_sewajas_pemweb.sql`. Tapi untuk hosting **lebih baik DB baru** lalu jalankan `migrate` + `db:seed`. |
| **Google** | Akses Google Sheet + Apps Script (akun `sewajas.tanjungpinang@gmail.com`). Apps Script versi 6 sudah aktif. |

Yang **tidak perlu** dikirim: `node_modules`, `.git`, `vendor` (bisa `composer install` di hosting).

## 3. Ganti password admin

Password admin tersimpan **ter-hash di database**, bukan di `.env`.

Cara paling aman:
1. Login admin → menu **Data Pengguna**
2. Cari akun `sewajas.tanjungpinang@gmail.com`
3. Klik **Reset kata sandi** → isi password baru

Atau lewat terminal hosting:
```bash
php artisan tinker
```
lalu:
```php
App\Models\User::where('email','sewajas.tanjungpinang@gmail.com')
    ->update(['password' => Illuminate\Support\Facades\Hash::make('password-baru')]);
```

## 4. Ganti PIN dashboard

PIN ada di `.env`, bukan di database:

```dotenv
SEWAJAS_ADMIN_PIN=2568910
```

Ganti angkanya, lalu jalankan di hosting/local:
```bash
php artisan config:clear
php artisan config:cache
```

Setelah itu logout/login admin → masukkan PIN baru.

## 5. Katakan pada kakak: jangan lakukan ini

- ❌ Jangan `php artisan migrate:fresh` setelah ada data customer
- ❌ Jangan ganti `APP_KEY` setelah website dipakai
- ❌ Jangan upload `.env` lokal ke GitHub
- ❌ Jangan matikan 2-Step Verification Gmail (App Password akan berhenti)
- ✅ Selalu backup DB sebelum update besar

## 6. Cek cepat setelah hosting live

- `/` beranda tampil
- `/masuk` login customer/admin
- `/admin` → halaman **Masukkan PIN Admin**
- PIN → dashboard
- **Sinkron DB → Spreadsheet** → data masuk
- Lupa kata sandi → email reset sampai
