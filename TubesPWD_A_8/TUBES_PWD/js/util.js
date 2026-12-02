function aman(teks) {
    return String(teks ?? "").replace(/[&<>"']/g, karakter => ({
        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        '"': "&quot;",
        "'": "&#039;"
    })[karakter]);
}

function ambilJSON(url, opsi) {
    return fetch(url, opsi).then(response => {
        if (response.status === 401) {
            window.location.href = "../Login/index.xhtml";
            return null;
        }

        return response.json();
    });
}

// ---- Harga, diskon, dan stok ----
function hargaAkhir(harga, diskon) {
    const d = Math.min(Math.max(Number(diskon) || 0, 0), 90);
    return Math.round(Number(harga) * (100 - d) / 100);
}

function rupiah(angka) {
    return "Rp" + Number(angka).toLocaleString("id-ID");
}

// "Rp" kecil + angka besar, contoh: Rp319.000
function angkaHarga(angka) {
    return '<small class="rp">Rp</small>' + Number(angka).toLocaleString("id-ID");
}

// Ikon voucher kecil 
const IKON_VOUCHER = '<svg xmlns="http://www.w3.org/2000/svg" class="ikon-voucher" '
    + 'viewBox="0 0 26 18" width="24" height="17">'
    + '<rect x="1" y="1" width="20" height="14" rx="3" fill="none" stroke="currentColor" stroke-width="2"/>'
    + '<path d="M8 2v12" stroke="currentColor" stroke-width="2" stroke-dasharray="2 2"/>'
    + '<circle cx="20" cy="13" r="5" fill="currentColor"/>'
    + '<path d="M17.8 13l1.6 1.6 2.9-3.2" fill="none" stroke="white" stroke-width="1.5" '
    + 'stroke-linecap="round" stroke-linejoin="round"/>'
    + '</svg>';

// Badge "-13%" di pojok kanan atas foto 
function badgeDiskon(diskon) {
    const d = Number(diskon) || 0;
    return d > 0 ? '<span class="badge-diskon">-' + d + '%</span>' : "";
}

// Harga akhir (merah) + ikon voucher + harga asli dicoret.
function blokHarga(barang, sertaBadge) {
    const d = Number(barang.diskon) || 0;

    if (d <= 0) {
        return '<span class="harga-akhir">' + angkaHarga(barang.harga) + '</span>';
    }

    return '<span class="harga-akhir harga-diskon">' + angkaHarga(hargaAkhir(barang.harga, d)) + '</span>'
        + IKON_VOUCHER
        + ' <span class="harga-coret">' + rupiah(barang.harga) + '</span>'
        + (sertaBadge ? ' <span class="badge-diskon badge-diskon-inline">-' + d + '%</span>' : "");
}

function infoStok(stok) {
    const n = Number(stok) || 0;

    if (n <= 0) {
        return '<span class="stok-info stok-habis">Stok habis</span>';
    }

    if (n <= 5) {
        return '<span class="stok-info stok-sedikit">Sisa ' + n + '</span>';
    }

    return '<span class="stok-info">Stok: ' + n + '</span>';
}