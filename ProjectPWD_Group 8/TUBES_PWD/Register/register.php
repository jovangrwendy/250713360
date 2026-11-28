<?php
include __DIR__ . "/../koneksi.php";

if (isset($_POST['daftar'])) {
    $nama     = trim($_POST['nama'] ?? "");
    $username = trim($_POST['username'] ?? "");
    $email    = trim($_POST['email'] ?? "");
    $password = $_POST['password'] ?? "";

    if (
        $nama === "" ||
        $username === "" ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($password) < 6
    ) {
        header("Location: index.xhtml?error=invalid");
        exit;
    }

    try {
        $cek = mysqli_prepare($koneksi, "SELECT id FROM users
            WHERE username = ? OR email = ?");
        mysqli_stmt_bind_param($cek, "ss", $username, $email);
        mysqli_stmt_execute($cek);

        $sudah_ada = mysqli_stmt_get_result($cek)->num_rows > 0;
        mysqli_stmt_close($cek);

        if ($sudah_ada) {
            header("Location: index.xhtml?error=used");
            exit;
        }

        $stmt = mysqli_prepare($koneksi, "INSERT INTO users
            (nama, username, email, password)
            VALUES (?, ?, ?, ?)");
        $hash = password_hash($password, PASSWORD_DEFAULT);
        mysqli_stmt_bind_param($stmt, "ssss", $nama, $username, $email, $hash);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        header("Location: ../Login/index.xhtml?success=1");
        exit;
    } catch (mysqli_sql_exception $e) {
        header("Location: index.xhtml?error=failed");
        exit;
    }
}

header("Location: index.xhtml");
exit;
?>