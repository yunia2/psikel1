```php
<?php
session_start();
include "koneksi.php";

if (!isset($_SESSION['username'])) {
    header("Location: auth.php");
    exit;
}

$id_pesanan = $_GET['id'] ?? $_POST['id_pesanan'] ?? '';

if (!ctype_digit((string)$id_pesanan) || (int)$id_pesanan < 1) {
    die("ID pesanan tidak valid.");
}

$id_pesanan = (int)$id_pesanan;

function rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

function ambilPesanan($conn, $id) {
    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM pesanan WHERE id_pesanan = ? LIMIT 1"
    );
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    return $data;
}

function ambilPembayaran($conn, $id) {
    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM pembayaran
         WHERE id_pesanan = ?
         ORDER BY id_pembayaran DESC
         LIMIT 1"
    );
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    return $data;
}

$data = ambilPesanan($conn, $id_pesanan);

if (!$data) {
    die("Pesanan tidak ditemukan.");
}

/* Pastikan pelanggan hanya membayar pesanan miliknya. */
if (($_SESSION['role'] ?? '') !== 'admin') {
    $id_user = (int)($_SESSION['id_user'] ?? 0);

    $stmt = mysqli_prepare(
        $conn,
        "SELECT id_pelanggan FROM pelanggan
         WHERE id_user = ? LIMIT 1"
    );
    mysqli_stmt_bind_param($stmt, "i", $id_user);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $pelangganLogin = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if (
        !$pelangganLogin ||
        (int)$pelangganLogin['id_pelanggan'] !==
        (int)$data['id_pelanggan']
    ) {
        http_response_code(403);
        die("Kamu tidak memiliki akses ke pembayaran pesanan ini.");
    }
}

$dataBayar = ambilPembayaran($conn, $id_pesanan);

$total_pesanan = (float)$data['total'];
$total_sudah_bayar = $dataBayar
    ? (float)$dataBayar['nominal']
    : 0;

$sisa_pembayaran = max(0, $total_pesanan - $total_sudah_bayar);
$minimal_dp = (int)ceil($total_pesanan * 0.5);

$jenis = strtolower(trim($data['jenis_pesanan'] ?? ''));
$isCustom = in_array($jenis, ['custom', 'costum'], true);
$wajibLunas = !$isCustom;

$error = '';
$metodeTerpilih = $_POST['metode'] ?? '';
$bankTerpilih = $_POST['bank'] ?? '';

$namaTerpilih = $_POST['nama_pengirim'] ?? '';
$nominalTerpilih = $_POST['nominal'] ?? '';

$folderBukti = "assets/img/bukti/";

/* Pengecekan ekspedisi dan ongkir dari admin. */
$ekspedisi = trim($data['ekspedisi'] ?? '');
$ongkirTerisi = (
    isset($data['ongkir']) &&
    $data['ongkir'] !== '' &&
    is_numeric($data['ongkir']) &&
    (float)$data['ongkir'] >= 0
);

$belumAdaOngkir = (
    $ekspedisi === '' ||
    !$ongkirTerisi ||
    trim($data['status'] ?? '') === 'Menunggu Ongkir'
);

/*
 * Pengajuan sebelumnya harus diproses admin terlebih dahulu.
 */
$menungguKonfirmasi = $dataBayar
    && ($dataBayar['status_konfirmasi'] ?? '') === 'Menunggu Konfirmasi'
    && (float)($dataBayar['jumlah_bayar'] ?? 0) > 0;

if (isset($_POST['bayar'])) {

    if ($belumAdaOngkir) {
        $error = "Pembayaran belum bisa dilakukan. Tunggu admin mengisi ekspedisi dan ongkir terlebih dahulu.";

    } elseif ($total_sudah_bayar >= $total_pesanan) {
        $error = "Pesanan ini sudah lunas.";

    } elseif ($menungguKonfirmasi) {
        $error = "Pembayaran sebelumnya masih menunggu konfirmasi admin.";

    } else {
        $metode = trim($_POST['metode'] ?? '');
        $nama_pengirim = trim($_POST['nama_pengirim'] ?? '');
        $bank = trim($_POST['bank'] ?? '');

        $nominalInput = trim((string)($_POST['nominal'] ?? ''));

        $nominal = (
            $nominalInput !== '' &&
            ctype_digit($nominalInput)
        ) ? (int)$nominalInput : false;

        $metodeTerpilih = $metode;
        $bankTerpilih = $bank;
        $namaTerpilih = $nama_pengirim;
        $nominalTerpilih = $nominalInput;

        $bankPelanggan = [
            'BCA',
            'BRI',
            'BTN',
            'BSI',
            'Mandiri',
            'Bank Lainnya'
        ];

        if (!in_array($metode, ['Tunai', 'Transfer Bank'], true)) {
            $error = "Pilih metode pembayaran yang valid.";

        } elseif ($nama_pengirim === '' || strlen($nama_pengirim) > 100) {
            $error = "Nama pengirim wajib diisi, maksimal 100 karakter.";

        } elseif ($nominal === false || $nominal <= 0) {
            $error = "Nominal pembayaran harus berupa angka positif.";

        } elseif ($nominal > $sisa_pembayaran) {
            $error = "Nominal melebihi sisa tagihan.";

        } elseif ($wajibLunas && $nominal < $sisa_pembayaran) {
            $error = "Pesanan konveksi dan pakaian jadi wajib dibayar lunas sebesar "
                . rupiah($sisa_pembayaran) . ".";

        } elseif (
            !$wajibLunas &&
            $total_sudah_bayar <= 0 &&
            $nominal < $minimal_dp
        ) {
            $error = "DP pertama jahit custom minimal "
                . rupiah($minimal_dp) . ".";

        } elseif (
            $metode === 'Transfer Bank' &&
            !in_array($bank, $bankPelanggan, true)
        ) {
            $error = "Pilih bank asal transfer yang tersedia.";

        } else {
            /*
             * Tunai tidak memerlukan bukti.
             * Transfer bank wajib mengunggah bukti.
             */
            $bukti = null;
            $fileBaru = null;

            if ($metode === 'Transfer Bank') {

                if (
                    !isset($_FILES['bukti']) ||
                    $_FILES['bukti']['error'] !== UPLOAD_ERR_OK
                ) {
                    $error = "Bukti transfer wajib diunggah.";

                } else {
                    $tmp = $_FILES['bukti']['tmp_name'];
                    $ukuran = (int)$_FILES['bukti']['size'];

                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    $tipe = finfo_file($finfo, $tmp);
                    finfo_close($finfo);

                    $tipeDiizinkan = [
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/webp' => 'webp'
                    ];

                    if (!isset($tipeDiizinkan[$tipe])) {
                        $error = "Bukti harus berupa gambar JPG, PNG, atau WEBP.";

                    } elseif ($ukuran <= 0 || $ukuran > 2 * 1024 * 1024) {
                        $error = "Ukuran bukti transfer maksimal 2 MB.";

                    } elseif (!is_uploaded_file($tmp)) {
                        $error = "File bukti transfer tidak valid.";

                    } else {
                        if (
                            !is_dir($folderBukti) &&
                            !mkdir($folderBukti, 0755, true)
                        ) {
                            $error = "Folder penyimpanan bukti gagal dibuat.";

                        } else {
                            $bukti = 'bukti_' . $id_pesanan . '_'
                                . bin2hex(random_bytes(8)) . '.'
                                . $tipeDiizinkan[$tipe];

                            $fileBaru = $folderBukti . $bukti;

                            if (!move_uploaded_file($tmp, $fileBaru)) {
                                $error = "Bukti transfer gagal diunggah.";
                                $fileBaru = null;
                            }
                        }
                    }
                }
            } else {
                $bank = 'Tunai';
            }

            if ($error === '') {
                mysqli_begin_transaction($conn);

                try {
                    /*
                     * Kunci pesanan dan periksa kembali ekspedisi,
                     * ongkir, dan status pesanan di dalam transaksi.
                     */
                    $stmt = mysqli_prepare(
                        $conn,
                        "SELECT total, jenis_pesanan, status, ekspedisi, ongkir
                         FROM pesanan
                         WHERE id_pesanan = ?
                         FOR UPDATE"
                    );
                    mysqli_stmt_bind_param($stmt, "i", $id_pesanan);
                    mysqli_stmt_execute($stmt);
                    $result = mysqli_stmt_get_result($stmt);
                    $pesananTerbaru = mysqli_fetch_assoc($result);
                    mysqli_stmt_close($stmt);

                    if (!$pesananTerbaru) {
                        throw new Exception("Pesanan tidak ditemukan.");
                    }

                    $ekspedisiTerbaru = trim(
                        $pesananTerbaru['ekspedisi'] ?? ''
                    );

                    $ongkirTerbaru = $pesananTerbaru['ongkir'] ?? null;

                    $statusPesananTerbaru = trim(
                        $pesananTerbaru['status'] ?? ''
                    );

                    if (
                        $ekspedisiTerbaru === '' ||
                        $ongkirTerbaru === null ||
                        $ongkirTerbaru === '' ||
                        !is_numeric($ongkirTerbaru) ||
                        (float)$ongkirTerbaru < 0 ||
                        $statusPesananTerbaru === 'Menunggu Ongkir'
                    ) {
                        throw new Exception(
                            "Admin belum mengisi ekspedisi dan ongkir. Pembayaran belum dapat diajukan."
                        );
                    }

                    if (in_array(
                        $statusPesananTerbaru,
                        ['Dikirim', 'Selesai'],
                        true
                    )) {
                        throw new Exception(
                            "Pesanan sudah dikirim atau selesai."
                        );
                    }

                    $stmt = mysqli_prepare(
                        $conn,
                        "SELECT * FROM pembayaran
                         WHERE id_pesanan = ?
                         ORDER BY id_pembayaran DESC
                         LIMIT 1 FOR UPDATE"
                    );
                    mysqli_stmt_bind_param($stmt, "i", $id_pesanan);
                    mysqli_stmt_execute($stmt);
                    $result = mysqli_stmt_get_result($stmt);
                    $bayarTerbaru = mysqli_fetch_assoc($result);
                    mysqli_stmt_close($stmt);

                    $totalTerbaru = (float)$pesananTerbaru['total'];

                    $sudahDikonfirmasi = $bayarTerbaru
                        ? (float)$bayarTerbaru['nominal']
                        : 0;

                    $sisaTerbaru = max(
                        0,
                        $totalTerbaru - $sudahDikonfirmasi
                    );

                    $jenisTerbaru = strtolower(
                        trim($pesananTerbaru['jenis_pesanan'] ?? '')
                    );

                    $customTerbaru = in_array(
                        $jenisTerbaru,
                        ['custom', 'costum'],
                        true
                    );

                    if ($sudahDikonfirmasi >= $totalTerbaru) {
                        throw new Exception("Pesanan sudah lunas.");

                    } elseif (
                        $bayarTerbaru &&
                        ($bayarTerbaru['status_konfirmasi'] ?? '')
                            === 'Menunggu Konfirmasi' &&
                        (float)($bayarTerbaru['jumlah_bayar'] ?? 0) > 0
                    ) {
                        throw new Exception(
                            "Masih ada pengajuan pembayaran yang menunggu konfirmasi."
                        );

                    } elseif ($nominal > $sisaTerbaru) {
                        throw new Exception("Nominal melebihi sisa tagihan.");

                    } elseif (!$customTerbaru && $nominal < $sisaTerbaru) {
                        throw new Exception(
                            "Pesanan ini wajib dibayar lunas."
                        );

                    } elseif (
                        $customTerbaru &&
                        $sudahDikonfirmasi <= 0 &&
                        $nominal < ceil($totalTerbaru * 0.5)
                    ) {
                        throw new Exception(
                            "DP pertama minimal 50% dari total pesanan."
                        );
                    }

                    /*
                     * nominal = total uang yang SUDAH dikonfirmasi.
                     * jumlah_bayar = pengajuan yang MENUNGGU konfirmasi.
                     */
                    $statusLama = $bayarTerbaru['status'] ?? 'belum bayar';

                    if (!in_array(
                        $statusLama,
                        ['belum bayar', 'DP', 'lunas'],
                        true
                    )) {
                        $statusLama = 'belum bayar';
                    }

                    $konfirmasi = 'Menunggu Konfirmasi';

                    if (!$bayarTerbaru) {
                        $nominalKonfirmasi = 0;

                        $stmt = mysqli_prepare($conn, "
                            INSERT INTO pembayaran (
                                id_pesanan,
                                tanggal_bayar,
                                jumlah_bayar,
                                metode,
                                nama_pengirim,
                                bank,
                                nominal,
                                bukti,
                                status,
                                status_konfirmasi
                            ) VALUES (?, CURDATE(), ?, ?, ?, ?, ?, ?, ?, ?)
                        ");

                        mysqli_stmt_bind_param(
                            $stmt,
                            "idsssssss",
                            $id_pesanan,
                            $nominal,
                            $metode,
                            $nama_pengirim,
                            $bank,
                            $nominalKonfirmasi,
                            $bukti,
                            $statusLama,
                            $konfirmasi
                        );

                    } else {
                        /*
                         * Pembayaran lama yang sudah dikonfirmasi tetap
                         * disimpan. Hanya pengajuan baru yang ditambahkan.
                         */
                        $stmt = mysqli_prepare($conn, "
                            UPDATE pembayaran SET
                                tanggal_bayar = CURDATE(),
                                jumlah_bayar = ?,
                                metode = ?,
                                nama_pengirim = ?,
                                bank = ?,
                                bukti = ?,
                                status_konfirmasi = ?
                            WHERE id_pembayaran = ?
                        ");

                        $idPembayaranLama = (int)$bayarTerbaru['id_pembayaran'];

                        mysqli_stmt_bind_param(
                            $stmt,
                            "dsssssi",
                            $nominal,
                            $metode,
                            $nama_pengirim,
                            $bank,
                            $bukti,
                            $konfirmasi,
                            $idPembayaranLama
                        );
                    }

                    if (!mysqli_stmt_execute($stmt)) {
                        throw new Exception(mysqli_stmt_error($stmt));
                    }

                    mysqli_stmt_close($stmt);

                    mysqli_commit($conn);

                    header("Location: nota.php?id=" . $id_pesanan);
                    exit;

                } catch (Throwable $e) {
                    mysqli_rollback($conn);

                    if ($fileBaru && file_exists($fileBaru)) {
                        unlink($fileBaru);
                    }

                    error_log("Pembayaran Konveksi FR: " . $e->getMessage());

                    $error = "Pengajuan pembayaran gagal disimpan. "
                        . "Silakan periksa data dan coba kembali.";
                }
            }
        }
    }
}

/* Muat ulang data setelah proses. */
$data = ambilPesanan($conn, $id_pesanan);
$dataBayar = ambilPembayaran($conn, $id_pesanan);

$total_pesanan = (float)$data['total'];

$total_sudah_bayar = $dataBayar
    ? (float)$dataBayar['nominal']
    : 0;

$sisa_pembayaran = max(0, $total_pesanan - $total_sudah_bayar);

$minimal_dp = (int)ceil($total_pesanan * 0.5);

$ekspedisi = trim($data['ekspedisi'] ?? '');

$ongkirTerisi = (
    isset($data['ongkir']) &&
    $data['ongkir'] !== '' &&
    is_numeric($data['ongkir']) &&
    (float)$data['ongkir'] >= 0
);

$belumAdaOngkir = (
    $ekspedisi === '' ||
    !$ongkirTerisi ||
    trim($data['status'] ?? '') === 'Menunggu Ongkir'
);

$menungguKonfirmasi = $dataBayar
    && ($dataBayar['status_konfirmasi'] ?? '') === 'Menunggu Konfirmasi'
    && (float)($dataBayar['jumlah_bayar'] ?? 0) > 0;

$persenBayar = $total_pesanan > 0
    ? min(100, ($total_sudah_bayar / $total_pesanan) * 100)
    : 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran | Konveksi FR</title>

    <link rel="stylesheet"
          href="assets/css/pembayaran.css?v=<?php echo time(); ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap"
          rel="stylesheet">
</head>

<body class="payment-body">

<header class="payment-navbar">
    <a href="dashboard_pelanggan.php" class="payment-brand">
        <span class="payment-brand-icon">FR</span>
        <span class="payment-brand-text">
            <strong>Konveksi FR</strong>
            <small>Wear Your Story</small>
        </span>
    </a>

    <a href="pesanan_saya.php" class="payment-back">← Pesanan Saya</a>
</header>

<main class="payment-main">

    <section class="payment-heading">
        <span class="payment-eyebrow">SECURE PAYMENT</span>
        <h1>Selesaikan <span>Pembayaranmu.</span></h1>
        <p>Periksa tagihan dan pilih metode pembayaran yang tersedia.</p>
    </section>

    <?php if ($error !== ''): ?>
        <div class="payment-alert">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <div class="payment-layout">

        <section class="payment-summary-card">

            <div class="payment-card-heading">
                <div class="payment-heading-icon">♡</div>
                <div>
                    <h2>Ringkasan Pembayaran</h2>
                    <p>Pesanan #<?= $id_pesanan; ?></p>
                </div>
            </div>

            <div class="payment-total-panel">
                <span>Total seluruh pesanan</span>
                <strong><?= rupiah($total_pesanan); ?></strong>
                <small>Jumlah keseluruhan yang perlu dibayarkan</small>
            </div>

            <div class="payment-progress">
                <div class="payment-progress-label">
                    <span>Progres pembayaran terkonfirmasi</span>
                    <strong><?= round($persenBayar); ?>%</strong>
                </div>

                <div class="payment-progress-track">
                    <div class="payment-progress-fill"
                         style="width: <?= $persenBayar; ?>%"></div>
                </div>
            </div>

            <div class="payment-amount-list">
                <div class="payment-amount-row">
                    <span>DP minimal custom (50%)</span>
                    <strong><?= rupiah($minimal_dp); ?></strong>
                </div>

                <div class="payment-amount-row">
                    <span>Sudah dikonfirmasi</span>
                    <strong class="payment-paid">
                        <?= rupiah($total_sudah_bayar); ?>
                    </strong>
                </div>

                <div class="payment-amount-row payment-remaining">
                    <span>Sisa pembayaran</span>
                    <strong><?= rupiah($sisa_pembayaran); ?></strong>
                </div>
            </div>

            <div class="payment-bank-heading">
                <span class="payment-bank-heading-icon">↗</span>
                <div>
                    <h3>Metode Pembayaran</h3>
                    <p>Pilih tunai atau transfer bank</p>
                </div>
            </div>

            <div class="payment-method-card">
                <span class="payment-method-card-icon">Rp</span>
                <div>
                    <strong>Tunai</strong>
                    <small>Bayar langsung kepada admin</small>
                </div>
            </div>

            <div class="payment-method-card">
                <span class="payment-method-card-icon">↗</span>
                <div>
                    <strong>Transfer Bank</strong>
                    <small>Wajib mengunggah bukti transfer</small>
                </div>
            </div>

            <div class="payment-bank-note">
                Rekening tujuan: Bank Mandiri<br>
                Nomor rekening: <strong>1310007374012</strong><br>
                Nama pemilik: <strong>Konveksi FR</strong>
            </div>

        </section>

        <section class="payment-form-card">

            <?php if ($sisa_pembayaran <= 0): ?>

                <div class="payment-paid-state">
                    <div class="payment-paid-check">✓</div>
                    <h2>Pesanan Sudah Lunas!</h2>
                    <p>Seluruh pembayaran telah dikonfirmasi.</p>
                    <a class="payment-submit"
                       href="nota.php?id=<?= $id_pesanan; ?>">
                        Lihat Nota
                    </a>
                </div>

            <?php elseif ($menungguKonfirmasi): ?>

                <div class="payment-paid-state">
                    <div class="payment-paid-check">…</div>
                    <h2>Menunggu Konfirmasi Admin</h2>
                    <p>
                        Pengajuan sebesar
                        <strong>
                            <?= rupiah($dataBayar['jumlah_bayar']); ?>
                        </strong>
                        sudah tercatat. Nominal ini belum dihitung sebagai
                        pembayaran yang diterima.
                    </p>
                    <a class="payment-submit"
                       href="nota.php?id=<?= $id_pesanan; ?>">
                        Lihat Nota
                    </a>
                </div>

            <?php elseif ($belumAdaOngkir): ?>

                <div class="payment-paid-state">
                    <div class="payment-paid-check">…</div>
                    <h2>Menunggu Ongkir</h2>
                    <p>
                        Admin belum melengkapi ekspedisi dan ongkir pesananmu.
                        Form pembayaran akan tersedia setelah admin menyimpan
                        informasi pengiriman.
                    </p>
                    <a class="payment-submit"
                       href="pesanan_saya.php">
                        Kembali ke Pesanan Saya
                    </a>
                </div>

            <?php else: ?>

                <div class="payment-card-heading payment-form-title">
                    <div class="payment-heading-icon">✦</div>
                    <div>
                        <h2>Data Pembayaran</h2>
                        <p>Lengkapi informasi pembayaran di bawah ini.</p>
                    </div>
                </div>

                <div class="payment-minimum-note">
                    <p>
                        <?php if ($wajibLunas): ?>
                            Jenis pesanan ini wajib dibayar penuh:
                            <strong><?= rupiah($sisa_pembayaran); ?></strong>.
                        <?php elseif ($total_sudah_bayar <= 0): ?>
                            DP pertama minimal
                            <strong><?= rupiah($minimal_dp); ?></strong>.
                        <?php else: ?>
                            Sisa tagihan:
                            <strong><?= rupiah($sisa_pembayaran); ?></strong>.
                        <?php endif; ?>
                    </p>
                </div>

                <form method="post"
                      enctype="multipart/form-data"
                      class="payment-form">

                    <input type="hidden"
                           name="id_pesanan"
                           value="<?= $id_pesanan; ?>">

                    <div class="payment-field">
                        <label for="metode">Metode Pembayaran <span>*</span></label>

                        <select name="metode" id="metode" required>
                            <option value="">Pilih metode pembayaran</option>
                            <option value="Tunai"
                                <?= $metodeTerpilih === 'Tunai' ? 'selected' : ''; ?>>
                                Tunai
                            </option>
                            <option value="Transfer Bank"
                                <?= $metodeTerpilih === 'Transfer Bank' ? 'selected' : ''; ?>>
                                Nontunai — Transfer Bank
                            </option>
                        </select>
                    </div>

                    <div class="payment-field" id="bank-field">
                        <label for="bank">Bank Asal Pelanggan <span>*</span></label>

                        <select name="bank" id="bank"
                                data-selected="<?= htmlspecialchars($bankTerpilih, ENT_QUOTES, 'UTF-8'); ?>">
                            <option value="">Pilih bank asal</option>
                            <option value="BCA">BCA</option>
                            <option value="BRI">BRI</option>
                            <option value="BTN">BTN</option>
                            <option value="BSI">Bank Syariah Indonesia (BSI)</option>
                            <option value="Mandiri">Mandiri</option>
                            <option value="Bank Lainnya">Bank Lainnya</option>
                        </select>
                    </div>

                    <div class="payment-destination-panel"
                         id="destination-panel" hidden>
                        <h3>Rekening Tujuan Konveksi FR</h3>
                        <p>Bank Mandiri</p>
                        <strong class="destination-number">1310007374012</strong>
                        <p>a/n Konveksi FR</p>
                        <button type="button"
                                class="payment-copy"
                                data-copy="1310007374012">
                            Salin Nomor Rekening
                        </button>
                    </div>

                    <div class="payment-field">
                        <label for="nama_pengirim">Nama Pengirim / Pembayar <span>*</span></label>
                        <input type="text"
                               name="nama_pengirim"
                               id="nama_pengirim"
                               maxlength="100"
                               value="<?= htmlspecialchars($namaTerpilih, ENT_QUOTES, 'UTF-8'); ?>"
                               placeholder="Masukkan nama pengirim atau pembayar"
                               required>
                    </div>

                    <div class="payment-field">
                        <label for="nominal">Nominal Pembayaran <span>*</span></label>

                        <div class="payment-input-prefix">
                            <span>Rp</span>
                            <input type="number"
                                   name="nominal"
                                   id="nominal"
                                   min="<?= $wajibLunas
                                       ? (int)$sisa_pembayaran
                                       : ($total_sudah_bayar <= 0 ? $minimal_dp : 1); ?>"
                                   max="<?= (int)$sisa_pembayaran; ?>"
                                   step="1"
                                   value="<?= htmlspecialchars((string)$nominalTerpilih, ENT_QUOTES, 'UTF-8'); ?>"
                                   required>
                        </div>

                        <small>Maksimal <?= rupiah($sisa_pembayaran); ?></small>
                    </div>

                    <div class="payment-field" id="bukti-field">
                        <label for="bukti">Bukti Transfer <span>*</span></label>

                        <input type="file"
                               name="bukti"
                               id="bukti"
                               accept="image/jpeg,image/png,image/webp">

                        <small>Format JPG, PNG, atau WEBP. Maksimal 2 MB.</small>
                    </div>

                    <button type="submit"
                            name="bayar"
                            class="payment-submit">
                        <span>Ajukan Pembayaran</span>
                        <span>↗</span>
                    </button>

                    <p class="payment-secure-note">
                        Pembayaran akan dihitung setelah dikonfirmasi admin.
                    </p>

                </form>

            <?php endif; ?>

        </section>
    </div>
</main>

<footer class="payment-footer">
    <a href="dashboard_pelanggan.php">Konveksi FR</a>
    <span>Terima kasih telah mempercayai kami ♥</span>
</footer>

<script>
const metode = document.getElementById('metode');
const bank = document.getElementById('bank');
const bankField = document.getElementById('bank-field');
const buktiField = document.getElementById('bukti-field');
const bukti = document.getElementById('bukti');
const destination = document.getElementById('destination-panel');

function updateMetode() {
    if (!metode) return;

    const transfer = metode.value === 'Transfer Bank';

    if (bankField) {
        bankField.hidden = !transfer;
    }

    if (bank) {
        bank.required = transfer;

        if (!transfer) {
            bank.value = 'Tunai';
        }
    }

    if (buktiField) {
        buktiField.hidden = !transfer;
    }

    if (bukti) {
        bukti.required = transfer;

        if (!transfer) {
            bukti.value = '';
        }
    }

    if (destination) {
        destination.hidden = !transfer;
    }
}

if (metode) {
    metode.addEventListener('change', updateMetode);
    updateMetode();

    if (bank) {
        const savedBank = bank.dataset.selected;

        if (savedBank) {
            bank.value = savedBank;
        }
    }
}

document.querySelectorAll('.payment-copy').forEach(button => {
    button.addEventListener('click', async () => {
        const value = button.dataset.copy;

        try {
            await navigator.clipboard.writeText(value);
            button.textContent = 'Berhasil Disalin!';
        } catch (e) {
            alert('Nomor rekening: ' + value);
        }
    });
});
</script>

</body>
</html>
```