<?php
require_once __DIR__ . '/_layout.php';
admin_mulai();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$j = $id > 0 ? ambil_janji($id) : null;
if (!$j) {
    flash_set('Janji tidak ditemukan.', 'error');
    ke('janji.php');
}
$self = 'detail.php?id=' . $id;

// Daftar harga layanan ini (dasar tagihan)
$st = db()->prepare('SELECT * FROM harga_layanan WHERE layanan_id = ? ORDER BY id');
$st->execute([(int)$j['layanan_id']]);
$hargaLayanan = [];
foreach ($st->fetchAll() as $h) $hargaLayanan[(int)$h['id']] = $h;

// ------------------------------------------------------------ POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajib_post($self);
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'catatan') {
        $teks = mb_substr(trim($_POST['catatan_admin'] ?? ''), 0, 255);
        db()->prepare('UPDATE janji SET catatan_admin = ? WHERE id = ?')->execute([$teks !== '' ? $teks : null, $id]);
        flash_set('Catatan disimpan.');
        ke($self);
    }

    if ($aksi === 'bayar') {
        if ($j['status'] === 'batal') {
            flash_set('Janji yang dibatalkan tidak bisa ditagih. Pulihkan dulu statusnya.', 'error');
            ke($self);
        }
        $item = [];
        foreach ($hargaLayanan as $hid => $h) {
            if (!empty($_POST['pilih'][$hid])) {
                $q = max(1, min(999, (int)($_POST['qty'][$hid] ?? 1)));
                $item[] = [$h['nama_item'], (int)$h['harga'], $q];
            }
        }
        $cn = $_POST['cnama'] ?? [];
        $ch = $_POST['charga'] ?? [];
        $cq = $_POST['cqty'] ?? [];
        if (is_array($cn)) {
            foreach ($cn as $i => $nm) {
                $nm = mb_substr(trim((string)$nm), 0, 80);
                $hg = (int)($ch[$i] ?? 0);
                $q = max(1, min(999, (int)($cq[$i] ?? 1)));
                if ($nm !== '' && $hg > 0 && $hg <= 99999999) $item[] = [$nm, $hg, $q];
            }
        }
        if (!$item) {
            flash_set('Pilih minimal satu item tagihan.', 'error');
            ke($self . '#bayar');
        }
        $sub = 0;
        foreach ($item as $it) $sub += $it[1] * $it[2];
        $diskon = min(max(0, (int)($_POST['diskon'] ?? 0)), $sub);
        $metode = $_POST['metode'] ?? '';
        if (!in_array($metode, METODE_BAYAR, true)) {
            flash_set('Pilih metode pembayaran.', 'error');
            ke($self . '#bayar');
        }
        $tglBayar = $_POST['tgl_bayar'] ?? '';
        if (!tanggal_valid($tglBayar) || $tglBayar > hari_ini()) $tglBayar = hari_ini();
        $waktuBayar = $tglBayar . ' ' . ($tglBayar === hari_ini() ? date('H:i:s') : '12:00:00');
        $total = $sub - $diskon;

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('DELETE FROM janji_item WHERE janji_id = ?')->execute([$id]);
            $ins = $pdo->prepare('INSERT INTO janji_item (janji_id, nama_item, harga, qty) VALUES (?, ?, ?, ?)');
            foreach ($item as $it) $ins->execute([$id, $it[0], $it[1], $it[2]]);
            $pdo->prepare("UPDATE janji SET total = ?, diskon = ?, metode_bayar = ?, dibayar_pada = ?, status = 'selesai' WHERE id = ?")
                ->execute([$total, $diskon, $metode, $waktuBayar, $id]);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            flash_set('Tagihan gagal disimpan. Coba lagi.', 'error');
            ke($self . '#bayar');
        }
        kirimKeSheets(['aksi' => 'bayar', 'kode' => $j['kode'], 'status' => 'selesai', 'total' => $total, 'metode' => $metode, 'dibayar' => $waktuBayar]);
        flash_set('Tagihan ' . rupiah($total) . ' tersimpan. Janji ' . $j['kode'] . ' selesai.');
        ke($self);
    }

    flash_set('Permintaan tidak dikenal.', 'error');
    ke($self);
}

