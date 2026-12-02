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
$id_produk = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id_produk <= 0) {
    echo json_encode(["status" => "error", "pesan" => "ID barang tidak valid."]);
    exit;
}

// Menyimpan perubahan barang
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nama_barang = trim($_POST['nama_barang'] ?? "");
    $kategori = $_POST['kategori'] ?? "";
    $harga = isset($_POST['harga']) ? (int) $_POST['harga'] : 0;
    $diskon_input = trim($_POST['diskon'] ?? "");
    $diskon = $diskon_input === "" ? 0 : filter_var($diskon_input, FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 0, "max_range" => 90]]);
    $stok = filter_var($_POST['stok'] ?? "", FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 0, "max_range" => 9999]]);
    $deskripsi = trim($_POST['deskripsi'] ?? "");
    $status = $_POST['status'] ?? "";

    $kategori_valid = ["Elektronik", "Fashion", "Buku", "Aksesoris"];
    $status_valid = ["Tersedia", "Terjual"];

    if (
        $nama_barang === "" ||
        $deskripsi === "" ||
        $harga <= 0 ||
        $stok === false ||
        $diskon === false ||
        !in_array($kategori, $kategori_valid, true) ||
        !in_array($status, $status_valid, true)
    ) {
        echo json_encode(["status" => "error", "pesan" => "Data barang tidak valid. Periksa kembali isianmu."]);
        exit;
    }

    $cek = mysqli_prepare($koneksi, "SELECT foto FROM produk WHERE id_produk = ? AND id_user = ?");
    mysqli_stmt_bind_param($cek, "ii", $id_produk, $id_user);
    mysqli_stmt_execute($cek);
    $lama = mysqli_fetch_assoc(mysqli_stmt_get_result($cek));
    mysqli_stmt_close($cek);

    if (!$lama) {
        echo json_encode(["status" => "error", "pesan" => "Barang tidak ditemukan."]);
        exit;
    }

    $foto_lama = (string) $lama['foto'];
    $foto_baru = null;

    if (isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {
        $error_foto = $_FILES['foto']['error'];

        if ($error_foto === UPLOAD_ERR_INI_SIZE || $error_foto === UPLOAD_ERR_FORM_SIZE) {
            echo json_encode(["status" => "error", "pesan" => "Ukuran foto maksimal 2 MB."]);
            exit;
        }

        if ($error_foto !== UPLOAD_ERR_OK) {
            echo json_encode(["status" => "error", "pesan" => "Foto gagal diunggah."]);
            exit;
        }

        if ($_FILES['foto']['size'] > 2 * 1024 * 1024) {
            echo json_encode(["status" => "error", "pesan" => "Ukuran foto maksimal 2 MB."]);
            exit;
        }

        $info = @getimagesize($_FILES['foto']['tmp_name']);
        $tipe = ["image/jpeg" => "jpg", "image/png" => "png"];

        if (!$info || !isset($tipe[$info['mime']])) {
            echo json_encode(["status" => "error", "pesan" => "Foto harus berformat JPG atau PNG."]);
            exit;
        }

        $foto_baru = bin2hex(random_bytes(8)) . "." . $tipe[$info['mime']];
        $tujuan = __DIR__ . "/../uploads/" . $foto_baru;

        if (!move_uploaded_file($_FILES['foto']['tmp_name'], $tujuan)) {
            echo json_encode(["status" => "error", "pesan" => "Gagal menyimpan foto."]);
            exit;
        }
    }

    $foto_simpan = $foto_baru ?? $foto_lama;

    $query = mysqli_prepare($koneksi, "UPDATE produk
        SET nama_barang = ?, kategori = ?, harga = ?, diskon = ?, stok = ?,
            deskripsi = ?, status = ?, foto = ?
        WHERE id_produk = ? AND id_user = ?");

    mysqli_stmt_bind_param($query, "ssiiisssii",
        $nama_barang, $kategori, $harga, $diskon, $stok, $deskripsi,
        $status, $foto_simpan, $id_produk, $id_user);

    if (mysqli_stmt_execute($query)) {
        if ($foto_baru !== null && $foto_lama !== "") {
            $path_lama = __DIR__ . "/../uploads/" . basename($foto_lama);

            if (is_file($path_lama)) {
                unlink($path_lama);
            }
        }

        echo json_encode(["status" => "success", "pesan" => "Barang berhasil diperbarui!"]);
    } else {
        if ($foto_baru !== null && is_file(__DIR__ . "/../uploads/" . $foto_baru)) {
            unlink(__DIR__ . "/../uploads/" . $foto_baru);
        }

        echo json_encode(["status" => "error", "pesan" => "Gagal memperbarui barang."]);
    }

    mysqli_stmt_close($query);
    exit;
}

// Mengambil data barang milik pengguna
$query = mysqli_prepare($koneksi, "SELECT * FROM produk WHERE id_produk = ? AND id_user = ?");

mysqli_stmt_bind_param($query, "ii", $id_produk, $id_user);
mysqli_stmt_execute($query);

$barang = mysqli_fetch_assoc(mysqli_stmt_get_result($query));
mysqli_stmt_close($query);

if (!$barang) {
    echo json_encode(["status" => "error", "pesan" => "Barang tidak ditemukan."]);
    exit;
}

echo json_encode(["status" => "success", "barang" => $barang]);
?>