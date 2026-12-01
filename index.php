<?php
require_once 'fungsi.php';
require_once 'tampilan.php';
require_once 'ilustrasi.php';
wajib_login();
sync_status($conn);
$u = pengguna();

$q   = trim(isset($_GET['q']) ? $_GET['q'] : '');
$kat = isset($_GET['kat']) ? $_GET['kat'] : '';
$pub = isset($_GET['pub']) ? $_GET['pub'] : '';
$hal = max(1, (int)(isset($_GET['hal']) ? $_GET['hal'] : 1));
$per = 8;

// Tautan yang mempertahankan filter lain
function tautan($ubah) {
    $g = array_merge($_GET, $ubah);
    if (!isset($ubah['hal'])) unset($g['hal']);
    foreach ($g as $k => $v) if ($v === '') unset($g[$k]);
    return 'index.php' . ($g ? '?' . http_build_query($g) : '');
}

$p = array($u['id']);
$w = array("p.status_aktif = 'Aktif'");     // beranda hanya menampilkan yang aktif
if ($q !== '')   { $p[] = '%' . $q . '%'; $w[] = '(p.judul_info ILIKE $' . count($p) . ' OR p.caption_jarkom ILIKE $' . count($p) . ')'; }
if ($kat !== '') { $p[] = $kat; $w[] = 'p.id_kategori = $' . count($p); }
if ($pub !== '') { $p[] = $pub; $w[] = 'p.id_publisher = $' . count($p); }

$rows = ambil($conn, sql_kartu() . ' WHERE ' . implode(' AND ', $w) . ' ORDER BY p.tanggal_posting DESC LIMIT ' . ($per * $hal + 1), $p);
$masih = count($rows) > $per * $hal;
if ($masih) array_pop($rows);
$terakhir = $rows ? $rows[count($rows) - 1]['id_pengumuman'] : '';

// Ringkasan: aktif per kategori dan paling banyak disimpan
$ringkas = ambil($conn, "SELECT k.id_kategori, k.nama_kategori, COUNT(p.id_pengumuman) AS n FROM kategori k
    LEFT JOIN pengumuman p ON p.id_kategori = k.id_kategori AND p.status_aktif = 'Aktif'
    GROUP BY k.id_kategori, k.nama_kategori ORDER BY k.nama_kategori");
$populer = ambil($conn, "SELECT p.id_pengumuman, p.judul_info, COUNT(s.id_simpan) AS n FROM pengumuman p
    JOIN simpan_info s ON s.id_pengumuman = p.id_pengumuman WHERE p.status_aktif = 'Aktif'
    GROUP BY p.id_pengumuman, p.judul_info ORDER BY n DESC, p.judul_info LIMIT 5");
$total_aktif = array_sum(array_column($ringkas, 'n'));
$nama_pub = $pub !== '' ? satu($conn, "SELECT email FROM pengguna WHERE id_pengguna = $1", array($pub)) : null;

$judul = 'Beranda'; $menu_aktif = 'beranda';
require 'layout_atas.php';
?>
<div class="beranda">
  <section>
    <div class="sampul">
      <div class="sampul-teks"><h1>Papan informasi hari ini</h1>
        <p class="kecil"><?= (int)$total_aktif ?> pengumuman aktif dari berbagai kategori.</p></div>
      <div class="sampul-gambar"><?= ilustrasi_mading() ?></div>
    </div>

    <nav class="chips" aria-label="Filter kategori">
      <a class="chip <?= $kat === '' ? 'on' : '' ?>" href="<?= h(tautan(array('kat' => ''))) ?>">Semua</a>
      <?php foreach ($ringkas as $k): ?>
        <a class="chip <?= $kat === $k['id_kategori'] ? 'on' : '' ?>" href="<?= h(tautan(array('kat' => $k['id_kategori']))) ?>"><?= h($k['nama_kategori']) ?> (<?= (int)$k['n'] ?>)</a>
      <?php endforeach; ?>
    </nav>

    <?php if ($q !== '' || $nama_pub): ?>
      <p class="kecil">
        <?= $q !== '' ? 'Hasil untuk &ldquo;' . h($q) . '&rdquo;' : '' ?>
        <?= $nama_pub ? ' &middot; dari ' . h(nama_dari_email($nama_pub['email'])) : '' ?>
        &middot; <a href="index.php">Hapus semua filter</a>
      </p>
    <?php endif; ?>

    <?php if (!$rows): ?>
      <div class="panel"><?= $q !== '' ? 'Informasi tidak ditemukan untuk kata kunci &ldquo;' . h($q) . '&rdquo;.' : 'Belum ada pengumuman aktif yang sesuai.' ?></div>
    <?php else: render_feed($conn, $rows, url_sekarang()); endif; ?>

    <?php if ($masih): ?>
      <p style="text-align:center"><a class="btn sekunder" href="<?= h(tautan(array('hal' => $hal + 1))) ?>#c_<?= h($terakhir) ?>">Muat lebih banyak</a></p>
    <?php endif; ?>
  </section>

  <aside class="panel-kanan">
    <div class="panel"><h3>Ringkasan aktif per kategori</h3>
      <?php foreach ($ringkas as $k): ?><div class="baris"><a href="<?= h(tautan(array('kat' => $k['id_kategori']))) ?>"><?= h($k['nama_kategori']) ?></a><b><?= (int)$k['n'] ?></b></div><?php endforeach; ?>
    </div>
    <div class="panel"><h3>Paling banyak disimpan</h3>
      <?php if (!$populer): ?><p class="kecil">Belum ada bookmark.</p><?php else: ?><ol>
        <?php foreach ($populer as $x): ?><li><a href="index.php?q=<?= urlencode($x['judul_info']) ?>"><?= h($x['judul_info']) ?></a> <span class="kecil">(<?= (int)$x['n'] ?>)</span></li><?php endforeach; ?>
      </ol><?php endif; ?>
    </div>
  </aside>
</div>
<?php require 'layout_bawah.php'; ?>