
<?php
session_start();
require_once __DIR__ . '/koneksi.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nim = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$db_ok || !$koneksi) {
        $error = 'Koneksi database gagal: ' . $db_error;
    } else {
        $stmt = mysqli_prepare($koneksi, "SELECT id_user, nim, nama, password, role FROM `user` WHERE nim = ? LIMIT 1");
        if (!$stmt) {
            $error = 'Query login gagal: ' . mysqli_error($koneksi);
        } else {
            mysqli_stmt_bind_param($stmt, 's', $nim);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $akun = mysqli_fetch_assoc($result);
            if ($akun && password_verify($password, $akun['password'])) {
                session_regenerate_id(true);
                // Cookie: simpan NIM terakhir selama 30 hari
                setcookie('nim_terakhir', $akun['nim'], time() + (86400 * 30), '/');
                $_SESSION['id_user'] = $akun['id_user'];
                $_SESSION['nim'] = $akun['nim'];
                $_SESSION['nama'] = $akun['nama'];
                $_SESSION['role'] = $akun['role'];
                mysqli_stmt_close($stmt);
                if ($akun['role'] === 'Bendahara') {
                    header('Location: dashboard_bendahara.php');
                    exit;
                } elseif ($akun['role'] === 'Anggota') {
                    header('Location: dashboard_anggota.php');
                    exit;
                } else {
                    session_destroy();
                    $error = 'Role akun tidak dikenali.';
                }
            } else {
                $error = 'NIM atau password salah.';
            }
            if ($stmt) { mysqli_stmt_close($stmt); }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Kas Kelas</title>

    <style>

        *{margin:0;padding:0;box-sizing:border-box;font-family:Inter,Arial,sans-serif}
        body{min-height:100vh;display:flex;align-items:center;justify-content:center;padding:28px;background:radial-gradient(circle at 15% 15%,#d9f4fa 0,transparent 30%),linear-gradient(135deg,#0e2f5b,#17618a)}
        .login-container{width:min(460px,100%);background:#fff;border:1px solid rgba(255,255,255,.5);border-radius:24px;padding:38px 42px;text-align:center;box-shadow:0 25px 70px rgba(0,20,50,.28)}
        .brand{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px;margin:0 auto 12px;color:#153b68;text-decoration:none;font-size:20px;font-weight:800;letter-spacing:1.5px}
        .brand img{display:block;width:138px;height:112px;max-width:100%;object-fit:contain;margin:0 auto}
        .login-container h1{font-size:25px;letter-spacing:1px;color:#153b68;margin-bottom:8px}
        .subtitle{color:#74849a;font-size:15px;margin:0 0 30px}
        .form-group{text-align:left;margin-bottom:20px}
        .form-group label{display:block;color:#344a66;font-size:13px;font-weight:700;margin-bottom:8px}
        .form-group input{width:100%;height:49px;padding:12px 14px;border:1px solid #dce6f0;border-radius:10px;outline:none;font-size:14px;background:#fbfdff}
        .form-group input:focus{border-color:#16aeca;box-shadow:0 0 0 3px rgba(22,174,202,.12)}
        .btn-login{width:100%;height:49px;background:linear-gradient(100deg,#14558b,#13aeca);color:#fff;border:0;border-radius:10px;font-size:14px;font-weight:700;letter-spacing:.7px;cursor:pointer;margin-top:4px}
        .btn-login:hover{filter:brightness(.95)}
        .register{margin-top:24px;font-size:13px}.register a{color:#147da6;text-decoration:none;font-weight:700}
        .footer{color:#98a5b5;font-size:12px;margin-top:30px}
        @media(max-width:500px){.login-container{padding:28px 22px}.brand img{width:118px;height:96px}}
    </style>
</head>

<body>

    <div class="login-container">

        <div class="brand"><img src="assets/logo-polibatam.webp" alt="Logo Politeknik Negeri Batam"><span>KAS KELAS</span></div>

        <p class="subtitle">Masuk ke akun Anda</p>
        <?php if ($error !== ''): ?>
            <div style="color:#dc2626; margin-bottom:20px;">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <form action="login.php" method="POST">

            <div class="form-group">
                <label for="username">NIM / Username</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    placeholder="Masukkan NIM atau username"
                    value="<?= htmlspecialchars($_COOKIE['nim_terakhir'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Masukkan password"
                    required
                >
            </div>

            <button type="submit" class="btn-login">
                MASUK
            </button>

        </form>

        <div class="register">
            <a href="register.php">
                Belum punya akun? Daftar di sini
            </a>
        </div>

        <div class="footer">
            Aplikasi Pengelolaan Iuran Kas Kelas
        </div>

    </div>

</body>
</html>
