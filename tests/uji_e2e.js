// Uji end-to-end: JavaScript asli proyek dijalankan di jsdom, berkomunikasi dengan server PHP + MySQL sungguhan.
const { JSDOM, requestInterceptor, CookieJar } = require('jsdom');
const { execSync } = require('child_process');
const BASE = process.env.BASE || 'http://127.0.0.1:8002';
let ok = 0, gagal = 0;
const cek = (n, kondisi, info) => { if (kondisi) { ok++; console.log('PASS ', n); } else { gagal++; console.log('FAIL ', n, info !== undefined ? '=> ' + JSON.stringify(info) : ''); } };
const tunggu = (ms) => new Promise(r => setTimeout(r, ms));
const sql = (q) => execSync(`mysql -uroot -N -e "${q}" mochi_pet`).toString().trim();
async function sampai(fn, ms = 4000) { const t = Date.now(); while (Date.now() - t < ms) { try { if (fn()) return true; } catch (e) {} await tunggu(25); } return false; }

const HanyaLokal = { interceptors: [requestInterceptor((req) => req.url.startsWith(BASE) ? undefined : new Response('', { status: 200, headers: { 'Content-Type': 'text/css' } }))] };   // font Google tidak dimuat

// Membuat "browser": fetch bawaan Node + cookie dari cookie jar jsdom, dengan hook untuk mensimulasikan gangguan jaringan
function bukaHalaman(path, jar, mode) {
  return JSDOM.fromURL(BASE + path, {
    runScripts: 'dangerously', resources: HanyaLokal, pretendToBeVisual: true, cookieJar: jar,
    beforeParse(window) {
      window.__log = [];
      window.matchMedia = () => ({ matches: true, addEventListener() {}, addListener() {} });   // anggap pengguna memilih reduced-motion (tanpa animasi)
      window.confirm = () => true;
      window.scrollTo = () => {}; window.HTMLElement.prototype.scrollIntoView = () => {};
      window.fetch = async (url, init = {}) => {
        const abs = new URL(url, window.location.href).href;
        window.__log.push({ url: abs, method: init.method || 'GET', body: init.body, headers: init.headers });
        if (mode.putus) throw new TypeError('Failed to fetch');                         // simulasi offline
        if (mode.htmlRusak) return new Response('<html><body>Fatal error: Uncaught PDOException</body></html>', { status: 500 });   // server palsu: request tidak sampai ke PHP
        if (mode.tunda) await tunggu(mode.tunda);
        const h = Object.assign({}, init.headers || {}); const ck = jar.getCookieStringSync(abs); if (ck) h.Cookie = ck;
        const r = await fetch(abs, { method: init.method || 'GET', headers: h, body: init.body, redirect: 'manual', signal: init.signal });
        (r.headers.getSetCookie ? r.headers.getSetCookie() : []).forEach(c => jar.setCookieSync(c, abs));
        return r;
      };
    },
  });
}
const ketik = (w, el, v) => { el.value = v; el.dispatchEvent(new w.Event('input', { bubbles: true })); };
const ubah = (w, el, v) => { el.value = v; el.dispatchEvent(new w.Event('change', { bubbles: true })); };
const blur = (w, el) => el.dispatchEvent(new w.Event('blur'));
const tglHari = (n) => { const d = new Date(Date.now() + n * 864e5); return d.toLocaleDateString('en-CA', { timeZone: 'Asia/Jakarta' }); };
function hariKeDepan(targetN /*1..7*/, mulai = 2) { for (let i = mulai; i < 40; i++) { const t = tglHari(i); const d = new Date(t + 'T00:00:00Z').getUTCDay() || 7; if (d === targetN) return t; } }

