
<?php
require_once __DIR__ . '/guard.php';
session_start();
require_once __DIR__ . '/koneksi.php';

// CEK LOGIN BENDAHARA
if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'Bendahara') {
    header('Location: login.php');
    exit;
}

// CEK KONEKSI
if (!$db_ok || !$koneksi) {
    die('Koneksi database gagal: ' . htmlspecialchars($db_error));
}

// AMBIL FILTER PENCARIAN
$keyword = trim($_GET['keyword'] ?? '');
$tanggal_awal = $_GET['tanggal_awal'] ?? '';
$tanggal_akhir = $_GET['tanggal_akhir'] ?? '';

// VALIDASI TANGGAL
if ($tanggal_awal !== '' &&
    (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal_awal) ||
    !checkdate((int)substr($tanggal_awal, 5, 2), (int)substr($tanggal_awal, 8, 2), (int)substr($tanggal_awal, 0, 4)))) {
    $tanggal_awal = '';
}

if ($tanggal_akhir !== '' &&
    (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal_akhir) ||
    !checkdate((int)substr($tanggal_akhir, 5, 2), (int)substr($tanggal_akhir, 8, 2), (int)substr($tanggal_akhir, 0, 4)))) {
    $tanggal_akhir = '';
}

// ESCAPE INPUT PENCARIAN
$cari = $koneksi->real_escape_string($keyword);
$awal = $koneksi->real_escape_string($tanggal_awal);
$akhir = $koneksi->real_escape_string($tanggal_akhir);

// FILTER PEMASUKAN
$filter_pemasukan = " WHERE 1=1 ";

if ($keyword !== '') {
    $filter_pemasukan .= "
        AND (
            a.nama LIKE '%$cari%'
            OR a.nim LIKE '%$cari%'
            OR p.keterangan LIKE '%$cari%'
            OR ji.nama_iuran LIKE '%$cari%'
        )
    ";
}

if ($tanggal_awal !== '') {
    $filter_pemasukan .= " AND p.tanggal_bayar >= '$awal' ";
}

if ($tanggal_akhir !== '') {
    $filter_pemasukan .= " AND p.tanggal_bayar <= '$akhir' ";
}

// FILTER PENGELUARAN
$filter_pengeluaran = " WHERE 1=1 ";

if ($keyword !== '') {
    $filter_pengeluaran .= "
        AND (
            pg.nama_pengeluaran LIKE '%$cari%'
            OR pg.keterangan LIKE '%$cari%'
        )
    ";
}

if ($tanggal_awal !== '') {
    $filter_pengeluaran .= " AND pg.tanggal_pengeluaran >= '$awal' ";
}

if ($tanggal_akhir !== '') {
    $filter_pengeluaran .= " AND pg.tanggal_pengeluaran <= '$akhir' ";
}

// GABUNGKAN PEMASUKAN DAN PENGELUARAN
$sql = "
    SELECT
        p.tanggal_bayar AS tanggal,
        CONCAT(a.nama, ' - ', ji.nama_iuran) AS nama_keterangan,
        'Pemasukan' AS jenis_transaksi,
        p.jumlah_bayar AS nominal
    FROM pembayaran p
    INNER JOIN anggota a
        ON p.id_anggota = a.id_anggota
    INNER JOIN jenis_iuran ji
        ON p.id_jenis = ji.id_jenis
    $filter_pemasukan

    UNION ALL

    SELECT
        pg.tanggal_pengeluaran AS tanggal,
        CONCAT(pg.nama_pengeluaran, ' - ', pg.keterangan) AS nama_keterangan,
        'Pengeluaran' AS jenis_transaksi,
        pg.jumlah AS nominal
    FROM pengeluaran pg
    $filter_pengeluaran

    ORDER BY tanggal DESC
";

$hasil = $koneksi->query($sql);

if (!$hasil) {
    die('Gagal mencari transaksi: ' . htmlspecialchars($koneksi->error));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cari Transaksi</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<!-- NAVBAR -->
<header class="navbar">
    <a class="brand" href="#"><img src="assets/logo-polibatam.webp" alt="Politeknik Negeri Batam"><span>KAS KELAS</span></a>

    <div class="navbar-right">
        BENDAHARA |
        <a href="profil.php">Profil</a> |
        <a href="logout.php">Keluar</a>
    </div>
</header>

<!-- SIDEBAR -->
<aside class="sidebar">
    <a href="dashboard_bendahara.php">Dashboard</a>
    <a href="data_anggota.php">Data Anggota</a>
    <a href="jenis_iuran.php">Jenis Iuran</a>
    <a href="pemasukan.php">Pemasukan</a>
    <a href="pengeluaran.php">Pengeluaran</a>
    <a href="cari_transaksi.php" class="active">Cari Transaksi</a>
    <a href="laporan.php">Laporan</a>
</aside>

<!-- KONTEN UTAMA -->
<main class="main-content">

    <h2>Cari Transaksi</h2>

    <!-- FORM PENCARIAN -->
    <form class="pencarian-form"
          method="GET"
          action="cari_transaksi.php">

        <div class="form-group">
            <label>Kata kunci</label>
            <input
                type="text"
                name="keyword"
                placeholder="Nama anggota atau keterangan"
                value="<?= htmlspecialchars($keyword) ?>"
            >
        </div>

        <div class="form-group">
            <label>Dari tanggal</label>
            <input
                type="date"
                name="tanggal_awal"
                value="<?= htmlspecialchars($tanggal_awal) ?>"
            >
        </div>

        <div class="form-group">
            <label>Sampai tanggal</label>
            <input
                type="date"
                name="tanggal_akhir"
                value="<?= htmlspecialchars($tanggal_akhir) ?>"
            >
        </div>

        <!-- TOMBOL -->
        <div class="pencarian-button">

            <button type="submit">
                CARI
            </button>

            <button
                type="button"
                class="btn-reset"
                onclick="window.location.href='cari_transaksi.php'">
                RESET
            </button>

        </div>

    </form>

    <!-- HASIL PENCARIAN -->
    <h3>Hasil Pencarian</h3>

    <p>
        Total transaksi ditemukan:
        <strong><?= $hasil->num_rows ?></strong>
    </p>

    <div class="table-container">
        <table>

            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Nama / Keterangan</th>
                    <th>Jenis Transaksi</th>
                    <th>Nominal</th>
                </tr>
            </thead>

            <tbody>

                <?php if ($hasil->num_rows > 0): ?>

                    <?php while ($row = $hasil->fetch_assoc()): ?>

                        <tr>

                            <td>
                                <?= date('d/m/Y', strtotime($row['tanggal'])) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['nama_keterangan']) ?>
                            </td>

                            <td>
                                <?php if ($row['jenis_transaksi'] === 'Pemasukan'): ?>
                                    <span style="color: green; font-weight: bold;">
                                        Pemasukan
                                    </span>
                                <?php else: ?>
                                    <span style="color: red; font-weight: bold;">
                                        Pengeluaran
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td>
                                Rp <?= number_format($row['nominal'], 0, ',', '.') ?>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="4" style="text-align: center;">
                            Tidak ada transaksi yang ditemukan.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>
    </div>

</main>

</body>
</html>
