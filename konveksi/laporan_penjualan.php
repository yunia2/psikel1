
<?php
session_start();
include "koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// =====================================
// FILTER BULAN DAN TAHUN
// =====================================

$bulan = $_GET['bulan'] ?? date('m');
$tahun = $_GET['tahun'] ?? date('Y');

$bulan = str_pad((string)(int)$bulan, 2, '0', STR_PAD_LEFT);
$tahun = (string)(int)$tahun;

if (!preg_match('/^(0[1-9]|1[0-2])$/', $bulan)) {
    $bulan = date('m');
}

if (!preg_match('/^\d{4}$/', $tahun) ||
    (int)$tahun < 2000 ||
    (int)$tahun > 2100) {
    $tahun = date('Y');
}

$awal_bulan = $tahun . '-' . $bulan . '-01';
$next_bulan = date('Y-m-d', strtotime($awal_bulan . ' +1 month'));

$nama_bulan = [
    '01' => 'Januari',
    '02' => 'Februari',
    '03' => 'Maret',
    '04' => 'April',
    '05' => 'Mei',
    '06' => 'Juni',
    '07' => 'Juli',
    '08' => 'Agustus',
    '09' => 'September',
    '10' => 'Oktober',
    '11' => 'November',
    '12' => 'Desember'
];

function rupiah($angka) {
    return number_format((float)$angka, 0, ',', '.');
}

function hasil_query($conn, $sql, $keterangan) {
    $hasil = mysqli_query($conn, $sql);

    if (!$hasil) {
        die(
            "Kesalahan pada " . htmlspecialchars($keterangan) .
            ": " . htmlspecialchars(mysqli_error($conn))
        );
    }

    return $hasil;
}

// =====================================
// TOTAL TRANSAKSI
// =====================================

$sql_transaksi = "
    SELECT COUNT(*) AS total_transaksi
    FROM pesanan
    WHERE status IN ('Diterima', 'Selesai')
    AND tanggal_pesanan >= '$awal_bulan'
    AND tanggal_pesanan < '$next_bulan'
";

$q_transaksi = hasil_query($conn, $sql_transaksi, 'total transaksi');
$d_transaksi = mysqli_fetch_assoc($q_transaksi);
$total_transaksi = (int)$d_transaksi['total_transaksi'];

// =====================================
// TOTAL OMZET
// =====================================

$sql_omzet = "
    SELECT COALESCE(SUM(total), 0) AS omzet
    FROM pesanan
    WHERE status IN ('Diterima', 'Selesai')
    AND tanggal_pesanan >= '$awal_bulan'
    AND tanggal_pesanan < '$next_bulan'
";

$q_omzet = hasil_query($conn, $sql_omzet, 'total omzet');
$d_omzet = mysqli_fetch_assoc($q_omzet);
$total_omzet = (float)$d_omzet['omzet'];

// =====================================
// TOTAL PRODUK TERJUAL
// =====================================

$sql_produk_terjual = "
    SELECT COALESCE(SUM(dp.jumlah), 0) AS total_produk
    FROM detail_pesanan dp
    INNER JOIN pesanan ps
        ON dp.id_pesanan = ps.id_pesanan
    WHERE ps.status IN ('Diterima', 'Selesai')
    AND ps.tanggal_pesanan >= '$awal_bulan'
    AND ps.tanggal_pesanan < '$next_bulan'
";

$q_produk_terjual = hasil_query(
    $conn,
    $sql_produk_terjual,
    'total produk terjual'
);

$d_produk_terjual = mysqli_fetch_assoc($q_produk_terjual);
$total_produk_terjual = (int)$d_produk_terjual['total_produk'];

// =====================================
// TOTAL PROFIT
// =====================================

$sql_profit = "
    SELECT COALESCE(
        SUM((p.harga - p.harga_modal) * dp.jumlah), 0
    ) AS profit
    FROM detail_pesanan dp
    INNER JOIN pesanan ps
        ON dp.id_pesanan = ps.id_pesanan
    INNER JOIN produk p
        ON dp.id_produk = p.id_produk
    WHERE ps.status IN ('Diterima', 'Selesai')
    AND ps.tanggal_pesanan >= '$awal_bulan'
    AND ps.tanggal_pesanan < '$next_bulan'
