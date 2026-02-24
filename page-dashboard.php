<?php
/**
 * Template Name: داشبورد کاربر
 */

if (!defined('ABSPATH')) exit;

if (!is_user_logged_in()) {
    wp_redirect(get_permalink(get_option('novel_auth_page_id')) . '?redirect_to=' . urlencode(get_permalink()));
    exit;
}

get_header();

global $wpdb;
$user_id   = get_current_user_id();
$user      = wp_get_current_user();
$tab       = sanitize_text_field($_GET['tab'] ?? 'overview');
$is_author = current_user_can('author') || current_user_can('administrator');
$is_admin  = current_user_can('manage_options');

$tabs = [
    'overview'  => ['icon'=>'📊', 'label'=>'خلاصه'],
    'library'   => ['icon'=>'📚', 'label'=>'کتابخانه'],
    'history'   => ['icon'=>'📋', 'label'=>'تاریخچه'],
    'wallet'    => ['icon'=>'💰', 'label'=>'کیف‌پول'],
    'profile'   => ['icon'=>'⚙️', 'label'=>'پروفایل'],
    'notifications' => ['icon'=>'🔔', 'label'=>'اعلان‌ها'],
    'achievements'  => ['icon'=>'🏆', 'label'=>'دستاوردها'],
];
if ($is_author) $tabs['author'] = ['icon'=>'✍️', 'label'=>'پنل نویسنده'];
if (!$is_author && get_user_meta($user_id, 'novel_author_status', true) !== 'pending') {
    $tabs['become_author'] = ['icon'=>'📝', 'label'=>'شدن نویسنده'];
}
?>
<main class="dashboard-page" id="main-content">
<div class="container">
<div class="dashboard-layout">

    <!-- سایدبار -->
    <aside class="dashboard-sidebar">
        <!-- پروفایل کوچک -->
        <div class="sidebar-profile">
            <div class="sidebar-avatar-wrap">
                <img src="<?php echo esc_url(novel_get_avatar($user_id, 80)); ?>"
                     alt="<?php echo esc_attr($user->display_name); ?>"
                     width="80" height="80" class="sidebar-avatar">
                <?php if (novel_is_email_verified($user_id)): ?>
                <span class="verified-tick" title="ایمیل تأیید شده">✅</span>
                <?php endif; ?>
            </div>
            <h3 class="sidebar-username"><?php echo esc_html($user->display_name); ?></h3>
            <div class="sidebar-badges">
                <?php foreach (novel_get_user_badges($user_id) as $badge): ?>
                <span class="badge <?php echo esc_attr($badge['class']); ?>"><?php echo $badge['label']; ?></span>
                <?php endforeach; ?>
            </div>
            <?php if (novel_is_module_active('coins')): ?>
            <div class="sidebar-balance">💰 <strong><?php echo novel_format_number(novel_get_coin_balance($user_id)); ?></strong> سکه</div>
            <?php endif; ?>
        </div>

        <!-- منو -->
        <nav class="dashboard-nav">
            <?php foreach ($tabs as $key => $tab_info): ?>
            <a href="?tab=<?php echo $key; ?>"
               class="dash-nav-item <?php echo $tab === $key ? 'active' : ''; ?>"
               data-tab="<?php echo $key; ?>">
                <span class="nav-icon"><?php echo $tab_info['icon']; ?></span>
                <span><?php echo $tab_info['label']; ?></span>
                <?php if ($key === 'notifications'):
                    $unread = (int)get_transient('novel_unread_notif_' . $user_id);
                    if ($unread): ?>
                <span class="nav-badge"><?php echo $unread; ?></span>
                <?php endif; endif; ?>
            </a>
            <?php endforeach; ?>
        </nav>

        <!-- آمار سریع -->
        <div class="sidebar-quick-stats">
            <?php
            $comment_count = (int)get_user_meta($user_id,'novel_comment_total',true);
            $library_count = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->prefix}user_library WHERE user_id=%d",$user_id));
            $follower_count= (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->prefix}user_follows WHERE following_id=%d",$user_id));
            $ach_count     = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->prefix}user_achievements WHERE user_id=%d",$user_id));
            ?>
            <div class="qs-item"><div class="qs-val"><?php echo novel_format_number($comment_count); ?></div><div class="qs-lbl">دیدگاه</div></div>
            <div class="qs-item"><div class="qs-val"><?php echo novel_format_number($library_count); ?></div><div class="qs-lbl">کتابخانه</div></div>
            <div class="qs-item"><div class="qs-val"><?php echo novel_format_number($follower_count); ?></div><div class="qs-lbl">دنبال‌کننده</div></div>
            <div class="qs-item"><div class="qs-val"><?php echo novel_format_number($ach_count); ?></div><div class="qs-lbl">دستاورد</div></div>
        </div>
    </aside>

    <!-- محتوای اصلی -->
    <div class="dashboard-content" id="dashboard-content">

        <?php if (!novel_is_email_verified($user_id)): ?>
        <div class="alert alert-warning">
            ⚠️ ایمیل شما هنوز تأیید نشده. برخی امکانات محدود است.
            <button class="btn btn-sm btn-warning" id="btn-resend-verify">📧 ارسال مجدد</button>
        </div>
        <?php endif; ?>

        <!-- ══ تب خلاصه ══ -->
        <?php if ($tab === 'overview'): ?>
        <div class="dash-tab" id="tab-overview">
            <h2 class="dash-title">سلام <?php echo esc_html(mb_substr($user->display_name,0,15)); ?> 👋</h2>

            <!-- آخرین مطالعه -->
            <?php if (novel_is_module_active('history')):
                $last_reads = $wpdb->get_results($wpdb->prepare(
                    "SELECT rh.novel_id, rh.chapter_id, rh.read_at FROM {$wpdb->prefix}reading_history rh
                     INNER JOIN (SELECT novel_id, MAX(read_at) max_at FROM {$wpdb->prefix}reading_history WHERE user_id=%d GROUP BY novel_id) t
                     ON rh.novel_id=t.novel_id AND rh.read_at=t.max_at
                     ORDER BY rh.read_at DESC LIMIT 4",
                    $user_id
                ));
                if (!empty($last_reads)): ?>
            <div class="overview-section">
                <h3>▶ ادامه مطالعه</h3>
                <div class="continue-grid">
                    <?php foreach ($last_reads as $r):
                        $novel = get_post($r->novel_id);
                        $ch    = get_post($r->chapter_id);
                        if (!$novel || !$ch) continue;
                        $ch_num = get_post_meta($r->chapter_id,'chapter_number',true);
                        $progress = (int)$wpdb->get_var($wpdb->prepare(
                            "SELECT progress FROM {$wpdb->prefix}reading_history WHERE user_id=%d AND chapter_id=%d",
                            $user_id, $r->chapter_id
                        ));
                    ?>
                    <a href="<?php echo esc_url(get_permalink($r->chapter_id)); ?>" class="continue-card mini">
                        <?php if (has_post_thumbnail($r->novel_id)): ?>
                        <img src="<?php echo esc_url(get_the_post_thumbnail_url($r->novel_id,'thumbnail')); ?>" alt="" loading="lazy">
                        <?php endif; ?>
                        <div>
                            <div class="cc-novel"><?php echo esc_html(mb_substr($novel->post_title,0,20)); ?></div>
                            <div class="cc-chapter">فصل <?php echo novel_to_persian($ch_num); ?></div>
                            <div class="cc-progress-bar"><div style="width:<?php echo $progress; ?>%"></div></div>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; endif; ?>

            <!-- آخرین دستاوردها -->
            <?php if (novel_is_module_active('achievements')):
                $recent_achs = $wpdb->get_results($wpdb->prepare(
                    "SELECT achievement_key, earned_at FROM {$wpdb->prefix}user_achievements WHERE user_id=%d ORDER BY earned_at DESC LIMIT 3",
                    $user_id
                ));
                if (!empty($recent_achs)):
                    $all_achs = novel_get_all_achievements();
            ?>
            <div class="overview-section">
                <h3>🏆 آخرین دستاوردها</h3>
                <div class="achievements-row">
                    <?php foreach ($recent_achs as $ach):
                        $info = $all_achs[$ach->achievement_key] ?? null;
                        if (!$info) continue;
                    ?>
                    <div class="achievement-badge-mini">
                        <span class="ach-icon"><?php echo $info['icon']; ?></span>
                        <span class="ach-title"><?php echo esc_html($info['title']); ?></span>
                    </div>
                    <?php endforeach; ?>
                    <a href="?tab=achievements" class="btn btn-ghost btn-sm">همه دستاوردها →</a>
                </div>
            </div>
            <?php endif; endif; ?>

            <!-- آمار دیدگاه‌ها -->
            <div class="overview-section">
                <h3>💬 فعالیت دیدگاه</h3>
                <div class="comment-level-card">
                    <?php
                    $level = novel_get_comment_level($comment_count);
                    $next_thresholds = [1=>11, 11=>51, 51=>201, 201=>999999];
                    $next_level = $next_thresholds[$comment_count > 200 ? 201 : ($comment_count > 50 ? 51 : ($comment_count > 10 ? 11 : 1))] ?? 11;
                    $pct = $next_level < 999999 ? min(100, round($comment_count / $next_level * 100)) : 100;
                    ?>
                    <div class="level-badge <?php echo esc_attr($level['class']); ?>"><?php echo $level['label']; ?></div>
                    <div class="level-progress">
                        <div class="lp-bar"><div class="lp-fill" style="width:<?php echo $pct; ?>%"></div></div>
                        <span><?php echo novel_format_number($comment_count); ?><?php echo $next_level < 999999 ? ' / '.novel_to_persian($next_level) : ''; ?> دیدگاه</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- ══ تب کتابخانه ══ -->
        <?php elseif ($tab === 'library'): ?>
        <div class="dash-tab" id="tab-library">
            <div class="dash-tab-header">
                <h2 class="dash-title">📚 کتابخانه من</h2>
                <div class="library-filter-tabs">
                    <?php
                    $statuses = [''=>'همه','reading'=>'📖 در حال خواندن','plan_to_read'=>'📋 برنامه','completed'=>'✅ خوانده','on_hold'=>'⏸ متوقف','dropped'=>'❌ رها'];
                    foreach ($statuses as $s=>$l): ?>
                    <button class="filter-tab <?php echo empty($_GET['lib_status']) && empty($s) ? 'active' : ($s === ($_GET['lib_status']??'') ? 'active':''); ?>"
                            data-status="<?php echo $s; ?>"><?php echo $l; ?></button>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="library-grid" id="library-grid">
                <div class="loading-spinner">⏳ در حال بارگذاری...</div>
            </div>
            <div class="load-more-wrap" id="library-load-more" hidden>
                <button class="btn btn-outline" id="btn-load-more-library">بارگذاری بیشتر</button>
            </div>
        </div>

        <!-- ══ تب تاریخچه ══ -->
        <?php elseif ($tab === 'history'): ?>
        <div class="dash-tab" id="tab-history">
            <div class="dash-tab-header">
                <h2 class="dash-title">📋 تاریخچه مطالعه</h2>
                <button class="btn btn-ghost btn-sm" id="btn-clear-history"
                        onclick="if(confirm('تاریخچه پاک شود؟')) NovelDash.clearHistory()">🗑️ پاک کردن</button>
            </div>
            <div class="history-list" id="history-list">
                <div class="loading-spinner">⏳ در حال بارگذاری...</div>
            </div>
        </div>

        <!-- ══ تب کیف‌پول ══ -->
        <?php elseif ($tab === 'wallet'): ?>
        <div class="dash-tab" id="tab-wallet">
            <h2 class="dash-title">💰 کیف‌پول</h2>

            <div class="wallet-balance-card">
                <div class="wb-amount"><?php echo novel_format_number(novel_get_coin_balance($user_id)); ?> <span>سکه</span></div>
                <div class="wb-label">موجودی فعلی</div>
            </div>

            <!-- خرید سکه -->
            <?php if (novel_is_module_active('coins')):
                $packages = get_option('novel_coin_packages', [
                    'basic'   => ['name'=>'پایه',    'coins'=>10,  'price'=>10000],
                    'silver'  => ['name'=>'نقره‌ای', 'coins'=>50,  'price'=>45000],
                    'gold'    => ['name'=>'طلایی',   'coins'=>100, 'price'=>80000],
                    'diamond' => ['name'=>'الماسی',  'coins'=>300, 'price'=>200000],
                ]);
            ?>
            <div class="coin-packages">
                <h3>🛒 خرید سکه</h3>
                <div class="packages-grid">
                    <?php foreach ($packages as $key => $pkg): ?>
                    <div class="package-card <?php echo $key==='gold'?'featured':''; ?>">
                        <?php if ($key==='gold'): ?><div class="pkg-badge">محبوب</div><?php endif; ?>
                        <div class="pkg-name"><?php echo esc_html($pkg['name']); ?></div>
                        <div class="pkg-coins">💰 <?php echo novel_format_number($pkg['coins']); ?> سکه</div>
                        <div class="pkg-price"><?php echo novel_format_number($pkg['price']); ?> تومان</div>
                        <button class="btn btn-primary btn-sm btn-buy-coins" data-package="<?php echo $key; ?>">خرید</button>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- تاریخچه تراکنش‌ها -->
            <div class="transactions-section">
                <h3>📋 تاریخچه تراکنش‌ها</h3>
                <div class="transactions-list" id="transactions-list">
                    <div class="loading-spinner">⏳</div>
                </div>
            </div>
        </div>

        <!-- ══ تب پروفایل ══ -->
        <?php elseif ($tab === 'profile'): ?>
        <div class="dash-tab" id="tab-profile">
            <h2 class="dash-title">⚙️ ویرایش پروفایل</h2>

            <div class="profile-sections">
                <!-- آواتار -->
                <div class="profile-card">
                    <h3>🖼 آواتار</h3>
                    <div class="avatar-section">
                        <img src="<?php echo esc_url(novel_get_avatar($user_id, 100)); ?>"
                             alt="" id="current-avatar" width="100" height="100">
                        <button class="btn btn-outline btn-sm" id="btn-change-avatar">تغییر آواتار</button>
                    </div>
                    <!-- پیکر آواتار -->
                    <div class="avatar-picker-inline" id="avatar-picker-inline" hidden>
                        <div class="avatar-grid-small">
                            <?php for ($i=1;$i<=114;$i++): ?>
                            <button class="avatar-opt <?php echo get_user_meta($user_id,'novel_avatar',true)==$i?'active':''; ?>"
                                    data-id="<?php echo $i; ?>">
                                <img src="<?php echo esc_url(NOVEL_URL.'/assets/avatars/avatar-'.$i.'.png'); ?>" width="48" height="48" loading="lazy">
                            </button>
                            <?php endfor; ?>
                        </div>
                    </div>
                </div>

                <!-- اطلاعات عمومی -->
                <div class="profile-card">
                    <h3>📝 اطلاعات عمومی</h3>
                    <form id="form-profile" novalidate>
                        <input type="hidden" name="action" value="novel_save_profile">
                        <input type="hidden" name="nonce" value="<?php echo wp_create_nonce('novel_nonce'); ?>">
                        <div class="form-group">
                            <label class="form-label">نام نمایشی</label>
                            <input type="text" name="display_name" class="form-input" value="<?php echo esc_attr($user->display_name); ?>" maxlength="20" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">بیوگرافی <small>(حداکثر ۲۰۰ کاراکتر)</small></label>
                            <textarea name="bio" class="form-input" rows="3" maxlength="200"><?php echo esc_textarea(get_user_meta($user_id,'description',true)); ?></textarea>
                            <div class="char-counter"><span id="bio-count">0</span>/200</div>
                        </div>
                        <?php
                        $social_links = get_user_meta($user_id,'novel_social_links',true) ?: [];
                        ?>
                        <div class="form-group">
                            <label class="form-label">تلگرام</label>
                            <input type="url" name="social_links[telegram]" class="form-input" dir="ltr"
                                   value="<?php echo esc_url($social_links['telegram'] ?? ''); ?>" placeholder="https://t.me/username">
                        </div>
                        <div class="form-group">
                            <label class="form-label">اینستاگرام</label>
                            <input type="url" name="social_links[instagram]" class="form-input" dir="ltr"
                                   value="<?php echo esc_url($social_links['instagram'] ?? ''); ?>" placeholder="https://instagram.com/username">
                        </div>
                        <button type="submit" class="btn btn-primary">💾 ذخیره تغییرات</button>
                    </form>
                </div>

                <!-- حریم خصوصی -->
                <div class="profile-card">
                    <h3>🔒 حریم خصوصی</h3>
                    <form id="form-privacy" novalidate>
                        <input type="hidden" name="action" value="novel_save_profile">
                        <input type="hidden" name="nonce" value="<?php echo wp_create_nonce('novel_nonce'); ?>">
                        <?php
                        $privacy = get_user_meta($user_id,'novel_privacy',true) ?: [];
                        $privacy_opts = ['show_online'=>'نمایش وضعیت آنلاین','show_library'=>'نمایش کتابخانه عمومی','show_stats'=>'نمایش آمار'];
                        foreach ($privacy_opts as $k=>$l): ?>
                        <div class="form-check-row">
                            <label>
                                <input type="checkbox" name="privacy[<?php echo $k; ?>]" value="1" <?php checked(!empty($privacy[$k])); ?>>
                                <?php echo $l; ?>
                            </label>
                        </div>
                        <?php endforeach; ?>
                        <button type="submit" class="btn btn-outline btn-sm" style="margin-top:12px">💾 ذخیره</button>
                    </form>
                </div>

                <!-- اعلان‌ها -->
                <div class="profile-card">
                    <h3>🔔 تنظیمات اعلان</h3>
                    <form id="form-notif-prefs" novalidate>
                        <input type="hidden" name="action" value="novel_save_profile">
                        <input type="hidden" name="nonce" value="<?php echo wp_create_nonce('novel_nonce'); ?>">
                        <?php
                        $notif_prefs = get_user_meta($user_id,'novel_notification_prefs',true) ?: [];
                        $notif_types = ['reply'=>'پاسخ به دیدگاه','mention'=>'منشن شدن','like'=>'لایک دیدگاه',
                            'new_chapter'=>'فصل جدید رمان‌های دنبال‌شده','follow'=>'دنبال‌کننده جدید','coins'=>'دریافت سکه','system'=>'سیستم'];
                        foreach ($notif_types as $k=>$l): ?>
                        <div class="form-check-row">
                            <label>
                                <input type="checkbox" name="notification_prefs[<?php echo $k; ?>]" value="1"
                                       <?php checked(!isset($notif_prefs[$k]) || !empty($notif_prefs[$k])); ?>>
                                <?php echo $l; ?>
                            </label>
                        </div>
                        <?php endforeach; ?>
                        <button type="submit" class="btn btn-outline btn-sm" style="margin-top:12px">💾 ذخیره</button>
                    </form>
                </div>

                <!-- تغییر ایمیل / رمز -->
                <div class="profile-card">
                    <h3>🔐 امنیت حساب</h3>
                    <p>ایمیل فعلی: <strong><?php echo esc_html($user->user_email); ?></strong>
                    <?php echo novel_is_email_verified($user_id) ? '✅' : '<span style="color:red">⚠ تأییدنشده</span>'; ?></p>
                    <button class="btn btn-outline btn-sm" id="btn-change-password">🔑 تغییر رمز عبور</button>
                    <div id="change-password-form" hidden style="margin-top:15px">
                        <form id="form-change-pass">
                            <input type="hidden" name="action" value="novel_change_password">
                            <input type="hidden" name="nonce" value="<?php echo wp_create_nonce('novel_nonce'); ?>">
                            <div class="form-group">
                                <input type="password" name="current_password" class="form-input" placeholder="رمز عبور فعلی" autocomplete="current-password">
                            </div>
                            <div class="form-group">
                                <input type="password" name="new_password" class="form-input" placeholder="رمز عبور جدید (حداقل ۸ کاراکتر)" autocomplete="new-password">
                            </div>
                            <div class="form-group">
                                <input type="password" name="confirm_password" class="form-input" placeholder="تکرار رمز عبور جدید">
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm">تغییر رمز</button>
                        </form>
                    </div>
                    <div style="margin-top:20px;padding-top:15px;border-top:1px solid var(--border)">
                        <button class="btn btn-link text-danger btn-sm" id="btn-delete-account">🗑️ حذف حساب کاربری</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- ══ تب اعلان‌ها ══ -->
        <?php elseif ($tab === 'notifications'): ?>
        <div class="dash-tab" id="tab-notifications">
            <div class="dash-tab-header">
                <h2 class="dash-title">🔔 اعلان‌ها</h2>
                <button class="btn btn-ghost btn-sm" id="btn-mark-all-read">✓ همه خوانده شد</button>
            </div>
            <div class="notifications-list" id="notifications-list">
                <div class="loading-spinner">⏳</div>
            </div>
        </div>

        <!-- ══ تب دستاوردها ══ -->
        <?php elseif ($tab === 'achievements'): ?>
        <div class="dash-tab" id="tab-achievements">
            <h2 class="dash-title">🏆 دستاوردها</h2>
            <div class="achievements-grid" id="achievements-grid">
                <div class="loading-spinner">⏳</div>
            </div>
        </div>

        <!-- ══ تب پنل نویسنده ══ -->
        <?php elseif ($tab === 'author' && $is_author): ?>
        <div class="dash-tab" id="tab-author">
            <h2 class="dash-title">✍️ پنل نویسنده</h2>

            <!-- آمار نویسنده -->
            <?php
            $author_novels    = get_posts(['post_type'=>'novel','author'=>$user_id,'post_status'=>'publish','posts_per_page'=>-1,'fields'=>'ids']);
            $total_views      = 0;
            $total_chapters   = 0;
            foreach ($author_novels as $nid) {
                $total_views    += (int)get_post_meta($nid,'total_views',true);
                $total_chapters += count(get_posts(['post_type'=>'chapter','posts_per_page'=>-1,'fields'=>'ids','meta_key'=>'chapter_novel_id','meta_value'=>$nid]));
            }
            $author_earnings = (int)$wpdb->get_var($wpdb->prepare(
                "SELECT COALESCE(SUM(coins_earned),0) FROM {$wpdb->prefix}author_earnings WHERE author_id=%d",
                $user_id
            ));
            ?>
            <div class="author-stats-row">
                <div class="astat"><div class="astat-val"><?php echo novel_format_number(count($author_novels)); ?></div><div class="astat-lbl">رمان</div></div>
                <div class="astat"><div class="astat-val"><?php echo novel_format_number($total_chapters); ?></div><div class="astat-lbl">فصل</div></div>
                <div class="astat"><div class="astat-val"><?php echo novel_format_number($total_views); ?></div><div class="astat-lbl">بازدید کل</div></div>
                <div class="astat gold"><div class="astat-val"><?php echo novel_format_number($author_earnings); ?></div><div class="astat-lbl">💰 درآمد سکه</div></div>
            </div>

            <!-- رمان‌های نویسنده -->
            <div class="author-novels-section">
                <div class="section-header">
                    <h3>رمان‌های من</h3>
                    <button class="btn btn-primary btn-sm" id="btn-new-novel">➕ رمان جدید</button>
                </div>
                <?php if (empty($author_novels)): ?>
                <div class="empty-state">
                    <div class="empty-icon">📚</div>
                    <p>هنوز رمانی ندارید. اولین رمان‌تان را بنویسید!</p>
                    <button class="btn btn-primary" id="btn-new-novel-2">➕ شروع نوشتن</button>
                </div>
                <?php else: ?>
                <div class="author-novels-list">
                    <?php foreach ($author_novels as $nid):
                        $novel = get_post($nid);
                        $nchapters = count(get_posts(['post_type'=>'chapter','posts_per_page'=>-1,'fields'=>'ids','meta_key'=>'chapter_novel_id','meta_value'=>$nid]));
                        $nviews    = (int)get_post_meta($nid,'total_views',true);
                        $nfollowers= (int)get_post_meta($nid,'novel_followers',true);
                    ?>
                    <div class="author-novel-item">
                        <?php if (has_post_thumbnail($nid)): ?>
                        <img src="<?php echo esc_url(get_the_post_thumbnail_url($nid,'thumbnail')); ?>" alt="" width="60" height="80">
                        <?php endif; ?>
                        <div class="ani-info">
                            <div class="ani-title"><?php echo esc_html($novel->post_title); ?></div>
                            <div class="ani-meta">
                                📚 <?php echo novel_to_persian($nchapters); ?> فصل |
                                👁 <?php echo novel_format_number($nviews); ?> |
                                👥 <?php echo novel_format_number($nfollowers); ?>
                            </div>
                        </div>
                        <div class="ani-actions">
                            <button class="btn btn-sm btn-outline btn-add-chapter" data-novel="<?php echo $nid; ?>">➕ فصل</button>
                            <a href="<?php echo esc_url(get_edit_post_link($nid)); ?>" class="btn btn-sm btn-ghost">✏️ ویرایش</a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- برداشت درآمد -->
            <?php
            $balance = novel_get_coin_balance($user_id);
            $min_payout = (int)get_option('novel_payout_min_coins',1000);
            $pending_payout = $wpdb->get_var($wpdb->prepare(
                "SELECT id FROM {$wpdb->prefix}author_payouts WHERE author_id=%d AND status='pending'",
                $user_id
            ));
            ?>
            <div class="payout-section">
                <h3>💸 برداشت درآمد</h3>
                <p>موجودی: <strong><?php echo novel_format_number($balance); ?></strong> سکه | حداقل برداشت: <?php echo novel_format_number($min_payout); ?> سکه</p>
                <?php if ($pending_payout): ?>
                <div class="alert alert-info">⏳ درخواست برداشت در حال بررسی است.</div>
                <?php elseif ($balance >= $min_payout): ?>
                <button class="btn btn-primary" id="btn-request-payout">💸 درخواست برداشت</button>
                <?php else: ?>
                <p class="text-muted">موجودی کافی ندارید. حداقل <?php echo novel_format_number($min_payout - $balance); ?> سکه بیشتر لازم است.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- ══ تب درخواست نویسندگی ══ -->
        <?php elseif ($tab === 'become_author'): ?>
        <div class="dash-tab" id="tab-become-author">
            <h2 class="dash-title">📝 شدن نویسنده</h2>
            <?php
            $status = get_user_meta($user_id,'novel_author_status',true);
            if ($status === 'pending'): ?>
            <div class="alert alert-info">
                ⏳ درخواست شما در حال بررسی است. نتیجه ظرف ۴۸ ساعت اعلام می‌شود.
            </div>
            <?php elseif ($status === 'rejected'): ?>
            <div class="alert alert-error">
                ❌ درخواست قبلی رد شد.
                <?php $reason = get_user_meta($user_id,'novel_author_reject_reason',true); ?>
                <?php if ($reason): ?><br>دلیل: <?php echo esc_html($reason); ?><?php endif; ?>
            </div>
            <?php endif; ?>

            <div class="become-author-info">
                <h3>شرایط نویسندگی</h3>
                <ul>
                    <li>✅ حداقل ۵ دیدگاه ارسال کرده باشید (شما: <?php echo novel_to_persian($comment_count); ?>)</li>
                    <li>✅ ایمیل تأیید شده داشته باشید</li>
                    <li>✅ قبول قوانین نویسندگی</li>
                </ul>
            </div>

            <form id="form-become-author" novalidate>
                <input type="hidden" name="action" value="novel_apply_author">
                <input type="hidden" name="nonce" value="<?php echo wp_create_nonce('novel_nonce'); ?>">
                <div class="form-group">
                    <label class="form-label">نام قلمی <small>(نامی که با آن می‌نویسید)</small></label>
                    <input type="text" name="pen_name" class="form-input" placeholder="نام قلمی" required>
                </div>
                <div class="form-group">
                    <label class="form-label">درباره خودت <small>(حداکثر ۵۰۰ کاراکتر)</small></label>
                    <textarea name="bio" class="form-input" rows="3" maxlength="500" placeholder="کمی درباره خودت بنویس..."></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">نمونه نوشتاری <small>(حداقل ۲۰۰ کاراکتر)</small></label>
                    <textarea name="sample_text" class="form-input" rows="8" minlength="200" placeholder="یک پاراگراف از سبک نوشتنت را اینجا بنویس..." required></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">چرا می‌خواهی نویسنده شوی؟</label>
                    <textarea name="reason" class="form-input" rows="3"></textarea>
                </div>
                <button type="submit" class="btn btn-primary" <?php echo $comment_count < 5 ? 'disabled title="ابتدا ۵ دیدگاه ارسال کنید"' : ''; ?>>
                    📝 ارسال درخواست
                </button>
            </form>
        </div>
        <?php endif; ?>

    </div><!-- /.dashboard-content -->
