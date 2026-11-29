<?php
require "../vendor/autoload.php";
include "../koneksi.php";

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx";

$id_anak = $_GET['id_anak'];

$data = $conn->query("
  SELECT minggu_ke, nilai_akhir, kategori
  FROM hasil_smart WHERE id_anak='$id_anak'
");

$excel = new Spreadsheet();
$sheet = $excel->getActiveSheet();
$sheet->fromArray(['Minggu','Nilai','Kategori'],null,'A1');

$row=2;
while($d=$data->fetch_assoc()){
  $sheet->fromArray([$d['minggu_ke'],$d['nilai_akhir'],$d['kategori']],null,"A$row");
  $row++;
}

$writer = new Xlsx($excel);
$writer->save("rekap_nilai.xlsx");
