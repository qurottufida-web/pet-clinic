<?php
// Fungsi bantu khusus panel admin. Di-require oleh admin/_layout.php.
require_once __DIR__ . '/fungsi.php';
require_once __DIR__ . '/migrasi.php';

const METODE_BAYAR = ['Tunai', 'Transfer', 'QRIS'];
const LABEL_STATUS = ['baru' => 'Baru', 'dikonfirmasi' => 'Dikonfirmasi', 'selesai' => 'Selesai', 'batal' => 'Batal'];
const NAMA_HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const BULAN_PENDEK = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
const BULAN_PANJANG = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const NAMA_KLINIK = 'Mochi Pet Clinic';

const SQL_JANJI = 'SELECT j.*, l.nama AS layanan, l.perlu_ambil FROM janji j JOIN layanan l ON l.id = j.layanan_id';

// ---------------------------------------------------------------- awal halaman

// Wajib login + pastikan struktur database sudah versi terbaru.
function admin_mulai(): void {
    wajib_admin();
    try {
        pastikan_skema();
    } catch (Throwable $e) {
        http_response_code(500);
        exit('Struktur database belum bisa diperbarui otomatis. Impor file migrasi_v2.sql lewat phpMyAdmin, lalu muat ulang halaman.');
    }
}

// Pesan sekali tampil (toast). Tipe: ok, error, info
function flash_set(string $pesan, string $tipe = 'ok'): void {
    $_SESSION['flash'][] = ['tipe' => $tipe, 'pesan' => $pesan];
}

function ke(string $url): void {
    header('Location: ' . $url);
    exit;
}

// Alamat kembali hanya boleh berupa halaman admin lokal (cegah open redirect)
function kembali_aman(string $bawaan = 'index.php'): string {
    $k = (string)($_POST['kembali'] ?? '');
    if ($k !== '' && preg_match('/^[a-z_]+\.php(\?[A-Za-z0-9_=&%.\-]*)?(#[A-Za-z0-9_\-]+)?$/', $k)) return $k;
    return $bawaan;
}

// Dipakai di awal penangan POST: batalkan bila bukan POST atau token CSRF salah
function wajib_post(string $kembali): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') ke($kembali);
    if (!csrf_valid()) {
        flash_set('Sesi habis. Muat ulang halaman lalu coba lagi.', 'error');
        ke($kembali);
    }
}

// ---------------------------------------------------------------- tanggal

function hari_ini(): string { return date('Y-m-d'); }

function tgl_pendek(?string $t): string {
    if (!$t) return '-';
    $d = strtotime($t);
    return date('j', $d) . ' ' . BULAN_PENDEK[(int)date('n', $d)] . ' ' . date('Y', $d);
}

function nama_hari(string $t): string {
    return NAMA_HARI[(int)date('w', strtotime($t))];
}

function tgl_lengkap(?string $t): string {
    if (!$t) return '-';
    return nama_hari($t) . ', ' . tgl_pendek($t);
}

function tambah_hari(string $t, int $n): string {
    return date('Y-m-d', strtotime(($n >= 0 ? '+' : '') . $n . ' day', strtotime($t)));
}

function tanggal_valid(?string $t): bool {
    if ($t === null || $t === '') return false;
    $d = DateTime::createFromFormat('Y-m-d', $t);
    return $d && $d->format('Y-m-d') === $t;
}

function selisih_hari(string $dari, string $sampai): int {
    return (int)round((strtotime($sampai) - strtotime($dari)) / 86400);
}

// ---------------------------------------------------------------- tampilan kecil

function inisial(string $nama): string {
    $kata = preg_split('/\s+/', trim($nama));
    $hasil = '';
    foreach (array_slice($kata, 0, 2) as $k) {
        if ($k !== '') $hasil .= mb_strtoupper(mb_substr($k, 0, 1));
    }
    return $hasil !== '' ? $hasil : 'A';
}

function lencana_status(string $status): string {
    $label = LABEL_STATUS[$status] ?? ucfirst($status);
    return '<span class="lencana status-' . e($status) . '">' . e($label) . '</span>';
}

function ikon(string $id, string $kelas = ''): string {
    return '<svg class="ikon ' . e($kelas) . '" aria-hidden="true"><use href="#' . e($id) . '"/></svg>';
}

