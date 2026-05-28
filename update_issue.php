<?php
require_once __DIR__ . "/config.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    json_response(["success" => false, "message" => "Invalid request method."], 405);
}

require_admin();

$input = json_decode(file_get_contents("php://input"), true);
if (!is_array($input)) {
    $input = $_POST;
}

$issueId = (int) ($input["id"] ?? 0);
$status = trim($input["status"] ?? "");
$allowed = ["Pending", "In Progress", "Resolved"];

if ($issueId <= 0 || !in_array($status, $allowed, true)) {
    json_response(["success" => false, "message" => "Invalid issue or status."], 422);
}

$stmt = $conn->prepare("UPDATE issues SET status = ? WHERE id = ?");
$stmt->bind_param("si", $status, $issueId);
$stmt->execute();
$affected = $stmt->affected_rows;
$stmt->close();

if ($affected < 1) {
    json_response(["success" => false, "message" => "Issue not found or status unchanged."], 404);
}

json_response(["success" => true, "message" => "Issue status updated."]);
?>
