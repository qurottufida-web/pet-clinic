<?php
require_once __DIR__ . '/_layout.php';
admin_mulai();

// ------------------------------------------------------------ POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajib_post('layanan.php');
    $aksi = $_POST['aksi'] ?? '';
    $pdo = db();
    $jangkar = '';

    if ($aksi === 'layanan_simpan') {
        $id = (int)($_POST['id'] ?? 0);
        $nama = mb_substr(trim($_POST['nama'] ?? ''), 0, 50);
        $deskripsi = mb_substr(trim($_POST['deskripsi'] ?? ''), 0, 200);
        $jangkar = '#l' . $id;
        if ($id <= 0 || mb_strlen($nama) < 2 || $deskripsi === '') {
            flash_set('Nama layanan minimal 2 huruf dan deskripsi tidak boleh kosong.', 'error');
        } else {
            $pdo->prepare('UPDATE layanan SET nama = ?, deskripsi = ? WHERE id = ?')->execute([$nama, $deskripsi, $id]);
            flash_set('Layanan "' . $nama . '" diperbarui.');
        }
    } elseif ($aksi === 'harga_simpan' || $aksi === 'harga_tambah') {
        $nama = mb_substr(trim($_POST['nama_item'] ?? ''), 0, 80);
        $harga = trim((string)($_POST['harga'] ?? ''));
        $lid = (int)($_POST['layanan_id'] ?? 0);
        $jangkar = '#l' . $lid;
        if (mb_strlen($nama) < 2 || !ctype_digit($harga) || (int)$harga > 99999999) {
            flash_set('Isi nama item (minimal 2 huruf) dan harga berupa angka tanpa titik.', 'error');
        } elseif ($aksi === 'harga_tambah') {
            $cek = $pdo->prepare('SELECT COUNT(*) FROM layanan WHERE id = ?');
            $cek->execute([$lid]);
            if ((int)$cek->fetchColumn() === 1) {
                $pdo->prepare('INSERT INTO harga_layanan (layanan_id, nama_item, harga) VALUES (?, ?, ?)')->execute([$lid, $nama, (int)$harga]);
                flash_set('Item "' . $nama . '" ditambahkan.');
            }
        } else {
            $pdo->prepare('UPDATE harga_layanan SET nama_item = ?, harga = ? WHERE id = ?')->execute([$nama, (int)$harga, (int)($_POST['id'] ?? 0)]);
            flash_set('Harga "' . $nama . '" disimpan.');
        }
    } elseif ($aksi === 'harga_hapus') {
        $lid = (int)($_POST['layanan_id'] ?? 0);
        $jangkar = '#l' . $lid;
        $pdo->prepare('DELETE FROM harga_layanan WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
        flash_set('Item harga dihapus. Tagihan lama tetap utuh.');
    }
    ke('layanan.php' . $jangkar);
}

$layanan = semua_layanan();
$harga = [];
foreach (db()->query('SELECT * FROM harga_layanan ORDER BY id') as $h) $harga[(int)$h['layanan_id']][] = $h;

admin_awal('Layanan dan harga', 'layanan', 'Perubahan langsung tampil di website dan di tagihan');
?>
    <div class="tumpuk">
      <?php foreach ($layanan as $l): $lid = (int)$l['id']; ?>
      <section class="panel" id="l<?= $lid ?>" aria-labelledby="h<?= $lid ?>">
        <div class="panel-kepala">
          <h2 id="h<?= $lid ?>"><?= e($l['nama']) ?></h2>
          <?php if ($l['perlu_ambil']): ?><span class="chip chip-ungu"><?= ikon('i-rumah') ?>Penitipan: ada tanggal jemput</span><?php endif; ?>
        </div>
        <div class="panel-isi">
          <form method="post" class="grid-form">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="layanan_simpan"><input type="hidden" name="id" value="<?= $lid ?>">
            <div class="fld"><label for="n<?= $lid ?>">Nama layanan</label><input type="text" id="n<?= $lid ?>" name="nama" value="<?= e($l['nama']) ?>" maxlength="50" required></div>
            <div class="fld" style="grid-column: span 2"><label for="d<?= $lid ?>">Deskripsi di website</label><input type="text" id="d<?= $lid ?>" name="deskripsi" value="<?= e($l['deskripsi']) ?>" maxlength="200" required></div>
            <div class="fld" style="justify-content:flex-end"><button type="submit" class="btn btn-garis">Simpan layanan</button></div>
          </form>

          <h3 style="margin:22px 0 8px;font-size:.95rem">Daftar harga</h3>
          <?php foreach ($harga[$lid] ?? [] as $h): ?>
          <div class="baris-harga">
            <form method="post" class="baris-harga-isi">
              <?= csrf_field() ?>
              <input type="hidden" name="aksi" value="harga_simpan"><input type="hidden" name="id" value="<?= (int)$h['id'] ?>"><input type="hidden" name="layanan_id" value="<?= $lid ?>">
              <input type="text" name="nama_item" value="<?= e($h['nama_item']) ?>" maxlength="80" aria-label="Nama item" required>
              <input type="number" name="harga" value="<?= (int)$h['harga'] ?>" min="0" max="99999999" aria-label="Harga (Rp)" required>
              <button type="submit" class="btn btn-garis btn-kecil">Simpan</button>
            </form>
            <form method="post" data-konfirmasi="Hapus &quot;<?= e($h['nama_item']) ?>&quot; dari daftar harga? Tagihan lama tidak berubah." data-konfirmasi-judul="Hapus item harga?" data-konfirmasi-tombol="Hapus">
              <?= csrf_field() ?>
              <input type="hidden" name="aksi" value="harga_hapus"><input type="hidden" name="id" value="<?= (int)$h['id'] ?>"><input type="hidden" name="layanan_id" value="<?= $lid ?>">
              <button type="submit" class="btn btn-bahaya btn-kecil btn-ikon" aria-label="Hapus <?= e($h['nama_item']) ?>"><?= ikon('i-hapus') ?></button>
            </form>
          </div>
          <?php endforeach; ?>
          <div class="baris-harga baris-tambah">
            <form method="post" class="baris-harga-isi">
              <?= csrf_field() ?>
              <input type="hidden" name="aksi" value="harga_tambah"><input type="hidden" name="layanan_id" value="<?= $lid ?>">
              <input type="text" name="nama_item" placeholder="Item baru, contoh: Vaksin kelinci" maxlength="80" aria-label="Nama item baru" required>
              <input type="number" name="harga" placeholder="Harga (Rp)" min="0" max="99999999" aria-label="Harga item baru" required>
              <button type="submit" class="btn btn-kecil"><?= ikon('i-tambah') ?><span>Tambah</span></button>
            </form>
          </div>
        </div>
      </section>
      <?php endforeach; ?>
    </div>
<?php admin_akhir(); ?>