// "Rp 1,2 jt", "Rp 850 rb", "Rp 0"
function rupiah_ringkas(int $n): string {
    if ($n >= 1000000) return 'Rp ' . rtrim(rtrim(number_format($n / 1000000, 1, ',', '.'), '0'), ',') . ' jt';
    if ($n >= 1000) return 'Rp ' . number_format((int)round($n / 1000), 0, ',', '.') . ' rb';
    return 'Rp ' . $n;
}

// Selisih persen untuk penanda naik/turun. Mengembalikan null bila pembanding 0.
function persen_selisih(int $sekarang, int $sebelum): ?float {
    if ($sebelum <= 0) return null;
    return (($sekarang - $sebelum) / $sebelum) * 100;
}

function lencana_tren(?float $persen, int $sekarang): string {
    if ($persen === null) {
        return $sekarang > 0 ? '<span class="tren tren-naik">Baru mulai</span>' : '<span class="tren">Belum ada pembanding</span>';
    }
    $bulat = (int)round(abs($persen));
    if ($persen > 0.5) return '<span class="tren tren-naik">' . ikon('i-naik') . 'Naik ' . $bulat . '%</span>';
    if ($persen < -0.5) return '<span class="tren tren-turun">' . ikon('i-turun') . 'Turun ' . $bulat . '%</span>';
    return '<span class="tren">Sama seperti sebelumnya</span>';
}

// ---------------------------------------------------------------- WhatsApp

// 08123456789 -> 628123456789
function nomor_wa(string $telepon): string {
    $n = preg_replace('/\D+/', '', $telepon);
    if (strpos($n, '0') === 0) $n = '62' . substr($n, 1);
    return $n;
}

function wa_link(string $telepon, string $pesan = ''): string {
    return 'https://wa.me/' . nomor_wa($telepon) . ($pesan !== '' ? '?text=' . rawurlencode($pesan) : '');
}

// Contoh pesan siap kirim. $j berisi baris janji (lihat SQL_JANJI).
function pesan_wa(string $jenis, array $j): string {
    $sapa = 'Halo Kak ' . $j['nama_pemilik'] . ', ';
    $jadwal = tgl_lengkap($j['tanggal']) . ' pukul ' . $j['jam'];
    $hewan = $j['nama_hewan'];
    $layanan = $j['layanan'];
    $kode = $j['kode'];
    $klinik = NAMA_KLINIK;
    if ($jenis === 'konfirmasi') {
        return $sapa . "janji temu {$layanan} untuk {$hewan} di {$klinik} sudah kami konfirmasi: {$jadwal}. Kode janji: {$kode}. Sampai bertemu!";
    }
    if ($jenis === 'pengingat') {
        return $sapa . "kami mengingatkan jadwal {$layanan} untuk {$hewan}: {$jadwal}. Jika perlu mengubah jadwal, balas pesan ini ya. Terima kasih.";
    }
    if ($jenis === 'jemput') {
        return $sapa . "{$hewan} sudah siap dijemput di {$klinik}" . (!empty($j['tanggal_ambil']) ? ' (' . tgl_lengkap($j['tanggal_ambil']) . ')' : '') . '. Kami tunggu kedatangannya ya.';
    }
    if ($jenis === 'terima_kasih') {
        return $sapa . "terima kasih sudah mempercayakan {$hewan} kepada {$klinik}. Semoga {$hewan} selalu sehat!";
    }
    return $sapa . "ini {$klinik} terkait janji {$kode}.";
}

// ---------------------------------------------------------------- notifikasi

// Jumlah kecil untuk lencana di menu samping
function hitungan_menu(): array {
    $hari = hari_ini();
    $baru = db()->prepare("SELECT COUNT(*) FROM janji WHERE status = 'baru' AND tanggal >= ?");
    $baru->execute([$hari]);
    $ping = db()->prepare("SELECT COUNT(*) FROM janji WHERE status IN ('baru','dikonfirmasi') AND tanggal = ? AND pengingat_dikirim = 0");
    $ping->execute([tambah_hari($hari, 1)]);
    return ['baru' => (int)$baru->fetchColumn(), 'pengingat' => (int)$ping->fetchColumn()];
}

