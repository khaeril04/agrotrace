<div class="d-flex justify-content-between align-items-center mb-3">
<h4 class="fw-bold mb-0">Data Pegawai ASN BRMP Gorontalo</h4>
<?php if($user['level']=='admin'): ?><a class="btn btn-success" href="<?= site_url('pegawai/tambah') ?>">+ Tambah</a><?php endif; ?>
</div>
<div class="card shadow-sm"><div class="card-body table-responsive">
<table class="table table-striped">
<tr><th>No</th><th>Nama</th><th>NIP</th><th>Pangkat/Gol</th><th>Jabatan</th><th>Unit</th><?php if($user['level']=='admin'): ?><th>Aksi</th><?php endif; ?></tr>
<?php $n=1; foreach($pegawai as $p): ?>
<tr><td><?= $n++ ?></td><td><?= $p['nama'] ?></td><td><?= $p['nip'] ?></td><td><?= $p['pangkat_golongan'] ?></td><td><?= $p['jabatan'] ?></td><td><?= $p['unit_kerja'] ?></td>
<?php if($user['level']=='admin'): ?>
<td><a class="btn btn-sm btn-warning" href="<?= site_url('pegawai/edit/'.$p['id']) ?>">Edit</a>
<a class="btn btn-sm btn-danger" onclick="return confirm('Hapus?')" href="<?= site_url('pegawai/hapus/'.$p['id']) ?>">Hapus</a></td>
<?php endif; ?></tr>
<?php endforeach; ?>
</table></div></div>
