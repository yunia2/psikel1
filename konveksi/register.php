
<?php
session_start();
include "koneksi.php";

$pesan = "";

if (isset($_POST['register'])) {

    // Mengambil data dari form
    $username = trim($_POST['username']);
    $password_asli = $_POST['password'];
    $nama = trim($_POST['nama']);
    $alamat = trim($_POST['alamat']);
    $no_hp = trim($_POST['no_hp']);

    // Validasi input
    if (
        $username == "" ||
        $password_asli == "" ||
        $nama == "" ||
        $alamat == "" ||
        $no_hp == ""
    ) {

        $pesan = "Semua kolom wajib diisi!";

    } else {

        // Password pelanggan disimpan menggunakan MD5
        $password = md5($password_asli);

        // Cek apakah username sudah digunakan
        // BINARY membuat pengecekan membedakan huruf besar dan kecil
        $cek = mysqli_prepare(
            $conn,
            "SELECT id_user
             FROM users
             WHERE BINARY username = BINARY ?
             LIMIT 1"
        );

        if (!$cek) {
            die("Query cek username gagal: " . mysqli_error($conn));
        }

        mysqli_stmt_bind_param($cek, "s", $username);
        mysqli_stmt_execute($cek);
        mysqli_stmt_store_result($cek);

        if (mysqli_stmt_num_rows($cek) > 0) {

            $pesan = "Username sudah digunakan! Silakan gunakan username lain.";

            mysqli_stmt_close($cek);

        } else {

            mysqli_stmt_close($cek);

            // Insert akun ke tabel users
            $query_user = mysqli_prepare(
                $conn,
                "INSERT INTO users (username, password, role)
                 VALUES (?, ?, 'pelanggan')"
            );

            if (!$query_user) {
                die("Query insert users gagal: " . mysqli_error($conn));
            }

            mysqli_stmt_bind_param(
                $query_user,
                "ss",
                $username,
                $password
            );

            if (mysqli_stmt_execute($query_user)) {

                // Mengambil ID user yang baru dibuat
                $id_user = mysqli_insert_id($conn);

                mysqli_stmt_close($query_user);

                // Insert data ke tabel pelanggan
                $query_pelanggan = mysqli_prepare(
                    $conn,
                    "INSERT INTO pelanggan (nama, alamat, no_hp, id_user)
                     VALUES (?, ?, ?, ?)"
                );

                if (!$query_pelanggan) {
                    die("Query insert pelanggan gagal: " . mysqli_error($conn));
                }

                mysqli_stmt_bind_param(
                    $query_pelanggan,
                    "sssi",
                    $nama,
                    $alamat,
                    $no_hp,
                    $id_user
                );

                if (mysqli_stmt_execute($query_pelanggan)) {

                    mysqli_stmt_close($query_pelanggan);

                    echo "<script>
                        alert('Registrasi berhasil! Silakan login.');
                        window.location.href = 'login.php';
                    </script>";
                    exit;

                } else {

                    // Hapus akun jika data pelanggan gagal disimpan
                    $hapus = mysqli_prepare(
                        $conn,
                        "DELETE FROM users WHERE id_user = ?"
                    );

                    if ($hapus) {
                        mysqli_stmt_bind_param($hapus, "i", $id_user);
                        mysqli_stmt_execute($hapus);
                        mysqli_stmt_close($hapus);
                    }

                    $pesan = "Registrasi gagal menyimpan data pelanggan.";

                    mysqli_stmt_close($query_pelanggan);
                }

            } else {

                $pesan = "Registrasi gagal! Periksa kembali data Anda.";
                mysqli_stmt_close($query_user);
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
    <title>Registrasi</title>

    <link rel="stylesheet" href="assets/css/register.css">
</head>
<body>

<div class="overlay"></div>

<div class="wrapper">
    <div class="register-card">

        <h2>Daftar Akun</h2>
        <p>Buat akun untuk mulai berbelanja</p>

        <?php if (!empty($pesan)) { ?>
            <p style="color: red; text-align: center; margin-bottom: 15px;">
                <?php echo htmlspecialchars($pesan); ?>
            </p>
        <?php } ?>

        <form method="POST" action="">

            <div class="input-group">
                <input
                    type="text"
                    name="username"
                    autocomplete="username"
                    required
                >
                <label>Username</label>
                <span class="line"></span>
            </div>

            <div class="input-group">
                <input
                    type="password"
                    name="password"
                    autocomplete="new-password"
                    required
                >
                <label>Password</label>
                <span class="line"></span>
            </div>

            <div class="input-group">
                <input
                    type="text"
                    name="nama"
                    required
                >
                <label>Nama Lengkap</label>
                <span class="line"></span>
            </div>

            <div class="input-group">
                <input
                    type="text"
                    name="alamat"
                    required
                >
                <label>Alamat</label>
                <span class="line"></span>
            </div>

            <div class="input-group">
                <input
                    type="text"
                    name="no_hp"
                    required
                >
                <label>No HP</label>
                <span class="line"></span>
            </div>

            <button type="submit" name="register">
                Daftar
            </button>

            <div class="login-link">
                <p>
                    Sudah punya akun?
                    <a href="login.php">Login</a>
                </p>
            </div>

        </form>

    </div>
</div>

</body>
</html>
