<?php
require_once 'fungsi.php';
wajib_login();
$u = pengguna();
$id = isset($_GET['id']) ? $_GET['id'] : '';
$edit = ($id !== '');
$lama = null; $pemilik = true;

if ($edit) {
    $lama = satu($conn, "SELECT * FROM pengumuman WHERE id_pengumuman = $1", array($id));
    if (!$lama) { flash(array('err', 'Pengumuman tidak ditemukan.')); redirect('index.php'); }
    $pemilik = ($lama['id_publisher'] === $u['id'] && punya_peran('publisher'));
    if (!$pemilik && !punya_peran('admin')) { flash(array('err', 'Anda tidak berhak mengubah pengumuman ini.')); redirect('index.php'); }
    // Publisher hanya boleh mengubah selama pengumuman masih aktif (Admin selalu boleh)
    if (!punya_peran('admin') && $lama['status_aktif'] !== 'Aktif') { flash(array('err', 'Pengumuman yang sudah kedaluwarsa tidak dapat diubah.')); redirect('pengumuman_saya.php'); }
} else {
    wajib_peran('publisher');
}
$kembali = ($edit && !$pemilik) ? 'moderasi.php' : 'pengumuman_saya.php';

$f = $edit
    ? array('judul_info' => $lama['judul_info'], 'caption_jarkom' => $lama['caption_jarkom'], 'narahubung' => $lama['narahubung'],
            'id_kategori' => $lama['id_kategori'], 'tanggal_kedaluwarsa' => date('Y-m-d\TH:i', strtotime($lama['tanggal_kedaluwarsa'])))
    : array('judul_info' => '', 'caption_jarkom' => '', 'narahubung' => '', 'id_kategori' => '', 'tanggal_kedaluwarsa' => date('Y-m-d\TH:i', strtotime('+7 days')));
