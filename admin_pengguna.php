<?php
require_once 'fungsi.php';
wajib_peran('admin');
$u = pengguna();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $aksi = isset($_POST['aksi']) ? $_POST['aksi'] : ''; $id = isset($_POST['id']) ? $_POST['id'] : '';
    $pesan = null;
    if ($aksi === 'verifikasi') {
        $pesan = jalankan($conn, "UPDATE publisher SET status_verifikasi = CASE WHEN status_verifikasi = 'Terverifikasi' THEN 'Belum Terverifikasi' ELSE 'Terverifikasi' END WHERE id_publisher = $1", array($id), 'Status verifikasi diubah.');
    } elseif ($aksi === 'jadi_moderator' && super_admin()) {
        $pesan = jalankan($conn, "INSERT INTO admin (id_admin, tingkat_akses) VALUES ($1, 'Moderator')", array($id), 'Pengguna dijadikan Moderator.');
    } elseif ($aksi === 'cabut_admin' && super_admin()) {
        if ($id === $u['id']) $pesan = array('err', 'Anda tidak dapat mencabut peran Admin diri sendiri.');
        elseif (count(muat_peran($conn, $id)) < 2) $pesan = array('err', 'Setiap pengguna harus memiliki minimal satu peran.');
        else $pesan = jalankan($conn, "DELETE FROM admin WHERE id_admin = $1", array($id), 'Peran Admin dicabut.');
    } elseif ($aksi === 'hapus') {
        if ($id === $u['id']) $pesan = array('err', 'Gunakan halaman Profil untuk menghapus akun sendiri.');
        else {
            $pesan = jalankan($conn, "DELETE FROM pengguna WHERE id_pengguna = $1", array($id), 'Akun dihapus.');
            if ($pesan[0] === 'err') $pesan[1] = 'Akun belum dapat dihapus: masih memiliki pengumuman.';
        }
    }
    if ($pesan) flash($pesan);
    redirect('admin_pengguna.php');
}
$rows = ambil($conn, "SELECT u.id_pengguna, u.email, u.no_telepon, u.tanggal_daftar, pb.status_verifikasi, pb.total_pengumuman,
    (c.id_consumer IS NOT NULL) AS consumer, a.tingkat_akses
    FROM pengguna u LEFT JOIN publisher pb ON pb.id_publisher = u.id_pengguna LEFT JOIN consumer c ON c.id_consumer = u.id_pengguna
    LEFT JOIN admin a ON a.id_admin = u.id_pengguna ORDER BY u.id_pengguna");
$judul = 'Pengguna'; $menu_aktif = 'pengguna';
require 'layout_atas.php';
?>
<h1>Kelola pengguna</h1>
<div class="gulir"><table class="tabel">
  <tr><th>ID</th><th>Email</th><th>Peran</th><th>Terdaftar</th><th>Aksi</th></tr>
  <?php foreach ($rows as $r): ?><tr>
    <td><?= h($r['id_pengguna']) ?></td><td><?= h($r['email']) ?><br><span class="kecil"><?= h($r['no_telepon']) ?></span></td>
    <td>
      <?php if ($r['status_verifikasi']): ?><span class="tag">Publisher: <?= h($r['status_verifikasi']) ?></span> <?php endif; ?>
      <?php if ($r['consumer'] === 't'): ?><span class="tag">Consumer</span> <?php endif; ?>
      <?php if ($r['tingkat_akses']): ?><span class="tag">Admin: <?= h($r['tingkat_akses']) ?></span><?php endif; ?>
    </td>
    <td><?= tgl($r['tanggal_daftar']) ?></td>
    <td>
      <form class="inline" method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= h($r['id_pengguna']) ?>">
        <?php if ($r['status_verifikasi']): ?><button class="btn sekunder kecil-btn" name="aksi" value="verifikasi">Ubah verifikasi</button><?php endif; ?>
        <?php if (super_admin() && !$r['tingkat_akses']): ?><button class="btn sekunder kecil-btn" name="aksi" value="jadi_moderator">Jadikan Moderator</button><?php endif; ?>
        <?php if (super_admin() && $r['tingkat_akses'] && $r['id_pengguna'] !== $u['id']): ?><button class="btn sekunder kecil-btn" name="aksi" value="cabut_admin">Cabut Admin</button><?php endif; ?>
        <?php if ($r['id_pengguna'] !== $u['id']): ?><button class="btn bahaya kecil-btn" name="aksi" value="hapus" onclick="return confirm('Hapus akun ini?');">Hapus</button><?php endif; ?>
      </form>
    </td></tr><?php endforeach; ?>
</table></div>
<?php require 'layout_bawah.php'; ?>