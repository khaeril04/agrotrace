    </main>
    <footer class="agro-footer">
        <span>&copy; <?php echo date('Y'); ?> BRMP Gorontalo · AgroTrace</span>
    </footer>
</div><!-- /.agro-main -->
</div><!-- /.agro-app -->

<div id="uiModalRoot" class="ui-modal-root" aria-live="polite"></div>
<div id="uiToastRoot" class="ui-toast-root" aria-live="polite" aria-atomic="false"></div>

<script src="<?php echo base_url('assets/vendor/bootstrap.bundle.min.js'); ?>"></script>
<script src="<?php echo base_url('assets/vendor/select2.min.js'); ?>"></script>
<script src="<?php echo base_url('assets/js/app-theme.js?v=20261228-5'); ?>"></script>
<?php
$flash_success = $this->session->flashdata('success');
$flash_error = $this->session->flashdata('error');
$flash_info = $this->session->flashdata('info');
?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (!window.Agro) return;
    <?php if ($flash_success): ?>Agro.toast(<?php echo json_encode((string) $flash_success); ?>, 'success');
    <?php endif; ?>
    <?php if ($flash_error): ?>Agro.toast(<?php echo json_encode((string) $flash_error); ?>, 'error');
    <?php endif; ?>
    <?php if ($flash_info): ?>Agro.toast(<?php echo json_encode((string) $flash_info); ?>, 'info');
    <?php endif; ?>
});
</script>
<?php if (isset($page_js)): ?>
<script><?php echo $page_js; ?></script>
<?php endif; ?>
</body>
</html>
