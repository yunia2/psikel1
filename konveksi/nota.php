
<?php
session_start();
include "koneksi.php";

if (!isset($_SESSION['username'])) {
    header("Location: auth.php");
    exit;
}

function rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

function aman($teks) {
    return htmlspecialchars((string)($teks ?? '-'), ENT_QUOTES, 'UTF-8');
}

$id = $_GET['id'] ?? '';

if (!ctype_digit((string)$id) || (int)$id < 1) {
    die("ID pesanan tidak valid.");
}

$id = (int)$id;

/* DATA PESANAN */
$stmt = mysqli_prepare($conn, "
    SELECT ps.*, pl.nama AS nama_pelanggan, pl.id_user
    FROM pesanan ps
    JOIN pelanggan pl ON ps.id_pelanggan = pl.id_pelanggan
    WHERE ps.id_pesanan = ?
    LIMIT 1
");

if (!$stmt) {
    die("Gagal mengambil data pesanan.");
}

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$d = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$d) {
    die("Pesanan tidak ditemukan.");
}

/* HAK AKSES */
if (
    ($_SESSION['role'] ?? '') !== 'admin' &&
    (int)$d['id_user'] !== (int)($_SESSION['id_user'] ?? 0)
) {
    die("Anda tidak memiliki akses ke nota ini.");
}

