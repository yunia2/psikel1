
<?php
session_start();
include "koneksi.php";

// Cek login pelanggan
if (!isset($_SESSION['username'])) {
    header("Location: auth.php");
    exit;
}

// Data pencarian dan filter
$cari = trim($_GET['cari'] ?? '');
$id_kategori = isset($_GET['kategori']) ? (int)$_GET['kategori'] : 0;

// Ambil kategori
$kategori = mysqli_query(
    $conn,
    "SELECT * FROM kategori ORDER BY nama_kategori ASC"
);

// Ambil produk dengan pencarian dan filter kategori
$where = [];

if ($cari !== '') {
    $cari_sql = mysqli_real_escape_string($conn, $cari);
    $where[] = "nama_produk LIKE '%$cari_sql%'";
}

if ($id_kategori > 0) {
    $where[] = "id_kategori = $id_kategori";
}

$sql_produk = "SELECT * FROM produk";

if (!empty($where)) {
    $sql_produk .= " WHERE " . implode(" AND ", $where);
}

$sql_produk .= " ORDER BY id_produk DESC";

$produk = mysqli_query($conn, $sql_produk);

// Jumlah item dalam keranjang
$jumlah_keranjang = 0;

if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    $jumlah_keranjang = array_sum($_SESSION['cart']);
}

