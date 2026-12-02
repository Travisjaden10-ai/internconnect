
<?php

header("Access-Control-Allow-Origin: http://localhost:5173");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

session_start();

require_once __DIR__ . '/../config/database.php';

// Check request method
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Only GET requests are allowed."
    ]);
    exit;
}

// Check student login
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'student'
) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Please log in using a student account."
    ]);
    exit;
}

// Fetch open vacancies and company names
$sql = "SELECT
            v.*,
            cp.company_name
        FROM vacancies v
        INNER JOIN company_profiles cp
            ON v.company_id = cp.id
        WHERE v.status = 'open'
        AND (
            v.application_deadline IS NULL
            OR v.application_deadline >= CURDATE()
        )
        ORDER BY v.created_at DESC";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Unable to prepare vacancies query."
    ]);
    exit;
}

$stmt->execute();

$result = $stmt->get_result();

$vacancies = [];

while ($row = $result->fetch_assoc()) {
    $vacancies[] = $row;
}

echo json_encode([
    "success" => true,
    "vacancies" => $vacancies
]);

$stmt->close();
$conn->close();

?>
