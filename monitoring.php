<?php
session_start();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Proteksi: Halaman ini SANGAT KRITIKAL, HANYA boleh diakses Sysadmin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'sysadmin') {
    die("<h2 style='color:red; text-align:center;'>Akses Ditolak: Khusus Sysadmin!</h2>");
}

require_once 'config.php';

// Inisialisasi variabel metrik
$db_connections = 0;
$max_connections = 151; // Default maksimal koneksi MySQL biasanya 151
$server_load = [0, 0, 0]; 

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

    // 1. Memantau Resource Database (Jumlah Koneksi Aktif)
    $result = $conn->query("SHOW STATUS LIKE 'Threads_connected'");
    if ($row = $result->fetch_assoc()) {
        $db_connections = (int)$row['Value'];
    }
    
    // Mengambil batas atas koneksi dari konfigurasi MySQL
    $result_max = $conn->query("SHOW VARIABLES LIKE 'max_connections'");
    if ($row_max = $result_max->fetch_assoc()) {
        $max_connections = (int)$row_max['Value'];
    }

    $conn->close();

    // 2. Memantau Resource Server (CPU Load Average)
    // Fungsi bawaan PHP ini bekerja di OS berbasis Linux/Unix
    if (function_exists('sys_getloadavg')) {
        $server_load = sys_getloadavg(); 
    }

} catch (mysqli_sql_exception $e) {
    $error_msg = $e->getMessage();
}

// Menghitung persentase untuk visualisasi
$persentase_db = ($db_connections / $max_connections) * 100;

// Menentukan warna peringatan batas atas (Threshold)
$warna_db = 'bg-success';
if ($persentase_db > 75) $warna_db = 'bg-warning';
if ($persentase_db > 90) $warna_db = 'bg-danger'; // Kritis sebelum Failure
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pemantauan Resource - SI-MAHA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

    <div class="container mt-5">
        <h2 class="mb-4 text-primary fw-bold">Dasbor Pemantauan Resource (APM)</h2>
        <a href="master_mahasiswa.php" class="btn btn-outline-secondary mb-4">← Kembali ke Beranda</a>

        <div class="row">
            <div class="col-md-6 mb-4">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-header bg-white">
                        <h5 class="fw-bold mt-2">Koneksi Basis Data (MySQL)</h5>
                    </div>
                    <div class="card-body">
                        <p class="text-muted mb-1">Koneksi Aktif / Batas Maksimal</p>
                        <h3 class="fw-bold"><?= $db_connections ?> <span class="text-muted fs-5">/ <?= $max_connections ?></span></h3>
                        
                        <div class="progress mt-3" style="height: 25px;">
                            <div class="progress-bar progress-bar-striped progress-bar-animated <?= $warna_db ?>" role="progressbar" style="width: <?= $persentase_db ?>%;" aria-valuenow="<?= $persentase_db ?>" aria-valuemin="0" aria-valuemax="100">
                                <?= number_format($persentase_db, 1) ?>%
                            </div>
                        </div>
                        
                        <?php if($persentase_db > 90): ?>
                            <div class="alert alert-danger mt-3 mb-0">
                                <strong>⚠️ Peringatan Kritis:</strong> Koneksi database hampir mencapai batas atas! Segera periksa *Slow Queries* atau tambah kapasitas *Connection Pool*.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-md-6 mb-4">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-header bg-white">
                        <h5 class="fw-bold mt-2">Beban CPU Server (Load Average)</h5>
                    </div>
                    <div class="card-body">
                        <p class="text-muted mb-3">Rata-rata antrean proses pada CPU (1, 5, dan 15 menit terakhir). Angka di atas 1.0 per *core* mengindikasikan server mulai kewalahan.</p>
                        
                        <div class="d-flex justify-content-between text-center">
                            <div class="p-3 border rounded w-100 me-2 bg-light">
                                <h6>1 Menit</h6>
                                <h3 class="fw-bold text-primary"><?= number_format($server_load[0], 2) ?></h3>
                            </div>
                            <div class="p-3 border rounded w-100 me-2 bg-light">
                                <h6>5 Menit</h6>
                                <h3 class="fw-bold text-primary"><?= number_format($server_load[1], 2) ?></h3>
                            </div>
                            <div class="p-3 border rounded w-100 bg-light">
                                <h6>15 Menit</h6>
                                <h3 class="fw-bold text-primary"><?= number_format($server_load[2], 2) ?></h3>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</body>
</html>