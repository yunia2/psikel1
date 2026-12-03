
<?php
session_start();
include "koneksi.php";

$error = "";
$success = "";
$activeForm = "login";

// =========================
// LOGIN
// =========================
if (isset($_POST['login'])) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $activeForm = "login";

    if ($username === '' || $password === '') {
        $error = "Username dan password wajib diisi!";
    } else {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT id_user, username, password, role
             FROM users
             WHERE BINARY username = BINARY ?
             LIMIT 1"
        );

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $username);
            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);
            $d = mysqli_fetch_assoc($result);

            mysqli_stmt_close($stmt);

            if (
                $d &&
                $username === $d['username'] &&
                md5($password) === $d['password']
            ) {
                if (
                    $d['role'] !== 'admin' &&
                    $d['role'] !== 'pelanggan'
                ) {
                    $error = "Role pengguna tidak valid!";
                } else {
                    session_regenerate_id(true);

                    $_SESSION['username'] = $d['username'];
                    $_SESSION['role'] = $d['role'];
                    $_SESSION['id_user'] = $d['id_user'];

                    if ($d['role'] === 'admin') {
                        header("Location: dasboard_admin.php");
                    } else {
                        header("Location: dashboard_pelanggan.php");
                    }
                    exit;
                }
            } else {
                $error = "Username atau password salah!";
            }
        } else {
            $error = "Terjadi kesalahan saat memproses login.";
        }
    }
}

