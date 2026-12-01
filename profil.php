<?php
require_once 'fungsi.php';
wajib_login();
$u = pengguna(); $id = $u['id'];
$pesan = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $aksi = isset($_POST['aksi']) ? $_POST['aksi'] : '';
    if ($aksi === 'data') {
        $email = strtolower(trim($_POST['email'])); $tel = trim($_POST['no_telepon']);
        if (!preg_match('/^[A-Za-z0-9._%+\-]+@(apps\.)?ipb\.ac\.id$/i', $email)) $pesan = array('err', 'Email harus berakhiran @apps.ipb.ac.id atau @ipb.ac.id.');
        elseif ($tel !== '' && !preg_match('/^[0-9+]{10,15}$/', $tel)) $pesan = array('err', 'No. telepon harus 10-15 karakter angka.');
        else {
            $pesan = jalankan($conn, "UPDATE pengguna SET email = $1, no_telepon = $2 WHERE id_pengguna = $3", array($email, $tel === '' ? null : $tel, $id), 'Profil diperbarui.');
            if ($pesan[0] === 'err' && strpos($pesan[1], 'duplikat') !== false) $pesan[1] = 'Email sudah dipakai akun lain.';
        }
    } elseif ($aksi === 'sandi') {
        $row = satu($conn, "SELECT kata_sandi FROM pengguna WHERE id_pengguna = $1", array($id));
        if (!cek_sandi($row['kata_sandi'], $_POST['lama'])) $pesan = array('err', 'Kata sandi lama salah.');
        elseif (strlen($_POST['baru']) < 8) $pesan = array('err', 'Kata sandi baru minimal 8 karakter.');
        elseif ($_POST['baru'] !== $_POST['ulangi']) $pesan = array('err', 'Ulangi kata sandi tidak sama.');
        else $pesan = jalankan($conn, "UPDATE pengguna SET kata_sandi = $1 WHERE id_pengguna = $2", array(password_hash($_POST['baru'], PASSWORD_DEFAULT), $id), 'Kata sandi diganti.');
    } elseif ($aksi === 'preferensi' && punya_peran('consumer')) {
        $pref = isset($_POST['pref']) ? implode(', ', $_POST['pref']) : '';
        if (strlen($pref) > 100) $pesan = array('err', 'Terlalu banyak kategori dipilih (maks. 100 karakter).');
        else $pesan = jalankan($conn, "UPDATE consumer SET preferensi_kategori = $1 WHERE id_consumer = $2", array($pref === '' ? null : $pref, $id), 'Preferensi kategori disimpan.');
    } elseif ($aksi === 'peran') {
        if ($_POST['peran'] === 'publisher' && !punya_peran('publisher'))
            $pesan = jalankan($conn, "INSERT INTO publisher (id_publisher, status_verifikasi, total_pengumuman) VALUES ($1,'Belum Terverifikasi',0)", array($id), 'Peran Publisher ditambahkan.');
        elseif ($_POST['peran'] === 'consumer' && !punya_peran('consumer'))
            $pesan = jalankan($conn, "INSERT INTO consumer (id_consumer) VALUES ($1)", array($id), 'Peran Consumer ditambahkan.');
    } elseif ($aksi === 'hapus_akun') {
        $row = satu($conn, "SELECT kata_sandi FROM pengguna WHERE id_pengguna = $1", array($id));
        if (!cek_sandi($row['kata_sandi'], $_POST['konfirmasi'])) $pesan = array('err', 'Kata sandi salah, akun tidak dihapus.');
        else {
            $r = jalankan($conn, "DELETE FROM pengguna WHERE id_pengguna = $1", array($id), '');
            if ($r[0] === 'ok') { $_SESSION = array(); session_destroy(); header('Location: login.php'); exit; }
            $pesan = array('err', 'Akun belum dapat dihapus: masih ada pengumuman atas akun ini. Hapus semua pengumuman Anda terlebih dahulu.');
        }
    }
    if ($pesan) flash($pesan);
    redirect('profil.php');
}