";

$q_profit = hasil_query($conn, $sql_profit, 'total profit');
$d_profit = mysqli_fetch_assoc($q_profit);
$total_profit = (float)$d_profit['profit'];

// =====================================
// DATA GRAFIK
// =====================================

$sql_grafik = "
    SELECT
        DAY(ps.tanggal_pesanan) AS hari,
        COALESCE(SUM(dp.subtotal), 0) AS penjualan,
        COALESCE(
            SUM((p.harga - p.harga_modal) * dp.jumlah), 0
        ) AS profit
    FROM detail_pesanan dp
    INNER JOIN pesanan ps
        ON dp.id_pesanan = ps.id_pesanan
    INNER JOIN produk p
        ON dp.id_produk = p.id_produk
    WHERE ps.status IN ('Diterima', 'Selesai')
    AND ps.tanggal_pesanan >= '$awal_bulan'
    AND ps.tanggal_pesanan < '$next_bulan'
    GROUP BY DATE(ps.tanggal_pesanan)
    ORDER BY DATE(ps.tanggal_pesanan) ASC
";

$q_grafik = hasil_query($conn, $sql_grafik, 'data grafik');

$data_harian = [];

while ($grafik = mysqli_fetch_assoc($q_grafik)) {
    $hari = (int)$grafik['hari'];

    $data_harian[$hari] = [
        'penjualan' => (float)$grafik['penjualan'],
        'profit' => (float)$grafik['profit']
    ];
}

$jumlah_hari = (int)date('t', strtotime($awal_bulan));

$label_grafik = [];
$data_penjualan = [];
$data_profit = [];
$ada_data_grafik = false;

for ($hari = 1; $hari <= $jumlah_hari; $hari++) {
    $label_grafik[] = (string)$hari;

    $penjualan_hari = isset($data_harian[$hari])
        ? $data_harian[$hari]['penjualan']
        : 0;

    $profit_hari = isset($data_harian[$hari])
        ? $data_harian[$hari]['profit']
        : 0;

    $data_penjualan[] = $penjualan_hari;
    $data_profit[] = $profit_hari;

    if ($penjualan_hari != 0 || $profit_hari != 0) {
        $ada_data_grafik = true;
    }
}

// =====================================
// DATA PRODUK TERJUAL
// =====================================

$sql_produk = "
    SELECT
        p.id_produk,
        p.nama_produk,
        p.harga,
        p.harga_modal,
        COALESCE(SUM(dp.jumlah), 0) AS jumlah_terjual,
        COALESCE(SUM(dp.subtotal), 0) AS pendapatan,
        COALESCE(
            SUM((p.harga - p.harga_modal) * dp.jumlah), 0
        ) AS profit
    FROM detail_pesanan dp
    INNER JOIN pesanan ps
        ON dp.id_pesanan = ps.id_pesanan
    INNER JOIN produk p
        ON dp.id_produk = p.id_produk
    WHERE ps.status IN ('Diterima', 'Selesai')
    AND ps.tanggal_pesanan >= '$awal_bulan'
    AND ps.tanggal_pesanan < '$next_bulan'
    GROUP BY
        p.id_produk,
        p.nama_produk,
        p.harga,
        p.harga_modal
    ORDER BY jumlah_terjual DESC
";

$q_produk = hasil_query($conn, $sql_produk, 'data produk');

// =====================================
// DATA TRANSAKSI
// =====================================

$sql_transaksi_list = "
    SELECT
        ps.id_pesanan,
        ps.tanggal_pesanan,
        ps.status,
        ps.total,
        pl.nama
    FROM pesanan ps
    INNER JOIN pelanggan pl
        ON ps.id_pelanggan = pl.id_pelanggan
    WHERE ps.status IN ('Diterima', 'Selesai')
    AND ps.tanggal_pesanan >= '$awal_bulan'
    AND ps.tanggal_pesanan < '$next_bulan'
    ORDER BY
        ps.tanggal_pesanan DESC,
        ps.id_pesanan DESC
";

$q_transaksi_list = hasil_query(
    $conn,
    $sql_transaksi_list,
    'daftar transaksi'
);

$tahun_sekarang = (int)date('Y');
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Penjualan | Konveksi FR</title>

    <link rel="stylesheet" href="assets/css/admin.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="assets/css/data.css?v=<?php echo time(); ?>">

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body>

