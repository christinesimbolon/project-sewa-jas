# Panduan Alur Dashboard Google Sheets (versi SewaJas)

Sistem ini meniru alur dashboard milik owner:

```
Database Laravel  →  Google Sheet  →  Apps Script Web App (dashboard)
```

Artinya:
- Website Laravel mengisi sheet lewat API
- Sheet menjadi "tempat belajar"/penyimpan dashboard
- Apps Script `Code.gs` membaca sheet dan mengirim JSON ke `index.html`
- Dashboard bisa dibuka banyak admin lewat **satu link Web App**

## 1. Siapkan Google Sheet

1. Buat Google Sheet baru (kosong boleh).
2. Dari URL-nya, salin **Sheet ID** (teks di antara `/d/` dan `/edit`).
3. Isi ke `.env`:
   ```env
   GOOGLE_SHEET_ID=ID_SHEET_DISINI
   ```

Sheet akan otomatis dibuatkan tab berikut saat pertama kali sinkron:
- `Data_Looker`
- `Input_Sewa`
- `Input_Inventory`
- `Input_Pengeluaran`
- `Neraca`

## 2. Siapkan Service Account

1. Buka https://console.cloud.google.com/
2. Buat/ pilih project → aktifkan **Google Sheets API**.
3. **Credentials → Create Credentials → Service account**.
4. Buat kunci JSON, lalu simpan di:
   ```
   D:\project-sewa-jas\storage\app\private\google-credentials.json
   ```
5. Buka Google Sheet → **Share** → masukkan email service account → beri akses **Editor**.
6. Isi `.env`:
   ```env
   GOOGLE_CREDENTIALS="D:\project-sewa-jas\storage\app\private\google-credentials.json"
   ```

> File kredensial tidak masuk Git karena folder `storage/app` sudah di-ignore.

## 3. Pasang Apps Script

1. Di Google Sheet: **Extensions → Apps Script**.
2. Hapus isi `Code.gs`, lalu paste isi file:
   ```
   resources/google-apps-script/Code.gs
   ```
3. Buat file baru bernama `index.html`, lalu paste file dashboard yang dikirim owner
   (`index.html (extensions).txt`).
4. Simpan.

## 4. Deploy Web App

1. Di Apps Script: **Deploy → New deployment**.
2. Pilih **Web app**.
3. Execute as: **Me**.
4. Who has access: **Anyone with the link** (atau sesuaikan).
5. Klik **Deploy**, lalu salin URL:
   ```
   https://script.google.com/macros/s/......../exec
   ```
6. Isi ke `.env`:
   ```env
   GOOGLE_DASHBOARD_URL=https://script.google.com/macros/s/......../exec
   ```

## 5. Pakai di website

1. Buka `/admin`.
2. Atur filter bulan/tanggal.
3. Klik **Sinkron ke Sheet**.
4. Klik **Buka Dashboard Sheet** untuk melihat dashboard Web App.

## Catatan

- Tombol **Sinkron ke Sheet** menimpa isi tab yang tersebut dengan data terbaru dari database.
- Kolom `Neraca` untuk `stok`, `tetap`, `deposito`, `arisan`, `piutang` masih diisi `0`.
  Owner bisa mengubahnya langsung di Google Sheet, laludashboard otomatis membacanya.
- Jangan mengubah nama tab, karena `Code.gs` bergantung pada nama tersebut.

---

## Alur baru: "Catatan Sewa Jas" (versi kita)

Repo GitHub owner ternyata hanya berisi `index.html`. File itu memanggil Web App lewat:

```js
fetch(API_URL, { method: "POST", body: JSON.stringify({ action, pin, ... }) })
```

dengan action: `list`, `add`, `kembali`, `saveCfg`. LinkWeb App lama sudah 404, jadi kita deploy ulang dengan backend buatan kita.

### File yang dipakai