wajib_login(); $u = pengguna();
$d  = satu($conn, "SELECT * FROM pengguna WHERE id_pengguna = $1", array($id));
$pb = satu($conn, "SELECT * FROM publisher WHERE id_publisher = $1", array($id));
$cs = satu($conn, "SELECT * FROM consumer WHERE id_consumer = $1", array($id));
$kategori = ambil($conn, "SELECT nama_kategori FROM kategori ORDER BY nama_kategori");
$terpilih = $cs && $cs['preferensi_kategori'] ? array_map('trim', explode(',', $cs['preferensi_kategori'])) : array();

$judul = 'Profil'; $menu_aktif = 'profil';
require 'layout_atas.php';
?>
<h1>Profil</h1>
<p>Peran: <?php foreach ($u['peran'] as $pr) echo '<span class="tag">' . h(ucfirst($pr)) . '</span> '; ?>
  <?= $u['tingkat'] ? '<span class="kecil">(' . h($u['tingkat']) . ')</span>' : '' ?>
  <?= $pb ? '<span class="kecil"> &middot; Publisher: ' . h($pb['status_verifikasi']) . ', ' . (int)$pb['total_pengumuman'] . ' pengumuman</span>' : '' ?></p>

<form class="form-kartu" method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="data">
  <h2>Data akun</h2>
  <div class="dua"><div><label for="e">Email</label><input id="e" type="email" name="email" value="<?= h($d['email']) ?>" required></div>
  <div><label for="t">No. telepon</label><input id="t" type="text" name="no_telepon" value="<?= h($d['no_telepon']) ?>" maxlength="15"></div></div>
  <p class="kecil">ID: <?= h($d['id_pengguna']) ?> &middot; terdaftar <?= tgl($d['tanggal_daftar']) ?></p>
  <button class="btn">Simpan</button>
</form>

<form class="form-kartu" method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="sandi">
  <h2>Ganti kata sandi</h2>
  <div class="dua"><div><label for="l">Kata sandi lama</label><input id="l" type="password" name="lama" required></div><div></div>
  <div><label for="b">Kata sandi baru</label><input id="b" type="password" name="baru" required></div>
  <div><label for="u2">Ulangi kata sandi baru</label><input id="u2" type="password" name="ulangi" required></div></div>
  <p><button class="btn">Ganti kata sandi</button></p>
</form>

<?php if ($cs): ?>
<form class="form-kartu" method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="preferensi">
  <h2>Preferensi kategori</h2>
  <?php foreach ($kategori as $k): ?><label class="cek"><input type="checkbox" name="pref[]" value="<?= h($k['nama_kategori']) ?>" <?= in_array($k['nama_kategori'], $terpilih) ? 'checked' : '' ?>> <?= h($k['nama_kategori']) ?></label><?php endforeach; ?>
  <p><button class="btn">Simpan preferensi</button></p>
</form>
<?php endif; ?>

<?php if (!punya_peran('publisher') || !punya_peran('consumer')): ?>
<form class="form-kartu" method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="peran">
  <h2>Tambah peran</h2>
  <?php if (!punya_peran('publisher')): ?><button class="btn sekunder" name="peran" value="publisher">Jadi Publisher</button><?php endif; ?>
  <?php if (!punya_peran('consumer')): ?><button class="btn sekunder" name="peran" value="consumer">Jadi Consumer</button><?php endif; ?>
</form>
<?php endif; ?>

<form class="form-kartu" method="post" onsubmit="return confirm('Hapus akun secara permanen?');"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus_akun">
  <h2>Hapus akun</h2>
  <label for="kf">Masukkan kata sandi untuk konfirmasi</label><input id="kf" type="password" name="konfirmasi" required style="max-width:320px">
  <p><button class="btn bahaya">Hapus akun saya</button></p>
</form>
<?php require 'layout_bawah.php'; ?>