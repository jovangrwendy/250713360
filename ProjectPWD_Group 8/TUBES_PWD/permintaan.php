<?php
session_start();

header("Content-Type: application/json; charset=UTF-8");

if (!isset($_SESSION['id'])) {
    http_response_code(401);
    echo json_encode(["status" => "error", "pesan" => "Silakan login terlebih dahulu."]);
    exit;
}

include __DIR__ . "/koneksi.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
mysqli_set_charset($koneksi, "utf8mb4");

$id_user = (int) $_SESSION['id'];
$tab = $_GET['tab'] ?? "masuk";

$dasar = "SELECT permintaan.id_permintaan,
                 permintaan.id_produk,
                 permintaan.id_pembeli,
                 permintaan.id_penjual,
                 permintaan.pesan,
                 permintaan.status,
                 permintaan.tanggal_ajukan,
                 permintaan.tanggal_update,
                 produk.nama_barang,
                 produk.harga,
                 produk.diskon,
                 pembeli.nama AS nama_pembeli,
                 penjual.nama AS nama_penjual
          FROM permintaan
          JOIN produk ON permintaan.id_produk = produk.id_produk
          JOIN users AS pembeli ON permintaan.id_pembeli = pembeli.id
          JOIN users AS penjual ON permintaan.id_penjual = penjual.id";

$urut = " ORDER BY permintaan.tanggal_update DESC, permintaan.id_permintaan DESC";

try {
    if ($tab === "saya") {
        $stmt = mysqli_prepare($koneksi, $dasar
            . " WHERE permintaan.id_pembeli = ? AND permintaan.status IN ('Diajukan', 'Disetujui')"
            . $urut);
        mysqli_stmt_bind_param($stmt, "i", $id_user);
    } elseif ($tab === "riwayat") {
        $stmt = mysqli_prepare($koneksi, $dasar
            . " WHERE (permintaan.id_pembeli = ? OR permintaan.id_penjual = ?)
                AND permintaan.status IN ('Ditolak', 'Dibatalkan', 'Selesai')"
            . $urut);
        mysqli_stmt_bind_param($stmt, "ii", $id_user, $id_user);
    } else {
        $stmt = mysqli_prepare($koneksi, $dasar
            . " WHERE permintaan.id_penjual = ? AND permintaan.status IN ('Diajukan', 'Disetujui')"
            . $urut);
        mysqli_stmt_bind_param($stmt, "i", $id_user);
    }

    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $permintaan = [];

    while ($row = mysqli_fetch_assoc($result)) {
        $row['id_permintaan'] = (int) $row['id_permintaan'];
        $row['id_produk'] = (int) $row['id_produk'];
        $row['id_pembeli'] = (int) $row['id_pembeli'];
        $row['id_penjual'] = (int) $row['id_penjual'];
        $row['peran'] = $row['id_penjual'] === $id_user ? "penjual" : "pembeli";
        $permintaan[] = $row;
    }

    mysqli_stmt_close($stmt);

    $hitung = mysqli_prepare($koneksi, "SELECT COUNT(*) AS jumlah FROM permintaan
        WHERE id_penjual = ? AND status = 'Diajukan'");
    mysqli_stmt_bind_param($hitung, "i", $id_user);
    mysqli_stmt_execute($hitung);

    $jumlah_masuk = (int) mysqli_fetch_assoc(mysqli_stmt_get_result($hitung))['jumlah'];
    mysqli_stmt_close($hitung);

    echo json_encode([
        "status" => "success",
        "id_user" => $id_user,
        "jumlah_masuk" => $jumlah_masuk,
        "permintaan" => $permintaan
    ]);
} catch (mysqli_sql_exception $e) {
    error_log("permintaan.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(["status" => "error", "pesan" => "Gagal mengambil data permintaan."]);
}
?>