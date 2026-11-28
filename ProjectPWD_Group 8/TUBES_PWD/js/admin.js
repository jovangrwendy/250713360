const tabelPengguna = document.getElementById("tabel-pengguna");
const tabelBarang = document.getElementById("tabel-barang");
const tabelTransaksi = document.getElementById("tabel-transaksi");

function lencana(status) {
    return '<span class="lencana lencana-' + aman(String(status).toLowerCase()) + '">'
        + aman(status) + "</span>";
}

function isiTabel(elemen, kolom, baris, pesanKosong) {
    if (baris.length === 0) {
        elemen.innerHTML = '<p class="kosong">' + pesanKosong + "</p>";
        return;
    }

    const kepala = kolom.map(nama => "<th>" + nama + "</th>").join("");

    elemen.innerHTML = '<div class="gulir"><table><thead><tr>' + kepala
        + "</tr></thead><tbody>" + baris.join("") + "</tbody></table></div>";
}

function muatDashboard() {
    fetch("../admin.php")
        .then(response => {
            if (response.status === 401) {
                window.location.href = "../Login/index.xhtml";
                return null;
            }

            if (response.status === 403) {
                window.location.href = "../Home/index.xhtml";
                return null;
            }

            return response.json();
        })
        .then(data => {
            if (!data) {
                return;
            }

            if (data.status !== "success") {
                alert(data.pesan || "Gagal memuat dashboard.");
                return;
            }

            const barisPengguna = data.pengguna.map(orang => {
                const aksi = '<a href="#" class="aksi-hapus" data-aksi="hapus_user" data-id="'
                    + aman(orang.id) + '" data-nama="' + aman(orang.username) + '">Hapus</a>';

                return "<tr><td>" + aman(orang.username) + "</td><td>" + aman(orang.email)
                    + "</td><td>" + aman(orang.npm || "-") + "</td><td>" + aksi + "</td></tr>";
            });

            const barisBarang = data.barang.map(item => {
                return "<tr><td>" + aman(item.nama_barang) + "</td><td>" + aman(item.penjual)
                    + "</td><td>" + lencana(item.status) + "</td><td>"
                    + '<a href="#" class="aksi-hapus" data-aksi="hapus_barang" data-id="'
                    + aman(item.id_produk) + '" data-nama="' + aman(item.nama_barang)
                    + '">Hapus (melanggar)</a></td></tr>';
            });

            const barisTransaksi = data.transaksi.map(item => {
                return "<tr><td>" + aman(item.nama_barang) + "</td><td>" + aman(item.pembeli)
                    + "</td><td>" + rupiah(item.harga_akhir) + "</td><td>"
                    + lencana(item.status) + "</td></tr>";
            });

            isiTabel(tabelPengguna, ["Username", "Email", "NPM", "Aksi"], barisPengguna, "Belum ada pengguna.");
            isiTabel(tabelBarang, ["Barang", "Penjual", "Status", "Aksi"], barisBarang, "Belum ada barang.");
            isiTabel(tabelTransaksi, ["Barang", "Pembeli", "Harga", "Status"], barisTransaksi, "Belum ada transaksi.");
        })
        .catch(error => {
            tabelPengguna.textContent = "Gagal memuat dashboard.";
            console.log(error);
        });
}

document.addEventListener("click", function(event) {
    const tombol = event.target.closest(".aksi-hapus");

    if (!tombol) {
        return;
    }

    event.preventDefault();

    const aksi = tombol.dataset.aksi;
    const nama = tombol.dataset.nama;

    const konfirmasi = aksi === "hapus_user"
        ? 'Hapus pengguna "' + nama + '" beserta semua barang, chat, dan permintaannya?'
        : 'Hapus barang "' + nama + '" karena melanggar aturan?';

    if (!confirm(konfirmasi)) {
        return;
    }

    const dataForm = new FormData();
    dataForm.append("aksi", aksi);
    dataForm.append("id", tombol.dataset.id);

    ambilJSON("../admin.php", {
        method: "POST",
        body: dataForm
    })
    .then(hasil => {
        if (!hasil) return;

        alert(hasil.pesan);

        if (hasil.status === "success") {
            muatDashboard();
        }
    })
    .catch(error => {
        alert("Gagal memproses penghapusan.");
        console.log(error);
    });
});

muatDashboard();