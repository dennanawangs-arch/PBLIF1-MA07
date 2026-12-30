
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

// FILTER PERIODE
$tanggal_awal = $_GET['tanggal_awal'] ?? '';
$tanggal_akhir = $_GET['tanggal_akhir'] ?? '';

foreach (['tanggal_awal', 'tanggal_akhir'] as $k) {
    if ($$k !== '') {
        $d = DateTime::createFromFormat('!Y-m-d', $$k);
        if (!$d || $d->format('Y-m-d') !== $$k) {
            $$k = '';
        }
    }
}

$periode_salah = ($tanggal_awal !== '' && $tanggal_akhir !== '' && $tanggal_awal > $tanggal_akhir);

// DAFTAR ANGGOTA & JENIS IURAN
$anggota = [];
$hasil = $koneksi->query("SELECT id_anggota, nim, nama FROM anggota ORDER BY nama ASC");
if ($hasil) {
    while ($row = $hasil->fetch_assoc()) {
        $anggota[(int)$row['id_anggota']] = $row;
    }
}

$jenis = [];
$hasil = $koneksi->query("SELECT id_jenis, nama_iuran, nominal FROM jenis_iuran ORDER BY nama_iuran ASC");
if ($hasil) {
    while ($row = $hasil->fetch_assoc()) {
        $jenis[(int)$row['id_jenis']] = $row;
    }
}

// TOTAL PEMBAYARAN PER ANGGOTA PER JENIS (sesuai periode)
$rekap = [];        // [id_anggota][id_jenis] => total
$jumlah_trx = [];   // [id_anggota] => jumlah transaksi
$total_anggota = []; // [id_anggota] => total bayar
$total_jenis = [];  // [id_jenis] => total

$sql = "SELECT id_anggota, id_jenis, SUM(jumlah_bayar) AS total, COUNT(*) AS jml
        FROM pembayaran WHERE 1=1";
$tipe = '';
$param = [];
if (!$periode_salah) {
    if ($tanggal_awal !== '') {
        $sql .= " AND tanggal_bayar >= ?";
        $tipe .= 's';
        $param[] = $tanggal_awal;
    }
    if ($tanggal_akhir !== '') {
        $sql .= " AND tanggal_bayar <= ?";
        $tipe .= 's';
        $param[] = $tanggal_akhir;
    }
}
$sql .= " GROUP BY id_anggota, id_jenis";

$stmt = $koneksi->prepare($sql);
if ($stmt) {
    if ($tipe !== '') {
        $stmt->bind_param($tipe, ...$param);
    }
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $a = (int)$row['id_anggota'];
        $j = (int)$row['id_jenis'];
        $t = (int)$row['total'];
        $rekap[$a][$j] = $t;
        $jumlah_trx[$a] = ($jumlah_trx[$a] ?? 0) + (int)$row['jml'];
        $total_anggota[$a] = ($total_anggota[$a] ?? 0) + $t;
        $total_jenis[$j] = ($total_jenis[$j] ?? 0) + $t;
    }
    $stmt->close();
}

$total_semua = array_sum($total_anggota);
$sudah_bayar = count(array_filter($total_anggota, fn($v) => $v > 0));
$belum_bayar = count($anggota) - $sudah_bayar;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Pembayaran Anggota</title>
    <link rel="stylesheet" href="style.css">

    <style>
        .filter-laporan {
            display: flex;
            align-items: end;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 25px;
        }

        .filter-laporan .form-group {
            flex: 1;
            min-width: 180px;
        }

        .filter-laporan input {
            width: 100%;
            box-sizing: border-box;
        }

        .filter-laporan button,
        .btn-cetak {
            padding: 12px 22px;
            border: none;
            border-radius: 6px;
            background: #2859c5;
            color: white;
            cursor: pointer;
        }

        .btn-reset {
            background: #6c757d !important;
        }

        .btn-cetak {
            margin-bottom: 20px;
        }

        @media print {
            .navbar,
            .sidebar,
            .filter-laporan,
            .btn-cetak {
                display: none !important;
            }

            .main-content {
                margin: 0 !important;
                width: 100% !important;
            }

            body {
                background: white !important;
            }
        }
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
    <a href="pengeluaran.php">Pengeluaran</a>
    <a href="cari_transaksi.php">Cari Transaksi</a>
    <a href="laporan.php">Laporan</a>
    <a href="rekap_pembayaran.php" class="active">Rekap Pembayaran</a>
