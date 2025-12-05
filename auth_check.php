<?php
session_start();

if(!isset($_SESSION['user_id']) || !isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    $_SESSION['error'] = "Silakan login terlebih dahulu!";
    header("Location: login.php");
    exit();
}

function checkRole($allowed_roles) {
    if(!in_array($_SESSION['role'], $allowed_roles)) {
        $_SESSION['error'] = "Anda tidak memiliki akses ke halaman ini!";
        header("Location: index.php");
        exit();
    }
}
?>