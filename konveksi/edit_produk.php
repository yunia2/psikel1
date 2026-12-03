
<?php
session_start();
include "koneksi.php";

// CEK LOGIN ADMIN
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// CEK ID PRODUK
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: data_produk.php");
    exit;
}

$id = (int) $_GET['id'];

// AMBIL DATA PRODUK
$data = mysqli_query($conn, "SELECT * FROM produk WHERE id_produk = $id");
$p = mysqli_fetch_assoc($data);

if (!$p) {
    header("Location: data_produk.php");
    exit;
}

// AMBIL DATA KATEGORI
$kategori = mysqli_query($conn, "SELECT * FROM kategori");

// SIMPAN PERUBAHAN
if (isset($_POST['simpan'])) {

    $nama = mysqli_real_escape_string($conn, $_POST['nama_produk']);
    $harga = (float) $_POST['harga'];
    $stok = (int) $_POST['stok'];
    $id_kategori = (int) $_POST['id_kategori'];

    // VALIDASI GAMBAR BARU
    if (
        isset($_FILES['gambar']) &&
        $_FILES['gambar']['error'] !== UPLOAD_ERR_NO_FILE
    ) {
        if ($_FILES['gambar']['error'] !== UPLOAD_ERR_OK) {
            $error = "Gambar gagal diunggah. Silakan coba lagi.";
        } else {
            $ekstensi = strtolower(
                pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION)
            );

            $ekstensi_valid = ['jpg', 'jpeg', 'png', 'webp'];

            if (!in_array($ekstensi, $ekstensi_valid, true)) {
                $error = "Format gambar harus JPG, JPEG, PNG, atau WEBP.";
            } else {
                $folder = "assets/img/produk/";

                if (!is_dir($folder)) {
                    mkdir($folder, 0755, true);
                }

                $gambar = uniqid('produk_', true) . '.' . $ekstensi;
                $tujuan = $folder . $gambar;

                if (move_uploaded_file($_FILES['gambar']['tmp_name'], $tujuan)) {

                    $stmt = mysqli_prepare(
                        $conn,
                        "UPDATE produk
                         SET nama_produk = ?, harga = ?, stok = ?,
                             id_kategori = ?, gambar = ?
                         WHERE id_produk = ?"
                    );

                    mysqli_stmt_bind_param(
                        $stmt,
                        "sd iisi",
                        $nama,
                        $harga,
                        $stok,
                        $id_kategori,
                        $gambar,
                        $id
                    );

                    // Bind parameter menggunakan tipe yang sesuai.
                    mysqli_stmt_close($stmt);

                    $stmt = mysqli_prepare(
                        $conn,
                        "UPDATE produk
                         SET nama_produk = ?, harga = ?, stok = ?,
                             id_kategori = ?, gambar = ?
                         WHERE id_produk = ?"
                    );

                    mysqli_stmt_bind_param(
                        $stmt,
                        "sdiisi",
                        $nama,
                        $harga,
                        $stok,
                        $id_kategori,
                        $gambar,
                        $id
                    );

                    if (mysqli_stmt_execute($stmt)) {
                        mysqli_stmt_close($stmt);
                        header("Location: data_produk.php");
                        exit;
                    } else {
                        $error = "Gagal menyimpan perubahan produk.";
                        mysqli_stmt_close($stmt);
                    }
                } else {
                    $error = "Gambar gagal disimpan ke folder produk.";
                }
            }
        }
    } else {
        // JIKA TIDAK MENGGANTI GAMBAR
        $stmt = mysqli_prepare(
            $conn,
            "UPDATE produk
             SET nama_produk = ?, harga = ?, stok = ?, id_kategori = ?
             WHERE id_produk = ?"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "sdiii",
            $nama,
            $harga,
            $stok,
            $id_kategori,
            $id
        );

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            header("Location: data_produk.php");
            exit;
        } else {
            $error = "Gagal menyimpan perubahan produk.";
            mysqli_stmt_close($stmt);
        }
    }

    // Muat ulang data produk setelah proses gagal
    $data = mysqli_query($conn, "SELECT * FROM produk WHERE id_produk = $id");
    $p = mysqli_fetch_assoc($data);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Produk - Konveksi FR</title>

    <link rel="stylesheet" href="assets/css/admin.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="assets/css/edit.css?v=<?php echo time(); ?>">
