<?php
// Bilah atas panel admin (setelah login)
?>
  <header class="admin-atas">
    <a class="merek" href="index.php"><span class="logo"><svg class="ikon"><use href="#i-paw"/></svg></span><span>Mochi Pet Clinic<small>Panel admin</small></span></a>
    <nav class="admin-menu" aria-label="Menu admin">
      <a href="../index.php" target="_blank" rel="noopener"><svg class="ikon"><use href="#i-web"/></svg><span class="teks-menu">Lihat web</span></a>
      <form action="logout.php" method="post">
        <?= csrf_field() ?>
        <button type="submit"><svg class="ikon"><use href="#i-keluar"/></svg><span class="teks-menu">Keluar</span></button>
      </form>
    </nav>
  </header>
