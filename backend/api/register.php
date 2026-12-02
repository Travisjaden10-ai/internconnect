
<?php

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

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
        "message" => "Invalid JSON data."
    ]);
    exit;
}

$accountType = $data["account_type"] ?? "";
$email = trim($data["email"] ?? "");
$password = $data["password"] ?? "";

if (!in_array($accountType, ["student", "company"], true)) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Please select a valid account type."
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

if (strlen($password) < 8) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Password must contain at least 8 characters."
    ]);
    exit;
}

if ($accountType === "student") {

    $fullName = trim($data["full_name"] ?? "");
    $registrationNumber = trim($data["registration_number"] ?? "");
    $university = trim($data["university"] ?? "");
    $programme = trim($data["programme"] ?? "");
    $phone = trim($data["phone"] ?? "");

    if (
        $fullName === "" ||
        $registrationNumber === "" ||
        $university === "" ||
        $programme === "" ||
        $phone === ""
    ) {
        http_response_code(400);
        echo json_encode([
            "success" => false,
            "message" => "Please complete all student information."
        ]);
        exit;
    }

} else {

    $companyName = trim($data["company_name"] ?? "");
    $contactPerson = trim($data["contact_person"] ?? "");
    $companyAddress = trim($data["company_address"] ?? "");
    $phone = trim($data["phone"] ?? "");

    if (
        $companyName === "" ||
        $contactPerson === "" ||
        $companyAddress === "" ||
        $phone === ""
    ) {
        http_response_code(400);
        echo json_encode([
            "success" => false,
            "message" => "Please complete all company information."
        ]);
        exit;
    }

    $fullName = $contactPerson;
}

try {

    $conn->begin_transaction();

    // Check whether the email already exists
    $check = $conn->prepare(
        "SELECT id FROM users WHERE email = ?"
    );

    $check->bind_param("s", $email);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        $check->close();
        $conn->rollback();

        http_response_code(409);
        echo json_encode([
            "success" => false,
            "message" => "This email address is already registered."
        ]);
        exit;
    }

    $check->close();

    // Securely hash the password
    $hashedPassword = password_hash(
        $password,
        PASSWORD_DEFAULT
    );

    // Insert into users table
    $userQuery = $conn->prepare(
        "INSERT INTO users (full_name, email, password, role)
         VALUES (?, ?, ?, ?)"
    );

    $userQuery->bind_param(
        "ssss",
        $fullName,
        $email,
        $hashedPassword,
        $accountType
    );

    $userQuery->execute();

    $userId = $conn->insert_id;

    $userQuery->close();

    // Save the appropriate profile
    if ($accountType === "student") {

        $profileQuery = $conn->prepare(
            "INSERT INTO student_profiles
            (user_id, institution, degree_program, phone, registration_number)
            VALUES (?, ?, ?, ?, ?)"
        );

        $profileQuery->bind_param(
            "issss",
            $userId,
            $university,
            $programme,
            $phone,
            $registrationNumber
        );

    } else {

        $profileQuery = $conn->prepare(
            "INSERT INTO company_profiles
            (user_id, company_name, location, contact_phone, contact_person)
            VALUES (?, ?, ?, ?, ?)"
        );

        $profileQuery->bind_param(
            "issss",
            $userId,
            $companyName,
            $companyAddress,
            $phone,
            $contactPerson
        );
    }

    $profileQuery->execute();
    $profileQuery->close();

    // Save both records together
    $conn->commit();

    http_response_code(201);

    echo json_encode([
        "success" => true,
        "message" => "Registration successful!",
        "user_id" => $userId,
        "role" => $accountType
    ]);

} catch (mysqli_sql_exception $e) {

    $conn->rollback();

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Registration failed. Please try again."
    ]);

}
?>
