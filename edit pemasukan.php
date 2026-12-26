<?php
require_once __DIR__ . '/guard.php';
session_start();
require_once __DIR__ . '/koneksi.php';

if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'Bendahara') {
    header('Location: login.php');
    exit;
}

if (!$db_ok || !$koneksi) {
    die('Koneksi database tidak tersedia.');
}

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

if ($id <= 0) {
    header('Location: pemasukan.php');
    exit;
}

$pesan = '';

$stmt = $koneksi->prepare("
    SELECT id_pembayaran, id_anggota, id_jenis, tanggal_bayar, jumlah_bayar, keterangan
    FROM pembayaran
    WHERE id_pembayaran = ?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$hasil = $stmt->get_result();
$data = $hasil->fetch_assoc();
$stmt->close();

if (!$data) {
    die('Data pemasukan tidak ditemukan.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    $tanggal = $_POST['tanggal_bayar'] ?? '';
    $id_anggota = (int) ($_POST['id_anggota'] ?? 0);
    $id_jenis = (int) ($_POST['id_jenis'] ?? 0);
    $jumlah = (int) ($_POST['jumlah_bayar'] ?? 0);
    $keterangan = trim($_POST['keterangan'] ?? '');

    if ($tanggal === '' || $id_anggota <= 0 || $id_jenis <= 0 || $jumlah <= 0) {
        $pesan = 'Mohon lengkapi semua data wajib dengan benar.';
    } else {
        $update = $koneksi->prepare("
            UPDATE pembayaran
            SET id_anggota = ?, id_jenis = ?, tanggal_bayar = ?,
                jumlah_bayar = ?, keterangan = ?
            WHERE id_pembayaran = ?
        ");

        $update->bind_param(
            "iisisi",
            $id_anggota,
            $id_jenis,
            $tanggal,
            $jumlah,
            $keterangan,
            $id
        );

        if ($update->execute()) {
            $update->close();
            header('Location: pemasukan.php?status=edit');
            exit;
        } else {
            $pesan = 'Gagal memperbarui data: ' . $update->error;
            $update->close();
        }
    }

    $data['id_anggota'] = $id_anggota;
    $data['id_jenis'] = $id_jenis;
    $data['tanggal_bayar'] = $tanggal;
    $data['jumlah_bayar'] = $jumlah;
    $data['keterangan'] = $keterangan;
}

$anggota = [];
$jenis_iuran = [];

$hasilAnggota = $koneksi->query("SELECT id_anggota, nama FROM anggota ORDER BY nama ASC");
if ($hasilAnggota) {
    while ($row = $hasilAnggota->fetch_assoc()) {
        $anggota[] = $row;
    }
}

$hasilJenis = $koneksi->query("SELECT id_jenis, nama_iuran, nominal FROM jenis_iuran ORDER BY nama_iuran ASC");
if ($hasilJenis) {
    while ($row = $hasilJenis->fetch_assoc()) {
        $jenis_iuran[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Pemasukan</title>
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
    <a href="dashboard_bendahara.php">Dashboard</a>
    <a href="data_anggota.php">Data Anggota</a>
    <a href="jenis_iuran.php">Jenis Iuran</a>
    <a href="pemasukan.php" class="active">Pemasukan</a>
    <a href="pengeluaran.php">Pengeluaran</a>
    <a href="cari_transaksi.php">Cari Transaksi</a>
    <a href="laporan.php">Laporan</a>
</aside>

<main class="main-content">
    <h2>Edit Data Pemasukan</h2>

    <?php if ($pesan !== ''): ?>
        <p style="color: red;"><?= e($pesan) ?></p>
    <?php endif; ?>

    <form class="pemasukan-form" method="POST" action="edit_pemasukan.php">
        <input type="hidden" name="id" value="<?= (int) $id ?>">

        <div class="form-group">
            <label>Tanggal</label>
            <input type="date" name="tanggal_bayar"
                   value="<?= e($data['tanggal_bayar']) ?>" required>
        </div>

        <div class="form-group">
            <label>Nama Anggota</label>
            <select name="id_anggota" required>
                <option value="">Pilih anggota</option>
                <?php foreach ($anggota as $item): ?>
                    <option value="<?= (int) $item['id_anggota'] ?>"
                        <?= (int) $data['id_anggota'] === (int) $item['id_anggota'] ? 'selected' : '' ?>>
                        <?= e($item['nama']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Jenis Iuran</label>
            <select name="id_jenis" id="jenis_iuran" required>
                <option value="">Pilih jenis iuran</option>
                <?php foreach ($jenis_iuran as $item): ?>
                    <option value="<?= (int) $item['id_jenis'] ?>"
                        data-nominal="<?= (int) $item['nominal'] ?>"
                        <?= (int) $data['id_jenis'] === (int) $item['id_jenis'] ? 'selected' : '' ?>>
                        <?= e($item['nama_iuran']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Nominal (Rp)</label>
            <input type="number" name="jumlah_bayar" id="jumlah_bayar"
                   min="1" value="<?= (int) $data['jumlah_bayar'] ?>" required>
        </div>

        <div class="form-group keterangan">
            <label>Keterangan</label>
            <input type="text" name="keterangan"
                   value="<?= e($data['keterangan']) ?>"
                   placeholder="Tambahkan keterangan (opsional)">
        </div>

        <div>
            <button type="submit" name="update" value="1">SIMPAN PERUBAHAN</button>
            <a href="pemasukan.php">Batal</a>
        </div>
    </form>
</main>

<script>
document.getElementById('jenis_iuran').addEventListener('change', function () {
    const pilihan = this.options[this.selectedIndex];
    const nominal = pilihan.getAttribute('data-nominal');

    if (nominal) {
        document.getElementById('jumlah_bayar').value = nominal;
    }
});
</script>

</body>
</html>
