<?php
require_once 'fungsi.php';
wajib_peran('admin');
$pesan = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $aksi = isset($_POST['aksi']) ? $_POST['aksi'] : '';
    if ($aksi === 'simpan') {
        $kid = trim($_POST['id_kategori']); $nama = trim($_POST['nama_kategori']); $desk = trim($_POST['deskripsi_kategori']);
        if ($nama === '') $pesan = array('err', 'Nama kategori wajib diisi.');
        else {
            $pesan = $kid !== ''
                ? jalankan($conn, "UPDATE kategori SET nama_kategori = $1, deskripsi_kategori = $2 WHERE id_kategori = $3", array($nama, $desk === '' ? null : $desk, $kid), 'Kategori diperbarui.')
                : jalankan($conn, "INSERT INTO kategori (id_kategori, nama_kategori, deskripsi_kategori) VALUES ($1,$2,$3)", array(next_id($conn, 'kategori', 'id_kategori', 'K'), $nama, $desk === '' ? null : $desk), 'Kategori ditambahkan.');
            if ($pesan[0] === 'err' && strpos($pesan[1], 'duplikat') !== false) $pesan[1] = 'Nama kategori sudah dipakai.';
        }
    } elseif ($aksi === 'hapus') {
        $pesan = jalankan($conn, "DELETE FROM kategori WHERE id_kategori = $1", array($_POST['id_kategori']), 'Kategori dihapus.');
        if ($pesan[0] === 'err') $pesan[1] = 'Kategori tidak dapat dihapus karena masih dipakai oleh pengumuman.';
    }
    flash($pesan); redirect('kategori.php');
}
$e = isset($_GET['edit']) ? satu($conn, "SELECT * FROM kategori WHERE id_kategori = $1", array($_GET['edit'])) : null;
$rows = ambil($conn, "SELECT k.*, COUNT(p.id_pengumuman) AS jml FROM kategori k LEFT JOIN pengumuman p ON p.id_kategori = k.id_kategori
                      GROUP BY k.id_kategori, k.nama_kategori, k.deskripsi_kategori ORDER BY k.nama_kategori");
$judul = 'Kategori'; $menu_aktif = 'kategori';
require 'layout_atas.php';
?>
<h1>Kategori</h1>
<form class="form-kartu" method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="simpan">
  <h2><?= $e ? 'Edit kategori' : 'Tambah kategori' ?></h2>
  <input type="hidden" name="id_kategori" value="<?= h($e ? $e['id_kategori'] : '') ?>">
  <div class="dua"><div><label for="n">Nama</label><input id="n" type="text" name="nama_kategori" maxlength="50" value="<?= h($e ? $e['nama_kategori'] : '') ?>" required></div>
  <div><label for="d">Deskripsi</label><input id="d" type="text" name="deskripsi_kategori" value="<?= h($e ? $e['deskripsi_kategori'] : '') ?>"></div></div>
  <p><button class="btn">Simpan</button> <?php if ($e): ?><a class="btn sekunder" href="kategori.php">Batal</a><?php endif; ?></p>
</form>
<div class="gulir"><table class="tabel">
  <tr><th>ID</th><th>Nama</th><th>Deskripsi</th><th>Pengumuman</th><th>Aksi</th></tr>
  <?php foreach ($rows as $r): ?><tr>
    <td><?= h($r['id_kategori']) ?></td><td><?= h($r['nama_kategori']) ?></td><td><?= h($r['deskripsi_kategori']) ?></td><td><?= (int)$r['jml'] ?></td>
    <td><a class="btn sekunder kecil-btn" href="kategori.php?edit=<?= urlencode($r['id_kategori']) ?>">Edit</a>
      <form class="inline" method="post" onsubmit="return confirm('Hapus kategori ini?');"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id_kategori" value="<?= h($r['id_kategori']) ?>"><button class="btn bahaya kecil-btn">Hapus</button></form></td>
  </tr><?php endforeach; ?>
</table></div>
<?php require 'layout_bawah.php'; ?>