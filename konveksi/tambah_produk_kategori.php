```php
<?php
session_start();
include "koneksi.php";

// CEK HAK AKSES ADMIN
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

mysqli_set_charset($conn, "utf8mb4");

$id_kategori = isset($_GET['id_kategori'])
    ? (int) $_GET['id_kategori']
    : (int) ($_POST['id_kategori'] ?? 0);

$error = "";
$nama_produk = "";
$harga = "";
$stok = "";

// AMBIL KATEGORI
$stmt = mysqli_prepare(
    $conn,
    "SELECT id_kategori, nama_kategori
     FROM kategori
     WHERE id_kategori = ?
     LIMIT 1"
);

mysqli_stmt_bind_param($stmt, "i", $id_kategori);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$kategori = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$kategori) {
    header("Location: kategori.php");
    exit;
}

// PROSES SIMPAN PRODUK
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nama_produk = trim($_POST["nama_produk"] ?? "");
    $harga_input = trim($_POST["harga"] ?? "");
    $stok_input = trim($_POST["stok"] ?? "");

    if ($nama_produk === "") {
        $error = "Nama produk wajib diisi!";
    } elseif (
        $harga_input === "" ||
        !is_numeric($harga_input) ||
        (float) $harga_input < 0
    ) {
        $error = "Harga harus berupa angka dan tidak boleh negatif!";
    } elseif (!ctype_digit($stok_input)) {
        $error = "Stok harus berupa bilangan bulat dan tidak boleh negatif!";
    } elseif (
        !isset($_FILES["gambar"]) ||
        $_FILES["gambar"]["error"] !== UPLOAD_ERR_OK
    ) {
        $error = "Silakan pilih gambar produk yang valid!";
    } else {

        $harga = (float) $harga_input;
        $stok = (int) $stok_input;

        $tmp = $_FILES["gambar"]["tmp_name"];
        $ukuran = (int) $_FILES["gambar"]["size"];
        $ekstensi = strtolower(
            pathinfo($_FILES["gambar"]["name"], PATHINFO_EXTENSION)
        );

        $ekstensi_diizinkan = ["jpg", "jpeg", "png", "webp"];

        if (!in_array($ekstensi, $ekstensi_diizinkan, true)) {
            $error = "Format gambar harus JPG, JPEG, PNG, atau WEBP.";
        } elseif ($ukuran <= 0 || $ukuran > 2 * 1024 * 1024) {
            $error = "Ukuran gambar harus lebih dari 0 dan maksimal 2 MB.";
        } elseif (@getimagesize($tmp) === false) {
            $error = "File yang dipilih bukan gambar yang valid.";
        } else {

            /*
             * LOKASI PENYIMPANAN GAMBAR
             * File PHP ini berada di folder utama project.
             * Gambar disimpan ke folder assets/img.
             */
            $folder = __DIR__ . DIRECTORY_SEPARATOR
                    . "assets" . DIRECTORY_SEPARATOR
                    . "img" . DIRECTORY_SEPARATOR;

            if (!is_dir($folder)) {
                if (!mkdir($folder, 0755, true) && !is_dir($folder)) {
                    $error = "Folder assets/img gagal dibuat.";
                }
            }

            if ($error === "" && !is_writable($folder)) {
                $error = "Folder assets/img tidak dapat ditulisi.";
            }

            if ($error === "") {

                // PASTIKAN FILE BENAR-BENAR GAMBAR
                $info_gambar = @getimagesize($tmp);
                $tipe_gambar = $info_gambar["mime"] ?? "";

                $tipe_diizinkan = [
                    "image/jpeg" => ["jpg", "jpeg"],
                    "image/png"  => ["png"],
                    "image/webp" => ["webp"]
                ];

                if (
                    !isset($tipe_diizinkan[$tipe_gambar]) ||
                    !in_array(
                        $ekstensi,
                        $tipe_diizinkan[$tipe_gambar],
                        true
                    )
                ) {
                    $error = "Jenis file gambar tidak sesuai dengan formatnya.";
                }
            }

            if ($error === "") {

                /*
                 * BUAT NAMA FILE OTOMATIS
                 * Contoh: produk_a81f2c....jpeg
                 */
                try {
                    $gambar = "produk_" . bin2hex(random_bytes(16))
                            . "." . $ekstensi;
                } catch (Exception $e) {
                    $error = "Gagal membuat nama file gambar.";
                }

                if ($error === "") {

                    $lokasi_gambar = $folder . $gambar;

                    // PINDAHKAN FILE KE assets/img
                    if (!move_uploaded_file($tmp, $lokasi_gambar)) {
                        $error = "Gambar gagal diunggah. Periksa folder assets/img.";
                    } else {

                        /*
                         * SIMPAN NAMA FILE YANG SAMA KE DATABASE
                         */
                        $stmt = mysqli_prepare(
                            $conn,
                            "INSERT INTO produk
                            (nama_produk, harga, stok, id_kategori, gambar)
                            VALUES (?, ?, ?, ?, ?)"
                        );

                        if (!$stmt) {
                            $error = "Query produk gagal disiapkan.";
                        } else {

                            mysqli_stmt_bind_param(
                                $stmt,
                                "sdiis",
                                $nama_produk,
                                $harga,
                                $stok,
                                $id_kategori,
                                $gambar
                            );

                            if (mysqli_stmt_execute($stmt)) {
                                mysqli_stmt_close($stmt);

                                header(
                                    "Location: lihat_kategori.php?id="
                                    . $id_kategori
                                );
                                exit;
                            } else {
                                $error = "Produk gagal disimpan: "
                                    . mysqli_stmt_error($stmt);

                                mysqli_stmt_close($stmt);
                            }
                        }

                        // HAPUS FILE JIKA PENYIMPANAN DATABASE GAGAL
                        if ($error !== "" && file_exists($lokasi_gambar)) {
                            unlink($lokasi_gambar);
                        }
                    }
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Tambah Produk Kategori | Konveksi FR</title>

    <link rel="stylesheet" href="assets/css/admin.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="assets/css/tambah.css?v=<?php echo time(); ?>">
</head>

<body>

<?php include "sidebar.php"; ?>

<div class="main tambah-kategori-produk-page">

    <div class="tambah-kategori-produk-header">

        <a href="lihat_kategori.php?id=<?= (int) $kategori['id_kategori']; ?>"
           class="tambah-kategori-produk-back">
            <span>←</span> Kembali ke Kategori
        </a>

        <div class="tambah-kategori-produk-title-row">
            <div class="tambah-kategori-produk-title-icon">✦</div>

            <div>
                <p class="tambah-kategori-produk-eyebrow">
                    MANAJEMEN KATEGORI
                </p>

                <h1>Tambah Produk</h1>

                <p class="tambah-kategori-produk-subtitle">
                    Tambahkan produk baru ke kategori pilihanmu.
                </p>
            </div>
        </div>
    </div>

    <div class="tambah-kategori-produk-card">

        <div class="tambah-kategori-produk-card-heading">
            <div class="tambah-kategori-produk-card-icon">＋</div>

            <div>
                <h2>Informasi Produk</h2>
                <p>Lengkapi informasi produk yang akan ditambahkan.</p>
            </div>
        </div>

        <div class="tambah-kategori-produk-card-body">

            <div class="tambah-kategori-produk-info">
                <div class="tambah-kategori-produk-info-icon">▤</div>

                <div>
                    <span>Kategori yang dipilih</span>
                    <strong>
                        <?= htmlspecialchars(
                            $kategori['nama_kategori'],
                            ENT_QUOTES,
                            'UTF-8'
                        ); ?>
                    </strong>
                </div>
            </div>

            <?php if ($error !== "") { ?>
                <div class="tambah-kategori-produk-alert">
                    <span>!</span>
                    <p><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            <?php } ?>

            <form
                method="POST"
                enctype="multipart/form-data"
                action="tambah_produk_kategori.php?id_kategori=<?= (int) $kategori['id_kategori']; ?>"
                class="tambah-kategori-produk-form"
            >

                <input
                    type="hidden"
                    name="id_kategori"
                    value="<?= (int) $kategori['id_kategori']; ?>"
                >

                <div class="tambah-kategori-produk-field">
                    <label for="nama_produk">
                        Nama Produk <span>*</span>
                    </label>

                    <input
                        type="text"
                        id="nama_produk"
                        name="nama_produk"
                        placeholder="Contoh: Kaos Cotton Combed"
                        value="<?= htmlspecialchars($nama_produk, ENT_QUOTES, 'UTF-8'); ?>"
                        maxlength="150"
                        required
                    >
                </div>

                <div class="tambah-kategori-produk-form-grid">

                    <div class="tambah-kategori-produk-field">
                        <label for="harga">
                            Harga Produk <span>*</span>
                        </label>

                        <div class="tambah-kategori-produk-prefix">
                            <span>Rp</span>

                            <input
                                type="number"
                                id="harga"
                                name="harga"
                                placeholder="75000"
                                min="0"
                                step="1"
                                value="<?= htmlspecialchars((string) $harga, ENT_QUOTES, 'UTF-8'); ?>"
                                required
                            >
                        </div>
                    </div>

                    <div class="tambah-kategori-produk-field">
                        <label for="stok">
                            Stok Produk <span>*</span>
                        </label>

                        <div class="tambah-kategori-produk-suffix">
                            <input
                                type="number"
                                id="stok"
                                name="stok"
                                placeholder="20"
                                min="0"
                                step="1"
                                value="<?= htmlspecialchars((string) $stok, ENT_QUOTES, 'UTF-8'); ?>"
                                required
                            >

                            <span>pcs</span>
                        </div>
                    </div>

                </div>

                <div class="tambah-kategori-produk-field">
                    <label for="gambar">
                        Gambar Produk <span>*</span>
                    </label>

                    <input
                        type="file"
                        id="gambar"
                        name="gambar"
                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                        required
                    >

                    <small>Format JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB.</small>
                </div>

                <div class="tambah-kategori-produk-form-footer">

                    <p><span>*</span> Wajib diisi</p>

                    <div class="tambah-kategori-produk-actions">

                        <a
                            href="lihat_kategori.php?id=<?= (int) $kategori['id_kategori']; ?>"
                            class="tambah-kategori-produk-cancel"
                        >
                            Batal
                        </a>

                        <button
                            type="submit"
                            class="tambah-kategori-produk-save"
                        >
                            ✓ Simpan Produk
                        </button>

                    </div>
                </div>

            </form>

        </div>
    </div>

    <div class="tambah-kategori-produk-footer">
        <span>Konveksi FR</span> · Manajemen Produk
    </div>

</div>

</body>
</html>
```