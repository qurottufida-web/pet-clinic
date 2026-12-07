<?php
// Struk pembayaran yang rapi untuk dicetak (printer biasa atau printer struk 80 mm).
require_once __DIR__ . '/_layout.php';
admin_mulai();

$id = (int)($_GET['id'] ?? 0);
$j = $id > 0 ? ambil_janji($id) : null;
if (!$j || $j['total'] === null) {
    flash_set('Struk hanya tersedia untuk janji yang sudah ditagih.', 'error');
    ke($id > 0 ? 'detail.php?id=' . $id : 'janji.php');
}
$item = ambil_item_janji($id);
$sub = 0;
foreach ($item as $it) $sub += (int)$it['harga'] * (int)$it['qty'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title>Struk <?= e($j['kode']) ?></title>
  <style>
    body { margin: 0; padding: 24px 12px; font: 14px/1.5 "Nunito", Arial, sans-serif; color: #222; background: #f5f2fa; }
    .struk { max-width: 340px; margin: 0 auto; padding: 22px 20px; background: #fff; border-radius: 12px; box-shadow: 0 4px 24px rgba(42, 29, 74, 0.12); }
    h1 { margin: 0; font-size: 1.15rem; text-align: center; }
    .tengah { text-align: center; color: #666; font-size: 0.85rem; }
    hr { border: 0; border-top: 1px dashed #bbb; margin: 14px 0; }
    table { width: 100%; border-collapse: collapse; }
    td { padding: 3px 0; vertical-align: top; }
    td:last-child { text-align: right; white-space: nowrap; }
    .tebal td { font-weight: 800; font-size: 1.05rem; }
    .aksi { max-width: 340px; margin: 16px auto 0; text-align: center; }
    button, a.kembali { display: inline-block; padding: 10px 18px; font: inherit; font-weight: 700; color: #fff; text-decoration: none; background: #6b4bc4; border: 0; border-radius: 10px; cursor: pointer; }
    a.kembali { color: #553aa3; background: #efe9fc; }
    @media print { body { background: #fff; padding: 0; } .struk { box-shadow: none; max-width: none; } .aksi { display: none; } }
  </style>
</head>
<body>
  <div class="struk">
    <h1><?= e(NAMA_KLINIK) ?></h1>
    <p class="tengah">Struk pembayaran</p>
    <hr>
    <table>
      <tr><td>Kode</td><td><?= e($j['kode']) ?></td></tr>
      <tr><td>Tanggal</td><td><?= e(tgl_pendek(substr($j['dibayar_pada'], 0, 10))) ?>, <?= e(substr($j['dibayar_pada'], 11, 5)) ?></td></tr>
      <tr><td>Pemilik</td><td><?= e($j['nama_pemilik']) ?></td></tr>
      <tr><td>Hewan</td><td><?= e($j['nama_hewan']) ?></td></tr>
      <tr><td>Layanan</td><td><?= e($j['layanan']) ?></td></tr>
    </table>
    <hr>
    <table>
      <?php foreach ($item as $it): ?>
      <tr><td><?= e($it['nama_item']) ?><br><small style="color:#777"><?= (int)$it['qty'] ?> x <?= e(rupiah((int)$it['harga'])) ?></small></td><td><?= e(rupiah((int)$it['harga'] * (int)$it['qty'])) ?></td></tr>
      <?php endforeach; ?>
    </table>
    <hr>
    <table>
      <tr><td>Subtotal</td><td><?= e(rupiah($sub)) ?></td></tr>
      <?php if ((int)$j['diskon'] > 0): ?><tr><td>Diskon</td><td>- <?= e(rupiah((int)$j['diskon'])) ?></td></tr><?php endif; ?>
      <tr class="tebal"><td>Total</td><td><?= e(rupiah((int)$j['total'])) ?></td></tr>
      <tr><td>Dibayar dengan</td><td><?= e($j['metode_bayar']) ?></td></tr>
    </table>
    <hr>
    <p class="tengah">Terima kasih sudah mempercayakan<br><?= e($j['nama_hewan']) ?> kepada kami.</p>
  </div>
  <div class="aksi">
    <button type="button" onclick="window.print()">Cetak</button>
    <a class="kembali" href="detail.php?id=<?= $id ?>">Kembali</a>
  </div>
</body>
</html>