// Semua hal yang perlu perhatian admin saat ini. Dihitung dari data, jadi tidak
// perlu tabel khusus: begitu sebuah janji dikonfirmasi atau diselesaikan, notifikasinya hilang.
function notifikasi_admin(): array {
    static $cache = null;          // dihitung sekali per permintaan
    if ($cache !== null) return $cache;
    $pdo = db();
    $hari = hari_ini();
    $besok = tambah_hari($hari, 1);
    $item = [];
    $dasar = 'SELECT j.id, j.kode, j.nama_pemilik, j.nama_hewan, j.tanggal, j.jam, j.tanggal_ambil, l.nama AS layanan, l.perlu_ambil
              FROM janji j JOIN layanan l ON l.id = j.layanan_id ';

    // 1. Jadwal hari ini yang sudah dekat (30 menit lalu sampai 2 jam lagi)
    $st = $pdo->prepare($dasar . "WHERE j.tanggal = ? AND j.status IN ('baru','dikonfirmasi') ORDER BY j.jam");
    $st->execute([$hari]);
    $hariIni = $st->fetchAll();
    $sekarang = time();
    $dekat = 0;
    foreach ($hariIni as $h) {
        $ts = strtotime($hari . ' ' . $h['jam']);
        if ($ts >= $sekarang - 1800 && $ts <= $sekarang + 7200) {
            $dekat++;
            $item[] = [
                'tipe' => 'segera', 'ikon' => 'i-jam', 'level' => 'penting', 'n' => 1,
                'judul' => 'Pukul ' . $h['jam'] . ': ' . $h['nama_hewan'],
                'sub' => $h['layanan'] . ', pemilik ' . $h['nama_pemilik'],
                'url' => 'detail.php?id=' . (int)$h['id'],
            ];
        }
    }

    // 2. Hewan titipan yang jadwal dijemputnya hari ini
    $st = $pdo->prepare($dasar . "WHERE l.perlu_ambil = 1 AND j.tanggal_ambil = ? AND j.status IN ('baru','dikonfirmasi') ORDER BY j.nama_hewan LIMIT 5");
    $st->execute([$hari]);
    foreach ($st->fetchAll() as $t) {
        $item[] = [
            'tipe' => 'jemput', 'ikon' => 'i-rumah', 'level' => 'penting', 'n' => 1,
            'judul' => $t['nama_hewan'] . ' dijemput hari ini',
            'sub' => 'Pemilik ' . $t['nama_pemilik'] . '. Siapkan tagihan penitipan.',
            'url' => 'detail.php?id=' . (int)$t['id'],
        ];
    }

    // 3. Pengingat H-1 yang belum dikirim
    $st = $pdo->prepare("SELECT COUNT(*) FROM janji WHERE status IN ('baru','dikonfirmasi') AND tanggal = ? AND pengingat_dikirim = 0");
    $st->execute([$besok]);
    $jmlPing = (int)$st->fetchColumn();
    if ($jmlPing > 0) {
        $item[] = [
            'tipe' => 'pengingat', 'ikon' => 'i-lonceng', 'level' => 'sedang', 'n' => $jmlPing,
            'judul' => $jmlPing . ' pengingat besok belum dikirim',
            'sub' => 'Kirim lewat WhatsApp agar pemilik tidak lupa.',
            'url' => 'pengingat.php',
        ];
    }

    // 4. Janji yang tanggalnya sudah lewat tetapi belum diselesaikan atau dibatalkan
    $st = $pdo->prepare("SELECT COUNT(*) FROM janji WHERE status IN ('baru','dikonfirmasi') AND COALESCE(tanggal_ambil, tanggal) < ?");
    $st->execute([$hari]);
    $jmlLewat = (int)$st->fetchColumn();
    if ($jmlLewat > 0) {
        $item[] = [
            'tipe' => 'terlewat', 'ikon' => 'i-awas', 'level' => 'penting', 'n' => $jmlLewat,
            'judul' => $jmlLewat . ' janji lewat tanggal belum ditutup',
            'sub' => 'Selesaikan atau batalkan agar omset dan jadwal akurat.',
            'url' => 'janji.php?status=terlewat',
        ];
    }

    // 5. Janji baru menunggu konfirmasi
    $st = $pdo->prepare($dasar . "WHERE j.status = 'baru' AND j.tanggal >= ? ORDER BY j.dibuat_pada DESC, j.id DESC");
    $st->execute([$hari]);
    $baru = $st->fetchAll();
    foreach (array_slice($baru, 0, 4) as $b) {
        $item[] = [
            'tipe' => 'baru', 'ikon' => 'i-pesan', 'level' => 'info', 'n' => 1,
            'judul' => 'Janji baru: ' . $b['nama_hewan'],
            'sub' => $b['layanan'] . ', ' . tgl_pendek($b['tanggal']) . ' pukul ' . $b['jam'],
            'url' => 'detail.php?id=' . (int)$b['id'],
        ];
    }
    if (count($baru) > 4) {
        $sisa = count($baru) - 4;
        $item[] = [
            'tipe' => 'baru', 'ikon' => 'i-pesan', 'level' => 'info', 'n' => $sisa,
            'judul' => $sisa . ' janji baru lainnya',
            'sub' => 'Menunggu konfirmasi.',
            'url' => 'janji.php?status=baru',
        ];
    }

    // 6. Sisa jadwal hari ini (di luar yang sudah muncul sebagai "dekat")
    $sisaHariIni = count($hariIni) - $dekat;
    if ($sisaHariIni > 0) {
        $item[] = [
            'tipe' => 'hari_ini', 'ikon' => 'i-kalender', 'level' => 'info', 'n' => $sisaHariIni,
            'judul' => $sisaHariIni . ' jadwal lain hari ini',
            'sub' => 'Lihat agenda lengkap.',
            'url' => 'jadwal.php',
        ];
    }

    // 7. Data belum tersinkron ke Google Spreadsheet (hanya bila Sheets diaktifkan)
    if (sheets_aktif()) {
        $jmlSheets = (int)$pdo->query('SELECT COUNT(*) FROM janji WHERE dikirim_sheets = 0')->fetchColumn();
        if ($jmlSheets > 0) {
            $item[] = [
                'tipe' => 'sheets', 'ikon' => 'i-awan', 'level' => 'sedang', 'n' => 1,
                'judul' => $jmlSheets . ' data belum masuk Spreadsheet',
                'sub' => 'Kirim ulang dari halaman Pengaturan.',
                'url' => 'pengaturan.php#spreadsheet',
            ];
        }
    }

    $jumlah = 0;
    foreach ($item as $i) $jumlah += (int)$i['n'];
    $cache = ['jumlah' => $jumlah, 'item' => $item];
    return $cache;
}

