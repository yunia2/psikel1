
<?php
session_start();
include "koneksi.php";

if (!isset($_SESSION['role'])) {
    header("Location: auth.php");
    exit;
}

$produk = mysqli_query($conn, "
    SELECT produk.*, kategori.nama_kategori
    FROM produk
    LEFT JOIN kategori
        ON produk.id_kategori = kategori.id_kategori
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Produk - Konveksi FR</title>

    <link rel="stylesheet" href="assets/css/admin.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="assets/css/data.css?v=<?php echo time(); ?>">
</head>
<body>

    <?php include "sidebar.php"; ?>

    <main class="main">

        <div class="page-header">
            <div class="page-header-left">
                <div class="header-icon">♧</div>

                <div class="page-header-text">
                    <span class="page-eyebrow">MANAJEMEN PRODUK</span>
                    <h1>Data Produk</h1>
                    <p>Kelola produk dan persediaan Konveksi FR.</p>
                </div>
            </div>

            <a href="tambah_produk.php" class="btn-tambah">
                <span class="btn-tambah-icon">+</span>
                <span>Tambah Produk</span>
            </a>
        </div>

        <section class="content-card">

            <div class="card-heading">
                <div>
                    <span class="section-eyebrow">DAFTAR PRODUK</span>
                    <h2>Semua Produk</h2>
                    <p>Informasi produk, kategori, harga, dan stok.</p>
                </div>

                <div class="total-badge">
                    <span class="badge-dot"></span>
                    <?php echo $produk ? mysqli_num_rows($produk) : 0; ?> Produk
                </div>
            </div>

            <div class="table-wrapper">
                <table class="produk-table">
                    <thead>
                        <tr>
                            <th class="number-cell">No.</th>
                            <th>Gambar</th>
                            <th>Nama Produk</th>
                            <th>Kategori</th>
                            <th>Harga</th>
                            <th>Stok</th>
                            <th class="action-cell">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php
                        $no = 1;

                        if ($produk && mysqli_num_rows($produk) > 0) {
                            while ($p = mysqli_fetch_assoc($produk)) {
                        ?>
                            <tr>
                                <td class="number-cell">
                                    <?php echo $no++; ?>
                                </td>

                                <td>
                                    <?php if (!empty($p['gambar'])) { ?>
                                        <img
    src="assets/img/<?= htmlspecialchars(basename($p['gambar']), ENT_QUOTES, 'UTF-8'); ?>"
    alt="<?= htmlspecialchars($p['nama_produk'], ENT_QUOTES, 'UTF-8'); ?>"
    class="produk-img"
    onerror="this.onerror=null; this.alt='Gambar tidak ditemukan'; console.error('Gambar gagal dimuat:', this.src);"
>
                                    <?php } else { ?>
                                        <span class="no-image">Tidak ada gambar</span>
                                    <?php } ?>
                                </td>

                                <td class="name-cell">
                                    <?php echo htmlspecialchars($p['nama_produk']); ?>
                                </td>

                                <td>
                                    <span class="kategori-label">
                                        <?php echo htmlspecialchars($p['nama_kategori'] ?? 'Belum berkategori'); ?>
                                    </span>
                                </td>

                                <td class="harga-cell">
                                    Rp <?php echo number_format((float)$p['harga'], 0, ',', '.'); ?>
                                </td>

                                <td>
                                    <span class="stok-label">
                                        <?php echo (int)$p['stok']; ?>
                                    </span>
                                </td>

                                <td class="action-cell">
                                    <a
                                        href="edit_produk.php?id=<?php echo (int)$p['id_produk']; ?>"
                                        class="btn btn-edit"
                                    >
                                        Edit
                                    </a>
                                </td>
                            </tr>
                        <?php
                            }
                        } else {
                        ?>
                            <tr>
                                <td colspan="7" class="empty-data">
                                    <div class="empty-icon">♧</div>
                                    <strong>Belum Ada Produk</strong>
                                    <p>Produk yang ditambahkan akan muncul di sini.</p>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>

            <div class="table-footer">
                <span>Menampilkan data produk Konveksi FR</span>
                <span>Jumlah produk: <strong><?php echo $produk ? mysqli_num_rows($produk) : 0; ?></strong></span>
            </div>

        </section>

        <div class="footer">
            <span>© <?php echo date('Y'); ?> <strong>Konveksi FR</strong></span>
            <span>Dibuat dengan <span class="footer-heart">♥</span> untuk Konveksi FR</span>
        </div>

    </main>

</body>
</html>
