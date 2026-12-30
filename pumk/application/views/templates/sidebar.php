<div class="col-md-2 p-0 sidebar no-print">
  <div class="p-3 brand-box">
    <h6 class="mb-0 fw-bold"><i class="bi bi-bank"></i> BRMP Gorontalo</h6>
    <small class="text-light opacity-75">Perjalanan Dinas ASN</small>
  </div>
  <div class="p-3">
    <div class="mb-3 small">
      <i class="bi bi-person-circle"></i> <b><?= $user['nama'] ?></b><br>
      <span class="badge bg-light text-dark"><?= str_replace('_',' ', $user['level']) ?></span>
    </div>
    <nav class="nav flex-column gap-1">
      <a class="nav-link px-2 py-2" href="<?= site_url('dashboard') ?>"><i class="bi bi-speedometer2"></i> Dashboard</a>
      <a class="nav-link px-2 py-2" href="<?= site_url('jadwal') ?>"><i class="bi bi-calendar-check"></i> Jadwal Dinas</a>
      <?php if(in_array($user['level'],['admin','pj'])): ?>
      <a class="nav-link px-2 py-2" href="<?= site_url('jadwal/tambah') ?>"><i class="bi bi-plus-circle"></i> Buat Jadwal</a>
      <?php endif; ?>
      <a class="nav-link px-2 py-2" href="<?= site_url('pegawai') ?>"><i class="bi bi-people"></i> Data Pegawai</a>
      <a class="nav-link px-2 py-2" href="<?= site_url('program') ?>"><i class="bi bi-journal-text"></i> Program/Kegiatan</a>
      <?php if($user['level']=='admin'): ?>
      <a class="nav-link px-2 py-2" href="<?= site_url('users') ?>"><i class="bi bi-person-gear"></i> Pengguna</a>
      <?php endif; ?>
      <a class="nav-link px-2 py-2 text-warning" href="<?= site_url('auth/logout') ?>"><i class="bi bi-box-arrow-right"></i> Logout</a>
    </nav>
    <hr class="border-light">
    <small class="opacity-75">Balai Besar Penerapan<br>Modernisasi Pertanian<br>Gorontalo</small>
  </div>
</div>
<div class="col-md-10 p-4">
<?php if($this->session->flashdata('success')): ?>
<div class="alert alert-success"><?= $this->session->flashdata('success') ?></div>
<?php endif; ?>
<?php if($this->session->flashdata('error')): ?>
<div class="alert alert-danger"><?= $this->session->flashdata('error') ?></div>
<?php endif; ?>
<?= validation_errors('<div class="alert alert-danger">','</div>') ?>
