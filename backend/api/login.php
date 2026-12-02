
<?php

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: http://localhost:5173");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Credentials: true");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(204);
    exit;
}

require_once "../config/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Only POST requests are allowed."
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

$email = trim($data["email"] ?? "");
$password = $data["password"] ?? "";

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === "") {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Please enter a valid email and password."
    ]);
    exit;
}

try {

    $query = $conn->prepare(
        "SELECT id, full_name, email, password, role
         FROM users
         WHERE email = ?
         LIMIT 1"
    );

    $query->bind_param("s", $email);
    $query->execute();

    $result = $query->get_result();
    $user = $result->fetch_assoc();

    $query->close();

    if (!$user || !password_verify($password, $user["password"])) {
        http_response_code(401);

        echo json_encode([
            "success" => false,
            "message" => "Incorrect email or password."
        ]);

        exit;
    }

    if (!in_array($user["role"], ["student", "company"], true)) {
        http_response_code(403);

        echo json_encode([
            "success" => false,
            "message" => "Invalid account type."
        ]);

        exit;
    }

    // Start a secure server-side session
    session_set_cookie_params([
        "httponly" => true,
        "secure" => false,
        "samesite" => "Lax",
        "path" => "/"
    ]);

    session_start();
    session_regenerate_id(true);

    $_SESSION["user_id"] = $user["id"];
    $_SESSION["role"] = $user["role"];
    $_SESSION["email"] = $user["email"];

    http_response_code(200);

    echo json_encode([
        "success" => true,
        "message" => "Login successful!",
        "user" => [
            "id" => $user["id"],
            "full_name" => $user["full_name"],
            "email" => $user["email"],
            "role" => $user["role"]
        ]
    ]);

} catch (mysqli_sql_exception $e) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "A server error occurred."
    ]);

}

?>
