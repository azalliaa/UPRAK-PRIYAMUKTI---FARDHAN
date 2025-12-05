<?php
session_start();
require_once 'auth_check.php';
include_once 'config/Database.php';
include_once 'models/Transaksi.php';

$database = new Database();
$db = $database->getConnection();
$transaksi = new Transaksi($db);

$error = '';
$success = '';
$data_transaksi = null;

if(isset($_GET['id'])) {
    $id_transaksi = $_GET['id'];
    
    $query = "SELECT t.*, k.nomor_plat, k.jenis as jenis_kendaraan, 
                     k.merk, k.pemilik, a.nama_area
             FROM tb_transaksi t
             LEFT JOIN tb_kendaraan k ON t.id_kendaraan = k.id
             LEFT JOIN tb_area_parkir a ON t.id_area = a.id
             WHERE t.id = :id AND t.status != 'selesai'";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id_transaksi);
    $stmt->execute();
    
    if($stmt->rowCount() == 1) {
        $data_transaksi = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Hitung estimasi biaya
        $waktu_masuk = new DateTime($data_transaksi['tgl_masuk']);
        $waktu_sekarang = new DateTime();
        $selisih = $waktu_sekarang->diff($waktu_masuk);
        $total_menit = ($selisih->days * 24 * 60) + ($selisih->h * 60) + $selisih->i;
        $total_jam = ceil($total_menit / 60);
        
        $tarif = [
            'motor' => 2000,
            'mobil' => 5000,
            'bus' => 10000
        ];
        
        $jenis = $data_transaksi['jenis_kendaraan'] ?? 'mobil';
        $tarif_per_jam = $tarif[$jenis] ?? 5000;
        $data_transaksi['estimasi_biaya'] = $total_jam * $tarif_per_jam;
        $data_transaksi['durasi'] = $selisih->h . " jam " . $selisih->i . " menit";
    } else {
        $error = "Transaksi tidak ditemukan atau sudah dibayar!";
    }
}

