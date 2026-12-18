<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi Akun SCM - PT. Bromelia Indah</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        body {
            background-color: #f4f6f9;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding: 20px 0;
        }
        .register-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            overflow: hidden;
            width: 100%;
            max-width: 450px;
        }
        .register-header {
            background: linear-gradient(45deg, #0dcaf0, #20c997);
            color: white;
            padding: 25px 20px;
            text-align: center;
        }
        .form-control:focus, .form-select:focus {
            box-shadow: none;
            border-color: #20c997;
        }
    </style>
</head>
<body>

<div class="container d-flex justify-content-center">
    <div class="card register-card">
        <div class="register-header">
            <i class="bi bi-person-plus-fill fs-1 mb-2"></i>
            <h4 class="fw-bold mb-0">Buat Akun Baru</h4>
            <small class="text-light">Sistem SCM PT. Bromelia Indah</small>
        </div>
        <div class="card-body p-4">
            <form action="proses_register.php" method="POST">
                
                <div class="mb-3">
                    <label class="form-label text-muted fw-bold small">Nama Lengkap</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-person-badge"></i></span>
                        <input type="text" name="nama_lengkap" class="form-control bg-light" placeholder="Masukkan nama lengkap" required autocomplete="off">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label text-muted fw-bold small">Pilih Jabatan (Role)</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-briefcase"></i></span>
                        <select name="role" class="form-select bg-light" required>
                            <option value="" selected disabled>-- Pilih Wewenang --</option>
                            <option value="Marketing">Marketing</option>
                            <option value="Staf Gudang">Staf Gudang</option>
                            <option value="Manajer">Manajer</option>
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label text-muted fw-bold small">Username</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-person"></i></span>
                        <input type="text" name="username" class="form-control bg-light" placeholder="Buat username" required autocomplete="off">
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label text-muted fw-bold small">Password</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-lock"></i></span>
                        <input type="password" name="password" class="form-control bg-light" placeholder="Buat password" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-info w-100 fw-bold py-2 shadow-sm text-white" style="background-color: #20c997; border: none;">
                    Daftar Sekarang <i class="bi bi-check-circle ms-1"></i>
                </button>
                
            </form>
            
            <div class="text-center mt-4">
                <small class="text-muted">Sudah punya akun? <a href="login.php" class="text-decoration-none fw-bold" style="color: #20c997;">Login di sini</a></small>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>