
<?php
session_start();
include "koneksi.php";

if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit;
}

$id_user = (int) $_SESSION['id_user'];
$error = "";

$metode_pengambilan = $_POST['metode_pengambilan'] ?? 'Kirim ke alamat';

/* AMBIL ID PELANGGAN */
$stmtPelanggan = mysqli_prepare(
    $conn,
    "SELECT id_pelanggan FROM pelanggan WHERE id_user = ?"
);
mysqli_stmt_bind_param($stmtPelanggan, "i", $id_user);
mysqli_stmt_execute($stmtPelanggan);
$resultPelanggan = mysqli_stmt_get_result($stmtPelanggan);
$dataPelanggan = mysqli_fetch_assoc($resultPelanggan);

if (!$dataPelanggan) {
    die("Data pelanggan tidak ditemukan.");
}

$id_pelanggan = (int) $dataPelanggan['id_pelanggan'];

/* AMBIL PRODUK YANG DIPILIH */
if (isset($_POST['pilih']) && is_array($_POST['pilih'])) {
    $pilihan = array_map('intval', $_POST['pilih']);
    $pilihan = array_values(array_unique(array_filter(
        $pilihan,
        function ($id) {
            return $id > 0;
        }
    )));
} elseif (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    $pilihan = array_map('intval', array_keys($_SESSION['cart']));
} else {
    $pilihan = [];
}

if (empty($pilihan)) {
    header("Location: keranjang.php");
    exit;
}

/* AMBIL DATA PRODUK */
$items = [];
$total = 0;

foreach ($pilihan as $id_produk) {
    $stmtProduk = mysqli_prepare(
        $conn,
        "SELECT id_produk, nama_produk, harga, gambar, stok
         FROM produk
         WHERE id_produk = ?"
    );

    mysqli_stmt_bind_param($stmtProduk, "i", $id_produk);
    mysqli_stmt_execute($stmtProduk);
    $resultProduk = mysqli_stmt_get_result($stmtProduk);
    $produk = mysqli_fetch_assoc($resultProduk);

    if (!$produk) {
        continue;
    }

    $qty = (int) ($_SESSION['cart'][$id_produk] ?? 0);

    if ($qty < 1) {
        continue;
    }

    $produk['qty'] = $qty;
    $produk['subtotal'] = (float) $produk['harga'] * $qty;

    $items[] = $produk;
    $total += $produk['subtotal'];
}

if (empty($items)) {
    header("Location: keranjang.php");
    exit;
}

/*
 * ONGKIR BELUM DITENTUKAN DI CHECKOUT.
 * Admin menentukan ongkir berdasarkan alamat dan tarif kurir.
 * Jika ambil sendiri, ongkir langsung Rp0.
 */
$ongkir = ($metode_pengambilan === 'Ambil sendiri') ? 0 : null;
$grand_total = $total + ($ongkir ?? 0);

