<?php
session_start();
include ('../koneksi/koneksi.php');

// Validasi sesi admin
if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php?message=Anda harus login sebagai admin.');
    exit();
}

// Fungsi helper untuk upload file
function handleFileUpload($fileKey, $uploadDir, $userId, $timestamp, $allowedTypes, $maxSize) {
    if (isset($_FILES[$fileKey]) && $_FILES[$fileKey]['error'] === UPLOAD_ERR_OK) {
        if ($_FILES[$fileKey]['size'] > $maxSize) return ['success' => false, 'message' => "File {$fileKey} terlalu besar."];
        $fileType = mime_content_type($_FILES[$fileKey]['tmp_name']);
        if (!in_array($fileType, $allowedTypes)) return ['success' => false, 'message' => "Tipe file {$fileKey} tidak valid."];
        $fileExtension = pathinfo($_FILES[$fileKey]['name'], PATHINFO_EXTENSION);
        $newFileName = "{$userId}_{$fileKey}_{$timestamp}.{$fileExtension}";
        $destination = $uploadDir . $newFileName;
        if (move_uploaded_file($_FILES[$fileKey]['tmp_name'], $destination)) return ['success' => true, 'path' => $destination];
    }
    return ['success' => false, 'message' => "Gagal mengunggah file {$fileKey}."];
}

