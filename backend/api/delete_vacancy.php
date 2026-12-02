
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

require_once __DIR__ . '/../config/database.php';

// Check request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Only POST requests are allowed."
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

// Read submitted data
$data = json_decode(file_get_contents("php://input"), true);

if (!is_array($data)) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Invalid request data."
    ]);
    exit;
}

// Get vacancy ID
$vacancy_id = (int) ($data['vacancy_id'] ?? 0);

if ($vacancy_id <= 0) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Invalid vacancy ID."
    ]);
    exit;
}

// Get logged-in user's ID
$user_id = (int) $_SESSION['user_id'];

// Find company profile ID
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

// Delete only if vacancy belongs to this company
$sql = "DELETE FROM vacancies WHERE id = ? AND company_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $vacancy_id, $company_id);

if ($stmt->execute()) {

    if ($stmt->affected_rows > 0) {
        echo json_encode([
            "success" => true,
            "message" => "Vacancy deleted successfully!"
        ]);
    } else {
        http_response_code(404);
        echo json_encode([
            "success" => false,
            "message" => "Vacancy not found or you are not allowed to delete it."
        ]);
    }

} else {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Unable to delete vacancy."
    ]);
}

$stmt->close();
$conn->close();

?>
