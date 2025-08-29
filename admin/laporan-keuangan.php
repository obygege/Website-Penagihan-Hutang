<?php
session_start();
require_once '../koneksi/koneksi.php';

if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit();
}

// --- LOGIKA FILTER ---
$whereConditions = ["status = 'lunas'"];
$params = [];
$types = '';
$filter_text = 'Semua Periode';

if (!empty($_GET['filter'])) {
    $filter = $_GET['filter'];
    if ($filter == 'hari' && !empty($_GET['tanggal'])) {
        $whereConditions[] = "DATE(jatuh_tempo) = ?";
        $params[] = $_GET['tanggal'];
        $types .= 's';
        $filter_text = 'Tanggal ' . date('d F Y', strtotime($_GET['tanggal']));
    } elseif ($filter == 'bulan' && !empty($_GET['bulan'])) {
        $tahun_bulan = explode('-', $_GET['bulan']);
        $tahun = $tahun_bulan[0];
        $bulan = $tahun_bulan[1];
        $whereConditions[] = "YEAR(jatuh_tempo) = ? AND MONTH(jatuh_tempo) = ?";
        $params[] = $tahun;
        $params[] = $bulan;
        $types .= 'ii';
        $nama_bulan = date('F', mktime(0, 0, 0, $bulan, 10));
        $filter_text = "Bulan $nama_bulan $tahun";
    } elseif ($filter == 'tahun' && !empty($_GET['tahun'])) {
        $whereConditions[] = "YEAR(jatuh_tempo) = ?";
        $params[] = $_GET['tahun'];
        $types .= 'i';
        $filter_text = 'Tahun ' . $_GET['tahun'];
    }
}

$whereClause = implode(' AND ', $whereConditions);

// --- Fungsi untuk menjalankan query dengan prepared statement ---
function executeQuery($conn, $sql, $types, $params) {
    $stmt = $conn->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt->get_result();
}

// --- PENGAMBILAN DATA ---
// 1. Total Laporan Keuangan
$totalLaporanKeuangan = 0;
$sqlTotal = "SELECT SUM(nilai_pinjaman + denda) AS total_laporan FROM pengajuan_pinjaman WHERE $whereClause";
$resultTotal = executeQuery($conn, $sqlTotal, $types, $params);
if ($resultTotal && $resultTotal->num_rows > 0) {
    $row = $resultTotal->fetch_assoc();
    $totalLaporanKeuangan = $row['total_laporan'] ?? 0;
}

// 2. Data Grafik
$chartLabels = [];
$chartData = [];
$sqlChart = "SELECT MONTHNAME(tanggal_pengajuan) as bulan, YEAR(tanggal_pengajuan) as tahun, SUM(nilai_pinjaman + denda) as total_bulanan FROM pengajuan_pinjaman WHERE $whereClause GROUP BY YEAR(tanggal_pengajuan), MONTH(tanggal_pengajuan), bulan ORDER BY tahun, MONTH(tanggal_pengajuan) ASC LIMIT 12";
$resultChart = executeQuery($conn, $sqlChart, $types, $params);
if ($resultChart && $resultChart->num_rows > 0) {
    while ($row = $resultChart->fetch_assoc()) {
        $chartLabels[] = $row['bulan'] . ' ' . $row['tahun'];
        $chartData[] = $row['total_bulanan'];
    }
}

// 3. Data Tabel
$sqlTable = "SELECT nama_lengkap, nilai_pinjaman, denda, jatuh_tempo FROM pengajuan_pinjaman WHERE $whereClause ORDER BY jatuh_tempo DESC";
$resultTable = executeQuery($conn, $sqlTable, $types, $params);
$laporan = $resultTable->fetch_all(MYSQLI_ASSOC);

$conn->close();
?>

