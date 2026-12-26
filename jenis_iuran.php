
<?php
require_once __DIR__ . '/guard.php';
session_start();
require_once __DIR__ . '/koneksi.php';

if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'Bendahara') {
    header('Location: login.php');
    exit;
}

$pesan = '';
$error = '';

// Proses tambah jenis iuran
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah'])) {

    $nama_iuran = trim($_POST['nama_iuran'] ?? '');
    $nominal = (int)($_POST['nominal'] ?? 0);
    $keterangan = trim($_POST['keterangan'] ?? '');

    if ($nama_iuran === '' || $nominal <= 0) {
        $error = 'Nama iuran dan nominal wajib diisi dengan benar!';
    } else {
        $stmt = mysqli_prepare(
            $koneksi,
            "INSERT INTO jenis_iuran (nama_iuran, nominal, keterangan)
             VALUES (?, ?, ?)"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "sis",
            $nama_iuran,
            $nominal,
            $keterangan
        );

        if (mysqli_stmt_execute($stmt)) {
            header('Location: jenis_iuran.php?status=tambah');
            exit;
        } else {
            $error = 'Gagal menyimpan jenis iuran!';
        }
    }
}

if (isset($_GET['status']) && $_GET['status'] === 'tambah') {
    $pesan = 'Jenis iuran berhasil ditambahkan!';
}

if (isset($_GET['status']) && $_GET['status'] === 'edit') {
    $pesan = 'Jenis iuran berhasil diperbarui!';
}

if (isset($_GET['status']) && $_GET['status'] === 'hapus') {
    $pesan = 'Jenis iuran berhasil dihapus!';
}

// Mengambil data jenis iuran
$data = [];

if ($db_ok && $koneksi) {
    $hasil = mysqli_query(
        $koneksi,
        "SELECT * FROM jenis_iuran ORDER BY id_jenis DESC"
    );

    if ($hasil) {
        while ($row = mysqli_fetch_assoc($hasil)) {
            $data[] = $row;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Jenis Iuran</title>
    <link rel="stylesheet" href="style.css">

    <style>
        .pesan-sukses {
            background: #d4edda;
            color: #155724;
            padding: 12px 15px;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        .pesan-error {
            background: #f8d7da;
            color: #721c24;
            padding: 12px 15px;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        .aksi-container {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .btn-aksi {
            display: inline-block;
            padding: 8px 15px;
            border: none;
            border-radius: 5px;
            color: white;
            text-decoration: none;
            font-size: 13px;
            cursor: pointer;
            line-height: normal;
        }

        .btn-edit {
            background: #3498db;
        }

        .btn-edit:hover {
            background: #217dbb;
        }

        .btn-hapus {
            background: #e74c3c;
        }

        .btn-hapus:hover {
            background: #c0392b;
        }

        .aksi-container form {
            margin: 0;
        }

        .iuran-form button {
            height: 48px;
        }
    </style>
</head>

<body>

<header class="navbar">
    <a class="brand" href="#"><img src="assets/logo-polibatam.webp" alt="Politeknik Negeri Batam"><span>KAS KELAS</span></a>
    <div class="navbar-right">
        BENDAHARA |
        <a href="profil.php">Profil</a> |
        <a href="logout.php">Keluar</a>
    </div>
</header>

<aside class="sidebar">
    <a href="dashboard_bendahara.php">Dashboard</a>
    <a href="data_anggota.php">Data Anggota</a>
    <a href="jenis_iuran.php" class="active">Jenis Iuran</a>
    <a href="pemasukan.php">Pemasukan</a>
    <a href="pengeluaran.php">Pengeluaran</a>
    <a href="cari_transaksi.php">Cari Transaksi</a>
    <a href="laporan.php">Laporan</a>
</aside>

<main class="main-content">

    <h2>Kelola Jenis Iuran</h2>

    <p class="subtitle">
        Atur jenis tagihan yang akan dibayarkan anggota
    </p>

    <?php if ($pesan !== ''): ?>
        <div class="pesan-sukses"><?= e($pesan) ?></div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="pesan-error"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if (!$db_ok): ?>
        <div class="pesan-error">
            Koneksi database gagal: <?= e($db_error) ?>
        </div>
    <?php endif; ?>

    <form class="iuran-form" method="POST" action="jenis_iuran.php">

        <div class="form-group">
            <label>Nama Jenis Iuran</label>
            <input type="text"
                   name="nama_iuran"
                   placeholder="Contoh: Iuran Bulanan"
                   required>
        </div>

        <div class="form-group">
            <label>Nominal (Rp)</label>
            <input type="number"
                   name="nominal"
                   placeholder="Contoh: 50000"
                   min="1"
                   required>
        </div>

        <div class="form-group">
            <label>Keterangan</label>
            <input type="text"
                   name="keterangan"
                   placeholder="Contoh: Dibayar setiap bulan">
        </div>

        <button type="submit" name="tambah">
            SIMPAN
        </button>

    </form>

    <h3>Daftar Jenis Iuran</h3>

    <div class="table-container">

        <table>
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Iuran</th>
                    <th>Nominal</th>
                    <th>Keterangan</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>

                <?php if (count($data) > 0): ?>

                    <?php foreach ($data as $iuran): ?>
                        <tr>
                            <td>
                                JI-<?= str_pad($iuran['id_jenis'], 3, '0', STR_PAD_LEFT) ?>
                            </td>

                            <td><?= e($iuran['nama_iuran']) ?></td>

                            <td><?= rupiah($iuran['nominal']) ?></td>

                            <td><?= e($iuran['keterangan']) ?></td>

                            <td>
                                <div class="aksi-container">

                                    <a class="btn-aksi btn-edit"
                                       href="edit_jenis_iuran.php?id=<?= (int)$iuran['id_jenis'] ?>">
                                        Edit
                                    </a>

                                    <form method="POST"
                                          action="hapus_jenis_iuran.php"
                                          onsubmit="return confirm('Yakin ingin menghapus jenis iuran ini?')">

                                        <input type="hidden"
                                               name="id"
                                               value="<?= (int)$iuran['id_jenis'] ?>">

                                        <button type="submit"
                                                class="btn-aksi btn-hapus">
                                            Hapus
                                        </button>

                                    </form>

                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5">Belum ada data jenis iuran.</td>
                    </tr>

                <?php endif; ?>

            </tbody>
        </table>

    </div>

</main>

</body>
</html>
