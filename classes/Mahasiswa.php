<?php
class Mahasiswa {
    private $conn;

    public function __construct($db_connection) {
        $this->conn = $db_connection;
    }

    public function tambahProfil($nim, $nama, $ipk, $akun_id) {
        $stmt = $this->conn->prepare("INSERT INTO mahasiswa (nim, nama, ipk, akun_id) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssdi", $nim, $nama, $ipk, $akun_id);
        $success = $stmt->execute();
        $stmt->close();
        return $success;
    }

    public function updateProfil($nim, $nama, $ipk) {
        $stmt = $this->conn->prepare("UPDATE mahasiswa SET nama = ?, ipk = ? WHERE nim = ?");
        $stmt->bind_param("sds", $nama, $ipk, $nim);
        $success = $stmt->execute();
        $stmt->close();

        if ($success) {
            // Update akun nama as well to keep them in sync
            $stmt_upd_akun = $this->conn->prepare("UPDATE akun a JOIN mahasiswa m ON a.id = m.akun_id SET a.nama = ? WHERE m.nim = ?");
            $stmt_upd_akun->bind_param("ss", $nama, $nim);
            $stmt_upd_akun->execute();
            $stmt_upd_akun->close();
        }

        return $success;
    }

    public function sinkronisasiProfil($akun_id, $nama) {
        $cek_mhs = $this->conn->query("SELECT nim FROM mahasiswa WHERE akun_id = $akun_id");
        if ($cek_mhs->num_rows == 0) {
            $nim_baru = 'PMB' . str_pad($akun_id, 4, '0', STR_PAD_LEFT);
            $this->tambahProfil($nim_baru, $nama, 0.00, $akun_id);
        } else {
            $stmt_upd = $this->conn->prepare("UPDATE mahasiswa SET nama = ? WHERE akun_id = ?");
            $stmt_upd->bind_param("si", $nama, $akun_id);
            $stmt_upd->execute();
            $stmt_upd->close();
        }
    }

    public function updateProfilByAkunId($akun_id, $nama, $ipk) {
        $stmt = $this->conn->prepare("UPDATE mahasiswa SET nama = ?, ipk = ? WHERE akun_id = ?");
        $stmt->bind_param("sdi", $nama, $ipk, $akun_id);
        $success = $stmt->execute();
        $stmt->close();
        return $success;
    }

    public function hapusMahasiswa($nim) {
        $stmt = $this->conn->prepare("DELETE FROM mahasiswa WHERE nim = ?");
        $stmt->bind_param("s", $nim);
        $success = $stmt->execute();
        $stmt->close();
        return $success;
    }

    public function getProfilByNim($nim) {
        $stmt = $this->conn->prepare("SELECT nim, nama, ipk FROM mahasiswa WHERE nim = ?");
        $stmt->bind_param("s", $nim);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = $result->fetch_assoc();
        $stmt->close();
        return $data;
    }
}
?>
