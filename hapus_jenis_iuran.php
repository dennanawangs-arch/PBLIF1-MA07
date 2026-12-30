<?php
require_once __DIR__ . '/guard.php';
session_start();
require_once __DIR__ . '/koneksi.php';

if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'Bendahara') {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: jenis_iuran.php');
    exit;
}

if (!$db_ok || !$koneksi) {
    die('Koneksi database gagal.');
}

$id = (int)($_POST['id'] ?? 0);

if ($id <= 0) {
    header('Location: jenis_iuran.php');
    exit;
}

$stmt = mysqli_prepare(
    $koneksi,
    "DELETE FROM jenis_iuran WHERE id_jenis = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id);

if (mysqli_stmt_execute($stmt)) {
    header('Location: jenis_iuran.php?status=hapus');
    exit;
} else {
    echo "<h3>Jenis iuran gagal dihapus!</h3>";
    echo "<p>Jenis iuran ini mungkin sudah digunakan dalam data pembayaran.</p>";
    echo '<a href="jenis_iuran.php">Kembali ke Jenis Iuran</a>';
}
