<?php
require __DIR__ . '/koneksi.php'; // Memanggil koneksi database

// Menangkap data dari formulir register
$nama_lengkap = mysqli_real_escape_string($koneksi, $_POST['nama_lengkap']);
$role = mysqli_real_escape_string($koneksi, $_POST['role']);
$username = mysqli_real_escape_string($koneksi, $_POST['username']);
$password = mysqli_real_escape_string($koneksi, $_POST['password']);

$query = "";

// Menentukan tabel dan nama kolom yang tepat sesuai dengan Role (Jabatan) yang dipilih
if ($role == 'Marketing') {
    // Memasukkan ke tabel Marketing
    $query = "INSERT INTO marketing (namaMarketing, username, password) VALUES ('$nama_lengkap', '$username', '$password')";
    
} elseif ($role == 'Staf Gudang') {
    // Memasukkan ke tabel StaffGudang
    $query = "INSERT INTO staffgudang (namaStaff, username, password) VALUES ('$nama_lengkap', '$username', '$password')";
    
} elseif ($role == 'Manajer') {
    // Memasukkan ke tabel Manajer
    $query = "INSERT INTO manajer (namaManajer, username, password) VALUES ('$nama_lengkap', '$username', '$password')";
}

// Mengeksekusi Query
if (mysqli_query($koneksi, $query)) {
    // Jika berhasil mendaftar, arahkan ke halaman Login
    echo "<script>
            alert('Registrasi berhasil! Silakan login dengan akun baru Anda.');
            window.location='login.php';
          </script>";
} else {
    // Jika gagal
    echo "<script>
            alert('Registrasi gagal! Terjadi kesalahan pada database.');
            window.location='register.php';
          </script>";
}
?>