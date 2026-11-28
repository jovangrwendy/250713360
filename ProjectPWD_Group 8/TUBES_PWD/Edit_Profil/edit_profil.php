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

include __DIR__ . "/../koneksi.php";

mysqli_set_charset($koneksi, "utf8mb4");

$id_user = (int) $_SESSION['id'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $query = mysqli_prepare($koneksi, "SELECT nama, username, email, foto FROM users WHERE id = ?");
    mysqli_stmt_bind_param($query, "i", $id_user);
    mysqli_stmt_execute($query);

    $result = mysqli_stmt_get_result($query);
    $profil = mysqli_fetch_assoc($result);

    echo json_encode([
        "status" => $profil ? "success" : "error",
        "profil" => $profil
    ]);

    mysqli_stmt_close($query);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? "");
    $username = trim($_POST['username'] ?? "");
    $email = trim($_POST['email'] ?? "");

    if ($nama === "" || $username === "" || $email === "") {
        echo json_encode([
            "status" => "error",
            "pesan" => "Semua data harus diisi."
        ]);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode([
            "status" => "error",
            "pesan" => "Format email tidak valid."
        ]);
        exit;
    }

    $cek = mysqli_prepare($koneksi, "SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?");
    mysqli_stmt_bind_param($cek, "ssi", $username, $email, $id_user);
    mysqli_stmt_execute($cek);

    if (mysqli_stmt_get_result($cek)->num_rows > 0) {
        echo json_encode([
            "status" => "error",
            "pesan" => "Username atau email sudah digunakan."
        ]);
        mysqli_stmt_close($cek);
        exit;
    }

    mysqli_stmt_close($cek);

    $query = mysqli_prepare($koneksi, "SELECT foto FROM users WHERE id = ?");
    mysqli_stmt_bind_param($query, "i", $id_user);
    mysqli_stmt_execute($query);

    $profil_lama = mysqli_fetch_assoc(mysqli_stmt_get_result($query));
    mysqli_stmt_close($query);

    $foto = $profil_lama['foto'];

    if (isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
            echo json_encode([
                "status" => "error",
                "pesan" => "Foto gagal diunggah."
            ]);
            exit;
        }

        if ($_FILES['foto']['size'] > 2 * 1024 * 1024) {
            echo json_encode([
                "status" => "error",
                "pesan" => "Ukuran foto maksimal 2 MB."
            ]);
            exit;
        }

        $info = getimagesize($_FILES['foto']['tmp_name']);

        if (!$info) {
            echo json_encode([
                "status" => "error",
                "pesan" => "File harus berupa gambar."
            ]);
            exit;
        }

        $tipe = [
            "image/jpeg" => "jpg",
            "image/png" => "png"
        ];

        if (!isset($tipe[$info['mime']])) {
            echo json_encode([
                "status" => "error",
                "pesan" => "Foto harus berformat JPG atau PNG."
            ]);
            exit;
        }

        $nama_foto = uniqid() . "." . $tipe[$info['mime']];
        $tujuan = __DIR__ . "/../uploads/" . $nama_foto;

        if (!move_uploaded_file($_FILES['foto']['tmp_name'], $tujuan)) {
            echo json_encode([
                "status" => "error",
                "pesan" => "Gagal menyimpan foto."
            ]);
            exit;
        }

        $foto = $nama_foto;
    }

    $update = mysqli_prepare($koneksi, "UPDATE users SET nama = ?, username = ?, email = ?, foto = ? WHERE id = ?");
    mysqli_stmt_bind_param($update, "ssssi", $nama, $username, $email, $foto, $id_user);

    if (mysqli_stmt_execute($update)) {
        $_SESSION['nama'] = $nama;

        echo json_encode([
            "status" => "success",
            "pesan" => "Profil berhasil diperbarui."
        ]);
    } else {
        echo json_encode([
            "status" => "error",
            "pesan" => "Gagal memperbarui profil."
        ]);
    }

    mysqli_stmt_close($update);
}
?>
