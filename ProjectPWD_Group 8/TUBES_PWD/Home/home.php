<?php
session_start();

header("Content-Type: application/json");

if (!isset($_SESSION['id'])) {
    http_response_code(401);
    echo json_encode([
        "status" => "error",
        "pesan" => "Silakan login terlebih dahulu."
    ]);
    exit;
}

echo json_encode([
    "status" => "success",
    "nama" => $_SESSION['nama']
]);
?>