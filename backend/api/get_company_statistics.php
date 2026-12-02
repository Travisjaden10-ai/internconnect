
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

require_once '../config/database.php';

// Check company login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'company') {
    echo json_encode([
        "success" => false,
        "message" => "Unauthorized access."
    ]);
    exit;
}

$user_id = $_SESSION['user_id'];

// Get company profile ID
$stmt = $conn->prepare(
    "SELECT id FROM company_profiles WHERE user_id = ?"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();
$company = $result->fetch_assoc();
$stmt->close();

if (!$company) {
    echo json_encode([
        "success" => false,
        "message" => "Company profile not found."
    ]);
    exit;
}

$company_id = $company['id'];

// Get company statistics
$stmt = $conn->prepare(
    "SELECT
        COUNT(DISTINCT v.id) AS total_vacancies,

        COUNT(DISTINCT CASE
            WHEN v.status = 'open' THEN v.id
        END) AS open_vacancies,

        COUNT(a.id) AS total_applications,

        COALESCE(SUM(CASE
            WHEN a.status = 'pending' THEN 1
            ELSE 0
        END), 0) AS pending_applications,

        COALESCE(SUM(CASE
            WHEN a.status = 'accepted' THEN 1
            ELSE 0
        END), 0) AS accepted_applications,

        COALESCE(SUM(CASE
            WHEN a.status = 'rejected' THEN 1
            ELSE 0
        END), 0) AS rejected_applications

    FROM vacancies v

    LEFT JOIN applications a
        ON a.vacancy_id = v.id

    WHERE v.company_id = ?"
);

$stmt->bind_param("i", $company_id);
$stmt->execute();

$result = $stmt->get_result();
$statistics = $result->fetch_assoc();

echo json_encode([
    "success" => true,
    "statistics" => $statistics
]);

$stmt->close();
$conn->close();

?>
