<?php require_once __DIR__ . '/koneksi.php'; ?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pencatatan Pengeluaran</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<!-- NAVBAR -->
<header class="navbar">
    <h1>KAS KELAS</h1>

    <div class="navbar-right">
        BENDAHARA |
        <a href="profil.php">Profil</a> |
        <a href="login.php">Keluar</a>
    </div>
</header>

<!-- SIDEBAR -->
<aside class="sidebar">
    <a href="dashboard_bendahara.php">Dashboard</a>
    <a href="data_anggota.php">Data Anggota</a>
    <a href="jenis_iuran.php">Jenis Iuran</a>
    <a href="pemasukan.php">Pemasukan</a>
    <a href="pengeluaran.php" class="active">Pengeluaran</a>
    <a href="cari_transaksi.php">Cari Transaksi</a>
    <a href="laporan.php">Laporan</a>
</aside>

<!-- KONTEN UTAMA -->
<main class="main-content">

    <h2>Pencatatan Pengeluaran</h2>

    <!-- FORM PENGELUARAN -->
    <form class="pengeluaran-form">

        <div class="form-group">
            <label>Tanggal</label>
            <input type="date" name="tanggal" required>
        </div>

        <div class="form-group">
            <label>Nama Pengeluaran</label>
            <input type="text"
                   name="nama_pengeluaran"
                   placeholder="Contoh: ATK kelas"
                   required>
        </div>

        <div class="form-group">
            <label>Nominal (Rp)</label>
            <input type="number"
                   name="nominal"
                   placeholder="Masukkan nominal"
                   required>
        </div>

        <div class="form-group keterangan">
            <label>Keterangan</label>
            <input type="text"
                   name="keterangan"
                   placeholder="Jelaskan keperluan pengeluaran">
        </div>

        <div>
            <button type="button">SIMPAN</button>
        </div>

    </form>

    <!-- RIWAYAT PENGELUARAN -->
    <h3>Riwayat Pengeluaran</h3>

    <div class="table-container">
        <table>

            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Nama Pengeluaran</th>
                    <th>Keterangan</th>
                    <th>Nominal</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                <tr>
                    <td>09/10/2026</td>
                    <td>Alat tulis</td>
                    <td>Kebutuhan kelas</td>
                    <td>Rp 100.000</td>
                    <td>Edit | Hapus</td>
                </tr>

                <tr>
                    <td>04/10/2026</td>
                    <td>Kebersihan</td>
                    <td>Perlengkapan kelas</td>
                    <td>Rp 75.000</td>
                    <td>Edit | Hapus</td>
                </tr>
            </tbody>

        </table>
    </div>

</main>

</body>
</html>
