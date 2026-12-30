<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#23563b">
    <title>Masuk · AgroTrace</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 48 48'%3E%3Crect width='48' height='48' rx='14' fill='%2323563b'/%3E%3Cpath d='M24 37V21' stroke='%23E7EFCF' stroke-width='2.8' stroke-linecap='round'/%3E%3Cpath d='M24 27c-7.5-.6-12-4.4-12.5-11.8 7 .4 11.8 4.2 12.5 11.8Z' fill='%23C6DB8A'/%3E%3Cpath d='M24 22c.6-7.2 5.2-11 12.5-11.5-.4 7.3-5 11.2-12.5 11.5Z' fill='%23D7A24A'/%3E%3Cpath d='M17 38h14' stroke='%23E7EFCF' stroke-width='2.6' stroke-linecap='round'/%3E%3C/svg%3E">
    <link rel="preload" href="<?php echo base_url('assets/fonts/jakarta.woff2'); ?>" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?php echo base_url('assets/css/bootstrap.min.css'); ?>">
    <link rel="stylesheet" href="<?php echo base_url('assets/css/app-theme.css?v=20261230-27'); ?>">
</head>
<body class="agro-body login-page">
<main class="login-shell">
    <section class="login-hero" aria-label="Ilustrasi AgroTrace">
        <span class="login-hero__blob login-hero__blob--green" aria-hidden="true"></span>
        <span class="login-hero__blob login-hero__blob--gold" aria-hidden="true"></span>
        <img class="login-hero__art" src="<?php echo base_url('assets/images/logo/logof.PNG'); ?>" alt="AgroTrace — Sistem Informasi Tracking Surat" width="1440" height="1008" decoding="async" fetchpriority="high">
        <ul class="login-hero__chips" aria-label="Modul AgroTrace">
            <li class="login-chip">
                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="6" width="18" height="13" rx="2.5"/><path d="M3 10h18"/><circle cx="16.5" cy="14.5" r="1.2" fill="currentColor" stroke="none"/></svg>
                Kelola Keuangan
            </li>
            <li class="login-chip">
                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h4"/></svg>
                Kelola Pengajuan
            </li>
            <li class="login-chip">
                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg>
                Laporan
            </li>
        </ul>
    </section>

    <section class="login-panel">
        <div class="login-brand">
            <span class="agro-brand__mark"><?php echo agro_logo_svg(); ?></span>
            <div><strong>AgroTrace</strong><small>BRMP Gorontalo</small></div>
        </div>
        <h1>Masuk</h1>
        <div id="loginError" class="login-error" role="alert" hidden></div>
        <form id="loginForm" novalidate autocomplete="off">
            <div class="field">
                <label for="loginUsername">Username</label>
                <div class="login-input">
                    <span class="login-input__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                    </span>
                    <input class="form-control" id="loginUsername" name="username" maxlength="50" autocomplete="username" autocapitalize="none" spellcheck="false" placeholder="Username Anda" required>
                </div>
            </div>
            <div class="field">
                <label for="loginPassword">Kata sandi</label>
                <div class="login-input login-input--action">
                    <span class="login-input__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="2.5"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                    </span>
                    <input class="form-control" id="loginPassword" name="password" type="password" maxlength="200" autocomplete="current-password" placeholder="Kata sandi" required>
                    <button type="button" class="login-eye" id="togglePassword" aria-label="Tampilkan kata sandi" aria-pressed="false">
                        <svg class="login-eye__show" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg class="login-eye__hide" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" hidden><path d="M3 3l18 18M10.6 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a17.6 17.6 0 0 1-3.3 4.2M6.5 6.7C3.7 8.7 2 12 2 12s3.6 7 10 7a10 10 0 0 0 4.2-.9"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
                    </button>
                </div>
            </div>
            <div class="field">
                <label for="loginTahun">Periode Anggaran</label>
                <div class="login-input login-input--select">
                    <span class="login-input__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2.5"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>
                    </span>
                    <select class="form-control" id="loginTahun" name="tahun">
                        <option value="2026">2026</option>
                    </select>
                    <span class="login-input__chevron" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                    </span>
                </div>
            </div>
            <button type="submit" class="btn btn-primary login-submit" id="btnLogin">
                <span id="btnLoginLabel">Masuk</span>
                <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </button>
        </form>
        <p class="login-foot">© 2026 BRMP Gorontalo · AgroTrace</p>
    </section>
</main>
<script>
(function () {
    var API = <?php echo json_encode(sipagu_url('api/index.php')); ?>;
    var HOME = <?php echo json_encode(portal_url('')); ?>;
    var next = (function () {
        var v = new URLSearchParams(location.search).get('next');
        if (!v || v.charAt(0) !== '/' || v.charAt(1) === '/' || v.indexOf('\\') !== -1) return '';
        return v;
    })();
    var form = document.getElementById('loginForm');
    var btn = document.getElementById('btnLogin');
    var btnLabel = document.getElementById('btnLoginLabel');
    var errBox = document.getElementById('loginError');
    var sel = document.getElementById('loginTahun');
    var pwd = document.getElementById('loginPassword');
    var eye = document.getElementById('togglePassword');

    eye.addEventListener('click', function () {
        var show = pwd.type === 'password';
        pwd.type = show ? 'text' : 'password';
        eye.setAttribute('aria-pressed', show ? 'true' : 'false');
        eye.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        eye.querySelector('.login-eye__show').hidden = show;
        eye.querySelector('.login-eye__hide').hidden = !show;
        pwd.focus();
    });

    function showError(message) {
        errBox.textContent = message;
        errBox.hidden = false;
    }

    fetch(API + '?action=auth.status', { credentials: 'same-origin', cache: 'no-store' })
        .then(function (r) { return r.json(); })
        .then(function (res) {
            if (res && res.ok && res.data && res.data.authenticated) {
                location.href = next || HOME;
                return;
            }
            var d = (res && res.ok && res.data) ? res.data : {};
            var opts = (Array.isArray(d.tahunOptions) && d.tahunOptions.length) ? d.tahunOptions : [2026];
            sel.innerHTML = opts.map(function (y) {
                return '<option value="' + y + '"' + (Number(y) === Number(d.tahunDefault) ? ' selected' : '') + '>' + y + '</option>';
            }).join('');
        })
        .catch(function () { /* pakai opsi bawaan */ });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        errBox.hidden = true;
        var username = document.getElementById('loginUsername').value.trim();
        var password = pwd.value;
        if (!username || !password) {
            showError('Username dan kata sandi wajib diisi.');
            return;
        }
        btn.disabled = true;
        btnLabel.textContent = 'Memeriksa...';
        fetch(API + '?action=auth.login', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ username: username, password: password, tahun: parseInt(sel.value, 10) || 0 })
        })
            .then(function (r) { return r.json().catch(function () { return null; }); })
            .then(function (res) {
                if (res && res.ok) {
                    location.href = next || HOME;
                    return;
                }
                var msg = (res && res.errors && res.errors.length) ? res.errors[0] : ((res && res.message) || 'Gagal masuk.');
                showError(msg);
                btn.disabled = false;
                btnLabel.textContent = 'Masuk';
                pwd.value = '';
            })
            .catch(function () {
                showError('Tidak dapat terhubung ke server.');
                btn.disabled = false;
                btnLabel.textContent = 'Masuk';
            });
    });
})();
</script>
</body>
</html>
