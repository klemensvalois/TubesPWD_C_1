<?php
session_start();
date_default_timezone_set('Asia/Jakarta');

$docRoot = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
$appDir  = str_replace('\\', '/', __DIR__);

if ($docRoot !== '' && stripos($appDir, $docRoot) === 0) {
    define('BASE', substr($appDir, strlen($docRoot)));
} else {
    define('BASE', '/lms');
}

function db()
{
    static $conn = null;

    if ($conn === null) {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $conn = new mysqli('localhost', 'root', '', '');
        $conn->set_charset('utf8mb4');
    }

    return $conn;
}

function e($text)
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

function asset($file)
{
    $path  = __DIR__ . '/assets/' . $file;
    $versi = is_file($path) ? filemtime($path) : 0;

    return BASE . '/assets/' . $file . '?v=' . $versi;
}

function go($url)
{
    header('Location: ' . BASE . '/' . $url);
    exit;
}

function flash($message = null)
{
    if ($message !== null) {
        $_SESSION['flash'] = $message;
        return;
    }

    $text = $_SESSION['flash'] ?? '';
    unset($_SESSION['flash']);
    return $text;
}

function need($role)
{
    $sudahLogin = !empty($_SESSION['u']);
    $peranCocok = $sudahLogin && $_SESSION['u']['role'] === $role;

    if (!$peranCocok) {
        go('index.php');
    }
}

function csrf()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
    }

    return '<input type="hidden" name="csrf_token" value="' . $_SESSION['csrf_token'] . '" />';
}

function chk()
{
    $tokenSession = $_SESSION['csrf_token'] ?? '';
    $tokenKirim   = $_POST['csrf_token'] ?? '';

    if (!hash_equals($tokenSession, $tokenKirim)) {
        http_response_code(400);
        exit('Token CSRF tidak valid. Muat ulang halaman.');
    }
}

function upload($file)
{
    if (!isset($file) || $file['error'] !== 0 || $file['size'] > 5 * 1024 * 1024) {
        return null;
    }

    $ext       = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $diizinkan = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'zip', 'txt', 'png', 'jpg', 'jpeg'];

    if (!in_array($ext, $diizinkan, true)) {
        return null;
    }

    $folder = __DIR__ . '/uploads';
    if (!is_dir($folder)) {
        mkdir($folder, 0777, true);
    }

    $namaBaru = bin2hex(random_bytes(8)) . '.' . $ext;
    $tujuan   = $folder . '/' . $namaBaru;

    if (move_uploaded_file($file['tmp_name'], $tujuan)) {
        return $namaBaru;
    }

    return null;
}

const DL = "COALESCE(
                (SELECT MAX(p.deadline_baru)
                 FROM lms_dosen.perpanjangan p
                 WHERE p.tugas_id = t.id AND p.mhs_id = ?),
                t.deadline
            )";

function upload_foto($file)
{
    if (!isset($file) || $file['error'] !== 0) {
        return null;
    }

    if ($file['size'] > 2 * 1024 * 1024) {
        return null;
    }

    $ext       = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $diizinkan = ['jpg', 'jpeg', 'png', 'gif'];

    if (!in_array($ext, $diizinkan, true)) {
        return null;
    }

    $folder = __DIR__ . '/uploads/profil';
    if (!is_dir($folder)) {
        mkdir($folder, 0777, true);
    }

    $namaFile = 'profil_' . time() . '_' . rand(100, 999) . '.' . $ext;
    $tujuan   = $folder . '/' . $namaFile;

    if (move_uploaded_file($file['tmp_name'], $tujuan)) {
        return $namaFile;
    }

    return null;
}
?>