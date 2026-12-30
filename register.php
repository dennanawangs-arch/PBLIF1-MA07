
<?php
require_once __DIR__ . '/koneksi.php';

$pesan = '';
$berhasil = false;
$nim_input = '';
$nama_input = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nim_input = trim($_POST['nim'] ?? '');
    $nama_input = trim($_POST['nama'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi'] ?? '';

    if (!$db_ok || !$koneksi) {
        $pesan = 'Koneksi database gagal. Silakan coba lagi.';
    } elseif ($nim_input === '' || $nama_input === '' || $password === '' || $konfirmasi === '') {
        $pesan = 'Semua kolom wajib diisi.';
    } elseif ($password !== $konfirmasi) {
        $pesan = 'Konfirmasi password tidak sama.';
    } elseif (strlen($password) < 6) {
        $pesan = 'Password minimal 6 karakter.';
    } else {
        $cek = mysqli_prepare($koneksi, "SELECT id_user FROM `user` WHERE nim = ? LIMIT 1");
        if (!$cek) {
            $pesan = 'Pemeriksaan akun gagal. Silakan coba lagi.';
        } else {
            mysqli_stmt_bind_param($cek, 's', $nim_input);
            if (!mysqli_stmt_execute($cek)) {
                $pesan = 'Pemeriksaan akun gagal. Silakan coba lagi.';
            } else {
                $hasil = mysqli_stmt_get_result($cek);
                if ($hasil && mysqli_fetch_assoc($hasil)) {
                    $pesan = 'NIM sudah terdaftar. Gunakan NIM lain.';
                } else {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = mysqli_prepare($koneksi, "INSERT INTO `user` (nim, nama, password, role) VALUES (?, ?, ?, 'Anggota')");
                    if (!$stmt) {
                        $pesan = 'Registrasi gagal. Silakan coba lagi.';
                    } else {
                        mysqli_stmt_bind_param($stmt, 'sss', $nim_input, $nama_input, $hash);
                        if (mysqli_stmt_execute($stmt)) {
                            $pesan = 'Registrasi berhasil. Silakan masuk menggunakan akun Anda.';
                            $berhasil = true;
                            $nim_input = '';
                            $nama_input = '';
                        } else {
                            $pesan = 'Registrasi gagal. Pastikan data yang dimasukkan benar.';
                        }
                        mysqli_stmt_close($stmt);
                    }
                }
            }
            mysqli_stmt_close($cek);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - Kas Kelas</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; font-family:Inter,Arial,sans-serif; }
        body {
            min-height:100vh; display:flex; align-items:center; justify-content:center;
            padding:28px 16px;
            background:radial-gradient(circle at 15% 15%,#d9f4fa 0,transparent 30%),linear-gradient(135deg,#0e2f5b,#17618a);
        }
        .register-wrap { width:min(552px,100%); }
        .register-container {
            width:100%; background:#fff; border:1px solid rgba(255,255,255,.5);
            border-radius:26px; padding:34px 50px 30px; text-align:center;
            box-shadow:0 25px 70px rgba(0,20,50,.28);
        }
        .brand { display:flex; flex-direction:column; align-items:center; justify-content:center; gap:2px; margin:0 auto 18px; color:#153b68; text-decoration:none; }
        .brand img { display:block; width:142px; height:112px; max-width:100%; object-fit:contain; margin:0 auto; background:transparent; }
        .brand span { color:#153b68; font-size:24px; font-weight:800; letter-spacing:2px; }
        .subtitle { color:#74849a; font-size:16px; margin:0 0 27px; }
        .form-group { text-align:left; margin-bottom:17px; }
        .form-group label { display:block; color:#344a66; font-size:13px; font-weight:700; margin-bottom:8px; }
        .form-group input {
            width:100%; height:49px; padding:12px 14px; border:1px solid #dce6f0;
            border-radius:10px; outline:none; font-size:14px; background:#fbfdff; color:#172b4d;
        }
        .form-group input:focus { border-color:#16aeca; box-shadow:0 0 0 3px rgba(22,174,202,.12); }
        .form-group input::placeholder { color:#98a5b5; }
        .btn-register {
            width:100%; height:49px; background:linear-gradient(100deg,#14558b,#13aeca);
            color:#fff; border:0; border-radius:10px; font-size:14px; font-weight:700;
            letter-spacing:.7px; cursor:pointer; margin-top:5px;
        }
        .btn-register:hover { filter:brightness(.95); }
        .login-link { margin-top:23px; font-size:13px; color:#74849a; }
        .login-link a { color:#147da6; text-decoration:none; font-weight:700; }
        .login-link a:hover { text-decoration:underline; }
        .footer { color:#98a5b5; font-size:12px; margin-top:25px; }
        .message { padding:11px 13px; border-radius:9px; margin-bottom:18px; font-size:13px; line-height:1.5; text-align:left; }
        .message.error { color:#b42318; background:#fff1f0; border:1px solid #ffd6d2; }
        .message.success { color:#137547; background:#ecfdf3; border:1px solid #c6f0d6; }
        @media(max-width:520px) {
            .register-container { padding:28px 22px 25px; border-radius:22px; }
            .brand img { width:126px; height:100px; }
            .brand span { font-size:21px; }
            .subtitle { margin-bottom:23px; }
        }
    </style>
</head>
<body>
    <main class="register-wrap">
        <section class="register-container">
            <div class="brand">
                <img src="assets/logo-polibatam.webp" alt="Logo Politeknik Negeri Batam">
                <span>KAS KELAS</span>
            </div>

            <p class="subtitle">Daftar akun anggota kelas</p>

            <?php if ($pesan !== ''): ?>
                <div class="message <?= $berhasil ? 'success' : 'error' ?>" role="alert">
                    <?= htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <form action="register.php" method="POST">
                <div class="form-group">
                    <label for="nim">NIM / Username</label>
                    <input type="text" id="nim" name="nim" placeholder="Masukkan NIM atau username"
                           value="<?= htmlspecialchars($nim_input, ENT_QUOTES, 'UTF-8'); ?>" autocomplete="username" required>
                </div>

                <div class="form-group">
                    <label for="nama">Nama Lengkap</label>
                    <input type="text" id="nama" name="nama" placeholder="Masukkan nama lengkap"
                           value="<?= htmlspecialchars($nama_input, ENT_QUOTES, 'UTF-8'); ?>" autocomplete="name" required>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Buat password (minimal 6 karakter)"
                           autocomplete="new-password" minlength="6" required>
                </div>

                <div class="form-group">
                    <label for="konfirmasi">Konfirmasi Password</label>
                    <input type="password" id="konfirmasi" name="konfirmasi" placeholder="Ulangi password"
                           autocomplete="new-password" minlength="6" required>
                </div>

                <button type="submit" class="btn-register">DAFTAR</button>
            </form>

            <p class="login-link">Sudah punya akun? <a href="login.php">Masuk di sini</a></p>
            <div class="footer">Aplikasi Pengelolaan Iuran Kas Kelas</div>
        </section>
    </main>
</body>
</html>
