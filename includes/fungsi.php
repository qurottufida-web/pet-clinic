<?php
// Fungsi bantu yang dipakai semua halaman. Selalu di-require paling atas.
// Cookie sesi tidak bisa dibaca JavaScript dan tidak ikut terkirim dari situs lain
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/sheets.php';

const JENIS_HEWAN = ['Kucing', 'Anjing', 'Kelinci', 'Hamster', 'Burung', 'Lainnya'];
const JAM_PRAKTIK = ['09:00', '10:00', '11:00', '13:00', '14:00', '15:00', '16:00'];
const STATUS_JANJI = ['baru', 'dikonfirmasi', 'selesai', 'batal'];
const JAM_TERAKHIR_SABTU = '13:00';   // Sabtu buka 09:00-14:00, jadi slot terakhir pukul 13:00

// Mengamankan teks sebelum dicetak ke HTML (mencegah XSS)
function e($teks): string {
    return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8');
}

// ---- CSRF: token rahasia agar form hanya bisa dikirim dari halaman kita ----
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}
function csrf_valid(): bool {
    return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}

// ---- Pesan sekali tampil (flash) ----
function ambil_flash(string $kunci) {
    $nilai = $_SESSION[$kunci] ?? null;
    unset($_SESSION[$kunci]);
    return $nilai;
}

// ---- Login admin ----
// Akun yang sedang login, dibaca dari database (akun yang sudah dihapus langsung kehilangan akses)
function akun_aktif(): ?array {
    if (empty($_SESSION['admin_id'])) return null;
    $st = db()->prepare('SELECT id, username, nama, peran FROM admin WHERE id = ?');
    $st->execute([$_SESSION['admin_id']]);
    return $st->fetch() ?: null;
}
function wajib_admin(): void {
    if (!akun_aktif()) {
        unset($_SESSION['admin_id']);
        header('Location: login.php');
        exit;
    }
}

// ---- Format tampilan ----
function rupiah(int $angka): string {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}
function tgl(?string $tanggal): string {
    if (!$tanggal) return '-';
    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $t = strtotime($tanggal);
    return date('j', $t) . ' ' . $bulan[(int)date('n', $t)] . ' ' . date('Y', $t);
}

// 8 -> "8 bulan", 24 -> "2 tahun", 15 -> "1 tahun 3 bulan"
function label_usia(int $bulan): string {
    $t = intdiv($bulan, 12); $b = $bulan % 12;
    if ($t === 0) return $b . ' bulan';
    return $t . ' tahun' . ($b ? ' ' . $b . ' bulan' : '');
}

// ---- Data layanan (indeks array = id layanan) ----
function semua_layanan(): array {
    $hasil = [];
    foreach (db()->query('SELECT * FROM layanan ORDER BY id') as $baris) {
        $hasil[(int)$baris['id']] = $baris;
    }
    return $hasil;
}

// ---- Aturan jam praktik (dipakai validasi server DAN dikirim ke klien lewat js/form.js) ----
// Minggu tutup, Sabtu sampai 13:00, dan bila tanggalnya hari ini, jam yang sudah lewat dibuang.
function jam_untuk_tanggal(string $tanggal): array {
    $d = DateTime::createFromFormat('Y-m-d', $tanggal);
    if (!$d || $d->format('Y-m-d') !== $tanggal) return [];
    $hari = (int)$d->format('N');                       // 1 = Senin ... 7 = Minggu
    if ($hari === 7) return [];
    $jam = JAM_PRAKTIK;
    if ($hari === 6) $jam = array_values(array_filter($jam, fn($j) => $j <= JAM_TERAKHIR_SABTU));
    if ($tanggal === date('Y-m-d')) $jam = array_values(array_filter($jam, fn($j) => $j > date('H:i')));
    return $jam;
}

// Menyeragamkan nomor: "0812-3456-7890", "+62 812 3456 7890", "6281234567890" -> "081234567890"
function normalisasi_telepon(string $nomor): string {
    $n = preg_replace('/[\s\-().]/', '', trim($nomor));
    if (strpos($n, '+62') === 0) $n = '0' . substr($n, 3);
    elseif (strpos($n, '62') === 0) $n = '0' . substr($n, 2);
    return $n;
}

