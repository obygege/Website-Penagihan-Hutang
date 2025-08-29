<?php
session_start();
require_once '../koneksi/koneksi.php';

if (!isset($_SESSION['loggedin']) || !isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo "Akses ditolak.";
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $uploadBaseDir = 'uploads/';
    // Direktori 'ttd' dihapus karena tidak lagi digunakan di form
    $subDirs = ['ktp', 'fotorumah', 'vidiodiri', 'selfie']; 
    foreach ($subDirs as $dir) {
        if (!is_dir($uploadBaseDir . $dir)) {
            mkdir($uploadBaseDir . $dir, 0755, true);
        }
    }

    $userId = $_SESSION['user_id'];
    $timestamp = time();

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

    // --- PERUBAHAN UTAMA DI SINI ---
    // Logika untuk foto selfie diubah dari handleBase64Data menjadi handleFileUpload
    $ktpResult = handleFileUpload('foto_ktp', $uploadBaseDir . 'ktp/', $userId, $timestamp, ['image/jpeg', 'image/png'], 5 * 1024 * 1024);
    $rumahResult = handleFileUpload('foto_rumah', $uploadBaseDir . 'fotorumah/', $userId, $timestamp, ['image/jpeg', 'image/png'], 5 * 1024 * 1024);
    $videoResult = handleFileUpload('video_perjanjian', $uploadBaseDir . 'vidiodiri/', $userId, $timestamp, ['video/mp4'], 100 * 1024 * 1024);
    $selfieResult = handleFileUpload('foto_selfie', $uploadBaseDir . 'selfie/', $userId, $timestamp, ['image/jpeg', 'image/png'], 5 * 1024 * 1024);
    // --- AKHIR PERUBAHAN ---

    // Logika tanda tangan dihapus
    
    // Pengecekan error disesuaikan
    if (!$ktpResult['success'] || !$rumahResult['success'] || !$videoResult['success'] || !$selfieResult['success']) {
        $errorMessage = $ktpResult['message'] ?? $rumahResult['message'] ?? $videoResult['message'] ?? $selfieResult['message'];
        die("Terjadi kesalahan saat mengunggah file: " . $errorMessage);
    }

    $filenameKtp = basename($ktpResult['path']);
    $filenameSelfie = basename($selfieResult['path']);
    $filenameRumah = basename($rumahResult['path']);
    $filenameVideo = basename($videoResult['path']);

    $namaLengkap = htmlspecialchars($_POST['nama_lengkap'] ?? '');
    $alamat = htmlspecialchars($_POST['alamat'] ?? '');
    $nilaiPinjaman = filter_input(INPUT_POST, 'nilai_pinjaman', FILTER_VALIDATE_FLOAT);
    $latitude = filter_input(INPUT_POST, 'latitude', FILTER_VALIDATE_FLOAT);
    $longitude = filter_input(INPUT_POST, 'longitude', FILTER_VALIDATE_FLOAT);
    $noHp = htmlspecialchars($_POST['no_hp'] ?? '');
    $jatuhTempo = date('Y-m-d', strtotime('+7 days'));

    // Query SQL disesuaikan (kolom tanda_tangan_path dihapus)
    $sql = "INSERT INTO pengajuan_pinjaman 
                (user_id, nama_lengkap, alamat, nilai_pinjaman, jatuh_tempo, foto_ktp_path, foto_selfie_path, foto_rumah_path, video_perjanjian_path, latitude, longitude, no_hp) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    
    if ($stmt === false) {
        die("Gagal mempersiapkan statement SQL: " . $conn->error);
    }

    // Binding parameter disesuaikan
    $stmt->bind_param("issdsssssdds", $userId, $namaLengkap, $alamat, $nilaiPinjaman, $jatuhTempo, $filenameKtp, $filenameSelfie, $filenameRumah, $filenameVideo, $latitude, $longitude, $noHp);

    if ($stmt->execute()) {
        $_SESSION['show_success_modal'] = true;
        header("Location: ../user/dashboard.php");
        exit();
    } else {
        echo "<h1>Gagal Menyimpan Data!</h1><p>Terjadi kesalahan: " . $stmt->error . "</p>";
    }

    $stmt->close();
    $conn->close();

} else {
    header("Location: ../user/dashboard_form.php");
    exit();
}
?>