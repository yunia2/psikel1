```php
<?php
session_start();
include "koneksi.php";

/* CEK LOGIN */
if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit;
}

$id_user = (int) $_SESSION['id_user'];

function rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

function aman($teks) {
    return htmlspecialchars((string)($teks ?? '-'), ENT_QUOTES, 'UTF-8');
}

/* AMBIL DATA PELANGGAN */
$stmtPelanggan = mysqli_prepare(
    $conn,
    "SELECT id_pelanggan, nama
     FROM pelanggan
     WHERE id_user = ?
     LIMIT 1"
);

if (!$stmtPelanggan) {
    die("Gagal menyiapkan data pelanggan.");
}

mysqli_stmt_bind_param($stmtPelanggan, "i", $id_user);
mysqli_stmt_execute($stmtPelanggan);
$resultPelanggan = mysqli_stmt_get_result($stmtPelanggan);
$pelanggan = mysqli_fetch_assoc($resultPelanggan);
mysqli_stmt_close($stmtPelanggan);

if (!$pelanggan) {
    die("Data pelanggan tidak ditemukan.");
}

$id_pelanggan = (int) $pelanggan['id_pelanggan'];

/* AMBIL PESANAN AKTIF DAN PEMBAYARAN
   PESANAN SELESAI TIDAK DITAMPILKAN DI HALAMAN INI
*/
$stmtPesanan = mysqli_prepare(
    $conn,
    "SELECT
        ps.id_pesanan,
        ps.jenis_pesanan,
        ps.tanggal_pesanan,
        ps.total,
        ps.status AS status_pesanan,
        ps.resi,
        ps.ekspedisi,
        ps.ongkir,

        COALESCE(
            (
                SELECT
                    CASE
                        WHEN LOWER(TRIM(COALESCE(pb.status_konfirmasi, '')))
                             IN (
                                 'menunggu konfirmasi',
                                 'menunggu konfirmasi admin',
                                 'menunggu',
                                 'pending'
                             )
                             AND pb.jumlah_bayar > 0
                            THEN 'Menunggu Konfirmasi Admin'

                        WHEN LOWER(TRIM(COALESCE(pb.status_konfirmasi, '')))
                             = 'dikonfirmasi'
                            THEN UPPER(COALESCE(pb.status, 'BELUM BAYAR'))

                        ELSE 'Belum Bayar'
                    END
                FROM pembayaran pb
                WHERE pb.id_pesanan = ps.id_pesanan
                ORDER BY pb.id_pembayaran DESC
                LIMIT 1
            ),
            'Belum Bayar'
        ) AS status_pembayaran,

        COALESCE(
            (
                SELECT SUM(pb.nominal)
                FROM pembayaran pb
                WHERE pb.id_pesanan = ps.id_pesanan
                  AND LOWER(TRIM(COALESCE(pb.status_konfirmasi, '')))
                      = 'dikonfirmasi'
            ),
            0
        ) AS total_dibayar

    FROM pesanan ps
    WHERE ps.id_pelanggan = ?
      AND (
          ps.status IS NULL
          OR LOWER(TRIM(ps.status)) <> 'selesai'
      )
    ORDER BY ps.id_pesanan DESC"
);

if (!$stmtPesanan) {
    die("Gagal menyiapkan data pesanan.");
}

mysqli_stmt_bind_param($stmtPesanan, "i", $id_pelanggan);
mysqli_stmt_execute($stmtPesanan);
$pesanan = mysqli_stmt_get_result($stmtPesanan);

if (!$pesanan) {
    die("Gagal mengambil data pesanan.");
}

$total_pesanan = mysqli_num_rows($pesanan);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Saya | Konveksi FR</title>

    <link rel="stylesheet"
          href="assets/css/sayapesan.css?v=<?php echo time(); ?>">

    <style>
        .order-alert {
            padding: 13px 16px;
            margin-bottom: 20px;
            border-radius: 8px;
        }

        .order-alert.success {
            background: #e8f7ed;
            color: #176534;
        }

        .order-alert.error {
            background: #fdeaea;
            color: #9b1c1c;
        }

        .order-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 7px;
        }

        .action-pay,
        .action-received,
        .action-detail,
        .action-note {
            display: inline-block;
            padding: 9px 12px;
            border: 0;
            border-radius: 7px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
            text-align: center;
            cursor: pointer;
            white-space: nowrap;
        }

        .action-pay {
            color: #fff !important;
            background: #176b45;
        }

        .action-pay:hover {
            background: #105536;
        }

        .action-received {
            color: #fff !important;
            background: #2463a6;
        }

        .action-received:hover {
            background: #194b80;
        }

        .action-detail {
            color: #fff !important;
            background: #475569;
        }

        .action-note {
            color: #fff !important;
            background: #80602b;
        }

        .order-shipping-info {
            margin-top: 5px;
            font-size: 12px;
            line-height: 1.6;
            overflow-wrap: anywhere;
        }

        .order-shipping-info strong {
            display: block;
        }

        .action-disabled {
            display: inline-block;
            padding: 8px 10px;
            border-radius: 7px;
            background: #eeeeee;
            color: #777;
            font-size: 12px;
        }

        @media (max-width: 768px) {
            .order-table-wrapper {
                overflow-x: auto;
            }

            .order-table {
                min-width: 850px;
            }
        }
    </style>
</head>

<body>

<nav class="order-navbar">
    <a href="dashboard_pelanggan.php" class="order-brand">
        <span class="brand-icon">FR</span>
        <span class="brand-text">
            <strong>Konveksi FR</strong>
            <small>Fashion & Custom Wear</small>
        </span>
    </a>

    <a href="dashboard_pelanggan.php" class="back-btn">
        <span>←</span> Dashboard
    </a>
</nav>

<main class="order-main">

    <section class="order-heading">
        <div>
            <p class="order-eyebrow">PESANAN ANDA</p>
            <h1>Pesanan Saya<span>.</span></h1>
            <p class="order-description">
                Pantau status pesanan dan pembayaran kamu di sini.
            </p>
        </div>

        <div class="order-count">
            <span class="count-number"><?php echo $total_pesanan; ?></span>
            <span class="count-label">Total Pesanan Aktif</span>
        </div>
    </section>

    <section class="order-content">

        <?php if (isset($_GET['diterima'])): ?>
            <div class="order-alert success">
                Pesanan berhasil dikonfirmasi telah diterima dan dipindahkan ke riwayat pesanan. Terima kasih!
            </div>
        <?php elseif (isset($_GET['gagal'])): ?>
            <?php
            $alasan = [
                'id' => 'ID pesanan tidak valid.',
                'pesanan' => 'Pesanan tidak ditemukan atau bukan milik akun kamu.',
                'status' => 'Pesanan hanya bisa dikonfirmasi setelah berstatus Dikirim.',
                'belum_lunas' => 'Lunasi sisa pembayaran terlebih dahulu sebelum mengonfirmasi penerimaan.',
                'konfirmasi' => 'Konfirmasi penerimaan gagal. Silakan coba lagi.'
            ];
            ?>
            <div class="order-alert error">
                <?php echo aman($alasan[$_GET['gagal']] ?? 'Terjadi kesalahan.'); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['pembayaran'])): ?>
            <div class="order-alert success">
                Pembayaran berhasil diajukan. Tunggu konfirmasi admin.
            </div>
        <?php endif; ?>

        <?php if ($total_pesanan > 0): ?>

            <div class="order-table-wrapper">
                <table class="order-table">
                    <thead>
                        <tr>
                            <th>Pesanan</th>
                            <th>Tanggal</th>
                            <th>Total</th>
                            <th>Status Pesanan</th>
                            <th>Pembayaran</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php while ($p = mysqli_fetch_assoc($pesanan)): ?>

                        <?php
                        $id = (int) $p['id_pesanan'];
                        $jenis = strtolower(trim($p['jenis_pesanan'] ?? ''));
                        $status = trim($p['status_pesanan'] ?? '');
                        $statusNormal = strtolower($status);
                        $statusBayar = trim($p['status_pembayaran'] ?? 'Belum Bayar');
                        $statusBayarUpper = strtoupper($statusBayar);

                        $isCustom = in_array(
                            $jenis,
                            ['custom', 'costum'],
                            true
                        );

                        $total = max(0, (float)($p['total'] ?? 0));
                        $ongkir = max(0, (float)($p['ongkir'] ?? 0));

                        // Total pesanan sudah termasuk ongkir.
                        $totalTagihan = $total;

                        $dibayar = min(
                            max(0, (float)($p['total_dibayar'] ?? 0)),
                            $totalTagihan
                        );

                        $sisa = max(0, $totalTagihan - $dibayar);

                        $statusPesananClass = 'status-default';
                        $statusPembayaranClass = 'payment-unpaid';

                        if ($statusNormal === 'selesai') {
                            $statusPesananClass = 'status-done';
                        } elseif (strpos($statusNormal, 'kirim') !== false) {
                            $statusPesananClass = 'status-shipped';
                        } elseif (strpos($statusNormal, 'konfirmasi') !== false) {
                            $statusPesananClass = 'status-pending';
                        } elseif (strpos($statusNormal, 'batal') !== false) {
                            $statusPesananClass = 'status-cancelled';
                        }

                        if ($statusBayarUpper === 'LUNAS') {
                            $statusPembayaranClass = 'payment-paid';
                        } elseif ($statusBayarUpper === 'DP') {
                            $statusPembayaranClass = 'payment-dp';
                        } elseif ($statusBayarUpper === 'MENUNGGU KONFIRMASI ADMIN') {
                            $statusPembayaranClass = 'status-pending';
                        }

                        $menungguOngkir =
                            $statusNormal === 'menunggu ongkir'
                            || (
                                $ongkir <= 0
                                && empty($p['ekspedisi'])
                                && in_array($jenis, ['produk', 'pakaian jadi'], true)
                                && !in_array($statusNormal, ['selesai', 'dikirim'], true)
                            );

                        $sudahLunas = $sisa <= 0;
                        $menungguKonfirmasi =
                            $statusBayarUpper === 'MENUNGGU KONFIRMASI ADMIN';

                        $statusDikirim = $statusNormal === 'dikirim';

                        // Custom dapat membayar DP lalu melunasi sisanya.
                        // Produk dan konveksi tetap mengikuti aturan pembayaran penuh.
                        $bolehBayar =
                            !$menungguOngkir
                            && !$menungguKonfirmasi
                            && !$sudahLunas
                            && !in_array(
                                $statusNormal,
                                ['selesai', 'dibatalkan', 'batal'],
                                true
                            );

                        $perluPelunasan =
                            $isCustom && $dibayar > 0 && !$sudahLunas;
                        ?>

                        <tr>
                            <td>
                                <div class="order-identity">
                                    <span class="order-icon">
                                        <svg viewBox="0 0 24 24"
                                             fill="none"
                                             stroke="currentColor"
                                             stroke-width="1.7"
                                             stroke-linecap="round"
                                             stroke-linejoin="round"
                                             aria-hidden="true">
                                            <path d="M6 3h12l3 5-9 5-9-5 3-5Z"/>
                                            <path d="M3 8v11h18V8"/>
                                            <path d="M12 13v6"/>
                                        </svg>
                                    </span>

                                    <span>
                                        <strong>#ORD-<?php echo $id; ?></strong>
                                        <small><?php echo aman(ucfirst($jenis ?: '-')); ?></small>
                                    </span>
                                </div>
                            </td>

                            <td>
                                <span class="order-date">
                                    <?php
                                    echo !empty($p['tanggal_pesanan'])
                                        ? date('d M Y', strtotime($p['tanggal_pesanan']))
                                        : '-';
                                    ?>
                                </span>
                            </td>

                            <td>
                                <strong class="order-total">
                                    <?php echo rupiah($totalTagihan); ?>
                                </strong>

                                <?php if ($ongkir > 0): ?>
                                    <div class="order-shipping-info">
                                        <span>Ongkir: <?php echo rupiah($ongkir); ?></span>
                                    </div>
                                <?php endif; ?>

                                <?php if ($dibayar > 0): ?>
                                    <div class="order-shipping-info">
                                        <span>Dibayar: <?php echo rupiah($dibayar); ?></span>
                                        <br>
                                        <span>Sisa: <?php echo rupiah($sisa); ?></span>
                                    </div>
                                <?php endif; ?>
                            </td>

                            <td>
                                <span class="status-badge <?php echo $statusPesananClass; ?>">
                                    <?php echo aman($status ?: 'Menunggu Konfirmasi'); ?>
                                </span>

                                <?php if (!empty($p['ekspedisi'])): ?>
                                    <div class="order-shipping-info">
                                        <strong>Ekspedisi:</strong>
                                        <?php echo aman($p['ekspedisi']); ?>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($p['resi'])): ?>
                                    <div class="order-shipping-info">
                                        <strong>Nomor resi:</strong>
                                        <?php echo aman($p['resi']); ?>
                                    </div>
                                <?php endif; ?>
                            </td>

                            <td>
                                <span class="status-badge <?php echo $statusPembayaranClass; ?>">
                                    <?php echo aman($statusBayar); ?>
                                </span>

                                <?php if ($menungguKonfirmasi): ?>
                                    <div class="order-shipping-info">
                                        Menunggu admin memeriksa pembayaran.
                                    </div>
                                <?php endif; ?>
                            </td>

                            <td>
                                <div class="order-actions">

                                    <a class="action-detail"
                                       href="detail_pesanan.php?id=<?php echo $id; ?>">
                                        Detail
                                    </a>

                                    <a class="action-note"
                                       href="nota.php?id=<?php echo $id; ?>">
                                        Nota
                                    </a>

                                    <?php if ($statusDikirim): ?>

                                        <?php if (!$sudahLunas): ?>
                                            <span class="action-disabled">
                                                Lunasi Dahulu
                                            </span>
                                        <?php else: ?>
                                            <a class="action-received"
                                               href="terima_pesanan.php?id=<?php echo $id; ?>"
                                               onclick="return confirm('Pastikan pesanan benar-benar sudah diterima. Konfirmasi sekarang?');">
                                                Pesanan Diterima
                                            </a>
                                        <?php endif; ?>

                                    <?php elseif ($menungguOngkir && !$sudahLunas): ?>

                                        <span class="action-disabled">
                                            Menunggu Ongkir
                                        </span>

                                    <?php elseif ($menungguKonfirmasi): ?>

                                        <span class="action-disabled">
                                            Menunggu Konfirmasi
                                        </span>

                                    <?php elseif ($bolehBayar && $perluPelunasan): ?>

                                        <a class="action-pay"
                                           href="pelunasan.php?id=<?php echo $id; ?>">
                                            Pelunasan
                                        </a>

                                    <?php elseif ($bolehBayar): ?>

                                        <a class="action-pay"
                                           href="pembayaran.php?id=<?php echo $id; ?>">
                                            Lanjut Bayar
                                        </a>

                                    <?php endif; ?>

                                </div>
                            </td>
                        </tr>

                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <p class="order-footnote">
                <span>♡</span>
                Terima kasih telah mempercayakan pesananmu kepada Konveksi FR.
            </p>

        <?php else: ?>

            <div class="empty-orders">
                <div class="empty-icon">
                    <svg viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.5"
                         stroke-linecap="round"
                         stroke-linejoin="round"
                         aria-hidden="true">
                        <path d="M6 3h12l3 5-9 5-9-5 3-5Z"/>
                        <path d="M3 8v11h18V8"/>
                        <path d="M12 13v6"/>
                    </svg>
                </div>

                <h2>Belum Ada Pesanan</h2>
                <p>
                    Kamu belum memiliki pesanan aktif.
                    Pesanan yang selesai bisa dilihat di Riwayat Pesanan.
                </p>

                <a href="pilih_layanan.php" class="start-order-btn">
                    Mulai Pesan <span>→</span>
                </a>
            </div>

        <?php endif; ?>

    </section>
</main>

<footer class="order-footer">
    <p>© <?php echo date('Y'); ?> Konveksi FR. Made with care ♡</p>
</footer>

</body>
</html>

<?php
mysqli_stmt_close($stmtPesanan);
?>
```