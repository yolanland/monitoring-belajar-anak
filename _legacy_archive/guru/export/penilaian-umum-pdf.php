<?php
session_start();
include "../../koneksi.php";
require "../../vendor/autoload.php";

use Dompdf\Dompdf;

if ($_SESSION['role'] !== 'guru') exit;

$id_guru = $_SESSION['id_guru'];
$id_anak = intval($_GET['id_anak'] ?? 0);

$bulan = intval($_GET['bulan'] ?? date('m'));
$tahun = intval($_GET['tahun'] ?? date('Y'));

/* VALIDASI */
$cek = $conn->prepare("
    SELECT a.nama_anak, k.nama_kelas
    FROM anak a JOIN kelas k ON a.id_kelas = k.id_kelas
    WHERE a.id_anak=? AND k.id_guru=?
");
$cek->bind_param("ii", $id_anak, $id_guru);
$cek->execute();
$anak = $cek->get_result()->fetch_assoc();
if (!$anak) exit("Data tidak valid");

/* DATA BULANAN */
$q = $conn->prepare("
    SELECT * FROM penilaian_umum
    WHERE id_anak=?
      AND MONTH(tanggal_nilai)=?
      AND YEAR(tanggal_nilai)=?
    ORDER BY tanggal_nilai ASC
");
$q->bind_param("iii", $id_anak, $bulan, $tahun);
$q->execute();
$data = $q->get_result();

/* HTML */
$html = "
<style>
    body { font-family: DejaVu Sans; font-size:11px; }
    table { width:100%; border-collapse:collapse; }
    th,td { border:1px solid #000; padding:5px; }
    th { background:#eee; }
</style>

<h3 align='center'>REKAP PENILAIAN UMUM BULAN $bulan/$tahun</h3>
<p>
    <b>Nama:</b> {$anak['nama_anak']}<br>
    <b>Kelas:</b> {$anak['nama_kelas']}
</p>

<table>
<tr>
    <th>Tanggal</th>
    <th>Motorik</th>
    <th>Kognitif</th>
    <th>Sosial</th>
    <th>Agama</th>
    <th>Emosi</th>
    <th>Bahasa</th>
    <th>Deskripsi</th>
    <th>Catatan Guru</th>
    </tr>
";
if ($data->num_rows == 0) {
    $html .= "
    <tr>
        <td colspan='9' align='center'>Tidak ada data penilaian umum</td>
    </tr>";
} else {
    while ($r = $data->fetch_assoc()) {
        $html .= "
        <tr>
            <td align='center'>".date('d-m-Y', strtotime($r['tanggal_nilai']))."</td>
            <td align='center'>{$r['motorik']}</td>
            <td align='center'>{$r['kognitif']}</td>
            <td align='center'>{$r['sosial']}</td>
            <td align='center'>{$r['agama_moral']}</td>
            <td align='center'>{$r['kepribadian_emosi']}</td>
            <td align='center'>{$r['bahasa']}</td>
            <td>{$r['deskripsi']}</td>
            <td>{$r['catatan_guru']}</td>
        </tr>";
    }
}
$html .= "</table>";

$dompdf = new Dompdf();
$dompdf->loadHtml($html);
$dompdf->setPaper('A4','landscape');
$dompdf->render();


$filename = "Rekap_Penilaian_Umum_{$bulan}_{$tahun}_".preg_replace('/\s+/', '_', $anak['nama_anak']).".pdf";
$dompdf->stream($filename, ["Attachment" => true]);