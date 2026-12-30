/* ==========================================================================
   SIPAGU — forms-users.js
   Halaman Manajemen User: daftar pengguna, tambah/edit, multi-peran, hapus.
   ========================================================================== */
(function () {
  'use strict';

  const S = window.SIPAGU;
  if (!S) return;

  const icon = S.icon;
  const esc = S.esc;
  const ui = S.ui;

  const ROLE_META = [
    { value: 'bendahara', label: 'Bendahara', desc: 'Kelola Keuangan (semua kegiatan) + Kelola Pengajuan: Proses Pengajuan, Perjalanan Dinas, Belanja Barang, Laporan.', cls: 'green' },
    { value: 'pumk', label: 'PUMK', desc: 'Kelola Keuangan khusus kegiatan yang dipegang sebagai PUMK + Perjalanan Dinas & Belanja Barang (bisa upload SPJ).', cls: 'blue' },
    { value: 'penanggung_jawab', label: 'Penanggung Jawab', desc: 'Kelola Pengajuan (AgroTrace) sesuai kegiatan yang dipegang sebagai Penanggung Jawab.', cls: 'teal' },
    { value: 'kabalai', label: 'Kepala Balai', desc: 'Kelola Keuangan (semua kegiatan) + Kelola Pengajuan: Ringkasan, Perjalanan Dinas, Belanja Barang.', cls: 'yellow' },
    { value: 'ppk', label: 'PPK', desc: 'Pejabat Pengambil Keputusan — melihat seluruh data pagu & pengajuan (hanya baca; tidak dapat mengubah data).', cls: 'violet' },
    { value: 'administrator', label: 'Administrator', desc: 'Akses penuh Kelola Keuangan & Kelola Pengajuan; dapat menambah/mengubah kegiatan dan pengguna.', cls: 'clay' }
  ];

  let usersCache = [];
  let usersPage = 1;
  let usersPerPage = 10;

  function roleLabel(role) {
    return S.views && S.views.roleLabel ? S.views.roleLabel(role) : role;
  }

  function rolesOf(user) {
    if (!user) return [];
    if (Array.isArray(user.roles) && user.roles.length) return user.roles.slice();
    return user.role ? [user.role] : [];
  }

  function roleClass(role) {
    const meta = ROLE_META.find(function (m) { return m.value === role; });
    return meta ? meta.cls : 'green';
  }

  function initialsOf(name) {
    const parts = String(name || 'Pengguna').trim().split(/\s+/).filter(Boolean);
    const a = parts[0] ? parts[0].charAt(0) : 'P';
    const b = parts[1] ? parts[1].charAt(0) : '';
    return (a + b).toUpperCase();
  }

  function isSelf(user) {
    return !!(user && S.currentUser && Number(user.id) === Number(S.currentUser.id));
  }

  function roleChipsHTML(roles) {
    const list = Array.isArray(roles) && roles.length ? roles : ['bendahara'];
    return '<div class="user-roles">' + list.map(function (role) {
      return '<span class="role-chip role-chip--' + roleClass(role) + '">' + esc(roleLabel(role)) + '</span>';
    }).join('') + '</div>';
  }

  function usersSummaryHTML(users) {
    const total = users.length;
    const active = users.filter(function (u) { return u.isActive; }).length;
    const inactive = total - active;
    const admins = users.filter(function (u) { return u.isActive && rolesOf(u).indexOf('administrator') !== -1; }).length;
    return '' +
      '<span class="keg-summary-bar__item keg-summary-bar__item--green"><span class="keg-summary-bar__icon">' + icon('users', 14) + '</span><span><strong>' + total + '</strong> pengguna</span></span>' +
      '<span class="keg-summary-bar__item keg-summary-bar__item--yellow"><span class="keg-summary-bar__icon">' + icon('userCheck', 14) + '</span><span><strong>' + active + '</strong> akun aktif</span></span>' +
      '<span class="keg-summary-bar__item keg-summary-bar__item--blue"><span class="keg-summary-bar__icon">' + icon('key', 14) + '</span><span><strong>' + admins + '</strong> administrator aktif</span></span>' +
      '<span class="keg-summary-bar__item keg-summary-bar__item--clay"><span class="keg-summary-bar__icon">' + icon('lock', 14) + '</span><span><strong>' + inactive + '</strong> akun nonaktif</span></span>';
  }

  function usersTableHTML(users) {
    if (!users.length) {
      return '<div class="empty-state">' +
        '<span class="empty-state__icon">' + icon('users', 25) + '</span>' +
        '<strong>Belum ada pengguna</strong>' +
        '<p>Tambahkan pengguna pertama untuk mengelola akses SIPAGU.</p>' +
      '</div>';
    }
    const rows = users.map(function (u, index) {
      const self = isSelf(u);
      const roles = rolesOf(u);
      const dateStr = u.createdAt ? String(u.createdAt).slice(0, 10) : '';
      return '' +
        '<tr>' +
          '<td><span class="seq-no">' + String(index + 1).padStart(2, '0') + '</span></td>' +
          '<td>' +
            '<div class="user-cell">' +
              '<span class="user-avatar" aria-hidden="true">' + esc(initialsOf(u.nama)) + '</span>' +
              '<div class="user-cell__body">' +
                '<strong>' + esc(u.nama) + (self ? ' <span class="user-self-tag">Anda</span>' : '') + '</strong>' +
                '<small>@' + esc(u.username) + (u.ttdScan ? ' <span class="user-ttd-chip">TTD</span>' : '') + '</small>' +
              '</div>' +
            '</div>' +
          '</td>' +
          '<td>' + roleChipsHTML(roles) + '</td>' +
          '<td><span class="user-status ' + (u.isActive ? 'user-status--active' : 'user-status--inactive') + '">' + (u.isActive ? 'Aktif' : 'Nonaktif') + '</span></td>' +
          '<td><span class="cell-sub">' + esc(dateStr ? S.fmtDate(dateStr) : '—') + '</span></td>' +
          '<td class="col-actions col-actions--wide">' +
            '<div class="item-actions">' +
              '<button type="button" class="icon-btn icon-btn--sm" data-action="edit-user" data-id="' + u.id + '" aria-label="Edit pengguna ' + esc(u.nama) + '" title="Edit pengguna">' + icon('edit', 15) + '</button>' +
              '<button type="button" class="icon-btn icon-btn--sm" data-action="delete-user" data-id="' + u.id + '" aria-label="Hapus pengguna ' + esc(u.nama) + '" title="' + (self ? 'Tidak dapat menghapus akun sendiri' : 'Hapus pengguna') + '" ' + (self ? 'disabled' : '') + '>' + icon('trash', 15) + '</button>' +
            '</div>' +
          '</td>' +
        '</tr>';
    }).join('');
    return '' +
      '<div class="table-wrap users-table-wrap">' +
        '<table class="table table--users">' +
          '<thead><tr><th>No</th><th>Nama &amp; Username</th><th>Peran / Level</th><th>Status</th><th>Dibuat</th><th class="col-actions"><span class="sr-only">Aksi</span></th></tr></thead>' +
          '<tbody>' + rows + '</tbody>' +
        '</table>' +
      '</div>';
  }

  function renderUsers() {
    return '' +
      '<div class="page-head">' +
        '<div class="page-head__main">' +
          '<div class="eyebrow">Administrasi Sistem</div>' +
          '<h1>Manajemen User</h1>' +
          '<p class="page-head__sub">Akun untuk SIPAGU dan AgroTrace; peran dipetakan otomatis.</p>' +
        '</div>' +
        '<div class="page-head__actions no-print">' +
          '<button type="button" class="btn btn--primary" data-action="new-user">' + icon('plus', 16) + ' Tambah User</button>' +
        '</div>' +
      '</div>' +
      '<div class="keg-summary-bar user-summary-bar" id="usersSummary"></div>' +
      '<div class="card users-card">' +
        '<div class="card__head card__head--wrap">' +
          '<div><h2>Daftar Pengguna</h2><p>Satu akun dapat memiliki beberapa peran.</p></div>' +
          '<span class="soft-chip soft-chip--blue" id="usersCountChip">Memuat…</span>' +
        '</div>' +
        '<div id="usersListWrap">' +
          '<div class="users-loading"><span class="btn-spinner" aria-hidden="true"></span><span>Memuat data pengguna…</span></div>' +
        '</div>' +
      '</div>';
  }

  function paintUsers() {
    const listWrap = document.getElementById('usersListWrap');
    const summary = document.getElementById('usersSummary');
    const chip = document.getElementById('usersCountChip');
    if (!listWrap) return;
    listWrap.innerHTML = usersTableHTML(usersCache) + (usersCache.length ? '<div id="usersPager"></div>' : '');
    if (summary) summary.innerHTML = usersSummaryHTML(usersCache);
    if (chip) chip.textContent = usersCache.length + ' pengguna';
    const rows = listWrap.querySelectorAll('.table--users tbody tr');
    const pagerEl = document.getElementById('usersPager');
    if (rows.length && pagerEl) {
      S.pager.mount({
        key: 'users',
        rows: rows,
        container: pagerEl,
        unit: 'pengguna',
        page: usersPage,
        perPage: usersPerPage,
        onChange: function (page, perPage, type) {
          usersPage = page;
          usersPerPage = perPage;
          if (type === 'page') S.pager.scrollTo(listWrap.querySelector('.users-table-wrap'));
        }
      });
    }
  }

  async function loadUsers() {
    const listWrap = document.getElementById('usersListWrap');
    if (!listWrap) return;
    try {
      const data = await S.api('users.list');
      usersCache = Array.isArray(data.users) ? data.users : [];
      paintUsers();
    } catch (err) {
      if (err && err.status === 401) return;
      if (!document.getElementById('usersListWrap')) return;
      const message = (err && err.errors && err.errors.length) ? err.errors[0] : (err && err.message ? err.message : 'Data pengguna gagal dimuat.');
      listWrap.innerHTML = '<div class="users-error">' + icon('alertTriangle', 20) + '<div><strong>Data pengguna tidak dapat dimuat</strong><span>' + esc(message) + '</span></div></div>';
    }
  }

  function bindUsersList() {
    usersCache = [];
    usersPage = 1;
    loadUsers();
  }

  /* ------------------------------------------------------------------------
     Form tambah / edit pengguna
     ------------------------------------------------------------------------ */

  function roleOptionsHTML(selected) {
    const picked = Array.isArray(selected) ? selected : [];
    return ROLE_META.map(function (meta) {
      const checked = picked.indexOf(meta.value) !== -1 ? ' checked' : '';
      return '' +
        '<label class="role-option role-option--' + meta.cls + '">' +
          '<input type="checkbox" name="userRoles" value="' + meta.value + '"' + checked + '>' +
          '<span class="role-option__card">' +
            '<span class="role-option__mark" aria-hidden="true">' + icon('check', 12) + '</span>' +
            '<span class="role-option__text"><strong>' + esc(meta.label) + '</strong><small>' + esc(meta.desc) + '</small></span>' +
          '</span>' +
        '</label>';
    }).join('');
  }

  function openUserForm(id) {
    const editing = id ? usersCache.find(function (u) { return Number(u.id) === Number(id); }) : null;
    if (id && !editing) {
      ui.showToast('Pengguna tidak ditemukan. Muat ulang halaman bila perlu.', 'error');
      return;
    }
    const self = isSelf(editing);
    const active = editing ? !!editing.isActive : true;
    const selectedRoles = editing ? rolesOf(editing) : ['bendahara'];
    let ttdValue = editing && editing.ttdScan ? editing.ttdScan : '';
    let ttdTouched = false;
    function ttdPreviewHTML(src) {
      return src
        ? '<img src="' + esc(src) + '" alt="Pratinjau tanda tangan">'
        : '<span class="user-ttd-empty">' + icon('edit', 20) + '<small>Belum ada scan tanda tangan</small></span>';
    }

    const content = '' +
      '<form id="userForm" novalidate autocomplete="off">' +
        '<div id="userErrors" class="form-errors" hidden style="margin-bottom:16px"></div>' +
        '<div class="field-grid">' +
          '<div class="field field--span2"><label for="userNama">Nama Lengkap <span class="req">*</span></label><input class="input" id="userNama" maxlength="100" placeholder="cth. Siti Aminah, S.P." value="' + esc(editing ? editing.nama : '') + '"></div>' +
          '<div class="field field--span2"><label for="userUsername">Username <span class="req">*</span></label><input class="input" id="userUsername" maxlength="50" placeholder="cth. bendahara1" autocapitalize="none" spellcheck="false" autocomplete="off" value="' + esc(editing ? editing.username : '') + '"><span class="field-hint">3–50 karakter: huruf, angka, titik, garis bawah, atau tanda hubung. Login tidak membedakan huruf besar/kecil.</span></div>' +
          '<div class="field"><label for="userPassword">Kata Sandi ' + (editing ? '' : '<span class="req">*</span>') + '</label><input class="input" id="userPassword" type="password" maxlength="200" autocomplete="new-password" placeholder="' + (editing ? 'Kosongkan bila tidak diubah' : 'Minimal 8 karakter') + '"><span class="field-hint">' + (editing ? 'Isi hanya jika ingin mengganti kata sandi.' : 'Minimal 8 karakter. Disimpan sebagai hash bcrypt.') + '</span></div>' +
          '<div class="field"><label for="userPasswordConfirm">Ulangi Kata Sandi</label><input class="input" id="userPasswordConfirm" type="password" maxlength="200" autocomplete="new-password" placeholder="Ulangi kata sandi"></div>' +
        '</div>' +
        '<div class="user-roles-section">' +
          '<div class="form-section__head"><div><h3>Peran / Level Pengguna <span class="req">*</span></h3><p>Centang satu atau lebih peran. Satu akun dapat memiliki lebih dari satu peran.</p></div></div>' +
          '<div class="role-options" role="group" aria-label="Peran pengguna">' + roleOptionsHTML(selectedRoles) + '</div>' +
        '</div>' +
        '<div class="user-ttd-section">' +
          '<div class="form-section__head"><div><h3>Scan Tanda Tangan</h3><p>Opsional — ditampilkan sebagai tanda tangan Bendahara Pengeluaran pada PDF laporan. Format PNG/JPG, maks. 1,5 MB.</p></div></div>' +
          '<div class="user-ttd-box">' +
            '<div class="user-ttd-preview" id="userTtdPreview">' + ttdPreviewHTML(ttdValue) + '</div>' +
            '<div class="user-ttd-controls">' +
              '<input class="input" type="file" id="userTtdFile" accept="image/png,image/jpeg">' +
              '<button type="button" class="btn btn--ghost btn--sm" id="userTtdClear">' + icon('trash', 14) + ' Hapus Tanda Tangan</button>' +
              '<span class="field-hint">Gunakan gambar latar transparan atau putih agar hasil cetak rapi.</span>' +
            '</div>' +
          '</div>' +
        '</div>' +
        '<label class="user-active-toggle' + (self ? ' is-locked' : '') + '">' +
          '<input type="checkbox" id="userActive"' + (active ? ' checked' : '') + (self ? ' disabled' : '') + '>' +
          '<span class="user-switch" aria-hidden="true"></span>' +
          '<span><strong>Akun aktif</strong><small>' + (self ? 'Anda tidak dapat menonaktifkan akun sendiri.' : 'Akun nonaktif tidak dapat masuk ke SIPAGU.') + '</small></span>' +
        '</label>' +
      '</form>';

    ui.openModal({
      title: editing ? 'Edit Pengguna' : 'Tambah Pengguna',
      subtitle: editing
        ? 'Perbarui data, peran/level, status aktif, atau kata sandi pengguna.'
        : 'Buat akun pengguna baru dan tentukan satu atau beberapa peran/level sekaligus.',
      size: 'md',
      content: content,
      footer: '<button type="button" class="btn btn--ghost" data-action="close-modal">Batal</button>' +
        '<button type="submit" form="userForm" class="btn btn--primary" id="btnSaveUser">' + icon('check', 16) + (editing ? ' Simpan Perubahan' : ' Simpan Pengguna') + '</button>'
    });

    const form = document.getElementById('userForm');
    if (!form) return;
    const ttdPreview = document.getElementById('userTtdPreview');
    const ttdFile = document.getElementById('userTtdFile');
    const ttdClear = document.getElementById('userTtdClear');
    function paintTtdPreview() {
      if (ttdPreview) ttdPreview.innerHTML = ttdPreviewHTML(ttdValue);
      if (ttdClear) ttdClear.disabled = !ttdValue;
    }
    paintTtdPreview();
    if (ttdFile) {
      ttdFile.addEventListener('change', function () {
        const f = ttdFile.files && ttdFile.files[0];
        if (!f) return;
        if (!/^image\/(png|jpeg)$/i.test(f.type)) {
          ui.showFormErrors('userErrors', ['Tanda tangan harus berupa gambar PNG atau JPG.']);
          ttdFile.value = '';
          return;
        }
        if (f.size > 1536 * 1024) {
          ui.showFormErrors('userErrors', ['Ukuran tanda tangan maksimal 1,5 MB.']);
          ttdFile.value = '';
          return;
        }
        const reader = new FileReader();
        reader.onload = function () {
          ttdValue = String(reader.result || '');
          ttdTouched = true;
          const errBox = document.getElementById('userErrors');
          if (errBox) errBox.hidden = true;
          paintTtdPreview();
        };
        reader.onerror = function () {
          ui.showFormErrors('userErrors', ['Berkas tanda tangan gagal dibaca.']);
        };
        reader.readAsDataURL(f);
      });
    }
    if (ttdClear) {
      ttdClear.addEventListener('click', function () {
        ttdValue = '';
        ttdTouched = true;
        if (ttdFile) ttdFile.value = '';
        paintTtdPreview();
      });
    }
    form.addEventListener('submit', async function (e) {
      e.preventDefault();
      const errors = [];
      const nama = document.getElementById('userNama').value.trim();
      const username = document.getElementById('userUsername').value.trim();
      const password = document.getElementById('userPassword').value;
      const confirm = document.getElementById('userPasswordConfirm').value;
      const roles = Array.prototype.slice.call(form.querySelectorAll('input[name="userRoles"]:checked')).map(function (el) { return el.value; });
      const isActiveEl = document.getElementById('userActive');
      const isActive = !!(isActiveEl && isActiveEl.checked);

      if (!nama) errors.push('Nama lengkap wajib diisi.');
      if (!username) errors.push('Username wajib diisi.');
      else if (!/^[A-Za-z0-9._-]{3,50}$/.test(username)) errors.push('Username harus 3–50 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.');
      if (!editing && password === '') errors.push('Kata sandi wajib diisi.');
      if (password !== '' && password.length < 8) errors.push('Kata sandi minimal 8 karakter.');
      if (password !== confirm) errors.push('Konfirmasi kata sandi tidak cocok.');
      if (!roles.length) errors.push('Pilih minimal satu peran/level untuk pengguna ini.');
      if (self && !isActive) errors.push('Anda tidak dapat menonaktifkan akun sendiri.');
      if (self && roles.indexOf('administrator') === -1) errors.push('Anda tidak dapat mencabut peran Administrator dari akun sendiri.');

      if (errors.length) {
        ui.showFormErrors('userErrors', errors);
        return;
      }

      const payload = { nama: nama, username: username, roles: roles, isActive: isActive };
      if (password !== '') payload.password = password;
      if (editing) payload.id = editing.id;
      if (ttdTouched) payload.ttdScan = ttdValue;

      const btn = document.getElementById('btnSaveUser');
      ui.setBusy(btn, true, 'Menyimpan...');
      try {
        const data = await S.api(editing ? 'users.update' : 'users.create', payload);
        usersCache = Array.isArray(data.users) ? data.users : usersCache;
        if (data.currentUser) {
          S.currentUser = data.currentUser;
          const sidebarEl = document.getElementById('sidebar');
          if (sidebarEl) sidebarEl.innerHTML = S.views.sidebarHTML(S.currentUser);
        }
        ui.closeModal();
        paintUsers();
        ui.showToast(data.message || (editing ? 'Data pengguna berhasil diperbarui.' : 'Pengguna berhasil ditambahkan.'), 'success');
      } catch (err) {
        ui.setBusy(btn, false);
        ui.showFormErrors('userErrors', (err.errors && err.errors.length) ? err.errors : [err.message]);
      }
    });
  }

  function requestDeleteUser(id) {
    const user = usersCache.find(function (u) { return Number(u.id) === Number(id); });
    if (!user) {
      ui.showToast('Pengguna tidak ditemukan.', 'error');
      return;
    }
    if (isSelf(user)) {
      ui.showToast('Anda tidak dapat menghapus akun sendiri.', 'info');
      return;
    }
    const roles = rolesOf(user).map(roleLabel).join(', ');
    ui.confirmAction({
      title: 'Hapus pengguna ini?',
      message: 'Pengguna <strong>' + esc(user.nama) + '</strong> (<code>@' + esc(user.username) + '</code>) dengan peran <strong>' + esc(roles) + '</strong> akan dihapus permanen.',
      detail: 'Pengguna yang dihapus tidak dapat masuk lagi ke SIPAGU. Data kegiatan dan pengajuan tidak terikat pada akun pengguna sehingga tetap aman.',
      confirmText: 'Ya, Hapus Pengguna',
      tone: 'danger',
      onConfirm: async function () {
        try {
          const data = await S.api('users.delete', { id: user.id });
          usersCache = Array.isArray(data.users) ? data.users : usersCache;
          paintUsers();
          ui.showToast(data.message || 'Pengguna berhasil dihapus.', 'success');
        } catch (err) {
          ui.openAlertModal({
            title: 'Gagal menghapus pengguna',
            message: 'Server menolak penghapusan pengguna ini.',
            items: (err.errors && err.errors.length) ? err.errors : [err.message],
            tone: 'danger',
            icon: 'alertTriangle'
          });
        }
      }
    });
  }

  S.usersUI = {
    renderUsers: renderUsers,
    bindUsersList: bindUsersList,
    openUserForm: openUserForm,
    requestDeleteUser: requestDeleteUser
  };
})();
