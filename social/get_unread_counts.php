<?php
require '../config.php';
header('Content-Type: application/json');

if (empty($_SESSION['u']) || empty($_SESSION['u']['role']) || empty($_SESSION['u']['id'])) {
    echo json_encode([]);
    exit;
}

$my_key = $_SESSION['u']['role'] . ':' . (int) $_SESSION['u']['id'];

try {
    $stmt = q(
        "SELECT sender_key, COUNT(*) AS total
         FROM lms_mahasiswa.messages
         WHERE receiver_key = ? AND is_read = 0
         GROUP BY sender_key",
        [$my_key]
    );
    $rows = ($stmt && method_exists($stmt, 'fetchAll')) ? $stmt->fetchAll() : [];
    $counts = [];
    foreach ($rows as $r) {
        $counts[$r['sender_key']] = (int) $r['total'];
    }
    echo json_encode($counts);
} catch (Throwable $e) {
    echo json_encode([]);
}