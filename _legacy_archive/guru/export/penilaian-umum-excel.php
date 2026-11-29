<?php
session_start();
include "../../koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'guru') {
    exit("Akses ditolak");
}

$id_guru = $_SESSION['id_guru'];
$id_anak = intval($_GET['id_anak'] ?? 0);

$bulan = intval($_GET['bulan'] ?? date('m'));
$tahun = intval($_GET['tahun'] ?? date('Y'));

if ($id_anak <= 0) exit("ID anak tidak valid");

/* VALIDASI ANAK */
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

/* AMBIL DATA BULANAN */
$data = $conn->prepare("
    SELECT *
    FROM penilaian_umum
    WHERE id_anak = ?
      AND MONTH(tanggal_nilai) = ?
      AND YEAR(tanggal_nilai) = ?
    ORDER BY tanggal_nilai ASC
");
$data->bind_param("iii", $id_anak, $bulan, $tahun);
$data->execute();
$nilai = $data->get_result();

/* HEADER EXCEL */
$filename = "Rekap_Penilaian_Umum_{$bulan}_{$tahun}_{$anak['nama_anak']}.xls";
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=\"$filename\"");
?>

<table border="1" cellpadding="6">
<tr>
    <th colspan="9" style="font-size:16px;text-align:center;">
        REKAP PENILAIAN UMUM BULAN <?= $bulan ?>/<?= $tahun ?>
    </th>
</tr>
<tr>
    <td><b>Nama Anak</b></td>
    <td colspan="8"><?= $anak['nama_anak'] ?></td>
</tr>
<tr>
    <td><b>Kelas</b></td>
    <td colspan="8"><?= $anak['nama_kelas'] ?></td>
</tr>

<tr>
    <th>Tanggal</th>
    <th>Motorik</th>
    <th>Kognitif</th>
    <th>Sosial</th>
    <th>Agama & Moral</th>
    <th>Emosi</th>
    <th>Bahasa</th>
    <th>Deskripsi</th>
    <th>Catatan Guru</th>
</tr>

<?php if ($nilai->num_rows == 0): ?>
<tr><td colspan="9" align="center">Tidak ada penilaian umum</td></tr>
<?php endif; ?>

<?php while ($r = $nilai->fetch_assoc()): ?>
<tr>
    <td><?= date('d-m-Y', strtotime($r['tanggal_nilai'])) ?></td>
    <td align="center"><?= $r['motorik'] ?></td>
    <td align="center"><?= $r['kognitif'] ?></td>
    <td align="center"><?= $r['sosial'] ?></td>
    <td align="center"><?= $r['agama_moral'] ?></td>
    <td align="center"><?= $r['kepribadian_emosi'] ?></td>
    <td align="center"><?= $r['bahasa'] ?></td>
    <td><?= $r['deskripsi'] ?></td>
    <td><?= $r['catatan_guru'] ?></td>
</tr>
<?php endwhile; ?>
</table>