/* DATA PEMBAYARAN */
$stmtBayar = mysqli_prepare($conn, "
    SELECT *
    FROM pembayaran
    WHERE id_pesanan = ?
    ORDER BY id_pembayaran DESC
");

if (!$stmtBayar) {
    die("Gagal mengambil data pembayaran.");
}

mysqli_stmt_bind_param($stmtBayar, "i", $id);
mysqli_stmt_execute($stmtBayar);
$resultBayar = mysqli_stmt_get_result($stmtBayar);

$total_terkonfirmasi = 0;
$total_menunggu = 0;
$metode = '-';
$nama_pengirim = '-';
$bank_pengirim = '-';
$bukti = '';
$adaPembayaranTerbaru = false;

while ($p = mysqli_fetch_assoc($resultBayar)) {
    $konfirmasi = strtolower(trim($p['status_konfirmasi'] ?? ''));
    $nominal = (float)($p['nominal'] ?? 0);
    $pengajuan = (float)($p['jumlah_bayar'] ?? 0);

    if ($konfirmasi === 'dikonfirmasi') {
        $total_terkonfirmasi = max(
            $total_terkonfirmasi,
            $nominal
        );
    }

    if (in_array($konfirmasi, [
        'menunggu konfirmasi',
        'menunggu konfirmasi admin',
        'menunggu',
        'pending'
    ], true)) {
        $total_menunggu = max(
            $total_menunggu,
            $pengajuan
        );
    }

    if (!$adaPembayaranTerbaru) {
        $metode = $p['metode'] ?? '-';
        $nama_pengirim = $p['nama_pengirim'] ?? '-';
        $bank_pengirim = $p['bank'] ?? '-';
        $bukti = $p['bukti'] ?? '';
        $adaPembayaranTerbaru = true;
    }
}

mysqli_stmt_close($stmtBayar);

/*
 * TOTAL PESANAN SUDAH TERMASUK ONGKIR.
 * Jangan tambahkan ongkir sekali lagi.
 */
$total_pesanan = max(0, (float)($d['total'] ?? 0));
$ongkir = max(0, (float)($d['ongkir'] ?? 0));

$sudah_bayar = min(
    max(0, $total_terkonfirmasi),
    $total_pesanan
);

$sisa = max(0, $total_pesanan - $sudah_bayar);

if ($sisa <= 0) {
    $status_pembayaran = 'LUNAS';
    $kelas_status = 'lunas';
} elseif ($total_menunggu > 0) {
    $status_pembayaran = 'MENUNGGU KONFIRMASI';
    $kelas_status = 'menunggu';
} elseif ($sudah_bayar > 0) {
    $status_pembayaran = 'DP';
    $kelas_status = 'dp';
} else {
    $status_pembayaran = 'BELUM BAYAR';
    $kelas_status = 'belum';
}

/* JENIS PESANAN */
$jenis = strtolower(trim($d['jenis_pesanan'] ?? ''));

if (in_array($jenis, ['produk', 'pakaian jadi'], true)) {
    $jenis_label = 'Pakaian Jadi';
} elseif (in_array($jenis, ['custom', 'costum'], true)) {
    $jenis_label = 'Custom Design';
} elseif ($jenis === 'konveksi') {
    $jenis_label = 'Konveksi';
} else {
    $jenis_label = ucfirst($jenis ?: '-');
}

/* RINCIAN PRODUK */
$detailProduk = [];

$stmtDetail = mysqli_prepare($conn, "
    SELECT dp.id_produk, dp.jumlah, dp.subtotal,
           pr.nama_produk, pr.gambar
    FROM detail_pesanan dp
    LEFT JOIN produk pr ON pr.id_produk = dp.id_produk
    WHERE dp.id_pesanan = ?
");

if ($stmtDetail) {
    mysqli_stmt_bind_param($stmtDetail, "i", $id);
    mysqli_stmt_execute($stmtDetail);
    $resultDetail = mysqli_stmt_get_result($stmtDetail);

    while ($item = mysqli_fetch_assoc($resultDetail)) {
        $detailProduk[] = $item;
    }

    mysqli_stmt_close($stmtDetail);
}

/* MEMBER */
$id_pelanggan = (int)$d['id_pelanggan'];
$jumlah_selesai = 0;

$stmtMember = mysqli_prepare($conn, "
    SELECT COUNT(*) AS jumlah
    FROM pesanan
    WHERE id_pelanggan = ?
      AND LOWER(status) = 'selesai'
");

if ($stmtMember) {
    mysqli_stmt_bind_param($stmtMember, "i", $id_pelanggan);
    mysqli_stmt_execute($stmtMember);
    $resultMember = mysqli_stmt_get_result($stmtMember);
    $dataMember = mysqli_fetch_assoc($resultMember);
    $jumlah_selesai = (int)($dataMember['jumlah'] ?? 0);
    mysqli_stmt_close($stmtMember);
}

$member_aktif = $jumlah_selesai >= 5;

$tanggal = $d['tanggal_pesanan'] ?? $d['created_at'] ?? date('Y-m-d');
$alamat = $d['alamat'] ?? '';
$ekspedisi = $d['ekspedisi'] ?? '';
$resi = $d['resi'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nota Pesanan | Konveksi FR</title>
    <link rel="stylesheet" href="assets/css/nota.css?v=2">
</head>
<body>

<div class="page-bg">
    <div class="nota-shell">

        <header class="hero">
            <div class="brand">
                <div class="brand-symbol">FR</div>
                <div>
                    <p class="eyebrow">FASHION • CRAFT • QUALITY</p>
                    <h1>KONVEKSI <span>FR.</span></h1>
                    <p class="brand-subtitle">Setiap jahitan punya cerita.</p>
                </div>
            </div>

            <div class="receipt-label">
                <span class="receipt-icon">✦</span>
                <span>OFFICIAL RECEIPT</span>
                <strong>#<?= (int)$d['id_pesanan'] ?></strong>
            </div>
        </header>

        <section class="welcome">
            <div>
                <p class="eyebrow pink">TERIMA KASIH TELAH MEMILIH KAMI</p>
                <h2>Pesanan istimewa,<br><span>dibuat untukmu.</span></h2>
                <p class="welcome-text">
                    Berikut ringkasan pesanan dan pembayaran kamu.
                    Simpan nota ini sebagai bukti transaksi.
                </p>
            </div>

            <div class="status-card <?= aman($kelas_status) ?>">
                <span class="status-light"></span>
                <span class="status-caption">STATUS PEMBAYARAN</span>
                <strong><?= aman($status_pembayaran) ?></strong>
                <small>
                    <?= $status_pembayaran === 'LUNAS'
                        ? 'Pembayaran telah terpenuhi'
                        : ($total_menunggu > 0
                            ? 'Menunggu pemeriksaan admin'
                            : 'Informasi pembayaran pesanan') ?>
                </small>
            </div>
        </section>

        <section class="section">
            <div class="section-heading">
                <div class="section-number">01</div>
                <div>
                    <h3>Informasi Pesanan</h3>
                    <p>Detail transaksi kamu</p>
                </div>
            </div>

            <div class="info-grid">
                <div class="info-card">
                    <span>Nama Pelanggan</span>
                    <strong><?= aman($d['nama_pelanggan'] ?? '-') ?></strong>
                </div>

                <div class="info-card">
                    <span>Tanggal Pesanan</span>
                    <strong><?= aman($tanggal) ?></strong>
                </div>

                <div class="info-card">
                    <span>Jenis Pesanan</span>
                    <strong><?= aman($jenis_label) ?></strong>
                </div>

                <div class="info-card">
                    <span>Status Pesanan</span>
                    <strong><?= aman($d['status'] ?? 'Menunggu Pembayaran') ?></strong>
                </div>

                <div class="info-card">
                    <span>Keanggotaan</span>
                    <strong>
                        <?= $member_aktif ? '✦ Member Konveksi FR' : 'Pelanggan' ?>
                    </strong>
                </div>

                <div class="info-card">
                    <span>Nomor Pesanan</span>
                    <strong class="order-number">#<?= (int)$d['id_pesanan'] ?></strong>
                </div>
            </div>
        </section>

        <section class="section">
            <div class="section-heading">
                <div class="section-number">02</div>
                <div>
                    <h3>Produk Pilihanmu</h3>
                    <p>Rincian barang atau pesanan</p>
                </div>
            </div>

            <?php if (!empty($detailProduk)): ?>
                <div class="product-list">
                    <?php foreach ($detailProduk as $item): ?>
                        <?php
                        $namaProduk = $item['nama_produk']
                            ?? ('Produk #' . ($item['id_produk'] ?? '-'));

                        $gambarNama = trim((string)($item['gambar'] ?? ''));
                        $gambarPath = '';

                        if ($gambarNama !== '') {
                            if (preg_match('~^https?://~i', $gambarNama)) {
                                $gambarPath = $gambarNama;
                            } else {
                                $gambarNama = ltrim($gambarNama, '/');

                                $kandidat = [
                                    $gambarNama,
                                    'assets/img/' . $gambarNama,
                                    'assets/img/produk/' . basename($gambarNama)
                                ];

                                foreach ($kandidat as $path) {
                                    if (
                                        !preg_match('~^https?://~i', $path) &&
                                        is_file(__DIR__ . '/' . $path)
                                    ) {
                                        $gambarPath = $path;
                                        break;
                                    }
                                }
                            }
                        }
                        ?>

                        <article class="product-card">
                            <?php if ($gambarPath !== ''): ?>
                                <img
                                    class="product-image"
                                    src="<?= aman($gambarPath) ?>"
                                    alt="<?= aman($namaProduk) ?>"
                                >
                            <?php else: ?>
                                <div class="product-placeholder">
                                    <span>FR.</span>
                                    <small>PRODUCT</small>
                                </div>
                            <?php endif; ?>

                            <div class="product-info">
                                <span class="product-tag">KONVEKSI FR COLLECTION</span>
                                <h4><?= aman($namaProduk) ?></h4>
                                <p>Jumlah: <?= (int)($item['jumlah'] ?? 0) ?> item</p>
                            </div>

                            <div class="product-price">
                                <span>Subtotal</span>
                                <strong><?= rupiah($item['subtotal'] ?? 0) ?></strong>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-product">
                    <span>✦</span>
                    <p>Rincian produk belum tersedia.</p>
                    <small>
                        Pesanan mungkin menggunakan tabel khusus untuk
                        data custom atau konveksi.
                    </small>
                </div>
            <?php endif; ?>
        </section>

        <section class="section">
            <div class="section-heading">
                <div class="section-number">03</div>
                <div>
                    <h3>Informasi Pengiriman</h3>
                    <p>Detail tujuan pesanan</p>
                </div>
            </div>

            <div class="shipping-card">
                <div class="shipping-icon">↗</div>
                <div class="shipping-info">
                    <span>Alamat Tujuan</span>
                    <strong><?= aman($alamat ?: 'Belum tersedia') ?></strong>
                    <p>Ekspedisi: <?= aman($ekspedisi ?: 'Belum ditentukan') ?></p>
                    <p>Nomor resi: <?= aman($resi ?: 'Belum tersedia') ?></p>
                </div>
            </div>
        </section>

        <section class="payment-panel">
            <div class="section-heading">
                <div class="section-number">04</div>
                <div>
                    <h3>Ringkasan Pembayaran</h3>
                    <p>Rincian tagihan dan pembayaran</p>
                </div>
            </div>

            <div class="payment-method">
                <div>
                    <span>Metode Pembayaran</span>
                    <strong><?= aman($metode) ?></strong>
                </div>
                <div class="method-symbol">₨</div>
            </div>

            <div class="payment-details">
                <div class="payment-detail-item">
                    <span>Nama Pengirim</span>
                    <strong><?= aman($nama_pengirim ?: '-') ?></strong>
                </div>

                <div class="payment-detail-item">
                    <span>Bank Pengirim</span>
                    <strong>
                        <?= strtolower(trim($metode)) === 'tunai'
                            ? 'Tidak berlaku'
                            : aman($bank_pengirim ?: '-') ?>
                    </strong>
                </div>
            </div>

            <div class="money-row">
                <span>Total Tagihan</span>
                <strong><?= rupiah($total_pesanan) ?></strong>
            </div>

            <div class="money-row">
                <span>Ongkos Kirim (termasuk dalam total)</span>
                <strong><?= rupiah($ongkir) ?></strong>
            </div>

            <div class="money-row paid">
                <span>Sudah Dibayar & Dikonfirmasi</span>
                <strong><?= rupiah($sudah_bayar) ?></strong>
            </div>

            <?php if ($total_menunggu > 0): ?>
                <div class="pending-payment">
                    <div class="pending-top">
                        <span class="pending-icon">◷</span>
                        <div>
                            <strong>Menunggu Konfirmasi Admin</strong>
                            <p>Nominal pengajuan pembayaran</p>
                        </div>
                    </div>

                    <div class="pending-amount">
                        <?= rupiah($total_menunggu) ?>
                    </div>

                    <p class="pending-note">
                        Nominal ini belum dihitung sebagai pembayaran diterima.
                        Setelah admin mengonfirmasi, jumlah pembayaran dan
                        sisa tagihan akan diperbarui.
                    </p>
                </div>
            <?php endif; ?>

            <div class="grand-total">
                <div>
                    <span>SISA TAGIHAN</span>
                    <small>
                        <?= $sisa <= 0
                            ? 'Tidak ada tagihan tersisa'
                            : 'Menunggu penyelesaian pembayaran' ?>
                    </small>
                </div>
                <strong><?= rupiah($sisa) ?></strong>
            </div>

            <?php if ($status_pembayaran === 'LUNAS'): ?>
                <div class="notice success">
                    <span>✓</span>
                    <p>
                        <strong>Pembayaran lunas!</strong><br>
                        Terima kasih telah berbelanja di Konveksi FR.
                    </p>
                </div>
            <?php elseif ($total_menunggu > 0): ?>
                <div class="notice warning">
                    <span>!</span>
                    <p>
                        <strong>Pembayaran sedang diperiksa.</strong><br>
                        Mohon tunggu konfirmasi admin sebelum menganggap
                        pembayaran berhasil.
                    </p>
                </div>
            <?php else: ?>
                <div class="notice">
                    <span>i</span>
                    <p>
                        Pastikan pembayaran telah dikonfirmasi admin
                        agar status nota diperbarui.
                    </p>
                </div>
            <?php endif; ?>
        </section>

        <footer class="nota-footer">
            <div class="footer-star">✦</div>
            <h3>Terima kasih atas kepercayaanmu.</h3>
            <p>Konveksi FR — kualitas dalam setiap jahitan.</p>
            <span>NOTA DIGITAL • KONVEKSI FR</span>
        </footer>

        <div class="action-buttons">
            <button class="btn-primary" onclick="window.print()">
                <span>↗</span> Cetak / Simpan PDF
            </button>

            <a class="btn-secondary" href="dashboard_pelanggan.php">
                Kembali ke Dashboard
            </a>
        </div>

    </div>
</div>

</body>
</html>
