```php
<?php
session_start();
include "koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

function rupiah($angka) {
    return "Rp " . number_format((float)$angka, 0, ',', '.');
}

function aman($teks) {
    return htmlspecialchars((string)($teks ?? ''), ENT_QUOTES, 'UTF-8');
}

function jenisCustom($jenis) {
    return in_array(
        strtolower(trim((string)$jenis)),
        ['custom', 'costum'],
        true
    );
}

function kembaliDenganPesan($pesan, $jenis = 'error') {
    $_SESSION['flash_data_pesanan'] = [
        'pesan' => $pesan,
        'jenis' => $jenis
    ];

    header("Location: data_pesanan.php");
    exit;
}

$daftarEkspedisi = [
    'JNE',
    'J&T Express',
    'SiCepat',
    'Pos Indonesia',
    'AnterAja'
];

/*
|--------------------------------------------------------------------------
| 1. SIMPAN EKSPEDISI DAN ONGKIR
|--------------------------------------------------------------------------
| Kolom pesanan.total menyimpan total akhir termasuk ongkir.
| Ongkir lama dikurangi sebelum ongkir baru ditambahkan agar tidak ganda.
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_ongkir'])) {
    $id = (int)($_POST['id_pesanan'] ?? 0);
    $ekspedisi = trim($_POST['ekspedisi'] ?? '');
    $inputOngkir = $_POST['ongkir'] ?? '';

    if ($id <= 0) {
        kembaliDenganPesan("ID pesanan tidak valid.");
    }

    if (!in_array($ekspedisi, $daftarEkspedisi, true)) {
        kembaliDenganPesan("Silakan pilih jasa pengiriman yang tersedia.");
    }

    if (
        $inputOngkir === '' ||
        !is_numeric($inputOngkir) ||
        (float)$inputOngkir < 0
    ) {
        kembaliDenganPesan("Masukkan ongkir yang valid.");
    }

    $ongkirBaru = (float)$inputOngkir;

    mysqli_begin_transaction($conn);

    try {
        $stmt = mysqli_prepare($conn, "
            SELECT id_pesanan, status, ekspedisi, ongkir, total
            FROM pesanan
            WHERE id_pesanan = ?
            FOR UPDATE
        ");

        if (!$stmt) {
            throw new Exception("Gagal memeriksa data pesanan.");
        }

        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $data = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if (!$data) {
            throw new Exception("Pesanan tidak ditemukan.");
        }

        $statusLama = trim((string)($data['status'] ?? ''));
        $ekspedisiLama = trim((string)($data['ekspedisi'] ?? ''));

        if ($statusLama === 'Selesai') {
            throw new Exception("Pesanan yang sudah selesai tidak dapat diubah.");
        }

        if ($ekspedisiLama !== '') {
            throw new Exception(
                "Ekspedisi dan ongkir sudah tersimpan untuk pesanan ini."
            );
        }

        if (!in_array(
            $statusLama,
            ['', 'Menunggu Ongkir'],
            true
        )) {
            throw new Exception(
                "Pesanan ini tidak lagi berada pada tahap input ongkir."
            );
        }

        $totalLama = (float)($data['total'] ?? 0);
        $ongkirLama = (float)($data['ongkir'] ?? 0);

        /*
         * Total sebelumnya dikurangi ongkir lama,
         * lalu ditambahkan ongkir baru.
         */
        $totalBarang = $totalLama - $ongkirLama;

        if ($totalBarang < 0) {
            throw new Exception("Total pesanan tidak valid.");
        }

        $totalBaru = $totalBarang + $ongkirBaru;

        $stmt = mysqli_prepare($conn, "
            UPDATE pesanan
            SET ekspedisi = ?,
                ongkir = ?,
                total = ?,
                status = 'Menunggu Pembayaran'
            WHERE id_pesanan = ?
        ");

        if (!$stmt) {
            throw new Exception("Gagal menyiapkan penyimpanan ongkir.");
        }

        mysqli_stmt_bind_param(
            $stmt,
            "sddi",
            $ekspedisi,
            $ongkirBaru,
            $totalBaru,
            $id
        );

        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception("Ekspedisi dan ongkir gagal disimpan.");
        }

        mysqli_stmt_close($stmt);
        mysqli_commit($conn);

        kembaliDenganPesan(
            "Ekspedisi dan ongkir berhasil disimpan. Total tagihan telah diperbarui.",
            "success"
        );

    } catch (Throwable $e) {
        mysqli_rollback($conn);

        error_log("Simpan ongkir Konveksi FR: " . $e->getMessage());

        kembaliDenganPesan($e->getMessage());
    }
}

/*
|--------------------------------------------------------------------------
| 2. UPDATE STATUS PESANAN DAN SIMPAN RESI
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $id = (int)($_POST['id_pesanan'] ?? 0);
    $statusBaru = trim($_POST['status'] ?? '');
    $resiInput = trim($_POST['resi'] ?? '');

    $statusValid = [
        'Menunggu Pembayaran',
        'Dijahit',
        'Diproses',
        'Dikirim'
    ];

    if ($id <= 0 || !in_array($statusBaru, $statusValid, true)) {
        kembaliDenganPesan("Data status pesanan tidak valid.");
    }

    mysqli_begin_transaction($conn);

    try {
        $stmt = mysqli_prepare($conn, "
            SELECT
                ps.id_pesanan,
                ps.jenis_pesanan,
                ps.status,
                ps.ekspedisi,
                ps.resi,
                ps.total,
                ps.ongkir,
                COALESCE((
                    SELECT MAX(pb.nominal)
                    FROM pembayaran pb
                    WHERE pb.id_pesanan = ps.id_pesanan
                      AND LOWER(TRIM(pb.status_konfirmasi)) = 'dikonfirmasi'
                ), 0) AS total_dibayar
            FROM pesanan ps
            WHERE ps.id_pesanan = ?
            FOR UPDATE
        ");

        if (!$stmt) {
            throw new Exception("Gagal memeriksa data pesanan.");
        }

        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $data = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if (!$data) {
            throw new Exception("Pesanan tidak ditemukan.");
        }

        $statusLama = trim((string)($data['status'] ?? ''));
        $jenis = trim((string)($data['jenis_pesanan'] ?? ''));
        $ekspedisi = trim((string)($data['ekspedisi'] ?? ''));
        $resiLama = trim((string)($data['resi'] ?? ''));
        $total = (float)($data['total'] ?? 0);
        $dibayar = (float)($data['total_dibayar'] ?? 0);

        $custom = jenisCustom($jenis);
        $lunas = $total > 0 && $dibayar >= $total;

        if ($statusLama === 'Selesai') {
            throw new Exception("Pesanan ini sudah selesai.");
        }

        if ($ekspedisi === '') {
            throw new Exception(
                "Simpan ekspedisi dan ongkir terlebih dahulu."
            );
        }

        if ($total <= 0) {
            throw new Exception("Total tagihan pesanan tidak valid.");
        }

        if ($statusBaru === 'Menunggu Pembayaran') {
            throw new Exception(
                "Status Menunggu Pembayaran diatur saat ekspedisi dan ongkir disimpan."
            );
        }

        /*
         * Validasi urutan status.
         * Status tidak boleh melompati tahapan produksi.
         */
        $transisiValid = false;

        if ($statusBaru === $statusLama) {
            $transisiValid = true;
        } elseif ($custom) {
            if (
                $statusLama === 'Menunggu Pembayaran' &&
                $statusBaru === 'Dijahit'
            ) {
                $transisiValid = true;
            } elseif (
                $statusLama === 'Dijahit' &&
                $statusBaru === 'Diproses'
            ) {
                $transisiValid = true;
            } elseif (
                $statusLama === 'Diproses' &&
                $statusBaru === 'Dikirim'
            ) {
                $transisiValid = true;
            }
        } else {
            if (
                $statusLama === 'Menunggu Pembayaran' &&
                $statusBaru === 'Diproses'
            ) {
                $transisiValid = true;
            } elseif (
                $statusLama === 'Diproses' &&
                $statusBaru === 'Dikirim'
            ) {
                $transisiValid = true;
            }
        }

        if (!$transisiValid) {
            throw new Exception(
                "Urutan status tidak sesuai dengan tahapan pesanan."
            );
        }

        /*
         * Pesanan custom boleh mulai dijahit setelah DP dikonfirmasi.
         */
        if ($statusBaru === 'Dijahit') {
            if (!$custom) {
                throw new Exception(
                    "Status Dijahit hanya berlaku untuk pesanan custom."
                );
            }

            if ($dibayar <= 0) {
                throw new Exception(
                    "DP harus dikonfirmasi terlebih dahulu sebelum pesanan dijahit."
                );
            }
        }

        /*
         * Semua jenis pesanan wajib lunas sebelum masuk tahap Diproses.
         */
        if ($statusBaru === 'Diproses' && !$lunas) {
            throw new Exception(
                "Pesanan harus lunas termasuk ongkir sebelum diproses."
            );
        }

        /*
         * Wajib lunas dan memiliki nomor resi sebelum status Dikirim.
         * Resi tidak dibuat otomatis karena harus sesuai resi asli kurir.
         */
        $resiFinal = $resiLama;

        if ($resiFinal === '' && $resiInput !== '') {
            $resiFinal = $resiInput;
        }

        if ($statusBaru === 'Dikirim') {
            if (!$lunas) {
                throw new Exception(
                    "Pesanan harus lunas termasuk ongkir sebelum dikirim."
                );
            }

            if ($resiFinal === '') {
                throw new Exception(
                    "Masukkan nomor resi asli dari kurir sebelum memilih Dikirim."
                );
            }
        }

        /*
         * Jika resi sudah tersimpan, resi lama dipertahankan.
         * Resi tidak ditimpa oleh input baru.
         */
        if ($resiLama !== '') {
            $resiFinal = $resiLama;
        }

        $stmt = mysqli_prepare($conn, "
            UPDATE pesanan
            SET status = ?,
                resi = ?
            WHERE id_pesanan = ?
        ");

        if (!$stmt) {
            throw new Exception("Gagal menyiapkan pembaruan status.");
        }

        mysqli_stmt_bind_param(
            $stmt,
            "ssi",
            $statusBaru,
            $resiFinal,
            $id
        );

        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception("Status pesanan gagal diperbarui.");
        }

        mysqli_stmt_close($stmt);
        mysqli_commit($conn);

        kembaliDenganPesan(
            "Status pesanan berhasil diperbarui menjadi " . $statusBaru . ".",
            "success"
        );

    } catch (Throwable $e) {
        mysqli_rollback($conn);

        error_log("Update status Konveksi FR: " . $e->getMessage());

        kembaliDenganPesan($e->getMessage());
    }
}

/* ==========================================
   AMBIL PESAN NOTIFIKASI
========================================== */
$pesan = '';
$jenisPesan = '';

if (isset($_SESSION['flash_data_pesanan'])) {
    $flash = $_SESSION['flash_data_pesanan'];

    $pesan = $flash['pesan'] ?? '';
    $jenisPesan = $flash['jenis'] ?? 'success';

    unset($_SESSION['flash_data_pesanan']);
}

/*
|--------------------------------------------------------------------------
| 3. AMBIL PESANAN AKTIF
|--------------------------------------------------------------------------
| Kolom total merupakan total akhir termasuk ongkir.
| MAX(nominal) digunakan karena nominal menyimpan akumulasi pembayaran
| yang sudah dikonfirmasi, bukan jumlah pembayaran per baris.
*/
$query = mysqli_query($conn, "
    SELECT
        ps.*,
        COALESCE((
            SELECT MAX(pb.nominal)
            FROM pembayaran pb
            WHERE pb.id_pesanan = ps.id_pesanan
              AND LOWER(TRIM(pb.status_konfirmasi)) = 'dikonfirmasi'
        ), 0) AS total_dibayar
    FROM pesanan ps
    WHERE ps.status IS NULL
       OR TRIM(ps.status) <> 'Selesai'
    ORDER BY ps.id_pesanan DESC
");

if (!$query) {
    die("Gagal mengambil data pesanan: " . aman(mysqli_error($conn)));
}

$totalPesanan = mysqli_num_rows($query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Data Pesanan | Konveksi FR</title>

    <link rel="stylesheet" href="assets/css/admin.css?v=<?= time(); ?>">
    <link rel="stylesheet" href="assets/css/data.css?v=<?= time(); ?>">
</head>

<body>

<?php include "sidebar.php"; ?>

<main class="main">

    <div class="page-header">
        <div class="page-header-left">
            <div class="header-icon">✂</div>

            <div class="page-header-text">
                <span class="page-eyebrow">MANAJEMEN PESANAN</span>
                <h1>Data Pesanan</h1>
                <p>Kelola ongkir, status produksi, dan nomor resi pesanan.</p>
            </div>
        </div>
    </div>

    <?php if ($pesan !== ''): ?>
        <div class="order-alert <?= $jenisPesan === 'success' ? 'alert-success' : 'alert-error'; ?>">
            <?= aman($pesan); ?>
        </div>
    <?php endif; ?>

    <section class="content-card">

        <div class="card-heading">
            <div>
                <span class="section-eyebrow">DAFTAR PESANAN</span>
                <h2>Pesanan Aktif</h2>
                <p>Input ekspedisi dan ongkir sebelum pelanggan melakukan pembayaran.</p>
            </div>

            <div class="total-badge">
                <span class="badge-dot"></span>
                <?= (int)$totalPesanan; ?> pesanan
            </div>
        </div>

        <div class="table-wrapper order-table-wrapper">

            <table class="order-table">
                <thead>
                    <tr>
                        <th>ID Pesanan</th>
                        <th>Tanggal</th>
                        <th>Jenis Pesanan</th>
                        <th>Total Tagihan</th>
                        <th>Sudah Dibayar</th>
                        <th>Status Pesanan</th>
                        <th>Jasa Pengiriman</th>
                        <th>Ongkir</th>
                        <th>Nomor Resi</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($totalPesanan > 0): ?>

                    <?php while ($row = mysqli_fetch_assoc($query)): ?>

                        <?php
                        $id = (int)$row['id_pesanan'];
                        $jenis = trim((string)($row['jenis_pesanan'] ?? ''));
                        $status = trim((string)($row['status'] ?? ''));
                        $ekspedisi = trim((string)($row['ekspedisi'] ?? ''));
                        $resi = trim((string)($row['resi'] ?? ''));

                        $ongkir = (float)($row['ongkir'] ?? 0);
                        $total = (float)($row['total'] ?? 0);
                        $dibayar = (float)($row['total_dibayar'] ?? 0);

                        $tanggal = $row['tanggal_pesanan'] ?? '-';
                        $custom = jenisCustom($jenis);
                        $lunas = $total > 0 && $dibayar >= $total;

                        /*
                         * Input ekspedisi dan ongkir hanya muncul jika
                         * ekspedisi belum disimpan dan status masih awal.
                         */
                        $tampilkanFormOngkir = (
                            $ekspedisi === '' &&
                            in_array($status, ['', 'Menunggu Ongkir'], true)
                        );

                        /*
                         * Pilihan status mengikuti urutan pesanan.
                         */
                        $opsiStatus = [$status];

                        if ($custom) {
                            if (
                                $status === 'Menunggu Pembayaran' &&
                                $dibayar > 0
                            ) {
                                $opsiStatus[] = 'Dijahit';
                            }

                            if ($status === 'Dijahit' && $lunas) {
                                $opsiStatus[] = 'Diproses';
                            }

                            if ($status === 'Diproses' && $lunas) {
                                $opsiStatus[] = 'Dikirim';
                            }
                        } else {
                            if ($status === 'Menunggu Pembayaran' && $lunas) {
                                $opsiStatus[] = 'Diproses';
                            }

                            if ($status === 'Diproses' && $lunas) {
                                $opsiStatus[] = 'Dikirim';
                            }
                        }

                        $opsiStatus = array_values(array_unique(
                            array_filter($opsiStatus, function ($item) {
                                return $item !== '';
                            })
                        ));
                        ?>

                        <tr>
                            <td class="order-id">
                                #<?= $id; ?>
                            </td>

                            <td>
                                <?= aman($tanggal); ?>
                            </td>

                            <td>
                                <span class="type-chip">
                                    <?= aman($jenis !== '' ? ucfirst($jenis) : '-'); ?>
                                </span>
                            </td>

                            <td class="money-cell">
                                <strong><?= rupiah($total); ?></strong>
                            </td>

                            <td class="money-cell">
                                <?= rupiah($dibayar); ?>

                                <?php if ($lunas): ?>
                                    <span class="payment-chip paid">Lunas</span>
                                <?php elseif ($dibayar > 0): ?>
                                    <span class="payment-chip partial">DP / Sebagian</span>
                                <?php else: ?>
                                    <span class="payment-chip unpaid">Belum dibayar</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <span class="status-chip">
                                    <?= aman($status !== '' ? $status : 'Belum diproses'); ?>
                                </span>
                            </td>

                            <td>
                                <?php if ($tampilkanFormOngkir): ?>

                                    <select
                                        class="order-input"
                                        name="ekspedisi"
                                        form="form-ongkir-<?= $id; ?>"
                                        required
                                    >
                                        <option value="">Pilih kurir</option>

                                        <?php foreach ($daftarEkspedisi as $namaEkspedisi): ?>
                                            <option value="<?= aman($namaEkspedisi); ?>">
                                                <?= aman($namaEkspedisi); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>

                                <?php else: ?>

                                    <span class="saved-value">
                                        <?= aman($ekspedisi !== '' ? $ekspedisi : '-'); ?>
                                    </span>

                                <?php endif; ?>
                            </td>

                            <td>
                                <?php if ($tampilkanFormOngkir): ?>

                                    <input
                                        class="order-input"
                                        type="number"
                                        name="ongkir"
                                        min="0"
                                        step="100"
                                        placeholder="Masukkan ongkir"
                                        form="form-ongkir-<?= $id; ?>"
                                        required
                                    >

                                <?php else: ?>

                                    <span class="saved-value">
                                        <?= rupiah($ongkir); ?>
                                    </span>

                                <?php endif; ?>
                            </td>

                            <td class="resi-cell">
                                <?php if ($resi !== ''): ?>

                                    <strong class="resi-value">
                                        <?= aman($resi); ?>
                                    </strong>

                                <?php else: ?>

                                    <span class="empty-resi">Belum ada resi</span>

                                <?php endif; ?>
                            </td>

                            <td class="action-cell">

                                <?php if ($tampilkanFormOngkir): ?>

                                    <form
                                        method="POST"
                                        id="form-ongkir-<?= $id; ?>"
                                        class="action-form"
                                    >
                                        <input type="hidden" name="id_pesanan" value="<?= $id; ?>">
                                        <input type="hidden" name="simpan_ongkir" value="1">

                                        <button
                                            class="order-btn order-btn-primary"
                                            type="submit"
                                        >
                                            Simpan Kurir &amp; Ongkir
                                        </button>
                                    </form>

                                <?php else: ?>

                                    <form method="POST" class="action-form">

                                        <input type="hidden" name="id_pesanan" value="<?= $id; ?>">
                                        <input type="hidden" name="update_status" value="1">

                                        <label
                                            class="order-label"
                                            for="status-<?= $id; ?>"
                                        >
                                            Update status
                                        </label>

                                        <select
                                            class="order-input"
                                            name="status"
                                            id="status-<?= $id; ?>"
                                            required
                                        >
                                            <option value="">Pilih status</option>

                                            <?php foreach ($opsiStatus as $opsi): ?>
                                                <option
                                                    value="<?= aman($opsi); ?>"
                                                    <?= $status === $opsi ? 'selected' : ''; ?>
                                                >
                                                    <?= aman($opsi); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>

                                        <?php if ($resi === ''): ?>

                                            <label
                                                class="order-label"
                                                for="resi-<?= $id; ?>"
                                            >
                                                Nomor resi asli
                                            </label>

                                            <input
                                                class="order-input"
                                                type="text"
                                                name="resi"
                                                id="resi-<?= $id; ?>"
                                                maxlength="100"
                                                placeholder="Isi resi dari kurir"
                                                value=""
                                            >

                                            <span class="order-note">
                                                Resi wajib diisi saat status diubah menjadi Dikirim.
                                            </span>

                                        <?php else: ?>

                                            <input
                                                type="hidden"
                                                name="resi"
                                                value="<?= aman($resi); ?>"
                                            >

                                        <?php endif; ?>

                                        <button
                                            class="order-btn order-btn-secondary"
                                            type="submit"
                                        >
                                            Update Status
                                        </button>

                                    </form>

                                <?php endif; ?>

                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="10" class="empty-data">
                            <strong>Tidak ada pesanan aktif.</strong>
                            <span>Pesanan yang sudah selesai tidak ditampilkan di halaman ini.</span>
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>

        </div>

        <div class="table-footer">
            <span>
                Total pesanan aktif:
                <strong><?= (int)$totalPesanan; ?></strong>
            </span>

            <span>
                Total tagihan sudah termasuk ongkir.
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
```