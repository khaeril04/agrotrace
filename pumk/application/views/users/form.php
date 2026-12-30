<h4 class="fw-bold"><?= isset($row)?'Edit':'Tambah' ?> Pengguna</h4>
<div class="card shadow-sm"><div class="card-body">
<form method="post" action="<?= site_url('users/simpan') ?>">
<input type="hidden" name="id" value="<?= isset($row)?$row['id']:'' ?>">
<div class="row"><div class="col-md-6 mb-2"><label>Username</label><input name="username" class="form-control" value="<?= isset($row)?$row['username']:'' ?>" required></div>
<div class="col-md-6 mb-2"><label>Password <?= isset($row)?'(kosongkan jika tidak diubah)':'' ?></label><input name="password" type="password" class="form-control" <?= isset($row)?'':'required' ?>></div></div>
<div class="mb-2"><label>Nama Lengkap</label><input name="nama" class="form-control" value="<?= isset($row)?$row['nama']:'' ?>" required></div>
<div class="row"><div class="col-md-6 mb-2"><label>Level</label>
<select name="level" class="form-select" required>
<?php foreach(['admin'=>'Admin (kelola semua)','kepala_balai'=>'Kepala Balai (tolak/ubah jadwal)','pj'=>'PJ (input/ubah jadwal)','pegawai'=>'Pegawai (monitoring)'] as $k=>$v): ?>
<option value="<?= $k ?>" <?= (isset($row)&&$row['level']==$k)?'selected':'' ?>><?= $v ?></option>
<?php endforeach; ?></select></div>
<div class="col-md-6 mb-2"><label>Kaitkan ke Pegawai (opsional)</label>
<select name="pegawai_id" class="form-select"><option value="">-- Tidak dikaitkan --</option>
<?php foreach($pegawai as $p): ?><option value="<?= $p['id'] ?>" <?= (isset($row)&&$row['pegawai_id']==$p['id'])?'selected':'' ?>><?= $p['nama'] ?></option><?php endforeach; ?></select></div></div>
<button class="btn btn-success">Simpan</button> <a class="btn btn-secondary" href="<?= site_url('users') ?>">Kembali</a>
</form></div></div>
