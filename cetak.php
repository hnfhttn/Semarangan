<?php
require('fpdf/fpdf.php');
include('phpqrcode/qrlib.php'); // library QRCode (unduh phpqrcode)

// Ambil data dari form
$nama = $_POST['nama'];
$wa = $_POST['wa'];
$tempat = $_POST['tempat'];
$makanan = $_POST['makanan'];
$minuman = $_POST['minuman'];

// Ambil harga angka dari string
function getHarga($text) {
    preg_match('/Rp\s?([\d\.]+)/', $text, $matches);
    return isset($matches[1]) ? (int) str_replace('.', '', $matches[1]) : 0;
}

$hargaTempat = getHarga($tempat);
$hargaMakanan = getHarga($makanan);
$hargaMinuman = getHarga($minuman);
$total = $hargaTempat + $hargaMakanan + $hargaMinuman;

// Nomor tiket unik
$noTiket = "INV-".date('Ymd').'-'.rand(1000,9999);

// === Data untuk QR Code ===
$qrData = "No. Invoice: $noTiket\n".
          "Nama: $nama\n".
          "No. WA: $wa\n".
          "Pesanan:\n".
          "- $tempat (Rp ".number_format($hargaTempat,0,",",".").")\n".
          "- $makanan (Rp ".number_format($hargaMakanan,0,",",".").")\n".
          "- $minuman (Rp ".number_format($hargaMinuman,0,",",".").")\n".
          "TOTAL: Rp ".number_format($total,0,",",".");

// === Buat QR Code (dengan data di atas) ===
$qrFile = tempnam(sys_get_temp_dir(), 'qr') . ".png";
QRcode::png($qrData, $qrFile, QR_ECLEVEL_L, 4);

// Buat PDF
$pdf = new FPDF();
$pdf->AddPage();
$pdf->SetMargins(15, 15, 15);

// === BORDER MENGELILINGI SELURUH HALAMAN ===
$pdf->Rect(5, 5, 200, 287); // Border luar halaman A4

// === Logo kiri atas ===
if (file_exists("log.jpg")) {
    $pdf->Image("log.jpg", 15, 12, 25);
}

// === Judul di tengah ===
$pdf->SetY(15);
$pdf->SetFont('Arial','B',14);
$pdf->Cell(0,8,'PEMERINTAH KOTA SEMARANG',0,1,'C');
$pdf->SetFont('Arial','B',12);
$pdf->Cell(0,7,'BUKTI PEMESANAN SEMARANGAN',0,1,'C');
$pdf->SetFont('Arial','I',9);
$pdf->Cell(0,7,"No. Invoice: $noTiket",0,1,'R');
$pdf->Ln(5);

// === Identitas Pemesan ===
$pdf->SetFont('Arial','',10);
$pdf->Cell(30,6,'Nama',0,0);
$pdf->Cell(3,6,':',0,0);
$pdf->Cell(100,6,$nama,0,1);

$pdf->Cell(30,6,'No. WA',0,0);
$pdf->Cell(3,6,':',0,0);
$pdf->Cell(100,6,$wa,0,1);

$pdf->Cell(30,6,'Tanggal',0,0);
$pdf->Cell(3,6,':',0,0);
$pdf->Cell(100,6,date('d-m-Y H:i:s'),0,1);
$pdf->Ln(8);

// === Tabel Pesanan ===
$pdf->SetFont('Arial','B',10);
$pdf->Cell(80,8,'Pesanan',1,0,'C');
$pdf->Cell(50,8,'Harga',1,0,'C');
$pdf->Cell(50,8,'Keterangan',1,1,'C');

$pdf->SetFont('Arial','',9);
// Bersihkan nama tempat dari harga untuk tampilan
$namaTempat = preg_replace('/ - Rp \d+\.?\d*/', '', $tempat);
$pdf->Cell(80,8,$namaTempat,1,0);
$pdf->Cell(50,8,'Rp '.number_format($hargaTempat,0,",","."),1,0,'R');
$pdf->Cell(50,8,'Tiket Masuk',1,1,'C');

$namaMakanan = preg_replace('/ - Rp \d+\.?\d*/', '', $makanan);
$pdf->Cell(80,8,$namaMakanan,1,0);
$pdf->Cell(50,8,'Rp '.number_format($hargaMakanan,0,",","."),1,0,'R');
$pdf->Cell(50,8,'Makanan Khas',1,1,'C');

$namaMinuman = preg_replace('/ - Rp \d+\.?\d*/', '', $minuman);
$pdf->Cell(80,8,$namaMinuman,1,0);
$pdf->Cell(50,8,'Rp '.number_format($hargaMinuman,0,",","."),1,0,'R');
$pdf->Cell(50,8,'Minuman',1,1,'C');

// === Total ===
$pdf->SetFont('Arial','B',10);
$pdf->Cell(80,8,'TOTAL',1,0,'R');
$pdf->Cell(50,8,'Rp '.number_format($total,0,",","."),1,0,'R');
$pdf->Cell(50,8,'',1,1,'C');
$pdf->Ln(10);

// === QR Code + Tanda tangan di bawah tabel ===
$y = $pdf->GetY();

// QR di kiri
$pdf->Image($qrFile, 15, $y, 35);
$pdf->SetFont('Arial','I',8);
$pdf->SetXY(15, $y + 36);
$pdf->Cell(35,5,'Scan Untuk Verifikasi',0,0,'C');

// Tanda tangan kanan
$pdf->SetFont('Arial','',10);
$pdf->SetXY(130, $y);
$pdf->Cell(60,6,'Panitia Semarangan',0,1,'C');

$pdf->SetXY(130, $y + 8);
$pdf->Cell(60,6,'Semarang, '.date('d-m-Y'),0,1,'C');

if (file_exists("ttdbg.png")) {
    $pdf->Image("ttdbg.png", 145, $y+15, 30);
}

$pdf->SetXY(130, $y + 35);
$pdf->Cell(60,6,'______________________',0,1,'C');
$pdf->SetXY(130, $y + 40);
$pdf->Cell(60,6,'Hanifah Titian Ghaisani Purnama',0,1,'C');

// Hapus file QR sementara
unlink($qrFile);

// Output PDF
$pdf->Output('I', 'bukti_pemesanan_'.$noTiket.'.pdf');
?>