</div><!-- /.dashboard-layout -->
</div><!-- /.container -->
</main>

<!-- مودال رمان جدید -->
<?php if ($is_author): ?>
<div class="modal" id="modal-new-novel" hidden role="dialog">
    <div class="modal-backdrop" onclick="this.parentElement.hidden=true"></div>
    <div class="modal-inner modal-wide">
        <h3>📚 رمان جدید</h3>
        <form id="form-new-novel" novalidate>
            <input type="hidden" name="action" value="novel_create_novel">
            <input type="hidden" name="nonce" value="<?php echo wp_create_nonce('novel_nonce'); ?>">
            <div class="form-group">
                <label class="form-label">عنوان رمان</label>
                <input type="text" name="title" class="form-input" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">نوع</label>
                    <select name="novel_type" class="form-input">
                        <option value="WN">WN — Web Novel</option>
                        <option value="LN">LN — Light Novel</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">رده سنی</label>
                    <select name="age_rating" class="form-input">
                        <option value="all">همه سنین</option>
                        <option value="13+">۱۳+</option>
                        <option value="16+">۱۶+</option>
                        <option value="18+">۱۸+</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">ژانرها (حداکثر ۳)</label>
                <div class="genres-checkbox">
                    <?php foreach (get_terms(['taxonomy'=>'genre','hide_empty'=>false,'number'=>20]) as $g): ?>
                    <label class="genre-checkbox-label">
                        <input type="checkbox" name="genres[]" value="<?php echo $g->term_id; ?>">
                        <?php echo esc_html($g->name); ?>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">خلاصه داستان</label>
                <textarea name="content" class="form-input" rows="5" minlength="100" required></textarea>
            </div>
            <div class="modal-actions">
                <button type="submit" class="btn btn-primary">✅ ایجاد رمان</button>
                <button type="button" class="btn btn-ghost" onclick="document.getElementById('modal-new-novel').hidden=true">انصراف</button>
            </div>
        </form>
    </div>
