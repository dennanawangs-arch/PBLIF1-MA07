<?php require_once __DIR__ . '/koneksi.php'; ?>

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
    <h1>KAS KELAS</h1>
    <div class="navbar-right">
        BENDAHARA | <a href="profil.php">Profil</a> | <a href="login.php">Keluar</a>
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
            <h1>Rp 2.500.000</h1>
        </div>

        <div class="info-card">
            <p>Total Pengeluaran</p>
            <h1>Rp 750.000</h1>
        </div>

        <div class="info-card">
            <p>Saldo Kas</p>
            <h1>Rp 1.750.000</h1>
        </div>

        <div class="info-card">
            <p>Jumlah Anggota</p>
            <h1>30 orang</h1>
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
                <tr>
                    <td>10/10/2026</td>
                    <td>Pembayaran iuran</td>
                    <td>Pemasukan</td>
                    <td>Rp 50.000</td>
                </tr>

                <tr>
                    <td>09/10/2026</td>
                    <td>Pembelian perlengkapan</td>
                    <td>Pengeluaran</td>
                    <td>Rp 100.000</td>
                </tr>
            </tbody>
        </table>
    </div>

</main>
</body>
</html>

