// ===== js/shell.js : kerangka panel admin (dipakai semua halaman admin) =====
// - Jam berjalan (zona Asia/Jakarta)
// - Sidebar sebagai laci geser di HP/tablet (buka/tutup lewat tombol, latar, tombol Esc, atau memilih menu)
// - Pembantu bersama: MochiUI.el / ikon / toast / hitung / setBadge, dipakai admin.js dan dashboard.js
(function () {
  "use strict";
  const kurangGerak = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  // ---- Pembantu DOM: membuat elemen tanpa innerHTML supaya data dari server tidak bisa menyuntik HTML (XSS) ----
  function el(tag, atribut, anak) {
    const e = document.createElement(tag);
    Object.keys(atribut || {}).forEach(function (k) {
      if (atribut[k] === null || atribut[k] === undefined) return;   // atribut kosong dilewati
      if (k === "teks") e.textContent = atribut[k];
      else if (k === "kelas") e.className = atribut[k];
      else e.setAttribute(k, atribut[k]);
    });
    (anak || []).forEach(function (a) { if (a) e.append(a); });
    return e;
  }
  function ikon(id) {
    const svg = document.createElementNS("http://www.w3.org/2000/svg", "svg");
    svg.setAttribute("class", "ikon");
    const use = document.createElementNS("http://www.w3.org/2000/svg", "use");
    use.setAttribute("href", "#" + id);
    svg.append(use);
    return svg;
  }
  const huruf = function (s) { return s.charAt(0).toUpperCase() + s.slice(1); };

  // ---- Toast: umpan balik singkat setelah tindakan (bisa membawa tombol "Coba lagi") ----
  function toast(pesan, jenis, aksi) {
    const wadah = document.getElementById("toast-area");
    if (!wadah) return;
    const t = el("div", { kelas: "toast toast-" + (jenis || "info") }, [
      ikon(jenis === "galat" ? "i-awas" : "i-centang"),
      el("span", { teks: pesan }),
    ]);
    if (aksi) {
      const b = el("button", { type: "button", kelas: "toast-aksi", teks: aksi.label });
      b.addEventListener("click", function () { t.remove(); aksi.fn(); });
      t.append(b);
    }
    const tutup = el("button", { type: "button", kelas: "toast-tutup", "aria-label": "Tutup pemberitahuan" }, [ikon("i-tutup")]);
    tutup.addEventListener("click", function () { t.remove(); });
    t.append(tutup);
    wadah.append(t);
    setTimeout(function () { t.classList.add("keluar"); setTimeout(function () { t.remove(); }, 300); }, aksi ? 8000 : 4500);
  }

  // Angka berubah halus dari nilai sekarang ke nilai baru
  function hitung(node, ke) {
    const dari = parseInt(node.textContent, 10) || 0;
    if (dari === ke || kurangGerak) { node.textContent = ke; return; }
    const mulai = performance.now();
    (function langkah(now) {
      const p = Math.min((now - mulai) / 600, 1);
      node.textContent = Math.round(dari + (ke - dari) * (1 - Math.pow(1 - p, 3)));
      if (p < 1) requestAnimationFrame(langkah);
    })(mulai);
    node.classList.remove("denyut"); void node.offsetWidth; node.classList.add("denyut");
  }

  // Lencana "perlu konfirmasi" di sidebar dan ikon lonceng
  function setBadge(n) {
    document.querySelectorAll("[data-badge-baru]").forEach(function (b) {
      b.textContent = n > 99 ? "99+" : n;
      b.hidden = !(n > 0);
    });
    const lonceng = document.querySelector(".ikon-lonceng");
    if (lonceng) lonceng.setAttribute("aria-label", n > 0 ? "Pengingat: " + n + " janji perlu dikonfirmasi" : "Pengingat: tidak ada janji menunggu");
  }

  window.MochiUI = { el: el, ikon: ikon, huruf: huruf, toast: toast, hitung: hitung, setBadge: setBadge, kurangGerak: kurangGerak };

  // ---- Jam berjalan ----
  const nodeTanggal = document.getElementById("jam-tanggal");
  const nodeWaktu = document.getElementById("jam-waktu");
  if (nodeTanggal && nodeWaktu) {
    const fmtTanggal = new Intl.DateTimeFormat("id-ID", { timeZone: "Asia/Jakarta", weekday: "short", day: "numeric", month: "short", year: "numeric" });
    const fmtWaktu = new Intl.DateTimeFormat("en-GB", { timeZone: "Asia/Jakarta", hour: "2-digit", minute: "2-digit", second: "2-digit", hourCycle: "h23" });
    const tik = function () {
      const sekarang = new Date();
      nodeTanggal.textContent = fmtTanggal.format(sekarang).replace(/\./g, "");
      nodeWaktu.textContent = fmtWaktu.format(sekarang);
    };
    tik();
    setInterval(tik, 1000);
  }

  // ---- Sidebar sebagai laci (HP/tablet) ----
  // Interaksi: keadaan "terbuka" disimpan sebagai class pada <aside> dan atribut aria-expanded pada tombol.
  const sisi = document.getElementById("sisi");
  const latar = document.getElementById("sisi-latar");
  const tombolBuka = document.getElementById("buka-sisi");
  if (sisi && latar && tombolBuka) {
    const atur = function (buka) {
      sisi.classList.toggle("terbuka", buka);
      latar.hidden = !buka;
      document.body.classList.toggle("sisi-terbuka", buka);
      tombolBuka.setAttribute("aria-expanded", buka);
      tombolBuka.setAttribute("aria-label", buka ? "Tutup menu" : "Buka menu");
      tombolBuka.querySelector("use").setAttribute("href", buka ? "#i-tutup" : "#i-menu");
      if (buka) { const pertama = sisi.querySelector("a"); if (pertama) pertama.focus(); } else if (document.activeElement && sisi.contains(document.activeElement)) tombolBuka.focus();
    };
    tombolBuka.addEventListener("click", function () { atur(!sisi.classList.contains("terbuka")); });
    latar.addEventListener("click", function () { atur(false); });
    document.addEventListener("keydown", function (e) { if (e.key === "Escape" && sisi.classList.contains("terbuka")) atur(false); });
    sisi.querySelectorAll("a").forEach(function (a) { a.addEventListener("click", function () { atur(false); }); });
    window.matchMedia("(min-width: 1024px)").addEventListener("change", function (e) { if (e.matches) atur(false); });
  }
})();
