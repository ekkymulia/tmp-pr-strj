<?php
// Konfigurasi Database
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once 'config.php';

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    // Kata sandi yang kita inginkan
    $password_baru = 'password123';
    
    // Membuat hash resmi menggunakan algoritma server Anda
    $password_hashed = password_hash($password_baru, PASSWORD_DEFAULT);
    
    // Memperbarui semua password di tabel akun
    $stmt = $conn->prepare("UPDATE akun SET password = ?");
    $stmt->bind_param("s", $password_hashed);
    $stmt->execute();
    
    echo "<div style='font-family: Arial; padding: 20px; color: green; border: 1px solid green; background: #e8f5e9; border-radius: 5px;'>";
    echo "<h3>✅ Perbaikan Berhasil!</h3>";
    echo "<p>Semua kata sandi akun telah direset menjadi: <strong>password123</strong></p>";
    echo "<p>Silakan hapus file <code>reset.php</code> ini dan coba <a href='login.php'>Login Kembali</a>.</p>";
    echo "</div>";
    
    $stmt->close();
    $conn->close();

} catch (mysqli_sql_exception $e) {
    echo "Error: " . $e->getMessage();
}
?>