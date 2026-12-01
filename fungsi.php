<?php
require_once 'db.php';

// Login cukup sekali: cookie sesi bertahan 30 hari
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.gc_maxlifetime', 2592000);
    session_set_cookie_params(array('lifetime' => 2592000, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax'));
    session_start();
}

/* ---------- Umum ---------- */
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function redirect($url) { header("Location: $url"); exit; }
function tgl($ts) { return $ts ? date('d M Y, H:i', strtotime($ts)) : '-'; }
function nama_dari_email($e) { $n = strstr($e, '@', true); return ucfirst($n !== false ? $n : $e); }

function ambil($conn, $sql, $p = array()) {
    $r = pg_query_params($conn, $sql, $p);
    return $r ? (pg_fetch_all($r) ?: array()) : array();
}
function satu($conn, $sql, $p = array()) { $r = ambil($conn, $sql, $p); return $r ? $r[0] : null; }

// Jalankan INSERT/UPDATE/DELETE. Hasil: array('ok'|'err', teks)
function jalankan($conn, $sql, $p, $sukses) {
    $r = @pg_query_params($conn, $sql, $p);
    if ($r) return array('ok', $sukses);
    $e = pg_last_error($conn);
    if (strpos($e, 'duplicate key') !== false) $e = 'Data sudah ada (duplikat).';
    elseif (strpos($e, 'foreign key') !== false) $e = 'Data masih terhubung dengan data lain atau tidak valid.';
    return array('err', 'Gagal: ' . $e);
}

// ID berformat huruf + 3 digit: U001, P001, K001, B001, C001
function next_id($conn, $tabel, $kolom, $prefix) {
    $n = strlen($prefix) + 1;
    $r = satu($conn, "SELECT COALESCE(MAX(CAST(SUBSTRING($kolom FROM $n) AS INT)),0)+1 AS n FROM $tabel WHERE $kolom LIKE $1", array($prefix . '%'));
    return $prefix . str_pad($r['n'], 3, '0', STR_PAD_LEFT);
}

// Pengumuman yang lewat tanggal otomatis menjadi Kedaluwarsa
function sync_status($conn) {
    pg_query($conn, "UPDATE pengumuman SET status_aktif='Kedaluwarsa' WHERE status_aktif='Aktif' AND tanggal_kedaluwarsa < CURRENT_TIMESTAMP");
}

function opsi($rows, $v, $l, $dipilih = '') {
    $o = '';
    foreach ($rows as $r) {
        $s = ((string)$r[$v] === (string)$dipilih) ? ' selected' : '';
        $o .= "<option value='" . h($r[$v]) . "'$s>" . h($r[$l]) . "</option>";
    }
    return $o;
}

function flash($pesan = null) {
    if ($pesan !== null) { $_SESSION['flash'] = $pesan; return null; }
    $f = isset($_SESSION['flash']) ? $_SESSION['flash'] : null;
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- Keamanan formulir ---------- */
function csrf_field() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return "<input type='hidden' name='csrf' value='" . $_SESSION['csrf'] . "'>";
}
function csrf_cek() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' &&
        (!isset($_POST['csrf']) || !hash_equals(isset($_SESSION['csrf']) ? $_SESSION['csrf'] : '', $_POST['csrf']))) {
        die('Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}
function url_sekarang() {
    $q = isset($_SERVER['QUERY_STRING']) ? $_SERVER['QUERY_STRING'] : '';
    return basename(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)) . ($q !== '' ? '?' . $q : '');
}
function kembali_aman($default = 'index.php') {
    $k = isset($_POST['kembali']) ? $_POST['kembali'] : '';
    return preg_match('/^[A-Za-z_]+\.php(\?[A-Za-z0-9_=&%.\-+\[\]]*)?$/', $k) ? $k : $default;
}

/* ---------- Autentikasi dan peran ---------- */
function cek_sandi($simpan, $pw) {
    if (password_verify($pw, $simpan)) return true;
    // akun dummy lama masih berupa teks biasa
    return strpos($simpan, '$2y$') !== 0 && hash_equals((string)$simpan, (string)$pw);
}
function muat_peran($conn, $id) {
    $peran = array();
    foreach (array('publisher' => 'id_publisher', 'consumer' => 'id_consumer', 'admin' => 'id_admin') as $t => $k)
        if (satu($conn, "SELECT 1 AS x FROM $t WHERE $k = $1", array($id))) $peran[] = $t;
    return $peran;
}
function masuk($conn, $u) {
    session_regenerate_id(true);
    $_SESSION['user'] = array('id' => $u['id_pengguna'], 'email' => $u['email'], 'peran' => muat_peran($conn, $u['id_pengguna']), 'tingkat' => null);
}
function pengguna() { return isset($_SESSION['user']) ? $_SESSION['user'] : null; }
function wajib_login() {
    global $conn;
    if (empty($_SESSION['user'])) redirect('login.php');
    $id = $_SESSION['user']['id'];
    $u = satu($conn, "SELECT email FROM pengguna WHERE id_pengguna = $1", array($id));
    if (!$u) { $_SESSION = array(); redirect('login.php'); }
    $a = satu($conn, "SELECT tingkat_akses FROM admin WHERE id_admin = $1", array($id));
    $_SESSION['user'] = array('id' => $id, 'email' => $u['email'], 'peran' => muat_peran($conn, $id), 'tingkat' => $a ? $a['tingkat_akses'] : null);
}
function punya_peran($p) { $u = pengguna(); return $u && in_array($p, $u['peran']); }
function super_admin() { $u = pengguna(); return $u && $u['tingkat'] === 'Super Admin'; }
function wajib_peran($p) {
    wajib_login();
    if (!punya_peran($p)) { flash(array('err', 'Anda tidak memiliki akses ke halaman tersebut.')); redirect('index.php'); }
}

/* ---------- Pengumuman ---------- */
function hapus_berkas($path) {
    if (strpos($path, 'uploads/') === 0 && strpos($path, '..') === false && is_file($path)) @unlink($path);
}
// Hapus pengumuman (lampiran, bookmark, komentar ikut terhapus lewat CASCADE) dan kurangi total Publisher
function hapus_pengumuman($conn, $id) {
    $row = satu($conn, "SELECT id_publisher FROM pengumuman WHERE id_pengumuman = $1", array($id));
    if (!$row) return array('err', 'Pengumuman tidak ditemukan.');
    $files = ambil($conn, "SELECT path_file FROM lampiran WHERE id_pengumuman = $1", array($id));
    pg_query($conn, 'BEGIN');
    $r = jalankan($conn, "DELETE FROM pengumuman WHERE id_pengumuman = $1", array($id), 'Pengumuman berhasil dihapus.');
    if ($r[0] === 'ok')
        $r = jalankan($conn, "UPDATE publisher SET total_pengumuman = GREATEST(total_pengumuman - 1, 0) WHERE id_publisher = $1", array($row['id_publisher']), 'Pengumuman berhasil dihapus.');
    pg_query($conn, $r[0] === 'ok' ? 'COMMIT' : 'ROLLBACK');
    if ($r[0] === 'ok') foreach ($files as $f) hapus_berkas($f['path_file']);
    return $r;
}