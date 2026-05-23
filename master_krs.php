<?php
session_start();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (!isset($_SESSION['role'])) {
    header("Location: login.php");
    exit;
}

$role_aktif = $_SESSION['role'];
$nama_user  = $_SESSION['nama'];

// Akses untuk sysadmin, petugas_krs, dan mahasiswa
// (mahasiswa diizinkan untuk melihat/mendaftar KRS mereka sendiri)

require_once 'config.php';
$pesan = '';

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

    // Cek dan buat dummy mata kuliah jika kosong
    $cek_mk = $conn->query("SELECT COUNT(*) AS total FROM mata_kuliah");
    $row_mk = $cek_mk->fetch_assoc();
    if ($row_mk['total'] == 0) {
        $conn->query("INSERT INTO mata_kuliah (kode_mk, nama_mk, kapasitas_maks, terisi) VALUES 
            ('MK001', 'Pemrograman Web', 30, 0),
            ('MK002', 'Basis Data', 2, 0),
            ('MK003', 'Struktur Data', 40, 0)");
    }

    // DELETE KRS
    if (isset($_GET['hapus']) && isset($_GET['mk'])) {
        $id_hapus = $_GET['hapus'];
        $mk_hapus = $_GET['mk'];
        
        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare("DELETE FROM krs WHERE id_krs = ?");
            $stmt->bind_param("i", $id_hapus);
            $stmt->execute();
            $stmt->close();

            // Kurangi kapasitas yang terisi karena trigger hanya ada untuk INSERT
            $stmt2 = $conn->prepare("UPDATE mata_kuliah SET terisi = terisi - 1 WHERE kode_mk = ? AND terisi > 0");
            $stmt2->bind_param("s", $mk_hapus);
            $stmt2->execute();
            $stmt2->close();

            $conn->commit();
            $pesan = "<div class='alert alert-success alert-dismissible fade show'>Data KRS berhasil dihapus.<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
        } catch (Exception $e) {
            $conn->rollback();
            $pesan = "<div class='alert alert-danger'>Gagal menghapus KRS: " . $e->getMessage() . "</div>";
        }
    }

    // CREATE KRS
    if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['tambah'])) {
        $nim = $_POST['nim'];
        $kode_mk = $_POST['kode_mk'];

        // Cek apakah mahasiswa sudah mengambil mata kuliah ini
        $cek_krs = $conn->prepare("SELECT id_krs FROM krs WHERE nim = ? AND kode_mk = ?");
        $cek_krs->bind_param("ss", $nim, $kode_mk);
        $cek_krs->execute();
        $hasil_cek = $cek_krs->get_result();
        
        if ($hasil_cek->num_rows > 0) {
            $pesan = "<div class='alert alert-warning alert-dismissible fade show'>Mahasiswa ini sudah terdaftar di mata kuliah tersebut.<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
        } else {
            try {
                $stmt = $conn->prepare("INSERT INTO krs (nim, kode_mk) VALUES (?, ?)");
                $stmt->bind_param("ss", $nim, $kode_mk);
                $stmt->execute();
                $pesan = "<div class='alert alert-success alert-dismissible fade show'>Pendaftaran KRS berhasil!<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
                $stmt->close();
            } catch (mysqli_sql_exception $e) {
                // Menangkap pesan error dari trigger (Kapasitas Penuh)
                $pesan = "<div class='alert alert-danger alert-dismissible fade show'>" . htmlspecialchars($e->getMessage()) . "<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
            }
        }
        $cek_krs->close();
    }

    // Ambil opsi mahasiswa
    $opsi_mahasiswa = "";
    if ($role_aktif === 'mahasiswa') {
        $hasil_mhs = $conn->prepare("SELECT nim, nama FROM mahasiswa WHERE nama = ?");
        $hasil_mhs->bind_param("s", $nama_user);
        $hasil_mhs->execute();
        $res_mhs = $hasil_mhs->get_result();
        while ($m = $res_mhs->fetch_assoc()) {
            $opsi_mahasiswa .= "<option value='" . $m['nim'] . "'>" . $m['nim'] . " - " . htmlspecialchars($m['nama']) . "</option>";
        }
    } else {
        $hasil_mhs = $conn->query("SELECT nim, nama FROM mahasiswa ORDER BY nim ASC");
        while ($m = $hasil_mhs->fetch_assoc()) {
            $opsi_mahasiswa .= "<option value='" . $m['nim'] . "'>" . $m['nim'] . " - " . htmlspecialchars($m['nama']) . "</option>";
        }
    }

    // Ambil opsi mata kuliah
    $opsi_mk = "";
    $hasil_mk = $conn->query("SELECT kode_mk, nama_mk, kapasitas_maks, terisi FROM mata_kuliah ORDER BY nama_mk ASC");
    while ($mk = $hasil_mk->fetch_assoc()) {
        $sisa = $mk['kapasitas_maks'] - $mk['terisi'];
        $status = $sisa <= 0 ? " (PENUH)" : " (Sisa: $sisa)";
        $disabled = $sisa <= 0 ? "disabled" : "";
        $opsi_mk .= "<option value='" . $mk['kode_mk'] . "' $disabled>" . $mk['kode_mk'] . " - " . htmlspecialchars($mk['nama_mk']) . $status . "</option>";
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
    <title>Manajemen KRS - SI-MAHA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

    <nav class="navbar navbar-expand-lg navbar-dark bg-primary mb-4 shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold" href="master_mahasiswa.php">SI-MAHA</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <?php if ($role_aktif === 'sysadmin' || $role_aktif === 'petugas_krs'): ?>
                        <li class="nav-item"><a class="nav-link" href="master_mahasiswa.php">🎓 Manajemen Mahasiswa</a></li>
                        <li class="nav-item"><a class="nav-link active fw-bold" href="master_krs.php">📚 Manajemen KRS</a></li>
                    <?php elseif ($role_aktif === 'mahasiswa'): ?>
                        <li class="nav-item"><a class="nav-link active fw-bold" href="master_krs.php">📚 Daftar KRS</a></li>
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
            <!-- Form Tambah KRS -->
            <div class="col-lg-4 mb-4">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white pb-0">
                        <h5 class="card-title fw-bold text-primary mt-2">Daftarkan KRS Baru</h5>
                    </div>
                    <div class="card-body">
                        <form action="master_krs.php" method="POST">
                            <div class="mb-3">
                                <label class="form-label">Pilih Mahasiswa</label>
                                <select name="nim" class="form-select" required>
                                    <option value="">-- Pilih Mahasiswa --</option>
                                    <?= $opsi_mahasiswa ?>
                                </select>
                            </div>
                            <div class="mb-4">
                                <label class="form-label">Pilih Mata Kuliah</label>
                                <select name="kode_mk" class="form-select" required>
                                    <option value="">-- Pilih Mata Kuliah --</option>
                                    <?= $opsi_mk ?>
                                </select>
                            </div>
                            
                            <div class="d-grid">
                                <button type="submit" name="tambah" class="btn btn-primary fw-bold">Daftarkan KRS</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Tabel Data KRS -->
            <div class="col-lg-8">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white pb-0">
                        <h5 class="card-title fw-bold text-secondary mt-2">Daftar Pendaftaran KRS</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover table-bordered align-middle">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Mahasiswa</th>
                                        <th>Mata Kuliah</th>
                                        <th>Waktu Daftar</th>
                                        <th class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    if (isset($conn) && $conn instanceof mysqli) {
                                        if ($role_aktif === 'mahasiswa') {
                                            $query = "SELECT k.id_krs, k.waktu_daftar, m.nama AS nama_mhs, m.nim, mk.nama_mk, mk.kode_mk 
                                                      FROM krs k 
                                                      JOIN mahasiswa m ON k.nim = m.nim 
                                                      JOIN mata_kuliah mk ON k.kode_mk = mk.kode_mk 
                                                      WHERE m.nama = '" . $conn->real_escape_string($nama_user) . "'
                                                      ORDER BY k.waktu_daftar DESC";
                                        } else {
                                            $query = "SELECT k.id_krs, k.waktu_daftar, m.nama AS nama_mhs, m.nim, mk.nama_mk, mk.kode_mk 
                                                      FROM krs k 
                                                      JOIN mahasiswa m ON k.nim = m.nim 
                                                      JOIN mata_kuliah mk ON k.kode_mk = mk.kode_mk 
                                                      ORDER BY k.waktu_daftar DESC";
                                        }
                                        $hasil = $conn->query($query);
                                        
                                        if ($hasil->num_rows > 0) {
                                            while ($row = $hasil->fetch_assoc()) {
                                                echo "<tr>";
                                                echo "<td><strong>" . htmlspecialchars($row['nama_mhs']) . "</strong><br><small class='text-muted'>" . htmlspecialchars($row['nim']) . "</small></td>";
                                                echo "<td><strong>" . htmlspecialchars($row['nama_mk']) . "</strong><br><small class='text-muted'>" . htmlspecialchars($row['kode_mk']) . "</small></td>";
                                                echo "<td>" . date('d M Y H:i', strtotime($row['waktu_daftar'])) . "</td>";
                                                echo "<td class='text-center'>
                                                        <a href='?hapus=" . $row['id_krs'] . "&mk=" . $row['kode_mk'] . "' class='btn btn-sm btn-danger' onclick='return confirm(\"Yakin ingin menghapus KRS ini?\");'>Hapus</a>
                                                      </td>";
                                                echo "</tr>";
                                            }
                                        } else {
                                            echo "<tr><td colspan='4' class='text-center text-muted'>Belum ada data pendaftaran KRS.</td></tr>";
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
