<?php
session_start();
require_once 'auth_check.php';
include_once 'config/Database.php';

$database = new Database();
$db = $database->getConnection();

$query = "SELECT * FROM tb_user WHERE id = ?";
$stmt = $db->prepare($query);
$stmt->bindParam(1, $_SESSION['user_id']);
$stmt->execute();
$user_data = $stmt->fetch(PDO::FETCH_ASSOC);

$success = '';
$error = '';

if($_POST) {
    $nama = trim($_POST['nama']);
    $username = trim($_POST['username']);
    
    if(empty($nama) || empty($username)) {
        $error = "Nama dan username harus diisi!";
    } else {
        $check_query = "SELECT id FROM tb_user WHERE username = ? AND id != ?";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->bindParam(1, $username);
        $check_stmt->bindParam(2, $_SESSION['user_id']);
        $check_stmt->execute();
        
        if($check_stmt->rowCount() > 0) {
            $error = "Username sudah digunakan!";
        } else {
            $update_query = "UPDATE tb_user SET nama = ?, username = ? WHERE id = ?";
            $update_stmt = $db->prepare($update_query);
            $update_stmt->bindParam(1, $nama);
            $update_stmt->bindParam(2, $username);
            $update_stmt->bindParam(3, $_SESSION['user_id']);
            
            if($update_stmt->execute()) {
                $_SESSION['nama'] = $nama;
                $_SESSION['username'] = $username;
                $success = "Profile berhasil diupdate!";
                $user_data['nama'] = $nama;
                $user_data['username'] = $username;
            } else {
                $error = "Terjadi kesalahan saat update profile!";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - E-Parkir</title>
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
                                <a class="dropdown-item active" href="profile.php">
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
                            <i class="fas fa-user-edit me-2"></i>Edit Profile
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

                        <form method="POST">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Nama Lengkap</label>
                                    <input type="text" class="form-control" name="nama" 
                                           value="<?php echo htmlspecialchars($user_data['nama']); ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Username</label>
                                    <input type="text" class="form-control" name="username" 
                                           value="<?php echo htmlspecialchars($user_data['username']); ?>" required>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Role</label>
                                    <input type="text" class="form-control" value="<?php echo ucfirst($user_data['role']); ?>" readonly>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Terakhir Login</label>
                                    <input type="text" class="form-control" 
                                           value="<?php echo $user_data['last_login'] ? date('d/m/Y H:i', strtotime($user_data['last_login'])) : 'Belum pernah login'; ?>" 
                                           readonly>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Tanggal Bergabung</label>
                                    <input type="text" class="form-control" 
                                           value="<?php echo date('d/m/Y', strtotime($user_data['created_at'])); ?>" 
                                           readonly>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">ID Pengguna</label>
                                    <input type="text" class="form-control" value="<?php echo $user_data['id']; ?>" readonly>
                                </div>
                            </div>
                            
                            <div class="d-flex justify-content-between">
                                <a href="index.php" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left me-2"></i>Kembali ke Dashboard
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Simpan Perubahan
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>