<?php
$pdo = new PDO('mysql:host=localhost;dbname=monitoring;charset=utf8mb4', 'root', '');
// Check if column status exists in anak
$stmt = $pdo->query("SHOW COLUMNS FROM anak LIKE 'status'");
$col = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$col) {
    $pdo->exec("ALTER TABLE anak ADD COLUMN status ENUM('aktif', 'lulus', 'keluar') NOT NULL DEFAULT 'aktif' AFTER jenis_kelamin");
    $pdo->exec("ALTER TABLE anak ADD INDEX idx_anak_status (status)");
    echo "Column 'status' added to table 'anak'.\n";
} else {
    echo "Column 'status' already exists in table 'anak'.\n";
}

// Verify columns
$stmt = $pdo->query('DESCRIBE anak');
echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC), JSON_PRETTY_PRINT);

