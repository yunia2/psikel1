
<?php
session_start();
include "koneksi.php";

if (!isset($_SESSION['username'])) {
    header("Location: auth.php");
    exit;
}

$error = "";

if (isset($_POST['pesan'])) {

    // 1. DATA PELANGGAN
    $id_user = (int) ($_SESSION['id_user'] ?? 0);

    $stmtPelanggan = mysqli_prepare(
        $conn,
        "SELECT id_pelanggan FROM pelanggan WHERE id_user = ?"
    );

    mysqli_stmt_bind_param($stmtPelanggan, "i", $id_user);
    mysqli_stmt_execute($stmtPelanggan);
    $qPelanggan = mysqli_stmt_get_result($stmtPelanggan);
    $dPelanggan = mysqli_fetch_assoc($qPelanggan);
    mysqli_stmt_close($stmtPelanggan);

    if (!$dPelanggan) {
        die("Data pelanggan tidak ditemukan. Periksa akun pelanggan kamu.");
    }

    $id_pelanggan = (int) $dPelanggan['id_pelanggan'];

    // 2. DATA FORM
    $nama = trim($_POST['nama'] ?? '');
    $jenis = $_POST['jenis'] ?? '';
    $ukuran = $_POST['ukuran'] ?? '';
    $warna = trim($_POST['warna'] ?? '');
    $jumlah = filter_var($_POST['jumlah'] ?? '', FILTER_VALIDATE_INT);
    $bahan = $_POST['bahan'] ?? '';
    $catatan = trim($_POST['catatan'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');

    $jenisDiizinkan = ['Kaos', 'Hoodie', 'Jaket'];
    $ukuranDiizinkan = ['S', 'M', 'L', 'XL', 'XXL'];
    $bahanDiizinkan = ['Combed 30s', 'Combed 24s', 'Fleece', 'Drill'];

    if (
        $nama === '' ||
        $alamat === '' ||
        $warna === '' ||
        $jumlah === false ||
        $jumlah === null ||
        $jumlah < 1 ||
        !in_array($jenis, $jenisDiizinkan, true) ||
        !in_array($ukuran, $ukuranDiizinkan, true) ||
        !in_array($bahan, $bahanDiizinkan, true)
    ) {
        die("Data pesanan tidak valid. Silakan periksa kembali form.");
    }

    // 3. VALIDASI FILE DESAIN
    if (
        !isset($_FILES['desain']) ||
        $_FILES['desain']['error'] !== UPLOAD_ERR_OK
    ) {
        die("Silakan upload desain baju terlebih dahulu.");
    }

    $tmp = $_FILES['desain']['tmp_name'];
    $ukuran_file = $_FILES['desain']['size'];

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $tipe_file = finfo_file($finfo, $tmp);
    finfo_close($finfo);

    $tipeDiizinkan = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];

    if (!isset($tipeDiizinkan[$tipe_file])) {
        die("Desain harus berupa gambar JPG, PNG, atau WEBP.");
    }

    if ($ukuran_file > 2 * 1024 * 1024) {
        die("Ukuran desain maksimal 2 MB.");
    }

    // 4. SIMPAN DESAIN
    $folder = "assets/img/custom/";

    if (!is_dir($folder) && !mkdir($folder, 0755, true)) {
        die("Folder penyimpanan desain tidak dapat dibuat.");
    }

    $desain = 'custom_' . bin2hex(random_bytes(8))
        . '.' . $tipeDiizinkan[$tipe_file];

    if (!move_uploaded_file($tmp, $folder . $desain)) {
        die("Gagal mengupload desain.");
    }

    // 5. HITUNG HARGA DAN DISKON
    $tanggal = date("Y-m-d");
    $harga_satuan = 65000;
    $total = $jumlah * $harga_satuan;

    $stmtDiskon = mysqli_prepare($conn, "
        SELECT COUNT(*) AS total_jahit
        FROM pesanan
        WHERE id_pelanggan = ?
          AND status = 'Selesai'
          AND jenis_pesanan IN ('custom', 'konveksi')
    ");

    if (!$stmtDiskon) {
        unlink($folder . $desain);
        die("Gagal memeriksa diskon.");
    }

    mysqli_stmt_bind_param($stmtDiskon, "i", $id_pelanggan);
    mysqli_stmt_execute($stmtDiskon);
    $qDiskon = mysqli_stmt_get_result($stmtDiskon);
    $dDiskon = mysqli_fetch_assoc($qDiskon);
    mysqli_stmt_close($stmtDiskon);

    if ((int) ($dDiskon['total_jahit'] ?? 0) >= 5) {
        $diskon = $total * 20 / 100;
        $total -= $diskon;
    }

    // 6. SIMPAN PESANAN DAN DETAIL CUSTOM
    mysqli_begin_transaction($conn);

    try {
        $stmt = mysqli_prepare($conn, "
            INSERT INTO pesanan (
                id_pelanggan,
                jenis_pesanan,
                tanggal_pesanan,
                total,
                status
            ) VALUES (?, 'custom', ?, ?, 'Menunggu Konfirmasi')
        ");

        if (!$stmt) {
            throw new Exception(mysqli_error($conn));
        }

        mysqli_stmt_bind_param(
            $stmt,
            "isi",
            $id_pelanggan,
            $tanggal,
            $total
        );

        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception(mysqli_stmt_error($stmt));
        }

        $id_pesanan = mysqli_insert_id($conn);
        mysqli_stmt_close($stmt);

        $stmtCustom = mysqli_prepare($conn, "
            INSERT INTO custom_order (
                id_pesanan,
                id_user,
                nama_pemesan,
                jenis_pakaian,
                ukuran,
                warna,
                jumlah,
                bahan,
                desain,
                catatan,
                status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Menunggu Konfirmasi')
        ");

        if (!$stmtCustom) {
            throw new Exception(mysqli_error($conn));
        }

        mysqli_stmt_bind_param(
            $stmtCustom,
            "iissssisss",
            $id_pesanan,
            $id_user,
            $nama,
            $jenis,
            $ukuran,
            $warna,
            $jumlah,
            $bahan,
            $desain,
            $catatan
        );

        if (!mysqli_stmt_execute($stmtCustom)) {
            throw new Exception(mysqli_stmt_error($stmtCustom));
        }

        mysqli_stmt_close($stmtCustom);

        mysqli_commit($conn);

        header(
            "Location: pembayaran.php?id=" .
            urlencode((string) $id_pesanan)
        );
        exit;

    } catch (Throwable $e) {
        mysqli_rollback($conn);

        if (file_exists($folder . $desain)) {
            unlink($folder . $desain);
        }

        error_log("Gagal menyimpan pesanan custom: " . $e->getMessage());

        die(
            "Pesanan gagal disimpan. Silakan periksa struktur tabel " .
            "pesanan dan custom_order, lalu coba kembali."
        );
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Custom Baju | Konveksi FR</title>

    <link rel="stylesheet" href="assets/css/custom.css?v=<?php echo time(); ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
</head>

<body class="custom-body">

    <header class="custom-navbar">
        <a href="dashboard_pelanggan.php" class="custom-brand">
            <span class="custom-brand-icon">FR</span>
            <span class="custom-brand-text">
                <strong>Konveksi FR</strong>
                <small>Wear Your Story</small>
            </span>
        </a>

        <a href="pilih_layanan.php" class="custom-back">
            <span>←</span> Pilih Layanan
        </a>
    </header>

    <main class="custom-main">

        <section class="custom-heading">
            <span class="custom-eyebrow">
                <span class="custom-eyebrow-dot"></span>
                CREATE SOMETHING UNIQUE
            </span>

            <h1>Wujudkan Desain<br><span>Impianmu.</span></h1>

            <p>
                Buat pakaian sesuai gayamu sendiri. Lengkapi detail pesanan,
                unggah desain, dan biarkan kami membantu mewujudkannya.
            </p>
        </section>

        <div class="custom-layout">

            <!-- FORM PESANAN -->
            <section class="custom-form-card">

                <div class="custom-form-heading">
                    <div class="custom-heading-icon">✦</div>
                    <div>
                        <h2>Detail Pesanan</h2>
                        <p>Isi informasi pakaian yang ingin kamu buat.</p>
                    </div>
                </div>

                <form method="post" enctype="multipart/form-data" class="custom-form">

                    <div class="custom-section-title">
                        <span>01</span>
                        Informasi Pemesan
                    </div>

                    <div class="custom-field">
                        <label for="nama">Nama Pemesan <span>*</span></label>
                        <input
                            type="text"
                            id="nama"
                            name="nama"
                            placeholder="Masukkan nama lengkap"
                            maxlength="100"
                            required
                        >
                    </div>

                    <div class="custom-divider"></div>

                    <div class="custom-section-title">
                        <span>02</span>
                        Spesifikasi Pakaian
                    </div>

                    <div class="custom-field-grid">
                        <div class="custom-field">
                            <label for="jenis">Jenis Pakaian <span>*</span></label>
                            <select id="jenis" name="jenis" required>
                                <option value="Kaos">Kaos</option>
                                <option value="Hoodie">Hoodie</option>
                                <option value="Jaket">Jaket</option>
                            </select>
                        </div>

                        <div class="custom-field">
                            <label for="ukuran">Ukuran <span>*</span></label>
                            <select id="ukuran" name="ukuran" required>
                                <option value="S">S</option>
                                <option value="M">M</option>
                                <option value="L">L</option>
                                <option value="XL">XL</option>
                                <option value="XXL">XXL</option>
                            </select>
                        </div>

                        <div class="custom-field">
                            <label for="warna">Warna Pakaian <span>*</span></label>
                            <input
                                type="text"
                                id="warna"
                                name="warna"
                                placeholder="Contoh: Hitam"
                                maxlength="50"
                                required
                            >
                        </div>

                        <div class="custom-field">
                            <label for="jumlah">Jumlah Pesanan <span>*</span></label>
                            <div class="custom-input-suffix">
                                <input
                                    type="number"
                                    id="jumlah"
                                    name="jumlah"
                                    min="1"
                                    value="1"
                                    required
                                >
                                <span>pcs</span>
                            </div>
                        </div>

                        <div class="custom-field custom-field-full">
                            <label for="bahan">Pilihan Bahan <span>*</span></label>
                            <select id="bahan" name="bahan" required>
                                <option value="Combed 30s">Cotton Combed 30s</option>
                                <option value="Combed 24s">Cotton Combed 24s</option>
                                <option value="Fleece">Fleece</option>
                                <option value="Drill">Drill</option>
                            </select>
                        </div>
                    </div>

                    <div class="custom-divider"></div>

                    <div class="custom-section-title">
                        <span>03</span>
                        Desain dan Catatan
                    </div>

                    <div class="custom-field">
                        <label for="desain">Unggah Desain <span>*</span></label>

                        <label for="desain" class="custom-upload-box">
                            <span class="custom-upload-icon">↑</span>
                            <span class="custom-upload-copy">
                                <strong id="custom-file-name">Pilih gambar desainmu</strong>
                                <small>Format JPG, PNG, atau WEBP · Maksimal 2 MB</small>
                            </span>
                            <span class="custom-upload-action">Pilih File</span>
                        </label>

                        <input
                            type="file"
                            id="desain"
                            name="desain"
                            class="custom-file-input"
                            accept="image/jpeg,image/png,image/webp"
                            required
                        >
                    </div>

                    <div class="custom-field">
                        <label for="catatan">Catatan Tambahan</label>
                        <textarea
                            id="catatan"
                            name="catatan"
                            rows="3"
                            placeholder="Misalnya: letak logo di bagian dada kiri..."
                            maxlength="1000"
                        ></textarea>
                    </div>

                    <div class="custom-field">
                        <label for="alamat">Alamat Lengkap <span>*</span></label>
                        <textarea
                            id="alamat"
                            name="alamat"
                            rows="3"
                            placeholder="Masukkan alamat pengiriman lengkap"
                            maxlength="500"
                            required
                        ></textarea>
                    </div>

                    <div class="custom-submit-area">
                        <p><span>*</span> Wajib diisi sebelum melanjutkan.</p>

                        <button type="submit" name="pesan" class="custom-submit">
                            <span>Pesan Sekarang</span>
                            <span class="custom-submit-arrow">↗</span>
                        </button>
                    </div>

                </form>
            </section>

            <!-- RINGKASAN -->
            <aside class="custom-sidebar">

                <div class="custom-preview-card">
                    <div class="custom-preview-top">
                        <span class="custom-preview-label">YOUR DESIGN JOURNEY</span>
                        <span class="custom-preview-star">✳</span>
                    </div>

                    <div class="custom-preview-art">
                        <div class="custom-preview-circle"></div>
                        <div class="custom-shirt-icon">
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
                        <span class="custom-art-sparkle custom-art-sparkle-one">✦</span>
                        <span class="custom-art-sparkle custom-art-sparkle-two">✧</span>
                    </div>

                    <h3>Made just for you.</h3>
                    <p>Setiap detail dimulai dari ide kreatifmu.</p>

                    <div class="custom-preview-divider"></div>

                    <div class="custom-price-row">
                        <span>Harga dasar per pcs</span>
                        <strong>Rp65.000</strong>
                    </div>

                    <div class="custom-price-row">
                        <span>Jumlah</span>
                        <strong id="custom-quantity">1 pcs</strong>
                    </div>

                    <div class="custom-estimate">
                        <span>Estimasi total</span>
                        <strong id="custom-total">Rp65.000</strong>
                    </div>

                    <p class="custom-price-note">
                        * Estimasi berdasarkan harga dasar. Diskon pelanggan
                        yang memenuhi syarat dihitung otomatis saat pesanan diproses.
                    </p>
                </div>

                <div class="custom-info-card">
                    <div class="custom-info-icon">♡</div>
                    <div>
                        <h3>Tips untuk desainmu</h3>
                        <p>
                            Gunakan gambar yang jelas dan pastikan detail desain
                            terlihat agar tim kami lebih mudah memahami pesananmu.
                        </p>
                    </div>
                </div>

                <div class="custom-info-card custom-info-card-soft">
                    <div class="custom-info-icon">✓</div>
                    <div>
                        <h3>Periksa sebelum memesan</h3>
                        <p>
                            Pastikan ukuran, warna, jumlah, bahan, dan alamat
                            pengiriman sudah sesuai.
                        </p>
                    </div>
                </div>

            </aside>
        </div>

    </main>

    <footer class="custom-footer">
        <a href="dashboard_pelanggan.php">Konveksi FR</a>
        <span>Wujudkan idemu, ciptakan gayamu <b>♥</b></span>
    </footer>

    <script>
        const fileInput = document.getElementById('desain');
        const fileName = document.getElementById('custom-file-name');
        const quantityInput = document.getElementById('jumlah');
        const quantityText = document.getElementById('custom-quantity');
        const totalText = document.getElementById('custom-total');

        fileInput.addEventListener('change', function () {
            if (this.files.length > 0) {
                fileName.textContent = this.files[0].name;
            } else {
                fileName.textContent = 'Pilih gambar desainmu';
            }
        });

        function formatRupiah(angka) {
            return 'Rp' + angka.toLocaleString('id-ID');
        }

        function updateEstimate() {
            let jumlah = parseInt(quantityInput.value, 10);

            if (!Number.isFinite(jumlah) || jumlah < 1) {
                jumlah = 1;
            }

            quantityText.textContent = jumlah + (jumlah === 1 ? ' pcs' : ' pcs');
            totalText.textContent = formatRupiah(jumlah * 65000);
        }

        quantityInput.addEventListener('input', updateEstimate);
        updateEstimate();
    </script>

</body>
</html>
