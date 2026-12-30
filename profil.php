<?php
require_once __DIR__ . '/guard.php';
session_start();
require_once __DIR__ . '/koneksi.php';

// Cek login
if (!isset($_SESSION['id_user'])) {
    header('Location: login.php');
    exit;
}

// Menentukan dashboard berdasarkan role
$role = $_SESSION['role'] ?? '';

if ($role === 'Bendahara') {
    $dashboard = 'dashboard_bendahara.php';
} elseif ($role === 'Anggota') {
    $dashboard = 'dashboard_anggota.php';
} else {
    header('Location: login.php');
    exit;
}

if (!$db_ok || !$koneksi) {
    die('Koneksi database gagal: ' . e($db_error));
}

// Tambahkan kolom profil ke tabel user jika belum ada (hanya berjalan sekali)
foreach (['email' => 'VARCHAR(100)', 'no_hp' => 'VARCHAR(20)', 'kelas' => 'VARCHAR(30)'] as $kolom => $tipe) {
    $cek = mysqli_query($koneksi, "SHOW COLUMNS FROM `user` LIKE '$kolom'");
    if ($cek && mysqli_num_rows($cek) === 0
        && !mysqli_query($koneksi, "ALTER TABLE `user` ADD COLUMN `$kolom` $tipe NULL")) {
        die('Gagal menambah kolom profil: ' . e(mysqli_error($koneksi)));
    }
}

/** Ambil data akun yang sedang login, dilengkapi data anggota (dicocokkan lewat NIM) */
function ambil_profil($koneksi, $id_user)
{
    $stmt = mysqli_prepare($koneksi, "SELECT nim, nama, role, email, no_hp, kelas FROM `user` WHERE id_user = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'i', $id_user);
    mysqli_stmt_execute($stmt);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if (!$user) {
        return null;
    }

    $stmt = mysqli_prepare($koneksi, "SELECT id_anggota, no_hp FROM anggota WHERE nim = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, 's', $user['nim']);
    mysqli_stmt_execute($stmt);
    $anggota = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    $user['id_anggota'] = $anggota['id_anggota'] ?? null;
    // Nomor HP di Data Anggota didahulukan karena bisa diubah Bendahara
    if (!empty($anggota['no_hp'])) {
        $user['no_hp'] = $anggota['no_hp'];
    }
    return $user;
}

$id_user = (int) $_SESSION['id_user'];
$profil = ambil_profil($koneksi, $id_user);
if (!$profil) {
    header('Location: logout.php');
    exit;
}

if (empty($_SESSION['token_profil'])) {
    $_SESSION['token_profil'] = bin2hex(random_bytes(32));
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama  = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');
    $kelas = trim($_POST['kelas'] ?? '');

    if (!hash_equals($_SESSION['token_profil'], (string) ($_POST['token'] ?? ''))) {
        $error = 'Sesi formulir tidak valid. Muat ulang halaman.';
    } elseif ($nama === '' || strlen($nama) > 100) {
        $error = 'Nama wajib diisi (maksimal 100 karakter).';
    } elseif ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100)) {
        $error = 'Format email tidak valid.';
    } elseif ($no_hp !== '' && !preg_match('/^\+?[0-9]{8,15}$/', $no_hp)) {
        $error = 'Nomor HP hanya boleh berisi angka (8-15 digit).';
    } elseif (strlen($kelas) > 30) {
        $error = 'Kelas maksimal 30 karakter.';
    } else {
        mysqli_begin_transaction($koneksi);

        $stmt = mysqli_prepare($koneksi, "UPDATE `user` SET nama = ?, email = ?, no_hp = ?, kelas = ? WHERE id_user = ?");
        mysqli_stmt_bind_param($stmt, 'ssssi', $nama, $email, $no_hp, $kelas, $id_user);
        $sukses = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        // Samakan juga dengan tabel anggota agar Data Anggota & Rekap ikut berubah
        if ($sukses && $profil['id_anggota']) {
            $id_anggota = (int) $profil['id_anggota'];
            $stmt = mysqli_prepare($koneksi, "UPDATE anggota SET nama = ?, no_hp = IF(? = '', no_hp, ?) WHERE id_anggota = ?");
            mysqli_stmt_bind_param($stmt, 'sssi', $nama, $no_hp, $no_hp, $id_anggota);
            $sukses = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }

        if ($sukses && mysqli_commit($koneksi)) {
            $_SESSION['nama'] = $nama;
            header('Location: profil.php?status=tersimpan');
            exit;
        }
        mysqli_rollback($koneksi);
        $error = 'Gagal menyimpan perubahan. Silakan coba lagi.';
    }

    // Tampilkan kembali isian pengguna jika ada kesalahan
    $profil = array_merge($profil, compact('nama', 'email', 'no_hp', 'kelas'));
} else {
    $_SESSION['nama'] = $profil['nama'];
}

