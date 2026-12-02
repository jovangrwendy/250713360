<?php
session_start();

header("Content-Type: application/json; charset=UTF-8");

if (!isset($_SESSION['id'])) {
    http_response_code(401);
    echo json_encode([
        "status" => "error",
        "pesan" => "Silakan login terlebih dahulu."
    ]);
    exit;
}

include __DIR__ . "/../koneksi.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
mysqli_set_charset($koneksi, "utf8mb4");

$id_user = (int) $_SESSION['id'];

try {
    $query = mysqli_prepare($koneksi, "SELECT * FROM users WHERE id = ?");
    mysqli_stmt_bind_param($query, "i", $id_user);
    mysqli_stmt_execute($query);

    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($query));
    mysqli_stmt_close($query);
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "pesan" => "Gagal mengambil data profil."
    ]);
    exit;
}

if (!$row) {
    echo json_encode([
        "status" => "error",
        "pesan" => "Data profil tidak ditemukan."
    ]);
    exit;
}

echo json_encode([
    "status" => "success",
    "profil" => [
        "nama" => $row['nama'] ?? "",
        "username" => $row['username'] ?? "",
        "email" => $row['email'] ?? "",
        "foto" => $row['foto'] ?? "",
        "tanggal_daftar" => $row['tanggal_daftar'] ?? null
    ]
]);
?>