<?php
// Dipakai oleh index.php dan bookmark.php
const TEKS_SENSOR = '[Komentar dihapus oleh moderator]';

// Parameter $1 = id pengguna yang sedang login
function sql_kartu() {
    return "SELECT p.id_pengumuman, p.judul_info, p.caption_jarkom, p.narahubung, p.tanggal_posting, p.tanggal_kedaluwarsa,
        p.status_aktif, p.id_publisher, p.id_kategori, k.nama_kategori, u.email AS publisher, pb.status_verifikasi,
        (SELECT COUNT(*) FROM simpan_info s WHERE s.id_pengumuman = p.id_pengumuman) AS n_simpan,
        (SELECT COUNT(*) FROM komentar c WHERE c.id_pengumuman = p.id_pengumuman) AS n_komentar,
        EXISTS (SELECT 1 FROM simpan_info s2 WHERE s2.id_pengumuman = p.id_pengumuman AND s2.id_consumer = $1) AS saya_simpan
        FROM pengumuman p
        JOIN kategori k ON k.id_kategori = p.id_kategori
        JOIN publisher pb ON pb.id_publisher = p.id_publisher
        JOIN pengguna u ON u.id_pengguna = p.id_publisher ";
}

function tampil_komentar($anak, $induk, $idp, $kembali, $level) {
    if (empty($anak[$induk])) return;
    $me = pengguna();
    $admin = punya_peran('admin');
    foreach ($anak[$induk] as $c) {
        $milik = ($c['id_pengguna'] === $me['id']);
        $disensor = ($c['isi_komentar'] === TEKS_SENSOR);
        ?>
<div class="komen-item" style="margin-left:<?= min($level, 3) * 16 ?>px">
  <b><?= h(nama_dari_email($c['email'])) ?></b>
  <div class="<?= $disensor ? 'sensor' : '' ?>"><?= nl2br(h($c['isi_komentar'])) ?></div>
  <div class="komen-aksi">
    <?php if (!$disensor): ?>
    <details class="balas"><summary>Balas</summary>
      <form method="post" action="aksi.php" class="baris-form"><?= csrf_field() ?>
        <input type="hidden" name="aksi" value="komentar_tambah"><input type="hidden" name="id" value="<?= h($idp) ?>">
        <input type="hidden" name="induk" value="<?= h($c['id_komentar']) ?>"><input type="hidden" name="kembali" value="<?= h($kembali) ?>">
        <input type="text" name="isi_komentar" placeholder="Tulis balasan..." required>
        <button class="btn kecil-btn">Kirim</button>
      </form>
    </details>
    <?php endif; ?>
    <?php if ($milik || ($admin && !$disensor)): ?>
    <form method="post" action="aksi.php" class="inline" onsubmit="return confirm('Yakin? Balasan pada komentar ini ikut terpengaruh.');"><?= csrf_field() ?>
      <input type="hidden" name="aksi" value="komentar_hapus"><input type="hidden" name="id" value="<?= h($idp) ?>">
      <input type="hidden" name="id_komentar" value="<?= h($c['id_komentar']) ?>"><input type="hidden" name="kembali" value="<?= h($kembali) ?>">
      <button class="tautan-btn"><?= $milik ? 'Hapus' : 'Sensor' ?></button>
    </form>
    <?php endif; ?>
  </div>
</div>
        <?php
        tampil_komentar($anak, $c['id_komentar'], $idp, $kembali, $level + 1);
    }
}

