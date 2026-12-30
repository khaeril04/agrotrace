<?php
/**
 * Panel "Kegiatan yang Anda pegang" untuk PUMK / Penanggung Jawab.
 * Variabel: $held_kegiatan (array objek kegiatan), $uid_now (id pengguna).
 */
if (!isset($held_kegiatan) || !is_array($held_kegiatan)) {
    $held_kegiatan = [];
}
$uid_now = isset($uid_now) ? (int) $uid_now : (int) $this->session->userdata('id');
?>
<section class="card agro-held-card" aria-label="Kegiatan yang Anda pegang">
    <div class="card-body">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
            <h4 class="header-title mb-0">Kegiatan yang Anda pegang</h4>
            <span class="badge badge-info"><?php echo count($held_kegiatan); ?> kegiatan</span>
        </div>
        <?php if (empty($held_kegiatan)): ?>
            <div class="agro-empty">
                <span class="agro-empty__icon"><?php echo agro_icon('folder', 22); ?></span>
                <strong>Belum ada kegiatan yang Anda pegang</strong>
            </div>
        <?php else: ?>
            <div class="agro-held-list">
                <?php foreach ($held_kegiatan as $hk):
                    $tag_pj = !empty($hk->pjid) && (int) $hk->pjid === $uid_now;
                    $tag_pumk = !empty($hk->pumkid) && (int) $hk->pumkid === $uid_now;
                    $pj_nama = trim((string) ($hk->pj_user_nama ?? ''));
                    if ($pj_nama === '') {
                        $pj_nama = trim((string) ($hk->penanggung_jawab ?? ''));
                    }
                    ?>
                    <div class="agro-held-item">
                        <div class="agro-held-item__main">
                            <strong><?php echo html_escape($hk->nama); ?></strong>
                            <span class="agro-held-item__pj">
                                <?php echo agro_icon('users', 13); ?>
                                <span>PJ: <b><?php echo html_escape($pj_nama !== '' ? $pj_nama : '—'); ?></b></span>
                            </span>
                            <span class="agro-held-item__tags">
                                <?php if ($tag_pj): ?><span class="badge badge-success">Penanggung Jawab</span><?php endif; ?>
                                <?php if ($tag_pumk): ?><span class="badge badge-primary">PUMK</span><?php endif; ?>
                                <span class="badge badge-secondary">TA <?php echo (int) $hk->tahun; ?></span>
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
