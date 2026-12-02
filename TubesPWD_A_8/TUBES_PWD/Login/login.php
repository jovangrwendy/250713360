<?php
session_start();

include __DIR__ . "/../koneksi.php";

mysqli_set_charset($koneksi, "utf8mb4");

if (isset($_POST['login'])) {
    $username = trim($_POST['username'] ?? "");
    $password = $_POST['password'] ?? "";

    if ($username === "admin" && $password === "admin") {
        session_regenerate_id(true);

        $_SESSION['admin'] = true;
        $_SESSION['nama'] = "Admin";
        $_SESSION['username'] = "admin";

        header("Location: ../Admin/index.xhtml");
        exit;
    }

    $stmt = mysqli_prepare($koneksi, "SELECT id, nama, username, password
        FROM users
        WHERE username = ?");
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);

    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    $cocok = false;

    if ($user) {
        $tersimpan = (string) $user['password'];
        $info = password_get_info($tersimpan);

        if (!empty($info['algo'])) {
            $cocok = password_verify($password, $tersimpan);
        } else {
            $cocok = hash_equals($tersimpan, $password);
        }

        if ($cocok && (empty($info['algo']) || password_needs_rehash($tersimpan, PASSWORD_DEFAULT))) {
            try {
                $hash_baru = password_hash($password, PASSWORD_DEFAULT);
                $up = mysqli_prepare($koneksi, "UPDATE users SET password = ? WHERE id = ?");
                mysqli_stmt_bind_param($up, "si", $hash_baru, $user['id']);
                mysqli_stmt_execute($up);
                mysqli_stmt_close($up);
            } catch (mysqli_sql_exception $e) {
                error_log("Gagal memperbarui hash password: " . $e->getMessage());
            }
        }
    }

    if ($cocok) {
        session_regenerate_id(true);

        $_SESSION['id'] = $user['id'];
        $_SESSION['nama'] = $user['nama'];
        $_SESSION['username'] = $user['username'];

        header("Location: ../Home/index.xhtml");
        exit;
    }

    header("Location: index.xhtml?error=1");
    exit;
}

header("Location: index.xhtml");
exit;
?>