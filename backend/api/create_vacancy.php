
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

session_set_cookie_params([
    'httponly' => true,
    'secure' => false,
    'samesite' => 'Lax',
    'path' => '/'
]);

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
// Get the company profile ID using the logged-in user's ID
$user_id = (int) $_SESSION['user_id'];

$profile_sql = "SELECT id FROM company_profiles WHERE user_id = ?";
$profile_stmt = $conn->prepare($profile_sql);

$profile_stmt->bind_param("i", $user_id);
$profile_stmt->execute();

$profile_result = $profile_stmt->get_result();

if ($profile_result->num_rows === 0) {
    http_response_code(404);
    echo json_encode([
        "success" => false,
        "message" => "Company profile not found. Please complete your company profile first."
    ]);
    exit;
}

$company = $profile_result->fetch_assoc();
$company_id = (int) $company['id'];

$profile_stmt->close();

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
if ($title === '' || $description === '') {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Internship title and description are required."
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
function validDate($date) {
    if ($date === null) {
        return true;
    }

    $parsed = DateTime::createFromFormat('!Y-m-d', $date);

    return $parsed && $parsed->format('Y-m-d') === $date;
}

if (!validDate($start_date) || !validDate($application_deadline)) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Please enter valid dates."
    ]);
    exit;
}

// Insert vacancy
$sql = "INSERT INTO vacancies (
            company_id,
            title,
            description,
            requirements,
            location,
            work_mode,
            stipend,
            duration,
            start_date,
            application_deadline,
            status
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Unable to prepare vacancy query."
    ]);
    exit;
}

$stmt->bind_param(
    "isssssdssss",
    $company_id,
    $title,
    $description,
    $requirements,
    $location,
    $work_mode,
    $stipend,
    $duration,
    $start_date,
    $application_deadline,
    $status
);

if ($stmt->execute()) {
    echo json_encode([
        "success" => true,
        "message" => "Internship vacancy posted successfully!",
        "vacancy_id" => $stmt->insert_id
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Unable to post internship vacancy."
    ]);
}

$stmt->close();
$conn->close();

?>
