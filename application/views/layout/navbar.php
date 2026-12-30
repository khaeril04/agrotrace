<?php
/**
 * Sidebar + topbar AgroTrace (tema tunggal dengan SIPAGU).
 * Variabel: $menu_items (grup menu), $active_menu (controller aktif), $judul.
 */
$menu_groups = isset($menu_items) ? $menu_items : menu_items();
$active_controller = strtolower(isset($active_menu) ? $active_menu : $this->router->fetch_class());
$current_title = isset($judul) ? trim(str_replace('|', '', $judul)) : 'Dashboard';

$active_key = '';
$active_label = '';
$active_group = '';
foreach ($menu_groups as $g) {
    foreach ($g['items'] as $it) {
        if (!empty($it['external'])) {
            if (isset($it['key']) && $it['key'] === $active_controller) {
                $active_key = $it['key'];
                $active_label = $it['label'];
                $active_group = '';
            }
            continue;
        }
        $key = isset($it['key']) ? $it['key'] : strtolower(strtok($it['url'], '/'));
        if ($key === $active_controller) {
            $active_key = $key;
            $active_label = $it['label'];
            $active_group = isset($g['label']) && $g['label'] ? $g['label'] : '';
        }
    }
}
if ($active_key === '') {
    $active_label = $current_title;
}
$page_title = $active_label !== '' ? $active_label : $current_title;

$user_nama = (string) $this->session->userdata('nama');
if ($user_nama === '') {
    $user_nama = 'Pengguna';
}
$role_labels = agro_role_labels();
$role_text = $role_labels ? implode(' · ', $role_labels) : (isset($namarole) ? $namarole : 'Pengguna');
$initials = '';
foreach (preg_split('/\s+/', trim($user_nama)) as $word) {
    if ($word !== '' && strlen($initials) < 2) {
        $initials .= strtoupper(substr($word, 0, 1));
    }
}
$acc_nav = agro_access();
$is_admin_agro = !empty($acc_nav['is_admin']);
$role_switch = function_exists('agro_view_switch') ? agro_view_switch() : null;
?>
<aside class="agro-sidebar" id="agroSidebar" aria-label="Navigasi utama">
    <div class="agro-sidebar__art" aria-hidden="true">
        <svg viewBox="0 0 280 280" width="280" height="280" fill="none">
            <circle cx="200" cy="220" r="120" fill="#3a855b"/>
            <circle cx="80" cy="110" r="70" fill="#c5de9d"/>
            <path d="M0 250c60-40 120-40 180-10s80 30 100 40" stroke="#23563b" stroke-width="3"/>
        </svg>
    </div>

    <a class="agro-brand" href="<?php echo html_escape(portal_url('')); ?>" aria-label="AgroTrace — beranda">
        <span class="agro-brand__mark"><?php echo agro_logo_svg(); ?></span>
        <span class="agro-brand__text">
            <strong>AgroTrace</strong>
            <small>Kelola Pengajuan</small>
        </span>
    </a>

    <?php foreach ($menu_groups as $group): ?>
        <?php if (!empty($group['label'])): ?>
            <div class="agro-nav-label<?php echo !empty($group['module']) ? ' agro-nav-label--' . html_escape($group['module']) : ''; ?>">
                <?php if (!empty($group['module'])): ?><span class="agro-nav-label__dot"></span><?php endif; ?>
                <span><?php echo html_escape($group['label']); ?></span>
            </div>
        <?php endif; ?>
        <nav class="agro-nav" aria-label="<?php echo html_escape(!empty($group['label']) ? $group['label'] : 'Menu utama'); ?>">
            <?php foreach ($group['items'] as $it):
                $external = !empty($it['external']);
                $key = isset($it['key']) ? $it['key'] : strtolower(strtok($it['url'], '/'));
                $is_active = $key === $active_controller;
                $href = $external ? $it['url'] : site_url($it['url']);
                ?>
                <a class="agro-nav-link<?php echo $is_active ? ' is-active' : ''; ?><?php echo $external ? ' is-external' : ''; ?>"
                   href="<?php echo html_escape($href); ?>"<?php echo $is_active ? ' aria-current="page"' : ''; ?>>
                    <span class="agro-nav-link__icon"><?php echo agro_icon($it['icon'], 19); ?></span>
                    <span class="agro-nav-link__text"><?php echo html_escape($it['label']); ?></span>
                    <?php if ($external): ?><span class="agro-nav-link__ext" aria-hidden="true"><?php echo agro_icon('arrowUpRight', 13); ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
    <?php endforeach; ?>

    <div class="agro-sidebar__spacer"></div>

    <?php if ($role_switch): ?>
    <div class="agro-role-switch" id="agroRoleSwitch"
         data-active="<?php echo html_escape($role_switch['active']); ?>"
         data-url="<?php echo html_escape($role_switch['url']); ?>"
         data-csrf="<?php echo html_escape($role_switch['csrf']); ?>"
         data-home="<?php echo html_escape(portal_url('')); ?>">
        <span class="agro-role-switch__label">Mode Peran</span>
        <div class="agro-role-switch__options" role="group" aria-label="Pilih mode peran">
            <?php foreach ($role_switch['modes'] as $mode):
                $m_role = isset($mode['role']) ? (string) $mode['role'] : '';
                $m_label = isset($mode['label']) ? (string) $mode['label'] : $m_role;
                $m_active = ($m_role === $role_switch['active']);
                ?>
                <button type="button"
                        class="agro-role-switch__btn<?php echo $m_active ? ' is-active' : ''; ?>"
                        data-agro-switch-role="<?php echo html_escape($m_role); ?>"
                        aria-pressed="<?php echo $m_active ? 'true' : 'false'; ?>"
                        title="Tampilkan menu <?php echo html_escape($m_label); ?>"
                        <?php echo $m_active ? 'disabled' : ''; ?>><?php echo html_escape($m_label); ?></button>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <div class="agro-sidebar__user">
        <span class="agro-avatar" aria-hidden="true"><?php echo html_escape($initials ?: 'A'); ?></span>
        <div class="agro-sidebar__user-info" title="<?php echo html_escape($user_nama . ' · ' . $role_text); ?>">
            <strong><?php echo html_escape($user_nama); ?></strong>
            <small><?php echo html_escape($role_text); ?></small>
        </div>
        <div class="agro-sidebar__user-actions">
            <a class="agro-user-btn" href="<?php echo html_escape(site_url('beranda/ubah_sandi')); ?>" title="Ubah kata sandi"><?php echo agro_icon('key', 13); ?><span>Ubah sandi</span></a>
            <a class="agro-user-btn agro-user-btn--logout" href="<?php echo site_url('login/logout'); ?>" title="Keluar dari kedua aplikasi"><?php echo agro_icon('logOut', 13); ?><span>Keluar</span></a>
        </div>
    </div>
