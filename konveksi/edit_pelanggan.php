
<?php
session_start();
include "koneksi.php";

// CEK LOGIN ADMIN
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// AMBIL ID PELANGGAN
$id = isset($_GET['id']) && is_numeric($_GET['id'])
    ? (int) $_GET['id']
    : 0;

if ($id <= 0) {
    header("Location: data_pelanggan.php");
    exit;
}

// AMBIL DATA PELANGGAN
$stmt = mysqli_prepare(
    $conn,
    "SELECT * FROM pelanggan WHERE id_pelanggan = ?"
);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$p = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$p) {
    echo "<script>
        alert('Data pelanggan tidak ditemukan!');
        window.location='data_pelanggan.php';
    </script>";
    exit;
}

// PROSES SIMPAN
if (isset($_POST['simpan'])) {

    $nama = trim($_POST['nama'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');

    if ($nama === '' || $alamat === '' || $no_hp === '') {
        $error = "Semua kolom wajib diisi!";
    } else {

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE pelanggan
             SET nama = ?, alamat = ?, no_hp = ?
             WHERE id_pelanggan = ?"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "sssi",
            $nama,
            $alamat,
            $no_hp,
            $id
        );

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);

            echo "<script>
                alert('Data pelanggan berhasil diubah!');
                window.location='data_pelanggan.php';
            </script>";
            exit;
        } else {
            $error = "Data pelanggan gagal diperbarui!";
            mysqli_stmt_close($stmt);
        }

        // MUAT ULANG DATA JIKA UPDATE GAGAL
        $stmt = mysqli_prepare(
            $conn,
            "SELECT * FROM pelanggan WHERE id_pelanggan = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $p = mysqli_fetch_assoc($result);

        mysqli_stmt_close($stmt);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Pelanggan - Konveksi FR</title>

    <link rel="stylesheet" href="assets/css/admin.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="assets/css/edit.css?v=<?php echo time(); ?>">
</head>

<body>

<?php include "sidebar.php"; ?>

<main class="main edit-pelanggan-page">

    <!-- HEADER -->
    <div class="edit-pelanggan-header">

        <a href="data_pelanggan.php" class="edit-pelanggan-back">
            &larr; Kembali ke Data Pelanggan
        </a>

        <div class="edit-pelanggan-title">

            <div class="edit-pelanggan-title-icon">
                &#128100;
            </div>

            <div>
                <span class="edit-pelanggan-eyebrow">
                    MANAJEMEN PELANGGAN
                </span>

                <h1>Edit Pelanggan</h1>

                <p>Perbarui informasi pelanggan Konveksi FR.</p>
            </div>

        </div>

    </div>

    <!-- PESAN ERROR -->
    <?php if (isset($error)) { ?>
        <div class="edit-pelanggan-alert">
            <span class="edit-pelanggan-alert-icon">!</span>
            <?= htmlspecialchars($error); ?>
        </div>
    <?php } ?>

    <!-- FORM CARD -->
    <section class="edit-pelanggan-card">

        <div class="edit-pelanggan-card-heading">

            <div>
                <span class="edit-pelanggan-section-label">
                    INFORMASI PELANGGAN
                </span>

                <h2>Detail Pelanggan</h2>

                <p>
                    Pastikan data pelanggan sudah benar sebelum disimpan.
                </p>
            </div>

            <span class="edit-pelanggan-id">
                ID #<?= (int) $p['id_pelanggan']; ?>
            </span>

        </div>

        <form method="POST">

            <div class="edit-pelanggan-form-grid">

                <!-- NAMA -->
                <div class="edit-pelanggan-field">
                    <label for="nama">Nama Pelanggan</label>

                    <input
                        type="text"
                        id="nama"
                        name="nama"
                        value="<?= htmlspecialchars($p['nama']); ?>"
                        placeholder="Masukkan nama pelanggan"
                        required
                        autocomplete="name"
                    >
                </div>

                <!-- NOMOR HP -->
                <div class="edit-pelanggan-field">
                    <label for="no_hp">Nomor HP</label>

                    <input
                        type="tel"
                        id="no_hp"
                        name="no_hp"
                        value="<?= htmlspecialchars($p['no_hp']); ?>"
                        placeholder="Masukkan nomor HP"
                        required
                        autocomplete="tel"
                    >
                </div>

                <!-- ALAMAT -->
                <div class="edit-pelanggan-field edit-pelanggan-full">
                    <label for="alamat">Alamat Pelanggan</label>

                    <textarea
                        id="alamat"
                        name="alamat"
                        rows="5"
                        placeholder="Masukkan alamat lengkap pelanggan"
                        required
                        autocomplete="street-address"
                    ><?= htmlspecialchars($p['alamat']); ?></textarea>

                    <small>
                        Pastikan alamat ditulis dengan jelas dan lengkap.
                    </small>
                </div>

            </div>

            <!-- TOMBOL -->
            <div class="edit-pelanggan-form-buttons">

                <a
                    href="data_pelanggan.php"
                    class="edit-pelanggan-cancel"
                >
                    Batal
                </a>

                <button
                    type="submit"
                    name="simpan"
                    class="edit-pelanggan-save"
                >
                    <span>&#10003;</span>
                    Simpan Perubahan
                </button>

            </div>

        </form>

    </section>

    <!-- FOOTER -->
    <div class="edit-pelanggan-footer">
        <span>Konveksi FR</span>
        <span>Pengelolaan Data Pelanggan</span>
    </div>

</main>

</body>
</html>
