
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
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Unauthorized access."
    ]);
    exit;
}

$user_id = $_SESSION['user_id'];

// Get company profile ID
$companyQuery = $conn->prepare(
    "SELECT id FROM company_profiles WHERE user_id = ?"
);

$companyQuery->bind_param("i", $user_id);
$companyQuery->execute();

$companyResult = $companyQuery->get_result();

if ($companyResult->num_rows === 0) {
    echo json_encode([
        "success" => false,
        "message" => "Company profile not found."
    ]);
    exit;
}

$company = $companyResult->fetch_assoc();
$company_id = $company['id'];

// Get vacancy performance
$query = $conn->prepare("
    SELECT
        v.id AS vacancy_id,
        v.title AS vacancy_title,
        v.status AS vacancy_status,
        COUNT(a.id) AS total_applications,
        COALESCE(SUM(CASE WHEN a.status = 'pending' THEN 1 ELSE 0 END), 0) AS pending_applications,
        COALESCE(SUM(CASE WHEN a.status = 'accepted' THEN 1 ELSE 0 END), 0) AS accepted_applications,
        COALESCE(SUM(CASE WHEN a.status = 'rejected' THEN 1 ELSE 0 END), 0) AS rejected_applications
    FROM vacancies v
    LEFT JOIN applications a ON v.id = a.vacancy_id
    WHERE v.company_id = ?
    GROUP BY v.id, v.title, v.status
    ORDER BY total_applications DESC, v.id DESC
");

$query->bind_param("i", $company_id);
$query->execute();

$result = $query->get_result();

$vacancies = [];

while ($row = $result->fetch_assoc()) {
    $vacancies[] = $row;
}

echo json_encode([
    "success" => true,
    "vacancies" => $vacancies
]);
