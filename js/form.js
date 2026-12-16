// ===== js/form.js : interaksi halaman publik Mochi Pet Clinic (WEB-03) =====
// C1 Interaksi : menu HP, kolom penitipan, pilihan jam mengikuti tanggal, penghitung karakter
// C2 Validasi  : umpan balik saat pindah kolom + saat kirim (aturan ada di js/validasi.js)
// C3 Data      : formulir dikirim lewat Fetch API ke api/janji_buat.php, hasilnya tampil tanpa reload
// C4 Keadaan   : loading (tombol), error (banner + coba lagi), dan sukses (kartu hasil)
// Bila JavaScript mati, formulir tetap bisa dikirim lewat simpan.php (jalur cadangan WEB-02).

// ---- 1. Mengambil elemen yang akan dipakai ----
const form = document.getElementById("form-janji");
const keluhan = document.getElementById("keluhan");
const tanggal = document.getElementById("tanggal");
const jam = document.getElementById("jam");
const ambil = document.getElementById("ambil");
const grupAmbil = document.getElementById("grup-ambil");
const infoJam = document.getElementById("info-jam");
const tombolKirim = document.getElementById("tombol-kirim");
const banner = document.getElementById("banner-form");
const teksBanner = document.getElementById("teks-banner");
const tombolUlang = document.getElementById("coba-lagi");
const kartuHasil = document.getElementById("hasil");
const menuTombol = document.getElementById("menu-tombol");
const menuUtama = document.getElementById("menu-utama");
const V = window.MochiValidasi;
const semuaJam = Array.from(jam.options).map(function (o) { return o.value; }).filter(Boolean);   // sumber: PHP (JAM_PRAKTIK)

// ---- 2. Menu HP: buka dan tutup ----
function aturMenu(buka) {
  menuUtama.classList.toggle("terbuka", buka);
  menuTombol.setAttribute("aria-expanded", buka);
  menuTombol.setAttribute("aria-label", buka ? "Tutup menu" : "Buka menu");
  menuTombol.querySelector("use").setAttribute("href", buka ? "#i-tutup" : "#i-menu");
}
menuTombol.addEventListener("click", function () { aturMenu(!menuUtama.classList.contains("terbuka")); });
menuUtama.querySelectorAll("a").forEach(function (tautan) {
  tautan.addEventListener("click", function () { aturMenu(false); });
});

// ---- 3. Tanggal minimum = hari ini menurut zona Jakarta (sama dengan server) ----
tanggal.min = V.sekarangJakarta().tanggal;

// ---- 4. Penghitung karakter catatan ----
const jumlah = document.getElementById("jumlah");
keluhan.addEventListener("input", function () {
  jumlah.textContent = keluhan.value.length;
  jumlah.parentElement.classList.toggle("hampir", keluhan.value.length >= 180);
});

// ---- 5. Layanan Penitipan: tampilkan kolom "tanggal dikembalikan" ----
function layananDipilih() {
  const pilih = form.querySelector('input[name="layanan"]:checked');
  return pilih ? pilih.value : "";
}
function layananTitip() {
  const pilih = form.querySelector('input[name="layanan"]:checked');
  return !!pilih && pilih.dataset.titip === "1";
}

// Interaksi: memilih radio layanan MENGUBAH halaman tanpa reload. Kolom "dikembalikan" muncul/hilang
// (atribut hidden) dan teks label berganti. Keadaannya disimpan di DOM itu sendiri (radio yang checked).
function aturPenitipan() {
  const titip = layananTitip();
  grupAmbil.hidden = !titip;
  form.querySelector('label[for="tanggal"]').textContent = titip ? "Tanggal penitipan" : "Tanggal kunjungan";
  form.querySelector('label[for="jam"]').textContent = titip ? "Jam antar" : "Jam kunjungan";
  if (!titip) { ambil.value = ""; setError("ambil", ""); }
}
form.querySelectorAll('input[name="layanan"]').forEach(function (radio) {
  radio.addEventListener("change", function () { aturPenitipan(); periksaSatu("layanan-pilih"); periksaSatu("tanggal"); });
});

// Tombol "Pilih layanan ini" di kartu layanan: otomatis memilih radio yang sesuai
document.querySelectorAll("[data-layanan-id]").forEach(function (tautan) {
  tautan.addEventListener("click", function () {
    const radio = form.querySelector('input[name="layanan"][value="' + tautan.dataset.layananId + '"]');
    radio.checked = true;
    aturPenitipan();
    periksaSatu("layanan-pilih");
  });
});

// ---- 6. Pilihan jam mengikuti tanggal (Minggu tutup, Sabtu sampai 13:00, jam yang lewat dinonaktifkan) ----
// Interaksi: memilih tanggal mengubah daftar <option> jam secara langsung.
function aturJam() {
  const sekarang = V.sekarangJakarta();
  const hari = V.hariKe(tanggal.value);
  const boleh = hari === null ? semuaJam : V.jamUntukTanggal(tanggal.value, semuaJam, sekarang);

  Array.from(jam.options).forEach(function (opt) {
    if (opt.value) opt.disabled = boleh.indexOf(opt.value) === -1;
  });
  if (jam.value && boleh.indexOf(jam.value) === -1) jam.value = "";

  let pesan = "";
  if (hari === 7) pesan = "Klinik tutup hari Minggu.";
  else if (hari === 6) pesan = "Hari Sabtu klinik buka sampai pukul 14:00 (jam terakhir 13:00).";
  else if (hari !== null && boleh.length === 0) pesan = "Semua jam hari ini sudah lewat. Pilih tanggal lain.";
  infoJam.textContent = pesan;
}

