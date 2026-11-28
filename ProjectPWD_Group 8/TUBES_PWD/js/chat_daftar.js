const daftarChat = document.getElementById("daftar-chat");

fetch("../chat.php")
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

        daftarChat.textContent = "";

        if (data.status !== "success") {
            daftarChat.textContent = "Gagal mengambil data percakapan.";
            return;
        }

        if (data.chat.length === 0) {
            const kosong = document.createElement("div");
            kosong.className = "chat-kosong";
            kosong.textContent = "Belum ada pesan. Mulai percakapan dengan penjual untuk bertanya tentang barang!";
            daftarChat.appendChild(kosong);
            return;
        }

        data.chat.forEach(orang => {
            const item = document.createElement("a");
            item.className = "chat-item";
            item.href = "../Ruang_Chat/index.php?id="
                + encodeURIComponent(orang.id)
                + "&produk="
                + encodeURIComponent(orang.id_produk);

            const avatar = document.createElement("div");
            avatar.className = "chat-avatar";

            if (orang.foto) {
                const img = document.createElement("img");
                img.src = "../uploads/" + encodeURIComponent(orang.foto);
                img.alt = "Foto " + orang.nama;
                avatar.appendChild(img);
            } else {
                avatar.textContent = String(orang.nama || "?").charAt(0).toUpperCase();
            }

            const isi = document.createElement("div");
            isi.className = "chat-isi";

            const nama = document.createElement("p");
            nama.className = "chat-nama";
            nama.textContent = orang.nama;

            const barang = document.createElement("p");
            barang.className = "chat-barang";
            barang.textContent = orang.nama_barang;

            const pratinjau = document.createElement("p");
            pratinjau.className = "chat-pratinjau";
            pratinjau.textContent = orang.pratinjau
                ? (orang.dari_saya ? "Kamu: " : "") + orang.pratinjau
                : "Buka percakapan";

            isi.appendChild(nama);
            isi.appendChild(barang);
            isi.appendChild(pratinjau);

            const waktu = document.createElement("span");
            waktu.className = "chat-waktu";
            waktu.textContent = orang.waktu || "";

            item.appendChild(avatar);
            item.appendChild(isi);
            item.appendChild(waktu);

            daftarChat.appendChild(item);
        });
    })
    .catch(error => {
        daftarChat.textContent = "Gagal memuat percakapan.";
        console.log(error);
    });