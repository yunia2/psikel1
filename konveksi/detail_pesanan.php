
<?php
session_start();
include "koneksi.php";

/* CEK LOGIN */
if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit;
}

/* CEK ID PESANAN */
if (
    !isset($_GET['id']) ||
    !ctype_digit((string)$_GET['id']) ||
    (int)$_GET['id'] < 1
) {
    die("ID pesanan tidak valid.");
}

$id_pesanan = (int)$_GET['id'];
$id_user = (int)$_SESSION['id_user'];

/* AMBIL PESANAN DAN CEK PEMILIK */
$stmt = mysqli_prepare($conn, "
    SELECT p.*, pl.nama
    FROM pesanan p
    JOIN pelanggan pl ON p.id_pelanggan = pl.id_pelanggan
    WHERE p.id_pesanan = ?
      AND pl.id_user = ?
    LIMIT 1
");

mysqli_stmt_bind_param($stmt, "ii", $id_pesanan, $id_user);
mysqli_stmt_execute($stmt);

$result_pesanan = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result_pesanan);
mysqli_stmt_close($stmt);

if (!$data) {
    http_response_code(404);
    die("Pesanan tidak ditemukan atau bukan milik akun kamu.");
}

/* FUNGSI RUPIAH */
function rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

/* FORMAT TANGGAL */
$tanggal_pesanan = !empty($data['tanggal_pesanan'])
    ? date('d M Y', strtotime($data['tanggal_pesanan']))
    : '-';

