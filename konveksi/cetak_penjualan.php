<?php
include("koneksi.php");
require('fpdf186/fpdf.php');

$pdf = new FPDF('P','mm','A4');
$pdf->AddPage();

/* JUDUL */
$pdf->SetFont('Arial','B',18);
$pdf->Cell(190,10,'LAPORAN PENJUALAN ',0,1,'C');

$pdf->Ln(5);

/* TANGGAL CETAK */
$pdf->SetFont('Arial','',11);
$pdf->Cell(190,8,'Tanggal Cetak : '.date('d-m-Y'),0,1,'R');

$pdf->Ln(5);

/* HEADER TABEL */
$pdf->SetFont('Arial','B',10);

$pdf->Cell(10,10,'No',1,0,'C');
$pdf->Cell(20,10,'ID',1,0,'C');
$pdf->Cell(35,10,'Tanggal',1,0,'C');
$pdf->Cell(55,10,'Pelanggan',1,0,'C');
$pdf->Cell(40,10,'Total',1,0,'C');
$pdf->Cell(30,10,'Status',1,1,'C');

/* DATA */
$pdf->SetFont('Arial','',10);

$query = mysqli_query($conn,"
SELECT
pesanan.*,
pelanggan.nama

FROM pesanan

JOIN pelanggan
ON pesanan.id_pelanggan =
pelanggan.id_pelanggan

WHERE pesanan.status='Diterima'
OR pesanan.status='Selesai'
");

$no = 1;
$total_penjualan = 0;

while($p = mysqli_fetch_assoc($query)){

    $total_penjualan += $p['total'];

    $pdf->Cell(10,10,$no++,1,0,'C');
    $pdf->Cell(20,10,$p['id_pesanan'],1,0,'C');
    $pdf->Cell(35,10,$p['tanggal_pesanan'],1,0,'C');
    $pdf->Cell(55,10,$p['nama'],1,0);
    $pdf->Cell(40,10,'Rp '.number_format($p['total']),1,0);
    $pdf->Cell(30,10,$p['status'],1,1,'C');
}

/* TOTAL PENJUALAN */
$pdf->SetFont('Arial','B',11);

$pdf->Cell(120,12,'TOTAL PENJUALAN',1,0,'C');
$pdf->Cell(70,12,'Rp '.number_format($total_penjualan),1,1,'C');

$pdf->Output();
?>