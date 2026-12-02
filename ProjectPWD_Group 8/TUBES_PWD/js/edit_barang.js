const formEdit = document.getElementById("form-edit-barang");
const params = new URLSearchParams(window.location.search);
const id = params.get("id");

if (!id || isNaN(Number(id)) || Number(id) <= 0) {
    formEdit.textContent = "ID barang tidak valid.";
} else {
    ambilJSON("edit_barang.php?id=" + encodeURIComponent(id))
        .then(data => {
            if (!data) {
                return;
            }

            if (data.status !== "success") {
                formEdit.textContent = data.pesan || "Gagal mengambil data barang.";
                return;
            }

            const barang = data.barang;

            const foto = barang.foto
                ? `<img src="../uploads/${encodeURIComponent(barang.foto)}" alt="Foto Barang" />`
                : "";

            formEdit.innerHTML = `
                <form id="form-edit" enctype="multipart/form-data">

                    <div class="edit-barang-foto">
                        ${foto}
                    </div>

                    <label>Nama Barang</label>
                    <input type="text" name="nama_barang"
                        value="${aman(barang.nama_barang)}" required="required" />

                    <label>Kategori</label>
                    <select name="kategori" required="required">
                        <option value="Elektronik">Elektronik</option>
                        <option value="Fashion">Fashion</option>
                        <option value="Buku">Buku</option>
                        <option value="Aksesoris">Aksesoris</option>
                    </select>

                    <label>Harga</label>
                    <input type="number" name="harga"
                        value="${Number(barang.harga)}" required="required" />

                    <label>Diskon (%)</label>
                    <input type="number" name="diskon" min="0" max="90"
                        value="${Number(barang.diskon) || 0}" />
                    <p>Isi 0 jika tanpa diskon. Maksimal 90%.</p>

                    <label>Stok</label>
                    <input type="number" name="stok" min="0" max="9999"
                        value="${Number(barang.stok)}" required="required" />

                    <label>Deskripsi</label>
                    <textarea name="deskripsi" required="required">${aman(barang.deskripsi)}</textarea>

                    <label>Status Barang</label>
                    <select name="status">
                        <option value="Tersedia">Tersedia</option>
                        <option value="Terjual">Terjual</option>
                    </select>

                    <label>Ganti Foto (opsional)</label>
                    <input type="file" name="foto" accept="image/jpeg,image/png" />
                    <p>Format JPG atau PNG, maksimal 2 MB.</p>

                    <button type="submit">Simpan Perubahan</button>

                    <p id="pesan-edit"></p>

                </form>
            `;

            const form = document.getElementById("form-edit");
            form.elements["kategori"].value = barang.kategori;
            form.elements["status"].value = barang.status;

            form.addEventListener("submit", function(event) {
                event.preventDefault();

                const dataForm = new FormData(form);

                ambilJSON("edit_barang.php?id=" + encodeURIComponent(id), {
                    method: "POST",
                    body: dataForm
                })
                .then(hasil => {
                    if (!hasil) return;

                    document.getElementById("pesan-edit").textContent = hasil.pesan;

                    if (hasil.status === "success") {
                        setTimeout(() => {
                            window.location.href = "../Barang_Saya/index.xhtml";
                        }, 1000);
                    }
                })
                .catch(error => {
                    document.getElementById("pesan-edit").textContent =
                        "Gagal menyimpan perubahan.";
                    console.log(error);
                });
            });
        })
        .catch(error => {
            formEdit.textContent = "Gagal memuat data barang.";
            console.log(error);
        });
}