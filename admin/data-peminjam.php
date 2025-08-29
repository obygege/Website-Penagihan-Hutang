<?php
session_start();
include ('../koneksi/koneksi.php');

if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php?message=Anda harus login sebagai admin.');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'update_user' && isset($_POST['user_id'])) {
            $userId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
            $username = htmlspecialchars($_POST['username'] ?? '');
            $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);

            if ($userId && $username && $email) {
                $stmt = $conn->prepare("UPDATE users SET username = ?, email = ? WHERE id = ? AND role = 'user'");
                $stmt->bind_param("ssi", $username, $email, $userId);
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
    }
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

$searchQuery = $_GET['search'] ?? '';
$sql = "SELECT id, username, email, created_at FROM users WHERE role = 'user'";
$params = [];
$types = '';

if (!empty($searchQuery)) {
    $sql .= " AND username LIKE ?";
    $searchTerm = "%" . $searchQuery . "%";
    $params[] = &$searchTerm;
    $types .= 's';
}
$sql .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$users = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en" class="layout-menu-fixed layout-compact" data-../assets-path="../assets/" data-template="vertical-menu-template-free">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0" />
    <title>Data Peminjam</title>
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
                            <div class="container mx-auto mt-10 p-4 md:p-8">
                                <div class="bg-white p-6 rounded-lg shadow-md">
                                    <h1 class="text-2xl font-bold mb-6">Data Peminjam</h1>
                                    <form method="GET" action="" class="mb-6">
                                        <div class="flex">
                                            <input type="text" name="search" placeholder="Cari berdasarkan nama pengguna..." value="<?php echo htmlspecialchars($searchQuery); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-l-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                            <button type="submit" class="px-4 py-2 bg-blue-600 text-white font-semibold rounded-r-md hover:bg-blue-700">Cari</button>
                                        </div>
                                    </form>
                                    <div class="overflow-x-auto">
                                        <table class="min-w-full bg-white">
                                            <thead class="bg-gray-200">
                                                <tr>
                                                    <th class="py-3 px-4 text-left text-sm font-semibold text-gray-700">No</th>
                                                    <th class="py-3 px-4 text-left text-sm font-semibold text-gray-700">Nama Pengguna</th>
                                                    <th class="py-3 px-4 text-left text-sm font-semibold text-gray-700">Email</th>
                                                    <th class="py-3 px-4 text-left text-sm font-semibold text-gray-700">Tanggal Daftar</th>
                                                    <th class="py-3 px-4 text-center text-sm font-semibold text-gray-700">Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody class="text-gray-700">
                                                <?php if (empty($users)): ?>
                                                    <tr>
                                                        <td colspan="5" class="py-4 px-4 text-center">Tidak ada data ditemukan.</td>
                                                    </tr>
                                                <?php else: ?>
                                                    <?php $nomor = 1; ?>
                                                    <?php foreach ($users as $user): ?>
                                                    <tr class="border-b">
                                                        <td class="py-3 px-4"><?php echo $nomor; ?></td>
                                                        <td class="py-3 px-4"><?php echo htmlspecialchars($user['username']); ?></td>
                                                        <td class="py-3 px-4"><?php echo htmlspecialchars($user['email']); ?></td>
                                                        <td class="py-3 px-4"><?php echo date('d F Y', strtotime($user['created_at'])); ?></td>
                                                        <td class="py-3 px-4 text-center">
                                                            <div class="flex items-center justify-center gap-2">
                                                                <button onclick="openEditModal(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($user['email'], ENT_QUOTES); ?>')" class="px-3 py-1 text-sm font-medium text-white bg-yellow-500 rounded-md hover:bg-yellow-600">Edit</button>
                                                                <form method="POST" action="" onsubmit="return confirm('Apakah Anda yakin ingin menghapus pengguna ini?');" class="inline-block">
                                                                    <input type="hidden" name="action" value="delete_user">
                                                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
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

    <div id="editModal" class="fixed inset-0 bg-gray-900 bg-opacity-75 flex items-center justify-center z-50 hidden">
        <div class="bg-white rounded-lg shadow-xl p-6 w-full max-w-md mx-4">
            <h5 class="text-xl font-bold mb-4">Edit Data Pengguna</h5>
            <form id="editForm" method="POST" action="">
                <input type="hidden" name="action" value="update_user">
                <input type="hidden" name="user_id" id="editUserId">
                <div class="space-y-4">
                    <div>
                        <label for="editUsername" class="block text-sm font-medium text-gray-700 mb-1">Nama Pengguna</label>
                        <input type="text" id="editUsername" name="username" class="mt-1 block w-full px-3 py-2 bg-white border border-gray-300 rounded-md shadow-sm" required>
                    </div>
                    <div>
                        <label for="editEmail" class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                        <input type="email" id="editEmail" name="email" class="mt-1 block w-full px-3 py-2 bg-white border border-gray-300 rounded-md shadow-sm" required>
                    </div>
                </div>
                <div class="mt-6 flex justify-end gap-4">
                    <button type="button" onclick="closeEditModal()" class="px-4 py-2 bg-gray-300 text-gray-800 font-semibold rounded-lg hover:bg-gray-400">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-green-600 text-white font-semibold rounded-lg hover:bg-green-700">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <script src="../assets/vendor/libs/jquery/jquery.js"></script>
    <script src="../assets/vendor/libs/popper/popper.js"></script>
    <script src="../assets/vendor/js/bootstrap.js"></script>
    <script src="../assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <script src="../assets/vendor/js/menu.js"></script>
    <script src="../assets/vendor/libs/apex-charts/apexcharts.js"></script>
    <script src="../assets/js/main.js"></script>
    <script src="../assets/js/dashboards-analytics.js"></script>

    <script>
        const editModal = document.getElementById('editModal');
        const editForm = document.getElementById('editForm');
        const editUserId = document.getElementById('editUserId');
        const editUsername = document.getElementById('editUsername');
        const editEmail = document.getElementById('editEmail');

        function openEditModal(id, username, email) {
            editUserId.value = id;
            editUsername.value = username;
            editEmail.value = email;
            editModal.classList.remove('hidden');
        }

        function closeEditModal() {
            editModal.classList.add('hidden');
        }
    </script>
</body>
</html>