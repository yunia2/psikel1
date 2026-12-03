
<?php
session_start();
include "koneksi.php";

/* SIAPKAN KERANJANG */
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

/* VALIDASI ID PRODUK */
function validasiId($id) {
    return filter_var($id, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1]
    ]);
}

/* TAMBAH PRODUK */
if (isset($_POST['tambah'])) {
    $id = validasiId($_POST['id_produk'] ?? null);

    if ($id) {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT id_produk FROM produk WHERE id_produk = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);

        $hasil = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($hasil) > 0) {
            $_SESSION['cart'][$id] =
                (int)($_SESSION['cart'][$id] ?? 0) + 1;
        }
    }

    header("Location: keranjang.php");
    exit;
}

/* TAMBAH JUMLAH */
if (isset($_GET['plus'])) {
    $id = validasiId($_GET['plus']);

    if ($id && isset($_SESSION['cart'][$id])) {
        $_SESSION['cart'][$id] =
            (int)$_SESSION['cart'][$id] + 1;
    }

    header("Location: keranjang.php");
    exit;
}

/* KURANG JUMLAH */
if (isset($_GET['minus'])) {
    $id = validasiId($_GET['minus']);

    if ($id && isset($_SESSION['cart'][$id])) {
        if ((int)$_SESSION['cart'][$id] > 1) {
            $_SESSION['cart'][$id]--;
        } else {
            unset($_SESSION['cart'][$id]);
        }
    }

    header("Location: keranjang.php");
    exit;
}

/* HAPUS PRODUK */
if (isset($_GET['hapus'])) {
    $id = validasiId($_GET['hapus']);

    if ($id && isset($_SESSION['cart'][$id])) {
        unset($_SESSION['cart'][$id]);
    }

    header("Location: keranjang.php");
    exit;
}

/* AMBIL PRODUK KERANJANG */
$items = [];
$total_keranjang = 0;
$total_item = 0;
$cart = $_SESSION['cart'];

