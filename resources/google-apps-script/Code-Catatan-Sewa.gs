/**
 * Backend Apps Script untuk "Pendataan E-Form Sewa Jas Tanjungpinang".
 * Disesuaikan dengan tab asli: Data Sewa, Pengaturan, Pengembalian.
 * Action: list | add | kembali | saveCfg | import
 */

const SHEET_SEWA = 'Data Sewa';
const SHEET_CFG = 'Pengaturan';
const SHEET_KEMBALI = 'Pengembalian';
const SHEET_WEBDB = 'WebDB';
const SHEET_WEB_PENGELUARAN = 'Web_Pengeluaran';
const SHEET_CFG_INTERNAL = 'CfgInternal';
const SHEET_MASTER = 'Master';
const FOLDER_FOTO_ID = '1EQst9aOk_j5285YDGq0JAqmk43rIVhj_';
const PIN_DEFAULT = '1234';

const HEADER_SEWA = [
  'ID', 'Waktu Input', 'Nama', 'No. WhatsApp', 'Item', 'Ukuran',
  'Tgl Ambil', 'Tgl Kembali', 'Jam Maks', 'Lama (hari)', 'Harga/Hari',
  'Pembayaran', 'Dibayar', 'Metode', 'Foto KTP/SIM', 'Foto Pengambilan',
  'Total Sewa', 'Status',
];

function doGet() {
  return HtmlService.createHtmlOutputFromFile('index')
    .setTitle('Pendataan E-Form Sewa Jas Tanjungpinang')
    .setXFrameOptionsMode(HtmlService.XFrameOptionsMode.ALLOWALL);
}

function doPost(e) {
  try {
    const req = JSON.parse(e.postData.contents || '{}');
    const action = String(req.action || '');
    if (String(req.pin || '') !== getPin()) return balas({ ok: false, error: 'pin' });

    let hasil;
    if (action === 'list') hasil = { ok: true, rows: ambilSewa(), cfg: ambilCfg() };
    else if (action === 'add') hasil = { ok: true, id: tambahSewa(req) };
    else if (action === 'kembali') hasil = { ok: true, updated: tandaiKembali(req) };
    else if (action === 'saveCfg') hasil = { ok: true, cfg: simpanCfg(req.cfg || {}) };
    else if (action === 'import') hasil = { ok: true, imported: imporDariWebsite(req.rows || [], req.cfg || {}, req.pengeluaran || [], req.bukti || []) };
    else hasil = { ok: false, error: 'Action tidak dikenal: ' + action };

    return balas(hasil);
  } catch (err) {
    return balas({ ok: false, error: String(err && err.message ? err.message : err) });
  }
}

function balas(obj) {
  return ContentService.createTextOutput(JSON.stringify(obj))
    .setMimeType(ContentService.MimeType.JSON);
}

/* ---------- helpers ---------- */

function db() { return SpreadsheetApp.getActiveSpreadsheet(); }

function pastikanSheet(nama, header) {
  let sheet = db().getSheetByName(nama);
  if (!sheet) {
    sheet = db().insertSheet(nama);
    sheet.appendRow(header);
  }
  return sheet;
}

function headerSheet(sheet) {
  return sheet.getRange(1, 1, 1, sheet.getLastColumn()).getValues()[0].map(String);
}

function sheetKeObjek(sheet) {
  const values = sheet.getDataRange().getValues();
  if (values.length < 2) return [];
  const header = values.shift().map(String);
  return values
    .filter(function (row) { return row[0] !== '' && row[0] !== null; })
    .map(function (row) {
      const obj = {};
      header.forEach(function (h, i) { obj[h.trim()] = row[i]; });
      return obj;
    });
}

function cariBaris(sheet, id) {
  const values = sheet.getDataRange().getValues();
  for (let i = 1; i < values.length; i++) {
    if (String(values[i][0]) === String(id)) return i + 1;
  }
  return -1;
}

function setSel(sheet, baris, namaHeader, nilai) {
  const header = headerSheet(sheet);
  const idx = header.indexOf(namaHeader) + 1;
  if (idx > 0) sheet.getRange(baris, idx).setValue(nilai);
}

/* ---------- data sewa ---------- */

