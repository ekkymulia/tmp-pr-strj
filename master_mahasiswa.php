<?php
session_start();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (!isset($_SESSION['role'])) {
    header("Location: login.php");
    exit;
}

$role_aktif = $_SESSION['role'];
$nama_user  = $_SESSION['nama'];

if ($role_aktif === 'mahasiswa') {
    header("Location: master_krs.php");
    exit;
}

require_once 'config.php';
$pesan = '';
$edit_mode = false;
$edit_nim = ''; $edit_nama = ''; $edit_ipk = '';

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

    // DELETE (Hanya Sysadmin)
    if (isset($_GET['hapus'])) {
        if ($role_aktif === 'sysadmin') {
            $nim_hapus = $_GET['hapus'];
            $stmt = $conn->prepare("DELETE FROM mahasiswa WHERE nim = ?");
            $stmt->bind_param("s", $nim_hapus);
            $stmt->execute();
            $pesan = "<div class='alert alert-success alert-dismissible fade show' role='alert'>Data mahasiswa berhasil dihapus.<button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button></div>";
            $stmt->close();
        } else {
            $pesan = "<div class='alert alert-danger alert-dismissible fade show' role='alert'>Akses Ditolak: Anda tidak memiliki izin untuk menghapus data.<button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button></div>";
        }
    }

    // CREATE & UPDATE (Sysadmin & Petugas KRS)
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        if ($role_aktif === 'sysadmin' || $role_aktif === 'petugas_krs') {
            $nim = $_POST['nim']; $nama = $_POST['nama']; $ipk = $_POST['ipk'];
            if (isset($_POST['tambah'])) {
                if ($role_aktif === 'sysadmin') {
                    $stmt = $conn->prepare("INSERT INTO mahasiswa (nim, nama, ipk) VALUES (?, ?, ?)");
                    $stmt->bind_param("ssd", $nim, $nama, $ipk);
                    $stmt->execute();
                    $pesan = "<div class='alert alert-success alert-dismissible fade show' role='alert'>Data mahasiswa baru berhasil ditambahkan!<button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button></div>";
                    $stmt->close();
                } else {
                    $pesan = "<div class='alert alert-danger alert-dismissible fade show' role='alert'>Akses Ditolak: Anda tidak memiliki izin untuk menambah data.<button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button></div>";
                }
            } elseif (isset($_POST['perbarui'])) {
                $stmt = $conn->prepare("UPDATE mahasiswa SET nama = ?, ipk = ? WHERE nim = ?");
                $stmt->bind_param("sds", $nama, $ipk, $nim);
                $stmt->execute();
                $pesan = "<div class='alert alert-success alert-dismissible fade show' role='alert'>Data mahasiswa berhasil diperbarui!<button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button></div>";
                $stmt->close();
            }
        }
    }

    // AMBIL DATA UNTUK FORM UPDATE
    if (isset($_GET['edit']) && ($role_aktif === 'sysadmin' || $role_aktif === 'petugas_krs')) {
        $edit_mode = true;
        $nim_target = $_GET['edit'];
        $stmt = $conn->prepare("SELECT nim, nama, ipk FROM mahasiswa WHERE nim = ?");
        $stmt->bind_param("s", $nim_target);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $edit_nim = $row['nim']; $edit_nama = $row['nama']; $edit_ipk = $row['ipk'];
        }
        $stmt->close();
    }
} catch (mysqli_sql_exception $e) {
    $pesan = "<div class='alert alert-danger'>Kesalahan Sistem: " . $e->getMessage() . "</div>";
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Data - SI-MAHA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

    <nav class="navbar navbar-expand-lg navbar-dark bg-primary mb-4 shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold" href="master_mahasiswa.php">SI-MAHA</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <?php if ($role_aktif === 'sysadmin' || $role_aktif === 'petugas_krs'): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'master_mahasiswa.php' ? 'active fw-bold' : '' ?>" href="master_mahasiswa.php">🎓 Manajemen Mahasiswa</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'master_krs.php' ? 'active fw-bold' : '' ?>" href="master_krs.php">📚 Manajemen KRS</a>
                        </li>
                    <?php elseif ($role_aktif === 'mahasiswa'): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'master_krs.php' ? 'active fw-bold' : '' ?>" href="master_krs.php">📚 Daftar KRS</a>
                        </li>
                    <?php endif; ?>
                </ul>
                <div class="d-flex align-items-center text-white mt-2 mt-lg-0">
                    <span class="me-3 d-none d-lg-block">Halo, <strong><?= htmlspecialchars($nama_user) ?></strong> <span class="badge bg-light text-dark ms-1"><?= strtoupper($role_aktif) ?></span></span>
                    <?php if ($role_aktif === 'sysadmin'): ?>
                        <a href="master_akun.php" class="btn btn-sm btn-light text-primary me-2 fw-bold">👥 Manajemen Akun</a>
                    <?php endif; ?>
                    <a href="pengaturan_akun.php" class="btn btn-sm btn-outline-light me-2">⚙️ Update Profile</a>
                    <a href="logout.php" class="btn btn-sm btn-danger" onclick="return confirm('Yakin ingin keluar?');">Keluar</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container">
        
        <?= $pesan; ?>

        <div class="row">
            <?php if ($role_aktif === 'sysadmin' || ($role_aktif === 'petugas_krs' && $edit_mode)): ?>
            <div class="col-lg-4 mb-4">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white pb-0">
                        <h5 class="card-title fw-bold text-primary mt-2"><?= $edit_mode ? "Edit Data" : "Tambah Mahasiswa" ?></h5>
                    </div>
                    <div class="card-body">
                        <form action="master_mahasiswa.php" method="POST">
                            <div class="mb-3">
                                <label class="form-label">NIM</label>
                                <input type="text" name="nim" class="form-control <?= $edit_mode ? 'bg-light' : '' ?>" value="<?= htmlspecialchars($edit_nim) ?>" <?= $edit_mode ? "readonly" : "placeholder='J3C11...'" ?> required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Nama Lengkap</label>
                                <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($edit_nama) ?>" required>
                            </div>
                            <div class="mb-4">
                                <label class="form-label">IPK</label>
                                <input type="number" step="0.01" min="0" max="4.00" name="ipk" class="form-control" value="<?= htmlspecialchars($edit_ipk) ?>" required>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <?php if($edit_mode): ?>
                                    <button type="submit" name="perbarui" class="btn btn-success fw-bold">Simpan Perubahan</button>
                                    <a href="master_mahasiswa.php" class="btn btn-secondary">Batal</a>
                                <?php else: ?>
                                    <button type="submit" name="tambah" class="btn btn-primary fw-bold">Tambah Data</button>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <div class="col-lg-<?= ($role_aktif === 'sysadmin' || ($role_aktif === 'petugas_krs' && $edit_mode)) ? '8' : '12' ?>">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center pb-0">
                        <h5 class="card-title fw-bold text-secondary mt-2">Daftar Mahasiswa</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover table-striped table-bordered align-middle mb-0">
                                <thead class="table-dark">
                                    <tr>
                                        <th scope="col">NIM</th>
                                        <th scope="col">Nama Lengkap</th>
                                        <th scope="col">IPK</th>
                                        <?php if ($role_aktif === 'sysadmin' || $role_aktif === 'petugas_krs'): ?>
                                            <th scope="col" class="text-center" style="width: 150px;">Aksi</th>
                                        <?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    if (isset($conn) && $conn instanceof mysqli) {
                                        $hasil = $conn->query("SELECT * FROM mahasiswa ORDER BY nim ASC");
                                        if ($hasil->num_rows > 0) {
                                            while ($baris = $hasil->fetch_assoc()) {
                                                echo "<tr>";
                                                echo "<td><span class='badge bg-secondary'>" . htmlspecialchars($baris['nim']) . "</span></td>";
                                                echo "<td>" . htmlspecialchars($baris['nama']) . "</td>";
                                                echo "<td><strong>" . htmlspecialchars($baris['ipk']) . "</strong></td>";
                                                
                                                if ($role_aktif === 'sysadmin' || $role_aktif === 'petugas_krs') {
                                                    echo "<td class='text-center'>";
                                                    echo "<a href='?edit=" . $baris['nim'] . "' class='btn btn-warning btn-sm me-1'>Edit</a>";
                                                    if ($role_aktif === 'sysadmin') {
                                                        echo "<a href='?hapus=" . $baris['nim'] . "' class='btn btn-danger btn-sm' onclick='return confirm(\"Yakin hapus data ini?\");'>Hapus</a>";
                                                    }
                                                    echo "</td>";
                                                }
                                                echo "</tr>";
                                            }
                                        } else {
                                            $colspan = ($role_aktif === 'mahasiswa') ? 3 : 4;
                                            echo "<tr><td colspan='$colspan' class='text-center text-muted'>Belum ada data mahasiswa.</td></tr>";
                                        }
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php if (isset($conn) && $conn instanceof mysqli) $conn->close(); ?>