/* PROSES CHECKOUT */
if (isset($_POST['checkout'])) {
    $alamat = trim($_POST['alamat'] ?? '');
    $metode = trim($_POST['metode'] ?? '');
    $jenis_nontunai = trim($_POST['jenis_nontunai'] ?? '');

    if (!in_array(
        $metode_pengambilan,
        ['Ambil sendiri', 'Kirim ke alamat'],
        true
    )) {
        $error = "Silakan pilih metode pengambilan.";
    } elseif (
        $metode_pengambilan === 'Kirim ke alamat' &&
        $alamat === ''
    ) {
        $error = "Alamat lengkap wajib diisi.";
    } elseif (!in_array($metode, ['Tunai', 'Nontunai'], true)) {
        $error = "Silakan pilih metode pembayaran.";
    } elseif (
        $metode === 'Nontunai' &&
        $jenis_nontunai !== 'Transfer Bank'
    ) {
        $error = "Pembayaran nontunai hanya melalui Transfer Bank.";
    } else {
        $ambilSendiri = ($metode_pengambilan === 'Ambil sendiri');

        if ($ambilSendiri) {
            $alamat = 'Ambil sendiri di Konveksi FR';
            $ongkir = 0;
            $status = 'Menunggu Pembayaran';
            $grand_total = $total;
        } else {
            /*
             * Belum ada pembayaran sampai admin menentukan ongkir.
             * Total sementara adalah total produk.
             */
            $ongkir = 0;
            $status = 'Menunggu Ongkir';
            $grand_total = $total;
        }

        mysqli_begin_transaction($conn);

        try {
            /* PERIKSA STOK DAN HARGA TERBARU */
            $items_terbaru = [];
            $total_terbaru = 0;

            foreach ($items as $item) {
                $id_produk = (int) $item['id_produk'];
                $qty = (int) $item['qty'];

                $stmtCek = mysqli_prepare(
                    $conn,
                    "SELECT id_produk, nama_produk, harga, stok
                     FROM produk
                     WHERE id_produk = ?
                     FOR UPDATE"
                );

                mysqli_stmt_bind_param($stmtCek, "i", $id_produk);
                mysqli_stmt_execute($stmtCek);
                $resultCek = mysqli_stmt_get_result($stmtCek);
                $produkTerbaru = mysqli_fetch_assoc($resultCek);

                if (!$produkTerbaru) {
                    throw new Exception(
                        "Produk tidak ditemukan."
                    );
                }

                if ((int) $produkTerbaru['stok'] < $qty) {
                    throw new Exception(
                        "Stok produk " .
                        $produkTerbaru['nama_produk'] .
                        " tidak mencukupi."
                    );
                }

                $produkTerbaru['qty'] = $qty;
                $produkTerbaru['subtotal'] =
                    (float) $produkTerbaru['harga'] * $qty;

                $items_terbaru[] = $produkTerbaru;
                $total_terbaru += $produkTerbaru['subtotal'];
            }

            if (empty($items_terbaru)) {
                throw new Exception("Tidak ada produk untuk dipesan.");
            }

            $total = $total_terbaru;
            $grand_total = $total + $ongkir;

            $tanggal = date("Y-m-d");
            $jenis = "produk";

            /* SIMPAN PESANAN */
            $stmtPesanan = mysqli_prepare(
                $conn,
                "INSERT INTO pesanan
                    (
                        id_pelanggan,
                        tanggal_pesanan,
                        total,
                        status,
                        jenis_pesanan,
                        alamat,
                        metode_pengambilan,
                        ongkir
                    )
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmtPesanan,
                "isdssssd",
                $id_pelanggan,
                $tanggal,
                $grand_total,
                $status,
                $jenis,
                $alamat,
                $metode_pengambilan,
                $ongkir
            );

            if (!mysqli_stmt_execute($stmtPesanan)) {
                throw new Exception("Pesanan gagal disimpan.");
            }

            $id_pesanan = mysqli_insert_id($conn);

            /* SIMPAN DETAIL DAN KURANGI STOK */
            foreach ($items_terbaru as $item) {
                $id_produk = (int) $item['id_produk'];
                $qty = (int) $item['qty'];
                $subtotal = (float) $item['subtotal'];

                $stmtDetail = mysqli_prepare(
                    $conn,
                    "INSERT INTO detail_pesanan
                        (id_pesanan, id_produk, jumlah, subtotal)
                     VALUES (?, ?, ?, ?)"
                );

                mysqli_stmt_bind_param(
                    $stmtDetail,
                    "iiid",
                    $id_pesanan,
                    $id_produk,
                    $qty,
                    $subtotal
                );

                if (!mysqli_stmt_execute($stmtDetail)) {
                    throw new Exception(
                        "Detail pesanan gagal disimpan."
                    );
                }

                $stmtStok = mysqli_prepare(
                    $conn,
                    "UPDATE produk
                     SET stok = stok - ?
                     WHERE id_produk = ? AND stok >= ?"
                );

                mysqli_stmt_bind_param(
                    $stmtStok,
                    "iii",
                    $qty,
                    $id_produk,
                    $qty
                );

                if (
                    !mysqli_stmt_execute($stmtStok) ||
                    mysqli_stmt_affected_rows($stmtStok) !== 1
                ) {
                    throw new Exception(
                        "Stok produk gagal diperbarui."
                    );
                }
            }

            mysqli_commit($conn);

            /* HAPUS PRODUK DARI KERANJANG */
            foreach ($items_terbaru as $item) {
                unset($_SESSION['cart'][(int) $item['id_produk']]);
            }

            if (empty($_SESSION['cart'])) {
                unset($_SESSION['cart']);
            }

            $_SESSION['metode_checkout'] =
                ($metode === 'Nontunai')
                ? 'Transfer Bank'
                : 'Tunai';

            $_SESSION['jenis_metode_checkout'] = $metode;

            /*
             * Pesanan kirim menunggu admin menentukan ongkir.
             * Pesanan ambil sendiri langsung menuju pembayaran.
             */
            if (!$ambilSendiri) {
                header("Location: nota.php?id=" . $id_pesanan);
                exit;
            }

            header("Location: pembayaran.php?id=" . $id_pesanan);
            exit;

        } catch (Throwable $e) {
            mysqli_rollback($conn);
            $error = $e->getMessage();
        }
    }
}

