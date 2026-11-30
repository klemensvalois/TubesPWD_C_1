<?php
require '../config.php';
header('Content-Type: application/json');

$other_key = trim($_POST['user_key'] ?? '');
if (
    empty($_SESSION['u']) ||
    empty($_SESSION['u']['role']) ||
    empty($_SESSION['u']['id']) ||
    $_SERVER['REQUEST_METHOD'] !== 'POST' ||
    !preg_match('/^(mahasiswa|dosen|admin):\d+$/', $other_key)
) {
    echo json_encode(['status' => 'error']);
    exit;
}

$my_key = $_SESSION['u']['role'] . ':' . (int) $_SESSION['u']['id'];

try {
    q(
        "UPDATE lms_mahasiswa.messages
         SET is_read = 1
         WHERE sender_key = ? AND receiver_key = ? AND is_read = 0",
        [$other_key, $my_key]
    );
    echo json_encode(['status' => 'success']);
} catch (Throwable $e) {
    echo json_encode(['status' => 'error']);
}