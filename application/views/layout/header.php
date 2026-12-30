<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#23563b">
    <title><?php echo html_escape(isset($judul) ? trim(str_replace('|', '', $judul)) : 'AgroTrace'); ?> · AgroTrace</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 48 48'%3E%3Crect width='48' height='48' rx='14' fill='%2323563b'/%3E%3Cpath d='M24 37V21' stroke='%23E7EFCF' stroke-width='2.8' stroke-linecap='round'/%3E%3Cpath d='M24 27c-7.5-.6-12-4.4-12.5-11.8 7 .4 11.8 4.2 12.5 11.8Z' fill='%23C6DB8A'/%3E%3Cpath d='M24 22c.6-7.2 5.2-11 12.5-11.5-.4 7.3-5 11.2-12.5 11.5Z' fill='%23D7A24A'/%3E%3Cpath d='M17 38h14' stroke='%23E7EFCF' stroke-width='2.6' stroke-linecap='round'/%3E%3C/svg%3E">
    <link rel="preload" href="<?php echo base_url('assets/fonts/jakarta.woff2'); ?>" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?php echo base_url('assets/css/bootstrap.min.css'); ?>">
    <link rel="stylesheet" href="<?php echo base_url('assets/css/font-awesome.min.css'); ?>">
    <link rel="stylesheet" href="<?php echo base_url('assets/vendor/select2.min.css'); ?>">
    <link rel="stylesheet" href="<?php echo base_url('assets/vendor/select2-bootstrap-5.min.css'); ?>">
    <link rel="stylesheet" href="<?php echo base_url('assets/css/app-theme.css?v=20261230-27'); ?>">
    <?php if (isset($page_css)): ?>
    <style><?php echo $page_css; ?></style>
    <?php endif; ?>
    <script src="<?php echo base_url('assets/vendor/jquery-3.6.0.min.js'); ?>"></script>
</head>
<body class="agro-body">
<div class="agro-app" id="agroApp">
