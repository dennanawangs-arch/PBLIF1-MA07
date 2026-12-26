<?php
require_once __DIR__ . '/guard.php';
session_start();
require_once __DIR__ . '/koneksi.php';

if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'Bendahara') {
    header('Location: login.php');
    exit;
}

$pesan = '';
$status = $_GET['status'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan'])) {
    $tanggal = $_POST['tanggal_bayar'] ?? '';
    $id_anggota = (int) ($_POST['id_anggota'] ?? 0);
    $id_jenis = (int) ($_POST['id_jenis'] ?? 0);
    $jumlah = (int) ($_POST['jumlah_bayar'] ?? 0);
    $keterangan = trim($_POST['keterangan'] ?? '');

    if (!$db_ok || !$koneksi) {
        $pesan = 'Koneksi database tidak tersedia.';
    } elseif ($tanggal === '' || $id_anggota <= 0 || $id_jenis <= 0 || $jumlah <= 0) {
        $pesan = 'Mohon lengkapi tanggal, anggota, jenis iuran, dan nominal dengan benar.';
    } else {
        $stmt = $koneksi->prepare(
            "INSERT INTO pembayaran (id_anggota, id_jenis, tanggal_bayar, jumlah_bayar, keterangan)
             VALUES (?, ?, ?, ?, ?)"
        );

        if ($stmt) {
            $stmt->bind_param("iisis", $id_anggota, $id_jenis, $tanggal, $jumlah, $keterangan);

            if ($stmt->execute()) {
                header('Location: pemasukan.php?status=tambah');
                exit;
            } else {
                $pesan = 'Gagal menyimpan pemasukan: ' . $stmt->error;
            }
            $stmt->close();
       } else {
    $pesan = 'Error SQL: ' . $koneksi->error;
}
    }
}

$anggota = [];
$jenis_iuran = [];
$riwayat = [];

if ($db_ok && $koneksi) {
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

    $hasilRiwayat = $koneksi->query("
        SELECT p.id_pembayaran, p.tanggal_bayar, p.jumlah_bayar,
               p.keterangan, a.nama, j.nama_iuran
        FROM pembayaran p
        INNER JOIN anggota a ON p.id_anggota = a.id_anggota
        INNER JOIN jenis_iuran j ON p.id_jenis = j.id_jenis
        ORDER BY p.tanggal_bayar DESC, p.id_pembayaran DESC
    ");

    if ($hasilRiwayat) {
        while ($row = $hasilRiwayat->fetch_assoc()) {
            $riwayat[] = $row;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pencatatan Pemasukan</title>
    <link rel="stylesheet" href="style.css">
<style>
.export-actions{display:flex;gap:10px;flex-wrap:wrap;margin:0 0 18px}
.export-actions a,.export-actions button{display:inline-flex;align-items:center;justify-content:center;padding:10px 16px;border:0;border-radius:8px;background:#17618a;color:#fff;text-decoration:none;font-weight:700;cursor:pointer}
.export-actions .excel{background:#16834a}
@media print{.navbar,.sidebar,.no-print,.pemasukan-form,.pengeluaran-form{display:none!important}body{padding-top:0!important;background:#fff!important}.main-content{margin:0!important;padding:10px!important;width:100%!important}table{width:100%;border-collapse:collapse}th,td{border:1px solid #999!important}}
</style>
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

    <h2>Pencatatan Pemasukan</h2>

    <?php if ($status === 'tambah'): ?>
        <p style="color: green;">Pemasukan berhasil disimpan.</p>
    <?php elseif ($status === 'edit'): ?>
        <p style="color: green;">Data pemasukan berhasil diperbarui.</p>
    <?php elseif ($status === 'hapus'): ?>
        <p style="color: green;">Data pemasukan berhasil dihapus.</p>
    <?php endif; ?>

    <?php if ($pesan !== ''): ?>
        <p style="color: red;"><?= e($pesan) ?></p>
    <?php endif; ?>

    <form class="pemasukan-form" method="POST" action="pemasukan.php">

        <div class="form-group">
            <label>Tanggal</label>
            <input type="date" name="tanggal_bayar" value="<?= e(date('Y-m-d')) ?>" required>
        </div>

        <div class="form-group">
            <label>Nama Anggota</label>
            <select name="id_anggota" required>
                <option value="">Pilih anggota</option>
                <?php foreach ($anggota as $item): ?>
                    <option value="<?= (int) $item['id_anggota'] ?>">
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
                    <option
                        value="<?= (int) $item['id_jenis'] ?>"
                        data-nominal="<?= (int) $item['nominal'] ?>">
                        <?= e($item['nama_iuran']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Nominal (Rp)</label>
            <input type="number" name="jumlah_bayar" id="jumlah_bayar"
                   min="1" placeholder="Masukkan nominal" required>
        </div>

        <div class="form-group keterangan">
            <label>Keterangan</label>
            <input type="text" name="keterangan"
                   placeholder="Tambahkan keterangan (opsional)">
        </div>

        <div>
            <button type="submit" name="simpan" value="1">SIMPAN</button>
        </div>

    </form>

    <h3>Riwayat Pemasukan</h3>

    <div class="export-actions no-print">
        <button type="button" onclick="window.print()">Ekspor PDF</button>
        <a href="export_excel.php?data=pemasukan" class="excel">Ekspor Excel</a>
    </div>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Anggota</th>
                    <th>Jenis Iuran</th>
                    <th>Nominal</th>
                    <th class="no-print">Aksi</th>
                </tr>
            </thead>

            <tbody>
                <?php if (count($riwayat) > 0): ?>
                    <?php foreach ($riwayat as $item): ?>
                        <tr>
                            <td><?= e(date('d/m/Y', strtotime($item['tanggal_bayar']))) ?></td>
                            <td><?= e($item['nama']) ?></td>
                            <td><?= e($item['nama_iuran']) ?></td>
                            <td><?= e(rupiah($item['jumlah_bayar'])) ?></td>
                            <td class="no-print">
                                <div class="aksi-container">
                                    <a class="btn-aksi btn-edit"
                                       href="edit_pemasukan.php?id=<?= (int) $item['id_pembayaran'] ?>">
                                        Edit
                                    </a>

                                    <form method="POST" action="hapus_pemasukan.php"
                                          onsubmit="return confirm('Yakin ingin menghapus pemasukan ini?');">
                                        <input type="hidden" name="id"
                                               value="<?= (int) $item['id_pembayaran'] ?>">
                                        <button type="submit" class="btn-aksi btn-hapus">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" style="text-align: center;">
                            Belum ada data pemasukan.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</main>

<script>
document.getElementById('jenis_iuran').addEventListener('change', function () {
    const pilihan = this.options[this.selectedIndex];
    const nominal = pilihan.getAttribute('data-nominal');

    if (nominal) {
        document.getElementById('jumlah_bayar').value = nominal;
    } else {
        document.getElementById('jumlah_bayar').value = '';
    }
});
</script>

</body>
</html>
