<?php
session_start();
include "../../koneksi.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'orangtua') {
    header("Location: ../../login.php");
    exit();
}

$aksi    = $_POST['aksi'] ?? '';
$id_anak = $_POST['id_anak'] ?? 0;
$id_ortu = $_SESSION['id_ortu'] ?? 0;

if (!$aksi || !$id_anak || !$id_ortu) {
    header("Location: ../pengaturan.php?error=Data tidak valid");
    exit();
}


// 🔐 Pastikan anak memang milik ortu ini
$stmt = $conn->prepare("
    SELECT * FROM anak 
    WHERE id_anak=? AND id_ortu=?");
$stmt->bind_param("ii", $id_anak, $id_ortu);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

if (!$data) {
    header("Location: ../pengaturan.php?error=Akses ditolak");
    exit();
}



# ======================================================
#  📸  GANTI FOTO
# ======================================================
if ($aksi == "foto") {

    if (!empty($_FILES['foto']['name'])) {

        $file = $_FILES['foto'];
        $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $valid = ['jpg','jpeg','png'];

        if (!in_array($ext,$valid)) {
            header("Location: ../pengaturan.php?error=Format foto salah");
            exit();
        }

        if ($file['size'] > 2*1024*1024) {
            header("Location: ../pengaturan.php?error=Ukuran foto maksimal 2MB");
            exit();
        }

        $namaBaru = "anak_".time().".".$ext;
        move_uploaded_file($file['tmp_name'], "../../assets/img/anak/".$namaBaru);

        // hapus foto lama kalau ada
        if (!empty($data['foto']) && file_exists("../../assets/img/anak/".$data['foto'])) {
            unlink("../../assets/img/anak/".$data['foto']);
        }

        $stmt = $conn->prepare("UPDATE anak SET foto=? WHERE id_anak=?");
        $stmt->bind_param("si",$namaBaru,$id_anak);
        $stmt->execute();
    }

    header("Location: ../pengaturan.php?success=Foto berhasil diubah");
    exit();
}



# ======================================================
#  👤  UPDATE DATA AKUN (username + nama anak)
# ======================================================
elseif ($aksi == "akun") {

    $username = trim($_POST['username']);
    $nama     = trim($_POST['nama']);
    $panggilan = trim($_POST['nama_panggilan']);

    if ($username == "" || $nama == "") {
        header("Location: ../pengaturan.php?error=Field tidak boleh kosong");
        exit();
    }

    // cek username unik (case insensitive)
    $stmt = $conn->prepare("
        SELECT id_anak FROM anak 
        WHERE LOWER(username)=LOWER(?) 
        AND id_anak!=?");
    $stmt->bind_param("si", $username, $id_anak);
    $stmt->execute();
    $cek = $stmt->get_result();

    if ($cek->num_rows > 0) {
        header("Location: ../pengaturan.php?error=Username sudah digunakan");
        exit();
    }

    $stmt = $conn->prepare("
        UPDATE anak 
        SET username=?, nama_anak=?, nama_panggilan=? 
        WHERE id_anak=?");
    $stmt->bind_param("sssi", $username,$nama,$panggilan,$id_anak);
    $stmt->execute();

    header("Location: ../pengaturan.php?success=Data akun diperbarui");
    exit();
}



# ======================================================
#  🔑  GANTI PASSWORD ANAK
# ======================================================
elseif ($aksi == "password") {

    $old = $_POST['old'];
    $new = $_POST['new'];

    if (strlen($new) < 6) {
        header("Location: ../pengaturan.php?error=Password minimal 6 karakter");
        exit();
    }

    if (!password_verify($old,$data['password'])) {
        header("Location: ../pengaturan.php?error=Password lama salah");
        exit();
    }

    $hash = password_hash($new,PASSWORD_DEFAULT);

    $stmt = $conn->prepare("UPDATE anak SET password=? WHERE id_anak=?");
    $stmt->bind_param("si",$hash,$id_anak);
    $stmt->execute();

    header("Location: ../pengaturan.php?success=Password berhasil diganti");
    exit();
}



# ======================================================
#  ❌  AKSI TIDAK DIKENAL
# ======================================================
else {
    header("Location: ../pengaturan.php?error=Aksi tidak dikenali");
    exit();
}

?>
