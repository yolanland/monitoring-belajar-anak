<?php
session_start();
include "../../koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'guru') {
    exit("Akses ditolak");
}

$id_guru = $_SESSION['id_guru'];
$id_anak = intval($_GET['id_anak'] ?? 0);
$bulan   = intval($_GET['bulan'] ?? date('m')); // default bulan ini
$tahun   = intval($_GET['tahun'] ?? date('Y')); // default tahun ini

if ($id_anak <= 0) exit("ID anak tidak valid");

/* ==========================
   VALIDASI ANAK
========================== */
$info = $conn->prepare("
    SELECT a.nama_anak, k.nama_kelas
    FROM anak a
    JOIN kelas k ON a.id_kelas = k.id_kelas
    WHERE a.id_anak = ? AND k.id_guru = ?
");
$info->bind_param("ii", $id_anak, $id_guru);
$info->execute();
$anak = $info->get_result()->fetch_assoc();

if (!$anak) exit("Data tidak valid");

/* ==========================
   DATA IQRO BULANAN
========================== */
$data = $conn->prepare("
    SELECT *
    FROM penilaian_iqro
    WHERE id_anak = ?
      AND MONTH(tanggal_nilai) = ?
      AND YEAR(tanggal_nilai) = ?
    ORDER BY tanggal_nilai ASC
");
$data->bind_param("iii", $id_anak, $bulan, $tahun);
$data->execute();
$res = $data->get_result();

/* ==========================
   HEADER EXCEL
========================== */
$filename = "Rekap_Penilaian_IQRO_{$bulan}_{$tahun}_" .
            preg_replace('/\s+/', '_', $anak['nama_anak']) . ".xls";

header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");
?>

<table border="1" cellpadding="6">
    <!-- JUDUL -->
    <tr>
        <th colspan="6" style="font-size:16px;text-align:center;">
            REKAP PENILAIAN IQRO BULAN <?= $bulan ?>/<?= $tahun ?>
        </th>
    </tr>

    <!-- INFO ANAK -->
    <tr>
        <td width="15%"><b>Nama Anak</b></td>
        <td colspan="5"><?= htmlspecialchars($anak['nama_anak']) ?></td>
    </tr>
    <tr>
        <td><b>Kelas</b></td>
        <td colspan="5"><?= htmlspecialchars($anak['nama_kelas']) ?></td>
    </tr>

    <!-- HEADER -->
    <tr>
        <th width="12%">Tanggal</th>
        <th width="10%">Jilid</th>
        <th width="10%">Halaman</th>
        <th width="10%">Nilai</th>
        <th width="29%">Deskripsi</th>
        <th width="29%">Catatan Guru</th>
    </tr>

    <!-- DATA -->
    <?php if ($res->num_rows == 0): ?>
        <tr>
            <td colspan="6" align="center">Tidak ada data penilaian Iqro</td>
        </tr>
    <?php else: ?>
        <?php while ($r = $res->fetch_assoc()): ?>
        <tr>
            <td><?= date('d-m-Y', strtotime($r['tanggal_nilai'])) ?></td>
            <td align="center"><?= $r['jilid'] ?></td>
            <td align="center"><?= $r['halaman'] ?></td>
            <td align="center"><?= $r['nilai'] ?></td>
            <td><?= $r['deskripsi'] ?></td>
            <td><?= $r['catatan_guru'] ?></td>
        </tr>
        <?php endwhile; ?>
    <?php endif; ?>
</table>
