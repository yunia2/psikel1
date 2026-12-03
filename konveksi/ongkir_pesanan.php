
<?php
session_start();
include "koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$pesan = "";
$error = "";

/* SIMPAN ONGKIR */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_ongkir'])) {
    $id_pesanan = filter_var(
        $_POST['id_pesanan'] ?? '',
        FILTER_VALIDATE_INT
    );

    $ongkir_input = $_POST['ongkir'] ?? '';

    if (!$id_pesanan || !is_numeric($ongkir_input) || $ongkir_input < 0) {
        $error = "Data ongkir tidak valid.";
    } else {
        $ongkir = (float) $ongkir_input;

        mysqli_begin_transaction($conn);

        try {
            $stmt = mysqli_prepare(
                $conn,
                "SELECT id_pesanan, total, ongkir, status,
                        metode_pengambilan
                 FROM pesanan
                 WHERE id_pesanan = ?
                 FOR UPDATE"
            );

            mysqli_stmt_bind_param($stmt, "i", $id_pesanan);
            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);
            $data = mysqli_fetch_assoc($result);

            if (!$data) {
                throw new Exception("Pesanan tidak ditemukan.");
            }

            if ($data['status'] !== 'Menunggu Ongkir') {
                throw new Exception(
                    "Pesanan ini tidak sedang menunggu penentuan ongkir."
                );
            }

            if ($data['metode_pengambilan'] !== 'Kirim ke alamat') {
                throw new Exception(
                    "Pesanan ini tidak menggunakan pengiriman."
                );
            }

            /*
             * Total saat checkout masih berupa total produk.
             * Tambahkan ongkir yang ditentukan admin satu kali.
             */
            $total_baru = (float) $data['total'] + $ongkir;

            $stmtUpdate = mysqli_prepare(
                $conn,
                "UPDATE pesanan
                 SET ongkir = ?,
                     total = ?,
                     status = 'Menunggu Pembayaran'
                 WHERE id_pesanan = ?
                   AND status = 'Menunggu Ongkir'"
            );

            mysqli_stmt_bind_param(
                $stmtUpdate,
                "ddi",
                $ongkir,
                $total_baru,
                $id_pesanan
            );

            if (!mysqli_stmt_execute($stmtUpdate) ||
                mysqli_stmt_affected_rows($stmtUpdate) !== 1) {
                throw new Exception("Gagal menyimpan ongkir.");
            }

            mysqli_commit($conn);

            $pesan = "Ongkir pesanan #" . $id_pesanan .
                     " berhasil disimpan. Total pembayaran telah diperbarui.";

        } catch (Throwable $e) {
            mysqli_rollback($conn);
            $error = $e->getMessage();
        }
    }
}

/* AMBIL PESANAN YANG MENUNGGU ONGKIR */
$query = mysqli_query(
    $conn,
    "SELECT ps.id_pesanan,
            ps.tanggal_pesanan,
            ps.total,
            ps.alamat,
            ps.metode_pengambilan,
            pl.nama AS nama_pelanggan
     FROM pesanan ps
     JOIN pelanggan pl
       ON pl.id_pelanggan = ps.id_pelanggan
     WHERE ps.status = 'Menunggu Ongkir'
       AND ps.metode_pengambilan = 'Kirim ke alamat'
     ORDER BY ps.id_pesanan DESC"
);

