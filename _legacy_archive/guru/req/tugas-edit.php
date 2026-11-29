<?php
session_start();
include "../../koneksi.php";

if ($_SESSION['role'] != 'guru') {
    header("Location: ../login.php"); exit();
}

$id_guru  = $_SESSION['id_guru'];
$id_tugas = (int)$_POST['id_tugas'];

$judul     = $_POST['judul'];
$deskripsi = $_POST['deskripsi'];
$id_kelas  = $_POST['id_kelas'];
$deadline  = $_POST['deadline'];

$conn->query("
    UPDATE tugas SET
        judul='$judul',
        deskripsi='$deskripsi',
        id_kelas='$id_kelas',
        deadline='$deadline',
        status=IF(deadline < NOW(), 'selesai', 'aktif')
    WHERE id_tugas=$id_tugas
    AND id_guru='$id_guru'
");

header("Location: ../tugas-anak.php");
