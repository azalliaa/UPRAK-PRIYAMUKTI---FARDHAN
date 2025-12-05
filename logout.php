<?php
// logout.php - Sistem Logout E-Parkir
session_start();

// Catat data user sebelum logout
$user_id = $_SESSION['user_id'] ?? 'unknown';
$user_name = $_SESSION['nama'] ?? 'Guest';
$user_role = $_SESSION['role'] ?? 'unknown';

// Simpan log aktivitas logout
$log_entry = date('Y-m-d H:i:s') . " | User ID: $user_id | Nama: $user_name | Role: $user_role | Aksi: LOGOUT | IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown') . "\n";

// Buat folder logs jika belum ada
if (!is_dir('logs')) {
    mkdir('logs', 0777, true);
}

// Simpan ke file log
file_put_contents('logs/auth.log', $log_entry, FILE_APPEND);

// Hapus semua data session
$_SESSION = array();

// Jika ingin menghapus session cookie juga
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], 
        $params["domain"],
        $params["secure"], 
        $params["httponly"]
    );
}

// Hancurkan session
session_destroy();

// Redirect ke halaman login dengan pesan sukses
header("Location: login.php?message=logout_success");
exit();
?>