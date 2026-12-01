<?php
require_once 'fungsi.php';
require_once 'tampilan.php';
wajib_peran('consumer');
sync_status($conn);
$u = pengguna();
// Hanya bookmark milik pengguna yang sedang login
$rows = ambil($conn, sql_kartu() . " JOIN simpan_info sb ON sb.id_pengumuman = p.id_pengumuman AND sb.id_consumer = $1 ORDER BY sb.tanggal_simpan DESC", array($u['id']));
$judul = 'Bookmark'; $menu_aktif = 'bookmark';
require 'layout_atas.php';
?>
<h1>Bookmark saya</h1>
<p class="kecil">Hanya Anda yang dapat melihat daftar ini.</p>
<?php if (!$rows): ?><div class="panel">Belum ada pengumuman yang disimpan. Tekan Simpan pada pengumuman di Beranda.</div>
<?php else: render_feed($conn, $rows, url_sekarang()); endif; ?>
<?php require 'layout_bawah.php'; ?>