function render_feed($conn, $rows, $kembali) {
    if (!$rows) return;
    $ids = array();
    foreach ($rows as $r) $ids[] = '"' . $r['id_pengumuman'] . '"';
    $arr = '{' . implode(',', $ids) . '}';

    $lamp = array();
    foreach (ambil($conn, "SELECT * FROM lampiran WHERE id_pengumuman = ANY($1::varchar[]) ORDER BY no_lampiran", array($arr)) as $l)
        $lamp[$l['id_pengumuman']][] = $l;
    $kom = array();
    foreach (ambil($conn, "SELECT c.*, u.email FROM komentar c JOIN pengguna u ON u.id_pengguna = c.id_pengguna
                           WHERE c.id_pengumuman = ANY($1::varchar[]) ORDER BY c.id_komentar", array($arr)) as $c)
        $kom[$c['id_pengumuman']][] = $c;
    $konsumen = punya_peran('consumer');

    foreach ($rows as $r) {
        $id = $r['id_pengumuman'];
        $simpan = ($r['saya_simpan'] === 't');
        $anak = array();
        if (isset($kom[$id])) foreach ($kom[$id] as $c) $anak[$c['id_komentar_induk'] ? $c['id_komentar_induk'] : ''][] = $c;
        ?>
<article class="kartu" id="c_<?= h($id) ?>">
  <span class="pin"></span>
  <header class="kartu-atas">
    <a class="penulis" href="index.php?pub=<?= urlencode($r['id_publisher']) ?>"><?= h(nama_dari_email($r['publisher'])) ?></a>
    <?php if ($r['status_verifikasi'] === 'Terverifikasi'): ?><span class="centang" title="Publisher terverifikasi">&#10003;</span><?php endif; ?>
    <span class="kecil"><?= tgl($r['tanggal_posting']) ?></span>
    <a class="tag" href="index.php?kat=<?= urlencode($r['id_kategori']) ?>"><?= h($r['nama_kategori']) ?></a>
  </header>
  <h2 class="judul"><?= h($r['judul_info']) ?></h2>
  <?php if ($r['status_aktif'] !== 'Aktif'): ?><span class="lencana mati">Kedaluwarsa</span><?php endif; ?>
  <p class="caption"><?= nl2br(h($r['caption_jarkom'])) ?></p>
  <?php if (isset($lamp[$id])): ?>
  <div class="lamp">
    <?php foreach ($lamp[$id] as $l): if (in_array($l['tipe_file'], array('jpg', 'jpeg', 'png'))): ?>
      <img src="<?= h($l['path_file']) ?>" alt="Lampiran <?= h($l['no_lampiran']) ?>: <?= h($r['judul_info']) ?>" loading="lazy" onerror="this.style.display='none'">
    <?php else: ?>
      <a class="berkas" href="<?= h($l['path_file']) ?>" target="_blank" rel="noopener">Lampiran <?= h($l['no_lampiran']) ?> (<?= h(strtoupper($l['tipe_file'])) ?>)</a>
    <?php endif; endforeach; ?>
  </div>
  <?php endif; ?>
  <p class="kecil">Narahubung: <b><?= h($r['narahubung']) ?></b> &middot; Berlaku sampai <?= tgl($r['tanggal_kedaluwarsa']) ?></p>
  <footer class="aksi">
    <?php if ($konsumen): ?>
    <form method="post" action="aksi.php"><?= csrf_field() ?>
      <input type="hidden" name="aksi" value="bookmark_toggle"><input type="hidden" name="id" value="<?= h($id) ?>"><input type="hidden" name="kembali" value="<?= h($kembali) ?>">
      <button class="chip-aksi<?= $simpan ? ' on' : '' ?>" aria-pressed="<?= $simpan ? 'true' : 'false' ?>"><?= $simpan ? 'Tersimpan' : 'Simpan' ?> &middot; <?= (int)$r['n_simpan'] ?></button>
    </form>
    <?php else: ?><span class="kecil"><?= (int)$r['n_simpan'] ?> disimpan</span><?php endif; ?>
    <span class="kecil"><?= (int)$r['n_komentar'] ?> komentar</span>
  </footer>
  <details class="komen">
    <summary>Lihat atau tulis komentar</summary>
    <?php tampil_komentar($anak, '', $id, $kembali, 0); ?>
    <form method="post" action="aksi.php" class="baris-form"><?= csrf_field() ?>
      <input type="hidden" name="aksi" value="komentar_tambah"><input type="hidden" name="id" value="<?= h($id) ?>"><input type="hidden" name="kembali" value="<?= h($kembali) ?>">
      <input type="text" name="isi_komentar" placeholder="Tulis komentar..." required>
      <button class="btn kecil-btn">Kirim</button>
    </form>
  </details>
</article>
        <?php
    }
}