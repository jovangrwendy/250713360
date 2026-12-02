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
$rating_barang = isset($_POST['rating_barang']) ? (int) $_POST['rating_barang'] : 0;
$rating_penjual = isset($_POST['rating_penjual']) ? (int) $_POST['rating_penjual'] : 0;
$komentar = trim($_POST['komentar'] ?? "");

if ($id_permintaan <= 0) {
    echo json_encode(["status" => "error", "pesan" => "Permintaan tidak valid."]);
    exit;
}

if ($rating_barang < 1 || $rating_barang > 5 || $rating_penjual < 1 || $rating_penjual > 5) {
    echo json_encode(["status" => "error", "pesan" => "Rating harus 1 sampai 5 bintang."]);
    exit;
}

if (mb_strlen($komentar, "UTF-8") > 500) {
    echo json_encode(["status" => "error", "pesan" => "Komentar maksimal 500 karakter."]);
    exit;
}

function gagal($koneksi, $pesan)
{
    mysqli_rollback($koneksi);
    echo json_encode(["status" => "error", "pesan" => $pesan]);
    exit;
}

try {
    mysqli_begin_transaction($koneksi);

    $stmt = mysqli_prepare($koneksi, "SELECT id_produk, id_pembeli, id_penjual, status
        FROM permintaan WHERE id_permintaan = ? FOR UPDATE");
    mysqli_stmt_bind_param($stmt, "i", $id_permintaan);
    mysqli_stmt_execute($stmt);

    $req = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    // Hanya pembeli dari transaksi ini yang boleh mengulas
    if (!$req || (int) $req['id_pembeli'] !== $id_user) {
        gagal($koneksi, "Transaksi tidak ditemukan.");
    }

    if ($req['status'] !== "Selesai") {
        gagal($koneksi, "Ulasan hanya bisa diberikan setelah transaksi selesai.");
    }

    $cek = mysqli_prepare($koneksi, "SELECT id_ulasan FROM ulasan WHERE id_permintaan = ?");
    mysqli_stmt_bind_param($cek, "i", $id_permintaan);
    mysqli_stmt_execute($cek);

    $sudah = mysqli_fetch_assoc(mysqli_stmt_get_result($cek));
    mysqli_stmt_close($cek);

    if ($sudah) {
        gagal($koneksi, "Kamu sudah memberi ulasan untuk transaksi ini.");
    }

    $id_produk = (int) $req['id_produk'];
    $id_penjual = (int) $req['id_penjual'];
    $komentar_simpan = $komentar === "" ? null : $komentar;

    $simpan = mysqli_prepare($koneksi, "INSERT INTO ulasan
        (id_permintaan, id_produk, id_pembeli, id_penjual, rating_barang, rating_penjual, komentar)
        VALUES (?, ?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param(
        $simpan,
        "iiiiiis",
        $id_permintaan,
        $id_produk,
        $id_user,
        $id_penjual,
        $rating_barang,
        $rating_penjual,
        $komentar_simpan
    );
    mysqli_stmt_execute($simpan);
    mysqli_stmt_close($simpan);

    mysqli_commit($koneksi);

    echo json_encode(["status" => "success", "pesan" => "Terima kasih, ulasanmu sudah tersimpan."]);
} catch (mysqli_sql_exception $e) {
    mysqli_rollback($koneksi);

    if ((int) $e->getCode() === 1062) {
        echo json_encode(["status" => "error", "pesan" => "Kamu sudah memberi ulasan untuk transaksi ini."]);
    } else {
        error_log("kirim_ulasan.php: " . $e->getMessage());
        echo json_encode(["status" => "error", "pesan" => "Gagal menyimpan ulasan."]);
    }
}
?>