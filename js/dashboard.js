// ===== js/dashboard.js : halaman Dashboard admin (WEB-03) =====
// C3 Data    : seluruh isi dashboard diambil dari api/dashboard.php (JSON dari MySQL) dengan Fetch API.
//              "Konfirmasi" pada panel Perlu tindakan memanggil api/janji_status.php lalu dashboard disegarkan.
// C4 Keadaan : skeleton saat memuat, empty state per panel, error state + "Coba lagi" untuk seluruh halaman.
// C1 Interaksi: setelah janji dikonfirmasi, barisnya hilang dan angka kartu berubah tanpa reload.

const { el, ikon, huruf, toast, hitung, setBadge, kurangGerak } = MochiUI;
const wadah = document.getElementById("dashboard");
const subSapa = document.getElementById("sapa-sub");
const tokenCsrf = document.querySelector('meta[name="csrf-token"]').content;
const cetakMaskot = document.getElementById("tpl-maskot");

let kontrol = null;
let nomorPermintaan = 0;
let sudahTampil = false;     // animasi masuk hanya dijalankan sekali; penyegaran berikutnya tidak berkedip
let sedangAksi = false;

// ---- Keadaan: memuat (kerangka meniru bentuk dashboard supaya halaman tidak "loncat") ----
function tampilLoading() {
  const rangka = el("div", { kelas: "dash-rangka", role: "status", "aria-label": "Memuat dashboard" });
  const kartu = el("div", { kelas: "dash-kartu" });
  for (let i = 0; i < 4; i++) {
    kartu.append(el("div", { kelas: "kartu-stat" }, [
      el("span", { kelas: "skeleton-blok pendek" }), el("span", { kelas: "skeleton-blok besar" }), el("span", { kelas: "skeleton-blok" }),
    ]));
  }
  const panel = function () {
    return el("div", { kelas: "panel" }, [
      el("span", { kelas: "skeleton-blok lebar" }),
      el("span", { kelas: "skeleton-blok" }), el("span", { kelas: "skeleton-blok" }), el("span", { kelas: "skeleton-blok pendek" }),
    ]);
  };
  rangka.append(kartu, el("div", { kelas: "dash-grid" }, [panel(), panel()]), el("span", { kelas: "sr-saja", teks: "Memuat dashboard…" }));
  wadah.setAttribute("aria-busy", "true");
  wadah.replaceChildren(rangka);
}

// ---- Keadaan: gagal ----
function tampilGalat(err) {
  const judul = {
    jaringan: "Tidak bisa terhubung ke server", timeout: "Server terlalu lama membalas",
    server: "Server sedang bermasalah", "respons-tidak-valid": "Balasan server tidak dikenali", sesi: "Sesi admin berakhir",
  }[err.jenis] || "Dashboard gagal dimuat";
  const kotak = el("div", { kelas: "keadaan keadaan-galat", role: "alert" }, [
    el("span", { kelas: "keadaan-ikon" }, [ikon("i-awas")]),
    el("h2", { teks: judul }),
    el("p", { teks: err.message }),
  ]);
  if (err.jenis === "sesi") kotak.append(el("a", { kelas: "tombol", href: "login.php", teks: "Masuk lagi" }));
  else {
    const b = el("button", { type: "button", kelas: "tombol" }, [ikon("i-ulang"), document.createTextNode(" Coba lagi")]);
    b.addEventListener("click", function () { muat(false); });
    kotak.append(b);
  }
  subSapa.textContent = "Ringkasan belum bisa ditampilkan.";
  wadah.setAttribute("aria-busy", "false");
  wadah.replaceChildren(kotak);
  sudahTampil = false;
}

// ---- Data: mengambil dashboard dari server ----
// diam = true untuk penyegaran latar belakang (tanpa skeleton, kegagalan diabaikan agar tampilan tidak hilang)
async function muat(diam) {
  if (kontrol) kontrol.abort();
  kontrol = new AbortController();
  const nomor = ++nomorPermintaan;
  if (!diam) tampilLoading();
  try {
    const data = await MochiAPI.minta("../api/dashboard.php", { signal: kontrol.signal });
    if (nomor !== nomorPermintaan) return;
    tampilkan(data);
  } catch (err) {
    if (err.jenis === "dibatalkan" || nomor !== nomorPermintaan) return;
    if (diam && err.jenis !== "sesi") return;
    tampilGalat(err);
  }
}

// ---- Bagian-bagian tampilan ----
function maskotKosong() {
  const node = cetakMaskot.content.firstElementChild.cloneNode(true);
  return node;
}

function kartuStat(warna, ikonId, judul, nilai, satuan, keterangan) {
  const angka = el("strong", { teks: "0" });
  const isi = el("div", { kelas: "kartu-stat" }, [
    el("div", { kelas: "kartu-stat-atas" }, [el("span", { kelas: "ikon-bulat " + warna }, [ikon(ikonId)]), el("span", { teks: judul })]),
    el("div", { kelas: "kartu-stat-nilai" }, [angka, satuan ? el("span", { kelas: "satuan", teks: satuan }) : null]),
    el("p", { teks: keterangan }),
  ]);
  hitung(angka, nilai);
  return isi;
}

