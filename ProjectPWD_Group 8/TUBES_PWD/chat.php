<?php
session_start();

date_default_timezone_set('Asia/Jakarta');
header("Content-Type: application/json; charset=UTF-8");

if (!isset($_SESSION['id'])) {
    http_response_code(401);
    echo json_encode(["status" => "error", "pesan" => "Silakan login terlebih dahulu."]);
    exit;
}

include __DIR__ . "/koneksi.php";

mysqli_set_charset($koneksi, "utf8mb4");

$id_user = (int) $_SESSION['id'];

function labelWaktu($waktu) {
    $t = strtotime($waktu);
    $selisih = max(0, time() - $t);

    if ($selisih < 60) return "Baru saja";
    if ($selisih < 3600) return floor($selisih / 60) . " mnt";
    if ($selisih < 86400) return floor($selisih / 3600) . " jam";
    if ($selisih < 7 * 86400) return floor($selisih / 86400) . " hari";

    return date("d/m/Y", $t);
}

$query = "SELECT users.id, users.nama, users.foto, produk.id_produk, produk.nama_barang,
                 MAX(pesan.tanggal_kirim) AS terakhir
          FROM pesan
          JOIN produk ON pesan.id_produk = produk.id_produk
          JOIN users ON users.id = IF(pesan.id_pengirim = ?, pesan.id_penerima, pesan.id_pengirim)
          WHERE pesan.id_pengirim = ? OR pesan.id_penerima = ?
          GROUP BY users.id, users.nama, users.foto, produk.id_produk, produk.nama_barang
          ORDER BY MIN(pesan.tanggal_kirim) ASC, users.id ASC, produk.id_produk ASC";

$stmt = mysqli_prepare($koneksi, $query);

if (!$stmt) {
    http_response_code(500);
    echo json_encode(["status" => "error"]);
    exit;
}

mysqli_stmt_bind_param($stmt, "iii", $id_user, $id_user, $id_user);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

// Pesan terakhir tiap percakapan (untuk pratinjau)
$terakhir = mysqli_prepare($koneksi, "SELECT id_pengirim, isi_pesan, tipe_media
    FROM pesan
    WHERE id_produk = ?
    AND ((id_pengirim = ? AND id_penerima = ?) OR (id_pengirim = ? AND id_penerima = ?))
    ORDER BY tanggal_kirim DESC
    LIMIT 1");

$chat = [];

while ($row = mysqli_fetch_assoc($result)) {
    $id_produk = (int) $row['id_produk'];
    $id_teman = (int) $row['id'];

    mysqli_stmt_bind_param($terakhir, "iiiii", $id_produk, $id_user, $id_teman, $id_teman, $id_user);
    mysqli_stmt_execute($terakhir);

    $pesan = mysqli_fetch_assoc(mysqli_stmt_get_result($terakhir));

    $isi = trim((string) ($pesan['isi_pesan'] ?? ""));

    if ($isi === "" && $pesan) {
        $isi = ($pesan['tipe_media'] ?? "") === "video" ? "Mengirim video" : "Mengirim foto";
    }

    $row['pratinjau'] = mb_strimwidth($isi, 0, 90, "...", "UTF-8");
    $row['dari_saya'] = $pesan && (int) $pesan['id_pengirim'] === $id_user;
    $row['waktu'] = labelWaktu($row['terakhir']);

    $chat[] = $row;
}

mysqli_stmt_close($terakhir);

echo json_encode(["status" => "success", "chat" => $chat]);

mysqli_stmt_close($stmt);
?>