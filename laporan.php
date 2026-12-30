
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

// AMBIL FILTER TANGGAL
$tanggal_awal = $_GET['tanggal_awal'] ?? '';
$tanggal_akhir = $_GET['tanggal_akhir'] ?? '';

// VALIDASI TANGGAL
if ($tanggal_awal !== '') {
    $date = DateTime::createFromFormat('!Y-m-d', $tanggal_awal);
    if (!$date || $date->format('Y-m-d') !== $tanggal_awal) {
        $tanggal_awal = '';
    }
}

if ($tanggal_akhir !== '') {
    $date = DateTime::createFromFormat('!Y-m-d', $tanggal_akhir);
    if (!$date || $date->format('Y-m-d') !== $tanggal_akhir) {
        $tanggal_akhir = '';
    }
}

// FILTER PEMASUKAN
$filter_masuk = "";

if ($tanggal_awal !== '') {
    $awal = $koneksi->real_escape_string($tanggal_awal);
    $filter_masuk .= " AND p.tanggal_bayar >= '$awal' ";
}

if ($tanggal_akhir !== '') {
    $akhir = $koneksi->real_escape_string($tanggal_akhir);
    $filter_masuk .= " AND p.tanggal_bayar <= '$akhir' ";
}

// FILTER PENGELUARAN
$filter_keluar = "";

if ($tanggal_awal !== '') {
    $filter_keluar .= " AND pg.tanggal_pengeluaran >= '$awal' ";
}

if ($tanggal_akhir !== '') {
    $filter_keluar .= " AND pg.tanggal_pengeluaran <= '$akhir' ";
}

// GABUNGKAN TRANSAKSI
$sql = "
    SELECT
        p.tanggal_bayar AS tanggal,
        CONCAT(a.nama, ' - ', ji.nama_iuran) AS keterangan,
        'Pemasukan' AS jenis,
        p.jumlah_bayar AS nominal
    FROM pembayaran p
    INNER JOIN anggota a
        ON p.id_anggota = a.id_anggota
    INNER JOIN jenis_iuran ji
        ON p.id_jenis = ji.id_jenis
    WHERE 1=1 $filter_masuk

    UNION ALL

    SELECT
        pg.tanggal_pengeluaran AS tanggal,
        CONCAT(pg.nama_pengeluaran, ' - ', pg.keterangan) AS keterangan,
        'Pengeluaran' AS jenis,
        pg.jumlah AS nominal
    FROM pengeluaran pg
    WHERE 1=1 $filter_keluar

    ORDER BY tanggal DESC
";

$hasil = $koneksi->query($sql);

if (!$hasil) {
    die('Gagal mengambil laporan: ' . htmlspecialchars($koneksi->error));
}

// HITUNG TOTAL DAN SIMPAN DATA
$total_pemasukan = 0;
$total_pengeluaran = 0;
$transaksi = [];

while ($row = $hasil->fetch_assoc()) {

    $transaksi[] = $row;

    if ($row['jenis'] === 'Pemasukan') {
        $total_pemasukan += (int)$row['nominal'];
    } else {
        $total_pengeluaran += (int)$row['nominal'];
    }
}

// HITUNG SALDO
$saldo = $total_pemasukan - $total_pengeluaran;

