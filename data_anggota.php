
<?php
require_once __DIR__ . '/guard.php';
session_start();
require_once __DIR__ . '/koneksi.php';

if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'Bendahara') {
    header('Location: login.php');
    exit;
}

$cari = trim($_GET['cari'] ?? '');
$data = [];

if ($db_ok && $koneksi) {
    if ($cari !== '') {
        $stmt = mysqli_prepare(
            $koneksi,
            "SELECT * FROM anggota
             WHERE nim LIKE ? OR nama LIKE ?
             ORDER BY id_anggota DESC"
        );

        $keyword = "%$cari%";
        mysqli_stmt_bind_param($stmt, "ss", $keyword, $keyword);
        mysqli_stmt_execute($stmt);
        $hasil = mysqli_stmt_get_result($stmt);
    } else {
        $hasil = mysqli_query(
            $koneksi,
            "SELECT * FROM anggota ORDER BY id_anggota DESC"
        );
    }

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
    <title>Data Anggota</title>
    <link rel="stylesheet" href="style.css">

    <style>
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
            font-family: inherit;
            line-height: normal;
        }

        .btn-edit {
            background-color: #3498db;
        }

        .btn-edit:hover {
            background-color: #217dbb;
        }

        .btn-hapus {
            background-color: #e74c3c;
        }

        .btn-hapus:hover {
            background-color: #c0392b;
        }

        .aksi-container form {
            margin: 0;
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
    <a href="data_anggota.php" class="active">Data Anggota</a>
    <a href="jenis_iuran.php">Jenis Iuran</a>
    <a href="pemasukan.php">Pemasukan</a>
    <a href="pengeluaran.php">Pengeluaran</a>
    <a href="cari_transaksi.php">Cari Transaksi</a>
    <a href="laporan.php">Laporan</a>
</aside>

<main class="main-content">

    <h2>Data Anggota</h2>

    <?php if (!$db_ok): ?>
        <p>Koneksi database gagal: <?= e($db_error) ?></p>
    <?php endif; ?>

    <div class="search-area">

        <form method="GET" action="data_anggota.php"
              class="search-box form-group">

            <label>Cari anggota</label>

            <input type="text" name="cari"
                   placeholder="Cari nama atau NIM"
                   value="<?= e($cari) ?>">

        </form>

        <button type="button"
            onclick="window.location.href='tambah_anggota.php'">
            + Tambah Anggota
        </button>

    </div>

    <div class="table-container">

        <table>
            <thead>
                <tr>
                    <th>NIM</th>
                    <th>Nama Anggota</th>
                    <th>Jenis Kelamin</th>
                    <th>No. HP</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>

                <?php if (count($data) > 0): ?>

                    <?php foreach ($data as $anggota): ?>

                        <tr>
                            <td><?= e($anggota['nim']) ?></td>

                            <td><?= e($anggota['nama']) ?></td>

                            <td>
                                <?= $anggota['jenis_kelamin'] === 'L'
                                    ? 'Laki-laki' : 'Perempuan' ?>
                            </td>

                            <td><?= e($anggota['no_hp']) ?></td>

                            <td>
                                <div class="aksi-container">

                                    <a class="btn-aksi btn-edit"
                                       href="edit_anggota.php?id=<?= (int)$anggota['id_anggota'] ?>">
                                        Edit
                                    </a>

                                    <form method="POST"
                                          action="hapus_anggota.php"
                                          onsubmit="return confirm('Yakin ingin menghapus anggota ini?');">

                                        <input type="hidden"
                                               name="id"
                                               value="<?= (int)$anggota['id_anggota'] ?>">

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
                        <td colspan="5">Belum ada data anggota.</td>
                    </tr>

                <?php endif; ?>

            </tbody>
        </table>

    </div>

</main>

</body>
</html>
