<?php
session_start();
include "koneksi.php";

// Ambil ID kategori
$id_kategori = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Cek apakah kategori ada
$query_kategori = mysqli_query($conn, "
    SELECT * FROM kategori
    WHERE id_kategori = '$id_kategori'
");

$kategori = mysqli_fetch_assoc($query_kategori);

if (!$kategori) {
    echo "<script>
            alert('Kategori tidak ditemukan!');
            window.location='kategori.php';
          </script>";
    exit;
}


// Cek jumlah produk dalam kategori
$query_produk = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM produk
    WHERE id_kategori = '$id_kategori'
");

$data_produk = mysqli_fetch_assoc($query_produk);

$total_produk = $data_produk['total'];


// Jika masih ada produk
if ($total_produk > 0) {

    echo "<script>
            alert('Kategori tidak dapat dihapus karena masih memiliki $total_produk produk!');
            window.location='kategori.php';
          </script>";

    exit;
}


// Jika tidak ada produk, hapus kategori
$hapus = mysqli_query($conn, "
    DELETE FROM kategori
    WHERE id_kategori = '$id_kategori'
");

if ($hapus) {

    echo "<script>
            alert('Kategori berhasil dihapus!');
            window.location='kategori.php';
          </script>";

} else {

    echo "<script>
            alert('Kategori gagal dihapus!');
            window.location='kategori.php';
          </script>";
}
?>