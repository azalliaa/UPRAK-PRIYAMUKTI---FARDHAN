<?php
session_start();
require_once 'auth_check.php';
include_once 'config/Database.php';
include_once 'models/Transaksi.php';

$database = new Database();
$db = $database->getConnection();
$transaksi = new Transaksi($db);

// Get transaksi aktif
$transaksi_aktif = $transaksi->getTransaksiAktif();
// Get semua transaksi
$all_transaksi = $transaksi->read();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi Parkir - E-Parkir</title>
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
                        <a class="nav-link active" href="transaksi.php">
                            <i class="fas fa-receipt"></i> Transaksi
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="transaksi_baru.php">
                            <i class="fas fa-plus-circle"></i> Transaksi Baru
                        </a>
                    </li>
                    <?php if($_SESSION['role'] == 'admin' || $_SESSION['role'] == 'owner'): ?>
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
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>
                <i class="fas fa-receipt me-2"></i>Manajemen Transaksi
            </h2>
            <a href="transaksi_baru.php" class="btn btn-primary">
                <i class="fas fa-plus me-2"></i>Transaksi Baru
            </a>
        </div>

        <!-- Transaksi Aktif -->
        <div class="card mb-4">
            <div class="card-header bg-warning text-dark">
                <h5 class="mb-0">
                    <i class="fas fa-clock me-2"></i>Transaksi Aktif
                    <span class="badge bg-danger ms-2">
                        <?php echo $transaksi_aktif->rowCount(); ?> Aktif
                    </span>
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
                                <th>Area</th>
                                <th>Waktu Masuk</th>
                                <th>Durasi</th>
                                <th>Status</th>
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
                                
                                $status_badge = $row['status'] == 'masuk' ? 'bg-warning' : 'bg-info';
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
                                    <td><?php echo $row['nama_area']; ?></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($row['tgl_masuk'])); ?></td>
                                    <td><?php echo $durasi; ?></td>
                                    <td>
                                        <span class="badge <?php echo $status_badge; ?>">
                                            <?php echo ucfirst($row['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="pembayaran.php?id=<?php echo $row['id']; ?>" 
                                           class="btn btn-success btn-sm">
                                            <i class="fas fa-cash-register me-1"></i>Bayar
                                        </a>
                                        <button class="btn btn-info btn-sm" 
                                                onclick="showDetail(<?php echo htmlspecialchars(json_encode($row)); ?>)">
                                            <i class="fas fa-eye me-1"></i>Detail
                                        </button>
                                    </td>
                                </tr>
                                <?php
                                $no++;
                            }
                            
                            if($no == 1) {
                                echo '<tr><td colspan="9" class="text-center py-4">Tidak ada transaksi aktif</td></tr>';
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Semua Transaksi -->
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">
                    <i class="fas fa-history me-2"></i>Semua Transaksi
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
                                <th>Waktu Keluar</th>
                                <th>Total Biaya</th>
                                <th>Status</th>
                                <th>Pembayaran</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $no = 1;
                            while ($row = $all_transaksi->fetch(PDO::FETCH_ASSOC)) {
                                $status_badge = $row['status'] == 'selesai' ? 'bg-success' : 
                                              ($row['status'] == 'proses' ? 'bg-info' : 'bg-warning');
                                $bayar_badge = $row['dibayar'] == 'dibayar' ? 'bg-success' : 'bg-danger';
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
                                    <td><?php echo date('d/m/Y H:i', strtotime($row['tgl_masuk'])); ?></td>
                                    <td>
                                        <?php echo $row['tgl_keluar'] ? date('d/m/Y H:i', strtotime($row['tgl_keluar'])) : '-'; ?>
                                    </td>
                                    <td>
                                        <?php if($row['total_biaya']): ?>
                                            Rp <?php echo number_format($row['total_biaya'], 0, ',', '.'); ?>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo $status_badge; ?>">
                                            <?php echo ucfirst($row['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo $bayar_badge; ?>">
                                            <?php echo $row['dibayar'] == 'dibayar' ? 'Lunas' : 'Belum Bayar'; ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php
                                $no++;
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Detail -->
    <div class="modal fade" id="detailModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Detail Transaksi</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="modalBody">
                    <!-- Detail akan diisi oleh JavaScript -->
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function showDetail(transaksi) {
            const modalBody = document.getElementById('modalBody');
            const waktuMasuk = new Date(transaksi.tgl_masuk);
            const sekarang = new Date();
            const diff = Math.floor((sekarang - waktuMasuk) / 1000 / 60); // dalam menit
            
            const jam = Math.floor(diff / 60);
            const menit = diff % 60;
            
            modalBody.innerHTML = `
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-bordered">
                            <tr><th>Kode Invoice</th><td>${transaksi.kode_invoice}</td></tr>
                            <tr><th>Nomor Plat</th><td>${transaksi.nomor_plat}</td></tr>
                            <tr><th>Jenis Kendaraan</th><td>${transaksi.jenis_kendaraan}</td></tr>
                            <tr><th>Area Parkir</th><td>${transaksi.nama_area}</td></tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-bordered">
                            <tr><th>Waktu Masuk</th><td>${waktuMasuk.toLocaleString('id-ID')}</td></tr>
                            <tr><th>Durasi Parkir</th><td>${jam} jam ${menit} menit</td></tr>
                            <tr><th>Status</th><td><span class="badge bg-warning">${transaksi.status}</span></td></tr>
                            <tr><th>Pembayaran</th><td><span class="badge bg-danger">${transaksi.dibayar}</span></td></tr>
                        </table>
                    </div>
                </div>
                <div class="text-center mt-3">
                    <a href="pembayaran.php?id=${transaksi.id}" class="btn btn-success btn-lg">
                        <i class="fas fa-cash-register me-2"></i>Proses Pembayaran
                    </a>
                </div>
            `;
            
            new bootstrap.Modal(document.getElementById('detailModal')).show();
        }
    </script>
</body>
</html>