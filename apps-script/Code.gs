// ===== Google Apps Script: penerima data dari PHP, penulis ke Google Spreadsheet =====
// Pasang di: Spreadsheet > Ekstensi > Apps Script. Lalu Deploy sebagai Web App.
// Spreadsheet ini hanyalah SALINAN untuk rekap dan cadangan. Data utama ada di database MySQL.
// Versi 2: menambah kolom Total, Metode bayar, Dibayar pada, dan aksi "bayar" serta "ping".
// Bila kamu sudah punya sheet "Janji" dari versi lama, kolom baru ditambahkan otomatis di kanan.

const TOKEN = "ganti-dengan-token-rahasia";   // HARUS sama dengan SHEETS_TOKEN di config.php
const NAMA_SHEET = "Janji";
const KOLOM = ["Kode", "Dibuat", "Nama pemilik", "WhatsApp", "Nama hewan", "Jenis", "Usia",
               "Layanan", "Tanggal", "Jam", "Tanggal kembali", "Catatan", "Status",
               "Total", "Metode bayar", "Dibayar pada"];

// Dipanggil saat PHP mengirim data (HTTP POST)
function doPost(e) {
  try {
    const d = JSON.parse(e.postData.contents);
    if (d.token !== TOKEN) return balas({ ok: false, pesan: "Token salah" });
    if (d.aksi === "ping") return balas({ ok: true, pesan: "Terhubung" });

    const sheet = ambilSheet();
    const kolom = petaKolom(sheet);

    if (d.aksi === "tambah") {
      const nilai = {
        "Kode": d.kode, "Dibuat": d.dibuat, "Nama pemilik": d.nama, "WhatsApp": d.telepon,
        "Nama hewan": d.hewan, "Jenis": d.jenis, "Usia": d.usia, "Layanan": d.layanan,
        "Tanggal": d.tanggal, "Jam": d.jam, "Tanggal kembali": d.tanggal_ambil || "",
        "Catatan": d.catatan || "", "Status": d.status,
        "Total": d.total === undefined ? "" : d.total, "Metode bayar": d.metode || "", "Dibayar pada": d.dibayar || ""
      };
      const baris = [];
      Object.keys(kolom).forEach(function (nama) { baris[kolom[nama] - 1] = nilai[nama] === undefined ? "" : nilai[nama]; });
      for (let i = 0; i < baris.length; i++) if (baris[i] === undefined) baris[i] = "";
      sheet.appendRow(baris);
      return balas({ ok: true });
    }

    if (d.aksi === "status" || d.aksi === "bayar") {
      const barisKe = cariBaris(sheet, d.kode);
      if (barisKe < 0) return balas({ ok: false, pesan: "Kode tidak ditemukan" });
      sheet.getRange(barisKe, kolom["Status"]).setValue(d.status);
      if (d.aksi === "bayar") {
        sheet.getRange(barisKe, kolom["Total"]).setValue(d.total);
        sheet.getRange(barisKe, kolom["Metode bayar"]).setValue(d.metode);
        sheet.getRange(barisKe, kolom["Dibayar pada"]).setValue(d.dibayar);
      }
      return balas({ ok: true });
    }
    return balas({ ok: false, pesan: "Aksi tidak dikenal" });
  } catch (err) {
    return balas({ ok: false, pesan: String(err) });
  }
}

// Untuk tes: buka alamat /exec di browser, harus tampil tulisan di bawah
function doGet() {
  return ContentService.createTextOutput("Apps Script Mochi Pet Clinic aktif");
}

// Mengambil sheet "Janji"; membuatnya (beserta judul kolom) bila belum ada
function ambilSheet() {
  const ss = SpreadsheetApp.getActiveSpreadsheet();
  let sheet = ss.getSheetByName(NAMA_SHEET);
  if (!sheet) {
    sheet = ss.insertSheet(NAMA_SHEET);
    sheet.appendRow(KOLOM);
    sheet.getRange("D:D").setNumberFormat("@");   // kolom WhatsApp berformat teks agar angka 0 di depan tidak hilang
    sheet.setFrozenRows(1);
    sheet.getRange(1, 1, 1, KOLOM.length).setFontWeight("bold");
  }
  return sheet;
}

// Membaca judul kolom di baris 1 dan menambahkan kolom baru yang belum ada. Hasil: { "Kode": 1, ... }
function petaKolom(sheet) {
  const lebar = Math.max(sheet.getLastColumn(), 1);
  const judul = sheet.getRange(1, 1, 1, lebar).getValues()[0].map(String);
  KOLOM.forEach(function (nama) {
    if (judul.indexOf(nama) < 0) {
      judul.push(nama);
      sheet.getRange(1, judul.length).setValue(nama).setFontWeight("bold");
    }
  });
  const peta = {};
  judul.forEach(function (nama, i) { if (nama) peta[nama] = i + 1; });
  return peta;
}

// Mencari nomor baris berdasarkan kode janji (kolom A). -1 bila tidak ada
function cariBaris(sheet, kode) {
  const jumlah = sheet.getLastRow() - 1;
  if (jumlah < 1) return -1;
  const kodeDiSheet = sheet.getRange(2, 1, jumlah, 1).getValues();
  for (let i = 0; i < kodeDiSheet.length; i++) {
    if (kodeDiSheet[i][0] === kode) return i + 2;
  }
  return -1;
}

function balas(objek) {
  return ContentService.createTextOutput(JSON.stringify(objek)).setMimeType(ContentService.MimeType.JSON);
}
