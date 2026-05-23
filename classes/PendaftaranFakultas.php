<?php
class PendaftaranFakultas {
    private $conn;

    public function __construct($db_connection) {
        $this->conn = $db_connection;
    }

    public function prosesDaftar($nim, $kode_fakultas) {
        // Cek jika mahasiswa sudah terdaftar di fakultas tersebut
        $stmt_cek = $this->conn->prepare("SELECT id_daftar FROM pendaftaran_fakultas WHERE nim = ? AND kode_fakultas = ?");
        $stmt_cek->bind_param("ss", $nim, $kode_fakultas);
        $stmt_cek->execute();
        $result_cek = $stmt_cek->get_result();
        
        if ($result_cek->num_rows > 0) {
            $stmt_cek->close();
            return ['status' => 'warning', 'message' => 'Mahasiswa ini sudah terdaftar di fakultas tersebut.'];
        }
        $stmt_cek->close();

        // Lakukan pendaftaran
        $stmt = $this->conn->prepare("INSERT INTO pendaftaran_fakultas (nim, kode_fakultas) VALUES (?, ?)");
        $stmt->bind_param("ss", $nim, $kode_fakultas);
        
        if ($stmt->execute()) {
            $stmt->close();
            return ['status' => 'success', 'message' => 'Pendaftaran Fakultas berhasil!'];
        } else {
            $stmt->close();
            return ['status' => 'error', 'message' => 'Gagal mendaftar (Mungkin Kuota Penuh).'];
        }
    }

    public function batalDaftar($id_daftar, $kode_fakultas) {
        $stmt = $this->conn->prepare("DELETE FROM pendaftaran_fakultas WHERE id_daftar = ?");
        $stmt->bind_param("i", $id_daftar);
        
        if ($stmt->execute()) {
            $stmt->close();
            
            // Kurangi kuota yang terisi
            $stmt2 = $this->conn->prepare("UPDATE fakultas SET terisi = terisi - 1 WHERE kode_fakultas = ? AND terisi > 0");
            $stmt2->bind_param("s", $kode_fakultas);
            $stmt2->execute();
            $stmt2->close();
            
            return true;
        }
        
        $stmt->close();
        return false;
    }
}
?>
