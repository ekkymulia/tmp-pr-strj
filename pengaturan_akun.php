<?php
session_start();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

require_once 'config.php';
$pesan = '';
$user_id = $_SESSION['user_id'];

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $nama_baru = $_POST['nama'];
        $pwd_baru  = $_POST['password_baru'];

        $conn->begin_transaction();
        try {
            if (!empty($pwd_baru)) {
                $pwd_hashed = password_hash($pwd_baru, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE akun SET nama = ?, password = ? WHERE id = ?");
                $stmt->bind_param("ssi", $nama_baru, $pwd_hashed, $user_id);
            } else {
                $stmt = $conn->prepare("UPDATE akun SET nama = ? WHERE id = ?");
                $stmt->bind_param("si", $nama_baru, $user_id);
            }
            $stmt->execute();
            $stmt->close();
            
            if ($_SESSION['role'] === 'mahasiswa' && isset($_POST['ipk'])) {
                $ipk_baru = $_POST['ipk'];
                $stmt_mhs = $conn->prepare("UPDATE mahasiswa SET nama = ?, ipk = ? WHERE akun_id = ?");
                $stmt_mhs->bind_param("sdi", $nama_baru, $ipk_baru, $user_id);
                $stmt_mhs->execute();
                $stmt_mhs->close();
            }

            $conn->commit();
            $_SESSION['nama'] = $nama_baru; 
            $pesan = "<div class='alert alert-success'>Data profil Anda berhasil diperbarui!</div>";
        } catch (Exception $e) {
            $conn->rollback();
            $pesan = "<div class='alert alert-danger'>Gagal memperbarui data: " . $e->getMessage() . "</div>";
        }
    }

    $stmt_fetch = $conn->prepare("
        SELECT a.username, a.nama, a.role, m.nim, m.ipk 
        FROM akun a 
        LEFT JOIN mahasiswa m ON a.id = m.akun_id 
        WHERE a.id = ?
    ");
    $stmt_fetch->bind_param("i", $user_id);
    $stmt_fetch->execute();
    $user_data = $stmt_fetch->get_result()->fetch_assoc();
    $stmt_fetch->close();
    $conn->close();
} catch (mysqli_sql_exception $e) {
    $pesan = "<div class='alert alert-danger'>Koneksi gagal: " . $e->getMessage() . "</div>";
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Akun - SI-PMB</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center" style="height: 100vh;">

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                
                <?= $pesan; ?>
                
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white pb-0">
                        <h4 class="card-title fw-bold text-center mt-2 text-primary">Pengaturan Akun</h4>
                    </div>
                    <div class="card-body p-4">
                        <form action="" method="POST">
                            <div class="mb-3 row">
                                <div class="col-6">
                                    <label class="form-label text-muted">Username</label>
                                    <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($user_data['username']) ?>" readonly>
                                </div>
                                <div class="col-6">
                                    <label class="form-label text-muted">Hak Akses</label>
                                    <input type="text" class="form-control bg-light" value="<?= strtoupper($user_data['role']) ?>" readonly>
                                </div>
                            </div>
                            
                            <hr class="text-muted">

                            <div class="mb-3">
                                <label class="form-label fw-bold">Nama Lengkap</label>
                                <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($user_data['nama']) ?>" required>
                            </div>
                            <?php if ($user_data['role'] === 'mahasiswa'): ?>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">No. Pendaftaran (NIM)</label>
                                    <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($user_data['nim'] ?? '') ?>" readonly>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label fw-bold">Nilai Ujian (IPK)</label>
                                    <input type="number" step="0.01" min="0" max="4.00" name="ipk" class="form-control" value="<?= htmlspecialchars($user_data['ipk'] ?? '0.00') ?>" required>
                                </div>
                            <?php endif; ?>
                            <div class="mb-4">
                                <label class="form-label fw-bold">Password Baru</label>
                                <input type="password" name="password_baru" class="form-control" placeholder="Kosongkan jika tidak ingin mengubah...">
                                <div class="form-text">Isi form di atas hanya jika Anda ingin mengganti kata sandi.</div>
                            </div>
                            
                            <button type="submit" class="btn btn-success w-100 fw-bold mb-3">Simpan Perubahan Akun</button>
                            <?php if ($user_data['role'] === 'sysadmin'): ?>
                                <a href="master_akun.php" class="btn btn-primary w-100 mb-3">👥 Manajemen Semua Akun</a>
                            <?php endif; ?>
                            <?php if ($user_data['role'] === 'mahasiswa'): ?>
                                <a href="pendaftaran_fakultas.php" class="btn btn-outline-secondary w-100">← Kembali ke Halaman Utama</a>
                            <?php else: ?>
                                <a href="master_mahasiswa.php" class="btn btn-outline-secondary w-100">← Kembali ke Halaman Utama</a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

</body>
</html>