/* DETAIL CUSTOM */
$stmtCustom = mysqli_prepare($conn, "
    SELECT *
    FROM custom_order
    WHERE id_pesanan = ?
    LIMIT 1
");

mysqli_stmt_bind_param($stmtCustom, "i", $id_pesanan);
mysqli_stmt_execute($stmtCustom);

$result_custom = mysqli_stmt_get_result($stmtCustom);
$data_custom = mysqli_fetch_assoc($result_custom);
mysqli_stmt_close($stmtCustom);

/* DETAIL PRODUK BIASA */
$stmtDetail = mysqli_prepare($conn, "
    SELECT dp.*, pr.nama_produk, pr.gambar
    FROM detail_pesanan dp
    LEFT JOIN produk pr ON dp.id_produk = pr.id_produk
    WHERE dp.id_pesanan = ?
");

mysqli_stmt_bind_param($stmtDetail, "i", $id_pesanan);
mysqli_stmt_execute($stmtDetail);

$result_detail = mysqli_stmt_get_result($stmtDetail);

/* JENIS PESANAN */
$jenis_pesanan = strtolower(trim((string)($data['jenis_pesanan'] ?? '')));

$is_custom = (
    $data_custom !== null ||
    in_array($jenis_pesanan, ['custom', 'costum', 'konveksi'], true)
);

/* STATUS PENGIRIMAN */
$status_asli = trim((string)($data['status'] ?? ''));
$status_normal = strtolower($status_asli);

$daftar_status = [
    'menunggu pembayaran' => 'Menunggu Pembayaran',
    'belum bayar' => 'Menunggu Pembayaran',
    'menunggu konfirmasi admin' => 'Menunggu Konfirmasi Admin',
    'diproses' => 'Sedang Diproses',
    'diproses admin' => 'Sedang Diproses',
    'sedang diproses' => 'Sedang Diproses',
    'produksi' => 'Dalam Produksi',
    'sedang produksi' => 'Dalam Produksi',
    'siap dikirim' => 'Siap Dikirim',
    'dikirim' => 'Sedang Dikirim',
    'dalam pengiriman' => 'Sedang Dikirim',
    'selesai' => 'Pesanan Selesai',
    'pesanan diterima' => 'Pesanan Telah Diterima',
    'dibatalkan' => 'Pesanan Dibatalkan'
];

$label_status = $daftar_status[$status_normal]
    ?? ($status_asli !== '' ? ucfirst($status_asli) : 'Belum Ada Status');

$class_status = 'shipping-status-default';
$deskripsi_status = 'Informasi perkembangan pesanan kamu.';

if (in_array($status_normal, ['dikirim', 'dalam pengiriman'], true)) {
    $class_status = 'shipping-status-sent';
    $deskripsi_status = 'Pesanan sedang dalam perjalanan menuju alamat tujuan.';
} elseif (in_array($status_normal, ['selesai', 'pesanan diterima'], true)) {
    $class_status = 'shipping-status-done';
    $deskripsi_status = 'Pesanan telah selesai diterima.';
} elseif ($status_normal === 'dibatalkan') {
    $class_status = 'shipping-status-cancelled';
    $deskripsi_status = 'Pesanan ini telah dibatalkan.';
} elseif ($status_normal === 'siap dikirim') {
    $class_status = 'shipping-status-ready';
    $deskripsi_status = 'Pesanan sudah siap untuk dikirim.';
} elseif (
    in_array(
        $status_normal,
        ['diproses', 'diproses admin', 'sedang diproses', 'produksi', 'sedang produksi'],
        true
    )
) {
    $class_status = 'shipping-status-process';
    $deskripsi_status = 'Pesanan sedang dikerjakan oleh tim Konveksi FR.';
} elseif (
    in_array(
        $status_normal,
        ['menunggu pembayaran', 'belum bayar', 'menunggu konfirmasi admin'],
        true
    )
) {
    $deskripsi_status = 'Pesanan menunggu penyelesaian proses pembayaran.';
}

/* INFORMASI PEMBAYARAN */
$total_pesanan = (float)($data['total'] ?? 0);
$total_dibayar = 0;
$metode_pembayaran = [];
$kolom_pembayaran = [];

$result_kolom = mysqli_query($conn, "SHOW COLUMNS FROM pembayaran");

if ($result_kolom) {
    while ($kolom = mysqli_fetch_assoc($result_kolom)) {
        $kolom_pembayaran[] = $kolom['Field'];
    }
}

/*
 * Hanya pembayaran yang sudah dikonfirmasi
 * yang dihitung sebagai uang yang diterima.
 */
if (
    in_array('id_pesanan', $kolom_pembayaran, true) &&
    in_array('nominal', $kolom_pembayaran, true)
) {
    $stmtBayar = mysqli_prepare(
        $conn,
        "SELECT * FROM pembayaran WHERE id_pesanan = ?"
    );

    mysqli_stmt_bind_param($stmtBayar, "i", $id_pesanan);
    mysqli_stmt_execute($stmtBayar);

    $result_bayar = mysqli_stmt_get_result($stmtBayar);

    while ($bayar = mysqli_fetch_assoc($result_bayar)) {
        $status_bayar = strtolower(
            trim((string)($bayar['status'] ?? ''))
        );

        $status_konfirmasi = strtolower(
            trim((string)($bayar['status_konfirmasi'] ?? ''))
        );

        $ditolak = in_array(
            $status_bayar,
            ['ditolak', 'gagal', 'dibatalkan', 'batal', 'rejected', 'failed', 'cancelled'],
            true
        );

        $dikonfirmasi = (
            !in_array('status_konfirmasi', $kolom_pembayaran, true) ||
            in_array(
                $status_konfirmasi,
                ['dikonfirmasi', 'terkonfirmasi', 'berhasil', 'diterima', 'success', 'confirmed'],
                true
            )
        );

        if (!$ditolak && $dikonfirmasi) {
            $total_dibayar += (float)($bayar['nominal'] ?? 0);
        }

        foreach (
            ['bank', 'nama_bank', 'metode', 'metode_pembayaran']
            as $kolom_metode
        ) {
            if (
                in_array($kolom_metode, $kolom_pembayaran, true) &&
                !empty($bayar[$kolom_metode])
            ) {
                $metode_pembayaran[] = trim(
                    (string)$bayar[$kolom_metode]
                );
            }
        }
    }

    mysqli_stmt_close($stmtBayar);
}

$metode_pembayaran = array_values(array_unique($metode_pembayaran));

$nama_metode_pembayaran = !empty($metode_pembayaran)
    ? implode(' / ', $metode_pembayaran)
    : 'Belum ada pembayaran';

/* HITUNG SISA PEMBAYARAN */
$total_dibayar = min($total_dibayar, $total_pesanan);
$sisa_pembayaran = max(0, $total_pesanan - $total_dibayar);

if ($total_dibayar <= 0) {
    $status_pembayaran = 'Belum Bayar';
} elseif ($sisa_pembayaran <= 0) {
    $status_pembayaran = 'LUNAS';
} else {
    $status_pembayaran = 'DP';
}

/* DESAIN CUSTOM */
$nama_desain = basename((string)($data_custom['desain'] ?? ''));
$path_desain = "assets/img/custom/" . $nama_desain;

$desain_ada = (
    $nama_desain !== '' &&
    is_file(__DIR__ . '/' . $path_desain)
);

/* ESCAPE HTML */
function e($nilai) {
    return htmlspecialchars((string)$nilai, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Detail Pesanan | Konveksi FR</title>

    <link rel="stylesheet" href="assets/css/detail.css?v=1">
</head>

<body>

<nav class="detail-navbar">
    <a href="dashboard_pelanggan.php" class="detail-brand">
        <span class="brand-icon">FR</span>
        <span class="brand-text">
            <strong>Konveksi FR</strong>
            <small>Fashion &amp; Custom Wear</small>
        </span>
    </a>

    <a href="dashboard_pelanggan.php" class="navbar-back">
        ← Kembali Ke Dashboard
    </a>
</nav>

<main class="detail-main">

    <div class="detail-heading">
        <div>
            <p class="detail-eyebrow">INFORMASI PESANAN</p>
            <h1>Detail Pesanan<span>.</span></h1>
            <p class="detail-subtitle">
                Semua informasi mengenai pesanan kamu dalam satu halaman.
            </p>
        </div>

        <div class="detail-order-number">
            <span>Nomor Pesanan</span>
            <strong>#ORD-<?php echo (int)$data['id_pesanan']; ?></strong>
        </div>
    </div>

    <!-- INFORMASI PESANAN -->
    <section class="detail-card">
        <div class="card-heading">
            <span class="card-icon">01</span>
            <div>
                <h2>Informasi Pesanan</h2>
                <p>Data utama pesanan kamu</p>
            </div>
        </div>

        <div class="detail-info-grid">
            <div class="detail-info-box">
                <label>ID Pesanan</label>
                <p>#<?php echo (int)$data['id_pesanan']; ?></p>
            </div>

            <div class="detail-info-box">
                <label>Tanggal Pesanan</label>
                <p><?php echo e($tanggal_pesanan); ?></p>
            </div>

            <div class="detail-info-box">
                <label>Nama Pelanggan</label>
                <p><?php echo e($data['nama'] ?? '-'); ?></p>
            </div>

            <div class="detail-info-box">
                <label>Jenis Pesanan</label>
                <p><?php echo e(ucfirst($jenis_pesanan ?: '-')); ?></p>
            </div>
        </div>
    </section>

    <!-- ALAMAT PENGIRIMAN -->
    <section class="detail-card">
        <div class="card-heading">
            <span class="card-icon">02</span>
            <div>
                <h2>Alamat Pengiriman</h2>
                <p>Alamat tujuan pesanan</p>
            </div>
        </div>

        <div class="address-panel">
            <span class="address-symbol">⌖</span>
            <p><?php echo nl2br(e($data['alamat'] ?? '-')); ?></p>
        </div>
    </section>

    <!-- STATUS DAN INFORMASI PENGIRIMAN -->
    <section class="detail-card">
        <div class="card-heading">
            <span class="card-icon">03</span>
            <div>
                <h2>Status Pengiriman</h2>
                <p>Perkembangan pesanan kamu</p>
            </div>
        </div>

        <div class="shipping-status-panel">
            <div class="shipping-status-icon">↗</div>

            <div class="shipping-status-content">
                <span>Status Pesanan Saat Ini</span>

                <strong class="<?php echo e($class_status); ?>">
                    <?php echo e($label_status); ?>
                </strong>

                <p><?php echo e($deskripsi_status); ?></p>
            </div>
        </div>

        <div class="detail-info-grid shipping-info-grid">
            <div class="detail-info-box">
                <label>Ekspedisi / Pengiriman</label>
                <p>
                    <?php
                    echo e(
                        !empty($data['ekspedisi'])
                            ? $data['ekspedisi']
                            : 'Belum ditentukan'
                    );
                    ?>
                </p>
            </div>

            <div class="detail-info-box">
                <label>Nomor Resi</label>
                <p>
                    <?php
                    echo e(
                        !empty($data['resi'])
                            ? $data['resi']
                            : 'Belum tersedia'
                    );
                    ?>
                </p>
            </div>
        </div>
    </section>

    <!-- DETAIL CUSTOM / KONVEKSI -->
    <?php if ($is_custom) { ?>

        <section class="detail-card">
            <div class="card-heading">
                <span class="card-icon">04</span>
                <div>
                    <h2>Detail Custom Baju</h2>
                    <p>Spesifikasi pakaian yang dipesan</p>
                </div>
            </div>

            <?php if ($data_custom) { ?>

                <div class="detail-info-grid">
                    <div class="detail-info-box">
                        <label>Nama Pemesan</label>
                        <p><?php echo e($data_custom['nama_pemesan'] ?? '-'); ?></p>
                    </div>

                    <div class="detail-info-box">
                        <label>Jenis Pakaian</label>
                        <p><?php echo e($data_custom['jenis_pakaian'] ?? '-'); ?></p>
                    </div>

                    <div class="detail-info-box">
                        <label>Ukuran</label>
                        <p><?php echo e($data_custom['ukuran'] ?? '-'); ?></p>
                    </div>

                    <div class="detail-info-box">
                        <label>Warna</label>
                        <p><?php echo e($data_custom['warna'] ?? '-'); ?></p>
                    </div>

                    <div class="detail-info-box">
                        <label>Jumlah</label>
                        <p><?php echo (int)($data_custom['jumlah'] ?? 0); ?> pcs</p>
                    </div>

                    <div class="detail-info-box">
                        <label>Bahan</label>
                        <p><?php echo e($data_custom['bahan'] ?? '-'); ?></p>
                    </div>

                    <div class="detail-info-box">
                        <label>Status Custom</label>
                        <p><?php echo e($data_custom['status'] ?? '-'); ?></p>
                    </div>
                </div>

                <div class="detail-extra">
                    <h3>Desain Pesanan</h3>

                    <?php if ($desain_ada) { ?>
                        <a
                            href="<?php echo e($path_desain); ?>"
                            target="_blank"
                            rel="noopener"
                            class="design-link"
                        >
                            <img
                                src="<?php echo e($path_desain); ?>"
                                alt="Desain pesanan"
                            >
                            <span>Lihat desain ukuran penuh ↗</span>
                        </a>
                    <?php } else { ?>
                        <p class="muted-text">File desain belum tersedia.</p>
                    <?php } ?>
                </div>

                <div class="detail-extra">
                    <h3>Catatan Pesanan</h3>
                    <div class="note-panel">
                        <?php
                        echo nl2br(e($data_custom['catatan'] ?? '-'));
                        ?>
                    </div>
                </div>

            <?php } else { ?>

                <div class="notice-panel">
                    Data detail custom untuk pesanan ini belum ditemukan.
                </div>

            <?php } ?>
        </section>

    <?php } else { ?>

        <!-- PRODUK BIASA -->
        <section class="detail-card">
            <div class="card-heading">
                <span class="card-icon">04</span>
                <div>
                    <h2>Produk yang Dipesan</h2>
                    <p>Daftar produk dalam pesanan kamu</p>
                </div>
            </div>

            <?php if (mysqli_num_rows($result_detail) > 0) { ?>

                <div class="product-list">

                    <?php while ($d = mysqli_fetch_assoc($result_detail)) { ?>

                        <?php
                        $gambar = trim((string)($d['gambar'] ?? ''));

                        if ($gambar !== '') {
                            $lokasi_gambar = 'assets/img/' . ltrim($gambar, '/');
                        } else {
                            $lokasi_gambar = 'assets/img/no-image.png';
                        }
                        ?>

                        <article class="product-item">
                            <img
                                class="product-image"
                                src="<?php echo e($lokasi_gambar); ?>"
                                alt="<?php echo e($d['nama_produk'] ?? 'Produk'); ?>"
                                onerror="this.onerror=null;this.src='assets/img/no-image.png';"
                            >

                            <div class="product-info">
                                <h3>
                                    <?php echo e($d['nama_produk'] ?? 'Produk tidak ditemukan'); ?>
                                </h3>

                                <p>
                                    Jumlah:
                                    <strong><?php echo (int)($d['jumlah'] ?? 0); ?> pcs</strong>
                                </p>
                            </div>

                            <div class="product-subtotal">
                                <span>Subtotal</span>
                                <strong>
                                    <?php echo rupiah($d['subtotal'] ?? 0); ?>
                                </strong>
                            </div>
                        </article>

                    <?php } ?>

                </div>

            <?php } else { ?>

                <div class="empty-products">
                    <span>♡</span>
                    <h3>Detail produk belum tersedia</h3>
                    <p>Belum ada data produk yang tercatat untuk pesanan ini.</p>
                </div>

            <?php } ?>
        </section>

    <?php } ?>

    <!-- INFORMASI PEMBAYARAN -->
    <section class="detail-card">
        <div class="card-heading">
            <span class="card-icon">05</span>
            <div>
                <h2>Informasi Pembayaran</h2>
                <p>Ringkasan pembayaran pesanan kamu</p>
            </div>
        </div>

        <div class="payment-status-line">
            <span>Status Pembayaran</span>

            <strong class="<?php
                echo $status_pembayaran === 'LUNAS'
                    ? 'payment-badge-paid'
                    : ($status_pembayaran === 'DP'
                        ? 'payment-badge-dp'
                        : 'payment-badge-unpaid');
            ?>">
                <?php echo e($status_pembayaran); ?>
            </strong>
        </div>

        <div class="detail-info-grid payment-info-grid">
            <div class="detail-info-box">
                <label>Bank / Metode Pembayaran</label>
                <p><?php echo e($nama_metode_pembayaran); ?></p>
            </div>

            <div class="detail-info-box">
                <label>Sudah Dibayar</label>
                <p class="payment-price"><?php echo rupiah($total_dibayar); ?></p>
            </div>

            <div class="detail-info-box">
                <label>Belum Dibayar</label>
                <p class="payment-price"><?php echo rupiah($sisa_pembayaran); ?></p>
            </div>
        </div>
    </section>

    <!-- TOTAL PEMBAYARAN -->
    <section class="payment-total-card">
        <div>
            <span class="total-caption">TOTAL SELURUH PEMBAYARAN</span>
            <p>Total biaya pesanan kamu</p>
        </div>

        <strong><?php echo rupiah($total_pesanan); ?></strong>
    </section>

    <div class="detail-bottom">
        <a href="pesanan_saya.php" class="back-to-orders">
            <span>←</span> Kembali ke Pesanan Saya
        </a>
    </div>

</main>

<footer class="detail-footer">
    <p>© <?php echo date('Y'); ?> Konveksi FR · Made with care ♡</p>
</footer>

</body>
</html>

<?php
mysqli_stmt_close($stmtDetail);
?>
