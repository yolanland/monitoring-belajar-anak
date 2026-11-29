<?php
session_start();
include "../../koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $id_kelas = mysqli_real_escape_string($conn, $_POST['id_kelas']);
    $nama_kelas = mysqli_real_escape_string($conn, $_POST['nama_kelas']);
    $wali_kelas = mysqli_real_escape_string($conn, $_POST['id_wali_kelas']);
    $guru = $_POST['guru'] ?? [];

    // Validasi
    if (empty($nama_kelas) || empty($wali_kelas) || empty($guru)) {
        header("Location: ../kelas-edit.php?id=$id_kelas&error=Semua data harus diisi");
        exit();
    }

    // Pastikan wali kelas termasuk dalam guru pengajar
    if (!in_array($wali_kelas, $guru)) {
        $guru[] = $wali_kelas;
    }

    // Mulai transaksi
    $conn->begin_transaction();

    try {

        // Cek wali kelas apakah sudah menjadi wali kelas di kelas lain
        $check_wali = $conn->query("
            SELECT id_kelas FROM kelas 
            WHERE id_wali_kelas = '$wali_kelas'
            AND id_kelas != '$id_kelas'
        ");

        if ($check_wali->num_rows > 0) {
            throw new Exception("Guru ini sudah menjadi wali kelas di kelas lain!");
        }

        // UPDATE tabel kelas
        $sql_update = "
            UPDATE kelas 
            SET 
                nama_kelas = '$nama_kelas',
                id_wali_kelas = '$wali_kelas',
                id_guru = '$wali_kelas'
            WHERE id_kelas = '$id_kelas'
        ";

        if (!$conn->query($sql_update)) {
            throw new Exception("Gagal update kelas: " . $conn->error);
        }

        // Hapus guru pengajar lama
        if (!$conn->query("DELETE FROM kelas_guru WHERE id_kelas = '$id_kelas'")) {
            throw new Exception("Gagal menghapus guru lama: " . $conn->error);
        }

        // Tambahkan guru pengajar baru
        foreach ($guru as $id_guru) {
            $id_guru = mysqli_real_escape_string($conn, $id_guru);

            $sql_insert = "
                INSERT INTO kelas_guru (id_kelas, id_guru)
                VALUES ('$id_kelas', '$id_guru')
            ";

            if (!$conn->query($sql_insert)) {
                throw new Exception("Gagal menambahkan guru: " . $conn->error);
            }
        }

        // TIDAK ada kolom is_wali_kelas → HAPUS bagian ini!
        // (Bagian ini memang penyebab error)
        // $conn->query("UPDATE guru SET is_wali_kelas = 0 WHERE is_wali_kelas = 1");
        // $conn->query("UPDATE guru SET is_wali_kelas = 1 WHERE id_guru = '$wali_kelas'");

        // Commit transaksi
        $conn->commit();

        header("Location: ../kelas.php?success=Data kelas berhasil diupdate");
        exit();

    } catch (Exception $e) {
        $conn->rollback();
        header("Location: ../kelas-edit.php?id=$id_kelas&error=" . urlencode($e->getMessage()));
        exit();
    }

} else {
    header("Location: ../kelas.php");
    exit();
}
?>
