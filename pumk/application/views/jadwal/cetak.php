<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>Cetak Jadwal #<?= $row['id'] ?></title>
<style>body{font-family:Arial;font-size:12pt}table{border-collapse:collapse;width:100%}th,td{border:1px solid #000;padding:6px}.kop{text-align:center;border-bottom:3px double #000;margin-bottom:12px;padding-bottom:8px}.ttd{margin-top:30px;width:100%}.ttd div{float:right;width:260px;text-align:center}</style>
</head><body onload="window.print()">
<div class="kop"><b>BALAI BESAR PENERAPAN MODERNISASI PERTANIAN (BRMP) GORONTALO</b><br>Jl. Pertanian No.1, Gorontalo<br><b>JADWAL PERJALANAN DINAS</b></div>
<table>
<tr><th width="30">No</th><th>Nama / NIP / Pangkat-Gol</th><th>Dari / Tujuan / Tgl / Lama</th><th>Rincian Biaya</th><th>Jumlah</th></tr>
<tr><td>1</td>
<td><?= $row['nama'] ?><br><?= $row['nip'] ?><br><?= $row['pangkat_golongan'] ?></td>
<td><?= $row['dari_lokasi'] ?> → <?= $row['tujuan'] ?><br><?= $row['tgl_berangkat'] ?><br><?= $row['lama_hari'] ?> hari<br><small><?= $row['nama_kegiatan'] ?></small></td>
<td>Transport: Rp <?= number_format($row['uang_transport'],0,',','.') ?><br>Akomodasi: Rp <?= number_format($row['akomodasi'],0,',','.') ?><br>Harian: Rp <?= number_format($row['uang_harian'],0,',','.') ?> x <?= $row['lama_hari'] ?></td>
<td><b>Rp <?= number_format($row['jumlah'],0,',','.') ?></b></td></tr>
</table>
<div class="ttd"><div>Gorontalo, <?= date('d-m-Y') ?><br><?= $row['ttd_jabatan'] ?><br><br><br><br><br><b><u><?= $row['ttd_nama'] ?></u></b><br>NIP. <?= $row['ttd_nip'] ?></div></div>
</body></html>
