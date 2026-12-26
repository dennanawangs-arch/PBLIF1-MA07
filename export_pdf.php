<?php
require_once __DIR__ . '/guard.php';
session_start();
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/lib/fpdf/fpdf.php';

if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'Bendahara') {
    header('Location: login.php');
    exit;
}
if (!$db_ok || !$koneksi) {
    die('Koneksi database gagal: ' . e($db_error));
}

/** Hanya terima tanggal berformat Y-m-d, selain itu dianggap kosong */
function tanggal_valid($teks)
{
    $d = DateTime::createFromFormat('!Y-m-d', (string) $teks);
    return ($d && $d->format('Y-m-d') === $teks) ? $teks : '';
}
$awal  = tanggal_valid($_GET['tanggal_awal'] ?? '');
$akhir = tanggal_valid($_GET['tanggal_akhir'] ?? '');

$f_masuk = '';
$f_keluar = '';
if ($awal !== '') {
    $f_masuk  .= " AND p.tanggal_bayar >= '$awal'";
    $f_keluar .= " AND pg.tanggal_pengeluaran >= '$awal'";
}
if ($akhir !== '') {
    $f_masuk  .= " AND p.tanggal_bayar <= '$akhir'";
    $f_keluar .= " AND pg.tanggal_pengeluaran <= '$akhir'";
}

$hasil = $koneksi->query("
    SELECT p.tanggal_bayar AS tanggal, CONCAT(a.nama, ' - ', ji.nama_iuran) AS keterangan,
           'Pemasukan' AS jenis, p.jumlah_bayar AS nominal
    FROM pembayaran p
    INNER JOIN anggota a ON p.id_anggota = a.id_anggota
    INNER JOIN jenis_iuran ji ON p.id_jenis = ji.id_jenis
    WHERE 1=1 $f_masuk
    UNION ALL
    SELECT pg.tanggal_pengeluaran, CONCAT_WS(' - ', pg.nama_pengeluaran, pg.keterangan),
           'Pengeluaran', pg.jumlah
    FROM pengeluaran pg
    WHERE 1=1 $f_keluar
    ORDER BY tanggal DESC
");
if (!$hasil) {
    die('Gagal mengambil laporan: ' . e($koneksi->error));
}

$transaksi = [];
$masuk = 0;
$keluar = 0;
while ($row = $hasil->fetch_assoc()) {
    $transaksi[] = $row;
    if ($row['jenis'] === 'Pemasukan') {
        $masuk += (int) $row['nominal'];
    } else {
        $keluar += (int) $row['nominal'];
    }
}

/** FPDF memakai Windows-1252, bukan UTF-8 */
function teks($t)
{
    $hasil = function_exists('iconv') ? @iconv('UTF-8', 'windows-1252//TRANSLIT', (string) $t) : false;
    return $hasil !== false ? $hasil : (string) $t;
}

/** Potong keterangan panjang menjadi beberapa baris sesuai lebar kolom */
function pecah_baris($pdf, $t, $lebar)
{
    $baris = [''];
    foreach (preg_split('/\s+/', trim(teks($t))) as $kata) {
        $i = count($baris) - 1;
        $coba = ltrim($baris[$i] . ' ' . $kata);
        if ($pdf->GetStringWidth($coba) <= $lebar - 3) {
            $baris[$i] = $coba;
            continue;
        }
        if ($baris[$i] !== '') {
            $baris[] = '';
            $i++;
        }
        foreach (str_split($kata) as $huruf) {
            if ($pdf->GetStringWidth($baris[$i] . $huruf) > $lebar - 3) {
                $baris[] = '';
                $i++;
            }
            $baris[$i] .= $huruf;
        }
    }
    return $baris;
}

$lebar = [28, 92, 30, 30];

function kepala_tabel($pdf, $lebar)
{
    $pdf->SetFont('Helvetica', 'B', 10);
    $pdf->SetFillColor(234, 244, 251);
    foreach (['Tanggal', 'Keterangan', 'Jenis', 'Nominal'] as $i => $judul) {
        $pdf->Cell($lebar[$i], 9, $judul, 1, 0, 'L', true);
    }
    $pdf->Ln();
    $pdf->SetFont('Helvetica', '', 10);
}

$pdf = new FPDF('P', 'mm', 'A4');
$pdf->SetMargins(15, 15, 15);
$pdf->SetAutoPageBreak(false);
$pdf->AddPage();

$pdf->SetTextColor(18, 59, 112);
$pdf->SetFont('Helvetica', 'B', 16);
$pdf->Cell(0, 8, 'Laporan Keuangan Kas Kelas', 0, 1, 'C');
$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('Helvetica', '', 10);

if ($awal !== '' || $akhir !== '') {
    $periode = 'Periode: ' . ($awal !== '' ? date('d/m/Y', strtotime($awal)) : 'awal')
             . ' s.d. ' . ($akhir !== '' ? date('d/m/Y', strtotime($akhir)) : 'sekarang');
} else {
    $periode = 'Periode: Semua transaksi';
}
$pdf->Cell(0, 6, $periode, 0, 1, 'C');
$pdf->Ln(5);

foreach (['Total Pemasukan' => $masuk, 'Total Pengeluaran' => $keluar, 'Saldo Kas' => $masuk - $keluar] as $label => $nilai) {
    $pdf->SetFont('Helvetica', '', 11);
    $pdf->Cell(45, 7, $label);
    $pdf->SetFont('Helvetica', 'B', 11);
    $pdf->Cell(0, 7, ': ' . rupiah($nilai), 0, 1);
}
$pdf->Ln(5);

kepala_tabel($pdf, $lebar);
foreach ($transaksi as $t) {
    $baris = pecah_baris($pdf, $t['keterangan'], $lebar[1]);
    $tinggi = max(8, count($baris) * 5 + 3);

    if ($pdf->GetY() + $tinggi > 280) {
        $pdf->AddPage();
        kepala_tabel($pdf, $lebar);
    }

    $y = $pdf->GetY();
    $pdf->Cell($lebar[0], $tinggi, date('d/m/Y', strtotime($t['tanggal'])), 1);
    $x = $pdf->GetX();
    $pdf->Rect($x, $y, $lebar[1], $tinggi);
    foreach ($baris as $n => $isi) {
        $pdf->SetXY($x, $y + ($tinggi - count($baris) * 5) / 2 + $n * 5);
        $pdf->Cell($lebar[1], 5, $isi);
    }
    $pdf->SetXY($x + $lebar[1], $y);
    $pdf->Cell($lebar[2], $tinggi, $t['jenis'], 1);
    $pdf->Cell($lebar[3], $tinggi, rupiah($t['nominal']), 1, 1, 'R');
}
if (!$transaksi) {
    $pdf->Cell(array_sum($lebar), 9, 'Belum ada transaksi.', 1, 1, 'C');
}
$pdf->Ln(3);
$pdf->Cell(0, 6, 'Jumlah transaksi: ' . count($transaksi), 0, 1);

$pdf->Output('D', 'laporan_keuangan_' . date('Y-m-d') . '.pdf');
