
<?php
session_start();
include "koneksi.php";

// CEK LOGIN DAN ROLE ADMIN
if (
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'admin'
) {
    header("Location: auth.php");
    exit;
}

$current_page = basename($_SERVER['PHP_SELF']);

$username = htmlspecialchars(
    $_SESSION['username'] ?? 'Admin',
    ENT_QUOTES,
    'UTF-8'
);

// FUNGSI MENGHITUNG TOTAL DATA
function hitungData($conn, $tabel) {
    $tabelDiizinkan = [
        'pelanggan',
        'produk',
        'pesanan',
        'kategori'
    ];

    if (!in_array($tabel, $tabelDiizinkan, true)) {
        return 0;
    }

    $result = mysqli_query(
        $conn,
        "SELECT COUNT(*) AS total FROM `$tabel`"
    );

    if (!$result) {
        return 0;
    }

    $data = mysqli_fetch_assoc($result);

    return (int) ($data['total'] ?? 0);
}

$user = hitungData($conn, 'pelanggan');
$produk = hitungData($conn, 'produk');
$pesanan = hitungData($conn, 'pesanan');
$kategori = hitungData($conn, 'kategori');

$namaHari = [
    'Sunday' => 'Minggu',
    'Monday' => 'Senin',
    'Tuesday' => 'Selasa',
    'Wednesday' => 'Rabu',
    'Thursday' => 'Kamis',
    'Friday' => 'Jumat',
    'Saturday' => 'Sabtu'
];

$namaBulan = [
    1 => 'Januari',
    2 => 'Februari',
    3 => 'Maret',
    4 => 'April',
    5 => 'Mei',
    6 => 'Juni',
    7 => 'Juli',
    8 => 'Agustus',
    9 => 'September',
    10 => 'Oktober',
    11 => 'November',
    12 => 'Desember'
];

$hari = $namaHari[date('l')];
$tanggal = date('j');
$bulan = $namaBulan[(int) date('n')];
$tahun = date('Y');

$tanggalHariIni = $hari . ', ' . $tanggal . ' ' . $bulan . ' ' . $tahun;

// MENU SIDEBAR
$menuKategori = [
    'kategori.php',
    'lihat_kategori.php',
    'tambah_kategori.php',
    'edit_kategori.php'
];

$menuAktif = [
    'dasboard_admin.php' => 'dashboard',
    'data_produk.php' => 'produk',
    'kategori.php' => 'kategori',
    'lihat_kategori.php' => 'kategori',
    'tambah_kategori.php' => 'kategori',
    'edit_kategori.php' => 'kategori',
    'data_pelanggan.php' => 'pelanggan',
    'data_pesanan.php' => 'pesanan',
    'data_pembayaran.php' => 'pembayaran',
    'laporan_penjualan.php' => 'penjualan',
    'laporan.php' => 'laporan'
];

$halamanAktif = $menuAktif[$current_page] ?? '';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <meta
        name="theme-color"
        content="#fff5f9"
    >

    <title>Dashboard Admin | Konveksi FR</title>

    <link
        rel="stylesheet"
        href="assets/css/admin.css?v=<?php echo time(); ?>"
    >

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@500;600;700&display=swap"
        rel="stylesheet"
    >
</head>

