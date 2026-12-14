<?php


if (!defined('KONEKSI_DIMUAT')) {
    define('KONEKSI_DIMUAT', true);

    // ====== SESUAIKAN DENGAN SERVER ANDA ======
    $db_host = 'localhost';
    $db_user = 'root';
    $db_pass = '';
    $db_name = 'db_iuran_kas';
    $db_port = 3306;
    // ==========================================

    $koneksi  = null;
    $db_ok    = false;
    $db_error = '';

    if (extension_loaded('mysqli')) {
        mysqli_report(MYSQLI_REPORT_OFF);
        try {
            $tmp = @new mysqli($db_host, $db_user, $db_pass, $db_name, $db_port);
            if ($tmp->connect_errno) {
                $db_error = $tmp->connect_error;
            } else {
                $tmp->set_charset('utf8mb4');
                $koneksi = $tmp;
                $db_ok   = true;
            }
        } catch (Throwable $e) {
            $db_error = $e->getMessage();
        }
    } else {
        $db_error = 'Ekstensi mysqli belum aktif di php.ini';
    }

    /** Helper: format angka ke Rupiah, contoh: rupiah(50000) => "Rp 50.000" */
    function rupiah($angka)
    {
        return 'Rp ' . number_format((float) $angka, 0, ',', '.');
    }

    /** Helper: aman dari XSS saat menampilkan data */
    function e($teks)
    {
        return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
    }
}
