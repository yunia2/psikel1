
<?php
session_start();
include "koneksi.php";

// CEK LOGIN ADMIN
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$error = "";
$nama_kategori = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nama_kategori = trim($_POST["nama_kategori"] ?? "");

    if ($nama_kategori === "") {
        $error = "Nama kategori wajib diisi!";
    } else {

        // CEK KATEGORI DUPLIKAT
        $stmt = mysqli_prepare(
            $conn,
            "SELECT id_kategori
             FROM kategori
             WHERE nama_kategori = ?
             LIMIT 1"
        );

        mysqli_stmt_bind_param($stmt, "s", $nama_kategori);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);

        $kategori_ada = mysqli_stmt_num_rows($stmt) > 0;
        mysqli_stmt_close($stmt);

        if ($kategori_ada) {
            $error = "Kategori tersebut sudah tersedia!";
        } else {

            // SIMPAN KATEGORI BARU
            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO kategori (nama_kategori) VALUES (?)"
            );

            mysqli_stmt_bind_param($stmt, "s", $nama_kategori);

            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);

                header("Location: kategori.php?status=berhasil");
                exit;
            } else {
                $error = "Gagal menambahkan kategori. Silakan coba lagi.";
                mysqli_stmt_close($stmt);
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

    <title>Tambah Kategori - Konveksi FR</title>

    <link rel="stylesheet" href="assets/css/admin.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="assets/css/tambah.css?v=<?php echo time(); ?>">
</head>

<body>

<?php include "sidebar.php"; ?>

<main class="main tambah-kategori-page">

    <!-- HEADER -->
    <div class="tambah-kategori-header">

        <a href="kategori.php" class="tambah-kategori-back">
            &larr; Kembali ke Data Kategori
        </a>

        <div class="tambah-kategori-title">

            <div class="tambah-kategori-title-icon">
                &#43;
            </div>

            <div>
                <span class="tambah-kategori-eyebrow">
                    MANAJEMEN KATEGORI
                </span>

                <h1>Tambah Kategori</h1>

                <p>Tambahkan kategori baru untuk produk Konveksi FR.</p>
            </div>

        </div>

    </div>

    <!-- PESAN ERROR -->
    <?php if ($error !== "") { ?>
        <div class="tambah-kategori-alert">
            <span class="tambah-kategori-alert-icon">!</span>

            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php } ?>

    <!-- FORM CARD -->
    <section class="tambah-kategori-card">

        <div class="tambah-kategori-card-heading">

            <div>
                <span class="tambah-kategori-section-label">
                    KATEGORI PRODUK
                </span>

                <h2>Informasi Kategori</h2>

                <p>
                    Isi nama kategori yang akan ditambahkan ke dalam sistem.
                </p>
            </div>

            <div class="tambah-kategori-card-icon">
                &#128193;
            </div>

        </div>

        <form method="POST" action="">

            <div class="tambah-kategori-form-group">

                <label for="nama_kategori">
                    Nama Kategori
                </label>

                <input
                    type="text"
                    id="nama_kategori"
                    name="nama_kategori"
                    placeholder="Contoh: Kaos, Hoodie, Seragam"
                    value="<?= htmlspecialchars($nama_kategori, ENT_QUOTES, 'UTF-8'); ?>"
                    maxlength="100"
                    required
                    autofocus
                >

                <small>
                    Masukkan nama kategori yang mudah dikenali.
                </small>

            </div>

            <div class="tambah-kategori-form-actions">

                <a href="kategori.php" class="tambah-kategori-cancel">
                    Batal
                </a>

                <button type="submit" class="tambah-kategori-save">
                    <span>&#10003;</span>
                    Simpan Kategori
                </button>

            </div>

        </form>

        <div class="tambah-kategori-note">
            <span class="tambah-kategori-note-icon">i</span>

            <p>
                Pastikan nama kategori sudah benar dan belum terdaftar
                sebelum disimpan.
            </p>
        </div>

    </section>

    <!-- FOOTER -->
    <div class="tambah-kategori-footer">
        <span>Konveksi FR</span>
        <span>Pengelolaan Data Kategori</span>
    </div>

</main>

</body>
</html>
