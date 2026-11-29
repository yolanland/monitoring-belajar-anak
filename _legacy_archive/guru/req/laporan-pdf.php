<?php
session_start();
include "../koneksi.php";
require "../vendor/autoload.php";

use Dompdf\Dompdf;

$id_anak = $_GET['id_anak'];
$minggu  = $_GET['minggu'];

$anak = $conn->query("SELECT nama_anak FROM anak WHERE id_anak='$id_anak'")->fetch_assoc();
$hasil = $conn->query("
  SELECT * FROM hasil_smart 
  WHERE id_anak='$id_anak' AND minggu_ke='$minggu'
")->fetch_assoc();

$html = "
<h3>Laporan Perkembangan Anak</h3>
<p>Nama: {$anak['nama_anak']}</p>
<p>Minggu ke-$minggu</p>
<p>Nilai Akhir: ".number_format($hasil['nilai_akhir'],2)."</p>
<p>Kategori: {$hasil['kategori']}</p>
";

$pdf = new Dompdf();
$pdf->loadHtml($html);
$pdf->render();

$namaFile = "laporan_{$id_anak}_{$minggu}.pdf";
file_put_contents("../assets/uploads/laporan/".$namaFile, $pdf->output());

$conn->query("
  INSERT INTO laporan (id_anak, tanggal_laporan, file_laporan)
  VALUES ('$id_anak', CURDATE(), '$namaFile')
");

header("Location: ../guru/laporan.php");
