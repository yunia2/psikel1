<?php
include("koneksi.php");
require ('fpdf186/fpdf.php');
$pdf = new FPDF('P','mm','A4');
$pdf->AddPage();

// JUDUL
$pdf->SetFont('Arial','B',18);
$pdf->Cell(190,10,'LAPORAN PRODUK KONVEKSI',0,1,'C');

$pdf->Ln(5);

// TANGGAL
$pdf->SetFont('Arial','',11);
$pdf->Cell(190,8,'Tanggal Cetak : '.date('d-m-Y'),0,1,'R');

$pdf->Ln(5);

// HEADER TABEL
$pdf->SetFont('Arial','B',11);
$pdf->Cell(15,10,'No',1,0,'C');
$pdf->Cell(75,10,'Nama Produk',1,0,'C');
$pdf->Cell(40,10,'Harga',1,0,'C');
$pdf->Cell(25,10,'Stok',1,0,'C');
$pdf->Cell(35,10,'Subtotal',1,1,'C');

// DATA
$pdf->SetFont('Arial','',10);

$produk = mysqli_query($conn, "SELECT * FROM produk");

$no = 1;
$grand_total = 0;

while($p = mysqli_fetch_assoc($produk)){

    $subtotal = $p['harga'] * $p['stok'];
    $grand_total += $subtotal;

    $pdf->Cell(15,10,$no++,1,0,'C');
    $pdf->Cell(75,10,$p['nama_produk'],1,0);
    $pdf->Cell(40,10,'Rp '.number_format($p['harga']),1,0);
    $pdf->Cell(25,10,$p['stok'],1,0,'C');
    $pdf->Cell(35,10,'Rp '.number_format($subtotal),1,1);
}

// TOTAL
$pdf->SetFont('Arial','B',11);
$pdf->Cell(155,12,'TOTAL NILAI PRODUK',1,0,'C');
$pdf->Cell(35,12,'Rp '.number_format($grand_total),1,1);

$pdf->Output();
?>