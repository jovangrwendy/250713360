<?php
session_start();

header("Content-Type: application/json; charset=UTF-8");

if (!isset($_SESSION['id'])) {
    http_response_code(401);
    echo json_encode(["status" => "error", "pesan" => "Silakan login terlebih dahulu."]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["status" => "error", "pesan" => "Metode tidak diizinkan."]);
    exit;
}

include __DIR__ . "/koneksi.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
mysqli_set_charset($koneksi, "utf8mb4");

$id_user = (int) $_SESSION['id'];
$id_produk = isset($_POST['id_produk']) ? (int) $_POST['id_produk'] : 0;

if ($id_produk <= 0) {
    echo json_encode(["status" => "error", "pesan" => "ID barang tidak valid."]);
    exit;
}

try {
    $cek = mysqli_prepare($koneksi, "SELECT id_user, status, stok FROM produk WHERE id_produk = ?");
    mysqli_stmt_bind_param($cek, "i", $id_produk);
    mysqli_stmt_execute($cek);

    $produk = mysqli_fetch_assoc(mysqli_stmt_get_result($cek));
    mysqli_stmt_close($cek);

    if (!$produk) {
        echo json_encode(["status" => "error", "pesan" => "Barang tidak ditemukan."]);
        exit;
    }

    if ((int) $produk['id_user'] === $id_user) {
        echo json_encode(["status" => "error", "pesan" => "Tidak bisa memasukkan barang sendiri ke keranjang."]);
        exit;
    }

    if ($produk['status'] !== "Tersedia" || (int) $produk['stok'] <= 0) {
        echo json_encode(["status" => "error", "pesan" => "Barang ini sudah tidak tersedia."]);
        exit;
    }

    // INSERT IGNORE
    $stmt = mysqli_prepare($koneksi, "INSERT IGNORE INTO keranjang (id_user, id_produk) VALUES (?, ?)");
    mysqli_stmt_bind_param($stmt, "ii", $id_user, $id_produk);
    mysqli_stmt_execute($stmt);

    $baru = mysqli_stmt_affected_rows($stmt) > 0;
    mysqli_stmt_close($stmt);

    echo json_encode([
        "status" => "success",
        "pesan" => $baru ? "Barang ditambahkan ke keranjang!" : "Barang sudah ada di keranjang."
    ]);
} catch (mysqli_sql_exception $e) {
    echo json_encode(["status" => "error", "pesan" => "Gagal menambahkan ke keranjang."]);
}
?>