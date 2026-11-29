<?php
session_start();
include '../../koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../login.php");
    exit();
}

// pastikan ID guru ada
if (!isset($_POST['id_guru'])) {
    header("Location: ../guru.php");
    exit();
}

$id_guru = $_POST['id_guru'];

// PROSES UPDATE GURU DENGAN SATU FORM
if (isset($_POST['update_guru'])) {
    $nama = mysqli_real_escape_string($conn, $_POST['nama']);
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $nip = mysqli_real_escape_string($conn, $_POST['nip']);
    $foto_lama = $_POST['foto_lama'];
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Ambil data lama untuk validasi
    $lama = $conn->query("SELECT * FROM guru WHERE id_guru='$id_guru'")->fetch_assoc();
    
    // 1. VALIDASI USERNAME (kecuali untuk guru yang sama)
    $cek_username = $conn->query("SELECT id_guru FROM guru WHERE username='$username' AND id_guru != '$id_guru'");
    if ($cek_username->num_rows > 0) {
        header("Location: ../guru-edit.php?id=$id_guru&error=Username sudah digunakan oleh guru lain");
        exit();
    }
    
    // 2. VALIDASI NIP (kecuali untuk guru yang sama)
    $cek_nip = $conn->query("SELECT id_guru FROM guru WHERE nip='$nip' AND id_guru != '$id_guru'");
    if ($cek_nip->num_rows > 0) {
        header("Location: ../guru-edit.php?id=$id_guru&error=NIP sudah digunakan oleh guru lain");
        exit();
    }
    
    // 3. VALIDASI EMAIL (jika diisi)
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header("Location: ../guru-edit.php?id=$id_guru&error=Format email tidak valid");
        exit();
    }
    
    // 4. VALIDASI PASSWORD (jika diisi) - TANPA VALIDASI PANJANG MINIMAL
    if (!empty($new_password) || !empty($confirm_password)) {
        // Jika salah satu diisi, keduanya harus diisi
        if (empty($new_password) || empty($confirm_password)) {
            header("Location: ../guru-edit.php?id=$id_guru&error=Harap isi kedua kolom password jika ingin mengubah password");
            exit();
        }
        
        // Cek kesamaan password baru dan konfirmasi
        if ($new_password !== $confirm_password) {
            header("Location: ../guru-edit.php?id=$id_guru&error=Password baru dan konfirmasi password tidak sama");
            exit();
        }
        
        // Hash password baru
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $password_update = ", password='$hashed_password'";
    } else {
        $password_update = "";
    }
    
    // 5. PROSES FOTO (jika diupload)
    $foto_baru = $foto_lama;
    
    if (!empty($_FILES['foto']['name']) && $_FILES['foto']['error'] == 0) {
        $nama_file = $_FILES['foto']['name'];
        $tmp = $_FILES['foto']['tmp_name'];
        $size = $_FILES['foto']['size'];
        
        $ext = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));
        
        // validasi tipe foto
        $valid = ['jpg', 'jpeg', 'png', 'gif'];
        if (!in_array($ext, $valid)) {
            header("Location: ../guru-edit.php?id=$id_guru&error=Format file tidak didukung. Hanya JPG, JPEG, PNG, GIF yang diperbolehkan");
            exit();
        }
        
        // batasi ukuran file (max 2MB)
        if ($size > 2097152) {
            header("Location: ../guru-edit.php?id=$id_guru&error=Ukuran file terlalu besar. Maksimal 2MB");
            exit();
        }
        
        // generate nama unik
        $foto_baru = time() . "_" . uniqid() . "." . $ext;
        
        // folder tujuan
        $tujuan = "../../assets/img/" . $foto_baru;
        
        // hapus foto lama jika bukan default
        if (!empty($foto_lama) && $foto_lama != 'default-avatar.jpg') {
            $foto_lama_path = "../../assets/img/" . $foto_lama;
            if (file_exists($foto_lama_path)) {
                @unlink($foto_lama_path);
            }
        }
        
        // upload foto baru
        if (!move_uploaded_file($tmp, $tujuan)) {
            $foto_baru = $foto_lama; // jika gagal upload, tetap pakai foto lama
        }
    }
    
    // 6. BUAT QUERY UPDATE
    $sql = "UPDATE guru SET 
            nama='$nama', 
            username='$username', 
            email='$email', 
            nip='$nip', 
            foto='$foto_baru' 
            $password_update 
            WHERE id_guru='$id_guru'";
    
    // 7. JALANKAN QUERY
    if ($conn->query($sql)) {
        header("Location: ../guru.php?success=Data guru berhasil diperbarui");
    } else {
        header("Location: ../guru-edit.php?id=$id_guru&error=Terjadi kesalahan: " . urlencode($conn->error));
    }
    
} else {
    // Jika tidak ada aksi yang valid
    header("Location: ../guru.php");
}

exit();