
<?php

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: http://localhost:5173");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

// Handle browser preflight request FIRST
if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(204);
    exit;
}

session_set_cookie_params([
    "httponly" => true,
    "secure" => false,
    "samesite" => "Lax",
    "path" => "/"
]);

session_start();

require_once "../config/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Only POST requests are allowed."
    ]);
    exit;
}

if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "student"
) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Please log in as a student."
    ]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

if (!is_array($data)) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Invalid request data."
    ]);
    exit;
}

$fullName = trim($data["full_name"] ?? "");
$email = trim($data["email"] ?? "");
$registrationNumber = trim($data["registration_number"] ?? "");
$institution = trim($data["institution"] ?? "");
$degreeProgram = trim($data["degree_program"] ?? "");
$studyYearInput = $data["study_year"] ?? "";
$phone = trim($data["phone"] ?? "");
$location = trim($data["location"] ?? "");
$bio = trim($data["bio"] ?? "");

if (
    $fullName === "" ||
    !filter_var($email, FILTER_VALIDATE_EMAIL)
) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Please provide a valid full name and email."
    ]);
    exit;
}

$studyYear = null;

if ($studyYearInput !== "") {
    $studyYear = filter_var($studyYearInput, FILTER_VALIDATE_INT);

    if ($studyYear === false || $studyYear < 1 || $studyYear > 10) {
        http_response_code(400);
        echo json_encode([
            "success" => false,
            "message" => "Study year must be between 1 and 10."
        ]);
        exit;
    }
}

$userId = $_SESSION["user_id"];

try {

    $conn->begin_transaction();

    // Update the main user account
    $userQuery = $conn->prepare(
        "UPDATE users
         SET full_name = ?, email = ?
         WHERE id = ? AND role = 'student'"
    );

    $userQuery->bind_param("ssi", $fullName, $email, $userId);
    $userQuery->execute();
    $userQuery->close();

    // Update or create the student profile
    $profileQuery = $conn->prepare(
        "INSERT INTO student_profiles
         (user_id, registration_number, institution,
          degree_program, study_year, phone, location, bio)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE
            registration_number = VALUES(registration_number),
            institution = VALUES(institution),
            degree_program = VALUES(degree_program),
            study_year = VALUES(study_year),
            phone = VALUES(phone),
            location = VALUES(location),
            bio = VALUES(bio)"
    );

    $profileQuery->bind_param(
        "isssisss",
        $userId,
        $registrationNumber,
        $institution,
        $degreeProgram,
        $studyYear,
        $phone,
        $location,
        $bio
    );

    $profileQuery->execute();
    $profileQuery->close();

    $conn->commit();

    echo json_encode([
        "success" => true,
        "message" => "Profile updated successfully."
    ]);

} catch (mysqli_sql_exception $e) {

    $conn->rollback();

    if ($e->getCode() == 1062) {
        http_response_code(409);
        echo json_encode([
            "success" => false,
            "message" => "That email address is already being used."
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            "success" => false,
            "message" => "Unable to update your profile."
        ]);
    }

}

?>
