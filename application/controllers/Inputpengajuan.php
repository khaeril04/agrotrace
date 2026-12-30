<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Input Pengajuan — menu khusus Administrator & Bendahara di Kelola Pengajuan.
 * Menginput surat pengajuan langsung (pilih kegiatan di dalam formulir) dengan
 * opsi unggah berkas PDF surat pengajuan untuk mengisi data secara otomatis.
 */
class Inputpengajuan extends MY_Controller
{
    private $max_file = 8388608; // 8 MB

    public function __construct()
    {
        parent::__construct();
        $this->load->helper('app');
        agro_require_process();
        $this->load->model('Surat_Mod');
        require_once APPPATH . 'libraries/Surat_pdf.php';
    }

    public function index()
    {
        check_login();
        $kegiatan = $this->db
            ->select('id, kode, nama, tahun, pjid, pumkid, pagu')
            ->from('kegiatan')
            ->order_by('(pagu > 0)', 'DESC', false)
            ->order_by('kode', 'ASC')
            ->get()->result();

        $this->render('inputpengajuan/index', [
            'judul'         => 'Input Pengajuan | ',
            'kegiatan_list' => $kegiatan,
            'max_file_mb'   => (int) ($this->max_file / 1048576),
        ]);
    }

    /** Baca berkas PDF surat pengajuan (AJAX) → data nomor, tanggal, kegiatan, keperluan, rincian. */
    public function parse()
    {
        if (!$this->input->is_ajax_request()) {
            $this->json('error', 'Permintaan tidak valid.');
        }
        if (empty($_FILES['file']) || !isset($_FILES['file']['tmp_name']) || !is_uploaded_file($_FILES['file']['tmp_name'])) {
            $this->json('error', 'Pilih berkas PDF surat pengajuan terlebih dahulu.');
        }
        $f = $_FILES['file'];
        if (!empty($f['error'])) {
            $this->json('error', 'Berkas gagal diunggah (kode ' . (int) $f['error'] . ').');
        }
        if ((int) $f['size'] > $this->max_file) {
            $this->json('error', 'Ukuran berkas PDF maksimal ' . (int) ($this->max_file / 1048576) . ' MB.');
        }
        $ext = strtolower(pathinfo((string) $f['name'], PATHINFO_EXTENSION));
        if ($ext !== 'pdf') {
            $this->json('error', 'Berkas surat pengajuan harus berformat PDF.');
        }
        $head = @file_get_contents($f['tmp_name'], false, null, 0, 5);
        if ($head !== '%PDF-') {
            $this->json('error', 'Berkas bukan PDF yang valid.');
        }
        try {
            $extracted = SuratPengajuanPdf::extract($f['tmp_name']);
            $this->json('success', 'Data surat pengajuan terbaca.', ['extracted' => $extracted]);
        } catch (Throwable $e) {
            $this->json('error', 'Tidak dapat membaca isi PDF: ' . $e->getMessage() . ' Lengkapi formulir secara manual.');
        }
    }

    /** Simpan pengajuan baru (form multipart + berkas PDF opsional). */
    public function simpan()
    {
        if (strtoupper((string) $this->input->server('REQUEST_METHOD')) !== 'POST') {
            redirect('inputpengajuan');
        }

        $noSurat = trim((string) $this->input->post('noSurat'));
        $tanggal = trim((string) $this->input->post('tanggal'));
        $kegId = trim((string) $this->input->post('kegiatan_id'));
        $jenis = (string) $this->input->post('jenis');
        $rinci = trim((string) $this->input->post('rinci'));
        $nominalRaw = trim((string) $this->input->post('nominal'));
        $rincianRaw = (string) $this->input->post('rincian_json');

        $errors = [];
        if ($noSurat === '') {
            $errors[] = 'Nomor surat wajib diisi.';
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) || !strtotime($tanggal)) {
            $tanggal = date('Y-m-d');
        }
        if (!in_array($jenis, ['Dinas', 'NDinas', 'Keduanya'], true)) {
            $jenis = 'Keduanya';
        }
        if ($rinci === '') {
            $errors[] = 'Keperluan wajib diisi.';
        }
        $keg = null;
        if ($kegId !== '') {
            $keg = $this->db->where('id', $kegId)->get('kegiatan')->row();
        }
        if (!$keg) {
            $errors[] = 'Pilih kegiatan terlebih dahulu.';
        }

