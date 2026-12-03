
<?php
session_start();
include "koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

function rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

function normalisasi($teks) {
    return strtolower(trim((string)$teks));
}

function statusMenunggu($status) {
    return in_array(normalisasi($status), [
        'menunggu konfirmasi',
        'menunggu konfirmasi admin'
    ], true);
}

function metodeValid($metode) {
    return in_array(normalisasi($metode), [
        'tunai',
        'cash',
        'transfer bank',
        'transfer'
    ], true);
}

/* ==========================================
   PROSES KONFIRMASI PEMBAYARAN OLEH ADMIN
   Berlaku untuk Tunai dan Transfer Bank
========================================== */
if (isset($_POST['konfirmasi'])) {
    $id_pembayaran = (int)($_POST['id_pembayaran'] ?? 0);

    if ($id_pembayaran <= 0) {
        header("Location: data_pembayaran.php?gagal=1");
        exit;
    }

    mysqli_begin_transaction($conn);

    try {
        $stmt = mysqli_prepare($conn, "
            SELECT
                pb.id_pembayaran,
                pb.id_pesanan,
                pb.jumlah_bayar,
                pb.nominal,
                pb.metode,
                pb.bukti,
                pb.status_konfirmasi,
                ps.total,
                ps.jenis_pesanan,
                ps.status AS status_pesanan
            FROM pembayaran pb
            INNER JOIN pesanan ps
                ON ps.id_pesanan = pb.id_pesanan
            WHERE pb.id_pembayaran = ?
            FOR UPDATE
        ");

        if (!$stmt) {
            throw new Exception("Gagal mengambil data pembayaran.");
        }

        mysqli_stmt_bind_param($stmt, "i", $id_pembayaran);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $bayar = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if (!$bayar) {
            throw new Exception("Data pembayaran tidak ditemukan.");
        }

        if (!statusMenunggu($bayar['status_konfirmasi'])) {
            throw new Exception("Pembayaran tidak sedang menunggu konfirmasi.");
        }

        $metode = normalisasi($bayar['metode']);

        if (!metodeValid($metode)) {
            throw new Exception("Metode pembayaran tidak dikenali.");
        }

        // Transfer bank harus memiliki bukti transfer.
        if (
            in_array($metode, ['transfer bank', 'transfer'], true)
            && empty($bayar['bukti'])
        ) {
            throw new Exception("Bukti transfer belum tersedia.");
        }

        $id_pesanan = (int)$bayar['id_pesanan'];
        $pengajuan = (float)$bayar['jumlah_bayar'];
        $sudahDibayar = (float)$bayar['nominal'];

        /*
         * pesanan.total SUDAH termasuk ongkir.
         * Jangan menambahkan ongkir lagi.
         */
        $totalPesanan = (float)$bayar['total'];

        $jenis = normalisasi($bayar['jenis_pesanan']);
        $isCustom = in_array($jenis, ['custom', 'costum'], true);
        $statusLama = trim((string)$bayar['status_pesanan']);

        if ($pengajuan <= 0) {
            throw new Exception("Nominal yang diajukan harus lebih dari nol.");
        }

        if ($totalPesanan <= 0) {
            throw new Exception("Total tagihan pesanan tidak valid.");
        }

        if ($sudahDibayar < 0 || $sudahDibayar > $totalPesanan) {
            throw new Exception("Nominal pembayaran sebelumnya tidak valid.");
        }

        if ($sudahDibayar + $pengajuan > $totalPesanan) {
            throw new Exception("Pembayaran melebihi total tagihan.");
        }

        $totalDikonfirmasi = $sudahDibayar + $pengajuan;
        $lunas = $totalDikonfirmasi >= $totalPesanan;

        /*
         * Custom: DP pertama minimal 50%.
         * Konveksi dan produk: wajib lunas dalam satu pembayaran.
         */
        if (!$isCustom && (!$lunas || $sudahDibayar > 0)) {
            throw new Exception(
                "Pesanan konveksi dan produk pakaian jadi wajib dibayar lunas dalam satu pembayaran."
            );
        }

        if (
            $isCustom
            && $sudahDibayar <= 0
            && $pengajuan < ceil($totalPesanan * 0.5)
        ) {
            throw new Exception(
                "DP pertama pesanan custom minimal 50% dari total tagihan."
            );
        }

        $statusBayar = $lunas ? 'lunas' : 'DP';

        /* PEMBAYARAN BARU DIHITUNG SETELAH ADMIN KONFIRMASI */
        $stmt = mysqli_prepare($conn, "
            UPDATE pembayaran
            SET nominal = ?,
                jumlah_bayar = 0,
                status = ?,
                status_konfirmasi = 'Dikonfirmasi'
            WHERE id_pembayaran = ?
        ");

        if (!$stmt) {
            throw new Exception("Gagal menyiapkan pembaruan pembayaran.");
        }

        mysqli_stmt_bind_param(
            $stmt,
            "dsi",
            $totalDikonfirmasi,
            $statusBayar,
            $id_pembayaran
        );

        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception(mysqli_stmt_error($stmt));
        }

        mysqli_stmt_close($stmt);

        /* PERBARUI STATUS PESANAN */
        $statusBaru = $statusLama;

        if (in_array(normalisasi($statusLama), [
            'menunggu pembayaran',
            'menunggu konfirmasi',
            'menunggu konfirmasi admin'
        ], true)) {
            $statusBaru = $isCustom ? 'Dijahit' : 'Diproses';
        }

        if ($statusBaru !== $statusLama) {
            $stmt = mysqli_prepare($conn, "
                UPDATE pesanan
                SET status = ?
                WHERE id_pesanan = ?
            ");

            if (!$stmt) {
                throw new Exception("Gagal menyiapkan status pesanan.");
            }

            mysqli_stmt_bind_param($stmt, "si", $statusBaru, $id_pesanan);

            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception(mysqli_stmt_error($stmt));
            }

            mysqli_stmt_close($stmt);
        }

        mysqli_commit($conn);

        header("Location: data_pembayaran.php?berhasil=1");
        exit;

    } catch (Throwable $e) {
        mysqli_rollback($conn);

        error_log("Konfirmasi pembayaran Konveksi FR: " . $e->getMessage());
        $_SESSION['pesan_gagal'] = $e->getMessage();

        header("Location: data_pembayaran.php?gagal=1");
        exit;
    }
}

/* ==========================================
   AMBIL DATA PEMBAYARAN
========================================== */
$query = mysqli_query($conn, "
    SELECT
        pb.*,
        ps.total,
        ps.ongkir,
        ps.status AS status_pesanan,
        ps.jenis_pesanan
    FROM pembayaran pb
    LEFT JOIN pesanan ps
        ON ps.id_pesanan = pb.id_pesanan
    ORDER BY pb.id_pembayaran DESC
");

if (!$query) {
    die("Gagal mengambil data pembayaran: " . mysqli_error($conn));
}

$total_transaksi = mysqli_num_rows($query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pembayaran | Konveksi FR</title>

    <link rel="stylesheet" href="assets/css/admin.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="assets/css/data.css?v=<?php echo time(); ?>">
</head>

<body>

<?php include "sidebar.php"; ?>

<main class="main">

    <div class="page-header">
        <div class="page-header-left">
            <div class="header-icon pembayaran-header-icon">Rp</div>
            <div class="page-header-text">
                <span class="page-eyebrow">TRANSAKSI PELANGGAN</span>
                <h1>Data Pembayaran</h1>
                <p>Pantau pembayaran dan konfirmasi transaksi pelanggan.</p>
            </div>
        </div>
    </div>

    <?php if (isset($_GET['berhasil'])): ?>
        <p class="payment-alert">
            Pembayaran berhasil dikonfirmasi dan status pesanan diperbarui.
        </p>
    <?php elseif (isset($_GET['gagal'])): ?>
        <p class="payment-alert">
            <?= htmlspecialchars(
                $_SESSION['pesan_gagal'] ?? 'Konfirmasi pembayaran gagal.',
                ENT_QUOTES,
                'UTF-8'
            ); ?>
        </p>
        <?php unset($_SESSION['pesan_gagal']); ?>
    <?php endif; ?>

    <section class="content-card">

        <div class="card-heading">
            <div>
                <span class="section-eyebrow">DATA TRANSAKSI</span>
                <h2>Riwayat Pembayaran</h2>
                <p>Tunai dan transfer bank sama-sama memerlukan konfirmasi admin.</p>
            </div>

            <span class="total-badge">
                <span class="badge-dot"></span>
                <?= $total_transaksi; ?> transaksi
            </span>
        </div>

        <div class="table-wrapper pembayaran-table-wrapper">

            <table class="pembayaran-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>ID Pesanan</th>
                        <th>Jenis Pesanan</th>
                        <th>Nama Pengirim</th>
                        <th>Metode</th>
                        <th>Total Tagihan</th>
                        <th>Nominal Diajukan</th>
                        <th>Sudah Dikonfirmasi</th>
                        <th>Status Pembayaran</th>
                        <th>Status Pesanan</th>
                        <th>Konfirmasi</th>
                        <th>Bukti</th>
                    </tr>
                </thead>

                <tbody>
                <?php if ($total_transaksi > 0): ?>
                    <?php $no = 1; ?>

                    <?php while ($row = mysqli_fetch_assoc($query)): ?>
                        <?php
                        $statusKonfirmasi = trim(
                            (string)($row['status_konfirmasi'] ?? '')
                        );
                        $jumlahDiajukan = (float)($row['jumlah_bayar'] ?? 0);
                        $nominalDikonfirmasi = (float)($row['nominal'] ?? 0);
                        $metode = $row['metode'] ?? '';

                        $bisaKonfirmasi =
                            statusMenunggu($statusKonfirmasi)
                            && metodeValid($metode);

                        /*
                         * Selama belum dikonfirmasi, tampilkan Belum Bayar.
                         * Nominal pengajuan belum dianggap uang diterima.
                         */
                        $statusTampilan = statusMenunggu($statusKonfirmasi)
                            ? 'BELUM BAYAR'
                            : strtoupper($row['status'] ?? 'belum bayar');

                        $totalTagihan = (float)($row['total'] ?? 0);
                        ?>

                        <tr>
                            <td class="number-cell"><?= $no++; ?></td>

                            <td>
                                <span class="pembayaran-id">
                                    #<?= (int)$row['id_pesanan']; ?>
                                </span>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    ucfirst($row['jenis_pesanan'] ?? '-'),
                                    ENT_QUOTES,
                                    'UTF-8'
                                ); ?>
                            </td>

                            <td class="name-cell">
                                <?= htmlspecialchars(
                                    $row['nama_pengirim'] ?? '-',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ); ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $row['metode'] ?? '-',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ); ?>
                            </td>

                            <td class="pembayaran-total">
                                <?= rupiah($totalTagihan); ?>
                                <br>
                                <small>
                                    Ongkir: <?= rupiah($row['ongkir'] ?? 0); ?>
                                </small>
                            </td>

                            <td class="price-cell">
                                <?= rupiah($jumlahDiajukan); ?>
                            </td>

                            <td class="price-cell">
                                <?= rupiah($nominalDikonfirmasi); ?>
                            </td>

                            <td>
                                <strong>
                                    <?= htmlspecialchars(
                                        $statusTampilan,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ); ?>
                                </strong>
                                <br>
                                <small>
                                    <?= htmlspecialchars(
                                        $statusKonfirmasi ?: 'Belum ada pengajuan',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ); ?>
                                </small>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $row['status_pesanan'] ?? '-',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ); ?>
                            </td>

                            <td>
                                <?php if ($bisaKonfirmasi): ?>

                                    <form method="post"
                                          onsubmit="return confirm('Pastikan pembayaran sudah diterima atau bukti transfer sudah diperiksa. Konfirmasi sekarang?');">

                                        <input type="hidden"
                                               name="id_pembayaran"
                                               value="<?= (int)$row['id_pembayaran']; ?>">

                                        <button type="submit"
                                                name="konfirmasi"
                                                class="proof-link">
                                            Konfirmasi
                                        </button>
                                    </form>

                                <?php else: ?>

                                    <span class="muted-text">
                                        Tidak ada konfirmasi tertunda
                                    </span>

                                <?php endif; ?>
                            </td>

                            <td>
                                <?php if (!empty($row['bukti'])): ?>
                                    <a class="proof-link"
                                       href="assets/img/bukti/<?= rawurlencode(basename($row['bukti'])); ?>"
                                       target="_blank"
                                       rel="noopener noreferrer">
                                        Lihat Bukti
                                    </a>
                                <?php else: ?>
                                    <span class="muted-text">Tidak ada</span>
                                <?php endif; ?>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>
                    <tr>
                        <td colspan="12">
                            <div class="empty-data pembayaran-empty">
                                <div class="empty-icon">Rp</div>
                                <p>Belum ada data pembayaran.</p>
                                <span>Transaksi pelanggan akan muncul di sini.</span>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>

        </div>

        <div class="table-footer">
            <span>Riwayat pembayaran pelanggan</span>
            <span class="footer-count">
                Total <strong><?= $total_transaksi; ?></strong> transaksi
            </span>
        </div>

    </section>

    <footer class="footer">
        <p>
            © <?= date('Y'); ?> <strong>Konveksi FR</strong>.
            Dibuat dengan <span class="footer-heart">♥</span>
        </p>
    </footer>

</main>

</body>
</html>
