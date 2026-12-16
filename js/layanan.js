// ===== js/layanan.js : halaman Layanan dan harga (CRUD lengkap) =====
// C (Create/Read/Update/Delete): tambah, ubah, hapus LAYANAN dan item HARGA, semuanya lewat Fetch API + JSON ke MySQL.
// C3 Data    : daftar dari api/layanan_daftar.php; simpan/ubah/hapus lewat api/layanan_*.php dan api/harga_*.php
// C4 Keadaan : skeleton saat memuat, empty state bila belum ada layanan, error + "Coba lagi", toast untuk hasil tindakan
const { el, ikon, toast, formDialog, konfirmasi } = MochiUI;
const area = document.getElementById("daftar-layanan");
const tokenCsrf = document.querySelector('meta[name="csrf-token"]').content;
const rupiah = function (n) { return "Rp " + Number(n).toLocaleString("id-ID"); };

const LABEL_IKON = { "i-steto": "Stetoskop", "i-vaksin": "Vaksin", "i-gunting": "Gunting", "i-rumah": "Rumah", "i-paw": "Cakar", "i-heart": "Hati" };
const LABEL_WARNA = { rose: "Rose", lilac: "Lilac", aqua: "Aqua", peach: "Peach" };
let kontrol = null, nomor = 0;

// ---- Formulir: layanan ----
const formLayanan = formDialog({
  judul: "Tambah layanan",
  labelSimpan: "Simpan layanan",
  kolom: [
    { nama: "nama", label: "Nama layanan", maxlength: 50, lebar: "penuh", validasi: function (v) { return v.length < 3 ? "Nama layanan minimal 3 karakter." : ""; } },
    { nama: "deskripsi", label: "Deskripsi singkat", tipe: "textarea", maxlength: 200, lebar: "penuh", validasi: function (v) { return v.length < 5 ? "Deskripsi minimal 5 karakter." : ""; } },
    { nama: "ikon", label: "Ikon", tipe: "select", placeholder: "Pilih ikon", validasi: function (v) { return v === "" ? "Pilih ikon." : ""; } },
    { nama: "warna", label: "Warna ikon di website", tipe: "select", placeholder: "Pilih warna", validasi: function (v) { return v === "" ? "Pilih warna." : ""; } },
    { nama: "perlu_ambil", label: "Layanan penitipan (butuh tanggal dikembalikan)", tipe: "checkbox", lebar: "penuh" },
  ],
  kirim: async function (s) {
    const body = { nama: s.nama, deskripsi: s.deskripsi, ikon: s.ikon, warna: s.warna, perlu_ambil: s.perlu_ambil };
    if (layananDiedit) body.id = layananDiedit.id;
    await MochiAPI.minta("../api/layanan_simpan.php", { method: "POST", body: body, csrf: tokenCsrf });
    toast(layananDiedit ? "Layanan diperbarui." : "Layanan ditambahkan.", "sukses");
    muat(true);
  },
});
formLayanan.setOpsi("ikon", Object.keys(LABEL_IKON).map(function (k) { return { nilai: k, label: LABEL_IKON[k] }; }));
formLayanan.setOpsi("warna", Object.keys(LABEL_WARNA).map(function (k) { return { nilai: k, label: LABEL_WARNA[k] }; }));
let layananDiedit = null;

// ---- Formulir: harga ----
const formHarga = formDialog({
  judul: "Tambah harga",
  labelSimpan: "Simpan harga",
  kolom: [
    { nama: "nama_item", label: "Nama item", maxlength: 80, lebar: "penuh", placeholder: "mis. Vaksin rabies", validasi: function (v) { return v.length < 2 ? "Nama item minimal 2 karakter." : ""; } },
    { nama: "harga", label: "Harga (Rp)", tipe: "number", min: 0, max: 100000000, step: 1, inputmode: "numeric", lebar: "penuh", placeholder: "mis. 120000",
      validasi: function (v) { return /^\d+$/.test(v) && Number(v) <= 100000000 ? "" : "Harga berupa angka bulat 0 sampai 100.000.000 (tanpa titik)."; } },
  ],
  kirim: async function (s) {
    const body = { nama_item: s.nama_item, harga: s.harga };
    if (hargaDiedit) body.id = hargaDiedit.id; else body.layanan_id = layananTujuan.id;
    await MochiAPI.minta("../api/harga_simpan.php", { method: "POST", body: body, csrf: tokenCsrf });
    toast(hargaDiedit ? "Harga diperbarui." : "Harga ditambahkan.", "sukses");
    muat(true);
  },
});
let hargaDiedit = null, layananTujuan = null;

