<?php
require_once __DIR__ . '/guard.php';
session_start();
require_once __DIR__ . '/koneksi.php';

if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'Bendahara') {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: pemasukan.php');
    exit;
}

$id = (int) ($_POST['id'] ?? 0);

if ($id > 0 && $db_ok && $koneksi) {
    $stmt = $koneksi->prepare("DELETE FROM pembayaran WHERE id_pembayaran = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        $stmt->close();
        header('Location: pemasukan.php?status=hapus');
        exit;
    }

    $stmt->close();
}

header('Location: pemasukan.php');
exit;
