const daftarPermintaan = document.getElementById("daftar-permintaan");
const tombolTab = document.querySelectorAll(".tab-permintaan");
const penandaMasuk = document.getElementById("penanda-masuk");

const TAB_VALID = ["masuk", "saya", "riwayat"];

const PESAN_KOSONG = {
    masuk: "Belum ada permintaan masuk untuk barangmu.",
    saya: "Kamu belum mengajukan permintaan. Pilih barang di halaman Produk lalu ajukan permintaan.",
    riwayat: "Belum ada riwayat permintaan."
};

const PESAN_KONFIRMASI = {
    setujui: "Setujui permintaan ini?",
    tolak: "Tolak permintaan ini?",
    batalkan: "Batalkan permintaan ini?",
    selesai: "Tandai transaksi ini selesai? Stok barang akan berkurang 1."
};

let tabAktif = new URLSearchParams(window.location.search).get("tab");
let nomorMuat = 0;

if (!TAB_VALID.includes(tabAktif)) {
    tabAktif = "masuk";
}

function potong(teks, batas) {
    const bersih = String(teks ?? "").trim();
    return bersih.length > batas ? bersih.slice(0, batas) + "..." : bersih;
}

function labelTanggal(teks) {
    const tanggal = new Date(String(teks ?? "").replace(" ", "T"));

    if (isNaN(tanggal.getTime())) {
        return "";
    }

    return tanggal.toLocaleDateString("id-ID", {
        day: "numeric",
        month: "short",
        year: "numeric"
    });
}

function buatElemen(tag, kelas, teks) {
    const elemen = document.createElement(tag);

    if (kelas) {
        elemen.className = kelas;
    }

    if (teks !== undefined) {
        elemen.textContent = teks;
    }

    return elemen;
}

function buatTombol(label, kelas, aksi, id) {
    const tombol = buatElemen("button", "tombol-aksi " + kelas, label);
    tombol.type = "button";
    tombol.dataset.aksi = aksi;
    tombol.dataset.id = id;
    return tombol;
}

function buatTautan(label, kelas, href) {
    const tautan = buatElemen("a", "tombol-aksi " + kelas, label);
    tautan.href = href;
    return tautan;
}

function buatJudul(item) {
    const judul = buatElemen("p", "permintaan-judul");

    if (item.peran === "penjual") {
        judul.appendChild(buatElemen("strong", "", item.nama_pembeli));
        judul.appendChild(document.createTextNode(" meminta "));
        judul.appendChild(buatElemen("strong", "", item.nama_barang));
    } else {
        judul.appendChild(buatElemen("strong", "", "Permintaanmu: "));
        judul.appendChild(document.createTextNode(item.nama_barang));
    }

    return judul;
}

function buatRincian(item) {
    let teks = "Harga " + rupiah(hargaAkhir(item.harga, item.diskon));

    if (item.peran === "penjual") {
        if (item.pesan) {
            teks += ' · "' + potong(item.pesan, 120) + '"';
        }
    } else if (item.status === "Diajukan") {
        teks += " · menunggu penjual";
    } else {
        teks += " · penjual: " + item.nama_penjual;
    }

    return buatElemen("p", "permintaan-rincian", teks);
}

function buatAksi(item) {
    const aksi = buatElemen("div", "permintaan-aksi");
    const id = item.id_permintaan;
    const lawan = item.peran === "penjual" ? item.id_pembeli : item.id_penjual;

    const linkChat = "../Ruang_Chat/index.php?id=" + encodeURIComponent(lawan)
        + "&produk=" + encodeURIComponent(item.id_produk);

    const linkBarang = "../Detail_Barang/index.xhtml?id=" + encodeURIComponent(item.id_produk);

    if (item.status === "Diajukan" && item.peran === "penjual") {
        aksi.appendChild(buatTombol("Setujui", "utama", "setujui", id));
        aksi.appendChild(buatTombol("Tolak", "garis", "tolak", id));
        aksi.appendChild(buatTautan("Chat", "garis", linkChat));
    } else if (item.status === "Disetujui" && item.peran === "penjual") {
        aksi.appendChild(buatTautan("Buka chat", "garis", linkChat));
        aksi.appendChild(buatTombol("Tandai selesai", "utama", "selesai", id));
        aksi.appendChild(buatTombol("Batalkan", "bahaya", "batalkan", id));
    } else if (item.status === "Diajukan" && item.peran === "pembeli") {
        aksi.appendChild(buatTautan("Buka chat", "garis", linkChat));
        aksi.appendChild(buatTombol("Batalkan", "bahaya", "batalkan", id));
    } else if (item.status === "Disetujui" && item.peran === "pembeli") {
        aksi.appendChild(buatTautan("Buka chat", "garis", linkChat));
        aksi.appendChild(buatTombol("Batalkan", "bahaya", "batalkan", id));
    } else {
        aksi.appendChild(buatTautan("Lihat barang", "garis", linkBarang));
    }

    return aksi;
}

