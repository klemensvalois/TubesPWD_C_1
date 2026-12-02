<?php
require 'config.php';
header('Content-Type: text/plain; charset=utf-8');

$conn = db();

if (isset($_GET['npm'])) {
    $npm = trim($_GET['npm']);
    
    if ($npm === '') {
        echo 'kosong';
        exit;
    }
    
    // Gunakan prepared statement untuk keamanan
    $stmt = mysqli_prepare($conn, "SELECT id FROM lms_mahasiswa.mahasiswa WHERE npm = ?");
    mysqli_stmt_bind_param($stmt, 's', $npm);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    // Ambil datanya
    $ada = mysqli_fetch_assoc($result);
    
    if ($ada) {
        echo 'dipakai';
    } else {
        echo 'tersedia';
    }
    
    mysqli_stmt_close($stmt);
    exit;
}

if (isset($_GET['email'])) {
    $email = trim($_GET['email']);
    
    if ($email === '') {
        echo 'kosong';
        exit;
    }
    
    $stmt = mysqli_prepare($conn, "SELECT id FROM lms_mahasiswa.mahasiswa WHERE email = ?");
    mysqli_stmt_bind_param($stmt, 's', $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $ada = mysqli_fetch_assoc($result);
    
    if ($ada) {
        echo 'dipakai';
    } else {
        echo 'tersedia';
    }
    
    mysqli_stmt_close($stmt);
    exit;
}
?>