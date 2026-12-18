<?php
require_once __DIR__ . '/koneksi.php';

$user = trim($_POST['username'] ?? '');
$pass = trim($_POST['password'] ?? '');

// 1. Cek di Tabel Marketing
foreach ($dummyDb['marketing'] as $data) {
    if ($data['username'] === $user && $data['password'] === $pass) {
        $_SESSION['id_user'] = $data['idMarketing'];
        $_SESSION['nama']    = $data['namaMarketing'];
        $_SESSION['role']    = 'Marketing';
        scmbrom_save_session();
        header("Location: index.php");
        exit;
    }
}

// 2. Cek di Tabel StaffGudang
foreach ($dummyDb['staffgudang'] as $data) {
    if ($data['username'] === $user && $data['password'] === $pass) {
        $_SESSION['id_user'] = $data['idStaff'];
        $_SESSION['nama']    = $data['namaStaff'];
        $_SESSION['role']    = 'Staf Gudang';
        scmbrom_save_session();
        header("Location: index.php");
        exit;
    }
}

// 3. Cek di Tabel Manajer
foreach ($dummyDb['manajer'] as $data) {
    if ($data['username'] === $user && $data['password'] === $pass) {
        $_SESSION['id_user'] = $data['idManajer'];
        $_SESSION['nama']    = $data['namaManajer'];
        $_SESSION['role']    = 'Manajer';
        scmbrom_save_session();
        header("Location: index.php");
        exit;
    }
}

// 4. Cek di Tabel staffkeuangan
foreach ($dummyDb['staffkeuangan'] as $data) {
    if ($data['username'] === $user && $data['password'] === $pass) {
        $_SESSION['id_user'] = $data['idUser'];
        $_SESSION['nama']    = $data['nama'];
        $_SESSION['role']    = 'Staf Keuangan';
        scmbrom_save_session();
        header("Location: index.php");
        exit;
    }
}

// Jika username dan password tidak ditemukan
echo "<script>
        alert('Maaf, Username atau Password Anda salah!');
        window.location='login.php';
      </script>";
