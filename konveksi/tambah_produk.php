
<?php
session_start();
include "koneksi.php";

// Cek hak akses admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// Ambil data kategori
$kategori = mysqli_query($conn, "SELECT * FROM kategori");

$error = "";
$nama_produk = "";
$deskripsi = "";
$harga = "";
$stok = "";
$id_kategori = "";

if (isset($_POST['simpan'])) {
    $nama_produk = trim($_POST['nama_produk']);
    $deskripsi = trim($_POST['deskripsi']);
    $harga = $_POST['harga'];
    $stok = $_POST['stok'];
    $id_kategori = $_POST['id_kategori'];

    // Validasi input
    if (
        $nama_produk === "" ||
        $harga === "" ||
        $stok === "" ||
        $id_kategori === ""
    ) {
        $error = "Semua kolom wajib diisi.";
    } elseif (!is_numeric($harga) || $harga < 0) {
        $error = "Harga produk harus berupa angka yang valid.";
    } elseif (!ctype_digit((string)$stok)) {
        $error = "Stok harus berupa bilangan bulat nol atau lebih.";
    } elseif (!isset($_FILES['gambar']) || $_FILES['gambar']['error'] !== UPLOAD_ERR_OK) {
        $error = "Silakan pilih gambar produk.";
    } else {
        // Validasi gambar
        $tmp = $_FILES['gambar']['tmp_name'];
        $nama_file = $_FILES['gambar']['name'];
        $ukuran_file = $_FILES['gambar']['size'];
        $ekstensi = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));
        $ekstensi_diizinkan = ['jpg', 'jpeg', 'png', 'webp'];

        if (!in_array($ekstensi, $ekstensi_diizinkan)) {
            $error = "Format gambar harus JPG, JPEG, PNG, atau WEBP.";
        } elseif ($ukuran_file > 2 * 1024 * 1024) {
            $error = "Ukuran gambar maksimal 2 MB.";
        } else {
            // Pastikan folder upload tersedia
            $folder = "assets/img/";

            if (!is_dir($folder)) {
                mkdir($folder, 0755, true);
            }

            // Nama file unik agar tidak menimpa gambar lain
            $gambar = uniqid('produk_', true) . '.' . $ekstensi;
            $lokasi_gambar = $folder . $gambar;

            if (move_uploaded_file($tmp, $lokasi_gambar)) {
                // Simpan data produk
                // Catatan: kolom deskripsi harus tersedia di tabel produk.
                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO produk
                    (nama_produk, deskripsi, harga, stok, id_kategori, gambar)
                    VALUES (?, ?, ?, ?, ?, ?)"
                );

                if ($stmt) {
                    mysqli_stmt_bind_param(
    $stmt,
    "ssdiis",
    $nama_produk,
    $deskripsi,
    $harga,
    $stok,
    $id_kategori,
    $gambar
);

                    if (mysqli_stmt_execute($stmt)) {
                        mysqli_stmt_close($stmt);
                        header("Location: data_produk.php?status=berhasil");
                        exit;
                    } else {
                        $error = "Produk gagal disimpan. Periksa struktur tabel produk.";
                        mysqli_stmt_close($stmt);
                        if (file_exists($lokasi_gambar)) {
                            unlink($lokasi_gambar);
                        }
                    }
                } else {
                    $error = "Query produk gagal disiapkan. Periksa kolom tabel produk.";
                    if (file_exists($lokasi_gambar)) {
                        unlink($lokasi_gambar);
                    }
                }
            } else {
                $error = "Gambar gagal diunggah. Periksa folder assets/img.";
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
    <title>Tambah Produk | Konveksi FR</title>

    <link rel="stylesheet" href="assets/css/admin.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="assets/css/tambah.css?v=<?php echo time(); ?>">
</head>
<body>

<?php include "sidebar.php"; ?>

<div class="main tambah-produk-page">

    <div class="tambah-produk-header">
        <div class="tambah-produk-heading">
            <a href="data_produk.php" class="tambah-produk-back">
                <span>&larr;</span> Kembali ke Data Produk
            </a>

            <div class="tambah-produk-title-row">
                <div class="tambah-produk-title-icon">✦</div>
                <div>
                    <p class="tambah-produk-eyebrow">MANAJEMEN PRODUK</p>
                    <h1>Tambah Produk</h1>
                    <p class="tambah-produk-subtitle">
                        Tambahkan produk baru ke katalog Konveksi FR.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <?php if ($error !== "") { ?>
        <div class="tambah-produk-alert">
            <span>!</span>
            <p><?= htmlspecialchars($error); ?></p>
        </div>
    <?php } ?>

    <div class="tambah-produk-card">

        <div class="tambah-produk-card-heading">
            <div class="tambah-produk-card-icon">＋</div>
            <div>
                <h2>Informasi Produk</h2>
                <p>Lengkapi informasi produk yang ingin ditambahkan.</p>
            </div>
        </div>

        <form method="post" enctype="multipart/form-data" class="tambah-produk-form">

            <div class="tambah-produk-form-grid">

                <div class="tambah-produk-field tambah-produk-field-full">
                    <label for="nama_produk">Nama Produk <span>*</span></label>
                    <input
                        type="text"
                        id="nama_produk"
                        name="nama_produk"
                        placeholder="Masukkan nama produk"
                        value="<?= htmlspecialchars($nama_produk); ?>"
                        required
                    >
                </div>

                <div class="tambah-produk-field tambah-produk-field-full">
                    <label for="deskripsi">Deskripsi Produk</label>
                    <textarea
                        id="deskripsi"
                        name="deskripsi"
                        rows="4"
                        placeholder="Jelaskan detail atau informasi produk"
                    ><?= htmlspecialchars($deskripsi); ?></textarea>
                    <small>Isi deskripsi singkat mengenai produk.</small>
                </div>

                <div class="tambah-produk-field tambah-produk-field-full">
                    <label for="id_kategori">Kategori Produk <span>*</span></label>
                    <select id="id_kategori" name="id_kategori" required>
                        <option value="">-- Pilih Kategori --</option>

                        <?php while ($k = mysqli_fetch_assoc($kategori)) { ?>
                            <option
                                value="<?= $k['id_kategori']; ?>"
                                <?= (string)$id_kategori === (string)$k['id_kategori'] ? 'selected' : ''; ?>
                            >
                                <?= htmlspecialchars($k['nama_kategori']); ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>

                <div class="tambah-produk-field">
                    <label for="harga">Harga Produk <span>*</span></label>
                    <div class="tambah-produk-input-prefix">
                        <span>Rp</span>
                        <input
                            type="number"
                            id="harga"
                            name="harga"
                            min="0"
                            step="1"
                            placeholder="Contoh: 65000"
                            value="<?= htmlspecialchars($harga); ?>"
                            required
                        >
                    </div>
                </div>

                <div class="tambah-produk-field">
                    <label for="stok">Stok Produk <span>*</span></label>
                    <div class="tambah-produk-input-suffix">
                        <input
                            type="number"
                            id="stok"
                            name="stok"
                            min="0"
                            step="1"
                            placeholder="Jumlah stok"
                            value="<?= htmlspecialchars($stok); ?>"
                            required
                        >
                        <span>pcs</span>
                    </div>
                </div>

                <div class="tambah-produk-field tambah-produk-field-full">
                    <label for="gambar">Gambar Produk <span>*</span></label>
                    <div class="tambah-produk-upload">
                        <div class="tambah-produk-upload-icon">↑</div>
                        <div class="tambah-produk-upload-text">
                            <strong>Pilih gambar produk</strong>
                            <p>Format JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB.</p>
                        </div>
                        <input
                            type="file"
                            id="gambar"
                            name="gambar"
                            accept=".jpg,.jpeg,.png,.webp"
                            required
                        >
                    </div>
                </div>

            </div>

            <div class="tambah-produk-form-footer">
                <p><span>*</span> Wajib diisi</p>

                <div class="tambah-produk-actions">
                    <a href="data_produk.php" class="tambah-produk-cancel">
                        Batal
                    </a>
                    <button type="submit" name="simpan" class="tambah-produk-save">
                        <span>＋</span> Simpan Produk
                    </button>
                </div>
            </div>

        </form>
    </div>

    <div class="tambah-produk-footer">
        <span>Konveksi FR</span> · Manajemen Produk
    </div>

</div>

</body>
</html>
