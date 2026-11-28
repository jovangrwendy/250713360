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

include "koneksi.php";

mysqli_set_charset($koneksi, "utf8mb4");

$id_user = (int) $_SESSION['id'];

$query = mysqli_prepare($koneksi, "SELECT *
    FROM produk
    WHERE id_user = ?
    ORDER BY id_produk DESC");

mysqli_stmt_bind_param($query, "i", $id_user);
mysqli_stmt_execute($query);

$result = mysqli_stmt_get_result($query);

$barang = [];

while ($row = mysqli_fetch_assoc($result)) {
    $barang[] = $row;
}

echo json_encode([
    "status" => "success",
    "barang" => $barang
]);

mysqli_stmt_close($query);
?>
