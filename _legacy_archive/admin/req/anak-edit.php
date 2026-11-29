<?php
session_start();
include "../../koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_anak'])) {
    $id_anak = $conn->real_escape_string($_POST['id_anak']);
    $nama_anak = $conn->real_escape_string($_POST['nama_anak']);
    $nama_panggilan = $conn->real_escape_string($_POST['nama_panggilan'] ?? '');
    $jenis_kelamin = $conn->real_escape_string($_POST['jenis_kelamin'] ?? '');
    $nomor_induk = $conn->real_escape_string($_POST['nomor_induk']);
    $username = $conn->real_escape_string($_POST['username']);
    $id_kelas = $conn->real_escape_string($_POST['id_kelas']);
    $id_ortu = $conn->real_escape_string($_POST['id_ortu']);
    $foto_lama = $conn->real_escape_string($_POST['foto_lama']);
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Cek apakah username sudah digunakan oleh anak lain
    $check_user = $conn->query("SELECT * FROM anak WHERE username='$username' AND id_anak != '$id_anak'");
    if ($check_user->num_rows > 0) {
        header("Location: ../anak-edit.php?id=$id_anak&error=Username sudah digunakan oleh anak lain");
        exit();
    }

    // Cek apakah Nomor Induk sudah digunakan oleh anak lain
    $check_nomor_induk = $conn->query("SELECT * FROM anak WHERE nomor_induk='$nomor_induk' AND id_anak != '$id_anak'");
    if ($check_nomor_induk->num_rows > 0) {
        header("Location: ../anak-edit.php?id=$id_anak&error=Nomor Induk sudah digunakan oleh anak lain");
        exit();
    }

    // Proses upload foto jika ada file baru
    $foto_name = $foto_lama;
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
        $foto = $_FILES['foto'];
        $allowed_extensions = ['jpg', 'jpeg', 'png'];
        $max_size = 2 * 1024 * 1024; // 2MB
        
        $file_extension = strtolower(pathinfo($foto['name'], PATHINFO_EXTENSION));
        $file_size = $foto['size'];
        
        // Validasi ekstensi file
        if (!in_array($file_extension, $allowed_extensions)) {
            header("Location: ../anak-edit.php?id=$id_anak&error=Format file harus JPG, JPEG, atau PNG");
            exit();
        }
        
        // Validasi ukuran file
        if ($file_size > $max_size) {
            header("Location: ../anak-edit.php?id=$id_anak&error=Ukuran file maksimal 2MB");
            exit();
        }
        
        // Generate nama file unik
        $foto_name = 'anak_' . time() . '_' . uniqid() . '.' . $file_extension;
        $upload_path = '../../assets/img/anak/' . $foto_name;
        
        // Pindahkan file ke folder tujuan
        if (!move_uploaded_file($foto['tmp_name'], $upload_path)) {
            header("Location: ../anak-edit.php?id=$id_anak&error=Gagal mengupload foto");
            exit();
        }
        
        // Hapus foto lama jika bukan default dan ada foto baru
        if ($foto_lama && $foto_lama != 'default-avatar.jpg' && file_exists('../../assets/img/anak/' . $foto_lama)) {
            unlink('../../assets/img/anak/' . $foto_lama);
        }
    }

    // Proses update password jika diisi
    $password_update = "";
    if (!empty($new_password) && !empty($confirm_password)) {
        if ($new_password !== $confirm_password) {
            header("Location: ../anak.php?id=$id_anak&error=Password baru dan konfirmasi password tidak sama");
            exit();
        }
        
        if (strlen($new_password) < 6) {
            header("Location: ../anak-edit.php?id=$id_anak&error=Password minimal 6 karakter");
            exit();
        }
        
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $password_update = ", password = '$hashed_password'";
    }

    // Update data ke database
    $sql = "UPDATE anak SET 
            nama_anak = '$nama_anak',
            nama_panggilan = '$nama_panggilan',
            jenis_kelamin = '$jenis_kelamin',
            nomor_induk = '$nomor_induk',
            username = '$username',
            id_kelas = '$id_kelas',
            id_ortu = '$id_ortu',
            foto = '$foto_name'
            $password_update
            WHERE id_anak = '$id_anak'";

    if ($conn->query($sql) === TRUE) {
        header("Location: ../anak.php?id=$id_anak&success=Data anak berhasil diperbarui");
        exit();
    } else {
        // Jika gagal, hapus foto baru yang sudah diupload (jika ada)
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0 && $foto_name != $foto_lama) {
            if (file_exists('../../assets/img/anak/' . $foto_name)) {
                unlink('../../assets/img/anak/' . $foto_name);
            }
        }
        header("Location: ../anak-edit.php?id=$id_anak&error=Gagal memperbarui data: " . $conn->error);
        exit();
    }
} else {
    header("Location: ../anak.php");
    exit();
}
?>