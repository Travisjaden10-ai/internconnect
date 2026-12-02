
<?php

header("Access-Control-Allow-Origin: http://localhost:5173");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

session_start();

require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    echo json_encode([
        "success" => false,
        "message" => "Unauthorized access."
    ]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

$notification_id = $data['notification_id'] ?? null;

if (!$notification_id) {
    echo json_encode([
        "success" => false,
        "message" => "Notification ID is required."
    ]);
    exit;
}

$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare(
    "UPDATE notifications
     SET is_read = 1
     WHERE id = ? AND user_id = ?"
);

$stmt->bind_param("ii", $notification_id, $user_id);

if ($stmt->execute()) {
    echo json_encode([
        "success" => true,
        "message" => "Notification marked as read."
    ]);
} else {
    echo json_encode([
        "success" => false,
        "message" => "Could not update notification."
    ]);
}

$stmt->close();
$conn->close();
?>
