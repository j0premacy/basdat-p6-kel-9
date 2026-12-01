<?php
require_once 'fungsi.php';
wajib_peran('admin');
sync_status($conn);
$per_kat = ambil($conn, "SELECT k.nama_kategori, COUNT(p.id_pengumuman) AS n FROM kategori k
    LEFT JOIN pengumuman p ON p.id_kategori = k.id_kategori AND p.status_aktif = 'Aktif'
    GROUP BY k.id_kategori, k.nama_kategori ORDER BY n DESC, k.nama_kategori");
$populer = ambil($conn, "SELECT p.id_pengumuman, p.judul_info, p.status_aktif, COUNT(s.id_simpan) AS n FROM pengumuman p
    LEFT JOIN simpan_info s ON s.id_pengumuman = p.id_pengumuman
    GROUP BY p.id_pengumuman, p.judul_info, p.status_aktif ORDER BY n DESC, p.judul_info LIMIT 10");
$per_pub = ambil($conn, "SELECT u.email, pb.status_verifikasi, pb.total_pengumuman AS tercatat, COUNT(p.id_pengumuman) AS aktual,
    COUNT(p.id_pengumuman) FILTER (WHERE p.status_aktif = 'Aktif') AS aktif, MAX(p.tanggal_posting) AS terakhir
    FROM publisher pb JOIN pengguna u ON u.id_pengguna = pb.id_publisher LEFT JOIN pengumuman p ON p.id_publisher = pb.id_publisher
    GROUP BY u.email, pb.status_verifikasi, pb.total_pengumuman ORDER BY aktual DESC, u.email");
$unggahan = ambil($conn, "SELECT p.id_pengumuman, p.judul_info, p.tanggal_posting, u.email FROM pengumuman p
    JOIN pengguna u ON u.id_pengguna = p.id_publisher ORDER BY p.tanggal_posting DESC LIMIT 15");
$moderasi = ambil($conn, "SELECT 'Pengumuman' AS jenis, p.id_pengumuman AS id, p.judul_info AS isi, p.status_aktif AS hasil, a.email AS oleh
    FROM pengumuman p JOIN pengguna a ON a.id_pengguna = p.id_admin
    UNION ALL
    SELECT 'Komentar', c.id_komentar, c.isi_komentar, CASE WHEN c.isi_komentar = $1 THEN 'Disensor' ELSE 'Ditinjau' END, a.email
    FROM komentar c JOIN pengguna a ON a.id_pengguna = c.id_admin ORDER BY 1, 2", array('[Komentar dihapus oleh moderator]'));
$judul = 'Laporan'; $menu_aktif = 'laporan';
require 'layout_atas.php';
?>
<h1>Laporan</h1>

<h2>1. Pengumuman aktif per kategori</h2>
<div class="gulir"><table class="tabel"><tr><th>Kategori</th><th>Jumlah aktif</th></tr>
<?php foreach ($per_kat as $r): ?><tr><td><?= h($r['nama_kategori']) ?></td><td><?= (int)$r['n'] ?></td></tr><?php endforeach; ?></table></div>

<h2>2. Pengumuman paling banyak disimpan</h2>
<div class="gulir"><table class="tabel"><tr><th>ID</th><th>Judul</th><th>Status</th><th>Disimpan</th></tr>
<?php foreach ($populer as $r): ?><tr><td><?= h($r['id_pengumuman']) ?></td><td><?= h($r['judul_info']) ?></td><td><?= h($r['status_aktif']) ?></td><td><?= (int)$r['n'] ?></td></tr><?php endforeach; ?></table></div>

<h2>3. Riwayat unggahan per Publisher</h2>
<div class="gulir"><table class="tabel"><tr><th>Publisher</th><th>Verifikasi</th><th>Total tercatat</th><th>Total aktual</th><th>Aktif</th><th>Unggahan terakhir</th></tr>
<?php foreach ($per_pub as $r): ?><tr><td><?= h($r['email']) ?></td><td><?= h($r['status_verifikasi']) ?></td><td><?= (int)$r['tercatat'] ?></td><td><?= (int)$r['aktual'] ?></td><td><?= (int)$r['aktif'] ?></td><td><?= tgl($r['terakhir']) ?></td></tr><?php endforeach; ?></table></div>
<h3>15 unggahan terbaru</h3>
<div class="gulir"><table class="tabel"><tr><th>Waktu</th><th>Publisher</th><th>Judul</th></tr>
<?php foreach ($unggahan as $r): ?><tr><td><?= tgl($r['tanggal_posting']) ?></td><td><?= h($r['email']) ?></td><td><?= h($r['judul_info']) ?></td></tr><?php endforeach; ?></table></div>

<h2>4. Riwayat tindakan moderasi Admin</h2>
<div class="gulir"><table class="tabel"><tr><th>Jenis</th><th>ID</th><th>Isi</th><th>Hasil</th><th>Oleh</th></tr>
<?php foreach ($moderasi as $r): ?><tr><td><?= h($r['jenis']) ?></td><td><?= h($r['id']) ?></td><td><?= h(mb_strimwidth($r['isi'], 0, 70, '...')) ?></td><td><?= h($r['hasil']) ?></td><td><?= h($r['oleh']) ?></td></tr><?php endforeach; ?>
<?php if (!$moderasi): ?><tr><td colspan="5">Belum ada tindakan moderasi.</td></tr><?php endif; ?></table></div>
<?php require 'layout_bawah.php'; ?>