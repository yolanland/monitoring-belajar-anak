<?php
session_start();
include "../../koneksi.php";
require "../../vendor/autoload.php";

use Dompdf\Dompdf;

/* ======================
   CEK AKSES
====================== */
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'guru') {
    exit("Akses ditolak");
}

$id_guru = $_SESSION['id_guru'];
$id_anak = intval($_GET['id_anak'] ?? 0);
$bulan   = intval($_GET['bulan'] ?? date('m'));
$tahun   = intval($_GET['tahun'] ?? date('Y'));

if ($id_anak <= 0) exit("ID anak tidak valid");

/* ======================
   VALIDASI ANAK
====================== */
$cek = $conn->prepare("
    SELECT a.nama_anak, k.nama_kelas
    FROM anak a
    JOIN kelas k ON a.id_kelas = k.id_kelas
    WHERE a.id_anak = ? AND k.id_guru = ?
");
$cek->bind_param("ii", $id_anak, $id_guru);
$cek->execute();
$anak = $cek->get_result()->fetch_assoc();

if (!$anak) exit("Data tidak valid");

/* ======================
   DATA IQRO BULANAN
====================== */
$q = $conn->prepare("
    SELECT *
    FROM penilaian_iqro
    WHERE id_anak = ?
      AND MONTH(tanggal_nilai) = ?
      AND YEAR(tanggal_nilai) = ?
    ORDER BY tanggal_nilai ASC
");
$q->bind_param("iii", $id_anak, $bulan, $tahun);
$q->execute();
$data = $q->get_result();

/* ======================
   HTML PDF
====================== */
$html = "
<style>
body {
    font-family: DejaVu Sans, sans-serif;
    font-size: 11px;
}
h3 {
    text-align: center;
    margin-bottom: 8px;
}
table {
    width: 100%;
    border-collapse: collapse;
}
th, td {
    border: 1px solid #000;
    padding: 5px;
}
th {
    background: #eee;
    text-align: center;
}
.info td {
    border: none;
    padding: 3px;
}
</style>

<h3>REKAP PENILAIAN IQRO BULAN {$bulan}/{$tahun}</h3>
<p>
    <b>Nama:</b> {$anak['nama_anak']}<br>
    <b>Kelas:</b> {$anak['nama_kelas']}
</p>


<table>
<tr>
    <th width='10%'>Tanggal</th>
    <th width='8%'>Jilid</th>
    <th width='8%'>Halaman</th>
    <th width='10%'>Nilai</th>
    <th width='32%'>Deskripsi</th>
    <th width='32%'>Catatan Guru</th>
</tr>
";

if ($data->num_rows == 0) {
    $html .= "
    <tr>
        <td colspan='6' align='center'>Tidak ada data penilaian Iqro</td>
    </tr>";
} else {
    while ($r = $data->fetch_assoc()) {
        $html .= "
        <tr>
            <td align='center'>".date('d-m-Y', strtotime($r['tanggal_nilai']))."</td>
            <td align='center'>".htmlspecialchars($r['jilid'])."</td>
            <td align='center'>".htmlspecialchars($r['halaman'])."</td>
            <td align='center'>".htmlspecialchars($r['nilai'])."</td>
            <td>".nl2br(htmlspecialchars($r['deskripsi']))."</td>
            <td>".nl2br(htmlspecialchars($r['catatan_guru']))."</td>
        </tr>";
    }
}

$html .= "</table>";

/* ======================
   GENERATE PDF
====================== */
$dompdf = new Dompdf([
    'isRemoteEnabled' => true
]);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'landscape');
$dompdf->render();

$filename = "Rekap_Penilaian_IQRO_{$bulan}_{$tahun}_".preg_replace('/\s+/', '_', $anak['nama_anak']).".pdf";
$dompdf->stream($filename, ["Attachment" => true]);
