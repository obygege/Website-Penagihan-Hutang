<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../koneksi/koneksi.php';

$loanData = null;
$userId = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT id, nilai_pinjaman, jatuh_tempo, denda, status FROM pengajuan_pinjaman WHERE user_id = ? AND status IN ('pending', 'disetujui', 'belum lunas') ORDER BY tanggal_pengajuan DESC LIMIT 1");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $loanData = $result->fetch_assoc();
}
$stmt->close();
$conn->close();

$showSuccessModal = false;
if (isset($_SESSION['show_success_modal']) && $_SESSION['show_success_modal']) {
    $showSuccessModal = true;
    unset($_SESSION['show_success_modal']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Status Pinjaman Anda</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">

    <?php if ($showSuccessModal): ?>
    <div id="successModal" class="fixed inset-0 bg-gray-900 bg-opacity-75 flex items-center justify-center z-50">
        <div class="bg-white rounded-lg shadow-xl p-6 w-full max-w-md mx-4 text-center">
            <h5 class="text-xl font-bold mb-4 text-green-600">Pengajuan Terkirim!</h5>
            <p class="text-gray-700">Harap bersabar, admin akan menghubungi Anda untuk pencairan dana.</p>
            <p class="text-gray-700 mt-2">Anda bisa melihat bunga dan dana yang harus Anda bayar di website ini setelah pengajuan disetujui.</p>
            <div class="mt-6">
                <button type="button" id="closeSuccessModal" class="px-6 py-2 bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700">Mengerti</button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="container mx-auto mt-10 p-4">
        <div class="bg-white p-8 rounded-lg shadow-md max-w-2xl mx-auto">
            <div class="flex justify-between items-center mb-4">
                 <h3 class="text-2xl font-bold">Status Pinjaman Anda</h3>
                 <a href="logout.php" class="text-sm text-red-600 hover:underline">Logout</a>
            </div>
            
            <?php if ($loanData): ?>
            <?php
                $statusClass = '';
                $statusText = '';
                switch ($loanData['status']) {
                    case 'disetujui':
                        $statusClass = 'text-green-600';
                        $statusText = 'Disetujui';
                        break;
                    case 'belum lunas':
                        $statusClass = 'text-orange-500';
                        $statusText = 'Belum Lunas';
                        break;
                    case 'lunas':
                        $statusClass = 'text-blue-600';
                        $statusText = 'Lunas';
                        break;
                    case 'pending':
                    default:
                        $statusClass = 'text-yellow-600';
                        $statusText = 'Pending';
                        break;
                }
            ?>
            <div class="space-y-4">
                <div>
                    <h4 class="text-gray-500 text-sm">Status Pengajuan</h4>
                    <p class="text-lg font-semibold capitalize <?php echo $statusClass; ?>">
                        <?php echo $statusText; ?>
                    </p>
                </div>
                <div>
                    <h4 class="text-gray-500 text-sm">Jumlah Pinjaman</h4>
                    <p class="text-2xl font-bold">Rp <?php echo number_format($loanData['nilai_pinjaman'], 0, ',', '.'); ?></p>
                </div>
                <div>
                    <h4 class="text-gray-500 text-sm">Jatuh Tempo</h4>
                    <p class="text-lg font-semibold"><?php echo date('d F Y', strtotime($loanData['jatuh_tempo'])); ?></p>
                </div>
                <div>
                    <h4 class="text-gray-500 text-sm">Denda Saat Ini</h4>
                    <p class="text-2xl font-bold text-red-600">Rp <?php echo number_format($loanData['denda'], 0, ',', '.'); ?></p>
                    <small class="text-gray-500">Denda diisi oleh admin jika terjadi keterlambatan.</small>
                </div>
            </div>
            <?php else: ?>
            <p>Tidak ada data pinjaman aktif yang ditemukan.</p>
            <?php endif; ?>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const successModal = document.getElementById('successModal');
            if (successModal) {
                const closeButton = document.getElementById('closeSuccessModal');
                closeButton.addEventListener('click', function() {
                    successModal.classList.add('hidden');
                });
            }
        });
    </script>
</body>
</html>