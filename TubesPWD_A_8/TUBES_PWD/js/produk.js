const formCari = document.getElementById("form-cari");
const inputCari = document.getElementById("cari");
const pilihKategori = document.getElementById("kategori");
const daftarProduk = document.getElementById("daftar-produk");

const params = new URLSearchParams(window.location.search);

inputCari.value = params.get("cari") || "";
pilihKategori.value = params.get("kategori") || "";

function tampilkanProduk() {
    const cari = encodeURIComponent(inputCari.value);
    const kategori = encodeURIComponent(pilihKategori.value);

    ambilJSON("produk.php?cari=" + cari + "&kategori=" + kategori)
        .then(data => {
            if (!data) return;

            if (data.status !== "success") {
                daftarProduk.innerHTML = "<p>Gagal mengambil data barang.</p>";
                return;
            }

            if (data.barang.length === 0) {
                daftarProduk.innerHTML = `
                    <div class="produk-kosong">
                        <h3>Barang tidak ditemukan</h3>
                        <p>Coba cari dengan nama atau kategori lainnya.</p>
                    </div>
                `;
                return;
            }

            const kartu = data.barang.map(barang => {
                const foto = barang.foto
                    ? `<img src="../uploads/${encodeURIComponent(barang.foto)}" alt="Foto barang" />`
                    : "";

                const statusClass = barang.status === "Terjual"
                    ? "status-barang status-terjual"
                    : "status-barang";

                const tombolPemilik = Number(barang.id_user) === Number(data.id_user)
                    ? `
                        <a href="../Edit_Barang/index.xhtml?id=${encodeURIComponent(barang.id_produk)}" class="tombol-edit">
                            Edit Barang
                        </a>

                        <a href="#" class="tombol-hapus" data-id="${aman(barang.id_produk)}">
                            Hapus Barang
                        </a>
                    `
                    : "";

                return `
                    <div class="produk-card">
                        <div class="gambar">
                            ${foto}
                            ${badgeDiskon(barang.diskon)}
                        </div>

                        <div class="produk-info">
                            <p class="jenis">${aman(barang.kategori)}</p>
                            <h3>${aman(barang.nama_barang)}</h3>

                            <p class="harga">
                                ${blokHarga(barang)}
                            </p>

                            <p class="pemilik">${infoStok(barang.stok)}</p>

                            <p class="pemilik">
                                Penjual: ${aman(barang.nama)}
                            </p>

                            <p class="${statusClass}">
                                ${aman(barang.status)}
                            </p>

                            <a href="../Detail_Barang/index.xhtml?id=${encodeURIComponent(barang.id_produk)}" class="tombol">
                                Lihat Detail
                            </a>

                            ${tombolPemilik}
                        </div>
                    </div>
                `;
            });

            daftarProduk.innerHTML = kartu.join("");
        })
        .catch(error => {
            daftarProduk.innerHTML = "<p>Gagal memuat barang.</p>";
            console.log(error);
        });
}

formCari.addEventListener("submit", function(event) {
    event.preventDefault();

    const parameter = new URLSearchParams();
    parameter.set("cari", inputCari.value);
    parameter.set("kategori", pilihKategori.value);

    window.location.search = parameter.toString();
});

daftarProduk.addEventListener("click", function(event) {
    const tombol = event.target.closest(".tombol-hapus");

    if (!tombol) return;

    event.preventDefault();

    if (!confirm("Yakin ingin menghapus barang ini?")) return;

    const dataForm = new FormData();
    dataForm.append("id_produk", tombol.dataset.id);

    ambilJSON("../hapus_barang.php", {
        method: "POST",
        body: dataForm
    })
    .then(data => {
        if (!data) return;

        alert(data.pesan);

        if (data.status === "success") {
            tampilkanProduk();
        }
    })
    .catch(error => {
        alert("Gagal menghapus barang.");
        console.log(error);
    });
});

tampilkanProduk();