$lampiran = $edit ? ambil($conn, "SELECT * FROM lampiran WHERE id_pengumuman = $1 ORDER BY no_lampiran", array($id)) : array();
$kategori = ambil($conn, "SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori");
$errors = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    foreach ($f as $k => $_) $f[$k] = trim(isset($_POST[$k]) ? $_POST[$k] : '');
    $label = array('judul_info' => 'Judul', 'caption_jarkom' => 'Caption', 'narahubung' => 'Narahubung', 'id_kategori' => 'Kategori', 'tanggal_kedaluwarsa' => 'Tanggal kedaluwarsa');
    foreach ($label as $k => $l) if ($f[$k] === '') $errors[] = "$l wajib diisi.";
    if (mb_strlen($f['judul_info']) > 150) $errors[] = 'Judul maksimal 150 karakter.';
    if (mb_strlen($f['narahubung']) > 100) $errors[] = 'Narahubung maksimal 100 karakter.';
    if ($f['tanggal_kedaluwarsa'] !== '') {
        $batas = $edit ? strtotime($lama['tanggal_posting']) : time();
        if (strtotime($f['tanggal_kedaluwarsa']) < $batas) $errors[] = 'Tanggal kedaluwarsa tidak boleh sebelum ' . ($edit ? 'tanggal posting.' : 'waktu sekarang.');
    }

    // Validasi berkas: jenis dan ukuran dibatasi
    $baru = array();
    $peta = array('jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'pdf' => 'application/pdf');
    if (isset($_FILES['berkas'])) {
        $n = count($_FILES['berkas']['name']);
        for ($i = 0; $i < $n; $i++) {
            if ($_FILES['berkas']['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
            $nama = $_FILES['berkas']['name'][$i];
            if ($_FILES['berkas']['error'][$i] !== UPLOAD_ERR_OK) { $errors[] = "Berkas $nama gagal diunggah."; continue; }
            if ($_FILES['berkas']['size'][$i] > 2 * 1024 * 1024) { $errors[] = "Berkas $nama melebihi 2 MB."; continue; }
            $ext = strtolower(pathinfo($nama, PATHINFO_EXTENSION));
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES['berkas']['tmp_name'][$i]);
            if (!isset($peta[$ext]) || $peta[$ext] !== $mime) { $errors[] = "Berkas $nama harus berupa JPG, JPEG, PNG, atau PDF yang valid."; continue; }
            $baru[] = array('tmp' => $_FILES['berkas']['tmp_name'][$i], 'ext' => $ext);
        }
    }
    $hapus = isset($_POST['hapus_lampiran']) ? array_map('intval', $_POST['hapus_lampiran']) : array();
    if (count($lampiran) - count($hapus) + count($baru) > 5) $errors[] = 'Maksimal 5 lampiran per pengumuman.';

    if (!$errors) {
        pg_query($conn, 'BEGIN');
        $r = array('ok', '');
        if ($edit) {
            $idp = $id;
            $adm = (!$pemilik && punya_peran('admin')) ? $u['id'] : null;   // jejak moderasi jika Admin yang mengubah
            $r = jalankan($conn, "UPDATE pengumuman SET judul_info = $1, caption_jarkom = $2, narahubung = $3, tanggal_kedaluwarsa = $4,
                id_kategori = $5, id_admin = COALESCE($6, id_admin),
                status_aktif = CASE WHEN $4::timestamp <= CURRENT_TIMESTAMP THEN 'Kedaluwarsa' ELSE status_aktif END
                WHERE id_pengumuman = $7",
                array($f['judul_info'], $f['caption_jarkom'], $f['narahubung'], $f['tanggal_kedaluwarsa'], $f['id_kategori'], $adm, $idp), '');
        } else {
            $idp = next_id($conn, 'pengumuman', 'id_pengumuman', 'P');
            $r = jalankan($conn, "INSERT INTO pengumuman (id_pengumuman, judul_info, caption_jarkom, narahubung, tanggal_kedaluwarsa, status_aktif, id_publisher, id_kategori)
                VALUES ($1,$2,$3,$4,$5,'Aktif',$6,$7)",
                array($idp, $f['judul_info'], $f['caption_jarkom'], $f['narahubung'], $f['tanggal_kedaluwarsa'], $u['id'], $f['id_kategori']), '');
            if ($r[0] === 'ok') $r = jalankan($conn, "UPDATE publisher SET total_pengumuman = total_pengumuman + 1 WHERE id_publisher = $1", array($u['id']), '');
        }
        // Hapus lampiran terpilih
        $hapus_path = array();
        if ($r[0] === 'ok') foreach ($hapus as $no) {
            $row = satu($conn, "SELECT path_file FROM lampiran WHERE id_pengumuman = $1 AND no_lampiran = $2", array($idp, $no));
            if (!$row) continue;
            $x = jalankan($conn, "DELETE FROM lampiran WHERE id_pengumuman = $1 AND no_lampiran = $2", array($idp, $no), '');
            if ($x[0] === 'err') { $r = $x; break; }
            $hapus_path[] = $row['path_file'];
        }
        // Simpan lampiran baru
        $dipindah = array();
        if ($r[0] === 'ok') foreach ($baru as $b) {
            $no = satu($conn, "SELECT COALESCE(MAX(no_lampiran),0)+1 AS n FROM lampiran WHERE id_pengumuman = $1", array($idp));
            $no = (int)$no['n'];
            if (!is_dir('uploads')) mkdir('uploads', 0755, true);
            $path = 'uploads/' . $idp . '_' . $no . '_' . bin2hex(random_bytes(4)) . '.' . $b['ext'];
            if (!move_uploaded_file($b['tmp'], $path)) { $r = array('err', 'Gagal menyimpan berkas ke folder uploads.'); break; }
            $dipindah[] = $path;
            $x = jalankan($conn, "INSERT INTO lampiran (id_pengumuman, no_lampiran, tipe_file, path_file) VALUES ($1,$2,$3,$4)", array($idp, $no, $b['ext'], $path), '');
            if ($x[0] === 'err') { $r = $x; break; }
        }
        if ($r[0] === 'ok') {
            pg_query($conn, 'COMMIT');
            foreach ($hapus_path as $pth) hapus_berkas($pth);
            flash(array('ok', $edit ? 'Pengumuman berhasil diperbarui.' : 'Pengumuman berhasil dipublikasikan.'));
            redirect($kembali);
        }
        pg_query($conn, 'ROLLBACK');
        foreach ($dipindah as $pth) hapus_berkas($pth);
        $errors[] = $r[1];
    }
}

$judul = $edit ? 'Edit Pengumuman' : 'Tulis Pengumuman'; $menu_aktif = $edit && !$pemilik ? 'moderasi' : 'saya';
require 'layout_atas.php';
?>
<h1><?= h($judul) ?></h1>
<?php if ($errors): ?><div class="err-list" role="alert"><?php foreach ($errors as $e) echo '<div>' . h($e) . '</div>'; ?></div><?php endif; ?>
<form class="form-kartu" method="post" enctype="multipart/form-data"><?= csrf_field() ?>
  <label for="judul_info">Judul</label><input id="judul_info" type="text" name="judul_info" maxlength="150" value="<?= h($f['judul_info']) ?>" required>
  <label for="caption">Caption / isi pengumuman</label><textarea id="caption" name="caption_jarkom" required><?= h($f['caption_jarkom']) ?></textarea>
  <div class="dua">
    <div><label for="nh">Narahubung</label><input id="nh" type="text" name="narahubung" maxlength="100" value="<?= h($f['narahubung']) ?>" placeholder="Nama dan nomor WhatsApp" required></div>
    <div><label for="kd">Berlaku sampai</label><input id="kd" type="datetime-local" name="tanggal_kedaluwarsa" value="<?= h($f['tanggal_kedaluwarsa']) ?>" required></div>
    <div><label for="kat">Kategori</label><select id="kat" name="id_kategori" required><option value="">Pilih kategori</option><?= opsi($kategori, 'id_kategori', 'nama_kategori', $f['id_kategori']) ?></select></div>
  </div>

  <?php if ($lampiran): ?>
    <label>Lampiran saat ini (centang untuk menghapus)</label>
    <div class="galeri">
      <?php foreach ($lampiran as $l): ?>
      <figure>
        <?php if (in_array($l['tipe_file'], array('jpg', 'jpeg', 'png'))): ?><img src="<?= h($l['path_file']) ?>" alt="Lampiran <?= h($l['no_lampiran']) ?>" onerror="this.style.display='none'">
        <?php else: ?><a class="berkas" href="<?= h($l['path_file']) ?>" target="_blank" rel="noopener">PDF <?= h($l['no_lampiran']) ?></a><?php endif; ?>
        <label class="cek"><input type="checkbox" name="hapus_lampiran[]" value="<?= (int)$l['no_lampiran'] ?>"> Hapus</label>
      </figure>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
  <label for="berkas">Tambah lampiran (JPG, JPEG, PNG, PDF; maks. 2 MB per berkas, 5 berkas)</label>
  <input id="berkas" type="file" name="berkas[]" multiple accept=".jpg,.jpeg,.png,.pdf">
  <p><button class="btn">Simpan pengumuman</button> <a class="btn sekunder" href="<?= h($kembali) ?>">Batal</a></p>
</form>
<?php require 'layout_bawah.php'; ?>