// ---- Validasi sisi server (JavaScript saja tidak cukup, karena bisa dilewati) ----
// Aturannya SENGAJA sama dengan js/validasi.js. Mengembalikan [daftar_error, data_bersih]
function validasi_janji(array $in, array $layanan, array $opsi = []): array {
    // $opsi['admin']          : admin yang mencatat, jadi persetujuan data tidak diminta
    // $opsi['lewati_jadwal']  : saat mengedit janji lama dengan tanggal dan jam yang tidak diubah (aturan Minggu/lampau tidak diterapkan ulang)
    $err = [];
    if (!empty($opsi['admin'])) $in['setuju'] = '1';
    $lewati = !empty($opsi['lewati_jadwal']);

    $nama = trim((string)($in['nama'] ?? ''));
    if (mb_strlen($nama) < 3) $err['nama'] = 'Nama wajib diisi, minimal 3 huruf.';
    elseif (!preg_match('/\p{L}/u', $nama)) $err['nama'] = 'Nama harus berisi huruf.';

    $telepon = normalisasi_telepon((string)($in['telepon'] ?? ''));
    if (!preg_match('/^08[0-9]{8,11}$/', $telepon)) $err['telepon'] = 'Nomor WhatsApp harus diawali 08 dan berisi 10 sampai 13 angka.';

    $hewan = trim((string)($in['hewan'] ?? ''));
    if ($hewan === '') $err['hewan'] = 'Nama hewan wajib diisi.';

    $jenis = $in['jenis'] ?? '';
    if (!is_string($jenis) || !in_array($jenis, JENIS_HEWAN, true)) $err['jenis'] = 'Pilih jenis hewan.';

    $usia = trim((string)($in['usia'] ?? ''));
    $satuan = ($in['usia_satuan'] ?? 'tahun') === 'bulan' ? 'bulan' : 'tahun';
    $usiaBulan = ctype_digit($usia) ? (int)$usia * ($satuan === 'tahun' ? 12 : 1) : -1;
    if ($usiaBulan < 0 || $usiaBulan > 360) $err['usia'] = 'Isi usia dengan angka bulat, paling tua 30 tahun (360 bulan).';

    $layananId = (int)($in['layanan'] ?? 0);
    if (!isset($layanan[$layananId])) $err['layanan'] = 'Pilih salah satu layanan.';
    $titip = isset($layanan[$layananId]) && (int)$layanan[$layananId]['perlu_ambil'] === 1;

    $tanggal = (string)($in['tanggal'] ?? '');
    $d = DateTime::createFromFormat('Y-m-d', $tanggal);
    $tanggalValid = $d && $d->format('Y-m-d') === $tanggal;
    if (!$tanggalValid) $err['tanggal'] = 'Pilih tanggal yang valid.';
    elseif (!$lewati && $tanggal < date('Y-m-d')) $err['tanggal'] = 'Tanggal tidak boleh sebelum hari ini.';
    elseif (!$lewati && (int)$d->format('N') === 7) $err['tanggal'] = 'Klinik tutup pada hari Minggu. Pilih hari lain.';

    $jam = (string)($in['jam'] ?? '');
    if (!in_array($jam, JAM_PRAKTIK, true)) $err['jam'] = 'Pilih jam yang tersedia.';
    elseif (!$lewati && !isset($err['tanggal']) && !in_array($jam, jam_untuk_tanggal($tanggal), true)) {
        $err['jam'] = ((int)$d->format('N') === 6 && $jam > JAM_TERAKHIR_SABTU)
            ? 'Hari Sabtu klinik buka sampai pukul 14:00. Pilih jam lebih awal.'
            : 'Jam ini sudah lewat. Pilih jam yang lebih akhir.';
    }

    $ambil = null;
    if ($titip) {
        $ambil = (string)($in['ambil'] ?? '');
        $a = DateTime::createFromFormat('Y-m-d', $ambil);
        if (!$a || $a->format('Y-m-d') !== $ambil) $err['ambil'] = 'Pilih tanggal dikembalikan.';
        elseif (!isset($err['tanggal']) && $ambil <= $tanggal) $err['ambil'] = 'Tanggal dikembalikan harus setelah tanggal penitipan.';
    }

    if (empty($in['setuju'])) $err['setuju'] = 'Centang dulu untuk melanjutkan.';

    $bersih = [
        'nama' => $nama, 'telepon' => $telepon, 'hewan' => $hewan, 'jenis' => is_string($jenis) ? $jenis : '',
        'usia' => $usiaBulan, 'layanan_id' => $layananId, 'tanggal' => $tanggal, 'jam' => $jam,
        'ambil' => $ambil, 'titip' => $titip,
        'catatan' => mb_substr(trim((string)($in['keluhan'] ?? '')), 0, 200),
    ];
    return [$err, $bersih];
}

