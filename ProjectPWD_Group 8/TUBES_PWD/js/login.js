const params = new URLSearchParams(window.location.search);

if (params.get("error") === "1") {
    const pesan = document.getElementById("pesan");

    pesan.textContent = "Username atau password salah!";
    pesan.className = "pesan";
}
