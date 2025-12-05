<?php
session_start();

require_once 'config/Database.php';
require_once 'models/User.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    if (!$db) {
        throw new Exception("Koneksi database gagal!");
    }
    
    $user = new User($db);

    if($_POST) {
        $username = trim($_POST['username']);
        $password = trim($_POST['password']);
        
        if(empty($username) || empty($password)) {
            $_SESSION['error'] = "Username dan password harus diisi!";
            header("Location: login.php");
            exit();
        }
        
        $user_data = $user->login($username, $password);
        
        if($user_data) {
            $_SESSION['user_id'] = $user_data['id'];
            $_SESSION['nama'] = $user_data['nama'];
            $_SESSION['username'] = $user_data['username'];
            $_SESSION['role'] = $user_data['role'];
            $_SESSION['logged_in'] = true;
            
            $update_query = "UPDATE tb_user SET last_login = NOW() WHERE id = ?";
            $update_stmt = $db->prepare($update_query);
            $update_stmt->execute([$user_data['id']]);
            
            $_SESSION['success'] = "Selamat datang, " . $user_data['nama'] . "!";
            header("Location: index.php");
            exit();
            
        } else {
            $_SESSION['error'] = "Username atau password salah!";
            header("Location: login.php");
            exit();
        }
    } else {
        header("Location: login.php");
        exit();
    }
    
} catch (Exception $e) {
    error_log("Login Error: " . $e->getMessage());
    $_SESSION['error'] = "Terjadi kesalahan sistem. Silakan coba lagi.";
    header("Location: login.php");
    exit();
}
?>