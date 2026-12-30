/* ==========================================================================
   SIPAGU — ui.js
   Notifikasi, dialog modal, konfirmasi, dan panduan.
   ========================================================================== */
(function () {
  'use strict';

  const S = window.SIPAGU;
  if (!S) return;

  const icon = S.icon;
  const esc = S.esc;
  const modalRoot = document.getElementById('modalRoot');
  const toastRoot = document.getElementById('toastRoot');

  let lastFocused = null;
  let modalOnClose = null;
  let pendingConfirm = null;

  function showToast(message, type) {
    const kind = type || 'success';
    const el = document.createElement('div');
    el.className = 'toast toast--' + kind;
    const iconName = kind === 'error' ? 'alertTriangle' : kind === 'info' ? 'info' : 'checkCircle';
    el.innerHTML = '<span class="toast__icon">' + icon(iconName, 17) + '</span><span>' + esc(message) + '</span>' +
      '<button type="button" class="toast__close" aria-label="Tutup notifikasi">' + icon('x', 14) + '</button>';
    toastRoot.appendChild(el);
    window.requestAnimationFrame(function () { el.classList.add('is-show'); });
    let removed = false;
    function remove() {
      if (removed) return;
      removed = true;
      el.classList.remove('is-show');
      window.setTimeout(function () {
        if (el.parentNode) el.parentNode.removeChild(el);
      }, 280);
    }
    el.querySelector('.toast__close').addEventListener('click', remove);
    window.setTimeout(remove, kind === 'error' ? 5400 : 3800);
  }

  function openModal(options) {
    if (!modalRoot.classList.contains('is-open')) {
      lastFocused = document.activeElement;
    }
    modalOnClose = options.onClose || null;

    const subtitle = options.subtitle ? '<p>' + options.subtitle + '</p>' : '';
    const footer = options.footer ? '<footer class="modal__foot">' + options.footer + '</footer>' : '';

    modalRoot.innerHTML =
      '<div class="modal-backdrop" data-modal-backdrop>' +
        '<div class="modal modal--' + (options.size || 'md') + '" role="dialog" aria-modal="true" aria-labelledby="modalTitle">' +
          '<header class="modal__head">' +
            '<div><h2 id="modalTitle">' + options.title + '</h2>' + subtitle + '</div>' +
            '<button type="button" class="icon-btn" data-action="close-modal" aria-label="Tutup dialog">' + icon('x', 19) + '</button>' +
          '</header>' +
          '<div class="modal__body" id="modalBody">' + options.content + '</div>' +
          footer +
        '</div>' +
      '</div>';

    modalRoot.classList.add('is-open');
    document.body.classList.add('modal-open');

    window.requestAnimationFrame(function () {
      const modal = modalRoot.querySelector('.modal');
      if (!modal) return;
      const target = modal.querySelector('[autofocus]') ||
        modal.querySelector('.modal__body input:not([disabled]):not([type="hidden"]):not([type="file"]):not([hidden]), .modal__body select:not([disabled]), .modal__body textarea:not([disabled])') ||
        modal.querySelector('.modal__foot .btn:not([data-action="close-modal"])') ||
        modal.querySelector('[data-action="close-modal"]');
      if (target) {
        try { target.focus({ preventScroll: true }); } catch (err) { target.focus(); }
      }
    });
  }

  function closeModal() {
    if (!modalRoot.classList.contains('is-open')) return;
    const callback = modalOnClose;
    modalOnClose = null;
    pendingConfirm = null;
    modalRoot.classList.remove('is-open');
    modalRoot.innerHTML = '';
    document.body.classList.remove('modal-open');
    if (typeof callback === 'function') callback();
    if (lastFocused && document.contains(lastFocused)) {
      try { lastFocused.focus({ preventScroll: true }); } catch (err) { /* abaikan */ }
    }
    lastFocused = null;
  }

  function confirmAction(options) {
    const tone = options.tone || 'primary';
    pendingConfirm = options.onConfirm || null;
    const detail = options.detail ? '<div class="confirm-detail">' + options.detail + '</div>' : '';
    const iconBox = '<span class="confirm-modal__icon' + (tone === 'danger' ? ' confirm-modal__icon--danger' : '') + '">' +
      icon(tone === 'danger' ? 'alertTriangle' : 'helpCircle', 25) + '</span>';

    openModal({
      title: options.title,
      size: 'sm',
      onClose: function () { pendingConfirm = null; },
      content: '<div class="confirm-modal">' + iconBox + '<p>' + options.message + '</p>' + detail + '</div>',
      footer: '<button type="button" class="btn btn--ghost" data-action="close-modal">' + esc(options.cancelText || 'Batal') + '</button>' +
        '<button type="button" class="btn ' + (tone === 'danger' ? 'btn--danger' : 'btn--primary') + '" id="btnConfirmAction">' +
        esc(options.confirmText || 'Ya, Lanjutkan') + '</button>'
    });

    const btn = document.getElementById('btnConfirmAction');
    if (btn) {
      btn.addEventListener('click', function () {
        const fn = pendingConfirm;
        pendingConfirm = null;
        closeModal();
        if (typeof fn === 'function') fn();
      });
    }
  }

  function openAlertModal(options) {
    const items = options.items && options.items.length
      ? '<ul class="alert-modal__list">' + options.items.map(function (x) { return '<li>' + esc(x) + '</li>'; }).join('') + '</ul>'
      : '';
    openModal({
      title: options.title,
      size: 'sm',
      content: '<div class="alert-modal">' +
        '<span class="alert-modal__icon alert-modal__icon--' + (options.tone || 'ochre') + '">' + icon(options.icon || 'alertTriangle', 25) + '</span>' +
        '<p>' + options.message + '</p>' + items + '</div>',
      footer: '<button type="button" class="btn btn--primary" data-action="close-modal">' + esc(options.buttonText || 'Mengerti') + '</button>'
    });
  }

  function showFormErrors(elementId, errors) {
    const el = document.getElementById(elementId);
    if (!el) return;
    el.hidden = false;
    el.innerHTML = icon('alertTriangle', 18) + '<div><strong>Periksa kembali data berikut:</strong><ul>' +
      errors.map(function (e) { return '<li>' + esc(e) + '</li>'; }).join('') + '</ul></div>';
    const body = el.closest('.modal__body');
    if (body) {
      try { body.scrollTo({ top: 0, behavior: 'smooth' }); } catch (err) { body.scrollTop = 0; }
    }
  }

  function helpStep(no, title, text) {
    return '<div class="help-step"><span class="step-no">' + no + '</span><div><strong>' + title + '</strong><p>' + text + '</p></div></div>';
  }

  function helpFormulaRow(label, value) {
    return '<div class="formula-row"><dt>' + label + '</dt><dd>' + value + '</dd></div>';
  }

  function openHelpModal() {
    const content =
      '<p class="help-intro">Pemakaian pagu dihitung dari <strong>surat pengajuan</strong> yang merujuk item <strong>RAB awal</strong>.</p>' +
      '<div class="help-steps">' +
        helpStep('1', 'Kegiatan &amp; RAB', 'Isi pagu dan rincian RAB awal.') +
        helpStep('2', 'Catat Pengajuan', 'Pilih item RAB dan volume. Nilai dihitung otomatis.') +
        helpStep('3', 'Status', '<em>Diajukan</em> dan <em>Dicairkan</em> dihitung sebagai realisasi; <em>Ditolak</em> tidak.') +
        helpStep('4', 'Rekap &amp; Laporan', 'Lihat rekap, rincian per item, ekspor CSV, dan cetak.') +
      '</div>' +
      '<div class="help-formula">' +
        '<h3>Rumus</h3>' +
        '<dl>' +
          helpFormulaRow('Nilai Pengajuan', 'Σ volume × harga satuan RAB') +
          helpFormulaRow('Realisasi s.d. Pengajuan', 'Pengajuan sebelumnya + pengajuan ini') +
          helpFormulaRow('Sisa Anggaran', 'Pagu − realisasi s.d. pengajuan') +
        '</dl>' +
      '</div>';

    openModal({
      title: 'Panduan &amp; Rumus',
      size: 'md',
      content: content,
      footer: '<button type="button" class="btn btn--primary" data-action="close-modal">Tutup</button>'
    });
  }

  function setBusy(btn, busy, label) {
    if (!btn) return;
    if (busy) {
      if (!btn.dataset.busyHtml) btn.dataset.busyHtml = btn.innerHTML;
      btn.disabled = true;
      btn.classList.add('is-busy');
      btn.innerHTML = '<span class="btn-spinner" aria-hidden="true"></span><span>' + esc(label || 'Menyimpan...') + '</span>';
    } else {
      btn.disabled = false;
      btn.classList.remove('is-busy');
      if (btn.dataset.busyHtml) {
        btn.innerHTML = btn.dataset.busyHtml;
        delete btn.dataset.busyHtml;
      }
    }
  }

  function trapFocus(event) {
    if (event.key !== 'Tab' || !modalRoot.classList.contains('is-open')) return;
    const modal = modalRoot.querySelector('.modal');
    if (!modal) return;
    const focusable = Array.prototype.slice.call(modal.querySelectorAll(
      'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
    )).filter(function (el) { return el.offsetParent !== null; });
    if (!focusable.length) return;
    const first = focusable[0];
    const last = focusable[focusable.length - 1];
    if (event.shiftKey && document.activeElement === first) {
      event.preventDefault();
      last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
      event.preventDefault();
      first.focus();
    }
  }

  S.ui = {
    showToast: showToast,
    openModal: openModal,
    closeModal: closeModal,
    confirmAction: confirmAction,
    openAlertModal: openAlertModal,
    showFormErrors: showFormErrors,
    openHelpModal: openHelpModal,
    trapFocus: trapFocus,
    setBusy: setBusy,
    isModalOpen: function () { return modalRoot.classList.contains('is-open'); }
  };
})();
