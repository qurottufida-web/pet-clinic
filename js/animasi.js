// Animasi "muncul saat di-scroll": elemen berkelas .reveal diberi class .tampil ketika terlihat.
// Gayanya ada di css/style.css (bagian "Animasi").
const daftarReveal = document.querySelectorAll(".reveal");

if ("IntersectionObserver" in window) {
  const pengamat = new IntersectionObserver(function (hasil) {
    hasil.forEach(function (item) {
      if (item.isIntersecting) {
        item.target.classList.add("tampil");
        pengamat.unobserve(item.target);   // cukup sekali
      }
    });
  }, { threshold: 0.12 });
  daftarReveal.forEach(function (el) { pengamat.observe(el); });
} else {
  // Browser lama: langsung tampilkan
  daftarReveal.forEach(function (el) { el.classList.add("tampil"); });
}
