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
$id_permintaan = isset($_POST['id_permintaan']) ? (int) $_POST['id_permintaan'] : 0;
$aksi = $_POST['aksi'] ?? "";

$aksi_valid = ["setujui", "tolak", "batalkan", "selesai"];

if ($id_permintaan <= 0 || !in_array($aksi, $aksi_valid, true)) {
    echo json_encode(["status" => "error", "pesan" => "Permintaan tidak valid."]);
    exit;
}

function gagal($koneksi, $pesan)
{
    mysqli_rollback($koneksi);
    echo json_encode(["status" => "error", "pesan" => $pesan]);
    exit;
}

function ambilProduk($koneksi, $id_produk)
{
    $stmt = mysqli_prepare($koneksi, "SELECT status, stok FROM produk WHERE id_produk = ? FOR UPDATE");
    mysqli_stmt_bind_param($stmt, "i", $id_produk);
    mysqli_stmt_execute($stmt);

    $produk = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    return $produk;
}

try {
    mysqli_begin_transaction($koneksi);

    $stmt = mysqli_prepare($koneksi, "SELECT id_produk, id_pembeli, id_penjual, status
        FROM permintaan WHERE id_permintaan = ? FOR UPDATE");
    mysqli_stmt_bind_param($stmt, "i", $id_permintaan);
    mysqli_stmt_execute($stmt);

    $req = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$req) {
        gagal($koneksi, "Permintaan tidak ditemukan.");
    }

    $id_produk = (int) $req['id_produk'];
    $adalah_pembeli = (int) $req['id_pembeli'] === $id_user;
    $adalah_penjual = (int) $req['id_penjual'] === $id_user;
    $status = $req['status'];

    if (!$adalah_pembeli && !$adalah_penjual) {
        gagal($koneksi, "Permintaan tidak ditemukan.");
    }

    $status_baru = "";
    $pesan_sukses = "";

    if ($aksi === "setujui") {
        if (!$adalah_penjual || $status !== "Diajukan") {
            gagal($koneksi, "Permintaan ini tidak bisa disetujui.");
        }

        $produk = ambilProduk($koneksi, $id_produk);

        if (!$produk || $produk['status'] !== "Tersedia" || (int) $produk['stok'] <= 0) {
            gagal($koneksi, "Barang ini sudah tidak tersedia.");
        }

        $status_baru = "Disetujui";
        $pesan_sukses = "Permintaan disetujui. Sepakati waktu dan tempat pertemuan lewat chat.";
    }

    if ($aksi === "tolak") {
        if (!$adalah_penjual || $status !== "Diajukan") {
            gagal($koneksi, "Permintaan ini tidak bisa ditolak.");
        }

        $status_baru = "Ditolak";
        $pesan_sukses = "Permintaan ditolak.";
    }

    if ($aksi === "batalkan") {
        $boleh = ($status === "Diajukan" && $adalah_pembeli)
            || ($status === "Disetujui" && ($adalah_pembeli || $adalah_penjual));

        if (!$boleh) {
            gagal($koneksi, "Permintaan ini tidak bisa dibatalkan.");
        }

        $status_baru = "Dibatalkan";
        $pesan_sukses = "Permintaan dibatalkan.";
    }

    if ($aksi === "selesai") {
        if (!$adalah_penjual || $status !== "Disetujui") {
            gagal($koneksi, "Transaksi ini tidak bisa diselesaikan.");
        }

        $produk = ambilProduk($koneksi, $id_produk);

        if (!$produk || (int) $produk['stok'] <= 0) {
            gagal($koneksi, "Stok barang sudah habis.");
        }

        $stok_baru = (int) $produk['stok'] - 1;
        $status_barang = $stok_baru <= 0 ? "Terjual" : $produk['status'];

        $ubah_produk = mysqli_prepare($koneksi, "UPDATE produk SET stok = ?, status = ? WHERE id_produk = ?");
        mysqli_stmt_bind_param($ubah_produk, "isi", $stok_baru, $status_barang, $id_produk);
        mysqli_stmt_execute($ubah_produk);
        mysqli_stmt_close($ubah_produk);

        if ($stok_baru <= 0) {
            $tolak_lain = mysqli_prepare($koneksi, "UPDATE permintaan SET status = 'Ditolak'
                WHERE id_produk = ? AND id_permintaan <> ? AND status IN ('Diajukan', 'Disetujui')");
            mysqli_stmt_bind_param($tolak_lain, "ii", $id_produk, $id_permintaan);
            mysqli_stmt_execute($tolak_lain);
            mysqli_stmt_close($tolak_lain);
        }

        $status_baru = "Selesai";
        $pesan_sukses = "Transaksi selesai. Stok barang sudah diperbarui.";
    }

    $ubah = mysqli_prepare($koneksi, "UPDATE permintaan SET status = ? WHERE id_permintaan = ?");
    mysqli_stmt_bind_param($ubah, "si", $status_baru, $id_permintaan);

    mysqli_stmt_execute($ubah);
    mysqli_stmt_close($ubah);

    mysqli_commit($koneksi);

    echo json_encode(["status" => "success", "pesan" => $pesan_sukses]);
} catch (mysqli_sql_exception $e) {
    mysqli_rollback($koneksi);
    error_log("ubah_permintaan.php: " . $e->getMessage());
    echo json_encode(["status" => "error", "pesan" => "Gagal memproses permintaan."]);
}
?>