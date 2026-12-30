<div class="d-flex justify-content-between align-items-center mb-3">
<h4 class="fw-bold mb-0">Program & Kegiatan</h4>
<?php if($user['level']=='admin'): ?><a class="btn btn-success" href="<?= site_url('program/tambah') ?>">+ Tambah</a><?php endif; ?>
</div>
<div class="card shadow-sm"><div class="card-body table-responsive">
<table class="table table-striped">
<tr><th>No</th><th>Kode</th><th>Program</th><th>Kegiatan</th><th>Tahun</th><th>Pagu</th><?php if($user['level']=='admin'): ?><th>Aksi</th><?php endif; ?></tr>
<?php $n=1; foreach($program as $p): ?>
<tr><td><?= $n++ ?></td><td><?= $p['kode'] ?></td><td><?= $p['nama_program'] ?></td><td><?= $p['nama_kegiatan'] ?></td><td><?= $p['tahun_anggaran'] ?></td><td>Rp <?= number_format($p['pagu'],0,',','.') ?></td>
<?php if($user['level']=='admin'): ?>
<td><a class="btn btn-sm btn-warning" href="<?= site_url('program/edit/'.$p['id']) ?>">Edit</a>
<a class="btn btn-sm btn-danger" onclick="return confirm('Hapus?')" href="<?= site_url('program/hapus/'.$p['id']) ?>">Hapus</a></td>
<?php endif; ?></tr>
<?php endforeach; ?>
</table></div></div>
