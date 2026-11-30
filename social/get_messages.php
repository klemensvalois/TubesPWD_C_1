<?php
require '../config.php';
header('Content-Type: application/json');

$other_key = trim($_GET['user_key'] ?? '');
if (
    empty($_SESSION['u']) ||
    empty($_SESSION['u']['role']) ||
    empty($_SESSION['u']['id']) ||
    !preg_match('/^(mahasiswa|dosen|admin):\d+$/', $other_key)
) {
    echo json_encode([]);
    exit;
}

$my_key   = $_SESSION['u']['role'] . ':' . (int) $_SESSION['u']['id'];
$beforeId = isset($_GET['before_id']) ? (int) $_GET['before_id'] : 0;
$limit    = isset($_GET['limit']) ? max(1, min(50, (int) $_GET['limit'])) : 20;

try {
    if ($beforeId <= 0) {
        q(
            "UPDATE lms_mahasiswa.messages
             SET is_read = 1
             WHERE sender_key = ? AND receiver_key = ? AND is_read = 0",
            [$other_key, $my_key]
        );

        $stmt = q(
            "SELECT id, sender_key, receiver_key, message, is_read, DATE_FORMAT(created_at, '%H:%i') AS waktu
             FROM lms_mahasiswa.messages
             WHERE (sender_key = ? AND receiver_key = ?)
                OR (sender_key = ? AND receiver_key = ?)
             ORDER BY id DESC
             LIMIT " . $limit,
            [$my_key, $other_key, $other_key, $my_key]
        );
    } else {
        $stmt = q(
            "SELECT id, sender_key, receiver_key, message, is_read, DATE_FORMAT(created_at, '%H:%i') AS waktu
             FROM lms_mahasiswa.messages
             WHERE ((sender_key = ? AND receiver_key = ?)
                OR (sender_key = ? AND receiver_key = ?))
               AND id < ?
             ORDER BY id DESC
             LIMIT " . $limit,
            [$my_key, $other_key, $other_key, $my_key, $beforeId]
        );
    }

    $rows = ($stmt && method_exists($stmt, 'fetchAll')) ? $stmt->fetchAll() : [];
    $rows = array_reverse($rows);
    echo json_encode($rows);
} catch (Throwable $e) {
    echo json_encode([]);
}