function ambilSewa() {
  pastikanMaster();
  const sheet = db().getSheetByName(SHEET_MASTER);
  return sheetKeObjek(sheet).map(function (r) {
    return {
      id: String(r['ID'] || ''),
      dibuat: String(r['Waktu Input'] || ''),
      nama: String(r['Nama'] || ''),
      hp: String(r['No. WhatsApp'] || ''),
      itemsTxt: String(r['Item'] || ''),
      ukuran: String(r['Ukuran'] || ''),
      ambil: String(r['Tgl Ambil'] || ''),
      kembali: String(r['Tgl Kembali'] || ''),
      jam: String(r['Jam Maks'] || '20:00'),
      hari: angka(r['Lama (hari)']),
      hargaHari: angka(r['Harga/Hari']),
      bayar: String(r['Pembayaran'] || 'DP 50%'),
      dibayar: angka(r['Dibayar']),
      metode: String(r['Metode'] || 'Cash'),
      total: angka(r['Total Sewa']),
      status: String(r['Status'] || 'disewa'),
      fotoKtp: String(r['Foto KTP/SIM'] || ''),
      fotoAmbil: String(r['Foto Pengambilan'] || ''),
    };
  });
}

function idSewa(d) {
  const req = String(d.reqId || d.id || '');
  if (/^SJ-\d{6}-\d{3}$/.test(req)) return req;
  let tanggal = new Date();
  try { if (d.dibuat) tanggal = new Date(d.dibuat); } catch (err) {}
  const awal = 'SJ-' + Utilities.formatDate(tanggal, Session.getScriptTimeZone(), 'yyMMdd') + '-';
  const sheet = db().getSheetByName(SHEET_MASTER) || pastikanMaster();
  let maks = 0;
  const nilai = sheet.getRange(2, 1, Math.max(1, sheet.getLastRow() - 1), 1).getValues();
  nilai.forEach(function (row) {
    const s = String(row[0] || '');
    if (s.indexOf(awal) === 0) {
      const n = parseInt(s.slice(awal.length), 10);
      if (!isNaN(n) && n > maks) maks = n;
    }
  });
  return awal + String(maks + 1).padStart(3, '0');
}

function tambahSewa(d) {
  const sheet = pastikanSheet(SHEET_SEWA, HEADER_SEWA);
  let id = idSewa(d);
  if (cariBaris(sheet, id) >= 0) id = idSewa(Object.assign({}, d, { reqId: '' }));
  if (cariBaris(sheet, id) >= 0) return id;

  const kategori = String(d.itemsTxt || '').split(',')[0].trim() || 'Lainnya';
  const fotoKtp = simpanFoto(d.fotoKtp, 'KTP-' + d.nama, kategori);
  const fotoAmbil = simpanFoto(d.fotoAmbil, 'BuktiPengambilan-' + d.nama, kategori);

  sheet.appendRow([
    id,
    new Date().toISOString(),
    String(d.nama || ''),
    String(d.hp || ''),
    String(d.itemsTxt || ''),
    String(d.ukuran || ''),
    String(d.ambil || ''),
    String(d.kembali || ''),
    String(d.jam || '20:00'),
    angka(d.hari),
    angka(d.hargaHari),
    String(d.bayar || 'DP 50%'),
    angka(d.dibayar),
    String(d.metode || 'Cash'),
    fotoKtp,
    fotoAmbil,
    angka(d.total),
    'disewa',
  ]);

  return id;
}

function tandaiKembali(d) {
  let sheet = pastikanSheet(SHEET_SEWA, HEADER_SEWA);
  let baris = cariBaris(sheet, d.id);
  if (baris < 0) {
    sheet = pastikanSheet(SHEET_WEBDB, HEADER_SEWA);
    baris = cariBaris(sheet, d.id);
  }
  if (baris < 0) throw new Error('Data sewa tidak ditemukan: ' + d.id);

  setSel(sheet, baris, 'Status', 'kembali');
  const catat = pastikanSheet(SHEET_KEMBALI, ['ID', 'Waktu Kembali', 'Telat', 'Denda', 'Bayar Kembali', 'Metode']);
  catat.appendRow([
    String(d.id), new Date().toISOString(), angka(d.telat), angka(d.denda),
    angka(d.bayarKembali), String(d.metodeKembali || 'Cash'),
  ]);
  return baris;
}

