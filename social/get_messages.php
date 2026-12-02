<?php
require '../config.php';
header('Content-Type: application/json');

$conn      = db();
$other_key = trim($_GET['user_key'] ?? '');

$sudahLogin = !empty($_SESSION['u'])
    && !empty($_SESSION['u']['role'])
    && !empty($_SESSION['u']['id']);

$formatValid = preg_match('/^(mahasiswa|dosen|admin):\d+$/', $other_key);

if (!$sudahLogin || !$formatValid) {
    echo json_encode([]);
    exit;
}

$my_key   = $_SESSION['u']['role'] . ':' . (int) $_SESSION['u']['id'];
$beforeId = isset($_GET['before_id']) ? (int) $_GET['before_id'] : 0;
$limit    = isset($_GET['limit']) ? max(1, min(50, (int) $_GET['limit'])) : 20;

try {
    $rows = [];

    if ($beforeId <= 0) {
        $stmt_upd = mysqli_prepare($conn, "UPDATE lms_mahasiswa.messages SET is_read = 1 WHERE sender_key = ? AND receiver_key = ? AND is_read = 0");
        mysqli_stmt_bind_param($stmt_upd, 'ss', $other_key, $my_key);
        mysqli_stmt_execute($stmt_upd);
        mysqli_stmt_close($stmt_upd);

        $sql = "SELECT id, sender_key, receiver_key, message, is_read, DATE_FORMAT(created_at, '%H:%i') AS waktu
                FROM lms_mahasiswa.messages
                WHERE (sender_key = ? AND receiver_key = ?)
                   OR (sender_key = ? AND receiver_key = ?)
                ORDER BY id DESC
                LIMIT " . $limit;
                
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'ssss', $my_key, $other_key, $other_key, $my_key);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        
        while ($row = mysqli_fetch_assoc($res)) {
            $rows[] = $row;
        }
        mysqli_stmt_close($stmt);
    } else {
        $sql = "SELECT id, sender_key, receiver_key, message, is_read, DATE_FORMAT(created_at, '%H:%i') AS waktu
                FROM lms_mahasiswa.messages
                WHERE ((sender_key = ? AND receiver_key = ?)
                   OR (sender_key = ? AND receiver_key = ?))
                  AND id < ?
                ORDER BY id DESC
                LIMIT " . $limit;
                
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'ssssi', $my_key, $other_key, $other_key, $my_key, $beforeId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        
        while ($row = mysqli_fetch_assoc($res)) {
            $rows[] = $row;
        }
        mysqli_stmt_close($stmt);
    }

    $rows = array_reverse($rows);
    echo json_encode($rows);
} catch (Throwable $e) {
    echo json_encode([]);
}
?>