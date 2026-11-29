<?php
session_start();
include "../../koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../login.php");
    exit();
}

$id = $_POST['id_kegiatan'];
$nama = mysqli_real_escape_string($conn, $_POST['nama_kegiatan']);
$desk = mysqli_real_escape_string($conn, $_POST['deskripsi']);

if (empty($nama)) {
    header("Location: ../kegiatan-edit.php?id=$id&error=Nama kegiatan wajib diisi");
    exit();
}

$sql = "
    UPDATE kegiatan 
    SET nama_kegiatan='$nama', deskripsi='$desk'
    WHERE id_kegiatan='$id'
";
$conn->query($sql);

header("Location: ../kegiatan.php?success=Kegiatan berhasil diperbarui");
exit();
?>
