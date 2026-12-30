<h4 class="fw-bold">Dashboard</h4>
<p class="text-muted">Selamat datang, <b><?= $user['nama'] ?></b> (<?= str_replace('_',' ',$user['level']) ?>)</p>
<div class="row g-3 mb-3">
  <div class="col-md-3"><div class="card p-3 shadow-sm"><small>Pegawai ASN</small><h3><?= $total_pegawai ?></h3></div></div>
  <div class="col-md-3"><div class="card p-3 shadow-sm"><small>Total Jadwal</small><h3><?= $total_jadwal ?></h3></div></div>
  <div class="col-md-3"><div class="card p-3 shadow-sm"><small>Diajukan</small><h3 class="text-warning"><?= $diajukan ?></h3></div></div>
  <div class="col-md-3"><div class="card p-3 shadow-sm"><small>Disetujui</small><h3 class="text-success"><?= $disetujui ?></h3></div></div>
</div>
<div class="alert alert-success">Total anggaran disetujui: <b>Rp <?= number_format($total_anggaran,0,',','.') ?></b></div>

<?php if($user['level']=='pegawai' && !empty($jadwal_saya)): ?>
<div class="card shadow-sm mb-3"><div class="card-header bg-dark text-white">Jadwal Saya (nama saya muncul di jadwal)</div>
<div class="card-body table-responsive"><table class="table table-sm">
<tr><th>No</th><th>Tujuan</th><th>Tgl</th><th>Lama</th><th>Status</th></tr>
<?php $n=1; foreach($jadwal_saya as $j): ?>
<tr><td><?= $n++ ?></td><td><?= $j['tujuan'] ?></td><td><?= $j['tgl_berangkat'] ?></td><td><?= $j['lama_hari'] ?> hari</td><td><?= ucfirst($j['status']) ?></td></tr>
<?php endforeach; ?>
</table></div></div>
<?php endif; ?>

<div class="card shadow-sm"><div class="card-header">Jadwal Terbaru</div>
<div class="card-body table-responsive"><table class="table table-striped table-sm">
<tr><th>No</th><th>Nama</th><th>Tujuan</th><th>Tgl</th><th>Status</th><th></th></tr>
<?php $n=1; foreach($terbaru as $j): ?>
<tr><td><?= $n++ ?></td><td><?= $j['nama'] ?></td><td><?= $j['tujuan'] ?></td><td><?= $j['tgl_berangkat'] ?></td><td><?= ucfirst($j['status']) ?></td>
<td><a class="btn btn-sm btn-outline-primary" href="<?= site_url('jadwal/detail/'.$j['id']) ?>">Detail</a></td></tr>
<?php endforeach; ?>
</table></div></div>