// Helper untuk menampilkan teks dengan aman
function e($nilai) {
    return htmlspecialchars((string)$nilai, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Konveksi FR | Fashion & Custom Wear</title>

    <link rel="stylesheet" href="assets/css/pelanggan.css?v=<?php echo time(); ?>">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
</head>

<body>

<!-- NAVBAR -->
<header class="store-navbar">
    <a href="dashboard_pelanggan.php" class="store-brand">
        <span class="store-brand-mark">FR</span>

        <span class="store-brand-text">
            <strong>Konveksi FR</strong>
            <small>WEAR YOUR STORY</small>
        </span>
    </a>

    <nav class="store-nav-links">
        <a href="dashboard_pelanggan.php" class="store-nav-link active">Beranda</a>
        <a href="#katalog" class="store-nav-link">Katalog</a>
        <a href="pilih_layanan.php" class="store-nav-link">Custom Wear</a>
    </nav>

    <div class="store-nav-actions">
        <a href="keranjang.php" class="store-cart" aria-label="Keranjang belanja">
            <span class="store-cart-icon">♧</span>
            <span class="store-cart-label">Keranjang</span>
            <span class="store-cart-badge"><?= (int)$jumlah_keranjang; ?></span>
        </a>

        <div class="store-user">
            <span class="store-user-avatar">
                <?= e(strtoupper(substr($_SESSION['username'], 0, 1))); ?>
            </span>

            <span class="store-user-name"><?= e($_SESSION['username']); ?></span>
        </div>

        <div class="store-account-menu">
            <a href="pesanan_saya.php">Pesanan Saya</a>
            <a href="riwayat_pesanan.php">Riwayat Pesanan</a>
            <a href="logout.php" class="store-logout">Logout ↗</a>
        </div>
    </div>
</header>

<main>

    <!-- HERO UTAMA -->
    <section class="store-hero">
        <div class="store-hero-glow"></div>
        <div class="store-hero-decoration store-hero-decoration-one"></div>
        <div class="store-hero-decoration store-hero-decoration-two"></div>

        <div class="store-hero-content">
            <div class="store-hero-tag">
                <span class="store-live-dot"></span>
                YOUR STYLE, YOUR STORY
            </div>

            <h1>
                Style that feels<br>
                <em>uniquely yours.</em>
            </h1>

            <p>
                Temukan pakaian favoritmu atau wujudkan desain impian
                bersama Konveksi FR. Dibuat untuk gaya yang punya cerita.
            </p>

            <div class="store-hero-actions">
                <a href="#katalog" class="store-btn-primary">
                    Jelajahi Koleksi <span>↗</span>
                </a>

                <a href="pilih_layanan.php" class="store-btn-secondary">
                    Buat Desain Custom
                </a>
            </div>

            <div class="store-hero-trust">
                <div class="store-trust-item">
                    <span class="store-trust-icon">✦</span>
                    <span>Koleksi pilihan</span>
                </div>

                <div class="store-trust-divider"></div>

                <div class="store-trust-item">
                    <span class="store-trust-icon">♡</span>
                    <span>Custom sesuai gayamu</span>
                </div>
            </div>
        </div>

        <div class="store-hero-art" aria-hidden="true">
            <div class="store-art-orbit store-art-orbit-one"></div>
            <div class="store-art-orbit store-art-orbit-two"></div>

            <div class="store-art-card store-art-card-back">
                <span>THE NEW EDIT</span>
                <div class="store-art-back-shape"></div>
            </div>

            <div class="store-art-card store-art-card-front">
                <div class="store-art-topline">
                    <span>FR.</span>
                    <span>COLLECTION 01</span>
                </div>

                <div class="store-shirt">
                    <svg viewBox="0 0 260 270" role="img" aria-label="Ilustrasi kaos fashion">
                        <defs>
                            <linearGradient id="shirtGradient" x1="0" y1="0" x2="1" y2="1">
                                <stop offset="0%" stop-color="#fff9fb"/>
                                <stop offset="100%" stop-color="#e9c7d6"/>
                            </linearGradient>
                        </defs>
                        <path d="M83 28 L104 16 Q130 33 156 16 L177 28 L228 65 L199 111 L173 95 L179 244 Q130 257 81 244 L87 95 L61 111 L32 65 Z"
                              fill="url(#shirtGradient)"
                              stroke="#d6a9bd"
                              stroke-width="2"
                              stroke-linejoin="round"/>
                        <path d="M104 17 Q108 51 130 51 Q152 51 156 17"
                              fill="none" stroke="#d6a9bd" stroke-width="3"/>
                        <text x="130" y="135" text-anchor="middle" fill="#a83f6d"
                              font-size="16" font-family="Georgia, serif" letter-spacing="4">YOUR</text>
                        <text x="130" y="157" text-anchor="middle" fill="#a83f6d"
                              font-size="16" font-family="Georgia, serif" letter-spacing="3">STORY</text>
                        <path d="M111 172 L149 172" stroke="#d18baa" stroke-width="2"/>
                        <text x="130" y="190" text-anchor="middle" fill="#a83f6d"
                              font-size="8" letter-spacing="2">KONVEKSI FR</text>
                    </svg>
                </div>

                <div class="store-art-bottomline">
                    <span>DESIGNED FOR YOU</span>
                    <span>✦</span>
                </div>
            </div>

            <div class="store-floating-note">
                <span class="store-floating-note-icon">✧</span>
                <span>
                    <strong>Made for your style</strong>
                    <small>Find your next favorite</small>
                </span>
            </div>

            <div class="store-hero-sparkle store-sparkle-one">✦</div>
            <div class="store-hero-sparkle store-sparkle-two">✧</div>
            <div class="store-hero-sparkle store-sparkle-three">✦</div>
        </div>

        <div class="store-hero-index">01 <span>/</span> YOUR NEXT FAVORITE</div>
    </section>

    <!-- CUSTOM BANNER -->
    <section class="store-custom-banner">
        <div class="store-custom-symbol">✳</div>

        <div class="store-custom-copy">
            <span>MAKE IT PERSONAL</span>
            <h2>Punya desain sendiri?</h2>
            <p>Mulai dari satuan hingga kebutuhan konveksi, wujudkan idemu bersama kami.</p>
        </div>

        <a href="pilih_layanan.php" class="store-custom-link">
            Mulai Pesan <span>↗</span>
        </a>
    </section>

    <!-- KATALOG -->
    <section class="store-catalog" id="katalog">

        <div class="store-catalog-heading">
            <div>
                <span class="store-section-eyebrow">CURATED FOR YOU</span>
                <h2>Temukan <em>gayamu.</em></h2>
                <p>Koleksi pilihan untuk melengkapi setiap cerita.</p>
            </div>

            <div class="store-catalog-count">
                <span class="store-count-number">
                    <?= mysqli_num_rows($produk); ?>
                </span>
                <span class="store-count-label">produk ditemukan</span>
            </div>
        </div>

        <!-- SEARCH -->
        <form method="get" action="dashboard_pelanggan.php" class="store-search-form">
            <div class="store-search-box">
                <span class="store-search-icon">⌕</span>

                <input
                    type="search"
                    name="cari"
                    value="<?= e($cari); ?>"
                    placeholder="Cari kaos, hoodie, kemeja, dan lainnya..."
                    aria-label="Cari produk"
                >

                <?php if ($id_kategori > 0) { ?>
                    <input type="hidden" name="kategori" value="<?= $id_kategori; ?>">
                <?php } ?>

                <?php if ($cari !== '') { ?>
                    <a href="dashboard_pelanggan.php<?= $id_kategori > 0 ? '?kategori=' . $id_kategori : ''; ?>"
                       class="store-search-clear">Hapus</a>
                <?php } ?>

                <button type="submit" class="store-search-submit">Cari Produk ↗</button>
            </div>
        </form>

        <!-- FILTER KATEGORI -->
        <div class="store-category-heading">
            <span>KATEGORI</span>
            <span class="store-category-line"></span>
        </div>

        <div class="store-category-list">
            <a
                href="dashboard_pelanggan.php<?= $cari !== '' ? '?cari=' . urlencode($cari) : ''; ?>"
                class="store-category-pill <?= $id_kategori === 0 ? 'active' : ''; ?>"
            >
                <span class="store-category-pill-icon">✧</span>
                Semua Produk
            </a>

            <?php while ($k = mysqli_fetch_assoc($kategori)) { ?>
                <a
                    href="?kategori=<?= (int)$k['id_kategori']; ?><?= $cari !== '' ? '&cari=' . urlencode($cari) : ''; ?>"
                    class="store-category-pill <?= $id_kategori === (int)$k['id_kategori'] ? 'active' : ''; ?>"
                >
                    <?= e($k['nama_kategori']); ?>
                </a>
            <?php } ?>
        </div>

        <!-- HASIL PENCARIAN -->
        <?php if ($cari !== '' || $id_kategori > 0) { ?>
            <div class="store-filter-status">
                <span>⌕</span>
                Menampilkan hasil
                <?php if ($cari !== '') { ?>
                    untuk <strong>“<?= e($cari); ?>”</strong>
                <?php } ?>
                <?php if ($id_kategori > 0) { ?>
                    dalam kategori terpilih
                <?php } ?>

                <a href="dashboard_pelanggan.php">Reset filter ×</a>
            </div>
        <?php } ?>

        <!-- GRID PRODUK -->
        <?php if (mysqli_num_rows($produk) > 0) { ?>

            <div class="store-product-grid">

                <?php while ($p = mysqli_fetch_assoc($produk)) { ?>

                    <?php
                    $gambar = trim($p['gambar'] ?? '');
                    $lokasi_gambar = "assets/img/" . $gambar;

                    if (
                        $gambar === '' ||
                        !is_file($lokasi_gambar)
                    ) {
                        $lokasi_gambar = "assets/img/no-image.png";
                    }

                    $nama_produk = $p['nama_produk'] ?? 'Produk';
                    $stok_produk = (int)($p['stok'] ?? 0);
                    ?>

                    <article class="store-product-card">

                        <div class="store-product-image-wrap">

                            <span class="store-product-label">KONVEKSI FR</span>

                            <a href="javascript:void(0)" class="store-product-image-link" aria-label="<?= e($nama_produk); ?>">
                                <img
                                    src="<?= e($lokasi_gambar); ?>"
                                    alt="<?= e($nama_produk); ?>"
                                    class="store-product-image"
                                    loading="lazy"
                                    onerror="this.onerror=null;this.src='assets/img/no-image.png';"
                                >
                            </a>

                            <div class="store-product-image-overlay"></div>

                            <span class="store-product-number">
                                FR.<?= str_pad((string)$p['id_produk'], 3, '0', STR_PAD_LEFT); ?>
                            </span>
                        </div>

                        <div class="store-product-info">

                            <div class="store-product-meta">
                                <span>EVERYDAY COLLECTION</span>

                                <?php if ($stok_produk > 0) { ?>
                                    <span class="store-stock-status">
                                        <span></span> Tersedia
                                    </span>
                                <?php } else { ?>
                                    <span class="store-stock-status out">
                                        Habis
                                    </span>
                                <?php } ?>
                            </div>

                            <h3><?= e($nama_produk); ?></h3>

                            <div class="store-product-bottom">
                                <div class="store-product-price">
                                    <small>Harga</small>
                                    <strong>Rp <?= number_format((float)$p['harga'], 0, ',', '.'); ?></strong>
                                </div>

                                <?php if ($stok_produk > 0) { ?>
                                    <form method="post" action="keranjang.php" class="store-add-form">
                                        <input
                                            type="hidden"
                                            name="id_produk"
                                            value="<?= (int)$p['id_produk']; ?>"
                                        >

                                        <button type="submit" name="tambah" class="store-add-cart"
                                                aria-label="Tambah <?= e($nama_produk); ?> ke keranjang">
                                            <span>＋</span>
                                        </button>
                                    </form>
                                <?php } else { ?>
                                    <button type="button" class="store-add-cart disabled" disabled
                                            aria-label="Stok habis">
                                        <span>—</span>
                                    </button>
                                <?php } ?>
                            </div>

                            <?php if ($stok_produk > 0 && $stok_produk <= 5) { ?>
                                <p class="store-low-stock">Stok terbatas · <?= $stok_produk; ?> pcs tersisa</p>
                            <?php } ?>

                        </div>
                    </article>

                <?php } ?>

            </div>

        <?php } else { ?>

            <div class="store-empty-state">
                <div class="store-empty-icon">⌕</div>
                <span class="store-section-eyebrow">NO RESULTS FOUND</span>
                <h3>Belum ada produk yang cocok.</h3>
                <p>Coba kata kunci lain atau pilih kategori yang berbeda.</p>
                <a href="dashboard_pelanggan.php" class="store-btn-primary">
                    Lihat Semua Produk ↗
                </a>
            </div>

        <?php } ?>

    </section>

    <!-- CTA BAWAH -->
    <section class="store-bottom-cta">
        <div class="store-bottom-cta-decoration">FR.</div>

        <div class="store-bottom-cta-content">
            <span>YOUR IDEA. YOUR IDENTITY.</span>
            <h2>Bukan sekadar pakaian.<br><em>Ceritakan gayamu.</em></h2>
            <p>Wujudkan desain yang terasa lebih personal bersama Konveksi FR.</p>
        </div>

        <a href="pilih_layanan.php" class="store-btn-light">
            Mulai Custom Sekarang <span>↗</span>
        </a>
    </section>

</main>

<!-- FOOTER -->
<footer class="store-footer">
    <a href="dashboard_pelanggan.php" class="store-footer-brand">
        <span class="store-footer-mark">FR</span>
        <span>Konveksi FR</span>
    </a>

    <p>Wear your story. Make it yours.</p>

    <span class="store-footer-copy">© <?= date('Y'); ?> Konveksi FR</span>
</footer>

</body>
</html>
