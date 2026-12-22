<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include 'koneksi.php';
require __DIR__ . '/includes/laporan-data.php';
require __DIR__ . '/fpdf/fpdf.php';

$filter = filterLaporan($_GET);
if ($filter['error'] !== '') {
    http_response_code(400);
    header('Content-Type: text/plain; charset=UTF-8');
    exit($filter['error']);
}

$rekap = ambilRekapStok($koneksi, $filter);

class PDF extends FPDF
{
    function Header()
    {
        $this->SetFont('Arial', 'B', 14);
        $this->Cell(0, 10, 'Laporan Stok Barang', 0, 1, 'C');
        $this->SetFont('Arial', '', 9);
        $this->Cell(0, 6, 'Dicetak: ' . date('d-m-Y H:i'), 0, 1, 'C');
        $this->Ln(3);
    }

    function Footer()
    {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 10, 'Halaman ' . $this->PageNo(), 0, 0, 'C');
    }
}

$pdf = new PDF('L', 'mm', 'A4');
$pdf->AddPage();
$pdf->SetFont('Arial', 'B', 9);

$lebar = [12, 55, 38, 22, 25, 20, 20, 25, 25];
$judul = ['No', 'Nama Barang', 'Kategori', 'Satuan', 'Stok Awal', 'Masuk', 'Keluar', 'Stok Akhir', 'Status'];
foreach ($judul as $i => $teks) {
    $pdf->Cell($lebar[$i], 8, $teks, 1, 0, 'C');
}
$pdf->Ln();

$pdf->SetFont('Arial', '', 9);
$no = 1;
foreach ($rekap['baris'] as $row) {
    $pdf->Cell($lebar[0], 8, $no++, 1, 0, 'C');
    $pdf->Cell($lebar[1], 8, $row['nama_barang'], 1);
    $pdf->Cell($lebar[2], 8, $row['nama_kategori'], 1);
    $pdf->Cell($lebar[3], 8, $row['satuan'], 1, 0, 'C');
    $pdf->Cell($lebar[4], 8, (string)(int)$row['stok_awal'], 1, 0, 'C');
    $pdf->Cell($lebar[5], 8, (string)(int)$row['total_masuk'], 1, 0, 'C');
    $pdf->Cell($lebar[6], 8, (string)(int)$row['total_keluar'], 1, 0, 'C');
    $pdf->Cell($lebar[7], 8, (string)(int)$row['stok'], 1, 0, 'C');
    $pdf->Cell($lebar[8], 8, $row['status'], 1, 0, 'C');
    $pdf->Ln();
}

$pdf->SetFont('Arial', 'B', 9);
$pdf->Cell($lebar[0] + $lebar[1] + $lebar[2] + $lebar[3], 8, 'Total', 1, 0, 'R');
$pdf->Cell($lebar[4], 8, (string)(int)$rekap['total']['stok_awal'], 1, 0, 'C');
$pdf->Cell($lebar[5], 8, (string)(int)$rekap['total']['masuk'], 1, 0, 'C');
$pdf->Cell($lebar[6], 8, (string)(int)$rekap['total']['keluar'], 1, 0, 'C');
$pdf->Cell($lebar[7], 8, (string)(int)$rekap['total']['stok_akhir'], 1, 0, 'C');
$pdf->Cell($lebar[8], 8, '', 1, 0, 'C');
$pdf->Ln();

$pdfOutput = 'Laporan_Stok_Barang.pdf';
$pdf->Output('F', $pdfOutput);

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $pdfOutput . '"');
readfile($pdfOutput);
unlink($pdfOutput);
exit;
?>
