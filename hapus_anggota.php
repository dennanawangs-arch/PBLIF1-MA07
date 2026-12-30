
<?php
require_once __DIR__ . '/guard.php';
session_start();
require_once __DIR__ . '/koneksi.php';

if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'Bendahara') {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: data_anggota.php');
    exit;
}

if (!$db_ok || !$koneksi) {
    die('Koneksi database gagal: ' . e($db_error));
}

$id = (int)($_POST['id'] ?? 0);

if ($id <= 0) {
    header('Location: data_anggota.php');
    exit;
}

$stmt = mysqli_prepare(
    $koneksi,
    "DELETE FROM anggota WHERE id_anggota = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id);

if (mysqli_stmt_execute($stmt)) {
    header('Location: data_anggota.php');
    exit;
} else {
    echo "<h3>Data anggota gagal dihapus!</h3>";
    echo "<p>Data mungkin masih terhubung dengan riwayat pembayaran.</p>";
    echo '<a href="data_anggota.php">Kembali ke Data Anggota</a>';
}
