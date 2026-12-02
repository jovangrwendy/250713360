const params = new URLSearchParams(window.location.search);

const pesan = document.getElementById("pesan");

if (params.get("success") === "1") {
    pesan.textContent = "Barang berhasil diunggah!";
    pesan.className = "pesan";
}

if (params.get("error") === "format") {
    pesan.textContent = "Foto harus berformat JPG, JPEG, atau PNG!";
    pesan.className = "pesan";
}

if (params.get("error") === "harga") {
    pesan.textContent = "Harga harus lebih dari 0!";
    pesan.className = "pesan";
}

if (params.get("error") === "stok") {
    pesan.textContent = "Stok harus berupa angka 1 sampai 9999!";
    pesan.className = "pesan";
}

if (params.get("error") === "foto") {
    pesan.textContent = "Foto gagal diunggah!";
    pesan.className = "pesan";
}

if (params.get("error") === "gagal") {
    pesan.textContent = "Barang gagal disimpan!";
    pesan.className = "pesan";
}

if (params.get("error") === "ukuran") {
    pesan.textContent = "Ukuran foto maksimal 2 MB!";
    pesan.className = "pesan";
}

if (params.get("error") === "data") {
    pesan.textContent = "Data barang belum lengkap atau kategori tidak valid!";
    pesan.className = "pesan";
}

if (params.get("error") === "diskon") {
    pesan.textContent = "Diskon harus berupa angka 0 sampai 90!";
    pesan.className = "pesan";
}