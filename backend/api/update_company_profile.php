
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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Only POST requests are allowed."
    ]);
    exit;
}

if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'company'
) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Unauthorized. Please log in as a company."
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

$user_id = $_SESSION['user_id'];

$full_name = trim($data['full_name'] ?? '');
$email = trim($data['email'] ?? '');
$company_name = trim($data['company_name'] ?? '');
$industry = trim($data['industry'] ?? '');
$description = trim($data['description'] ?? '');
$website = trim($data['website'] ?? '');
$location = trim($data['location'] ?? '');
$contact_phone = trim($data['contact_phone'] ?? '');

if ($full_name === '' || $email === '' || $company_name === '') {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Contact person name, email and company name are required."
    ]);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Please enter a valid email address."
    ]);
    exit;
}

// Check whether another user already uses this email.
$check = $conn->prepare(
    "SELECT id FROM users WHERE email = ? AND id != ?"
);

$check->bind_param("si", $email, $user_id);
$check->execute();

if ($check->get_result()->num_rows > 0) {
    $check->close();

    http_response_code(409);
    echo json_encode([
        "success" => false,
        "message" => "This email address is already in use."
    ]);
    exit;
}

$check->close();

try {
    $conn->begin_transaction();

    $userSql = "UPDATE users
                SET full_name = ?, email = ?
                WHERE id = ? AND role = 'company'";

    $userStmt = $conn->prepare($userSql);
    $userStmt->bind_param("ssi", $full_name, $email, $user_id);
    $userStmt->execute();
    $userStmt->close();

    $companySql = "UPDATE company_profiles
                   SET company_name = ?,
                       industry = ?,
                       description = ?,
                       website = ?,
                       location = ?,
                       contact_phone = ?
                   WHERE user_id = ?";

    $companyStmt = $conn->prepare($companySql);

    $companyStmt->bind_param(
        "ssssssi",
        $company_name,
        $industry,
        $description,
        $website,
        $location,
        $contact_phone,
        $user_id
    );

    $companyStmt->execute();

    if ($companyStmt->affected_rows === 0) {
        $companyStmt->close();

        $verify = $conn->prepare(
            "SELECT user_id FROM company_profiles WHERE user_id = ?"
        );
        $verify->bind_param("i", $user_id);
        $verify->execute();

        if ($verify->get_result()->num_rows === 0) {
            $verify->close();
            throw new Exception("Company profile was not found.");
        }

        $verify->close();
    } else {
        $companyStmt->close();
    }

    $conn->commit();

    echo json_encode([
        "success" => true,
        "message" => "Company profile updated successfully."
    ]);

} catch (Throwable $e) {
    $conn->rollback();

    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Unable to update company profile."
    ]);
}

$conn->close();
?>
