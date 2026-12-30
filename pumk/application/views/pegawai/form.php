<h4 class="fw-bold"><?= isset($row)?'Edit':'Tambah' ?> Pegawai</h4>
<div class="card shadow-sm"><div class="card-body">
<form method="post" action="<?= site_url('pegawai/simpan') ?>">
<input type="hidden" name="id" value="<?= isset($row)?$row['id']:'' ?>">
<div class="mb-2"><label>Nama</label><input name="nama" class="form-control" value="<?= isset($row)?$row['nama']:set_value('nama') ?>" required></div>
<div class="row"><div class="col-md-6 mb-2"><label>NIP</label><input name="nip" class="form-control" value="<?= isset($row)?$row['nip']:set_value('nip') ?>" required></div>
<div class="col-md-6 mb-2"><label>Pangkat/Golongan</label><input name="pangkat_golongan" class="form-control" placeholder="cth: Penata / III-c" value="<?= isset($row)?$row['pangkat_golongan']:set_value('pangkat_golongan') ?>" required></div></div>
<div class="mb-2"><label>Jabatan</label><input name="jabatan" class="form-control" value="<?= isset($row)?$row['jabatan']:set_value('jabatan') ?>" required></div>
<div class="row"><div class="col-md-6 mb-2"><label>Unit Kerja</label><input name="unit_kerja" class="form-control" value="<?= isset($row)?$row['unit_kerja']:'BRMP Gorontalo' ?>"></div>
<div class="col-md-6 mb-2"><label>No HP</label><input name="no_hp" class="form-control" value="<?= isset($row)?$row['no_hp']:'' ?>"></div></div>
<button class="btn btn-success">Simpan</button> <a class="btn btn-secondary" href="<?= site_url('pegawai') ?>">Kembali</a>
</form></div></div>
