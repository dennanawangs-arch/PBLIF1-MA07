
<?php
require_once __DIR__ . '/guard.php';
session_start();
require_once __DIR__ . '/koneksi.php';

// CEK LOGIN BENDAHARA
if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'Bendahara') {
    header('Location: login.php');
    exit;
}

$pesan = '';
$jenis_pesan = '';

// CEK KONEKSI DATABASE
if (!$db_ok || !$koneksi) {
    die('Koneksi database gagal: ' . htmlspecialchars($db_error));
}

// PROSES SIMPAN DATA
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan'])) {

    $tanggal = $_POST['tanggal'] ?? '';
    $nama = trim($_POST['nama_pengeluaran'] ?? '');
    $nominal = $_POST['nominal'] ?? '';
    $keterangan = trim($_POST['keterangan'] ?? '');

    if ($tanggal == '' || $nama == '' || $nominal == '') {
        $pesan = 'Mohon lengkapi semua data!';
        $jenis_pesan = 'error';

    } elseif (!is_numeric($nominal) || (float)$nominal <= 0 || (float)$nominal != (int)$nominal || (float)$nominal > 2147483647) {
        $pesan = 'Nominal tidak valid!';
        $jenis_pesan = 'error';

    } else {

        $jumlah = (int)$nominal;

        $query = $koneksi->prepare(
            "INSERT INTO pengeluaran
            (tanggal_pengeluaran, nama_pengeluaran, jumlah, keterangan)
            VALUES (?, ?, ?, ?)"
        );

        if ($query) {

            $query->bind_param(
                "ssis",
                $tanggal,
                $nama,
                $jumlah,
                $keterangan
            );

            if ($query->execute()) {
                header('Location: pengeluaran.php?status=berhasil');
                exit;
            } else {
                $pesan = 'Gagal menyimpan data: ' . $query->error;
                $jenis_pesan = 'error';
            }

            $query->close();

        } else {
            $pesan = 'Query gagal: ' . $koneksi->error;
            $jenis_pesan = 'error';
        }
    }
}

// PROSES HAPUS DATA
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus'])) {

    $id = (int)($_POST['id_pengeluaran'] ?? 0);

    $hapus = $koneksi->prepare(
        "DELETE FROM pengeluaran WHERE id_pengeluaran = ?"
    );

    if ($hapus) {
        $hapus->bind_param("i", $id);

        if ($hapus->execute()) {
            header('Location: pengeluaran.php?status=hapus');
            exit;
        } else {
            $pesan = 'Gagal menghapus data: ' . $hapus->error;
            $jenis_pesan = 'error';
        }

        $hapus->close();
    }
}

// NOTIFIKASI
if (isset($_GET['status'])) {

    if ($_GET['status'] === 'berhasil') {
        $pesan = 'Data pengeluaran berhasil disimpan!';
        $jenis_pesan = 'success';
    }

    if ($_GET['status'] === 'hapus') {
        $pesan = 'Data pengeluaran berhasil dihapus!';
        $jenis_pesan = 'success';
    }
}

// AMBIL DATA DARI DATABASE
$data_pengeluaran = $koneksi->query(
    "SELECT * FROM pengeluaran
     ORDER BY tanggal_pengeluaran DESC, id_pengeluaran DESC"
);

if (!$data_pengeluaran) {
    die('Gagal mengambil data: ' . $koneksi->error);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pencatatan Pengeluaran</title>
    <link rel="stylesheet" href="style.css">
<style>
.export-actions{display:flex;gap:10px;flex-wrap:wrap;margin:0 0 18px}
.export-actions a,.export-actions button{display:inline-flex;align-items:center;justify-content:center;padding:10px 16px;border:0;border-radius:8px;background:#17618a;color:#fff;text-decoration:none;font-weight:700;cursor:pointer}
.export-actions .excel{background:#16834a}
@media print{.navbar,.sidebar,.no-print,.pemasukan-form,.pengeluaran-form{display:none!important}body{padding-top:0!important;background:#fff!important}.main-content{margin:0!important;padding:10px!important;width:100%!important}table{width:100%;border-collapse:collapse}th,td{border:1px solid #999!important}}
</style>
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
    <a href="pengeluaran.php" class="active">Pengeluaran</a>
    <a href="cari_transaksi.php">Cari Transaksi</a>
    <a href="laporan.php">Laporan</a>
</aside>

<!-- KONTEN UTAMA -->
<main class="main-content">

    <h2>Pencatatan Pengeluaran</h2>

    <!-- NOTIFIKASI -->
    <?php if ($pesan != ''): ?>
        <div style="
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 5px;
            background: <?= $jenis_pesan == 'success' ? '#d4edda' : '#f8d7da' ?>;
            color: <?= $jenis_pesan == 'success' ? '#155724' : '#721c24' ?>;
        ">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <!-- FORM PENGELUARAN -->
    <form class="pengeluaran-form" method="POST" action="pengeluaran.php">

        <div class="form-group">
            <label>Tanggal</label>
            <input
                type="date"
                name="tanggal"
                required
            >
        </div>

        <div class="form-group">
            <label>Nama Pengeluaran</label>
            <input
                type="text"
                name="nama_pengeluaran"
                placeholder="Contoh: ATK kelas"
                maxlength="100"
                required
            >
        </div>

        <div class="form-group">
            <label>Nominal (Rp)</label>
            <input
                type="number"
                name="nominal"
                placeholder="Masukkan nominal"
                min="1"
                step="1"
                required
            >
        </div>

        <div class="form-group keterangan">
            <label>Keterangan</label>
            <input
                type="text"
                name="keterangan"
                placeholder="Jelaskan keperluan pengeluaran"
            >
        </div>

        <div>
            <button type="submit" name="simpan">
                SIMPAN
            </button>
        </div>

    </form>

    <!-- RIWAYAT PENGELUARAN -->
    <h3>Riwayat Pengeluaran</h3>

    <div class="export-actions no-print">
        <button type="button" onclick="window.print()">Ekspor PDF</button>
        <a href="export_excel.php?data=pengeluaran" class="excel">Ekspor Excel</a>
    </div>

    <div class="table-container">
        <table>

            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Nama Pengeluaran</th>
                    <th>Keterangan</th>
                    <th>Nominal</th>
                    <th class="no-print">Aksi</th>
                </tr>
            </thead>

            <tbody>

                <?php if ($data_pengeluaran->num_rows > 0): ?>

                    <?php while ($row = $data_pengeluaran->fetch_assoc()): ?>

                        <tr>
                            <td>
                                <?= date('d/m/Y', strtotime($row['tanggal_pengeluaran'])) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['nama_pengeluaran']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['keterangan']) ?>
                            </td>

                            <td>
                                Rp <?= number_format($row['jumlah'], 0, ',', '.') ?>
                            </td>

                            <td class="no-print">
                                <form method="POST" action="pengeluaran.php"
                                    onsubmit="return confirm('Yakin ingin menghapus data ini?');">

                                    <input
                                        type="hidden"
                                        name="id_pengeluaran"
                                        value="<?= (int)$row['id_pengeluaran'] ?>"
                                    >

                                    <button
                                        type="submit"
                                        name="hapus"
                                        style="background-color: #dc3545; color: white;"
                                    >
                                        Hapus
                                    </button>

                                </form>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5" style="text-align: center;">
                            Belum ada data pengeluaran.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>
    </div>

</main>

</body>
</html>
