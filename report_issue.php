<?php
require_once __DIR__ . "/config.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    json_response(["success" => false, "message" => "Invalid request method."], 405);
}

$userId = require_login();

if (($_SESSION["role"] ?? "") !== "student") {
    json_response(["success" => false, "message" => "Only students can report issues."], 403);
}

$location = trim($_POST["location"] ?? "");
$category = trim($_POST["category"] ?? "");
$description = trim($_POST["description"] ?? "");
$imagePath = null;

if ($location === "" || $category === "" || $description === "") {
    json_response(["success" => false, "message" => "Please fill all required fields."], 422);
}

if (isset($_FILES["issueImage"]) && $_FILES["issueImage"]["error"] !== UPLOAD_ERR_NO_FILE) {
    if ($_FILES["issueImage"]["error"] !== UPLOAD_ERR_OK) {
        json_response(["success" => false, "message" => "Image upload failed."], 422);
    }

    $allowedTypes = ["image/jpeg" => "jpg", "image/png" => "png", "image/gif" => "gif", "image/webp" => "webp"];
    $mime = mime_content_type($_FILES["issueImage"]["tmp_name"]);

    if (!isset($allowedTypes[$mime])) {
        json_response(["success" => false, "message" => "Please upload a valid image file."], 422);
    }

    if ($_FILES["issueImage"]["size"] > 5 * 1024 * 1024) {
        json_response(["success" => false, "message" => "Image must be 5MB or smaller."], 422);
    }

    $uploadDir = __DIR__ . "/../uploads";
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0775, true);
    }

    $fileName = "issue_" . bin2hex(random_bytes(12)) . "." . $allowedTypes[$mime];
    $target = $uploadDir . "/" . $fileName;

    if (!move_uploaded_file($_FILES["issueImage"]["tmp_name"], $target)) {
        json_response(["success" => false, "message" => "Could not save uploaded image."], 500);
    }

    $imagePath = "uploads/" . $fileName;
}

$stmt = $conn->prepare("INSERT INTO issues (user_id, location, category, description, image_path) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("issss", $userId, $location, $category, $description, $imagePath);
$stmt->execute();
$issueId = $stmt->insert_id;
$stmt->close();

json_response([
    "success" => true,
    "message" => "Issue reported successfully.",
    "redirect" => "dashboard.html",
    "issue_id" => $issueId
]);
?>
