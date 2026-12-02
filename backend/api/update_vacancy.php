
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

// Get form values
$user_id = (int) $_SESSION['user_id'];
$vacancy_id = (int) ($data['vacancy_id'] ?? 0);

$title = trim($data['title'] ?? '');
$description = trim($data['description'] ?? '');
$requirements = trim($data['requirements'] ?? '');
$location = trim($data['location'] ?? '');
$work_mode = trim($data['work_mode'] ?? 'onsite');
$stipend = $data['stipend'] ?? 0;
$duration = trim($data['duration'] ?? '');
$start_date = trim($data['start_date'] ?? '');
$application_deadline = trim($data['application_deadline'] ?? '');
$status = trim($data['status'] ?? 'open');

// Validate required fields
if ($vacancy_id <= 0 || $title === '' || $description === '') {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Vacancy ID, title and description are required."
    ]);
    exit;
}

// Validate work mode
$allowed_modes = ['onsite', 'remote', 'hybrid'];

if (!in_array($work_mode, $allowed_modes, true)) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Invalid work mode."
    ]);
    exit;
}

// Validate status
$allowed_statuses = ['draft', 'open', 'closed'];

if (!in_array($status, $allowed_statuses, true)) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Invalid vacancy status."
    ]);
    exit;
}

// Validate stipend
if (!is_numeric($stipend) || (float)$stipend < 0) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Please enter a valid stipend."
    ]);
    exit;
}

$stipend = (float) $stipend;

// Convert empty dates to NULL
$start_date = $start_date === '' ? null : $start_date;
$application_deadline = $application_deadline === '' ? null : $application_deadline;

// Validate date format
function validVacancyDate($date) {
    if ($date === null) {
        return true;
    }

    $parsed = DateTime::createFromFormat('!Y-m-d', $date);

    return $parsed && $parsed->format('Y-m-d') === $date;
}

if (!validVacancyDate($start_date) || !validVacancyDate($application_deadline)) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Please enter valid dates."
    ]);
    exit;
}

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

// Confirm this vacancy belongs to this company
$check_sql = "SELECT id FROM vacancies WHERE id = ? AND company_id = ?";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("ii", $vacancy_id, $company_id);
$check_stmt->execute();

$check_result = $check_stmt->get_result();

if ($check_result->num_rows === 0) {
    http_response_code(404);
    echo json_encode([
        "success" => false,
        "message" => "Vacancy not found or you are not allowed to edit it."
    ]);
    exit;
}

$check_stmt->close();

// Update vacancy
$sql = "UPDATE vacancies SET
            title = ?,
            description = ?,
            requirements = ?,
            location = ?,
            work_mode = ?,
            stipend = ?,
            duration = ?,
            start_date = ?,
            application_deadline = ?,
            status = ?
        WHERE id = ? AND company_id = ?";

$stmt = $conn->prepare($sql);

$stmt->bind_param(
    "sssssdssssii",
    $title,
    $description,
    $requirements,
    $location,
    $work_mode,
    $stipend,
    $duration,
    $start_date,
    $application_deadline,
    $status,
    $vacancy_id,
    $company_id
);

if ($stmt->execute()) {
    echo json_encode([
        "success" => true,
        "message" => "Vacancy updated successfully!"
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Unable to update vacancy."
    ]);
}

$stmt->close();
$conn->close();

?>