function buatKartu(item) {
    const kartu = buatElemen("div", "permintaan-kartu");
    const isi = buatElemen("div", "permintaan-isi");
    const meta = buatElemen("div", "permintaan-meta");

    meta.appendChild(buatElemen("span", "status-badge status-" + String(item.status).toLowerCase(), item.status));

    const tanggal = labelTanggal(item.tanggal_update);

    if (tanggal) {
        meta.appendChild(buatElemen("span", "permintaan-tanggal", tanggal));
    }

    isi.appendChild(buatJudul(item));
    isi.appendChild(buatRincian(item));
    isi.appendChild(meta);

    kartu.appendChild(isi);
    kartu.appendChild(buatAksi(item));

    return kartu;
}

function perbaruiPenanda(jumlah) {
    const angka = Number(jumlah) || 0;

    penandaMasuk.textContent = angka > 0 ? String(angka) : "";
    penandaMasuk.style.display = angka > 0 ? "inline-block" : "none";
}

function aturTabAktif() {
    tombolTab.forEach(tombol => {
        tombol.className = tombol.dataset.tab === tabAktif
            ? "tab-permintaan aktif"
            : "tab-permintaan";
    });
}

function muatDaftar() {
    nomorMuat += 1;
    const nomorIni = nomorMuat;

    ambilJSON("../permintaan.php?tab=" + encodeURIComponent(tabAktif))
        .then(data => {
            if (!data || nomorIni !== nomorMuat) {
                return;
            }

            daftarPermintaan.textContent = "";

            if (data.status !== "success") {
                daftarPermintaan.textContent = data.pesan || "Gagal mengambil data permintaan.";
                return;
            }

            perbaruiPenanda(data.jumlah_masuk);

            if (data.permintaan.length === 0) {
                daftarPermintaan.appendChild(buatElemen("div", "permintaan-kosong", PESAN_KOSONG[tabAktif]));
                return;
            }

            data.permintaan.forEach(item => {
                daftarPermintaan.appendChild(buatKartu(item));
            });
        })
        .catch(error => {
            daftarPermintaan.textContent = "Gagal memuat permintaan.";
            console.log(error);
        });
}

function kirimAksi(tombol, id, aksi) {
    const dataForm = new FormData();
    dataForm.append("id_permintaan", id);
    dataForm.append("aksi", aksi);

    tombol.disabled = true;

    ambilJSON("../ubah_permintaan.php", {
        method: "POST",
        body: dataForm
    })
    .then(hasil => {
        if (!hasil) return;

        alert(hasil.pesan);
        muatDaftar();
    })
    .catch(error => {
        alert("Gagal memproses permintaan.");
        console.log(error);
        tombol.disabled = false;
    });
}

tombolTab.forEach(tombol => {
    tombol.addEventListener("click", function() {
        tabAktif = tombol.dataset.tab;
        aturTabAktif();
        window.history.replaceState(null, "", "?tab=" + encodeURIComponent(tabAktif));
        muatDaftar();
    });
});

daftarPermintaan.addEventListener("click", function(event) {
    const tombol = event.target.closest("button[data-aksi]");

    if (!tombol) {
        return;
    }

    const aksi = tombol.dataset.aksi;
    const id = tombol.dataset.id;

    if (!confirm(PESAN_KONFIRMASI[aksi])) {
        return;
    }

    kirimAksi(tombol, id, aksi);
});

aturTabAktif();
muatDaftar();