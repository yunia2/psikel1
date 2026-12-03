
<?php
session_start();

// Jika sudah login, arahkan sesuai role
if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] == 'admin') {
        header("Location: admin_dashboard.php");
        exit;
    } elseif ($_SESSION['role'] == 'pelanggan') {
        header("Location: dashboard_pelanggan.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>

    <link rel="stylesheet" href="assets/css/login.css">
</head>
<body>

<div class="overlay"></div>

<div class="wrapper">
    <div class="login-card">

        <h2>Login</h2>
        <p>Silakan masuk ke akun Anda</p>

        <form action="proses_login.php" method="POST">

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
                    autocomplete="current-password"
                    required
                >
                <label>Password</label>
                <span class="line"></span>
            </div>

            <button type="submit" name="login">Login</button>

            <div class="register-link">
                <p>
                    Belum punya akun?
                    <a href="register.php">Daftar</a>
                </p>
            </div>

        </form>

    </div>
</div>

</body>
</html>
