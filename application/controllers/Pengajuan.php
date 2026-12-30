<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Proses Pengajuan — daftar seluruh surat di keuangan, ubah tahap status
 * (alur 8 tahap, termasuk update kolektif), edit keterangan/LPJ, dan hapus
 * surat. Khusus Administrator & Bendahara (idRole 1 dan 4).
 */
class Pengajuan extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->helper('app');
        agro_require_process();
        $this->load->model('NDinas_Mod');
        $this->load->model('Pengajuan_Mod');
        $this->load->model('Surat_Mod');
        $this->load->model('User_Mod');
        $this->load->model('Status_Interval_Mod');
    }

    public function index()
    {
        $tahun = $this->session->userdata('dashboard_tahun') ?: date('Y');
        $this->render('pengajuan/index', [
            'judul' => 'Daftar Surat Pengajuan | ',
            'pengajuan' => $this->Pengajuan_Mod->get_by_year($tahun),
            'total_data' => $this->Pengajuan_Mod->count_by_year($tahun),
            'tahun_aktif' => $tahun,
            'pjdata' => $this->User_Mod->get_pj(),
        ]);
    }

    public function get_item($id)
    {
        $item = $this->Pengajuan_Mod->get_by_id($id);
        if ($item) {
            $this->json('success', '', ['data' => $item]);
        }
        $this->json('error', 'Data dengan ID ' . $id . ' tidak ditemukan');
    }

    public function update($id)
    {
        if (!$this->input->is_ajax_request()) {
            return $this->json('error', 'Invalid request');
        }
        $existing = $this->Pengajuan_Mod->get_by_id($id);
        if (!$existing) {
            return $this->json('error', 'Data tidak ditemukan');
        }

        $this->form_validation->set_rules('noSurat', 'No Surat', 'required|trim');
        $this->form_validation->set_rules('kegiatan', 'Kegiatan', 'required|trim');
        $this->form_validation->set_rules('rinci', 'Rincian Kegiatan', 'required|trim');
        $this->form_validation->set_rules('keterangan', 'Keterangan', 'required|trim');
        if ($this->form_validation->run() === FALSE) {
            return $this->json('validation_error', trim(strip_tags(validation_errors())));
        }

        $tgl = $this->input->post('tglpengajuan');
        $data = [
            'noSurat' => $this->input->post('noSurat'),
            'kegiatan' => $this->input->post('kegiatan'),
            'rinci' => $this->input->post('rinci'),
            'keterangan' => $this->input->post('keterangan'),
            'tglpengajuan' => ($tgl && strtotime($tgl)) ? date('Y-m-d', strtotime($tgl)) : $existing->tglpengajuan,
        ];
        if ($this->Pengajuan_Mod->update_item($id, $data)) {
            return $this->json('success', 'Data berhasil diupdate');
        }
        $this->json('error', 'Gagal mengupdate data. Tidak ada perubahan atau ID tidak ditemukan.');
    }

    public function delete($id)
    {
        if (!$this->input->is_ajax_request()) {
            return $this->json('error', 'Invalid request');
        }
        if (!is_numeric($id) || $id <= 0) {
            return $this->json('error', 'Invalid item ID');
        }
        if (!$this->Pengajuan_Mod->get_by_id($id)) {
            return $this->json('error', 'Item not found');
        }
        $result = $this->Pengajuan_Mod->delete_item($id);
        $this->json($result ? 'success' : 'error', $result ? 'Item deleted successfully' : 'Failed to delete item');
    }

    /** Info tahap tujuan & kelayakan interval untuk modal Update Status (AJAX). */
    public function status_info($id)
    {
        $surat = $this->Surat_Mod->get_surat_by_id($id);
        if (!$surat) {
            return $this->json('error', 'Data surat tidak ditemukan.');
        }
        $acc = agro_access();
        $isAdmin = !empty($acc['is_admin']);
        $info = $this->Status_Interval_Mod->direct_status_info($surat, null, $isAdmin);
        return $this->json('success', '', ['data' => $info]);
    }

    /**
     * Data pengajuan tahun aktif untuk popup Update Kolektif (AJAX).
     * Hanya memuat surat yang belum Selesai beserta kelayakan tiap tahap tujuan.
     */
    public function collective_info()
    {
        $tahun = $this->session->userdata('dashboard_tahun') ?: date('Y');
        $acc = agro_access();
        $isAdmin = !empty($acc['is_admin']);
        $rows = $this->Pengajuan_Mod->get_by_year($tahun);
        $items = [];
        foreach ($rows as $row) {
            if (isset($row->status) && $row->status === 'Selesai') {
                continue;
            }
            $info = $this->Status_Interval_Mod->direct_status_info($row, null, $isAdmin);
            $items[] = [
                'id' => (int) $row->id,
                'noSurat' => (string) $row->noSurat,
                'kegiatan' => (string) $row->kegiatan,
                'rinci' => (string) $row->rinci,
                'status' => (string) $row->status,
                'linked' => !empty($row->sipagu_pengajuan_id),
                'info' => $info,
            ];
        }
        return $this->json('success', '', [
            'data' => [
                'tahun' => (int) $tahun,
                'can_edit_timestamps' => $isAdmin,
                'server_time' => date('Y-m-d H:i:s'),
                'items' => $items,
            ],
        ]);
    }

    /**
     * Perbarui status beberapa pengajuan sekaligus (AJAX dari popup Update Kolektif).
     * Input: ids (JSON array), new_status, dan timestamps (JSON keyed surat id)
     * untuk Administrator saat ada pengajuan yang lompat tahap.
     */
    public function update_status_collective()
    {
        $rawIds = $this->input->post('ids');
        if (is_string($rawIds)) {
            $decoded = json_decode($rawIds, true);
            $ids = is_array($decoded) ? $decoded : explode(',', $rawIds);
        } else {
            $ids = is_array($rawIds) ? $rawIds : [];
        }
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), function ($v) {
            return $v > 0;
        })));
        if (!$ids) {
            return $this->json('error', 'Pilih minimal satu pengajuan yang akan diperbarui.', ['success' => false]);
        }

        $target = trim((string) $this->input->post('new_status'));
        if ($target === '' || !in_array($target, Status_Interval_Mod::FLOW, true)) {
            return $this->json('error', 'Status tujuan tidak dikenal.', ['success' => false]);
        }

        $acc = agro_access();
        $isAdmin = !empty($acc['is_admin']);
        $manual = null;
        if ($isAdmin) {
            $rawTs = $this->input->post('timestamps');
            $manual = is_string($rawTs) ? json_decode($rawTs, true) : $rawTs;
            if (!is_array($manual)) {
                $manual = [];
            }
        }

        $result = $this->Surat_Mod->update_status_kolektif($ids, $target, $isAdmin ? $manual : null, $isAdmin);
        if (!empty($result['ok'])) {
            return $this->json('success', isset($result['message']) ? $result['message'] : 'Status pengajuan berhasil diperbarui.', [
                'success' => true,
                'new_status' => $target,
                'count' => count($result['updated']),
                'updated' => $result['updated'],
            ]);
        }
        return $this->json('error', isset($result['message']) ? $result['message'] : 'Gagal memperbarui status pengajuan.', ['success' => false]);
    }

    /**
     * Perbarui status surat (AJAX dari halaman Proses Pengajuan & Tracking).
     * - new_status kosong / sama dengan tahap berikutnya: maju 1 tahap (tanpa syarat interval).
     * - new_status melompati tahap: wajib memenuhi akumulasi interval waktu tahap yang dilewati.
     */
    public function update_status_ajax($id)
    {
        $surat = $this->Surat_Mod->get_surat_by_id($id);
        if (!$surat) {
            return $this->json('error', 'Data surat tidak ditemukan', ['success' => false]);
        }
        if ($surat->status === 'Selesai') {
            return $this->json('error', 'Surat sudah selesai dan tidak dapat dimajukan lagi.', ['success' => false]);
        }

        $flow = Status_Interval_Mod::FLOW;
        $current = (string) $surat->status;
        $ci = array_search($current, $flow, true);
        $next = ($ci !== false && isset($flow[$ci + 1])) ? $flow[$ci + 1] : null;
        $requested = trim((string) $this->input->post('new_status'));

        if ($requested !== '') {
            $ri = array_search($requested, $flow, true);
            if ($ri === false) {
                return $this->json('error', 'Status tujuan tidak dikenal.', ['success' => false]);
            }
            if ($ri <= $ci) {
                return $this->json('error', 'Status tidak dapat mundur ke tahap sebelumnya.', ['success' => false]);
            }
        } else {
            $ri = $next !== null ? array_search($next, $flow, true) : false;
        }

        // Tahap berikutnya (1 langkah) atau permintaan lama tanpa new_status: alur biasa.
        if ($next !== null && ($requested === '' || $ri === $ci + 1)) {
            if ($this->Surat_Mod->update_status_surat($id)) {
                $surat = $this->Surat_Mod->get_surat_by_id($id);
                return $this->json('success', 'Status surat berhasil diupdate!', [
                    'success' => true,
                    'new_status' => $surat->status,
                    'direct' => false,
                ]);
            }
            return $this->json('error', 'Gagal mengupdate status surat.', ['success' => false]);
        }

        // Lompatan tahap (>= 2 langkah).
        // Administrator: wajib mengisi tanggal & jam manual tiap tahap (tanpa timestamp otomatis).
        // Non-admin: syarat interval waktu + waktu sintetis acak.
        $acc = agro_access();
        $isAdmin = !empty($acc['is_admin']);
        $manual = null;
        if ($isAdmin) {
            $rawTs = $this->input->post('timestamps');
            $manual = is_string($rawTs) ? json_decode($rawTs, true) : $rawTs;
            if (!is_array($manual)) {
                return $this->json('error', 'Waktu (tanggal & jam) tiap tahap wajib diisi oleh Administrator.', ['success' => false]);
            }
        }
        $result = $this->Surat_Mod->update_status_langsung($id, $requested, $isAdmin ? $manual : null, $isAdmin);
        if (!empty($result['ok'])) {
            return $this->json('success', 'Status surat berhasil diupdate langsung!', [
                'success' => true,
                'new_status' => $result['new_status'],
                'direct' => true,
                'manual' => $isAdmin,
                'required_detik' => isset($result['required_detik']) ? (int) $result['required_detik'] : 0,
                'elapsed_detik' => isset($result['elapsed_detik']) ? (int) $result['elapsed_detik'] : 0,
            ]);
        }
        return $this->json('error', isset($result['message']) ? $result['message'] : 'Gagal mengupdate status surat.', [
            'success' => false,
            'remaining_detik' => isset($result['remaining_detik']) ? (int) $result['remaining_detik'] : 0,
        ]);
    }

    /** Versi non-AJAX (form biasa) — tetap dipertahankan. */
    public function update_status($id)
    {
        $previous_url = $this->input->server('HTTP_REFERER');
        if ($this->Surat_Mod->update_status_surat($id)) {
            $this->session->set_flashdata('success', 'Status surat berhasil diupdate!');
        } else {
            $this->session->set_flashdata('error', 'Gagal mengupdate status surat atau status sudah selesai!');
        }
        redirect($previous_url ?: 'pengajuan');
    }
}
