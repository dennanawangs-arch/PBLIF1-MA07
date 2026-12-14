<?php require_once __DIR__ . '/koneksi.php'; ?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Anggota</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="navbar">
    <h1>KAS KELAS</h1>
    <div class="navbar-right">
        ANGGOTA | <a href="profil.php">Profil</a> | <a href="login.php">Keluar</a>
    </div>
</header>

<aside class="sidebar">
    <a href="dashboard_anggota.php" class="active">Dashboard</a>
    <a href="data_anggota.php">Data Anggota</a>
    <a href="jenis_iuran.php">Jenis Iuran</a>
    <a href="pemasukan.php">Pemasukan</a>
    <a href="pengeluaran.php">Pengeluaran</a>
    <a href="cari_transaksi.php">Cari Transaksi</a>
    <a href="laporan.php">Laporan</a>
</aside>

<main class="main-content">

    <h2>Dashboard Anggota</h2>

    <div class="card-container anggota">

        <div class="info-card">
            <p>Total Iuran</p>
            <h1>Rp 150.000</h1>
        </div>

        <div class="info-card">
            <p>Sudah Dibayar</p>
            <h1>3 tagihan</h1>
        </div>

        <div class="info-card">
            <p>Belum Dibayar</p>
            <h1>1 tagihan</h1>
        </div>

    </div>

    <h3>Riwayat Pembayaran Terbaru</h3>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Jenis Iuran</th>
                    <th>Nominal</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>
                <tr>
                    <td>05/10/2026</td>
                    <td>Iuran Bulanan</td>
                    <td>Rp 50.000</td>
                    <td>Lunas</td>
                </tr>

                <tr>
                    <td>05/09/2026</td>
                    <td>Iuran Bulanan</td>
                    <td>Rp 50.000</td>
                    <td>Lunas</td>
                </tr>

                <tr>
                    <td>12/08/2026</td>
                    <td>Iuran Kegiatan</td>
                    <td>Rp 50.000</td>
                    <td>Lunas</td>
                </tr>

                <tr>
                    <td>-</td>
                    <td>Iuran Bulanan</td>
                    <td>Rp 50.000</td>
                    <td>Belum bayar</td>
                </tr>
            </tbody>
        </table>
    </div>

</main>
</body>
</html>
