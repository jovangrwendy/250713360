<?php
session_start();

header("Content-Type: application/json; charset=UTF-8");

if (empty($_SESSION['admin'])) {
    if (!isset($_SESSION['id'])) {
        http_response_code(401);
        echo json_encode(["status" => "error", "pesan" => "Silakan login terlebih dahulu."]);
    } else {
        http_response_code(403);
        echo json_encode(["status" => "error", "pesan" => "Halaman ini khusus admin."]);
    }

    exit;
}

include __DIR__ . "/koneksi.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
mysqli_set_charset($koneksi, "utf8mb4");

function jalankan($koneksi, $sql, $tipe = "", $param = [])
{
    $stmt = mysqli_prepare($koneksi, $sql);

    if ($tipe !== "") {
        mysqli_stmt_bind_param($stmt, $tipe, ...$param);
    }

    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    mysqli_stmt_close($stmt);

    return $result;
}

function gagal($koneksi, $pesan)
{
    mysqli_rollback($koneksi);
    echo json_encode(["status" => "error", "pesan" => $pesan]);
    exit;
}

function hapusBarang($koneksi, $id_produk)
{
    $barang = mysqli_fetch_assoc(jalankan($koneksi,
        "SELECT foto FROM produk WHERE id_produk = ?", "i", [$id_produk]));

    if (!$barang) {
        return null;
    }

    $file = [];

    if ((string) $barang['foto'] !== "") {
        $file[] = __DIR__ . "/uploads/" . basename($barang['foto']);
    }

    $media = jalankan($koneksi,
        "SELECT media FROM pesan WHERE id_produk = ? AND media IS NOT NULL AND media <> ''",
        "i", [$id_produk]);

    while ($baris = mysqli_fetch_assoc($media)) {
        $file[] = __DIR__ . "/uploads/chat/" . basename($baris['media']);
    }

    jalankan($koneksi, "DELETE FROM pesan WHERE id_produk = ?", "i", [$id_produk]);
    jalankan($koneksi, "DELETE FROM permintaan WHERE id_produk = ?", "i", [$id_produk]);
    jalankan($koneksi, "DELETE FROM keranjang WHERE id_produk = ?", "i", [$id_produk]);
    jalankan($koneksi, "DELETE FROM produk WHERE id_produk = ?", "i", [$id_produk]);

    return $file;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? "";
    $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;

    if ($id <= 0 || !in_array($aksi, ["hapus_user", "hapus_barang"], true)) {
        echo json_encode(["status" => "error", "pesan" => "Permintaan tidak valid."]);
        exit;
    }

    try {
        mysqli_begin_transaction($koneksi);

        $file = [];

        if ($aksi === "hapus_barang") {
            $hasil = hapusBarang($koneksi, $id);

            if ($hasil === null) {
                gagal($koneksi, "Barang tidak ditemukan.");
            }

            $file = $hasil;
            $pesan_sukses = "Barang berhasil dihapus.";
        } else {
            $target = mysqli_fetch_assoc(jalankan($koneksi,
                "SELECT foto FROM users WHERE id = ?", "i", [$id]));

            if (!$target) {
                gagal($koneksi, "Pengguna tidak ditemukan.");
            }

            $daftar_barang = jalankan($koneksi,
                "SELECT id_produk FROM produk WHERE id_user = ?", "i", [$id]);

            $id_barang = [];

            while ($baris = mysqli_fetch_assoc($daftar_barang)) {
                $id_barang[] = (int) $baris['id_produk'];
            }

            foreach ($id_barang as $id_produk) {
                $hasil = hapusBarang($koneksi, $id_produk);

                if ($hasil !== null) {
                    $file = array_merge($file, $hasil);
                }
            }

            $media = jalankan($koneksi,
                "SELECT media FROM pesan
                 WHERE (id_pengirim = ? OR id_penerima = ?) AND media IS NOT NULL AND media <> ''",
                "ii", [$id, $id]);

            while ($baris = mysqli_fetch_assoc($media)) {
                $file[] = __DIR__ . "/uploads/chat/" . basename($baris['media']);
            }

            jalankan($koneksi, "DELETE FROM pesan WHERE id_pengirim = ? OR id_penerima = ?", "ii", [$id, $id]);
            jalankan($koneksi, "DELETE FROM permintaan WHERE id_pembeli = ? OR id_penjual = ?", "ii", [$id, $id]);
            jalankan($koneksi, "DELETE FROM keranjang WHERE id_user = ?", "i", [$id]);
            jalankan($koneksi, "DELETE FROM users WHERE id = ?", "i", [$id]);

            if ((string) $target['foto'] !== "") {
                $file[] = __DIR__ . "/uploads/" . basename($target['foto']);
            }

            $pesan_sukses = "Pengguna berhasil dihapus.";
        }

        mysqli_commit($koneksi);
    } catch (mysqli_sql_exception $e) {
        mysqli_rollback($koneksi);
        error_log("admin.php: " . $e->getMessage());
        echo json_encode(["status" => "error", "pesan" => "Gagal memproses penghapusan."]);
        exit;
    }

    foreach ($file as $path) {
        if (is_file($path)) {
            unlink($path);
        }
    }

    echo json_encode(["status" => "success", "pesan" => $pesan_sukses]);
    exit;
}

try {
    $pengguna = [];
    $hasil = jalankan($koneksi, "SELECT id, username, email, npm FROM users ORDER BY id ASC");

    while ($baris = mysqli_fetch_assoc($hasil)) {
        $pengguna[] = $baris;
    }

    $barang = [];
    $hasil = jalankan($koneksi, "SELECT produk.id_produk, produk.nama_barang, produk.status,
                                        users.username AS penjual
                                 FROM produk
                                 JOIN users ON produk.id_user = users.id
                                 ORDER BY produk.tanggal_upload DESC");

    while ($baris = mysqli_fetch_assoc($hasil)) {
        $barang[] = $baris;
    }

    $transaksi = [];
    $hasil = jalankan($koneksi, "SELECT permintaan.id_permintaan, permintaan.status,
                                        produk.nama_barang, produk.harga, produk.diskon,
                                        pembeli.username AS pembeli
                                 FROM permintaan
                                 JOIN produk ON permintaan.id_produk = produk.id_produk
                                 JOIN users AS pembeli ON permintaan.id_pembeli = pembeli.id
                                 ORDER BY permintaan.tanggal_update DESC, permintaan.id_permintaan DESC");

    while ($baris = mysqli_fetch_assoc($hasil)) {
        $diskon = min(max((int) $baris['diskon'], 0), 90);
        $baris['harga_akhir'] = (int) round((int) $baris['harga'] * (100 - $diskon) / 100);
        $transaksi[] = $baris;
    }

    echo json_encode([
        "status" => "success",
        "pengguna" => $pengguna,
        "barang" => $barang,
        "transaksi" => $transaksi
    ]);
} catch (mysqli_sql_exception $e) {
    error_log("admin.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(["status" => "error", "pesan" => "Gagal mengambil data dashboard."]);
}
?>