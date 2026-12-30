<div class="d-flex justify-content-between align-items-center mb-3">
<h4 class="fw-bold mb-0">Kelola Pengguna</h4>
<a class="btn btn-success" href="<?= site_url('users/tambah') ?>">+ Tambah</a></div>
<div class="card shadow-sm"><div class="card-body table-responsive">
<table class="table table-striped">
<tr><th>No</th><th>Username</th><th>Nama</th><th>Level</th><th>Pegawai</th><th>Aksi</th></tr>
<?php $n=1; foreach($users as $u): ?>
<tr><td><?= $n++ ?></td><td><?= $u['username'] ?></td><td><?= $u['nama'] ?></td><td><span class="badge bg-dark"><?= $u['level'] ?></span></td><td><?= $u['nama_pegawai']?:'-' ?></td>
<td><a class="btn btn-sm btn-warning" href="<?= site_url('users/edit/'.$u['id']) ?>">Edit</a>
<a class="btn btn-sm btn-danger" onclick="return confirm('Hapus?')" href="<?= site_url('users/hapus/'.$u['id']) ?>">Hapus</a></td></tr>
<?php endforeach; ?>
</table></div></div>
