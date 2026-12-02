<?php
require 'config.php';

if (!empty($_SESSION['u'])) {
    go('dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role     = $_POST['role'] ?? '';
    $login_id = trim($_POST['login_id'] ?? '');
    $password = $_POST['password'] ?? '';
    $conn     = db();

    $user = null;

    if ($role === 'mahasiswa') {
        $stmt = mysqli_prepare($conn, "SELECT * FROM lms_mahasiswa.mahasiswa WHERE npm = ? OR email = ?");
        mysqli_stmt_bind_param($stmt, 'ss', $login_id, $login_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

    } elseif ($role === 'dosen') {
        $stmt = mysqli_prepare($conn, "SELECT * FROM lms_dosen.dosen WHERE npp = ? OR email = ?");
        mysqli_stmt_bind_param($stmt, 'ss', $login_id, $login_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

    } elseif ($role === 'admin') {
        $stmt = mysqli_prepare($conn, "SELECT * FROM lms_admin.admin WHERE username = ? OR email = ?");
        mysqli_stmt_bind_param($stmt, 'ss', $login_id, $login_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);
    }

    if ($user) {
        $passwordCocok = password_verify($password, $user['password']);
        $passwordLama  = ($password === $user['password']);

        if ($passwordCocok || $passwordLama) {
            unset($user['password']);
            $user['role'] = $role;
            $_SESSION['u'] = $user;
            go('dashboard.php');
        }
    }

    go('index.xhtml?err=' . urlencode('Role, ID/Email, atau Password tidak sesuai.'));
}

go('index.xhtml');
?>