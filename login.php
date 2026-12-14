<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');

session_start();
require_once __DIR__ . '/koneksi.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nim = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$db_ok || !$koneksi) {
        $error = 'Koneksi database gagal: ' . $db_error;
    } else {

        $query = mysqli_prepare(
            $koneksi,
            "SELECT id_user, nim, nama, password, role FROM user WHERE nim = ?"
        );

        if ($query) {
            mysqli_stmt_bind_param($query, "s", $nim);
            mysqli_stmt_execute($query);

            $hasil = mysqli_stmt_get_result($query);
            $data = mysqli_fetch_assoc($hasil);

            if ($data && password_verify($password, $data['password'])) {

                session_regenerate_id(true);

                $_SESSION['id_user'] = $data['id_user'];
                $_SESSION['nim'] = $data['nim'];
                $_SESSION['nama'] = $data['nama'];
                $_SESSION['role'] = $data['role'];

                if ($data['role'] === 'Bendahara') {
                    header("Location: dashboard_bendahara.php");
                    exit;
                } elseif ($data['role'] === 'Anggota') {
                    header("Location: dashboard_anggota.php");
                    exit;
                } else {
                    $error = 'Role pengguna tidak dikenali.';
                }

            } else {
                $error = 'NIM atau password salah!';
            }

            mysqli_stmt_close($query);

        } else {
            $error = 'Gagal menjalankan query: ' . mysqli_error($koneksi);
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
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background-color: #f4f6f9;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            border-top: 13px solid #3169df;
        }

        .login-container {
            width: 580px;
            min-height: 676px;
            background-color: white;
            border: 1px solid #c5d2e2;
            border-radius: 20px;
            padding: 46px 88px;
            text-align: center;
        }

        .login-container h1 {
            color: #19334e;
            font-size: 32px;
            margin-bottom: 20px;
        }

        .subtitle {
            color: #718096;
            font-size: 21px;
            margin-bottom: 55px;
        }

        .form-group {
            text-align: left;
            margin-bottom: 46px;
        }

        .form-group label {
            display: block;
            color: #64748b;
            font-size: 15px;
            margin-bottom: 8px;
        }

        .form-group input {
            width: 100%;
            height: 49px;
            padding: 12px 14px;
            border: 1px solid #c5d2e2;
            border-radius: 8px;
            outline: none;
            font-size: 15px;
        }

        .form-group input:focus {
            border-color: #3169df;
        }

        .form-group input::placeholder {
            color: #9aa9bc;
        }

        .btn-login {
            width: 100%;
            height: 45px;
            background-color: #3169df;
            color: white;
            border: none;
            border-radius: 9px;
            font-size: 15px;
            text-align: center;
            padding-left: 16px;
            cursor: pointer;
        }

        .btn-login:hover {
            background-color: #2457c5;
        }

        .register {
            margin-top: 34px;
            font-size: 15px;
        }

        .register a {
            color: #3169ff;
            text-decoration: none;
        }

        .register a:hover {
            text-decoration: underline;
        }

        .footer {
            color: #718096;
            font-size: 15px;
            margin-top: 68px;
        }

        .error-message {
            color: #dc2626;
            font-size: 14px;
            margin-bottom: 20px;
        }

        @media (max-width: 650px) {
            .login-container {
                width: 90%;
                min-height: auto;
                padding: 40px 25px;
            }

            .login-container h1 {
                font-size: 27px;
            }

            .subtitle {
                font-size: 18px;
                margin-bottom: 40px;
            }

            .footer {
                margin-top: 50px;
            }
        }
    </style>
</head>

<body>

    <div class="login-container">

        <h1>KAS KELAS</h1>

        <p class="subtitle">Masuk ke akun Anda</p>

        <?php if ($error !== ''): ?>
            <div class="error-message">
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


