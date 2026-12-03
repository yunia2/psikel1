
<?php
session_start();
include "koneksi.php";

// Cek hak akses admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// Ambil ID kategori
$id_kategori = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id_kategori <= 0) {
    header("Location: kategori.php");
    exit;
}

// Ambil data kategori
$stmt = mysqli_prepare(
    $conn,
    "SELECT id_kategori, nama_kategori
     FROM kategori
     WHERE id_kategori = ?
     LIMIT 1"
);

mysqli_stmt_bind_param($stmt, "i", $id_kategori);
mysqli_stmt_execute($stmt);

$result_kategori = mysqli_stmt_get_result($stmt);
$kategori = mysqli_fetch_assoc($result_kategori);

mysqli_stmt_close($stmt);

if (!$kategori) {
    header("Location: kategori.php");
    exit;
}

// Ambil produk berdasarkan kategori
$stmt_produk = mysqli_prepare(
    $conn,
    "SELECT id_produk, nama_produk, harga, stok
     FROM produk
     WHERE id_kategori = ?
     ORDER BY id_produk DESC"
);

mysqli_stmt_bind_param($stmt_produk, "i", $id_kategori);
mysqli_stmt_execute($stmt_produk);

$result_produk = mysqli_stmt_get_result($stmt_produk);

$daftar_produk = [];
while ($row = mysqli_fetch_assoc($result_produk)) {
    $daftar_produk[] = $row;
}

mysqli_stmt_close($stmt_produk);

$jumlah_produk = count($daftar_produk);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Detail Kategori | Konveksi FR</title>

    <link rel="stylesheet" href="assets/css/admin.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="assets/css/lihat_kategori.css?v=<?php echo time(); ?>">
</head>

<body>

<?php include "sidebar.php"; ?>

<div class="main lihat-kategori-page">

    <!-- HEADER -->
    <div class="lihat-kategori-header">

        <div class="lihat-kategori-heading">
            <a href="kategori.php" class="lihat-kategori-back">
                <span>←</span> Kembali ke Data Kategori
            </a>

            <div class="lihat-kategori-title-row">
                <div class="lihat-kategori-title-icon">▤</div>

                <div>
                    <p class="lihat-kategori-eyebrow">MANAJEMEN KATEGORI</p>

                    <h1>
                        <?= htmlspecialchars($kategori['nama_kategori']); ?>
                    </h1>

                    <p class="lihat-kategori-subtitle">
                        Lihat dan kelola produk dalam kategori ini.
                    </p>
                </div>
            </div>
        </div>

        <div class="lihat-kategori-header-actions">
            <a
                href="tambah_produk_kategori.php?id_kategori=<?= (int)$kategori['id_kategori']; ?>"
                class="lihat-kategori-add-btn"
            >
                <span>＋</span> Tambah Produk
            </a>
        </div>

    </div>

    <!-- RINGKASAN KATEGORI -->
    <div class="lihat-kategori-summary">

        <div class="lihat-kategori-summary-icon">▤</div>

        <div class="lihat-kategori-summary-info">
            <span>Kategori yang dipilih</span>
            <h2><?= htmlspecialchars($kategori['nama_kategori']); ?></h2>
            <p>Daftar produk yang terhubung dengan kategori ini.</p>
        </div>

        <div class="lihat-kategori-count">
            <strong><?= $jumlah_produk; ?></strong>
            <span>Total Produk</span>
        </div>

    </div>

    <!-- DAFTAR PRODUK -->
    <div class="lihat-kategori-content">

        <div class="lihat-kategori-section-header">
            <div>
                <h2>Daftar Produk</h2>
                <p>Produk yang terdaftar pada kategori ini.</p>
            </div>

            <span class="lihat-kategori-total-badge">
                <?= $jumlah_produk; ?> produk
            </span>
        </div>

        <?php if ($jumlah_produk > 0) { ?>

            <div class="lihat-kategori-table-wrapper">
                <table class="lihat-kategori-table">

                    <thead>
                        <tr>
                            <th class="lihat-kategori-col-no">No.</th>
                            <th>Nama Produk</th>
                            <th>Harga</th>
                            <th>Stok</th>
                            <th class="lihat-kategori-col-action">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($daftar_produk as $index => $p) { ?>
                            <tr>
                                <td class="lihat-kategori-number">
                                    <?= $index + 1; ?>
                                </td>

                                <td>
                                    <div class="lihat-kategori-product-name">
                                        <div class="lihat-kategori-product-icon">▧</div>

                                        <span>
                                            <?= htmlspecialchars($p['nama_produk']); ?>
                                        </span>
                                    </div>
                                </td>

                                <td class="lihat-kategori-price">
                                    Rp <?= number_format((float)$p['harga'], 0, ',', '.'); ?>
                                </td>

                                <td>
                                    <span class="lihat-kategori-stock">
                                        <?= (int)$p['stok']; ?> pcs
                                    </span>
                                </td>

                                <td>
                                    <div class="lihat-kategori-actions">
                                        <a
                                            href="edit_produk.php?id=<?= (int)$p['id_produk']; ?>"
                                            class="lihat-kategori-edit-btn"
                                        >
                                            ✎ Edit
                                        </a>

                                        <a
                                            href="hapus_produk.php?id=<?= (int)$p['id_produk']; ?>"
                                            class="lihat-kategori-delete-btn"
                                            onclick="return confirm('Yakin ingin menghapus produk ini?');"
                                        >
                                            × Hapus
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>

                </table>
            </div>

        <?php } else { ?>

            <div class="lihat-kategori-empty">
                <div class="lihat-kategori-empty-icon">▧</div>

                <h3>Belum Ada Produk</h3>

                <p>
                    Belum ada produk dalam kategori
                    <strong><?= htmlspecialchars($kategori['nama_kategori']); ?></strong>.
                    Tambahkan produk agar muncul di daftar ini.
                </p>

                <a
                    href="tambah_produk_kategori.php?id_kategori=<?= (int)$kategori['id_kategori']; ?>"
                    class="lihat-kategori-add-btn"
                >
                    <span>＋</span> Tambah Produk Pertama
                </a>
            </div>

        <?php } ?>

    </div>

    <div class="lihat-kategori-footer">
        <span>Konveksi FR</span> · Manajemen Kategori dan Produk
    </div>

</div>

</body>
</html>