// ---------------------------------------------------------------- omset

// Rentang waktu pembayaran untuk query (DATETIME)
function batas_waktu(string $dari, string $sampai): array {
    return [$dari . ' 00:00:00', $sampai . ' 23:59:59'];
}

function omset_ringkas(string $dari, string $sampai): array {
    [$a, $b] = batas_waktu($dari, $sampai);
    $st = db()->prepare("SELECT COUNT(*) AS n, COALESCE(SUM(total), 0) AS omset, COALESCE(SUM(diskon), 0) AS diskon
                         FROM janji WHERE status = 'selesai' AND total IS NOT NULL AND dibayar_pada BETWEEN ? AND ?");
    $st->execute([$a, $b]);
    $r = $st->fetch();
    $n = (int)$r['n'];
    $omset = (int)$r['omset'];
    return ['n' => $n, 'omset' => $omset, 'diskon' => (int)$r['diskon'], 'rata' => $n > 0 ? (int)round($omset / $n) : 0];
}

// Deret omset per hari (atau per bulan bila rentang panjang), hari kosong diisi 0.
// Tiap elemen: ['kunci' => 'Y-m-d' atau 'Y-m', 'label' => ..., 'omset' => int, 'n' => int]
function omset_deret(string $dari, string $sampai): array {
    [$a, $b] = batas_waktu($dari, $sampai);
    $perBulan = selisih_hari($dari, $sampai) > 62;
    $format = $perBulan ? '%Y-%m' : '%Y-%m-%d';
    $st = db()->prepare("SELECT DATE_FORMAT(dibayar_pada, '$format') AS k, SUM(total) AS omset, COUNT(*) AS n
                         FROM janji WHERE status = 'selesai' AND total IS NOT NULL AND dibayar_pada BETWEEN ? AND ?
                         GROUP BY k");
    $st->execute([$a, $b]);
    $data = [];
    foreach ($st->fetchAll() as $r) $data[$r['k']] = ['omset' => (int)$r['omset'], 'n' => (int)$r['n']];

    $hasil = [];
    if ($perBulan) {
        $t = strtotime(date('Y-m-01', strtotime($dari)));
        $akhir = strtotime(date('Y-m-01', strtotime($sampai)));
        while ($t <= $akhir) {
            $k = date('Y-m', $t);
            $hasil[] = ['kunci' => $k, 'label' => BULAN_PENDEK[(int)date('n', $t)], 'omset' => $data[$k]['omset'] ?? 0, 'n' => $data[$k]['n'] ?? 0,
                        'nama' => BULAN_PANJANG[(int)date('n', $t)] . ' ' . date('Y', $t)];
            $t = strtotime('+1 month', $t);
        }
    } else {
        $t = strtotime($dari);
        $akhir = strtotime($sampai);
        while ($t <= $akhir) {
            $k = date('Y-m-d', $t);
            $hasil[] = ['kunci' => $k, 'label' => date('j', $t), 'omset' => $data[$k]['omset'] ?? 0, 'n' => $data[$k]['n'] ?? 0,
                        'nama' => tgl_lengkap($k)];
            $t = strtotime('+1 day', $t);
        }
    }
    return $hasil;
}

// Grafik batang murni HTML + CSS (tanpa library). Tinggi batang = persen dari nilai terbesar.
function grafik_batang(array $deret, string $judul): string {
    $maks = 0;
    foreach ($deret as $d) if ($d['omset'] > $maks) $maks = $d['omset'];
    $padat = count($deret) > 16;
    $html = '<div class="grafik' . ($padat ? ' grafik-padat' : '') . '" role="img" aria-label="' . e($judul) . '">';
    $html .= '<div class="grafik-skala"><span>' . e(rupiah_ringkas($maks)) . '</span><span>Rp 0</span></div>';
    $html .= '<div class="grafik-isi">';
    $langkah = $padat ? (int)ceil(count($deret) / 10) : 1;
    foreach ($deret as $i => $d) {
        $tinggi = $maks > 0 ? max(($d['omset'] > 0 ? 3 : 0), (int)round($d['omset'] / $maks * 100)) : 0;
        $tip = $d['nama'] . ': ' . rupiah($d['omset']) . ($d['n'] ? ' (' . $d['n'] . ' transaksi)' : '');
        $tampilLabel = ($i % $langkah === 0) || $i === count($deret) - 1;
        $html .= '<div class="grafik-kol" tabindex="0" data-tip="' . e($tip) . '">';
        $html .= '<div class="grafik-batang' . ($d['omset'] === 0 ? ' kosong' : '') . '" style="height:' . $tinggi . '%"></div>';
        $html .= '<span class="grafik-label">' . ($tampilLabel ? e($d['label']) : '') . '</span>';
        $html .= '</div>';
    }
    $html .= '</div></div>';
    return $html;
}

// ---------------------------------------------------------------- daftar panjang

function hitung_halaman(int $total, int $perHalaman, int $halaman): array {
    $jumlah = max(1, (int)ceil($total / $perHalaman));
    $halaman = min(max(1, $halaman), $jumlah);
    return ['halaman' => $halaman, 'jumlah' => $jumlah, 'offset' => ($halaman - 1) * $perHalaman];
}

// Tautan halaman. $param = parameter filter yang ingin dipertahankan.
function tampil_paginasi(int $halaman, int $jumlah, array $param = []): string {
    if ($jumlah <= 1) return '';
    unset($param['h']);
    $buat = function (int $h) use ($param): string {
        return '?' . http_build_query($param + ['h' => $h]);
    };
    $html = '<nav class="paginasi" aria-label="Halaman">';
    $html .= $halaman > 1
        ? '<a href="' . e($buat($halaman - 1)) . '" rel="prev" aria-label="Halaman sebelumnya">' . ikon('i-kiri') . '</a>'
        : '<span class="mati" aria-hidden="true">' . ikon('i-kiri') . '</span>';
    $html .= '<span class="paginasi-info">Halaman ' . $halaman . ' dari ' . $jumlah . '</span>';
    $html .= $halaman < $jumlah
        ? '<a href="' . e($buat($halaman + 1)) . '" rel="next" aria-label="Halaman berikutnya">' . ikon('i-kanan') . '</a>'
        : '<span class="mati" aria-hidden="true">' . ikon('i-kanan') . '</span>';
    return $html . '</nav>';
}

// ---------------------------------------------------------------- janji

function ambil_janji(int $id): ?array {
    $st = db()->prepare(SQL_JANJI . ' WHERE j.id = ?');
    $st->execute([$id]);
    $r = $st->fetch();
    return $r ?: null;
}

function ambil_item_janji(int $janjiId): array {
    $st = db()->prepare('SELECT * FROM janji_item WHERE janji_id = ? ORDER BY id');
    $st->execute([$janjiId]);
    return $st->fetchAll();
}

// Simpan janji buatan admin (pelanggan datang langsung / telepon). Mengembalikan [id, kode].
function simpan_janji_admin(array $d, array $layanan, string $status): array {
    $kode = 'MPC-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
    $st = db()->prepare('INSERT INTO janji (kode, nama_pemilik, telepon, nama_hewan, jenis_hewan, usia_hewan, layanan_id, tanggal, jam, tanggal_ambil, catatan, status)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $st->execute([$kode, $d['nama'], $d['telepon'], $d['hewan'], $d['jenis'], $d['usia'], $d['layanan_id'],
                  $d['tanggal'], $d['jam'], $d['ambil'], $d['catatan'] !== '' ? $d['catatan'] : null, $status]);
    $id = (int)db()->lastInsertId();

    $terkirim = kirimKeSheets([
        'aksi' => 'tambah', 'kode' => $kode, 'dibuat' => date('Y-m-d H:i:s'),
        'nama' => $d['nama'], 'telepon' => $d['telepon'], 'hewan' => $d['hewan'], 'jenis' => $d['jenis'],
        'usia' => $d['usia'], 'layanan' => $layanan[$d['layanan_id']]['nama'],
        'tanggal' => $d['tanggal'], 'jam' => $d['jam'], 'tanggal_ambil' => $d['ambil'] ?? '',
        'catatan' => $d['catatan'], 'status' => $status,
    ]);
    db()->prepare('UPDATE janji SET dikirim_sheets = ? WHERE id = ?')->execute([$terkirim ? 1 : 0, $id]);
    return [$id, $kode];
}

// Muat satu janji beserta status bayarnya menjadi muatan untuk Apps Script
function muatan_sheets(array $j): array {
    return [
        'aksi' => 'tambah', 'kode' => $j['kode'], 'dibuat' => $j['dibuat_pada'],
        'nama' => $j['nama_pemilik'], 'telepon' => $j['telepon'], 'hewan' => $j['nama_hewan'], 'jenis' => $j['jenis_hewan'],
        'usia' => (int)$j['usia_hewan'], 'layanan' => $j['layanan'],
        'tanggal' => $j['tanggal'], 'jam' => $j['jam'], 'tanggal_ambil' => $j['tanggal_ambil'] ?? '',
        'catatan' => $j['catatan'] ?? '', 'status' => $j['status'],
        'total' => $j['total'] !== null ? (int)$j['total'] : '', 'metode' => $j['metode_bayar'] ?? '',
        'dibayar' => $j['dibayar_pada'] ?? '',
    ];
}

// Tombol kecil yang mengirim perubahan status (POST ke ubah_status.php)
function form_status(int $id, string $status, string $label, string $kembali, string $kelas = 'btn btn-kecil', string $ikonId = '', string $konfirmasi = ''): string {
    return '<form action="ubah_status.php" method="post"' . ($konfirmasi !== '' ? ' data-konfirmasi="' . e($konfirmasi) . '" data-konfirmasi-tombol="' . e($label) . '"' : '') . '>'
        . csrf_field()
        . '<input type="hidden" name="id" value="' . $id . '">'
        . '<input type="hidden" name="status" value="' . e($status) . '">'
        . '<input type="hidden" name="kembali" value="' . e($kembali) . '">'
        . '<button type="submit" class="' . e($kelas) . '">' . ($ikonId !== '' ? ikon($ikonId) : '') . '<span>' . e($label) . '</span></button>'
        . '</form>';
}

// Kata sandi bawaan (admin123) masih dipakai?
function sandi_masih_bawaan(): bool {
    $st = db()->prepare('SELECT password_hash FROM admin WHERE id = ?');
    $st->execute([(int)($_SESSION['admin_id'] ?? 0)]);
    $hash = $st->fetchColumn();
    return $hash ? password_verify('admin123', (string)$hash) : false;
}
