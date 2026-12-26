
<?php
require_once __DIR__ . '/guard.php';
session_start();
require_once __DIR__ . '/koneksi.php';

if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'Bendahara') {
    header('Location: login.php');
    exit;
}

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

if (!$db_ok || !$koneksi) {
    die('Koneksi database gagal.');
}

if ($id <= 0) {
    die('ID jenis iuran tidak valid.');
}

// Ambil data jenis iuran
$stmt = mysqli_prepare(
    $koneksi,
    "SELECT * FROM jenis_iuran WHERE id_jenis = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$hasil = mysqli_stmt_get_result($stmt);
$iuran = mysqli_fetch_assoc($hasil);

if (!$iuran) {
    die('Data jenis iuran tidak ditemukan.');
}

$error = '';

// Proses update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nama_iuran = trim($_POST['nama_iuran'] ?? '');
    $nominal = (int)($_POST['nominal'] ?? 0);
    $keterangan = trim($_POST['keterangan'] ?? '');

    if ($nama_iuran === '' || $nominal <= 0) {
        $error = 'Nama iuran dan nominal wajib diisi!';
    } else {

        $update = mysqli_prepare(
            $koneksi,
            "UPDATE jenis_iuran
             SET nama_iuran = ?, nominal = ?, keterangan = ?
             WHERE id_jenis = ?"
        );

        mysqli_stmt_bind_param(
            $update,
            "sisi",
            $nama_iuran,
            $nominal,
            $keterangan,
            $id
        );

        if (mysqli_stmt_execute($update)) {
            header('Location: jenis_iuran.php?status=edit');
            exit;
        } else {
            $error = 'Gagal memperbarui jenis iuran!';
        }
    }

    $iuran['nama_iuran'] = $nama_iuran;
    $iuran['nominal'] = $nominal;
    $iuran['keterangan'] = $keterangan;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Jenis Iuran</title>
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
    <a href="data_anggota.php">Data Anggota</a>
    <a href="jenis_iuran.php" class="active">Jenis Iuran</a>
    <a href="pemasukan.php">Pemasukan</a>
    <a href="pengeluaran.php">Pengeluaran</a>
    <a href="cari_transaksi.php">Cari Transaksi</a>
    <a href="laporan.php">Laporan</a>
</aside>

<main class="main-content">

    <h2>Edit Jenis Iuran</h2>

    <?php if ($error !== ''): ?>
        <p style="color:red; margin-bottom:20px;">
            <?= e($error) ?>
        </p>
    <?php endif; ?>

    <div class="table-container">

        <form method="POST" action="edit_jenis_iuran.php">

            <input type="hidden" name="id" value="<?= $id ?>">

            <div class="form-group" style="margin-bottom:20px;">
                <label>Nama Jenis Iuran</label>
                <input type="text"
                       name="nama_iuran"
                       value="<?= e($iuran['nama_iuran']) ?>"
                       required>
            </div>

            <div class="form-group" style="margin-bottom:20px;">
                <label>Nominal (Rp)</label>
                <input type="number"
                       name="nominal"
                       min="1"
                       value="<?= e($iuran['nominal']) ?>"
                       required>
            </div>

            <div class="form-group" style="margin-bottom:20px;">
                <label>Keterangan</label>
                <input type="text"
                       name="keterangan"
                       value="<?= e($iuran['keterangan']) ?>">
            </div>

            <button type="submit">Simpan Perubahan</button>

            <a href="jenis_iuran.php"
               style="margin-left:10px; color:#3169df; text-decoration:none;">
                Batal
            </a>

        </form>

    </div>

</main>

</body>
</html>
