/**
 * Apps Script sisi server untuk dashboard owner.
 * Tempel kode ini di project Apps Script yang sama dengan file index.html owner.
 */

function doGet() {
  return HtmlService.createHtmlOutputFromFile('index')
    .setTitle('Dashboard Sewa Jas Tanjungpinang')
    .setXFrameOptionsMode(HtmlService.XFrameOptionsMode.ALLOWALL);
}

function getData() {
  const ss = SpreadsheetApp.getActiveSpreadsheet();

  const rows = readTable(ss, 'Data_Looker').map(function (r) {
    return {
      tgl: tanggal(r['Tanggal']),
      jenis: teks(r['Jenis']),
      customer: teks(r['Customer']),
      wa: teks(r['WhatsApp']),
      produk: teks(r['Produk']),
      pend: angka(r['Pendapatan']),
      peng: angka(r['Pengeluaran']),
      belum: angka(r['Belum Kembali']),
      telat: angka(r['Telat']),
      tempo: tanggal(r['Jatuh Tempo'])
    };
  });

  const pelanggan = {};
  readTable(ss, 'Input_Sewa').forEach(function (r) {
    const nama = teks(r['Customer']);
    const wa = teks(r['WhatsApp']);
    const kunci = wa.replace(/\D/g, '').replace(/^(62|0)/, '') || nama.toLowerCase();
    if (kunci) pelanggan[kunci] = { nama: nama, wa: wa };
  });

  const inventory = readTable(ss, 'Input_Inventory')
    .map(function (r) {
      return { produk: teks(r['Produk']), stok: angka(r['Stok']) };
    })
    .filter(function (i) { return i.produk; });

  const neraca = {};
  readTable(ss, 'Neraca').forEach(function (r) {
    const kunci = teks(r['Kunci']);
    if (kunci) neraca[kunci] = angka(r['Nilai']);
  });

  return {
    updated: Utilities.formatDate(new Date(), Session.getScriptTimeZone(), 'dd/MM/yyyy HH:mm'),
    rows: rows,
    customers: Object.keys(pelanggan).map(function (k) { return pelanggan[k]; }),
    inventory: inventory,
    neraca: neraca
  };
}

function readTable(ss, nama) {
  const sheet = ss.getSheetByName(nama);
  if (!sheet) return [];
  const values = sheet.getDataRange().getValues();
  if (!values.length) return [];
  const header = values.shift().map(function (v) { return String(v).trim(); });
  return values
    .filter(function (row) { return row.some(function (v) { return v !== '' && v !== null; }); })
    .map(function (row) {
      const obj = {};
      header.forEach(function (h, i) { obj[h] = row[i]; });
      return obj;
    });
}

function teks(v) {
  return v === null || v === undefined ? '' : String(v).trim();
}

function angka(v) {
  if (typeof v === 'number') return v;
  const n = Number(teks(v).replace(/[^\d.-]/g, ''));
  return isNaN(n) ? 0 : n;
}

function tanggal(v) {
  if (!v) return '';
  if (v instanceof Date) {
    return v.getFullYear() + '-' + String(v.getMonth() + 1).padStart(2, '0') + '-' + String(v.getDate()).padStart(2, '0');
  }
  return teks(v).slice(0, 10);
}
