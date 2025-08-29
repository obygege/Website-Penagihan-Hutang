<?php
session_start();
if (!isset($_SESSION['loggedin'])) {
    header('Location: ../index.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard User</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">

    <div class="bg-white p-8 rounded-lg shadow-md max-w-lg mx-auto text-center">
        <h1 class="text-2xl font-bold mb-2">Selamat Datang, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h1>
        <p class="text-gray-600 mb-8">Apa yang ingin Anda lakukan hari ini?</p>
        
        <div class="flex flex-col sm:flex-row gap-4 justify-center">
            <a href="dashboard_form.php" class="w-full sm:w-auto px-6 py-4 bg-green-600 text-white font-semibold rounded-lg hover:bg-green-700 transition duration-300">
                Ajukan Pinjaman
            </a>
            
            <a href="dashboard_status.php" class="w-full sm:w-auto px-6 py-4 bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700 transition duration-300">
                Cek Status Pinjaman
            </a>
        </div>
        
        <div class="mt-8">
             <a href="logout.php" class="text-sm text-red-600 hover:underline">Logout</a>
        </div>
    </div>

</body>
</html>