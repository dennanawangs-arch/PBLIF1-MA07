<?php
require_once __DIR__ . '/guard.php';
session_start();
require_once __DIR__ . '/koneksi.php';
if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'Bendahara') {
    header('Location: login.php');
    exit;
}

// AMBIL DATA DASHBOARD DARI DATABASE
$total_pemasukan = 0;
$total_pengeluaran = 0;
$jumlah_anggota = 0;
$transaksi = [];

if ($db_ok && $koneksi) {
    $hasil = $koneksi->query("SELECT SUM(jumlah_bayar) AS total FROM pembayaran");
    if ($hasil) {
        $row = $hasil->fetch_assoc();
        $total_pemasukan = (int)($row['total'] ?? 0);
    }

    $hasil = $koneksi->query("SELECT SUM(jumlah) AS total FROM pengeluaran");
    if ($hasil) {
        $row = $hasil->fetch_assoc();
        $total_pengeluaran = (int)($row['total'] ?? 0);
    }

    $hasil = $koneksi->query("SELECT COUNT(*) AS total FROM anggota");
    if ($hasil) {
        $row = $hasil->fetch_assoc();
        $jumlah_anggota = (int)($row['total'] ?? 0);
    }

    $hasil = $koneksi->query("
        SELECT p.tanggal_bayar AS tanggal,
               CONCAT(a.nama, ' - ', ji.nama_iuran) AS keterangan,
               'Pemasukan' AS jenis,
               p.jumlah_bayar AS nominal
        FROM pembayaran p
        INNER JOIN anggota a ON p.id_anggota = a.id_anggota
        INNER JOIN jenis_iuran ji ON p.id_jenis = ji.id_jenis

        UNION ALL

        SELECT pg.tanggal_pengeluaran AS tanggal,
               pg.nama_pengeluaran AS keterangan,
               'Pengeluaran' AS jenis,
               pg.jumlah AS nominal
        FROM pengeluaran pg

        ORDER BY tanggal DESC
        LIMIT 5
    ");
    if ($hasil) {
        while ($row = $hasil->fetch_assoc()) {
            $transaksi[] = $row;
        }
    }
}

$saldo = $total_pemasukan - $total_pengeluaran;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Bendahara</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="navbar">
    <a class="brand" href="#"><img src="assets/logo-polibatam.webp" alt="Politeknik Negeri Batam"><span>KAS KELAS</span></a>
    <div class="navbar-right">
        BENDAHARA | <a href="profil.php">Profil</a> | <a href="logout.php">Keluar</a>
    </div>
</header>

<aside class="sidebar">
    <a href="dashboard_bendahara.php" class="active">Dashboard</a>
    <a href="data_anggota.php">Data Anggota</a>
    <a href="jenis_iuran.php">Jenis Iuran</a>
    <a href="pemasukan.php">Pemasukan</a>
    <a href="pengeluaran.php">Pengeluaran</a>
    <a href="cari_transaksi.php">Cari Transaksi</a>
    <a href="laporan.php">Laporan</a>
</aside>

<main class="main-content">

    <h2>Dashboard Bendahara</h2>

    <div class="card-container">

        <div class="info-card">
            <p>Total Pemasukan</p>
            <h1><?= rupiah($total_pemasukan) ?></h1>
        </div>

        <div class="info-card">
            <p>Total Pengeluaran</p>
            <h1><?= rupiah($total_pengeluaran) ?></h1>
        </div>

        <div class="info-card">
            <p>Saldo Kas</p>
            <h1><?= rupiah($saldo) ?></h1>
        </div>

        <div class="info-card">
            <p>Jumlah Anggota</p>
            <h1><?= $jumlah_anggota ?> orang</h1>
        </div>

    </div>

    <h3>Transaksi Terbaru</h3>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Keterangan</th>
                    <th>Jenis</th>
                    <th>Nominal</th>
                </tr>
            </thead>

            <tbody>
                <?php if (count($transaksi) > 0): ?>
                    <?php foreach ($transaksi as $t): ?>
                        <tr>
                            <td><?= e(date('d/m/Y', strtotime($t['tanggal']))) ?></td>
                            <td><?= e($t['keterangan']) ?></td>
                            <td><?= e($t['jenis']) ?></td>
                            <td><?= rupiah($t['nominal']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4">Belum ada transaksi.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</main>
</body>
</html>
