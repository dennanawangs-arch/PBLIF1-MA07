<?php require_once __DIR__ . '/koneksi.php'; ?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Anggota</title>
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
    <a href="dashboard_bendahara.php">Dashboard</a>
    <a href="data_anggota.php" class="active">Data Anggota</a>
    <a href="jenis_iuran.php">Jenis Iuran</a>
    <a href="pemasukan.php">Pemasukan</a>
    <a href="pengeluaran.php">Pengeluaran</a>
    <a href="cari_transaksi.php">Cari Transaksi</a>
    <a href="laporan.php">Laporan</a>
</aside>

<main class="main-content">

    <h2>Data Anggota</h2>

    <div class="search-area">

        <div class="search-box form-group">
            <label>Cari anggota</label>
            <input type="text" placeholder="Cari nama atau NIM">
        </div>

        <button type="button">+ Tambah Anggota</button>

    </div>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>NIM</th>
                    <th>Nama Anggota</th>
                    <th>Kelas</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                <tr>
                    <td>2301001</td>
                    <td>Andi Pratama</td>
                    <td>IF-1A</td>
                    <td>Aktif</td>
                    <td>Edit | Hapus</td>
                </tr>

                <tr>
                    <td>2301002</td>
                    <td>Bunga Lestari</td>
                    <td>IF-1A</td>
                    <td>Aktif</td>
                    <td>Edit | Hapus</td>
                </tr>

                <tr>
                    <td>2301003</td>
                    <td>Citra Ayu</td>
                    <td>IF-1A</td>
                    <td>Aktif</td>
                    <td>Edit | Hapus</td>
                </tr>

                <tr>
                    <td>2301004</td>
                    <td>Dimas Putra</td>
                    <td>IF-1A</td>
                    <td>Aktif</td>
                    <td>Edit | Hapus</td>
                </tr>
            </tbody>
        </table>
    </div>

</main>
</body>
</html>