// Penanganan request POST untuk semua aksi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    // AKSI: TAMBAH PEMINJAM BARU
    if ($_POST['action'] === 'add_user') {
        // --- PERUBAHAN 1: Username & Password dibuat otomatis ---
        $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
        if (!$email) {
            die("Email wajib diisi dengan format yang benar.");
        }
        $username = $email; // Username disamakan dengan email
        $randomPassword = bin2hex(random_bytes(4)); // Buat password acak 8 karakter
        $hashedPassword = password_hash($randomPassword, PASSWORD_DEFAULT);
        $role = 'user';

        // Buat akun di tabel 'users'
        $stmt = $conn->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $username, $email, $hashedPassword, $role);
        
        if ($stmt->execute()) {
            $userId = $conn->insert_id;
        } else {
            die("Gagal membuat akun user baru: " . $stmt->error);
        }
        $stmt->close();
        
        // --- PERUBAHAN 2: Ekstrak koordinat dari link Gmaps ---
        $gmapsLink = $_POST['gmaps_link'] ?? '';
        $latitude = null;
        $longitude = null;
        if (!empty($gmapsLink)) {
            // Regex untuk mencari @latitude,longitude
            if (preg_match('/@(-?\d+\.\d+),(-?\d+\.\d+)/', $gmapsLink, $matches)) {
                $latitude = (float) $matches[1];
                $longitude = (float) $matches[2];
            }
        }

        // Siapkan direktori upload
        $uploadBaseDir = '../auth_logic/uploads/';
        $subDirs = ['ktp', 'fotorumah', 'vidiodiri', 'selfie'];
        foreach ($subDirs as $dir) {
            if (!is_dir($uploadBaseDir . $dir)) mkdir($uploadBaseDir . $dir, 0755, true);
        }
        $timestamp = time();

        // Proses upload semua file
        $ktpResult = handleFileUpload('foto_ktp', $uploadBaseDir . 'ktp/', $userId, $timestamp, ['image/jpeg', 'image/png'], 5 * 1024 * 1024);
        $rumahResult = handleFileUpload('foto_rumah', $uploadBaseDir . 'fotorumah/', $userId, $timestamp, ['image/jpeg', 'image/png'], 5 * 1024 * 1024);
        $videoResult = handleFileUpload('video_perjanjian', $uploadBaseDir . 'vidiodiri/', $userId, $timestamp, ['video/mp4'], 100 * 1024 * 1024);
        $selfieResult = handleFileUpload('foto_selfie', $uploadBaseDir . 'selfie/', $userId, $timestamp, ['image/jpeg', 'image/png'], 5 * 1024 * 1024);

        if (!$ktpResult['success'] || !$rumahResult['success'] || !$videoResult['success'] || !$selfieResult['success']) {
            $errorMessage = $ktpResult['message'] ?? $rumahResult['message'] ?? $videoResult['message'] ?? $selfieResult['message'];
            $conn->query("DELETE FROM users WHERE id = $userId"); // Hapus user jika file gagal
            die("Terjadi kesalahan saat mengunggah file: " . $errorMessage);
        }

        // Simpan sisa data ke tabel 'pengajuan_pinjaman'
        $filenameKtp = basename($ktpResult['path']);
        $filenameSelfie = basename($selfieResult['path']);
        $filenameRumah = basename($rumahResult['path']);
        $filenameVideo = basename($videoResult['path']);
        
        $namaLengkap = htmlspecialchars($_POST['nama_lengkap'] ?? '');
        $alamat = htmlspecialchars($_POST['alamat'] ?? '');
        $nilaiPinjaman = filter_input(INPUT_POST, 'nilai_pinjaman', FILTER_VALIDATE_FLOAT);
        $noHp = htmlspecialchars($_POST['no_hp'] ?? '');
        $jatuhTempo = date('Y-m-d', strtotime('+7 days'));

        $sql = "INSERT INTO pengajuan_pinjaman (user_id, nama_lengkap, alamat, nilai_pinjaman, jatuh_tempo, foto_ktp_path, foto_selfie_path, foto_rumah_path, video_perjanjian_path, latitude, longitude, no_hp) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("isssdsssssdds", $userId, $namaLengkap, $alamat, $nilaiPinjaman, $jatuhTempo, $filenameKtp, $filenameSelfie, $filenameRumah, $filenameVideo, $latitude, $longitude, $noHp);

        if (!$stmt->execute()) {
            $conn->query("DELETE FROM users WHERE id = $userId"); // Hapus user jika data pinjaman gagal
            die("Gagal menyimpan data pinjaman: " . $stmt->error);
        }
        $stmt->close();

    } elseif ($_POST['action'] === 'update_user' && isset($_POST['user_id'])) {
        $userId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
        $username = htmlspecialchars($_POST['username'] ?? ''); // Disimpan untuk legacy, bisa dihapus jika tidak perlu
        $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
        if ($userId && $email) {
            $stmt = $conn->prepare("UPDATE users SET username = ?, email = ? WHERE id = ? AND role = 'user'");
            $stmt->bind_param("ssi", $email, $email, $userId); // Username diupdate menjadi email juga
            $stmt->execute();
            $stmt->close();
        }
    } elseif ($_POST['action'] === 'delete_user' && isset($_POST['user_id'])) {
        $userId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
        if ($userId) {
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'user'");
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $stmt->close();
        }
    }
    
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// Pengambilan data untuk ditampilkan di tabel
$searchQuery = $_GET['search'] ?? '';
$sql = "SELECT id, username, email, created_at FROM users WHERE role = 'user'";
if (!empty($searchQuery)) {
    $sql .= " AND (username LIKE ? OR email LIKE ?)";
    $searchTerm = "%" . $searchQuery . "%";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $searchTerm, $searchTerm);
} else {
    $sql .= " ORDER BY created_at DESC";
    $stmt = $conn->prepare($sql);
}
$stmt->execute();
$result = $stmt->get_result();
$users = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Input Data Manual</title>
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
                        <div class="card p-4 md:p-8">
                            <div class="flex justify-between items-center mb-6">
                                <h1 class="text-2xl font-bold">Data Peminjam</h1>
                                <button onclick="openAddModal()" class="px-4 py-2 bg-green-600 text-white font-semibold rounded-md hover:bg-green-700">
                                    Tambah Peminjam Baru
                                </button>
                            </div>
                            <form method="GET" action="" class="mb-6">
                                <div class="flex">
                                    <input type="text" name="search" placeholder="Cari berdasarkan username atau email..." value="<?php echo htmlspecialchars($searchQuery); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-l-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white font-semibold rounded-r-md hover:bg-blue-700">Cari</button>
                                </div>
                            </form>
                            <div class="overflow-x-auto">
                                <table class="min-w-full bg-white">
                                    <thead class="bg-gray-200">
                                        <tr>
                                            <th class="py-3 px-4 text-left">No</th>
                                            <th class="py-3 px-4 text-left">Email (Username)</th>
                                            <th class="py-3 px-4 text-left">Tanggal Daftar</th>
                                            <th class="py-3 px-4 text-center">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($users)): ?>
                                        <tr>
                                            <td colspan="4" class="py-4 px-4 text-center">Tidak ada data ditemukan.</td>
                                        </tr>
                                        <?php else: ?>
                                        <?php $nomor = 1; foreach ($users as $user): ?>
                                        <tr class="border-b">
                                            <td class="py-3 px-4"><?php echo $nomor++; ?></td>
                                            <td class="py-3 px-4"><?php echo htmlspecialchars($user['email']); ?></td>
                                            <td class="py-3 px-4"><?php echo date('d F Y', strtotime($user['created_at'])); ?></td>
                                            <td class="py-3 px-4 text-center">
                                                <div class="flex items-center justify-center gap-2">
                                                    <button onclick="openEditModal(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['email'], ENT_QUOTES); ?>')" class="px-3 py-1 text-sm font-medium text-white bg-yellow-500 rounded-md hover:bg-yellow-600">Edit</button>
                                                    <form method="POST" action="" onsubmit="return confirm('Yakin ingin menghapus pengguna ini?');" class="inline-block">
                                                        <input type="hidden" name="action" value="delete_user">
                                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                        <button type="submit" class="px-3 py-1 text-sm font-medium text-white bg-red-600 rounded-md hover:bg-red-700">Hapus</button>
                                                    </form>
                                                </div>
                                            </td>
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
        </div>
    </div>

    <div id="editModal" class="fixed inset-0 bg-gray-900 bg-opacity-75 flex items-center justify-center z-50 hidden">
        <div class="bg-white rounded-lg shadow-xl p-6 w-full max-w-md mx-4">
            <h5 class="text-xl font-bold mb-4">Edit Email Pengguna</h5>
            <form id="editForm" method="POST" action="">
                <input type="hidden" name="action" value="update_user">
                <input type="hidden" name="user_id" id="editUserId">
                <div>
                    <label for="editEmail" class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                    <input type="email" id="editEmail" name="email" class="mt-1 block w-full px-3 py-2 border rounded-md" required>
                </div>
                <div class="mt-6 flex justify-end gap-4">
                    <button type="button" onclick="closeEditModal()" class="px-4 py-2 bg-gray-300 rounded-lg">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded-lg">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <div id="addModal" class="fixed inset-0 bg-gray-900 bg-opacity-75 flex items-center justify-center z-50 hidden">
        <div class="bg-white rounded-lg shadow-xl p-6 w-full max-w-2xl mx-4 max-h-[90vh] overflow-y-auto">
            <h5 class="text-xl font-bold mb-4">Form Tambah Peminjam Baru</h5>
            <form id="addForm" method="POST" action="" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add_user">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Email Akun</label>
                            <input type="email" name="email" class="mt-1 block w-full px-3 py-2 border rounded-md" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Nama Lengkap (Sesuai KTP)</label>
                            <input type="text" name="nama_lengkap" class="mt-1 block w-full px-3 py-2 border rounded-md" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Alamat Lengkap</label>
                            <textarea name="alamat" rows="3" class="mt-1 block w-full px-3 py-2 border rounded-md" required></textarea>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">No HP / WA</label>
                            <input type="tel" name="no_hp" class="mt-1 block w-full px-3 py-2 border rounded-md" required>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Nilai Pinjaman (Rp)</label>
                            <input type="number" name="nilai_pinjaman" class="mt-1 block w-full px-3 py-2 border rounded-md" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Link Google Maps</label>
                            <input type="url" name="gmaps_link" placeholder="Paste link dari Google Maps di sini" class="mt-1 block w-full px-3 py-2 border rounded-md">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Foto KTP</label>
                            <input type="file" name="foto_ktp" accept="image/*" required class="block w-full text-sm file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:bg-blue-50 hover:file:bg-blue-100">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Foto Selfie (Pegang KTP)</label>
                            <input type="file" name="foto_selfie" accept="image/*" required class="block w-full text-sm file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:bg-blue-50 hover:file:bg-blue-100">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Foto Rumah</label>
                            <input type="file" name="foto_rumah" accept="image/*" required class="block w-full text-sm file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:bg-blue-50 hover:file:bg-blue-100">
                        </div>
                         <div>
                            <label class="block text-sm font-medium text-gray-700">Video Perjanjian</label>
                            <input type="file" name="video_perjanjian" accept="video/mp4" required class="block w-full text-sm file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:bg-blue-50 hover:file:bg-blue-100">
                        </div>
                    </div>
                </div>
                <div class="mt-6 flex justify-end gap-4">
                    <button type="button" onclick="closeAddModal()" class="px-4 py-2 bg-gray-300 rounded-lg">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded-lg">Simpan Peminjam</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const editModal = document.getElementById('editModal');
        const editUserId = document.getElementById('editUserId');
        const editEmail = document.getElementById('editEmail');

        function openEditModal(id, email) {
            editUserId.value = id;
            editEmail.value = email; // Hanya email yang di-set
            editModal.classList.remove('hidden');
        }

        function closeEditModal() {
            editModal.classList.add('hidden');
        }

        const addModal = document.getElementById('addModal');

        function openAddModal() {
            addModal.classList.remove('hidden');
        }

        function closeAddModal() {
            document.getElementById('addForm').reset();
            addModal.classList.add('hidden');
        }
    </script>
</body>
</html>