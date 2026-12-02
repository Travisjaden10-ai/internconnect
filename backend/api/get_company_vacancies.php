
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

// Check company login
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'company'
) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Please log in using a company account."
    ]);
    exit;
}

// Get logged-in user's ID
$user_id = (int) $_SESSION['user_id'];

// Find the company profile ID
$profile_sql = "SELECT id FROM company_profiles WHERE user_id = ?";
$profile_stmt = $conn->prepare($profile_sql);
$profile_stmt->bind_param("i", $user_id);
$profile_stmt->execute();

$profile_result = $profile_stmt->get_result();

if ($profile_result->num_rows === 0) {
    http_response_code(404);
    echo json_encode([
        "success" => false,
        "message" => "Company profile not found."
    ]);
    exit;
}

$company = $profile_result->fetch_assoc();
$company_id = (int) $company['id'];

$profile_stmt->close();

// Fetch this company's vacancies
$sql = "SELECT * FROM vacancies
        WHERE company_id = ?
        ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $company_id);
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
