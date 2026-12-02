<?php
session_start();

include __DIR__ . "/../koneksi.php";

mysqli_set_charset($koneksi, "utf8mb4");

if (!isset($_SESSION['id'])) {
    header("Location: ../Login/index.xhtml");
    exit;
}

$id_user = (int) $_SESSION['id'];
$id_teman = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$id_produk = isset($_GET['produk']) ? (int) $_GET['produk'] : 0;

if ($id_teman <= 0 || $id_produk <= 0) {
    die("Data chat tidak ditemukan.");
}

if ($id_teman == $id_user) {
    die("Tidak bisa mengirim pesan ke diri sendiri.");
}

// Data teman chat
$query_teman = mysqli_prepare($koneksi, "SELECT nama, foto FROM users WHERE id = ?");
mysqli_stmt_bind_param($query_teman, "i", $id_teman);
mysqli_stmt_execute($query_teman);
$teman = mysqli_fetch_assoc(mysqli_stmt_get_result($query_teman));
mysqli_stmt_close($query_teman);

if (!$teman) {
    die("Pengguna tidak ditemukan.");
}

// Barang harus ada dan salah satu pihak harus pemiliknya
$query_produk = mysqli_prepare($koneksi, "SELECT id_user, nama_barang FROM produk WHERE id_produk = ?");
mysqli_stmt_bind_param($query_produk, "i", $id_produk);
mysqli_stmt_execute($query_produk);
$produk = mysqli_fetch_assoc(mysqli_stmt_get_result($query_produk));
mysqli_stmt_close($query_produk);

if (!$produk) {
    die("Barang tidak ditemukan.");
}

$id_pemilik = (int) $produk['id_user'];

if ($id_pemilik !== $id_user && $id_pemilik !== $id_teman) {
    die("Percakapan ini tidak terkait dengan barang tersebut.");
}

$batas_pesan = 1000;
$error = $_GET['error'] ?? "";