function lencana(status) { return el("span", { kelas: "lencana status-" + status, teks: huruf(status) }); }

function kotakKosong(judul, teks, tautan) {
  const kotak = el("div", { kelas: "kosong-panel" }, [maskotKosong(), el("h3", { teks: judul }), el("p", { teks: teks })]);
  if (tautan) kotak.append(el("a", { kelas: "tombol tombol-garis", href: tautan.href, target: tautan.baru ? "_blank" : null, rel: "noopener", teks: tautan.teks }));
  return kotak;
}

function panelAgenda(daftar) {
  const kepala = el("header", { kelas: "panel-kepala-baris" }, [el("h2", { teks: "Agenda hari ini" }), el("a", { kelas: "tombol-pil", href: "janji.php", teks: "Semua janji" })]);
  let isi;
  if (daftar.length === 0) {
    isi = kotakKosong("Hari ini masih lengang", "Belum ada janji untuk hari ini. Janji dari website akan muncul di sini.", { href: "janji.php?tambah=1", teks: "Catat janji langsung" });
  } else {
    isi = el("ul", { kelas: "agenda" });
    daftar.forEach(function (j) {
      isi.append(el("li", { kelas: "agenda-item" }, [
        el("span", { kelas: "agenda-jam", teks: j.jam }),
        el("div", { kelas: "agenda-info" }, [
          el("strong", { teks: j.nama_hewan + " · " + j.nama_pemilik }),
          el("small", { teks: j.perlu_ambil ? j.layanan + ", kembali " + j.tanggal_ambil_label : j.layanan }),
        ]),
        lencana(j.status),
      ]));
    });
  }
  return el("section", { kelas: "panel", "aria-label": "Agenda hari ini" }, [kepala, isi]);
}

function panelTindakan(daftar, total) {
  const kepala = el("header", { kelas: "panel-kepala-baris" }, [el("h2", { teks: "Perlu tindakan" }), total > 0 ? el("span", { kelas: "lencana status-baru", teks: total + " menunggu" }) : null]);
  let isi;
  if (daftar.length === 0) {
    isi = kotakKosong("Semua beres", "Tidak ada pengingat atau janji yang menunggu tindakan.");
  } else {
    isi = el("ul", { kelas: "tindakan" });
    daftar.forEach(function (j) {
      const wa = el("a", { kelas: "tombol-kecil tombol-wa", href: "https://wa.me/62" + encodeURIComponent(j.telepon.slice(1)), target: "_blank", rel: "noopener", "aria-label": "Chat WhatsApp " + j.nama_pemilik, title: "Chat WhatsApp pemilik" }, [ikon("i-whatsapp")]);
      const ok = el("button", { type: "button", kelas: "tombol-kecil" }, [el("span", { kelas: "teks-simpan", teks: "Konfirmasi" })]);
      const li = el("li", { kelas: "tindakan-item" }, [
        el("div", { kelas: "agenda-info" }, [
          el("strong", { teks: j.nama_pemilik + " · " + j.nama_hewan }),
          el("small", { teks: j.layanan + " · " + j.tanggal_label + ", " + j.jam }),
        ]),
        el("div", { kelas: "tindakan-aksi" }, [wa, ok]),
      ]);
      ok.addEventListener("click", function () { konfirmasi(j, li, ok); });
      isi.append(li);
    });
    if (total > daftar.length) isi.append(el("li", { kelas: "tindakan-lagi" }, [el("a", { href: "janji.php?status=baru", teks: "Lihat " + (total - daftar.length) + " lainnya" })]));
  }
  return el("section", { kelas: "panel", "aria-label": "Perlu tindakan" }, [kepala, isi]);
}

function panelTerlaris(daftar) {
  const kepala = el("header", { kelas: "panel-kepala-baris" }, [el("h2", { teks: "Layanan terlaris" })]);
  let isi;
  if (daftar.length === 0) isi = kotakKosong("Belum ada data", "Layanan terlaris muncul setelah ada janji masuk.");
  else {
    const maks = Math.max.apply(null, daftar.map(function (d) { return d.jumlah; }));
    isi = el("ul", { kelas: "terlaris" });
    daftar.forEach(function (d, i) {
      const batang = el("span", { kelas: "batang-isi" });
      batang.style.setProperty("--lebar", Math.round((d.jumlah / maks) * 100) + "%");
      isi.append(el("li", {}, [
        el("div", { kelas: "terlaris-atas" }, [el("span", { teks: (i + 1) + ". " + d.nama }), el("strong", { teks: d.jumlah + " janji" })]),
        el("span", { kelas: "batang" }, [batang]),
      ]));
    });
  }
  return el("section", { kelas: "panel", "aria-label": "Layanan terlaris" }, [kepala, isi]);
}

