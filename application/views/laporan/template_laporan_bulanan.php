<?php
if (is_logged_in()):
?>
    <style>
        /* Laporan Pengajuan — selaras tema AgroTrace */
        .container { max-width: none !important; width: 100%; padding: 0; margin: 0; background: transparent; box-shadow: none; border-radius: 0; }
        .filter-box { background: var(--paper); border: 1px solid var(--line); border-radius: 18px; box-shadow: var(--shadow-sm); padding: 20px 22px; margin-bottom: 16px; }
        .filter-header { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; margin-bottom: 12px; padding-bottom: 12px; border-bottom: 1px solid var(--line); }
        .filter-title { font-size: 16px; font-weight: 800; color: var(--brown-900); display: flex; align-items: center; gap: 8px; }
        .filter-title .fa { color: var(--green-600); }
        .filter-box .badge.bg-dinas { background: var(--green-50) !important; color: var(--green-900) !important; border: 1px solid var(--green-200) !important; font-size: 11px; padding: 5px 10px; }
        .laporan-options { display: inline-flex; gap: 5px; padding: 4px; background: var(--paper-2); border: 1px solid var(--line); border-radius: 13px; margin-bottom: 14px; flex-wrap: wrap; }
        .laporan-option-btn { border: 0; background: transparent; color: var(--muted); font-family: var(--font-sans); font-size: 12px; font-weight: 700; padding: 7px 14px; border-radius: 10px; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; transition: background 0.2s, color 0.2s; }
        .laporan-option-btn:hover:not(.active) { background: #fff; color: var(--green-900); }
        .laporan-option-btn.active { background: var(--green-700); color: #fff; box-shadow: 0 8px 16px -10px rgba(47, 111, 75, 0.6); }
        #laporanForm.grid-6 { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 12px; align-items: end; margin: 0; }
        #laporanForm .periode-container { min-width: 0; }
        #laporanForm .form-label { display: block; margin-bottom: 5px; }
        .form-select { display: block; width: 100%; min-height: 40px; padding: 8px 12px; font-family: var(--font-sans); font-size: 13px; font-weight: 500; line-height: 1.5; color: var(--brown-900); background: #fff; border: 1px solid var(--line-strong); border-radius: 11px; transition: border-color 0.2s, box-shadow 0.2s; }
        .form-select:focus { outline: 0; border-color: var(--green-600); box-shadow: 0 0 0 3px rgba(58, 133, 91, 0.14); }
        .harian-mode #tahun-container, .tahunan-mode #bulanan-container, .tahunan-mode #harian-container { display: none !important; }
        #laporanForm > .action-buttons-container { grid-column: 1 / -1; margin-top: 4px !important; }
        .grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
        .grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
        .grid-4 { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; }
        .grid-3.action-buttons-container { display: block; }
        .action-buttons-container .action-buttons { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
        .alert-info { display: block; padding: 13px 16px; border-radius: 14px; background: var(--green-50); border: 1px solid var(--green-200); color: var(--green-900); font-size: 12.5px; margin-bottom: 14px; line-height: 1.6; }
        .alert-info .grid-2 { align-items: center; }
        .alert-info .text-right { text-align: right; }
        .alert-info small { color: var(--green-800); opacity: 0.85; }
        .alert-info .badge { white-space: nowrap; }
        .alert-info .badge.bg-status { background: var(--blue-50) !important; color: var(--blue-900) !important; border: 1px solid var(--blue-line) !important; }
        .alert-info .badge.bg-dinas { background: #fff !important; color: var(--green-900) !important; border: 1px solid var(--green-200) !important; }
        .alert-info .badge.bg-ndinas { background: var(--yellow-50) !important; color: var(--yellow-800) !important; border: 1px solid var(--yellow-line) !important; }
        .alert-info .badge.bg-keduanya { background: var(--blue-50) !important; color: var(--blue-900) !important; border: 1px solid var(--blue-line) !important; }
        .alert-info .badge.bg-success { background: #fff !important; color: var(--green-900) !important; border: 1px solid var(--green-200) !important; }
        .table-container-full { background: var(--paper); border: 1px solid var(--line); border-radius: 18px; box-shadow: var(--shadow-sm); overflow-x: auto; margin-bottom: 14px; }
        .table-simple { width: 100%; border-collapse: collapse; table-layout: fixed; min-width: 980px; margin: 0; }
        .table-simple thead th { background: #eef0f2; color: #5b6470; font-size: 9.5px; font-weight: 700; letter-spacing: 0.04em; text-transform: uppercase; padding: 7px 6px; border-bottom: 1px solid #d8dde3; text-align: left; white-space: normal; line-height: 1.2; }
        .table-simple td { padding: 6px; border-top: 1px solid var(--line); font-size: 10.5px; line-height: 1.4; vertical-align: middle; color: var(--ink); overflow-wrap: anywhere; }
        .table-simple td.nm { white-space: nowrap; font-size: 9px; overflow: hidden; text-overflow: ellipsis; }
        .table-simple tbody tr:hover { background: #fbfaf7; }
        .table-simple tbody tr:last-child td { border-bottom: 0; }
        .table-simple .badge { display: inline-block; white-space: nowrap; padding: 3px 7px; border-radius: 999px; font-size: 9.5px; font-weight: 700; line-height: 1.3; }
        .table-simple .badge.bg-dinas { background: var(--green-50) !important; color: var(--green-900) !important; border: 1px solid var(--green-200); }
        .table-simple .badge.bg-ndinas { background: var(--yellow-50) !important; color: var(--yellow-800) !important; border: 1px solid var(--yellow-line); }
        .table-simple .badge.bg-keduanya { background: var(--blue-50) !important; color: var(--blue-900) !important; border: 1px solid var(--blue-line); }
        .table-simple .badge.bg-status { background: var(--blue-50) !important; color: var(--blue-900) !important; border: 1px solid var(--blue-line); }
        .table-simple .badge.bg-success { background: var(--green-50) !important; color: var(--green-900) !important; border: 1px solid var(--green-200); }
        .table-simple .badge.bg-danger { background: var(--danger-bg) !important; color: var(--danger-dark) !important; border: 1px solid var(--danger-line); }
        .pagination-wrapper { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; padding: 12px 16px; background: var(--paper); border: 1px solid var(--line); border-radius: 14px; box-shadow: var(--shadow-xs); margin-bottom: 8px; }
        .pagination-info { font-size: 11.5px; color: var(--muted); }
        .pagination-manual { display: flex; list-style: none; padding: 0; margin: 0; gap: 4px; flex-wrap: wrap; }
        .page-link-manual { display: inline-grid; place-items: center; min-width: 32px; height: 32px; padding: 0 10px; border-radius: 9px; border: 1px solid var(--line); background: var(--paper); color: var(--brown-800); font-size: 12px; font-weight: 700; text-decoration: none; }
        .page-link-manual:hover { background: var(--green-50); border-color: var(--green-200); color: var(--green-900); }
        .page-item-manual.active .page-link-manual { background: var(--green-700); border-color: var(--green-700); color: #fff; }
        .page-item-manual.disabled .page-link-manual { opacity: 0.45; pointer-events: none; }
        .alert-warning { display: block; padding: 20px; border-radius: 14px; background: var(--yellow-50); border: 1px solid var(--yellow-line); color: var(--yellow-800); font-size: 12.5px; font-weight: 600; text-align: center; margin-bottom: 14px; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        .me-1 { margin-right: 4px; }
        .me-2 { margin-right: 8px; }
        @media (max-width: 1100px) {
            #laporanForm.grid-6 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .grid-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 680px) {
            #laporanForm.grid-6 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .grid-2, .grid-3, .grid-4 { grid-template-columns: minmax(0, 1fr); }
            .alert-info .text-right { text-align: left; }
            .pagination-wrapper { flex-direction: column; align-items: stretch; }
            .filter-box { padding: 16px 14px; }
        }
    </style>
    <script>
        // Variabel global untuk menyimpan jenis laporan aktif
        let currentLaporanType = '<?php echo isset($jenis_laporan) ? $jenis_laporan : "bulanan"; ?>';
        let currentFormAction = '';

        // Fungsi untuk mengubah action form berdasarkan jenis laporan
        function updateFormAction(type) {
            const form = document.getElementById('laporanForm');

            switch (type) {
                case 'harian':
                    currentFormAction = "<?php echo site_url('Laporan/harian'); ?>";
                    break;
                case 'bulanan':
                    currentFormAction = "<?php echo site_url('Laporan/bulanan'); ?>";
                    break;
                case 'tahunan':
                    currentFormAction = "<?php echo site_url('Laporan/tahunan'); ?>";
                    break;
            }

            if (form) {
                form.action = currentFormAction;
            }
        }

        // Fungsi untuk mengganti jenis laporan
        function changeLaporanType(type, event) {
            if (event) event.preventDefault();

            // Update variabel global
            currentLaporanType = type;

            // Update active button
            document.querySelectorAll('.laporan-option-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            event.target.classList.add('active');

            // Sembunyikan semua kontainer periode
            document.querySelectorAll('.periode-container').forEach(container => {
                container.style.display = 'none';
            });

            // Tampilkan kontainer periode yang sesuai
            const targetContainer = document.getElementById(`${type}-container`);
            if (targetContainer) {
                targetContainer.style.display = 'block';
            }

            // Update mode grid berdasarkan jenis laporan
            const form = document.getElementById('laporanForm');
            form.classList.remove('harian-mode', 'bulanan-mode', 'tahunan-mode');
            form.classList.add(`${type}-mode`);

            // Update action form tanpa refresh
            updateFormAction(type);

            // Hapus parameter page saat ganti jenis laporan
            const url = new URL(window.location.href);
            url.searchParams.delete('page');
            history.replaceState(null, '', url.toString());

            // Reset ke halaman 1
            resetPage();
        }

        // Fungsi untuk set tanggal hari ini
        function setToday() {
            const today = new Date().toISOString().split('T')[0];
            document.getElementById('tanggal').value = today;
        }

        // Fungsi untuk submit form
        function submitFilter() {
            const form = document.getElementById('laporanForm');

            // Pastikan action form sudah sesuai
            if (!form.action || currentFormAction === '') {
                updateFormAction(currentLaporanType);
            }

            // Hapus parameter page saat filter baru
            resetPage();

            // Submit form normal
            return true;
        }

        // Fungsi untuk reset halaman ke 1
        function resetPage() {
            const form = document.getElementById('laporanForm');
            const pageInput = form.querySelector('input[name="page"]');
            if (pageInput) {
                pageInput.remove();
            }

            // Tambahkan input hidden untuk page 1
            const newPageInput = document.createElement('input');
            newPageInput.type = 'hidden';
            newPageInput.name = 'page';
            newPageInput.value = '1';
            form.appendChild(newPageInput);
        }

        function cetakPDF() {
            const form = document.getElementById('laporanForm');
            const formData = new FormData(form);
            const params = new URLSearchParams();

            // HAPUS parameter pagination
            for (const [key, value] of formData.entries()) {
                if (value && key !== 'page' && key !== 'per_page') {
                    params.append(key, value);
                }
            }

            params.append('cetak', '1');

            // Hapus page dan per_page
            params.delete('page');
            params.delete('per_page');

            const formAction = document.getElementById('laporanForm').action;
            window.open(formAction + '?' + params.toString(), '_blank');
        }

        // Fungsi untuk reset filter
        function resetFilter() {
            // Hapus semua parameter dari form
            const form = document.getElementById('laporanForm');

            // Reset form
            form.reset();

            // Reset tanggal ke hari ini untuk tab harian
            if (currentLaporanType === 'harian') {
                const today = new Date().toISOString().split('T')[0];
                const tanggalInput = document.getElementById('tanggal');
                if (tanggalInput) {
                    tanggalInput.value = today;
                }
            }

            // Reset bulan ke bulan sekarang untuk tab bulanan
            if (currentLaporanType === 'bulanan') {
                const currentMonth = new Date().getMonth() + 1;
                const monthInput = document.getElementById('bulan');
                if (monthInput) {
                    monthInput.value = currentMonth.toString().padStart(2, '0');
                }
            }

            // Reset tahun ke tahun sekarang
            const currentYear = new Date().getFullYear();
            const yearInput = document.getElementById('tahun');
            if (yearInput) {
                yearInput.value = currentYear;
            }

            // Reset action form
            updateFormAction(currentLaporanType);

            // Reset ke halaman 1
            resetPage();

            // Submit form
            form.submit();
        }

        // Fungsi untuk mengubah jumlah item per halaman
        function changePerPage() {
            const perPage = document.getElementById('perPageSelect').value;
            const form = document.getElementById('laporanForm');

            // Tambahkan parameter per_page ke form
            const perPageInput = form.querySelector('input[name="per_page"]');
            if (perPageInput) {
                perPageInput.value = perPage;
            } else {
                const newPerPageInput = document.createElement('input');
                newPerPageInput.type = 'hidden';
                newPerPageInput.name = 'per_page';
                newPerPageInput.value = perPage;
                form.appendChild(newPerPageInput);
            }

            // Reset ke halaman 1
            resetPage();

            // Submit form
            form.submit();
        }

        // Fungsi untuk load halaman tertentu
        function loadPage(page) {
            const form = document.getElementById('laporanForm');

            // Hapus input page sebelumnya jika ada
            const existingPageInput = form.querySelector('input[name="page"]');
            if (existingPageInput) {
                existingPageInput.remove();
            }

            // Tambahkan input page baru
            const pageInput = document.createElement('input');
            pageInput.type = 'hidden';
            pageInput.name = 'page';
            pageInput.value = page;
            form.appendChild(pageInput);

            // Submit form
            form.submit();
        }

        // Inisialisasi saat halaman dimuat
        document.addEventListener('DOMContentLoaded', function() {
            // Set action form berdasarkan jenis laporan yang aktif
            const activeBtn = document.querySelector('.laporan-option-btn.active');
            if (activeBtn) {
                const activeType = activeBtn.getAttribute('data-type');
                updateFormAction(activeType);

                // Set mode grid berdasarkan jenis laporan
                const form = document.getElementById('laporanForm');
                form.classList.remove('harian-mode', 'bulanan-mode', 'tahunan-mode');
                form.classList.add(`${activeType}-mode`);
            } else {
                // Default ke bulanan
                updateFormAction('bulanan');
                const form = document.getElementById('laporanForm');
                form.classList.add('bulanan-mode');
            }

            // Set nilai dropdown per page
            const urlParams = new URLSearchParams(window.location.search);
            const urlPerPage = urlParams.get('per_page');
            if (urlPerPage) {
                const perPageSelect = document.getElementById('perPageSelect');
                if (perPageSelect) {
                    perPageSelect.value = urlPerPage;
                }
            }

            // Tambahkan input hidden untuk per_page jika belum ada
            const form = document.getElementById('laporanForm');
            if (!form.querySelector('input[name="per_page"]')) {
                const perPageInput = document.createElement('input');
                perPageInput.type = 'hidden';
                perPageInput.name = 'per_page';
                perPageInput.value = urlPerPage || '10';
                form.appendChild(perPageInput);
            }

            // Tambahkan event listener untuk perubahan tahun
            const tahunSelect = document.getElementById('tahun');
            if (tahunSelect) {
                tahunSelect.addEventListener('change', function() {
                    // Reset page saat ganti tahun
                    resetPage();

                    // Update URL parameter tanpa refresh
                    const url = new URL(window.location.href);
                    url.searchParams.set('tahun', this.value);
                    history.replaceState(null, '', url.toString());
                });
            }
        });
    </script>

    <div class="container">
        <!-- Filter Box -->
        <div class="filter-box">
            <div class="filter-header">
                <div class="filter-title">
                    <i class="fa fa-filter"></i>Filter Laporan
                </div>
                <div>
                    <span class="badge bg-dinas">
                        <i class="fa fa-calendar me-1"></i>
                        <?php
                        if (isset($jenis_laporan) && $jenis_laporan == 'harian' && isset($tanggal)) {
                            echo date('d F Y', strtotime($tanggal));
                        } elseif (isset($jenis_laporan) && $jenis_laporan == 'bulanan' && isset($nama_bulan)) {
                            echo $nama_bulan . ' ' . $tahun;
                        } elseif (isset($jenis_laporan) && $jenis_laporan == 'tahunan') {
                            echo 'Tahun ' . $tahun;
                        } else {
                            echo 'Pilih Periode';
                        }
                        ?>
                    </span>
                    <?php if (!empty($is_scoped)): ?>
                    <span class="badge bg-keduanya" title="Data hanya mencakup kegiatan yang Anda pegang">
                        Cakupan: kegiatan yang dipegang (<?php echo (int) (isset($held_count) ? $held_count : 0); ?>)
                    </span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Opsi Jenis Laporan -->
            <div class="laporan-options">
                <button type="button" class="laporan-option-btn <?php echo (isset($jenis_laporan) && $jenis_laporan == 'harian') ? 'active' : ''; ?>"
                    data-type="harian" onclick="changeLaporanType('harian', event)">
                    <i class="fa fa-calendar"></i> Harian
                </button>
                <button type="button" class="laporan-option-btn <?php echo (isset($jenis_laporan) && $jenis_laporan == 'bulanan') ? 'active' : ''; ?>"
                    data-type="bulanan" onclick="changeLaporanType('bulanan', event)">
                    <i class="fa fa-calendar"></i> Bulanan
                </button>
                <button type="button" class="laporan-option-btn <?php echo (isset($jenis_laporan) && $jenis_laporan == 'tahunan') ? 'active' : ''; ?>"
                    data-type="tahunan" onclick="changeLaporanType('tahunan', event)">
                    <i class="fa fa-calendar"></i> Tahunan
                </button>
            </div>

            <!-- Form Tunggal -->
            <form method="get" class="grid-6" id="laporanForm" onsubmit="return submitFilter();">
                <!-- Container untuk Harian -->
                <div id="harian-container" class="periode-container" style="display: <?php echo (isset($jenis_laporan) && $jenis_laporan == 'harian') ? 'block' : 'none'; ?>;">
                    <div>
                        <label class="form-label">Tanggal</label>
                        <div style="display: flex; gap: 10px;">
                            <input type="date" name="tanggal" id="tanggal" class="form-select"
                                value="<?php echo isset($tanggal) ? $tanggal : date('Y-m-d'); ?>">
                            <button type="button" class="btn btn-primary" onclick="setToday()" style="white-space: nowrap;">
                                <i class="fa fa-calendar"></i> Hari Ini
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Container untuk Bulanan -->
                <div id="bulanan-container" class="periode-container" style="display: <?php echo (isset($jenis_laporan) && $jenis_laporan == 'bulanan') ? 'block' : 'none'; ?>;">
                    <div>
                        <label class="form-label">Bulan</label>
                        <select name="bulan" id="bulan" class="form-select">
                            <?php for ($i = 1; $i <= 12; $i++):
                                $selected = (isset($bulan) && $i == $bulan) ? 'selected' : '';
                                $nama_bulan_option = date('F', mktime(0, 0, 0, $i, 1));
                            ?>
                                <option value="<?php echo sprintf('%02d', $i); ?>" <?php echo $selected; ?>>
                                    <?php echo $nama_bulan_option; ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>

                <!-- Container untuk Tahun (selalu muncul) -->
                <div id="tahun-container">
                    <label class="form-label">Tahun</label>
                    <select name="tahun" id="tahun" class="form-select">
                        <?php for ($i = date('Y') - 2; $i <= date('Y') + 2; $i++):
                            $selected = (isset($tahun) && $i == $tahun) ? 'selected' : '';
                        ?>
                            <option value="<?php echo $i; ?>" <?php echo $selected; ?>>
                                <?php echo $i; ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>

                <!-- Filter Jenis -->
                <div>
                    <label class="form-label">Jenis Surat</label>
                    <select name="jenis" class="form-select">
                        <option value="">Semua Jenis</option>
                        <option value="Dinas" <?php echo (isset($filter_jenis) && $filter_jenis == 'Dinas') ? 'selected' : ''; ?>>Perjalanan Dinas</option>
                        <option value="NDinas" <?php echo (isset($filter_jenis) && $filter_jenis == 'NDinas') ? 'selected' : ''; ?>>Belanja Barang</option>
                        <option value="Keduanya" <?php echo (isset($filter_jenis) && $filter_jenis == 'Keduanya') ? 'selected' : ''; ?>>Keduanya</option>
                    </select>
                </div>

                <!-- Filter Status -->
                <div>
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="">Semua Status</option>
                        <option value="Diterima Dikeuangan" <?php echo (isset($filter_status) && $filter_status == 'Diterima Dikeuangan') ? 'selected' : ''; ?>>Diterima</option>
                        <option value="Diproses Dikeuangan" <?php echo (isset($filter_status) && $filter_status == 'Diproses Dikeuangan') ? 'selected' : ''; ?>>Diproses</option>
                        <option value="Terbit SPBY" <?php echo (isset($filter_status) && $filter_status == 'Terbit SPBY') ? 'selected' : ''; ?>>SPBY Terbit</option>
                        <option value="Validasi PPK" <?php echo (isset($filter_status) && $filter_status == 'Validasi PPK') ? 'selected' : ''; ?>>Validasi PPK</option>
                        <option value="Cetak Kwitansi" <?php echo (isset($filter_status) && $filter_status == 'Cetak Kwitansi') ? 'selected' : ''; ?>>Kwitansi</option>
                        <option value="Proses Pencairan" <?php echo (isset($filter_status) && $filter_status == 'Proses Pencairan') ? 'selected' : ''; ?>>Pencairan</option>
                        <option value="Dana Sudah Ada" <?php echo (isset($filter_status) && $filter_status == 'Dana Sudah Ada') ? 'selected' : ''; ?>>Dana Sudah Ada</option>
                        <option value="Selesai" <?php echo (isset($filter_status) && $filter_status == 'Selesai') ? 'selected' : ''; ?>>Selesai</option>
                    </select>
                </div>

                <?php if (empty($is_scoped)): ?>
                <!-- Filter User PJ -->
                <div>
                    <label class="form-label">Penanggung Jawab</label>
                    <select name="pj" class="form-select">
                        <option value="">Semua PJ</option>
                        <?php foreach ((isset($users_pj) ? $users_pj : []) as $user): ?>
                                <option value="<?php echo $user['id']; ?>"
                                    <?php echo (isset($filter_pj) && $filter_pj == $user['id']) ? 'selected' : ''; ?>>
                                    <?php echo $user['nama']; ?>
                                </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Filter User PUMK -->
                <div>
                    <label class="form-label">PUMK</label>
                    <select name="pumk" class="form-select">
                        <option value="">Semua PUMK</option>
                        <?php foreach ((isset($users_pumk) ? $users_pumk : []) as $user): ?>
                                <option value="<?php echo $user['id']; ?>"
                                    <?php echo (isset($filter_pumk) && $filter_pumk == $user['id']) ? 'selected' : ''; ?>>
                                    <?php echo $user['nama']; ?>
                                </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>

                <!-- Tombol Aksi -->
                <div class="grid-3 action-buttons-container" style="grid-column: span 6; margin-top: 20px;">
                    <div class="action-buttons">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-filter"></i> Terapkan Filter
                        </button>
                        <button type="button" class="btn btn-secondary" onclick="resetFilter()">
                            <i class="fa fa-refresh"></i> Reset
                        </button>
                        <button type="button" class="btn btn-danger" onclick="cetakPDF()">
                            <i class="fa fa-file-pdf-o"></i> Cetak PDF
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Info Summary -->
        <div class="alert-info">
            <div class="grid-2">
                <div>
                    <strong>Ringkasan:</strong>
                    <?php if (isset($total_rows) && $total_rows > 0): ?>
                        <?php echo isset($start) ? $start : 1; ?>–<?php echo isset($end) ? $end : count($surat_data); ?> dari <strong><?php echo isset($total_rows) ? $total_rows : count($surat_data); ?></strong> surat
                    <?php else: ?>
                        <strong>0</strong> surat
                    <?php endif; ?>
                    · <?php
                        if (isset($jenis_laporan) && $jenis_laporan == 'harian' && isset($tanggal)) {
                            echo date('d F Y', strtotime($tanggal));
                        } elseif (isset($jenis_laporan) && $jenis_laporan == 'bulanan' && isset($nama_bulan)) {
                            echo $nama_bulan . ' ' . $tahun;
                        } elseif (isset($jenis_laporan) && $jenis_laporan == 'tahunan') {
                            echo 'Tahun ' . $tahun;
                        }
                    ?>
                    <?php if (!empty($is_scoped)): ?>
                    · <span style="font-weight:700;color:var(--green-900)">data dibatasi pada <?php echo (int) (isset($held_count) ? $held_count : 0); ?> kegiatan yang Anda pegang</span>
                    <?php endif; ?>
                </div>
                <div class="text-right">
                    <small><?php echo date('d/m/Y H:i'); ?></small>
                </div>
            </div>
        </div>
        <?php if (!empty($surat_data)): ?>
            <div class="table-container-full">
                <table class="table-simple">
                    <colgroup>
                        <col style="width:36px">
                        <col style="width:76px">
                        <col style="width:170px">
                        <col style="width:130px">
                        <col>
                        <col>
                        <col style="width:138px">
                        <col style="width:58px">
                        <col style="width:82px">
                    </colgroup>
                    <thead>
                        <tr>
                            <th class="text-center">No</th>
                            <th>No. Surat</th>
                            <th>Penanggung Jawab</th>
                            <th>PUMK</th>
                            <th>Kegiatan</th>
                            <th>Rincian</th>
                            <th>Status</th>
                            <th>SPJ</th>
                            <th>Tgl Masuk</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $start_number = isset($start) ? $start : 1;
                        foreach ($surat_data as $index => $surat):
                        ?>
                            <tr>
                                <td class="text-center"><?php echo $start_number + $index; ?></td>
                                <td>
                                    <strong style="font-size: 10.5px;"><?php echo htmlspecialchars((string) $surat['noSurat']); ?></strong>
                                </td>
                                <td class="nm">
                                    <span title="<?php echo htmlspecialchars((string) ($surat['nama_pj'] ?? 'Tidak Diketahui')); ?>"><?php echo htmlspecialchars((string) ($surat['nama_pj'] ?? 'Tidak Diketahui')); ?></span>
                                </td>
                                <td class="nm">
                                    <span title="<?php echo htmlspecialchars((string) ($surat['nama_pumk'] ?? 'Tidak Diketahui')); ?>"><?php echo htmlspecialchars((string) ($surat['nama_pumk'] ?? 'Tidak Diketahui')); ?></span>
                                </td>
                                <td><?php echo htmlspecialchars((string) $surat['kegiatan']); ?></td>
                                <td><?php echo htmlspecialchars((string) $surat['rinci']); ?></td>
                                <td>
                                    <span class="badge bg-status" title="<?php echo htmlspecialchars((string) $surat['status']); ?>"><?php echo htmlspecialchars((string) $surat['status']); ?></span>
                                </td>
                                <td>
                                    <?php if ($surat['lpj'] == 'Sudah Terlapor'): ?>
                                        <span class="badge bg-success" title="Sudah Terlapor">Sudah</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger" title="<?php echo htmlspecialchars((string) $surat['lpj']); ?>">Belum</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center" style="font-size: 10px; white-space: nowrap;"><?php echo !empty($surat['tglmasuk']) ? date('d/m/Y', strtotime($surat['tglmasuk'])) : '-'; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination - SELALU TAMPIL jika ada data -->
            <div class="pagination-wrapper">
                <div class="pagination-info">
                    Menampilkan <?php echo isset($start) ? $start : 1; ?> - <?php echo isset($end) ? $end : count($surat_data); ?> dari <?php echo isset($total_rows) ? $total_rows : count($surat_data); ?> data
                </div>

                <div>
                    <ul class="pagination-manual">
                        <?php if (isset($current_page) && $current_page > 1): ?>
                            <li class="page-item-manual">
                                <a class="page-link-manual" href="javascript:void(0)" onclick="loadPage(<?php echo $current_page - 1; ?>)">&laquo; Prev</a>
                            </li>
                        <?php else: ?>
                            <li class="page-item-manual disabled">
                                <span class="page-link-manual">&laquo; Prev</span>
                            </li>
                        <?php endif; ?>

                        <?php
                        // Pastikan variabel pagination ada
                        $total_pages = isset($total_pages) ? $total_pages : 1;
                        $current_page = isset($current_page) ? $current_page : 1;

                        $start_page = max(1, $current_page - 2);
                        $end_page = min($total_pages, $current_page + 2);

                        for ($i = $start_page; $i <= $end_page; $i++):
                        ?>
                            <li class="page-item-manual <?php echo ($i == $current_page) ? 'active' : ''; ?>">
                                <a class="page-link-manual" href="javascript:void(0)" onclick="loadPage(<?php echo $i; ?>)"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>

                        <?php if (isset($current_page) && $current_page < $total_pages): ?>
                            <li class="page-item-manual">
                                <a class="page-link-manual" href="javascript:void(0)" onclick="loadPage(<?php echo $current_page + 1; ?>)">Next &raquo;</a>
                            </li>
                        <?php else: ?>
                            <li class="page-item-manual disabled">
                                <span class="page-link-manual">Next &raquo;</span>
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>

                <div>
                    <select id="perPageSelect" class="form-select" onchange="changePerPage()" style="width: auto; padding: 5px 10px; font-size: 13px;">
                        <option value="10" <?php echo (isset($per_page) && $per_page == 10) ? 'selected' : (isset($per_page) ? '' : 'selected'); ?>>10 per halaman</option>
                        <option value="25" <?php echo (isset($per_page) && $per_page == 25) ? 'selected' : ''; ?>>25 per halaman</option>
                        <option value="50" <?php echo (isset($per_page) && $per_page == 50) ? 'selected' : ''; ?>>50 per halaman</option>
                        <option value="100" <?php echo (isset($per_page) && $per_page == 100) ? 'selected' : ''; ?>>100 per halaman</option>
                    </select>
                </div>
            </div>
        <?php else: ?>
            <div class="alert-warning">
                <i class="fa fa-exclamation-triangle me-2"></i>
                Tidak ada data surat untuk periode yang dipilih.
            </div>
            <!-- Pagination tetap tampil meski tidak ada data -->
            <div class="pagination-wrapper">
                <div class="pagination-info">
                    Menampilkan 0 dari 0 data
                </div>
                <div>
                    <ul class="pagination-manual">
                        <li class="page-item-manual disabled">
                            <span class="page-link-manual">&laquo; Prev</span>
                        </li>
                        <li class="page-item-manual active">
                            <span class="page-link-manual">1</span>
                        </li>
                        <li class="page-item-manual disabled">
                            <span class="page-link-manual">Next &raquo;</span>
                        </li>
                    </ul>
                </div>
                <div>
                    <select id="perPageSelect" class="form-select" onchange="changePerPage()" style="width: auto; padding: 5px 10px; font-size: 13px;">
                        <option value="10" <?php echo (isset($per_page) && $per_page == 10) ? 'selected' : 'selected'; ?>>10 per halaman</option>
                        <option value="25" <?php echo (isset($per_page) && $per_page == 25) ? 'selected' : ''; ?>>25 per halaman</option>
                        <option value="50" <?php echo (isset($per_page) && $per_page == 50) ? 'selected' : ''; ?>>50 per halaman</option>
                        <option value="100" <?php echo (isset($per_page) && $per_page == 100) ? 'selected' : ''; ?>>100 per halaman</option>
                    </select>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <?php
    ?>
<?php endif; ?>