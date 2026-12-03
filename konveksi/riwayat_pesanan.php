
<?php
session_start();
include "koneksi.php";

if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit;
}

$id_user = (int) $_SESSION['id_user'];

/* AMBIL DATA PELANGGAN */
$stmtPelanggan = mysqli_prepare(
    $conn,
    "SELECT id_pelanggan, nama
     FROM pelanggan
     WHERE id_user = ?"
);

mysqli_stmt_bind_param($stmtPelanggan, "i", $id_user);
mysqli_stmt_execute($stmtPelanggan);

$resultPelanggan = mysqli_stmt_get_result($stmtPelanggan);
$dPelanggan = mysqli_fetch_assoc($resultPelanggan);

if (!$dPelanggan) {
    die("Data pelanggan tidak ditemukan.");
}

$id_pelanggan = (int) $dPelanggan['id_pelanggan'];

/* AMBIL RIWAYAT PESANAN */
$stmtPesanan = mysqli_prepare(
    $conn,
    "SELECT
        p.id_pesanan,
        p.jenis_pesanan,
        p.tanggal_pesanan,
        p.total,
        COALESCE(b.status, 'Belum Bayar') AS status_pembayaran
     FROM pesanan p
     LEFT JOIN pembayaran b
        ON p.id_pesanan = b.id_pesanan
     WHERE p.id_pelanggan = ?
       AND p.status = 'Selesai'
     ORDER BY p.id_pesanan DESC"
);

mysqli_stmt_bind_param($stmtPesanan, "i", $id_pelanggan);
mysqli_stmt_execute($stmtPesanan);
$pesanan = mysqli_stmt_get_result($stmtPesanan);

function rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Riwayat Pesanan | Konveksi FR</title>

    <link rel="stylesheet"
          href="assets/css/riwayat.css?v=<?= time(); ?>">
</head>
<body>

<div class="riwayat-page">

    <nav class="riwayat-navbar">
        <a href="dashboard_pelanggan.php" class="riwayat-brand">
            <span class="brand-icon">FR</span>
            <span>Konveksi FR</span>
        </a>

        <a href="dashboard_pelanggan.php" class="back-btn">
            &larr; Kembali ke Dashboard
        </a>
    </nav>

    <main class="riwayat-container">

        <div class="riwayat-heading">
            <p class="eyebrow">PESANAN ANDA</p>
            <h1>Riwayat Pesanan</h1>
            <p>
                Lihat kembali pesanan yang telah selesai
                beserta informasi pembayaran dan nota.
            </p>
        </div>

        <section class="riwayat-card">

            <div class="riwayat-card-heading">
                <div>
                    <h2>Pesanan Selesai</h2>
                    <p>Daftar pesanan yang sudah diselesaikan.</p>
                </div>
            </div>

            <?php if (mysqli_num_rows($pesanan) > 0) { ?>

                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>ID Pesanan</th>
                                <th>Jenis Pesanan</th>
                                <th>Tanggal</th>
                                <th>Total</th>
                                <th>Pembayaran</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody>
                        <?php while ($p = mysqli_fetch_assoc($pesanan)) { ?>
                            <tr>
                                <td class="order-id">
                                    #<?= (int)$p['id_pesanan']; ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        ucfirst($p['jenis_pesanan'] ?? '-')
                                    ); ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $p['tanggal_pesanan'] ?? '-'
                                    ); ?>
                                </td>

                                <td class="order-total">
                                    <?= rupiah($p['total']); ?>
                                </td>

                                <td>
                                    <span class="payment-badge">
                                        <?= htmlspecialchars(
                                            $p['status_pembayaran']
                                        ); ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="completed-badge">
                                        Selesai
                                    </span>
                                </td>

                                <td>
                                    <div class="action-links">
                                        <a
                                            href="detail_pesanan.php?id=<?= (int)$p['id_pesanan']; ?>"
                                            class="action-detail">
                                            Detail
                                        </a>

                                        <a
                                            href="nota.php?id=<?= (int)$p['id_pesanan']; ?>"
                                            class="action-nota">
                                            Nota
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                </div>

            <?php } else { ?>

                <div class="empty-riwayat">
                    <div class="empty-icon">&#9825;</div>
                    <h3>Belum Ada Riwayat Pesanan</h3>
                    <p>
                        Pesanan yang berstatus selesai akan muncul
                        di halaman ini.
                    </p>
                    <a href="dashboard_pelanggan.php" class="shop-btn">
                        Kembali ke Beranda
                    </a>
                </div>

            <?php } ?>

        </section>

    </main>

    <footer class="riwayat-footer">
        &copy; <?= date('Y'); ?> Konveksi FR
    </footer>

</div>

</body>
</html>
