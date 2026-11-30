document.addEventListener("DOMContentLoaded", function () {
    const searchInput = document.getElementById("searchInput");
    const searchForm = document.getElementById("searchForm");
    const tableBody = document.querySelector("table tbody");

    if (!searchInput || !tableBody) {
        return;
    }

    const rows = Array.from(tableBody.querySelectorAll("tr"));

    // Membuat baris pesan jika hasil pencarian di halaman aktif kosong
    let emptyRow = document.getElementById("emptySearchRow");
    if (!emptyRow) {
        emptyRow = document.createElement("tr");
        emptyRow.id = "emptySearchRow";
        emptyRow.style.display = "none";
        emptyRow.innerHTML = '<td colspan="6">Barang tidak ditemukan pada halaman ini. Tekan Enter atau tombol cari untuk mencari di seluruh database.</td>';
        tableBody.appendChild(emptyRow);
    }

    // Live search pada tabel yang sedang tampil
    searchInput.addEventListener("input", function () {
        const keyword = searchInput.value.trim().toLowerCase();
        let visibleCount = 0;

        rows.forEach(function (row) {
            // Lewati baris pesan kosong bawaan PHP
            if (row.querySelector('td[colspan="6"]')) {
                return;
            }

            const kode = (row.cells[0] ? row.cells[0].textContent : "").toLowerCase();
            const nama = (row.cells[1] ? row.cells[1].textContent : "").toLowerCase();

            if (keyword === "" || kode.includes(keyword) || nama.includes(keyword)) {
                row.style.display = "";
                visibleCount++;
            } else {
                row.style.display = "none";
            }
        });

        if (keyword !== "" && visibleCount === 0) {
            emptyRow.style.display = "";
        } else {
            emptyRow.style.display = "none";
        }
    });

    // Jika tombol clear (x) pada input search diklik dan sebelumnya ada parameter ?search=
    searchInput.addEventListener("search", function () {
        if (searchInput.value.trim() === "" && window.location.search.includes("search=")) {
            if (searchForm) {
                searchForm.submit();
            }
        }
    });
});
