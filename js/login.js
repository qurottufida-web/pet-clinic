// ===== js/login.js : interaksi kecil di halaman login admin =====
const kolomPassword = document.getElementById("password");
const centangLihat = document.getElementById("lihat-password");
const formLogin = document.getElementById("form-login");
const tombolMasuk = document.getElementById("tombol-masuk");

// Interaksi: mencentang "Tampilkan password" mengubah jenis kolom (password <-> text) tanpa reload
centangLihat.addEventListener("change", function () {
  kolomPassword.type = centangLihat.checked ? "text" : "password";
});

// Keadaan memuat: tombol dikunci saat formulir dikirim (mencegah klik ganda dan memberi tanda bahwa proses berjalan)
formLogin.addEventListener("submit", function () {
  tombolMasuk.classList.add("memuat");
  tombolMasuk.querySelector(".teks-tombol").textContent = "Memeriksa…";
  setTimeout(function () { tombolMasuk.disabled = true; }, 0);   // ditunda agar data formulir tetap terkirim
});
// Halaman dari cache browser (tombol Kembali) tidak boleh terjebak di keadaan memuat
window.addEventListener("pageshow", function () {
  tombolMasuk.disabled = false;
  tombolMasuk.classList.remove("memuat");
  tombolMasuk.querySelector(".teks-tombol").textContent = "Masuk";
});
