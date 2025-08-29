<?php
session_start();
require_once '../koneksi/koneksi.php';
require_once '../vendor/autoload.php';

if (!isset($_SESSION['loggedin']) || !isset($_SESSION['user_id'])) {
    die("Akses ditolak. Anda harus login.");
}

$pengajuanId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$pengajuanId) {
    die("ID pengajuan tidak valid.");
}

$userId = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT p.*, u.email FROM pengajuan_pinjaman p JOIN users u ON p.user_id = u.id WHERE p.id = ? AND p.user_id = ?");
$stmt->bind_param("ii", $pengajuanId, $userId);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    die("Data pengajuan tidak ditemukan atau Anda tidak memiliki hak akses.");
}
$data = $result->fetch_assoc();
$stmt->close();
$conn->close();

class PDF extends FPDF
{
    function Header()
    {
        $this->SetFont('Arial', 'B', 14);
        $this->Cell(0, 10, 'SURAT PERJANJIAN PINJAMAN DANA', 0, 1, 'C');
        $this->Ln(5);
    }

    function Footer()
    {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 10, 'Halaman ' . $this->PageNo(), 0, 0, 'C');
    }

    function BodyContent($data)
    {
        $this->SetFont('Arial', '', 11);
        $this->MultiCell(0, 7, "Pada hari ini, " . date('d F Y', strtotime($data['tanggal_pengajuan'])) . ", telah dibuat perjanjian pinjaman dana antara pihak-pihak berikut:");
        $this->Ln(5);

        $this->SetFont('Arial', 'B', 11);
        $this->Cell(50, 7, "Pihak Pertama (Pemberi Pinjaman)");
        $this->SetFont('Arial', '', 11);
        $this->Cell(0, 7, ": Anggi Suryani (Contoh)");
        $this->Ln();
        
        $this->SetFont('Arial', 'B', 11);
        $this->Cell(50, 7, "Pihak Kedua (Peminjam)");
        $this->SetFont('Arial', '', 11);
        $this->Cell(0, 7, ": " . htmlspecialchars($data['nama_lengkap']));
        $this->Ln();
        $this->Cell(50, 7, "");
        $this->MultiCell(0, 7, htmlspecialchars($data['alamat']));
        $this->Ln(5);
        
        $this->MultiCell(0, 7, "Pihak Pertama dengan ini memberikan pinjaman dana kepada Pihak Kedua sebesar Rp " . number_format($data['nilai_pinjaman'], 0, ',', '.') . ".");
        $this->MultiCell(0, 7, "Pihak Kedua setuju untuk mengembalikan seluruh dana pinjaman paling lambat pada tanggal " . date('d F Y', strtotime($data['jatuh_tempo'])) . ".");
        $this->Ln(5);

        $this->SetFont('Arial', 'B', 11);
        $this->Cell(0, 7, "Syarat dan Ketentuan:", 0, 1);
        $this->SetFont('Arial', '', 11);
        $this->MultiCell(0, 7, "1. Pengembalian sesuai tanggal jatuh tempo.\n2. Keterlambatan pengembalian akan dikenakan denda sesuai kebijakan yang berlaku.\n3. Pihak Kedua bersedia data pribadinya dipublikasikan jika terjadi gagal bayar atau melarikan diri.");
        $this->Ln(10);
        
        $this->Cell(100, 10, 'Pihak Kedua (Peminjam)', 0, 0, 'C');
        $this->Cell(100, 10, 'Pihak Pertama (Pemberi Pinjaman)', 0, 1, 'C');
        $this->Ln(15);
        
        if (file_exists('../' . $data['tanda_tangan_path'])) {
            $this->Image('../' . $data['tanda_tangan_path'], 40, $this->GetY(), 40, 0, 'PNG');
        } else {
            $this->Cell(100, 10, '(Tanda Tangan Tidak Ditemukan)', 0, 0, 'C');
        }

        $this->Cell(100, 10, '(_________________________)', 0, 1, 'C');
        $this->Ln(5);

        $this->SetFont('Arial', 'B', 11);
        $this->Cell(100, 7, htmlspecialchars($data['nama_lengkap']), 0, 0, 'C');
        $this->Cell(100, 7, 'Anggi Suryani', 0, 1, 'C');
    }
}

$pdf = new PDF();
$pdf->AddPage();
$pdf->BodyContent($data);
$pdf->Output('D', 'Surat_Perjanjian_' . str_replace(' ', '_', $data['nama_lengkap']) . '.pdf');
?>