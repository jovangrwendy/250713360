const dataProfil = document.getElementById("data-profil");

ambilJSON("profil.php")
    .then(data => {
        if (!data) return;

        if (data.status !== "success") {
            dataProfil.textContent = data.pesan;
            return;
        }

        const profil = data.profil;

        const foto = profil.foto
            ? `<img src="../uploads/${encodeURIComponent(profil.foto)}" alt="Foto Profil" />`
            : `<div class="profil-tanpa-foto">Belum ada foto</div>`;

        const tanggal = profil.tanggal_daftar
            ? new Date(String(profil.tanggal_daftar).replace(" ", "T")).toLocaleDateString("id-ID", {
                day: "numeric",
                month: "long",
                year: "numeric"
            })
            : "-";

        dataProfil.innerHTML = `
            <div class="profil-foto">
                ${foto}
            </div>

            <div class="profil-info">
                <p><strong>Nama:</strong> ${aman(profil.nama)}</p>
                <p><strong>Username:</strong> ${aman(profil.username)}</p>
                <p><strong>Email:</strong> ${aman(profil.email)}</p>
                <p><strong>Tanggal Daftar:</strong> ${aman(tanggal)}</p>
            </div>
        `;
    })
    .catch(error => {
        dataProfil.textContent = "Gagal memuat data profil.";
        console.log(error);
    });