foreach ($cart as $id => $qty) {
    $id = validasiId($id);
    $qty = filter_var($qty, FILTER_VALIDATE_INT);

    if (!$id || !$qty || $qty < 1) {
        unset($_SESSION['cart'][$id]);
        continue;
    }

    $stmt = mysqli_prepare(
        $conn,
        "SELECT id_produk, nama_produk, harga, gambar
         FROM produk
         WHERE id_produk = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $hasil = mysqli_stmt_get_result($stmt);
    $produk = mysqli_fetch_assoc($hasil);

    if (!$produk) {
        unset($_SESSION['cart'][$id]);
        continue;
    }

    $produk['qty'] = $qty;
    $produk['subtotal'] = (float)$produk['harga'] * $qty;

    $items[] = $produk;
    $total_keranjang += $produk['subtotal'];
    $total_item += $qty;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Keranjang Belanja | Konveksi FR</title>

    <link rel="stylesheet"
          href="assets/css/keranjang.css?v=<?php echo time(); ?>">
</head>

<body>

<nav class="cart-navbar">
    <a href="dashboard_pelanggan.php" class="cart-brand">
        <span class="brand-icon">FR</span>
        <span class="brand-text">
            <strong>Konveksi FR</strong>
            <small>Fashion & Custom Wear</small>
        </span>
    </a>

    <a href="dashboard_pelanggan.php" class="back-btn">
        <span>←</span> Lanjut Belanja
    </a>
</nav>

<main class="cart-main">

    <section class="cart-heading">
        <div>
            <p class="cart-eyebrow">PILIHAN FAVORITMU</p>
            <h1>Keranjang Belanja<span>.</span></h1>
            <p class="cart-description">
                Periksa kembali produk pilihanmu sebelum checkout.
            </p>
        </div>

        <?php if (!empty($items)) { ?>
            <div class="cart-count">
                <span class="count-number"><?php echo $total_item; ?></span>
                <span class="count-label">Total Item</span>
            </div>
        <?php } ?>
    </section>

    <?php if (empty($items)) { ?>

        <section class="cart-empty">
            <div class="empty-icon">
                <svg viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.5"
                     stroke-linecap="round"
                     stroke-linejoin="round"
                     aria-hidden="true">
                    <path d="M3 3h2l2.2 11.2a2 2 0 0 0 2 1.6h8.9a2 2 0 0 0 2-1.6L22 7H6"/>
                    <circle cx="10" cy="20" r="1"/>
                    <circle cx="18" cy="20" r="1"/>
                </svg>
            </div>

            <h2>Keranjang Masih Kosong</h2>

            <p>
                Sepertinya kamu belum menambahkan produk.
                Yuk, temukan produk yang sesuai dengan kebutuhanmu!
            </p>

            <a href="dashboard_pelanggan.php" class="shop-btn">
                Mulai Belanja <span>→</span>
            </a>
        </section>

    <?php } else { ?>

        <form action="checkout.php" method="POST" id="cartForm">

            <div class="cart-layout">

                <section class="cart-products">

                    <div class="section-title">
                        <div>
                            <h2>Produk Pilihan</h2>
                            <p>Pilih produk yang ingin kamu checkout.</p>
                        </div>

                        <button type="button"
                                class="select-all-btn"
                                id="selectAllBtn">
                            Pilih Semua
                        </button>
                    </div>

                    <?php foreach ($items as $p) { ?>

                        <?php
                        $id_produk = (int)$p['id_produk'];
                        $gambar = trim($p['gambar'] ?? '');

                        $gambar_src = $gambar !== ''
                            ? 'assets/img/' . ltrim($gambar, '/')
                            : 'assets/img/no-image.png';
                        ?>

                        <article class="cart-item">

                            <label class="product-check">
                                <input
                                    type="checkbox"
                                    name="pilih[]"
                                    value="<?php echo $id_produk; ?>"
                                    class="pilih-item"
                                    data-subtotal="<?php echo $p['subtotal']; ?>"
                                    checked
                                >
                                <span class="custom-check"></span>
                            </label>

                            <img
                                src="<?php echo htmlspecialchars($gambar_src); ?>"
                                alt="<?php echo htmlspecialchars($p['nama_produk']); ?>"
                                class="product-image"
                                onerror="this.onerror=null;this.src='assets/img/no-image.png';"
                            >

                            <div class="product-info">
                                <span class="product-category">PRODUK KONVEKSI</span>

                                <h3>
                                    <?php echo htmlspecialchars($p['nama_produk']); ?>
                                </h3>

                                <p class="product-price">
                                    <?php echo 'Rp ' . number_format((float)$p['harga'], 0, ',', '.'); ?>
                                </p>

                                <div class="mobile-subtotal">
                                    Subtotal:
                                    <strong>
                                        <?php echo 'Rp ' . number_format($p['subtotal'], 0, ',', '.'); ?>
                                    </strong>
                                </div>
                            </div>

                            <div class="quantity-area">
                                <span class="quantity-label">Jumlah</span>

                                <div class="qty-box">
                                    <a
                                        href="keranjang.php?minus=<?php echo $id_produk; ?>"
                                        class="qty-btn"
                                        aria-label="Kurangi jumlah"
                                    >−</a>

                                    <span class="qty-number">
                                        <?php echo (int)$p['qty']; ?>
                                    </span>

                                    <a
                                        href="keranjang.php?plus=<?php echo $id_produk; ?>"
                                        class="qty-btn"
                                        aria-label="Tambah jumlah"
                                    >+</a>
                                </div>
                            </div>

                            <div class="product-subtotal">
                                <span>Subtotal</span>
                                <strong>
                                    <?php echo 'Rp ' . number_format($p['subtotal'], 0, ',', '.'); ?>
                                </strong>
                            </div>

                            <a
                                href="keranjang.php?hapus=<?php echo $id_produk; ?>"
                                class="delete-btn"
                                aria-label="Hapus produk"
                                onclick="return confirm('Hapus produk ini dari keranjang?')"
                            >
                                <svg viewBox="0 0 24 24"
                                     fill="none"
                                     stroke="currentColor"
                                     stroke-width="1.7"
                                     stroke-linecap="round"
                                     stroke-linejoin="round"
                                     aria-hidden="true">
                                    <path d="M3 6h18"/>
                                    <path d="M8 6V4h8v2"/>
                                    <path d="m19 6-1 14H6L5 6"/>
                                    <path d="M10 11v5M14 11v5"/>
                                </svg>
                            </a>

                        </article>

                    <?php } ?>

                    <a href="dashboard_pelanggan.php" class="continue-shopping">
                        <span>←</span> Tambah Produk Lain
                    </a>

                </section>

                <aside class="cart-summary">

                    <div class="summary-heading">
                        <h2>Ringkasan Belanja</h2>
                        <span>♡</span>
                    </div>

                    <div class="summary-row">
                        <span>Total item</span>
                        <strong id="selectedCount">0 item</strong>
                    </div>

                    <div class="summary-row">
                        <span>Subtotal produk</span>
                        <strong id="subtotalHarga">Rp 0</strong>
                    </div>

                    <div class="summary-divider"></div>

                    <div class="summary-total">
                        <span>Total Pembayaran</span>
                        <strong id="totalHarga">Rp 0</strong>
                    </div>

                    <p class="summary-note">
                        Total dihitung berdasarkan produk yang kamu pilih.
                        Biaya lain, jika ada, akan ditampilkan saat checkout.
                    </p>

                    <button type="submit"
                            class="checkout-btn"
                            id="checkoutBtn"
                            disabled>
                        Checkout Sekarang <span>→</span>
                    </button>

                    <div class="secure-note">
                        <span>♡</span>
                        Pastikan produk dan jumlahnya sudah benar.
                    </div>

                </aside>

            </div>

        </form>

    <?php } ?>

</main>

<footer class="cart-footer">
    <p>© <?php echo date('Y'); ?> Konveksi FR · Made with care ♡</p>
</footer>

<script>
const checkboxes = document.querySelectorAll('.pilih-item');
const totalHarga = document.getElementById('totalHarga');
const subtotalHarga = document.getElementById('subtotalHarga');
const selectedCount = document.getElementById('selectedCount');
const checkoutBtn = document.getElementById('checkoutBtn');
const selectAllBtn = document.getElementById('selectAllBtn');

function formatRupiah(angka) {
    return 'Rp ' + angka.toLocaleString('id-ID');
}

function hitungTotal() {
    let total = 0;
    let jumlahItem = 0;
    let semuaTerpilih = checkboxes.length > 0;

    checkboxes.forEach(function(item) {
        if (item.checked) {
            total += Number(item.dataset.subtotal || 0);

            const baris = item.closest('.cart-item');
            const jumlah = Number(
                baris.querySelector('.qty-number').textContent
            );

            jumlahItem += jumlah;
        } else {
            semuaTerpilih = false;
        }
    });

    totalHarga.textContent = formatRupiah(total);
    subtotalHarga.textContent = formatRupiah(total);
    selectedCount.textContent = jumlahItem + ' item';

    checkoutBtn.disabled = jumlahItem === 0;

    selectAllBtn.textContent = semuaTerpilih
        ? 'Batal Pilih Semua'
        : 'Pilih Semua';
}

checkboxes.forEach(function(item) {
    item.addEventListener('change', hitungTotal);
});

selectAllBtn.addEventListener('click', function() {
    const semuaTerpilih = Array.from(checkboxes).every(function(item) {
        return item.checked;
    });

    checkboxes.forEach(function(item) {
        item.checked = !semuaTerpilih;
    });

    hitungTotal();
});

hitungTotal();
</script>

</body>
</html>
