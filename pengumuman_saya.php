<?php
require_once 'fungsi.php';
wajib_peran('publisher');
$u = pengguna();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $id = isset($_POST['id']) ? $_POST['id'] : '';
    $milik = satu($conn, "SELECT 1 AS x FROM pengumuman WHERE id_pengumuman = $1 AND id_publisher = $2", array($id, $u['id']));
    flash($milik ? hapus_pengumuman($conn, $id) : array('err', 'Pengumuman tidak ditemukan.'));
    redirect('pengumuman_saya.php');
}
sync_status($conn);
$pb = satu($conn, "SELECT status_verifikasi, total_pengumuman FROM publisher WHERE id_publisher = $1", array($u['id']));
$rows = ambil($conn, "SELECT p.*, k.nama_kategori,
    (SELECT COUNT(*) FROM simpan_info s WHERE s.id_pengumuman = p.id_pengumuman) AS n_simpan,
    (SELECT COUNT(*) FROM komentar c WHERE c.id_pengumuman = p.id_pengumuman) AS n_komentar
    FROM pengumuman p JOIN kategori k ON k.id_kategori = p.id_kategori
    WHERE p.id_publisher = $1 ORDER BY p.tanggal_posting DESC", array($u['id']));
$aktif = 0; foreach ($rows as $r) if ($r['status_aktif'] === 'Aktif') $aktif++;

$judul = 'Pengumuman Saya'; $menu_aktif = 'saya';
require 'layout_atas.php';
?>
<div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
  <h1>Pengumuman saya</h1><a class="btn" href="pengumuman_form.php">Tulis pengumuman</a>
</div>
<div class="angka">
  <div><b><?= (int)$pb['total_pengumuman'] ?></b>Total diunggah</div>
  <div><b><?= $aktif ?></b>Aktif</div>
  <div><b><?= count($rows) - $aktif ?></b>Kedaluwarsa</div>
  <div><b><?= h($pb['status_verifikasi']) ?></b>Status akun</div>
</div>
<div class="gulir"><table class="tabel">
  <tr><th>Pengumuman</th><th>Kategori</th><th>Diposting</th><th>Berlaku sampai</th><th>Status</th><th>Simpan / Komentar</th><th>Aksi</th></tr>
  <?php foreach ($rows as $r): ?>
  <tr>
    <td><a href="index.php?q=<?= urlencode($r['judul_info']) ?>"><?= h($r['judul_info']) ?></a></td>
    <td><?= h($r['nama_kategori']) ?></td><td><?= tgl($r['tanggal_posting']) ?></td><td><?= tgl($r['tanggal_kedaluwarsa']) ?></td>
    <td><span class="lencana <?= $r['status_aktif'] === 'Aktif' ? 'aktif' : 'mati' ?>"><?= h($r['status_aktif']) ?></span></td>
    <td><?= (int)$r['n_simpan'] ?> / <?= (int)$r['n_komentar'] ?></td>
    <td>
      <?php if ($r['status_aktif'] === 'Aktif'): ?><a class="btn sekunder kecil-btn" href="pengumuman_form.php?id=<?= urlencode($r['id_pengumuman']) ?>">Edit</a>
      <?php else: ?><span class="kecil">Terkunci</span><?php endif; ?>
      <form class="inline" method="post" onsubmit="return confirm('Hapus pengumuman ini beserta lampiran, bookmark, dan komentarnya?');"><?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= h($r['id_pengumuman']) ?>"><button class="btn bahaya kecil-btn">Hapus</button></form>
    </td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="7">Belum ada pengumuman. Klik &ldquo;Tulis pengumuman&rdquo;.</td></tr><?php endif; ?>
</table></div>
<?php require 'layout_bawah.php'; ?>