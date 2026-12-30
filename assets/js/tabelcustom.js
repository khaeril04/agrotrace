document.addEventListener('DOMContentLoaded', function() {
    // Elemen DOM
    const table = document.getElementById('dataTable');
    const tbody = table.querySelector('tbody');
    const searchInput = document.getElementById('searchInput');
    const rowsPerPageSelect = document.getElementById('rowsPerPage');
    const paginationInfo = document.getElementById('paginationInfo');
    const paginationContainer = document.getElementById('pagination');
    
    // Variabel state
    let currentPage = 1;
    let rowsPerPage = parseInt(rowsPerPageSelect.value);
    let currentSort = { column: null, direction: 'asc' };
    let allRows = Array.from(tbody.querySelectorAll('tr'));
    let filteredRows = allRows;
    
    // Inisialisasi
    updateTable();
    
    // Event Listeners
    searchInput.addEventListener('input', function() {
        currentPage = 1;
        filterRows();
        updateTable();
    });
    
    rowsPerPageSelect.addEventListener('change', function() {
        rowsPerPage = parseInt(this.value);
        currentPage = 1;
        updateTable();
    });
    
    // Sorting
    table.querySelectorAll('th').forEach(header => {
        header.addEventListener('click', function() {
            const column = this.getAttribute('data-column');
            sortTable(column);
        });
    });
    
    // Fungsi Filter
    function filterRows() {
        const searchTerm = searchInput.value.toLowerCase();
        
        if (searchTerm === '') {
            filteredRows = allRows;
        } else {
            filteredRows = allRows.filter(row => {
                const cells = row.querySelectorAll('td');
                for (let cell of cells) {
                    if (cell.textContent.toLowerCase().includes(searchTerm)) {
                        return true;
                    }
                }
                return false;
            });
        }
    }
    
    // Fungsi Sorting
    function sortTable(column) {
        // Reset header sorting sebelumnya
        table.querySelectorAll('th').forEach(header => {
            header.classList.remove('asc', 'desc');
        });
        
        // Tentukan arah sorting
        if (currentSort.column === column) {
            currentSort.direction = currentSort.direction === 'asc' ? 'desc' : 'asc';
        } else {
            currentSort.column = column;
            currentSort.direction = 'asc';
        }
        
        // Tampilkan indikator sorting
        const currentHeader = table.querySelector(`th[data-column="${column}"]`);
        currentHeader.classList.add(currentSort.direction);
        
        // Urutkan baris
        const columnIndex = Array.from(table.querySelectorAll('th')).findIndex(th => th.getAttribute('data-column') === column);
        
        filteredRows.sort((a, b) => {
            const aValue = a.cells[columnIndex].textContent.trim();
            const bValue = b.cells[columnIndex].textContent.trim();
            
            // Coba parsing sebagai angka jika memungkinkan
            const aNum = parseFloat(aValue.replace(/[^\d.-]/g, ''));
            const bNum = parseFloat(bValue.replace(/[^\d.-]/g, ''));
            
            if (!isNaN(aNum) && !isNaN(bNum)) {
                return currentSort.direction === 'asc' ? aNum - bNum : bNum - aNum;
            }
            
            // Sorting sebagai teks
            return currentSort.direction === 'asc' 
                ? aValue.localeCompare(bValue) 
                : bValue.localeCompare(aValue);
        });
        
        currentPage = 1;
        updateTable();
    }
    
    // Fungsi Update Tabel
    function updateTable() {
        // Sembunyikan semua baris
        allRows.forEach(row => row.style.display = 'none');
        
        // Hitung pagination
        const totalRows = filteredRows.length;
        const totalPages = Math.ceil(totalRows / rowsPerPage);
        
        // Batasi currentPage agar tidak melebihi totalPages
        if (currentPage > totalPages) {
            currentPage = Math.max(1, totalPages);
        }
        
        // Tampilkan baris untuk halaman saat ini
        const startIndex = (currentPage - 1) * rowsPerPage;
        const endIndex = startIndex + rowsPerPage;
        const pageRows = filteredRows.slice(startIndex, endIndex);
        
        pageRows.forEach(row => {
            row.style.display = '';
        });
        
        // Update info pagination
        const startRow = totalRows > 0 ? startIndex + 1 : 0;
        const endRow = Math.min(endIndex, totalRows);
        paginationInfo.textContent = `Menampilkan ${startRow} sampai ${endRow} dari ${totalRows} entri`;
        
        // Update kontrol pagination
        updatePagination(totalPages);
    }
    
    // Fungsi Update Pagination
    function updatePagination(totalPages) {
        paginationContainer.innerHTML = '';
        
        if (totalPages <= 1) return;
        
        // Tombol Previous
        const prevButton = document.createElement('button');
        prevButton.textContent = 'Sebelumnya';
        prevButton.disabled = currentPage === 1;
        prevButton.addEventListener('click', () => {
            if (currentPage > 1) {
                currentPage--;
                updateTable();
            }
        });
        paginationContainer.appendChild(prevButton);
        
        // Tombol halaman
        const maxVisiblePages = 5;
        let startPage = Math.max(1, currentPage - Math.floor(maxVisiblePages / 2));
        let endPage = Math.min(totalPages, startPage + maxVisiblePages - 1);
        
        // Sesuaikan startPage jika endPage mencapai batas
        if (endPage - startPage + 1 < maxVisiblePages) {
            startPage = Math.max(1, endPage - maxVisiblePages + 1);
        }
        
        // Tombol halaman pertama jika perlu
        if (startPage > 1) {
            const firstButton = document.createElement('button');
            firstButton.textContent = '1';
            firstButton.addEventListener('click', () => {
                currentPage = 1;
                updateTable();
            });
            paginationContainer.appendChild(firstButton);
            
            if (startPage > 2) {
                const ellipsis = document.createElement('span');
                ellipsis.textContent = '...';
                ellipsis.style.padding = '8px 12px';
                paginationContainer.appendChild(ellipsis);
            }
        }
        
        // Tombol halaman
        for (let i = startPage; i <= endPage; i++) {
            const pageButton = document.createElement('button');
            pageButton.textContent = i;
            if (i === currentPage) {
                pageButton.classList.add('active');
            }
            pageButton.addEventListener('click', () => {
                currentPage = i;
                updateTable();
            });
            paginationContainer.appendChild(pageButton);
        }
        
        // Tombol halaman terakhir jika perlu
        if (endPage < totalPages) {
            if (endPage < totalPages - 1) {
                const ellipsis = document.createElement('span');
                ellipsis.textContent = '...';
                ellipsis.style.padding = '8px 12px';
                paginationContainer.appendChild(ellipsis);
            }
            
            const lastButton = document.createElement('button');
            lastButton.textContent = totalPages;
            lastButton.addEventListener('click', () => {
                currentPage = totalPages;
                updateTable();
            });
            paginationContainer.appendChild(lastButton);
        }
        
        // Tombol Next
        const nextButton = document.createElement('button');
        nextButton.textContent = 'Selanjutnya';
        nextButton.disabled = currentPage === totalPages;
        nextButton.addEventListener('click', () => {
            if (currentPage < totalPages) {
                currentPage++;
                updateTable();
            }
        });
        paginationContainer.appendChild(nextButton);
    }
});