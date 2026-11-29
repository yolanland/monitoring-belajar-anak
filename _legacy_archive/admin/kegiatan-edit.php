<?php
session_start();
include "../koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: kegiatan.php?error=ID tidak ditemukan");
    exit();
}

$id = $_GET['id'];
$data = $conn->query("SELECT * FROM kegiatan WHERE id_kegiatan='$id'")->fetch_assoc();
?>

<!DOCTYPE html>
<html>
<head>
<title>Edit Kegiatan</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.0/dist/css/bootstrap.min.css">
</head>
<body class="p-4">

<h3 class="mb-4">Edit Kegiatan</h3>

<form method="POST" action="req/kegiatan-edit.php">
    <input type="hidden" name="id_kegiatan" value="<?= $data['id_kegiatan'] ?>">

    <div class="mb-3">
        <label class="form-label">Nama Kegiatan</label>
        <input type="text" name="nama_kegiatan" class="form-control" required
               value="<?= htmlspecialchars($data['nama_kegiatan']) ?>">
    </div>

    <div class="mb-3">
        <label class="form-label">Deskripsi</label>
        <textarea name="deskripsi" class="form-control"><?= htmlspecialchars($data['deskripsi']) ?></textarea>
    </div>

    <button class="btn btn-primary">Update</button>
    <a href="kegiatan.php" class="btn btn-secondary">Kembali</a>
</form>

</body>
</html>
