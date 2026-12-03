```php
<?php
$current_page = basename($_SERVER['PHP_SELF']);

$menuAktif = [
    'dasboard_admin.php' => 'dashboard',

    'data_produk.php' => 'produk',
    'tambah_produk.php' => 'produk',
    'edit_produk.php' => 'produk',
    'tambah_produk_kategori.php' => 'produk',

    'kategori.php' => 'kategori',
    'lihat_kategori.php' => 'kategori',
    'tambah_kategori.php' => 'kategori',
    'edit_kategori.php' => 'kategori',

    'data_pelanggan.php' => 'pelanggan',
    'tambah_pelanggan.php' => 'pelanggan',
    'edit_pelanggan.php' => 'pelanggan',

    'data_pesanan.php' => 'pesanan',
    'detail_pesanan.php' => 'pesanan',

    'data_pembayaran.php' => 'pembayaran',
    'laporan_penjualan.php' => 'penjualan',
    'laporan.php' => 'laporan'
];

$halamanAktif = $menuAktif[$current_page] ?? '';
?>

<aside class="sidebar" id="sidebar">

    <a href="dasboard_admin.php" class="brand">
        <div class="brand-logo">
            <img src="assets/img/logo3.png" alt="Logo Konveksi FR">
        </div>

        <div class="brand-info">
            <h2>Konveksi FR</h2>
            <span>ADMIN PANEL</span>
        </div>
    </a>

    <div class="sidebar-divider"></div>

    <p class="menu-heading">MENU UTAMA</p>

    <nav class="sidebar-menu">

        <a href="dasboard_admin.php"
           class="menu-link <?= $halamanAktif === 'dashboard' ? 'active' : ''; ?>">
            <span class="menu-icon">⌂</span>
            <span class="menu-text">Dashboard</span>
        </a>

        <a href="data_produk.php"
           class="menu-link <?= $halamanAktif === 'produk' ? 'active' : ''; ?>">
            <span class="menu-icon">▧</span>
            <span class="menu-text">Produk</span>
        </a>

        <a href="kategori.php"
           class="menu-link <?= $halamanAktif === 'kategori' ? 'active' : ''; ?>">
            <span class="menu-icon">▤</span>
            <span class="menu-text">Kategori</span>
        </a>

        <a href="data_pelanggan.php"
           class="menu-link <?= $halamanAktif === 'pelanggan' ? 'active' : ''; ?>">
            <span class="menu-icon">♙</span>
            <span class="menu-text">Pelanggan</span>
        </a>

        <a href="data_pesanan.php"
           class="menu-link <?= $halamanAktif === 'pesanan' ? 'active' : ''; ?>">
            <span class="menu-icon">▣</span>
            <span class="menu-text">Pesanan</span>
        </a>

        <a href="data_pembayaran.php"
           class="menu-link <?= $halamanAktif === 'pembayaran' ? 'active' : ''; ?>">
            <span class="menu-icon">▱</span>
            <span class="menu-text">Pembayaran</span>
        </a>

        <p class="menu-heading menu-heading-spaced">ANALISIS BISNIS</p>

        <a href="laporan_penjualan.php"
           class="menu-link <?= $halamanAktif === 'penjualan' ? 'active' : ''; ?>">
            <span class="menu-icon">↗</span>
            <span class="menu-text">Penjualan</span>
        </a>

        <a href="laporan.php"
           class="menu-link <?= $halamanAktif === 'laporan' ? 'active' : ''; ?>">
            <span class="menu-icon">▥</span>
            <span class="menu-text">Laporan</span>
        </a>

    </nav>

    <div class="sidebar-bottom">

        <div class="sidebar-note">
            <span class="note-icon">✦</span>

            <div class="note-text">
                <strong>Make it beautiful</strong>
                <span>One order at a time.</span>
            </div>
        </div>

        <a href="logout.php" class="logout-link">
            <span class="menu-icon">↪</span>
            <span class="menu-text">Logout</span>
        </a>

    </div>

</aside>
```