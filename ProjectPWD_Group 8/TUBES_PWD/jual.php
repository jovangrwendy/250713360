<?php
session_start();

if (!isset($_SESSION['id'])) {
    header("Location: Login/index.xhtml");
    exit;
}

include __DIR__ . "/koneksi.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
mysqli_set_charset($koneksi, "utf8mb4");

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['jual'])) {
    $id_user   = (int) $_SESSION['id'];
    $nama      = trim($_POST['nama_barang'] ?? "");
    $kategori  = $_POST['kategori'] ?? "";
    $harga     = (int) ($_POST['harga'] ?? 0);
    $diskon_input = trim($_POST['diskon'] ?? "");
    $diskon    = $diskon_input === "" ? 0 : filter_var($diskon_input, FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 0, "max_range" => 90]]);
    $stok      = filter_var($_POST['stok'] ?? "", FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1, "max_range" => 9999]]);
    $deskripsi = trim($_POST['deskripsi'] ?? "");

    $kategori_valid = ["Elektronik", "Fashion", "Buku", "Aksesoris"];

    if ($nama === "" || $deskripsi === "" || !in_array($kategori, $kategori_valid, true)) {
        header("Location: Jual/index.xhtml?error=data");
        exit;
    }

    if ($harga <= 0) {
        header("Location: Jual/index.xhtml?error=harga");
        exit;
    }

    if ($diskon === false) {
        header("Location: Jual/index.xhtml?error=diskon");
        exit;
    }

    if ($stok === false) {
        header("Location: Jual/index.xhtml?error=stok");
        exit;
    }

    if (!isset($_FILES['foto'])) {
        header("Location: Jual/index.xhtml?error=foto");
        exit;
    }

    $error_foto = $_FILES['foto']['error'];

    if ($error_foto === UPLOAD_ERR_INI_SIZE || $error_foto === UPLOAD_ERR_FORM_SIZE) {
        header("Location: Jual/index.xhtml?error=ukuran");
        exit;
    }

    if ($error_foto !== UPLOAD_ERR_OK) {
        header("Location: Jual/index.xhtml?error=foto");
        exit;
    }

    if ($_FILES['foto']['size'] > 2 * 1024 * 1024) {
        header("Location: Jual/index.xhtml?error=ukuran");
        exit;
    }

    $info = @getimagesize($_FILES['foto']['tmp_name']);
    $tipe = ["image/jpeg" => "jpg", "image/png" => "png"];

    if (!$info || !isset($tipe[$info['mime']])) {
        header("Location: Jual/index.xhtml?error=format");
        exit;
    }

    $nama_foto = bin2hex(random_bytes(8)) . "." . $tipe[$info['mime']];
    $tujuan = __DIR__ . "/uploads/" . $nama_foto;

    if (!move_uploaded_file($_FILES['foto']['tmp_name'], $tujuan)) {
        header("Location: Jual/index.xhtml?error=foto");
        exit;
    }

    try {
        $query = mysqli_prepare($koneksi, "INSERT INTO produk
            (id_user, nama_barang, kategori, harga, diskon, stok, deskripsi, foto)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)");

        mysqli_stmt_bind_param($query, "issiiiss",
            $id_user, $nama, $kategori, $harga, $diskon, $stok, $deskripsi, $nama_foto);

        mysqli_stmt_execute($query);
        mysqli_stmt_close($query);
    } catch (mysqli_sql_exception $e) {
        unlink($tujuan);
        header("Location: Jual/index.xhtml?error=gagal");
        exit;
    }

    header("Location: Jual/index.xhtml?success=1");
    exit;
}

header("Location: Jual/index.xhtml");
exit;
?>