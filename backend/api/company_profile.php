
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

session_set_cookie_params([
    'httponly' => true,
    'secure' => false,
    'samesite' => 'Lax',
    'path' => '/'
]);

session_start();

require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Only GET requests are allowed."
    ]);
    exit;
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'company') {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Unauthorized. Please log in as a company."
    ]);
    exit;
}

$user_id = $_SESSION['user_id'];

$sql = "SELECT
            users.id,
            users.full_name,
            users.email,
            company_profiles.company_name,
            company_profiles.industry,
            company_profiles.description,
            company_profiles.website,
            company_profiles.location,
            company_profiles.contact_phone
        FROM users
        INNER JOIN company_profiles
        ON users.id = company_profiles.user_id
        WHERE users.id = ?";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Database query preparation failed."
    ]);
    exit;
}

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 1) {
    echo json_encode([
        "success" => true,
        "company" => $result->fetch_assoc()
    ]);
} else {
    http_response_code(404);
    echo json_encode([
        "success" => false,
        "message" => "Company profile not found."
    ]);
}

$stmt->close();
$conn->close();
?>
