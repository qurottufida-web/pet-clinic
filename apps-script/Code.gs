// ===== Google Apps Script: penerima data dari PHP, penulis ke Google Spreadsheet =====
// Pasang di: Spreadsheet > Ekstensi > Apps Script. Lalu Deploy sebagai Web App.

const TOKEN = "ganti-dengan-token-rahasia";   // HARUS sama dengan SHEETS_TOKEN di config.php
const NAMA_SHEET = "Janji";
const KOLOM = ["Kode", "Dibuat", "Nama pemilik", "WhatsApp", "Nama hewan", "Jenis", "Usia",
               "Layanan", "Tanggal", "Jam", "Tanggal kembali", "Catatan", "Status"];

// Dipanggil saat PHP mengirim data (HTTP POST)
function doPost(e) {
  try {
    const d = JSON.parse(e.postData.contents);
    if (d.token !== TOKEN) return balas({ ok: false, pesan: "Token salah" });

    const sheet = ambilSheet();
    if (d.aksi === "tambah") {
      sheet.appendRow([d.kode, d.dibuat, d.nama, d.telepon, d.hewan, d.jenis, d.usia,
                       d.layanan, d.tanggal, d.jam, d.tanggal_ambil, d.catatan, d.status]);
      return balas({ ok: true });
    }
    if (d.aksi === "status") {
      const kodeDiSheet = sheet.getRange(2, 1, Math.max(sheet.getLastRow() - 1, 1), 1).getValues();
      for (let i = 0; i < kodeDiSheet.length; i++) {
        if (kodeDiSheet[i][0] === d.kode) {
          sheet.getRange(i + 2, KOLOM.length).setValue(d.status);   // kolom Status
          return balas({ ok: true });
        }
      }
      return balas({ ok: false, pesan: "Kode tidak ditemukan" });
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

function balas(objek) {
  return ContentService.createTextOutput(JSON.stringify(objek)).setMimeType(ContentService.MimeType.JSON);
}
