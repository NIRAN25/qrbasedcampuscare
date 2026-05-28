<?php
require_once __DIR__ . "/config.php";

$id = require_login();

json_response([
    "success" => true,
    "user" => [
        "id" => $id,
        "name" => $_SESSION["name"] ?? "",
        "email" => $_SESSION["email"] ?? "",
        "role" => $_SESSION["role"] ?? "student"
    ]
]);
?>
