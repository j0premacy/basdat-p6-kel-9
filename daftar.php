<?php
require_once 'fungsi.php';
require_once 'ilustrasi.php';
if (pengguna()) redirect('index.php');
$err = array();
$f = array('email' => '', 'no_telepon' => '');
$jadi_consumer = true; $jadi_publisher = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $f['email'] = strtolower(trim($_POST['email']));
    $f['no_telepon'] = trim($_POST['no_telepon']);
    $pw = $_POST['kata_sandi']; $pw2 = $_POST['ulangi'];
    $jadi_consumer = isset($_POST['consumer']); $jadi_publisher = isset($_POST['publisher']);

    if (!preg_match('/^[A-Za-z0-9._%+\-]+@(apps\.)?ipb\.ac\.id$/i', $f['email'])) $err[] = 'Email harus berakhiran @apps.ipb.ac.id atau @ipb.ac.id.';
    if ($f['no_telepon'] !== '' && !preg_match('/^[0-9+]{10,15}$/', $f['no_telepon'])) $err[] = 'No. telepon harus 10-15 karakter angka.';
    if (strlen($pw) < 8) $err[] = 'Kata sandi minimal 8 karakter.';
    if ($pw !== $pw2) $err[] = 'Ulangi kata sandi tidak sama.';
    if (!$jadi_consumer && !$jadi_publisher) $err[] = 'Pilih minimal satu peran.';

    if (!$err) {
        pg_query($conn, 'BEGIN');
        $id = next_id($conn, 'pengguna', 'id_pengguna', 'U');
        $r = jalankan($conn, "INSERT INTO pengguna (id_pengguna, email, kata_sandi, no_telepon) VALUES ($1,$2,$3,$4)",
            array($id, $f['email'], password_hash($pw, PASSWORD_DEFAULT), $f['no_telepon'] === '' ? null : $f['no_telepon']), '');
        if ($r[0] === 'ok' && $jadi_consumer) $r = jalankan($conn, "INSERT INTO consumer (id_consumer) VALUES ($1)", array($id), '');
        if ($r[0] === 'ok' && $jadi_publisher) $r = jalankan($conn, "INSERT INTO publisher (id_publisher, status_verifikasi, total_pengumuman) VALUES ($1,'Belum Terverifikasi',0)", array($id), '');
        if ($r[0] === 'ok') {
            pg_query($conn, 'COMMIT');
            masuk($conn, array('id_pengguna' => $id, 'email' => $f['email']));
            flash(array('ok', 'Selamat datang! Akun berhasil dibuat.'));
            redirect('index.php');
        }
        pg_query($conn, 'ROLLBACK');
        $err[] = strpos($r[1], 'duplikat') !== false ? 'Email sudah terdaftar.' : $r[1];
    }
}
?><!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Daftar | Mading IPB</title><link rel="stylesheet" href="style.css"></head>
<body class="masuk">
  <section class="masuk-kiri"><?= ilustrasi_mading() ?><h1>Buat akun Mading IPB</h1><p class="kecil">Cukup daftar sekali.</p></section>
  <section class="masuk-kanan">
    <form class="kotak-masuk" method="post"><?= csrf_field() ?>
      <h1>Daftar</h1>
      <?php if ($err): ?><div class="err-list" role="alert"><?php foreach ($err as $e) echo '<div>' . h($e) . '</div>'; ?></div><?php endif; ?>
      <label for="email">Email IPB</label><input id="email" type="email" name="email" value="<?= h($f['email']) ?>" placeholder="nama@apps.ipb.ac.id" required>
      <label for="tel">No. telepon (opsional)</label><input id="tel" type="text" name="no_telepon" value="<?= h($f['no_telepon']) ?>" maxlength="15">
      <label for="ks">Kata sandi (min. 8 karakter)</label><input id="ks" type="password" name="kata_sandi" required>
      <label for="ul">Ulangi kata sandi</label><input id="ul" type="password" name="ulangi" required>
      <label>Peran</label>
      <label class="cek"><input type="checkbox" name="consumer" <?= $jadi_consumer ? 'checked' : '' ?>> Consumer (mencari, menyimpan, dan berkomentar)</label>
      <label class="cek"><input type="checkbox" name="publisher" <?= $jadi_publisher ? 'checked' : '' ?>> Publisher (memposting pengumuman)</label>
      <p><button class="btn">Daftar</button></p>
      <p class="kecil">Sudah punya akun? <a href="login.php">Masuk</a></p>
    </form>
  </section>
</body></html>