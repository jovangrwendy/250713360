const detailBarang = document.getElementById("detail-barang");
const params = new URLSearchParams(window.location.search);
const id = params.get("id");

// Ikon tombol 
const SVG_AWAL = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="26" height="26" '
    + 'fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">';

const IKON_CHAT = SVG_AWAL
    + '<path d="M21 11.5a8.4 8.4 0 0 1-9 8.3 9 9 0 0 1-3.6-.8L3 20.5l1.6-4.6A8.2 8.2 0 0 1 3 11.5 8.5 8.5 0 0 1 12 3a8.5 8.5 0 0 1 9 8.5z"/>'
    + '<circle cx="8.5" cy="11.5" r="0.6"/><circle cx="12" cy="11.5" r="0.6"/><circle cx="15.5" cy="11.5" r="0.6"/></svg>';

const IKON_KERANJANG = SVG_AWAL
    + '<circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/>'
    + '<path d="M2 3h3l2.7 12.4a1.5 1.5 0 0 0 1.5 1.2h8.6a1.5 1.5 0 0 0 1.5-1.1L21 7H6"/></svg>';

const IKON_KEMBALI = SVG_AWAL
    + '<path d="M19 12H5"/><path d="M11 18l-6-6 6-6"/></svg>';

if (!id || isNaN(Number(id)) || Number(id) <= 0) {
    detailBarang.textContent = "Barang tidak ditemukan.";
} else {
    fetch("../detail.php?id=" + encodeURIComponent(id))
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

            if (data.status !== "success") {
                detailBarang.textContent = data.pesan;
                return;
            }

            const barang = data.barang;

            const foto = barang.foto
                ? `<img src="../uploads/${encodeURIComponent(barang.foto)}" alt="Foto Barang" class="detail-gambar" />`
                : "";

            const bisaBeli = Number(barang.id_user) !== Number(data.id_user)
                && barang.status === "Tersedia"
                && Number(barang.stok) > 0;

            const tombolChat = bisaBeli
                ? `<a href="../Ruang_Chat/index.php?id=${encodeURIComponent(barang.id_user)}&amp;produk=${encodeURIComponent(barang.id_produk)}" class="tombol-ikon" title="Chat Penjual" aria-label="Chat Penjual">${IKON_CHAT}</a>`
                : "";

            const tombolKeranjang = bisaBeli
                ? `<a href="#" class="tombol-ikon tombol-keranjang" data-id="${aman(barang.id_produk)}" title="Tambah ke Keranjang" aria-label="Tambah ke Keranjang">${IKON_KERANJANG}</a>`
                : "";

            const deskripsi = aman(String(barang.deskripsi ?? "").trim());

            detailBarang.innerHTML = `
                ${foto}

                <div class="detail-info">

                    <p class="detail-kategori">${aman(barang.kategori)}</p>

                    <h1>${aman(barang.nama_barang)}</h1>

                    <h2 class="detail-harga">${blokHarga(barang, true)}</h2>

                    <p style="margin:0 0 20px 0; display:flex; flex-wrap:wrap; align-items:center; gap:10px;">${infoStok(barang.stok)}<span class="detail-status">${aman(barang.status)}</span></p>

                    <div class="detail-bagian">
                        <h3 style="text-align:left;">Deskripsi Barang</h3>
                        <p class="detail-deskripsi" style="display:block; margin:0; padding:15px; min-height:85px; text-align:left; text-indent:0; white-space:pre-line;">${deskripsi}</p>
                    </div>

                    <div class="detail-penjual" style="display:flex; flex-direction:column; justify-content:center; align-items:flex-start; min-height:67px; text-align:left;">
                        <h3 style="margin:0 0 10px 0; text-align:left;">Informasi Penjual</h3>
                        <p style="margin:0; text-align:left;">Nama Penjual: <strong>${aman(barang.nama)}</strong></p>
                    </div>

                    <div class="detail-tombol">
                        ${tombolChat}
                        ${tombolKeranjang}
                        <a href="../Produk/index.xhtml" class="tombol-ikon" title="Kembali" aria-label="Kembali">${IKON_KEMBALI}</a>
                    </div>

                </div>
            `;
        })
        .catch(error => {
            detailBarang.textContent = "Gagal memuat detail barang.";
            console.log(error);
        });
}

detailBarang.addEventListener("click", function(event) {
    const tombol = event.target.closest(".tombol-keranjang");

    if (!tombol) {
        return;
    }

    event.preventDefault();

    const dataForm = new FormData();
    dataForm.append("id_produk", tombol.dataset.id);

    ambilJSON("../tambah_keranjang.php", {
        method: "POST",
        body: dataForm
    })
    .then(hasil => {
        if (!hasil) return;

        alert(hasil.pesan);
    })
    .catch(error => {
        alert("Gagal menambahkan ke keranjang.");
        console.log(error);
    });
});