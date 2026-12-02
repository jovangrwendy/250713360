<?php
$koneksi = @mysqli_connect("localhost", "root", "", "tubes_pwd");

if (!$koneksi) {
    error_log("Koneksi database gagal: " . mysqli_connect_error());
    http_response_code(500);
    die("Koneksi ke database gagal.");
}
?>