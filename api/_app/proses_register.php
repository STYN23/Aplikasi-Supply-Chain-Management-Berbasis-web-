<?php
require_once __DIR__ . '/koneksi.php';

$nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
$role         = trim($_POST['role'] ?? '');
$username     = trim($_POST['username'] ?? '');
$password     = trim($_POST['password'] ?? '');

$saved = false;

if ($role === 'Marketing') {
    $dummyDb['marketing'][] = [
        'idMarketing'   => scmbrom_next_id($dummyDb['marketing'], 'idMarketing'),
        'namaMarketing' => $nama_lengkap,
        'username'      => $username,
        'password'      => $password,
    ];
    $saved = scmbrom_db_save($dummyDb);
} elseif ($role === 'Staf Gudang') {
    $dummyDb['staffgudang'][] = [
        'idStaff'   => scmbrom_next_id($dummyDb['staffgudang'], 'idStaff'),
        'namaStaff' => $nama_lengkap,
        'username'  => $username,
        'password'  => $password,
    ];
    $saved = scmbrom_db_save($dummyDb);
} elseif ($role === 'Manajer') {
    $dummyDb['manajer'][] = [
        'idManajer'   => scmbrom_next_id($dummyDb['manajer'], 'idManajer'),
        'namaManajer' => $nama_lengkap,
        'username'    => $username,
        'password'    => $password,
    ];
    $saved = scmbrom_db_save($dummyDb);
}

if ($saved) {
    echo "<script>
            alert('Registrasi berhasil! Silakan login dengan akun baru Anda.');
            window.location='login.php';
          </script>";
} else {
    echo "<script>
            alert('Registrasi gagal! Role tidak valid.');
            window.location='register.php';
          </script>";
}