// ------------------------------------------------------------ Tampilan
$itemLama = ambil_item_janji($id);
$qtyLama = [];
$namaHarga = [];
foreach ($hargaLayanan as $h) $namaHarga[$h['nama_item']] = true;
$customLama = [];
foreach ($itemLama as $it) {
    if (isset($namaHarga[$it['nama_item']])) $qtyLama[$it['nama_item']] = (int)$it['qty'];
    else $customLama[] = $it;
}
$qtyBawaan = ($j['perlu_ambil'] && $j['tanggal_ambil']) ? max(1, selisih_hari($j['tanggal'], $j['tanggal_ambil'])) : 1;
$sudahBayar = $j['status'] === 'selesai' && $j['total'] !== null;
$metodeTerpilih = $j['metode_bayar'] ?: 'Tunai';
$tglBayarIsi = $j['dibayar_pada'] ? substr($j['dibayar_pada'], 0, 10) : hari_ini();
$subLama = 0;
foreach ($itemLama as $it) $subLama += (int)$it['harga'] * (int)$it['qty'];

admin_awal('Detail janji', 'janji', $j['nama_hewan'] . ', ' . $j['layanan']);
?>
    <div class="sapa">
      <div class="aksi-baris">
        <a class="btn btn-garis" href="janji.php"><?= ikon('i-kiri') ?><span>Semua janji</span></a>
        <span class="kode-besar"><?= e($j['kode']) ?></span>
        <?= lencana_status($j['status']) ?>
      </div>
      <div class="aksi-baris no-print">
        <?php if ($sudahBayar): ?><a class="btn btn-garis" href="struk.php?id=<?= $id ?>" target="_blank" rel="noopener"><?= ikon('i-struk') ?><span>Cetak struk</span></a><?php endif; ?>
        <a class="btn btn-wa" href="<?= e(wa_link($j['telepon'])) ?>" target="_blank" rel="noopener"><?= ikon('i-pesan') ?><span>Chat <?= e($j['nama_pemilik']) ?></span></a>
      </div>
    </div>

    <div class="grid-detail">
      <div class="tumpuk">
        <section class="panel" aria-labelledby="j-info">
          <div class="panel-kepala"><h2 id="j-info">Data janji</h2></div>
          <div class="panel-isi">
            <dl class="info-daftar">
              <dt>Pemilik</dt><dd><?= e($j['nama_pemilik']) ?></dd>
              <dt>WhatsApp</dt><dd><?= e($j['telepon']) ?></dd>
              <dt>Hewan</dt><dd><?= e($j['nama_hewan']) ?> (<?= e($j['jenis_hewan']) ?>, <?= (int)$j['usia_hewan'] ?> tahun)</dd>
              <dt>Layanan</dt><dd><?= e($j['layanan']) ?></dd>
              <dt><?= $j['perlu_ambil'] ? 'Antar' : 'Jadwal' ?></dt><dd><?= e(tgl_lengkap($j['tanggal'])) ?>, pukul <?= e($j['jam']) ?></dd>
              <?php if ($j['perlu_ambil']): ?><dt>Jemput</dt><dd><?= e(tgl_lengkap($j['tanggal_ambil'])) ?></dd><?php endif; ?>
              <dt>Keluhan</dt><dd><?= $j['catatan'] ? e($j['catatan']) : '-' ?></dd>
              <dt>Masuk pada</dt><dd><?= e(tgl_pendek(substr((string)$j['dibuat_pada'], 0, 10))) ?>, <?= e(substr((string)$j['dibuat_pada'], 11, 5)) ?></dd>
              <dt>Spreadsheet</dt>
              <dd>
                <?php if (!sheets_aktif()): ?><span class="chip">Belum diatur</span>
                <?php elseif ($j['dikirim_sheets']): ?><span class="chip chip-ok"><?= ikon('i-centang') ?>Tersalin</span>
                <?php else: ?><span class="chip chip-warn">Belum tersalin</span> <a href="pengaturan.php#spreadsheet">Kirim ulang</a><?php endif; ?>
              </dd>
            </dl>
          </div>
        </section>

        <section class="panel" id="bayar" aria-labelledby="j-bayar">
          <div class="panel-kepala">
            <h2 id="j-bayar"><?= $sudahBayar ? 'Tagihan dan pembayaran' : 'Selesaikan dan tagih' ?></h2>
            <?php if ($sudahBayar): ?><span class="chip chip-ok"><?= ikon('i-centang') ?>Lunas <?= e(rupiah((int)$j['total'])) ?></span><?php endif; ?>
            <p>Omset dihitung dari tagihan ini. Menyimpan akan menandai janji sebagai selesai.</p>
          </div>
          <div class="panel-isi">
            <?php if ($j['status'] === 'batal'): ?>
              <p class="fld-bantu">Janji ini dibatalkan. Pulihkan statusnya di kolom Tindakan bila ingin menagih.</p>
            <?php else: ?>
            <form method="post" data-bayar>
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= $id ?>">
              <input type="hidden" name="aksi" value="bayar">
              <div class="tabel-bungkus">
                <table class="tagihan">
                  <thead><tr><th>Item</th><th class="kolom-qty"><?= $j['perlu_ambil'] ? 'Hari' : 'Jumlah' ?></th><th class="kolom-harga">Subtotal</th></tr></thead>
                  <tbody>
                    <?php foreach ($hargaLayanan as $hid => $h): $cek = isset($qtyLama[$h['nama_item']]); $q = $cek ? $qtyLama[$h['nama_item']] : $qtyBawaan; ?>
                    <tr class="js-item">
                      <td>
                        <label class="ceklabel"><input type="checkbox" class="js-cek" name="pilih[<?= $hid ?>]" value="1" data-harga="<?= (int)$h['harga'] ?>"<?= $cek ? ' checked' : '' ?>>
                          <span><?= e($h['nama_item']) ?><small style="display:block"><?= e(rupiah((int)$h['harga'])) ?></small></span></label>
                      </td>
                      <td class="kolom-qty"><input type="number" class="js-qty" name="qty[<?= $hid ?>]" min="1" max="999" value="<?= $q ?>" aria-label="Jumlah <?= e($h['nama_item']) ?>"></td>
                      <td class="kolom-harga js-jumlah">-</td>
                    </tr>
                    <?php endforeach; ?>
                    <?php
                    $baris = $customLama;
                    $baris[] = ['nama_item' => '', 'harga' => '', 'qty' => 1];
                    $baris[] = ['nama_item' => '', 'harga' => '', 'qty' => 1];
                    foreach ($baris as $c): ?>
                    <tr class="js-custom">
                      <td>
                        <input type="text" class="js-cnama" name="cnama[]" maxlength="80" placeholder="Item lain (obat, makanan, dll)" value="<?= e($c['nama_item']) ?>" aria-label="Nama item lain">
                        <input type="number" class="js-charga" name="charga[]" min="0" max="99999999" placeholder="Harga satuan (Rp)" value="<?= e($c['harga']) ?>" aria-label="Harga item lain" style="margin-top:6px">
                      </td>
                      <td class="kolom-qty"><input type="number" class="js-cqty" name="cqty[]" min="1" max="999" value="<?= (int)$c['qty'] ?>" aria-label="Jumlah item lain"></td>
                      <td class="kolom-harga js-jumlah">-</td>
                    </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>

              <div class="grid-form" style="margin-top:16px">
                <div class="fld"><label for="diskon">Diskon (Rp)</label><input type="number" id="diskon" name="diskon" min="0" value="<?= (int)$j['diskon'] ?>"></div>
                <div class="fld"><label for="metode">Metode bayar</label>
                  <select id="metode" name="metode">
                    <?php foreach (METODE_BAYAR as $m): ?><option<?= $metodeTerpilih === $m ? ' selected' : '' ?>><?= e($m) ?></option><?php endforeach; ?>
                  </select></div>
                <div class="fld"><label for="tgl_bayar">Tanggal bayar</label><input type="date" id="tgl_bayar" name="tgl_bayar" value="<?= e($tglBayarIsi) ?>" max="<?= e(hari_ini()) ?>"></div>
              </div>

              <div class="ringkasan-bayar" aria-live="polite">
                <div><span>Subtotal</span><span id="bayar-sub">Rp 0</span></div>
                <div><span>Diskon</span><span id="bayar-dis">- Rp 0</span></div>
                <div class="jumlah-akhir"><span>Total bayar</span><span id="bayar-tot">Rp 0</span></div>
              </div>
              <div class="form-aksi">
                <button type="submit" class="btn" data-simpan-bayar><?= ikon('i-centang') ?><span><?= $sudahBayar ? 'Perbarui tagihan' : 'Simpan dan selesaikan' ?></span></button>
              </div>
            </form>
            <?php endif; ?>
          </div>
        </section>
      </div>

      <div class="tumpuk">
        <section class="panel" aria-labelledby="j-tindakan">
          <div class="panel-kepala"><h2 id="j-tindakan">Tindakan</h2></div>
          <div class="panel-isi">
            <div class="pecah-aksi">
              <?php
              if ($j['status'] === 'baru') {
                  echo form_status($id, 'dikonfirmasi', 'Konfirmasi', $self, 'btn', 'i-centang');
                  echo form_status($id, 'batal', 'Batalkan', $self, 'btn btn-bahaya', 'i-tutup', 'Batalkan janji ' . $j['kode'] . '?');
              } elseif ($j['status'] === 'dikonfirmasi') {
                  echo form_status($id, 'batal', 'Batalkan', $self, 'btn btn-bahaya', 'i-tutup', 'Batalkan janji ' . $j['kode'] . '?');
                  echo form_status($id, 'baru', 'Kembalikan ke baru', $self, 'btn btn-garis', 'i-segar');
              } elseif ($j['status'] === 'selesai') {
                  echo form_status($id, 'dikonfirmasi', 'Buka kembali', $self, 'btn btn-garis', 'i-segar', 'Buka kembali janji selesai ini? Omsetnya tidak dihitung lagi sampai diselesaikan ulang.');
              } else {
                  echo form_status($id, 'baru', 'Pulihkan janji', $self, 'btn btn-garis', 'i-segar');
              }
              ?>
            </div>
          </div>
        </section>

        <section class="panel" aria-labelledby="j-wa">
          <div class="panel-kepala"><h2 id="j-wa">Kirim pesan WhatsApp</h2><p>Teks sudah terisi, tinggal tekan kirim.</p></div>
          <div class="panel-isi">
            <div class="kotak-pesan">
              <a class="btn btn-wa" href="<?= e(wa_link($j['telepon'], pesan_wa('konfirmasi', $j))) ?>" target="_blank" rel="noopener"><?= ikon('i-pesan') ?><span>Konfirmasi janji</span></a>
              <a class="btn btn-wa" href="<?= e(wa_link($j['telepon'], pesan_wa('pengingat', $j))) ?>" target="_blank" rel="noopener"><?= ikon('i-lonceng') ?><span>Pengingat jadwal</span></a>
              <?php if ($j['perlu_ambil']): ?><a class="btn btn-wa" href="<?= e(wa_link($j['telepon'], pesan_wa('jemput', $j))) ?>" target="_blank" rel="noopener"><?= ikon('i-rumah') ?><span>Siap dijemput</span></a><?php endif; ?>
              <a class="btn btn-wa" href="<?= e(wa_link($j['telepon'], pesan_wa('terima_kasih', $j))) ?>" target="_blank" rel="noopener"><?= ikon('i-heart') ?><span>Ucapan terima kasih</span></a>
            </div>
          </div>
        </section>

        <section class="panel" aria-labelledby="j-cat">
          <div class="panel-kepala"><h2 id="j-cat">Catatan admin</h2><p>Hanya terlihat di panel ini.</p></div>
          <div class="panel-isi">
            <form method="post">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= $id ?>">
              <input type="hidden" name="aksi" value="catatan">
              <div class="fld"><label for="catatan_admin" class="sr-only" style="position:absolute;left:-999px">Catatan admin</label>
                <textarea id="catatan_admin" name="catatan_admin" maxlength="255" rows="3" placeholder="Contoh: alergi obat tertentu, minta dihubungi sore"><?= e($j['catatan_admin'] ?? '') ?></textarea></div>
              <div class="form-aksi"><button type="submit" class="btn btn-garis btn-kecil">Simpan catatan</button></div>
            </form>
          </div>
        </section>

        <section class="panel" aria-label="Hapus janji">
          <div class="panel-isi">
            <form action="hapus.php" method="post" data-konfirmasi="Janji <?= e($j['kode']) ?> dan tagihannya akan dihapus permanen. Gunakan Batalkan bila hanya ingin menutup janji." data-konfirmasi-judul="Hapus janji?" data-konfirmasi-tombol="Hapus">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= $id ?>">
              <button type="submit" class="btn btn-bahaya btn-penuh"><?= ikon('i-hapus') ?><span>Hapus janji ini</span></button>
            </form>
          </div>
        </section>
      </div>
    </div>
<?php admin_akhir(); ?>