// DATA GRAFIK: agregasi transaksi berdasarkan bulan
$grafik_bulanan = [];
foreach ($transaksi as $item) {
    $bulan_key = date('Y-m', strtotime($item['tanggal']));
    if (!isset($grafik_bulanan[$bulan_key])) {
        $grafik_bulanan[$bulan_key] = ['masuk' => 0, 'keluar' => 0];
    }
    if ($item['jenis'] === 'Pemasukan') {
        $grafik_bulanan[$bulan_key]['masuk'] += (int)$item['nominal'];
    } else {
        $grafik_bulanan[$bulan_key]['keluar'] += (int)$item['nominal'];
    }
}
ksort($grafik_bulanan);
$grafik_labels = array_map(function($key) {
    return date('M Y', strtotime($key . '-01'));
}, array_keys($grafik_bulanan));
$grafik_masuk = array_column($grafik_bulanan, 'masuk');
$grafik_keluar = array_column($grafik_bulanan, 'keluar');

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Keuangan</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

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

        .btn-reset { background: #6c757d !important; }
        .export-actions{display:flex;gap:10px;flex-wrap:wrap;margin:0 0 22px}
        .export-actions a,.export-actions button{display:inline-flex;align-items:center;justify-content:center;padding:11px 17px;border:0;border-radius:8px;color:#fff;text-decoration:none;font-weight:700;cursor:pointer;background:#17618a}
        .export-actions .excel{background:#16834a}
        .btn-cetak {
            margin-bottom: 20px;
        }

        @media(max-width:900px){.chart-grid{grid-template-columns:1fr}.chart-wrap{height:260px}}
        @media print {
            .navbar,
            .sidebar,
            .filter-laporan,
            .btn-cetak, .export-actions, .no-print { display: none !important; }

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
    <a href="laporan.php" class="active">Laporan</a>
    <a href="rekap_pembayaran.php">Rekap Pembayaran</a>
</aside>

<!-- KONTEN UTAMA -->
<main class="main-content">

    <h2>Laporan Keuangan</h2>

    <!-- FILTER TANGGAL -->
    <form class="filter-laporan" method="GET" action="laporan.php">

        <div class="form-group">
            <label>Dari Tanggal</label>
            <input
                type="date"
                name="tanggal_awal"
                value="<?= htmlspecialchars($tanggal_awal) ?>"
            >
        </div>

        <div class="form-group">
            <label>Sampai Tanggal</label>
            <input
                type="date"
                name="tanggal_akhir"
                value="<?= htmlspecialchars($tanggal_akhir) ?>"
            >
        </div>

        <button type="submit">FILTER</button>

        <button
            type="button"
            class="btn-reset"
            onclick="window.location.href='laporan.php'">
            RESET
        </button>

    </form>

    <?php if ($tanggal_awal !== '' && $tanggal_akhir !== '' && $tanggal_awal > $tanggal_akhir): ?>

        <p style="color: red;">
            Tanggal awal tidak boleh melebihi tanggal akhir.
        </p>

    <?php endif; ?>

    <!-- RINGKASAN KEUANGAN -->
    <div class="card-container anggota">

        <div class="info-card">
            <p>Total Pemasukan</p>
            <h1>
                <?= rupiah($total_pemasukan) ?>
            </h1>
        </div>

        <div class="info-card">
            <p>Total Pengeluaran</p>
            <h1>
                <?= rupiah($total_pengeluaran) ?>
            </h1>
        </div>

        <div class="info-card">
            <p>Saldo Kas</p>
            <h1 style="color: <?= $saldo < 0 ? '#dc3545' : '#198754' ?>;">
                <?= rupiah($saldo) ?>
            </h1>
        </div>

    </div>

    <!-- VISUALISASI LAPORAN -->
    <section class="chart-grid">
        <div class="chart-card">
            <h3>Tren Pemasukan &amp; Pengeluaran</h3>
            <div class="chart-wrap"><canvas id="trendChart" aria-label="Grafik tren pemasukan dan pengeluaran"></canvas></div>
        </div>
        <div class="chart-card">
            <h3>Komposisi Keuangan</h3>
            <div class="chart-wrap"><canvas id="compositionChart" aria-label="Grafik komposisi keuangan"></canvas></div>
        </div>
    </section>

    <!-- REKAP TRANSAKSI -->
    <h3>Rekap Transaksi</h3>

    <div class="export-actions no-print">
        <a href="export_pdf.php?tanggal_awal=<?= urlencode($tanggal_awal) ?>&amp;tanggal_akhir=<?= urlencode($tanggal_akhir) ?>">Ekspor PDF</a>
        <a class="excel" href="export_excel.php?data=laporan&amp;tanggal_awal=<?= urlencode($tanggal_awal) ?>&amp;tanggal_akhir=<?= urlencode($tanggal_akhir) ?>">Ekspor Excel</a>
    </div>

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

                <?php if (count($transaksi) > 0): ?>

                    <?php foreach ($transaksi as $row): ?>

                        <tr>
                            <td>
                                <?= date('d/m/Y', strtotime($row['tanggal'])) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['keterangan'] ?? '') ?>
                            </td>

                            <td>
                                <?php if ($row['jenis'] === 'Pemasukan'): ?>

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
                                <?= rupiah($row['nominal']) ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="4" style="text-align: center;">
                            Belum ada transaksi.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

    <p>
        <strong>Jumlah Transaksi:</strong>
        <?= count($transaksi) ?>
    </p>

</main>

<script>
const labels = <?= json_encode($grafik_labels, JSON_UNESCAPED_UNICODE) ?>;
const incomeData = <?= json_encode($grafik_masuk) ?>;
const expenseData = <?= json_encode($grafik_keluar) ?>;
const money = value => 'Rp ' + Number(value).toLocaleString('id-ID');
const trendCanvas = document.getElementById('trendChart');
if (trendCanvas) {
    new Chart(trendCanvas, {
        type: 'bar',
        data: { labels, datasets: [
            { label: 'Pemasukan', data: incomeData, backgroundColor: '#20b6d2', borderRadius: 7, maxBarThickness: 34 },
            { label: 'Pengeluaran', data: expenseData, backgroundColor: '#f59e65', borderRadius: 7, maxBarThickness: 34 }
        ]},
        options: { responsive:true, maintainAspectRatio:false, interaction:{mode:'index',intersect:false},
            plugins:{legend:{position:'bottom',labels:{usePointStyle:true,boxWidth:8}},tooltip:{callbacks:{label:c=>c.dataset.label+': '+money(c.raw)}}},
            scales:{x:{grid:{display:false}},y:{beginAtZero:true,ticks:{callback:v=>money(v)},grid:{color:'#edf2f7'}}}
        }
    });
}
const compositionCanvas = document.getElementById('compositionChart');
if (compositionCanvas) {
    new Chart(compositionCanvas, {
        type:'doughnut',
        data:{labels:['Pemasukan','Pengeluaran'],datasets:[{data:[<?= (int)$total_pemasukan ?>,<?= (int)$total_pengeluaran ?>],backgroundColor:['#20b6d2','#f59e65'],borderWidth:0,hoverOffset:7}]},
        options:{responsive:true,maintainAspectRatio:false,cutout:'70%',plugins:{legend:{position:'bottom',labels:{usePointStyle:true,boxWidth:8}},tooltip:{callbacks:{label:c=>c.label+': '+money(c.raw)}}}}
    });
}
</script>
</body>
</html>
