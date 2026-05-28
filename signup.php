<?php
require_once __DIR__ . "/config.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    json_response(["success" => false, "message" => "Invalid request method."], 405);
}

$name = trim($_POST["fullname"] ?? "");
$email = strtolower(trim($_POST["email"] ?? ""));
$password = $_POST["password"] ?? "";
$confirmPassword = $_POST["confirmPassword"] ?? "";

if ($name === "" || $email === "" || $password === "" || $confirmPassword === "") {
    json_response(["success" => false, "message" => "Please fill all fields."], 422);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_response(["success" => false, "message" => "Please enter a valid email address."], 422);
}

if ($password !== $confirmPassword) {
    json_response(["success" => false, "message" => "Passwords do not match."], 422);
}

if (strlen($password) < 6) {
    json_response(["success" => false, "message" => "Password must be at least 6 characters."], 422);
}

$stmt = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
$stmt->bind_param("s", $email);
$stmt->execute();
$exists = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($exists) {
    json_response(["success" => false, "message" => "This email is already registered."], 409);
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$role = "student";
$stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
$stmt->bind_param("ssss", $name, $email, $hash, $role);
$stmt->execute();
$userId = $stmt->insert_id;
$stmt->close();

$_SESSION["user_id"] = $userId;
$_SESSION["name"] = $name;
$_SESSION["email"] = $email;
$_SESSION["role"] = $role;

json_response([
    "success" => true,
    "message" => "Account created successfully.",
    "redirect" => "dashboard.html",
    "user" => ["id" => $userId, "name" => $name, "email" => $email, "role" => $role]
]);
?>
