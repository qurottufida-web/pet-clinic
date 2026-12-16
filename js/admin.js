// ===== js/admin.js : dashboard admin Mochi Pet Clinic (WEB-03) =====
// C1 Interaksi : klik chip status / mengetik pencarian / ganti status mengubah tampilan tanpa reload
// C3 Data      : daftar diambil dari api/janji_daftar.php, status diubah lewat api/janji_status.php,
//                hapus lewat api/janji_hapus.php (semuanya Fetch API + JSON, data nyata dari MySQL)
// C4 Keadaan   : loading (skeleton), kosong, error (+ coba lagi), dan umpan balik toast

const area = document.getElementById("daftar-janji");
const kolomCari = document.getElementById("cari");
const chipChip = Array.from(document.querySelectorAll(".chip[data-status]"));
const tokenCsrf = document.querySelector('meta[name="csrf-token"]').content;
const kurangGerak = MochiUI.kurangGerak;
const pakaiSheets = JSON.parse(document.getElementById("data-janji-form").textContent).sheets;   // kolom Sheets hanya bila sudah diatur

let filterStatus = "";      // keadaan filter disimpan di variabel ini, lalu ditampilkan lewat chip
let kataCari = "";
let nomorPermintaan = 0;    // untuk mengabaikan balasan lama bila pengguna sudah mengubah filter lagi
let kontrolPermintaan = null;
let adaTabel = false;

// Pembantu bersama (el, ikon, huruf, toast, hitung, setBadge) ada di js/shell.js
const { el, ikon, huruf, toast, hitung, setBadge } = MochiUI;

// ---- Angka ringkasan: berubah halus ke nilai baru, dan lencana lonceng ikut diperbarui ----
function isiStatistik(s) {
  Object.keys(s).forEach(function (k) {
    const node = document.querySelector('[data-stat="' + k + '"]');
    if (node) hitung(node, s[k]);
  });
  if (typeof s.baru === "number") setBadge(s.baru);
}

// ===== Keadaan area daftar (C4) =====
function setArea(isi, memuat) {
  area.setAttribute("aria-busy", memuat ? "true" : "false");
  area.replaceChildren(isi);
  area.classList.remove("sedang-memuat");
}

// Keadaan: memuat. Kerangka (skeleton) bentuknya meniru baris tabel supaya halaman tidak "loncat".
function tampilLoading() {
  area.setAttribute("aria-busy", "true");
  if (adaTabel) { area.classList.add("sedang-memuat"); return; }   // tabel lama tetap tampak redup selama menunggu
  const rangka = el("div", { kelas: "skeleton", role: "status", "aria-label": "Memuat daftar janji" });
  for (let i = 0; i < 5; i++) {
    rangka.append(el("div", { kelas: "skeleton-baris" }, [
      el("span", { kelas: "skeleton-blok lebar" }), el("span", { kelas: "skeleton-blok" }),
      el("span", { kelas: "skeleton-blok" }), el("span", { kelas: "skeleton-blok pendek" }),
    ]));
  }
  rangka.append(el("span", { kelas: "sr-saja", teks: "Memuat daftar janji…" }));
  setArea(rangka, true);
}

// Keadaan: kosong. Pesannya berbeda bila kosong karena filter atau memang belum ada data.
function tampilKosong() {
  adaTabel = false;
  const difilter = filterStatus !== "" || kataCari !== "";
  const kotak = el("div", { kelas: "keadaan keadaan-kosong" }, [
    el("span", { kelas: "keadaan-ikon" }, [ikon("i-kotak")]),
    el("h2", { teks: difilter ? "Tidak ada janji yang cocok" : "Belum ada janji masuk" }),
    el("p", { teks: difilter ? "Coba kata kunci lain atau tampilkan semua status." : "Janji temu dari pemilik hewan akan muncul di sini." }),
  ]);
  if (difilter) {
    const b = el("button", { type: "button", kelas: "tombol tombol-garis" }, [ikon("i-ulang"), document.createTextNode(" Hapus filter")]);
    b.addEventListener("click", function () { kolomCari.value = ""; kataCari = ""; aturChip(""); muat(); });
    kotak.append(b);
  }
  setArea(kotak, false);
}