<body>
<?php include "sidebar.php"; ?>
<!-- MAIN CONTENT -->
<main class="main">

    <!-- TOPBAR -->
    <header class="topbar">

        <div class="topbar-left">

            <button
                type="button"
                class="sidebar-toggle"
                id="sidebarToggle"
                aria-label="Tampilkan atau sembunyikan sidebar"
                aria-expanded="true"
            >☰</button>

            <div class="page-heading">
                <span class="page-eyebrow">OVERVIEW</span>
                <h1>Dashboard</h1>
                <p>Selamat datang kembali di panel admin Konveksi FR.</p>
            </div>

        </div>

        <div class="topbar-right">

            <div class="date-chip">
                <span class="date-icon">▦</span>
                <span><?= htmlspecialchars($tanggalHariIni, ENT_QUOTES, 'UTF-8'); ?></span>
            </div>

            <div class="profile-chip">
                <div class="profile-avatar">
                    <?= strtoupper(substr($_SESSION['username'] ?? 'A', 0, 1)); ?>
                </div>

                <div class="profile-details">
                    <strong><?= $username; ?></strong>
                    <span>Administrator</span>
                </div>

                <span class="profile-dot"></span>
            </div>

        </div>

    </header>

    <!-- HERO -->
    <section class="hero">

        <div class="hero-decoration hero-decoration-one"></div>
        <div class="hero-decoration hero-decoration-two"></div>

        <div class="hero-content">

            <div class="hero-badge">
                <span>✦</span>
                RUANG KERJA ADMIN
            </div>

            <h2>
                Kelola Konveksi,<br>
                <span>Wujudkan Karya Terbaik.</span>
            </h2>

            <p>
                Semua kebutuhan pengelolaan produk, pesanan,
                pelanggan, dan laporan bisnis dalam satu tempat.
                Lebih praktis, terorganisasi, dan efisien.
            </p>

            <a href="data_produk.php" class="hero-button">
                Kelola Produk
                <span>→</span>
            </a>

        </div>

        <div class="hero-art">

            <div class="art-orbit art-orbit-one"></div>
            <div class="art-orbit art-orbit-two"></div>

            <div class="art-glass-card">
                <div class="art-logo">
                    <img src="assets/img/logo3.png" alt="">
                </div>

                <div class="art-stars">✦ ✧ ✦</div>

                <div class="art-title">Konveksi FR</div>
                <div class="art-subtitle">CUSTOM MADE WITH LOVE</div>

                <div class="art-line"></div>

                <div class="art-caption">
                    Quality · Creativity · Trust
                </div>
            </div>

            <div class="floating-badge badge-top">
                <span>✦</span>
                <div>
                    <strong>Creative</strong>
                    <small>Every detail matters</small>
                </div>
            </div>

            <div class="floating-badge badge-bottom">
                <span>♡</span>
                <div>
                    <strong>Made with care</strong>
                    <small>For every customer</small>
                </div>
            </div>

        </div>

    </section>

    <!-- SECTION TITLE -->
    <section class="section-heading">

        <div>
            <span class="section-eyebrow">RINGKASAN DATA</span>
            <h2>Statistik Bisnis</h2>
            <p>Gambaran singkat data Konveksi FR saat ini.</p>
        </div>

        <div class="live-label">
            <span class="live-dot"></span>
            Data database
        </div>

    </section>

    <!-- STATISTIK -->
    <section class="card-container">

        <a href="data_produk.php" class="stat-card stat-pink">

            <div class="stat-top">
                <div class="stat-icon">▧</div>
                <span class="stat-arrow">↗</span>
            </div>

            <div class="stat-label">Total Produk</div>

            <div class="stat-bottom">
                <div class="stat-number">
                    <?= number_format($produk, 0, ',', '.'); ?>
                </div>

                <div class="stat-description">
                    Produk terdaftar
                </div>
            </div>

            <div class="stat-decoration"></div>

        </a>

        <a href="data_pelanggan.php" class="stat-card stat-purple">

            <div class="stat-top">
                <div class="stat-icon">♙</div>
                <span class="stat-arrow">↗</span>
            </div>

            <div class="stat-label">Total Pelanggan</div>

            <div class="stat-bottom">
                <div class="stat-number">
                    <?= number_format($user, 0, ',', '.'); ?>
                </div>

                <div class="stat-description">
                    Pelanggan terdaftar
                </div>
            </div>

            <div class="stat-decoration"></div>

        </a>

        <a href="data_pesanan.php" class="stat-card stat-peach">

            <div class="stat-top">
                <div class="stat-icon">▣</div>
                <span class="stat-arrow">↗</span>
            </div>

            <div class="stat-label">Total Pesanan</div>

            <div class="stat-bottom">
                <div class="stat-number">
                    <?= number_format($pesanan, 0, ',', '.'); ?>
                </div>

                <div class="stat-description">
                    Pesanan tercatat
                </div>
            </div>

            <div class="stat-decoration"></div>

        </a>

        <a href="kategori.php" class="stat-card stat-rose">

            <div class="stat-top">
                <div class="stat-icon">▤</div>
                <span class="stat-arrow">↗</span>
            </div>

            <div class="stat-label">Total Kategori</div>

            <div class="stat-bottom">
                <div class="stat-number">
                    <?= number_format($kategori, 0, ',', '.'); ?>
                </div>

                <div class="stat-description">
                    Kategori tersedia
                </div>
            </div>

            <div class="stat-decoration"></div>

        </a>

    </section>

    <!-- QUICK ACCESS -->
    <section class="quick-section">

        <div class="quick-heading">
            <div>
                <span class="section-eyebrow">AKSES CEPAT</span>
                <h2>Kelola Lebih Praktis</h2>
            </div>
        </div>

        <div class="quick-grid">

            <a href="data_produk.php" class="quick-card">
                <div class="quick-icon">＋</div>
                <div class="quick-text">
                    <strong>Kelola Produk</strong>
                    <span>Tambah dan atur produk</span>
                </div>
                <span class="quick-arrow">→</span>
            </a>

            <a href="data_pesanan.php" class="quick-card">
                <div class="quick-icon">▣</div>
                <div class="quick-text">
                    <strong>Kelola Pesanan</strong>
                    <span>Lihat data pesanan</span>
                </div>
                <span class="quick-arrow">→</span>
            </a>

            <a href="data_pembayaran.php" class="quick-card">
                <div class="quick-icon">▱</div>
                <div class="quick-text">
                    <strong>Pembayaran</strong>
                    <span>Periksa pembayaran</span>
                </div>
                <span class="quick-arrow">→</span>
            </a>

            <a href="laporan.php" class="quick-card">
                <div class="quick-icon">▥</div>
                <div class="quick-text">
                    <strong>Lihat Laporan</strong>
                    <span>Pantau laporan bisnis</span>
                </div>
                <span class="quick-arrow">→</span>
            </a>

        </div>

    </section>

    <!-- FOOTER -->
    <footer class="footer">
        <span>© <?= date('Y'); ?> <strong>Konveksi FR</strong></span>
        <span>Designed with <span class="footer-heart">♥</span> in Pink</span>
    </footer>

</main>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const sidebar = document.getElementById("sidebar");
    const sidebarToggle = document.getElementById("sidebarToggle");

    if (!sidebar || !sidebarToggle) {
        return;
    }

    sidebarToggle.addEventListener("click", function () {
        const isCollapsed = sidebar.classList.toggle("collapsed");

        document.body.classList.toggle(
            "sidebar-collapsed",
            isCollapsed
        );

        sidebarToggle.setAttribute(
            "aria-expanded",
            String(!isCollapsed)
        );
    });
});
</script>

</body>
</html>
