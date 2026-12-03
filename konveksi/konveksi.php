
<?php
session_start();
include "koneksi.php";

if (!isset($_SESSION['username'])) {
    header("Location: auth.php");
    exit;
}

$error = "";

$nama = "";
$no_hp = "";
$jenis = "";
$jumlah = 1;
$ukuran = [];
$warna = "";
$bahan = "";
$deskripsi = "";
$deadline = "";

if (isset($_POST['pesan'])) {

    // 1. AMBIL DATA FORM
    $id_user = (int) ($_SESSION['id_user'] ?? 0);

    $nama = trim($_POST['nama'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');
    $jenis = $_POST['jenis'] ?? '';
    $jumlahInput = filter_var($_POST['jumlah'] ?? '', FILTER_VALIDATE_INT);
    $ukuranInput = $_POST['ukuran'] ?? [];
    $warna = trim($_POST['warna'] ?? '');
    $bahan = $_POST['bahan'] ?? '';
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $deadline = $_POST['deadline'] ?? '';

    $jenisDiizinkan = [
        'Kaos', 'Hoodie', 'Jaket', 'Kemeja', 'Seragam'
    ];

    $bahanDiizinkan = [
        'Cotton Combed 24s',
        'Cotton Combed 30s',
        'Polyester',
        'Fleece',
        'Baby Terry'
    ];

    $ukuranDiizinkan = ['S', 'M', 'L', 'XL', 'XXL'];

    if (!is_array($ukuranInput)) {
        $ukuranInput = [];
    }

    $ukuran = array_values(array_unique(array_filter(
        $ukuranInput,
        function ($value) use ($ukuranDiizinkan) {
            return is_string($value)
                && in_array($value, $ukuranDiizinkan, true);
        }
    )));

    // 2. VALIDASI FORM
    if (
        $id_user < 1 ||
        $nama === '' ||
        $no_hp === '' ||
        $warna === '' ||
        $jumlahInput === false ||
        $jumlahInput === null ||
        $jumlahInput < 1 ||
        !in_array($jenis, $jenisDiizinkan, true) ||
        !in_array($bahan, $bahanDiizinkan, true) ||
        count($ukuran) === 0 ||
        $deadline === ''
    ) {
        $error = "Periksa kembali data pesanan. Semua kolom wajib harus diisi dengan benar.";
    } else {
        $jumlah = $jumlahInput;
    }

    // Pastikan tanggal valid dan tidak di masa lalu
    if ($error === '') {
        $tanggalDeadline = DateTime::createFromFormat('!Y-m-d', $deadline);
        $tanggalHariIni = new DateTime('today');

        if (
            !$tanggalDeadline ||
            $tanggalDeadline->format('Y-m-d') !== $deadline ||
            $tanggalDeadline < $tanggalHariIni
        ) {
            $error = "Tanggal jadi harus valid dan tidak boleh sebelum hari ini.";
        }
    }

    // 3. VALIDASI FILE DESAIN
    $desain = "";
    $folder = "assets/img/desain/";
    $pathDesain = "";

    if ($error === '') {
        if (
            !isset($_FILES['desain']) ||
            $_FILES['desain']['error'] !== UPLOAD_ERR_OK
        ) {
            $error = "Silakan unggah gambar desain terlebih dahulu.";
        } else {
            $tmp = $_FILES['desain']['tmp_name'];
            $ukuranFile = $_FILES['desain']['size'];

            if (!is_uploaded_file($tmp)) {
                $error = "File desain tidak valid.";
            } elseif ($ukuranFile > 2 * 1024 * 1024) {
                $error = "Ukuran gambar desain maksimal 2 MB.";
            } else {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $tipeFile = finfo_file($finfo, $tmp);
                finfo_close($finfo);

                $tipeDiizinkan = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp'
                ];

                if (!isset($tipeDiizinkan[$tipeFile])) {
                    $error = "Desain harus berupa gambar JPG, PNG, atau WEBP.";
                }
            }
        }
    }

    // 4. CARI DATA PELANGGAN
    $id_pelanggan = 0;

    if ($error === '') {
        $stmtPelanggan = mysqli_prepare(
            $conn,
            "SELECT id_pelanggan FROM pelanggan WHERE id_user = ?"
        );

        if (!$stmtPelanggan) {
            $error = "Data pelanggan gagal diperiksa.";
        } else {
            mysqli_stmt_bind_param($stmtPelanggan, "i", $id_user);
            mysqli_stmt_execute($stmtPelanggan);
            mysqli_stmt_bind_result($stmtPelanggan, $hasilIdPelanggan);

            if (mysqli_stmt_fetch($stmtPelanggan)) {
                $id_pelanggan = (int) $hasilIdPelanggan;
            }

            mysqli_stmt_close($stmtPelanggan);

            if ($id_pelanggan < 1) {
                $error = "Data pelanggan tidak ditemukan. Periksa akun pelanggan kamu.";
            }
        }
    }

    // 5. HITUNG HARGA DAN DISKON
    $hargaSatuan = 50000;
    $subtotal = 0;
    $diskon = 0;
    $total = 0;

    if ($error === '') {
        $subtotal = $jumlah * $hargaSatuan;

        $stmtDiskon = mysqli_prepare($conn, "
            SELECT COUNT(*)
            FROM pesanan
            WHERE id_pelanggan = ?
              AND status = 'Selesai'
              AND jenis_pesanan IN ('custom', 'konveksi')
        ");

        if (!$stmtDiskon) {
            $error = "Gagal memeriksa kelayakan diskon.";
        } else {
            mysqli_stmt_bind_param($stmtDiskon, "i", $id_pelanggan);
            mysqli_stmt_execute($stmtDiskon);
            mysqli_stmt_bind_result($stmtDiskon, $totalJahit);
            mysqli_stmt_fetch($stmtDiskon);
            mysqli_stmt_close($stmtDiskon);

            if ((int) $totalJahit >= 5) {
                $diskon = $subtotal * 20 / 100;
            }

            $total = $subtotal - $diskon;
        }
    }

    // 6. SIMPAN FILE DAN DATA PESANAN
    if ($error === '') {
        if (!is_dir($folder) && !mkdir($folder, 0755, true)) {
            $error = "Folder penyimpanan desain tidak dapat dibuat.";
        } else {
            $desain = 'konveksi_' . bin2hex(random_bytes(8))
                . '.' . $tipeDiizinkan[$tipeFile];

            $pathDesain = $folder . $desain;

            if (!move_uploaded_file($tmp, $pathDesain)) {
                $error = "Gagal menyimpan file desain.";
            }
        }
    }

    if ($error === '') {
        $tanggal = date("Y-m-d");
        $ukuranTeks = implode(", ", $ukuran);

        mysqli_begin_transaction($conn);

        try {
            // SIMPAN PESANAN UTAMA
            $stmtPesanan = mysqli_prepare($conn, "
                INSERT INTO pesanan (
                    id_pelanggan,
                    tanggal_pesanan,
                    total,
                    status,
                    jenis_pesanan
                ) VALUES (?, ?, ?, 'Menunggu Pembayaran', 'konveksi')
            ");

            if (!$stmtPesanan) {
                throw new Exception("Gagal menyiapkan data pesanan.");
            }

            mysqli_stmt_bind_param(
                $stmtPesanan,
                "isd",
                $id_pelanggan,
                $tanggal,
                $total
            );

            if (!mysqli_stmt_execute($stmtPesanan)) {
                throw new Exception("Data pesanan utama gagal disimpan.");
            }

            $id_pesanan = mysqli_insert_id($conn);
            mysqli_stmt_close($stmtPesanan);

            // SIMPAN DETAIL KONVEKSI
            $stmtKonveksi = mysqli_prepare($conn, "
                INSERT INTO konveksi (
                    id_pesanan,
                    nama,
                    no_hp,
                    jenis,
                    jumlah,
                    ukuran,
                    warna,
                    bahan,
                    desain,
                    deskripsi,
                    deadline,
                    status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Menunggu Konfirmasi')
            ");

            if (!$stmtKonveksi) {
                throw new Exception("Gagal menyiapkan detail konveksi.");
            }

            mysqli_stmt_bind_param(
                $stmtKonveksi,
                "isssissssss",
                $id_pesanan,
                $nama,
                $no_hp,
                $jenis,
                $jumlah,
                $ukuranTeks,
                $warna,
                $bahan,
                $desain,
                $deskripsi,
                $deadline
            );

            if (!mysqli_stmt_execute($stmtKonveksi)) {
                throw new Exception("Detail konveksi gagal disimpan.");
            }

            mysqli_stmt_close($stmtKonveksi);

            mysqli_commit($conn);

            header(
                "Location: pembayaran.php?id=" .
                urlencode((string) $id_pesanan)
            );
            exit;

        } catch (Throwable $e) {
            mysqli_rollback($conn);

            if ($pathDesain !== "" && file_exists($pathDesain)) {
                unlink($pathDesain);
            }

            error_log("Gagal menyimpan pesanan konveksi: " . $e->getMessage());

            $error = "Pesanan gagal disimpan. Periksa struktur tabel pesanan dan konveksi, lalu coba kembali.";
        }
    }
}

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$ukuranTerpilih = is_array($ukuran) ? $ukuran : [];
$hargaSatuanTampil = 50000;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Pemesanan Konveksi | Konveksi FR</title>

    <link rel="stylesheet" href="assets/css/konveksi.css?v=<?php echo time(); ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
</head>

<body class="konveksi-body">

    <header class="konveksi-navbar">
        <a href="dashboard_pelanggan.php" class="konveksi-brand">
            <span class="konveksi-brand-icon">FR</span>
            <span class="konveksi-brand-text">
                <strong>Konveksi FR</strong>
                <small>Wear Your Story</small>
            </span>
        </a>

        <a href="pilih_layanan.php" class="konveksi-back">
            <span>←</span> Pilih Layanan
        </a>
    </header>

    <main class="konveksi-main">

        <section class="konveksi-heading">
            <span class="konveksi-eyebrow">
                <span class="konveksi-eyebrow-dot"></span>
                MADE FOR YOUR TEAM
            </span>

            <h1>Pesanan Besar,<br><span>Hasil Istimewa.</span></h1>

            <p>
                Wujudkan seragam kelas, komunitas, kantor, dan berbagai
                kebutuhan kelompok dengan detail pesanan yang sesuai keinginanmu.
            </p>
        </section>

        <div class="konveksi-layout">

            <!-- FORM PESANAN -->
            <section class="konveksi-form-card">

                <div class="konveksi-form-heading">
                    <div class="konveksi-heading-icon">✦</div>
                    <div>
                        <h2>Detail Pesanan</h2>
                        <p>Lengkapi informasi untuk kebutuhan konveksimu.</p>
                    </div>
                </div>

                <?php if ($error !== ''): ?>
                    <div class="konveksi-alert" role="alert">
                        <span>!</span>
                        <p><?php echo e($error); ?></p>
                    </div>
                <?php endif; ?>

                <form method="post" enctype="multipart/form-data" class="konveksi-form">

                    <div class="konveksi-section-title">
                        <span>01</span>
                        Informasi Pemesan
                    </div>

                    <div class="konveksi-field-grid">
                        <div class="konveksi-field">
                            <label for="nama">Nama Pemesan <span>*</span></label>
                            <input
                                type="text"
                                id="nama"
                                name="nama"
                                value="<?php echo e($nama); ?>"
                                placeholder="Nama lengkap"
                                maxlength="100"
                                required
                            >
                        </div>

                        <div class="konveksi-field">
                            <label for="no_hp">Nomor HP / WhatsApp <span>*</span></label>
                            <input
                                type="tel"
                                id="no_hp"
                                name="no_hp"
                                value="<?php echo e($no_hp); ?>"
                                placeholder="Contoh: 081234567890"
                                maxlength="20"
                                required
                            >
                        </div>
                    </div>

                    <div class="konveksi-divider"></div>

                    <div class="konveksi-section-title">
                        <span>02</span>
                        Spesifikasi Pakaian
                    </div>

                    <div class="konveksi-field-grid">
                        <div class="konveksi-field">
                            <label for="jenis">Jenis Pakaian <span>*</span></label>
                            <select id="jenis" name="jenis" required>
                                <option value="">Pilih jenis pakaian</option>
                                <?php foreach (['Kaos', 'Hoodie', 'Jaket', 'Kemeja', 'Seragam'] as $opsi): ?>
                                    <option value="<?php echo e($opsi); ?>" <?php echo $jenis === $opsi ? 'selected' : ''; ?>>
                                        <?php echo e($opsi); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="konveksi-field">
                            <label for="jumlah">Jumlah Pesanan <span>*</span></label>
                            <div class="konveksi-input-suffix">
                                <input
                                    type="number"
                                    id="jumlah"
                                    name="jumlah"
                                    min="1"
                                    value="<?php echo e($jumlah); ?>"
                                    required
                                >
                                <span>pcs</span>
                            </div>
                        </div>

                        <div class="konveksi-field konveksi-field-full">
                            <label>Ukuran yang Dibutuhkan <span>*</span></label>
                            <p class="konveksi-field-hint">Pilih satu atau beberapa ukuran yang diperlukan.</p>

                            <div class="konveksi-size-options">
                                <?php foreach (['S', 'M', 'L', 'XL', 'XXL'] as $size): ?>
                                    <label class="konveksi-size-option">
                                        <input
                                            type="checkbox"
                                            name="ukuran[]"
                                            value="<?php echo e($size); ?>"
                                            <?php echo in_array($size, $ukuranTerpilih, true) ? 'checked' : ''; ?>
                                        >
                                        <span><?php echo e($size); ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="konveksi-field">
                            <label for="warna">Warna Pakaian <span>*</span></label>
                            <input
                                type="text"
                                id="warna"
                                name="warna"
                                value="<?php echo e($warna); ?>"
                                placeholder="Contoh: Hitam, Navy"
                                maxlength="100"
                                required
                            >
                        </div>

                        <div class="konveksi-field">
                            <label for="bahan">Jenis Bahan <span>*</span></label>
                            <select id="bahan" name="bahan" required>
                                <option value="">Pilih jenis bahan</option>
                                <?php foreach (['Cotton Combed 24s', 'Cotton Combed 30s', 'Polyester', 'Fleece', 'Baby Terry'] as $opsi): ?>
                                    <option value="<?php echo e($opsi); ?>" <?php echo $bahan === $opsi ? 'selected' : ''; ?>>
                                        <?php echo e($opsi); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="konveksi-divider"></div>

                    <div class="konveksi-section-title">
                        <span>03</span>
                        Desain dan Jadwal
                    </div>

                    <div class="konveksi-field">
                        <label for="desain">Unggah Desain <span>*</span></label>

                        <label for="desain" class="konveksi-upload-box">
                            <span class="konveksi-upload-icon">↑</span>
                            <span class="konveksi-upload-copy">
                                <strong id="konveksi-file-name">Pilih gambar desainmu</strong>
                                <small>JPG, PNG, atau WEBP · Maksimal 2 MB</small>
                            </span>
                            <span class="konveksi-upload-action">Pilih File</span>
                        </label>

                        <input
                            type="file"
                            id="desain"
                            name="desain"
                            class="konveksi-file-input"
                            accept="image/jpeg,image/png,image/webp"
                            required
                        >
                    </div>

                    <div class="konveksi-field">
                        <label for="deadline">Deadline / Tanggal Jadi <span>*</span></label>
                        <input
                            type="date"
                            id="deadline"
                            name="deadline"
                            min="<?php echo date('Y-m-d'); ?>"
                            value="<?php echo e($deadline); ?>"
                            required
                        >
                    </div>

                    <div class="konveksi-field">
                        <label for="deskripsi">Catatan Tambahan</label>
                        <textarea
                            id="deskripsi"
                            name="deskripsi"
                            rows="4"
                            maxlength="1500"
                            placeholder="Contoh: logo di bagian dada kiri, tulisan di bagian belakang, atau detail lainnya..."
                        ><?php echo e($deskripsi); ?></textarea>
                    </div>

                    <div class="konveksi-submit-area">
                        <p><span>*</span> Pastikan detail pesanan sudah sesuai sebelum dikirim.</p>

                        <button type="submit" name="pesan" class="konveksi-submit">
                            <span>Kirim Pesanan</span>
                            <span class="konveksi-submit-arrow">↗</span>
                        </button>
                    </div>

                </form>
            </section>

            <!-- RINGKASAN PESANAN -->
            <aside class="konveksi-sidebar">

                <div class="konveksi-summary-card">
                    <div class="konveksi-summary-top">
                        <span class="konveksi-summary-label">ORDER OVERVIEW</span>
                        <span class="konveksi-summary-star">✳</span>
                    </div>

                    <div class="konveksi-summary-art">
                        <div class="konveksi-summary-circle"></div>

                        <div class="konveksi-summary-shirt">
                            <svg viewBox="0 0 120 120" fill="none" aria-hidden="true">
                                <path d="M39 19L49 13H71L81 19L105 35L91 56L79 47V105H41V47L29 56L15 35L39 19Z"
                                      fill="#D979A1" stroke="#A83F6D" stroke-width="3"
                                      stroke-linejoin="round"/>
                                <path d="M49 13C49 24 53 30 60 30C67 30 71 24 71 13"
                                      stroke="#A83F6D" stroke-width="3"/>
                                <path d="M48 59H72V78H48V59Z" fill="#FFF7FA"
                                      stroke="#A83F6D" stroke-width="2"/>
                                <path d="M53 65H67M53 71H63" stroke="#D979A1" stroke-width="2"/>
                            </svg>
                        </div>

                        <span class="konveksi-summary-sparkle konveksi-summary-sparkle-one">✦</span>
                        <span class="konveksi-summary-sparkle konveksi-summary-sparkle-two">✧</span>
                    </div>

                    <h3>Made for your team.</h3>
                    <p>Seragam dan pakaian untuk setiap momen bersama.</p>

                    <div class="konveksi-summary-divider"></div>

                    <div class="konveksi-summary-row">
                        <span>Harga dasar per pcs</span>
                        <strong>Rp50.000</strong>
                    </div>

                    <div class="konveksi-summary-row">
                        <span>Jumlah pesanan</span>
                        <strong id="konveksi-quantity"><?php echo e($jumlah); ?> pcs</strong>
                    </div>

                    <div class="konveksi-summary-total">
                        <span>Estimasi subtotal</span>
                        <strong id="konveksi-total">Rp<?php echo number_format(((int) $jumlah) * $hargaSatuanTampil, 0, ',', '.'); ?></strong>
                    </div>

                    <p class="konveksi-summary-note">
                        * Estimasi berdasarkan harga dasar per pcs. Diskon 20% akan
                        dihitung otomatis apabila kamu memenuhi ketentuan pesanan selesai.
                    </p>
                </div>

                <div class="konveksi-info-card">
                    <div class="konveksi-info-icon">♡</div>
                    <div>
                        <h3>Pesanan lebih terencana</h3>
                        <p>
                            Cantumkan jumlah, ukuran, dan tanggal jadi dengan benar
                            agar kebutuhan kelompokmu lebih mudah dipahami.
                        </p>
                    </div>
                </div>

                <div class="konveksi-info-card konveksi-info-card-soft">
                    <div class="konveksi-info-icon">✓</div>
                    <div>
                        <h3>Periksa desain sebelum dikirim</h3>
                        <p>
                            Pastikan gambar desain cukup jelas dan catatan tambahan
                            sudah menjelaskan detail yang kamu inginkan.
                        </p>
                    </div>
                </div>

            </aside>
        </div>

    </main>

    <footer class="konveksi-footer">
        <a href="dashboard_pelanggan.php">Konveksi FR</a>
        <span>Wujudkan idemu, ciptakan gayamu <b>♥</b></span>
    </footer>

    <script>
        const konveksiFileInput = document.getElementById('desain');
        const konveksiFileName = document.getElementById('konveksi-file-name');
        const konveksiQuantityInput = document.getElementById('jumlah');
        const konveksiQuantityText = document.getElementById('konveksi-quantity');
        const konveksiTotalText = document.getElementById('konveksi-total');

        konveksiFileInput.addEventListener('change', function () {
            konveksiFileName.textContent = this.files.length
                ? this.files[0].name
                : 'Pilih gambar desainmu';
        });

        function formatKonveksiRupiah(angka) {
            return 'Rp' + angka.toLocaleString('id-ID');
        }

        function updateKonveksiEstimate() {
            let jumlah = parseInt(konveksiQuantityInput.value, 10);

            if (!Number.isFinite(jumlah) || jumlah < 1) {
                jumlah = 1;
            }

            konveksiQuantityText.textContent = jumlah + ' pcs';
            konveksiTotalText.textContent = formatKonveksiRupiah(jumlah * 50000);
        }

        konveksiQuantityInput.addEventListener('input', updateKonveksiEstimate);
        updateKonveksiEstimate();
    </script>

</body>
</html>
