<?php
class Fakultas {
    private $conn;

    public function __construct($db_connection) {
        $this->conn = $db_connection;
    }

    public function cekKetersediaan($kode_fakultas) {
        $stmt = $this->conn->prepare("SELECT (kuota - terisi) AS sisa FROM fakultas WHERE kode_fakultas = ?");
        $stmt->bind_param("s", $kode_fakultas);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            $stmt->close();
            return $row['sisa'] > 0;
        }
        
        $stmt->close();
        return false;
    }
}
?>
