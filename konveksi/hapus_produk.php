<?php
session_start();
include "koneksi.php";

// Ambil ID produk dari URL
$id_produk = isset($_GET['id']) ? intval($_GET['id']) : 0;


// Cek apakah produk tersedia
$query_produk = mysqli_query($conn, "
    SELECT * FROM produk
    WHERE id_produk = '$id_produk'
");

$produk = mysqli_fetch_assoc($query_produk);


// Jika produk tidak ditemukan
if (!$produk) {

    echo "<script>
            alert('Produk tidak ditemukan!');
            window.location='kategori.php';
          </script>";

    exit;
}


// Simpan ID kategori sebelum produk dihapus
$id_kategori = $produk['id_kategori'];


// Hapus produk
$hapus = mysqli_query($conn, "
    DELETE FROM produk
    WHERE id_produk = '$id_produk'
");


if ($hapus) {

    echo "<script>
            alert('Produk berhasil dihapus!');
            window.location='lihat_kategori.php?id=$id_kategori';
          </script>";

} else {

    echo "<script>
            alert('Produk gagal dihapus!');
            window.location='lihat_kategori.php?id=$id_kategori';
          </script>";
}
?>