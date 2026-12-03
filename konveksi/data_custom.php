<?php
include "koneksi.php";

if(isset($_POST['ubah'])){

$id = $_POST['id'];

$status = $_POST['status'];

mysqli_query($conn,

"UPDATE custom_order SET

status='$status'

WHERE id_custom='$id'");
}

$data = mysqli_query($conn,

"SELECT * FROM custom_order");
?>

<!DOCTYPE html>
<html>
<head>

<title>Data Custom</title>

<link rel="stylesheet"
href="assets/css/admin.css">

</head>

<body>

<div class="main">

<h1>Data Pesanan Custom</h1>

<table border="1"
cellpadding="10"
width="100%">

<tr>

<th>Nama</th>
<th>Jenis</th>
<th>Ukuran</th>
<th>Jumlah</th>
<th>Desain</th>
<th>Status</th>
<th>Aksi</th>

</tr>

<?php while($d = mysqli_fetch_assoc($data)){ ?>

<tr>

<td><?= $d['nama_pemesan']; ?></td>

<td><?= $d['jenis_pakaian']; ?></td>

<td><?= $d['ukuran']; ?></td>

<td><?= $d['jumlah']; ?></td>

<td>

<img
src="assets/img/custom/<?= $d['desain']; ?>"
width="100">

</td>

<td><?= $d['status']; ?></td>

<td>

<form method="post">

<input
type="hidden"
name="id"
value="<?= $d['id_custom']; ?>">

<select name="status">

<option>Menunggu Konfirmasi</option>

<option>Diproses</option>

<option>Dicetak</option>

<option>Dikirim</option>

<option>Selesai</option>

</select>

<button
type="submit"
name="ubah">

Update

</button>

</form>

</td>

</tr>

<?php } ?>

</table>

</div>

</body>
</html>