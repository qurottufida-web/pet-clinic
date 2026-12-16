// ===== js/janji-form.js : formulir TAMBAH dan EDIT janji temu oleh admin (CRUD) =====
// Memakai aturan validasi yang sama dengan website publik (js/validasi.js) dan dialog dari js/form-dialog.js.
// Data: tambah -> POST api/janji_buat.php; edit -> POST api/janji_ubah.php. Keduanya divalidasi ulang di server.
(function () {
  "use strict";
  const V = window.MochiValidasi;
  const toast = MochiUI.toast;
  const data = JSON.parse(document.getElementById("data-janji-form").textContent);   // layanan, jam, jenis, status dari PHP
  const tokenCsrf = document.querySelector('meta[name="csrf-token"]').content;
  const huruf = MochiUI.huruf;

  let mode = "tambah";
  let awal = null;          // data janji yang sedang diedit
  let setelahSimpan = null;

  const layananPerId = {};
  data.layanan.forEach(function (l) { layananPerId[l.id] = l; });
  const titip = function (id) { return !!layananPerId[id] && layananPerId[id].perlu_ambil; };
  const konteks = function (s) { return { satuan: s.usia_satuan, titip: titip(s.layanan), tanggal: s.tanggal, semuaJam: data.jam, sekarang: V.sekarangJakarta() }; };
  // Saat edit dan jadwal TIDAK diubah, aturan tanggal/jam (Minggu, lampau) tidak diterapkan ulang, sama seperti di server
  const jadwalSama = function (s) { return mode === "ubah" && awal && s.tanggal === awal.tanggal && s.jam === awal.jam; };

  const dlg = MochiUI.formDialog({
    judul: "Tambah janji temu",
    labelSimpan: "Simpan janji",
    kolom: [
      { nama: "nama", label: "Nama pemilik", maxlength: 100, validasi: function (v) { return V.aturan.nama(v); } },
      { nama: "telepon", label: "Nomor WhatsApp", tipe: "tel", inputmode: "tel", placeholder: "0812-3456-7890", validasi: function (v) { return V.aturan.telepon(v); } },
      { nama: "hewan", label: "Nama hewan", maxlength: 60, validasi: function (v) { return V.aturan.hewan(v); } },
      { nama: "jenis", label: "Jenis hewan", tipe: "select", placeholder: "Pilih jenis", validasi: function (v) { return V.aturan.jenis(v); } },
      { nama: "usia", label: "Usia", tipe: "number", min: 0, max: 360, step: 1, inputmode: "numeric", validasi: function (v, s) { return V.aturan.usia(v, konteks(s)); } },
      { nama: "usia_satuan", label: "Satuan usia", tipe: "select", validasi: function () { return ""; } },
      { nama: "layanan", label: "Layanan", tipe: "select", placeholder: "Pilih layanan", validasi: function (v) { return V.aturan["layanan-pilih"](v); } },
      { nama: "tanggal", label: "Tanggal", tipe: "date", validasi: function (v, s) { return jadwalSama(s) ? "" : V.aturan.tanggal(v, konteks(s)); } },
      { nama: "jam", label: "Jam", tipe: "select", placeholder: "Pilih jam", validasi: function (v, s) { return jadwalSama(s) ? "" : V.aturan.jam(v, konteks(s)); } },
      { nama: "ambil", label: "Tanggal dikembalikan", tipe: "date", tampil: function (s) { return titip(s.layanan); }, validasi: function (v, s) { return V.aturan.ambil(v, konteks(s)); } },
      { nama: "status", label: "Status", tipe: "select", tampil: function () { return mode === "ubah"; }, validasi: function (v) { return v === "" ? "Pilih status." : ""; } },
      { nama: "biaya", label: "Biaya dibayar (Rp, tanpa titik)", tipe: "number", min: 0, step: 1, inputmode: "numeric", tampil: function (s) { return mode === "ubah" && s.status === "selesai"; }, validasi: function (v) { return v === "" || /^\d{1,9}$/.test(v) ? "" : "Isi angka tanpa titik."; } },
      { nama: "keluhan", label: "Catatan (opsional)", tipe: "textarea", maxlength: 200, lebar: "penuh" },
    ],
    // Interaksi: memilih tanggal mengubah pilihan jam (Minggu tutup, Sabtu sampai 13:00, jam yang lewat dinonaktifkan)
    saatUbah: function (nama, s, api) { if (nama === "tanggal" || nama === "layanan") aturJam(s, api); },
    saatBuka: function (s, api) { aturJam(s, api); },
    kirim: async function (s) {
      const body = {
        nama: s.nama, telepon: V.normalisasiTelepon(s.telepon), hewan: s.hewan, jenis: s.jenis, usia: s.usia, usia_satuan: s.usia_satuan, layanan: s.layanan,
        tanggal: s.tanggal, jam: s.jam, ambil: titip(s.layanan) ? s.ambil : "", keluhan: s.keluhan, setuju: true,
      };
      if (mode === "ubah") {
        body.id = awal.id; body.status = s.status; body.biaya = s.biaya;
        const hasil = await MochiAPI.minta("../api/janji_ubah.php", { method: "POST", body: body, csrf: tokenCsrf, timeout: 25000 });
        toast("Janji " + awal.kode + " diperbarui.", "sukses");
        if (setelahSimpan) setelahSimpan(hasil);
      } else {
        const hasil = await MochiAPI.minta("../api/janji_buat.php", { method: "POST", body: body, csrf: tokenCsrf, timeout: 25000 });
        toast("Janji " + hasil.kode + " ditambahkan.", "sukses");
        if (setelahSimpan) setelahSimpan(hasil);
      }
    },
  });

  dlg.setOpsi("usia_satuan", [{ nilai: "bulan", label: "bulan" }, { nilai: "tahun", label: "tahun" }]);
  dlg.setOpsi("jenis", data.jenis.map(function (j) { return { nilai: j, label: j }; }));
  dlg.setOpsi("layanan", data.layanan.map(function (l) { return { nilai: l.id, label: l.nama }; }));
  dlg.setOpsi("jam", data.jam.map(function (j) { return { nilai: j, label: j }; }));
  dlg.setOpsi("status", data.status.map(function (s) { return { nilai: s, label: huruf(s) }; }));

  function aturJam(s, api) {
    const sekarang = V.sekarangJakarta();
    const hari = V.hariKe(s.tanggal);
    let boleh = hari === null ? data.jam.slice() : V.jamUntukTanggal(s.tanggal, data.jam, sekarang);
    if (jadwalSama(s) && boleh.indexOf(awal.jam) === -1) boleh.push(awal.jam);
    api.setOpsi("jam", data.jam.map(function (j) { return { nilai: j, label: j, nonaktif: boleh.indexOf(j) === -1 }; }));
    let pesan = "";
    if (hari === 7) pesan = "Klinik tutup hari Minggu.";
    else if (hari === 6) pesan = "Hari Sabtu klinik buka sampai pukul 14:00 (jam terakhir 13:00).";
    api.setBantu("jam", pesan);
  }

  window.MochiJanjiForm = {
    tambah: function (cb) { mode = "tambah"; awal = null; setelahSimpan = cb; dlg.buka({ status: "baru", usia_satuan: "tahun" }, { judul: "Tambah janji temu" }); },
    ubah: function (j, cb) {
      mode = "ubah"; awal = j; setelahSimpan = cb;
      dlg.buka({
        nama: j.nama_pemilik, telepon: j.telepon, hewan: j.nama_hewan, jenis: j.jenis_hewan, usia: j.usia_bulan % 12 ? j.usia_bulan : j.usia_bulan / 12, usia_satuan: j.usia_bulan % 12 ? "bulan" : "tahun", layanan: j.layanan_id,
        tanggal: j.tanggal, jam: j.jam, ambil: j.tanggal_ambil || "", keluhan: j.catatan || "", status: j.status, biaya: j.biaya || "",
      }, { judul: "Edit janji " + j.kode });
    },
  };
})();
