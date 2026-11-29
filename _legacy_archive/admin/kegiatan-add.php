<?php
session_start();
include "../koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Tambah Kegiatan</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.0/dist/css/bootstrap.min.css">
</head>
<body class="p-4">

<h3 class="mb-4">Tambah Kegiatan</h3>

<form method="POST" action="req/kegiatan-add.php">
    <div class="mb-3">
        <label class="form-label">Nama Kegiatan</label>
        <input type="text" name="nama_kegiatan" class="form-control" required>
    </div>

    <div class="mb-3">
        <label class="form-label">Deskripsi (opsional)</label>
        <textarea name="deskripsi" class="form-control"></textarea>
    </div>

    <button class="btn btn-primary">Simpan</button>
    <a href="kegiatan.php" class="btn btn-secondary">Kembali</a>
</form>

</body>
</html>
