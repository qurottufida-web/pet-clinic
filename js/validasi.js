// ===== js/validasi.js : aturan validasi sisi klien (C2) =====
// Validasi: aturan ditulis di SATU tempat (file ini) dan dipakai form.js untuk memeriksa saat pengguna
// berpindah kolom maupun saat menekan "Kirim". Tujuannya memberi umpan balik seketika dan menghemat
// bolak-balik ke server. Aturan yang sama SENGAJA diulang di PHP (includes/fungsi.php: validasi_janji),
// karena JavaScript bisa dilewati (DevTools, curl, JS dimatikan). Klien = kenyamanan, server = keamanan.
(function (global) {
  "use strict";

  const JAM_TERAKHIR_SABTU = "13:00";   // sama dengan JAM_TERAKHIR_SABTU di PHP

  // Tanggal dan jam saat ini di zona Asia/Jakarta (sama dengan zona server), bukan zona perangkat
  function sekarangJakarta(tanggalPalsu) {
    const bagian = new Intl.DateTimeFormat("en-CA", {
      timeZone: "Asia/Jakarta", year: "numeric", month: "2-digit", day: "2-digit",
      hour: "2-digit", minute: "2-digit", hourCycle: "h23",
    }).formatToParts(tanggalPalsu || new Date());
    const p = {};
    bagian.forEach(function (b) { p[b.type] = b.value; });
    return { tanggal: p.year + "-" + p.month + "-" + p.day, jam: p.hour + ":" + p.minute };
  }

  // "2026-12-20" -> hari ke-1 (Senin) sampai 7 (Minggu); null bila bukan tanggal yang sah
  function hariKe(tanggal) {
    const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(tanggal || "");
    if (!m) return null;
    const d = new Date(Date.UTC(+m[1], +m[2] - 1, +m[3]));
    if (d.getUTCFullYear() !== +m[1] || d.getUTCMonth() !== +m[2] - 1 || d.getUTCDate() !== +m[3]) return null;
    return d.getUTCDay() === 0 ? 7 : d.getUTCDay();
  }

  // Jam yang boleh dipilih pada sebuah tanggal: Minggu tutup, Sabtu sampai 13:00, hari ini tanpa jam yang lewat
  function jamUntukTanggal(tanggal, semuaJam, sekarang) {
    const hari = hariKe(tanggal);
    if (hari === null || hari === 7) return [];
    let jam = semuaJam.slice();
    if (hari === 6) jam = jam.filter(function (j) { return j <= JAM_TERAKHIR_SABTU; });
    if (sekarang && tanggal === sekarang.tanggal) jam = jam.filter(function (j) { return j > sekarang.jam; });
    return jam;
  }

  // "0812-3456-7890" / "+62 812 3456 7890" -> "081234567890"
  function normalisasiTelepon(nomor) {
    let n = String(nomor || "").trim().replace(/[\s\-().]/g, "");
    if (n.indexOf("+62") === 0) n = "0" + n.slice(3);
    else if (n.indexOf("62") === 0) n = "0" + n.slice(2);
    return n;
  }

  // Setiap aturan menerima nilai kolom + konteks, mengembalikan pesan error ("" bila benar).
  // konteks: { titip, tanggal, semuaJam, sekarang }
  const aturan = {
    nama: function (v) {
      v = v.trim();
      if (v.length < 3) return "Nama wajib diisi, minimal 3 huruf.";
      if (!/\p{L}/u.test(v)) return "Nama harus berisi huruf.";
      return "";
    },
    telepon: function (v) {
      if (v.trim() === "") return "Nomor WhatsApp wajib diisi.";
      return /^08[0-9]{8,11}$/.test(normalisasiTelepon(v)) ? "" : "Nomor WhatsApp harus diawali 08 dan berisi 10 sampai 13 angka.";
    },
    hewan: function (v) { return v.trim() === "" ? "Nama hewan wajib diisi." : ""; },
    jenis: function (v) { return v === "" ? "Pilih jenis hewan." : ""; },
    usia: function (v, k) {
      v = v.trim();
      if (v === "") return "Isi usia hewan dengan angka.";
      const bulan = Number(v) * (k && k.satuan === "bulan" ? 1 : 12);
      if (!/^\d{1,3}$/.test(v) || bulan > 360) return "Isi usia dengan angka bulat, paling tua 30 tahun (360 bulan).";
      return "";
    },
    "layanan-pilih": function (v) { return v === "" ? "Pilih salah satu layanan." : ""; },
    tanggal: function (v, k) {
      if (v === "") return k.titip ? "Pilih tanggal penitipan." : "Pilih tanggal kunjungan.";
      if (hariKe(v) === null) return "Pilih tanggal yang valid.";
      if (v < k.sekarang.tanggal) return "Tanggal tidak boleh sebelum hari ini.";
      if (hariKe(v) === 7) return "Klinik tutup pada hari Minggu. Pilih hari lain.";
      return "";
    },
    jam: function (v, k) {
      if (v === "") return k.titip ? "Pilih jam antar." : "Pilih jam kunjungan.";
      const hari = hariKe(k.tanggal);
      if (hari === null || hari === 7 || k.tanggal < k.sekarang.tanggal) return "";   // masalahnya ada di kolom tanggal
      if (jamUntukTanggal(k.tanggal, k.semuaJam, k.sekarang).indexOf(v) === -1) {
        return hari === 6 && v > JAM_TERAKHIR_SABTU
          ? "Hari Sabtu klinik buka sampai pukul 14:00. Pilih jam lebih awal."
          : "Jam ini sudah lewat. Pilih jam yang lebih akhir.";
      }
      return "";
    },
    ambil: function (v, k) {
      if (!k.titip) return "";
      if (v === "") return "Pilih tanggal dikembalikan.";
      if (hariKe(v) === null) return "Pilih tanggal yang valid.";
      if (k.tanggal !== "" && v <= k.tanggal) return "Tanggal dikembalikan harus setelah tanggal penitipan.";
      return "";
    },
    setuju: function (v) { return v === "1" ? "" : "Centang dulu untuk melanjutkan."; },
  };

  global.MochiValidasi = {
    aturan: aturan,
    // Urutan sama dengan urutan kolom di halaman (kolom salah paling atas yang diberi fokus)
    urutan: ["nama", "telepon", "hewan", "jenis", "usia", "layanan-pilih", "tanggal", "jam", "ambil", "setuju"],
    sekarangJakarta: sekarangJakarta, hariKe: hariKe, jamUntukTanggal: jamUntukTanggal, normalisasiTelepon: normalisasiTelepon,
  };
  if (typeof module !== "undefined") module.exports = global.MochiValidasi;   // agar bisa diuji dengan Node
})(typeof window !== "undefined" ? window : globalThis);
