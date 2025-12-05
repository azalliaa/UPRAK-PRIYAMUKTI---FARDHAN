<?php
session_start();
require_once 'auth_check.php';
include_once 'config/Database.php';

$database = new Database();
$db = $database->getConnection();

$id_transaksi = $_GET['id'] ?? 0;

$query = "SELECT t.*, k.nomor_plat, k.jenis as jenis_kendaraan, 
                 a.nama_area, u.nama as nama_user, u.username
         FROM tb_transaksi t
         LEFT JOIN tb_kendaraan k ON t.id_kendaraan = k.id
         LEFT JOIN tb_area_parkir a ON t.id_area = a.id
         LEFT JOIN tb_user u ON t.id_user = u.id
         WHERE t.id = :id AND t.status = 'selesai'";

$stmt = $db->prepare($query);
$stmt->bindParam(':id', $id_transaksi);
$stmt->execute();

if($stmt->rowCount() == 0) {
    header("Location: transaksi.php");
    exit();
}

$transaksi = $stmt->fetch(PDO::FETCH_ASSOC);

// Format durasi
$waktu_masuk = new DateTime($transaksi['tgl_masuk']);
$waktu_keluar = new DateTime($transaksi['tgl_keluar']);
$selisih = $waktu_keluar->diff($waktu_masuk);
$durasi = $selisih->h . " jam " . $selisih->i . " menit";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Parkir - E-Parkir</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print {
            body * {
                visibility: hidden;
            }
            .struk-container, .struk-container * {
                visibility: visible;
            }
            .struk-container {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
            }
            .no-print {
                display: none !important;
            }
        }
        .struk-container {
            max-width: 400px;
            margin: 0 auto;
            border: 2px solid #000;
            padding: 20px;
            font-family: 'Courier New', monospace;
        }
        .struk-header {
            text-align: center;
            border-bottom: 2px dashed #000;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }
        .struk-detail {
            margin-bottom: 15px;
        }
        .struk-detail table {
            width: 100%;
        }
        .struk-detail td {
            padding: 4px 0;
        }
        .struk-total {
            border-top: 2px solid #000;
            border-bottom: 2px solid #000;
            padding: 10px 0;
            font-weight: bold;
            font-size: 1.2em;
        }
        .struk-footer {
            text-align: center;
            margin-top: 20px;
            font-size: 0.9em;
            color: #666;
        }
    </style>
</head>
<body>
    <div class="container mt-4 no-print">
        <div class="text-center mb-4">
            <h2>Struk Pembayaran Parkir</h2>
            <p class="text-muted">Struk ini adalah bukti pembayaran yang sah</p>
            <button onclick="window.print()" class="btn btn-primary">
                <i class="fas fa-print me-2"></i>Cetak Struk
            </button>
            <a href="transaksi.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-2"></i>Kembali
            </a>
        </div>
    </div>

    <div class="struk-container">
        <!-- Header -->
        <div class="struk-header">
            <h4>E-PARKIR SYSTEM</h4>
            <p>Jl. Raya Percobaan No. 65 KM. 17,1</p>
            <p>Telp: 022-63730220</p>
            <p>================================</p>
        </div>

        <!-- Detail Transaksi -->
        <div class="struk-detail">
            <table>
                <tr>
                    <td>Invoice:</td>
                    <td class="text-end"><?php echo $transaksi['kode_invoice']; ?></td>
                </tr>
                <tr>
                    <td>Tanggal:</td>
                    <td class="text-end"><?php echo date('d/m/Y H:i', strtotime($transaksi['tgl_keluar'])); ?></td>
                </tr>
                <tr>
                    <td>Petugas:</td>
                    <td class="text-end"><?php echo $transaksi['nama_user']; ?></td>
                </tr>
                <tr><td colspan="2"><hr></td></tr>
                <tr>
                    <td>Plat No:</td>
                    <td class="text-end"><?php echo $transaksi['nomor_plat']; ?></td>
                </tr>
                <tr>
                    <td>Jenis:</td>
                    <td class="text-end"><?php echo strtoupper($transaksi['jenis_kendaraan']); ?></td>
                </tr>
                <tr>
                    <td>Area:</td>
                    <td class="text-end"><?php echo $transaksi['nama_area']; ?></td>
                </tr>
                <tr><td colspan="2"><hr></td></tr>
                <tr>
                    <td>Masuk:</td>
                    <td class="text-end"><?php echo date('H:i', strtotime($transaksi['tgl_masuk'])); ?></td>
                </tr>
                <tr>
                    <td>Keluar:</td>
                    <td class="text-end"><?php echo date('H:i', strtotime($transaksi['tgl_keluar'])); ?></td>
                </tr>
                <tr>
                    <td>Durasi:</td>
                    <td class="text-end"><?php echo $durasi; ?></td>
                </tr>
                <tr><td colspan="2"><hr></td></tr>
            </table>
        </div>

        <!-- Total -->
        <div class="struk-total text-center">
            <div>Total Pembayaran</div>
            <div style="font-size: 1.5em;">
                Rp <?php echo number_format($transaksi['total_biaya'], 0, ',', '.'); ?>
            </div>
            <div style="font-size: 0.9em;">
                Metode: <?php echo strtoupper($transaksi['metode_bayar']); ?>
            </div>
        </div>

        <!-- Footer -->
        <div class="struk-footer">
            <p>================================</p>
            <p>Terima kasih atas kunjungan Anda</p>
            <p>*** SIMPAN STRUK INI ***</p>
            <p>www.smkbn666.com</p>
        </div>
    </div>

    <script>
        // Auto print jika diakses langsung
        window.onload = function() {
            if(window.location.search.includes('print=true')) {
                window.print();
            }
        };
    </script>
</body>
</html>