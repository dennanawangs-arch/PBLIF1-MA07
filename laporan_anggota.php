<?php
require_once __DIR__ . '/guard.php';
session_start();
require_once __DIR__ . '/koneksi.php';

if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'Anggota') {
    header('Location: login.php');
    exit;
}

// LAPORAN KEUANGAN KELAS (hanya dibaca, sama sumbernya dengan laporan Bendahara)
$kas_masuk = 0;
$kas_keluar = 0;
$transaksi_kas = [];
$laporan_gagal = !($db_ok && $koneksi);

if (!$laporan_gagal) {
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
               CONCAT_WS(' - ', pg.nama_pengeluaran, pg.keterangan) AS keterangan,
               'Pengeluaran' AS jenis,
               pg.jumlah AS nominal
        FROM pengeluaran pg

        ORDER BY tanggal DESC
    ");
    if ($hasil) {
        while ($row = $hasil->fetch_assoc()) {
            $transaksi_kas[] = $row;
            if ($row['jenis'] === 'Pemasukan') {
                $kas_masuk += (int)$row['nominal'];
            } else {
                $kas_keluar += (int)$row['nominal'];
            }
        }
    } else {
        $laporan_gagal = true;
    }
}
$saldo_kas = $kas_masuk - $kas_keluar;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Keuangan</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="navbar">
    <a class="brand" href="#"><img src="assets/logo-polibatam.webp" alt="Politeknik Negeri Batam"><span>KAS KELAS</span></a>
    <div class="navbar-right">
        ANGGOTA | <?= e($_SESSION['nama'] ?? 'Anggota') ?> | <a href="logout.php">Keluar</a>
    </div>
</header>

<aside class="sidebar">
    <a href="dashboard_anggota.php">Dashboard</a>
    <a href="laporan_anggota.php" class="active">Laporan</a>
    <a href="profil.php">Profil</a>
</aside>

<main class="main-content">

    <h2>Laporan Keuangan</h2>

    <?php if ($laporan_gagal): ?>
        <p style="color:#dc2626;">Laporan keuangan belum bisa dimuat.</p>
    <?php else: ?>
        <div class="card-container anggota">
            <div class="info-card">
                <p>Total Pemasukan</p>
                <h1><?= rupiah($kas_masuk) ?></h1>
            </div>
            <div class="info-card">
                <p>Total Pengeluaran</p>
                <h1><?= rupiah($kas_keluar) ?></h1>
            </div>
            <div class="info-card">
                <p>Saldo Kas</p>
                <h1 style="color:<?= $saldo_kas < 0 ? '#dc3545' : '#198754' ?>;"><?= rupiah($saldo_kas) ?></h1>
            </div>
        </div>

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
                    <?php foreach ($transaksi_kas as $t): ?>
                        <tr>
                            <td><?= e(date('d/m/Y', strtotime($t['tanggal']))) ?></td>
                            <td><?= e($t['keterangan']) ?></td>
                            <td><?= e($t['jenis']) ?></td>
                            <td><?= rupiah($t['nominal']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$transaksi_kas): ?>
                        <tr><td colspan="4">Belum ada transaksi.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

</main>
</body>
</html>
