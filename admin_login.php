<?php
require_once __DIR__ . "/config.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    json_response(["success" => false, "message" => "Invalid request method."], 405);
}

$email = strtolower(trim($_POST["adminEmail"] ?? ""));
$password = $_POST["adminPassword"] ?? "";

if ($email === "" || $password === "") {
    json_response(["success" => false, "message" => "Please enter admin email and password."], 422);
}

$stmt = $conn->prepare("SELECT id, name, email, password, role FROM users WHERE email = ? AND role = 'admin' LIMIT 1");
$stmt->bind_param("s", $email);
$stmt->execute();
$admin = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$admin || !password_verify($password, $admin["password"])) {
    json_response(["success" => false, "message" => "Invalid admin credentials."], 401);
}

$_SESSION["user_id"] = (int) $admin["id"];
$_SESSION["name"] = $admin["name"];
$_SESSION["email"] = $admin["email"];
$_SESSION["role"] = $admin["role"];

json_response([
    "success" => true,
    "message" => "Admin logged in successfully.",
    "redirect" => "admin_dashboard.html",
    "user" => ["id" => (int) $admin["id"], "name" => $admin["name"], "email" => $admin["email"], "role" => $admin["role"]]
]);
?>
