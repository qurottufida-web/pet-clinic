// ===== JavaScript panel admin Mochi Pet Clinic =====
// Tanpa library. Tiap bagian berdiri sendiri dan hanya aktif bila elemennya ada di halaman.
(function () {
  "use strict";

  function $(s, r) { return (r || document).querySelector(s); }
  function $$(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }
  function rupiah(n) { return "Rp " + Math.round(n).toLocaleString("id-ID"); }
  function simpanLokal(k, v) { try { localStorage.setItem(k, v); } catch (e) { /* diabaikan */ } }
  function bacaLokal(k) { try { return localStorage.getItem(k); } catch (e) { return null; } }

  // ---------------------------------------------------------------- 1. Menu samping (laci di HP)
  var side = $("#side");
  var scrim = $("#scrim");
  var tombolMenu = $("#tombol-menu");

  function aturLaci(buka) {
    if (!side || !tombolMenu) return;
    side.classList.toggle("buka", buka);
    if (scrim) scrim.hidden = !buka;
    tombolMenu.setAttribute("aria-expanded", buka ? "true" : "false");
    tombolMenu.setAttribute("aria-label", buka ? "Tutup menu" : "Buka menu");
    document.body.style.overflow = buka ? "hidden" : "";
  }
  if (tombolMenu) {
    tombolMenu.addEventListener("click", function () { aturLaci(!side.classList.contains("buka")); });
    if (scrim) scrim.addEventListener("click", function () { aturLaci(false); });
    $$("a", side).forEach(function (a) { a.addEventListener("click", function () { aturLaci(false); }); });
    window.addEventListener("resize", function () { if (window.innerWidth >= 1024) aturLaci(false); });
  }

  // ---------------------------------------------------------------- 2. Jam dan tanggal WIB
  var elTgl = $("#jam-tgl");
  var elJam = $("#jam-waktu");
  if (elJam && window.Intl && Intl.DateTimeFormat) {
    var fmtTgl = new Intl.DateTimeFormat("id-ID", { timeZone: "Asia/Jakarta", weekday: "short", day: "2-digit", month: "short", year: "numeric" });
    var fmtJam = new Intl.DateTimeFormat("id-ID", { timeZone: "Asia/Jakarta", hour: "2-digit", minute: "2-digit", second: "2-digit", hour12: false });
    var tik = function () {
      var sekarang = new Date();
      elJam.textContent = fmtJam.format(sekarang).replace(/\./g, ":");
      if (elTgl) elTgl.textContent = fmtTgl.format(sekarang);
    };
    tik();
    setInterval(tik, 1000);
  }

  // ---------------------------------------------------------------- 3. Toast
  var areaToast = $("#toast-area");
  function pasangToast(el) {
    var tutup = function () {
      el.classList.add("keluar");
      setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 300);
    };
    var btn = $(".toast-tutup", el);
    if (btn) btn.addEventListener("click", tutup);
    setTimeout(tutup, el.classList.contains("toast-error") ? 9000 : 5500);
  }
  if (areaToast) $$(".toast", areaToast).forEach(pasangToast);

  function tampilToast(pesan, tipe) {
    if (!areaToast) return;
    var el = document.createElement("div");
    el.className = "toast toast-" + (tipe || "info");
    el.setAttribute("role", "status");
    var teks = document.createElement("span");
    teks.textContent = pesan;
    var btn = document.createElement("button");
    btn.type = "button";
    btn.className = "toast-tutup";
    btn.setAttribute("aria-label", "Tutup");
    btn.textContent = "\u00d7";
    el.appendChild(teks);
    el.appendChild(btn);
    areaToast.appendChild(el);
    pasangToast(el);
  }

  // ---------------------------------------------------------------- 4. Lonceng notifikasi
  var tombolLonceng = $("#tombol-lonceng");
  var panelNotif = $("#panel-notif");
  var badge = $("#badge-notif");
  var daftarNotif = $("#notif-daftar");
  var wadahLonceng = tombolLonceng ? tombolLonceng.parentNode : null;
  var judulAsli = document.title;
  var jumlahTerakhir = badge && !badge.hidden ? (parseInt(badge.textContent, 10) || 0) : 0;
  var notifBrowserAktif = function () {
    return "Notification" in window && Notification.permission === "granted" && bacaLokal("mochi_notif") === "1";
  };

  function aturPanel(buka) {
    if (!panelNotif) return;
    panelNotif.hidden = !buka;
    tombolLonceng.setAttribute("aria-expanded", buka ? "true" : "false");
  }
  function dering() {
    if (!wadahLonceng) return;
    wadahLonceng.classList.remove("berdering");
    void wadahLonceng.offsetWidth;            // memulai ulang animasi
    wadahLonceng.classList.add("berdering");
  }
  function buatItemNotif(n) {
    var li = document.createElement("li");
    var a = document.createElement("a");
    a.className = "notif-item level-" + String(n.level).replace(/[^a-z]/g, "");
    a.href = n.url;
    var ik = document.createElement("span");
    ik.className = "notif-ikon";
    ik.innerHTML = '<svg class="ikon" aria-hidden="true"><use href="#' + String(n.ikon).replace(/[^a-z0-9\-]/gi, "") + '"/></svg>';
    var teks = document.createElement("span");
    teks.className = "notif-teks";
    var j = document.createElement("strong");
    j.textContent = n.judul;
    var s = document.createElement("small");
    s.textContent = n.sub;
    teks.appendChild(j);
    teks.appendChild(s);
    a.appendChild(ik);
    a.appendChild(teks);
    li.appendChild(a);
    return li;
  }
  function perbaruiTampilan(data) {
    var jumlah = data.jumlah || 0;
    if (badge) {
      badge.hidden = jumlah === 0;
      badge.textContent = jumlah > 99 ? "99+" : String(jumlah);
    }
    if (tombolLonceng) tombolLonceng.setAttribute("aria-label", "Notifikasi, " + jumlah + " perlu perhatian");
    document.title = jumlah > 0 ? "(" + jumlah + ") " + judulAsli : judulAsli;
    if (daftarNotif) {
      daftarNotif.innerHTML = "";
      if (!data.item || !data.item.length) {
        var kosong = document.createElement("li");
        kosong.className = "notif-kosong";
        kosong.textContent = "Semua beres. Tidak ada yang perlu ditindak sekarang.";
        daftarNotif.appendChild(kosong);
      } else {
        data.item.forEach(function (n) { daftarNotif.appendChild(buatItemNotif(n)); });
      }
    }
  }
  function ambilNotif(awal) {
    if (!window.fetch) return;
    fetch("notif.php", { credentials: "same-origin", headers: { Accept: "application/json" } })
      .then(function (r) {
        if (r.status === 401) { window.location.href = "login.php"; return null; }
        return r.ok ? r.json() : null;
      })
      .then(function (data) {
        if (!data) return;
        var naik = data.jumlah > jumlahTerakhir;
        perbaruiTampilan(data);
        if (naik && !awal) {
          dering();
          var pertama = data.item && data.item[0];
          if (panelNotif && panelNotif.hidden) tampilToast(pertama ? pertama.judul : "Ada notifikasi baru", "info");
          if (pertama && notifBrowserAktif() && document.hidden) {
            try { new Notification("Mochi Pet Clinic", { body: pertama.judul + ". " + pertama.sub }); } catch (e) { /* diabaikan */ }
          }
        }
        jumlahTerakhir = data.jumlah;
      })
      .catch(function () { /* jaringan putus: coba lagi di putaran berikutnya */ });
  }

  if (tombolLonceng && panelNotif) {
    tombolLonceng.addEventListener("click", function (e) {
      e.stopPropagation();
      var buka = panelNotif.hidden;
      aturPanel(buka);
      if (buka) ambilNotif(true);
    });
    document.addEventListener("click", function (e) {
      if (!panelNotif.hidden && !wadahLonceng.contains(e.target)) aturPanel(false);
    });
    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape" && !panelNotif.hidden) { aturPanel(false); tombolLonceng.focus(); }
    });
    if (jumlahTerakhir > 0) setTimeout(dering, 700);        // satu kali bunyi saat halaman dibuka
    setInterval(function () { if (!document.hidden) ambilNotif(false); }, 60000);
    document.addEventListener("visibilitychange", function () { if (!document.hidden) ambilNotif(false); });
  }

  // Tombol notifikasi browser
  var tombolBrowser = $("#tombol-notif-browser");
  if (tombolBrowser) {
    if (!("Notification" in window)) {
      tombolBrowser.parentNode.hidden = true;
    } else {
      var labelBrowser = $("span", tombolBrowser);
      var segarkanLabel = function () {
        if (Notification.permission === "denied") labelBrowser.textContent = "Notifikasi diblokir di pengaturan browser";
        else labelBrowser.textContent = notifBrowserAktif() ? "Notifikasi browser aktif (klik untuk matikan)" : "Aktifkan notifikasi browser";
      };
      segarkanLabel();
      tombolBrowser.addEventListener("click", function () {
        if (notifBrowserAktif()) { simpanLokal("mochi_notif", "0"); segarkanLabel(); return; }
        if (Notification.permission === "denied") return;
        Notification.requestPermission().then(function (hasil) {
          if (hasil === "granted") simpanLokal("mochi_notif", "1");
          segarkanLabel();
        });
      });
    }
  }

  // ---------------------------------------------------------------- 5. Dialog konfirmasi (pengganti confirm bawaan browser)
  var dlg = $("#dlg-konfirmasi");
  if (dlg) {
    var dlgIsi = $("#dlg-isi");
    var dlgJudul = $("#dlg-judul");
    var dlgYa = $("#dlg-ya");
    var formMenunggu = null;
    var pengirimMenunggu = null;

    document.addEventListener("submit", function (e) {
      var form = e.target;
      if (!form.matches || !form.matches("form[data-konfirmasi]")) return;
      if (form.dataset.sudahYa === "1") { delete form.dataset.sudahYa; return; }
      e.preventDefault();
      formMenunggu = form;
      pengirimMenunggu = e.submitter || null;
      var pesan = form.dataset.konfirmasi;
      if (typeof dlg.showModal !== "function") {
        if (window.confirm(pesan)) { form.dataset.sudahYa = "1"; form.submit(); }
        return;
      }
      dlgJudul.textContent = form.dataset.konfirmasiJudul || "Yakin?";
      dlgIsi.textContent = pesan;
      dlgYa.textContent = form.dataset.konfirmasiTombol || "Lanjutkan";
      dlg.returnValue = "";
      dlg.showModal();
    }, true);

    dlg.addEventListener("close", function () {
      if (dlg.returnValue === "ya" && formMenunggu) {
        formMenunggu.dataset.sudahYa = "1";
        if (formMenunggu.requestSubmit) formMenunggu.requestSubmit(pengirimMenunggu || undefined);
        else formMenunggu.submit();
      }
      formMenunggu = null;
      pengirimMenunggu = null;
    });
  }

  // ---------------------------------------------------------------- 6. Filter otomatis
  $$("[data-auto]").forEach(function (el) {
    el.addEventListener("change", function () { if (el.form) el.form.submit(); });
  });

  // ---------------------------------------------------------------- 7. Hitung tagihan
  var formBayar = $("form[data-bayar]");
  if (formBayar) {
    var elSub = $("#bayar-sub", formBayar);
    var elDis = $("#bayar-dis", formBayar);
    var elTot = $("#bayar-tot", formBayar);
    var inDiskon = $("#diskon", formBayar);
    var tombolSimpan = $("[data-simpan-bayar]", formBayar);
    var angka = function (v) { var n = parseInt(v, 10); return isNaN(n) || n < 0 ? 0 : n; };

    var hitung = function () {
      var sub = 0;
      $$(".js-item", formBayar).forEach(function (tr) {
        var cek = $(".js-cek", tr);
        var qty = $(".js-qty", tr);
        var q = Math.max(1, angka(qty.value));
        var baris = cek.checked ? angka(cek.dataset.harga) * q : 0;
        qty.disabled = !cek.checked;
        $(".js-jumlah", tr).textContent = cek.checked ? rupiah(baris) : "-";
        sub += baris;
      });
      $$(".js-custom", formBayar).forEach(function (tr) {
        var nama = $(".js-cnama", tr).value.trim();
        var h = angka($(".js-charga", tr).value);
        var q = Math.max(1, angka($(".js-cqty", tr).value));
        var baris = nama !== "" ? h * q : 0;
        $(".js-jumlah", tr).textContent = baris > 0 ? rupiah(baris) : "-";
        sub += baris;
      });
      var dis = Math.min(angka(inDiskon.value), sub);
      elSub.textContent = rupiah(sub);
      elDis.textContent = "- " + rupiah(dis);
      elTot.textContent = rupiah(sub - dis);
      if (tombolSimpan) tombolSimpan.disabled = sub <= 0;
    };
    formBayar.addEventListener("input", hitung);
    formBayar.addEventListener("change", hitung);
    hitung();
  }

  // ---------------------------------------------------------------- 8. Pengingat: tandai terkirim saat tombol WhatsApp ditekan
  $$("a[data-tandai]").forEach(function (a) {
    a.addEventListener("click", function () {
      if (!window.fetch) return;
      var data = new FormData();
      data.append("csrf", a.dataset.csrf);
      data.append("aksi", "tandai");
      data.append("id", a.dataset.tandai);
      fetch("pengingat.php", { method: "POST", body: data, credentials: "same-origin", keepalive: true }).then(function (r) {
        if (!r.ok) return;
        var baris = a.closest("[data-baris-ping]");
        if (!baris) return;
        var chip = $(".js-status-ping", baris);
        if (chip) { chip.textContent = "Terkirim"; chip.className = "chip chip-ok js-status-ping"; }
        a.querySelector("span").textContent = "Kirim lagi";
      });
    });
  });

  // ---------------------------------------------------------------- 9. Formulir janji manual: penitipan dan tanggal minimal
  var formJanji = $("#form-janji-admin");
  if (formJanji) {
    var grupAmbil = $("#grup-ambil");
    var inAmbil = $("#ambil");
    var inTanggal = $("#tanggal");
    var min = formJanji.dataset.hariIni;
    if (inTanggal && min) inTanggal.min = min;
    if (inAmbil && min) inAmbil.min = min;
    var aturTitip = function () {
      var pilih = $('input[name="layanan"]:checked', formJanji);
      var titip = !!pilih && pilih.dataset.titip === "1";
      grupAmbil.hidden = !titip;
      if (!titip && inAmbil) inAmbil.value = "";
      $('label[for="tanggal"]', formJanji).textContent = titip ? "Tanggal penitipan" : "Tanggal kunjungan";
      $('label[for="jam"]', formJanji).textContent = titip ? "Jam antar" : "Jam kunjungan";
    };
    $$('input[name="layanan"]', formJanji).forEach(function (r) { r.addEventListener("change", aturTitip); });
    aturTitip();
  }

  // ---------------------------------------------------------------- 10. Login: tampilkan password
  var cekSandi = $("#tampil-sandi");
  if (cekSandi) {
    cekSandi.addEventListener("change", function () {
      $$("input[data-sandi]").forEach(function (el) { el.type = cekSandi.checked ? "text" : "password"; });
    });
  }
})();
