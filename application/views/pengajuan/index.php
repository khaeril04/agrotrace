<?php
if (is_logged_in()):
?>

    <!-- Alert Container -->
    <div id="alert" class="alert alert-dismissible fade" role="alert">
        <span id="alert-message"></span>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>

    <div class="main-content-inner">
        <div class="row">
            <div class="col-12 mt-5">
                <div class="card">
                    <div class="card-body">
<div class="pengajuan-head">
                            <h4 class="header-title mb-0">Daftar Pengajuan</h4>
                            <button type="button" class="btn btn-primary" id="btnCollectiveUpdate" title="Perbarui status beberapa pengajuan sekaligus">
                                <i class="fa fa-check-square-o"></i> Update Kolektif
                            </button>
                        </div>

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
                            <table id="dataTable" class="table table-hover agro-compact-table">
                                <colgroup>
                                    <col style="width:2.8%"><col style="width:5.4%"><col style="width:15.0%"><col style="width:19.0%"><col style="width:7.4%"><col style="width:7.4%"><col style="width:7.4%"><col style="width:5.6%"><col style="width:7.6%"><col style="width:9.9%"><col style="width:12.5%">
                                </colgroup>
                                <thead>
                                    <tr>
                                        <th data-column="id">No</th>
                                        <th data-column="noSurat">No Surat</th>
                                        <th data-column="kegiatan">Nama Kegiatan</th>
                                        <th data-column="rinci">Rincian</th>
                                        <th data-column="tglpengajuan">Pengajuan</th>
                                        <th data-column="tglmasuk">Masuk KEU</th>
                                        <th data-column="tglcair">Cair</th>
                                        <th data-column="lpj" class="no-sort">SPJ</th>
                                        <th data-column="status">Status</th>
                                        <th data-column="keterangan">Keterangan</th>
                                        <th data-column="action" class="no-sort">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="items-table-body">
                                    <?php
                                    $cekrole = $this->session->userdata('idRole');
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
                                    if (!empty($pengajuan)):
                                        $no = 1;
                                        foreach ($pengajuan as $item):
                                            // Pastikan $item adalah objek, bukan array
                                            $item_id = is_object($item) ? $item->id : $item['id'];
                                            $noSurat = is_object($item) ? $item->noSurat : $item['noSurat'];
                                            $kegiatan = is_object($item) ? $item->kegiatan : $item['kegiatan'];
                                            $rinci = is_object($item) ? $item->rinci : $item['rinci'];
                                            $tglpengajuan = is_object($item) ? $item->tglpengajuan : $item['tglpengajuan'];
                                            $tglmasuk = is_object($item) ? $item->tglmasuk : $item['tglmasuk'];
                                            $tglcair = is_object($item) ? $item->tglcair : $item['tglcair'];
                                            $lpj = is_object($item) ? $item->lpj : $item['lpj'];
                                            $status = is_object($item) ? $item->status : $item['status'];
                                            $keterangan = is_object($item) ? $item->keterangan : $item['keterangan'];
                                            $status_short = isset($short_status[$status]) ? $short_status[$status] : $status;
                                            $tgl_peng_fmt = tanggal_id($tglpengajuan, false) ?: '-';
                                            $tgl_masuk_fmt = tanggal_id($tglmasuk, false) ?: '-';
                                            $tgl_cair_fmt = (!empty($tglcair) && $tglcair != '0000-00-00') ? (tanggal_id($tglcair, false) ?: '-') : '';
                                            $rinci_full = trim((string) $rinci);
                                            if (!empty($item->nominal) && (int) $item->nominal > 0) {
                                                $rinci_full .= ($rinci_full !== '' ? ' · ' : '') . rupiah($item->nominal);
                                            }

                                            // Tentukan warna untuk status
                                            $statusColor = '';
                                            if ($status == 'Selesai') {
                                                $statusColor = 'custom-bg-success';
                                            } elseif ($status == 'Diterima Dikeuangan') {
                                                $statusColor = 'custom-bg-primary';
                                            } elseif ($status == 'Diproses Dikeuangan') {
                                                $statusColor = 'custom-bg-info';
                                            } elseif ($status == 'Proses Pencairan' || $status == 'Dana Sudah Ada') {
                                                $statusColor = 'custom-bg-warning';
                                            } elseif ($status == 'Terbit SPBY' || $status == 'Validasi PPK' || $status == 'Cetak Kwitansi') {
                                                $statusColor = 'custom-bg-info';
                                            } else {
                                                $statusColor = 'custom-bg-secondary';
                                            }
                                    ?>
                                            <tr align="left" id="row-<?= $item_id ?>" data-surat-id="<?= $item_id ?>" data-sipagu="<?= !empty($item->sipagu_pengajuan_id) ? '1' : '0' ?>">
                                                <td><span class="cell-no"><?= $no++ ?></span></td>
                                                <td><span class="cell-surat" title="<?= htmlspecialchars($noSurat) ?>"><?= htmlspecialchars($noSurat) ?></span></td>
                                                <td><span class="cell-wrap" title="<?= htmlspecialchars($kegiatan) ?>"><?= htmlspecialchars($kegiatan) ?></span></td>
                                                <td>
                                                    <div class="cell-line cell-line--wrap">
                                                        <span class="cell-wrap" title="<?= htmlspecialchars($rinci_full) ?>"><?= htmlspecialchars($rinci_full) ?></span>
                                                        <?php if (!empty($item->file_pengajuan)): ?>
                                                            <a class="cell-file" href="<?php echo base_url('uploads/pengajuan/' . rawurlencode(basename($item->file_pengajuan))); ?>" target="_blank" rel="noopener" title="Lihat Surat Pengajuan PDF"><i class="fa fa-file-pdf-o"></i> PDF</a>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                                <td><span class="cell-date"><?= htmlspecialchars($tgl_peng_fmt) ?></span></td>
                                                <td><span class="cell-date"><?= htmlspecialchars($tgl_masuk_fmt) ?></span></td>
                                                <td id="tglcair-<?= $item_id ?>" class="cell-date">
                                                    <?php if ($tgl_cair_fmt !== ''): ?>
                                                        <?= htmlspecialchars($tgl_cair_fmt) ?>
                                                    <?php else: ?>
                                                        <span class="text-danger">Belum Cair</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <span class="custom-spj-badge <?= $lpj === 'Sudah Terlapor' ? 'custom-badge-success' : 'custom-badge-warning' ?>" title="<?= htmlspecialchars($lpj) ?>">
                                                        <?= $lpj === 'Sudah Terlapor' ? 'Sudah' : 'Belum' ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="custom-status-badge <?= $statusColor ?>"
                                                        id="status-badge-<?= $item_id ?>"
                                                        data-status="<?= $status ?>"
                                                        title="<?= htmlspecialchars($status) ?>">
                                                        <?= htmlspecialchars($status_short) ?>
                                                    </span>
                                                </td>
                                                <td><span class="cell-wrap" title="<?= htmlspecialchars($keterangan) ?>"><?= htmlspecialchars($keterangan !== '' ? $keterangan : '—') ?></span></td>
                                                <td class="action-buttons">
                                                    <div class="row-actions row-actions--grid2">
                                                        <button class="btn btn-success btn-update" title="Update Status"
                                                            onclick="showUpdateConfirmFromBadge(<?= $item_id ?>, '<?= htmlspecialchars($noSurat, ENT_QUOTES) ?>')"
                                                            id="btn-update-<?= $item_id ?>"
                                                            <?= $status == 'Selesai' ? 'disabled' : '' ?>
                                                            data-surat-id="<?= $item_id ?>">
                                                            <i class="fa fa-refresh"></i> Update
                                                        </button>
                                                        <button type="button" class="btn btn-primary"
                                                            data-track-status="<?= $item_id ?>"
                                                            data-track-url="<?= site_url('trace/status_json/' . $item_id) ?>"
                                                            data-track-more="<?= site_url('trace/index/' . $item_id) ?>"
                                                            title="Lihat status tracking">
                                                            <i class="fa fa-search"></i> Track
                                                        </button>

                                                        <?php if ($cekrole !== '4'): ?>
                                                            <button class="btn btn-warning edit-btn"
                                                                data-item-id="<?= $item_id ?>">
                                                                <i class="fa fa-edit"></i> Edit
                                                            </button>
                                                            <button class="btn btn-danger delete-btn"
                                                                data-item-id="<?= $item_id ?>"
                                                                data-item-name="<?= htmlspecialchars($noSurat) ?>">
                                                                <i class="fa fa-trash"></i> Hapus
                                                            </button>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="11" class="text-center">Tidak ada data Pengajuan</td>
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
                    <h5 class="modal-title" id="editModalLabel">Edit Data Pengajuan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="editForm">
                    <div class="modal-body">
                        <input type="hidden" id="edit_id" name="id">
                        <div class="mb-3">
                            <label for="edit_noSurat" class="form-label">Nomor Surat <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="edit_noSurat" name="noSurat" required>
                            <div class="invalid-feedback">Tolong masukkan Nomor Surat</div>
                        </div>
                        <div class="mb-3">
                            <label for="edit_kegiatan" class="form-label">Nama Kegiatan<span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="edit_kegiatan" name="kegiatan" required>
                            <div class="invalid-feedback">Tolong masukkan nama kegiatan</div>
                        </div>
                        <div class="mb-3">
                            <label for="edit_rinci" class="form-label">Rincian Kegiatan<span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="edit_rinci" name="rinci" required>
                            <div class="invalid-feedback">Tolong masukkan rincian kegiatan</div>
                        </div>
                        <div class="mb-3">
                            <label for="edit_tglpengajuan" class="form-label">Tanggal Pengajuan</label>
                            <input class="form-control" type="date" name="tglpengajuan" id="edit_tglpengajuan">
                        </div>
                        <div class="mb-3">
                            <label for="edit_keterangan" class="form-label">Keterangan<span class="text-danger">*</span></label>
                            <input type="textarea" class="form-control" id="edit_keterangan" name="keterangan" required>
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

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteConfirmModal" tabindex="-1" aria-labelledby="deleteConfirmModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header delete-modal-header">
                    <h5 class="modal-title" id="deleteConfirmModalLabel">
                        <i class="fa fa-exclamation-triangle me-2"></i> Konfirmasi Hapus
                    </h5>
                </div>
                <div class="modal-body">
                    <p>Apa anda yakin menghapus data ini ?</p>
                    <div class="alert alert-warning">
                        <strong>No Surat : </strong><span id="delete-item-name"></span><br>
                    </div>
                    <p class="text-danger"><small>data akan terhapus secara permanen di database</small></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-danger" id="confirm-delete-btn">
                        <i class="fa fa-trash"></i> Hapus
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Update Status Modal -->
    <!-- Alert Laporan -->
    <div id="laporan-alert" class="alert alert-dismissible fade laporan-alert" role="alert" style="display: none;">
        <div class="d-flex">
            <div class="me-3">
                <i class="fa fa-info-circle fa-2x"></i>
            </div>
            <div>
                <h6 class="alert-heading">Informasi Laporan</h6>
                <span id="laporan-alert-message"></span>
            </div>
        </div>
        <button type="button" class="btn-close" onclick="$('#laporan-alert').fadeOut();"></button>
    </div>

    <script src="<?php echo base_url('assets/js/tabelcustom.js') ?>"></script>

    <script>
        // ==================== VARIABEL GLOBAL ====================
        const statusFlow = [
            'Diterima Dikeuangan',
            'Diproses Dikeuangan',
            'Terbit SPBY',
            'Validasi PPK',
            'Cetak Kwitansi',
            'Proses Pencairan',
            'Dana Sudah Ada',
            'Selesai'
        ];

        let currentUpdateData = {
            suratId: null,
            noSurat: null,
            currentStatus: null,
            nextStatus: null
        };

        let currentDeleteItemId = null;
        let currentDeleteItemName = null;
        let currentDeleteButton = null;
        let currentDeleteRow = null;

        // ==================== FUNGSI UTILITY ====================
        function showAlert(message, type) {
                if (window.Agro && window.Agro.toast) {
                    window.Agro.toast(message, type === 'danger' ? 'error' : (type === 'success' ? 'success' : 'info'));
                    return;
                }
                window.alert(message);
            }

        function getNextStatus(currentStatus) {
            const currentIndex = statusFlow.indexOf(currentStatus);
            if (currentIndex === -1 || currentIndex === statusFlow.length - 1) {
                return null;
            }
            return statusFlow[currentIndex + 1];
        }

        function getStatusColorClass(status) {
            if (status == 'Selesai') {
                return 'custom-bg-success';
            } else if (status == 'Diterima Dikeuangan') {
                return 'custom-bg-primary';
            } else if (status == 'Diproses Dikeuangan') {
                return 'custom-bg-info';
            } else if (status == 'Proses Pencairan' || status == 'Dana Sudah Ada') {
                return 'custom-bg-warning';
            } else if (status == 'Terbit SPBY' || status == 'Validasi PPK' || status == 'Cetak Kwitansi') {
                return 'custom-bg-info';
            } else {
                return 'custom-bg-secondary';
            }
        }

        // ==================== FUNGSI RESET TOMBOL UPDATE STATUS ====================
        function resetUpdateStatusButton(suratId) {
            const button = document.getElementById(`btn-update-${suratId}`);
            if (!button) return;

            // Dapatkan status terkini dari badge
            const statusBadge = document.getElementById(`status-badge-${suratId}`);
            const currentStatus = statusBadge ? (statusBadge.getAttribute('data-status') || statusBadge.textContent.trim()) : '';

            // Cek jika status sudah "Selesai"
            if (currentStatus === 'Selesai') {
                button.disabled = true;
                button.classList.add('btn-update-disabled');
                button.innerHTML = '<i class="fa fa-check"></i> Selesai';
                button.title = 'Status sudah selesai';
                button.style.cursor = 'not-allowed';
                button.style.opacity = '0.5';
                button.removeAttribute('onclick');
            } else {
                // Reset ke state normal
                button.disabled = false;
                button.classList.remove('btn-update-disabled');
                button.innerHTML = '<i class="fa fa-refresh"></i> Update';
                button.title = 'Update Status';
                button.style.cursor = 'pointer';
                button.style.opacity = '1';

                // Set onclick handler baru dengan data terbaru
                const row = document.getElementById(`row-${suratId}`);
                if (row) {
                    const noSurat = row.cells[1].textContent;
                    button.setAttribute('onclick', `showUpdateConfirmFromBadge(${suratId}, '${noSurat.replace(/'/g, "\\'")}')`);
                }
            }
        }

        // ==================== FUNGSI UPDATE DATA TABEL SETELAH EDIT ====================
        function updateTableRow(itemId, updatedData) {
            const row = document.getElementById(`row-${itemId}`);
            if (!row) return;

            // Update setiap kolom sesuai dengan data baru
            row.cells[1].textContent = updatedData.noSurat || row.cells[1].textContent;
            row.cells[2].textContent = updatedData.kegiatan || row.cells[2].textContent;
            row.cells[3].textContent = updatedData.rinci || row.cells[3].textContent;
            row.cells[9].textContent = updatedData.keterangan || row.cells[9].textContent;

            if (updatedData.tglpengajuan) {
                row.cells[4].textContent = updatedData.tglpengajuan;
            }

            // Update kolom LPJ
            const lpjCell = row.cells[7];
            const lpjValue = updatedData.lpj || 'Belum Terlapor';

            if (lpjValue === 'Belum Terlapor') {
                lpjCell.innerHTML = `
                    <span class="custom-spj-badge custom-badge-warning" style="font-size: 10px !important; padding: 3px 8px !important; font-weight: 500 !important;">
                        <i class="fa fa-warning"></i> ${lpjValue}
                    </span>
                `;
            } else {
                lpjCell.innerHTML = `
                    <span class="custom-spj-badge custom-badge-success" style="font-size: 10px !important; padding: 3px 8px !important; font-weight: 500 !important;">
                        <i class="fa fa-check-square"></i> ${lpjValue}
                    </span>
                `;
            }

            // Reset tombol update status
            setTimeout(() => {
                resetUpdateStatusButton(itemId);
            }, 100);

            // Tambahkan efek visual untuk menunjukkan data telah diupdate
            row.classList.add('updated-row');
            setTimeout(() => {
                row.classList.remove('updated-row');
            }, 1500);
        }

        // ==================== UPDATE STATUS (modal terpadu) ====================
        const STATUS_STEPS = [
            'Diterima Dikeuangan', 'Diproses Dikeuangan', 'Terbit SPBY', 'Validasi PPK',
            'Cetak Kwitansi', 'Proses Pencairan', 'Dana Sudah Ada', 'Selesai'
        ];
        const STATUS_SHORT = {
            'Diterima Dikeuangan': 'Diterima', 'Diproses Dikeuangan': 'Diproses', 'Terbit SPBY': 'SPBY',
            'Validasi PPK': 'Validasi', 'Cetak Kwitansi': 'Kwitansi', 'Proses Pencairan': 'Pencairan', 'Dana Sudah Ada': 'Dana Ada', 'Selesai': 'Selesai'
        };
        const STATUS_DESC = {
            'Diterima Dikeuangan': 'Surat diterima dan diverifikasi di keuangan.',
            'Diproses Dikeuangan': 'Surat sedang diproses bagian keuangan.',
            'Terbit SPBY': 'Surat Perintah Bayar (SPBY) diterbitkan.',
            'Validasi PPK': 'Menunggu validasi Pejabat Pembuat Komitmen.',
            'Cetak Kwitansi': 'Kwitansi pembayaran disiapkan.',
            'Proses Pencairan': 'Dana dalam proses pencairan di bank/menunggu GU.',
            'Dana Sudah Ada': 'Dana siap untuk diambil di bendahara.',
            'Selesai': 'Dana sudah dicairkan oleh PUMK.'
        };
        // Deskripsi sebelum status benar-benar diubah: notifikasi "Dana sudah dicairkan
        // oleh PUMK." hanya boleh muncul setelah status Selesai tersimpan.
        const STATUS_TARGET_DESC = Object.assign({}, STATUS_DESC, {
            'Selesai': 'Menandai pengajuan telah selesai setelah dana dicairkan.'
        });
        const STATUS_TONE = {
            'Diterima Dikeuangan': 'blue', 'Diproses Dikeuangan': 'blue', 'Terbit SPBY': 'yellow',
            'Validasi PPK': 'blue', 'Cetak Kwitansi': 'blue', 'Proses Pencairan': 'yellow', 'Dana Sudah Ada': 'yellow', 'Selesai': 'green'
        };

        function statusPill(status) {
            return '<span class="ustatus-pill ustatus-pill--' + (STATUS_TONE[status] || 'blue') + '">' + status + '</span>';
        }

        function fmtDuration(seconds) {
            let sec = Math.max(0, Math.round(Number(seconds) || 0));
            if (sec < 60) return sec + ' detik';
            const d = Math.floor(sec / 86400); sec %= 86400;
            const h = Math.floor(sec / 3600); sec %= 3600;
            const m = Math.floor(sec / 60);
            const parts = [];
            if (d) parts.push(d + ' hari');
            if (h) parts.push(h + ' jam');
            if (m) parts.push(m + ' menit');
            return parts.join(' ') || '0 menit';
        }

        function pad2(n) { return (n < 10 ? '0' : '') + n; }

        function toLocalInputValue(d) {
            return d.getFullYear() + '-' + pad2(d.getMonth() + 1) + '-' + pad2(d.getDate()) + 'T' + pad2(d.getHours()) + ':' + pad2(d.getMinutes()) + ':' + pad2(d.getSeconds());
        }

        function showUpdateConfirmFromBadge(suratId, noSurat) {
            const badge = document.getElementById('status-badge-' + suratId);
            if (!badge) {
                showAlert('Gagal membaca status terkini', 'danger');
                return;
            }
            const row = document.getElementById('row-' + suratId);
            const linked = !!(row && row.getAttribute('data-sipagu') === '1');
            $.ajax({
                url: '<?= site_url('pengajuan/status_info/') ?>' + suratId,
                type: 'GET',
                dataType: 'json',
                success: function (res) {
                    if (!res || res.status !== 'success' || !res.data) {
                        showAlert((res && res.message) ? res.message : 'Gagal memuat informasi status.', 'danger');
                        return;
                    }
                    showUpdateConfirm(suratId, noSurat, res.data, linked);
                },
                error: function () {
                    showAlert('Gagal memuat informasi status.', 'danger');
                }
            });
        }

        function showUpdateConfirm(suratId, noSurat, info, linked) {
            const targets = Array.isArray(info.targets) ? info.targets : [];
            if (!targets.length) {
                showAlert('Status sudah Selesai.', 'warning');
                return;
            }
            const targetMap = {};
            targets.forEach(function (t) { targetMap[t.status] = t; });
            const currentStatus = info.current_status || '';
            let selected = targets[0].status;

            currentUpdateData = {
                suratId: suratId,
                noSurat: noSurat,
                currentStatus: currentStatus,
                nextStatus: selected,
                direct: false,
                linked: !!linked,
                info: info
            };

            function buildFlow() {
                const curIdx = STATUS_STEPS.indexOf(currentStatus);
                return STATUS_STEPS.map(function (s, i) {
                    if (i < curIdx) {
                        return '<div class="ustatus-step is-done"><span class="ustatus-step__dot">' + Agro.ui.icon('check', 12) + '</span><span class="ustatus-step__label">' + (STATUS_SHORT[s] || s) + '</span></div>';
                    }
                    if (i === curIdx) {
                        return '<div class="ustatus-step is-current"><span class="ustatus-step__dot">' + (i + 1) + '</span><span class="ustatus-step__label">' + (STATUS_SHORT[s] || s) + '</span></div>';
                    }
                    const t = targetMap[s];
                    if (!t) {
                        return '<div class="ustatus-step is-wait"><span class="ustatus-step__dot">' + (i + 1) + '</span><span class="ustatus-step__label">' + (STATUS_SHORT[s] || s) + '</span></div>';
                    }
                    const isSel = s === selected;
                    const cls = 'ustatus-step is-future' + (isSel ? ' is-target' : '') + (t.eligible ? '' : ' is-locked');
                    const dot = t.eligible ? (i + 1) : Agro.ui.icon('lock', 12);
                    let meta = 'berikutnya';
                    if (t.direct) {
                        if (t.eligible) meta = info.can_edit_timestamps ? 'atur waktu' : ('min ' + fmtDuration(t.required_detik));
                        else if (!t.jump_allowed) meta = 'mulai Diproses';
                        else meta = 'sisa ' + fmtDuration(t.remaining_detik);
                    }
                    const title = t.eligible
                        ? (info.can_edit_timestamps && t.direct
                            ? ('Pilih tahap ' + (STATUS_SHORT[s] || s) + ' (atur tanggal & jam manual)')
                            : ('Pilih tahap ' + (STATUS_SHORT[s] || s)))
                        : (!t.jump_allowed
                            ? 'Lompat status dapat dilakukan mulai dari tahap Diproses Keuangan'
                            : ('Belum memenuhi interval waktu; sisa ' + fmtDuration(t.remaining_detik)));
                    return '<button type="button" class="' + cls + '" data-status-target="' + s + '"' + (t.eligible ? '' : ' disabled') + ' title="' + title + '">' +
                        '<span class="ustatus-step__dot">' + dot + '</span>' +
                        '<span class="ustatus-step__label">' + (STATUS_SHORT[s] || s) + '</span>' +
                        '<span class="ustatus-step__meta">' + meta + '</span>' +
                    '</button>';
                }).join('');
            }

            function infoHTML() {
                const t = targetMap[selected];
                if (!t) return '';
                if (!t.direct) {
                    return '<div class="ustatus-info">Tahap berikutnya — alur biasa tanpa syarat interval.</div>';
                }
                if (info.can_edit_timestamps) {
                    return '<div class="ustatus-info">Lompatan manual Administrator — tentukan tanggal &amp; jam tiap tahap di bawah; sistem tidak memakai timestamp otomatis.</div>';
                }
                return '<div class="ustatus-info ' + (t.eligible ? 'ustatus-info--ok' : 'ustatus-info--warn') + '">' +
                    (t.eligible ? '<strong>Syarat interval terpenuhi.</strong> ' : '<strong>Interval belum terpenuhi.</strong> ') +
                    'Minimal waktu untuk lompat ke tahap ' + (STATUS_SHORT[selected] || selected) + ': <strong>' + fmtDuration(t.required_detik) + '</strong>. ' +
                    'Waktu sejak update terakhir: <strong>' + fmtDuration(info.elapsed_detik) + '</strong>.' +
                    (t.eligible ? ' Waktu tahap yang dilewati dicatat otomatis sesuai interval.' : ' Sisa waktu: <strong>' + fmtDuration(t.remaining_detik) + '</strong>.') +
                    '</div>';
            }

            function linkedNoteHTML() {
                return (selected === 'Selesai' && linked)
                    ? '<div class="ustatus-note">' + Agro.ui.icon('info', 15) + '<span>Pengajuan terkait di SIPAGU otomatis ditandai <strong>Dicairkan</strong>.</span></div>'
                    : '';
            }

            function manualTimesHTML() {
                if (!info.can_edit_timestamps) return '';
                const t = targetMap[selected];
                if (!t || !t.direct) return '';
                const curIdx = STATUS_STEPS.indexOf(currentStatus);
                const targetIdx = STATUS_STEPS.indexOf(selected);
                const stages = STATUS_STEPS.slice(curIdx + 1, targetIdx + 1);
                const lastDate = new Date(String(info.last_update_at || '').replace(' ', 'T'));
                let cursor = isNaN(lastDate.getTime()) ? new Date() : new Date(lastDate.getTime());
                const now = new Date();
                const rows = stages.map(function (st) {
                    const tm = targetMap[st];
                    const min = tm && tm.min_detik ? Number(tm.min_detik) : 0;
                    if (min > 0) {
                        cursor = new Date(cursor.getTime() + min * 1000);
                    } else if (cursor.getTime() < now.getTime()) {
                        cursor = new Date(now.getTime());
                    }
                    return '<label class="ustatus-manual__row"><span>' + Agro.ui.escape(st) + '</span>' +
                        '<input type="datetime-local" step="1" class="form-control form-control-sm ustatus-manual__input" data-manual-status="' + Agro.ui.escape(st) + '" value="' + toLocalInputValue(cursor) + '"></label>';
                }).join('');
                return '<div class="ustatus-manual" id="ustatusManual">' +
                    '<div class="ustatus-manual__title">Waktu tiap tahap <span>Dapat diubah manual oleh Administrator</span></div>' +
                    rows +
                '</div>';
            }

            const hintText = info.can_edit_timestamps
                ? 'Pilih tahap tujuan. Administrator dapat mengatur tanggal &amp; jam tiap tahap pada lompatan.'
                : 'Pilih tahap tujuan. Lompatan lebih dari satu tahap mengikuti syarat interval waktu tiap proses.';

            const content = '<div class="ustatus">' +
                '<div class="ustatus__flow" id="ustatusFlow">' + buildFlow() + '</div>' +
                '<p class="ustatus__hint">' + hintText + '</p>' +
                '<div class="ustatus__change">' +
                    '<div class="ustatus__card"><span>Status saat ini</span>' + statusPill(currentStatus) + '</div>' +
                    '<span class="ustatus__arrow">' + Agro.ui.icon('arrowRight', 18) + '</span>' +
                    '<div class="ustatus__card ustatus__card--next"><span>Status baru</span><span id="ustatusNextPill">' + statusPill(selected) + '</span></div>' +
                '</div>' +
                '<p class="ustatus__desc" id="ustatusDesc">' + (STATUS_TARGET_DESC[selected] || '') + '</p>' +
                '<div id="ustatusManualWrap">' + manualTimesHTML() + '</div>' +
                '<div id="ustatusIntervalInfo">' + infoHTML() + '</div>' +
                '<div id="ustatusLinkedNote">' + linkedNoteHTML() + '</div>' +
                '<p class="ustatus__meta">Update terakhir: ' + Agro.ui.escape(info.last_update_at || '-') + ' · Perubahan tercatat pada alur status surat.</p>' +
            '</div>';

            Agro.ui.open({
                title: 'Perbarui Status Pengajuan',
                subtitle: 'Surat No. ' + Agro.ui.escape(noSurat),
                size: 'md',
                content: content,
                footer: '<button type="button" class="ui-modal__btn ui-modal__btn--ghost" data-ui-modal-close>Batal</button>' +
                        '<button type="button" class="ui-modal__btn ui-modal__btn--primary" id="btnUpdateStatusConfirm">' + Agro.ui.icon('checkCircle', 15) + ' Ya, Perbarui Status</button>'
            });

            function paint() {
                const t = targetMap[selected];
                currentUpdateData.nextStatus = selected;
                currentUpdateData.direct = !!(t && t.direct);
                const flowEl = document.getElementById('ustatusFlow');
                if (flowEl) flowEl.innerHTML = buildFlow();
                const pill = document.getElementById('ustatusNextPill');
                if (pill) pill.innerHTML = statusPill(selected);
                const desc = document.getElementById('ustatusDesc');
                if (desc) desc.textContent = STATUS_TARGET_DESC[selected] || '';
                const inf = document.getElementById('ustatusIntervalInfo');
                if (inf) inf.innerHTML = infoHTML();
                const mw = document.getElementById('ustatusManualWrap');
                if (mw) mw.innerHTML = manualTimesHTML();
                const ln = document.getElementById('ustatusLinkedNote');
                if (ln) ln.innerHTML = linkedNoteHTML();
                const btn = document.getElementById('btnUpdateStatusConfirm');
                if (btn) {
                    const label = (t && t.direct) ? 'Langsung ke ' + (STATUS_SHORT[selected] || selected) : 'Ya, Perbarui Status';
                    btn.innerHTML = Agro.ui.icon('checkCircle', 15) + ' ' + Agro.ui.escape(label);
                }
            }

            const flowEl = document.getElementById('ustatusFlow');
            if (flowEl) {
                flowEl.addEventListener('click', function (ev) {
                    const btn = ev.target.closest('[data-status-target]');
                    if (!btn || btn.disabled) return;
                    const st = btn.getAttribute('data-status-target');
                    if (targetMap[st] && targetMap[st].eligible) {
                        selected = st;
                        paint();
                    }
                });
            }
        }

        function collectManualTimestamps() {
            const d = currentUpdateData || {};
            const inputs = Array.prototype.slice.call(document.querySelectorAll('#ustatusManual [data-manual-status]'));
            const map = {};
            const errs = [];
            if (!inputs.length) {
                return { map: map, errs: ['Waktu tiap tahap wajib diisi.'] };
            }
            let prev = null;
            let prevLabel = '';
            const lastDate = d.info && d.info.last_update_at ? new Date(String(d.info.last_update_at).replace(' ', 'T')) : null;
            inputs.forEach(function (inp) {
                const st = inp.getAttribute('data-manual-status');
                const val = inp.value;
                const label = (STATUS_SHORT[st] || st);
                if (!val) {
                    errs.push('Waktu tahap ' + label + ' wajib diisi.');
                    return;
                }
                const dt = new Date(val);
                if (isNaN(dt.getTime())) {
                    errs.push('Waktu tahap ' + label + ' tidak valid.');
                    return;
                }
                if (prev && dt.getTime() < prev.getTime()) {
                    errs.push('Waktu tahap ' + label + ' tidak boleh lebih awal dari tahap ' + prevLabel + '.');
                }
                if (!prev && lastDate && !isNaN(lastDate.getTime()) && dt.getTime() < lastDate.getTime()) {
                    errs.push('Waktu tahap ' + label + ' tidak boleh lebih awal dari update status terakhir (' + d.info.last_update_at + ').');
                }
                map[st] = val.replace('T', ' ') + (val.length === 16 ? ':00' : '');
                prev = dt;
                prevLabel = label;
            });
            return { map: map, errs: errs };
        }

        // ==================== UPDATE KOLEKTIF (banyak pengajuan sekaligus) ====================
        let collectiveUpdateState = {
            items: [],
            selected: {},
            step: 1,
            target: '',
            search: '',
            canEdit: false,
            serverTime: ''
        };

        function setAgroModalFooter(html) {
            const foot = document.querySelector('#uiModalRoot .ui-modal__foot');
            if (foot) foot.innerHTML = html;
        }

        function collectiveSelectedItems() {
            return collectiveUpdateState.items.filter(function (it) {
                return !!collectiveUpdateState.selected[String(it.id)];
            });
        }

        function collectiveFilteredItems() {
            const q = String(collectiveUpdateState.search || '').trim().toLowerCase();
            if (!q) return collectiveUpdateState.items;
            return collectiveUpdateState.items.filter(function (it) {
                const hay = [it.noSurat, it.kegiatan, it.rinci, it.status, STATUS_SHORT[it.status] || ''].join(' ').toLowerCase();
                return hay.indexOf(q) !== -1;
            });
        }

        function collectiveTargetInfo(item, status) {
            const targets = (item && item.info && Array.isArray(item.info.targets)) ? item.info.targets : [];
            for (let i = 0; i < targets.length; i++) {
                if (targets[i].status === status) return targets[i];
            }
            return null;
        }

        function collectiveCommonTargets() {
            const selected = collectiveSelectedItems();
            if (!selected.length) return [];
            return STATUS_STEPS.filter(function (st) {
                return selected.every(function (it) {
                    const t = collectiveTargetInfo(it, st);
                    return !!(t && t.eligible);
                });
            });
        }

        function collectiveShowError(msg) {
            const el = document.getElementById('ukolError');
            if (el) {
                el.innerHTML = '<div class="ustatus-info ustatus-info--warn">' + Agro.ui.icon('warning', 14) +
                    ' <strong>Gagal:</strong> ' + Agro.ui.escape(msg) + '</div>';
                const body = document.getElementById('uiModalBody');
                if (body) body.scrollTop = 0;
            } else {
                Agro.ui.alert({ icon: 'error', title: 'Gagal memperbarui status', message: msg });
            }
        }

        function openCollectiveUpdate() {
            Agro.ui.open({
                title: 'Update Kolektif Status Pengajuan',
                subtitle: 'Perbarui status beberapa pengajuan sekaligus',
                size: 'lg',
                content: '<div class="ukol" id="ukolRoot"><div class="ukol-empty">Memuat data pengajuan...</div></div>',
                footer: '<button type="button" class="ui-modal__btn ui-modal__btn--ghost" data-ui-modal-close>Batal</button>'
            });
            $.ajax({
                url: '<?= site_url('pengajuan/collective_info') ?>',
                type: 'GET',
                dataType: 'json',
                success: function (res) {
                    const root = document.getElementById('ukolRoot');
                    if (!root) return;
                    if (!res || res.status !== 'success' || !res.data) {
                        root.innerHTML = '<div class="ustatus-info ustatus-info--warn"><strong>Gagal memuat data.</strong> ' +
                            Agro.ui.escape((res && res.message) ? res.message : 'Terjadi kesalahan saat memuat pengajuan.') + '</div>';
                        setAgroModalFooter('<button type="button" class="ui-modal__btn ui-modal__btn--ghost" data-ui-modal-close>Tutup</button>');
                        return;
                    }
                    collectiveUpdateState = {
                        items: Array.isArray(res.data.items) ? res.data.items : [],
                        selected: {},
                        step: 1,
                        target: '',
                        search: '',
                        canEdit: !!res.data.can_edit_timestamps,
                        serverTime: res.data.server_time || ''
                    };
                    renderCollectiveStep1();
                },
                error: function () {
                    const root = document.getElementById('ukolRoot');
                    if (root) {
                        root.innerHTML = '<div class="ustatus-info ustatus-info--warn"><strong>Gagal memuat data.</strong> Koneksi ke server bermasalah.</div>';
                        setAgroModalFooter('<button type="button" class="ui-modal__btn ui-modal__btn--ghost" data-ui-modal-close>Tutup</button>');
                    }
                }
            });
        }

        function renderCollectiveStep1() {
            const root = document.getElementById('ukolRoot');
            if (!root) return;
            collectiveUpdateState.step = 1;
            collectiveUpdateState.target = '';
            if (!collectiveUpdateState.items.length) {
                root.innerHTML = '<div class="ukol"><div class="ukol-empty">Tidak ada pengajuan yang dapat diperbarui. Semua pengajuan pada periode ini sudah berstatus <strong>Selesai</strong>.</div></div>';
                setAgroModalFooter('<button type="button" class="ui-modal__btn ui-modal__btn--ghost" data-ui-modal-close>Tutup</button>');
                return;
            }
            root.innerHTML = '<div class="ukol">' +
                '<p class="ukol-hint">Centang pengajuan yang ingin diperbarui statusnya secara bersamaan, lalu klik <strong>Lanjut Pilih Status</strong>.</p>' +
                '<div class="ukol-toolbar">' +
                    '<div class="ukol-search"><input type="search" id="ukolSearch" autocomplete="off" placeholder="Cari no surat, kegiatan, rincian, atau status..." value="' + Agro.ui.escape(collectiveUpdateState.search) + '"></div>' +
                '</div>' +
                '<div class="ukol-bulk">' +
                    '<label class="ukol-checkall"><input type="checkbox" id="ukolAll"> Pilih semua yang tampil</label>' +
                    '<span class="ukol-count" id="ukolCount">0 dipilih</span>' +
                '</div>' +
                '<div class="ukol-list" id="ukolList"></div>' +
            '</div>';
            setAgroModalFooter('<button type="button" class="ui-modal__btn ui-modal__btn--ghost" data-ui-modal-close>Batal</button>' +
                '<button type="button" class="ui-modal__btn ui-modal__btn--primary" id="btnCollectiveNext" disabled>Lanjut Pilih Status</button>');
            renderCollectiveList();
        }

        function renderCollectiveList() {
            const listEl = document.getElementById('ukolList');
            if (!listEl) return;
            const filtered = collectiveFilteredItems();
            if (!filtered.length) {
                listEl.innerHTML = '<div class="ukol-empty">Tidak ada pengajuan yang cocok dengan pencarian.</div>';
            } else {
                listEl.innerHTML = filtered.map(function (it) {
                    const checked = !!collectiveUpdateState.selected[String(it.id)];
                    return '<label class="ukol-item' + (checked ? ' is-checked' : '') + '">' +
                        '<input type="checkbox" data-ukol-id="' + it.id + '"' + (checked ? ' checked' : '') + '>' +
                        '<span class="ukol-item__body">' +
                            '<span class="ukol-item__top"><span class="ukol-item__no">No. ' + Agro.ui.escape(it.noSurat) + '</span>' + statusPill(it.status) + '</span>' +
                            '<span class="ukol-item__meta">' + Agro.ui.escape(it.kegiatan || '-') + (it.rinci ? ' · ' + Agro.ui.escape(it.rinci) : '') + '</span>' +
                        '</span>' +
                    '</label>';
                }).join('');
            }
            updateCollectiveStep1Controls();
        }

        function updateCollectiveStep1Controls() {
            const selected = collectiveSelectedItems();
            const filtered = collectiveFilteredItems();
            const countEl = document.getElementById('ukolCount');
            if (countEl) countEl.textContent = selected.length + ' dipilih';
            const allEl = document.getElementById('ukolAll');
            if (allEl) {
                let visibleSelected = 0;
                filtered.forEach(function (it) {
                    if (collectiveUpdateState.selected[String(it.id)]) visibleSelected++;
                });
                allEl.checked = filtered.length > 0 && visibleSelected === filtered.length;
                allEl.indeterminate = visibleSelected > 0 && visibleSelected < filtered.length;
                allEl.disabled = filtered.length === 0;
            }
            const nextBtn = document.getElementById('btnCollectiveNext');
            if (nextBtn) {
                nextBtn.disabled = selected.length === 0;
                nextBtn.innerHTML = Agro.ui.icon('arrowRight', 15) + ' Lanjut Pilih Status' + (selected.length ? ' (' + selected.length + ')' : '');
            }
        }

        function collectiveTargetMeta(selected, st) {
            let nextCount = 0;
            let jumpCount = 0;
            selected.forEach(function (it) {
                const t = collectiveTargetInfo(it, st);
                if (t && t.is_next) nextCount++; else jumpCount++;
            });
            if (!jumpCount) return 'Tahap berikutnya untuk semua pengajuan';
            if (collectiveUpdateState.canEdit) {
                return (nextCount ? nextCount + ' tahap berikutnya · ' : '') + jumpCount + ' lompat tahap · waktu diatur manual';
            }
            return (nextCount ? nextCount + ' tahap berikutnya · ' : '') + jumpCount + ' lompat tahap · interval terpenuhi';
        }

        function collectiveManualTimesHTML(jumpItems, target) {
            const now = new Date();
            const blocks = jumpItems.map(function (it) {
                const info = it.info || {};
                const targetMap = {};
                (info.targets || []).forEach(function (t) { targetMap[t.status] = t; });
                const curIdx = STATUS_STEPS.indexOf(it.status);
                const targetIdx = STATUS_STEPS.indexOf(target);
                const stages = STATUS_STEPS.slice(curIdx + 1, targetIdx + 1);
                const lastDate = new Date(String(info.last_update_at || '').replace(' ', 'T'));
                let cursor = isNaN(lastDate.getTime()) ? new Date(now.getTime()) : new Date(lastDate.getTime());
                const inputs = stages.map(function (st) {
                    const tm = targetMap[st];
                    const min = tm && tm.min_detik ? Number(tm.min_detik) : 0;
                    if (min > 0) {
                        cursor = new Date(cursor.getTime() + min * 1000);
                    } else if (cursor.getTime() < now.getTime()) {
                        cursor = new Date(now.getTime());
                    }
                    return '<label class="ukol-manual__row"><span>' + Agro.ui.escape(st) + '</span>' +
                        '<input type="datetime-local" step="1" class="ukol-manual__input" data-ukol-manual-id="' + it.id + '" data-manual-status="' + Agro.ui.escape(st) + '" value="' + toLocalInputValue(cursor) + '"></label>';
                }).join('');
                return '<div class="ukol-manual__item" data-ukol-manual-item="' + it.id + '">' +
                    '<div class="ukol-manual__head"><strong>No. ' + Agro.ui.escape(it.noSurat) + '</strong><span>' + Agro.ui.escape(it.status) + ' → ' + Agro.ui.escape(target) + '</span></div>' +
                    inputs +
                '</div>';
            }).join('');
            return '<div class="ukol-manual" id="ukolManual">' +
                '<div class="ustatus-manual__title">Waktu tiap tahap <span>Dapat diubah manual oleh Administrator</span></div>' +
                blocks +
            '</div>';
        }

        function collectiveTargetDetailHTML() {
            const target = collectiveUpdateState.target;
            if (!target) {
                return '<div class="ukol-empty ukol-empty--small">Pilih status tujuan di atas untuk melihat detail perubahan.</div>';
            }
            const selected = collectiveSelectedItems();
            const jumpItems = selected.filter(function (it) {
                const t = collectiveTargetInfo(it, target);
                return !!(t && !t.is_next);
            });
            const hasLinkedSelesai = target === 'Selesai' && selected.some(function (it) { return !!it.linked; });
            let html = '<div class="ukol-detail">' +
                '<p class="ustatus__desc">' + Agro.ui.escape(STATUS_TARGET_DESC[target] || '') + '</p>';
            if (!jumpItems.length) {
                html += '<div class="ustatus-info">Semua pengajuan yang dipilih akan naik ke tahap berikutnya — waktu dicatat saat diperbarui.</div>';
            } else if (collectiveUpdateState.canEdit) {
                html += '<div class="ustatus-info">Lompatan manual Administrator — tentukan tanggal &amp; jam tiap tahap untuk pengajuan yang lompat tahap; sistem tidak memakai timestamp otomatis.</div>';
                html += collectiveManualTimesHTML(jumpItems, target);
            } else {
                html += '<div class="ustatus-info ustatus-info--ok"><strong>Syarat interval terpenuhi untuk semua pengajuan yang dipilih.</strong> Waktu tahap yang dilewati dicatat otomatis sesuai interval masing-masing pengajuan.</div>';
            }
            if (hasLinkedSelesai) {
                html += '<div class="ustatus-note">' + Agro.ui.icon('info', 15) + '<span>Pengajuan terkait di SIPAGU otomatis ditandai <strong>Dicairkan</strong>.</span></div>';
            }
            html += '</div>';
            return html;
        }

        function updateCollectiveStep2Controls() {
            const btn = document.getElementById('btnCollectiveSubmit');
            if (!btn) return;
            const selected = collectiveSelectedItems();
            const common = collectiveCommonTargets();
            const hasTarget = !!collectiveUpdateState.target && common.indexOf(collectiveUpdateState.target) !== -1;
            btn.disabled = !hasTarget || !selected.length;
            btn.innerHTML = Agro.ui.icon('checkCircle', 15) + ' Perbarui' + (selected.length ? ' ' + selected.length : '') + ' Pengajuan';
        }

        function renderCollectiveStep2() {
            const root = document.getElementById('ukolRoot');
            if (!root) return;
            collectiveUpdateState.step = 2;
            const selected = collectiveSelectedItems();
            const common = collectiveCommonTargets();
            if (collectiveUpdateState.target && common.indexOf(collectiveUpdateState.target) === -1) {
                collectiveUpdateState.target = '';
            }
            const chips = selected.map(function (it) {
                return '<span class="ukol-chip">' + Agro.ui.escape(it.noSurat) + ' · ' + Agro.ui.escape(STATUS_SHORT[it.status] || it.status) + '</span>';
            }).join('');
            let targetsHTML;
            if (!common.length) {
                targetsHTML = '<div class="ustatus-info ustatus-info--warn"><strong>Tidak ada status tujuan yang dapat diterapkan ke semua pengajuan yang dipilih.</strong> Pengajuan memiliki tahap berbeda atau interval waktunya belum terpenuhi. Kembali dan ubah pilihan pengajuan.</div>';
            } else {
                targetsHTML = '<div class="ukol-targets">' + common.map(function (st) {
                    const idx = STATUS_STEPS.indexOf(st) + 1;
                    return '<button type="button" class="ukol-target' + (collectiveUpdateState.target === st ? ' is-selected' : '') + '" data-ukol-target="' + Agro.ui.escape(st) + '" title="' + Agro.ui.escape(STATUS_TARGET_DESC[st] || '') + '">' +
                        '<span class="ukol-target__dot">' + idx + '</span>' +
                        '<span><span class="ukol-target__label">' + Agro.ui.escape(st) + '</span>' +
                        '<span class="ukol-target__meta">' + Agro.ui.escape(collectiveTargetMeta(selected, st)) + '</span></span>' +
                    '</button>';
                }).join('') + '</div>';
            }
            root.innerHTML = '<div class="ukol">' +
                '<div id="ukolError"></div>' +
                '<div class="ukol-summary">' +
                    '<div><div class="ukol-summary__text">' + selected.length + ' pengajuan dipilih</div><div class="ukol-summary__chips">' + chips + '</div></div>' +
                    '<button type="button" class="ukol-linkbtn" id="btnCollectiveChange">Ubah pilihan</button>' +
                '</div>' +
                '<div class="ukol-section">' +
                    '<div class="ukol-section__title">Pilih status tujuan</div>' +
                    targetsHTML +
                '</div>' +
                '<div id="ukolTargetDetail">' + collectiveTargetDetailHTML() + '</div>' +
            '</div>';
            setAgroModalFooter('<button type="button" class="ui-modal__btn ui-modal__btn--ghost" id="btnCollectiveBack">Kembali</button>' +
                '<button type="button" class="ui-modal__btn ui-modal__btn--primary" id="btnCollectiveSubmit" disabled>Perbarui Pengajuan</button>');
            updateCollectiveStep2Controls();
        }

        function collectiveCollectManual(target, jumpItems) {
            const byId = {};
            const errs = [];
            jumpItems.forEach(function (it) {
                const inputs = Array.prototype.slice.call(document.querySelectorAll('#ukolManual [data-ukol-manual-id="' + it.id + '"]'));
                const map = {};
                if (!inputs.length) {
                    errs.push('Waktu tiap tahap untuk No. ' + it.noSurat + ' wajib diisi.');
                    return;
                }
                let prev = null;
                let prevLabel = '';
                const lastDate = it.info && it.info.last_update_at ? new Date(String(it.info.last_update_at).replace(' ', 'T')) : null;
                inputs.forEach(function (inp) {
                    const st = inp.getAttribute('data-manual-status');
                    const label = STATUS_SHORT[st] || st;
                    const val = inp.value;
                    if (!val) {
                        errs.push('No. ' + it.noSurat + ': waktu tahap ' + label + ' wajib diisi.');
                        return;
                    }
                    const dt = new Date(val);
                    if (isNaN(dt.getTime())) {
                        errs.push('No. ' + it.noSurat + ': waktu tahap ' + label + ' tidak valid.');
                        return;
                    }
                    if (prev && dt.getTime() < prev.getTime()) {
                        errs.push('No. ' + it.noSurat + ': waktu tahap ' + label + ' tidak boleh lebih awal dari tahap ' + prevLabel + '.');
                    }
                    if (!prev && lastDate && !isNaN(lastDate.getTime()) && dt.getTime() < lastDate.getTime()) {
                        errs.push('No. ' + it.noSurat + ': waktu tahap ' + label + ' tidak boleh lebih awal dari update terakhir (' + it.info.last_update_at + ').');
                    }
                    map[st] = val.replace('T', ' ') + (val.length === 16 ? ':00' : '');
                    prev = dt;
                    prevLabel = label;
                });
                byId[it.id] = map;
            });
            return { map: byId, errs: errs };
        }

        function renderCollectiveSuccess(updated, target) {
            const root = document.getElementById('ukolRoot');
            if (!root) return;
            const listHtml = updated.map(function (u) {
                return '<span class="ukol-chip">' + Agro.ui.escape(u.noSurat || ('#' + u.id)) + '</span>';
            }).join('');
            root.innerHTML = '<div class="ustatus-success">' +
                '<span class="ustatus-success__icon">' + Agro.ui.icon('check', 26) + '</span>' +
                '<h3>' + updated.length + ' pengajuan berhasil diperbarui</h3>' +
                '<div class="ustatus-success__row"><span>Status baru</span>' + statusPill(target) + '</div>' +
                '<p>' + Agro.ui.escape(STATUS_DESC[target] || '') + '</p>' +
                (listHtml ? '<div class="ukol-success-list">' + listHtml + '</div>' : '') +
                (target === 'Selesai' ? '<p class="ustatus-success__note">Pengajuan SIPAGU terkait (jika ada) ditandai Dicairkan.</p>' : '') +
            '</div>';
            setAgroModalFooter('<button type="button" class="ui-modal__btn ui-modal__btn--primary" data-ui-modal-close>Tutup</button>');
        }

        function submitCollectiveUpdate() {
            const selected = collectiveSelectedItems();
            const target = collectiveUpdateState.target;
            if (!selected.length || !target) return;
            if (collectiveCommonTargets().indexOf(target) === -1) {
                collectiveShowError('Status tujuan tidak dapat diterapkan ke semua pengajuan yang dipilih.');
                return;
            }
            const postData = {
                ids: JSON.stringify(selected.map(function (it) { return it.id; })),
                new_status: target
            };
            const jumpItems = selected.filter(function (it) {
                const t = collectiveTargetInfo(it, target);
                return !!(t && !t.is_next);
            });
            if (collectiveUpdateState.canEdit && jumpItems.length) {
                const mt = collectiveCollectManual(target, jumpItems);
                if (mt.errs.length) {
                    collectiveShowError(mt.errs.join(' '));
                    return;
                }
                postData.timestamps = JSON.stringify(mt.map);
            }
            const btn = document.getElementById('btnCollectiveSubmit');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Memproses...';
            }
            $.ajax({
                url: '<?= site_url('pengajuan/update_status_collective') ?>',
                type: 'POST',
                dataType: 'json',
                data: postData,
                success: function (res) {
                    if (res && res.status === 'success') {
                        const updated = Array.isArray(res.updated) ? res.updated : [];
                        updated.forEach(function (u) {
                            updateStatusDisplay(u.id, u.new_status || target, u.tglcair);
                            resetUpdateStatusButton(u.id);
                        });
                        renderCollectiveSuccess(updated, target);
                    } else {
                        updateCollectiveStep2Controls();
                        collectiveShowError((res && res.message) ? res.message : 'Gagal memperbarui status pengajuan.');
                    }
                },
                error: function () {
                    updateCollectiveStep2Controls();
                    collectiveShowError('Koneksi ke server bermasalah.');
                }
            });
        }

        function updateStatusDisplay(suratId, newStatus, tglCairRaw) {
            const statusBadge = document.getElementById('status-badge-' + suratId);
            if (statusBadge) {
                statusBadge.textContent = STATUS_SHORT[newStatus] || newStatus;
                statusBadge.className = 'custom-status-badge ' + getStatusColorClass(newStatus);
                statusBadge.setAttribute('data-status', newStatus);
                statusBadge.setAttribute('title', newStatus);
            }
            if (newStatus === 'Selesai') {
                const tglCairCell = document.getElementById('tglcair-' + suratId);
                if (tglCairCell) {
                    let formattedDateTime = '';
                    if (tglCairRaw && tglCairRaw !== 'Belum Cair') {
                        const dt = new Date(String(tglCairRaw).replace(' ', 'T'));
                        if (!isNaN(dt.getTime())) {
                            formattedDateTime = dt.toLocaleString('id-ID', {
                                day: '2-digit', month: '2-digit', year: 'numeric',
                                hour: '2-digit', minute: '2-digit', second: '2-digit'
                            });
                        } else {
                            formattedDateTime = String(tglCairRaw);
                        }
                    }
                    if (!formattedDateTime) {
                        const now = new Date();
                        formattedDateTime = now.toLocaleString('id-ID', {
                            day: '2-digit', month: '2-digit', year: 'numeric',
                            hour: '2-digit', minute: '2-digit', second: '2-digit'
                        });
                    }
                    tglCairCell.innerHTML = '<strong>' + Agro.ui.escape(formattedDateTime) + '</strong>';
                }
            }
        }

        function processStatusUpdate() {
            const d = currentUpdateData;
            if (!d || !d.suratId) return;
            const postData = { new_status: d.nextStatus };
            if (d.direct && d.info && d.info.can_edit_timestamps) {
                const mt = collectManualTimestamps();
                if (mt.errs.length) {
                    Agro.ui.alert({ icon: 'error', title: 'Waktu tidak valid', message: mt.errs.join(' ') });
                    return;
                }
                postData.timestamps = JSON.stringify(mt.map);
            }
            const confirmBtn = document.getElementById('btnUpdateStatusConfirm');
            if (confirmBtn) {
                confirmBtn.disabled = true;
                confirmBtn.innerHTML = 'Memproses...';
            }
            $.ajax({
                url: '<?= site_url('pengajuan/update_status_ajax/') ?>' + d.suratId,
                type: 'POST',
                dataType: 'json',
                data: postData,
                success: function (data) {
                    if (data && data.success) {
                        const newStatus = data.new_status || d.nextStatus;
                        updateStatusDisplay(d.suratId, newStatus);
                        resetUpdateStatusButton(d.suratId);
                        const doneContent = '<div class="ustatus-success">' +
                            '<span class="ustatus-success__icon">' + Agro.ui.icon('check', 26) + '</span>' +
                            '<h3>Status berhasil diperbarui</h3>' +
                            '<div class="ustatus-success__row"><span>Status sekarang</span>' + statusPill(newStatus) + '</div>' +
                            '<p>' + (STATUS_DESC[newStatus] || '') + '</p>' +
                            ((newStatus === 'Selesai' && d.linked) ? '<p class="ustatus-success__note">Pengajuan SIPAGU terkait ditandai Dicairkan.</p>' : '') +
                        '</div>';
                        currentUpdateData = { suratId: null, noSurat: null, currentStatus: null, nextStatus: null, linked: false };
                        Agro.ui.open({
                            title: 'Status Diperbarui',
                            size: 'md',
                            content: doneContent,
                            footer: '<button type="button" class="ui-modal__btn ui-modal__btn--primary" data-ui-modal-close>Tutup</button>'
                        });
                    } else {
                        if (confirmBtn) { confirmBtn.disabled = false; confirmBtn.innerHTML = 'Ya, Perbarui Status'; }
                        Agro.ui.alert({ icon: 'error', title: 'Gagal memperbarui status', message: (data && data.message) || 'Terjadi kesalahan.' });
                    }
                },
                error: function () {
                    if (confirmBtn) { confirmBtn.disabled = false; confirmBtn.innerHTML = 'Ya, Perbarui Status'; }
                    Agro.ui.alert({ icon: 'error', title: 'Gagal memperbarui status', message: 'Koneksi ke server bermasalah.' });
                }
            });
        }

        // ==================== EVENT HANDLERS ====================
        $(document).ready(function() {
            console.log('Document ready - initializing JavaScript');

            // Inisialisasi semua tombol update status saat halaman dimuat
            $('.btn-update').each(function() {
                const suratId = $(this).data('surat-id');
                if (suratId) {
                    resetUpdateStatusButton(suratId);
                }
            });

            // Update Status (modal terpadu)
            $(document).off('click.agroStatus').on('click.agroStatus', '#btnUpdateStatusConfirm', processStatusUpdate);


            // Update Kolektif
            $(document).off('click.agroKolektifOpen').on('click.agroKolektifOpen', '#btnCollectiveUpdate', openCollectiveUpdate);
            $(document).off('input.agroKolektifSearch').on('input.agroKolektifSearch', '#ukolSearch', function () {
                collectiveUpdateState.search = this.value;
                renderCollectiveList();
            });
            $(document).off('change.agroKolektifItem').on('change.agroKolektifItem', '#ukolList [data-ukol-id]', function () {
                const id = String(this.getAttribute('data-ukol-id'));
                if (this.checked) collectiveUpdateState.selected[id] = true;
                else delete collectiveUpdateState.selected[id];
                const label = this.closest('.ukol-item');
                if (label) label.classList.toggle('is-checked', this.checked);
                updateCollectiveStep1Controls();
            });
            $(document).off('change.agroKolektifAll').on('change.agroKolektifAll', '#ukolAll', function () {
                const check = this.checked;
                collectiveFilteredItems().forEach(function (it) {
                    const key = String(it.id);
                    if (check) collectiveUpdateState.selected[key] = true;
                    else delete collectiveUpdateState.selected[key];
                });
                renderCollectiveList();
            });
            $(document).off('click.agroKolektifNext').on('click.agroKolektifNext', '#btnCollectiveNext', function () {
                if (!collectiveSelectedItems().length) return;
                collectiveUpdateState.target = '';
                renderCollectiveStep2();
            });
            $(document).off('click.agroKolektifBack').on('click.agroKolektifBack', '#btnCollectiveBack, #btnCollectiveChange', function () {
                renderCollectiveStep1();
            });
            $(document).off('click.agroKolektifTarget').on('click.agroKolektifTarget', '[data-ukol-target]', function () {
                const st = this.getAttribute('data-ukol-target');
                if (collectiveCommonTargets().indexOf(st) === -1) return;
                collectiveUpdateState.target = st;
                renderCollectiveStep2();
            });
            $(document).off('click.agroKolektifSubmit').on('click.agroKolektifSubmit', '#btnCollectiveSubmit', submitCollectiveUpdate);

            // Edit Button Handler
            $(document).on('click', '.edit-btn', function() {
                const id = $(this).data('item-id');
                console.log("Editing item ID:", id);

                if (!id) {
                    showAlert('Invalid item ID', 'danger');
                    return;
                }

                $.ajax({
                    url: '<?php echo site_url("pengajuan/get_item/"); ?>' + id,
                    method: 'GET',
                    dataType: 'json',
                    success: function(response) {
                        console.log("Get item response:", response);
                        if (response.status === 'success') {
                            $('#edit_id').val(response.data.id);
                            $('#edit_noSurat').val(response.data.noSurat);
                            $('#edit_kegiatan').val(response.data.kegiatan);
                            $('#edit_rinci').val(response.data.rinci);
                            $('#edit_tglpengajuan').val(response.data.tglpengajuan);
                            $('#edit_lpj').val(response.data.lpj);
                            $('#edit_keterangan').val(response.data.keterangan);
                            $('#editModal').modal('show');
                        } else {
                            showAlert('Error: ' + response.message, 'danger');
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error("Get item error:", error);
                        showAlert('An error occurred while fetching item data: ' + error, 'danger');
                    }
                });
            });

            // Delete Button Handler
            $(document).on('click', '.delete-btn', function() {
                currentDeleteItemId = $(this).data('item-id');
                currentDeleteItemName = $(this).data('item-name');
                currentDeleteButton = $(this);
                currentDeleteRow = $('#row-' + currentDeleteItemId);

                console.log("Preparing to delete item ID:", currentDeleteItemId);

                if (!currentDeleteItemId) {
                    showAlert('Invalid item ID', 'danger');
                    return;
                }

                $('#delete-item-name').text(currentDeleteItemName);
                $('#delete-item-id').text(currentDeleteItemId);
                $('#deleteConfirmModal').modal('show');
            });

            // Confirm Delete Handler
            $('#confirm-delete-btn').on('click', function() {
                $('#deleteConfirmModal').modal('hide');

                if (currentDeleteButton) {
                    currentDeleteButton.html('<i class="fa fa-spinner fa-spin"></i> Deleting...');
                    currentDeleteButton.prop('disabled', true);
                }

                if (currentDeleteRow) {
                    currentDeleteRow.addClass('deleting');
                }

                console.log('Sending delete request for item ID: ' + currentDeleteItemId);

                $.ajax({
                    url: '<?php echo site_url("pengajuan/delete/"); ?>' + currentDeleteItemId,
                    method: 'POST',
                    dataType: 'json',
                    data: {
                        '<?php echo $this->security->get_csrf_token_name(); ?>': '<?php echo $this->security->get_csrf_hash(); ?>'
                    },
                    success: function(response) {
                        console.log("Delete response received:", response);

                        if (response.status === 'success') {
                            showAlert('Data berhasil dihapus', 'success');

                            if (currentDeleteRow) {
                                currentDeleteRow.fadeOut(400, function() {
                                    $(this).remove();

                                    if ($('#items-table-body tr').length === 0) {
                                        $('#items-table-body').html(
                                            '<tr><td colspan="11" class="text-center text-muted py-4">Tidak ada data Pengajuan</td></tr>'
                                        );
                                    }
                                });
                            }
                        } else {
                            console.error("Delete failed with response:", response);
                            showAlert('Error: ' + response.message, 'danger');

                            if (currentDeleteButton) {
                                currentDeleteButton.html('<i class="fa fa-trash"></i> Hapus');
                                currentDeleteButton.prop('disabled', false);
                            }

                            if (currentDeleteRow) {
                                currentDeleteRow.removeClass('deleting');
                            }
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error("Delete AJAX error:", error);
                        showAlert('An error occurred while deleting the item: ' + error, 'danger');

                        if (currentDeleteButton) {
                            currentDeleteButton.html('<i class="fa fa-trash"></i> Hapus');
                            currentDeleteButton.prop('disabled', false);
                        }

                        if (currentDeleteRow) {
                            currentDeleteRow.removeClass('deleting');
                        }
                    }
                });
            });

            // Reset delete confirmation modal
            $('#deleteConfirmModal').on('hidden.bs.modal', function() {
                currentDeleteItemId = null;
                currentDeleteItemName = null;
                currentDeleteButton = null;
                currentDeleteRow = null;
            });

            // Edit Form Submission
            $('#editForm').on('submit', function(e) {
                e.preventDefault();
                const id = $('#edit_id').val();

                if (!id) {
                    showAlert('Invalid item ID', 'danger');
                    return;
                }

                // Validasi form
                let isValid = true;
                $('#editForm .form-control').each(function() {
                    const value = $(this).val();
                    const isRequired = $(this).prop('required');

                    if (isRequired && (!value || value.trim() === '')) {
                        $(this).addClass('is-invalid');
                        isValid = false;
                    } else {
                        $(this).removeClass('is-invalid');
                    }
                });

                if (!isValid) {
                    showAlert('Harap isi semua field yang wajib', 'warning');
                    return;
                }

                // Disable submit button
                const submitBtn = $('#edit-submit-btn');
                const originalText = submitBtn.html();
                submitBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Updating...');

                // Simpan data untuk update tabel
                const formData = {
                    noSurat: $('#edit_noSurat').val(),
                    kegiatan: $('#edit_kegiatan').val(),
                    rinci: $('#edit_rinci').val(),
                    tglpengajuan: $('#edit_tglpengajuan').val() || '',
                    keterangan: $('#edit_keterangan').val()
                };

                console.log('Updating item ID:', id, 'Data:', formData);

                $.ajax({
                    url: '<?php echo site_url("pengajuan/update/"); ?>' + id,
                    method: 'POST',
                    data: $(this).serialize() + '&<?php echo $this->security->get_csrf_token_name(); ?>=<?php echo $this->security->get_csrf_hash(); ?>',
                    dataType: 'json',
                    success: function(response) {
                        console.log('Update response:', response);

                        if (response.status === 'success') {
                            showAlert('Data berhasil diupdate', 'success');
                            $('#editModal').modal('hide');
                            updateTableRow(id, formData);

                        } else {
                            showAlert('Error: ' + response.message, 'danger');
                        }
                        submitBtn.prop('disabled', false).html(originalText);
                    },
                    error: function(xhr, status, error) {
                        console.error('Update error:', error);
                        showAlert('Error mengupdate data. Silakan coba lagi.', 'danger');
                        submitBtn.prop('disabled', false).html(originalText);
                    }
                });
            });

            // Reset modal edit saat ditutup
            $('#editModal').on('hidden.bs.modal', function() {
                $('#editForm')[0].reset();
                $('#editForm .form-control').removeClass('is-invalid');
                $('#edit-submit-btn').prop('disabled', false).html('Update Data');
            });
        });
    </script>

    <?php
    ?>
<?php endif; ?>