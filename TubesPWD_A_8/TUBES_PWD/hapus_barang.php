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

include __DIR__ . "/koneksi.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
mysqli_set_charset($koneksi, "utf8mb4");

$id_user = (int) $_SESSION['id'];
$id_produk = isset($_POST['id_produk']) ? (int) $_POST['id_produk'] : 0;

if ($id_produk <= 0) {
    echo json_encode([
        "status" => "error",
        "pesan" => "ID barang tidak valid."
    ]);
    exit;
}

try {
    $cek = mysqli_prepare($koneksi, "SELECT foto FROM produk
        WHERE id_produk = ? AND id_user = ?");
    mysqli_stmt_bind_param($cek, "ii", $id_produk, $id_user);
    mysqli_stmt_execute($cek);

    $barang = mysqli_fetch_assoc(mysqli_stmt_get_result($cek));
    mysqli_stmt_close($cek);

    if (!$barang) {
        echo json_encode([
            "status" => "error",
            "pesan" => "Barang tidak ditemukan atau bukan milikmu."
        ]);
        exit;
    }

    mysqli_begin_transaction($koneksi);

    $hapus_pesan = mysqli_prepare($koneksi, "DELETE FROM pesan WHERE id_produk = ?");
    mysqli_stmt_bind_param($hapus_pesan, "i", $id_produk);
    mysqli_stmt_execute($hapus_pesan);
    mysqli_stmt_close($hapus_pesan);

    $hapus = mysqli_prepare($koneksi, "DELETE FROM produk
        WHERE id_produk = ? AND id_user = ?");
    mysqli_stmt_bind_param($hapus, "ii", $id_produk, $id_user);
    mysqli_stmt_execute($hapus);
    mysqli_stmt_close($hapus);

    mysqli_commit($koneksi);
} catch (mysqli_sql_exception $e) {
    mysqli_rollback($koneksi);

    echo json_encode([
        "status" => "error",
        "pesan" => "Gagal menghapus barang."
    ]);
    exit;
}

$foto = (string) $barang['foto'];

if ($foto !== "") {
    $path = __DIR__ . "/uploads/" . basename($foto);

    if (is_file($path)) {
        unlink($path);
    }
}

echo json_encode([
    "status" => "success",
    "pesan" => "Barang berhasil dihapus!"
]);
?>