/* ---------- konfigurasi ---------- */

function jamTeks(v) {
  if (v instanceof Date) return Utilities.formatDate(v, Session.getScriptTimeZone(), 'HH:mm');
  const s = String(v === null || v === undefined ? '' : v);
  const m = s.match(/^(\d{1,2}):(\d{2})/);
  return m ? m[1].padStart(2, '0') + ':' + m[2] : '20:00';
}

function ambilCfg() {
  const cfg = ambilCfgMentah();
  let items = cfg.items;
  if (typeof items === 'string') {
    try { items = JSON.parse(items); } catch (err) { items = []; }
  }
  return {
    items: Array.isArray(items) ? items : [],
    jam: jamTeks(cfg.jam),
    dendaPct: angka(cfg.dendaPct) || 50,
  };
}

function pastikanCfgInternal() {
  const sheet = pastikanSheet(SHEET_CFG_INTERNAL, ['Kunci', 'Nilai']);
  try { sheet.hideSheet(); } catch (err) {}
  return sheet;
}

function ambilCfgMentah() {
  const sheet = pastikanCfgInternal();
  const hasil = {};
  sheetKeObjek(sheet).forEach(function (r) {
    hasil[String(r['Kunci'] || '')] = r['Nilai'];
  });
  return hasil;
}

function setCfg(kunci, nilai) {
  const sheet = pastikanCfgInternal();
  let baris = cariBaris(sheet, kunci);
  if (baris < 0) {
    sheet.appendRow([kunci, '']);
    baris = sheet.getLastRow();
  }
  sheet.getRange(baris, 2).setNumberFormat('@').setValue(String(nilai));
}

function getPin() {
  const cfg = ambilCfgMentah();
  return String(cfg.pin || PIN_DEFAULT);
}

function simpanCfg(cfg) {
  const items = Array.isArray(cfg.items)
    ? cfg.items.filter(function (p) { return p && p.n; }).map(function (p) {
        return { n: String(p.n), h: angka(p.h) };
      })
    : [];
  const jam = String(cfg.jam || '20:00');
  const dendaPct = angka(cfg.dendaPct) || 50;

  setCfg('items', JSON.stringify(items));
  setCfg('jam', jam);
  setCfg('dendaPct', dendaPct);
  rapikanPengaturan(items, jam, dendaPct);
  return ambilCfg();
}

/** Tampilan Pengaturan yang rapi untuk manusia; data teknis disimpan di CfgInternal. */
function rapikanPengaturan(items, jam, dendaPct) {
  const sheet = pastikanSheet(SHEET_CFG, ['Item', 'Harga per hari']);
  sheet.clear();
  sheet.appendRow(['Item', 'Harga per hari', '', 'Pengaturan', 'Nilai']);
  items.forEach(function (p) { sheet.appendRow([p.n, p.h]); });
  sheet.getRange(2, 4).setValue('Jam maks kembali');
  sheet.getRange(2, 5).setValue(jam);
  sheet.getRange(3, 4).setValue('Denda per hari (%)');
  sheet.getRange(3, 5).setValue(dendaPct);
  sheet.getRange(1, 1, 1, 5).setFontWeight('bold');
  sheet.setColumnWidth(1, 170);
  sheet.setColumnWidth(2, 120);
  sheet.setColumnWidth(4, 170);
  sheet.setColumnWidth(5, 100);
}

/* ---------- import dari database website ---------- */