</aside>

<!-- KONTEN UTAMA -->
<main class="main-content">

    <h2>Rekap Pembayaran Anggota</h2>

    <!-- FILTER PERIODE -->
    <form class="filter-laporan" method="GET" action="rekap_pembayaran.php">

        <div class="form-group">
            <label>Dari Tanggal</label>
            <input type="date" name="tanggal_awal" value="<?= e($tanggal_awal) ?>">
        </div>

        <div class="form-group">
            <label>Sampai Tanggal</label>
            <input type="date" name="tanggal_akhir" value="<?= e($tanggal_akhir) ?>">
        </div>

        <button type="submit">FILTER</button>

        <button type="button" class="btn-reset" onclick="window.location.href='rekap_pembayaran.php'">
            RESET
        </button>

    </form>

    <?php if ($periode_salah): ?>
        <p style="color: red;">Tanggal awal tidak boleh melebihi tanggal akhir.</p>
    <?php endif; ?>

    <!-- RINGKASAN -->
    <div class="card-container anggota">

        <div class="info-card">
            <p>Total Pembayaran</p>
            <h1><?= rupiah($total_semua) ?></h1>
        </div>

        <div class="info-card">
            <p>Anggota Sudah Bayar</p>
            <h1 style="color: #198754;"><?= $sudah_bayar ?></h1>
        </div>

        <div class="info-card">
            <p>Anggota Belum Bayar</p>
            <h1 style="color: <?= $belum_bayar > 0 ? '#dc3545' : '#198754' ?>;"><?= $belum_bayar ?></h1>
        </div>

    </div>

    <h3>Rekap per Anggota</h3>

    <button class="btn-cetak" type="button" onclick="window.print()">
        CETAK REKAP
    </button>

    <div class="table-container" style="overflow-x: auto;">

        <table>

            <thead>
                <tr>
                    <th>No</th>
                    <th>NIM</th>
                    <th>Nama</th>
                    <?php foreach ($jenis as $j): ?>
                        <th><?= e($j['nama_iuran']) ?></th>
                    <?php endforeach; ?>
                    <th>Total</th>
                    <th>Jumlah Bayar</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>

                <?php if (count($anggota) > 0): ?>

                    <?php $no = 1; foreach ($anggota as $id => $a): ?>
                        <?php $total = $total_anggota[$id] ?? 0; ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= e($a['nim']) ?></td>
                            <td><?= e($a['nama']) ?></td>
                            <?php foreach ($jenis as $jid => $j): ?>
                                <td><?= isset($rekap[$id][$jid]) ? rupiah($rekap[$id][$jid]) : '-' ?></td>
                            <?php endforeach; ?>
                            <td><strong><?= rupiah($total) ?></strong></td>
                            <td><?= (int)($jumlah_trx[$id] ?? 0) ?>x</td>
                            <td>
                                <?php if ($total > 0): ?>
                                    <span style="color: green; font-weight: bold;">Sudah Bayar</span>
                                <?php else: ?>
                                    <span style="color: red; font-weight: bold;">Belum Bayar</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <tr>
                        <td colspan="3" style="text-align: right;"><strong>TOTAL</strong></td>
                        <?php foreach ($jenis as $jid => $j): ?>
                            <td><strong><?= rupiah($total_jenis[$jid] ?? 0) ?></strong></td>
                        <?php endforeach; ?>
                        <td><strong><?= rupiah($total_semua) ?></strong></td>
                        <td><strong><?= array_sum($jumlah_trx) ?>x</strong></td>
                        <td></td>
                    </tr>

                <?php else: ?>

                    <tr>
                        <td colspan="<?= 6 + count($jenis) ?>" style="text-align: center;">
                            Belum ada data anggota.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

    <p>
        <strong>Jumlah Anggota:</strong> <?= count($anggota) ?>
    </p>

</main>

</body>
</html>
