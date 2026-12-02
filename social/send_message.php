<?php
require '../config.php';
header('Content-Type: application/json');

$conn = db();

$sudahLogin = !empty($_SESSION['u'])
    && !empty($_SESSION['u']['role'])
    && !empty($_SESSION['u']['id']);

if (!$sudahLogin) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$metodePost = ($_SERVER['REQUEST_METHOD'] === 'POST');

if (!$metodePost) {
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

$my_key       = $_SESSION['u']['role'] . ':' . (int) $_SESSION['u']['id'];
$receiver_key = trim($_POST['receiver_key'] ?? '');
$message      = trim($_POST['message'] ?? '');

$pesanKosong      = ($message === '');
$formatValid      = preg_match('/^(mahasiswa|dosen|admin):\d+$/', $receiver_key);
$bukanDiriSendiri = ($receiver_key !== $my_key);

if ($pesanKosong || !$formatValid || !$bukanDiriSendiri) {
    echo json_encode(['status' => 'error', 'message' => 'Data tidak valid']);
    exit;
}

try {
    $stmt = mysqli_prepare($conn, "INSERT INTO lms_mahasiswa.messages (sender_key, receiver_key, message) VALUES (?, ?, ?)");
    mysqli_stmt_bind_param($stmt, 'sss', $my_key, $receiver_key, $message);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    echo json_encode(['status' => 'success']);
} catch (Throwable $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>