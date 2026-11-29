<?php
session_start();
include "../../koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $nama_kelas = mysqli_real_escape_string($conn, $_POST['nama_kelas']);
    $wali_kelas = mysqli_real_escape_string($conn, $_POST['wali_kelas']);
    $guru_pengajar = isset($_POST['guru']) ? $_POST['guru'] : [];

    $errors = [];

    // Validasi nama
    if (empty($nama_kelas)) {
        $errors[] = "Nama kelas harus diisi";
    }

    if (empty($wali_kelas)) {
        $errors[] = "Wali kelas harus dipilih";
    }

    if (empty($guru_pengajar)) {
        $errors[] = "Minimal satu guru pengajar harus dipilih";
    }

    // pastikan wali kelas masuk ke guru pengajar
    if (!in_array($wali_kelas, $guru_pengajar)) {
        $guru_pengajar[] = $wali_kelas;
    }

    if (!empty($errors)) {
        header("Location: ../kelas-add.php?error=" . urlencode(implode(", ", $errors)));
        exit();
    }

    // cek duplikasi nama kelas
    $check_sql = "SELECT id_kelas FROM kelas WHERE nama_kelas='$nama_kelas'";
    $result = $conn->query($check_sql);

    if ($result->num_rows > 0) {
        header("Location: ../kelas-add.php?error=" . urlencode("Nama kelas sudah digunakan"));
        exit();
    }

    // mulai transaksi
    $conn->begin_transaction();

    try {
        // INSERT ke tabel kelas (gunakan id_guru sebagai wali kelas!)
        $id_guru_utama = $wali_kelas;
        $insert_kelas = "
            INSERT INTO kelas (nama_kelas, id_wali_kelas, id_guru)
            VALUES ('$nama_kelas', '$wali_kelas', '$id_guru_utama')
        ";

        if (!$conn->query($insert_kelas)) {
            throw new Exception("Gagal menyimpan kelas: " . $conn->error);
        }

        $id_kelas = $conn->insert_id;

        // Masukkan guru pengajar ke kelas_guru
        foreach ($guru_pengajar as $id_guru) {
            $id_guru = mysqli_real_escape_string($conn, $id_guru);

            $insert_pengajar = "
                INSERT INTO kelas_guru (id_kelas, id_guru)
                VALUES ('$id_kelas', '$id_guru')
            ";

            if (!$conn->query($insert_pengajar)) {
                throw new Exception("Gagal menyimpan guru pengajar: " . $conn->error);
            }
        }

        $conn->commit();

        header("Location: ../kelas.php?success=" . urlencode("Kelas '$nama_kelas' berhasil ditambahkan"));
        exit();

    } catch (Exception $e) {
        $conn->rollback();
        header("Location: ../kelas-add.php?error=" . urlencode($e->getMessage()));
        exit();
    }
}
?>
