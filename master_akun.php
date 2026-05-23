<?php
session_start();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'sysadmin') {
    header("Location: master_mahasiswa.php");
    exit;
}

$role_aktif = $_SESSION['role'];
$nama_user  = $_SESSION['nama'];

require_once 'config.php';
$pesan = '';
$edit_mode = false;
$edit_id = ''; $edit_username = ''; $edit_nama = ''; $edit_role_user = '';

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

    // DELETE
    if (isset($_GET['hapus'])) {
        $id_hapus = $_GET['hapus'];
        if ($id_hapus != $_SESSION['user_id']) {
            $stmt = $conn->prepare("DELETE FROM akun WHERE id = ?");
            $stmt->bind_param("i", $id_hapus);
            $stmt->execute();
            $pesan = "<div class='alert alert-success alert-dismissible fade show' role='alert'>Data akun berhasil dihapus.<button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button></div>";
            $stmt->close();
        } else {
            $pesan = "<div class='alert alert-danger alert-dismissible fade show' role='alert'>Tidak dapat menghapus akun Anda sendiri.<button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button></div>";
        }
    }

    // CREATE & UPDATE
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $username = $_POST['username'];
        $nama = $_POST['nama'];
        $role_user = $_POST['role_user'];
        $password_baru = $_POST['password'];

        if (isset($_POST['tambah'])) {
            $conn->begin_transaction();
            try {
                $password_hashed = password_hash($password_baru, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO akun (username, password, nama, role) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("ssss", $username, $password_hashed, $nama, $role_user);
                $stmt->execute();
                $new_akun_id = $conn->insert_id;
                $stmt->close();
                
                if ($role_user === 'mahasiswa') {
                    $nim_baru = 'PMB' . str_pad($new_akun_id, 4, '0', STR_PAD_LEFT);
                    $ipk_awal = 0.00;
                    $stmt_mhs = $conn->prepare("INSERT INTO mahasiswa (nim, nama, ipk, akun_id) VALUES (?, ?, ?, ?)");
                    $stmt_mhs->bind_param("ssdi", $nim_baru, $nama, $ipk_awal, $new_akun_id);
                    $stmt_mhs->execute();
                    $stmt_mhs->close();
                }
                
                $conn->commit();
                $pesan = "<div class='alert alert-success alert-dismissible fade show' role='alert'>Akun baru berhasil ditambahkan beserta profil jika Mahasiswa!<button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button></div>";
            } catch (Exception $e) {
                $conn->rollback();
                throw $e;
            }
        } elseif (isset($_POST['perbarui'])) {
            $id = $_POST['id'];
            $conn->begin_transaction();
            try {
                if (!empty($password_baru)) {
                    $password_hashed = password_hash($password_baru, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("UPDATE akun SET username = ?, password = ?, nama = ?, role = ? WHERE id = ?");
                    $stmt->bind_param("ssssi", $username, $password_hashed, $nama, $role_user, $id);
                } else {
                    $stmt = $conn->prepare("UPDATE akun SET username = ?, nama = ?, role = ? WHERE id = ?");
                    $stmt->bind_param("sssi", $username, $nama, $role_user, $id);
                }
                $stmt->execute();
                $stmt->close();
                
                if ($role_user === 'mahasiswa') {
                    $cek_mhs = $conn->query("SELECT nim FROM mahasiswa WHERE akun_id = $id");
                    if ($cek_mhs->num_rows == 0) {
                        $nim_baru = 'PMB' . str_pad($id, 4, '0', STR_PAD_LEFT);
                        $ipk_awal = 0.00;
                        $stmt_mhs = $conn->prepare("INSERT INTO mahasiswa (nim, nama, ipk, akun_id) VALUES (?, ?, ?, ?)");
                        $stmt_mhs->bind_param("ssdi", $nim_baru, $nama, $ipk_awal, $id);
                        $stmt_mhs->execute();
                        $stmt_mhs->close();
                    } else {
                        $stmt_upd = $conn->prepare("UPDATE mahasiswa SET nama = ? WHERE akun_id = ?");
                        $stmt_upd->bind_param("si", $nama, $id);
                        $stmt_upd->execute();
                        $stmt_upd->close();
                    }
                }
                
                if ($id == $_SESSION['user_id']) {
                    $_SESSION['nama'] = $nama;
                    $nama_user = $nama;
                }
                
                $conn->commit();
                $pesan = "<div class='alert alert-success alert-dismissible fade show' role='alert'>Data akun berhasil diperbarui!<button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button></div>";
            } catch (Exception $e) {
                $conn->rollback();
                throw $e;
            }
        }
    }

    // AMBIL DATA UNTUK FORM UPDATE
    if (isset($_GET['edit'])) {
        $edit_mode = true;
        $id_target = $_GET['edit'];
        $stmt = $conn->prepare("SELECT id, username, nama, role FROM akun WHERE id = ?");
        $stmt->bind_param("i", $id_target);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $edit_id = $row['id'];
            $edit_username = $row['username'];
            $edit_nama = $row['nama'];
            $edit_role_user = $row['role'];
        }
        $stmt->close();
    }
} catch (mysqli_sql_exception $e) {
    if ($e->getCode() == 1062) {
        $pesan = "<div class='alert alert-danger'>Kesalahan: Username sudah digunakan!</div>";
    } else {
        $pesan = "<div class='alert alert-danger'>Kesalahan Sistem: " . $e->getMessage() . "</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Akun - SI-PMB</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

    <nav class="navbar navbar-expand-lg navbar-dark bg-primary mb-4 shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold" href="master_mahasiswa.php">SI-PMB</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <?php if ($role_aktif === 'sysadmin' || $role_aktif === 'petugas_pmb'): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'master_mahasiswa.php' ? 'active fw-bold' : '' ?>" href="master_mahasiswa.php">🎓 Manajemen Mahasiswa</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'pendaftaran_fakultas.php' ? 'active fw-bold' : '' ?>" href="pendaftaran_fakultas.php">🏫 Pendaftaran Fakultas</a>
                        </li>
                    <?php elseif ($role_aktif === 'mahasiswa'): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'pendaftaran_fakultas.php' ? 'active fw-bold' : '' ?>" href="pendaftaran_fakultas.php">🏫 Daftar Fakultas</a>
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
            <div class="col-lg-4 mb-4">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white pb-0">
                        <h5 class="card-title fw-bold text-primary mt-2"><?= $edit_mode ? "Edit Akun" : "Tambah Akun" ?></h5>
                    </div>
                    <div class="card-body">
                        <form action="master_akun.php" method="POST">
                            <?php if ($edit_mode): ?>
                                <input type="hidden" name="id" value="<?= htmlspecialchars($edit_id) ?>">
                            <?php endif; ?>
                            <div class="mb-3">
                                <label class="form-label">Username</label>
                                <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($edit_username) ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Nama Lengkap</label>
                                <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($edit_nama) ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Role</label>
                                <select name="role_user" class="form-select" required>
                                    <option value="sysadmin" <?= $edit_role_user == 'sysadmin' ? 'selected' : '' ?>>Sysadmin</option>
                                    <option value="petugas_pmb" <?= $edit_role_user == 'petugas_pmb' ? 'selected' : '' ?>>Petugas PMB</option>
                                    <option value="mahasiswa" <?= $edit_role_user == 'mahasiswa' ? 'selected' : '' ?>>Mahasiswa</option>
                                </select>
                            </div>
                            <div class="mb-4">
                                <label class="form-label">Password <?= $edit_mode ? '(Kosongkan jika tidak diubah)' : '' ?></label>
                                <input type="password" name="password" class="form-control" <?= $edit_mode ? '' : 'required' ?>>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <?php if($edit_mode): ?>
                                    <button type="submit" name="perbarui" class="btn btn-success fw-bold">Simpan Perubahan</button>
                                    <a href="master_akun.php" class="btn btn-secondary">Batal</a>
                                <?php else: ?>
                                    <button type="submit" name="tambah" class="btn btn-primary fw-bold">Tambah Akun</button>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center pb-0">
                        <h5 class="card-title fw-bold text-secondary mt-2">Daftar Akun</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover table-striped table-bordered align-middle mb-0">
                                <thead class="table-dark">
                                    <tr>
                                        <th scope="col">ID</th>
                                        <th scope="col">Username</th>
                                        <th scope="col">Nama Lengkap</th>
                                        <th scope="col">Role</th>
                                        <th scope="col" class="text-center" style="width: 150px;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    if (isset($conn) && $conn instanceof mysqli) {
                                        $hasil = $conn->query("SELECT * FROM akun ORDER BY id ASC");
                                        if ($hasil->num_rows > 0) {
                                            while ($baris = $hasil->fetch_assoc()) {
                                                echo "<tr>";
                                                echo "<td>" . htmlspecialchars($baris['id']) . "</td>";
                                                echo "<td><strong>" . htmlspecialchars($baris['username']) . "</strong></td>";
                                                echo "<td>" . htmlspecialchars($baris['nama']) . "</td>";
                                                echo "<td><span class='badge bg-info'>" . strtoupper(htmlspecialchars($baris['role'])) . "</span></td>";
                                                
                                                echo "<td class='text-center'>";
                                                echo "<a href='?edit=" . $baris['id'] . "' class='btn btn-warning btn-sm me-1'>Edit</a>";
                                                if ($baris['id'] != $_SESSION['user_id']) {
                                                    echo "<a href='?hapus=" . $baris['id'] . "' class='btn btn-danger btn-sm' onclick='return confirm(\"Yakin hapus akun ini?\");'>Hapus</a>";
                                                }
                                                echo "</td>";
                                                echo "</tr>";
                                            }
                                        } else {
                                            echo "<tr><td colspan='5' class='text-center text-muted'>Belum ada data akun.</td></tr>";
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