</div>

<!-- مودال فصل جدید -->
<div class="modal" id="modal-new-chapter" hidden role="dialog">
    <div class="modal-backdrop" onclick="this.parentElement.hidden=true"></div>
    <div class="modal-inner modal-wide">
        <h3>📖 فصل جدید</h3>
        <form id="form-new-chapter" novalidate>
            <input type="hidden" name="action" value="novel_create_chapter">
            <input type="hidden" name="nonce" value="<?php echo wp_create_nonce('novel_nonce'); ?>">
            <input type="hidden" name="novel_id" id="new-chapter-novel-id">
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">جلد/قوس</label>
                    <input type="text" name="chapter_volume" class="form-input" placeholder="مثلاً: جلد اول">
                </div>
                <div class="form-group">
                    <label class="form-label">شماره فصل (اختیاری)</label>
                    <input type="number" name="chapter_number" class="form-input" min="1">
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">عنوان فصل</label>
                <input type="text" name="title" class="form-input" placeholder="عنوان فصل (اختیاری)">
            </div>
            <div class="form-group">
                <label class="form-label">حال‌وهوا</label>
                <select name="chapter_mood" class="form-input">
                    <option value="">— انتخاب نکن —</option>
                    <option value="epic_battle">⚔️ حماسی</option>
                    <option value="romantic">❤ رمانتیک</option>
                    <option value="mysterious">🌙 مرموز</option>
                    <option value="sad">😢 غمگین</option>
                    <option value="adventure">🗺 ماجراجویی</option>
                    <option value="peaceful">🌸 آرام</option>
                    <option value="horror">👻 ترسناک</option>
                    <option value="celebration">🎉 شادمانی</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">خلاصه قسمت قبل <small>(حداکثر ۲۰۰ کاراکتر)</small></label>
                <textarea name="chapter_recap" class="form-input" rows="2" maxlength="200" placeholder="خلاصه‌ای از آنچه قبل گذشت..."></textarea>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">
                        <input type="checkbox" name="is_vip" value="1" id="chk-vip"> فصل VIP
                    </label>
                </div>
                <div class="form-group" id="vip-price-group" hidden>
                    <label class="form-label">قیمت (سکه)</label>
                    <input type="number" name="coin_price" class="form-input" value="5" min="1">
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">زمان انتشار (اختیاری)</label>
                <input type="datetime-local" name="publish_date" class="form-input">
            </div>
            <div class="form-group">
                <label class="form-label">متن فصل</label>
                <textarea name="content" class="form-input chapter-editor" rows="15" minlength="100" required placeholder="متن فصل را اینجا بنویسید..."></textarea>
                <div class="word-counter">📝 <span id="word-count">0</span> کلمه | ~<span id="read-time">0</span> دقیقه</div>
            </div>
            <div class="modal-actions">
                <button type="submit" class="btn btn-primary">✅ انتشار فصل</button>
                <button type="button" class="btn btn-ghost" onclick="document.getElementById('modal-new-chapter').hidden=true">انصراف</button>
            </div>
        </form>
    </div>
