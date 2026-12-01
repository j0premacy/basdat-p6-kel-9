<?php
require_once 'fungsi.php';
wajib_peran('admin');
$u = pengguna();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $aksi = isset($_POST['aksi']) ? $_POST['aksi'] : ''; $id = isset($_POST['id']) ? $_POST['id'] : '';
    if ($aksi === 'turunkan') {
        $pesan = jalankan($conn, "UPDATE pengumuman SET status_aktif = 'Kedaluwarsa', id_admin = $1 WHERE id_pengumuman = $2", array($u['id'], $id), 'Pengumuman diturunkan dari beranda.');
    } elseif ($aksi === 'aktifkan') {
        $r = pg_query_params($conn, "UPDATE pengumuman SET status_aktif = 'Aktif', id_admin = $1 WHERE id_pengumuman = $2 AND tanggal_kedaluwarsa > CURRENT_TIMESTAMP", array($u['id'], $id));
        $pesan = ($r && pg_affected_rows($r) > 0) ? array('ok', 'Pengumuman diaktifkan kembali.') : array('err', 'Tanggal kedaluwarsa sudah lewat. Edit tanggalnya terlebih dahulu.');
    } elseif ($aksi === 'hapus') {
        $pesan = hapus_pengumuman($conn, $id);
    } else $pesan = null;
    if ($pesan) flash($pesan);
    redirect('moderasi.php');
}
sync_status($conn);
$q = trim(isset($_GET['q']) ? $_GET['q'] : ''); $st = isset($_GET['status']) ? $_GET['status'] : '';
$p = array(); $w = array();
if ($q !== '')  { $p[] = '%' . $q . '%'; $w[] = '(p.judul_info ILIKE $' . count($p) . ' OR p.caption_jarkom ILIKE $' . count($p) . ')'; }
if ($st !== '') { $p[] = $st; $w[] = 'p.status_aktif = $' . count($p); }
$rows = ambil($conn, "SELECT p.id_pengumuman, p.judul_info, p.status_aktif, p.tanggal_kedaluwarsa, k.nama_kategori, pu.email AS publisher, ad.email AS moderator
    FROM pengumuman p JOIN kategori k ON k.id_kategori = p.id_kategori JOIN pengguna pu ON pu.id_pengguna = p.id_publisher
    LEFT JOIN pengguna ad ON ad.id_pengguna = p.id_admin" . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . " ORDER BY p.tanggal_posting DESC", $p);
$kom = ambil($conn, "SELECT c.id_komentar, c.id_pengumuman, c.isi_komentar, uu.email AS penulis, p.judul_info, ad.email AS moderator
    FROM komentar c JOIN pengguna uu ON uu.id_pengguna = c.id_pengguna JOIN pengumuman p ON p.id_pengumuman = c.id_pengumuman
    LEFT JOIN pengguna ad ON ad.id_pengguna = c.id_admin ORDER BY c.id_komentar DESC LIMIT 20");
$judul = 'Moderasi'; $menu_aktif = 'moderasi';
require 'layout_atas.php';
?>
<h1>Moderasi pengumuman</h1>
<form class="cari" style="max-width:none;margin:0 0 12px" method="get">
  <input type="search" name="q" value="<?= h($q) ?>" placeholder="Cari pengumuman">
  <select name="status" aria-label="Status"><option value="">Semua status</option><option <?= $st === 'Aktif' ? 'selected' : '' ?>>Aktif</option><option <?= $st === 'Kedaluwarsa' ? 'selected' : '' ?>>Kedaluwarsa</option></select>
  <button class="btn">Terapkan</button>
</form>
<div class="gulir"><table class="tabel">
  <tr><th>ID</th><th>Pengumuman</th><th>Publisher</th><th>Berlaku sampai</th><th>Status</th><th>Moderator</th><th>Aksi</th></tr>
  <?php foreach ($rows as $r): $aktif = ($r['status_aktif'] === 'Aktif'); ?><tr>
    <td><?= h($r['id_pengumuman']) ?></td>
    <td><?= h($r['judul_info']) ?><br><span class="tag"><?= h($r['nama_kategori']) ?></span></td>
    <td><?= h($r['publisher']) ?></td><td><?= tgl($r['tanggal_kedaluwarsa']) ?></td>
    <td><span class="lencana <?= $aktif ? 'aktif' : 'mati' ?>"><?= h($r['status_aktif']) ?></span></td>
    <td><?= $r['moderator'] ? h($r['moderator']) : '-' ?></td>
    <td>
      <a class="btn sekunder kecil-btn" href="pengumuman_form.php?id=<?= urlencode($r['id_pengumuman']) ?>">Edit</a>
      <form class="inline" method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= h($r['id_pengumuman']) ?>">
        <button class="btn sekunder kecil-btn" name="aksi" value="<?= $aktif ? 'turunkan' : 'aktifkan' ?>"><?= $aktif ? 'Turunkan' : 'Aktifkan' ?></button>
        <button class="btn bahaya kecil-btn" name="aksi" value="hapus" onclick="return confirm('Hapus permanen? Jejak moderasinya ikut hilang.');">Hapus</button></form>
    </td></tr><?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="7">Tidak ada data.</td></tr><?php endif; ?>
</table></div>

<h2>Komentar terbaru</h2>
<div class="gulir"><table class="tabel">
  <tr><th>ID</th><th>Penulis</th><th>Komentar</th><th>Pada pengumuman</th><th>Moderator</th><th>Aksi</th></tr>
  <?php foreach ($kom as $c): $sensor = ($c['isi_komentar'] === '[Komentar dihapus oleh moderator]'); ?><tr>
    <td><?= h($c['id_komentar']) ?></td><td><?= h($c['penulis']) ?></td>
    <td class="<?= $sensor ? 'sensor' : '' ?>"><?= h(mb_strimwidth($c['isi_komentar'], 0, 80, '...')) ?></td>
    <td><?= h($c['judul_info']) ?></td><td><?= $c['moderator'] ? h($c['moderator']) : '-' ?></td>
    <td><?php if (!$sensor): ?>
      <form class="inline" method="post" action="aksi.php" onsubmit="return confirm('Sensor komentar ini?');"><?= csrf_field() ?>
        <input type="hidden" name="aksi" value="komentar_hapus"><input type="hidden" name="id" value="<?= h($c['id_pengumuman']) ?>">
        <input type="hidden" name="id_komentar" value="<?= h($c['id_komentar']) ?>"><input type="hidden" name="kembali" value="moderasi.php">
        <button class="btn bahaya kecil-btn">Sensor</button></form><?php endif; ?></td></tr><?php endforeach; ?>
</table></div>
<?php require 'layout_bawah.php'; ?>