// Mengirim pesan (teks, foto, atau video)
$batas_foto = 5 * 1024 * 1024;
$batas_video = 20 * 1024 * 1024;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kirim'])) {
    $isi_pesan = trim($_POST['isi_pesan'] ?? "");
    $url_chat = "index.php?id=$id_teman&produk=$id_produk";

    if (mb_strlen($isi_pesan, "UTF-8") > $batas_pesan) {
        header("Location: $url_chat&error=panjang");
        exit;
    }

    $nama_media = null;
    $tipe_media = null;
    $path_media = null;

    if (isset($_FILES['lampiran']) && $_FILES['lampiran']['error'] !== UPLOAD_ERR_NO_FILE) {
        $error_file = $_FILES['lampiran']['error'];

        if ($error_file === UPLOAD_ERR_INI_SIZE || $error_file === UPLOAD_ERR_FORM_SIZE) {
            header("Location: $url_chat&error=ukuran");
            exit;
        }

        if ($error_file !== UPLOAD_ERR_OK) {
            header("Location: $url_chat&error=lampiran");
            exit;
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($_FILES['lampiran']['tmp_name']);

        $tipe_valid = [
            "image/jpeg" => ["jpg", "foto"],
            "image/png"  => ["png", "foto"],
            "video/mp4"  => ["mp4", "video"],
            "video/webm" => ["webm", "video"]
        ];

        if (!isset($tipe_valid[$mime])) {
            header("Location: $url_chat&error=format");
            exit;
        }

        list($ekstensi, $tipe_media) = $tipe_valid[$mime];

        $batas_ukuran = $tipe_media === "video" ? $batas_video : $batas_foto;

        if ($_FILES['lampiran']['size'] > $batas_ukuran) {
            header("Location: $url_chat&error=ukuran");
            exit;
        }

        $folder_chat = __DIR__ . "/../uploads/chat/";

        if (!is_dir($folder_chat)) {
            mkdir($folder_chat, 0755, true);
        }

        $nama_media = bin2hex(random_bytes(8)) . "." . $ekstensi;
        $path_media = $folder_chat . $nama_media;

        if (!move_uploaded_file($_FILES['lampiran']['tmp_name'], $path_media)) {
            header("Location: $url_chat&error=lampiran");
            exit;
        }
    }

    // Pesan harus berisi teks atau lampiran
    if ($isi_pesan === "" && $nama_media === null) {
        header("Location: $url_chat");
        exit;
    }

    try {
        $query_kirim = mysqli_prepare($koneksi, "INSERT INTO pesan
            (id_produk, id_pengirim, id_penerima, isi_pesan, media, tipe_media)
            VALUES (?, ?, ?, ?, ?, ?)");

        mysqli_stmt_bind_param($query_kirim, "iiisss",
            $id_produk, $id_user, $id_teman, $isi_pesan, $nama_media, $tipe_media);

        mysqli_stmt_execute($query_kirim);
        mysqli_stmt_close($query_kirim);
    } catch (mysqli_sql_exception $e) {
        if ($path_media !== null && is_file($path_media)) {
            unlink($path_media);
        }

        header("Location: $url_chat&error=gagal");
        exit;
    }

    header("Location: $url_chat");
    exit;
}

// Riwayat percakapan
$query = mysqli_prepare($koneksi, "SELECT * FROM pesan
    WHERE id_produk = ?
    AND (
        (id_pengirim = ? AND id_penerima = ?)
        OR
        (id_pengirim = ? AND id_penerima = ?)
    )
    ORDER BY tanggal_kirim ASC");

mysqli_stmt_bind_param($query, "iiiii",
    $id_produk, $id_user, $id_teman, $id_teman, $id_user);

mysqli_stmt_execute($query);
$result_pesan = mysqli_stmt_get_result($query);
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
    "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">

<html xmlns="http://www.w3.org/1999/xhtml">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    <title>Ruang Chat - CampusMarket</title>
    <link rel="stylesheet" type="text/css" href="../css/style.css" />
</head>

<body class="halaman-chat">

    <div class="chat-wrapper">

        <div class="chat-header">

            <a href="../Chat/index.xhtml" class="chat-kembali" title="Kembali ke daftar chat" aria-label="Kembali ke daftar chat">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"/><path d="M11 18l-6-6 6-6"/></svg>
            </a>

            <div class="foto-profil">
                <?php if (!empty($teman['foto'])) { ?>
                    <img src="../uploads/<?php echo rawurlencode(basename($teman['foto'])); ?>" alt="Foto <?php echo htmlspecialchars($teman['nama'], ENT_QUOTES, 'UTF-8'); ?>" />
                <?php } else { ?>
                    <?php echo htmlspecialchars(mb_strtoupper(mb_substr($teman['nama'], 0, 1, "UTF-8"), "UTF-8"), ENT_QUOTES, 'UTF-8'); ?>
                <?php } ?>
            </div>

            <div>
                <h2><?php echo htmlspecialchars($teman['nama'], ENT_QUOTES, 'UTF-8'); ?></h2>
                <p>Barang: <?php echo htmlspecialchars($produk['nama_barang'], ENT_QUOTES, 'UTF-8'); ?></p>
            </div>

        </div>

        <div class="ruang-pesan" id="ruangPesan">

            <?php if (mysqli_num_rows($result_pesan) > 0) { ?>

                <?php while ($pesan = mysqli_fetch_assoc($result_pesan)) { ?>

                    <div class="pesan-chat <?php echo $pesan['id_pengirim'] == $id_user ? 'pesan-saya' : 'pesan-teman'; ?>">
                        <?php if (!empty($pesan['media'])) { ?>
                            <?php $src_media = "../uploads/chat/" . rawurlencode(basename($pesan['media'])); ?>

                            <?php if (($pesan['tipe_media'] ?? "") === "video") { ?>
                                <video src="<?php echo $src_media; ?>" controls="controls" preload="metadata"></video>
                            <?php } else { ?>
                                <a href="<?php echo $src_media; ?>" target="_blank"><img src="<?php echo $src_media; ?>" alt="Foto kiriman" /></a>
                            <?php } ?>
                        <?php } ?>

                        <?php if ($pesan['isi_pesan'] !== "") { ?>
                            <p><?php echo htmlspecialchars($pesan['isi_pesan'], ENT_QUOTES, 'UTF-8'); ?></p>
                        <?php } ?>
                        <small><?php echo date('H:i', strtotime($pesan['tanggal_kirim'])); ?></small>
                    </div>

                <?php } ?>

            <?php } else { ?>

                <div class="chat-kosong">
                    Belum ada percakapan.<br />
                    Mulai kirim pesan!
                </div>

            <?php } ?>

        </div>

        <?php
        $daftar_error = [
            "panjang"  => "Pesan terlalu panjang (maksimal $batas_pesan karakter).",
            "ukuran"   => "Ukuran file terlalu besar (foto maksimal 5 MB, video maksimal 20 MB).",
            "format"   => "Format file tidak didukung. Gunakan JPG, PNG, MP4, atau WEBM.",
            "lampiran" => "Lampiran gagal diunggah.",
            "gagal"    => "Pesan gagal dikirim."
        ];
        ?>

        <?php if (isset($daftar_error[$error])) { ?>
            <p class="pesan"><?php echo htmlspecialchars($daftar_error[$error], ENT_QUOTES, 'UTF-8'); ?></p>
        <?php } ?>

        <div class="pratinjau-lampiran" id="pratinjau-lampiran"></div>

        <form method="post" class="form-chat" enctype="multipart/form-data">

            <label for="lampiran" class="tombol-lampiran" title="Kirim foto atau video">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
            </label>

            <input type="file" id="lampiran" name="lampiran" class="input-lampiran" accept="image/jpeg,image/png,video/mp4,video/webm" />

            <textarea
                name="isi_pesan"
                placeholder="Ketik pesan..."
                maxlength="<?php echo $batas_pesan; ?>"
            ></textarea>

            <button type="submit" name="kirim" title="Kirim">&#10148;</button>

        </form>

    </div>

    <script type="text/javascript" src="../js/chat.js"></script>

</body>
</html>
<?php
mysqli_stmt_close($query);
?>