function tambahLayanan() { layananDiedit = null; formLayanan.buka({ ikon: "", warna: "" }, { judul: "Tambah layanan" }); }
function ubahLayanan(l) { layananDiedit = l; formLayanan.buka({ nama: l.nama, deskripsi: l.deskripsi, ikon: l.ikon, warna: l.warna, perlu_ambil: l.perlu_ambil }, { judul: "Edit layanan" }); }
function tambahHarga(l) { hargaDiedit = null; layananTujuan = l; formHarga.buka({}, { judul: "Tambah harga: " + l.nama }); }
function ubahHarga(l, h) { hargaDiedit = h; layananTujuan = l; formHarga.buka({ nama_item: h.nama_item, harga: h.harga }, { judul: "Edit harga: " + l.nama }); }

// ---- Hapus (dengan konfirmasi) ----
async function aksiHapus(url, id, judul, teks, pesanBerhasil) {
  if (!(await konfirmasi({ judul: judul, teks: teks }))) return;
  try {
    await MochiAPI.minta(url, { method: "POST", body: { id: id }, csrf: tokenCsrf });
    toast(pesanBerhasil, "sukses");
    muat(true);
  } catch (err) {
    if (err.jenis === "sesi") tampilGalat(err);
    else if (err.jenis === "tidak-ditemukan") { toast(err.message, "galat"); muat(true); }
    else toast(err.message, "galat", err.jenis === "konflik" ? null : { label: "Coba lagi", fn: function () { aksiHapus(url, id, judul, teks, pesanBerhasil); } });
  }
}

// ---- Keadaan: memuat, kosong, gagal ----
function setArea(isi, memuat) { area.setAttribute("aria-busy", memuat ? "true" : "false"); area.replaceChildren(isi); }
function tampilLoading() {
  const g = el("div", { kelas: "grid-layanan", role: "status", "aria-label": "Memuat layanan" });
  for (let i = 0; i < 3; i++) g.append(el("div", { kelas: "kartu-panel rangka-kartu" }, [el("span", { kelas: "skeleton-blok lebar" }), el("span", { kelas: "skeleton-blok" }), el("span", { kelas: "skeleton-blok" }), el("span", { kelas: "skeleton-blok pendek" })]));
  g.append(el("span", { kelas: "sr-saja", teks: "Memuat layanan…" }));
  setArea(g, true);
}
function tampilKosong() {
  const b = el("button", { type: "button", kelas: "tombol" }, [ikon("i-tambah"), document.createTextNode(" Tambah layanan pertama")]);
  b.addEventListener("click", tambahLayanan);
  setArea(el("div", { kelas: "keadaan keadaan-kosong" }, [el("span", { kelas: "keadaan-ikon" }, [ikon("i-kotak")]), el("h2", { teks: "Belum ada layanan" }), el("p", { teks: "Tambahkan layanan agar tampil di website dan bisa dipilih saat membuat janji." }), b]), false);
}
function tampilGalat(err) {
  const judul = { jaringan: "Tidak bisa terhubung ke server", timeout: "Server terlalu lama membalas", server: "Server sedang bermasalah", "respons-tidak-valid": "Balasan server tidak dikenali", sesi: "Sesi admin berakhir" }[err.jenis] || "Layanan gagal dimuat";
  const kotak = el("div", { kelas: "keadaan keadaan-galat", role: "alert" }, [el("span", { kelas: "keadaan-ikon" }, [ikon("i-awas")]), el("h2", { teks: judul }), el("p", { teks: err.message })]);
  if (err.jenis === "sesi") kotak.append(el("a", { kelas: "tombol", href: "login.php", teks: "Masuk lagi" }));
  else { const b = el("button", { type: "button", kelas: "tombol" }, [ikon("i-ulang"), document.createTextNode(" Coba lagi")]); b.addEventListener("click", function () { muat(false); }); kotak.append(b); }
  setArea(kotak, false);
}

