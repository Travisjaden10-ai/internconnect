

<?php
header("Access-Control-Allow-Origin: http://localhost:5173");
header("Access-Control-Allow-Credentials: true");
header("Content-Type: application/json");

session_start();

require_once __DIR__ . '/../config/database.php';

// Check student login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Please log in as a student."
    ]);
    exit;
}

try {

    // Get the student's profile ID
    $stmt = $conn->prepare(
        "SELECT id FROM student_profiles WHERE user_id = ?"
    );

    $userId = $_SESSION['user_id'];

    $stmt->bind_param("i", $userId);
    $stmt->execute();

    $result = $stmt->get_result();
    $student = $result->fetch_assoc();

    $stmt->close();

    if (!$student) {
        http_response_code(404);
        echo json_encode([
            "success" => false,
            "message" => "Student profile not found."
        ]);
        exit;
    }

    $studentId = $student['id'];

    // Get all applications submitted by the student
    $stmt = $conn->prepare("
        SELECT
            a.id,
            a.cover_letter,
            a.status,
            a.applied_at,
            v.title AS vacancy_title,
            v.location,
            v.work_mode,
            cp.company_name
        FROM applications a
        INNER JOIN vacancies v ON a.vacancy_id = v.id
        INNER JOIN company_profiles cp ON v.company_id = cp.id
        WHERE a.student_id = ?
        ORDER BY a.applied_at DESC
    ");

    $stmt->bind_param("i", $studentId);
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
        "message" => "Unable to retrieve applications.",
        "error" => $e->getMessage()
    ]);
}
