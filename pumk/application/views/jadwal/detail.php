<div class="d-flex justify-content-between mb-3 no-print">
<h4 class="fw-bold">Detail Jadwal Perjalanan Dinas</h4>
<div>
<a class="btn btn-secondary" href="<?= site_url('jadwal') ?>">Kembali</a>
<a class="btn btn-dark" target="_blank" href="<?= site_url('jadwal/cetak/'.$row['id']) ?>">Cetak</a>
<?php if(in_array($user['level'],['admin','pj','kepala_balai'])): ?>
<a class="btn btn-warning" href="<?= site_url('jadwal/edit/'.$row['id']) ?>">Ubah</a>
<?php endif; ?>
<?php if($user['level']=='admin'): ?>
<a class="btn btn-danger" onclick="return confirm('Hapus?')" href="<?= site_url('jadwal/hapus/'.$row['id']) ?>">Hapus</a>
<?php endif; ?>
</div></div>
<div class="card shadow-sm"><div class="card-body">
<table class="table table-bordered">
<tr><th width="220">No</th><td><?= $row['id'] ?></td></tr>
<tr><th>Program/Kegiatan</th><td><?= $row['kode'] ?> - <?= $row['nama_program'] ?> / <?= $row['nama_kegiatan'] ?></td></tr>
<tr><th>Nama</th><td><?= $row['nama'] ?></td></tr>
<tr><th>NIP</th><td><?= $row['nip'] ?></td></tr>
<tr><th>Pangkat/Golongan</th><td><?= $row['pangkat_golongan'] ?></td></tr>
<tr><th>Dari</th><td><?= $row['dari_lokasi'] ?></td></tr>
<tr><th>Tujuan</th><td><?= $row['tujuan'] ?></td></tr>
<tr><th>Tgl Perjalanan</th><td><?= $row['tgl_berangkat'] ?></td></tr>
<tr><th>Lama Perjalanan</th><td><?= $row['lama_hari'] ?> hari</td></tr>
<tr><th>Uang Transport</th><td>Rp <?= number_format($row['uang_transport'],0,',','.') ?></td></tr>
<tr><th>Akomodasi</th><td>Rp <?= number_format($row['akomodasi'],0,',','.') ?></td></tr>
<tr><th>Uang Harian</th><td>Rp <?= number_format($row['uang_harian'],0,',','.') ?> /hari</td></tr>
<tr><th>Jumlah</th><td><b>Rp <?= number_format($row['jumlah'],0,',','.') ?></b></td></tr>
<tr><th>Status</th><td><span class="badge bg-<?= $row['status']=='disetujui'?'success':($row['status']=='ditolak'?'danger':($row['status']=='revisi'?'info':'warning')) ?>"><?= ucfirst($row['status']) ?></span></td></tr>
<tr><th>Catatan Kepala Balai</th><td><?= $row['catatan_kepala']?:'-' ?></td></tr>
<tr><th>TTD</th><td><?= $row['ttd_nama'] ?> (<?= $row['ttd_nip'] ?>) - <?= $row['ttd_jabatan'] ?></td></tr>
</table>
<?php if(in_array($user['level'],['admin','kepala_balai'])): ?>
<hr><h6 class="no-print">Verifikasi Kepala Balai (setujui / tolak / revisi)</h6>
<form class="no-print" method="post" action="<?= site_url('jadwal/verifikasi/'.$row['id']) ?>">
<div class="mb-2"><label>Catatan</label><textarea name="catatan_kepala" class="form-control"><?= $row['catatan_kepala'] ?></textarea></div>
<div class="d-flex gap-2">
<button name="aksi" value="disetujui" class="btn btn-success">Setujui</button>
<button name="aksi" value="revisi" class="btn btn-info">Minta Revisi</button>
<button name="aksi" value="ditolak" class="btn btn-danger" onclick="return confirm('Tolak jadwal ini?')">Tolak</button>
</div></form>
<?php endif; ?>
</div></div>
