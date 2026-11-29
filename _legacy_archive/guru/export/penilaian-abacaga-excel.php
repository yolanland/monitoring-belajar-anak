<?php
session_start();
include "../../koneksi.php";

/* ==========================
   CEK AKSES
========================== */
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'guru') {
    exit("Akses ditolak");
}

$id_guru = $_SESSION['id_guru'];
$id_anak = intval($_GET['id_anak'] ?? 0);

$bulan = intval($_GET['bulan'] ?? date('m'));
$tahun = intval($_GET['tahun'] ?? date('Y'));

if ($id_anak <= 0) {
    exit("ID anak tidak valid");
}

/* ==========================
   VALIDASI ANAK MILIK GURU
========================== */
$cek = $conn->prepare("
    SELECT a.nama_anak, k.nama_kelas
    FROM anak a
    JOIN kelas k ON a.id_kelas = k.id_kelas
    WHERE a.id_anak = ? AND k.id_guru = ?
");
$cek->bind_param("ii", $id_anak, $id_guru);
$cek->execute();
$anak = $cek->get_result()->fetch_assoc();

if (!$anak) {
    exit("Data tidak valid / bukan kelas Anda");
}

/* ==========================
   DATA ABACAGA BULANAN
========================== */
$q = $conn->prepare("
    SELECT *
    FROM penilaian_abacaga
    WHERE id_anak = ?
      AND MONTH(tanggal_nilai) = ?
      AND YEAR(tanggal_nilai) = ?
    ORDER BY tanggal_nilai ASC
");
$q->bind_param("iii", $id_anak, $bulan, $tahun);
$q->execute();
$data = $q->get_result();

/* ==========================
   HEADER EXCEL
========================== */
$filename = "Rekap_ABACAGA_{$bulan}_{$tahun}_" .
            preg_replace('/\s+/', '_', $anak['nama_anak']) . ".xls";

header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");
?>

<table border="1" cellpadding="6">
    <!-- JUDUL -->
    <tr>
        <th colspan="6" style="font-size:16px; text-align:center;">
            REKAP PENILAIAN ABACAGA BULAN <?= $bulan ?>/<?= $tahun ?>
        </th>
    </tr>

    <!-- INFO ANAK -->
    <tr>
        <td><strong>Nama</strong></td>
        <td colspan="5"><?= htmlspecialchars($anak['nama_anak']) ?></td>
    </tr>
    <tr>
        <td><strong>Kelas</strong></td>
        <td colspan="5"><?= htmlspecialchars($anak['nama_kelas']) ?></td>
    </tr>

    <!-- HEADER -->
    <tr>
        <th width="12%">Tanggal</th>
        <th width="12%">Jilid</th>
        <th width="12%">Halaman</th>
        <th width="12%">Nilai</th>
        <th width="26%">Deskripsi</th>
        <th width="26%">Catatan Guru</th>
    </tr>

    <!-- DATA -->
    <?php if ($data->num_rows == 0): ?>
        <tr>
            <td colspan="6" align="center">Tidak ada data penilaian ABACAGA</td>
        </tr>
    <?php else: ?>
        <?php while ($r = $data->fetch_assoc()): ?>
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
