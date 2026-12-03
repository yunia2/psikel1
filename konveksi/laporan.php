
<?php
session_start();
include "koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$produk = mysqli_query($conn, "
    SELECT * FROM produk
    ORDER BY id_produk DESC
");

if (!$produk) {
    die("Gagal mengambil data produk: " . mysqli_error($conn));
}

$total_produk = mysqli_num_rows($produk);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Laporan Produk | Konveksi FR</title>

    <link rel="stylesheet" href="assets/css/admin.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="assets/css/data.css?v=<?php echo time(); ?>">
</head>
<body>

<?php include "sidebar.php"; ?>

<main class="main laporan-produk-page">

    <!-- HEADER -->
    <div class="page-header">
        <div class="page-header-left">

            <div class="header-icon laporan-produk-icon">
                <span>▤</span>
            </div>

            <div class="page-header-text">
                <span class="page-eyebrow">LAPORAN INVENTARIS</span>
                <h1>Laporan Produk</h1>
                <p>Informasi harga dan ketersediaan produk Konveksi FR.</p>
            </div>

        </div>
    </div>

    <!-- KARTU LAPORAN -->
    <section class="content-card laporan-produk-card">

        <div class="card-heading">
            <div>
                <span class="section-eyebrow">DATA INVENTARIS</span>
                <h2>Daftar Produk</h2>
                <p>Ringkasan seluruh produk yang terdaftar dalam sistem.</p>
            </div>

            <span class="total-badge">
                <span class="badge-dot"></span>
                <?= $total_produk; ?> produk
            </span>
        </div>

        <!-- TOMBOL CETAK -->
        <div class="laporan-produk-actions">
            <div class="laporan-produk-info">
                <span class="laporan-produk-info-icon">i</span>
                <span>Data produk siap dicetak sebagai laporan.</span>
            </div>

            <a href="cetak_laporan.php"
               target="_blank"
               rel="noopener noreferrer"
               class="laporan-cetak-btn">
                <span class="laporan-cetak-icon">▣</span>
                Cetak Laporan PDF
            </a>
        </div>

        <!-- TABEL PRODUK -->
        <div class="table-wrapper laporan-produk-table-wrapper">

            <table class="laporan-produk-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Produk</th>
                        <th>Harga</th>
                        <th>Stok</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if ($total_produk > 0): ?>
                        <?php $no = 1; ?>

                        <?php while ($p = mysqli_fetch_assoc($produk)): ?>
                            <tr>
                                <td class="number-cell">
                                    <?= $no++; ?>
                                </td>

                                <td class="name-cell laporan-nama-produk">
                                    <?= htmlspecialchars(
                                        $p['nama_produk'] ?? '',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ); ?>
                                </td>

                                <td class="laporan-harga-produk">
                                    Rp <?= number_format(
                                        (float)($p['harga'] ?? 0),
                                        0,
                                        ',',
                                        '.'
                                    ); ?>
                                </td>

                                <td>
                                    <?php $stok = (int)($p['stok'] ?? 0); ?>

                                    <span class="laporan-stok-badge <?= $stok <= 0 ? 'stok-habis' : ($stok <= 5 ? 'stok-menipis' : 'stok-tersedia'); ?>">
                                        <?= number_format($stok, 0, ',', '.'); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>

                    <?php else: ?>
                        <tr>
                            <td colspan="4">
                                <div class="empty-data laporan-produk-empty">
                                    <div class="laporan-produk-empty-icon">▤</div>
                                    <p>Belum ada data produk.</p>
                                    <span>Produk yang terdaftar akan ditampilkan di sini.</span>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

        </div>

        <!-- FOOTER -->
        <div class="table-footer laporan-produk-footer">
            <span>Daftar inventaris produk Konveksi FR</span>
            <span>Total <strong><?= $total_produk; ?></strong> produk</span>
        </div>

    </section>

    <footer class="footer">
        <p>© <?= date('Y'); ?> <strong>Konveksi FR</strong>. Dibuat dengan <span class="footer-heart">♥</span></p>
    </footer>

</main>

</body>
</html>
