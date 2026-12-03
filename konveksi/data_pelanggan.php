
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

// AMBIL DATA PELANGGAN
$query = mysqli_query(
    $conn,
    "SELECT * FROM pelanggan ORDER BY id_pelanggan DESC"
);

if (!$query) {
    die("Gagal mengambil data pelanggan: " . mysqli_error($conn));
}

$totalPelanggan = mysqli_num_rows($query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#fff5f9">

    <title>Data Pelanggan | Konveksi FR</title>

    <link rel="stylesheet" href="assets/css/admin.css?v=20261127">
<link rel="stylesheet" href="assets/css/data.css?v=20261127">

    <!-- FONT DASHBOARD -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@500;600;700&display=swap"
        rel="stylesheet"
    >
</head>

<body>

    <!-- SIDEBAR BERSAMA -->
    <?php include "sidebar.php"; ?>

    <!-- KONTEN UTAMA -->
    <main class="main">

        <!-- HEADER HALAMAN -->
        <header class="page-header">

            <div class="page-header-left">

                <button
                    type="button"
                    class="sidebar-toggle"
                    id="sidebarToggle"
                    aria-label="Tampilkan atau sembunyikan sidebar"
                    aria-expanded="true"
                >☰</button>

                <div class="page-header-text">
                    <span class="page-eyebrow">MANAJEMEN DATA</span>
                    <h1>Data Pelanggan</h1>
                    <p>Kelola informasi pelanggan Konveksi FR.</p>
                </div>

            </div>

            <div class="header-icon">♧</div>

        </header>

        <!-- KARTU DAFTAR PELANGGAN -->
        <section class="content-card">

            <div class="card-heading">

                <div>
                    <span class="section-eyebrow">DATA PELANGGAN</span>
                    <h2>Daftar Pelanggan</h2>
                    <p>Informasi pelanggan yang terdaftar di Konveksi FR.</p>
                </div>

                <span class="total-badge">
                    <span class="badge-dot"></span>
                    <?= $totalPelanggan; ?> pelanggan
                </span>

            </div>

            <!-- TABEL -->
            <div class="table-wrapper">

                <table>
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Nama Pelanggan</th>
                            <th>Alamat</th>
                            <th>No. HP</th>
                            
                        </tr>
                    </thead>

                    <tbody>

                        <?php if ($totalPelanggan > 0): ?>

                            <?php $no = 1; ?>

                            <?php while ($row = mysqli_fetch_assoc($query)): ?>
                                <tr>

                                    <td class="number-cell">
                                        <?= $no++; ?>
                                    </td>

                                    <td class="name-cell">
                                        <?= htmlspecialchars(
                                            $row['nama'] ?? '-',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ); ?>
                                    </td>

                                    <td class="address-cell">
                                        <?= htmlspecialchars(
                                            $row['alamat'] ?? '-',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ); ?>
                                    </td>

                                    <td class="phone-cell">
                                        <?= htmlspecialchars(
                                            $row['no_hp'] ?? '-',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ); ?>
                                    </td>

                        

                                </tr>
                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="5" class="empty-data">
                                    <div class="empty-icon">♧</div>
                                    <strong>Belum ada data pelanggan</strong>
                                    <p>Data pelanggan akan muncul di sini setelah tersedia.</p>
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>
                </table>

            </div>

            <!-- FOOTER KARTU -->
            <div class="table-footer">
                <span>Konveksi FR · Manajemen Pelanggan</span>
                <span>Total data: <strong><?= $totalPelanggan; ?></strong></span>
            </div>

        </section>

        <!-- FOOTER HALAMAN -->
        <footer class="footer">
            <span>© <?= date('Y'); ?> <strong>Konveksi FR</strong></span>
            <span>Designed with <span class="footer-heart">♥</span> in Pink</span>
        </footer>

    </main>

    <!-- FUNGSI TOGGLE SIDEBAR -->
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
