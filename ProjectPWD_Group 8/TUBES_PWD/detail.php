<?php
session_start();
header("Content-Type: application/json; charset=UTF-8");

if (!isset($_SESSION['id'])) {
    http_response_code(401);
    echo json_encode(["status" => "error", "pesan" => "Silakan login terlebih dahulu."]);
    exit;
}

include __DIR__ . "/koneksi.php";

mysqli_set_charset($koneksi, "utf8mb4");

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    echo json_encode(["status" => "error", "pesan" => "Barang tidak ditemukan."]);
    exit;
}

$query = mysqli_prepare($koneksi, "SELECT produk.*,
                                        users.nama,
                                        users.fakultas,
                                        users.foto AS foto_penjual,
                                        (SELECT COUNT(*) FROM produk AS p2
                                         WHERE p2.id_user = produk.id_user) AS jumlah_barang
                                    FROM produk
                                    JOIN users ON produk.id_user = users.id
                                    WHERE produk.id_produk = ?");

if (!$query) {
    http_response_code(500);
    echo json_encode(["status" => "error", "pesan" => "Gagal mengambil data barang."]);
    exit;
}

mysqli_stmt_bind_param($query, "i", $id);
mysqli_stmt_execute($query);

$barang = mysqli_fetch_assoc(mysqli_stmt_get_result($query));
mysqli_stmt_close($query);

if (!$barang) {
    echo json_encode(["status" => "error", "pesan" => "Barang tidak ditemukan."]);
    exit;
}

echo json_encode([
    "status" => "success",
    "id_user" => (int) $_SESSION['id'],
    "barang" => $barang
]);
?>