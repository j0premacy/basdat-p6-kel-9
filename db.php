<?php
$host     = getenv('DB_HOST')    ?: 'localhost';
$port     = getenv('DB_PORT')    ?: '5432';
$dbname   = getenv('DB_NAME')    ?: 'mading_ipb';
$user     = getenv('DB_USER')    ?: 'postgres';
$password = getenv('DB_PASS')    ?: 'setojosjis';
$sslmode  = getenv('DB_SSLMODE') ?: 'prefer';

$conn = pg_connect("host=$host port=$port dbname=$dbname user=$user password=$password sslmode=$sslmode");
if (!$conn) { die("Koneksi gagal: " . pg_last_error()); }
pg_query($conn, "SET TIME ZONE 'Asia/Jakarta'");
date_default_timezone_set('Asia/Jakarta');