// ---- Menyimpan janji (dipakai simpan.php DAN api/janji_buat.php, supaya aturannya satu) ----
// Hasil: ['ok'=>true,'kode'=>..,'ringkasan'=>[..],'sheets'=>bool]
//     atau ['ok'=>false,'status'=>422|409,'errors'=>[kolom=>pesan]]
function simpan_janji(array $in, array $opsi = []): array {
    $layanan = semua_layanan();
    [$err, $d] = validasi_janji($in, $layanan, $opsi);
    if ($err) return ['ok' => false, 'status' => 422, 'errors' => $err];

    // Cegah daftar dua kali
    $st = db()->prepare("SELECT COUNT(*) FROM janji WHERE telepon = ? AND tanggal = ? AND layanan_id = ? AND status <> 'batal'");
    $st->execute([$d['telepon'], $d['tanggal'], $d['layanan_id']]);
    if ((int)$st->fetchColumn() > 0) {
        return ['ok' => false, 'status' => 409, 'errors' => ['telepon' => 'Nomor ini sudah punya janji untuk layanan dan tanggal tersebut.']];
    }

    // Batasi jumlah janji per jam (penitipan tidak dibatasi)
    if (!$d['titip']) {
        $st = db()->prepare("SELECT COUNT(*) FROM janji WHERE tanggal = ? AND jam = ? AND status <> 'batal'");
        $st->execute([$d['tanggal'], $d['jam']]);
        if ((int)$st->fetchColumn() >= MAKS_PER_JAM) {
            return ['ok' => false, 'status' => 409, 'errors' => ['jam' => 'Jam ini sudah penuh. Silakan pilih jam lain.']];
        }
    }

    // Simpan ke database (prepared statement: aman dari SQL injection)
    $kode = 'MPC-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
    $st = db()->prepare('INSERT INTO janji (kode, nama_pemilik, telepon, nama_hewan, jenis_hewan, usia_bulan, layanan_id, tanggal, jam, tanggal_ambil, catatan)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $st->execute([$kode, $d['nama'], $d['telepon'], $d['hewan'], $d['jenis'], $d['usia'], $d['layanan_id'],
                  $d['tanggal'], $d['jam'], $d['ambil'], $d['catatan'] !== '' ? $d['catatan'] : null]);
    $id = (int)db()->lastInsertId();

    // Salinan ke Google Spreadsheet lewat Apps Script (gagal tidak membatalkan janji)
    $terkirim = kirimKeSheets([
        'aksi' => 'tambah', 'kode' => $kode, 'dibuat' => date('Y-m-d H:i:s'),
        'nama' => $d['nama'], 'telepon' => $d['telepon'], 'hewan' => $d['hewan'], 'jenis' => $d['jenis'],
        'usia' => label_usia($d['usia']), 'layanan' => $layanan[$d['layanan_id']]['nama'],
        'tanggal' => $d['tanggal'], 'jam' => $d['jam'], 'tanggal_ambil' => $d['ambil'] ?? '',
        'catatan' => $d['catatan'], 'status' => 'baru',
    ]);
    db()->prepare('UPDATE janji SET dikirim_sheets = ? WHERE id = ?')->execute([$terkirim ? 1 : 0, $id]);

    if (empty($opsi['admin'])) $_SESSION['kode_terakhir'] = $kode;   // hanya pendaftar ini yang boleh melihat ringkasannya (sukses.php)
    return [
        'ok' => true, 'kode' => $kode, 'sheets' => $terkirim,
        'ringkasan' => [
            'pemilik' => $d['nama'], 'whatsapp' => $d['telepon'],
            'hewan' => $d['hewan'] . ' (' . $d['jenis'] . ', ' . label_usia($d['usia']) . ')',
            'layanan' => $layanan[$d['layanan_id']]['nama'], 'titip' => $d['titip'],
            'tanggal' => tgl($d['tanggal']), 'jam' => $d['jam'],
            'tanggal_ambil' => $d['titip'] ? tgl($d['ambil']) : null,
            'status' => 'baru',
        ],
    ];
}

