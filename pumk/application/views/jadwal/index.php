<div class="d-flex justify-content-between align-items-center mb-3">
<h4 class="fw-bold mb-0">Jadwal Perjalanan Dinas</h4>
<?php if(in_array($user['level'],['admin','pj'])): ?><a class="btn btn-success" href="<?= site_url('jadwal/tambah') ?>">+ Buat Jadwal</a><?php endif; ?>
</div>
<form class="row g-2 mb-3" method="get">
<div class="col-md-4"><select name="program_id" class="form-select" onchange="this.form.submit()"><option value="">-- Semua Program --</option>
<?php foreach($program as $p): ?><option value="<?= $p['id'] ?>" <?= (@$filter['program_id']==$p['id'])?'selected':'' ?>><?= $p['kode'] ?> - <?= $p['nama_kegiatan'] ?></option><?php endforeach; ?></select></div>
<div class="col-md-3"><select name="status" class="form-select" onchange="this.form.submit()"><option value="">-- Semua Status --</option>
<?php foreach(['diajukan','disetujui','ditolak','revisi'] as $s): ?><option <?= (@$filter['status']==$s)?'selected':'' ?> value="<?= $s ?>"><?= ucfirst($s) ?></option><?php endforeach; ?></select></div>
<?php if($user['level']=='pegawai'): ?><div class="col-md-3"><label><input type="checkbox" name="milik_saya" value="1" onchange="this.form.submit()" <?= !empty($filter['pegawai_id'])?'checked':'' ?>> Hanya jadwal saya</label></div><?php endif; ?>
<div class="col-md-2"><a class="btn btn-secondary w-100" href="<?= site_url('jadwal') ?>">Reset</a></div>
</form>
<div class="card shadow-sm"><div class="card-body table-responsive">
<table class="table table-striped table-sm">
<tr><th>No</th><th>Nama / NIP / Gol</th><th>Program</th><th>Dari → Tujuan</th><th>Tgl / Lama</th><th>Jumlah</th><th>Status</th><th>Aksi</th></tr>
<?php $n=1; foreach($jadwal as $j): ?>
<tr <?= ($user['level']=='pegawai' && $user['pegawai_id']==$j['pegawai_id'])?'class="table-warning"':'' ?>>
<td><?= $n++ ?></td>
<td><b><?= $j['nama'] ?></b><br><small><?= $j['nip'] ?><br><?= $j['pangkat_golongan'] ?></small></td>
<td><small><?= $j['kode'] ?><br><?= $j['nama_kegiatan'] ?></small></td>
<td><?= $j['dari_lokasi'] ?> → <b><?= $j['tujuan'] ?></b></td>
<td><?= $j['tgl_berangkat'] ?><br><?= $j['lama_hari'] ?> hari</td>
<td>Rp <?= number_format($j['jumlah'],0,',','.') ?></td>
<td><span class="badge bg-<?= $j['status']=='disetujui'?'success':($j['status']=='ditolak'?'danger':($j['status']=='revisi'?'info':'warning')) ?>"><?= ucfirst($j['status']) ?></span></td>
<td><a class="btn btn-sm btn-primary" href="<?= site_url('jadwal/detail/'.$j['id']) ?>">Detail</a></td>
</tr>
<?php endforeach; ?>
<?php if(empty($jadwal)): ?><tr><td colspan="8" class="text-center">Belum ada jadwal.</td></tr><?php endif; ?>
</table></div></div>