// Keadaan: error. Judul disesuaikan jenis masalahnya, dan ada tombol untuk mencoba lagi.
function tampilGalat(err) {
  adaTabel = false;
  const judul = {
    jaringan: "Tidak bisa terhubung ke server", timeout: "Server terlalu lama membalas",
    server: "Server sedang bermasalah", "respons-tidak-valid": "Balasan server tidak dikenali", sesi: "Sesi admin berakhir",
  }[err.jenis] || "Daftar janji gagal dimuat";
  const kotak = el("div", { kelas: "keadaan keadaan-galat", role: "alert" }, [
    el("span", { kelas: "keadaan-ikon" }, [ikon("i-awas")]),
    el("h2", { teks: judul }),
    el("p", { teks: err.message }),
  ]);
  if (err.jenis === "sesi") {
    kotak.append(el("a", { kelas: "tombol", href: "login.php", teks: "Masuk lagi" }));
  } else {
    const b = el("button", { type: "button", kelas: "tombol" }, [ikon("i-ulang"), document.createTextNode(" Coba lagi")]);
    b.addEventListener("click", function () { muat(); });
    kotak.append(b);
  }
  setArea(kotak, false);
}

// ===== Mengambil data dari server (C3) =====
// Data: setiap perubahan filter meminta data baru ke server (bukan menyaring di browser), karena database
// adalah sumber kebenaran. Permintaan lama dibatalkan (AbortController) supaya balasan yang terlambat
// tidak menimpa hasil filter yang lebih baru.
async function muat() {
  if (kontrolPermintaan) kontrolPermintaan.abort();
  kontrolPermintaan = new AbortController();
  const nomor = ++nomorPermintaan;
  tampilLoading();

  const params = new URLSearchParams();
  if (filterStatus) params.set("status", filterStatus);
  if (kataCari) params.set("q", kataCari);
  try {
    const data = await MochiAPI.minta("../api/janji_daftar.php?" + params.toString(), { signal: kontrolPermintaan.signal });
    if (nomor !== nomorPermintaan) return;
    isiStatistik(data.statistik);
    if (data.janji.length === 0) tampilKosong();
    else tampilTabel(data.janji);
  } catch (err) {
    if (err.jenis === "dibatalkan" || nomor !== nomorPermintaan) return;
    tampilGalat(err);
  }
}

// ===== Tabel =====
function tampilTabel(daftar) {
  adaTabel = true;
  const thead = el("thead", {}, [el("tr", {}, ["Kode", "Pemilik", "Hewan", "Layanan", "Jadwal", "Status", "Sheets", "Aksi"].filter(function (h) { return h !== "Sheets" || pakaiSheets; }).map(function (h) { return el("th", { teks: h }); }))]);
  const tbody = el("tbody");
  daftar.forEach(function (j, i) {
    const baris = buatBaris(j);
    baris.style.setProperty("--urutan", Math.min(i, 12));
    tbody.append(baris);
  });
  const tabel = el("table", { kelas: "janji" }, [thead, tbody]);
  const jumlah = el("p", { kelas: "jumlah-hasil", teks: daftar.length + " janji" + (daftar.length >= 200 ? " (200 terbaru)" : "") });
  setArea(el("div", {}, [jumlah, el("div", { kelas: "gulir-x" }, [tabel])]), false);
}

function sel(label, anak) { return el("td", { "data-label": label }, anak); }
function kecil(teks) { return el("small", { teks: teks }); }

