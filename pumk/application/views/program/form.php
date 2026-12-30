<h4 class="fw-bold"><?= isset($row)?'Edit':'Tambah' ?> Program/Kegiatan</h4>
<div class="card shadow-sm"><div class="card-body">
<form method="post" action="<?= site_url('program/simpan') ?>">
<input type="hidden" name="id" value="<?= isset($row)?$row['id']:'' ?>">
<div class="row"><div class="col-md-4 mb-2"><label>Kode</label><input name="kode" class="form-control" value="<?= isset($row)?$row['kode']:'' ?>" required></div>
<div class="col-md-4 mb-2"><label>Tahun Anggaran</label><input name="tahun_anggaran" type="number" class="form-control" value="<?= isset($row)?$row['tahun_anggaran']:'2026' ?>" required></div>
<div class="col-md-4 mb-2"><label>Pagu (Rp)</label><input name="pagu" type="number" class="form-control" value="<?= isset($row)?$row['pagu']:'' ?>"></div></div>
<div class="mb-2"><label>Nama Program</label><input name="nama_program" class="form-control" value="<?= isset($row)?$row['nama_program']:'' ?>" required></div>
<div class="mb-2"><label>Nama Kegiatan</label><input name="nama_kegiatan" class="form-control" value="<?= isset($row)?$row['nama_kegiatan']:'' ?>" required></div>
<button class="btn btn-success">Simpan</button> <a class="btn btn-secondary" href="<?= site_url('program') ?>">Kembali</a>
</form></div></div>
