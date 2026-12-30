<?php
if (is_logged_in()):


?>
    <div id="alert" class="alert alert-dismissible fade" role="alert">
        <span id="alert-message"></span>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <div class="main-content-inner">
        <div class="row">
            <!-- data table start -->
            <div class="col-12 mt-5">
                <div class="card">
                    <div class="card-body">
                        <h4 class="header-title">Daftar Pengajuan Belanja Barang</h4>
                        <?php if (!empty($is_scoped)): ?><p class="text-muted" style="font-size:12px;margin:-6px 0 12px">Data dibatasi untuk kegiatan yang Anda pegang.</p><?php endif; ?>
                        <div class="table-controls">
                            <div class="search-box">
                                <input type="text" id="searchInput" placeholder="Cari data...">
                            </div>
                            <div class="table-options">
                                <label for="rowsPerPage">Baris per halaman:</label>
                                <select id="rowsPerPage">
                                    <option value="5">5</option>
                                    <option value="10" selected>10</option>
                                    <option value="20">20</option>
                                    <option value="50">50</option>
                                    <option value="100">100</option>
                                </select>
                            </div>
                        </div>
                        <!-- Tabel Responsif -->
                        <div class="table-responsive">
                            <table id="dataTable" class="agro-compact-table">
                                <colgroup>
                                    <col style="width:3.0%"><col style="width:6.0%"><col style="width:21.0%"><col style="width:15.0%"><col style="width:8.0%"><col style="width:8.0%"><col style="width:8.0%"><col style="width:9.5%"><col style="width:5.5%"><col style="width:7.5%"><col style="width:8.5%">
                                </colgroup>
                                <thead>
                                    <tr>
                                        <th data-column="id">No</th>
                                        <th data-column="noSurat">No Surat</th>
                                        <th data-column="kegiatan">Nama Kegiatan</th>
                                        <th data-column="rinci">Rincian</th>
                                        <th data-column="tglpengajuan">Tgl Pengajuan</th>
                                        <th data-column="tglmasuk">Tgl Masuk</th>
                                        <th data-column="tglcair">Tgl Cair</th>
                                        <th data-column="status">Status</th>
                                        <th data-column="lpj" class="no-sort">SPJ</th>
                                        <th data-column="tglspj">Tgl SPJ</th>
                                        <th data-column="action" class="no-sort">Aksi</th>
                                    </tr>
                                </thead>
                                                                <tbody id="items-table-body">
                                    <?php
                                    $can_edit = !empty($can_edit) || !empty($can_process);
                                    $items = isset($items) && is_array($items) ? $items : [];
                                    $ctrl = $this->router->fetch_class();
                                    if (!empty($items)):
                                        $no = 1;
                                        $short_status = [
                                            'Diterima Dikeuangan' => 'Diterima',
                                            'Diproses Dikeuangan' => 'Diproses',
                                            'Terbit SPBY' => 'SPBY',
                                            'Validasi PPK' => 'Validasi',
                                            'Cetak Kwitansi' => 'Kwitansi',
                                            'Proses Pencairan' => 'Pencairan',
                                            'Dana Sudah Ada' => 'Dana Ada',
                                            'Selesai' => 'Selesai',
                                        ];
                                        $status_bg_map = [
                                            'Selesai' => 'success', 'Diterima Dikeuangan' => 'primary',
                                            'Diproses Dikeuangan' => 'info', 'Terbit SPBY' => 'info',
                                            'Validasi PPK' => 'info', 'Cetak Kwitansi' => 'info',
                                            'Proses Pencairan' => 'warning', 'Dana Sudah Ada' => 'warning',
                                        ];
                                        foreach ($items as $item):
                                            $status_short = isset($short_status[$item->status]) ? $short_status[$item->status] : $item->status;
                                            $tgl_peng = tanggal_id($item->tglpengajuan, false);
                                            $tgl_masuk = tanggal_id($item->tglmasuk, false);
                                            $tgl_cair = tanggal_id($item->tglcair, false);
                                            $tgl_spj = tanggal_id($item->tglspj, false);
                                            ?>
                                            <tr align="left" id="row-<?php echo $item->id; ?>">
                                                <td><span class="cell-no"><?= $no++ ?></span></td>
                                                <td><span class="cell-surat" title="<?= htmlspecialchars($item->noSurat) ?>"><?php echo htmlspecialchars($item->noSurat); ?></span></td>
                                                <td><span class="cell-wrap" title="<?= htmlspecialchars($item->kegiatan) ?>"><?php echo htmlspecialchars($item->kegiatan); ?></span></td>
                                                <td><span class="cell-wrap" title="<?= htmlspecialchars($item->rinci) ?>"><?php echo htmlspecialchars($item->rinci); ?></span></td>
                                                <td><span class="cell-date"><?= htmlspecialchars($tgl_peng !== '' ? $tgl_peng : '-') ?></span></td>
                                                <td><span class="cell-date"><?= htmlspecialchars($tgl_masuk !== '' ? $tgl_masuk : '-') ?></span></td>
                                                <td><span class="cell-date"><?= htmlspecialchars($tgl_cair !== '' ? $tgl_cair : '-') ?></span></td>
                                                <td>
                                                    <span class="badge status-badge text-white bg-<?= isset($status_bg_map[$item->status]) ? $status_bg_map[$item->status] : 'secondary' ?>"
                                                        id="status-badge-<?= $item->id ?>"
                                                        data-status="<?= htmlspecialchars($item->status) ?>"
                                                        title="<?= htmlspecialchars($item->status) ?>">
                                                        <?= htmlspecialchars($status_short) ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if (!empty($item->file_spj) && $item->lpj === 'Sudah Terlapor'): ?>
                                                        <a href="<?= site_url($ctrl . '/download_file/' . $item->id) ?>"
                                                            class="btn btn-success btn-download-spj" title="Download SPJ">
                                                            <i class="fa fa-download"></i> SPJ
                                                        </a>
                                                    <?php else: ?>
                                                        <span class="badge badge-secondary badge-spj" title="<?= htmlspecialchars($item->lpj) ?>"><?= $item->lpj === 'Sudah Terlapor' ? 'Sudah' : 'Belum' ?></span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><span class="cell-date"><?= htmlspecialchars($tgl_spj !== '' ? $tgl_spj : '-') ?></span></td>
                                                <td class="action-buttons">
                                                    <div class="row-actions row-actions--stack">
                                                        <?php if ($can_edit): ?>
                                                        <button class="btn btn-rounded btn-warning btn-sm btn-action edit-btn"
                                                            data-item-id="<?= $item->id ?>">
                                                            <i class="fa fa-edit"></i> Edit
                                                        </button>
                                                        <?php endif; ?>
                                                        <button type="button" class="btn btn-rounded btn-primary"
                                                            data-track-status="<?= $item->id ?>"
                                                            data-track-url="<?= site_url('trace/status_json/' . $item->id) ?>"
                                                            data-track-more="<?= site_url('trace/index/' . $item->id) ?>"
                                                            title="Lihat status tracking">
                                                            <i class="fa fa-search"></i> Tracking
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="11" class="text-center">Tidak ada data</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <div class="pagination-container">
                            <div class="pagination-info" id="paginationInfo"></div>
                            <div class="pagination" id="pagination"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Edit Modal -->
    <div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editModalLabel">Edit Data Perjalanan Dinas</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="editForm" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" id="edit_id" name="id">
                        <input type="hidden" id="edit_current_file" name="current_file">
                        <input type="hidden" id="edit_keep_file" name="keep_file" value="1">
                        <input type="hidden" id="edit_tglspj_hidden" name="tglspj">

                        <div class="mb-3">
                            <label for="edit_noSurat" class="form-label">Nomor Surat <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="edit_noSurat" name="noSurat" readonly>
                        </div>

                        <div class="mb-3">
                            <label for="edit_kegiatan" class="form-label">Nama Kegiatan <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="edit_kegiatan" name="kegiatan" readonly>
                        </div>

                        <div class="mb-3">
                            <label for="edit_rinci" class="form-label">Rincian Kegiatan</label>
                            <textarea class="form-control" id="edit_rinci" name="rinci" rows="2" readonly></textarea>
                        </div>

                        <div class="mb-3">
                            <label for="edit_tglspj_display" class="form-label">Tanggal SPJ</label>
                            <input type="text" class="form-control" id="edit_tglspj_display" readonly>
                            <small class="form-text text-muted">Tanggal SPJ otomatis diisi dengan tanggal dan waktu saat ini dan akan diupdate otomatis saat upload file</small>
                        </div>

                        <!-- Hanya tampilkan bagian Dokumen SPJ jika ada file -->
                        <div class="mb-3" id="documentSection">
                            <!-- File yang sudah ada akan ditampilkan di sini oleh JavaScript -->
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Upload Dokumen SPJ Baru (Opsional)</label>
                            <div class="custom-file">
                                <input type="file" class="custom-file-input" id="edit_file" name="file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                                <label class="custom-file-label" for="edit_file">Pilih file baru...</label>
                            </div>
                            <small class="form-text text-muted">
                                Maksimal 5MB. Format: PDF, DOC, DOCX<br>
                                <span class="text-warning"><i class="fa fa-exclamation-circle"></i> Jika upload file, tanggal SPJ akan diupdate otomatis menjadi tanggal dan waktu saat ini</span>
                            </small>
                            <div class="invalid-feedback" id="file-error"></div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                        <button type="submit" id="edit-submit-btn" class="btn btn-primary">Update Data</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="<?php echo base_url('assets/js/tabelcustom.js') ?>"></script>

    <script>
        $(document).ready(function() {
            // Fungsi untuk format tanggal Indonesia (d M Y H:i:s)
            function formatDateIndonesian(dateString) {
                if (!dateString || dateString === '0000-00-00 00:00:00' || dateString === 'null') {
                    return '';
                }

                const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

                try {
                    // Split date time string
                    const parts = dateString.split(' ');
                    if (parts.length === 2) {
                        const dateParts = parts[0].split('-');
                        if (dateParts.length === 3) {
                            const year = dateParts[0];
                            const monthIndex = parseInt(dateParts[1], 10) - 1;
                            const day = dateParts[2];
                            const time = parts[1];

                            // Format: d M Y H:i:s
                            return day + ' ' + months[monthIndex] + ' ' + year + ' ' + time;
                        }
                    }

                    // Coba format tanpa waktu
                    const dateParts = dateString.split('-');
                    if (dateParts.length === 3) {
                        const year = dateParts[0];
                        const monthIndex = parseInt(dateParts[1], 10) - 1;
                        const day = dateParts[2];

                        // Format: d M Y
                        return day + ' ' + months[monthIndex] + ' ' + year;
                    }
                } catch (e) {
                    console.error('Error parsing date:', e);
                }

                return dateString;
            }

            // Fungsi untuk mendapatkan tanggal dan waktu saat ini dalam format d M Y H:i:s
            function getCurrentDateTimeDisplay() {
                const now = new Date();

                // Konversi ke waktu Indonesia Tengah (WITA = UTC+8)
                const utc = now.getTime() + (now.getTimezoneOffset() * 60000);
                const witaOffset = 8 * 60 * 60 * 1000; // 8 jam dalam milidetik
                const witaTime = new Date(utc + witaOffset);

                const day = String(witaTime.getDate()).padStart(2, '0');
                const monthIndex = witaTime.getMonth();
                const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                const month = months[monthIndex];
                const year = witaTime.getFullYear();
                const hours = String(witaTime.getHours()).padStart(2, '0');
                const minutes = String(witaTime.getMinutes()).padStart(2, '0');
                const seconds = String(witaTime.getSeconds()).padStart(2, '0');

                return day + ' ' + month + ' ' + year + ' ' + hours + ':' + minutes + ':' + seconds;
            }

            // Fungsi untuk mendapatkan tanggal dan waktu saat ini dalam format Y-m-d H:i:s (untuk database)
            function getCurrentDateTimeDB() {
                const now = new Date();

                // Konversi ke waktu Indonesia Tengah (WITA = UTC+8)
                const utc = now.getTime() + (now.getTimezoneOffset() * 60000);
                const witaOffset = 8 * 60 * 60 * 1000; // 8 jam dalam milidetik
                const witaTime = new Date(utc + witaOffset);

                const day = String(witaTime.getDate()).padStart(2, '0');
                const month = String(witaTime.getMonth() + 1).padStart(2, '0');
                const year = witaTime.getFullYear();
                const hours = String(witaTime.getHours()).padStart(2, '0');
                const minutes = String(witaTime.getMinutes()).padStart(2, '0');
                const seconds = String(witaTime.getSeconds()).padStart(2, '0');

                return year + '-' + month + '-' + day + ' ' + hours + ':' + minutes + ':' + seconds;
            }

            // Fungsi untuk format tanggal dari database ke tampilan
            function formatDateTimeDisplay(dateTimeString) {
                if (!dateTimeString || dateTimeString === '0000-00-00 00:00:00' || dateTimeString === 'null') {
                    return '';
                }

                const formatted = formatDateIndonesian(dateTimeString);
                return formatted;
            }

            // Show alert function
            function showAlert(message, type) {
                    if (window.Agro && window.Agro.toast) {
                        window.Agro.toast(message, type === 'danger' ? 'error' : (type === 'success' ? 'success' : 'info'));
                        return;
                    }
                    window.alert(message);
            }

            // Custom file input label update
            $(document).on('change', '.custom-file-input', function() {
                let fileName = $(this).val().split('\\').pop();
                let fileSize = this.files[0] ? this.files[0].size : 0;
                const maxSize = 5 * 1024 * 1024; // 5MB

                // Validasi ukuran file
                if (fileSize > maxSize) {
                    showAlert('Ukuran file terlalu besar. Maksimal 5MB', 'danger');
                    $(this).val('');
                    $(this).next('.custom-file-label').html('Pilih file baru...');
                    return;
                }

                $(this).next('.custom-file-label').html(fileName || 'Pilih file baru...');

                // Jika memilih file baru, reset keep_file dan update tanggal SPJ
                if (fileName) {
                    $('#edit_keep_file').val('0');
                    // Update tanggal SPJ ke hari ini dengan waktu sekarang
                    const currentDateTimeDisplay = getCurrentDateTimeDisplay();
                    const currentDateTimeDB = getCurrentDateTimeDB();

                    $('#edit_tglspj_display').val(currentDateTimeDisplay);
                    $('#edit_tglspj_hidden').val(currentDateTimeDB);
                    showAlert('Tanggal SPJ akan diupdate menjadi tanggal dan waktu saat ini saat upload file', 'info');
                }
            });

            // Clear edit form when modal is hidden
            $('#editModal').on('hidden.bs.modal', function() {
                $('#editForm')[0].reset();
                $('#editForm .form-control').removeClass('is-invalid');
                $('#edit-submit-btn').prop('disabled', false).html('Update Data');
                $('.custom-file-label').html('Pilih file baru...');
                $('#edit_keep_file').val('1');
                // Reset section Dokumen SPJ
                $('#documentSection').html('');
            });

            // Edit button click handler
            $(document).on('click', '.edit-btn', function() {
                const id = $(this).data('item-id');
                console.log("Editing item ID:", id);

                if (!id || id === 'undefined') {
                    showAlert('ID item tidak valid', 'danger');
                    return;
                }

                // Show loading state
                $('#edit-submit-btn').prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Memuat...');

                // Fetch item data from server
                $.ajax({
                    url: '<?php echo site_url("ndinas/get_item/"); ?>' + id,
                    method: 'GET',
                    dataType: 'json',
                    success: function(response) {
                        console.log("Get item response:", response);
                        if (response.status === 'success') {
                            // Populate the edit form with the item data
                            $('#edit_id').val(response.data.id);
                            $('#edit_noSurat').val(response.data.noSurat || '');
                            $('#edit_kegiatan').val(response.data.kegiatan || '');
                            $('#edit_rinci').val(response.data.rinci || '');

                            // Set tanggal SPJ dari response (jika ada) atau gunakan tanggal sekarang
                            if (response.data.tglspj_display) {
                                $('#edit_tglspj_display').val(response.data.tglspj_display);
                                // Juga set hidden field dengan format database jika ada
                                if (response.data.tglspj && response.data.tglspj != '0000-00-00 00:00:00') {
                                    $('#edit_tglspj_hidden').val(response.data.tglspj);
                                }
                            } else {
                                // Jika belum ada tanggal SPJ, kosongkan
                                $('#edit_tglspj_display').val('');
                                $('#edit_tglspj_hidden').val('');
                            }

                            // Reset file input
                            $('#edit_file').val('');
                            $('.custom-file-label').html('Pilih file baru...');

                            // Hanya tampilkan file preview jika ada file
                            const documentSection = $('#documentSection');
                            if (response.data.file_spj) {
                                const fileUrl = '<?php echo base_url("ndinas/download_file/"); ?>' + response.data.id;
                                $('#edit_current_file').val(response.data.file_spj);

                                // Tampilkan bagian Dokumen SPJ dengan file yang ada
                                documentSection.html(`
                                    <label class="form-label">Dokumen SPJ</label>
                                    <div class="file-preview-section">
                                        <div><strong>File SPJ Saat Ini:</strong></div>
                                        <div class="mt-1">
                                            <i class="fa fa-file"></i> ${response.data.file_spj}
                                        </div>
                                        <div class="file-actions">
                                            <a href="${fileUrl}" target="_blank" title="Lihat File">
                                                <i class="fa fa-eye"></i> Lihat
                                            </a>
                                            <a href="${fileUrl}" download title="Download">
                                                <i class="fa fa-download"></i> Download
                                            </a>
                                            <span class="remove-file text-danger" onclick="removeFile(${response.data.id})" title="Hapus File">
                                                <i class="fa fa-trash"></i> Hapus
                                            </span>
                                        </div>
                                        <div class="file-note">
                                            File ini akan tetap digunakan jika tidak memilih file baru.
                                        </div>
                                    </div>
                                `);
                                $('#edit_keep_file').val('1');
                            } else {
                                // Hapus seluruh bagian Dokumen SPJ jika tidak ada file
                                documentSection.html('');
                            }

                            // Show the edit modal
                            $('#editModal').modal('show');
                        } else {
                            showAlert('Error: ' + (response.message || 'Data tidak ditemukan'), 'danger');
                        }
                        $('#edit-submit-btn').prop('disabled', false).html('Update Data');
                    },
                    error: function(xhr, status, error) {
                        console.error("Get item error:", xhr.responseText);
                        showAlert('Terjadi kesalahan saat mengambil data: ' + error, 'danger');
                        $('#edit-submit-btn').prop('disabled', false).html('Update Data');
                    }
                });
            });

            // Edit form submission
            $('#editForm').on('submit', function(e) {
                e.preventDefault();
                const id = $('#edit_id').val();
                console.log("Updating item ID:", id);

                if (!id || id === 'undefined') {
                    showAlert('ID item tidak valid', 'danger');
                    return;
                }

                // Validasi file (ukuran)
                let isValid = true;
                const fileInput = $('#edit_file')[0];
                if (fileInput && fileInput.files && fileInput.files.length > 0) {
                    const file = fileInput.files[0];
                    const maxSize = 5 * 1024 * 1024; // 5MB

                    if (file.size > maxSize) {
                        $('#file-error').text('Ukuran file terlalu besar. Maksimal 5MB');
                        $('#edit_file').addClass('is-invalid');
                        isValid = false;
                    } else {
                        $('#edit_file').removeClass('is-invalid');
                    }
                }

                if (!isValid) {
                    showAlert('Harap periksa kembali data yang diisi', 'warning');
                    return;
                }

                // Prepare form data (for file upload)
                const formData = new FormData(this);

                // Disable submit button and show loading
                $('#edit-submit-btn').prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Memperbarui...');

                // AJAX request for update
                $.ajax({
                    url: '<?php echo site_url("ndinas/update/"); ?>' + id,
                    method: 'POST',
                    data: formData,
                    dataType: 'json',
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        console.log("Update response:", response);
                        if (response.status === 'success') {
                            showAlert('Data berhasil diperbarui', 'success');
                            $('#editModal').modal('hide');

                            // Update row in table without page reload
                            updateTableRow(id, response.data);
                        } else if (response.status === 'validation_error') {
                            showAlert('Error validasi: ' + response.message, 'danger');
                            $('#edit-submit-btn').prop('disabled', false).html('Update Data');
                        } else if (response.status === 'info') {
                            showAlert(response.message, 'info');
                            $('#editModal').modal('hide');
                        } else {
                            showAlert('Error: ' + response.message, 'danger');
                            $('#edit-submit-btn').prop('disabled', false).html('Update Data');
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error("Update error:", xhr.responseText);
                        showAlert('Terjadi kesalahan saat memperbarui data: ' + error, 'danger');
                        $('#edit-submit-btn').prop('disabled', false).html('Update Data');
                    }
                });
            });

            // Function to update table row after successful edit
            function updateTableRow(id, data) {
                // Update the specific row
                const row = $('#row-' + id);

                if (row.length) {
                    // Update Tanggal SPJ - format ke Indonesia
                    if (data.tglspj) {
                        const displayDate = formatDateTimeDisplay(data.tglspj);
                        row.find('td:eq(9)').text(displayDate || '');
                    } else {
                        // Jika tglspj kosong, kosongkan juga di tabel
                        row.find('td:eq(9)').text('');
                    }

                    // Update kolom SPJ dengan tombol download atau badge
                    const spjCell = row.find('td:eq(8)');
                    if (data.file_spj && data.lpj === 'Sudah Terlapor') {
                        spjCell.html(`
                            <a href="<?= site_url('ndinas/download_file/') ?>${id}" 
                               class="btn btn-success btn-download-spj" 
                               title="Download SPJ">
                                <i class="fa fa-download"></i> SPJ
                            </a>
                        `);
                    } else {
                        spjCell.html(`
                            <span class="badge badge-secondary badge-spj">${data.lpj || 'Belum Terlapor'}</span>
                        `);
                    }

                    showAlert('Data berhasil diperbarui', 'success');
                } else {
                    // If row not found, reload the page
                    setTimeout(() => {
                        location.reload();
                    }, 1000);
                }
            }
        });

        // Function to remove file
        function removeFile(id) {
            if (confirm('Apakah Anda yakin ingin menghapus file SPJ ini? File yang dihapus tidak dapat dikembalikan.')) {
                $.ajax({
                    url: '<?php echo site_url("ndinas/delete_file/"); ?>' + id,
                    method: 'POST',
                    dataType: 'json',
                    success: function(response) {
                        if (response.status === 'success') {
                            // Update tampilan modal jika sedang terbuka
                            if ($('#edit_id').val() == id) {
                                // Hapus seluruh bagian Dokumen SPJ
                                $('#documentSection').html('');
                                $('#edit_current_file').val('');
                                $('#edit_keep_file').val('0');
                            }
                            showAlert('File berhasil dihapus', 'success');

                            // Update row in table
                            const row = $('#row-' + id);
                            if (row.length) {
                                // Update kolom SPJ dengan badge
                                row.find('td:eq(8)').html('<span class="badge badge-secondary badge-spj">Belum Terlapor</span>');
                            }
                        } else {
                            showAlert('Error: ' + response.message, 'danger');
                        }
                    },
                    error: function(xhr, status, error) {
                        showAlert('Terjadi kesalahan saat menghapus file: ' + error, 'danger');
                    }
                });
            }
        }
    </script>

<?php
endif;
