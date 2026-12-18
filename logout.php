<?php
session_start();
session_destroy(); // Menghapus semua data sesi (role, nama, dll)
header("Location: login.php"); // Mengarahkan kembali ke halaman login
exit;
?>