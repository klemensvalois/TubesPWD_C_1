<?php
require '../config.php';
header('Content-Type: application/json');

$conn = db();

$sudahLogin = !empty($_SESSION['u'])
    && !empty($_SESSION['u']['role'])
    && !empty($_SESSION['u']['id']);

if (!$sudahLogin) {
    echo json_encode([]);
    exit;
}

$my_key = $_SESSION['u']['role'] . ':' . (int) $_SESSION['u']['id'];

try {
    $stmt = mysqli_prepare($conn, "SELECT sender_key, COUNT(*) AS total FROM lms_mahasiswa.messages WHERE receiver_key = ? AND is_read = 0 GROUP BY sender_key");
    mysqli_stmt_bind_param($stmt, 's', $my_key);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);

    $counts = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $counts[$row['sender_key']] = (int) $row['total'];
    }
    mysqli_stmt_close($stmt);

    echo json_encode($counts);
} catch (Throwable $e) {
    echo json_encode([]);
}
?>