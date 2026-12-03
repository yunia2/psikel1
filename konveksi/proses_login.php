
<?php
session_start();
include "koneksi.php";

// Pastikan form login dikirim dengan benar
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['login'])) {
    header("Location: login.php");
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

// Validasi input
if ($username === '' || $password === '') {
    echo "<script>
        alert('Username dan password wajib diisi!');
        window.location='login.php';
    </script>";
    exit;
}

// ========================================
// LOGIN ADMIN
// ========================================

// Cari akun admin berdasarkan username
$stmt = mysqli_prepare(
    $conn,
    "SELECT id_user, username, password, role
     FROM admin
     WHERE BINARY username = BINARY ?
     LIMIT 1"
);

if (!$stmt) {
    die("Query admin gagal: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmt, "s", $username);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$admin = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

// Periksa kecocokan secara tepat
if (
    $admin !== null &&
    strcmp($username, $admin['username']) === 0 &&
    $password === $admin['password'] &&
    $admin['role'] === 'admin'
) {
    session_regenerate_id(true);

    $_SESSION['id_user'] = $admin['id_user'];
    $_SESSION['username'] = $admin['username'];
    $_SESSION['role'] = 'admin';

    header("Location: admin_dashboard.php");
    exit;
}

// ========================================
// LOGIN PELANGGAN
// ========================================

$stmt = mysqli_prepare(
    $conn,
    "SELECT id_user, username, password, role
     FROM users
     WHERE BINARY username = BINARY ?
     LIMIT 1"
);

if (!$stmt) {
    die("Query pelanggan gagal: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmt, "s", $username);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

// Password pelanggan menggunakan MD5 sesuai registrasi saat ini
if (
    $user !== null &&
    strcmp($username, $user['username']) === 0 &&
    md5($password) === $user['password'] &&
    $user['role'] === 'pelanggan'
) {
    session_regenerate_id(true);

    $_SESSION['id_user'] = $user['id_user'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role'] = 'pelanggan';

    header("Location: dashboard_pelanggan.php");
    exit;
}

// ========================================
// LOGIN GAGAL
// ========================================

echo "<script>
    alert('Username atau password salah!');
    window.location='login.php';
</script>";
exit;
?>