</div>

<!-- مودال برداشت درآمد -->
<div class="modal" id="modal-payout" hidden role="dialog">
    <div class="modal-backdrop" onclick="this.parentElement.hidden=true"></div>
    <div class="modal-inner">
        <h3>💸 درخواست برداشت</h3>
        <form id="form-payout" novalidate>
            <input type="hidden" name="action" value="novel_request_payout">
            <input type="hidden" name="nonce" value="<?php echo wp_create_nonce('novel_nonce'); ?>">
            <div class="form-group">
                <label class="form-label">مقدار (حداکثر <?php echo novel_format_number($balance); ?> سکه)</label>
                <input type="number" name="amount" class="form-input" value="<?php echo min($balance, (int)get_option('novel_payout_min_coins',1000)); ?>" max="<?php echo $balance; ?>" min="<?php echo get_option('novel_payout_min_coins',1000); ?>">
            </div>
            <div class="form-group">
                <label class="form-label">روش پرداخت</label>
                <select name="payment_method" class="form-input">
                    <option value="bank_transfer">کارت بانکی / شبا</option>
                    <option value="perfect_money">Perfect Money</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">اطلاعات حساب</label>
                <textarea name="payment_info" class="form-input" rows="3" placeholder="شماره کارت / شبا / آیدی..." required></textarea>
            </div>
            <div class="modal-actions">
                <button type="submit" class="btn btn-primary">💸 ثبت درخواست</button>
                <button type="button" class="btn btn-ghost" onclick="document.getElementById('modal-payout').hidden=true">انصراف</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- مودال حذف حساب -->
