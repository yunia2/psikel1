
<?php
session_start();

if (!isset($_SESSION['username'])) {
    header("location:auth.php");
    exit;
}

$username = $_SESSION['username'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Pilih Layanan | Konveksi FR</title>

    <link rel="stylesheet" href="assets/css/pelanggan.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="assets/css/layanan.css?v=<?php echo time(); ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
</head>

<body class="layanan-body">

    <!-- NAVBAR -->
    <header class="layanan-navbar">
        <a href="dashboard_pelanggan.php" class="layanan-brand">
            <span class="layanan-brand-icon">FR</span>
            <span class="layanan-brand-text">
                <strong>Konveksi FR</strong>
                <small>Wear Your Story</small>
            </span>
        </a>

        <a href="dashboard_pelanggan.php" class="layanan-back">
            <span>←</span> Kembali ke Beranda
        </a>
    </header>

    <main class="layanan-main">

        <!-- INTRO -->
        <section class="layanan-intro">
            <span class="layanan-eyebrow">
                <span class="layanan-eyebrow-dot"></span>
                YOUR IDEA, OUR CREATION
            </span>

            <h1>Pilih Layanan<br>
                <span>Sesuai Kebutuhanmu.</span>
            </h1>

            <p>
                Punya ide menarik? Kami siap membantu mewujudkannya.
                Pilih layanan yang paling sesuai dengan kebutuhan pesananmu.
            </p>

            <div class="layanan-intro-decoration">✳</div>
        </section>

        <!-- PILIHAN LAYANAN -->
        <section class="layanan-grid">

            <!-- CUSTOM DESIGN -->
            <article class="layanan-card layanan-custom">

                <div class="layanan-card-top">
                    <span class="layanan-number">01</span>
                    <span class="layanan-tag">DESAIN BEBAS</span>
                </div>

                <div class="layanan-visual layanan-visual-custom">
                    <div class="layanan-visual-circle"></div>

                    <div class="layanan-visual-icon">
                        <svg viewBox="0 0 100 100" fill="none" aria-hidden="true">
                            <path d="M58 15L85 42L46 81L19 84L22 57L58 15Z"
                                  fill="#D979A1" stroke="#A83F6D" stroke-width="3"
                                  stroke-linejoin="round"/>
                            <path d="M22 57L46 81" stroke="#A83F6D" stroke-width="3"/>
                            <path d="M58 15L85 42" stroke="#FFF5F9" stroke-width="4"/>
                            <path d="M13 25L16 33L24 36L16 39L13 47L10 39L2 36L10 33L13 25Z"
                                  fill="#C85F8B"/>
                            <path d="M76 65L79 72L86 75L79 78L76 85L73 78L66 75L73 72L76 65Z"
                                  fill="#E8A6C1"/>
                        </svg>
                    </div>

                    <span class="layanan-visual-label">Make it yours ✦</span>
                </div>

                <div class="layanan-card-content">
                    <span class="layanan-card-category">PERSONALIZED PRODUCT</span>

                    <h2>Custom Design</h2>

                    <p>
                        Bebaskan kreativitasmu! Buat produk dengan desain sendiri,
                        unggah gambar atau logo, lalu sesuaikan ukuran dan detail
                        sesuai keinginanmu.
                    </p>

                    <ul class="layanan-features">
                        <li><span>✓</span> Desain sesuai keinginan</li>
                        <li><span>✓</span> Bisa menambahkan gambar atau logo</li>
                        <li><span>✓</span> Cocok untuk pesanan personal</li>
                    </ul>

                    <a href="custom.php" class="layanan-button layanan-button-custom">
                        <span>Mulai Custom</span>
                        <span class="layanan-button-arrow">↗</span>
                    </a>
                </div>
            </article>

            <!-- KONVEKSI -->
            <article class="layanan-card layanan-konveksi">

                <div class="layanan-card-top">
                    <span class="layanan-number">02</span>
                    <span class="layanan-tag">PESANAN MASSAL</span>
                </div>

                <div class="layanan-visual layanan-visual-konveksi">
                    <div class="layanan-visual-circle"></div>

                    <div class="layanan-visual-icon">
                        <svg viewBox="0 0 100 100" fill="none" aria-hidden="true">
                            <path d="M32 20L42 14H58L68 20L88 32L76 49L67 43V83H33V43L24 49L12 32L32 20Z"
                                  fill="#D979A1" stroke="#A83F6D" stroke-width="3"
                                  stroke-linejoin="round"/>
                            <path d="M42 14C42 23 46 28 50 28C54 28 58 23 58 14"
                                  stroke="#A83F6D" stroke-width="3"/>
                            <path d="M33 43V83M67 43V83" stroke="#A83F6D" stroke-width="2"
                                  stroke-dasharray="4 4"/>
                            <path d="M43 51H57V65H43V51Z" fill="#FFF5F9"
                                  stroke="#A83F6D" stroke-width="2"/>
                            <path d="M46 57H54" stroke="#A83F6D" stroke-width="2"/>
                        </svg>
                    </div>

                    <span class="layanan-visual-label">Made together ♡</span>
                </div>

                <div class="layanan-card-content">
                    <span class="layanan-card-category">BULK ORDER SERVICE</span>

                    <h2>Konveksi</h2>

                    <p>
                        Butuh seragam atau pakaian dalam jumlah banyak?
                        Pesan untuk kelas, komunitas, kantor, organisasi,
                        atau kebutuhan acara bersama.
                    </p>

                    <ul class="layanan-features">
                        <li><span>✓</span> Untuk pesanan dalam jumlah banyak</li>
                        <li><span>✓</span> Cocok untuk seragam dan komunitas</li>
                        <li><span>✓</span> Pilihan untuk kebutuhan kelompok</li>
                    </ul>

                    <a href="konveksi.php" class="layanan-button layanan-button-konveksi">
                        <span>Mulai Pesan</span>
                        <span class="layanan-button-arrow">↗</span>
                    </a>
                </div>
            </article>

        </section>

        <!-- INFORMASI BAWAH -->
        <section class="layanan-bottom-note">
            <div class="layanan-note-icon">♡</div>
            <div>
                <strong>Masih bingung memilih?</strong>
                <p>Pilih layanan sesuai jenis dan kebutuhan pesananmu.</p>
            </div>
        </section>

    </main>

    <footer class="layanan-footer">
        <a href="dashboard_pelanggan.php" class="layanan-footer-brand">Konveksi FR</a>
        <span>Dibuat dengan sepenuh hati untuk setiap idemu <span class="layanan-heart">♥</span></span>
    </footer>

</body>
</html>
