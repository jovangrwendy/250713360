const ruangPesan = document.getElementById("ruangPesan");
 
if (ruangPesan) {
    ruangPesan.scrollTop = ruangPesan.scrollHeight;
}
 
const inputLampiran = document.getElementById("lampiran");
const pratinjau = document.getElementById("pratinjau-lampiran");
const formChat = document.querySelector(".form-chat");
 
const BATAS_FOTO = 5 * 1024 * 1024;
const BATAS_VIDEO = 20 * 1024 * 1024;
 
function hapusLampiran() {
    inputLampiran.value = "";
    pratinjau.textContent = "";
    pratinjau.className = "pratinjau-lampiran";
}
 
if (inputLampiran && pratinjau && formChat) {
    inputLampiran.addEventListener("change", function() {
        const file = inputLampiran.files[0];
 
        if (!file) {
            hapusLampiran();
            return;
        }
 
        const video = file.type.indexOf("video/") === 0;
 
        if (file.size > (video ? BATAS_VIDEO : BATAS_FOTO)) {
            alert(video
                ? "Ukuran video maksimal 20 MB."
                : "Ukuran foto maksimal 5 MB.");
            hapusLampiran();
            return;
        }
 
        const nama = document.createElement("span");
        nama.className = "nama-lampiran";
        nama.textContent = (video ? "Video: " : "Foto: ") + file.name;
 
        const batal = document.createElement("span");
        batal.className = "batal-lampiran";
        batal.title = "Batalkan lampiran";
        batal.textContent = "\u00d7";
        batal.addEventListener("click", hapusLampiran);
 
        pratinjau.textContent = "";
        pratinjau.appendChild(nama);
        pratinjau.appendChild(batal);
        pratinjau.className = "pratinjau-lampiran tampil";
    });
 
    formChat.addEventListener("submit", function(event) {
        const teks = formChat.elements["isi_pesan"].value.trim();
 
        if (teks === "" && inputLampiran.files.length === 0) {
            event.preventDefault();
        }
    });
}
 