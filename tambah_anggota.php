
<?php
require_once __DIR__ . '/guard.php';
session_start();
require_once __DIR__ . '/koneksi.php';

// Cek hak akses bendahara
if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'Bendahara') {
    header('Location: login.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nim = trim($_POST['nim'] ?? '');
    $nama = trim($_POST['nama'] ?? '');
    $jenis_kelamin = $_POST['jenis_kelamin'] ?? '';
    $no_hp = trim($_POST['no_hp'] ?? '');

    if ($nim === '' || $nama === '' || $jenis_kelamin === '' || $no_hp === '') {
        $error = 'Semua data wajib diisi!';
    } elseif (!in_array($jenis_kelamin, ['L', 'P'], true)) {
        $error = 'Jenis kelamin tidak valid!';
    } elseif (!$db_ok || !$koneksi) {
        $error = 'Koneksi database gagal: ' . $db_error;
    } else {

        // Cek NIM agar tidak duplikat
        $cek = mysqli_prepare(
            $koneksi,
            "SELECT id_anggota FROM anggota WHERE nim = ?"
        );

        mysqli_stmt_bind_param($cek, "s", $nim);
        mysqli_stmt_execute($cek);
        $hasil_cek = mysqli_stmt_get_result($cek);

        if (mysqli_num_rows($hasil_cek) > 0) {
            $error = 'NIM sudah terdaftar!';
        } else {

            // Simpan data anggota
            $stmt = mysqli_prepare(
                $koneksi,
                "INSERT INTO anggota (nim, nama, jenis_kelamin, no_hp)
                 VALUES (?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "ssss",
                $nim,
                $nama,
                $jenis_kelamin,
                $no_hp
            );

            if (mysqli_stmt_execute($stmt)) {
                header('Location: data_anggota.php');
                exit;
            } else {
                $error = 'Gagal menyimpan data: ' . mysqli_error($koneksi);
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Anggota - Kas Kelas</title>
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

    <h2>Tambah Anggota</h2>

    <?php if ($error !== ''): ?>
        <p style="color:red;">
            <?= e($error) ?>
        </p>
    <?php endif; ?>

    <div class="table-container">

        <form action="tambah_anggota.php" method="POST">

            <div class="form-group">
                <label>NIM</label>
                <input type="text" name="nim"
                    value="<?= e($_POST['nim'] ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label>Nama Anggota</label>
                <input type="text" name="nama"
                    value="<?= e($_POST['nama'] ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label>Jenis Kelamin</label>
                <select name="jenis_kelamin" required>
                    <option value="">-- Pilih Jenis Kelamin --</option>
                    <option value="L">Laki-laki</option>
                    <option value="P">Perempuan</option>
                </select>
            </div>

            <div class="form-group">
                <label>No. HP</label>
                <input type="text" name="no_hp"
                    value="<?= e($_POST['no_hp'] ?? '') ?>" required>
            </div>

            <button type="submit">Simpan Anggota</button>
            <a href="data_anggota.php">Kembali</a>

        </form>

    </div>

</main>

</body>
</html>
