<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login | Perjadin BRMP Gorontalo</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>body{background:linear-gradient(135deg,#0d3b2e,#1a7a5c);min-height:100vh}.card{border-radius:16px}</style>
</head>
<body class="d-flex align-items-center justify-content-center p-3">
<div class="card shadow p-4" style="max-width:420px;width:100%">
  <div class="text-center mb-3">
    <div class="fs-1">🏛️</div>
    <h5 class="fw-bold mb-0">BRMP Gorontalo</h5>
    <small class="text-muted">Sistem Jadwal Perjalanan Dinas ASN<br>Balai Besar Penerapan Modernisasi Pertanian</small>
  </div>
  <?php if($this->session->flashdata('error')): ?>
  <div class="alert alert-danger"><?= $this->session->flashdata('error') ?></div>
  <?php endif; ?>
  <form method="post" action="<?= site_url('auth/login') ?>">
    <div class="mb-2"><label>Username</label><input name="username" class="form-control" required autofocus></div>
    <div class="mb-3"><label>Password</label><input name="password" type="password" class="form-control" required></div>
    <button class="btn btn-success w-100">Login</button>
  </form>
  <hr>
  <small class="text-muted">Demo akun:<br>
  admin / admin123 (Admin)<br>
  kepala / kepala123 (Kepala Balai)<br>
  pj1 / pj123 (PJ)<br>
  pegawai1 / pegawai123 (Pegawai)</small>
</div>
</body>
</html>