</head>

<body>

<?php include "sidebar.php"; ?>

<main class="main edit-page">

    <div class="edit-header">
        <a href="data_produk.php" class="edit-back">
            &larr; Kembali ke Data Produk
        </a>

        <div class="edit-title">
            <div class="edit-title-icon">&#9998;</div>
            <div>
                <span class="edit-eyebrow">MANAJEMEN PRODUK</span>
                <h1>Edit Produk</h1>
                <p>Perbarui informasi produk Konveksi FR.</p>
            </div>
        </div>
    </div>

    <?php if (isset($error)) { ?>
        <div class="edit-alert">
            <?= htmlspecialchars($error); ?>
        </div>
    <?php } ?>

    <section class="edit-card">

        <div class="edit-card-heading">
            <div>
                <span class="edit-section-label">INFORMASI PRODUK</span>
                <h2>Detail Produk</h2>
                <p>Pastikan informasi produk sudah benar sebelum disimpan.</p>
            </div>

            <span class="edit-id">
                ID #<?= (int) $p['id_produk']; ?>
            </span>
        </div>

        <form method="post" enctype="multipart/form-data">

            <div class="edit-form-grid">

                <div class="edit-field edit-field-full">
                    <label for="nama_produk">Nama Produk</label>
                    <input
                        type="text"
                        id="nama_produk"
                        name="nama_produk"
                        value="<?= htmlspecialchars($p['nama_produk']); ?>"
                        placeholder="Masukkan nama produk"
                        required
                    >
                </div>

                <div class="edit-field">
                    <label for="id_kategori">Kategori Produk</label>
                    <select id="id_kategori" name="id_kategori" required>
                        <?php while ($k = mysqli_fetch_assoc($kategori)) { ?>
                            <option
                                value="<?= (int) $k['id_kategori']; ?>"
                                <?= ((int) $p['id_kategori'] === (int) $k['id_kategori']) ? 'selected' : ''; ?>
                            >
                                <?= htmlspecialchars($k['nama_kategori']); ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>

                <div class="edit-field">
                    <label for="harga">Harga Produk (Rp)</label>
                    <input
                        type="number"
                        id="harga"
                        name="harga"
                        value="<?= htmlspecialchars((string) $p['harga']); ?>"
                        min="0"
                        step="1"
                        placeholder="Masukkan harga"
                        required
                    >
                </div>

                <div class="edit-field">
                    <label for="stok">Stok Produk</label>
                    <input
                        type="number"
                        id="stok"
                        name="stok"
                        value="<?= htmlspecialchars((string) $p['stok']); ?>"
                        min="0"
                        step="1"
                        placeholder="Masukkan jumlah stok"
                        required
                    >
                </div>

                <div class="edit-field edit-field-full">
                    <label>Gambar Produk Saat Ini</label>

                    <div class="edit-image-box">
                        <?php
                        $gambar_lama = !empty($p['gambar'])
                            ? 'assets/img/' . basename($p['gambar'])
                            : '';
                        ?>

                        <?php if ($gambar_lama !== '' && file_exists($gambar_lama)) { ?>
                            <img
                                src="<?= htmlspecialchars($gambar_lama); ?>"
                                alt="Gambar <?= htmlspecialchars($p['nama_produk']); ?>"
                                class="edit-product-image"
                            >
                        <?php } else { ?>
                            <div class="edit-no-image">
                                Gambar tidak tersedia
                            </div>
                        <?php } ?>

                        <div class="edit-image-description">
                            <strong>Ganti gambar produk</strong>
                            <p>Pilih gambar baru jika ingin memperbarui foto produk.</p>
                            <span>Format: JPG, JPEG, PNG, atau WEBP.</span>
                        </div>
                    </div>

                    <input
                        type="file"
                        id="gambar"
                        name="gambar"
                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                        class="edit-file-input"
                    >
                </div>

            </div>

            <div class="edit-form-actions">
                <a href="data_produk.php" class="edit-cancel-btn">
                    Batal
                </a>

                <button type="submit" name="simpan" class="edit-save-btn">
                    Simpan Perubahan
                </button>
            </div>

        </form>

    </section>

    <div class="edit-footer">
        <span>Konveksi FR</span>
        <span>Pengelolaan Data Produk</span>
    </div>

</main>

</body>
</html>
