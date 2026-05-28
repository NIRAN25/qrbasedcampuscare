<?php
require_once __DIR__ . "/config.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    json_response(["success" => false, "message" => "Invalid request method."], 405);
}

$email = strtolower(trim($_POST["email"] ?? ""));
$password = $_POST["password"] ?? "";

if ($email === "" || $password === "") {
    json_response(["success" => false, "message" => "Please enter email and password."], 422);
}

$stmt = $conn->prepare("SELECT id, name, email, password, role FROM users WHERE email = ? AND role = 'student' LIMIT 1");
$stmt->bind_param("s", $email);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user || !password_verify($password, $user["password"])) {
    json_response(["success" => false, "message" => "Invalid email or password."], 401);
}

$_SESSION["user_id"] = (int) $user["id"];
$_SESSION["name"] = $user["name"];
$_SESSION["email"] = $user["email"];
$_SESSION["role"] = $user["role"];

json_response([
    "success" => true,
    "message" => "Logged in successfully.",
    "redirect" => "dashboard.html",
    "user" => ["id" => (int) $user["id"], "name" => $user["name"], "email" => $user["email"], "role" => $user["role"]]
]);
?>
