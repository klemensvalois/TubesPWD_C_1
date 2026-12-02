<?php
require '../config.php';
header('Content-Type: application/json');

$conn      = db();
$other_key = trim($_POST['user_key'] ?? '');

$sudahLogin = !empty($_SESSION['u'])
    && !empty($_SESSION['u']['role'])
    && !empty($_SESSION['u']['id']);

$metodePost  = ($_SERVER['REQUEST_METHOD'] === 'POST');
$formatValid = preg_match('/^(mahasiswa|dosen|admin):\d+$/', $other_key);

if (!$sudahLogin || !$metodePost || !$formatValid) {
    echo json_encode(['status' => 'error']);
    exit;
}

$my_key = $_SESSION['u']['role'] . ':' . (int) $_SESSION['u']['id'];

try {
    $stmt = mysqli_prepare($conn, "UPDATE lms_mahasiswa.messages SET is_read = 1 WHERE sender_key = ? AND receiver_key = ? AND is_read = 0");
    mysqli_stmt_bind_param($stmt, 'ss', $other_key, $my_key);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    echo json_encode(['status' => 'success']);
} catch (Throwable $e) {
    echo json_encode(['status' => 'error']);
}
?>