<?php include "sidebar.php"; ?>

<main class="main laporan-page">

    <!-- HEADER -->
    <div class="page-header laporan-header">
        <div class="page-header-left">
            <div class="header-icon laporan-header-icon">Rp</div>

            <div class="page-header-text">
                <span class="page-eyebrow">ANALISIS BISNIS</span>
                <h1>Laporan Penjualan</h1>
                <p>Ringkasan penjualan dan keuntungan Konveksi FR.</p>
            </div>
        </div>
    </div>

    <!-- FILTER PERIODE -->
    <section class="laporan-filter">
        <div class="laporan-filter-title">
            <span class="laporan-filter-symbol">▦</span>
            <div>
                <h2>Periode Laporan</h2>
                <p>Pilih bulan dan tahun untuk melihat laporan.</p>
            </div>
        </div>

        <form method="GET" class="laporan-filter-form">
            <div class="laporan-filter-field">
                <label for="bulan">Bulan</label>
                <select name="bulan" id="bulan">
                    <?php foreach ($nama_bulan as $nomor => $nama): ?>
                        <option value="<?= $nomor; ?>"
                            <?= $bulan === $nomor ? 'selected' : ''; ?>>
                            <?= $nama; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="laporan-filter-field">
                <label for="tahun">Tahun</label>
                <select name="tahun" id="tahun">
                    <?php for (
                        $i = $tahun_sekarang - 2;
                        $i <= $tahun_sekarang + 1;
                        $i++
                    ): ?>
                        <option value="<?= $i; ?>"
                            <?= (int)$tahun === $i ? 'selected' : ''; ?>>
                            <?= $i; ?>
                        </option>
                    <?php endfor; ?>
                </select>
            </div>

            <button type="submit" class="laporan-filter-button">
                <span>⌕</span> Tampilkan Laporan
            </button>
        </form>
    </section>

    <!-- RINGKASAN -->
    <section class="laporan-summary-grid">

        <article class="laporan-summary-card">
            <div class="laporan-summary-icon icon-transaksi">▤</div>
            <div class="laporan-summary-info">
                <span>Total Transaksi</span>
                <strong><?= number_format($total_transaksi, 0, ',', '.'); ?></strong>
                <small>Transaksi diterima atau selesai</small>
            </div>
        </article>

        <article class="laporan-summary-card">
            <div class="laporan-summary-icon icon-penjualan">Rp</div>
            <div class="laporan-summary-info">
                <span>Total Penjualan</span>
                <strong>Rp <?= rupiah($total_omzet); ?></strong>
                <small>Total omzet periode ini</small>
            </div>
        </article>

        <article class="laporan-summary-card">
            <div class="laporan-summary-icon icon-produk">▦</div>
            <div class="laporan-summary-info">
                <span>Produk Terjual</span>
                <strong><?= number_format($total_produk_terjual, 0, ',', '.'); ?></strong>
                <small>Jumlah seluruh produk terjual</small>
            </div>
        </article>

        <article class="laporan-summary-card">
            <div class="laporan-summary-icon icon-profit">↗</div>
            <div class="laporan-summary-info">
                <span>Total Profit</span>
                <strong>Rp <?= rupiah($total_profit); ?></strong>
                <small>Perkiraan laba kotor produk</small>
            </div>
        </article>

    </section>

    <!-- GRAFIK -->
    <section class="laporan-chart-grid">

        <article class="laporan-chart-card">
            <div class="laporan-section-heading">
                <div>
                    <span class="section-eyebrow">PERFORMA PENJUALAN</span>
                    <h2>Grafik Penjualan</h2>
                    <p>Pergerakan penjualan harian.</p>
                </div>
                <span class="laporan-chart-mark">↗</span>
            </div>

            <div class="laporan-chart-area">
                <canvas id="grafikPenjualan"></canvas>
                <div class="laporan-chart-empty" id="kosongPenjualan" hidden>
                    <div class="laporan-empty-icon">▤</div>
                    <strong>Belum Ada Data Penjualan</strong>
                    <p>Belum ada penjualan pada periode ini.</p>
                </div>
            </div>
        </article>

        <article class="laporan-chart-card">
            <div class="laporan-section-heading">
                <div>
                    <span class="section-eyebrow">PERFORMA KEUNTUNGAN</span>
                    <h2>Grafik Profit</h2>
                    <p>Perkiraan profit kotor harian.</p>
                </div>
                <span class="laporan-chart-mark">Rp</span>
            </div>

            <div class="laporan-chart-area">
                <canvas id="grafikProfit"></canvas>
                <div class="laporan-chart-empty" id="kosongProfit" hidden>
                    <div class="laporan-empty-icon">Rp</div>
                    <strong>Belum Ada Data Profit</strong>
                    <p>Belum ada profit pada periode ini.</p>
                </div>
            </div>
        </article>

    </section>

    <!-- TABEL PRODUK -->
    <section class="content-card laporan-content-card">
        <div class="card-heading laporan-card-heading">
            <div>
                <span class="section-eyebrow">RINGKASAN PRODUK</span>
                <h2>Produk Terjual</h2>
                <p>Daftar produk yang terjual pada periode terpilih.</p>
            </div>
            <span class="total-badge">
                <?= mysqli_num_rows($q_produk); ?> produk
            </span>
        </div>

        <div class="table-wrapper laporan-table-wrapper">
            <table class="laporan-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Produk</th>
                        <th>Harga Jual</th>
                        <th>Jumlah Terjual</th>
                        <th>Pendapatan</th>
                        <th>Profit</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($q_produk) > 0): ?>
                        <?php $no = 1; ?>
                        <?php while ($produk = mysqli_fetch_assoc($q_produk)): ?>
                            <tr>
                                <td class="number-cell"><?= $no++; ?></td>
                                <td class="name-cell">
                                    <?= htmlspecialchars($produk['nama_produk']); ?>
                                </td>
                                <td class="laporan-money">
                                    Rp <?= rupiah($produk['harga']); ?>
                                </td>
                                <td>
                                    <span class="laporan-qty">
                                        <?= number_format((float)$produk['jumlah_terjual'], 0, ',', '.'); ?>
                                    </span>
                                </td>
                                <td class="laporan-money">
                                    Rp <?= rupiah($produk['pendapatan']); ?>
                                </td>
                                <td class="laporan-profit">
                                    Rp <?= rupiah($produk['profit']); ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6">
                                <div class="empty-data laporan-empty-row">
                                    <div class="laporan-empty-icon">▦</div>
                                    <p>Belum ada produk terjual pada periode ini.</p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="table-footer">
            <span>Ringkasan penjualan per produk</span>
            <span><?= mysqli_num_rows($q_produk); ?> jenis produk</span>
        </div>
    </section>

    <!-- TABEL TRANSAKSI -->
    <section class="content-card laporan-content-card">
        <div class="card-heading laporan-card-heading">
            <div>
                <span class="section-eyebrow">RIWAYAT TRANSAKSI</span>
                <h2>Transaksi Penjualan</h2>
                <p>Pesanan yang sudah diterima atau selesai.</p>
            </div>
            <span class="total-badge">
                <?= mysqli_num_rows($q_transaksi_list); ?> transaksi
            </span>
        </div>

        <div class="table-wrapper laporan-table-wrapper">
            <table class="laporan-table transaksi-laporan-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>ID Pesanan</th>
                        <th>Tanggal</th>
                        <th>Nama Pelanggan</th>
                        <th>Status</th>
                        <th>Total Pesanan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($q_transaksi_list) > 0): ?>
                        <?php $no = 1; ?>
                        <?php while ($transaksi = mysqli_fetch_assoc($q_transaksi_list)): ?>
                            <tr>
                                <td class="number-cell"><?= $no++; ?></td>
                                <td>
                                    <span class="laporan-id">
                                        #<?= (int)$transaksi['id_pesanan']; ?>
                                    </span>
                                </td>
                                <td class="laporan-date">
                                    <?= !empty($transaksi['tanggal_pesanan'])
                                        ? date('d/m/Y', strtotime($transaksi['tanggal_pesanan']))
                                        : '-'; ?>
                                </td>
                                <td class="name-cell">
                                    <?= htmlspecialchars($transaksi['nama'] ?? '-'); ?>
                                </td>
                                <td>
                                    <span class="laporan-status status-<?= strtolower(htmlspecialchars($transaksi['status'])); ?>">
                                        <?= htmlspecialchars($transaksi['status']); ?>
                                    </span>
                                </td>
                                <td class="laporan-money laporan-money-bold">
                                    Rp <?= rupiah($transaksi['total']); ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6">
                                <div class="empty-data laporan-empty-row">
                                    <div class="laporan-empty-icon">▤</div>
                                    <p>Belum ada transaksi pada periode ini.</p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="table-footer">
            <span>Daftar transaksi periode <?= $nama_bulan[$bulan]; ?> <?= htmlspecialchars($tahun); ?></span>
            <span><?= mysqli_num_rows($q_transaksi_list); ?> transaksi</span>
        </div>
    </section>

    <footer class="footer">
        <p>© <?= date('Y'); ?> <strong>Konveksi FR</strong>. Dibuat dengan <span class="footer-heart">♥</span></p>
    </footer>