// ---- Grafik garis omset (SVG, tanpa library) ----
function panelOmset(daftar) {
  const NS = "http://www.w3.org/2000/svg";
  const svgEl = function (tag, atribut) {
    const n = document.createElementNS(NS, tag);
    Object.keys(atribut).forEach(function (k) { n.setAttribute(k, atribut[k]); });
    return n;
  };
  const rp = function (n) { return "Rp " + n.toLocaleString("id-ID"); };
  const maks = Math.max(1, ...daftar.map(function (d) { return d.jumlah; }));
  const titik = daftar.map(function (d, i) { return [(i + 0.5) * 100, 150 - (d.jumlah / maks) * 130]; });
  const svg = svgEl("svg", { viewBox: "0 0 600 160", preserveAspectRatio: "none", class: "omset-garis", "aria-hidden": "true" });
  const garis = titik.map(function (t) { return t.join(","); }).join(" ");
  svg.append(svgEl("polygon", { points: "50,150 " + garis + " 550,150", class: "omset-isi" }), svgEl("polyline", { points: garis, class: "omset-jalur" }));
  const label = el("ul", { kelas: "omset-label" }, daftar.map(function (d) {
    return el("li", {}, [el("small", { teks: d.label }), el("strong", { teks: d.jumlah >= 1000000 ? (d.jumlah / 1000000).toLocaleString("id-ID", { maximumFractionDigits: 1 }) + " jt" : d.jumlah >= 1000 ? Math.round(d.jumlah / 1000) + " rb" : String(d.jumlah) })]);
  }));
  const ini = daftar[daftar.length - 1].jumlah;
  return el("section", { kelas: "panel panel-omset", "aria-label": "Omset" }, [
    el("header", { kelas: "panel-kepala-baris" }, [el("h2", { teks: "Omset 6 bulan" }), el("strong", { teks: "Bulan ini " + rp(ini) })]),
    svg, label,
    daftar.every(function (d) { return d.jumlah === 0; }) ? el("p", { kelas: "kosong", teks: "Belum ada omset. Ubah janji menjadi Selesai lalu isi biayanya." }) : null,
  ]);
}

// ---- Menyusun seluruh dashboard dari data JSON ----
function tampilkan(d) {
  const k = d.kartu;
  subSapa.textContent = d.tanggal_label + ". " + (k.hari_ini > 0 ? k.hari_ini + " janji terjadwal hari ini." : "Belum ada jadwal hari ini.");
  setBadge(k.perlu_konfirmasi);

  const kartu = el("div", { kelas: "dash-kartu" }, [
    kartuStat("rose", "i-kalender", "Jadwal hari ini", k.hari_ini, "", k.hari_ini > 0 ? "Janji aktif hari ini" : "Tidak ada janji"),
    kartuStat("lilac", "i-jam", "Perlu konfirmasi", k.perlu_konfirmasi, "", k.perlu_konfirmasi > 0 ? "Menunggu konfirmasi admin" : "Semua sudah dikonfirmasi"),
    kartuStat("rose", "i-grid", "Janji bulan ini", k.bulan_ini, "", "Sepanjang " + d.nama_bulan),
    kartuStat("lilac", "i-rumah", "Sedang dititipkan", k.dititipkan, "hewan", k.dijemput_hari_ini > 0 ? k.dijemput_hari_ini + " dijemput hari ini" : "Tidak ada penjemputan hari ini"),
  ]);
  const grid = el("div", { kelas: "dash-grid" }, [
    panelAgenda(d.agenda),
    el("div", { kelas: "dash-samping" }, [panelTindakan(d.perlu_tindakan, k.perlu_konfirmasi), panelTerlaris(d.terlaris)]),
  ]);

  const isi = el("div", { kelas: sudahTampil ? "" : "dash-masuk" }, [kartu, d.omset ? panelOmset(d.omset) : null, grid].filter(Boolean));
  wadah.setAttribute("aria-busy", "false");
  wadah.replaceChildren(isi);
  sudahTampil = true;
}

// ---- Konfirmasi janji langsung dari dashboard (C1 + C3) ----
// Tampilan baru berubah SETELAH server membalas sukses; bila gagal, baris tetap ada dan muncul pesan + "Coba lagi".
async function konfirmasi(j, li, tombol) {
  if (sedangAksi) return;
  sedangAksi = true;
  tombol.disabled = true;
  tombol.classList.add("memuat");
  try {
    const data = await MochiAPI.minta("../api/janji_status.php", { method: "POST", body: { id: j.id, status: "dikonfirmasi" }, csrf: tokenCsrf });
    setBadge(data.statistik.baru);
    toast("Janji " + j.kode + " dikonfirmasi.", "sukses");
    li.classList.add("keluar");
    setTimeout(function () { sedangAksi = false; muat(true); }, kurangGerak ? 0 : 350);
    return;
  } catch (err) {
    if (err.jenis === "sesi") tampilGalat(err);
    else if (err.jenis === "tidak-ditemukan") { toast(err.message, "galat"); muat(true); }
    else toast("Gagal mengonfirmasi: " + err.message, "galat", { label: "Coba lagi", fn: function () { konfirmasi(j, li, tombol); } });
  }
  sedangAksi = false;
  tombol.disabled = false;
  tombol.classList.remove("memuat");
}

// ---- Mulai, lalu segarkan diam-diam tiap 60 detik selama tab terlihat ----
muat(false);
setInterval(function () { if (!document.hidden && !sedangAksi) muat(true); }, 60000);