function imporDariWebsite(rows, cfg, pengeluaran, bukti) {
  const sheet = pastikanSheet(SHEET_WEBDB, HEADER_SEWA);
  let jumlah = 0;

  // Hapus baris lama dengan ID format DB- agar tidak dobel setelah ganti format ID.
  const lama = sheet.getRange(2, 1, Math.max(1, sheet.getLastRow() - 1), 1).getValues();
  for (let i = lama.length - 1; i >= 0; i--) {
    if (String(lama[i][0] || '').indexOf('DB-') === 0) sheet.deleteRow(i + 2);
  }

  rows.forEach(function (r) {
    const id = String(r.id || '');
    if (!id) return;
    const nilai = [
      id, String(r.dibuat || ''), String(r.nama || ''), String(r.hp || ''),
      String(r.itemsTxt || ''), String(r.ukuran || ''), String(r.ambil || ''),
      String(r.kembali || ''), String(r.jam || '20:00'), angka(r.hari),
      angka(r.hargaHari), String(r.bayar || 'DP 50%'), angka(r.dibayar),
      String(r.metode || 'Cash'), String(r.fotoKtp || ''), String(r.fotoAmbil || ''),
      angka(r.total), String(r.status || 'disewa'),
    ];
    const baris = cariBaris(sheet, id);
    if (baris < 0) sheet.appendRow(nilai);
    else sheet.getRange(baris, 1, 1, nilai.length).setValues([nilai]);
    jumlah++;
  });

  if (cfg && Array.isArray(cfg.items)) simpanCfg(cfg);
  imporPengeluaran(pengeluaran || []);
  imporBuktiBayar(bukti || []);
  return jumlah;
}

/** Simpan bukti pembayaran ke folder "Bukti Pembayaran" di Drive utama. */
function imporBuktiBayar(rows) {
  if (!rows.length) return;
  const folder = folderFoto('Bukti Pembayaran');
  rows.forEach(function (r) {
    const id = String(r.id || '').replace(/[^\w\-]/g, '_') || 'tanpa-id';
    const nama = 'BuktiBayar-' + id + '.jpg';
    const sudah = folder.getFilesByName(nama);
    if (sudah.hasNext()) return;
    simpanFoto(r.dataUrl, 'BuktiBayar-' + id, 'Bukti Pembayaran');
  });
}

function imporPengeluaran(rows) {
  const sheet = pastikanSheet(SHEET_WEB_PENGELUARAN, ['Tanggal', 'Kategori', 'Keterangan', 'Jumlah (Rp)']);
  sheet.getRange(2, 1, Math.max(1, sheet.getLastRow() - 1), 4).clearContent();
  rows.forEach(function (r) {
    sheet.appendRow([
      String(r[0] || ''), String(r[1] || ''), String(r[2] || ''), angka(r[3]),
    ]);
  });
}

/* ---------- Master (QUERY gabungan) ---------- */

function pastikanMaster() {
  pastikanSheet(SHEET_SEWA, HEADER_SEWA);
  pastikanSheet(SHEET_WEBDB, HEADER_SEWA);
  let sheet = db().getSheetByName(SHEET_MASTER);
  if (!sheet) {
    sheet = db().insertSheet(SHEET_MASTER);
    sheet.appendRow(HEADER_SEWA);
  }
  const rumus = "=QUERY({'Data Sewa'!A2:R;WebDB!A2:R},\"select * where Col1 is not null\",0)";
  sheet.getRange('A2').setFormula(rumus);
  return sheet;
}

/* ---------- foto ---------- */

function folderFoto(kategori) {
  const induk = DriveApp.getFolderById(FOLDER_FOTO_ID);
  const nama = String(kategori || 'Lainnya').replace(/[\\\/]/g, '-').trim() || 'Lainnya';
  const sudah = induk.getFoldersByName(nama);
  return sudah.hasNext() ? sudah.next() : induk.createFolder(nama);
}

function simpanFoto(dataUrl, prefix, kategori) {
  try {
    const bagian = String(dataUrl || '').split(',');
    if (bagian.length < 2) return '';
    const blob = Utilities.newBlob(
      Utilities.base64Decode(bagian[1]), 'image/jpeg',
      prefix.replace(/[^\w\-]/g, '_') + '.jpg',
    );
    const file = folderFoto(kategori).createFile(blob);
    file.setSharing(DriveApp.Access.ANYONE_WITH_LINK, DriveApp.Permission.VIEW);
    return 'https://drive.google.com/file/d/' + file.getId() + '/view?usp=sharing';
  } catch (err) {
    return '';
  }
}

/* ---------- util ---------- */

function angka(v) {
  if (typeof v === 'number') return v;
  const n = Number(String(v === null || v === undefined ? '' : v).replace(/[^\d.-]/g, ''));
  return isNaN(n) ? 0 : n;
}
