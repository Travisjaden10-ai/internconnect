
<?php

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: http://localhost:5173");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(204);
    exit;
}

require_once "../config/database.php";

session_set_cookie_params([
    "httponly" => true,
    "secure" => false,
    "samesite" => "Lax",
    "path" => "/"
]);

session_start();

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Only GET requests are allowed."
    ]);
    exit;
}

if (!isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "student") {

    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Please log in as a student."
    ]);
    exit;
}

try {

    $userId = $_SESSION["user_id"];

    $query = $conn->prepare(
        "SELECT
            u.id,
            u.full_name,
            u.email,
            u.role,
            u.is_active,
            sp.registration_number,
            sp.institution,
            sp.degree_program,
            sp.study_year,
            sp.phone,
            sp.location,
            sp.bio,
            sp.cv_path
         FROM users u
         LEFT JOIN student_profiles sp
            ON u.id = sp.user_id
         WHERE u.id = ?
         LIMIT 1"
    );

    $query->bind_param("i", $userId);
    $query->execute();

    $result = $query->get_result();
    $student = $result->fetch_assoc();

    $query->close();

    if (!$student || $student["is_active"] != 1) {
        http_response_code(403);
        echo json_encode([
            "success" => false,
            "message" => "Your account is unavailable."
        ]);
        exit;
    }

    echo json_encode([
        "success" => true,
        "student" => $student
    ]);

} catch (mysqli_sql_exception $e) {

    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Unable to retrieve student profile."
    ]);

}

?>
