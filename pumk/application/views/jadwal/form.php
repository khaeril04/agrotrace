<h4 class="fw-bold"><?= isset($row)?'Ubah':'Buat' ?> Jadwal Perjalanan Dinas</h4>
<p class="text-muted">Form: no, nama, NIP, pangkat/golongan, dari, tujuan, tgl, lama, transport, akomodasi, harian, jumlah, TTD</p>
<div class="card shadow-sm"><div class="card-body">
<form method="post" action="<?= site_url('jadwal/simpan') ?>" id="formJadwal">
<input type="hidden" name="id" value="<?= isset($row)?$row['id']:'' ?>">
<div class="row">
<div class="col-md-6 mb-2"><label>Program / Kegiatan *</label>
<select name="program_id" class="form-select" required>
<option value="">-- Pilih --</option>
<?php foreach($program as $p): ?><option value="<?= $p['id'] ?>" <?= (isset($row)&&$row['program_id']==$p['id'])?'selected':'' ?>><?= $p['kode'] ?> - <?= $p['nama_kegiatan'] ?> (<?= $p['tahun_anggaran'] ?>)</option><?php endforeach; ?>
</select></div>
<div class="col-md-6 mb-2"><label>Pegawai (Nama) *</label>
<select name="pegawai_id" id="pegawai_id" class="form-select" required>
<option value="">-- Pilih Pegawai --</option>
<?php foreach($pegawai as $p): ?><option value="<?= $p['id'] ?>" data-nip="<?= $p['nip'] ?>" data-gol="<?= $p['pangkat_golongan'] ?>" <?= (isset($row)&&$row['pegawai_id']==$p['id'])?'selected':'' ?>><?= $p['nama'] ?> - <?= $p['nip'] ?></option><?php endforeach; ?>
</select>
<small>NIP: <b id="prevNip"><?= isset($row)?$row['nip']:'-' ?></b> | Gol: <b id="prevGol"><?= isset($row)?$row['pangkat_golongan']:'-' ?></b></small></div>
</div>
<div class="row">
<div class="col-md-6 mb-2"><label>Dari (lokasi sekarang) *</label><input name="dari_lokasi" class="form-control" value="<?= isset($row)?$row['dari_lokasi']:'Gorontalo' ?>" required></div>
<div class="col-md-6 mb-2"><label>Tujuan (lokasi dinas) *</label><input name="tujuan" class="form-control" value="<?= isset($row)?$row['tujuan']:'' ?>" required placeholder="cth: Manado / Jakarta"></div>
</div>
<div class="row">
<div class="col-md-6 mb-2"><label>Tgl Perjalanan *</label><input name="tgl_berangkat" type="date" class="form-control" id="tgl" value="<?= isset($row)?$row['tgl_berangkat']:'' ?>" required></div>
<div class="col-md-6 mb-2"><label>Lama Perjalanan (hari) *</label><input name="lama_hari" id="lama" type="number" min="1" class="form-control" value="<?= isset($row)?$row['lama_hari']:'1' ?>" required></div>
</div>
<div class="row">
<div class="col-md-4 mb-2"><label>Uang Transport (Rp)</label><input name="uang_transport" id="trans" type="number" class="form-control" value="<?= isset($row)?$row['uang_transport']:'0' ?>"></div>
<div class="col-md-4 mb-2"><label>Akomodasi (Rp)</label><input name="akomodasi" id="akom" type="number" class="form-control" value="<?= isset($row)?$row['akomodasi']:'0' ?>"></div>
<div class="col-md-4 mb-2"><label>Uang Harian (Rp/hari)</label><input name="uang_harian" id="harian" type="number" class="form-control" value="<?= isset($row)?$row['uang_harian']:'0' ?>"></div>
</div>
<div class="alert alert-info">Jumlah = Transport + Akomodasi + (Harian × Lama) = <b id="prevJumlah">Rp 0</b></div>
<hr>
<h6>Penandatangan (TTD)</h6>
<div class="row">
<div class="col-md-4 mb-2"><label>Nama TTD</label><input name="ttd_nama" class="form-control" value="<?= isset($row)&&$row['ttd_nama']?$row['ttd_nama']:'Dr. Ir. H. Mohamad Sjarif, M.Si' ?>"></div>
<div class="col-md-4 mb-2"><label>NIP TTD</label><input name="ttd_nip" class="form-control" value="<?= isset($row)?$row['ttd_nip']:'19680512 199403 1 001' ?>"></div>
<div class="col-md-4 mb-2"><label>Jabatan TTD</label><input name="ttd_jabatan" class="form-control" value="<?= isset($row)&&$row['ttd_jabatan']?$row['ttd_jabatan']:'Kepala Balai' ?>"></div>
</div>
<button class="btn btn-success">Simpan Jadwal</button>
<a class="btn btn-secondary" href="<?= site_url('jadwal') ?>">Kembali</a>
</form></div></div>
<script>
function hitung(){
  var t=+document.getElementById('trans').value||0;
  var a=+document.getElementById('akom').value||0;
  var h=+document.getElementById('harian').value||0;
  var l=+document.getElementById('lama').value||0;
  var j=t+a+(h*l);
  document.getElementById('prevJumlah').innerText='Rp '+j.toLocaleString('id-ID');
}
['trans','akom','harian','lama'].forEach(id=>document.getElementById(id).addEventListener('input',hitung));
document.getElementById('pegawai_id').addEventListener('change',function(){
  var o=this.options[this.selectedIndex];
  document.getElementById('prevNip').innerText=o.getAttribute('data-nip')||'-';
  document.getElementById('prevGol').innerText=o.getAttribute('data-gol')||'-';
});
hitung();
</script>