// ---- Data: mengambil daftar dari server ----
async function muat(diam) {
  if (kontrol) kontrol.abort();
  kontrol = new AbortController();
  const n = ++nomor;
  if (!diam) tampilLoading();
  try {
    const data = await MochiAPI.minta("../api/layanan_daftar.php", { signal: kontrol.signal });
    if (n !== nomor) return;
    if (data.layanan.length === 0) tampilKosong(); else tampilKartu(data.layanan);
  } catch (err) {
    if (err.jenis === "dibatalkan" || n !== nomor) return;
    tampilGalat(err);
  }
}

function tombolIkon(ikonId, label, kelas, aksi) {
  const b = el("button", { type: "button", kelas: "tombol-kecil " + kelas, "aria-label": label, title: label }, [ikon(ikonId)]);
  b.addEventListener("click", aksi);
  return b;
}

function kartuLayanan(l) {
  const meta = el("div", { kelas: "meta-layanan" }, [el("span", { kelas: "lencana", teks: l.jumlah_janji + " janji" }), l.perlu_ambil ? el("span", { kelas: "lencana", teks: "Penitipan" }) : null]);
  const daftar = el("ul", { kelas: "daftar-harga" });
  if (l.harga.length === 0) daftar.append(el("li", { kelas: "kosong-harga", teks: "Belum ada harga. Tambahkan item harga di bawah." }));
  l.harga.forEach(function (h) {
    daftar.append(el("li", {}, [
      el("span", { kelas: "nama-item", teks: h.nama_item }), el("strong", { teks: rupiah(h.harga) }),
      tombolIkon("i-edit", "Edit harga " + h.nama_item, "tombol-lembut", function () { ubahHarga(l, h); }),
      tombolIkon("i-hapus", "Hapus harga " + h.nama_item, "tombol-bahaya", function () { aksiHapus("../api/harga_hapus.php", h.id, "Hapus harga ini?", h.nama_item + " (" + rupiah(h.harga) + ") akan dihapus dari layanan " + l.nama + ".", "Harga dihapus."); }),
    ]));
  });
  const tbHarga = el("button", { type: "button", kelas: "tombol-kecil tombol-lembut" }, [ikon("i-tambah"), document.createTextNode(" Tambah harga")]);
  tbHarga.addEventListener("click", function () { tambahHarga(l); });
  const tbEdit = el("button", { type: "button", kelas: "tombol-kecil tombol-lembut" }, [ikon("i-edit"), document.createTextNode(" Edit")]);
  tbEdit.addEventListener("click", function () { ubahLayanan(l); });
  const tbHapus = el("button", { type: "button", kelas: "tombol-kecil tombol-bahaya" }, [ikon("i-hapus"), document.createTextNode(" Hapus")]);
  tbHapus.addEventListener("click", function () { aksiHapus("../api/layanan_hapus.php", l.id, "Hapus layanan " + l.nama + "?", "Layanan beserta semua harganya akan dihapus dan hilang dari website. Layanan yang sudah dipakai janji temu tidak bisa dihapus.", "Layanan dihapus."); });
  return el("article", { kelas: "kartu-panel", "data-id": l.id }, [
    el("header", { kelas: "panel-kepala" }, [el("span", { kelas: "ikon-bulat lilac" }, [ikon(l.ikon)]), el("div", {}, [el("h2", { teks: l.nama }), el("p", { teks: l.deskripsi })])]),
    meta, daftar,
    el("div", { kelas: "aksi-kartu" }, [tbHarga, tbEdit, tbHapus]),
  ]);
}

function tampilKartu(daftar) {
  const g = el("div", { kelas: "grid-layanan" });
  daftar.forEach(function (l) { g.append(kartuLayanan(l)); });
  setArea(g, false);
}

document.getElementById("tambah-layanan").addEventListener("click", tambahLayanan);
muat(false);
