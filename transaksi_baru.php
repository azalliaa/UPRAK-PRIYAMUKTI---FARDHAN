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

// Get kendaraan dan area untuk dropdown
$kendaraan_query = "SELECT id, nomor_plat, jenis, merk FROM tb_kendaraan ORDER BY nomor_plat";
$kendaraan_stmt = $db->prepare($kendaraan_query);
$kendaraan_stmt->execute();

$area_query = "SELECT id, nama_area, kapasitas, tersedia FROM tb_area_parkir WHERE tersedia > 0";
$area_stmt = $db->prepare($area_query);
$area_stmt->execute();

if($_POST) {
    $id_kendaraan = $_POST['id_kendaraan'];
    $id_area = $_POST['id_area'];
    $nomor_plat_baru = trim($_POST['nomor_plat_baru']);
    $jenis_kendaraan_baru = $_POST['jenis_kendaraan_baru'];
    
    if($id_kendaraan == 'baru' && (!empty($nomor_plat_baru) && !empty($jenis_kendaraan_baru))) {
        // Insert kendaraan baru
        $insert_kendaraan = "INSERT INTO tb_kendaraan (nomor_plat, jenis) VALUES (?, ?)";
        $stmt_kendaraan = $db->prepare($insert_kendaraan);
        $stmt_kendaraan->bindParam(1, $nomor_plat_baru);
        $stmt_kendaraan->bindParam(2, $jenis_kendaraan_baru);
        
        if($stmt_kendaraan->execute()) {
            $id_kendaraan = $db->lastInsertId();
        } else {
            $error = "Gagal menambahkan kendaraan baru!";
        }
    }
    
    if(empty($error)) {
        $transaksi->id_kendaraan = $id_kendaraan;
        $transaksi->id_area = $id_area;
        $transaksi->id_user = $_SESSION['user_id'];
        
        if($transaksi->create()) {
            $success = "Transaksi berhasil dibuat!";
            header("refresh:2;url=transaksi.php");
        } else {
            $error = "Gagal membuat transaksi!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi Baru - E-Parkir</title>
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
                        <a class="nav-link active" href="transaksi_baru.php">
                            <i class="fas fa-plus-circle"></i> Transaksi Baru
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="pembayaran.php">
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
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">
                            <i class="fas fa-plus-circle me-2"></i>Transaksi Parkir Baru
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

                        <form method="POST" id="transaksiForm">
                            <div class="mb-4">
                                <h5 class="text-primary mb-3">
                                    <i class="fas fa-car me-2"></i>Data Kendaraan
                                </h5>
                                
                                <div class="mb-3">
                                    <label class="form-label">Pilih Kendaraan</label>
                                    <select class="form-select" id="id_kendaraan" name="id_kendaraan" required>
                                        <option value="">-- Pilih Kendaraan --</option>
                                        <?php while($kendaraan = $kendaraan_stmt->fetch(PDO::FETCH_ASSOC)): ?>
                                        <option value="<?php echo $kendaraan['id']; ?>">
                                            <?php echo $kendaraan['nomor_plat'] . ' - ' . ucfirst($kendaraan['jenis']); ?>
                                            <?php if($kendaraan['merk']): echo ' (' . $kendaraan['merk'] . ')'; endif; ?>
                                        </option>
                                        <?php endwhile; ?>
                                        <option value="baru">+ Kendaraan Baru</option>
                                    </select>
                                </div>

                                <!-- Form Kendaraan Baru -->
                                <div id="formKendaraanBaru" style="display: none;">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Nomor Plat</label>
                                            <input type="text" class="form-control" name="nomor_plat_baru" 
                                                   placeholder="Contoh: B 1234 ABC">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Jenis Kendaraan</label>
                                            <select class="form-select" name="jenis_kendaraan_baru">
                                                <option value="motor">Motor</option>
                                                <option value="mobil" selected>Mobil</option>
                                                <option value="bus">Bus/Truk</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-4">
                                <h5 class="text-primary mb-3">
                                    <i class="fas fa-map-marker-alt me-2"></i>Area Parkir
                                </h5>
                                
                                <div class="mb-3">
                                    <label class="form-label">Pilih Area Parkir</label>
                                    <select class="form-select" name="id_area" required>
                                        <option value="">-- Pilih Area Parkir --</option>
                                        <?php while($area = $area_stmt->fetch(PDO::FETCH_ASSOC)): ?>
                                        <option value="<?php echo $area['id']; ?>">
                                            <?php echo $area['nama_area']; ?> 
                                            (Tersedia: <?php echo $area['tersedia']; ?>/<?php echo $area['kapasitas']; ?>)
                                        </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                
                                <?php if($area_stmt->rowCount() == 0): ?>
                                <div class="alert alert-warning">
                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                    Semua area parkir penuh! Tidak bisa menambah transaksi baru.
                                </div>
                                <?php endif; ?>
                            </div>

                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <a href="transaksi.php" class="btn btn-secondary me-md-2">
                                    <i class="fas fa-arrow-left me-2"></i>Kembali
                                </a>
                                <button type="submit" class="btn btn-primary btn-lg" 
                                        <?php echo ($area_stmt->rowCount() == 0) ? 'disabled' : ''; ?>>
                                    <i class="fas fa-save me-2"></i>Simpan Transaksi
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle form kendaraan baru
        document.getElementById('id_kendaraan').addEventListener('change', function() {
            const formKendaraanBaru = document.getElementById('formKendaraanBaru');
            if(this.value === 'baru') {
                formKendaraanBaru.style.display = 'block';
                // Set required untuk input kendaraan baru
                document.querySelectorAll('#formKendaraanBaru input, #formKendaraanBaru select').forEach(input => {
                    input.required = true;
                });
            } else {
                formKendaraanBaru.style.display = 'none';
                // Remove required
                document.querySelectorAll('#formKendaraanBaru input, #formKendaraanBaru select').forEach(input => {
                    input.required = false;
                });
            }
        });

        // Form validation
        document.getElementById('transaksiForm').addEventListener('submit', function(e) {
            const idKendaraan = document.getElementById('id_kendaraan').value;
            
            if(idKendaraan === 'baru') {
                const nomorPlat = document.querySelector('input[name="nomor_plat_baru"]').value;
                if(!nomorPlat.trim()) {
                    e.preventDefault();
                    alert('Nomor plat harus diisi untuk kendaraan baru!');
                    return false;
                }
            }
        });
    </script>
</body>
</html>