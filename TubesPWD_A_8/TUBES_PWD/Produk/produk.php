<?php
session_start();

header("Content-Type: application/json; charset=UTF-8");

if (!isset($_SESSION['id'])) {
    http_response_code(401);
    echo json_encode(["status" => "error", "pesan" => "Silakan login terlebih dahulu."]);
    exit;
}

include __DIR__ . "/../koneksi.php";

mysqli_set_charset($koneksi, "utf8mb4");

$id_user = (int) $_SESSION['id'];

$cari = isset($_GET['cari']) ? trim($_GET['cari']) : "";
$kategori = isset($_GET['kategori']) ? trim($_GET['kategori']) : "";

$kategori_valid = ["Elektronik", "Fashion", "Buku", "Aksesoris"];

if (!in_array($kategori, $kategori_valid, true)) {
    $kategori = "";
}

$cari = "%" . addcslashes($cari, "%_\\") . "%";

$query = "SELECT
            produk.id_produk,
            produk.id_user,
            produk.nama_barang,
            produk.kategori,
            produk.harga,
            produk.stok,
            produk.diskon,
            produk.foto,
            produk.status,
            users.nama
          FROM produk
          JOIN users ON produk.id_user = users.id
          WHERE produk.nama_barang LIKE ?";

if ($kategori !== "") {
    $query .= " AND produk.kategori = ?";
}

$query .= " ORDER BY produk.tanggal_upload DESC";

$stmt = mysqli_prepare($koneksi, $query);

if (!$stmt) {
    http_response_code(500);
    echo json_encode(["status" => "error"]);
    exit;
}

if ($kategori !== "") {
    mysqli_stmt_bind_param($stmt, "ss", $cari, $kategori);
} else {
    mysqli_stmt_bind_param($stmt, "s", $cari);
}

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$barang = [];

while ($row = mysqli_fetch_assoc($result)) {
    $barang[] = $row;
}

echo json_encode([
    "status" => "success",
    "id_user" => $id_user,
    "barang" => $barang
]);

mysqli_stmt_close($stmt);
?>