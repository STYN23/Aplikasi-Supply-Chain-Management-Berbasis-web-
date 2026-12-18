<?php
require_once __DIR__ . '/koneksi.php';
// Jika pengguna sudah login, langsung arahkan ke index.php (Dashboard)
if (isset($_SESSION['role'])) {
    header("Location: index.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login SCM - PT. Bromelia Indah</title>
    <link rel="icon" href="assets/Brom.png" type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
          body {
        background: url('assets/Farm-2.jpg') no-repeat center center fixed;
        background-size: cover;
        min-height: 100vh;
    }
        
        .login-card {
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            border: none;
        }
        .login-header {
            background-color: #ffffff;
            color: white;
            border-top-left-radius: 15px;
            border-top-right-radius: 15px;
            padding: 5px;
            text-align: center;
        }
    </style>
</head>
<body class="d-flex align-items-center py-4">

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">
            <div class="card login-card">
                <div class="login-header pt-3">
                    <img src="assets/Brom.png" alt="Logo Bromelia Indah" class="mb-2" style="max-width: 120px;">
                </div>
                <div class="card-body p-4">
                    <form action="proses_login.php" method="POST">
                        <div class="mb-3">
                            <label class="form-label text-muted">Username</label>
                            <input type="text" name="username" class="form-control" placeholder="Masukkan username" required autocomplete="off">
                        </div>
                        <div class="mb-4">
                            <label class="form-label text-muted">Password</label>
                            <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
                        </div>
                        <button type="submit" class="btn btn-success w-100 fw-bold py-2">Masuk ke Sistem</button>
                    </form>

                    <div class="mt-3 p-2 bg-light rounded border small text-muted">
                        <div class="fw-bold text-dark mb-1">Akun Demo (Mode Dummy):</div>
                        <div>• Marketing: <code>fulan21</code> / <code>12345</code></div>
                        <div>• Staf Gudang: <code>fulan23</code> / <code>12345</code></div>
                        <div>• Manajer: <code>manajer2</code> / <code>12345</code></div>
                        <div>• Staf Keuangan: <code>keuangan1</code> / <code>12345</code></div>
                    </div>

                    <div class="text-center mt-3">
                        <small class="text-muted">Belum punya akun? <a href="register.php" class="text-success fw-bold text-decoration-none">Daftar</a></small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
