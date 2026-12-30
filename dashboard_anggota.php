
<?php
require_once __DIR__ . '/guard.php';
session_start();
require_once __DIR__ . '/koneksi.php';
if (!isset($_SESSION['id_user'] ))   {
    header('Location: login.php');
    exit;
}

// AMBIL DATA PEMBAYARAN ANGGOTA YANG LOGIN (dicocokkan lewat NIM)
$total_iuran = 0;
$sudah_dibayar = 0;
$belum_dibayar = 0;
$riwayat = [];

if ($db_ok && $koneksi) {
    $nim = $_SESSION['nim'] ?? '';

    $stmt = $koneksi->prepare("SELECT id_anggota FROM anggota WHERE nim = ? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param("s", $nim);
        $stmt->execute();
        $hasil = $stmt->get_result();
        $anggota = $hasil->fetch_assoc();
        $stmt->close();

        if ($anggota) {
            $id_anggota = (int)$anggota['id_anggota'];

            $stmt = $koneksi->prepare(
                "SELECT COUNT(*) AS jumlah, SUM(jumlah_bayar) AS total
                 FROM pembayaran WHERE id_anggota = ?"
            );
            if ($stmt) {
                $stmt->bind_param("i", $id_anggota);
                $stmt->execute();
                $row = $stmt->get_result()->fetch_assoc();
                $sudah_dibayar = (int)($row['jumlah'] ?? 0);
                $total_iuran = (int)($row['total'] ?? 0);
                $stmt->close();
            }

            $stmt = $koneksi->prepare(
                "SELECT p.tanggal_bayar, ji.nama_iuran, p.jumlah_bayar
                 FROM pembayaran p
                 INNER JOIN jenis_iuran ji ON p.id_jenis = ji.id_jenis
                 WHERE p.id_anggota = ?
                 ORDER BY p.tanggal_bayar DESC
                 LIMIT 5"
            );
            if ($stmt) {
                $stmt->bind_param("i", $id_anggota);
                $stmt->execute();
                $hasil = $stmt->get_result();
                while ($row = $hasil->fetch_assoc()) {
                    $riwayat[] = $row;
                }
                $stmt->close();
            }

            // Belum dibayar = jenis iuran yang belum pernah dibayar anggota ini
            $stmt = $koneksi->prepare(
                "SELECT COUNT(*) AS jumlah FROM jenis_iuran
                 WHERE id_jenis NOT IN
                 (SELECT id_jenis FROM pembayaran WHERE id_anggota = ?)"
            );
            if ($stmt) {
                $stmt->bind_param("i", $id_anggota);
                $stmt->execute();
                $row = $stmt->get_result()->fetch_assoc();
                $belum_dibayar = (int)($row['jumlah'] ?? 0);
                $stmt->close();
            }
        }
    }
}
?>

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
    <a class="brand" href="#"><img src="assets/logo-polibatam.webp" alt="Politeknik Negeri Batam"><span>KAS KELAS</span></a>
    <div class="navbar-right">
        ANGGOTA | <?= e($_SESSION['nama'] ?? 'Anggota') ?> | <a href="logout.php">Keluar</a>
    </div>
</header>

<aside class="sidebar">
    <a href="dashboard_anggota.php" class="active">Dashboard</a>
    <a href="laporan_anggota.php">Laporan</a>
    <a href="profil.php">Profil</a>
</aside>

<main class="main-content">

    <h2>Dashboard Anggota</h2>

    <div class="card-container anggota">

        <div class="info-card">
            <p>Total Iuran</p>
            <h1><?= rupiah($total_iuran) ?></h1>
        </div>

        <div class="info-card">
            <p>Sudah Dibayar</p>
            <h1><?= $sudah_dibayar ?> pembayaran</h1>
        </div>

        <div class="info-card">
            <p>Belum Dibayar</p>
            <h1><?= $belum_dibayar ?> jenis iuran</h1>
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
                <?php if (count($riwayat) > 0): ?>
                    <?php foreach ($riwayat as $r): ?>
                        <tr>
                            <td><?= e(date('d/m/Y', strtotime($r['tanggal_bayar']))) ?></td>
                            <td><?= e($r['nama_iuran']) ?></td>
                            <td><?= rupiah($r['jumlah_bayar']) ?></td>
                            <td>Lunas</td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4">Belum ada riwayat pembayaran.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</main>
</body>
</html>
