<?php

include_once __DIR__ . '/../../koneksi.php';

// Pastikan session username ada
$username = $_SESSION['username'] ?? null;
$admin = null;

// Ambil data admin dari DB
if ($username && isset($conn)) {
    $stmt = $conn->prepare("SELECT * FROM admin WHERE username=? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res && $res->num_rows > 0) {
            $admin = $res->fetch_assoc();
        }
        $stmt->close();
    }
}

// Fallback jika admin belum ditemukan
$foto = $admin['foto'] ?? 'boneka.jpg';
$nama = $admin['nama'] ?? ($_SESSION['nama'] ?? 'Administrator');
?>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container-fluid">

    <a class="navbar-brand d-flex align-items-center" href="dashboard.php">
      <img src="../assets/img/<?php echo htmlspecialchars($foto); ?>" 
           width="40" height="40" style="border-radius:50%;object-fit:cover;">
      <span class="ms-2"><?php echo htmlspecialchars($nama); ?></span>
    </a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
            data-bs-target="#navbarNav" aria-controls="navbarNav"
            aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0" id="navLinks">

        <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
        <li class="nav-item"><a class="nav-link" href="guru.php">Guru</a></li>
        <li class="nav-item"><a class="nav-link" href="orangtua.php">Orang Tua</a></li>
        <li class="nav-item"><a class="nav-link" href="anak.php">Anak</a></li>
        <li class="nav-item"><a class="nav-link" href="kelas.php">Kelas</a></li>
        <li class="nav-item"><a class="nav-link" href="jadwal.php">Jadwal</a></li>
        <li class="nav-item"><a class="nav-link" href="laporan.php">Laporan</a></li>
        <li class="nav-item"><a class="nav-link" href="pengaturan.php">Pengaturan</a></li>

      </ul>

      <ul class="navbar-nav">
        <li class="nav-item">
          <a class="nav-link text-danger" href="../logout.php">Logout</a>
        </li>
      </ul>

    </div>

  </div>
</nav>