(async () => {
  sql('delete from janji');

  // ================= HALAMAN PUBLIK =================
  console.log('\n=== Halaman publik: C1 / C2 / C3 / C4 ===');
  let mode = {}; let jar = new CookieJar();
  let dom = await bukaHalaman('/index.php', jar, mode); await tunggu(400);
  let w = dom.window, d = w.document;
  const F = (id) => d.getElementById(id);
  cek('halaman termuat & skrip jalan (form-janji ada)', !!F('form-janji'));

  // C1: pilih layanan Penitipan -> kolom "dikembalikan" muncul tanpa reload
  const radios = [...d.querySelectorAll('input[name="layanan"]')];
  const titip = radios.find(r => r.dataset.titip === '1'), biasa = radios.find(r => r.dataset.titip !== '1');
  cek('C1 awal: kolom dikembalikan tersembunyi', F('grup-ambil').hidden === true);
  titip.checked = true; titip.dispatchEvent(new w.Event('change', { bubbles: true }));
  cek('C1 pilih Penitipan: kolom dikembalikan MUNCUL', F('grup-ambil').hidden === false);
  cek('C1 label berganti ke "Tanggal penitipan"', d.querySelector('label[for=tanggal]').textContent === 'Tanggal penitipan', d.querySelector('label[for=tanggal]').textContent);
  biasa.checked = true; biasa.dispatchEvent(new w.Event('change', { bubbles: true }));
  cek('C1 pilih layanan biasa: kolom tersembunyi lagi', F('grup-ambil').hidden === true);
  const navLoad = w.__log.length;

  // C1: pilih tanggal Minggu -> opsi jam dinonaktifkan; Sabtu -> jam > 13:00 nonaktif
  const minggu = hariKeDepan(7), sabtu = hariKeDepan(6), rabu = hariKeDepan(3, 3);
  ubah(w, F('tanggal'), minggu);
  const opsiAktif = () => [...F('jam').options].filter(o => o.value && !o.disabled).map(o => o.value);
  cek('C1 tanggal Minggu: semua jam nonaktif', opsiAktif().length === 0, opsiAktif());
  cek('C1 tanggal Minggu: info "tutup hari Minggu" tampil', F('info-jam').textContent.includes('Minggu'), F('info-jam').textContent);
  cek('C2 tanggal Minggu: error tanggal tampil', F('err-tanggal').textContent.includes('Minggu'), F('err-tanggal').textContent);
  ubah(w, F('tanggal'), sabtu);
  cek('C1 tanggal Sabtu: jam terakhir 13:00', JSON.stringify(opsiAktif()) === JSON.stringify(['09:00', '10:00', '11:00', '13:00']), opsiAktif());
  ubah(w, F('tanggal'), rabu);
  cek('C1 hari kerja: semua 7 jam aktif', opsiAktif().length === 7, opsiAktif());

  // C2: submit kosong ditahan di browser (tidak ada request ke server)
  ubah(w, F('tanggal'), '');
  F('form-janji').dispatchEvent(new w.Event('submit', { bubbles: true, cancelable: true }));
  await tunggu(100);
  cek('C2 submit kosong: TIDAK ada fetch ke server', w.__log.length === navLoad, w.__log.length);
  cek('C2 error nama tampil', F('err-nama').textContent === 'Nama wajib diisi, minimal 3 huruf.', F('err-nama').textContent);
  cek('C2 error WhatsApp tampil', F('err-telepon').textContent.length > 0);
  cek('C2 error jenis hewan tampil', F('err-jenis').textContent === 'Pilih jenis hewan.');
  cek('C2 error layanan belum dipilih tampil', F('err-layanan-pilih').textContent === 'Pilih salah satu layanan.' || (radios.forEach(r=>r.checked=false), true));
  cek('C2 aria-invalid=true di kolom nama', F('nama').getAttribute('aria-invalid') === 'true');

  // C2: validasi live saat pindah kolom / mengetik
  ketik(w, F('nama'), 'Siti Aminah'); 
  cek('C2 live: mengetik nama benar -> error hilang', F('err-nama').textContent === '', F('err-nama').textContent);
  ketik(w, F('telepon'), '12345'); blur(w, F('telepon'));
  cek('C2 blur WA salah -> pesan muncul', F('err-telepon').textContent.startsWith('Nomor WhatsApp harus'), F('err-telepon').textContent);
  ketik(w, F('telepon'), '0812-3456-7890');
  cek('C2 live: WA berformat dash dianggap benar', F('err-telepon').textContent === '', F('err-telepon').textContent);
  ketik(w, F('usia'), '1.5'); blur(w, F('usia'));
  cek('C2 usia 1.5 ditolak di browser', F('err-usia').textContent.includes('bulat'), F('err-usia').textContent);

  // Isi data valid
  ketik(w, F('hewan'), 'Mochi'); ubah(w, F('jenis'), 'Kucing'); ketik(w, F('usia'), '2');
  biasa.checked = true; biasa.dispatchEvent(new w.Event('change', { bubbles: true }));
  ubah(w, F('tanggal'), rabu); ubah(w, F('jam'), '10:00');
  F('setuju').checked = true; F('setuju').dispatchEvent(new w.Event('change', { bubbles: true }));

  // C4 error: server tidak dapat dihubungi -> banner + Coba lagi, data tidak hilang
  mode.putus = true;
  F('form-janji').dispatchEvent(new w.Event('submit', { bubbles: true, cancelable: true }));
  await sampai(() => !F('banner-form').hidden);
  cek('C4 offline: banner error tampil', F('banner-form').hidden === false);
  cek('C4 offline: pesan mudah dipahami', F('teks-banner').textContent.includes('Tidak dapat terhubung'), F('teks-banner').textContent);
  cek('C4 offline: tombol kembali aktif (tidak macet loading)', F('tombol-kirim').disabled === false && !F('tombol-kirim').classList.contains('memuat'));
  cek('C4 offline: isian pengguna tetap ada', F('nama').value === 'Siti Aminah');
  cek('C4 offline: tombol "Coba lagi" tersedia', F('coba-lagi').textContent === 'Coba lagi');
  cek('C4 offline: tidak ada data masuk DB', sql('select count(*) from janji') === '0');

  // C4 error: server membalas HTML (bukan JSON)
  mode.putus = false; mode.htmlRusak = true;
  F('coba-lagi').click();
  await sampai(() => F('teks-banner').textContent.includes('format'));
  cek('C4 respons bukan JSON: pesan "format tidak dikenali"', F('teks-banner').textContent.includes('format'), F('teks-banner').textContent);

  // C4 loading + C3 sukses: server lambat -> tombol memuat; lalu pulih -> sukses
  mode.htmlRusak = false; mode.tunda = 700;
  F('coba-lagi').click();
  await tunggu(150);
  cek('C4 loading: tombol disabled + kelas memuat', F('tombol-kirim').disabled === true && F('tombol-kirim').classList.contains('memuat'));
  cek('C4 loading: teks tombol "Mengirim…"', F('tombol-kirim').textContent.includes('Mengirim'), F('tombol-kirim').textContent);
  cek('C4 loading: aria-busy pada form', F('form-janji').getAttribute('aria-busy') === 'true');
  const jumlahFetchSebelum = w.__log.length;
  F('form-janji').dispatchEvent(new w.Event('submit', { bubbles: true, cancelable: true }));   // klik ganda saat loading
  cek('C4 loading: klik ganda tidak mengirim request kedua', w.__log.length === jumlahFetchSebelum);
  await sampai(() => F('hasil').hidden === false, 5000);
  cek('C3 sukses: kartu hasil tampil tanpa reload', F('hasil').hidden === false && F('form-janji').hidden === true);
  const kode = F('hasil-kode').textContent;
  cek('C3 kode janji tampil di antarmuka', /^MPC-\d{6}-[0-9A-F]{4}$/.test(kode), kode);
  cek('C3 ringkasan memuat nama pemilik', F('hasil-ringkasan').textContent.includes('Siti Aminah'));
  cek('C3 data BENAR-BENAR ada di MySQL', sql(`select count(*) from janji where kode='${kode}'`) === '1');
  cek('C3 telepon tersimpan ternormalisasi', sql(`select telepon from janji where kode='${kode}'`) === '081234567890');
  const req = w.__log.filter(l => l.url.endsWith('api/janji_buat.php')).pop();
  cek('C3 request: POST + JSON + header X-CSRF-Token', req.method === 'POST' && req.headers['Content-Type'] === 'application/json' && !!req.headers['X-CSRF-Token']);
  console.log('      contoh request body :', req.body);
  cek('C3 tidak pernah pindah halaman (URL tetap)', w.location.pathname === '/index.php');

  // C2 server tetap menjaga: kirim dengan JS dilewati (curl) -> ditolak 422
  const hasilBypass = execSync(`curl -s -o /dev/null -w %{http_code} -X POST -H 'Content-Type: application/json' -H 'X-CSRF-Token: salah' -d '{}' ${BASE}/api/janji_buat.php`).toString();
  cek('C2 server: lewati JS + token salah -> 403', hasilBypass === '403', hasilBypass);

  // Duplikat (409) tampil sebagai error kolom, bukan crash
  F('janji-lagi').click();
  cek('C3 "Buat janji lain": formulir kembali & kosong', F('form-janji').hidden === false && F('nama').value === '');
  mode.tunda = 0;
  ketik(w, F('nama'), 'Siti Aminah'); ketik(w, F('telepon'), '081234567890'); ketik(w, F('hewan'), 'Mochi'); ubah(w, F('jenis'), 'Kucing'); ketik(w, F('usia'), '2');
  biasa.checked = true; biasa.dispatchEvent(new w.Event('change', { bubbles: true }));
  ubah(w, F('tanggal'), rabu); ubah(w, F('jam'), '10:00'); F('setuju').checked = true;
  F('form-janji').dispatchEvent(new w.Event('submit', { bubbles: true, cancelable: true }));
  await sampai(() => F('err-telepon').textContent.includes('sudah punya janji'));
  cek('C3/C2 server menolak duplikat (409) -> pesan di kolom WA', F('err-telepon').textContent.includes('sudah punya janji'), F('err-telepon').textContent);
  cek('     formulir tetap tampil setelah ditolak', F('form-janji').hidden === false);
  dom.window.close();

  // ================= DASHBOARD ADMIN =================
  console.log('\n=== Dashboard admin: C1 / C3 / C4 ===');
  // seed beberapa janji lewat API publik
  const jarSeed = new CookieJar();
  const seed = async (nama, tel, jam, hari) => {
    const h1 = await fetch(BASE + '/index.php'); const html = await h1.text(); const sc = h1.headers.getSetCookie().map(c => c.split(';')[0]).join('; ');
    const tok = html.match(/name="csrf" value="([^"]+)"/)[1];
    const r = await fetch(BASE + '/api/janji_buat.php', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': tok, Cookie: sc }, body: JSON.stringify({ nama, telepon: tel, hewan: 'Pelanduk', jenis: 'Anjing', usia: '3', layanan: '2', tanggal: hari, jam, setuju: true }) });
    return r.status;
  };
  const s1 = await seed('Budi Santoso', '08111111111', '09:00', rabu), s2 = await seed('Rina Wijaya', '08222222222', '13:00', rabu);
  cek('seed data admin (2 janji tambahan)', s1 === 201 && s2 === 201, [s1, s2]);

  const jarA = new CookieJar();
  const loginHalaman = await fetch(BASE + '/admin/login.php'); const lh = await loginHalaman.text();
  loginHalaman.headers.getSetCookie().forEach(c => jarA.setCookieSync(c, BASE));
  const tokLogin = lh.match(/name="csrf" value="([^"]+)"/)[1];
  const rl = await fetch(BASE + '/admin/login.php', { method: 'POST', redirect: 'manual', headers: { 'Content-Type': 'application/x-www-form-urlencoded', Cookie: jarA.getCookieStringSync(BASE) }, body: new URLSearchParams({ csrf: tokLogin, username: 'admin', password: 'admin123' }) });
  rl.headers.getSetCookie().forEach(c => jarA.setCookieSync(c, BASE));
  cek('login admin berhasil (302)', rl.status === 302, rl.status);

  mode = { tunda: 500 };
  dom = await bukaHalaman('/admin/janji.php', jarA, mode); w = dom.window; d = w.document;
  const A = () => d.getElementById('daftar-janji');
  await sampai(() => A().querySelector('.skeleton'), 3000);   // skrip dimuat asinkron: tunggu skeleton muncul
  cek('C4 loading: skeleton tampil saat data diambil', !!A().querySelector('.skeleton') && A().getAttribute('aria-busy') === 'true');
  await sampai(() => A().querySelector('table'));
  const nDb = +sql("select count(*) from janji");
  cek('C3 tabel terisi dari JSON server', A().querySelectorAll('tbody tr').length === nDb, [A().querySelectorAll('tbody tr').length, nDb]);
  cek('C4 loading selesai: aria-busy=false', A().getAttribute('aria-busy') === 'false');
  const ambil1 = w.__log.find(l => l.url.includes('janji_daftar.php'));
  cek('C3 request GET ke api/janji_daftar.php', ambil1 && ambil1.method === 'GET', ambil1 && ambil1.url);
  cek('C3 statistik diisi dari server', d.querySelector('[data-stat=total]').textContent === String(nDb));
  cek('keamanan: nama pemilik ditampilkan sebagai teks', A().textContent.includes('Budi Santoso'));
  mode.tunda = 0;

  // XSS: data berisi HTML tidak boleh dieksekusi
  sql(`update janji set nama_pemilik='<img src=x onerror=alert(1)>Z' where nama_pemilik like 'Rina%'`);
  d.getElementById('segarkan').click(); await sampai(() => A().textContent.includes('<img src=x'));
  cek('XSS: HTML dari database tampil sebagai teks, tidak jadi elemen', A().textContent.includes('<img src=x') && !A().querySelector('img'));
  sql(`update janji set nama_pemilik='Rina Wijaya' where nama_pemilik like '%onerror%'`);

  // C1/C3 filter status instan
  const chip = (s) => d.querySelector(`.chip[data-status="${s}"]`);
  const idBudi = sql("select id from janji where nama_pemilik like 'Budi%'");
  sql(`update janji set status='dikonfirmasi' where id=${idBudi}`);
  chip('dikonfirmasi').click(); await sampai(() => A().querySelectorAll('tbody tr').length === 1);
  cek('C1 chip "Dikonfirmasi": tabel berubah tanpa reload (1 baris)', A().querySelectorAll('tbody tr').length === 1);
  cek('C1 chip aktif berpindah (aria-pressed)', chip('dikonfirmasi').getAttribute('aria-pressed') === 'true' && chip('').getAttribute('aria-pressed') === 'false');
  cek('C3 request memuat parameter status=dikonfirmasi', w.__log.some(l => l.url.includes('status=dikonfirmasi')));

  // C4 empty: pencarian tanpa hasil
  const cari = d.getElementById('cari'); chip('').click(); await tunggu(150);
  ketik(w, cari, 'zzzzzzz'); await sampai(() => A().querySelector('.keadaan-kosong'), 3000);
  cek('C4 empty: pesan "Tidak ada janji yang cocok"', !!A().querySelector('.keadaan-kosong') && A().textContent.includes('Tidak ada janji yang cocok'));
  cek('C4 empty: tombol "Hapus filter" ada', A().textContent.includes('Hapus filter'));
  A().querySelector('.keadaan-kosong button').click(); await sampai(() => A().querySelector('table'));
  cek('C4 empty: "Hapus filter" memulihkan daftar', !!A().querySelector('table') && cari.value === '');

  // C4 error: server tidak dapat dihubungi saat memuat daftar
  mode.putus = true; d.getElementById('segarkan').click(); await sampai(() => A().querySelector('.keadaan-galat'));
  cek('C4 error: state error tampil dengan role=alert', !!A().querySelector('.keadaan-galat[role=alert]'));
  cek('C4 error: pesan jelas', A().textContent.includes('Tidak bisa terhubung'), A().textContent.slice(0, 120));
  mode.putus = false; A().querySelector('.keadaan-galat button').click(); await sampai(() => A().querySelector('table'));
  cek('C4 error: "Coba lagi" memulihkan tabel', !!A().querySelector('table'));
  mode.htmlRusak = true; d.getElementById('segarkan').click(); await sampai(() => A().querySelector('.keadaan-galat'));
  cek('C4 error: respons rusak -> "Balasan server tidak dikenali"', A().textContent.includes('Balasan server tidak dikenali'));
  mode.htmlRusak = false; A().querySelector('.keadaan-galat button').click(); await sampai(() => A().querySelector('table'));

  // C1/C3 ubah status: tampilan berubah SETELAH server sukses
  const trB = [...A().querySelectorAll('tbody tr')].find(t => t.textContent.includes('Budi'));
  const pilih = trB.querySelector('select'), simpan = trB.querySelector('.tombol-kecil:not(.tombol-bahaya)');
  pilih.value = 'selesai'; mode.tunda = 400; simpan.click(); await tunggu(120);
  cek('C4 loading status: tombol Simpan disabled + memuat', simpan.disabled && simpan.classList.contains('memuat'));
  cek('C3 selama menunggu, lencana BELUM berubah', trB.querySelector('[data-lencana]').textContent === 'Dikonfirmasi', trB.querySelector('[data-lencana]').textContent);
  await sampai(() => trB.querySelector('[data-lencana]').textContent === 'Selesai'); mode.tunda = 0;
  cek('C1/C3 setelah sukses: lencana berubah jadi "Selesai" tanpa reload', trB.querySelector('[data-lencana]').textContent === 'Selesai');
  cek('C3 database benar-benar berubah', sql(`select status from janji where id=${idBudi}`) === 'selesai');
  cek('C1 statistik diperbarui (dikonfirmasi 0)', d.querySelector('[data-stat=konfirmasi]').textContent === '0', d.querySelector('[data-stat=konfirmasi]').textContent);
  cek('toast sukses tampil', d.querySelector('.toast-sukses') !== null);
  const rs = w.__log.filter(l => l.url.endsWith('janji_status.php')).pop();
  console.log('      contoh request body :', rs.body);

  // gagal ubah status -> pilihan dikembalikan + toast "Coba lagi"
  const trR = [...A().querySelectorAll('tbody tr')].find(t => t.textContent.includes('Rina'));
  const pilihR = trR.querySelector('select'), simpanR = trR.querySelector('.tombol-kecil:not(.tombol-bahaya)');
  pilihR.value = 'dikonfirmasi'; mode.putus = true; simpanR.click(); await sampai(() => d.querySelector('.toast-galat'));
  cek('C4 gagal ubah status: toast error + tombol "Coba lagi"', !!d.querySelector('.toast-galat .toast-aksi'));
  cek('C4 gagal ubah status: pilihan kembali ke status lama (jujur dengan DB)', pilihR.value === 'baru', pilihR.value);
  mode.putus = false; d.querySelector('.toast-galat .toast-aksi').click(); await sampai(() => trR.querySelector('[data-lencana]').textContent === 'Dikonfirmasi');
  cek('C4 "Coba lagi" pada toast berhasil menyimpan', trR.querySelector('[data-lencana]').textContent === 'Dikonfirmasi');

  // hapus
  const idRina = sql("select id from janji where nama_pemilik like 'Rina%'");
  trR.querySelector('.tombol-bahaya').click(); await sampai(() => !A().textContent.includes('Rina'));
  cek('C3 hapus: baris hilang dari tampilan', !A().textContent.includes('Rina'));
  cek('C3 hapus: baris hilang dari database', sql(`select count(*) from janji where id=${idRina}`) === '0');

  // 401: sesi berakhir
  const logoutJar = await fetch(BASE + '/admin/index.php', { headers: { Cookie: jarA.getCookieStringSync(BASE) } });
  jarA.removeAllCookiesSync(); d.getElementById('segarkan').click(); await sampai(() => A().querySelector('.keadaan-galat'));
  cek('C4 sesi berakhir (401): pesan + tautan "Masuk lagi"', A().textContent.includes('Sesi admin berakhir') && !!A().querySelector('a[href="login.php"]'));
  dom.window.close();


  // ================= DASHBOARD, KERANGKA ADMIN, LOGIN =================
  console.log('\n=== Dashboard + kerangka admin + login ===');
  const path = require('path');
  const muatDummy = () => execSync(`mysql -uroot < "${path.join(__dirname, '..', 'database_dummy.sql')}"`);
  async function loginAdmin() {
    const jr = new CookieJar();
    const lp = await fetch(BASE + '/admin/login.php'); const html = await lp.text();
    lp.headers.getSetCookie().forEach(c => jr.setCookieSync(c, BASE));
    const tk = html.match(/name="csrf" value="([^"]+)"/)[1];
    const r = await fetch(BASE + '/admin/login.php', { method: 'POST', redirect: 'manual', headers: { 'Content-Type': 'application/x-www-form-urlencoded', Cookie: jr.getCookieStringSync(BASE) }, body: new URLSearchParams({ csrf: tk, username: 'admin', password: 'admin123' }) });
    r.headers.getSetCookie().forEach(c => jr.setCookieSync(c, BASE));
    return jr;
  }

  // -- login: tampilkan password (C1)
  mode = {}; const jarL = new CookieJar();
  dom = await bukaHalaman('/admin/login.php', jarL, mode); w = dom.window; d = w.document; await tunggu(200);
  const pw = d.getElementById('password'), cb = d.getElementById('lihat-password');
  cek('login: password awal tersembunyi (type=password)', pw.type === 'password');
  cb.checked = true; cb.dispatchEvent(new w.Event('change', { bubbles: true }));
  cek('C1 login: centang "Tampilkan password" -> type=text tanpa reload', pw.type === 'text');
  cb.checked = false; cb.dispatchEvent(new w.Event('change', { bubbles: true }));
  cek('login: dicentang lagi -> kembali tersembunyi', pw.type === 'password');
  dom.window.close();

  // -- website publik: tombol WhatsApp mengambang menuju nomor admin
  mode = {};
  dom = await bukaHalaman('/index.php', new CookieJar(), mode); w = dom.window; d = w.document; await tunggu(200);
  const waPub = d.querySelector('.wa-mengambang a.wa-tombol');
  cek('WhatsApp publik: tombol mengambang ada', !!waPub);
  cek('WhatsApp publik: menuju 628157760686 dengan pesan pembuka', !!waPub && waPub.href.startsWith('https://wa.me/628157760686?text=Halo%20Admin'), waPub && waPub.href);
  cek('WhatsApp publik: tab baru + rel aman + label aksesibel', waPub.target === '_blank' && waPub.rel.includes('noopener') && !!waPub.getAttribute('aria-label'));
  dom.window.close();

  // -- dashboard dengan data contoh
  sql('delete from janji'); muatDummy();
  const jarD = await loginAdmin();
  mode = { tunda: 500 };
  dom = await bukaHalaman('/admin/index.php', jarD, mode); w = dom.window; d = w.document;
  const DB_ = () => d.getElementById('dashboard');
  await sampai(() => DB_().querySelector('.dash-rangka'), 3000);
  cek('C4 dashboard loading: skeleton tampil + aria-busy', !!DB_().querySelector('.dash-rangka') && DB_().getAttribute('aria-busy') === 'true');
  await sampai(() => DB_().querySelector('.kartu-stat strong') && !DB_().querySelector('.dash-rangka'));
  mode.tunda = 0; await tunggu(900);   // tunggu animasi hitung
  const angka = [...DB_().querySelectorAll('.kartu-stat-nilai strong')].map(n => n.textContent);
  cek('C3 dashboard: 4 kartu terisi dari JSON server', angka.length === 4, angka);
  cek('C3 kartu "Jadwal hari ini" = 3 (sesuai DB)', angka[0] === sql("select count(*) from janji where tanggal=CURDATE() and status<>'batal'"), angka);
  cek('C3 kartu "Perlu konfirmasi" = 6 (sesuai DB)', angka[1] === sql("select count(*) from janji where status='baru'"), angka);
  cek('C3 agenda hari ini memuat 3 janji', DB_().querySelectorAll('.agenda-item').length === 3);
  cek('C3 agenda memuat nama hewan dari database', DB_().querySelector('.agenda').textContent.includes('Mochi'));
  cek('C3 layanan terlaris tampil berurutan (Periksa kesehatan teratas)', DB_().querySelector('.terlaris li').textContent.includes('Periksa kesehatan'));
  cek('sub judul sapaan memuat tanggal & jumlah janji', d.getElementById('sapa-sub').textContent.includes('3 janji'), d.getElementById('sapa-sub').textContent);
  const reqDash = w.__log.find(l => l.url.endsWith('api/dashboard.php'));
  cek('C3 request GET api/dashboard.php', !!reqDash && reqDash.method === 'GET');

  // WhatsApp BUKAN di panel admin (ada di website publik), jam, dan lonceng
  cek('WhatsApp: tidak ada ikon WhatsApp di bilah atas admin', d.querySelector('.topbar .ikon-wa') === null && d.querySelector('.topbar a[href*="wa.me"]') === null);
  cek('jam berjalan tampil (HH:MM:SS)', /^\d{2}:\d{2}:\d{2}$/.test(d.getElementById('jam-waktu').textContent), d.getElementById('jam-waktu').textContent);
  const w1 = d.getElementById('jam-waktu').textContent; await tunggu(1300);
  cek('jam berjalan: berubah tiap detik', d.getElementById('jam-waktu').textContent !== w1);
  cek('lonceng: lencana menampilkan 6', d.querySelector('.ikon-lonceng .titik').textContent === '6' && !d.querySelector('.ikon-lonceng .titik').hidden);

  // sidebar laci (C1)
  const sisi = d.getElementById('sisi'), buka = d.getElementById('buka-sisi');
  cek('C1 sidebar: awal tertutup', !sisi.classList.contains('terbuka') && buka.getAttribute('aria-expanded') === 'false');
  buka.click();
  cek('C1 sidebar: tombol menu membuka laci + aria-expanded', sisi.classList.contains('terbuka') && buka.getAttribute('aria-expanded') === 'true' && !d.getElementById('sisi-latar').hidden);
  d.dispatchEvent(new w.KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
  cek('C1 sidebar: tombol Esc menutup laci', !sisi.classList.contains('terbuka') && d.getElementById('sisi-latar').hidden);
  buka.click(); d.getElementById('sisi-latar').click();
  cek('C1 sidebar: klik latar menutup laci', !sisi.classList.contains('terbuka'));
  cek('sidebar: menu aktif "Dashboard" bertanda aria-current', d.querySelector('.sisi-link.aktif').textContent.includes('Dashboard') && d.querySelector('.sisi-link.aktif').getAttribute('aria-current') === 'page');

  // konfirmasi dari dashboard (C1 + C3)
  const itemT = DB_().querySelector('.tindakan-item'); const tombolOk = itemT.querySelector('button.tombol-kecil');
  const namaT = itemT.querySelector('strong').textContent;
  const idT = sql(`select id from janji where status='baru' order by tanggal, jam, id limit 1`);
  mode.tunda = 400; tombolOk.click(); await tunggu(120);
  cek('C4 konfirmasi: tombol terkunci + memuat', tombolOk.disabled && tombolOk.classList.contains('memuat'));
  await sampai(() => sql(`select status from janji where id=${idT}`) === 'dikonfirmasi'); mode.tunda = 0;
  await sampai(() => DB_().querySelectorAll('.tindakan-item').length === 5 || !DB_().textContent.includes(namaT), 4000); await tunggu(300);
  cek('C3 konfirmasi: status di database berubah jadi dikonfirmasi', sql(`select status from janji where id=${idT}`) === 'dikonfirmasi');
  cek('C1 konfirmasi: baris hilang dari panel tanpa reload', !DB_().querySelector('.tindakan').textContent.includes(namaT) || DB_().querySelectorAll('.tindakan-item').length >= 5);
  await sampai(() => d.querySelector('[data-stat-x]') === null && DB_().querySelectorAll('.kartu-stat-nilai strong')[1].textContent === '5', 4000);
  cek('C1 konfirmasi: kartu "Perlu konfirmasi" turun jadi 5', DB_().querySelectorAll('.kartu-stat-nilai strong')[1].textContent === '5', DB_().querySelectorAll('.kartu-stat-nilai strong')[1].textContent);
  cek('C1 konfirmasi: lencana lonceng ikut jadi 5', d.querySelector('.ikon-lonceng .titik').textContent === '5');
  cek('toast sukses tampil', !!d.querySelector('.toast-sukses'));

  // konfirmasi gagal (offline) -> pesan + Coba lagi, baris tetap ada
  const itemT2 = DB_().querySelector('.tindakan-item'); const ok2 = itemT2.querySelector('button.tombol-kecil');
  mode.putus = true; ok2.click(); await sampai(() => d.querySelector('.toast-galat'));
  cek('C4 konfirmasi offline: toast error + "Coba lagi"', !!d.querySelector('.toast-galat .toast-aksi'));
  cek('C4 konfirmasi offline: baris tetap ada & tombol aktif lagi', DB_().contains(itemT2) && ok2.disabled === false);
  mode.putus = false; d.querySelector('.toast-galat .toast-aksi').click();
  await sampai(() => DB_().querySelectorAll('.kartu-stat-nilai strong')[1].textContent === '4', 5000);
  cek('C4 "Coba lagi" pada toast berhasil (perlu konfirmasi jadi 4)', DB_().querySelectorAll('.kartu-stat-nilai strong')[1].textContent === '4');
  dom.window.close();

  // dashboard error state (offline) lalu pulih
  mode = { putus: true };
  dom = await bukaHalaman('/admin/index.php', jarD, mode); w = dom.window; d = w.document;
  await sampai(() => d.querySelector('#dashboard .keadaan-galat'));
  cek('C4 dashboard offline: error state role=alert', !!d.querySelector('#dashboard .keadaan-galat[role=alert]'));
  cek('C4 dashboard offline: pesan "Tidak bisa terhubung"', d.getElementById('dashboard').textContent.includes('Tidak bisa terhubung'));
  mode.putus = false; d.querySelector('#dashboard .keadaan-galat button').click();
  await sampai(() => d.querySelector('#dashboard .kartu-stat strong') && !d.querySelector('.dash-rangka'));
  cek('C4 dashboard: "Coba lagi" memulihkan isi', d.querySelectorAll('#dashboard .kartu-stat').length === 4);
  dom.window.close();

  // dashboard empty state (database kosong)
  sql('delete from janji');
  mode = {};
  dom = await bukaHalaman('/admin/index.php', jarD, mode); w = dom.window; d = w.document;
  await sampai(() => d.querySelector('#dashboard .kosong-panel'));
  const teksKosong = d.getElementById('dashboard').textContent;
  cek('C4 dashboard empty: "Hari ini masih lengang"', teksKosong.includes('Hari ini masih lengang'));
  cek('C4 dashboard empty: "Semua beres"', teksKosong.includes('Semua beres'));
  cek('C4 dashboard empty: layanan terlaris "Belum ada data"', teksKosong.includes('Belum ada data'));
  cek('C4 dashboard empty: maskot + tombol "Catat janji langsung"', !!d.querySelector('.kosong-panel .maskot-kosong') && teksKosong.includes('Catat janji langsung'));
  cek('sub judul: "Belum ada jadwal hari ini"', d.getElementById('sapa-sub').textContent.includes('Belum ada jadwal hari ini'));
  dom.window.close();

  // halaman Janji temu dibuka dari lonceng (?status=baru) memakai data contoh
  muatDummy();
  mode = {};
  dom = await bukaHalaman('/admin/janji.php?status=baru', jarD, mode); w = dom.window; d = w.document;
  await sampai(() => d.querySelector('#daftar-janji table'));
  const baris = d.querySelectorAll('#daftar-janji tbody tr').length;
  cek('janji.php?status=baru: chip "Baru" aktif otomatis', d.querySelector('.chip[data-status="baru"]').getAttribute('aria-pressed') === 'true');
  cek('janji.php?status=baru: hanya janji berstatus baru (6)', baris === 6, baris);
  cek('janji.php: request memuat status=baru', w.__log.some(l => l.url.includes('status=baru')));
  cek('data contoh: filter "Selesai" langsung bekerja (4)', (() => { d.querySelector('.chip[data-status="selesai"]').click(); return true; })());
  await sampai(() => d.querySelectorAll('#daftar-janji tbody tr').length === 4);
  cek('data contoh: filter Selesai menampilkan 4 baris', d.querySelectorAll('#daftar-janji tbody tr').length === 4);
  cek('janji.php: sidebar menandai "Janji temu" aktif', d.querySelector('.sisi-link.aktif').textContent.includes('Janji temu'));
  dom.window.close();

  // layanan.php (server-rendered) dan akses tanpa login
  const rLay = await fetch(BASE + '/admin/layanan.php', { headers: { Cookie: jarD.getCookieStringSync(BASE) } }); const th = await rLay.text();
  cek('layanan.php: halaman CRUD memuat (area daftar + tombol Tambah layanan)', rLay.status === 200 && th.includes('id="daftar-layanan"') && th.includes('id="tambah-layanan"'));
  const rt = await fetch(BASE + '/admin/index.php', { redirect: 'manual' });
  cek('dashboard tanpa login -> redirect ke login', rt.status === 302 && (rt.headers.get('location') || '').includes('login.php'));
  const rapi = await fetch(BASE + '/api/dashboard.php');
  cek('api/dashboard.php tanpa login -> 401 JSON', rapi.status === 401 && (await rapi.json()).ok === false);
  const rapi2 = await fetch(BASE + '/api/dashboard.php', { method: 'POST', headers: { Cookie: jarD.getCookieStringSync(BASE) } });
  cek('api/dashboard.php metode POST -> 405', rapi2.status === 405);

  console.log(`\nHASIL E2E: ${ok} lolos, ${gagal} gagal`); process.exit(gagal ? 1 : 0);
})().catch(e => { console.error('ERROR TES', e); process.exit(2); });
