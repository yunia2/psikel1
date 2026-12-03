```php
<?php
session_start();
include "koneksi.php";

/* CEK LOGIN */
if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit;
}

$id_user = (int) $_SESSION['id_user'];
$id_pesanan = (int) ($_GET['id'] ?? $_POST['id_pesanan'] ?? 0);

if ($id_pesanan <= 0) {
    header("Location: pesanan_saya.php?gagal=id");
    exit;
}

/* PASTIKAN PESANAN MILIK PELANGGAN YANG LOGIN */
$stmt = mysqli_prepare($conn, "
    SELECT ps.id_pesanan, ps.status, ps.total
    FROM pesanan ps
    JOIN pelanggan pl ON pl.id_pelanggan = ps.id_pelanggan
    WHERE ps.id_pesanan = ?
      AND pl.id_user = ?
    LIMIT 1
");

mysqli_stmt_bind_param($stmt, "ii", $id_pesanan, $id_user);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$pesanan = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$pesanan) {
    header("Location: pesanan_saya.php?gagal=pesanan");
    exit;
}

/* PESANAN HARUS SUDAH DIKIRIM */
if ($pesanan['status'] !== 'Dikirim') {
    header("Location: pesanan_saya.php?gagal=status");
    exit;
}

/* HITUNG TOTAL PEMBAYARAN YANG SUDAH DIKONFIRMASI */
$stmt = mysqli_prepare($conn, "
    SELECT COALESCE(SUM(nominal), 0) AS total_dibayar
    FROM pembayaran
    WHERE id_pesanan = ?
      AND status_konfirmasi = 'Dikonfirmasi'
");

mysqli_stmt_bind_param($stmt, "i", $id_pesanan);
mysqli_stmt_execute($stmt);
$resultBayar = mysqli_stmt_get_result($stmt);
$dataBayar = mysqli_fetch_assoc($resultBayar);
mysqli_stmt_close($stmt);

$total_dibayar = (float) ($dataBayar['total_dibayar'] ?? 0);
$total_pesanan = (float) $pesanan['total'];

/* PESANAN HARUS LUNAS */
if ($total_dibayar < $total_pesanan) {
    header("Location: pesanan_saya.php?gagal=belum_lunas");
    exit;
}

/* UBAH STATUS MENJADI SELESAI */
$stmt = mysqli_prepare($conn, "
    UPDATE pesanan
    SET status = 'Selesai'
    WHERE id_pesanan = ?
      AND status = 'Dikirim'
");

mysqli_stmt_bind_param($stmt, "i", $id_pesanan);
mysqli_stmt_execute($stmt);
$berhasil = mysqli_stmt_affected_rows($stmt);
mysqli_stmt_close($stmt);

/* LANGSUNG KE RIWAYAT PESANAN */
if ($berhasil > 0) {
    header("Location: riwayat_pesanan.php?diterima=1");
    exit;
}

header("Location: pesanan_saya.php?gagal=konfirmasi");
exit;
?>
```