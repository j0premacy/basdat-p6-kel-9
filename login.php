<?php
require_once 'fungsi.php';
require_once 'ilustrasi.php';
if (pengguna()) redirect('index.php');
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $email = strtolower(trim($_POST['email']));
    $pw = $_POST['kata_sandi'];
    $u = satu($conn, "SELECT id_pengguna, email, kata_sandi FROM pengguna WHERE email = $1", array($email));
    if ($u && cek_sandi($u['kata_sandi'], $pw)) {
        if (strpos($u['kata_sandi'], '$2y$') !== 0) // akun dummy lama: ubah menjadi hash
            pg_query_params($conn, "UPDATE pengguna SET kata_sandi = $1 WHERE id_pengguna = $2", array(password_hash($pw, PASSWORD_DEFAULT), $u['id_pengguna']));
        masuk($conn, $u);
        redirect('index.php');
    }
    $err = 'Email atau kata sandi salah.';
}
$flash = flash();
?><!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk | Mading IPB</title><link rel="stylesheet" href="style.css"></head>
<body class="masuk">
  <section class="masuk-kiri">
    <?= ilustrasi_mading() ?>
    <h1>Semua info kegiatan kampus, satu papan.</h1>
    <p class="kecil">Oprec, pre-order, jasa, WTS, dan akademik. Tidak lagi tertimbun chat.</p>
  </section>
  <section class="masuk-kanan">
    <form class="kotak-masuk" method="post"><?= csrf_field() ?>
      <h1>Masuk</h1>
      <?php if ($flash): ?><p class="pesan <?= h($flash[0]) ?>"><?= h($flash[1]) ?></p><?php endif; ?>
      <?php if ($err): ?><p class="pesan err" role="alert"><?= h($err) ?></p><?php endif; ?>
      <label for="email">Email IPB</label>
      <input id="email" type="email" name="email" placeholder="nama@apps.ipb.ac.id" required autofocus>
      <label for="ks">Kata sandi</label>
      <input id="ks" type="password" name="kata_sandi" required>
      <p><button class="btn">Masuk</button></p>
      <p class="kecil">Belum punya akun? <a href="daftar.php">Daftar</a>. Anda tetap masuk sampai menekan Keluar.</p>
    </form>
  </section>
</body></html>