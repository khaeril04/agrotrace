<?php
if (!is_logged_in()) {
    return;
}
?>
<div class="agro-page-head">
    <div>
        <div class="agro-page-head__eyebrow">Akun</div>
        <h1>Ubah Kata Sandi</h1>
    </div>
    <div class="agro-page-head__actions">
        <a class="btn btn-secondary" href="<?php echo html_escape(portal_url('')); ?>"><?php echo agro_icon('arrowLeft', 15); ?> Kembali ke Beranda</a>
    </div>
</div>

<div class="card agro-cp-card">
    <div class="card-body">
        <div id="cpAlert" class="callout callout--green" hidden></div>
        <div id="cpErrors" class="callout callout--ochre" hidden></div>
        <form id="cpForm" novalidate autocomplete="off">
            <div class="field">
                <label for="cpCurrent">Kata sandi saat ini <span class="req">*</span></label>
                <input class="form-control" id="cpCurrent" type="password" maxlength="200" autocomplete="current-password" required>
            </div>
            <div class="field">
                <label for="cpNew">Kata sandi baru <span class="req">*</span></label>
                <input class="form-control" id="cpNew" type="password" maxlength="200" autocomplete="new-password" required>
                <small class="text-muted">Minimal 8 karakter dan berbeda dari kata sandi saat ini.</small>
            </div>
            <div class="field">
                <label for="cpConfirm">Ulangi kata sandi baru <span class="req">*</span></label>
                <input class="form-control" id="cpConfirm" type="password" maxlength="200" autocomplete="new-password" required>
            </div>
            <button type="submit" class="btn btn-primary" id="cpSubmit">Simpan Kata Sandi</button>
        </form>
    </div>
</div>

<script>
(function () {
    var API = <?php echo json_encode(sipagu_url('api/index.php')); ?>;
    var form = document.getElementById('cpForm');
    var btn = document.getElementById('cpSubmit');
    var alertBox = document.getElementById('cpAlert');
    var errBox = document.getElementById('cpErrors');
    var csrf = '';

    function showErrors(list) {
        errBox.innerHTML = list.map(function (m) { return '<div>' + String(m).replace(/</g, '&lt;') + '</div>'; }).join('');
        errBox.hidden = false;
        alertBox.hidden = true;
    }

    fetch(API + '?action=auth.status', { credentials: 'same-origin', cache: 'no-store' })
        .then(function (r) { return r.json(); })
        .then(function (res) { if (res && res.ok && res.data) csrf = res.data.csrfToken || ''; })
        .catch(function () {});

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        errBox.hidden = true;
        alertBox.hidden = true;
        var current = document.getElementById('cpCurrent').value;
        var next = document.getElementById('cpNew').value;
        var confirm = document.getElementById('cpConfirm').value;
        var errors = [];
        if (!current) errors.push('Kata sandi saat ini wajib diisi.');
        if (next.length < 8) errors.push('Kata sandi baru minimal 8 karakter.');
        if (next !== confirm) errors.push('Konfirmasi kata sandi baru tidak cocok.');
        if (next !== '' && next === current) errors.push('Kata sandi baru harus berbeda dari kata sandi saat ini.');
        if (errors.length) { showErrors(errors); return; }

        btn.disabled = true;
        btn.textContent = 'Menyimpan...';
        fetch(API + '?action=auth.changePassword', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
            body: JSON.stringify({ currentPassword: current, newPassword: next, confirmPassword: confirm })
        })
            .then(function (r) { return r.json().catch(function () { return null; }); })
            .then(function (res) {
                if (res && res.ok) {
                    csrf = (res.data && res.data.csrfToken) || csrf;
                    form.reset();
                    alertBox.textContent = 'Kata sandi berhasil diubah.';
                    alertBox.hidden = false;
                    btn.disabled = false;
                    btn.textContent = 'Simpan Kata Sandi';
                    return;
                }
                var errs = (res && res.errors && res.errors.length) ? res.errors : [(res && res.message) || 'Gagal mengubah kata sandi.'];
                showErrors(errs);
                btn.disabled = false;
                btn.textContent = 'Simpan Kata Sandi';
            })
            .catch(function () {
                showErrors(['Tidak dapat terhubung ke server.']);
                btn.disabled = false;
                btn.textContent = 'Simpan Kata Sandi';
            });
    });
})();
</script>
