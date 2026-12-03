
<?php
session_start();
include "koneksi.php";

if (!isset($_SESSION['role'])) {
    header("Location: auth.php");
    exit;
}

$kategori = mysqli_query($conn, "
    SELECT kategori.*, COUNT(produk.id_produk) AS total_produk
    FROM kategori
    LEFT JOIN produk
        ON kategori.id_kategori = produk.id_kategori
    GROUP BY kategori.id_kategori
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Kategori - Konveksi FR</title>

    <link rel="stylesheet" href="assets/css/admin.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="assets/css/data.css?v=<?php echo time(); ?>">
</head>

<body>

    <?php include "sidebar.php"; ?>

    <main class="main">

        <div class="page-header">
            <div class="page-header-left">
                <div class="header-icon">▦</div>

                <div class="page-header-text">
                    <span class="page-eyebrow">MANAJEMEN KATEGORI</span>
                    <h1>Data Kategori</h1>
                    <p>Kelola dan atur kategori produk Konveksi FR.</p>
                </div>
            </div>

            <a href="tambah_kategori.php" class="btn-tambah">
                <span class="btn-tambah-icon">+</span>
                <span>Tambah Kategori</span>
            </a>
        </div>

        <section class="content-card">

            <div class="card-heading">
                <div>
                    <span class="section-eyebrow">DAFTAR KATEGORI</span>
                    <h2>Semua Kategori</h2>
                    <p>Lihat kategori beserta jumlah produk di dalamnya.</p>
                </div>

                <div class="total-badge">
                    <span class="badge-dot"></span>
                    <?php
                    echo $kategori
                        ? mysqli_num_rows($kategori)
                        : 0;
                    ?> Kategori
                </div>
            </div>

            <div class="kategori-grid">

                <?php if ($kategori && mysqli_num_rows($kategori) > 0) { ?>

                    <?php while ($k = mysqli_fetch_assoc($kategori)) { ?>

                        <article class="kategori-card">

                            <div class="kategori-card-top">
                                <div class="kategori-icon">▦</div>

                                <span class="kategori-status">
                                    Kategori
                                </span>
                            </div>

                            <div class="kategori-info">
                                <h3>
                                    <?= htmlspecialchars($k['nama_kategori']); ?>
                                </h3>

                                <p>
                                    Kategori produk Konveksi FR
                                </p>
                            </div>

                            <div class="kategori-total">
                                <span class="kategori-total-icon">▤</span>

                                <div>
                                    <strong>
                                        <?= (int) $k['total_produk']; ?> Produk
                                    </strong>
                                    <small>Jumlah produk dalam kategori</small>
                                </div>
                            </div>

                            <div class="kategori-actions">

                                <a
                                    href="lihat_kategori.php?id=<?= (int) $k['id_kategori']; ?>"
                                    class="kategori-btn kategori-btn-view"
                                >
                                    Lihat
                                </a>

                                <a
                                    href="edit_kategori.php?id=<?= (int) $k['id_kategori']; ?>"
                                    class="kategori-btn kategori-btn-edit"
                                >
                                    Edit
                                </a>

                                <a
                                    href="hapus_kategori.php?id=<?= (int) $k['id_kategori']; ?>"
                                    class="kategori-btn kategori-btn-delete"
                                    onclick="return confirm('Yakin ingin menghapus kategori ini?');"
                                >
                                    Hapus
                                </a>

                            </div>

                        </article>

                    <?php } ?>

                <?php } else { ?>

                    <div class="kategori-empty">
                        <div class="empty-icon">▦</div>
                        <strong>Belum Ada Kategori</strong>
                        <p>Tambahkan kategori untuk mengelompokkan produk.</p>
                    </div>

                <?php } ?>

            </div>

        </section>

        <div class="footer">
            <span>© <?= date('Y'); ?> <strong>Konveksi FR</strong></span>
            <span>Dibuat dengan <span class="footer-heart">♥</span> untuk Konveksi FR</span>
        </div>

    </main>

</body>
</html>
