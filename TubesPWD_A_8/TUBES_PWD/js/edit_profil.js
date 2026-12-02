function aman(teks) {
    return String(teks ?? "").replace(/[&<>"']/g, karakter => ({
        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        '"': "&quot;",
        "'": "&#039;"
    })[karakter]);
}

const formEditProfil = document.getElementById("form-edit-profil");

fetch("edit_profil.php")
    .then(response => {
        if (response.status === 401) {
            window.location.href = "../Login/index.xhtml";
            return null;
        }

        return response.json();
    })
    .then(data => {
        if (!data) return;

        if (data.status !== "success") {
            formEditProfil.textContent = "Gagal mengambil data profil.";
            return;
        }

        const profil = data.profil;

        const foto = profil.foto
            ? `<img src="../uploads/${encodeURIComponent(profil.foto)}" alt="Foto Profil" />`
            : "";

        formEditProfil.innerHTML = `
            <form id="form-profil" enctype="multipart/form-data">
                <div class="edit-profil-foto">
                    ${foto}
                </div>

                <label>Nama</label>
                <input type="text" name="nama" value="${aman(profil.nama)}" required="required" />

                <label>Username</label>
                <input type="text" name="username" value="${aman(profil.username)}" required="required" />

                <label>Email</label>
                <input type="email" name="email" value="${aman(profil.email)}" required="required" />

                <label>Foto Profil</label>
                <input type="file" name="foto" accept="image/jpeg,image/png" />

                <p class="edit-profil-keterangan">Format JPG atau PNG, maksimal 2 MB.</p>

                <button type="submit">Simpan Perubahan</button>
                <p id="pesan-edit-profil"></p>
            </form>
        `;

        const form = document.getElementById("form-profil");

        form.addEventListener("submit", function(event) {
            event.preventDefault();

            const dataForm = new FormData(form);

            fetch("edit_profil.php", {
                method: "POST",
                body: dataForm
            })
            .then(response => response.json())
            .then(hasil => {
                const pesan = document.getElementById("pesan-edit-profil");
                pesan.textContent = hasil.pesan;

                if (hasil.status === "success") {
                    setTimeout(() => {
                        window.location.href = "../Profil/index.xhtml";
                    }, 1000);
                }
            })
            .catch(error => {
                document.getElementById("pesan-edit-profil").textContent =
                    "Gagal menyimpan perubahan.";
                console.log(error);
            });
        });
    })
    .catch(error => {
        formEditProfil.textContent = "Gagal memuat data profil.";
        console.log(error);
    });