if (!$query) {
    die("Gagal mengambil data pesanan. Periksa struktur tabel pesanan dan pelanggan.");
}

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penentuan Ongkir | Konveksi FR</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 30px 16px;
            background: #fff5f7;
            color: #492b36;
            font-family: Arial, sans-serif;
        }

        .container {
            max-width: 1000px;
            margin: auto;
        }

        .header, .card {
            background: white;
            border: 1px solid #f1dce3;
            border-radius: 16px;
            padding: 24px;
            margin-bottom: 20px;
        }

        h1 {
            margin: 0 0 10px;
            color: #a23e62;
        }

        h2 {
            margin-top: 0;
            font-size: 19px;
        }

        .muted {
            color: #826d76;
            line-height: 1.6;
        }

        .alert {
            padding: 13px 15px;
            border-radius: 10px;
            margin-bottom: 18px;
            overflow-wrap: anywhere;
        }

        .success {
            background: #e9f8ed;
            color: #22683a;
        }

        .danger {
            background: #ffe9ed;
            color: #a32b45;
        }

        .detail {
            display: grid;
            grid-template-columns: 150px 1fr;
            gap: 10px;
            margin: 12px 0;
            line-height: 1.5;
        }

        .detail strong {
            overflow-wrap: anywhere;
        }

        label {
            display: block;
            font-weight: bold;
            margin: 18px 0 8px;
        }

        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #dec4ce;
            border-radius: 9px;
            font-size: 15px;
        }

        button {
            margin-top: 12px;
            width: 100%;
            padding: 13px;
            border: none;
            border-radius: 9px;
            background: #b64e73;
            color: white;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
        }

        button:hover {
            background: #963756;
        }

        .empty {
            padding: 25px;
            text-align: center;
            color: #826d76;
            background: white;
            border-radius: 12px;
        }

        .back {
            display: inline-block;
            margin-top: 10px;
            color: #a23e62;
            text-decoration: none;
        }

        @media (max-width: 500px) {
            .detail {
                grid-template-columns: 1fr;
                gap: 4px;
            }

            .header, .card {
                padding: 18px;
            }
        }
    </style>
</head>

<body>
<div class="container">

    <div class="header">
        <h1>Penentuan Ongkos Kirim</h1>
        <p class="muted">
            Periksa alamat pelanggan dan tentukan ongkir berdasarkan
            tarif jasa pengiriman. Setelah disimpan, pelanggan dapat
            melanjutkan pembayaran.
        </p>
        <a class="back" href="data_pembayaran.php">
            &larr; Kembali ke Data Pembayaran
        </a>
    </div>

    <?php if ($pesan !== '') { ?>
        <div class="alert success"><?= e($pesan); ?></div>
    <?php } ?>

    <?php if ($error !== '') { ?>
        <div class="alert danger"><?= e($error); ?></div>
    <?php } ?>

    <?php if (mysqli_num_rows($query) === 0) { ?>
        <div class="empty">
            <h2>Tidak Ada Pesanan Menunggu Ongkir</h2>
            <p>Pesanan pengiriman yang perlu ditentukan ongkirnya akan muncul di sini.</p>
        </div>
    <?php } ?>

    <?php while ($row = mysqli_fetch_assoc($query)) { ?>
        <div class="card">

            <h2>Pesanan #<?= (int) $row['id_pesanan']; ?></h2>

            <div class="detail">
                <span>Nama pelanggan</span>
                <strong><?= e($row['nama_pelanggan']); ?></strong>
            </div>

            <div class="detail">
                <span>Tanggal pesanan</span>
                <strong><?= e($row['tanggal_pesanan']); ?></strong>
            </div>

            <div class="detail">
                <span>Alamat pengiriman</span>
                <strong><?= nl2br(e($row['alamat'])); ?></strong>
            </div>

            <div class="detail">
                <span>Total produk</span>
                <strong>
                    Rp <?= number_format((float) $row['total'], 0, ',', '.'); ?>
                </strong>
            </div>

            <form method="post">
                <input
                    type="hidden"
                    name="id_pesanan"
                    value="<?= (int) $row['id_pesanan']; ?>">

                <label for="ongkir_<?= (int) $row['id_pesanan']; ?>">
                    Ongkos Kirim (Rp)
                </label>

                <input
                    type="number"
                    id="ongkir_<?= (int) $row['id_pesanan']; ?>"
                    name="ongkir"
                    min="0"
                    step="1"
                    required
                    placeholder="Masukkan ongkir sesuai tarif kurir">

                <p class="muted">
                    Total setelah ongkir:
                    Rp <?= number_format((float) $row['total'], 0, ',', '.'); ?>
                    + ongkir yang kamu masukkan.
                </p>

                <button type="submit" name="simpan_ongkir" value="1">
                    Simpan Ongkir dan Konfirmasi Total
                </button>
            </form>

        </div>
    <?php } ?>

</div>
</body>
</html>