</main>

<script>
const labels = <?= json_encode($label_grafik); ?>;
const dataPenjualan = <?= json_encode($data_penjualan); ?>;
const dataProfit = <?= json_encode($data_profit); ?>;
const adaDataGrafik = <?= $ada_data_grafik ? 'true' : 'false'; ?>;

function formatRupiah(angka) {
    return 'Rp ' + new Intl.NumberFormat('id-ID').format(angka || 0);
}

function buatGrafik(canvasId, emptyId, tipe, data, warna, namaData) {
    const canvas = document.getElementById(canvasId);
    const emptyBox = document.getElementById(emptyId);

    if (!canvas || !emptyBox) return;

    if (!adaDataGrafik || typeof Chart === 'undefined') {
        canvas.hidden = true;
        emptyBox.hidden = false;

        if (typeof Chart === 'undefined') {
            emptyBox.querySelector('strong').textContent =
                'Grafik tidak dapat dimuat';
            emptyBox.querySelector('p').textContent =
                'Periksa koneksi internet untuk memuat Chart.js.';
        }

        return;
    }

    canvas.hidden = false;
    emptyBox.hidden = true;

    new Chart(canvas, {
        type: tipe,
        data: {
            labels: labels,
            datasets: [{
                label: namaData,
                data: data,
                borderColor: warna,
                backgroundColor: tipe === 'line'
                    ? 'rgba(200, 95, 139, 0.13)'
                    : 'rgba(200, 95, 139, 0.75)',
                borderWidth: tipe === 'line' ? 2.5 : 1,
                fill: tipe === 'line',
                tension: 0.35,
                spanGaps: true,
                pointRadius: tipe === 'line' ? 2.5 : 0,
                pointHoverRadius: 6,
                pointBackgroundColor: '#ffffff',
                pointBorderColor: warna,
                pointBorderWidth: 2,
                borderRadius: tipe === 'bar' ? 5 : 0,
                maxBarThickness: 28
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        title: function(items) {
                            return 'Tanggal ' + items[0].label;
                        },
                        label: function(context) {
                            return namaData + ': ' + formatRupiah(context.raw);
                        }
                    }
                }
            },
            interaction: {
                intersect: false,
                mode: 'index'
            },
            scales: {
                x: {
                    grid: {
                        display: false
                    },
                    ticks: {
                        color: '#947d89',
                        autoSkip: true,
                        maxTicksLimit: 10,
                        maxRotation: 0
                    }
                },
                y: {
                    beginAtZero: true,
                    grid: {
                        color: '#f3e8ee'
                    },
                    ticks: {
                        color: '#947d89',
                        callback: function(value) {
                            if (value >= 1000000) {
                                return 'Rp ' + (value / 1000000).toFixed(1) + ' jt';
                            }

                            if (value >= 1000) {
                                return 'Rp ' + (value / 1000).toFixed(0) + ' rb';
                            }

                            return 'Rp ' + value;
                        }
                    }
                }
            }
        }
    });
}

buatGrafik(
    'grafikPenjualan',
    'kosongPenjualan',
    'line',
    dataPenjualan,
    '#c85f8b',
    'Penjualan'
);

buatGrafik(
    'grafikProfit',
    'kosongProfit',
    'bar',
    dataProfit,
    '#e8a6c1',
    'Profit'
);
</script>

</body>
</html>