function buatBaris(j) {
  const tr = el("tr", { "data-id": j.id });
  const wa = el("a", { href: "https://wa.me/62" + encodeURIComponent(j.telepon.slice(1)), target: "_blank", rel: "noopener", teks: j.telepon });
  const lencana = el("span", { kelas: "lencana status-" + j.status, teks: huruf(j.status) });
  lencana.dataset.lencana = "";

  const pilih = el("select", { "aria-label": "Ubah status " + j.kode });
  ["baru", "dikonfirmasi", "selesai", "batal"].forEach(function (s) {
    const o = el("option", { value: s, teks: huruf(s) });
    if (s === j.status) o.selected = true;
    pilih.append(o);
  });
  const simpan = el("button", { type: "button", kelas: "tombol-kecil" }, [el("span", { kelas: "teks-simpan", teks: "Simpan" })]);
  const edit = el("button", { type: "button", kelas: "tombol-kecil tombol-lembut", "aria-label": "Edit " + j.kode, title: "Edit janji" }, [ikon("i-edit")]);
  const hapus = el("button", { type: "button", kelas: "tombol-kecil tombol-bahaya", "aria-label": "Hapus " + j.kode, title: "Hapus janji" }, [ikon("i-hapus")]);

  simpan.addEventListener("click", function () { ubahStatus(j, tr, pilih, simpan); });
  // Edit: membuka formulir (js/janji-form.js); setelah tersimpan, daftar dimuat ulang dari server
  edit.addEventListener("click", function () { MochiJanjiForm.ubah(j, function () { muat(); }); });
  hapus.addEventListener("click", function () { mintaHapus(j, tr); });

  tr.append(
    sel("Kode", [document.createTextNode(j.kode)]),
    sel("Pemilik", [el("span", {}, [document.createTextNode(j.nama_pemilik), el("small", {}, [wa])])]),
    sel("Hewan", [el("span", {}, [document.createTextNode(j.nama_hewan), kecil(j.jenis_hewan + ", " + j.usia_label)])]),
    sel("Layanan", [document.createTextNode(j.layanan)]),
    sel("Jadwal", [el("span", {}, [document.createTextNode(j.tanggal_label + ", " + j.jam), j.perlu_ambil ? kecil("Kembali " + j.tanggal_ambil_label) : null])]),
    sel("Status", [lencana]),
    ...(pakaiSheets ? [sel("Sheets", [el("span", { kelas: j.dikirim_sheets ? "sheet-ok" : "sheet-gagal", teks: j.dikirim_sheets ? "Terkirim" : "Belum" })])] : []),
    sel("Aksi", [el("div", { kelas: "aksi" }, [pilih, simpan, edit, hapus])])
  );
  return tr;
}

// Baris dihapus dari tampilan dengan animasi singkat; bila tabel jadi kosong, tampilkan keadaan kosong
function lepasBaris(tr) {
  const selesai = function () {
    tr.remove();
    if (!area.querySelector("tbody tr")) tampilKosong();
    else {
      const n = area.querySelectorAll("tbody tr").length;
      const p = area.querySelector(".jumlah-hasil"); if (p) p.textContent = n + " janji";
    }
  };
  if (kurangGerak) return selesai();
  tr.classList.add("keluar");
  setTimeout(selesai, 350);
}

// ===== Mengubah status (C1 + C3) =====
// Interaksi + Data: tampilan baris (lencana) baru berubah SETELAH server membalas sukses. Selama menunggu,
// tombol dikunci dan memutar; bila gagal, pilihan dikembalikan ke status lama supaya layar jujur dengan database.
async function ubahStatus(j, tr, pilih, tombol) {
  const baru = pilih.value;
  if (baru === j.status) { toast("Status tidak berubah.", "info"); return; }

  tombol.disabled = true; pilih.disabled = true;
  tombol.classList.add("memuat");
  try {
    const data = await MochiAPI.minta("../api/janji_status.php", { method: "POST", body: { id: j.id, status: baru }, csrf: tokenCsrf });
    j.status = data.status;
    const lencana = tr.querySelector("[data-lencana]");
    lencana.className = "lencana status-" + j.status;
    lencana.textContent = huruf(j.status);
    tr.classList.remove("menyala"); void tr.offsetWidth; tr.classList.add("menyala");
    isiStatistik(data.statistik);
    // Baru selesai tetapi belum ada biaya: buka formulir supaya omset tercatat
    if (j.status === "selesai" && !j.biaya) MochiJanjiForm.ubah(j, function () { muat(); });
    toast("Status " + j.kode + " diubah menjadi " + j.status + ".", "sukses");
    if (filterStatus !== "" && j.status !== filterStatus) setTimeout(function () { lepasBaris(tr); }, kurangGerak ? 0 : 700);
  } catch (err) {
    pilih.value = j.status;
    if (err.jenis === "sesi") tampilGalat(err);
    else if (err.jenis === "tidak-ditemukan") { toast(err.message, "galat"); muat(); }
    else toast("Gagal mengubah status: " + err.message, "galat", { label: "Coba lagi", fn: function () { pilih.value = baru; ubahStatus(j, tr, pilih, tombol); } });
  } finally {
    tombol.disabled = false; pilih.disabled = false;
    tombol.classList.remove("memuat");
  }
}

