/* =====================================================
 * AgroTrace — JS global (tema tunggal dengan SIPAGU).
 *  - Navigasi sidebar mobile + dropdown pengguna
 *  - Popup terpadu (modal, alert, konfirmasi, toast) — pengganti SweetAlert2
 *  - Shim jQuery .modal() -> Bootstrap 5 (kode view lama memakai API BS4)
 *  - Agro.ajax / Agro.popup / Agro.toast
 *  - Select2 untuk semua <select> (kecuali baris per halaman)
 * ===================================================== */
(function () {
    'use strict';

    /* ---------- Ikon garis (sama dengan SIPAGU & helper agro_icon) ---------- */
    var ICONS = {
        success: '<path d="M21.8 10A10 10 0 1 1 17 3.3"/><path d="m9 11 3 3L22 4"/>',
        error: '<path d="M10.3 3.9 2.4 17.3a2 2 0 0 0 1.7 3h15.8a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4M12 17h.01"/>',
        warning: '<path d="M10.3 3.9 2.4 17.3a2 2 0 0 0 1.7 3h15.8a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4M12 17h.01"/>',
        info: '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>',
        question: '<circle cx="12" cy="12" r="10"/><path d="M9.2 9a2.9 2.9 0 0 1 5.6 1c0 2-2.8 2.4-2.8 4"/><path d="M12 17.5h.01"/>',
        x: '<path d="M18 6 6 18M6 6l12 12"/>',
        check: '<path d="m5 12 5 5L20 7"/>',
        checkCircle: '<circle cx="12" cy="12" r="10"/><path d="m8.5 12.5 2.5 2.5 4.5-5"/>',
        arrowRight: '<path d="M5 12h14M13 6l6 6-6 6"/>',
        arrowLeft: '<path d="M19 12H5M11 18l-6-6 6-6"/>',
        lock: '<rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>'
    };

    function icon(name, size) {
        var s = size || 20;
        return '<svg class="agro-icon" width="' + s + '" height="' + s + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + (ICONS[name] || ICONS.info) + '</svg>';
    }

    function escapeHtml(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    /* ---------- 1. Navigasi sidebar & menu pengguna ---------- */
    function closeNav() {
        document.body.classList.remove('nav-open');
        var btn = document.getElementById('agroSidebarToggle');
        if (btn) {
            btn.setAttribute('aria-expanded', 'false');
            btn.setAttribute('aria-label', 'Buka navigasi');
        }
    }

    function closeUserMenu() {
        document.querySelectorAll('#agroUserMenu.is-open').forEach(function (m) {
            m.classList.remove('is-open');
            var t = m.querySelector('#agroUserToggle');
            if (t) t.setAttribute('aria-expanded', 'false');
        });
    }

    document.addEventListener('click', function (e) {
        if (e.target.closest('#agroSidebarToggle')) {
            var open = document.body.classList.toggle('nav-open');
            var btn = document.getElementById('agroSidebarToggle');
            if (btn) {
                btn.setAttribute('aria-expanded', open ? 'true' : 'false');
                btn.setAttribute('aria-label', open ? 'Tutup navigasi' : 'Buka navigasi');
            }
            return;
        }
        if (e.target.closest('#agroNavOverlay')) {
            closeNav();
            return;
        }
        var toggle = e.target.closest('#agroUserToggle');
        if (toggle) {
            e.preventDefault();
            var wrap = toggle.closest('#agroUserMenu');
            var willOpen = !wrap.classList.contains('is-open');
            closeUserMenu();
            if (willOpen) {
                wrap.classList.add('is-open');
                toggle.setAttribute('aria-expanded', 'true');
            }
            return;
        }
        if (!e.target.closest('#agroUserMenu')) {
            closeUserMenu();
        }
    });

    /* ---------- 2. Shim jQuery .modal() -> Bootstrap 5 ---------- */
    function installModalShim() {
        if (!window.jQuery) return;
        var $ = window.jQuery;
        if (window.bootstrap && window.bootstrap.Modal && !$.fn.modal) {
            $.fn.modal = function (action) {
                return this.each(function () {
                    var inst = window.bootstrap.Modal.getOrCreateInstance(this);
                    if (action === 'show') inst.show();
                    else if (action === 'hide') inst.hide();
                    else if (action === 'toggle') inst.toggle();
                    else if (action === 'dispose') inst.dispose();
                });
            };
        }
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', installModalShim);
    } else {
        installModalShim();
    }
    window.addEventListener('load', installModalShim);

    /* ---------- 3. Toast ---------- */
    function toast(message, type) {
        var root = document.getElementById('uiToastRoot');
        if (!root) return;
        if (!message) return;
        var kind = type === 'error' ? 'error' : (type === 'info' ? 'info' : 'success');
        var el = document.createElement('div');
        el.className = 'ui-toast ui-toast--' + kind;
        el.setAttribute('role', kind === 'error' ? 'alert' : 'status');
        el.innerHTML = '<span class="ui-toast__icon">' + icon(kind === 'success' ? 'success' : (kind === 'error' ? 'error' : 'info'), 17) + '</span>' +
            '<span class="ui-toast__text">' + escapeHtml(message) + '</span>' +
            '<button type="button" class="ui-toast__close" aria-label="Tutup notifikasi">' + icon('x', 13) + '</button>';
        root.appendChild(el);
        window.requestAnimationFrame(function () { el.classList.add('is-show'); });
        var removed = false;
        function remove() {
            if (removed) return;
            removed = true;
            el.classList.remove('is-show');
            window.setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 260);
        }
        el.querySelector('.ui-toast__close').addEventListener('click', remove);
        window.setTimeout(remove, kind === 'error' ? 6000 : 4200);
    }

    /* ---------- 4. Modal terpadu ---------- */
    var modalRoot = null;
    var lastFocused = null;
    var modalOnClose = null;
    var modalCloser = null;

    function getModalRoot() {
        if (!modalRoot) modalRoot = document.getElementById('uiModalRoot');
        return modalRoot;
    }

    function isModalOpen() {
        var root = getModalRoot();
        return !!(root && root.classList.contains('is-open'));
    }

    function closeModal(result) {
        var root = getModalRoot();
        if (!root || !root.classList.contains('is-open')) return;
        var closer = modalCloser;
        var onClose = modalOnClose;
        modalCloser = null;
        modalOnClose = null;
        root.classList.remove('is-open');
        root.innerHTML = '';
        document.body.classList.remove('ui-modal-open');
        if (typeof closer === 'function') closer(result);
        if (typeof onClose === 'function') onClose(result);
        if (lastFocused && document.contains(lastFocused)) {
            try { lastFocused.focus({ preventScroll: true }); } catch (err) { /* abaikan */ }
        }
        lastFocused = null;
    }

    function openModal(opts) {
        var root = getModalRoot();
        if (!root) return;
        opts = opts || {};
        if (!root.classList.contains('is-open')) lastFocused = document.activeElement;
        modalOnClose = opts.onClose || null;
        modalCloser = null;

        var subtitle = opts.subtitle ? '<p>' + escapeHtml(opts.subtitle) + '</p>' : '';
        var footer = opts.footer ? '<footer class="ui-modal__foot">' + opts.footer + '</footer>' : '';
        root.innerHTML =
            '<div class="ui-modal-backdrop" data-ui-modal-backdrop>' +
                '<div class="ui-modal ui-modal--' + (opts.size || 'sm') + '" role="dialog" aria-modal="true" aria-labelledby="uiModalTitle">' +
                    '<header class="ui-modal__head">' +
                        '<div><h2 id="uiModalTitle">' + (opts.title || '') + '</h2>' + subtitle + '</div>' +
                        '<button type="button" class="ui-modal__x" data-ui-modal-close aria-label="Tutup dialog">' + icon('x', 18) + '</button>' +
                    '</header>' +
                    '<div class="ui-modal__body" id="uiModalBody">' + (opts.content || '') + '</div>' +
                    footer +
                '</div>' +
            '</div>';
        root.classList.add('is-open');
        document.body.classList.add('ui-modal-open');

        window.requestAnimationFrame(function () {
            var modal = root.querySelector('.ui-modal');
            if (!modal) return;
            var target = modal.querySelector('[data-autofocus]') || modal.querySelector('.ui-modal__foot .ui-modal__btn:last-child') || modal.querySelector('[data-ui-modal-close]');
            if (target) {
                try { target.focus({ preventScroll: true }); } catch (err) { target.focus(); }
            }
        });
    }

    document.addEventListener('click', function (e) {
        if (!isModalOpen()) return;
        var root = getModalRoot();
        if (e.target.closest('[data-ui-modal-close]')) {
            e.preventDefault();
            closeModal(false);
            return;
        }
        if (e.target && e.target.hasAttribute && e.target.hasAttribute('data-ui-modal-backdrop')) {
            closeModal(false);
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            if (isModalOpen()) {
                closeModal(false);
                return;
            }
            if (document.body.classList.contains('nav-open')) {
                closeNav();
                return;
            }
            closeUserMenu();
            return;
        }
        if (e.key === 'Tab' && isModalOpen()) {
            var root = getModalRoot();
            var modal = root.querySelector('.ui-modal');
            if (!modal) return;
            var focusable = Array.prototype.slice.call(modal.querySelectorAll(
                'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
            )).filter(function (el) { return el.offsetParent !== null; });
            if (!focusable.length) return;
            var first = focusable[0];
            var last = focusable[focusable.length - 1];
            if (e.shiftKey && document.activeElement === first) {
                e.preventDefault();
                last.focus();
            } else if (!e.shiftKey && document.activeElement === last) {
                e.preventDefault();
                first.focus();
            }
        }
    });

    var ICON_BY_KIND = {
        success: 'success',
        error: 'error',
        warning: 'warning',
        info: 'info',
        question: 'question'
    };

    function alertDialog(options) {
        if (typeof options === 'string') options = { message: options };
        options = options || {};
        var kind = ICON_BY_KIND[options.icon] ? options.icon : (ICON_BY_KIND[options.tone] ? options.tone : 'info');
        var title = options.title || ({ success: 'Berhasil', error: 'Gagal', warning: 'Perhatian', info: 'Informasi' }[kind] || 'Informasi');
        var bodyHtml = options.html ? options.html : (options.message || options.text ? '<p>' + escapeHtml(options.message || options.text) + '</p>' : '');
        var content = '<div class="ui-alert">' +
            '<span class="ui-alert__icon ui-alert__icon--' + kind + '">' + icon(kind, 26) + '</span>' +
            '<div class="ui-alert__text">' + bodyHtml + '</div>' +
            '</div>';
        return new Promise(function (resolve) {
            openModal({
                title: escapeHtml(title),
                size: 'sm',
                content: content,
                footer: '<button type="button" class="ui-modal__btn ui-modal__btn--primary" data-ui-modal-close>' + escapeHtml(options.confirmText || 'Mengerti') + '</button>',
                onClose: function (result) { resolve(result); }
            });
        });
    }

    function confirmDialog(title, text, confirmText, options) {
        if (title && typeof title === 'object') {
            options = title;
            title = options.title;
            text = options.text || options.message;
            confirmText = options.confirmText;
        }
        options = options || {};
        var isDanger = options.tone === 'danger' || (!options.tone && /hapus|tolak|keluar/i.test(String(title || '') + ' ' + String(confirmText || '')));
        var kind = isDanger ? 'error' : (ICON_BY_KIND[options.tone] || 'question');
        var content = '<div class="ui-alert ui-alert--center">' +
            '<span class="ui-alert__icon ui-alert__icon--' + (isDanger ? 'danger' : (options.tone || 'question')) + '">' + icon(kind, 26) + '</span>' +
            '<div class="ui-alert__text"><p>' + escapeHtml(text || 'Data yang dihapus tidak dapat dikembalikan.') + '</p>' + (options.detail ? '<div class="ui-alert__detail">' + options.detail + '</div>' : '') + '</div>' +
            '</div>';
        return new Promise(function (resolve) {
            var btnId = 'uiConfirmOk';
            openModal({
                title: escapeHtml(title || 'Konfirmasi'),
                size: 'sm',
                content: content,
                footer: '<button type="button" class="ui-modal__btn ui-modal__btn--ghost" data-ui-modal-close>' + escapeHtml(options.cancelText || 'Batal') + '</button>' +
                    '<button type="button" class="ui-modal__btn ' + (isDanger ? 'ui-modal__btn--danger' : 'ui-modal__btn--primary') + '" id="' + btnId + '">' + escapeHtml(confirmText || 'Ya, Lanjutkan') + '</button>',
                onClose: function (result) { resolve(result === true); }
            });
            var btn = document.getElementById(btnId);
            if (btn) {
                btn.addEventListener('click', function () {
                    modalCloser = null;
                    closeModal(true);
                });
            }
        });
    }

    /* ---------- 5. API publik ---------- */
    var STATUS_KIND = { success: 'success', error: 'error', validation_error: 'warning', info: 'info' };

    function popup(res, onOk) {
        res = res || {};
        var kind = ICON_BY_KIND[res.alert_type] ? res.alert_type : (STATUS_KIND[res.status] || 'info');
        var title = res.alert_title || ({ success: 'Berhasil', error: 'Gagal', validation_error: 'Periksa Kembali', info: 'Informasi' }[res.status] || 'Informasi');
        var message = res.message || '';
        alertDialog({ icon: kind, title: title, message: message }).then(function () {
            if (res.status === 'success' && typeof onOk === 'function') onOk(res);
        });
    }

    function ajax(url, opts) {
        opts = opts || {};
        var fetchOpts = { method: opts.method || 'GET', credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } };
        if (opts.data) {
            if (opts.data instanceof FormData) {
                fetchOpts.method = opts.method || 'POST';
                fetchOpts.body = opts.data;
            } else {
                fetchOpts.method = opts.method || 'POST';
                fetchOpts.headers['Content-Type'] = 'application/json';
                fetchOpts.body = JSON.stringify(opts.data);
            }
        }
        return window.fetch(url, fetchOpts).then(function (r) {
            if (r.status === 401) {
                return r.json().catch(function () { return {}; }).then(function (data) {
                    if (data && data.redirect) {
                        window.location.href = data.redirect;
                        return new Promise(function () {});
                    }
                    throw new Error(data.message || 'Sesi Anda telah berakhir.');
                });
            }
            if (!r.ok) throw new Error('HTTP ' + r.status);
            return r.json();
        }).catch(function (err) {
            if (!opts.silent) {
                alertDialog({ icon: 'error', title: 'Koneksi atau server bermasalah', message: err && err.message ? err.message : 'Permintaan tidak dapat diproses.' });
            }
            throw err;
        });
    }

    /* ---------- Popup status tracking (tanpa buka tab baru) ---------- */
    function trackBadgeClass(status) {
        if (status === 'Selesai') return 'badge-success';
        if (status === 'Diterima Dikeuangan') return 'badge-primary';
        if (status === 'Terbit SPBY' || status === 'Proses Pencairan' || status === 'Dana Sudah Ada') return 'badge-warning';
        return 'badge-info';
    }

    function openTrackPopup(id, statusUrl, moreUrl) {
        if (!statusUrl) return;
        openModal({
            title: 'Status Pengajuan',
            subtitle: 'Memuat status...',
            size: 'sm',
            content: '<div class="agro-track-loading">Memuat status pengajuan...</div>',
            footer: '<button type="button" class="ui-modal__btn ui-modal__btn--ghost" data-ui-modal-close>Tutup</button>'
        });
        fetch(statusUrl, {
            credentials: 'same-origin',
            cache: 'no-store',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (!res || res.status !== 'success') {
                    throw new Error((res && res.message) || 'Status pengajuan tidak dapat dimuat.');
                }
                var curStatus = res.current_status || '';
                var steps = Array.isArray(res.steps) ? res.steps : [];
                var stepsHtml = steps.map(function (s) {
                    var mark = s.state === 'done' ? '&#10003;' : (s.state === 'active' ? '&#8226;' : '');
                    return '<li class="agro-track-step is-' + escapeHtml(s.state) + '">' +
                        '<span class="agro-track-step__dot">' + mark + '</span>' +
                        '<span class="agro-track-step__label">' + escapeHtml(s.label) + '</span>' +
                        '</li>';
                }).join('');
                var content = '<div class="agro-track-popup">' +
                    '<div class="agro-track-head">' +
                        '<span class="agro-track-head__label">Status saat ini</span>' +
                        '<span class="badge ' + trackBadgeClass(curStatus) + '">' + escapeHtml(curStatus) + '</span>' +
                    '</div>' +
                    '<ol class="agro-track-steps">' + stepsHtml + '</ol>' +
                    '<div class="agro-track-meta">' +
                        '<div><span>LPJ</span><strong>' + escapeHtml(res.lpj || '-') + '</strong></div>' +
                        '<div><span>Tanggal cair</span><strong>' + escapeHtml(res.tglcair || 'Belum Cair') + '</strong></div>' +
                    '</div>' +
                    '</div>';
                var footer = '<button type="button" class="ui-modal__btn ui-modal__btn--ghost" data-ui-modal-close>Tutup</button>' +
                    '<a class="ui-modal__btn ui-modal__btn--primary" href="' + escapeHtml(res.more_url || moreUrl || '#') + '" data-autofocus>More</a>';
                openModal({
                    title: 'Status Pengajuan',
                    subtitle: res.noSurat || '',
                    size: 'sm',
                    content: content,
                    footer: footer
                });
            })
            .catch(function (err) {
                openModal({
                    title: 'Status Pengajuan',
                    size: 'sm',
                    content: '<div class="callout callout--ochre">' + escapeHtml(err && err.message ? err.message : 'Status pengajuan tidak dapat dimuat.') + '</div>',
                    footer: '<button type="button" class="ui-modal__btn ui-modal__btn--ghost" data-ui-modal-close>Tutup</button>'
                });
            });
    }

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-track-status]');
        if (!btn) return;
        e.preventDefault();
        openTrackPopup(btn.getAttribute('data-track-status'), btn.getAttribute('data-track-url'), btn.getAttribute('data-track-more'));
    });

    /* ---------- Switch mode peran di sidebar (akun Administrator + peran lain) ---------- */
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-agro-switch-role]');
        if (!btn || btn.disabled) return;
        var wrap = btn.closest('.agro-role-switch');
        if (!wrap || wrap.classList.contains('is-loading')) return;
        e.preventDefault();
        var role = btn.getAttribute('data-agro-switch-role');
        var active = wrap.getAttribute('data-active');
        if (!role || role === active) return;
        var url = wrap.getAttribute('data-url');
        var csrf = wrap.getAttribute('data-csrf') || '';
        var home = wrap.getAttribute('data-home') || '';
        var buttons = wrap.querySelectorAll('[data-agro-switch-role]');
        wrap.classList.add('is-loading');
        buttons.forEach(function (b) { b.disabled = true; });
        fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-Token': csrf
            },
            body: JSON.stringify({ role: role })
        }).then(function (r) {
            return r.json().catch(function () { return null; }).then(function (j) {
                return { ok: r.ok, json: j };
            });
        }).then(function (res) {
            if (!res.ok || !res.json || !res.json.ok) {
                toast((res.json && res.json.message) ? res.json.message : 'Gagal mengganti mode peran.', 'error');
                wrap.classList.remove('is-loading');
                buttons.forEach(function (b) { b.disabled = b.classList.contains('is-active'); });
                return;
            }
            if (home) window.location.href = home;
            else window.location.reload();
        }).catch(function () {
            toast('Tidak dapat terhubung ke server untuk mengganti mode peran.', 'error');
            wrap.classList.remove('is-loading');
            buttons.forEach(function (b) { b.disabled = b.classList.contains('is-active'); });
        });
    });

    window.Agro = {
        ui: {
            open: openModal,
            close: closeModal,
            isOpen: isModalOpen,
            toast: toast,
            alert: alertDialog,
            confirm: confirmDialog,
            escape: escapeHtml,
            icon: icon
        },
        alert: alertDialog,
        confirm: confirmDialog,
        popup: popup,
        ajax: ajax,
        toast: toast,
        closeUserMenu: closeUserMenu,
        closeNav: closeNav
    };

    /* ---------- 6. Select2 (dropdown searchable) ---------- */
    var AGRO_ID_LANG = {
        errorLoading: function () { return 'Data gagal dimuat'; },
        inputTooLong: function (a) { return 'Hapus ' + (a.input.length - a.maximum) + ' karakter'; },
        inputTooShort: function (a) { return 'Ketik ' + (a.minimum - a.input.length) + ' karakter lagi'; },
        loadingMore: function () { return 'Memuat...'; },
        maximumSelected: function (a) { return 'Pilih maksimal ' + a.maximum + ' data'; },
        noResults: function () { return 'Data tidak ditemukan'; },
        searching: function () { return 'Mencari...'; },
        removeAllItems: function () { return 'Hapus semua pilihan'; }
    };

    function enhanceSelects() {
        if (!window.jQuery || !window.jQuery.fn.select2) return;
        var $ = window.jQuery;
        $('select:not(#rowsPerPage):not(#perPageSelect):not([data-no-select2]):not(.no-select2)').each(function () {
            var $sel = $(this);
            if ($sel.hasClass('select2-hidden-accessible')) return;
            var first = this.options[0];
            var ph = (first && first.value === '') ? $.trim(first.text) : '';
            var $modal = $sel.closest('.modal');
            $sel.select2({
                theme: 'bootstrap-5',
                width: '100%',
                placeholder: ph || undefined,
                allowClear: !!ph,
                closeOnSelect: !this.multiple,
                dropdownParent: $modal.length ? $modal : $(document.body),
                language: AGRO_ID_LANG
            });
        });
        $('select.js-autosubmit').off('change.agroSubmit').on('change.agroSubmit', function () {
            if (this.form) this.form.submit();
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', enhanceSelects);
    } else {
        enhanceSelects();
    }
})();
