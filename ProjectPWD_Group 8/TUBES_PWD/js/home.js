fetch("home.php")
    .then(response => {
        if (response.status === 401) {
            window.location.href = "../Login/index.xhtml";
            return null;
        }

        return response.json();
    })
    .then(data => {
        if (data && data.status === "success") {
            document.getElementById("nama-hero").textContent = data.nama;
        }
    })
    .catch(error => {
        console.log("Gagal mengambil data pengguna:", error);
    });