<!DOCTYPE html>
<html lang="en" class="layout-menu-fixed layout-compact" data-../assets-path="../assets/" data-template="vertical-menu-template-free">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0" />
    <title>Laporan Keuangan</title>
    <meta name="description" content="" />
    <link rel="icon" type="image/x-icon" href="img/logo.png" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="../assets/vendor/fonts/iconify-icons.css" />
    <link rel="stylesheet" href="../assets/vendor/css/core.css" />
    <link rel="stylesheet" href="../assets/css/demo.css" />
    <link rel="stylesheet" href="../assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <script src="../assets/vendor/js/helpers.js"></script>
    <script src="../assets/js/config.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body>
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            <?php include('sidebar.php'); ?>
            <div class="layout-page">
                <?php include('navbar.php'); ?>
                <div class="content-wrapper">
                    <div class="container-xxl flex-grow-1 container-p-y">
                        <div class="card">
                            <div class="container mx-auto p-4 md:p-8">
                                
                                <div class="bg-gray-50 p-4 rounded-lg mb-8 border">
                                    <form method="GET" action="" class="space-y-4">
                                        <div>
                                            <label class="font-bold text-gray-700">Filter Laporan Berdasarkan:</label>
                                            <div class="flex flex-wrap gap-2 mt-2">
                                                <button type="button" onclick="showFilter('hari')" class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">Per Hari</button>
                                                <button type="button" onclick="showFilter('bulan')" class="px-4 py-2 text-sm font-medium text-white bg-green-600 rounded-md hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500">Per Bulan</button>
                                                <button type="button" onclick="showFilter('tahun')" class="px-4 py-2 text-sm font-medium text-white bg-purple-600 rounded-md hover:bg-purple-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-purple-500">Per Tahun</button>
                                            </div>
                                        </div>

                                        <div id="filter-hari" class="hidden filter-input-div">
                                            <label for="tanggal" class="block text-sm font-medium text-gray-700">Pilih Tanggal</label>
                                            <input type="date" name="tanggal" id="tanggal" value="<?php echo $_GET['tanggal'] ?? ''; ?>" class="mt-1 block w-full md:w-1/3 p-2 border border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                                            <input type="hidden" name="filter" value="hari">
                                        </div>
                                        <div id="filter-bulan" class="hidden filter-input-div">
                                            <label for="bulan" class="block text-sm font-medium text-gray-700">Pilih Bulan dan Tahun</label>
                                            <input type="month" name="bulan" id="bulan" value="<?php echo $_GET['bulan'] ?? ''; ?>" class="mt-1 block w-full md:w-1/3 p-2 border border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                                            <input type="hidden" name="filter" value="bulan">
                                        </div>
                                        <div id="filter-tahun" class="hidden filter-input-div">
                                            <label for="tahun" class="block text-sm font-medium text-gray-700">Masukkan Tahun</label>
                                            <input type="number" name="tahun" id="tahun" placeholder="Contoh: 2024" value="<?php echo $_GET['tahun'] ?? ''; ?>" class="mt-1 block w-full md:w-1/3 p-2 border border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                                            <input type="hidden" name="filter" value="tahun">
                                        </div>

                                        <div class="flex items-center gap-4">
                                            <button type="submit" class="px-6 py-2 text-sm font-medium text-white bg-indigo-600 rounded-md hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">Terapkan Filter</button>
                                            <a href="laporan-keuangan.php" class="px-6 py-2 text-sm font-medium text-gray-700 bg-gray-200 rounded-md hover:bg-gray-300">Reset</a>
                                        </div>
                                    </form>
                                </div>


                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                                    <div class="bg-blue-100 border-l-4 border-blue-500 text-blue-800 p-6 rounded-lg shadow-lg">
                                        <p class="font-bold text-xl">Total Pemasukan (Lunas)</p>
                                        <p class="text-sm text-blue-600"><?php echo $filter_text; ?></p>
                                        <p class="text-4xl font-extrabold mt-2">Rp <?php echo number_format($totalLaporanKeuangan, 0, ',', '.'); ?></p>
                                    </div>
                                    <div class="bg-gray-100 p-6 rounded-lg shadow-lg">
                                        <p class="font-bold text-xl">Grafik Pemasukan Bulanan</p>
                                        <div class="mt-4 h-48">
                                            <canvas id="revenueChart"></canvas>
                                        </div>
                                    </div>
                                </div>
                                
                                <h1 class="text-2xl font-bold mb-6">Rincian Laporan Keuangan (Lunas) - <span class="text-indigo-600"><?php echo $filter_text; ?></span></h1>
                                <div class="overflow-x-auto">
                                    <table class="min-w-full bg-white">
                                        <thead class="bg-gray-200">
                                            <tr>
                                                <th class="py-3 px-2 text-left text-sm font-semibold text-gray-700">No</th>
                                                <th class="py-3 px-2 text-left text-sm font-semibold text-gray-700">Nama Peminjam</th>
                                                <th class="py-3 px-2 text-left text-sm font-semibold text-gray-700">Tanggal Transaksi</th>
                                                <th class="py-3 px-2 text-left text-sm font-semibold text-gray-700">Pinjaman Pokok</th>
                                                <th class="py-3 px-2 text-left text-sm font-semibold text-gray-700">Denda</th>
                                                <th class="py-3 px-2 text-left text-sm font-semibold text-gray-700">Total Setoran</th>
                                            </tr>
                                        </thead>
                                        <tbody class="text-gray-700">
                                            <?php if (empty($laporan)): ?>
                                                <tr><td colspan="6" class="py-4 px-2 text-center">Data tidak ditemukan untuk periode yang dipilih.</td></tr>
                                            <?php else: ?>
                                                <?php $nomor = 1; ?>
                                                <?php foreach ($laporan as $row): ?>
                                                <tr class="border-b">
                                                    <td class="py-2 px-2"><?php echo $nomor++; ?></td>
                                                    <td class="py-2 px-2"><?php echo htmlspecialchars($row['nama_lengkap']); ?></td>
                                                    <td class="py-2 px-2"><?php echo date('d M Y', strtotime($row['jatuh_tempo'])); ?></td>
                                                    <td class="py-2 px-2">Rp <?php echo number_format($row['nilai_pinjaman'], 0, ',', '.'); ?></td>
                                                    <td class="py-2 px-2">Rp <?php echo number_format($row['denda'], 0, ',', '.'); ?></td>
                                                    <td class="py-2 px-2 font-bold">Rp <?php echo number_format($row['nilai_pinjaman'] + $row['denda'], 0, ',', '.'); ?></td>
                                                </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php include('footer.php'); ?>
                <div class="content-backdrop fade"></div>
            </div>
        </div>
    </div>
    <div class="layout-overlay layout-menu-toggle"></div>
    </div>
    <script src="../assets/vendor/libs/jquery/jquery.js"></script>
    <script src="../assets/vendor/libs/popper/popper.js"></script>
    <script src="../assets/vendor/js/bootstrap.js"></script>
    <script src="../assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <script src="../assets/vendor/js/menu.js"></script>
    <script src="../assets/js/main.js"></script>
    
    <script>
        // --- JAVASCRIPT UNTUK FILTER ---
        function showFilter(type) {
            document.querySelectorAll('.filter-input-div').forEach(div => {
                div.classList.add('hidden');
                // Nonaktifkan input di div yang tersembunyi agar tidak terkirim
                div.querySelectorAll('input').forEach(input => input.disabled = true);
            });

            const activeDiv = document.getElementById('filter-' + type);
            if (activeDiv) {
                activeDiv.classList.remove('hidden');
                // Aktifkan kembali input di div yang ditampilkan
                activeDiv.querySelectorAll('input').forEach(input => input.disabled = false);
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            // Cek apakah ada filter aktif saat halaman dimuat
            const urlParams = new URLSearchParams(window.location.search);
            const currentFilter = urlParams.get('filter');
            if (currentFilter) {
                showFilter(currentFilter);
            }

            // --- JAVASCRIPT UNTUK GRAFIK ---
            const ctx = document.getElementById('revenueChart');
            if (ctx) {
                new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: <?php echo json_encode($chartLabels); ?>,
                        datasets: [{
                            label: 'Pemasukan',
                            data: <?php echo json_encode($chartData); ?>,
                            fill: true,
                            backgroundColor: 'rgba(59, 130, 246, 0.2)',
                            borderColor: 'rgba(59, 130, 246, 1)',
                            tension: 0.1,
                            pointBackgroundColor: 'rgba(59, 130, 246, 1)',
                            pointBorderColor: '#fff',
                            pointHoverBackgroundColor: '#fff',
                            pointHoverBorderColor: 'rgba(59, 130, 246, 1)'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    callback: function(value, index, values) {
                                        return 'Rp ' + value.toLocaleString('id-ID');
                                    }
                                }
                            }
                        },
                        plugins: {
                            legend: {
                                display: false
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        let label = context.dataset.label || '';
                                        if (label) {
                                            label += ': ';
                                        }
                                        if (context.parsed.y !== null) {
                                            label += 'Rp ' + context.parsed.y.toLocaleString('id-ID');
                                        }
                                        return label;
                                    }
                                }
                            }
                        }
                    }
                });
            }
        });
    </script>
</body>
</html>