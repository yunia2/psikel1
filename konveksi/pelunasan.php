<?php
session_start();
include "koneksi.php";

$id_pesanan = $_GET['id'];

$q = mysqli_query($conn,"
SELECT pesanan.*, pembayaran.nominal
FROM pesanan
JOIN pembayaran
ON pesanan.id_pesanan = pembayaran.id_pesanan
WHERE pesanan.id_pesanan='$id_pesanan'
");

$data = mysqli_fetch_assoc($q);

$total = $data['total'];
$sudah_bayar = $data['nominal'];
$sisa = $total - $sudah_bayar;

if(isset($_POST['bayar'])){

    $metode = $_POST['metode'];
    $nama_pengirim = $_POST['nama_pengirim'];
    $bank = $_POST['bank'];

    $bukti = $_FILES['bukti']['name'];
    $tmp = $_FILES['bukti']['tmp_name'];

    move_uploaded_file(
        $tmp,
        "assets/img/bukti/".$bukti
    );

    mysqli_query($conn,"
    UPDATE pembayaran SET
        nominal='$total',
        metode='$metode',
        nama_pengirim='$nama_pengirim',
        bank='$bank',
        bukti='$bukti',
        status='Lunas'
    WHERE id_pesanan='$id_pesanan'
    ");

    echo "
    <script>
    alert('Pelunasan berhasil!');
    location='nota.php?id=$id_pesanan';
    </script>
    ";
}
?>

<!DOCTYPE html>
<html>
<head>

<title>Pelunasan Pembayaran</title>

<link rel="stylesheet"
href="assets/css/pelunasan.css">

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap"
rel="stylesheet">

</head>

<body>

<div class="back-area">

<a href="pesanan_saya.php"
class="back-btn">

← Kembali

</a>

</div>

<div class="payment-container">

<div class="payment-left">

<h1>💳 Pelunasan Pembayaran</h1>

<p>
Silakan lakukan pelunasan sisa pembayaran berikut
</p>

<div class="total-box">

<h2>Sisa Pembayaran</h2>

<h1>
Rp <?= number_format($sisa); ?>
</h1>

<p style="margin-top:10px;color:red;">

Nominal pelunasan harus sesuai
dengan sisa tagihan

</p>

</div>

<div class="rekening-box">

<h3>Transfer Ke:</h3>

<div class="rekening">

<b>BCA</b>
<p>1234567890</p>
<p>a/n Konveksi FR</p>

</div>

<div class="rekening">

<b>DANA</b>
<p>08123456789</p>
<p>Konveksi FR</p>

</div>

</div>

</div>

<div class="payment-right">

<form method="post"
enctype="multipart/form-data">

<label>Metode Pembayaran</label>

<select name="metode" required>

<option value="">
-- Pilih Metode --
</option>

<option>Transfer Bank</option>
<option>DANA</option>
<option>OVO</option>
<option>GoPay</option>

</select>

<label>Nama Pengirim</label>

<input
type="text"
name="nama_pengirim"
placeholder="Masukkan nama pengirim"
required>

<label>Bank / E-Wallet</label>

<input
type="text"
name="bank"
placeholder="Contoh: BCA / DANA"
required>

<label>Nominal Pelunasan</label>

<input
type="text"
value="Rp <?= number_format($sisa); ?>"
readonly>

<label>Upload Bukti Pembayaran</label>

<input
type="file"
name="bukti"
required>

<button
type="submit"
name="bayar">

Kirim Pelunasan

</button>

</form>

</div>

</div>

</body>
</html>