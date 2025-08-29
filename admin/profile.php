<?php
session_start();
require_once '../koneksi/koneksi.php';

if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$error_message = '';
$success_message = '';

// Ambil data user saat ini untuk ditampilkan di form
$stmt = $conn->prepare("SELECT username, email, password, role, created_at FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result_user = $stmt->get_result();
$user_data = $result_user->fetch_assoc();
$stmt->close();


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username_baru = $_POST['username'] ?? '';
    $password_lama = $_POST['current_password'] ?? '';
    $password_baru = $_POST['new_password'] ?? '';
    $konfirmasi_password = $_POST['confirm_password'] ?? '';

    $update_fields = [];
    $update_params = [];
    $update_types = '';

    // 1. Cek perubahan username
    if (!empty($username_baru) && $username_baru !== $user_data['username']) {
        $update_fields[] = "username = ?";
        $update_params[] = $username_baru;
        $update_types .= 's';
    }

    // 2. Cek perubahan password (hanya jika field password diisi)
    if (!empty($password_lama) && !empty($password_baru) && !empty($konfirmasi_password)) {
        if (password_verify($password_lama, $user_data['password'])) {
            if ($password_baru === $konfirmasi_password) {
                $hashed_password_baru = password_hash($password_baru, PASSWORD_DEFAULT);
                $update_fields[] = "password = ?";
                $update_params[] = $hashed_password_baru;
                $update_types .= 's';
            } else {
                $error_message = 'Password baru dan konfirmasi tidak cocok.';
            }
        } else {
            $error_message = 'Password lama yang Anda masukkan salah.';
        }
    }

    // 3. Lakukan update jika ada perubahan dan tidak ada error
    if (!empty($update_fields) && empty($error_message)) {
        $sql = "UPDATE users SET " . implode(', ', $update_fields) . " WHERE id = ?";
        $update_params[] = $user_id;
        $update_types .= 'i';

        $update_stmt = $conn->prepare($sql);
        $update_stmt->bind_param($update_types, ...$update_params);

        if ($update_stmt->execute()) {
            $success_message = 'Profil berhasil diperbarui!';
            // Ambil ulang data terbaru setelah update berhasil
            $stmt = $conn->prepare("SELECT username, email, role, created_at FROM users WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result_user = $stmt->get_result();
            $user_data = $result_user->fetch_assoc();
            $stmt->close();
        } else {
            $error_message = 'Gagal memperbarui profil. Silakan coba lagi.';
        }
        $update_stmt->close();
    } elseif (empty($update_fields) && empty($error_message) && $_SERVER['REQUEST_METHOD'] === 'POST') {
        // Jika form disubmit tanpa ada perubahan
        $success_message = 'Tidak ada perubahan yang disimpan.';
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en" class="layout-menu-fixed layout-compact" data-../assets-path="../assets/" data-template="vertical-menu-template-free">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0" />
    <title>Profil Saya</title>
    <link rel="icon" type="image/x-icon" href="../assets/img/favicon/favicon.ico" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="../assets/vendor/fonts/iconify-icons.css" />
    <link rel="stylesheet" href="../assets/vendor/css/core.css" />
    <link rel="stylesheet" href="../assets/css/demo.css" />
    <link rel="stylesheet" href="../assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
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
                        <h4 class="fw-bold py-3 mb-4"><span class="text-muted fw-light">Akun /</span> Profil Saya</h4>

                        <div class="card p-4">
                            <div class="card-body">
                                <form method="POST" action="">
                                    <h5 class="card-title text-xl font-semibold mb-4">Edit Profil</h5>
                                    
                                    <?php if ($error_message): ?>
                                        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                                            <span class="block sm:inline"><?php echo $error_message; ?></span>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($success_message): ?>
                                        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4" role="alert">
                                            <span class="block sm:inline"><?php echo $success_message; ?></span>
                                        </div>
                                    <?php endif; ?>

                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                        <div>
                                            <label for="username" class="block text-sm font-medium text-gray-700">Username</label>
                                            <input type="text" name="username" id="username" value="<?php echo htmlspecialchars($user_data['username']); ?>" class="mt-1 block w-full px-3 py-2 bg-white border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
                                        </div>
                                        <div>
                                            <label for="email" class="block text-sm font-medium text-gray-700">Email (tidak bisa diubah)</label>
                                            <input type="email" name="email" id="email" value="<?php echo htmlspecialchars($user_data['email']); ?>" class="mt-1 block w-full px-3 py-2 bg-gray-100 border border-gray-300 rounded-md shadow-sm" disabled>
                                        </div>
                                    </div>

                                    <hr class="my-6">

                                    <h6 class="text-lg font-semibold mb-4">Ubah Password</h6>
                                    <div class="space-y-4">
                                        <div>
                                            <label for="current_password" class="block text-sm font-medium text-gray-700">Password Lama</label>
                                            <input type="password" name="current_password" id="current_password" class="mt-1 block w-full px-3 py-2 bg-white border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" placeholder="Kosongkan jika tidak ingin diubah">
                                        </div>
                                        <div>
                                            <label for="new_password" class="block text-sm font-medium text-gray-700">Password Baru</label>
                                            <input type="password" name="new_password" id="new_password" class="mt-1 block w-full px-3 py-2 bg-white border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" placeholder="Kosongkan jika tidak ingin diubah">
                                        </div>
                                        <div>
                                            <label for="confirm_password" class="block text-sm font-medium text-gray-700">Konfirmasi Password Baru</label>
                                            <input type="password" name="confirm_password" id="confirm_password" class="mt-1 block w-full px-3 py-2 bg-white border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500" placeholder="Kosongkan jika tidak ingin diubah">
                                        </div>
                                    </div>
                                    
                                    <div class="mt-6">
                                        <button type="submit" class="w-full md:w-auto px-6 py-2.5 bg-indigo-600 text-white font-semibold rounded-lg shadow-md hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                                            Simpan Perubahan
                                        </button>
                                    </div>
                                </form>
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
</body>
</html>