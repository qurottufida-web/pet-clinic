// ===== js/form-dialog.js : dialog formulir dan konfirmasi untuk CRUD admin (WEB-03) =====
// Dipakai halaman Janji temu (tambah/edit janji) dan Layanan dan harga (tambah/edit layanan dan harga).
//   MochiUI.formDialog({ judul, kolom, kirim, saatUbah }) -> { buka, tutup, setOpsi, setBantu, nilai, setNilai }
//   MochiUI.konfirmasi({ judul, teks, labelYa }) -> Promise<boolean>
//
// Validasi: setiap kolom punya fungsi validasi(nilai, semuaNilai) -> pesan ("" bila benar). Diperiksa saat pindah kolom
// dan saat Simpan; bila ada yang salah, request TIDAK dikirim. Server memeriksa ulang dan balasannya (fields) ditampilkan di kolom yang sama.
// Keadaan: tombol Simpan terkunci + berputar selama request; gagal jaringan/server -> banner + "Coba lagi".
(function () {
  "use strict";
  const el = MochiUI.el, ikon = MochiUI.ikon;
  let urut = 0;

  function bukaDialog(d) { if (typeof d.showModal === "function") { if (!d.open) d.showModal(); } else d.setAttribute("open", ""); }
  function tutupDialog(d) { if (typeof d.close === "function") { if (d.open) d.close(); } else d.removeAttribute("open"); }

  function formDialog(k) {
    const id = "fd" + (++urut);
    const dialog = el("dialog", { kelas: "dialog dialog-form", "aria-labelledby": id + "-judul" });
    const judul = el("h2", { id: id + "-judul", teks: k.judul });
    const tombolTutup = el("button", { type: "button", kelas: "ikon-tombol", "aria-label": "Tutup" }, [ikon("i-tutup")]);
    const teksBanner = el("p");
    const tombolUlang = el("button", { type: "button", kelas: "tombol-kecil", teks: "Coba lagi" });
    const banner = el("div", { kelas: "banner-galat form-banner", role: "alert" }, [ikon("i-awas"), teksBanner, tombolUlang]);
    banner.hidden = true;
    const grid = el("div", { kelas: "form-grid" });
    const kontrol = {};

    k.kolom.forEach(function (def) {
      const idK = id + "-" + def.nama;
      const baris = el("div", { kelas: "baris" + (def.lebar === "penuh" ? " baris-penuh" : "") });
      let input;
      if (def.tipe === "select") input = el("select", { id: idK, name: def.nama });
      else if (def.tipe === "textarea") input = el("textarea", { id: idK, name: def.nama, maxlength: def.maxlength, rows: 3, placeholder: def.placeholder });
      else if (def.tipe === "checkbox") input = el("input", { id: idK, name: def.nama, type: "checkbox" });
      else input = el("input", { id: idK, name: def.nama, type: def.tipe || "text", maxlength: def.maxlength, placeholder: def.placeholder, min: def.min, max: def.max, step: def.step, inputmode: def.inputmode, autocomplete: "off" });
      const error = el("p", { kelas: "error", id: idK + "-err" });
      const bantu = el("p", { kelas: "bantu", id: idK + "-bantu", teks: def.bantu || "" });
      input.setAttribute("aria-describedby", idK + "-err " + idK + "-bantu");
      if (def.tipe === "checkbox") baris.append(el("label", { kelas: "centang", for: idK }, [input, document.createTextNode(" " + def.label)]), bantu, error);
      else baris.append(el("label", { for: idK, teks: def.label }), input, bantu, error);
      grid.append(baris);
      kontrol[def.nama] = { def: def, baris: baris, input: input, error: error, bantu: bantu };
    });

    const tombolBatal = el("button", { type: "button", kelas: "tombol tombol-garis", teks: "Batal" });
    const tombolSimpan = el("button", { type: "submit", kelas: "tombol" }, [el("span", { kelas: "putar", "aria-hidden": "true" }), el("span", { kelas: "teks-tombol", teks: k.labelSimpan || "Simpan" })]);
    const form = el("form", { novalidate: "novalidate" }, [
      el("div", { kelas: "form-kepala" }, [judul, tombolTutup]),
      banner,
      el("div", { kelas: "form-badan" }, [grid]),
      el("div", { kelas: "form-kaki" }, [tombolBatal, tombolSimpan]),
    ]);
    dialog.append(form);
    document.body.append(dialog);

    // ---- nilai ----
    function nilai() {
      const h = {};
      Object.keys(kontrol).forEach(function (n) {
        const c = kontrol[n];
        h[n] = c.def.tipe === "checkbox" ? c.input.checked : (c.def.tipe === "select" || c.def.tipe === "date" ? c.input.value : c.input.value.trim());
      });
      return h;
    }
    function setNilai(o) {
      Object.keys(kontrol).forEach(function (n) {
        const c = kontrol[n], v = o && o[n] !== undefined && o[n] !== null ? o[n] : "";
        if (c.def.tipe === "checkbox") c.input.checked = !!v; else c.input.value = String(v);
      });
    }
    function setOpsi(nama, opsi) {
      const c = kontrol[nama], lama = c.input.value;
      c.input.replaceChildren();
      if (c.def.placeholder) c.input.append(el("option", { value: "", teks: c.def.placeholder }));
      opsi.forEach(function (o) { const op = el("option", { value: String(o.nilai), teks: o.label }); if (o.nonaktif) op.disabled = true; c.input.append(op); });
      c.input.value = lama;
      if (c.input.value !== lama) c.input.value = "";
    }
    function setBantu(nama, teks) { kontrol[nama].bantu.textContent = teks || ""; }

    // ---- tampil/sembunyi kolom bersyarat ----
    function perbaruiTampil() {
      const s = nilai();
      Object.keys(kontrol).forEach(function (n) { const d = kontrol[n].def; if (d.tampil) kontrol[n].baris.hidden = !d.tampil(s); });
    }

    // ---- validasi ----
    function setError(nama, pesan) {
      const c = kontrol[nama]; if (!c) return;
      c.error.textContent = pesan || "";
      c.input.setAttribute("aria-invalid", pesan ? "true" : "false");
      c.baris.classList.toggle("ada-error", !!pesan);
    }
    function periksa(nama) {
      const c = kontrol[nama];
      if (!c || c.baris.hidden || !c.def.validasi) return true;
      const s = nilai();
      const pesan = c.def.validasi(s[nama], s);
      setError(nama, pesan);
      return pesan === "";
    }
    function periksaSemua() {
      let pertama = null;
      Object.keys(kontrol).forEach(function (n) { if (!periksa(n) && !pertama) pertama = n; });
      if (pertama) kontrol[pertama].input.focus();
      return !pertama;
    }
    Object.keys(kontrol).forEach(function (n) {
      const c = kontrol[n], peristiwa = c.def.tipe === "select" || c.def.tipe === "checkbox" || c.def.tipe === "date" ? "change" : "input";
      c.input.addEventListener("blur", function () { periksa(n); });
      c.input.addEventListener(peristiwa, function () {
        if (c.input.getAttribute("aria-invalid") === "true") periksa(n);
        perbaruiTampil();
        if (k.saatUbah) k.saatUbah(n, nilai(), api);
      });
    });

    // ---- kirim ----
    let sibuk = false;
    function setSibuk(b) {
      sibuk = b;
      tombolSimpan.disabled = b; tombolBatal.disabled = b;
      tombolSimpan.classList.toggle("memuat", b);
      tombolSimpan.querySelector(".teks-tombol").textContent = b ? "Menyimpan…" : (k.labelSimpan || "Simpan");
      form.setAttribute("aria-busy", b);
    }
    function tampilBanner(pesan, label, aksi) { teksBanner.textContent = pesan; tombolUlang.textContent = label; tombolUlang.onclick = aksi; banner.hidden = false; }
    function tangani(err) {
      const f = err.fields || {};
      const cocok = Object.keys(f).filter(function (n) { return kontrol[n] && !kontrol[n].baris.hidden; });
      if (cocok.length && (err.jenis === "validasi" || err.jenis === "konflik")) {
        cocok.forEach(function (n) { setError(n, f[n]); });
        kontrol[cocok[0]].input.focus();
      } else if (err.jenis === "sesi") tampilBanner(err.message, "Masuk lagi", function () { window.location.href = "login.php"; });
      else tampilBanner(err.message, "Coba lagi", function () { form.requestSubmit ? form.requestSubmit() : kirimSekarang(); });
    }
    async function kirimSekarang() {
      if (sibuk) return;
      banner.hidden = true;
      if (!periksaSemua()) return;
      setSibuk(true);
      try { await k.kirim(nilai()); tutup(); }
      catch (err) { tangani(err); }
      finally { setSibuk(false); }
    }
    form.addEventListener("submit", function (e) { e.preventDefault(); kirimSekarang(); });

    function tutup() { tutupDialog(dialog); }
    tombolTutup.addEventListener("click", tutup);
    tombolBatal.addEventListener("click", tutup);

    function buka(awal, opsi) {
      banner.hidden = true;
      Object.keys(kontrol).forEach(function (n) { setError(n, ""); kontrol[n].input.removeAttribute("aria-invalid"); });
      if (opsi && opsi.judul) judul.textContent = opsi.judul;
      setNilai(awal || {});
      perbaruiTampil();
      if (k.saatBuka) k.saatBuka(nilai(), api);
      bukaDialog(dialog);
      const pertama = Object.keys(kontrol).map(function (n) { return kontrol[n]; }).find(function (c) { return !c.baris.hidden; });
      if (pertama) setTimeout(function () { pertama.input.focus(); }, 30);
    }

    const api = { buka: buka, tutup: tutup, setOpsi: setOpsi, setBantu: setBantu, nilai: nilai, setNilai: setNilai, dialog: dialog, perbaruiTampil: perbaruiTampil };
    return api;
  }

  // Dialog konfirmasi (pengganti confirm() bawaan browser)
  function konfirmasi(o) {
    const uji = document.createElement("dialog");
    if (typeof uji.showModal !== "function") return Promise.resolve(window.confirm(o.teks));
    return new Promise(function (selesai) {
      const d = el("dialog", { kelas: "dialog", "aria-labelledby": "dk-judul" }, [
        el("form", { method: "dialog" }, [
          el("span", { kelas: "ikon-bulat rose" }, [ikon("i-hapus")]),
          el("h2", { id: "dk-judul", teks: o.judul }),
          el("p", { teks: o.teks }),
          el("div", { kelas: "dialog-aksi" }, [
            el("button", { type: "submit", value: "batal", kelas: "tombol tombol-garis", teks: "Batal" }),
            el("button", { type: "submit", value: "ya", kelas: "tombol tombol-bahaya-besar", teks: o.labelYa || "Ya, hapus" }),
          ]),
        ]),
      ]);
      d.addEventListener("close", function () { const ya = d.returnValue === "ya"; d.remove(); selesai(ya); });
      document.body.append(d);
      d.showModal();
    });
  }

  MochiUI.formDialog = formDialog;
  MochiUI.konfirmasi = konfirmasi;
})();
