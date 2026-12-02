

<?php
header("Access-Control-Allow-Origin: http://localhost:5173");
header("Access-Control-Allow-Credentials: true");
header("Content-Type: application/json");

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

try {

    // Find company profile ID
    $stmt = $conn->prepare(
        "SELECT id FROM company_profiles WHERE user_id = ?"
    );

    $userId = $_SESSION['user_id'];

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

    // Retrieve applications for this company's vacancies
    $stmt = $conn->prepare("
        SELECT
            a.id AS application_id,
            a.cover_letter,
            a.cv_path,
            a.status,
            a.applied_at,

            v.id AS vacancy_id,
            v.title AS vacancy_title,

            u.full_name,
            u.email,

            sp.registration_number,
            sp.institution,
            sp.degree_program,
            sp.study_year,
            sp.phone,
            sp.location

        FROM applications a

        INNER JOIN vacancies v
            ON a.vacancy_id = v.id

        INNER JOIN student_profiles sp
            ON a.student_id = sp.id

        INNER JOIN users u
            ON sp.user_id = u.id

        WHERE v.company_id = ?

        ORDER BY a.applied_at DESC
    ");

    $stmt->bind_param("i", $companyId);
    $stmt->execute();

    $result = $stmt->get_result();

    $applications = [];

    while ($row = $result->fetch_assoc()) {
        $applications[] = $row;
    }

    $stmt->close();

    echo json_encode([
        "success" => true,
        "applications" => $applications
    ]);

} catch (Exception $e) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to retrieve company applications.",
        "error" => $e->getMessage()
    ]);
}