// ===== Menghapus (dengan dialog konfirmasi) =====
const dialog = document.getElementById("dialog-hapus");
let sasaranHapus = null;

function mintaHapus(j, tr) {
  sasaranHapus = { j: j, tr: tr };
  document.getElementById("teks-hapus").textContent = "Janji " + j.kode + " atas nama " + j.nama_pemilik + " akan dihapus dan tidak bisa dikembalikan.";
  if (typeof dialog.showModal === "function") dialog.showModal();
  else if (window.confirm("Hapus janji " + j.kode + "? Data tidak bisa dikembalikan.")) lakukanHapus();   // browser lama
}
dialog.addEventListener("close", function () {
  if (dialog.returnValue === "hapus") lakukanHapus();
  dialog.returnValue = "";
});

async function lakukanHapus() {
  const s = sasaranHapus; if (!s) return;
  s.tr.classList.add("sedang-hapus");
  try {
    const data = await MochiAPI.minta("../api/janji_hapus.php", { method: "POST", body: { id: s.j.id }, csrf: tokenCsrf });
    isiStatistik(data.statistik);
    toast("Janji " + s.j.kode + " dihapus.", "sukses");
    lepasBaris(s.tr);
  } catch (err) {
    s.tr.classList.remove("sedang-hapus");
    if (err.jenis === "sesi") tampilGalat(err);
    else if (err.jenis === "tidak-ditemukan") { toast(err.message, "galat"); muat(); }
    else toast("Gagal menghapus: " + err.message, "galat", { label: "Coba lagi", fn: lakukanHapus });
  }
}

// ===== Filter: chip status + pencarian (C1) =====
function aturChip(status) {
  filterStatus = status;
  chipChip.forEach(function (c) {
    const aktif = c.dataset.status === status;
    c.classList.toggle("aktif", aktif);
    c.setAttribute("aria-pressed", aktif);
  });
}
chipChip.forEach(function (c) {
  c.addEventListener("click", function () { aturChip(c.dataset.status); muat(); });
});

let pewaktuCari = null;   // debounce: tunggu pengguna berhenti mengetik 350 ms agar tidak membanjiri server
kolomCari.addEventListener("input", function () {
  clearTimeout(pewaktuCari);
  pewaktuCari = setTimeout(function () {
    const baru = kolomCari.value.trim();
    if (baru !== kataCari) { kataCari = baru; muat(); }
  }, 350);
});

const segarkan = document.getElementById("segarkan");
if (segarkan) segarkan.addEventListener("click", function () { muat(); });

// ---- Mulai: baca filter dari alamat (mis. janji.php?status=baru dari ikon lonceng), lalu ambil data pertama kali ----
(function () {
  const params = new URLSearchParams(window.location.search);
  const status = params.get("status") || "";
  if (chipChip.some(function (c) { return c.dataset.status === status; })) aturChip(status);
  const q = (params.get("q") || "").trim().slice(0, 60);
  if (q) { kolomCari.value = q; kataCari = q; }
})();
muat();

// Tambah janji (CRUD: Create). Dari dashboard dibuka lewat janji.php?tambah=1
document.getElementById("tambah-janji").addEventListener("click", function () { MochiJanjiForm.tambah(function () { muat(); }); });
if (new URLSearchParams(window.location.search).get("tambah") === "1") MochiJanjiForm.tambah(function () { muat(); });
