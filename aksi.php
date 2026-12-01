<?php
require_once 'fungsi.php';
wajib_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('index.php');
csrf_cek();
$u = pengguna();
$aksi = isset($_POST['aksi']) ? $_POST['aksi'] : '';
$id = isset($_POST['id']) ? $_POST['id'] : '';       // id pengumuman
$kembali = kembali_aman();
$pesan = null;

if ($aksi === 'bookmark_toggle' && punya_peran('consumer')) {
    $ada = satu($conn, "SELECT id_simpan FROM simpan_info WHERE id_consumer = $1 AND id_pengumuman = $2", array($u['id'], $id));
    if ($ada) {
        $pesan = jalankan($conn, "DELETE FROM simpan_info WHERE id_simpan = $1", array($ada['id_simpan']), 'Bookmark dihapus.');
    } else {
        $pesan = jalankan($conn, "INSERT INTO simpan_info (id_simpan, id_consumer, id_pengumuman) VALUES ($1,$2,$3)",
            array(next_id($conn, 'simpan_info', 'id_simpan', 'B'), $u['id'], $id), 'Pengumuman disimpan ke bookmark.');
        if ($pesan[0] === 'ok') pg_query_params($conn, "UPDATE consumer SET tanggal_terakhir_aktif = CURRENT_TIMESTAMP WHERE id_consumer = $1", array($u['id']));
    }

} elseif ($aksi === 'komentar_tambah') {
    $isi = trim(isset($_POST['isi_komentar']) ? $_POST['isi_komentar'] : '');
    $induk = !empty($_POST['induk']) ? $_POST['induk'] : null;
    if ($isi === '') {
        $pesan = array('err', 'Isi komentar tidak boleh kosong.');
    } elseif (!satu($conn, "SELECT 1 AS x FROM pengumuman WHERE id_pengumuman = $1", array($id))) {
        $pesan = array('err', 'Pengumuman tidak ditemukan.');
    } elseif ($induk && !satu($conn, "SELECT 1 AS x FROM komentar WHERE id_komentar = $1 AND id_pengumuman = $2", array($induk, $id))) {
        $pesan = array('err', 'Komentar yang dibalas tidak ditemukan.');
    } else {
        $pesan = jalankan($conn, "INSERT INTO komentar (id_komentar, isi_komentar, id_pengguna, id_pengumuman, id_komentar_induk) VALUES ($1,$2,$3,$4,$5)",
            array(next_id($conn, 'komentar', 'id_komentar', 'C'), $isi, $u['id'], $id, $induk), $induk ? 'Balasan terkirim.' : 'Komentar terkirim.');
    }

} elseif ($aksi === 'komentar_hapus') {
    $c = satu($conn, "SELECT id_pengguna FROM komentar WHERE id_komentar = $1 AND id_pengumuman = $2", array(isset($_POST['id_komentar']) ? $_POST['id_komentar'] : '', $id));
    if (!$c) {
        $pesan = array('err', 'Komentar tidak ditemukan.');
    } elseif ($c['id_pengguna'] === $u['id']) {          // pemilik: hapus komentarnya sendiri
        $pesan = jalankan($conn, "DELETE FROM komentar WHERE id_komentar = $1", array($_POST['id_komentar']), 'Komentar dihapus.');
    } elseif (punya_peran('admin')) {                      // admin: sensor, jejak moderasi tersimpan di id_admin
        $pesan = jalankan($conn, "UPDATE komentar SET isi_komentar = $1, id_admin = $2 WHERE id_komentar = $3",
            array('[Komentar dihapus oleh moderator]', $u['id'], $_POST['id_komentar']), 'Komentar disensor.');
    } else {
        $pesan = array('err', 'Anda hanya dapat menghapus komentar milik sendiri.');
    }
}

if ($pesan) flash($pesan);
redirect($kembali . '#c_' . $id);