tanggal.addEventListener("change", function () {
  ambil.min = tanggal.value || tanggal.min;
  aturJam();
  periksaSatu("tanggal");
  if (jam.value === "" && jam.getAttribute("aria-invalid") === "true") periksaSatu("jam");
  if (ambil.value) periksaSatu("ambil");
});

// ---- 7. Fungsi bantu tampilan error ----
// Menulis atau menghapus pesan error. Pesan kosong = kolom benar.
function setError(id, pesan) {
  const wadah = document.getElementById("err-" + id);
  if (!wadah) return;
  wadah.textContent = pesan;
  const kolom = document.getElementById(id);
  if (kolom && "value" in kolom) kolom.setAttribute("aria-invalid", pesan ? "true" : "false");
  const baris = wadah.closest(".baris");
  if (baris) {
    baris.classList.toggle("ada-error", !!pesan);
    baris.classList.toggle("sudah-benar", !pesan && baris.dataset.disentuh === "1");
  }
}

// Nilai sebuah kolom dalam bentuk teks (spasi di awal/akhir dibuang kecuali tanggal dll.)
function nilaiKolom(id) {
  if (id === "layanan-pilih") return layananDipilih();
  if (id === "setuju") return document.getElementById("setuju").checked ? "1" : "";
  return document.getElementById(id).value;
}
function konteks() {
  return { satuan: document.getElementById("usia-satuan").value, titip: layananTitip(), tanggal: tanggal.value, semuaJam: semuaJam, sekarang: V.sekarangJakarta() };
}

// Validasi: memeriksa SATU kolom lalu menampilkan hasilnya. Mengembalikan true bila benar.
function periksaSatu(id) {
  const wadah = document.getElementById("err-" + id);
  if (wadah) wadah.closest(".baris").dataset.disentuh = "1";
  const pesan = V.aturan[id](nilaiKolom(id), konteks());
  setError(id, pesan);
  return pesan === "";
}

// Validasi: memeriksa semua kolom sebelum kirim. Kolom salah paling atas diberi fokus.
function periksaForm() {
  let benar = true;
  let pertamaSalah = null;
  V.urutan.forEach(function (id) {
    if (!periksaSatu(id)) {
      benar = false;
      if (!pertamaSalah) pertamaSalah = id === "layanan-pilih" ? form.querySelector('input[name="layanan"]') : document.getElementById(id);
    }
  });
  if (pertamaSalah) pertamaSalah.focus();
  return benar;
}

// Umpan balik saat pengguna meninggalkan kolom (blur) dan koreksi langsung saat mengetik ulang
V.urutan.forEach(function (id) {
  if (id === "layanan-pilih" || id === "tanggal") return;   // radio dan tanggal sudah punya pemicu sendiri
  const kolom = document.getElementById(id);
  kolom.addEventListener("blur", function () { periksaSatu(id); });
  const peristiwa = kolom.tagName === "SELECT" || kolom.type === "checkbox" ? "change" : "input";
  kolom.addEventListener(peristiwa, function () {
    const baris = kolom.closest(".baris");
    if (baris.classList.contains("ada-error")) periksaSatu(id);   // hanya yang sedang salah dicek ulang saat mengetik
  });
});

document.getElementById("usia-satuan").addEventListener("change", function () { if (isi("usia") !== "") periksaSatu("usia"); });

// ---- 8. Kirim formulir lewat Fetch API (C3) dengan tiga keadaan (C4) ----
const tokenCsrf = form.querySelector('input[name="csrf"]').value;
let sedangKirim = false;

function ambilData() {
  return {
    nama: isi("nama"), telepon: V.normalisasiTelepon(isi("telepon")), hewan: isi("hewan"), jenis: isi("jenis"),
    usia: isi("usia"), usia_satuan: isi("usia-satuan"), layanan: layananDipilih(), tanggal: tanggal.value, jam: jam.value,
    ambil: layananTitip() ? ambil.value : "", keluhan: keluhan.value.trim(),
    setuju: document.getElementById("setuju").checked,
  };
}
function isi(id) { return document.getElementById(id).value.trim(); }

// Keadaan: memuat. Tombol dikunci (mencegah klik ganda), teksnya berganti, dan aria-busy memberi tahu pembaca layar.
function aturMemuat(memuat) {
  sedangKirim = memuat;
  tombolKirim.disabled = memuat;
  tombolKirim.classList.toggle("memuat", memuat);
  form.setAttribute("aria-busy", memuat);
  tombolKirim.querySelector(".teks-tombol").textContent = memuat ? "Mengirim…" : "Kirim janji temu";
}

