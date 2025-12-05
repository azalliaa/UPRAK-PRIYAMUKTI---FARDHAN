<?php
class Transaksi {
    private $conn;
    private $table_name = "tb_transaksi";

    public $id;
    public $kode_invoice;
    public $id_kendaraan;
    public $id_area;
    public $tgl_masuk;
    public $tgl_keluar;
    public $status;
    public $dibayar;
    public $total_biaya;
    public $metode_bayar;
    public $id_user;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                  SET kode_invoice=:kode_invoice, id_kendaraan=:id_kendaraan, 
                  id_area=:id_area, tgl_masuk=:tgl_masuk, status=:status, 
                  dibayar=:dibayar, id_user=:id_user";
        
        $stmt = $this->conn->prepare($query);
        
        $this->kode_invoice = "INV-" . date('YmdHis') . rand(100, 999);
        $this->tgl_masuk = date('Y-m-d H:i:s');
        $this->status = 'masuk';
        $this->dibayar = 'belum_dibayar';
        
        $stmt->bindParam(":kode_invoice", $this->kode_invoice);
        $stmt->bindParam(":id_kendaraan", $this->id_kendaraan);
        $stmt->bindParam(":id_area", $this->id_area);
        $stmt->bindParam(":tgl_masuk", $this->tgl_masuk);
        $stmt->bindParam(":status", $this->status);
        $stmt->bindParam(":dibayar", $this->dibayar);
        $stmt->bindParam(":id_user", $this->id_user);
        
        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function read() {
        $query = "SELECT t.*, k.nomor_plat, k.jenis as jenis_kendaraan, 
                         a.nama_area, u.nama as nama_user
                 FROM " . $this->table_name . " t
                 LEFT JOIN tb_kendaraan k ON t.id_kendaraan = k.id
                 LEFT JOIN tb_area_parkir a ON t.id_area = a.id
                 LEFT JOIN tb_user u ON t.id_user = u.id
                 ORDER BY t.tgl_masuk DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    public function getTransaksiAktif() {
        $query = "SELECT t.*, k.nomor_plat, k.jenis as jenis_kendaraan, 
                         a.nama_area, u.nama as nama_user
                 FROM " . $this->table_name . " t
                 LEFT JOIN tb_kendaraan k ON t.id_kendaraan = k.id
                 LEFT JOIN tb_area_parkir a ON t.id_area = a.id
                 LEFT JOIN tb_user u ON t.id_user = u.id
                 WHERE t.status != 'selesai'
                 ORDER BY t.tgl_masuk DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    public function prosesPembayaran($id_transaksi, $metode_bayar, $id_user) {
        try {
            $this->conn->beginTransaction();

            // Ambil data transaksi
            $query = "SELECT * FROM " . $this->table_name . " 
                     WHERE id = :id AND status != 'selesai'";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id_transaksi);
            $stmt->execute();
            
            if ($stmt->rowCount() == 0) {
                throw new Exception("Transaksi tidak ditemukan atau sudah selesai!");
            }

            $transaksi = $stmt->fetch(PDO::FETCH_ASSOC);

            // Hitung total biaya
            $total_biaya = $this->hitungBiayaParkir(
                $transaksi['tgl_masuk'], 
                $transaksi['id_kendaraan']
            );

            // Update transaksi
            $update_query = "UPDATE " . $this->table_name . " 
                            SET tgl_keluar = NOW(),
                                status = 'selesai',
                                dibayar = 'dibayar',
                                total_biaya = :total_biaya,
                                metode_bayar = :metode_bayar,
                                id_user = :id_user
                            WHERE id = :id";
            
            $update_stmt = $this->conn->prepare($update_query);
            $update_stmt->bindParam(':total_biaya', $total_biaya);
            $update_stmt->bindParam(':metode_bayar', $metode_bayar);
            $update_stmt->bindParam(':id_user', $id_user);
            $update_stmt->bindParam(':id', $id_transaksi);

            if (!$update_stmt->execute()) {
                throw new Exception("Gagal update transaksi!");
            }

            $this->conn->commit();
            return $total_biaya;

        } catch (Exception $e) {
            $this->conn->rollBack();
            throw $e;
        }
    }

    private function hitungBiayaParkir($tgl_masuk, $id_kendaraan) {
        $waktu_masuk = new DateTime($tgl_masuk);
        $waktu_keluar = new DateTime();
        $selisih = $waktu_keluar->diff($waktu_masuk);
        
        $total_menit = ($selisih->days * 24 * 60) + ($selisih->h * 60) + $selisih->i;
        $total_jam = ceil($total_menit / 60);
        
        // Tarif default
        $tarif = [
            'motor' => 2000,
            'mobil' => 5000,
            'bus' => 10000
        ];
        
        // Ambil jenis kendaraan
        $query = "SELECT jenis FROM tb_kendaraan WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id_kendaraan);
        $stmt->execute();
        $kendaraan = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $jenis = $kendaraan['jenis'] ?? 'mobil';
        $tarif_per_jam = $tarif[$jenis] ?? 5000;
        
        return $total_jam * $tarif_per_jam;
    }
}
?>