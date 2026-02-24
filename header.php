<!DOCTYPE html>
<html <?php language_attributes(); ?> dir="rtl">
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="<?php echo esc_attr(get_option('novel_primary_color','#7c3aed')); ?>">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?> data-theme="<?php echo esc_attr(get_user_meta(get_current_user_id(), 'novel_theme', true) ?: 'light'); ?>">
<?php wp_body_open(); ?>

<?php if (novel_is_maintenance() && !current_user_can('manage_options')): ?>
<?php locate_template('maintenance.php', true); exit; ?>
<?php endif; ?>

<!-- پیشرفت صفحه -->
<div id="page-progress" aria-hidden="true"></div>

<!-- هدر اصلی -->
<header id="site-header" class="site-header <?php echo is_single() ? 'header-minimal' : ''; ?>">
    <div class="header-container">
        <!-- لوگو -->
        <a href="<?php echo home_url(); ?>" class="site-logo" aria-label="<?php bloginfo('name'); ?>">
            <?php $logo = get_option('novel_logo_url',''); ?>
            <?php if ($logo): ?>
            <img src="<?php echo esc_url($logo); ?>" alt="<?php bloginfo('name'); ?>" height="40">
            <?php else: ?>
            <span class="logo-text"><?php bloginfo('name'); ?></span>
            <?php endif; ?>
        </a>

        <!-- ناوبری اصلی -->
        <nav class="site-nav" id="site-nav" aria-label="ناوبری اصلی">
            <?php
            wp_nav_menu([
                'theme_location' => 'primary',
                'menu_class'     => 'nav-menu',
                'fallback_cb'    => 'novel_fallback_nav',
                'container'      => false,
            ]);
            ?>
        </nav>

        <!-- ابزارهای هدر -->
        <div class="header-tools">

            <!-- جستجو -->
            <?php if (novel_is_module_active('advanced_search')): ?>
            <button class="btn-icon btn-search" id="btn-open-search" aria-label="جستجو" title="جستجو (Ctrl+K)">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            </button>
            <?php endif; ?>

            <!-- حالت شب -->
            <?php if (novel_is_module_active('dark_mode')): ?>
            <button class="btn-icon btn-theme" id="btn-toggle-theme" aria-label="تغییر تم">
                <svg class="icon-sun" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
                <svg class="icon-moon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
            </button>
            <?php endif; ?>

            <?php if (is_user_logged_in()):
                $current_user_id = get_current_user_id();
                $unread_count    = (int)get_transient('novel_unread_notif_' . $current_user_id);
            ?>

            <!-- اعلان‌ها -->
            <?php if (novel_is_module_active('notifications')): ?>
            <button class="btn-icon btn-notifications" id="btn-notifications" aria-label="اعلان‌ها">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                <?php if ($unread_count > 0): ?>
                <span class="notif-badge" id="notif-badge"><?php echo $unread_count > 99 ? '99+' : $unread_count; ?></span>
                <?php else: ?>
                <span class="notif-badge hidden" id="notif-badge"></span>
                <?php endif; ?>
            </button>
            <div class="notif-dropdown" id="notif-dropdown" hidden>
                <div class="notif-header">
                    <h4>اعلان‌ها</h4>
                    <button class="btn-mark-all-read" id="btn-mark-all-read">همه خوانده شد</button>
                </div>
                <div class="notif-list" id="notif-list"><div class="notif-loading">⏳</div></div>
            </div>
            <?php endif; ?>

            <!-- منوی کاربر -->
            <div class="user-menu-wrap" id="user-menu-wrap">
                <button class="btn-user-menu" id="btn-user-menu" aria-expanded="false">
                    <img src="<?php echo esc_url(novel_get_avatar($current_user_id, 36)); ?>"
                         alt="<?php echo esc_attr(wp_get_current_user()->display_name); ?>"
                         width="36" height="36"
                         class="header-avatar">
                    <?php if (!novel_is_email_verified($current_user_id)): ?>
                    <span class="verify-dot" title="ایمیل تأیید نشده">!</span>
                    <?php endif; ?>
                </button>
                <div class="user-dropdown" id="user-dropdown" hidden>
                    <div class="user-dropdown-header">
                        <img src="<?php echo esc_url(novel_get_avatar($current_user_id, 48)); ?>" width="48" height="48">
                        <div>
                            <strong><?php echo esc_html(wp_get_current_user()->display_name); ?></strong>
                            <?php if (novel_is_module_active('coins')): ?>
                            <span class="coin-balance">💰 <?php echo novel_format_number(novel_get_coin_balance($current_user_id)); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <ul class="user-dropdown-menu">
                        <li><a href="<?php echo esc_url(get_permalink(get_option('novel_dashboard_page_id'))); ?>">📊 داشبورد</a></li>
                        <li><a href="<?php echo esc_url(get_permalink(get_option('novel_dashboard_page_id'))); ?>?tab=library">📚 کتابخانه</a></li>
                        <li><a href="<?php echo esc_url(get_permalink(get_option('novel_dashboard_page_id'))); ?>?tab=wallet">💰 کیف‌پول</a></li>
                        <li><a href="<?php echo esc_url(get_permalink(get_option('novel_dashboard_page_id'))); ?>?tab=profile">⚙️ پروفایل</a></li>
                        <?php if (current_user_can('author') || current_user_can('administrator')): ?>
                        <li><a href="<?php echo esc_url(get_permalink(get_option('novel_dashboard_page_id'))); ?>?tab=author">✍️ پنل نویسنده</a></li>
                        <?php endif; ?>
                        <?php if (current_user_can('manage_options')): ?>
                        <li><a href="<?php echo admin_url(); ?>">🔧 پنل مدیریت</a></li>
                        <?php endif; ?>
                        <li class="separator"></li>
                        <li><a href="<?php echo wp_logout_url(home_url()); ?>">🚪 خروج</a></li>
                    </ul>
                </div>
            </div>

            <?php else: ?>

            <!-- دکمه ورود -->
            <a href="<?php echo esc_url(get_permalink(get_option('novel_auth_page_id'))); ?>?action=login" class="btn btn-outline btn-sm">ورود</a>
            <a href="<?php echo esc_url(get_permalink(get_option('novel_auth_page_id'))); ?>?action=register" class="btn btn-primary btn-sm">ثبت‌نام</a>

            <?php endif; ?>

            <!-- همبرگر موبایل -->
            <button class="btn-hamburger" id="btn-hamburger" aria-label="منو" aria-expanded="false">
                <span></span><span></span><span></span>
            </button>
        </div>
    </div>