// =========================
// REGISTER
// =========================
if (isset($_POST['register'])) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $nama = trim($_POST['nama'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');

    $role = 'pelanggan';
    $activeForm = "register";

    if (
        $username === '' ||
        $password === '' ||
        $nama === '' ||
        $alamat === '' ||
        $no_hp === ''
    ) {
        $error = "Semua kolom wajib diisi!";
    } else {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT id_user FROM users
             WHERE BINARY username = BINARY ?
             LIMIT 1"
        );

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $username);
            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);
            $existingUser = mysqli_fetch_assoc($result);

            mysqli_stmt_close($stmt);

            if ($existingUser) {
                $error = "Username sudah digunakan!";
            } else {
                mysqli_begin_transaction($conn);

                try {
                    // Simpan akun pengguna
                    $passwordHash = md5($password);

                    $stmtUser = mysqli_prepare(
                        $conn,
                        "INSERT INTO users (username, password, role)
                         VALUES (?, ?, ?)"
                    );

                    if (!$stmtUser) {
                        throw new Exception("Gagal menyiapkan akun.");
                    }

                    mysqli_stmt_bind_param(
                        $stmtUser,
                        "sss",
                        $username,
                        $passwordHash,
                        $role
                    );

                    if (!mysqli_stmt_execute($stmtUser)) {
                        throw new Exception("Gagal menyimpan akun.");
                    }

                    $id_user = mysqli_insert_id($conn);
                    mysqli_stmt_close($stmtUser);

                    // Simpan data pelanggan
                    $stmtPelanggan = mysqli_prepare(
                        $conn,
                        "INSERT INTO pelanggan (nama, alamat, no_hp, id_user)
                         VALUES (?, ?, ?, ?)"
                    );

                    if (!$stmtPelanggan) {
                        throw new Exception("Gagal menyiapkan data pelanggan.");
                    }

                    mysqli_stmt_bind_param(
                        $stmtPelanggan,
                        "sssi",
                        $nama,
                        $alamat,
                        $no_hp,
                        $id_user
                    );

                    if (!mysqli_stmt_execute($stmtPelanggan)) {
                        throw new Exception("Gagal menyimpan data pelanggan.");
                    }

                    mysqli_stmt_close($stmtPelanggan);

                    mysqli_commit($conn);

                    $success = "Registrasi berhasil! Silakan login.";
                    $activeForm = "login";

                } catch (Exception $e) {
                    mysqli_rollback($conn);
                    error_log("Registrasi Konveksi FR: " . $e->getMessage());

                    $error = "Registrasi gagal. Periksa data dan coba lagi.";
                    $activeForm = "register";
                }
            }
        } else {
            $error = "Terjadi kesalahan saat memeriksa username.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login & Register | Konveksi FR</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="assets/css/auth.css?v=<?php echo time(); ?>">
</head>

<body>

<div class="container">

    <!-- PANEL KIRI -->
    <section class="left">

        <div class="brand-label">
            <span>✦</span>
            <span>Custom Made With Love</span>
        </div>

        <div class="profile-box">
            <img src="assets/img/logo3.png" alt="Logo Konveksi FR">
        </div>

        <h1>Konveksi FR</h1>

        <p>
            Wujudkan desain impianmu bersama kami.
            Melayani custom dan konveksi berkualitas
            untuk kebutuhan pribadi, komunitas,
            sekolah, dan perusahaan.
        </p>

        <div class="brand-divider"></div>

        <div class="brand-footer">
            Quality · Creativity · Trust
        </div>

    </section>

    <!-- PANEL KANAN -->
    <section class="right">

        <div class="eyebrow">Welcome to Konveksi FR</div>

        <h2 class="form-title" id="formTitle">
            <?php echo $activeForm === 'register'
                ? 'Buat Akun Baru'
                : 'Selamat Datang!'; ?>
        </h2>

        <p class="form-subtitle" id="formSubtitle">
            <?php echo $activeForm === 'register'
                ? 'Daftar sekarang dan mulai perjalanan custom-mu bersama kami.'
                : 'Login ke akunmu dan mulai wujudkan pesanan impianmu.'; ?>
        </p>

        <!-- TAB -->
        <div class="toggle">
            <button
                type="button"
                id="loginTab"
                class="<?php echo $activeForm === 'login' ? 'active' : ''; ?>"
                onclick="showLogin()"
            >Login</button>

            <button
                type="button"
                id="registerTab"
                class="<?php echo $activeForm === 'register' ? 'active' : ''; ?>"
                onclick="showRegister()"
            >Register</button>
        </div>

        <!-- NOTIFIKASI -->
        <?php if ($error !== ''): ?>
            <div class="message error" role="alert">
                <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <?php if ($success !== ''): ?>
            <div class="message success" role="status">
                <?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <!-- FORM LOGIN -->
        <form
            method="post"
            id="loginForm"
            autocomplete="on"
            class="<?php echo $activeForm === 'login' ? '' : 'hidden'; ?>"
        >

            <div class="field">
                <label for="loginUsername">Username</label>
                <div class="input-wrap">
                    <input
                        type="text"
                        id="loginUsername"
                        name="username"
                        placeholder="Masukkan username"
                        autocomplete="username"
                        required
                    >
                </div>
            </div>

            <div class="field">
                <label for="loginPassword">Password</label>
                <div class="input-wrap">
                    <input
                        type="password"
                        class="password-input"
                        id="loginPassword"
                        name="password"
                        placeholder="Masukkan password"
                        autocomplete="current-password"
                        required
                    >

                    <button
                        type="button"
                        class="toggle-password"
                        onclick="togglePassword('loginPassword', this)"
                        aria-label="Tampilkan password"
                        title="Tampilkan password"
                    >◉</button>
                </div>
            </div>

            <button type="submit" name="login" class="submit-btn">
                <span>Login Sekarang</span>
                <span aria-hidden="true">→</span>
            </button>

            <p class="form-note">
                Belum punya akun?
                <span
                    class="switch-link"
                    role="button"
                    tabindex="0"
                    onclick="showRegister()"
                    onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();showRegister();}"
                >Daftar sekarang</span>
            </p>

        </form>

        <!-- FORM REGISTER -->
        <form
            method="post"
            id="registerForm"
            autocomplete="on"
            class="<?php echo $activeForm === 'register' ? '' : 'hidden'; ?>"
        >

            <div class="field">
                <label for="registerUsername">Username</label>
                <div class="input-wrap">
                    <input
                        type="text"
                        id="registerUsername"
                        name="username"
                        placeholder="Buat username"
                        autocomplete="username"
                        required
                    >
                </div>
            </div>

            <div class="field">
                <label for="registerPassword">Password</label>
                <div class="input-wrap">
                    <input
                        type="password"
                        class="password-input"
                        id="registerPassword"
                        name="password"
                        placeholder="Buat password"
                        autocomplete="new-password"
                        required
                    >

                    <button
                        type="button"
                        class="toggle-password"
                        onclick="togglePassword('registerPassword', this)"
                        aria-label="Tampilkan password"
                        title="Tampilkan password"
                    >◉</button>
                </div>
            </div>

            <div class="field">
                <label for="registerNama">Nama Lengkap</label>
                <div class="input-wrap">
                    <input
                        type="text"
                        id="registerNama"
                        name="nama"
                        placeholder="Masukkan nama lengkap"
                        autocomplete="name"
                        required
                    >
                </div>
            </div>

            <div class="field">
                <label for="registerAlamat">Alamat</label>
                <div class="input-wrap">
                    <input
                        type="text"
                        id="registerAlamat"
                        name="alamat"
                        placeholder="Masukkan alamat lengkap"
                        autocomplete="street-address"
                        required
                    >
                </div>
            </div>

            <div class="field">
                <label for="registerNoHp">Nomor HP</label>
                <div class="input-wrap">
                    <input
                        type="tel"
                        id="registerNoHp"
                        name="no_hp"
                        placeholder="Contoh: 081234567890"
                        autocomplete="tel"
                        inputmode="tel"
                        required
                    >
                </div>
            </div>

            <button type="submit" name="register" class="submit-btn">
                <span>Buat Akun</span>
                <span aria-hidden="true">→</span>
            </button>

            <p class="form-note">
                Sudah punya akun?
                <span
                    class="switch-link"
                    role="button"
                    tabindex="0"
                    onclick="showLogin()"
                    onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();showLogin();}"
                >Login di sini</span>
            </p>

        </form>

    </section>

</div>

<script>
function showLogin() {
    document.getElementById("loginForm").classList.remove("hidden");
    document.getElementById("registerForm").classList.add("hidden");

    document.getElementById("loginTab").classList.add("active");
    document.getElementById("registerTab").classList.remove("active");

    document.getElementById("formTitle").textContent =
        "Selamat Datang!";

    document.getElementById("formSubtitle").textContent =
        "Login ke akunmu dan mulai wujudkan pesanan impianmu.";
}

function showRegister() {
    document.getElementById("registerForm").classList.remove("hidden");
    document.getElementById("loginForm").classList.add("hidden");

    document.getElementById("registerTab").classList.add("active");
    document.getElementById("loginTab").classList.remove("active");

    document.getElementById("formTitle").textContent =
        "Buat Akun Baru";

    document.getElementById("formSubtitle").textContent =
        "Daftar sekarang dan mulai perjalanan custom-mu bersama kami.";
}

function togglePassword(inputId, button) {
    const input = document.getElementById(inputId);

    if (input.type === "password") {
        input.type = "text";
        button.setAttribute("aria-label", "Sembunyikan password");
        button.setAttribute("title", "Sembunyikan password");
    } else {
        input.type = "password";
        button.setAttribute("aria-label", "Tampilkan password");
        button.setAttribute("title", "Tampilkan password");
    }
}
</script>

</body>
</html>