// Inisial untuk avatar
$inisial = '';
foreach (array_slice(preg_split('/\s+/', trim($profil['nama']), -1, PREG_SPLIT_NO_EMPTY), 0, 2) as $kata) {
    preg_match('/^./u', $kata, $huruf);
    $inisial .= strtoupper($huruf[0] ?? '');
}
$bendahara = $role === 'Bendahara';
?>


<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Kas Kelas - Profil</title>
    <link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>">
</head>
<body>

    <!-- Navbar -->
    <div class="navbar">
        <a class="brand" href="#"><img src="assets/logo-polibatam.webp" alt="Politeknik Negeri Batam"><span>KAS KELAS</span></a>

        <div class="user-nav">
            <a href="<?= $dashboard ?>">Dashboard</a>
            <span class="divider">|</span>

            <span class="role">
                <?= htmlspecialchars(strtoupper($role)) ?>
            </span>

            <span class="divider">|</span>
            <a href="profil.php" class="active">Profil</a>

            <span class="divider">|</span>
            <a href="logout.php">Keluar</a>
        </div>
    </div>

    <!-- Konten Utama -->
    <div class="content">

        <div class="content-header">
            <h2>Profil Pengguna</h2>
        </div>

        <?php if (($_GET['status'] ?? '') === 'tersimpan' && $error === ''): ?>
            <p style="color:#15803d; margin-bottom:16px;">Perubahan profil berhasil disimpan.</p>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <p style="color:#dc2626; margin-bottom:16px;"><?= e($error) ?></p>
        <?php endif; ?>

        <div class="profile-section active-section">
            <div class="profile-card">

                <div class="profile-header-box">
                    <div class="avatar <?= $bendahara ? 'avatar-bendahara' : 'avatar-anggota' ?>"><?= e($inisial) ?></div>

                    <div class="profile-title">
                        <h3><?= e($profil['nama']) ?></h3>
                        <span class="badge <?= $bendahara ? 'badge-bendahara' : 'badge-anggota' ?>">
                            <?= $bendahara ? 'Bendahara Kelas' : 'Anggota Kelas' ?>
                        </span>
                    </div>
                </div>

                <form method="POST" action="profil.php">
                    <input type="hidden" name="token" value="<?= e($_SESSION['token_profil']) ?>">

                    <div class="form-grid">

                        <div class="form-group">
                            <label for="nim">NIM</label>
                            <input type="text" id="nim" class="form-control"
                                value="<?= e($profil['nim']) ?>" readonly>
                        </div>

                        <div class="form-group">
                            <label for="jabatan">Jabatan</label>
                            <input type="text" id="jabatan" class="form-control"
                                value="<?= e($role) ?>" readonly>
                        </div>

                        <div class="form-group full-width">
                            <label for="nama">Nama Lengkap</label>
                            <input type="text" id="nama" name="nama" class="form-control"
                                value="<?= e($profil['nama']) ?>" maxlength="100" required>
                        </div>

                        <div class="form-group">
                            <label for="kelas">Kelas</label>
                            <input type="text" id="kelas" name="kelas" class="form-control"
                                value="<?= e($profil['kelas']) ?>" maxlength="30" placeholder="Contoh: IF-1A">
                        </div>

                        <div class="form-group">
                            <label for="no_hp">Nomor WhatsApp</label>
                            <input type="tel" id="no_hp" name="no_hp" class="form-control"
                                value="<?= e($profil['no_hp']) ?>" maxlength="16" placeholder="08xxxxxxxxxx">
                        </div>

                        <div class="form-group full-width">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" class="form-control"
                                value="<?= e($profil['email']) ?>" maxlength="100" placeholder="nama@email.com">
                        </div>

                    </div>

                    <div class="actions">
                        <button type="submit" class="btn-save">Simpan Perubahan</button>
                        <a href="<?= $dashboard ?>" class="btn-cancel">Batal</a>
                    </div>
                </form>

            </div>
        </div>

    </div>

</body>
</html>