</header>

<!-- منوی موبایل -->
<div class="mobile-nav" id="mobile-nav" hidden>
    <div class="mobile-nav-inner">
        <?php
        wp_nav_menu([
            'theme_location' => 'primary',
            'menu_class'     => 'mobile-menu',
            'fallback_cb'    => 'novel_fallback_nav',
            'container'      => false,
        ]);
        ?>
    </div>
</div>

<!-- پوشش تاریک -->
<div class="overlay" id="overlay" hidden></div>

<!-- مودال جستجو -->
<?php if (novel_is_module_active('advanced_search')): ?>
<div class="search-modal" id="search-modal" role="dialog" aria-label="جستجو" hidden>
    <div class="search-modal-inner">
        <div class="search-input-wrap">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" id="global-search-input" placeholder="جستجو در رمان‌ها..." autocomplete="off" dir="auto">
            <kbd class="search-esc">Esc</kbd>
        </div>
        <div id="search-suggestions" class="search-suggestions"></div>
        <div id="search-results-preview" class="search-results-preview"></div>
        <div class="search-footer">
            <a href="<?php echo add_query_arg('page', 'search', get_permalink(get_option('novel_search_page_id'))); ?>" class="search-advanced-link">جستجوی پیشرفته ←</a>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- نوار اعلان ایمیل -->
<?php if (is_user_logged_in() && !novel_is_email_verified(get_current_user_id())): ?>
<div class="email-verify-banner" id="email-verify-banner">
    ⚠️ ایمیل شما هنوز تأیید نشده است.
    <button class="btn-resend-verify" id="btn-resend-verify">📧 ارسال مجدد لینک</button>
    <button class="btn-dismiss-banner" onclick="this.parentElement.remove()">✕</button>
</div>
<?php endif; ?>

<!-- پیام موفق تأیید ایمیل -->
<?php if (isset($_GET['email_verified'])): ?>
<div class="toast-container"><div class="toast toast-success">✅ ایمیل شما با موفقیت تأیید شد! 🎉</div></div>
<?php endif; ?>

<?php if (isset($_GET['payment']) && $_GET['payment'] === 'success'): ?>
<div class="toast-container"><div class="toast toast-success">✅ پرداخت موفق! سکه‌ها به حسابتان اضافه شد 💰</div></div>
<?php elseif (isset($_GET['payment']) && $_GET['payment'] === 'failed'): ?>
<div class="toast-container"><div class="toast toast-error">❌ پرداخت ناموفق. لطفاً دوباره امتحان کنید.</div></div>
<?php endif; ?>

<div id="main-wrapper">
<?php
}

/**
 * منوی پیش‌فرض اگر منویی تنظیم نشده
 */
function novel_fallback_nav() {
    $pages = [
        home_url()                                                       => 'خانه',
        get_post_type_archive_link('novel')                              => 'رمان‌ها',
        get_permalink(get_option('novel_rankings_page_id'))              => 'رتبه‌بندی',
        get_permalink(get_option('novel_authors_page_id'))               => 'نویسندگان',
    ];
    echo '<ul class="nav-menu">';
    foreach ($pages as $url => $label) {
        if (!$url) continue;
        $active = (get_permalink() === $url || (home_url('/') === $url && is_front_page())) ? 'current-menu-item' : '';
        echo '<li class="' . $active . '"><a href="' . esc_url($url) . '">' . esc_html($label) . '</a></li>';
    }
    echo '</ul>';
}
