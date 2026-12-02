
<?php

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: http://localhost:5173");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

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

if (!isset($_FILES["cv"])) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Please select a CV to upload."
    ]);
    exit;
}

$file = $_FILES["cv"];

if ($file["error"] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "File upload failed."
    ]);
    exit;
}

if ($file["size"] > 5 * 1024 * 1024) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "CV must not exceed 5 MB."
    ]);
    exit;
}

$allowedTypes = [
    "pdf" => "application/pdf",
    "doc" => "application/msword",
    "docx" => "application/vnd.openxmlformats-officedocument.wordprocessingml.document"
];

$extension = strtolower(
    pathinfo($file["name"], PATHINFO_EXTENSION)
);

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mimeType = $finfo->file($file["tmp_name"]);

if (
    !isset($allowedTypes[$extension]) ||
    $mimeType !== $allowedTypes[$extension]
) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Only valid PDF, DOC and DOCX files are allowed."
    ]);
    exit;
}

$uploadDirectory = __DIR__ . "/../uploads/cvs/";

if (!is_dir($uploadDirectory) &&
    !mkdir($uploadDirectory, 0755, true)) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Unable to prepare upload folder."
    ]);
    exit;
}

$fileName = bin2hex(random_bytes(16)) . "." . $extension;
$destination = $uploadDirectory . $fileName;

if (!move_uploaded_file($file["tmp_name"], $destination)) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Unable to save CV."
    ]);
    exit;
}

try {

    $userId = $_SESSION["user_id"];
    $relativePath = "uploads/cvs/" . $fileName;

    $query = $conn->prepare(
        "UPDATE student_profiles
         SET cv_path = ?
         WHERE user_id = ?"
    );

    $query->bind_param("si", $relativePath, $userId);
    $query->execute();

    if ($query->affected_rows === 0) {
        $check = $conn->prepare(
            "SELECT id FROM student_profiles WHERE user_id = ?"
        );

        $check->bind_param("i", $userId);
        $check->execute();
        $exists = $check->get_result()->num_rows > 0;
        $check->close();

        if (!$exists) {
            throw new Exception("Student profile not found.");
        }
    }

    $query->close();

    echo json_encode([
        "success" => true,
        "message" => "CV uploaded successfully.",
        "cv_path" => $relativePath
    ]);

} catch (Throwable $e) {

    if (file_exists($destination)) {
        unlink($destination);
    }

    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Unable to save CV information."
    ]);

}

?>
