const daftarBarang = document.getElementById("daftar-barang-saya");

function muatBarang() {
    fetch("../barang_saya.php")
        .then(response => {
            if (response.status === 401) {
                window.location.href = "../Login/index.xhtml";
                return null;
            }

            return response.json();
        })
        .then(data => {
            if (!data) {
                return;
            }

            daftarBarang.innerHTML = "";

            if (data.status !== "success") {
                daftarBarang.textContent = "Gagal mengambil data barang.";
                return;
            }

            if (data.barang.length === 0) {
                daftarBarang.textContent = "Kamu belum memiliki barang yang dijual.";
                return;
            }

            data.barang.forEach(barang => {
                const item = document.createElement("div");
                item.className = "barang-saya-item";

                const foto = barang.foto
                    ? `<img src="../uploads/${encodeURIComponent(barang.foto)}" alt="Foto Barang" />`
                    : "";

                const gambar = `<div class="barang-saya-gambar">${foto}${badgeDiskon(barang.diskon)}</div>`;

                item.innerHTML = `
                    ${gambar}
                    <div class="barang-saya-info">
                        <h3>${aman(barang.nama_barang)}</h3>
                        <p>${aman(barang.kategori)}</p>
                        <p>${blokHarga(barang)}</p>
                        <p>${infoStok(barang.stok)}</p>
                        <span>${aman(barang.status)}</span>
                        <div class="barang-saya-tombol">
                            <a href="../Edit_Barang/index.xhtml?id=${encodeURIComponent(barang.id_produk)}">Edit</a>
                            <a href="#" class="tombol-hapus" data-id="${aman(barang.id_produk)}">Hapus</a>
                        </div>
                    </div>
                `;

                daftarBarang.appendChild(item);
            });
        })
        .catch(error => {
            daftarBarang.textContent = "Gagal memuat daftar barang.";
            console.log(error);
        });
}

daftarBarang.addEventListener("click", function(event) {
    const tombol = event.target.closest(".tombol-hapus");

    if (!tombol) {
        return;
    }

    event.preventDefault();

    if (!confirm("Yakin ingin menghapus barang ini?")) {
        return;
    }

    const dataForm = new FormData();
    dataForm.append("id_produk", tombol.dataset.id);

    fetch("../hapus_barang.php", {
        method: "POST",
        body: dataForm
    })
    .then(response => response.json())
    .then(data => {
        alert(data.pesan);

        if (data.status === "success") {
            muatBarang();
        }
    })
    .catch(error => {
        alert("Gagal menghapus barang.");
        console.log(error);
    });
});

muatBarang();