// Keadaan: gagal. Banner muncul dengan pesan yang bisa dipahami dan tombol untuk mencoba lagi.
function tampilBanner(pesan, labelTombol, aksiTombol) {
  teksBanner.textContent = pesan;
  tombolUlang.textContent = labelTombol;
  tombolUlang.onclick = aksiTombol;
  banner.hidden = false;
  banner.scrollIntoView({ behavior: "smooth", block: "nearest" });
}
function sembunyikanBanner() { banner.hidden = true; }

// Data: Fetch API ke server. Alurnya: klik kirim -> validasi klien -> fetch POST JSON -> PHP validasi ulang
// + simpan ke MySQL -> balasan JSON -> halaman berubah (kartu sukses / pesan error) tanpa reload.
async function kirimJanji() {
  if (sedangKirim) return;
  sembunyikanBanner();
  aturMemuat(true);
  try {
    const data = await MochiAPI.minta("api/janji_buat.php", { method: "POST", body: ambilData(), csrf: tokenCsrf, timeout: 25000 });
    tampilSukses(data);
  } catch (err) {
    tanganiGagal(err);
  } finally {
    aturMemuat(false);
  }
}

// Keadaan: gagal. Memetakan jenis error ke tampilan yang sesuai.
function tanganiGagal(err) {
  const petaKolom = { layanan: "layanan-pilih" };
  const bisaDipetakan = Object.keys(err.fields || {}).filter(function (k) { return document.getElementById("err-" + (petaKolom[k] || k)); });

  if ((err.jenis === "validasi" || err.jenis === "konflik") && bisaDipetakan.length) {
    // Server menolak isian (validasi ulang di server): tampilkan pesan di kolom yang bersangkutan
    bisaDipetakan.forEach(function (k) {
      const id = petaKolom[k] || k;
      document.getElementById("err-" + id).closest(".baris").dataset.disentuh = "1";
      setError(id, err.fields[k]);
    });
    const pertama = petaKolom[bisaDipetakan[0]] || bisaDipetakan[0];
    const el = pertama === "layanan-pilih" ? form.querySelector('input[name="layanan"]') : document.getElementById(pertama);
    if (el) el.focus();
  } else if (err.jenis === "sesi") {
    tampilBanner(err.message, "Muat ulang halaman", function () { location.reload(); });
  } else {
    tampilBanner(err.message, "Coba lagi", kirimJanji);   // jaringan, timeout, server, respons tidak valid
  }
}

// Hasil ditampilkan pada antarmuka: formulir diganti kartu ringkasan, tanpa pindah halaman
function tampilSukses(data) {
  const r = data.ringkasan;
  const baris = [["Pemilik", r.pemilik], ["WhatsApp", r.whatsapp], ["Hewan", r.hewan], ["Layanan", r.layanan]];
  if (r.titip) { baris.push(["Dititipkan", r.tanggal + ", pukul " + r.jam]); baris.push(["Dikembalikan", r.tanggal_ambil]); }
  else baris.push(["Jadwal", r.tanggal + ", pukul " + r.jam]);
  baris.push(["Status", "Menunggu konfirmasi"]);

  document.getElementById("hasil-kode").textContent = data.kode;
  const dl = document.getElementById("hasil-ringkasan");
  dl.replaceChildren();
  baris.forEach(function (b) {
    const dt = document.createElement("dt"); dt.textContent = b[0];
    const dd = document.createElement("dd"); dd.textContent = b[1];   // textContent: aman dari XSS
    dl.append(dt, dd);
  });

  form.hidden = true;
  document.getElementById("judul-janji").hidden = true;   // judul formulir disembunyikan saat kartu hasil tampil
  kartuHasil.hidden = false;
  kartuHasil.classList.remove("masuk"); void kartuHasil.offsetWidth; kartuHasil.classList.add("masuk");
  const judul = kartuHasil.querySelector("h2");
  judul.focus();
  kartuHasil.scrollIntoView({ behavior: "smooth", block: "center" });
}

// Tombol "Buat janji lain": kembali ke formulir kosong
document.getElementById("janji-lagi").addEventListener("click", function () {
  form.reset();
  V.urutan.forEach(function (id) { setError(id, ""); const b = document.getElementById("err-" + id); if (b) { b.closest(".baris").dataset.disentuh = "0"; b.closest(".baris").classList.remove("sudah-benar"); } });
  aturPenitipan(); aturJam();
  jumlah.textContent = "0";
  kartuHasil.hidden = true;
  form.hidden = false;
  document.getElementById("judul-janji").hidden = false;
  document.getElementById("nama").focus();
});

// Interaksi: submit ditahan dulu (preventDefault). Hanya isian yang lolos validasi yang dikirim ke server.
form.addEventListener("submit", function (e) {
  e.preventDefault();
  if (sedangKirim) return;
  if (periksaForm()) kirimJanji();
});

// ---- 9. Keadaan awal halaman (mis. setelah error dari simpan.php versi tanpa JavaScript) ----
aturPenitipan();
aturJam();
jumlah.textContent = keluhan.value.length;
if (tanggal.value) ambil.min = tanggal.value;
