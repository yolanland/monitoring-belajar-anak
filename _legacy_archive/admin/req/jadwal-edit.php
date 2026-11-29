<?php
session_start();
include "../../koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../login.php");
    exit();
}

$id_jadwal = $_POST['id_jadwal'];
$id_kelas  = $_POST['id_kelas'];
$kegiatan  = $_POST['kegiatan']; // manual input admin

// Validasi
if (empty($id_jadwal) || empty($id_kelas) || empty($kegiatan)) {
    header("Location: ../jadwal-edit.php?id=$id_jadwal&error=Semua field wajib diisi");
    exit();
}

// Update
$sql = "UPDATE jadwal SET id_kelas = '$id_kelas', kegiatan = '$kegiatan' WHERE id_jadwal = '$id_jadwal'";

if ($conn->query($sql)) {
    header("Location: ../jadwal.php?success=Jadwal berhasil diupdate");
} else {
    header("Location: ../jadwal-edit.php?id=$id_jadwal&error=Gagal mengupdate jadwal");
}
exit();
