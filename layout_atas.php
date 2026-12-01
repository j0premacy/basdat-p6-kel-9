<?php
// Variabel: $judul, $menu_aktif. Panggil wajib_login() sebelum memuat file ini.
$u = pengguna();
$flash = flash();
?><!DOCTYPE html>
<html lang="id"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($judul) ?> | Mading IPB</title>
<link rel="stylesheet" href="style.css">
</head><body>
<header class="atas">
  <a class="logo" href="index.php"><span class="logo-pin"></span>Mading<b>IPB</b></a>
  <form class="cari" method="get" action="index.php" role="search">
    <input type="search" name="q" value="<?= h(isset($_GET['q']) ? $_GET['q'] : '') ?>" placeholder="Cari judul atau isi pengumuman..." aria-label="Cari pengumuman">
    <button class="btn">Cari</button>
  </form>
  <div class="akun"><a href="profil.php"><?= h(nama_dari_email($u['email'])) ?></a><a class="keluar" href="logout.php">Keluar</a></div>
</header>
<div class="rangka">
<nav class="samping" aria-label="Menu utama">
<?php
$item = array('beranda' => array('index.php', 'Beranda'));
if (punya_peran('consumer')) $item['bookmark'] = array('bookmark.php', 'Bookmark');
if (punya_peran('publisher')) $item['saya'] = array('pengumuman_saya.php', 'Pengumuman Saya');
$item['profil'] = array('profil.php', 'Profil');
foreach ($item as $k => $v) echo "<a class='" . ($menu_aktif === $k ? 'on' : '') . "' href='{$v[0]}'>{$v[1]}</a>";
if (punya_peran('admin')) {
    echo "<span class='sekat'>Admin</span>";
    $adm = array('moderasi' => array('moderasi.php', 'Moderasi'), 'kategori' => array('kategori.php', 'Kategori'),
                 'pengguna' => array('admin_pengguna.php', 'Pengguna'), 'laporan' => array('laporan.php', 'Laporan'));
    foreach ($adm as $k => $v) echo "<a class='" . ($menu_aktif === $k ? 'on' : '') . "' href='{$v[0]}'>{$v[1]}</a>";
}
?>
</nav>
<main>
<?php if ($flash): ?><p class="pesan <?= h($flash[0]) ?>" role="status"><?= h($flash[1]) ?></p><?php endif; ?>