if($_POST && isset($_POST['proses_bayar'])) {
    $id_transaksi = $_POST['id_transaksi'];
    $metode_bayar = $_POST['metode_bayar'];
    
    try {
        $total_biaya = $transaksi->prosesPembayaran($id_transaksi, $metode_bayar, $_SESSION['user_id']);
        $success = "Pembayaran berhasil! Total: Rp " . number_format($total_biaya, 0, ',', '.');
        header("refresh:2;url=struk.php?id=" . $id_transaksi);
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran Parkir - E-Parkir</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="styles/main.css" rel="stylesheet">
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-parking"></i> E-Parkir System
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">
                            <i class="fas fa-home"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="transaksi.php">
                            <i class="fas fa-receipt"></i> Transaksi
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="transaksi_baru.php">
                            <i class="fas fa-plus-circle"></i> Transaksi Baru
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="pembayaran.php">
                            <i class="fas fa-cash-register"></i> Pembayaran
                        </a>
                    </li>
                </ul>
                
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" 
                           data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-user me-1"></i>
                            <?php echo $_SESSION['nama']; ?>
                            <span class="badge bg-light text-dark ms-2"><?php echo $_SESSION['role']; ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                            <li>
                                <a class="dropdown-item" href="profile.php">
                                    <i class="fas fa-user-edit me-2"></i>Edit Profile
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="change_password.php">
                                    <i class="fas fa-key me-2"></i>Ubah Password
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item text-danger" href="logout.php" 
                                   onclick="return confirm('Yakin ingin logout?')">
                                    <i class="fas fa-sign-out-alt me-2"></i>Logout
                                </a>
                            </li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-md-8 offset-md-2">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h4 class="mb-0">
                            <i class="fas fa-cash-register me-2"></i>Pembayaran Parkir
                        </h4>
                    </div>
                    <div class="card-body">
                        <?php if($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            <?php echo $error; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                        <?php endif; ?>

                        <?php if($success): ?>
                        <div class="alert alert-success alert-dismissible fade show">
                            <i class="fas fa-check-circle me-2"></i>
                            <?php echo $success; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                        <?php endif; ?>

                        <?php if($data_transaksi): ?>
                        <!-- Detail Transaksi -->
                        <div class="mb-4">
                            <h5 class="text-primary">
                                <i class="fas fa-receipt me-2"></i>Detail Transaksi
                            </h5>
                            <div class="row">
                                <div class="col-md-6">
                                    <table class="table table-bordered">
                                        <tr>
                                            <th width="40%">Kode Invoice</th>
                                            <td><?php echo $data_transaksi['kode_invoice']; ?></td>
                                        </tr>
                                        <tr>
                                            <th>Nomor Plat</th>
                                            <td><?php echo $data_transaksi['nomor_plat']; ?></td>
                                        </tr>
                                        <tr>
                                            <th>Jenis Kendaraan</th>
                                            <td>
                                                <span class="badge bg-info">
                                                    <?php echo ucfirst($data_transaksi['jenis_kendaraan']); ?>
                                                </span>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Area Parkir</th>
                                            <td><?php echo $data_transaksi['nama_area']; ?></td>
                                        </tr>
                                    </table>
                                </div>
                                <div class="col-md-6">
                                    <table class="table table-bordered">
                                        <tr>
                                            <th width="40%">Waktu Masuk</th>
                                            <td><?php echo date('d/m/Y H:i', strtotime($data_transaksi['tgl_masuk'])); ?></td>
                                        </tr>
                                        <tr>
                                            <th>Waktu Keluar</th>
                                            <td><?php echo date('d/m/Y H:i'); ?></td>
                                        </tr>
                                        <tr>
                                            <th>Durasi</th>
                                            <td><?php echo $data_transaksi['durasi']; ?></td>
                                        </tr>
                                        <tr class="table-warning">
                                            <th><strong>Total Biaya</strong></th>
                                            <td><strong>Rp <?php echo number_format($data_transaksi['estimasi_biaya'], 0, ',', '.'); ?></strong></td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- Form Pembayaran -->
                        <form method="POST">
                            <input type="hidden" name="id_transaksi" value="<?php echo $data_transaksi['id']; ?>">
                            
                            <div class="mb-4">
                                <h5 class="text-primary">
                                    <i class="fas fa-credit-card me-2"></i>Metode Pembayaran
                                </h5>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <div class="form-check card method-card">
                                            <input class="form-check-input" type="radio" name="metode_bayar" 
                                                   id="tunai" value="tunai" checked>
                                            <label class="form-check-label card-body text-center" for="tunai">
                                                <i class="fas fa-money-bill-wave fa-2x text-success mb-2"></i>
                                                <h6>Tunai</h6>
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="form-check card method-card">
                                            <input class="form-check-input" type="radio" name="metode_bayar" 
                                                   id="qris" value="qris">
                                            <label class="form-check-label card-body text-center" for="qris">
                                                <i class="fas fa-qrcode fa-2x text-primary mb-2"></i>
                                                <h6>QRIS</h6>
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="form-check card method-card">
                                            <input class="form-check-input" type="radio" name="metode_bayar" 
                                                   id="transfer" value="transfer">
                                            <label class="form-check-label card-body text-center" for="transfer">
                                                <i class="fas fa-mobile-alt fa-2x text-info mb-2"></i>
                                                <h6>E-Wallet</h6>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <a href="transaksi.php" class="btn btn-secondary me-md-2">
                                    <i class="fas fa-arrow-left me-2"></i>Kembali
                                </a>
                                <button type="submit" name="proses_bayar" class="btn btn-success btn-lg">
                                    <i class="fas fa-check-circle me-2"></i>Proses Pembayaran
                                </button>
                            </div>
                        </form>

                        <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-exclamation-triangle fa-3x text-warning mb-3"></i>
                            <h4>Data Transaksi Tidak Ditemukan</h4>
                            <p>Transaksi mungkin sudah dibayar atau tidak valid.</p>
                            <a href="transaksi.php" class="btn btn-primary">
                                <i class="fas fa-arrow-left me-2"></i>Kembali ke Transaksi
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>