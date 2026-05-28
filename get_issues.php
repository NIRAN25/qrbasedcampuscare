<?php
require_once __DIR__ . "/config.php";

$userId = require_login();
$role = $_SESSION["role"] ?? "student";

if ($role === "admin") {
    $stmt = $conn->prepare("
        SELECT i.id, i.location, i.category, i.description, i.status, i.image_path, i.created_at,
               u.name AS user_name, u.email AS user_email
        FROM issues i
        JOIN users u ON u.id = i.user_id
        ORDER BY i.created_at DESC
    ");
} else {
    $stmt = $conn->prepare("
        SELECT i.id, i.location, i.category, i.description, i.status, i.image_path, i.created_at,
               u.name AS user_name, u.email AS user_email
        FROM issues i
        JOIN users u ON u.id = i.user_id
        WHERE i.user_id = ?
        ORDER BY i.created_at DESC
    ");
    $stmt->bind_param("i", $userId);
}

$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$stats = ["total" => 0, "pending" => 0, "progress" => 0, "resolved" => 0];
foreach ($rows as &$row) {
    $row["id"] = (int) $row["id"];
    $stats["total"]++;

    if ($row["status"] === "Pending") {
        $stats["pending"]++;
    } elseif ($row["status"] === "In Progress") {
        $stats["progress"]++;
    } elseif ($row["status"] === "Resolved") {
        $stats["resolved"]++;
    }
}
unset($row);

json_response(["success" => true, "issues" => $rows, "stats" => $stats]);
?>
