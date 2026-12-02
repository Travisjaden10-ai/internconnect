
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

// Get student profile ID
$user_id = (int) $_SESSION['user_id'];

$profile_sql = "SELECT id FROM student_profiles WHERE user_id = ?";
$profile_stmt = $conn->prepare($profile_sql);
$profile_stmt->bind_param("i", $user_id);
$profile_stmt->execute();

$profile_result = $profile_stmt->get_result();

if ($profile_result->num_rows === 0) {
    http_response_code(404);
    echo json_encode([
        "success" => false,
        "message" => "Student profile not found. Please complete your profile first."
    ]);
    exit;
}

$student = $profile_result->fetch_assoc();
$student_id = (int) $student['id'];

$profile_stmt->close();

// Get submitted information
$vacancy_id = (int) ($_POST['vacancy_id'] ?? 0);
$cover_letter = trim($_POST['cover_letter'] ?? '');

if ($vacancy_id <= 0 || $cover_letter === '') {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Vacancy ID and cover letter are required."
    ]);
    exit;
}

// Check whether vacancy exists and is open
$vacancy_sql = "SELECT id FROM vacancies
                WHERE id = ?
                AND status = 'open'
                AND (
                    application_deadline IS NULL
                    OR application_deadline >= CURDATE()
                )";

$vacancy_stmt = $conn->prepare($vacancy_sql);
$vacancy_stmt->bind_param("i", $vacancy_id);
$vacancy_stmt->execute();

$vacancy_result = $vacancy_stmt->get_result();

if ($vacancy_result->num_rows === 0) {
    http_response_code(404);
    echo json_encode([
        "success" => false,
        "message" => "This vacancy is unavailable or its application deadline has passed."
    ]);
    exit;
}

$vacancy_stmt->close();

// Prevent duplicate applications
$duplicate_sql = "SELECT id FROM applications
                  WHERE student_id = ? AND vacancy_id = ?";

$duplicate_stmt = $conn->prepare($duplicate_sql);
$duplicate_stmt->bind_param("ii", $student_id, $vacancy_id);
$duplicate_stmt->execute();

$duplicate_result = $duplicate_stmt->get_result();

if ($duplicate_result->num_rows > 0) {
    http_response_code(409);
    echo json_encode([
        "success" => false,
        "message" => "You have already applied for this internship."
    ]);
    exit;
}

$duplicate_stmt->close();

// Check CV upload
if (!isset($_FILES['cv']) || $_FILES['cv']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Please upload your CV."
    ]);
    exit;
}

$cv = $_FILES['cv'];

if ($cv['size'] > 5 * 1024 * 1024) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "CV must not exceed 5 MB."
    ]);
    exit;
}

// Validate CV file type
$allowed_extensions = ['pdf', 'doc', 'docx'];
$extension = strtolower(pathinfo($cv['name'], PATHINFO_EXTENSION));

if (!in_array($extension, $allowed_extensions, true)) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Only PDF, DOC and DOCX files are allowed."
    ]);
    exit;
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime_type = $finfo->file($cv['tmp_name']);

$allowed_mimes = [
    'pdf' => ['application/pdf'],
    'doc' => ['application/msword', 'application/x-ole-storage'],
    'docx' => [
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/zip'
    ]
];

if (!in_array($mime_type, $allowed_mimes[$extension], true)) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "The uploaded CV file is not valid."
    ]);
    exit;
}

// Create CV upload directory if it does not exist
$upload_dir = __DIR__ . '/../uploads/cvs/';

if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

// Generate a unique filename
$file_name = bin2hex(random_bytes(16)) . '.' . $extension;
$destination = $upload_dir . $file_name;

// Move uploaded CV
if (!move_uploaded_file($cv['tmp_name'], $destination)) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Unable to upload CV."
    ]);
    exit;
}

// Save relative CV path
$cv_path = 'uploads/cvs/' . $file_name;

// Insert application
$sql = "INSERT INTO applications (
            student_id,
            vacancy_id,
            cover_letter,
            cv_path,
            status
        ) VALUES (?, ?, ?, ?, 'pending')";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    unlink($destination);
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Unable to prepare application query."
    ]);
    exit;
}

$stmt->bind_param(
    "iiss",
    $student_id,
    $vacancy_id,
    $cover_letter,
    $cv_path
);

if ($stmt->execute()) {
    echo json_encode([
        "success" => true,
        "message" => "Your application was submitted successfully!",
        "application_id" => $stmt->insert_id
    ]);
} else {
    unlink($destination);
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Unable to submit application."
    ]);
}

$stmt->close();
$conn->close();

?>
