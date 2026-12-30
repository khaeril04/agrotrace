<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Trace extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Trace_Mod');
    }

    public function index($idSurat = null)
    {
        if (!$idSurat) {
            redirect('pengajuan');
        }

        $surat = $this->Surat_Mod->get_surat_by_id($idSurat);
        if (!$surat) {
            show_404();
        }
        $acc = agro_access();
        if (!agro_surat_accessible($surat)) {
            $this->session->set_flashdata('error', 'Anda tidak memiliki akses ke surat pengajuan ini.');
            redirect('beranda');
        }

        $pj = $this->db->select('nama')->where('id', (int) $surat->pjid)->get('user')->row();
        $pumk = $this->db->select('nama')->where('id', (int) $surat->pumkid)->get('user')->row();

        $status_flow = [
            'Diterima Dikeuangan',
            'Diproses Dikeuangan',
            'Terbit SPBY',
            'Validasi PPK',
            'Cetak Kwitansi',
            'Proses Pencairan',
            'Dana Sudah Ada',
            'Selesai',
        ];

        $data = [
            'judul' => 'Tracking Surat | ',
            'surat' => $surat,
            'logs' => $this->Trace_Mod->get_log_surat($idSurat),
            'status_flow' => $status_flow,
            'current_status' => $surat->status,
            'current_index' => array_search($surat->status, $status_flow),
            'pj_nama' => $pj ? $pj->nama : '',
            'pumk_nama' => $pumk ? $pumk->nama : '',
            'can_process' => (bool) $acc['can_process'],
            'can_keuangan' => (bool) $acc['can_keuangan'],
        ];

        $this->render('trace/index', $data);
    }

    /** Data status ringkas untuk popup tracking (JSON). */
    public function status_json($idSurat = null)
    {
        $surat = $idSurat ? $this->Surat_Mod->get_surat_by_id($idSurat) : null;
        if (!$surat || !agro_surat_accessible($surat)) {
            return $this->json('error', 'Data surat tidak ditemukan atau tidak dapat diakses.');
        }
        $flow = [
            'Diterima Dikeuangan',
            'Diproses Dikeuangan',
            'Terbit SPBY',
            'Validasi PPK',
            'Cetak Kwitansi',
            'Proses Pencairan',
            'Dana Sudah Ada',
            'Selesai',
        ];
        $current = (string) $surat->status;
        $idx = array_search($current, $flow, true);
        $steps = [];
        foreach ($flow as $i => $step) {
            if ($current === 'Selesai' || ($idx !== false && $i < $idx)) {
                $state = 'done';
            } elseif ($idx !== false && $i === $idx) {
                $state = 'active';
            } else {
                $state = 'waiting';
            }
            $steps[] = ['label' => $step, 'state' => $state];
        }
        $this->json('success', '', [
            'id'             => (int) $surat->id,
            'noSurat'        => (string) $surat->noSurat,
            'current_status' => $current,
            'lpj'            => (string) $surat->lpj,
            'tglpengajuan' => tanggal_id($surat->tglpengajuan, false),
            'tglmasuk'     => tanggal_id($surat->tglmasuk, true),
            'tglcair'      => (!empty($surat->tglcair) && $surat->tglcair !== 'Belum Cair') ? tanggal_id($surat->tglcair, true) : 'Belum Cair',
            'steps'        => $steps,
            'more_url'     => site_url('trace/index/' . (int) $surat->id),
        ]);
    }
}
