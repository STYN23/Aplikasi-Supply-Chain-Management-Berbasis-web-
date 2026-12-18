<?php
session_start();
require __DIR__ . '/koneksi.php'; // Pastikan koneksi.php mengarah ke db_bromelia

// Menangkap data dari form login dan mencegah SQL Injection dasar
$user = mysqli_real_escape_string($koneksi, $_POST['username']);
$pass = mysqli_real_escape_string($koneksi, $_POST['password']); 

/* 
   Catatan Skripsi: Pada implementasi nyata, password harus dienkripsi (misal MD5 atau password_hash).
   Untuk kemudahan purwarupa ini, kita gunakan plaintext sesuai input Anda sebelumnya.
*/

// 1. Cek di Tabel Marketing
$cek_marketing = mysqli_query($koneksi, "SELECT * FROM Marketing WHERE username='$user' AND password='$pass'");
if (mysqli_num_rows($cek_marketing) > 0) {
    $data = mysqli_fetch_assoc($cek_marketing);
    $_SESSION['id_user'] = $data['idMarketing'];
    $_SESSION['nama'] = $data['namaMarketing'];
    $_SESSION['role'] = 'Marketing';
    
    header("Location: index.php");
    exit;
}

// 2. Cek di Tabel StaffGudang
$cek_gudang = mysqli_query($koneksi, "SELECT * FROM StaffGudang WHERE username='$user' AND password='$pass'");
if (mysqli_num_rows($cek_gudang) > 0) {
    $data = mysqli_fetch_assoc($cek_gudang);
    $_SESSION['id_user'] = $data['idStaff'];
    $_SESSION['nama'] = $data['namaStaff'];
    $_SESSION['role'] = 'Staf Gudang';
    
    header("Location: index.php");
    exit;
}

// 3. Cek di Tabel Manajer
$cek_manajer = mysqli_query($koneksi, "SELECT * FROM Manajer WHERE username='$user' AND password='$pass'");
if (mysqli_num_rows($cek_manajer) > 0) {
    $data = mysqli_fetch_assoc($cek_manajer);
    $_SESSION['id_user'] = $data['idManajer'];
    $_SESSION['nama'] = $data['namaManajer'];
    $_SESSION['role'] = 'Manajer';
    
    header("Location: index.php");
    exit;
}

// 4. Cek di Tabel staffkeuangan (BARU)
$cek_keuangan = mysqli_query($koneksi, "SELECT * FROM staffkeuangan WHERE username='$user' AND password='$pass'");
if (mysqli_num_rows($cek_keuangan) > 0) {
    $data = mysqli_fetch_assoc($cek_keuangan);
    // Mengambil data berdasarkan nama kolom di tabel staffkeuangan
    $_SESSION['id_user'] = $data['idUser']; 
    $_SESSION['nama'] = $data['nama'];      
    $_SESSION['role'] = 'Staf Keuangan';    // Set role secara manual untuk sistem
    
    header("Location: index.php");
    exit;
}

// Jika username dan password tidak ditemukan di keempat tabel
echo "<script>
        alert('Maaf, Username atau Password Anda salah!');
        window.location='login.php';
      </script>";
?>