| File | Fungsi |
|---|---|
| `resources/google-apps-script/index.html` | Tampilan "Catatan Sewa Jas" (salinan dari repo owner) |
| `resources/google-apps-script/Code-Catatan-Sewa.gs` | Backend `doGet` + `doPost` versi kita |
| `resources/google-apps-script/Code.gs` | Backend untuk dashboard laporan keuangan (tab lama) |

### Langkah deploy

1. Buat Google Sheet baru untuk aplikasi catatan sewa.
2. Buka **Extensions → Apps Script**.
3. Hapus isi `Code.gs`, paste isi `resources/google-apps-script/Code-Catatan-Sewa.gs`.
4. Buat file `index.html`, paste isi `resources/google-apps-script/index.html`.
5. Simpan.
6. **Deploy → New deployment → Web app**
   - Execute as: **Me**
   - Who has access: **Anyone with the link**
7. Salin URL `/exec` yang muncul, lalu isi ke `.env`:
   ```env
   GOOGLE_DASHBOARD_URL=https://script.google.com/macros/s/......../exec
   ```
8. Buka URL tersebut, masukkan PIN.

### PIN

PIN default: **`12345`**

Untuk mengubah PIN, buka sheet `Config`, tambah/ubah baris:

| kunci | nilai |
|---|---|
| `pin` | `PIN_BARU` |

### Tab yang dibuat otomatis

- `Sewa` → data penyewaan
- `Config` → harga, jam, denda, PIN

Foto KTP dan foto pengambilan disimpan otomatis ke Google Drive (tidak di sheet), lalu ID filenya dicatat di tab `Sewa`.

---

## Alur final yang dipakai (dari owner)

```
E-form GitHub Pages → Apps Script Web App → Google Sheet → Dashboard Laravel
```

Data yang sudah diberikan:

| Item | Nilai |
|---|---|
| Spreadsheet | `11uYVVJziWvGPBmeYQS3UJ2aU_jF8uHgU` |
| E-form | https://sewajastanjungpinang.github.io/sewajastanjungpinang/ |
| PIN | `1234` |
| Web App | `https://script.google.com/macros/s/AKfycbyR3CwYHgBfM1TyzL6ETACdwYXcpt_nVcGQ8dvSGRDzgMoIGqkKszZJRWosfPcJyZ9bCg/exec` |

⚠️ File `index.html` di GitHub masih punya typo di baris 209: URL berakhir **`execI`** (huruf I tambahan). Harus dibetulkan menjadi **`/exec`** supaya e-form bisa kirim data.

Di Laravel, halaman **Dashboard Sheet** (`/admin/sheet-dashboard`) mengambil data langsung dari Web App lewat:

```json
{ "action": "list", "pin": "1234" }
```

Jadi tidak perlu service account Google untuk membaca dashboard.

## Opsi final: tanpa kredensial (dipilih)

Karena mau hosting dan lebih aman, kita pakai **Opsi A**: semua lewat Web App API.

Alur final:

```
E-form  →  Sheet "Sewa"
Website DB → tombol "Sinkron DB → Spreadsheet" → Sheet "WebDB"
                     ↓
        Sheet "Master" = QUERY gabungan Sewa + WebDB
                     ↓
        Website /admin (SATU dashboard)
```

File `Code-Catatan-Sewa.gs` sudah aku siapkan dengan:
- action `import` untuk menerima data dari database Laravel
- tab `WebDB` untuk data website
- tab `Master` berisi rumus `QUERY` gabungan

⚠️ Owner harus **mengganti `Code.gs` di Apps Script** dengan file tersebut, lalu **Deploy ulang Web App**, supaya action `import` dikenal.

File `google-credentials.json` tidak dipakai untuk alur ini (boleh dibiarkan sebagai template). Yang dipakai cukup `.env`:

```env
GOOGLE_SHEET_ID=11uYVVJziWvGPBmeYQS3UJ2aU_jF8uHgU
SEWAJAS_EFORM_API=https://script.google.com/macros/s/......../exec
SEWAJAS_EFORM_PIN=1234
```
