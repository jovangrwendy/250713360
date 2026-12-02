const params = new URLSearchParams(window.location.search);

const pesan = document.getElementById("pesan");

if (params.get("error") === "used") {
    pesan.textContent = "Username atau email sudah digunakan!";
    pesan.className = "pesan";
}

if (params.get("error") === "invalid") {
    pesan.textContent = "Data tidak valid. Pastikan email benar dan password minimal 6 karakter!";
    pesan.className = "pesan";
}

if (params.get("error") === "failed") {
    pesan.textContent = "Pendaftaran gagal!";
    pesan.className = "pesan";
}

if (params.get("success") === "1") {
    pesan.textContent = "Pendaftaran berhasil! Silakan login.";
    pesan.className = "pesan";
}