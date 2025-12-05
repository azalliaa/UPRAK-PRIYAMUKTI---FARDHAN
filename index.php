<?php
session_start();
require_once 'auth_check.php';
include_once 'config/Database.php';
include_once 'models/Transaksi.php';

$database = new Database();
$db = $database->getConnection();
$transaksi = new Transaksi($db);

// Get statistics
$query_stats = "SELECT 
    (SELECT COUNT(*) FROM tb_transaksi WHERE status != 'selesai') as total_aktif,
    (SELECT COUNT(*) FROM tb_transaksi WHERE DATE(tgl_masuk) = CURDATE()) as total_hari_ini,
    (SELECT COUNT(*) FROM tb_transaksi WHERE status = 'selesai' AND DATE(tgl_keluar) = CURDATE()) as total_selesai,
    (SELECT COALESCE(SUM(total_biaya), 0) FROM tb_transaksi WHERE status = 'selesai' AND DATE(tgl_keluar) = CURDATE()) as pendapatan_hari_ini";

$stmt_stats = $db->prepare($query_stats);
$stmt_stats->execute();
$stats = $stmt_stats->fetch(PDO::FETCH_ASSOC);

// Get transaksi aktif
$transaksi_aktif = $transaksi->getTransaksiAktif();
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - E-Parkir</title>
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
                        <a class="nav-link active" href="index.php">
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
                    <?php if ($_SESSION['role'] == 'admin' || $_SESSION['role'] == 'owner'): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="#">
                                <i class="fas fa-chart-bar"></i> Laporan
                            </a>
                        </li>
                    <?php endif; ?>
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
                            <li>
                                <hr class="dropdown-divider">
                            </li>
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
        <!-- Welcome Banner -->
        <div class="dashboard-header">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="display-6">Selamat Datang, <?php echo $_SESSION['nama']; ?>!</h1>
                    <p class="lead text-muted">Sistem Manajemen Parkir - <?php echo ucfirst($_SESSION['role']); ?></p>
                </div>
                <div class="col-md-4 text-end">
                    <div class="text-muted">
                        <i class="fas fa-calendar me-1"></i>
                        <?php echo date('l, d F Y'); ?>
                    </div>
                    <div class="text-muted">
                        <i class="fas fa-clock me-1"></i>
                        <span id="current-time"><?php echo date('H:i:s'); ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <span class="stat-number text-primary"><?php echo $stats['total_aktif']; ?></span>
                <div class="stat-label">Transaksi Aktif</div>
                <i class="fas fa-car fa-2x mt-3 text-primary"></i>
            </div>

            <div class="stat-card">
                <span class="stat-number text-warning"><?php echo $stats['total_hari_ini']; ?></span>
                <div class="stat-label">Masuk Hari Ini</div>
                <i class="fas fa-sign-in-alt fa-2x mt-3 text-warning"></i>
            </div>

            <div class="stat-card">
                <span class="stat-number text-danger"><?php echo $stats['total_selesai']; ?></span>
                <div class="stat-label">Selesai Hari Ini</div>
                <i class="fas fa-sign-out-alt fa-2x mt-3 text-danger"></i>
            </div>

            <div class="stat-card">
                <span class="stat-number text-success">Rp
                    <?php echo number_format($stats['pendapatan_hari_ini'], 0, ',', '.'); ?></span>
                <div class="stat-label">Pendapatan Hari Ini</div>
                <i class="fas fa-money-bill-wave fa-2x mt-3 text-success"></i>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-bolt me-2"></i>Quick Actions
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3 mb-3">
                                <a href="transaksi_baru.php" class="btn btn-success w-100 py-3">
                                    <i class="fas fa-plus-circle fa-2x mb-2"></i><br>
                                    Transaksi Baru
                                </a>
                            </div>
                            <div class="col-md-3 mb-3">
                                <a href="transaksi.php" class="btn btn-info w-100 py-3">
                                    <i class="fas fa-list fa-2x mb-2"></i><br>
                                    Lihat Transaksi
                                </a>
                            </div>
                            <div class="col-md-3 mb-3">
                                <a href="pembayaran.php" class="btn btn-warning w-100 py-3">
                                    <i class="fas fa-cash-register fa-2x mb-2"></i><br>
                                    Proses Bayar
                                </a>
                            </div>
                            <div class="col-md-3 mb-3">
                                <a href="profile.php" class="btn btn-secondary w-100 py-3">
                                    <i class="fas fa-user-cog fa-2x mb-2"></i><br>
                                    Profile
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Active Transactions -->
        <div class="card">
            <div class="card-header bg-warning text-dark">
                <h5 class="mb-0">
                    <i class="fas fa-clock me-2"></i>Transaksi Aktif Terbaru
                </h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead class="table-dark">
                            <tr>
                                <th>No</th>
                                <th>Kode Invoice</th>
                                <th>Nomor Plat</th>
                                <th>Jenis</th>
                                <th>Waktu Masuk</th>
                                <th>Durasi</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $no = 1;
                            while ($row = $transaksi_aktif->fetch(PDO::FETCH_ASSOC)) {
                                $waktu_masuk = new DateTime($row['tgl_masuk']);
                                $waktu_sekarang = new DateTime();
                                $selisih = $waktu_sekarang->diff($waktu_masuk);
                                $durasi = $selisih->h . " jam " . $selisih->i . " menit";
                                ?>
                                <tr>
                                    <td><?php echo $no; ?></td>
                                    <td><strong><?php echo $row['kode_invoice']; ?></strong></td>
                                    <td><?php echo $row['nomor_plat']; ?></td>
                                    <td>
                                        <span class="badge bg-secondary">
                                            <?php echo ucfirst($row['jenis_kendaraan']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('H:i', strtotime($row['tgl_masuk'])); ?></td>
                                    <td><?php echo $durasi; ?></td>
                                    <td>
                                        <a href="pembayaran.php?id=<?php echo $row['id']; ?>"
                                            class="btn btn-success btn-sm">
                                            <i class="fas fa-cash-register me-1"></i>Bayar
                                        </a>
                                    </td>
                                </tr>
                                <?php
                                $no++;
                            }

                            if ($no == 1) {
                                echo '<tr><td colspan="7" class="text-center py-4">Tidak ada transaksi aktif</td></tr>';
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Update real-time clock
        function updateClock() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('id-ID', {
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit'
            });
            document.getElementById('current-time').textContent = timeString;
        }

        setInterval(updateClock, 1000);
        updateClock();
    </script>
</body>

</html>