// ---- Data dashboard admin (dipakai api/janji_daftar.php, janji_status.php, janji_hapus.php) ----
function statistik_janji(): array {
    $st = db()->prepare("SELECT COUNT(*) AS total,
                                COALESCE(SUM(status = 'baru'), 0) AS baru,
                                COALESCE(SUM(status = 'dikonfirmasi'), 0) AS konfirmasi,
                                COALESCE(SUM(tanggal = ? AND status <> 'batal'), 0) AS hari_ini
                         FROM janji");
    $st->execute([date('Y-m-d')]);   // tanggal dari PHP (Asia/Jakarta) supaya tidak bergantung zona waktu server MySQL
    $r = $st->fetch();
    return ['total' => (int)$r['total'], 'baru' => (int)$r['baru'], 'konfirmasi' => (int)$r['konfirmasi'], 'hari_ini' => (int)$r['hari_ini']];
}

// Mengubah satu baris database menjadi bentuk JSON (nilai mentah; klien yang menampilkannya aman lewat textContent)
function baris_janji_json(array $j): array {
    return [
        'id' => (int)$j['id'], 'kode' => $j['kode'], 'layanan_id' => (int)$j['layanan_id'],
        'tanggal_ambil' => $j['tanggal_ambil'], 'biaya' => (int)$j['biaya'], 'catatan' => $j['catatan'],
        'nama_pemilik' => $j['nama_pemilik'], 'telepon' => $j['telepon'],
        'nama_hewan' => $j['nama_hewan'], 'jenis_hewan' => $j['jenis_hewan'], 'usia_bulan' => (int)$j['usia_bulan'], 'usia_label' => label_usia((int)$j['usia_bulan']),
        'layanan' => $j['layanan'], 'perlu_ambil' => (bool)$j['perlu_ambil'],
        'tanggal' => $j['tanggal'], 'tanggal_label' => tgl($j['tanggal']), 'jam' => $j['jam'],
        'tanggal_ambil_label' => $j['tanggal_ambil'] ? tgl($j['tanggal_ambil']) : null,
        'status' => $j['status'], 'dikirim_sheets' => (bool)$j['dikirim_sheets'],
    ];
}

function daftar_janji(string $status, string $q): array {
    $where = []; $param = [];
    if (in_array($status, STATUS_JANJI, true)) { $where[] = 'j.status = ?'; $param[] = $status; }
    if ($q !== '') {
        $where[] = '(j.nama_pemilik LIKE ? OR j.nama_hewan LIKE ? OR j.telepon LIKE ? OR j.kode LIKE ?)';
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';   // % dan _ dari pengguna dianggap huruf biasa
        array_push($param, $like, $like, $like, $like);
    }
    $sql = 'SELECT j.*, l.nama AS layanan, l.perlu_ambil FROM janji j JOIN layanan l ON l.id = j.layanan_id'
         . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
         . ' ORDER BY j.tanggal DESC, j.jam DESC, j.id DESC LIMIT 200';
    $st = db()->prepare($sql);
    $st->execute($param);
    return array_map('baris_janji_json', $st->fetchAll());
}


// ---- Dashboard admin (WEB-03): satu fungsi yang dipakai api/dashboard.php ----

// Tautan WhatsApp ke nomor admin. Nomor diambil dari config.php (ADMIN_WA); bila belum ada, dipakai nomor bawaan.
function nomor_wa_admin(): string {
    $nomor = defined('ADMIN_WA') ? (string)ADMIN_WA : '628157760686';
    return preg_replace('/\D/', '', $nomor);
}
function tautan_wa_admin(string $pesan = 'Halo Admin Mochi Pet Clinic, saya ingin bertanya.'): string {
    return 'https://wa.me/' . nomor_wa_admin() . '?text=' . rawurlencode($pesan);
}

// "Admin Klinik" -> "AK"
function inisial(string $nama): string {
    $kata = preg_split('/\s+/u', trim($nama)) ?: [];
    $hasil = '';
    foreach (array_slice($kata, 0, 2) as $k) $hasil .= mb_strtoupper(mb_substr($k, 0, 1));
    return $hasil !== '' ? $hasil : 'A';
}

const SELECT_JANJI_LENGKAP = 'SELECT j.*, l.nama AS layanan, l.perlu_ambil FROM janji j JOIN layanan l ON l.id = j.layanan_id';

// Menjalankan query ber-parameter lalu mengembalikan semua barisnya / satu angka
function ambil_semua(string $sql, array $param = []): array { $st = db()->prepare($sql); $st->execute($param); return $st->fetchAll(); }
function ambil_angka(string $sql, array $param = []): int { $st = db()->prepare($sql); $st->execute($param); return (int)$st->fetchColumn(); }

// Omset 6 bulan terakhir: jumlah biaya janji yang sudah selesai
function data_omset(): array {
    $singkat = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $hasil = [];
    for ($i = 5; $i >= 0; $i--) {
        $awal = new DateTime("first day of -$i month");
        $hasil[] = ['label' => $singkat[(int)$awal->format('n')], 'jumlah' => ambil_angka(
            "SELECT COALESCE(SUM(biaya), 0) FROM janji WHERE status = 'selesai' AND tanggal BETWEEN ? AND ?",
            [$awal->format('Y-m-01'), $awal->format('Y-m-t')])];
    }
    return $hasil;
}

function data_dashboard(): array {
    $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $tgl = new DateTime('today');                       // zona waktu Asia/Jakarta (diatur di config.php)
    $hariIni = $tgl->format('Y-m-d');
    $awalBulan = $tgl->format('Y-m-01');
    $akhirBulan = $tgl->format('Y-m-t');

    // Agenda hari ini (tidak termasuk yang dibatalkan)
    $agenda = ambil_semua(SELECT_JANJI_LENGKAP . " WHERE j.tanggal = ? AND j.status <> 'batal' ORDER BY j.jam, j.id", [$hariIni]);

    // Janji berstatus "baru" = menunggu konfirmasi admin (6 teratas yang paling dekat jadwalnya)
    $jumlahPerlu = ambil_angka("SELECT COUNT(*) FROM janji WHERE status = 'baru'");
    $perlu = ambil_semua(SELECT_JANJI_LENGKAP . " WHERE j.status = 'baru' ORDER BY j.tanggal, j.jam, j.id LIMIT 6");

    $bulanIni = ambil_angka("SELECT COUNT(*) FROM janji WHERE status <> 'batal' AND tanggal BETWEEN ? AND ?", [$awalBulan, $akhirBulan]);

    // Hewan yang sedang menginap: layanan penitipan, sudah dikonfirmasi, hari ini berada di antara tanggal titip dan tanggal ambil
    $dasarTitip = "SELECT COUNT(*) FROM janji j JOIN layanan l ON l.id = j.layanan_id WHERE l.perlu_ambil = 1 AND j.status = 'dikonfirmasi'";
    $dititip = ambil_angka($dasarTitip . ' AND j.tanggal <= ? AND j.tanggal_ambil >= ?', [$hariIni, $hariIni]);
    $dijemput = ambil_angka($dasarTitip . ' AND j.tanggal_ambil = ?', [$hariIni]);

    $terlaris = ambil_semua("SELECT l.nama, COUNT(*) AS jumlah FROM janji j JOIN layanan l ON l.id = j.layanan_id WHERE j.status <> 'batal' GROUP BY l.id, l.nama ORDER BY jumlah DESC, l.id LIMIT 4");

    return [
        'tanggal_label' => $hari[(int)$tgl->format('w')] . ', ' . $tgl->format('j') . ' ' . $bulan[(int)$tgl->format('n')] . ' ' . $tgl->format('Y'),
        'nama_bulan' => $bulan[(int)$tgl->format('n')],
        'kartu' => ['hari_ini' => count($agenda), 'perlu_konfirmasi' => $jumlahPerlu, 'bulan_ini' => $bulanIni, 'dititipkan' => $dititip, 'dijemput_hari_ini' => $dijemput],
        'agenda' => array_map('baris_janji_json', $agenda),
        'perlu_tindakan' => array_map('baris_janji_json', $perlu),
        'terlaris' => array_map(fn($r) => ['nama' => $r['nama'], 'jumlah' => (int)$r['jumlah']], $terlaris),
        'statistik' => statistik_janji(),
        'omset' => (akun_aktif()['peran'] ?? '') === 'admin' ? data_omset() : null,   // hanya admin
    ];
}


// ---- Edit janji (admin) ----
// Mengubah semua isian janji. Aturan sama dengan pendaftaran (validasi_janji), kecuali jadwal lama yang tidak diubah
// tidak dihitung ulang (supaya janji lama atau hari Minggu tetap bisa diedit catatan/statusnya).
function ubah_janji(int $id, array $in): array {
    $st = db()->prepare('SELECT * FROM janji WHERE id = ?');
    $st->execute([$id]);
    $lama = $st->fetch();
    if (!$lama) return ['ok' => false, 'status' => 404, 'errors' => [], 'pesan' => 'Janji tidak ditemukan. Mungkin sudah dihapus.'];

    $layanan = semua_layanan();
    $statusBaru = (string)($in['status'] ?? $lama['status']);
    $tanggalSama = (string)($in['tanggal'] ?? '') === $lama['tanggal'] && (string)($in['jam'] ?? '') === $lama['jam'];
    [$err, $d] = validasi_janji($in, $layanan, ['admin' => true, 'lewati_jadwal' => $tanggalSama]);
    if (!in_array($statusBaru, STATUS_JANJI, true)) $err['status'] = 'Status tidak dikenal.';
    $biaya = trim((string)($in['biaya'] ?? $lama['biaya']));
    if ($biaya === '') $biaya = '0';
    if (!ctype_digit($biaya) || (int)$biaya > 100000000) $err['biaya'] = 'Biaya berupa angka bulat tanpa titik.';
    if ($err) return ['ok' => false, 'status' => 422, 'errors' => $err];

    $st = db()->prepare("SELECT COUNT(*) FROM janji WHERE telepon = ? AND tanggal = ? AND layanan_id = ? AND status <> 'batal' AND id <> ?");
    $st->execute([$d['telepon'], $d['tanggal'], $d['layanan_id'], $id]);
    if ((int)$st->fetchColumn() > 0) return ['ok' => false, 'status' => 409, 'errors' => ['telepon' => 'Nomor ini sudah punya janji untuk layanan dan tanggal tersebut.']];

    if (!$d['titip'] && !$tanggalSama) {
        $st = db()->prepare("SELECT COUNT(*) FROM janji WHERE tanggal = ? AND jam = ? AND status <> 'batal' AND id <> ?");
        $st->execute([$d['tanggal'], $d['jam'], $id]);
        if ((int)$st->fetchColumn() >= MAKS_PER_JAM) return ['ok' => false, 'status' => 409, 'errors' => ['jam' => 'Jam ini sudah penuh. Silakan pilih jam lain.']];
    }

    db()->prepare('UPDATE janji SET nama_pemilik = ?, telepon = ?, nama_hewan = ?, jenis_hewan = ?, usia_bulan = ?, layanan_id = ?, tanggal = ?, jam = ?, tanggal_ambil = ?, catatan = ?, status = ?, biaya = ? WHERE id = ?')
        ->execute([$d['nama'], $d['telepon'], $d['hewan'], $d['jenis'], $d['usia'], $d['layanan_id'], $d['tanggal'], $d['jam'],
                   $d['titip'] ? $d['ambil'] : null, $d['catatan'] !== '' ? $d['catatan'] : null, $statusBaru, (int)$biaya, $id]);
    if ($statusBaru !== $lama['status']) kirimKeSheets(['aksi' => 'status', 'kode' => $lama['kode'], 'status' => $statusBaru]);

    $st = db()->prepare(SELECT_JANJI_LENGKAP . ' WHERE j.id = ?');
    $st->execute([$id]);
    return ['ok' => true, 'janji' => baris_janji_json($st->fetch())];
}

// ---- CRUD Layanan dan Harga (admin) ----
const IKON_LAYANAN = ['i-steto', 'i-vaksin', 'i-gunting', 'i-rumah', 'i-paw', 'i-heart'];
const WARNA_LAYANAN = ['rose', 'lilac', 'aqua', 'peach'];

function validasi_layanan(array $in): array {
    $err = [];
    $nama = trim((string)($in['nama'] ?? ''));
    if (mb_strlen($nama) < 3 || mb_strlen($nama) > 50) $err['nama'] = 'Nama layanan 3 sampai 50 karakter.';
    $deskripsi = trim((string)($in['deskripsi'] ?? ''));
    if (mb_strlen($deskripsi) < 5 || mb_strlen($deskripsi) > 200) $err['deskripsi'] = 'Deskripsi 5 sampai 200 karakter.';
    $ikon = (string)($in['ikon'] ?? '');
    if (!in_array($ikon, IKON_LAYANAN, true)) $err['ikon'] = 'Pilih ikon dari daftar.';
    $warna = (string)($in['warna'] ?? '');
    if (!in_array($warna, WARNA_LAYANAN, true)) $err['warna'] = 'Pilih warna dari daftar.';
    return [$err, ['nama' => $nama, 'deskripsi' => $deskripsi, 'ikon' => $ikon, 'warna' => $warna, 'perlu_ambil' => !empty($in['perlu_ambil']) ? 1 : 0]];
}

function validasi_harga(array $in): array {
    $err = [];
    $item = trim((string)($in['nama_item'] ?? ''));
    if (mb_strlen($item) < 2 || mb_strlen($item) > 80) $err['nama_item'] = 'Nama item 2 sampai 80 karakter.';
    $harga = trim((string)($in['harga'] ?? ''));
    if (!ctype_digit($harga) || (int)$harga > 100000000) $err['harga'] = 'Harga berupa angka bulat 0 sampai 100.000.000 (tanpa titik).';
    return [$err, ['nama_item' => $item, 'harga' => (int)$harga]];
}

// Semua layanan + harga + jumlah janji yang memakainya (untuk halaman Layanan dan harga)
function daftar_layanan_admin(): array {
    $layanan = ambil_semua('SELECT l.*, (SELECT COUNT(*) FROM janji j WHERE j.layanan_id = l.id) AS jumlah_janji FROM layanan l ORDER BY l.id');
    $harga = [];
    foreach (ambil_semua('SELECT id, layanan_id, nama_item, harga FROM harga_layanan ORDER BY layanan_id, id') as $h) {
        $harga[(int)$h['layanan_id']][] = ['id' => (int)$h['id'], 'nama_item' => $h['nama_item'], 'harga' => (int)$h['harga']];
    }
    return array_map(fn($l) => [
        'id' => (int)$l['id'], 'nama' => $l['nama'], 'deskripsi' => $l['deskripsi'], 'ikon' => $l['ikon'], 'warna' => $l['warna'],
        'perlu_ambil' => (bool)$l['perlu_ambil'], 'jumlah_janji' => (int)$l['jumlah_janji'], 'harga' => $harga[(int)$l['id']] ?? [],
    ], $layanan);
}

function simpan_layanan(?int $id, array $in): array {
    [$err, $d] = validasi_layanan($in);
    if ($err) return ['ok' => false, 'status' => 422, 'errors' => $err];
    $cek = db()->prepare('SELECT COUNT(*) FROM layanan WHERE LOWER(nama) = LOWER(?) AND id <> ?');
    $cek->execute([$d['nama'], (int)$id]);
    if ((int)$cek->fetchColumn() > 0) return ['ok' => false, 'status' => 409, 'errors' => ['nama' => 'Nama layanan ini sudah ada.']];
    if ($id) {
        $st = db()->prepare('UPDATE layanan SET nama = ?, deskripsi = ?, ikon = ?, warna = ?, perlu_ambil = ? WHERE id = ?');
        $st->execute([$d['nama'], $d['deskripsi'], $d['ikon'], $d['warna'], $d['perlu_ambil'], $id]);
        $ada = db()->prepare('SELECT COUNT(*) FROM layanan WHERE id = ?'); $ada->execute([$id]);
        if (!(int)$ada->fetchColumn()) return ['ok' => false, 'status' => 404, 'errors' => [], 'pesan' => 'Layanan tidak ditemukan. Mungkin sudah dihapus.'];
    } else {
        db()->prepare('INSERT INTO layanan (nama, deskripsi, ikon, warna, perlu_ambil) VALUES (?, ?, ?, ?, ?)')
            ->execute([$d['nama'], $d['deskripsi'], $d['ikon'], $d['warna'], $d['perlu_ambil']]);
        $id = (int)db()->lastInsertId();
    }
    return ['ok' => true, 'id' => $id];
}

function hapus_layanan(int $id): array {
    $st = db()->prepare('SELECT COUNT(*) FROM janji WHERE layanan_id = ?'); $st->execute([$id]);
    $dipakai = (int)$st->fetchColumn();
    if ($dipakai > 0) return ['ok' => false, 'status' => 409, 'pesan' => 'Layanan ini dipakai ' . $dipakai . ' janji temu, jadi tidak bisa dihapus. Ubah saja namanya, atau hapus janjinya dulu.'];
    $st = db()->prepare('DELETE FROM layanan WHERE id = ?'); $st->execute([$id]);   // harga_layanan ikut terhapus (ON DELETE CASCADE)
    if ($st->rowCount() === 0) return ['ok' => false, 'status' => 404, 'pesan' => 'Layanan tidak ditemukan. Mungkin sudah dihapus.'];
    return ['ok' => true];
}

function simpan_harga(?int $id, int $layananId, array $in): array {
    [$err, $d] = validasi_harga($in);
    if ($err) return ['ok' => false, 'status' => 422, 'errors' => $err];
    if ($id) {
        $st = db()->prepare('UPDATE harga_layanan SET nama_item = ?, harga = ? WHERE id = ?');
        $st->execute([$d['nama_item'], $d['harga'], $id]);
        $ada = db()->prepare('SELECT COUNT(*) FROM harga_layanan WHERE id = ?'); $ada->execute([$id]);
        if (!(int)$ada->fetchColumn()) return ['ok' => false, 'status' => 404, 'errors' => [], 'pesan' => 'Item harga tidak ditemukan. Mungkin sudah dihapus.'];
        return ['ok' => true, 'id' => $id];
    }
    $ada = db()->prepare('SELECT COUNT(*) FROM layanan WHERE id = ?'); $ada->execute([$layananId]);
    if (!(int)$ada->fetchColumn()) return ['ok' => false, 'status' => 404, 'errors' => [], 'pesan' => 'Layanan tidak ditemukan. Mungkin sudah dihapus.'];
    db()->prepare('INSERT INTO harga_layanan (layanan_id, nama_item, harga) VALUES (?, ?, ?)')->execute([$layananId, $d['nama_item'], $d['harga']]);
    return ['ok' => true, 'id' => (int)db()->lastInsertId()];
}

function hapus_harga(int $id): array {
    $st = db()->prepare('DELETE FROM harga_layanan WHERE id = ?'); $st->execute([$id]);
    if ($st->rowCount() === 0) return ['ok' => false, 'status' => 404, 'pesan' => 'Item harga tidak ditemukan. Mungkin sudah dihapus.'];
    return ['ok' => true];
}