<div class="modal" id="modal-delete-account" hidden role="dialog">
    <div class="modal-backdrop" onclick="this.parentElement.hidden=true"></div>
    <div class="modal-inner">
        <h3>⚠️ حذف حساب کاربری</h3>
        <p class="text-danger">این عمل برگشت‌ناپذیر است. تمام داده‌های شما پاک خواهند شد.</p>
        <form id="form-delete-account">
            <input type="hidden" name="action" value="novel_delete_account">
            <input type="hidden" name="nonce" value="<?php echo wp_create_nonce('novel_nonce'); ?>">
            <div class="form-group">
                <label class="form-label">رمز عبور را وارد کنید</label>
                <input type="password" name="password" class="form-input" required autocomplete="current-password">
            </div>
            <div class="modal-actions">
                <button type="submit" class="btn btn-danger">🗑️ حذف دائمی حساب</button>
                <button type="button" class="btn btn-ghost" onclick="document.getElementById('modal-delete-account').hidden=true">انصراف</button>
            </div>
        </form>
    </div>
</div>

<script>
window.DashData = {
    tab: '<?php echo esc_js($tab); ?>',
    userId: <?php echo $user_id; ?>,
    nonce: '<?php echo wp_create_nonce('novel_nonce'); ?>',
    ajaxUrl: '<?php echo admin_url('admin-ajax.php'); ?>',
    isAuthor: <?php echo $is_author ? 'true' : 'false'; ?>,
    loginUrl: '<?php echo esc_js(get_permalink(get_option('novel_auth_page_id'))); ?>',
    modules: {
        library: <?php echo novel_is_module_active('library') ? 'true':'false'; ?>,
        history: <?php echo novel_is_module_active('history') ? 'true':'false'; ?>,
        coins: <?php echo novel_is_module_active('coins') ? 'true':'false'; ?>,
        achievements: <?php echo novel_is_module_active('achievements') ? 'true':'false'; ?>,
        notifications: <?php echo novel_is_module_active('notifications') ? 'true':'false'; ?>,
    }
};
</script>

<?php
// AJAX تغییر رمز عبور
add_action('wp_ajax_novel_change_password', 'novel_ajax_change_password');
function novel_ajax_change_password() {
    check_ajax_referer('novel_nonce','nonce');
    $user_id = get_current_user_id();
    if (!$user_id) wp_send_json_error(['message'=>'وارد شوید.']);
    $user    = get_userdata($user_id);
    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    if (!wp_check_password($current, $user->user_pass, $user_id)) wp_send_json_error(['message'=>'رمز فعلی اشتباه است.']);
    if (strlen($new) < 8) wp_send_json_error(['message'=>'رمز جدید حداقل ۸ کاراکتر باشد.']);
    if ($new !== $confirm) wp_send_json_error(['message'=>'رمزها یکسان نیستند.']);
    wp_set_password($new, $user_id);
    wp_send_json_success(['message'=>'✅ رمز عبور تغییر کرد. دوباره وارد شوید.', 'logout'=>true]);
}

get_footer();
?>
