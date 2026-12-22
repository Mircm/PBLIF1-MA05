<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include 'koneksi.php';
require __DIR__ . '/fpdf/fpdf.php';

$q = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$filterNama = is_string($_GET['nama'] ?? null) ? trim($_GET['nama']) : '';
$filterKategori = (int)($_GET['kategori'] ?? 0);
$filterLokasi = is_string($_GET['lokasi'] ?? null) ? trim($_GET['lokasi']) : '';

$where = ["b.stok <= b.stok_minimum"];
if ($q !== '') {
    $qDb = mysqli_real_escape_string($koneksi, $q);
    $where[] = "(b.nama_barang LIKE '%$qDb%' OR k.nama_kategori LIKE '%$qDb%' OR b.lokasi LIKE '%$qDb%')";
}
if ($filterNama !== '') {
    $namaDb = mysqli_real_escape_string($koneksi, $filterNama);
    $where[] = "b.nama_barang LIKE '%$namaDb%'";
}
if ($filterKategori > 0) {
    $where[] = "b.id_kategori = $filterKategori";
}
if ($filterLokasi !== '') {
    $lokasiDb = mysqli_real_escape_string($koneksi, $filterLokasi);
    $where[] = "b.lokasi = '$lokasiDb'";
}

$query = mysqli_query($koneksi, "SELECT b.nama_barang, k.nama_kategori, b.satuan,
        b.stok, b.stok_minimum, b.lokasi, (b.stok_minimum - b.stok) AS kekurangan
    FROM barang b
    INNER JOIN kategori k ON k.id_kategori = b.id_kategori
    WHERE " . implode(' AND ', $where) . "
    ORDER BY kekurangan DESC, b.nama_barang");

$daftar = [];
$jumlahHabis = 0;
$totalKekurangan = 0;
while ($data = mysqli_fetch_assoc($query)) {
    if ((int)$data['stok'] <= 0) {
        $jumlahHabis++;
    }
    $totalKekurangan += (int)$data['kekurangan'];
    $daftar[] = $data;
}
$jumlahPerlu = count($daftar);

class PDF extends FPDF
{
    function Header()
    {
        $this->SetFont('Arial', 'B', 14);
        $this->Cell(0, 10, 'Daftar Belanja', 0, 1, 'C');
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
$pdf->SetFont('Arial', '', 9);
$pdf->Cell(0, 6, 'Total ' . $jumlahPerlu . ' barang perlu dibeli, ' . $jumlahHabis . ' di antaranya sudah habis.', 0, 1);
$pdf->Cell(0, 6, 'Kekurangan = stok minimum - stok. Total kekurangan: ' . $totalKekurangan . '.', 0, 1);
$pdf->Ln(2);

$lebar = [12, 55, 38, 22, 20, 22, 25, 45, 38];
$judul = ['No', 'Nama Barang', 'Kategori', 'Satuan', 'Stok', 'Stok Min', 'Kekurangan', 'Lokasi', 'Status'];
$pdf->SetFont('Arial', 'B', 9);
foreach ($judul as $i => $teks) {
    $pdf->Cell($lebar[$i], 8, $teks, 1, 0, 'C');
}
$pdf->Ln();

$pdf->SetFont('Arial', '', 9);
if ($jumlahPerlu === 0) {
    $pdf->Cell(array_sum($lebar), 8, 'Tidak ada barang yang perlu dibeli saat ini.', 1, 1, 'C');
}
$no = 1;
foreach ($daftar as $row) {
    $status = (int)$row['stok'] <= 0 ? 'Habis, segera beli' : 'Perlu dibeli';
    $pdf->Cell($lebar[0], 8, $no++, 1, 0, 'C');
    $pdf->Cell($lebar[1], 8, $row['nama_barang'], 1);
    $pdf->Cell($lebar[2], 8, $row['nama_kategori'], 1);
    $pdf->Cell($lebar[3], 8, $row['satuan'], 1, 0, 'C');
    $pdf->Cell($lebar[4], 8, (string)(int)$row['stok'], 1, 0, 'C');
    $pdf->Cell($lebar[5], 8, (string)(int)$row['stok_minimum'], 1, 0, 'C');
    $pdf->Cell($lebar[6], 8, (string)(int)$row['kekurangan'], 1, 0, 'C');
    $pdf->Cell($lebar[7], 8, $row['lokasi'], 1);
    $pdf->Cell($lebar[8], 8, $status, 1, 0, 'C');
    $pdf->Ln();
}

$pdf->SetFont('Arial', 'B', 9);
$pdf->Cell($lebar[0] + $lebar[1] + $lebar[2] + $lebar[3] + $lebar[4] + $lebar[5], 8, 'Total Kekurangan', 1, 0, 'R');
$pdf->Cell($lebar[6], 8, (string)$totalKekurangan, 1, 0, 'C');
$pdf->Cell($lebar[7] + $lebar[8], 8, '', 1, 1);
$pdf->Ln(2);
$pdf->SetFont('Arial', 'I', 8);
$pdf->Cell(0, 6, 'Daftar dibuat otomatis dari barang dengan stok kurang dari atau sama dengan stok minimum.', 0, 1);

$pdfOutput = 'Daftar_Belanja.pdf';
$pdf->Output('F', $pdfOutput);

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $pdfOutput . '"');
readfile($pdfOutput);
unlink($pdfOutput);
exit;
?>
