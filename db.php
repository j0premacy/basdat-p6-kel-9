<?php
// Nilai bawaan (aman diunggah ke GitHub)
$host = 'localhost'; $port = '5432'; $dbname = 'mading_ipb';
$user = 'postgres';  $password = 'ISI_DI_db_lokal.php'; $sslmode = 'prefer';

// Pengaturan lokal yang tidak ikut GitHub (menimpa nilai di atas)
if (file_exists(__DIR__ . '/db_lokal.php')) { require __DIR__ . '/db_lokal.php'; }

// Variabel environment (untuk hosting) menimpa semuanya
$host     = getenv('DB_HOST')    ?: $host;
$port     = getenv('DB_PORT')    ?: $port;
$dbname   = getenv('DB_NAME')    ?: $dbname;
$user     = getenv('DB_USER')    ?: $user;
$password = getenv('DB_PASS')    ?: $password;
$sslmode  = getenv('DB_SSLMODE') ?: $sslmode;

$conn = pg_connect("host=$host port=$port dbname=$dbname user=$user password=$password sslmode=$sslmode");
if (!$conn) { die("Koneksi gagal: " . pg_last_error()); }
pg_query($conn, "SET TIME ZONE 'Asia/Jakarta'");
date_default_timezone_set('Asia/Jakarta');