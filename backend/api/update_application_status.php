
<?php

header("Access-Control-Allow-Origin: http://localhost:5173");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

// Handle CORS preflight request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

session_start();

require_once __DIR__ . '/../config/database.php';

// Check company login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'company') {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Please log in as a company."
    ]);
    exit;
}

// Read request data
$data = json_decode(file_get_contents("php://input"), true);

$applicationId = $data['application_id'] ?? null;
$status = $data['status'] ?? null;

// Validate input
if (
    !$applicationId ||
    !is_numeric($applicationId) ||
    !in_array($status, ['accepted', 'rejected'], true)
) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Invalid application ID or status."
    ]);
    exit;
}

try {

    $userId = $_SESSION['user_id'];

    // Find company profile
    $stmt = $conn->prepare(
        "SELECT id FROM company_profiles WHERE user_id = ?"
    );

    $stmt->bind_param("i", $userId);
    $stmt->execute();

    $result = $stmt->get_result();
    $company = $result->fetch_assoc();
    $stmt->close();

    if (!$company) {
        http_response_code(404);
        echo json_encode([
            "success" => false,
            "message" => "Company profile not found."
        ]);
        exit;
    }

    $companyId = $company['id'];

    // Start transaction
    $conn->begin_transaction();

    // Find application and verify company ownership
    $stmt = $conn->prepare("
        SELECT
            a.id,
            a.status,
            sp.user_id AS student_user_id,
            v.title AS vacancy_title,
            cp.company_name

        FROM applications a

        INNER JOIN student_profiles sp
            ON a.student_id = sp.id

        INNER JOIN vacancies v
            ON a.vacancy_id = v.id

        INNER JOIN company_profiles cp
            ON v.company_id = cp.id

        WHERE a.id = ?
        AND v.company_id = ?
    ");

    $stmt->bind_param("ii", $applicationId, $companyId);
    $stmt->execute();

    $result = $stmt->get_result();
    $application = $result->fetch_assoc();
    $stmt->close();

    if (!$application) {
        $conn->rollback();

        http_response_code(404);
        echo json_encode([
            "success" => false,
            "message" => "Application not found."
        ]);
        exit;
    }

    // Avoid creating duplicate notifications
    if ($application['status'] === $status) {
        $conn->commit();

        echo json_encode([
            "success" => true,
            "message" => "Application already has this status.",
            "status" => $status
        ]);
        exit;
    }

    // Update application status
    $stmt = $conn->prepare("
        UPDATE applications
        SET status = ?
        WHERE id = ?
    ");

    $stmt->bind_param("si", $status, $applicationId);
    $stmt->execute();
    $stmt->close();

    // Create notification message
    $message = "Your application for " .
        $application['vacancy_title'] .
        " at " .
        $application['company_name'] .
        " has been " .
        $status .
        ".";

    // Save notification for the student
    $studentUserId = $application['student_user_id'];

    $stmt = $conn->prepare("
        INSERT INTO notifications
            (user_id, application_id, message)
        VALUES (?, ?, ?)
    ");

    $stmt->bind_param(
        "iis",
        $studentUserId,
        $applicationId,
        $message
    );

    $stmt->execute();
    $stmt->close();

    // Save both changes
    $conn->commit();

    echo json_encode([
        "success" => true,
        "message" => "Application status updated and student notified.",
        "status" => $status
    ]);

} catch (Throwable $e) {

    $conn->rollback();

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to update application status.",
        "error" => $e->getMessage()
    ]);
}
