
<?php

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: http://localhost:5173");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(204);
    exit;
}

try {

    require_once __DIR__ . "/../config/database.php";

    $result = $conn->query("SELECT 1");

    echo json_encode([
        "success" => true,
        "message" => "InternConnect API is running!",
        "database" => "Connected successfully"
    ]);

    $conn->close();

} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Server or database connection failed."
    ]);

}

?>
