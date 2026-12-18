<?php
// Nonaktifkan exception otomatis agar pengecekan manual mysqli_query tetap berjalan normal di PHP 8.1+
mysqli_report(MYSQLI_REPORT_OFF);

// Gunakan Environment Variables saat deploy di Vercel, fallback ke konfigurasi lokal Laragon
$host = getenv('DB_HOST') ?: 'localhost';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';
$db   = getenv('DB_NAME') ?: 'db_bromelia';
$port = getenv('DB_PORT') ?: 3306;

$koneksi = @mysqli_connect($host, $user, $pass, $db, (int)$port);

if (!$koneksi) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}
?>
