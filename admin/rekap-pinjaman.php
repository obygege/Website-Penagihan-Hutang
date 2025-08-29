<?php
session_start();
require_once '../koneksi/koneksi.php';

if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update_pinjaman' && isset($_POST['pinjaman_id'])) {
        $id = filter_input(INPUT_POST, 'pinjaman_id', FILTER_VALIDATE_INT);
        $nilai_pinjaman = filter_input(INPUT_POST, 'nilai_pinjaman', FILTER_VALIDATE_FLOAT);
        $jatuh_tempo = htmlspecialchars($_POST['jatuh_tempo'] ?? '');
        $denda = filter_input(INPUT_POST, 'denda', FILTER_VALIDATE_FLOAT);
        $status = htmlspecialchars($_POST['status'] ?? '');

        if ($id && in_array($status, ['pending', 'disetujui', 'belum lunas', 'lunas'])) {
            $stmt = $conn->prepare("UPDATE pengajuan_pinjaman SET nilai_pinjaman = ?, jatuh_tempo = ?, denda = ?, status = ? WHERE id = ?");
            $stmt->bind_param("dsdsi", $nilai_pinjaman, $jatuh_tempo, $denda, $status, $id);
            $stmt->execute();
            $stmt->close();
        }
    } elseif ($_POST['action'] === 'delete_pinjaman' && isset($_POST['pinjaman_id'])) {
        $id = filter_input(INPUT_POST, 'pinjaman_id', FILTER_VALIDATE_INT);
        if ($id) {
            $stmt = $conn->prepare("SELECT foto_ktp_path, foto_selfie_path, foto_rumah_path, video_perjanjian_path, tanda_tangan_path FROM pengajuan_pinjaman WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            $files = $result->fetch_assoc();
            $stmt->close();

            $filePaths = [
                'ktp'       => $files['foto_ktp_path'],
                'selfie'    => $files['foto_selfie_path'],
                'fotorumah' => $files['foto_rumah_path'],
                'vidiodiri' => $files['video_perjanjian_path'],
                'ttd'       => $files['tanda_tangan_path']
            ];

            foreach ($filePaths as $subDir => $fileName) {
                if ($fileName) {
                    $filePath = '../auth_logic/uploads/' . $subDir . '/' . $fileName;
                    if (file_exists($filePath)) {
                        unlink($filePath);
                    }
                }
            }

            $stmt = $conn->prepare("DELETE FROM pengajuan_pinjaman WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();
        }
    }
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

$totalPendapatan = 0;
// MODIFIKASI DI BARIS BERIKUT: Menambahkan SUM(nilai_pinjaman + denda)
$resultPendapatan = $conn->query("SELECT SUM(nilai_pinjaman + denda) AS total_pendapatan FROM pengajuan_pinjaman WHERE status = 'lunas'");
if ($resultPendapatan && $resultPendapatan->num_rows > 0) {
    $row = $resultPendapatan->fetch_assoc();
    $totalPendapatan = $row['total_pendapatan'] ?? 0;
}

$searchQuery = $_GET['search'] ?? '';
$sql = "SELECT p.* FROM pengajuan_pinjaman p";
$params = [];
$types = '';

if (!empty($searchQuery)) {
    $sql .= " WHERE p.nama_lengkap LIKE ?";
    $searchTerm = "%" . $searchQuery . "%";
    $params[] = &$searchTerm;
    $types .= 's';
}
$sql .= " ORDER BY p.tanggal_pengajuan DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$pinjaman = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en" class="layout-menu-fixed layout-compact" data-../assets-path="../assets/" data-template="vertical-menu-template-free">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0" />
    <title>Rekap Pinjaman</title>
    <meta name="description" content="" />
    <link rel="icon" type="image/x-icon" href="img/logo.png" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="../assets/vendor/fonts/iconify-icons.css" />
    <link rel="stylesheet" href="../assets/vendor/css/core.css" />
    <link rel="stylesheet" href="../assets/css/demo.css" />
    <link rel="stylesheet" href="../assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <link rel="stylesheet" href="../assets/vendor/libs/apex-charts/apex-charts.css" />
    <script src="../assets/vendor/js/helpers.js"></script>
    <script src="../assets/js/config.js"></script>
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
                                <div class="bg-blue-100 border-l-4 border-blue-500 text-blue-800 p-4 mb-6 rounded-md shadow">
                                    <p class="font-bold text-lg">Total Pendapatan (Lunas)</p>
                                    <p class="text-3xl font-extrabold">Rp <?php echo number_format($totalPendapatan, 0, ',', '.'); ?></p>
                                </div>
                                <h1 class="text-2xl font-bold mb-6">Rekap Data Pinjaman</h1>
                                <form method="GET" action="" class="mb-6">
                                    <div class="flex">
                                        <input type="text" name="search" placeholder="Cari berdasarkan nama peminjam..." value="<?php echo htmlspecialchars($searchQuery); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-l-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        <button type="submit" class="px-4 py-2 bg-blue-600 text-white font-semibold rounded-r-md hover:bg-blue-700">Cari</button>
                                    </div>
                                </form>
                                <div class="overflow-x-auto">
                                    <table class="min-w-full bg-white">
                                        <thead class="bg-gray-200">
                                            <tr>
                                                <th class="py-3 px-2 text-left text-sm font-semibold text-gray-700">No</th>
                                                <th class="py-3 px-2 text-left text-sm font-semibold text-gray-700">Nama Peminjam</th>
                                                <th class="py-3 px-2 text-left text-sm font-semibold text-gray-700">Nilai Pinjaman</th>
                                                <th class="py-3 px-2 text-left text-sm font-semibold text-gray-700">Jatuh Tempo</th>
                                                <th class="py-3 px-2 text-left text-sm font-semibold text-gray-700">Denda</th>
                                                <th class="py-3 px-2 text-left text-sm font-semibold text-gray-700">Status</th>
                                                <th class="py-3 px-2 text-center text-sm font-semibold text-gray-700">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody class="text-gray-700">
                                            <?php if (empty($pinjaman)): ?>
                                                <tr><td colspan="7" class="py-4 px-2 text-center">Tidak ada data ditemukan.</td></tr>
                                            <?php else: ?>
                                                <?php $nomor = 1; ?>
                                                <?php foreach ($pinjaman as $p): ?>
                                                <?php
                                                    $statusClass = '';
                                                    switch ($p['status']) {
                                                        case 'disetujui': $statusClass = 'bg-green-100 text-green-800'; break;
                                                        case 'belum lunas': $statusClass = 'bg-orange-100 text-orange-800'; break;
                                                        case 'lunas': $statusClass = 'bg-blue-100 text-blue-800'; break;
                                                        case 'pending': default: $statusClass = 'bg-yellow-100 text-yellow-800'; break;
                                                    }
                                                ?>
                                                <tr class="border-b">
                                                    <td class="py-2 px-2"><?php echo $nomor; ?></td>
                                                    <td class="py-2 px-2"><?php echo htmlspecialchars($p['nama_lengkap']); ?></td>
                                                    <td class="py-2 px-2">Rp <?php echo number_format($p['nilai_pinjaman'], 0, ',', '.'); ?></td>
                                                    <td class="py-2 px-2"><?php echo date('d M Y', strtotime($p['jatuh_tempo'])); ?></td>
                                                    <td class="py-2 px-2">Rp <?php echo number_format($p['denda'], 0, ',', '.'); ?></td>
                                                    <td class="py-2 px-2"><span class="px-2 py-1 text-xs font-semibold rounded-full <?php echo $statusClass; ?>"><?php echo ucwords(str_replace('_', ' ', $p['status'])); ?></span></td>
                                                    <td class="py-2 px-2 text-center">
                                                        <div class="flex items-center justify-center gap-2">
                                                            <button onclick="openFilesModal('<?php echo htmlspecialchars(json_encode([
                                                                'KTP' => 'ktp/' . $p['foto_ktp_path'],
                                                                'Selfie' => 'selfie/' . $p['foto_selfie_path'],
                                                                'Rumah' => 'fotorumah/' . $p['foto_rumah_path'],
                                                                'Video' => 'vidiodiri/' . $p['video_perjanjian_path']
                                                            ]), ENT_QUOTES, 'UTF-8'); ?>')" class="px-3 py-1 text-sm font-medium text-white bg-gray-500 rounded-md hover:bg-gray-600">Berkas</button>
                                                            <?php if (!empty($p['latitude']) && !empty($p['longitude'])): ?>
                                                                <a href="https://www.google.com/maps?q=<?php echo $p['latitude']; ?>,<?php echo $p['longitude']; ?>" target="_blank" class="px-3 py-1 text-sm font-medium text-white bg-indigo-500 rounded-md hover:bg-indigo-600">Lokasi</a>
                                                            <?php endif; ?>
                                                            <button onclick="openEditModal(<?php echo htmlspecialchars(json_encode($p), ENT_QUOTES, 'UTF-8'); ?>)" class="px-3 py-1 text-sm font-medium text-white bg-yellow-500 rounded-md hover:bg-yellow-600">Edit</button>
                                                            <form method="POST" action="" onsubmit="return confirm('Yakin ingin menghapus data pinjaman ini? Semua file terkait juga akan dihapus permanen.');" class="inline-block">
                                                                <input type="hidden" name="action" value="delete_pinjaman">
                                                                <input type="hidden" name="pinjaman_id" value="<?php echo $p['id']; ?>">
                                                                <button type="submit" class="px-3 py-1 text-sm font-medium text-white bg-red-600 rounded-md hover:bg-red-700">Hapus</button>
                                                            </form>
                                                        </div>
                                                    </td>
                                                </tr>
                                                <?php $nomor++; ?>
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

    <div id="editModal" class="fixed inset-0 bg-gray-900 bg-opacity-75 flex items-center justify-center z-[1050] hidden">
        <div class="bg-white rounded-lg shadow-xl p-6 w-full max-w-lg mx-4">
            <h5 class="text-xl font-bold mb-4">Edit Data Pinjaman</h5>
            <form id="editForm" method="POST" action="">
                <input type="hidden" name="action" value="update_pinjaman">
                <input type="hidden" name="pinjaman_id" id="editPinjamanId">
                <div class="space-y-4">
                    <div>
                        <label for="editNilaiPinjaman" class="block text-sm font-medium text-gray-700">Nilai Pinjaman (Rp)</label>
                        <input type="number" id="editNilaiPinjaman" name="nilai_pinjaman" class="mt-1 block w-full px-3 py-2 bg-white border border-gray-300 rounded-md" required>
                    </div>
                    <div>
                        <label for="editJatuhTempo" class="block text-sm font-medium text-gray-700">Jatuh Tempo</label>
                        <input type="date" id="editJatuhTempo" name="jatuh_tempo" class="mt-1 block w-full px-3 py-2 bg-white border border-gray-300 rounded-md" required>
                    </div>
                    <div>
                        <label for="editDenda" class="block text-sm font-medium text-gray-700">Denda (Rp)</label>
                        <input type="number" id="editDenda" name="denda" class="mt-1 block w-full px-3 py-2 bg-white border border-gray-300 rounded-md">
                    </div>
                    <div>
                        <label for="editStatus" class="block text-sm font-medium text-gray-700">Status</label>
                        <select id="editStatus" name="status" class="mt-1 block w-full px-3 py-2 bg-white border border-gray-300 rounded-md">
                            <option value="pending">Pending</option>
                            <option value="disetujui">Disetujui</option>
                            <option value="belum lunas">Belum Lunas</option>
                            <option value="lunas">Lunas</option>
                        </select>
                    </div>
                </div>
                <div class="mt-6 flex justify-end gap-4">
                    <button type="button" onclick="closeEditModal()" class="px-4 py-2 bg-gray-300 text-gray-800 font-semibold rounded-lg hover:bg-gray-400">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-green-600 text-white font-semibold rounded-lg hover:bg-green-700">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <div id="filesModal" class="fixed inset-0 bg-gray-900 bg-opacity-75 flex items-center justify-center z-[1050] hidden">
        <div class="bg-white rounded-lg shadow-xl p-6 w-full max-w-md mx-4">
            <h5 class="text-xl font-bold mb-4">Berkas Peminjam</h5>
            <div id="filesList" class="space-y-2"></div>
            <div class="mt-6 flex justify-end">
                <button type="button" onclick="closeFilesModal()" class="px-4 py-2 bg-gray-300 text-gray-800 font-semibold rounded-lg hover:bg-gray-400">Tutup</button>
            </div>
        </div>
    </div>

    <script src="../assets/vendor/libs/jquery/jquery.js"></script>
    <script src="../assets/vendor/libs/popper/popper.js"></script>
    <script src="../assets/vendor/js/bootstrap.js"></script>
    <script src="../assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <script src="../assets/vendor/js/menu.js"></script>
    <script src="../assets/vendor/libs/apex-charts/apex-charts.js"></script>
    <script src="../assets/js/main.js"></script>
    <script src="../assets/js/dashboards-analytics.js"></script>

    <script>
        const editModal = document.getElementById('editModal');
        const filesModal = document.getElementById('filesModal');
        const filesList = document.getElementById('filesList');

        function openEditModal(data) {
            document.getElementById('editPinjamanId').value = data.id;
            document.getElementById('editNilaiPinjaman').value = data.nilai_pinjaman;
            document.getElementById('editJatuhTempo').value = data.jatuh_tempo;
            document.getElementById('editDenda').value = data.denda;
            document.getElementById('editStatus').value = data.status;
            editModal.classList.remove('hidden');
        }

        function closeEditModal() {
            editModal.classList.add('hidden');
        }

        function openFilesModal(filesJson) {
            const files = JSON.parse(filesJson);
            filesList.innerHTML = '';
            for (const [key, value] of Object.entries(files)) {
                if (value) {
                    const a = document.createElement('a');
                    a.href = '../auth_logic/uploads/' + value;
                    a.textContent = 'Lihat ' + key;
                    a.target = '_blank';
                    a.className = 'block text-blue-600 hover:underline';
                    filesList.appendChild(a);
                }
            }
            filesModal.classList.remove('hidden');
        }

        function closeFilesModal() {
            filesModal.classList.add('hidden');
        }
    </script>
</body>
</html>