$ongkirTampilan = ($metode_pengambilan === 'Ambil sendiri') ? 0 : null;
$grandTotalTampilan = $total + ($ongkirTampilan ?? 0);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Checkout | Konveksi FR</title>

    <link rel="stylesheet"
          href="assets/css/checkout.css?v=<?= time(); ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap"
          rel="stylesheet">
</head>

<body>
<div class="checkout-page">

    <nav class="checkout-navbar">
        <a href="dashboard_pelanggan.php" class="checkout-brand">
            <span class="brand-icon">FR</span>
            <span>Konveksi FR</span>
        </a>

        <a href="keranjang.php" class="back-btn">
            &larr; Kembali ke Keranjang
        </a>
    </nav>

    <main class="checkout-container">

        <div class="checkout-heading">
            <p class="eyebrow">SATU LANGKAH LAGI</p>
            <h1>Checkout Pesanan</h1>
            <p>Periksa produk dan pilih cara menerima pesanan.</p>
        </div>

        <?php if ($error !== '') { ?>
            <div class="checkout-alert">
                <?= htmlspecialchars($error); ?>
            </div>
        <?php } ?>

        <form method="post" id="checkoutForm">

            <?php foreach ($items as $item) { ?>
                <input
                    type="hidden"
                    name="pilih[]"
                    value="<?= (int) $item['id_produk']; ?>">
            <?php } ?>

            <div class="checkout-layout">

                <section class="checkout-left">

                    <div class="checkout-card">
                        <div class="section-heading">
                            <span class="section-number">01</span>
                            <div>
                                <h2>Produk Pesanan</h2>
                                <p><?= count($items); ?> jenis produk dipilih</p>
                            </div>
                        </div>

                        <div class="produk-list">
                            <?php foreach ($items as $item) { ?>
                                <div class="produk-item">
                                    <div class="produk-image">
                                        <?php
                                        $gambar = basename($item['gambar'] ?? '');
                                        $src = "assets/img/produk/" . $gambar;
                                        ?>

                                        <?php if ($gambar !== '') { ?>
                                            <img
                                                src="<?= htmlspecialchars($src); ?>"
                                                alt="<?= htmlspecialchars($item['nama_produk']); ?>">
                                        <?php } else { ?>
                                            <div class="image-placeholder">FR</div>
                                        <?php } ?>
                                    </div>

                                    <div class="produk-info">
                                        <h3><?= htmlspecialchars($item['nama_produk']); ?></h3>

                                        <p>
                                            <?= (int) $item['qty']; ?> produk
                                            &times;
                                            Rp <?= number_format((float) $item['harga'], 0, ',', '.'); ?>
                                        </p>

                                        <strong>
                                            Rp <?= number_format((float) $item['subtotal'], 0, ',', '.'); ?>
                                        </strong>
                                    </div>
                                </div>
                            <?php } ?>
                        </div>
                    </div>

                    <div class="checkout-card">
                        <div class="section-heading">
                            <span class="section-number">02</span>
                            <div>
                                <h2>Metode Pengambilan</h2>
                                <p>Pilih cara menerima pakaian yang dibeli.</p>
                            </div>
                        </div>

                        <label for="metode_pengambilan">
                            Pilihan Pengambilan Pesanan
                        </label>

                        <select
                            id="metode_pengambilan"
                            name="metode_pengambilan"
                            required>

                            <option value="Kirim ke alamat"
                                <?= $metode_pengambilan === 'Kirim ke alamat' ? 'selected' : ''; ?>>
                                Kirim ke alamat
                            </option>

                            <option value="Ambil sendiri"
                                <?= $metode_pengambilan === 'Ambil sendiri' ? 'selected' : ''; ?>>
                                Ambil sendiri di Konveksi FR
                            </option>
                        </select>

                        <div id="bagian-alamat"
                             style="<?= $metode_pengambilan === 'Ambil sendiri' ? 'display:none;' : ''; ?> margin-top:16px;">

                            <label for="alamat">Alamat Lengkap Pengiriman</label>

                            <textarea
                                id="alamat"
                                name="alamat"
                                rows="5"
                                <?= $metode_pengambilan === 'Ambil sendiri' ? '' : 'required'; ?>
                                placeholder="Nama jalan, nomor rumah, RT/RW, kelurahan, kecamatan, kota, dan kode pos"><?= htmlspecialchars($_POST['alamat'] ?? ''); ?></textarea>
                        </div>

                        <p class="payment-note" id="catatan-pengambilan">
                            Ongkir akan ditentukan admin berdasarkan alamat
                            dan tarif jasa pengiriman. Pembayaran dilakukan
                            setelah ongkir dikonfirmasi.
                        </p>
                    </div>

                </section>

                <aside class="checkout-right">
                    <div class="checkout-card summary-card">

                        <h2>Ringkasan Pembayaran</h2>

                        <label for="metode">Metode Pembayaran</label>

                        <select id="metode" name="metode" required>
                            <option value="">Pilih metode pembayaran</option>

                            <option value="Tunai"
                                <?= (($_POST['metode'] ?? '') === 'Tunai') ? 'selected' : ''; ?>>
                                Tunai (Bayar langsung ke admin)
                            </option>

                            <option value="Nontunai"
                                <?= (($_POST['metode'] ?? '') === 'Nontunai') ? 'selected' : ''; ?>>
                                Nontunai (Transfer Bank)
                            </option>
                        </select>

                        <input
                            type="hidden"
                            id="jenis_nontunai"
                            name="jenis_nontunai"
                            value="Transfer Bank">

                        <p class="payment-note">
                            Tidak tersedia COD. Pembayaran tunai dilakukan
                            langsung kepada admin. Transfer bank perlu
                            dikonfirmasi oleh admin.
                        </p>

                        <div class="summary-divider"></div>

                        <div class="summary-item">
                            <span>Total Belanja</span>
                            <strong>
                                Rp <?= number_format($total, 0, ',', '.'); ?>
                            </strong>
                        </div>

                        <div class="summary-item">
                            <span>Ongkos Kirim</span>
                            <strong id="nilai-ongkir">
                                <?= $metode_pengambilan === 'Ambil sendiri'
                                    ? 'Rp 0'
                                    : 'Menunggu konfirmasi admin'; ?>
                            </strong>
                        </div>

                        <div class="summary-divider"></div>

                        <div class="summary-item summary-total">
                            <span>Total Sementara</span>
                            <strong id="nilai-total">
                                Rp <?= number_format($grandTotalTampilan, 0, ',', '.'); ?>
                            </strong>
                        </div>

                        <button
                            type="submit"
                            name="checkout"
                            value="1"
                            class="checkout-submit">
                            Buat Pesanan
                            <span>&rarr;</span>
                        </button>

                        <p class="secure-note">
                            Untuk pengiriman, admin akan menentukan ongkir
                            terlebih dahulu. Kamu belum diminta membayar
                            sebelum ongkir dikonfirmasi.
                        </p>

                    </div>
                </aside>

            </div>
        </form>
    </main>

    <footer class="checkout-footer">
        &copy; <?= date('Y'); ?> Konveksi FR
    </footer>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const pengambilan = document.getElementById('metode_pengambilan');
    const bagianAlamat = document.getElementById('bagian-alamat');
    const alamat = document.getElementById('alamat');
    const catatan = document.getElementById('catatan-pengambilan');
    const nilaiOngkir = document.getElementById('nilai-ongkir');
    const nilaiTotal = document.getElementById('nilai-total');

    const totalBelanja = <?= json_encode((float) $total); ?>;

    const rupiah = angka =>
        'Rp ' + angka.toLocaleString('id-ID');

    function aturPengambilan() {
        const ambilSendiri = pengambilan.value === 'Ambil sendiri';

        bagianAlamat.style.display = ambilSendiri ? 'none' : 'block';
        alamat.required = !ambilSendiri;

        if (ambilSendiri) {
            alamat.value = '';
            nilaiOngkir.textContent = rupiah(0);
            nilaiTotal.textContent = rupiah(totalBelanja);

            catatan.textContent =
                'Pesanan diambil langsung di Konveksi FR. Tidak ada ongkos kirim.';
        } else {
            nilaiOngkir.textContent = 'Menunggu konfirmasi admin';
            nilaiTotal.textContent = rupiah(totalBelanja);

            catatan.textContent =
                'Ongkir ditentukan admin berdasarkan alamat dan tarif jasa pengiriman. Pembayaran dilakukan setelah ongkir dikonfirmasi.';
        }
    }

    pengambilan.addEventListener('change', aturPengambilan);
    aturPengambilan();
});
</script>

</body>
</html>
