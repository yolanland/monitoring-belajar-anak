<?php
session_start();
include "../../koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../login.php");
    exit();
}

$id_kelas  = $_POST['id_kelas'];
$kegiatan  = $_POST['kegiatan']; // manual input admin

if (empty($id_kelas) || empty($kegiatan)) {
    header("Location: ../jadwal-add.php?error=Semua field wajib diisi");
    exit();
}

$sql = "INSERT INTO jadwal (id_kelas, kegiatan) 
        VALUES ('$id_kelas', '$kegiatan')";

if ($conn->query($sql)) {
    header("Location: ../jadwal.php?success=Jadwal berhasil ditambahkan");
} else {
    header("Location: ../jadwal-add.php?error=Gagal menambah jadwal");
}