</aside>
<div class="agro-nav-overlay" id="agroNavOverlay" aria-hidden="true"></div>

<div class="agro-main">
    <header class="agro-topbar">
        <div class="agro-topbar__left">
            <button type="button" class="agro-icon-btn agro-topbar__menu" id="agroSidebarToggle" aria-label="Buka navigasi" aria-controls="agroSidebar" aria-expanded="false">
                <?php echo agro_icon('menu', 21); ?>
            </button>
            <nav class="agro-breadcrumb" aria-label="Lokasi halaman">
                <a href="<?php echo html_escape(portal_url('')); ?>">AgroTrace</a>
                <?php if ($active_group !== ''): ?><span class="sep">/</span><span><?php echo html_escape($active_group); ?></span><?php endif; ?>
                <span class="sep">/</span><strong><?php echo html_escape($page_title); ?></strong>
            </nav>
        </div>
        <div class="agro-topbar__right">
            <div class="agro-usermenu" id="agroUserMenu">
                <button type="button" class="agro-usermenu__toggle" id="agroUserToggle" aria-haspopup="true" aria-expanded="false">
                    <span class="agro-avatar agro-avatar--sm" aria-hidden="true"><?php echo html_escape($initials ?: 'A'); ?></span>
                    <span class="agro-usermenu__text">
                        <strong><?php echo html_escape($user_nama); ?></strong>
                        <small><?php echo html_escape($role_text); ?></small>
                    </span>
                    <?php echo agro_icon('chevronDown', 15); ?>
                </button>
                <div class="agro-usermenu__dropdown" role="menu">
                    <a role="menuitem" href="<?php echo html_escape(portal_url('')); ?>"><?php echo agro_icon('dashboard', 16); ?> <span>Beranda</span></a>
                    <?php if (!empty($acc_nav['can_keuangan'])): ?>
                    <a role="menuitem" href="<?php echo html_escape(sipagu_url('#/keuangan')); ?>"><?php echo agro_icon('wallet', 16); ?> <span>Kelola Keuangan</span></a>
                    <?php endif; ?>
                    <?php if ($is_admin_agro): ?>
                    <a role="menuitem" href="<?php echo html_escape(sipagu_url('#/users')); ?>"><?php echo agro_icon('users', 16); ?> <span>Manajemen User</span></a>
                    <?php endif; ?>
                    <a role="menuitem" href="<?php echo html_escape(site_url('beranda/ubah_sandi')); ?>"><?php echo agro_icon('key', 16); ?> <span>Ubah Kata Sandi</span></a>
                    <div class="agro-usermenu__sep"></div>
                    <a role="menuitem" class="is-danger" href="<?php echo site_url('login/logout'); ?>"><?php echo agro_icon('logOut', 16); ?> <span>Keluar</span></a>
                </div>
            </div>
        </div>
    </header>

    <main class="agro-content" id="agroContent">
