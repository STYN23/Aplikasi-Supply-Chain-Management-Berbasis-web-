<?php
// Nonaktifkan exception otomatis agar pengecekan manual mysqli_query tetap berjalan normal di PHP 8.1+
mysqli_report(MYSQLI_REPORT_OFF);

$getEnvVar = function (array $keys, $default = null) {
    foreach ($keys as $key) {
        $val = getenv($key);
        if ($val !== false && $val !== '') {
            return $val;
        }
        if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
            return $_ENV[$key];
        }
        if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
            return $_SERVER[$key];
        }
    }
    return $default;
};

// Mendukung connection string tunggal (DATABASE_URL / MYSQL_URL) maupun variabel terpisah (DB_*)
$dbUrl = $getEnvVar(['DATABASE_URL', 'MYSQL_URL', 'MYSQL_PUBLIC_URL']);
$urlParts = $dbUrl ? parse_url($dbUrl) : false;

$host = $getEnvVar(['DB_HOST', 'MYSQL_HOST', 'MYSQLHOST'], $urlParts['host'] ?? 'localhost');
$user = $getEnvVar(['DB_USER', 'MYSQL_USER', 'MYSQLUSER'], isset($urlParts['user']) ? urldecode($urlParts['user']) : 'root');
$pass = $getEnvVar(['DB_PASS', 'DB_PASSWORD', 'MYSQL_PASSWORD', 'MYSQLPASSWORD'], isset($urlParts['pass']) ? urldecode($urlParts['pass']) : '');
$db   = $getEnvVar(['DB_NAME', 'MYSQL_DATABASE', 'MYSQLDATABASE'], isset($urlParts['path']) ? ltrim($urlParts['path'], '/') : 'db_bromelia');
$port = (int) $getEnvVar(['DB_PORT', 'MYSQL_PORT', 'MYSQLPORT'], $urlParts['port'] ?? 3306);
$sslEnv = strtolower((string) $getEnvVar(['DB_SSL'], 'auto'));

$connectMysql = function (bool $useSsl) use ($host, $user, $pass, $db, $port) {
    $conn = mysqli_init();
    if (!$conn) {
        return [null, 'mysqli_init gagal'];
    }
    @mysqli_options($conn, MYSQLI_OPT_CONNECT_TIMEOUT, 5);

    $flags = 0;
    if ($useSsl) {
        if (defined('MYSQLI_OPT_SSL_VERIFY_SERVER_CERT')) {
            @mysqli_options($conn, MYSQLI_OPT_SSL_VERIFY_SERVER_CERT, false);
        }
        @mysqli_ssl_set($conn, null, null, null, null, null);
        $flags = defined('MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT')
            ? MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT
            : (defined('MYSQLI_CLIENT_SSL') ? MYSQLI_CLIENT_SSL : 0);
    }

    $ok = @mysqli_real_connect($conn, $host, $user, $pass, $db, $port, null, $flags);
    if (!$ok) {
        $err = mysqli_connect_error() ?: 'Unknown connection error';
        @mysqli_close($conn);
        return [null, $err];
    }
    return [$conn, null];
};

$isLocal = in_array(strtolower($host), ['localhost', '127.0.0.1', '::1'], true);
if ($sslEnv === 'true' || $sslEnv === '1') {
    [$koneksi, $connError] = $connectMysql(true);
} elseif ($sslEnv === 'false' || $sslEnv === '0' || $isLocal) {
    [$koneksi, $connError] = $connectMysql(false);
} else {
    // Mode auto untuk database cloud: coba SSL dulu, fallback non-SSL jika server tidak mendukung SSL
    [$koneksi, $connError] = $connectMysql(true);
    if (!$koneksi) {
        [$koneksi, $fallbackError] = $connectMysql(false);
        if (!$koneksi && $fallbackError) {
            $connError = $connError . ' | non-SSL: ' . $fallbackError;
        }
    }
}

if (!$koneksi) {
    $hint = $isLocal && (getenv('VERCEL') || isset($_SERVER['VERCEL']))
        ? ' (Host masih mengarah ke localhost; set DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT di Environment Variables Vercel lalu Redeploy.)'
        : '';
    die("Koneksi database gagal [{$host}:{$port}/{$db}]: " . $connError . $hint);
}
?>
