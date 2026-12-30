<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Surat_Mod extends CI_Model
{
    /** @var int ID surat terakhir yang baru di-insert (insert() juga menulis logsurat). */
    public $last_insert_id = 0;

    public function __construct()
    {
        parent::__construct();
        $this->load->database();
    }
    public function get_surat_by_id($id)
    {
        return $this->db->get_where('surat', ['id' => $id])->row();
    }
    public function get_limited_data($limit)
    {
        return $this->db->limit($limit)
            ->get('surat')
            ->result_array();
    }
    public function get_limited_data_desc($limit)
    {
        $this->db->order_by('id', 'DESC');
        $this->db->limit($limit);
        return $this->db->get('surat')->result_array();
    }
    public function getAll_Dinas($jenis)
    {
        return $this->db->where('jenis', $jenis)
            ->get('surat')->result_array();
    }
    public function getAll_PUMK($jenis)
    {
        return $this->db->where('jenis', $jenis)
            ->get('surat')->result_array();
    }
    public function insert($data)
    {
        // Lengkapi kolom NOT NULL yang tidak punya nilai default agar tidak gagal di MySQL strict mode.
        $defaults = [
            'jenis'        => 'Keduanya',
            'status'       => 'Diterima Dikeuangan',
            'lpj'          => 'Belum Terlapor',
            'rinci'        => '-',
            'kegiatan'     => '-',
            'pjid'         => 0,
            'pumkid'       => 0,
            'keterangan'   => '-',
            'tglpengajuan' => date('Y-m-d'),
            'tglmasuk'     => date('Y-m-d H:i:s'),
            'tglcair'      => 'Belum Cair',
            'file_spj'     => '',
            'tglspj'       => '-',
        ];
        foreach ($defaults as $key => $value) {
            if (!isset($data[$key]) || $data[$key] === '') {
                $data[$key] = $value;
            }
        }
        $ok = $this->db->insert('surat', $data);
        if ($ok) {
            $id = (int) $this->db->insert_id();
            $this->last_insert_id = $id;
            $this->db->insert('logsurat', [
                'idSurat'      => $id,
                'noSurat'      => $data['noSurat'],
                'pjid'         => $data['pjid'],
                'pumkid'       => $data['pumkid'],
                'jenis'        => $data['jenis'],
                'rinci'        => $data['rinci'],
                'kegiatan'     => $data['kegiatan'],
                'status'       => $data['status'],
                'tglpengajuan' => $data['tglpengajuan'],
                'tglmasuk'     => $data['tglmasuk'],
                'tglcair'      => $data['tglcair'],
                'created_at'   => date('Y-m-d H:i:s'),
            ]);
        }
        return $ok;
    }

    /** Surat AgroTrace yang tertaut ke pengajuan SIPAGU tertentu. */
    public function get_by_sipagu_id($pengajuanId)
    {
        if (!$pengajuanId) {
            return null;
        }
        return $this->db->where('sipagu_pengajuan_id', (string) $pengajuanId)->get('surat')->row();
    }
    public function validate()
    {
        $this->load->library('form_validation');

        $this->form_validation->set_rules('name', 'Nama Produk', 'required|min_length[3]');
        $this->form_validation->set_rules('description', 'Deskripsi', 'required');
        $this->form_validation->set_rules('price', 'Harga', 'required|numeric');
        $this->form_validation->set_rules('stock', 'Stok', 'required|integer');

        return $this->form_validation->run();
    }
    public function get_statistik_perjalanan($tahun)
    {
        // Data per bulan berdasarkan tanggal_pengajuan
        $this->db->select('MONTH(tglpengajuan) as bulan, 
                          SUM(CASE WHEN jenis = "Dinas" THEN 1 ELSE 0 END) as dinas,
                          SUM(CASE WHEN jenis = "NDinas" THEN 1 ELSE 0 END) as non_dinas');
        $this->db->from('surat');
        $this->db->where('YEAR(tglpengajuan)', $tahun);
        $this->db->group_by('MONTH(tglpengajuan)');
        $this->db->order_by('bulan', 'ASC');
        $data_bulanan = $this->db->get()->result();

        // Total setahun berdasarkan tanggal_pengajuan
        $this->db->select('SUM(CASE WHEN jenis = "Dinas" THEN 1 ELSE 0 END) as total_dinas,
                          SUM(CASE WHEN jenis = "NDinas" THEN 1 ELSE 0 END) as total_non_dinas');
        $this->db->from('surat');
        $this->db->where('YEAR(tglpengajuan)', $tahun);
        $data_tahunan = $this->db->get()->row();

        return [
            'bulanan' => $data_bulanan,
            'tahunan' => $data_tahunan
        ];
    }
    public function update_status_surat($id)
    {
        $this->db->trans_start();

        // Dapatkan data surat saat ini
        $surat = $this->get_surat_by_id($id);

        if (!$surat) {
            return false;
        }

        // Urutan status
        $status_flow = [
            'Diterima Dikeuangan',
            'Diproses Dikeuangan',
            'Terbit SPBY',
            'Validasi PPK',
            'Cetak Kwitansi',
            'Proses Pencairan',
            'Dana Sudah Ada',
            'Selesai'
        ];

        // Cari index status saat ini
        $current_index = array_search($surat->status, $status_flow);

        // Jika status sudah Selesai, tidak ada perubahan
        if ($current_index === count($status_flow) - 1) {
            return false;
        }

        // Tentukan status berikutnya
        $new_status = $status_flow[$current_index + 1];

        // Siapkan data update
        $update_data = ['status' => $new_status];

        // Jika status baru adalah 'Selesai', set tglcair
        if ($new_status == 'Selesai') {
            $update_data['tglcair'] = date('Y-m-d H:i:s');
        }

        // Update surat
        $this->db->where('id', $id)->update('surat', $update_data);

        // Buat log di tabel logsurat
        $log_data = [
            'idSurat' => $surat->id,
            'noSurat' => $surat->noSurat,
            'pjid' => $surat->pjid,
            'pumkid' => $surat->pumkid,
            'jenis' => $surat->jenis,
            'rinci' => $surat->rinci,
            'kegiatan' => $surat->kegiatan,
            'status' => $new_status,
            'tglpengajuan' => $surat->tglpengajuan,
            'tglmasuk' => $surat->tglmasuk,
            'tglcair' => ($new_status == 'Selesai') ? date('Y-m-d H:i:s') : 'Belum Cair',
            'created_at' => date('Y-m-d H:i:s')
        ];

        $this->db->insert('logsurat', $log_data);

        $this->db->trans_complete();
        $ok = $this->db->trans_status();

        // Integrasi: surat Selesai → pengajuan SIPAGU terkait ditandai "dicairkan".
        if ($ok && $new_status === 'Selesai' && !empty($surat->sipagu_pengajuan_id)) {
            require_once APPPATH . 'libraries/Sipagu_bridge.php';
            Sipagu_bridge::mark_dicairkan($surat->sipagu_pengajuan_id);
        }
        return $ok;
    }

    /**
     * Lompati beberapa tahap status sekaligus (update status langsung).
     * Syarat & pembuatan waktu log sintetis mengikuti Status_Interval_Mod::plan_jump.
     *
     * @return array{ok:bool,message?:string,new_status?:string,direct?:bool,required_detik?:int,elapsed_detik?:int,remaining_detik?:int}
     */
    public function update_status_langsung($id, $target_status, $manualTimestamps = null, $isAdmin = false)
    {
        $surat = $this->get_surat_by_id($id);
        if (!$surat) {
            return ['ok' => false, 'message' => 'Data surat tidak ditemukan.'];
        }
        $CI =& get_instance();
        $CI->load->model('Status_Interval_Mod');
        $target_status = (string) $target_status;
        $plan = $CI->Status_Interval_Mod->plan_jump($surat, $target_status, null, $isAdmin ? $manualTimestamps : null, $isAdmin);
        if (empty($plan['ok'])) {
            return $plan;
        }
        $logs = isset($plan['logs']) && is_array($plan['logs']) ? $plan['logs'] : [];
        if (!$logs) {
            return ['ok' => false, 'message' => 'Gagal merencanakan log perubahan status.'];
        }

        $target_ts = date('Y-m-d H:i:s');
        foreach ($logs as $lg) {
            if ($lg['status'] === $target_status) {
                $target_ts = $lg['created_at'];
                break;
            }
        }

        $update_data = ['status' => $target_status];
        if ($target_status === 'Selesai') {
            $update_data['tglcair'] = $target_ts;
        }

        $this->db->trans_start();
        $this->db->where('id', $id)->update('surat', $update_data);
        foreach ($logs as $lg) {
            $st = $lg['status'];
            $ts = $lg['created_at'];
            $this->db->insert('logsurat', [
                'idSurat' => $surat->id,
                'noSurat' => $surat->noSurat,
                'pjid' => $surat->pjid,
                'pumkid' => $surat->pumkid,
                'jenis' => $surat->jenis,
                'rinci' => $surat->rinci,
                'kegiatan' => $surat->kegiatan,
                'status' => $st,
                'tglpengajuan' => $surat->tglpengajuan,
                'tglmasuk' => $surat->tglmasuk,
                'tglcair' => ($st === 'Selesai') ? $ts : 'Belum Cair',
                'created_at' => $ts,
            ]);
        }
        $this->db->trans_complete();
        $ok = $this->db->trans_status();

        if ($ok && $target_status === 'Selesai' && !empty($surat->sipagu_pengajuan_id)) {
            require_once APPPATH . 'libraries/Sipagu_bridge.php';
            Sipagu_bridge::mark_dicairkan($surat->sipagu_pengajuan_id);
        }
        if (!$ok) {
            return ['ok' => false, 'message' => 'Gagal mengupdate status surat.'];
        }
        return [
            'ok' => true,
            'new_status' => $target_status,
            'direct' => true,
            'required_detik' => isset($plan['required_detik']) ? (int) $plan['required_detik'] : 0,
            'elapsed_detik' => isset($plan['elapsed_detik']) ? (int) $plan['elapsed_detik'] : 0,
            'logs_created' => count($logs),
        ];
    }

    /**
     * Update status beberapa surat sekaligus (kolektif) ke satu status tujuan.
     *
     * Aturan tiap surat sama dengan update status satuan:
     * - hanya boleh maju (target > status saat ini),
     * - naik 1 tahap = alur biasa (tanpa syarat interval),
     * - lompat tahap = mulai dari Diproses Keuangan; non-admin wajib memenuhi
     *   akumulasi interval + memakai log sintetis, admin wajib mengisi waktu
     *   manual tiap tahap yang dilewati.
     * Semua surat divalidasi lebih dulu; jika ada satu yang tidak valid, tidak
     * ada perubahan yang disimpan (all-or-nothing).
     *
     * @param array $ids
     * @param string $target_status
     * @param array|null $manualBySurat  [surat_id => [status => 'Y-m-d\TH:i[:s]']]
     * @param bool $isAdmin
     * @return array{ok:bool,message?:string,updated?:array}
     */
    public function update_status_kolektif($ids, $target_status, $manualBySurat = null, $isAdmin = false)
    {
        $ids = is_array($ids) ? array_values(array_unique(array_map('intval', $ids))) : [];
        $ids = array_values(array_filter($ids, function ($id) { return $id > 0; }));
        if (!$ids) {
            return ['ok' => false, 'message' => 'Pilih minimal satu pengajuan.'];
        }

        $CI =& get_instance();
        $CI->load->model('Status_Interval_Mod');
        $flow = Status_Interval_Mod::FLOW;
        $target_status = (string) $target_status;
        $ti = array_search($target_status, $flow, true);
        if ($ti === false) {
            return ['ok' => false, 'message' => 'Status tujuan tidak dikenal.'];
        }

        $nowTs = time();
        $nowStr = date('Y-m-d H:i:s', $nowTs);
        $prepared = [];

        foreach ($ids as $id) {
            $surat = $this->get_surat_by_id($id);
            if (!$surat) {
                return ['ok' => false, 'message' => 'Data surat #' . $id . ' tidak ditemukan.'];
            }
            $label = 'No. ' . $surat->noSurat;
            if ($surat->status === 'Selesai') {
                return ['ok' => false, 'message' => 'Surat ' . $label . ' sudah selesai dan tidak dapat diubah lagi.'];
            }
            $ci = array_search((string) $surat->status, $flow, true);
            if ($ci === false) {
                return ['ok' => false, 'message' => 'Status surat ' . $label . ' tidak dikenal.'];
            }
            if ($ti <= $ci) {
                return ['ok' => false, 'message' => 'Surat ' . $label . ' (' . $surat->status . ') tidak dapat mundur ke status ' . $target_status . '.'];
            }

            if ($ti === $ci + 1) {
                // Alur biasa: naik 1 tahap, tanpa syarat interval.
                $plan = [
                    'ok' => true,
                    'direct' => false,
                    'manual' => false,
                    'logs' => [
                        ['status' => $target_status, 'created_at' => $nowStr],
                    ],
                ];
                $mode = 'next';
            } else {
                // Lompat tahap (>= 2 langkah).
                $manualOne = null;
                if ($isAdmin && is_array($manualBySurat) && isset($manualBySurat[$id]) && is_array($manualBySurat[$id])) {
                    $manualOne = $manualBySurat[$id];
                }
                $plan = $CI->Status_Interval_Mod->plan_jump($surat, $target_status, $nowTs, $manualOne, $isAdmin);
                if (empty($plan['ok'])) {
                    return ['ok' => false, 'message' => 'Surat ' . $label . ': ' . (isset($plan['message']) ? $plan['message'] : 'Tidak dapat diubah ke status ' . $target_status . '.')];
                }
                $mode = 'jump';
            }

            $logs = isset($plan['logs']) && is_array($plan['logs']) ? $plan['logs'] : [];
            if (!$logs) {
                return ['ok' => false, 'message' => 'Gagal merencanakan log perubahan status untuk surat ' . $label . '.'];
            }
            $targetTs = $nowStr;
            foreach ($logs as $lg) {
                if ($lg['status'] === $target_status) {
                    $targetTs = $lg['created_at'];
                    break;
                }
            }
            $prepared[] = [
                'surat' => $surat,
                'mode' => $mode,
                'logs' => $logs,
                'target_ts' => $targetTs,
                'direct' => !empty($plan['direct']),
                'manual' => !empty($plan['manual']),
            ];
        }

        $this->db->trans_begin();
        foreach ($prepared as $p) {
            $surat = $p['surat'];
            $update_data = ['status' => $target_status];
            if ($target_status === 'Selesai') {
                $update_data['tglcair'] = $p['target_ts'];
            }
            $this->db->where('id', $surat->id)->update('surat', $update_data);

            foreach ($p['logs'] as $lg) {
                $st = $lg['status'];
                $ts = $lg['created_at'];
                $this->db->insert('logsurat', [
                    'idSurat' => $surat->id,
                    'noSurat' => $surat->noSurat,
                    'pjid' => $surat->pjid,
                    'pumkid' => $surat->pumkid,
                    'jenis' => $surat->jenis,
                    'rinci' => $surat->rinci,
                    'kegiatan' => $surat->kegiatan,
                    'status' => $st,
                    'tglpengajuan' => $surat->tglpengajuan,
                    'tglmasuk' => $surat->tglmasuk,
                    'tglcair' => ($st === 'Selesai') ? $ts : 'Belum Cair',
                    'created_at' => $ts,
                ]);
            }
        }
        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['ok' => false, 'message' => 'Gagal mengupdate status pengajuan. Tidak ada perubahan yang disimpan.'];
        }
        $this->db->trans_commit();

        // Integrasi: surat Selesai → pengajuan SIPAGU terkait ditandai "dicairkan".
        if ($target_status === 'Selesai') {
            require_once APPPATH . 'libraries/Sipagu_bridge.php';
        }
        $updated = [];
        foreach ($prepared as $p) {
            $surat = $p['surat'];
            if ($target_status === 'Selesai' && !empty($surat->sipagu_pengajuan_id)) {
                Sipagu_bridge::mark_dicairkan($surat->sipagu_pengajuan_id);
            }
            $updated[] = [
                'id' => (int) $surat->id,
                'noSurat' => $surat->noSurat,
                'new_status' => $target_status,
                'tglcair' => ($target_status === 'Selesai') ? $p['target_ts'] : (string) $surat->tglcair,
                'direct' => (bool) $p['direct'],
                'manual' => (bool) $p['manual'],
                'logs_created' => count($p['logs']),
            ];
        }

        return [
            'ok' => true,
            'message' => 'Status ' . count($updated) . ' pengajuan berhasil diperbarui.',
            'updated' => $updated,
        ];
    }

    public function get_log_surat($idSurat)
    {
        return $this->db->where('idSurat', $idSurat)
            ->order_by('idLog', 'DESC')
            ->get('logsurat')
            ->result();
    }
    public function get_tglcair($id)
    {
        return $this->db->where('id', $id)
            ->get('surat')->result_array();
    }
}
