
<?php
session_start();
include "koneksi.php";

// CEK LOGIN ADMIN
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// AMBIL ID KATEGORI
$id_kategori = isset($_GET['id']) && is_numeric($_GET['id'])
    ? (int) $_GET['id']
    : 0;

if ($id_kategori <= 0) {
    header("Location: kategori.php");
    exit;
}

// AMBIL DATA KATEGORI
$query = mysqli_query(
    $conn,
    "SELECT * FROM kategori WHERE id_kategori = $id_kategori"
);

$kategori = mysqli_fetch_assoc($query);

if (!$kategori) {
    echo "<script>
        alert('Kategori tidak ditemukan!');
        window.location='kategori.php';
    </script>";
    exit;
}

// PROSES UPDATE
if (isset($_POST['update'])) {

    $nama_kategori = trim($_POST['nama_kategori'] ?? '');

    if ($nama_kategori === '') {
        $error = "Nama kategori tidak boleh kosong!";
    } else {

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE kategori
             SET nama_kategori = ?
             WHERE id_kategori = ?"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "si",
            $nama_kategori,
            $id_kategori
        );

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);

            echo "<script>
                alert('Kategori berhasil diperbarui!');
                window.location='kategori.php';
            </script>";
            exit;
        } else {
            $error = "Kategori gagal diperbarui!";
            mysqli_stmt_close($stmt);
        }

        // Muat ulang data jika update gagal
        $query = mysqli_query(
            $conn,
            "SELECT * FROM kategori WHERE id_kategori = $id_kategori"
        );

        $kategori = mysqli_fetch_assoc($query);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Kategori - Konveksi FR</title>

    <link rel="stylesheet" href="assets/css/admin.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="assets/css/edit.css?v=<?php echo time(); ?>">
</head>

<body>

<?php include "sidebar.php"; ?>

<main class="main edit-kategori-page">

    <div class="edit-kategori-header">

        <a href="kategori.php" class="edit-kategori-back">
            &larr; Kembali ke Data Kategori
        </a>

        <div class="edit-kategori-title">
            <div class="edit-kategori-title-icon">&#9998;</div>

            <div>
                <span class="edit-kategori-eyebrow">
                    MANAJEMEN KATEGORI
                </span>

                <h1>Edit Kategori</h1>

                <p>Perbarui informasi kategori produk Konveksi FR.</p>
            </div>
        </div>

    </div>

    <?php if (isset($error)) { ?>
        <div class="edit-kategori-alert">
            <span class="edit-kategori-alert-icon">!</span>
            <?= htmlspecialchars($error); ?>
        </div>
    <?php } ?>

    <section class="edit-kategori-card">

        <div class="edit-kategori-card-heading">

            <div>
                <span class="edit-kategori-section-label">
                    INFORMASI KATEGORI
                </span>

                <h2>Detail Kategori</h2>

                <p>
                    Ubah nama kategori sesuai kebutuhan.
                </p>
            </div>

            <span class="edit-kategori-id">
                ID #<?= (int) $kategori['id_kategori']; ?>
            </span>

        </div>

        <form method="POST">

            <div class="edit-kategori-form-group">

                <label for="nama_kategori">
                    Nama Kategori
                </label>

                <input
                    type="text"
                    id="nama_kategori"
                    name="nama_kategori"
                    value="<?= htmlspecialchars($kategori['nama_kategori']); ?>"
                    placeholder="Masukkan nama kategori"
                    required
                    maxlength="100"
                    autocomplete="off"
                >

                <small>
                    Gunakan nama yang jelas agar kategori mudah dikenali.
                </small>

            </div>

            <div class="edit-kategori-form-buttons">

                <a href="kategori.php" class="edit-kategori-cancel">
                    Batal
                </a>

                <button
                    type="submit"
                    name="update"
                    class="edit-kategori-save"
                >
                    <span>&#10003;</span>
                    Simpan Perubahan
                </button>

            </div>

        </form>

    </section>

    <div class="edit-kategori-footer">
        <span>Konveksi FR</span>
        <span>Pengelolaan Data Kategori</span>
    </div>

</main>

</body>
</html>
