<?php
/**
 * Front controller / router utama untuk Vercel (vercel-php) dan Laragon Apache (.htaccess).
 * Memetakan seluruh rute halaman SCM ke file di dalam api/_app/.
 */

$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
$uriPath = '/' . ltrim($uriPath, '/');

// Mendukung PHP built-in server lokal untuk static assets (assets/, uploads/)
if (PHP_SAPI === 'cli-server') {
    $staticFile = dirname(__DIR__) . $uriPath;
    if ($uriPath !== '/' && is_file($staticFile)) {
        return false;
    }
}

// Deteksi base path otomatis (mis. /scmbrom saat dijalankan di Laragon localhost)
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$basePath = '';
if (str_ends_with($scriptName, '/api/index.php')) {
    $basePath = substr($scriptName, 0, -strlen('/api/index.php'));
}
if ($basePath !== '' && str_starts_with($uriPath, $basePath . '/')) {
    $uriPath = substr($uriPath, strlen($basePath));
} elseif ($basePath !== '' && $uriPath === $basePath) {
    $uriPath = '/';
}

// Normalisasi rute (hapus prefix opsional dan ekstensi .php)
$routeKey = trim($uriPath, '/');
if (str_starts_with($routeKey, 'api/')) {
    $routeKey = substr($routeKey, 4);
}
if (str_starts_with($routeKey, 'scmbrom/')) {
    $routeKey = substr($routeKey, 8);
}
$routeKey = preg_replace('/\.php$/i', '', $routeKey);

$routes = [
    ''                  => 'dashboard.php',
    'index'             => 'dashboard.php',
    'dashboard'         => 'dashboard.php',
    'login'             => 'login.php',
    'proses_login'      => 'proses_login.php',
    'register'          => 'register.php',
    'proses_register'   => 'proses_register.php',
    'logout'            => 'logout.php',
    'stok_barang'       => 'stok_barang.php',
    'penerimaan_barang' => 'penerimaan_barang.php',
    'pesanan'           => 'pesanan.php',
    'po'                => 'po.php',
    'pembayaran'        => 'pembayaran.php',
    'laporan'           => 'laporan.php',
    'cetak_laporan'     => 'cetak_laporan.php',
];

if (!isset($routes[$routeKey])) {
    http_response_code(404);
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>404 - Halaman Tidak Ditemukan</title></head><body style="font-family:sans-serif;text-align:center;padding:60px;"><h1>404</h1><p>Halaman tidak ditemukan.</p><a href="index.php">Kembali ke Dashboard</a></body></html>';
    exit;
}

// Pastikan working directory mengarah ke root proyek agar path relatif (assets/, uploads/) konsisten
chdir(dirname(__DIR__));

// Inisialisasi sesi (dengan fallback signed cookie untuk Vercel serverless) & dummy store
require_once __DIR__ . '/_app/koneksi.php';

require __DIR__ . '/_app/' . $routes[$routeKey];
