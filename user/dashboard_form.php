<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Form Pengajuan Pinjaman</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">

    <div id="termsModal" class="fixed inset-0 bg-gray-900 bg-opacity-75 flex items-center justify-center z-50">
        <div class="bg-white rounded-lg shadow-xl p-6 w-full max-w-md mx-4">
            <h5 class="text-xl font-bold mb-4">Syarat dan Ketentuan Pinjaman</h5>
            <div>
                <h6 class="font-semibold">Peraturan:</h6>
                <ol class="list-decimal list-inside space-y-2 text-gray-700">
                    <li>Pengembalian sesuai tanggal japo.</li>
                    <li>Lewat sehari denda 10k, hanya berlaku 2 hari saja.</li>
                    <li>Lewat 3 hari dari tanggal japo, bunga 2 kali lipat, diperpanjang 1 Minggu dihitung dari tanggal japo.</li>
                    <li>Jika menghilang/tidak ada kabar, siap VIRAL.</li>
                </ol>
            </div>
            <div class="mt-6 flex justify-end gap-4">
                <a href="disagree_logout.php" class="px-4 py-2 bg-red-600 text-white font-semibold rounded-lg hover:bg-red-700">Tidak Setuju</a>
                <button type="button" id="agreeButton" class="px-4 py-2 bg-green-600 text-white font-semibold rounded-lg hover:bg-green-700">Setuju</button>
            </div>
        </div>
    </div>

    <div class="container mx-auto mt-10 p-4">
        <div id="loanFormContainer" class="hidden bg-white p-8 rounded-lg shadow-md">
            <h3 class="text-2xl font-bold mb-2">Form Pengajuan Pinjaman</h3>
            <p class="text-gray-600 mb-6">Silakan lengkapi semua data di bawah ini dengan benar.</p>
            <hr class="mb-6">
            <form id="loanForm" action="../auth_logic/proses-pinjaman.php" method="POST" enctype="multipart/form-data" class="space-y-6">

                <div>
                    <label for="namaLengkap" class="block text-sm font-medium text-gray-700 mb-1">1. Nama Lengkap (Sesuai KTP)</label>
                    <input type="text" class="mt-1 block w-full px-3 py-2 bg-white border border-gray-300 rounded-md shadow-sm" id="namaLengkap" name="nama_lengkap" required>
                </div>
                
                <div>
                    <label for="alamat" class="block text-sm font-medium text-gray-700 mb-1">2. Alamat Lengkap (Sesuai KTP)</label>
                    <textarea id="alamat" name="alamat" rows="3" class="mt-1 block w-full px-3 py-2 bg-white border border-gray-300 rounded-md shadow-sm" required></textarea>
                </div>
                
                <div>
                    <label for="nilaiPinjaman" class="block text-sm font-medium text-gray-700 mb-1">3. Nilai Peminjaman (Rp)</label>
                    <input type="number" class="mt-1 block w-full px-3 py-2 bg-white border border-gray-300 rounded-md shadow-sm" id="nilaiPinjaman" name="nilai_pinjaman" placeholder="Contoh: 800000" required>
                </div>

                <div>
                    <label for="fotoKtp" class="block text-sm font-medium text-gray-700 mb-1">4. Foto KTP</label>
                    <input type="file" id="fotoKtp" name="foto_ktp" accept="image/png, image/jpeg" required class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                </div>

                <div>
                    <label for="fotoSelfie" class="block text-sm font-medium text-gray-700 mb-1">5. Foto Selfie (Pegang KTP)</label>
                    <input type="file" id="fotoSelfie" name="foto_selfie" accept="image/png, image/jpeg" required class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">6. Share Location</label>
                    <p id="locationStatus" class="text-xs text-gray-500 mt-1 mb-2">Mencoba mendeteksi lokasi otomatis... atau paste link Google Maps di bawah.</p>
                    <input type="text" id="gmapsLink" placeholder="Paste link Google Maps di sini" class="mt-1 block w-full px-3 py-2 bg-white border border-gray-300 rounded-md shadow-sm mb-2">
                    <button type="button" id="getLocation" class="px-3 py-2 text-sm font-medium text-white bg-teal-500 rounded-lg hover:bg-teal-600 disabled:bg-gray-400">Gunakan Lokasi Saat Ini (Jika Gagal)</button>
                    <input type="hidden" name="latitude" id="latitude" required>
                    <input type="hidden" name="longitude" id="longitude" required>
                </div>

                <div>
                    <label for="fotoRumah" class="block text-sm font-medium text-gray-700 mb-1">7. Foto Rumah</label>
                    <input type="file" id="fotoRumah" name="foto_rumah" accept="image/png, image/jpeg" required class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                </div>

                <div>
                    <label for="videoPerjanjian" class="block text-sm font-medium text-gray-700 mb-1">8. Video Perjanjian</label>
                    <input type="file" id="videoPerjanjian" name="video_perjanjian" accept="video/mp4" required class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                </div>

                <div>
                    <label for="noHp" class="block text-sm font-medium text-gray-700 mb-1">9. No HP / WA</label>
                    <input type="tel" class="mt-1 block w-full px-3 py-2 bg-white border border-gray-300 rounded-md shadow-sm" id="noHp" name="no_hp" required>
                </div>

                <button type="submit" class="w-full px-4 py-3 font-bold text-white bg-green-600 rounded-lg hover:bg-green-700">Kirim Pengajuan</button>
            </form>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const termsModal = document.getElementById('termsModal');
            const loanFormContainer = document.getElementById('loanFormContainer');
            const agreeButton = document.getElementById('agreeButton');
            
            if (termsModal) {
                agreeButton.addEventListener('click', () => {
                    termsModal.classList.add('hidden');
                    loanFormContainer.classList.remove('hidden');
                    attemptAutoLocation(); 
                });
            } else {
                loanFormContainer.classList.remove('hidden');
                attemptAutoLocation();
            }

            const getLocationButton = document.getElementById('getLocation');
            const locationStatus = document.getElementById('locationStatus');
            const latitudeInput = document.getElementById('latitude');
            const longitudeInput = document.getElementById('longitude');
            const gmapsLinkInput = document.getElementById('gmapsLink');

            const fetchCurrentPosition = () => {
                if ('geolocation' in navigator) {
                    locationStatus.textContent = "Mendeteksi lokasi...";
                    navigator.geolocation.getCurrentPosition(position => {
                        latitudeInput.value = position.coords.latitude;
                        longitudeInput.value = position.coords.longitude;
                        locationStatus.textContent = `✅ Lokasi otomatis berhasil didapat!`;
                        getLocationButton.disabled = true;
                        getLocationButton.textContent = 'Lokasi Ditemukan';
                        gmapsLinkInput.value = `https://www.google.com/maps?q=$${position.coords.latitude},${position.coords.longitude}`;
                    }, error => { 
                        locationStatus.textContent = "❌ Gagal mendapatkan lokasi otomatis. Silakan klik tombol atau paste link."; 
                    });
                } else { 
                    alert("Geolocation tidak didukung di browser ini.");
                    locationStatus.textContent = "Geolocation tidak didukung.";
                }
            };

            const attemptAutoLocation = () => {
                fetchCurrentPosition();
            };

            getLocationButton.addEventListener('click', fetchCurrentPosition);

            gmapsLinkInput.addEventListener('input', () => {
                const url = gmapsLinkInput.value;
                const regex = /@(-?\d+\.\d+),(-?\d+\.\d+)/;
                const match = url.match(regex);

                if (match && match[1] && match[2]) {
                    latitudeInput.value = match[1];
                    longitudeInput.value = match[2];
                    locationStatus.textContent = `✅ Lokasi berhasil diekstrak dari link!`;
                    getLocationButton.disabled = true;
                    getLocationButton.textContent = 'Lokasi Ditemukan';
                }
            });
        });
    </script>
</body>
</html>