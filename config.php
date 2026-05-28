<?php
declare(strict_types=1);

session_start();

$host = "localhost";
$user = "root";
$password = "";
$database = "campus_issues";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli($host, $user, $password);
    $conn->set_charset("utf8mb4");
    $conn->query("CREATE DATABASE IF NOT EXISTS `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $conn->select_db($database);

    $conn->query("
        CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(150) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            role ENUM('student','admin') NOT NULL DEFAULT 'student',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $conn->query("
        CREATE TABLE IF NOT EXISTS issues (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            location VARCHAR(100) NOT NULL,
            category VARCHAR(100) NOT NULL,
            description TEXT NOT NULL,
            image_path VARCHAR(255) NULL,
            status ENUM('Pending','In Progress','Resolved') NOT NULL DEFAULT 'Pending',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT fk_issues_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    add_column_if_missing($conn, "issues", "image_path", "VARCHAR(255) NULL AFTER description");
    add_column_if_missing($conn, "issues", "updated_at", "DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP AFTER created_at");

    ensure_default_admin($conn);
} catch (Throwable $e) {
    http_response_code(500);
    die("Database connection failed.");
}

function add_column_if_missing(mysqli $conn, string $table, string $column, string $definition): void
{
    $stmt = $conn->prepare("
        SELECT COUNT(*) AS count
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?
    ");
    $stmt->bind_param("ss", $table, $column);
    $stmt->execute();
    $exists = (int) $stmt->get_result()->fetch_assoc()["count"] > 0;
    $stmt->close();

    if (!$exists) {
        $conn->query("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
    }
}

function ensure_default_admin(mysqli $conn): void
{
    $email = "admin@campus.com";
    $stmt = $conn->prepare("SELECT id, password FROM users WHERE email = ? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $exists = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($exists) {
        if (!password_verify("admin123", $exists["password"])) {
            $hash = password_hash("admin123", PASSWORD_DEFAULT);
            $role = "admin";
            $stmt = $conn->prepare("UPDATE users SET password = ?, role = ? WHERE id = ?");
            $stmt->bind_param("ssi", $hash, $role, $exists["id"]);
            $stmt->execute();
            $stmt->close();
        }
        return;
    }

    $name = "Admin";
    $hash = password_hash("admin123", PASSWORD_DEFAULT);
    $role = "admin";
    $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $name, $email, $hash, $role);
    $stmt->execute();
    $stmt->close();
}

function json_response(array $payload, int $status = 200): void
{
    http_response_code($status);
    header("Content-Type: application/json");
    echo json_encode($payload);
    exit;
}

function current_user_id(): ?int
{
    return isset($_SESSION["user_id"]) ? (int) $_SESSION["user_id"] : null;
}

function require_login(): int
{
    $id = current_user_id();
    if (!$id) {
        json_response(["success" => false, "message" => "Please log in first."], 401);
    }
    return $id;
}

function require_admin(): int
{
    $id = require_login();
    if (($_SESSION["role"] ?? "") !== "admin") {
        json_response(["success" => false, "message" => "Admin access required."], 403);
    }
    return $id;
}
?>
