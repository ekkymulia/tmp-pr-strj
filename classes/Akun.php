<?php
class Akun {
    private $conn;

    public function __construct($db_connection) {
        $this->conn = $db_connection;
    }

    public function login($username, $password) {
        $stmt = $this->conn->prepare("SELECT id, username, password, nama, role FROM akun WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            if (password_verify($password, $row['password'])) {
                return $row; // Return user data on success
            }
        }
        return false; // Login failed
    }

    public function tambahAkun($username, $password_baru, $nama, $role_user) {
        $password_hashed = password_hash($password_baru, PASSWORD_DEFAULT);
        $stmt = $this->conn->prepare("INSERT INTO akun (username, password, nama, role) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $username, $password_hashed, $nama, $role_user);
        
        if ($stmt->execute()) {
            $new_akun_id = $this->conn->insert_id;
            $stmt->close();
            
            // Logic for auto creating profile if role is mahasiswa
            if ($role_user === 'mahasiswa') {
                require_once 'Mahasiswa.php';
                $mahasiswaObj = new Mahasiswa($this->conn);
                $nim_baru = 'PMB' . str_pad($new_akun_id, 4, '0', STR_PAD_LEFT);
                $mahasiswaObj->tambahProfil($nim_baru, $nama, 0.00, $new_akun_id);
            }
            return true;
        }
        $stmt->close();
        return false;
    }

    public function updateAkun($id, $username, $password_baru, $nama, $role_user) {
        if (!empty($password_baru)) {
            $password_hashed = password_hash($password_baru, PASSWORD_DEFAULT);
            $stmt = $this->conn->prepare("UPDATE akun SET username = ?, password = ?, nama = ?, role = ? WHERE id = ?");
            $stmt->bind_param("ssssi", $username, $password_hashed, $nama, $role_user, $id);
        } else {
            $stmt = $this->conn->prepare("UPDATE akun SET username = ?, nama = ?, role = ? WHERE id = ?");
            $stmt->bind_param("sssi", $username, $nama, $role_user, $id);
        }
        
        $success = $stmt->execute();
        $stmt->close();

        if ($success && $role_user === 'mahasiswa') {
            require_once 'Mahasiswa.php';
            $mahasiswaObj = new Mahasiswa($this->conn);
            $mahasiswaObj->sinkronisasiProfil($id, $nama);
        }

        return $success;
    }

    public function updateProfilAkun($id, $password_baru, $nama) {
        if (!empty($password_baru)) {
            $password_hashed = password_hash($password_baru, PASSWORD_DEFAULT);
            $stmt = $this->conn->prepare("UPDATE akun SET nama = ?, password = ? WHERE id = ?");
            $stmt->bind_param("ssi", $nama, $password_hashed, $id);
        } else {
            $stmt = $this->conn->prepare("UPDATE akun SET nama = ? WHERE id = ?");
            $stmt->bind_param("si", $nama, $id);
        }
        $success = $stmt->execute();
        $stmt->close();
        return $success;
    }

    public function hapusAkun($id) {
        $stmt = $this->conn->prepare("DELETE FROM akun WHERE id = ?");
        $stmt->bind_param("i", $id);
        $success = $stmt->execute();
        $stmt->close();
        return $success;
    }
}
?>
