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
$isi_pesan = trim($_POST['isi_pesan'] ?? "");
$batas_pesan = 1000;

if ($id_produk <= 0) {
    echo json_encode(["status" => "error", "pesan" => "ID barang tidak valid."]);
    exit;
}

if ($isi_pesan === "") {
    echo json_encode(["status" => "error", "pesan" => "Tulis pesan untuk penjual dulu ya."]);
    exit;
}

if (mb_strlen($isi_pesan, "UTF-8") > $batas_pesan) {
    echo json_encode(["status" => "error", "pesan" => "Pesan terlalu panjang (maksimal $batas_pesan karakter)."]);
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

    $id_penjual = (int) $produk['id_user'];

    if ($id_penjual === $id_user) {
        echo json_encode(["status" => "error", "pesan" => "Tidak bisa mengirim permintaan untuk barang sendiri."]);
        exit;
    }

    if ($produk['status'] !== "Tersedia" || (int) $produk['stok'] <= 0) {
        echo json_encode(["status" => "error", "pesan" => "Barang ini sudah tidak tersedia."]);
        exit;
    }

    $aktif = mysqli_prepare($koneksi, "SELECT id_permintaan FROM permintaan
        WHERE id_produk = ? AND id_pembeli = ? AND status IN ('Diajukan', 'Disetujui')
        LIMIT 1");
    mysqli_stmt_bind_param($aktif, "ii", $id_produk, $id_user);
    mysqli_stmt_execute($aktif);

    $sudah_ada = mysqli_stmt_get_result($aktif)->num_rows > 0;
    mysqli_stmt_close($aktif);

    if ($sudah_ada) {
        echo json_encode([
            "status" => "error",
            "pesan" => "Kamu sudah punya permintaan aktif untuk barang ini. Lihat di halaman Permintaan."
        ]);
        exit;
    }

    mysqli_begin_transaction($koneksi);

    $simpan = mysqli_prepare($koneksi, "INSERT INTO permintaan
        (id_produk, id_pembeli, id_penjual, pesan)
        VALUES (?, ?, ?, ?)");
    mysqli_stmt_bind_param($simpan, "iiis", $id_produk, $id_user, $id_penjual, $isi_pesan);
    mysqli_stmt_execute($simpan);
    $id_permintaan = mysqli_insert_id($koneksi);
    mysqli_stmt_close($simpan);

    $media = null;
    $tipe_media = null;

    $stmt = mysqli_prepare($koneksi, "INSERT INTO pesan
        (id_produk, id_pengirim, id_penerima, isi_pesan, media, tipe_media)
        VALUES (?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "iiisss",
        $id_produk, $id_user, $id_penjual, $isi_pesan, $media, $tipe_media);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    mysqli_commit($koneksi);

    echo json_encode([
        "status" => "success",
        "pesan" => "Permintaan terkirim ke penjual!",
        "id_permintaan" => $id_permintaan
    ]);
} catch (mysqli_sql_exception $e) {
    mysqli_rollback($koneksi);
    echo json_encode(["status" => "error", "pesan" => "Gagal mengirim permintaan."]);
}
?>