        $nominal = (int) preg_replace('/[^0-9]/', '', $nominalRaw);
        $rincian = [];
        if ($rincianRaw !== '') {
            $decoded = json_decode($rincianRaw, true);
            if (is_array($decoded)) {
                foreach ($decoded as $it) {
                    if (!is_array($it)) {
                        continue;
                    }
                    $uraian = trim((string) ($it['uraian'] ?? ''));
                    if ($uraian === '') {
                        continue;
                    }
                    $rincian[] = [
                        'uraian' => mb_substr($uraian, 0, 600),
                        'volume' => (float) ($it['volume'] ?? 0),
                        'satuan' => mb_substr(trim((string) ($it['satuan'] ?? '')), 0, 30),
                        'harga'  => (int) ($it['harga'] ?? 0),
                        'jumlah' => (int) ($it['jumlah'] ?? 0),
                    ];
                }
            }
        }

        // Validasi berkas PDF opsional.
        $hasFile = !empty($_FILES['file_pengajuan']['name']);
        if ($hasFile) {
            $f = $_FILES['file_pengajuan'];
            if (!empty($f['error'])) {
                $errors[] = 'Upload berkas surat pengajuan gagal (kode ' . (int) $f['error'] . ').';
            } elseif ((int) $f['size'] > $this->max_file) {
                $errors[] = 'Ukuran berkas PDF maksimal ' . (int) ($this->max_file / 1048576) . ' MB.';
            } else {
                $ext = strtolower(pathinfo((string) $f['name'], PATHINFO_EXTENSION));
                $head = @file_get_contents($f['tmp_name'], false, null, 0, 5);
                if ($ext !== 'pdf' || $head !== '%PDF-') {
                    $errors[] = 'Berkas surat pengajuan harus berupa PDF yang valid.';
                }
            }
        }

        if ($errors) {
            $this->session->set_flashdata('error', implode(' ', $errors));
            redirect('inputpengajuan');
        }

        $storedFile = '';
        if ($hasFile) {
            $dir = FCPATH . 'uploads/pengajuan';
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            $storedFile = 'pengajuan-' . date('Ymd-His') . '-' . bin2hex(random_bytes(6)) . '.pdf';
            if (!@move_uploaded_file($_FILES['file_pengajuan']['tmp_name'], $dir . '/' . $storedFile)) {
                $this->session->set_flashdata('error', 'Berkas surat pengajuan gagal disimpan di server.');
                redirect('inputpengajuan');
            }
        }

        $data = [
            'noSurat'        => mb_substr($noSurat, 0, 50),
            'pjid'           => (int) $keg->pjid,
            'pumkid'         => (int) $keg->pumkid,
            'jenis'          => $jenis,
            'rinci'          => $rinci,
            'kegiatan'       => (string) $keg->nama,
            'status'         => 'Diterima Dikeuangan',
            'lpj'            => 'Belum Terlapor',
            'keterangan'     => 'Diinput dari Kelola Pengajuan' . ($rincian ? ' · ' . count($rincian) . ' rincian' : ''),
            'tglpengajuan'   => $tanggal,
            'tglmasuk'       => date('Y-m-d H:i:s'),
            'tglcair'        => 'Belum Cair',
            'file_spj'       => '',
            'tglspj'         => '-',
            'nominal'        => $nominal,
            'rincian_json'   => $rincian ? json_encode($rincian, JSON_UNESCAPED_UNICODE) : null,
            'file_pengajuan' => $storedFile,
        ];

        if (!$this->Surat_Mod->insert($data)) {
            if ($storedFile !== '') {
                @unlink(FCPATH . 'uploads/pengajuan/' . $storedFile);
            }
            $this->session->set_flashdata('error', 'Pengajuan gagal disimpan.');
            redirect('inputpengajuan');
        }

        $newId = (int) $this->Surat_Mod->last_insert_id;
        $this->session->set_flashdata('success', 'Pengajuan berhasil diinput.');
        redirect('trace/index/' . $newId);
    }
}
