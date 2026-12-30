<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Dinas extends MY_Controller
{
    /** Konfigurasi jenis — dioverride oleh Ndinas. */
    protected $jenis = 'Dinas';
    protected $jenis_label = 'Perjalanan Dinas';
    protected $view = 'dinas/index';
    protected $upload_dir = './uploads/spj_dinas/';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('NDinas_Mod');
        $this->load->model('User_Mod');
        $this->load->helper('app');
    }

    public function index()
    {
        check_login();
        $acc = agro_access();
        $data = [
            'judul'       => 'Pengajuan ' . $this->jenis_label . ' | ',
            'items'       => $this->NDinas_Mod->for_access($this->jenis, $acc),
            'can_process' => (bool) $acc['can_process'],
            'can_edit'    => agro_can_edit_pengajuan(),
            'is_scoped'   => (bool) $acc['is_scoped'],
            'jenis_label' => $this->jenis_label,
        ];
        $this->render($this->view, $data);
    }

    public function get_item($id)
    {
        $item = $this->NDinas_Mod->get_by_id($id);
        if (!$item) {
            return $this->json('error', 'Data dengan ID ' . $id . ' tidak ditemukan');
        }
        if (!agro_surat_accessible($item)) {
            return $this->json('error', 'Anda tidak memiliki akses ke data ini.');
        }
        $item->tglspj_display = tanggal_id($item->tglspj, true, true);
        $item->tglpengajuan_display = tanggal_id($item->tglpengajuan, true, false);
        $item->tglmasuk_display = tanggal_id($item->tglmasuk, true, true);
        $item->tglcair_display = tanggal_id($item->tglcair, true, true);
        $this->json('success', '', ['data' => $item]);
    }

    public function create()
    {
        $this->require_process_json();
        $nip = $this->input->post('nip');
        $namaPJ = $this->input->post('namaPJ');
        $kegiatan = $this->input->post('kegiatan');

        if (empty($nip) || empty($namaPJ) || empty($kegiatan)) {
            return $this->json('validation_error', 'Semua field harus diisi');
        }
        $ok = $this->NDinas_Mod->insert_item(['nip' => $nip, 'namaPJ' => $namaPJ, 'kegiatan' => $kegiatan]);
        if ($ok) {
            return $this->json('success', 'Data PJ berhasil ditambahkan', [
                'alert_type' => 'success', 'alert_title' => 'Berhasil!',
                'data' => ['id' => $this->db->insert_id()],
            ]);
        }
        $this->json('error', 'Gagal menambahkan data', ['alert_type' => 'error', 'alert_title' => 'Error!']);
    }

    public function update($id)
    {
        if (!$this->valid_id($id)) {
            return $this->json('error', 'ID tidak valid');
        }
        $existing = $this->NDinas_Mod->get_by_id($id);
        if (!$existing) {
            return $this->json('error', 'Data tidak ditemukan');
        }
        if (!agro_can_edit_pengajuan()) {
            return $this->json('error', 'Hanya Administrator, Bendahara, PUMK, dan Kepala Balai yang dapat mengunggah SPJ.');
        }
        if (!agro_surat_accessible($existing)) {
            return $this->json('error', 'Anda tidak memiliki akses ke data ini.');
        }

        $data = [];
        if (!empty($_FILES['file']['name'])) {
            $oldFile = !empty($existing->file_spj) ? $this->upload_dir . $existing->file_spj : '';
            $upload = $this->do_spj_upload($existing);
            if (!$upload['ok']) {
                return $this->json('validation_error', $upload['message']);
            }
            // Hapus berkas lama hanya jika berbeda dari berkas baru (nama bisa sama saat upload ulang).
            if ($oldFile !== '' && $oldFile !== $this->upload_dir . $upload['file_name']) {
                @unlink($oldFile);
            }
            $data['file_spj'] = $upload['file_name'];
            $data['lpj'] = 'Sudah Terlapor';
            $data['tglspj'] = date('Y-m-d H:i:s');
        }

        if (empty($data)) {
            return $this->json('info', 'Tidak ada perubahan data');
        }
        if ($this->NDinas_Mod->update_surat($id, $data)) {
            return $this->json('success', 'Data berhasil diperbarui', ['data' => $this->NDinas_Mod->get_by_id($id)]);
        }
        $this->json('error', 'Gagal memperbarui data');
    }

    public function delete($id)
    {
        $this->require_process_json();
        if (!$this->valid_id($id)) {
            return $this->json('error', 'Invalid item ID');
        }
        if (!$this->NDinas_Mod->get_item($id)) {
            return $this->json('error', 'Item not found');
        }
        $result = $this->NDinas_Mod->delete_item($id);
        $this->json(
            $result ? 'success' : 'error',
            $result ? 'Item deleted successfully' : 'Failed to delete item'
        );
    }

    public function get_alert()
    {
        $this->json('success', '', [[
            'type' => $this->session->flashdata('alert_type'),
            'message' => $this->session->flashdata('alert_message'),
            'title' => $this->session->flashdata('alert_title'),
        ]]);
    }

    public function download_file($id)
    {
        $item = $this->NDinas_Mod->get_by_id($id);
        if (!$item || !agro_surat_accessible($item) || empty($item->file_spj) || !file_exists($this->upload_dir . $item->file_spj)) {
            show_404();
        }
        $ext = pathinfo($item->file_spj, PATHINFO_EXTENSION);
        $tgl = !empty($item->tglspj) ? date('Ymd', strtotime($item->tglspj)) : date('Ymd');
        $name = 'SPJ-' . clean_filename($item->noSurat) . '-' . clean_filename($item->kegiatan) . '-' . $tgl . '.' . $ext;
        $this->load->helper('download');
        force_download($name, file_get_contents($this->upload_dir . $item->file_spj));
    }

    public function delete_file($id)
    {
        $this->require_process_json();
        if (!$this->valid_id($id)) {
            return $this->json('error', 'ID tidak valid');
        }
        if ($this->NDinas_Mod->delete_file($id, $this->upload_dir)) {
            return $this->json('success', 'File berhasil dihapus');
        }
        $this->json('info', 'Tidak ada file yang dapat dihapus');
    }

    /** Tolak aksi proses (ubah/hapus) untuk selain Bendahara & Administrator. */
    protected function require_process_json()
    {
        $acc = agro_access();
        if ($acc['can_process']) {
            return true;
        }
        $this->json('error', 'Hanya Bendahara dan Administrator yang dapat memproses pengajuan.');
        return false;
    }

    /** Upload file SPJ dengan penamaan standar. Return ['ok'=>bool,...]. */
    protected function do_spj_upload($existing)
    {
        if (!is_dir($this->upload_dir)) {
            mkdir($this->upload_dir, 0777, true);
        }
        $ext = pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION);
        $base = 'SPJ-' . clean_filename($existing->noSurat) . '-' . clean_filename($existing->kegiatan) . '-' . date('Ymd');
        $file_name = $base . '.' . $ext;
        for ($i = 1; file_exists($this->upload_dir . $file_name); $i++) {
            $file_name = $base . '-' . $i . '.' . $ext;
        }
        $this->load->library('upload', [
            'upload_path' => $this->upload_dir,
            'allowed_types' => 'pdf|doc|docx|jpg|jpeg|png',
            'max_size' => 5120,
            'overwrite' => false,
            'file_name' => $file_name,
        ]);
        if ($this->upload->do_upload('file')) {
            return ['ok' => true, 'file_name' => $this->upload->data('file_name')];
        }
        return ['ok' => false, 'message' => 'Upload file gagal: ' . $this->upload->display_errors('', '')];
    }
}
