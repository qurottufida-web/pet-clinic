// ===== JavaScript Mochi Pet Clinic =====
// Bagian 1-2: menu HP (C3)
// Bagian 3-9: formulir dan validasi (C4). Pengiriman ke database dikerjakan PHP (simpan.php).

// ---- 1. Mengambil elemen yang akan dipakai ----
const form = document.getElementById("form-janji");
const keluhan = document.getElementById("keluhan");
const tanggal = document.getElementById("tanggal");
const ambil = document.getElementById("ambil");
const grupAmbil = document.getElementById("grup-ambil");
const menuTombol = document.getElementById("menu-tombol");
const menuUtama = document.getElementById("menu-utama");

// ---- 2. Menu HP: buka dan tutup ----
function aturMenu(buka) {
  menuUtama.classList.toggle("terbuka", buka);
  menuTombol.setAttribute("aria-expanded", buka);
  menuTombol.setAttribute("aria-label", buka ? "Tutup menu" : "Buka menu");
  menuTombol.querySelector("use").setAttribute("href", buka ? "#i-tutup" : "#i-menu");
}
menuTombol.addEventListener("click", function () {
  aturMenu(!menuUtama.classList.contains("terbuka"));
});
menuUtama.querySelectorAll("a").forEach(function (tautan) {
  tautan.addEventListener("click", function () { aturMenu(false); });
});

// ---- 3. Tanggal tidak boleh sebelum hari ini (format YYYY-MM-DD) ----
const hariIni = new Date().toISOString().slice(0, 10);
tanggal.min = hariIni;

// Mengubah 2026-12-03 menjadi "3 Desember 2026"
function formatTanggal(nilai) {
  return new Date(nilai).toLocaleDateString("id-ID", { day: "numeric", month: "long", year: "numeric", timeZone: "UTC" });
}

// ---- 4. Penghitung karakter catatan ----
keluhan.addEventListener("input", function () {
  document.getElementById("jumlah").textContent = keluhan.value.length;
});

// ---- 5. Layanan Penitipan: tampilkan kolom "tanggal dikembalikan" ----
function layananDipilih() {
  const pilih = form.querySelector('input[name="layanan"]:checked');
  return pilih ? pilih.value : "";   // berisi id layanan, atau "" bila belum memilih
}
function layananTitip() {
  const pilih = form.querySelector('input[name="layanan"]:checked');
  return !!pilih && pilih.dataset.titip === "1";   // data-titip="1" ada di layanan Penitipan
}

function aturPenitipan() {
  const titip = layananTitip();
  grupAmbil.hidden = !titip;
  // Ubah tulisan label sesuai layanan
  form.querySelector('label[for="tanggal"]').textContent = titip ? "Tanggal penitipan" : "Tanggal kunjungan";
  form.querySelector('label[for="jam"]').textContent = titip ? "Jam antar" : "Jam kunjungan";
  if (!titip) { ambil.value = ""; setError("ambil", ""); }
}

form.querySelectorAll('input[name="layanan"]').forEach(function (radio) {
  radio.addEventListener("change", aturPenitipan);
});

// Tanggal dikembalikan tidak boleh sebelum tanggal penitipan
tanggal.addEventListener("change", function () {
  ambil.min = tanggal.value || hariIni;
});

// Tombol "Pilih layanan ini" di kartu layanan: otomatis memilih radio yang sesuai
document.querySelectorAll("[data-layanan-id]").forEach(function (tautan) {
  tautan.addEventListener("click", function () {
    const radio = form.querySelector('input[name="layanan"][value="' + tautan.dataset.layananId + '"]');
    radio.checked = true;
    aturPenitipan();
  });
});

// ---- 6. Fungsi bantu ----
// Menulis atau menghapus pesan error. Pesan kosong = kolom benar.
function setError(id, pesan) {
  document.getElementById("err-" + id).textContent = pesan;
  const kolom = document.getElementById(id);
  if (kolom && "value" in kolom) {
    kolom.setAttribute("aria-invalid", pesan ? "true" : "false");
  }
}

// Mengambil isi sebuah kolom (spasi di awal/akhir dibuang)
function isi(id) {
  return document.getElementById(id).value.trim();
}

// ---- 7. Memeriksa semua kolom (urutannya sama dengan urutan di halaman) ----
function periksaForm() {
  let benar = true;
  let pertamaSalah = null; // kolom salah paling atas, nanti diberi fokus
  const titip = layananTitip();

  function salah(id, pesan, kolom) {
    setError(id, pesan);
    if (!pertamaSalah) pertamaSalah = kolom || document.getElementById(id);
    benar = false;
  }

  // Nama pemilik: minimal 3 huruf
  if (isi("nama").length < 3) salah("nama", "Nama wajib diisi, minimal 3 huruf.");
  else setError("nama", "");

  // WhatsApp: diawali 08, total 10 sampai 13 angka (mencegah nomor salah ketik)
  if (!/^08[0-9]{8,11}$/.test(isi("telepon"))) salah("telepon", "Nomor WhatsApp harus diawali 08 dan berisi 10 sampai 13 angka.");
  else setError("telepon", "");

  if (isi("hewan") === "") salah("hewan", "Nama hewan wajib diisi.");
  else setError("hewan", "");

  if (isi("jenis") === "") salah("jenis", "Pilih jenis hewan.");
  else setError("jenis", "");

  // Usia: input type="number" memberi "" bila isinya bukan angka
  const usia = isi("usia");
  if (usia === "") salah("usia", "Isi usia hewan dengan angka.");
  else if (Number(usia) < 0 || Number(usia) > 30) salah("usia", "Usia harus antara 0 sampai 30 tahun.");
  else setError("usia", "");

  // Radio: cek apakah ada yang terpilih
  if (layananDipilih() === "") salah("layanan-pilih", "Pilih salah satu layanan.", form.querySelector('input[name="layanan"]'));
  else setError("layanan-pilih", "");

  if (tanggal.value === "") salah("tanggal", titip ? "Pilih tanggal penitipan." : "Pilih tanggal kunjungan.");
  else if (tanggal.value < hariIni) salah("tanggal", "Tanggal tidak boleh sebelum hari ini.");
  else setError("tanggal", "");

  if (isi("jam") === "") salah("jam", titip ? "Pilih jam antar." : "Pilih jam kunjungan.");
  else setError("jam", "");

  // Hanya diperiksa bila layanan Penitipan
  if (titip) {
    if (ambil.value === "") salah("ambil", "Pilih tanggal dikembalikan.");
    else if (tanggal.value !== "" && ambil.value <= tanggal.value) salah("ambil", "Tanggal dikembalikan harus setelah tanggal penitipan.");
    else setError("ambil", "");
  }

  // Catatan boleh kosong (maxlength=200 di HTML membatasi panjangnya)

  if (!document.getElementById("setuju").checked) salah("setuju", "Centang dulu untuk melanjutkan.");
  else setError("setuju", "");

  if (pertamaSalah) pertamaSalah.focus();
  return benar;
}

// ---- 8. Kirim formulir ----
// Bila semua benar, formulir dikirim ke simpan.php (PHP memeriksa lagi dan menyimpan ke database)
form.addEventListener("submit", function (e) {
  e.preventDefault();               // tahan dulu pengiriman
  if (periksaForm()) form.submit(); // lolos pemeriksaan: kirim ke server
});

// ---- 9. Saat halaman dimuat ulang (mis. setelah error dari server) ----
aturPenitipan();
document.getElementById("jumlah").textContent = keluhan.value.length;
