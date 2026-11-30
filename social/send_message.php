<?php
require '../config.php';
header('Content-Type: application/json');

if (empty($_SESSION['u']) || empty($_SESSION['u']['role']) || empty($_SESSION['u']['id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

$my_key       = $_SESSION['u']['role'] . ':' . (int) $_SESSION['u']['id'];
$receiver_key = trim($_POST['receiver_key'] ?? '');
$message      = trim($_POST['message'] ?? '');

if ($message === '' || !preg_match('/^(mahasiswa|dosen|admin):\d+$/', $receiver_key) || $receiver_key === $my_key) {
    echo json_encode(['status' => 'error', 'message' => 'Data tidak valid']);
    exit;
}

try {
    q(
        "INSERT INTO lms_mahasiswa.messages (sender_key, receiver_key, message) VALUES (?, ?, ?)",
        [$my_key, $receiver_key, $message]
    );
    echo json_encode(['status' => 'success']);
} catch (Throwable $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}