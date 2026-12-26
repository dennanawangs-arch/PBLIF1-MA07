
<?php
require_once __DIR__ . '/guard.php';
session_start();
require_once __DIR__ . '/koneksi.php';

if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'Bendahara') {
    header('Location: login.php');
    exit;
}

if (!$db_ok || !$koneksi) {
    die('Koneksi database gagal: ' . e($db_error));
}

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

if ($id <= 0) {
    die('ID anggota tidak valid.');
}

// Mengambil data anggota
$stmt = mysqli_prepare(
    $koneksi,
    "SELECT * FROM anggota WHERE id_anggota = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$hasil = mysqli_stmt_get_result($stmt);
$anggota = mysqli_fetch_assoc($hasil);

if (!$anggota) {
    die('Data anggota tidak ditemukan.');
}

$error = '';

// Proses menyimpan perubahan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nim = trim($_POST['nim'] ?? '');
    $nama = trim($_POST['nama'] ?? '');
    $jenis_kelamin = $_POST['jenis_kelamin'] ?? '';
    $no_hp = trim($_POST['no_hp'] ?? '');

    if ($nim === '' || $nama === '' || $jenis_kelamin === '' || $no_hp === '') {
        $error = 'Semua data wajib diisi!';
    } elseif (!in_array($jenis_kelamin, ['L', 'P'], true)) {
        $error = 'Jenis kelamin tidak valid!';
    } else {

        // Memeriksa NIM duplikat
        $cek = mysqli_prepare(
            $koneksi,
            "SELECT id_anggota FROM anggota
             WHERE nim = ? AND id_anggota != ?"
        );

        mysqli_stmt_bind_param($cek, "si", $nim, $id);
        mysqli_stmt_execute($cek);

        $hasil_cek = mysqli_stmt_get_result($cek);

        if (mysqli_num_rows($hasil_cek) > 0) {
            $error = 'NIM sudah digunakan anggota lain!';
        } else {

            $update = mysqli_prepare(
                $koneksi,
                "UPDATE anggota
                 SET nim = ?, nama = ?, jenis_kelamin = ?, no_hp = ?
                 WHERE id_anggota = ?"
            );

            mysqli_stmt_bind_param(
                $update,
                "ssssi",
                $nim,
                $nama,
                $jenis_kelamin,
                $no_hp,
                $id
            );

            if (mysqli_stmt_execute($update)) {
                // Samakan nama akun login (NIM lama) dengan data anggota
                $akun = mysqli_prepare($koneksi, "UPDATE `user` SET nama = ? WHERE nim = ?");
                mysqli_stmt_bind_param($akun, "ss", $nama, $anggota['nim']);
                mysqli_stmt_execute($akun);

                header('Location: data_anggota.php');
                exit;
            } else {
                $error = 'Gagal mengubah data anggota!';
            }
        }
    }

    $anggota['nim'] = $nim;
    $anggota['nama'] = $nama;
    $anggota['jenis_kelamin'] = $jenis_kelamin;
    $anggota['no_hp'] = $no_hp;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Anggota - Kas Kelas</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="navbar">
    <a class="brand" href="#"><img src="assets/logo-polibatam.webp" alt="Politeknik Negeri Batam"><span>KAS KELAS</span></a>
    <div class="navbar-right">
        BENDAHARA |
        <a href="profil.php">Profil</a> |
        <a href="logout.php">Keluar</a>
    </div>
</header>

<aside class="sidebar">
    <a href="dashboard_bendahara.php">Dashboard</a>
    <a href="data_anggota.php" class="active">Data Anggota</a>
    <a href="jenis_iuran.php">Jenis Iuran</a>
    <a href="pemasukan.php">Pemasukan</a>
    <a href="pengeluaran.php">Pengeluaran</a>
    <a href="cari_transaksi.php">Cari Transaksi</a>
    <a href="laporan.php">Laporan</a>
</aside>

<main class="main-content">

    <h2>Edit Anggota</h2>

    <?php if ($error !== ''): ?>
        <p style="color:red;"><?= e($error) ?></p>
    <?php endif; ?>

    <div class="table-container">

        <form method="POST" action="edit_anggota.php">

            <input type="hidden" name="id" value="<?= $id ?>">

            <div class="form-group">
                <label>NIM</label>
                <input type="text" name="nim"
                    value="<?= e($anggota['nim']) ?>" required>
            </div>

            <div class="form-group">
                <label>Nama Anggota</label>
                <input type="text" name="nama"
                    value="<?= e($anggota['nama']) ?>" required>
            </div>

            <div class="form-group">
                <label>Jenis Kelamin</label>
                <select name="jenis_kelamin" required>
                    <option value="">-- Pilih Jenis Kelamin --</option>
                    <option value="L" <?= $anggota['jenis_kelamin'] === 'L' ? 'selected' : '' ?>>
                        Laki-laki
                    </option>
                    <option value="P" <?= $anggota['jenis_kelamin'] === 'P' ? 'selected' : '' ?>>
                        Perempuan
                    </option>
                </select>
            </div>

            <div class="form-group">
                <label>No. HP</label>
                <input type="text" name="no_hp"
                    value="<?= e($anggota['no_hp']) ?>" required>
            </div>

            <button type="submit">Simpan Perubahan</button>
            <a href="data_anggota.php">Batal</a>

        </form>

    </div>

</main>

</body>
</html>
