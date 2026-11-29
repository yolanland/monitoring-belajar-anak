<?php
session_start();
include "../koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

$kegiatan = $conn->query("SELECT * FROM kegiatan ORDER BY nama_kegiatan ASC");
?>

<!DOCTYPE html>
<html>
<head>
<title>Data Kegiatan</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.0/dist/css/bootstrap.min.css">
</head>
<body class="p-4">

<h3 class="mb-4">Daftar Kegiatan</h3>

<a href="kegiatan-add.php" class="btn btn-primary mb-3">Tambah Kegiatan</a>

<?php if (isset($_GET['success'])): ?>
<div class="alert alert-success"><?= $_GET['success'] ?></div>
<?php endif; ?>

<?php if (isset($_GET['error'])): ?>
<div class="alert alert-danger"><?= $_GET['error'] ?></div>
<?php endif; ?>

<table class="table table-bordered">
    <thead class="table-primary">
        <tr>
            <th>No</th>
            <th>Nama Kegiatan</th>
            <th>Deskripsi</th>
            <th>Aksi</th>
        </tr>
    </thead>
    <tbody>
        <?php $i = 1; while ($k = $kegiatan->fetch_assoc()): ?>
        <tr>
            <td><?= $i++ ?></td>
            <td><?= htmlspecialchars($k['nama_kegiatan']) ?></td>
            <td><?= htmlspecialchars($k['deskripsi']) ?></td>
            <td>
                <a href="kegiatan-edit.php?id=<?= $k['id_kegiatan'] ?>" class="btn btn-warning btn-sm">Edit</a>
                <a href="kegiatan-delete.php?id=<?= $k['id_kegiatan'] ?>" 
                   class="btn btn-danger btn-sm"
                   onclick="return confirm('Yakin ingin menghapus kegiatan ini?')">
                    Hapus
                </a>
            </td>
        </tr>
        <?php endwhile; ?>
    </tbody>
</table>

</body>
</html>
