<?php
/**
 * Novel Theme - Admin Panel
 * پنل مدیریت قالب
 *
 * @version 2.0.0
 * @package Novel_Theme
 */

if (!defined('ABSPATH')) exit;

// ══════════════════════════════════════════════════════════════════════════════
// ████████████████████  ثبت منوهای ادمین  ████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

add_action('admin_menu', 'novel_admin_menu');
function novel_admin_menu() {
    add_menu_page(
        'مدیریت رمان', 'رمان‌ناول', 'manage_options',
        'novel-dashboard', 'novel_admin_dashboard_page',
        'dashicons-book-alt', 3
    );
    add_submenu_page('novel-dashboard', 'داشبورد',        'داشبورد',          'manage_options', 'novel-dashboard',      'novel_admin_dashboard_page');
    add_submenu_page('novel-dashboard', 'تنظیمات',        'تنظیمات',          'manage_options', 'novel-settings',       'novel_admin_settings_page');
    add_submenu_page('novel-dashboard', 'ماژول‌ها',        'ماژول‌ها',         'manage_options', 'novel-modules',        'novel_admin_modules_page');
    add_submenu_page('novel-dashboard', 'گزارش‌ها',        'گزارش‌ها',         'manage_options', 'novel-reports',        'novel_admin_reports_page');
    add_submenu_page('novel-dashboard', 'سکه‌ها',          'سکه‌ها',           'manage_options', 'novel-coins',          'novel_admin_coins_page');
    add_submenu_page('novel-dashboard', 'برداشت درآمد',   'برداشت درآمد',    'manage_options', 'novel-payouts',        'novel_admin_payouts_page');
    add_submenu_page('novel-dashboard', 'بنرهای نویسنده', 'بنرها',            'manage_options', 'novel-banners',        'novel_admin_banners_page');
    add_submenu_page('novel-dashboard', 'کوئیزها',         'کوئیزها',          'manage_options', 'novel-quizzes',        'novel_admin_quizzes_page');
    add_submenu_page('novel-dashboard', 'نظرسنجی‌ها',     'نظرسنجی‌ها',       'manage_options', 'novel-polls',          'novel_admin_polls_page');
    add_submenu_page('novel-dashboard', 'درخواست نویسنده','درخواست نویسنده', 'manage_options', 'novel-author-requests', 'novel_admin_author_requests_page');
    add_submenu_page('novel-dashboard', 'گزارش کاربران',  'گزارش کاربران',   'manage_options', 'novel-user-reports',   'novel_admin_user_reports_page');
    add_submenu_page('novel-dashboard', 'ایمیل صف',       'ایمیل صف',        'manage_options', 'novel-email-queue',    'novel_admin_email_queue_page');
    add_submenu_page('novel-dashboard', 'صفحه بارگذاری',  'صفحه بارگذاری',  'manage_options', 'novel-homepage',       'novel_admin_homepage_page');
}

// ══════════════════════════════════════════════════════════════════════════════
// ████████████████████  Assets ادمین  █████████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

add_action('admin_enqueue_scripts', 'novel_admin_assets');
function novel_admin_assets($hook) {
    if (strpos($hook, 'novel-') === false && strpos($hook, 'novel_') === false) return;

    wp_enqueue_style('novel-admin', NOVEL_URL . '/assets/admin.css', [], NOVEL_VERSION);
    wp_enqueue_script('novel-admin', NOVEL_URL . '/assets/admin.js', ['jquery', 'wp-color-picker'], NOVEL_VERSION, true);
    wp_enqueue_style('wp-color-picker');

    wp_localize_script('novel-admin', 'NovelAdmin', [
        'nonce'   => wp_create_nonce('novel_admin_nonce'),
        'ajaxurl' => admin_url('admin-ajax.php'),
        'strings' => [
            'confirm_delete' => 'آیا مطمئنید؟ این عمل برگشت‌پذیر نیست.',
            'saved'          => '✅ ذخیره شد',
            'error'          => '❌ خطایی رخ داد',
        ],
    ]);
}

// ══════════════════════════════════════════════════════════════════════════════
// ████████████████████  صفحه داشبورد  ████████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

function novel_admin_dashboard_page() {
    global $wpdb;

    $stats = [
        'novels'   => (int)wp_count_posts('novel')->publish,
        'chapters' => (int)wp_count_posts('chapter')->publish,
        'users'    => (int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->users}"),
        'comments' => (int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->comments} WHERE comment_approved=1"),
        'pending_reports'  => (int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}reports WHERE status='pending'"),
        'pending_payouts'  => (int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}author_payouts WHERE status='pending'"),
        'pending_authors'  => (int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->usermeta} WHERE meta_key='novel_author_status' AND meta_value='pending'"),
        'email_queue'      => (int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}email_queue WHERE status='pending'"),
        'today_views'      => (int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}novel_views WHERE DATE(viewed_at)=CURDATE()"),
        'today_coins_sold' => (int)$wpdb->get_var("SELECT COALESCE(SUM(coins_spent),0) FROM {$wpdb->prefix}chapter_purchases WHERE DATE(purchased_at)=CURDATE()"),
    ];

    $recent_registrations = get_users(['number' => 5, 'orderby' => 'registered', 'order' => 'DESC']);
    $recent_comments      = get_comments(['number' => 5, 'status' => 'approve', 'orderby' => 'comment_date', 'order' => 'DESC']);

    // نمودار بازدید ۷ روز اخیر
    $weekly_views = $wpdb->get_results(
        "SELECT DATE(viewed_at) as day, COUNT(*) as cnt FROM {$wpdb->prefix}novel_views
         WHERE viewed_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
         GROUP BY DATE(viewed_at) ORDER BY day"
    );
    ?>
    <div class="wrap novel-admin-wrap" dir="rtl">
        <h1 class="novel-admin-title">🏠 داشبورد رمان‌ناول</h1>

        <!-- کارت‌های آماری -->
        <div class="novel-stat-cards">
            <?php
            $cards = [
                ['icon'=>'📚','label'=>'رمان','value'=>$stats['novels'],'color'=>'purple'],
                ['icon'=>'📖','label'=>'فصل','value'=>$stats['chapters'],'color'=>'blue'],
                ['icon'=>'👥','label'=>'کاربر','value'=>$stats['users'],'color'=>'green'],
                ['icon'=>'💬','label'=>'دیدگاه','value'=>$stats['comments'],'color'=>'orange'],
                ['icon'=>'👁','label'=>'بازدید امروز','value'=>$stats['today_views'],'color'=>'cyan'],
                ['icon'=>'💰','label'=>'سکه فروخته‌شده امروز','value'=>$stats['today_coins_sold'],'color'=>'gold'],
            ];
            foreach ($cards as $c): ?>
            <div class="stat-card <?php echo $c['color']; ?>">
                <div class="stat-icon"><?php echo $c['icon']; ?></div>
                <div class="stat-value"><?php echo novel_format_number($c['value']); ?></div>
                <div class="stat-label"><?php echo $c['label']; ?></div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- هشدارها -->
        <?php if ($stats['pending_reports'] > 0): ?>
        <div class="notice notice-warning"><p>⚠️ <strong><?php echo $stats['pending_reports']; ?></strong> گزارش کاربر در انتظار بررسی.
            <a href="<?php echo admin_url('admin.php?page=novel-user-reports'); ?>">بررسی</a></p></div>
        <?php endif; ?>
        <?php if ($stats['pending_authors'] > 0): ?>
        <div class="notice notice-info"><p>📝 <strong><?php echo $stats['pending_authors']; ?></strong> درخواست نویسندگی جدید.
            <a href="<?php echo admin_url('admin.php?page=novel-author-requests'); ?>">بررسی</a></p></div>
        <?php endif; ?>
        <?php if ($stats['pending_payouts'] > 0): ?>
        <div class="notice notice-info"><p>💸 <strong><?php echo $stats['pending_payouts']; ?></strong> درخواست برداشت در انتظار.
            <a href="<?php echo admin_url('admin.php?page=novel-payouts'); ?>">پردازش</a></p></div>
        <?php endif; ?>

        <div class="novel-admin-grid">
            <!-- نمودار بازدید -->
            <div class="admin-card">
                <h3>📈 بازدید ۷ روز اخیر</h3>
                <canvas id="views-chart" height="200"></canvas>
                <script>
                document.addEventListener('DOMContentLoaded', function() {
                    if (typeof Chart === 'undefined') return;
                    const ctx = document.getElementById('views-chart').getContext('2d');
                    new Chart(ctx, {
                        type: 'line',
                        data: {
                            labels: [<?php echo implode(',', array_map(fn($r) => '"' . $r->day . '"', $weekly_views)); ?>],
                            datasets: [{
                                label: 'بازدید',
                                data: [<?php echo implode(',', array_column($weekly_views, 'cnt')); ?>],
                                borderColor: '#7c3aed',
                                backgroundColor: 'rgba(124,58,237,0.1)',
                                fill: true,
                                tension: 0.4
                            }]
                        },
                        options: { responsive: true, plugins: { legend: { display: false } } }
                    });
                });
                </script>
            </div>

            <!-- کاربران جدید -->
            <div class="admin-card">
                <h3>🆕 کاربران جدید</h3>
                <table class="novel-admin-table">
                    <thead><tr><th>کاربر</th><th>ایمیل</th><th>تاریخ</th></tr></thead>
                    <tbody>
                    <?php foreach ($recent_registrations as $u): ?>
                    <tr>
                        <td><?php echo esc_html($u->display_name); ?></td>
                        <td><?php echo esc_html($u->user_email); ?></td>
                        <td><?php echo novel_jalali_date('Y/m/d', strtotime($u->user_registered)); ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- آخرین دیدگاه‌ها -->
            <div class="admin-card">
                <h3>💬 آخرین دیدگاه‌ها</h3>
                <table class="novel-admin-table">
                    <thead><tr><th>نویسنده</th><th>متن</th><th>زمان</th></tr></thead>
                    <tbody>
                    <?php foreach ($recent_comments as $c): ?>
                    <tr>
                        <td><?php echo esc_html($c->comment_author); ?></td>
                        <td><?php echo esc_html(mb_substr($c->comment_content, 0, 50)); ?>...</td>
                        <td><?php echo novel_time_ago($c->comment_date); ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- اقدامات سریع -->
            <div class="admin-card">
                <h3>⚡ اقدامات سریع</h3>
                <div class="quick-actions">
                    <a href="<?php echo admin_url('post-new.php?post_type=novel'); ?>" class="button button-primary">➕ رمان جدید</a>
                    <a href="<?php echo admin_url('post-new.php?post_type=chapter'); ?>" class="button">➕ فصل جدید</a>
                    <a href="<?php echo admin_url('admin.php?page=novel-quizzes&action=new'); ?>" class="button">➕ کوئیز جدید</a>
                    <a href="<?php echo admin_url('admin.php?page=novel-polls&action=new'); ?>" class="button">➕ نظرسنجی</a>
                    <button type="button" class="button" id="btn-clear-cache">🗑️ پاک کردن Cache</button>
                    <button type="button" class="button" id="btn-test-email">📧 تست ایمیل</button>
                </div>
            </div>
        </div>
    </div>
    <?php
}

// ══════════════════════════════════════════════════════════════════════════════
// ████████████████████  صفحه تنظیمات  ████████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

function novel_admin_settings_page() {
    if (isset($_POST['novel_save_settings']) && check_admin_referer('novel_settings_nonce')) {
        novel_save_settings_from_post();
        echo '<div class="notice notice-success"><p>✅ تنظیمات ذخیره شد.</p></div>';
    }
    ?>
    <div class="wrap novel-admin-wrap" dir="rtl">
        <h1>⚙️ تنظیمات قالب</h1>
        <form method="post">
            <?php wp_nonce_field('novel_settings_nonce'); ?>
            <div class="novel-settings-tabs">
                <button type="button" class="tab-btn active" data-tab="general">عمومی</button>
                <button type="button" class="tab-btn" data-tab="appearance">ظاهر</button>
                <button type="button" class="tab-btn" data-tab="comments">دیدگاه‌ها</button>
                <button type="button" class="tab-btn" data-tab="coins">سکه</button>
                <button type="button" class="tab-btn" data-tab="social">شبکه‌های اجتماعی</button>
                <button type="button" class="tab-btn" data-tab="maintenance">تعمیرات</button>
            </div>

            <!-- تب عمومی -->
            <div class="tab-content active" id="tab-general">
                <table class="form-table">
                    <tr>
                        <th>توضیح سایت</th>
                        <td><textarea name="novel_site_description" class="large-text" rows="2"><?php echo esc_textarea(get_option('novel_site_description','')); ?></textarea></td>
                    </tr>
                    <tr>
                        <th>صدای محیطی</th>
                        <td><?php novel_setting_toggle('novel_ambient_audio', 'فعال‌سازی موزیک محیطی فصل‌ها'); ?></td>
                    </tr>
                    <tr>
                        <th>متن‌به‌گفتار (TTS)</th>
                        <td><?php novel_setting_toggle('novel_tts_enabled', 'فعال‌سازی خواندن متن'); ?></td>
                    </tr>
                    <tr>
                        <th>نوشتن کاربری</th>
                        <td><?php novel_setting_toggle('novel_user_writing', 'کاربران می‌توانند درخواست نویسندگی بدهند'); ?></td>
                    </tr>
                    <tr>
                        <th>کلمات نامناسب</th>
                        <td>
                            <textarea name="novel_bad_words" class="large-text" rows="4" placeholder="هر کلمه در یک خط"><?php echo esc_textarea(get_option('novel_bad_words','')); ?></textarea>
                            <p class="description">این کلمات در دیدگاه‌ها با ستاره جایگزین می‌شوند.</p>
                        </td>
                    </tr>
                    <tr>
                        <th>زمان ویرایش دیدگاه (دقیقه)</th>
                        <td><input type="number" name="novel_comment_edit_minutes" value="<?php echo (int)get_option('novel_comment_edit_minutes', 15); ?>" min="0" max="1440" class="small-text"> دقیقه</td>
                    </tr>
                </table>
            </div>

            <!-- تب ظاهر -->
            <div class="tab-content" id="tab-appearance">
                <table class="form-table">
                    <tr>
                        <th>رنگ اصلی</th>
                        <td>
                            <input type="text" name="novel_primary_color" value="<?php echo esc_attr(get_option('novel_primary_color','#7c3aed')); ?>" class="novel-color-picker">
                        </td>
                    </tr>
                    <tr>
                        <th>رنگ ثانویه</th>
                        <td><input type="text" name="novel_secondary_color" value="<?php echo esc_attr(get_option('novel_secondary_color','#4f46e5')); ?>" class="novel-color-picker"></td>
                    </tr>
                    <tr>
                        <th>لوگو سایت</th>
                        <td>
                            <?php $logo = get_option('novel_logo_url',''); ?>
                            <?php if ($logo): ?><img src="<?php echo esc_url($logo); ?>" style="max-height:60px;display:block;margin-bottom:8px"><?php endif; ?>
                            <input type="url" name="novel_logo_url" value="<?php echo esc_url($logo); ?>" class="regular-text">
                            <button type="button" class="button novel-media-btn" data-target="novel_logo_url">انتخاب از رسانه‌ها</button>
                        </td>
                    </tr>
                    <tr>
                        <th>فاویکون</th>
                        <td>
                            <input type="url" name="novel_favicon_url" value="<?php echo esc_url(get_option('novel_favicon_url','')); ?>" class="regular-text">
                            <button type="button" class="button novel-media-btn" data-target="novel_favicon_url">انتخاب</button>
                        </td>
                    </tr>
                    <tr>
                        <th>CSS سفارشی</th>
                        <td><textarea name="novel_custom_css" class="large-text" rows="8"><?php echo esc_textarea(get_option('novel_custom_css','')); ?></textarea></td>
                    </tr>
                    <tr>
                        <th>JS سفارشی</th>
                        <td><textarea name="novel_custom_js" class="large-text" rows="6"><?php echo esc_textarea(get_option('novel_custom_js','')); ?></textarea></td>
                    </tr>
                </table>
            </div>

            <!-- تب دیدگاه‌ها -->
            <div class="tab-content" id="tab-comments">
                <table class="form-table">
                    <tr>
                        <th>حداقل طول دیدگاه (کاراکتر)</th>
                        <td><input type="number" name="novel_comment_min_chars" value="<?php echo (int)get_option('novel_comment_min_chars', 10); ?>" min="1" class="small-text"></td>
                    </tr>
                    <tr>
                        <th>حداکثر طول دیدگاه</th>
                        <td><input type="number" name="novel_comment_max_chars" value="<?php echo (int)get_option('novel_comment_max_chars', 1000); ?>" class="small-text"></td>
                    </tr>
                    <tr>
                        <th>حداقل کلمات نقد</th>
                        <td><input type="number" name="novel_review_min_words" value="<?php echo (int)get_option('novel_review_min_words', 200); ?>" class="small-text"> کلمه</td>
                    </tr>
                    <tr>
                        <th>حداقل کلمات تئوری</th>
                        <td><input type="number" name="novel_theory_min_words" value="<?php echo (int)get_option('novel_theory_min_words', 250); ?>" class="small-text"> کلمه</td>
                    </tr>
                    <tr>
                        <th>حداکثر پین‌ها / قسمت</th>
                        <td><input type="number" name="novel_comment_max_pins" value="<?php echo (int)get_option('novel_comment_max_pins', 3); ?>" min="1" max="10" class="small-text"></td>
                    </tr>
                </table>
            </div>

            <!-- تب سکه -->
            <div class="tab-content" id="tab-coins">
                <table class="form-table">
                    <tr>
                        <th>انقضای سکه (روز)</th>
                        <td><input type="number" name="novel_coin_expiry_days" value="<?php echo (int)get_option('novel_coin_expiry_days', 30); ?>" min="0" class="small-text"> <span class="description">۰ = بدون انقضا</span></td>
                    </tr>
                    <tr>
                        <th>سهم نویسنده (%)</th>
                        <td><input type="number" name="novel_author_share_percent" value="<?php echo (int)get_option('novel_author_share_percent', 70); ?>" min="0" max="100" class="small-text">%</td>
                    </tr>
                    <tr>
                        <th>حداقل برداشت (سکه)</th>
                        <td><input type="number" name="novel_payout_min_coins" value="<?php echo (int)get_option('novel_payout_min_coins', 1000); ?>" class="small-text"></td>
                    </tr>
                    <tr>
                        <th>پکیج‌های سکه</th>
                        <td>
                            <?php
                            $pkgs = get_option('novel_coin_packages', [
                                'basic'    => ['name'=>'پایه',      'coins'=>10,  'price'=>10000],
                                'silver'   => ['name'=>'نقره‌ای',  'coins'=>50,  'price'=>45000],
                                'gold'     => ['name'=>'طلایی',    'coins'=>100, 'price'=>80000],
                                'diamond'  => ['name'=>'الماسی',   'coins'=>300, 'price'=>200000],
                            ]);
                            foreach ($pkgs as $key => $pkg): ?>
                            <div class="coin-package-row" style="margin-bottom:8px;display:flex;gap:10px;align-items:center">
                                <span style="width:80px"><?php echo esc_html($pkg['name']); ?></span>
                                <label>سکه: <input type="number" name="novel_pkg_coins[<?php echo $key; ?>]" value="<?php echo $pkg['coins']; ?>" class="small-text"></label>
                                <label>قیمت (ریال): <input type="number" name="novel_pkg_price[<?php echo $key; ?>]" value="<?php echo $pkg['price']; ?>" class="medium-text"></label>
                            </div>
                            <?php endforeach; ?>
                        </td>
                    </tr>
                </table>
            </div>

            <!-- تب شبکه‌های اجتماعی -->
            <div class="tab-content" id="tab-social">
                <table class="form-table">
                    <?php
                    $socials = [
                        'telegram'  => ['label'=>'تلگرام', 'placeholder'=>'https://t.me/yoursite'],
                        'instagram' => ['label'=>'اینستاگرام', 'placeholder'=>'https://instagram.com/yoursite'],
                        'twitter'   => ['label'=>'توییتر / X', 'placeholder'=>'https://x.com/yoursite'],
                        'youtube'   => ['label'=>'یوتیوب', 'placeholder'=>'https://youtube.com/@yoursite'],
                        'aparat'    => ['label'=>'آپارات', 'placeholder'=>'https://aparat.com/yoursite'],
                    ];
                    foreach ($socials as $key => $s): ?>
                    <tr>
                        <th><?php echo $s['label']; ?></th>
                        <td><input type="url" name="novel_social_<?php echo $key; ?>" value="<?php echo esc_url(get_option("novel_social_{$key}",'')); ?>" placeholder="<?php echo $s['placeholder']; ?>" class="regular-text" dir="ltr"></td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            </div>

            <!-- تب تعمیرات -->
            <div class="tab-content" id="tab-maintenance">
                <table class="form-table">
                    <tr>
                        <th>حالت تعمیرات</th>
                        <td><?php novel_setting_toggle('novel_maintenance', 'فعال‌سازی صفحه تعمیرات (مدیران می‌توانند وارد شوند)'); ?></td>
                    </tr>
                    <tr>
                        <th>پیام تعمیرات</th>
                        <td><textarea name="novel_maintenance_message" class="large-text" rows="4"><?php echo esc_textarea(get_option('novel_maintenance_message', 'سایت در حال به‌روزرسانی است. به زودی برمی‌گردیم!')); ?></textarea></td>
                    </tr>
                    <tr>
                        <th>تاریخ اتمام تعمیرات</th>
                        <td><input type="datetime-local" name="novel_maintenance_end" value="<?php echo esc_attr(get_option('novel_maintenance_end','')); ?>"></td>
                    </tr>
                </table>
            </div>

            <p class="submit">
                <input type="submit" name="novel_save_settings" class="button button-primary button-large" value="💾 ذخیره تنظیمات">
            </p>
        </form>
    </div>
    <?php
}

function novel_setting_toggle($option_name, $label) {
    $value = get_option($option_name, false);
    echo '<label><input type="checkbox" name="' . esc_attr($option_name) . '" value="1"' . checked($value, true, false) . '> ' . esc_html($label) . '</label>';
}

function novel_save_settings_from_post() {
    $text_fields = [
        'novel_site_description', 'novel_primary_color', 'novel_secondary_color',
        'novel_logo_url', 'novel_favicon_url', 'novel_custom_css', 'novel_custom_js',
        'novel_maintenance_message', 'novel_maintenance_end',
        'novel_bad_words',
    ];
    foreach ($text_fields as $f) {
        if (isset($_POST[$f])) update_option($f, sanitize_textarea_field($_POST[$f]));
    }

    $int_fields = [
        'novel_comment_min_chars', 'novel_comment_max_chars', 'novel_review_min_words',
        'novel_theory_min_words', 'novel_comment_max_pins', 'novel_comment_edit_minutes',
        'novel_coin_expiry_days', 'novel_author_share_percent', 'novel_payout_min_coins',
    ];
    foreach ($int_fields as $f) {
        if (isset($_POST[$f])) update_option($f, absint($_POST[$f]));
    }

    $bool_fields = [
        'novel_maintenance', 'novel_user_writing', 'novel_ambient_audio', 'novel_tts_enabled',
    ];
    foreach ($bool_fields as $f) {
        update_option($f, !empty($_POST[$f]));
    }

    $socials = ['telegram','instagram','twitter','youtube','aparat'];
    foreach ($socials as $s) {
        if (isset($_POST["novel_social_{$s}"])) {
            update_option("novel_social_{$s}", sanitize_url($_POST["novel_social_{$s}"]));
        }
    }

    // پکیج‌های سکه
    if (isset($_POST['novel_pkg_coins']) && isset($_POST['novel_pkg_price'])) {
        $pkgs = get_option('novel_coin_packages', []);
        foreach ($pkgs as $key => &$pkg) {
            if (isset($_POST['novel_pkg_coins'][$key])) $pkg['coins'] = absint($_POST['novel_pkg_coins'][$key]);
            if (isset($_POST['novel_pkg_price'][$key])) $pkg['price'] = absint($_POST['novel_pkg_price'][$key]);
        }
        update_option('novel_coin_packages', $pkgs);
    }

    delete_transient('novel_site_stats');
}

// ══════════════════════════════════════════════════════════════════════════════
// ████████████████████  صفحه ماژول‌ها  ████████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

function novel_admin_modules_page() {
    if (isset($_POST['novel_save_modules']) && check_admin_referer('novel_modules_nonce')) {
        $all_keys = array_keys(novel_get_default_modules());
        $new_modules = [];
        foreach ($all_keys as $key) {
            $new_modules[$key] = !empty($_POST['modules'][$key]);
        }
        update_option('novel_modules', $new_modules, true);
        echo '<div class="notice notice-success"><p>✅ تنظیمات ماژول‌ها ذخیره شد.</p></div>';
    }

    $modules = get_option('novel_modules', novel_get_default_modules());
    $module_labels = [
        'comments_advanced' => ['icon'=>'💬','label'=>'دیدگاه‌های پیشرفته','desc'=>'لایک، ری‌اکشن، منشن، اسپویلر، پین'],
        'reactions'         => ['icon'=>'😍','label'=>'ری‌اکشن‌ها','desc'=>'ری‌اکشن‌های احساسی به دیدگاه‌ها'],
        'spoiler'           => ['icon'=>'⚠️','label'=>'اسپویلر','desc'=>'مخفی‌کردن محتوای اسپویلر'],
        'review'            => ['icon'=>'⭐','label'=>'نقد و بررسی','desc'=>'نقد مفصل با امتیاز'],
        'theory'            => ['icon'=>'🧠','label'=>'تئوری','desc'=>'تئوری‌های داستانی'],
        'voice'             => ['icon'=>'🎤','label'=>'یک‌خطی','desc'=>'دیدگاه کوتاه و امتیاز'],
        'library'           => ['icon'=>'📚','label'=>'کتابخانه','desc'=>'ذخیره رمان با وضعیت خواندن'],
        'history'           => ['icon'=>'📋','label'=>'تاریخچه','desc'=>'سابقه فصل‌های خوانده‌شده'],
        'notifications'     => ['icon'=>'🔔','label'=>'اعلان‌ها','desc'=>'سیستم اعلان داخلی'],
        'coins'             => ['icon'=>'💰','label'=>'سکه','desc'=>'سیستم پول داخلی'],
        'quiz'              => ['icon'=>'🎯','label'=>'کوئیز روزانه','desc'=>'مسابقه دانش با جایزه'],
        'polls'             => ['icon'=>'📊','label'=>'نظرسنجی','desc'=>'نظرسنجی در صفحه رمان'],
        'achievements'      => ['icon'=>'🏆','label'=>'دستاوردها','desc'=>'نشان‌ها و دستاوردهای کاربری'],
        'rankings'          => ['icon'=>'🏅','label'=>'رتبه‌بندی','desc'=>'لیدربورد بازدید و دیدگاه'],
        'author_panel'      => ['icon'=>'✍️','label'=>'پنل نویسنده','desc'=>'نویسندگان می‌توانند رمان بنویسند'],
        'author_banners'    => ['icon'=>'🎨','label'=>'بنر نویسنده','desc'=>'بنر تبلیغاتی رمان'],
        'discussions'       => ['icon'=>'💬','label'=>'چت اتاق','desc'=>'اتاق گفتگوی زنده'],
        'predictions'       => ['icon'=>'🔮','label'=>'پیش‌بینی','desc'=>'پیش‌بینی رویدادهای داستان'],
        'daily_highlight'   => ['icon'=>'🌟','label'=>'برگزیده روز','desc'=>'انتخاب خودکار برترین فصل'],
        'weekly_challenge'  => ['icon'=>'🎪','label'=>'چالش هفتگی','desc'=>'چالش‌های تعاملی هفتانه'],
        'ambient_audio'     => ['icon'=>'🎵','label'=>'موزیک محیطی','desc'=>'موسیقی پس‌زمینه فصل‌ها'],
        'tts'               => ['icon'=>'🔊','label'=>'متن‌به‌گفتار','desc'=>'خواندن متن با صدای سیستم'],
        'follow_system'     => ['icon'=>'👥','label'=>'دنبال کردن','desc'=>'دنبال‌کردن نویسندگان'],
        'share'             => ['icon'=>'📤','label'=>'اشتراک‌گذاری','desc'=>'دکمه‌های اشتراک‌گذاری'],
        'dark_mode'         => ['icon'=>'🌙','label'=>'حالت شب','desc'=>'دکمه تغییر تم تاریک'],
        'advanced_search'   => ['icon'=>'🔍','label'=>'جستجوی پیشرفته','desc'=>'فیلترهای پیشرفته جستجو'],
        'blog'              => ['icon'=>'📰','label'=>'وبلاگ','desc'=>'بخش اخبار و مقالات'],
        'maintenance'       => ['icon'=>'🔧','label'=>'حالت تعمیرات','desc'=>'صفحه تعمیرات قابل تنظیم'],
    ];
    ?>
    <div class="wrap novel-admin-wrap" dir="rtl">
        <h1>🔌 مدیریت ماژول‌ها</h1>
        <form method="post">
            <?php wp_nonce_field('novel_modules_nonce'); ?>
            <div class="modules-grid">
                <?php foreach ($module_labels as $key => $info):
                    $active = !empty($modules[$key]); ?>
                <div class="module-card <?php echo $active ? 'active' : 'inactive'; ?>">
                    <div class="module-icon"><?php echo $info['icon']; ?></div>
                    <div class="module-info">
                        <h4><?php echo $info['label']; ?></h4>
                        <p><?php echo $info['desc']; ?></p>
                    </div>
                    <label class="module-toggle">
                        <input type="checkbox" name="modules[<?php echo $key; ?>]" value="1" <?php checked($active); ?>>
                        <span class="toggle-slider"></span>
                    </label>
                </div>
                <?php endforeach; ?>
            </div>
            <p class="submit">
                <input type="submit" name="novel_save_modules" class="button button-primary button-large" value="💾 ذخیره ماژول‌ها">
            </p>
        </form>
    </div>
    <?php
}

// ══════════════════════════════════════════════════════════════════════════════
// ████████████████████  صفحه کوئیزها  ████████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

function novel_admin_quizzes_page() {
    global $wpdb;
    $action = sanitize_text_field($_GET['action'] ?? '');

    // ذخیره کوئیز جدید
    if (isset($_POST['novel_save_quiz']) && check_admin_referer('novel_quiz_nonce')) {
        $quiz_id_edit = absint($_POST['quiz_id_edit'] ?? 0);
        $title        = sanitize_text_field($_POST['quiz_title'] ?? '');
        $quiz_date    = sanitize_text_field($_POST['quiz_date'] ?? '');
        $novel_id     = absint($_POST['quiz_novel_id'] ?? 0);

        if ($quiz_id_edit) {
            $wpdb->update($wpdb->prefix . 'quizzes', ['title' => $title, 'quiz_date' => $quiz_date, 'novel_id' => $novel_id ?: null],
                ['id' => $quiz_id_edit], ['%s','%s','%d'], ['%d']);
        } else {
            $wpdb->insert($wpdb->prefix . 'quizzes', ['title' => $title, 'quiz_date' => $quiz_date, 'novel_id' => $novel_id ?: null, 'is_active' => 1, 'created_at' => current_time('mysql')], ['%s','%s','%d','%d','%s']);
            $quiz_id_edit = $wpdb->insert_id;
        }

        // ذخیره سوالات
        $questions = (array)($_POST['questions'] ?? []);
        $wpdb->delete($wpdb->prefix . 'quiz_questions', ['quiz_id' => $quiz_id_edit]);
        foreach ($questions as $i => $q) {
            if (empty($q['text'])) continue;
            $wpdb->insert($wpdb->prefix . 'quiz_questions', [
                'quiz_id'        => $quiz_id_edit,
                'question_text'  => sanitize_text_field($q['text']),
                'option_a'       => sanitize_text_field($q['a'] ?? ''),
                'option_b'       => sanitize_text_field($q['b'] ?? ''),
                'option_c'       => sanitize_text_field($q['c'] ?? ''),
                'option_d'       => sanitize_text_field($q['d'] ?? ''),
                'correct_answer' => sanitize_text_field($q['correct'] ?? 'a'),
                'question_order' => $i + 1,
            ], ['%d','%s','%s','%s','%s','%s','%s','%d']);
        }

        echo '<div class="notice notice-success"><p>✅ کوئیز ذخیره شد.</p></div>';
        $action = '';
    }

    // حذف کوئیز
    if (isset($_GET['delete_quiz']) && check_admin_referer('delete_quiz_' . $_GET['delete_quiz'])) {
        $del_id = absint($_GET['delete_quiz']);
        $wpdb->delete($wpdb->prefix . 'quiz_questions', ['quiz_id' => $del_id]);
        $wpdb->delete($wpdb->prefix . 'quiz_attempts', ['quiz_id' => $del_id]);
        $wpdb->delete($wpdb->prefix . 'quizzes', ['id' => $del_id]);
        echo '<div class="notice notice-success"><p>✅ کوئیز حذف شد.</p></div>';
    }

    if ($action === 'new' || isset($_GET['edit_quiz'])): ?>
    <div class="wrap novel-admin-wrap" dir="rtl">
        <h1><?php echo isset($_GET['edit_quiz']) ? '✏️ ویرایش کوئیز' : '➕ کوئیز جدید'; ?></h1>
        <?php
        $edit_id = absint($_GET['edit_quiz'] ?? 0);
        $quiz_data = $edit_id ? $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}quizzes WHERE id=%d", $edit_id)) : null;
        $questions = $edit_id ? $wpdb->get_results($wpdb->prepare("SELECT * FROM {$wpdb->prefix}quiz_questions WHERE quiz_id=%d ORDER BY question_order", $edit_id)) : [];
        ?>
        <form method="post">
            <?php wp_nonce_field('novel_quiz_nonce'); ?>
            <input type="hidden" name="quiz_id_edit" value="<?php echo $edit_id; ?>">
            <table class="form-table">
                <tr><th>عنوان کوئیز</th><td><input type="text" name="quiz_title" value="<?php echo esc_attr($quiz_data->title ?? ''); ?>" class="regular-text" required></td></tr>
                <tr><th>تاریخ برگزاری</th><td><input type="date" name="quiz_date" value="<?php echo esc_attr($quiz_data->quiz_date ?? date('Y-m-d', strtotime('+1 day'))); ?>" required></td></tr>
                <tr>
                    <th>رمان مرتبط</th>
                    <td>
                        <select name="quiz_novel_id">
                            <option value="">— بدون رمان —</option>
                            <?php foreach (get_posts(['post_type'=>'novel','posts_per_page'=>-1,'post_status'=>'publish']) as $n):?>
                            <option value="<?php echo $n->ID; ?>" <?php selected($quiz_data->novel_id ?? 0, $n->ID); ?>><?php echo esc_html($n->post_title); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
            </table>

            <h3>سوالات (حداکثر <?php echo (int)get_option('novel_quiz_max_questions', 10); ?>)</h3>
            <div id="questions-container">
                <?php
                $min_q = max(1, count($questions));
                for ($i = 0; $i < max($min_q, 3); $i++):
                    $q = $questions[$i] ?? null;
                ?>
                <div class="quiz-question-row">
                    <h4>سوال <?php echo novel_to_persian($i + 1); ?></h4>
                    <table class="form-table">
                        <tr><th>متن سوال</th><td><input type="text" name="questions[<?php echo $i; ?>][text]" value="<?php echo esc_attr($q->question_text ?? ''); ?>" class="large-text"></td></tr>
                        <?php foreach (['a'=>'الف','b'=>'ب','c'=>'ج','d'=>'د'] as $key => $label): ?>
                        <tr><th>گزینه <?php echo $label; ?></th><td><input type="text" name="questions[<?php echo $i; ?>][<?php echo $key; ?>]" value="<?php echo esc_attr($q->{"option_{$key}"} ?? ''); ?>" class="regular-text"></td></tr>
                        <?php endforeach; ?>
                        <tr>
                            <th>پاسخ صحیح</th>
                            <td>
                                <?php foreach (['a'=>'الف','b'=>'ب','c'=>'ج','d'=>'د'] as $key => $label): ?>
                                <label><input type="radio" name="questions[<?php echo $i; ?>][correct]" value="<?php echo $key; ?>" <?php checked($q->correct_answer ?? 'a', $key); ?>> <?php echo $label; ?></label> &nbsp;
                                <?php endforeach; ?>
                            </td>
                        </tr>
                    </table>
                </div>
                <?php endfor; ?>
            </div>
            <button type="button" class="button" id="add-question">➕ افزودن سوال</button>
            <p class="submit">
                <input type="submit" name="novel_save_quiz" class="button button-primary" value="💾 ذخیره کوئیز">
                <a href="<?php echo admin_url('admin.php?page=novel-quizzes'); ?>" class="button">بازگشت</a>
            </p>
        </form>
    </div>
    <?php else: ?>
    <div class="wrap novel-admin-wrap" dir="rtl">
        <h1>🎯 کوئیزها <a href="?page=novel-quizzes&action=new" class="page-title-action">➕ جدید</a></h1>
        <?php
        $quizzes = $wpdb->get_results("SELECT q.*, COUNT(a.id) as attempts FROM {$wpdb->prefix}quizzes q
            LEFT JOIN {$wpdb->prefix}quiz_attempts a ON q.id=a.quiz_id
            GROUP BY q.id ORDER BY q.quiz_date DESC LIMIT 50");
        ?>
        <table class="wp-list-table widefat fixed striped">
            <thead><tr>
                <th>عنوان</th><th>تاریخ</th><th>شرکت‌کنندگان</th><th>وضعیت</th><th>عملیات</th>
            </tr></thead>
            <tbody>
            <?php foreach ($quizzes as $q):
                $is_today  = ($q->quiz_date === date('Y-m-d'));
                $is_past   = ($q->quiz_date < date('Y-m-d'));
                $status    = $is_today ? '🟢 امروز' : ($is_past ? '⚪ گذشته' : '🔵 آینده');
            ?>
            <tr>
                <td><strong><?php echo esc_html($q->title); ?></strong></td>
                <td><?php echo novel_jalali_date('Y/m/d', strtotime($q->quiz_date)); ?></td>
                <td><?php echo novel_format_number($q->attempts); ?> نفر</td>
                <td><?php echo $status; ?></td>
                <td>
                    <a href="?page=novel-quizzes&edit_quiz=<?php echo $q->id; ?>" class="button button-small">✏️ ویرایش</a>
                    <a href="<?php echo wp_nonce_url("?page=novel-quizzes&delete_quiz={$q->id}", "delete_quiz_{$q->id}"); ?>"
                       class="button button-small button-link-delete"
                       onclick="return confirm('<?php esc_attr_e('حذف شود؟'); ?>')">🗑️ حذف</a>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif;
}

// ══════════════════════════════════════════════════════════════════════════════
// ████████████████████  صفحه نظرسنجی‌ها  ██████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

function novel_admin_polls_page() {
    global $wpdb;
    $action = sanitize_text_field($_GET['action'] ?? '');

    if (isset($_POST['novel_save_poll']) && check_admin_referer('novel_poll_nonce')) {
        $novel_id   = absint($_POST['poll_novel_id'] ?? 0);
        $question   = sanitize_text_field($_POST['poll_question'] ?? '');
        $expires    = sanitize_text_field($_POST['poll_expires'] ?? '');
        $options    = array_filter(array_map('sanitize_text_field', (array)($_POST['poll_options'] ?? [])));

        if ($question && count($options) >= 2) {
            $wpdb->insert($wpdb->prefix . 'polls', [
                'novel_id'   => $novel_id,
                'question'   => $question,
                'status'     => 'active',
                'expires_at' => $expires ? date('Y-m-d H:i:s', strtotime($expires)) : null,
                'created_at' => current_time('mysql'),
            ], ['%d','%s','%s','%s','%s']);
            $poll_id = $wpdb->insert_id;
            foreach ($options as $opt) {
                $wpdb->insert($wpdb->prefix . 'poll_options', ['poll_id' => $poll_id, 'option_text' => $opt, 'votes' => 0], ['%d','%s','%d']);
            }
            echo '<div class="notice notice-success"><p>✅ نظرسنجی ایجاد شد.</p></div>';
            $action = '';
        }
    }

    if (isset($_GET['close_poll']) && check_admin_referer('close_poll_' . $_GET['close_poll'])) {
        $wpdb->update($wpdb->prefix . 'polls', ['status' => 'closed'], ['id' => absint($_GET['close_poll'])], ['%s'], ['%d']);
    }

    if ($action === 'new'): ?>
    <div class="wrap novel-admin-wrap" dir="rtl">
        <h1>➕ نظرسنجی جدید</h1>
        <form method="post">
            <?php wp_nonce_field('novel_poll_nonce'); ?>
            <table class="form-table">
                <tr>
                    <th>رمان</th>
                    <td>
                        <select name="poll_novel_id">
                            <option value="">— سراسری —</option>
                            <?php foreach (get_posts(['post_type'=>'novel','posts_per_page'=>-1,'post_status'=>'publish']) as $n): ?>
                            <option value="<?php echo $n->ID; ?>"><?php echo esc_html($n->post_title); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th>سوال</th>
                    <td><input type="text" name="poll_question" class="large-text" required></td>
                </tr>
                <tr>
                    <th>انقضا</th>
                    <td><input type="datetime-local" name="poll_expires"></td>
                </tr>
                <tr>
                    <th>گزینه‌ها</th>
                    <td>
                        <?php for ($i = 0; $i < 4; $i++): ?>
                        <input type="text" name="poll_options[]" class="regular-text" placeholder="گزینه <?php echo novel_to_persian($i+1); ?>"><br><br>
                        <?php endfor; ?>
                    </td>
                </tr>
            </table>
            <p class="submit">
                <input type="submit" name="novel_save_poll" class="button button-primary" value="💾 ذخیره">
                <a href="?page=novel-polls" class="button">بازگشت</a>
            </p>
        </form>
    </div>
    <?php else: ?>
    <div class="wrap novel-admin-wrap" dir="rtl">
        <h1>📊 نظرسنجی‌ها <a href="?page=novel-polls&action=new" class="page-title-action">➕ جدید</a></h1>
        <?php
        $polls = $wpdb->get_results("SELECT p.*, n.post_title as novel_title, COUNT(v.id) as total_votes
            FROM {$wpdb->prefix}polls p
            LEFT JOIN {$wpdb->posts} n ON p.novel_id=n.ID
            LEFT JOIN {$wpdb->prefix}poll_votes v ON p.id=v.poll_id
            GROUP BY p.id ORDER BY p.created_at DESC");
        ?>
        <table class="wp-list-table widefat fixed striped">
            <thead><tr><th>سوال</th><th>رمان</th><th>رأی‌ها</th><th>وضعیت</th><th>عملیات</th></tr></thead>
            <tbody>
            <?php foreach ($polls as $p): ?>
            <tr>
                <td><?php echo esc_html($p->question); ?></td>
                <td><?php echo $p->novel_title ? esc_html($p->novel_title) : '— سراسری —'; ?></td>
                <td><?php echo novel_format_number($p->total_votes); ?></td>
                <td><?php echo $p->status === 'active' ? '🟢 فعال' : '🔴 بسته'; ?></td>
                <td>
                    <?php if ($p->status === 'active'): ?>
                    <a href="<?php echo wp_nonce_url("?page=novel-polls&close_poll={$p->id}", "close_poll_{$p->id}"); ?>" class="button button-small">🔒 بستن</a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif;
}

// ══════════════════════════════════════════════════════════════════════════════
// ████████████████████  صفحه گزارش‌های کاربران  ███████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

function novel_admin_user_reports_page() {
    global $wpdb;

    // پردازش اقدام
    if (isset($_POST['report_action']) && check_admin_referer('novel_report_action')) {
        $report_id = absint($_POST['report_id'] ?? 0);
        $act       = sanitize_text_field($_POST['report_action'] ?? '');
        $note      = sanitize_textarea_field($_POST['admin_note'] ?? '');

        if ($act === 'resolve') {
            $wpdb->update($wpdb->prefix . 'reports', ['status' => 'resolved', 'admin_note' => $note, 'resolved_at' => current_time('mysql')],
                ['id' => $report_id], ['%s','%s','%s'], ['%d']);
        } elseif ($act === 'dismiss') {
            $wpdb->update($wpdb->prefix . 'reports', ['status' => 'dismissed'],
                ['id' => $report_id], ['%s'], ['%d']);
        } elseif ($act === 'ban_user') {
            $report = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}reports WHERE id=%d", $report_id));
            if ($report && $report->reported_type === 'user') {
                update_user_meta($report->reported_id, 'novel_banned', 1);
                update_user_meta($report->reported_id, 'novel_ban_reason', $note);
            }
            $wpdb->update($wpdb->prefix . 'reports', ['status' => 'resolved'], ['id' => $report_id], ['%s'], ['%d']);
        }
        echo '<div class="notice notice-success"><p>✅ عملیات انجام شد.</p></div>';
    }

    $status_filter = sanitize_text_field($_GET['status'] ?? 'pending');
    $reports = $wpdb->get_results($wpdb->prepare(
        "SELECT r.*, u.display_name as reporter_name FROM {$wpdb->prefix}reports r
         LEFT JOIN {$wpdb->users} u ON r.reporter_id=u.ID
         WHERE r.status=%s ORDER BY r.created_at DESC LIMIT 50",
        $status_filter
    ));
    ?>
    <div class="wrap novel-admin-wrap" dir="rtl">
        <h1>🚩 گزارش‌های کاربران</h1>
        <div class="tablenav top">
            <div class="alignleft actions">
                <a href="?page=novel-user-reports&status=pending" class="button <?php echo $status_filter==='pending'?'button-primary':''; ?>">در انتظار (<?php echo (int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}reports WHERE status='pending'"); ?>)</a>
                <a href="?page=novel-user-reports&status=resolved" class="button <?php echo $status_filter==='resolved'?'button-primary':''; ?>">حل‌شده</a>
                <a href="?page=novel-user-reports&status=dismissed" class="button <?php echo $status_filter==='dismissed'?'button-primary':''; ?>">رد‌شده</a>
            </div>
        </div>
        <table class="wp-list-table widefat fixed striped">
            <thead><tr><th>گزارش‌دهنده</th><th>نوع</th><th>دلیل</th><th>توضیح</th><th>زمان</th><th>عملیات</th></tr></thead>
            <tbody>
            <?php foreach ($reports as $r): ?>
            <tr>
                <td><?php echo esc_html($r->reporter_name); ?></td>
                <td>
                    <?php
                    $type_labels = ['comment'=>'💬 دیدگاه','chapter'=>'📖 فصل','user'=>'👤 کاربر'];
                    echo $type_labels[$r->reported_type] ?? $r->reported_type;
                    ?>
                    <small>(#<?php echo $r->reported_id; ?>)</small>
                </td>
                <td><?php echo esc_html($r->reason); ?></td>
                <td><?php echo esc_html(mb_substr($r->description, 0, 80)); ?>...</td>
                <td><?php echo novel_time_ago($r->created_at); ?></td>
                <td>
                    <?php if ($r->status === 'pending'): ?>
                    <button type="button" class="button button-small" onclick="novelReportAction(<?php echo $r->id; ?>, 'resolve')">✅ حل‌شده</button>
                    <button type="button" class="button button-small" onclick="novelReportAction(<?php echo $r->id; ?>, 'dismiss')">❌ رد</button>
                    <?php if ($r->reported_type === 'user'): ?>
                    <button type="button" class="button button-small button-link-delete" onclick="novelReportAction(<?php echo $r->id; ?>, 'ban_user')">🚫 بن</button>
                    <?php endif; ?>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <form method="post" id="report-action-form" style="display:none">
            <?php wp_nonce_field('novel_report_action'); ?>
            <input type="hidden" name="report_id" id="report-action-id">
            <input type="hidden" name="report_action" id="report-action-type">
            <input type="hidden" name="admin_note" id="report-action-note">
        </form>
        <script>
        function novelReportAction(id, action) {
            const note = action === 'ban_user' ? prompt('دلیل بن:') : '';
            if (action === 'ban_user' && note === null) return;
            document.getElementById('report-action-id').value = id;
            document.getElementById('report-action-type').value = action;
            document.getElementById('report-action-note').value = note || '';
            document.getElementById('report-action-form').submit();
        }
        </script>
    </div>
    <?php
}

// ══════════════════════════════════════════════════════════════════════════════
// ████████████████████  صفحه درخواست نویسندگی  ████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

function novel_admin_author_requests_page() {
    if (isset($_POST['author_decision']) && check_admin_referer('novel_author_decision')) {
        $target_id = absint($_POST['target_user_id'] ?? 0);
        $decision  = sanitize_text_field($_POST['author_decision'] ?? '');
        $note      = sanitize_textarea_field($_POST['decision_note'] ?? '');

        if ($decision === 'approve') {
            $user = get_userdata($target_id);
            $user->set_role('author');
            update_user_meta($target_id, 'novel_author_status', 'approved');
            $app = get_user_meta($target_id, 'novel_author_application', true);
            if (!empty($app['pen_name'])) update_user_meta($target_id, 'novel_pen_name', $app['pen_name']);
            novel_send_notification($target_id, 'system', '🎉 درخواست نویسندگی تأیید شد!', 'به تیم نویسندگان خوش آمدید.');
            novel_send_email(get_userdata($target_id)->user_email, 'تأیید نویسندگی — ' . get_bloginfo('name'),
                "<p>درخواست نویسندگی شما تأیید شد! اکنون می‌توانید رمان بنویسید.</p>", true);
        } elseif ($decision === 'reject') {
            update_user_meta($target_id, 'novel_author_status', 'rejected');
            update_user_meta($target_id, 'novel_author_reject_reason', $note);
            novel_send_notification($target_id, 'system', '❌ درخواست نویسندگی رد شد', $note ?: 'متأسفانه درخواست شما رد شد.');
        }
        echo '<div class="notice notice-success"><p>✅ عملیات انجام شد.</p></div>';
    }

    $applicants = get_users(['meta_key' => 'novel_author_status', 'meta_value' => 'pending', 'number' => 50]);
    ?>
    <div class="wrap novel-admin-wrap" dir="rtl">
        <h1>📝 درخواست‌های نویسندگی (<?php echo count($applicants); ?>)</h1>
        <?php if (empty($applicants)): ?>
        <p>📭 هیچ درخواست جدیدی وجود ندارد.</p>
        <?php endif; ?>
        <?php foreach ($applicants as $u):
            $app = get_user_meta($u->ID, 'novel_author_application', true) ?: [];
        ?>
        <div class="admin-card" style="margin-bottom:20px">
            <div style="display:flex;gap:15px;align-items:flex-start">
                <img src="<?php echo novel_get_avatar($u->ID, 60); ?>" style="border-radius:50%">
                <div style="flex:1">
                    <h3 style="margin:0"><?php echo esc_html($u->display_name); ?> <small>(<?php echo esc_html($u->user_email); ?>)</small></h3>
                    <p>🖊 نام قلمی: <strong><?php echo esc_html($app['pen_name'] ?? '—'); ?></strong> | 💬 دیدگاه: <?php echo (int)get_user_meta($u->ID,'novel_comment_total',true); ?></p>
                    <?php if (!empty($app['bio'])): ?>
                    <p><strong>درباره:</strong> <?php echo esc_html($app['bio']); ?></p>
                    <?php endif; ?>
                    <?php if (!empty($app['sample_text'])): ?>
                    <details>
                        <summary>📄 نمونه نوشتاری</summary>
                        <p style="padding:10px;background:#f5f5f5;border-radius:4px"><?php echo esc_html($app['sample_text']); ?></p>
                    </details>
                    <?php endif; ?>
                    <p><small>📅 <?php echo isset($app['applied_at']) ? novel_jalali_date('Y/m/d', strtotime($app['applied_at'])) : '—'; ?></small></p>
                </div>
            </div>
            <form method="post" style="margin-top:15px">
                <?php wp_nonce_field('novel_author_decision'); ?>
                <input type="hidden" name="target_user_id" value="<?php echo $u->ID; ?>">
                <textarea name="decision_note" placeholder="یادداشت (در صورت رد)" class="widefat" rows="2"></textarea><br><br>
                <button type="submit" name="author_decision" value="approve" class="button button-primary">✅ تأیید</button>
                <button type="submit" name="author_decision" value="reject" class="button button-link-delete" onclick="return confirm('رد شود؟')">❌ رد</button>
            </form>
        </div>
        <?php endforeach; ?>
    </div>
    <?php
}

// ══════════════════════════════════════════════════════════════════════════════
// ████████████████████  صفحه برداشت درآمد  ████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

function novel_admin_payouts_page() {
    global $wpdb;

    if (isset($_POST['payout_decision']) && check_admin_referer('novel_payout_decision')) {
        $payout_id = absint($_POST['payout_id'] ?? 0);
        $decision  = sanitize_text_field($_POST['payout_decision'] ?? '');
        $note      = sanitize_textarea_field($_POST['payout_note'] ?? '');

        $payout = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}author_payouts WHERE id=%d", $payout_id));
        if ($payout) {
            if ($decision === 'paid') {
                $wpdb->update($wpdb->prefix . 'author_payouts',
                    ['status' => 'paid', 'admin_note' => $note, 'paid_at' => current_time('mysql')],
                    ['id' => $payout_id], ['%s','%s','%s'], ['%d']
                );
                novel_deduct_coins($payout->author_id, $payout->coins_amount, 'برداشت درآمد', 'payout', $payout_id);
                novel_send_notification($payout->author_id, 'coins', '💸 برداشت انجام شد', "{$payout->coins_amount} سکه برداشت شد.");
            } elseif ($decision === 'reject') {
                $wpdb->update($wpdb->prefix . 'author_payouts', ['status' => 'rejected', 'admin_note' => $note], ['id' => $payout_id], ['%s','%s'], ['%d']);
                novel_send_notification($payout->author_id, 'system', '❌ درخواست برداشت رد شد', $note);
            }
        }
        echo '<div class="notice notice-success"><p>✅ انجام شد.</p></div>';
    }

    $payouts = $wpdb->get_results(
        "SELECT p.*, u.display_name FROM {$wpdb->prefix}author_payouts p
         LEFT JOIN {$wpdb->users} u ON p.author_id=u.ID
         WHERE p.status='pending' ORDER BY p.requested_at"
    );
    ?>
    <div class="wrap novel-admin-wrap" dir="rtl">
        <h1>💸 درخواست‌های برداشت (<?php echo count($payouts); ?> در انتظار)</h1>
        <table class="wp-list-table widefat fixed striped">
            <thead><tr><th>نویسنده</th><th>مقدار سکه</th><th>روش پرداخت</th><th>اطلاعات</th><th>تاریخ</th><th>عملیات</th></tr></thead>
            <tbody>
            <?php foreach ($payouts as $p): ?>
            <tr>
                <td><?php echo esc_html($p->display_name); ?></td>
                <td><strong><?php echo novel_format_number($p->coins_amount); ?></strong> سکه</td>
                <td><?php echo esc_html($p->payment_method); ?></td>
                <td><small><?php echo nl2br(esc_html($p->payment_info)); ?></small></td>
                <td><?php echo novel_jalali_date('Y/m/d', strtotime($p->requested_at)); ?></td>
                <td>
                    <form method="post" style="display:inline">
                        <?php wp_nonce_field('novel_payout_decision'); ?>
                        <input type="hidden" name="payout_id" value="<?php echo $p->id; ?>">
                        <input type="text" name="payout_note" placeholder="یادداشت" style="width:120px">
                        <button type="submit" name="payout_decision" value="paid" class="button button-primary button-small">✅ پرداخت شد</button>
                        <button type="submit" name="payout_decision" value="reject" class="button button-small">❌ رد</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}

// ══════════════════════════════════════════════════════════════════════════════
// ████████████████████  صفحه سکه‌ها (هدیه / تاریخچه)  █████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

function novel_admin_coins_page() {
    global $wpdb;

    if (isset($_POST['novel_gift_coins']) && check_admin_referer('novel_gift_coins_nonce')) {
        $user_id     = absint($_POST['target_user_id'] ?? 0);
        $amount      = absint($_POST['coin_amount'] ?? 0);
        $description = sanitize_text_field($_POST['coin_description'] ?? 'هدیه مدیر');
        $type        = sanitize_text_field($_POST['coin_type'] ?? 'gift');

        if ($user_id && $amount > 0) {
            novel_add_coins($user_id, $amount, $description, $type, 0, 30);
            novel_send_notification($user_id, 'coins', "💰 {$amount} سکه دریافت کردید", $description);
            echo '<div class="notice notice-success"><p>✅ ' . novel_format_number($amount) . ' سکه به کاربر اهدا شد.</p></div>';
        }
    }

    // آمار کلی سکه
    $total_active = (int)$wpdb->get_var("SELECT COALESCE(SUM(amount),0) FROM {$wpdb->prefix}user_coins WHERE status='active' AND amount>0");
    $total_spent  = (int)$wpdb->get_var("SELECT COALESCE(SUM(ABS(amount)),0) FROM {$wpdb->prefix}user_coins WHERE amount<0");
    $total_earned = (int)$wpdb->get_var("SELECT COALESCE(SUM(amount),0) FROM {$wpdb->prefix}user_coins WHERE amount>0");
    ?>
    <div class="wrap novel-admin-wrap" dir="rtl">
        <h1>💰 مدیریت سکه</h1>

        <div class="novel-stat-cards">
            <div class="stat-card purple"><div class="stat-icon">💰</div><div class="stat-value"><?php echo novel_format_number($total_active); ?></div><div class="stat-label">سکه فعال</div></div>
            <div class="stat-card green"><div class="stat-icon">📈</div><div class="stat-value"><?php echo novel_format_number($total_earned); ?></div><div class="stat-label">کل صادرشده</div></div>
            <div class="stat-card orange"><div class="stat-icon">📉</div><div class="stat-value"><?php echo novel_format_number($total_spent); ?></div><div class="stat-label">کل مصرف‌شده</div></div>
        </div>

        <div class="admin-card">
            <h3>🎁 اهدای سکه به کاربر</h3>
            <form method="post">
                <?php wp_nonce_field('novel_gift_coins_nonce'); ?>
                <table class="form-table">
                    <tr>
                        <th>کاربر</th>
                        <td>
                            <input type="number" name="target_user_id" placeholder="ID کاربر" class="small-text" required>
                            <span class="description">یا</span>
                            <input type="email" id="user-email-search" placeholder="ایمیل کاربر" class="regular-text" dir="ltr">
                            <button type="button" class="button" id="find-user-btn">🔍 پیدا کردن</button>
                            <span id="user-found-name" style="color:green;margin-right:10px"></span>
                        </td>
                    </tr>
                    <tr>
                        <th>مقدار سکه</th>
                        <td><input type="number" name="coin_amount" min="1" class="small-text" required></td>
                    </tr>
                    <tr>
                        <th>توضیح</th>
                        <td><input type="text" name="coin_description" value="هدیه مدیر" class="regular-text"></td>
                    </tr>
                    <tr>
                        <th>نوع</th>
                        <td>
                            <select name="coin_type">
                                <option value="gift">هدیه</option>
                                <option value="admin_adjustment">تنظیم مدیر</option>
                                <option value="compensation">جبران</option>
                            </select>
                        </td>
                    </tr>
                </table>
                <p class="submit"><input type="submit" name="novel_gift_coins" class="button button-primary" value="💰 اهدای سکه"></p>
            </form>
        </div>

        <!-- آخرین تراکنش‌ها -->
        <div class="admin-card">
            <h3>📋 آخرین تراکنش‌ها</h3>
            <?php
            $transactions = $wpdb->get_results(
                "SELECT c.*, u.display_name FROM {$wpdb->prefix}user_coins c
                 LEFT JOIN {$wpdb->users} u ON c.user_id=u.ID
                 ORDER BY c.created_at DESC LIMIT 30"
            );
            ?>
            <table class="wp-list-table widefat">
                <thead><tr><th>کاربر</th><th>مقدار</th><th>نوع</th><th>توضیح</th><th>وضعیت</th><th>زمان</th></tr></thead>
                <tbody>
                <?php foreach ($transactions as $t): ?>
                <tr>
                    <td><?php echo esc_html($t->display_name); ?></td>
                    <td style="color:<?php echo $t->amount > 0 ? 'green' : 'red'; ?>">
                        <?php echo ($t->amount > 0 ? '+' : '') . novel_format_number($t->amount); ?>
                    </td>
                    <td><?php echo esc_html($t->type); ?></td>
                    <td><?php echo esc_html(mb_substr($t->description, 0, 50)); ?></td>
                    <td><?php echo $t->status; ?></td>
                    <td><?php echo novel_time_ago($t->created_at); ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php
}

// ══════════════════════════════════════════════════════════════════════════════
// ████████████████████  صفحه بنرها  ██████████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

function novel_admin_banners_page() {
    global $wpdb;

    if (isset($_GET['deactivate_banner']) && check_admin_referer('deactivate_banner_' . $_GET['deactivate_banner'])) {
        $wpdb->update($wpdb->prefix . 'author_banners', ['status' => 'expired'], ['id' => absint($_GET['deactivate_banner'])], ['%s'], ['%d']);
    }

    $banners = $wpdb->get_results(
        "SELECT b.*, u.display_name as author_name, p.post_title as novel_title
         FROM {$wpdb->prefix}author_banners b
         LEFT JOIN {$wpdb->users} u ON b.author_id=u.ID
         LEFT JOIN {$wpdb->posts} p ON b.novel_id=p.ID
         ORDER BY b.created_at DESC LIMIT 50"
    );
    ?>
    <div class="wrap novel-admin-wrap" dir="rtl">
        <h1>🎨 بنرهای نویسندگان</h1>
        <table class="wp-list-table widefat fixed striped">
            <thead><tr>
                <th>نویسنده</th><th>رمان</th><th>متن</th><th>کلیک</th><th>نمایش</th><th>انقضا</th><th>وضعیت</th><th>عملیات</th>
            </tr></thead>
            <tbody>
            <?php foreach ($banners as $b): ?>
            <tr>
                <td><?php echo esc_html($b->author_name); ?></td>
                <td><?php echo esc_html($b->novel_title); ?></td>
                <td><?php echo esc_html(mb_substr($b->banner_text, 0, 50)); ?></td>
                <td><?php echo novel_format_number($b->clicks); ?></td>
                <td><?php echo novel_format_number($b->impressions); ?></td>
                <td><?php echo novel_jalali_date('Y/m/d', strtotime($b->expires_at)); ?></td>
                <td><?php echo $b->status === 'active' ? '🟢' : '🔴'; ?></td>
                <td>
                    <?php if ($b->status === 'active'): ?>
                    <a href="<?php echo wp_nonce_url("?page=novel-banners&deactivate_banner={$b->id}", "deactivate_banner_{$b->id}"); ?>" class="button button-small button-link-delete">🛑 غیرفعال</a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}

// ══════════════════════════════════════════════════════════════════════════════
// ████████████████████  صفحه آمار / گزارش  ████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

function novel_admin_reports_page() {
    global $wpdb;

    $period   = sanitize_text_field($_GET['period'] ?? '30');
    $days     = in_array($period, ['7','30','90','365']) ? (int)$period : 30;
    $date_from = date('Y-m-d', strtotime("-{$days} days"));

    $views_by_novel = $wpdb->get_results($wpdb->prepare(
        "SELECT novel_id, COUNT(*) as cnt FROM {$wpdb->prefix}novel_views
         WHERE viewed_at >= %s GROUP BY novel_id ORDER BY cnt DESC LIMIT 10",
        $date_from
    ));

    $new_users = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$wpdb->users} WHERE user_registered >= %s", $date_from . ' 00:00:00'
    ));

    $coin_purchases = $wpdb->get_var($wpdb->prepare(
        "SELECT COALESCE(SUM(coins_spent),0) FROM {$wpdb->prefix}chapter_purchases WHERE purchased_at >= %s", $date_from
    ));

    $chapter_purchases_count = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$wpdb->prefix}chapter_purchases WHERE purchased_at >= %s", $date_from
    ));
    ?>
    <div class="wrap novel-admin-wrap" dir="rtl">
        <h1>📊 گزارش‌ها و آمار</h1>
        <div class="tablenav top">
            <?php foreach (['7'=>'۷ روز','30'=>'۳۰ روز','90'=>'۳ ماه','365'=>'یک سال'] as $p => $label): ?>
            <a href="?page=novel-reports&period=<?php echo $p; ?>" class="button <?php echo $period==$p?'button-primary':''; ?>"><?php echo $label; ?></a>
            <?php endforeach; ?>
        </div>

        <div class="novel-stat-cards">
            <div class="stat-card blue"><div class="stat-icon">👤</div><div class="stat-value"><?php echo novel_format_number($new_users); ?></div><div class="stat-label">کاربر جدید</div></div>
            <div class="stat-card gold"><div class="stat-icon">💰</div><div class="stat-value"><?php echo novel_format_number($coin_purchases); ?></div><div class="stat-label">سکه از خرید فصل</div></div>
            <div class="stat-card purple"><div class="stat-icon">🛒</div><div class="stat-value"><?php echo novel_format_number($chapter_purchases_count); ?></div><div class="stat-label">خرید فصل</div></div>
        </div>

        <div class="admin-card">
            <h3>🏆 پربازدیدترین رمان‌ها</h3>
            <table class="wp-list-table widefat">
                <thead><tr><th>#</th><th>رمان</th><th>بازدید</th></tr></thead>
                <tbody>
                <?php foreach ($views_by_novel as $i => $row):
                    $novel = get_post($row->novel_id);
                    if (!$novel) continue;
                ?>
                <tr>
                    <td><?php echo novel_to_persian($i + 1); ?></td>
                    <td><a href="<?php echo get_permalink($row->novel_id); ?>" target="_blank"><?php echo esc_html($novel->post_title); ?></a></td>
                    <td><?php echo novel_format_number($row->cnt); ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php
}

// ══════════════════════════════════════════════════════════════════════════════
// ████████████████████  صفحه صف ایمیل  ████████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

function novel_admin_email_queue_page() {
    global $wpdb;

    if (isset($_POST['process_queue']) && check_admin_referer('novel_process_queue')) {
        $processed = novel_process_email_queue(50);
        echo "<div class='notice notice-success'><p>✅ {$processed} ایمیل پردازش شد.</p></div>";
    }

    if (isset($_GET['clear_failed']) && check_admin_referer('novel_clear_failed')) {
        $wpdb->delete($wpdb->prefix . 'email_queue', ['status' => 'failed']);
        echo "<div class='notice notice-success'><p>✅ ایمیل‌های ناموفق پاک شدند.</p></div>";
    }

    $queue = $wpdb->get_results(
        "SELECT * FROM {$wpdb->prefix}email_queue ORDER BY created_at DESC LIMIT 50"
    );
    $pending_count = (int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}email_queue WHERE status='pending'");
    $failed_count  = (int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}email_queue WHERE status='failed'");
    ?>
    <div class="wrap novel-admin-wrap" dir="rtl">
        <h1>📧 صف ایمیل (در انتظار: <?php echo $pending_count; ?> | ناموفق: <?php echo $failed_count; ?>)</h1>
        <form method="post" style="margin-bottom:15px">
            <?php wp_nonce_field('novel_process_queue'); ?>
            <button type="submit" name="process_queue" class="button button-primary">▶️ پردازش ۵۰ ایمیل</button>
            <a href="<?php echo wp_nonce_url('?page=novel-email-queue&clear_failed=1', 'novel_clear_failed'); ?>" class="button">🗑️ پاک کردن ناموفق‌ها</a>
        </form>
        <table class="wp-list-table widefat">
            <thead><tr><th>به</th><th>موضوع</th><th>وضعیت</th><th>تلاش</th><th>زمان</th></tr></thead>
            <tbody>
            <?php foreach ($queue as $q): ?>
            <tr>
                <td><?php echo esc_html($q->to_email); ?></td>
                <td><?php echo esc_html(mb_substr($q->subject, 0, 60)); ?></td>
                <td><?php echo match($q->status){ 'pending'=>'⏳ در انتظار','sent'=>'✅ ارسال شد','failed'=>'❌ ناموفق', default=>$q->status}; ?></td>
                <td><?php echo $q->attempts; ?>/3</td>
                <td><?php echo novel_time_ago($q->created_at); ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}

// ══════════════════════════════════════════════════════════════════════════════
// ████████████████████  صفحه مدیریت هوم‌پیج  ██████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

function novel_admin_homepage_page() {
    if (isset($_POST['novel_save_homepage']) && check_admin_referer('novel_homepage_nonce')) {
        $sections    = (array)($_POST['sections'] ?? []);
        $all_default = novel_get_default_sections();
        $new_sections = [];
        foreach ($all_default as $i => $sec) {
            $key = $sec['key'];
            $new_sections[] = [
                'key'     => $key,
                'enabled' => !empty($sections[$key]['enabled']),
                'order'   => absint($sections[$key]['order'] ?? $i + 1),
            ];
        }
        usort($new_sections, fn($a,$b) => $a['order'] - $b['order']);
        update_option('novel_homepage_sections', $new_sections);
        echo '<div class="notice notice-success"><p>✅ بخش‌های صفحه اصلی ذخیره شد.</p></div>';
    }

    $sections = get_option('novel_homepage_sections', novel_get_default_sections());
    $section_labels = [
        'hero_slider'       => ['icon'=>'🖼','label'=>'اسلایدر اصلی'],
        'continue_reading'  => ['icon'=>'📖','label'=>'ادامه مطالعه'],
        'weekly_challenge'  => ['icon'=>'🎪','label'=>'چالش هفتگی'],
        'trending'          => ['icon'=>'🔥','label'=>'محبوب‌ترین‌ها'],
        'active_quiz'       => ['icon'=>'🎯','label'=>'کوئیز فعال'],
        'daily_highlight'   => ['icon'=>'🌟','label'=>'برگزیده روز'],
        'latest_updates'    => ['icon'=>'🆕','label'=>'آخرین به‌روزرسانی‌ها'],
        'popular_novels'    => ['icon'=>'📚','label'=>'رمان‌های پرطرفدار'],
        'newest_novels'     => ['icon'=>'✨','label'=>'جدیدترین رمان‌ها'],
        'top_authors'       => ['icon'=>'✍️','label'=>'برترین نویسندگان'],
        'cta_register'      => ['icon'=>'📝','label'=>'دعوت به ثبت‌نام'],
        'recent_comments'   => ['icon'=>'💬','label'=>'آخرین دیدگاه‌ها'],
        'active_poll'       => ['icon'=>'📊','label'=>'نظرسنجی'],
        'mood_reader'       => ['icon'=>'🎵','label'=>'رمان‌خوانی با حال‌وهوا'],
    ];
    ?>
    <div class="wrap novel-admin-wrap" dir="rtl">
        <h1>🏠 مدیریت صفحه اصلی</h1>
        <p>بخش‌ها را با کشیدن مرتب کنید، فعال/غیرفعال کنید.</p>
        <form method="post">
            <?php wp_nonce_field('novel_homepage_nonce'); ?>
            <div id="sortable-sections">
                <?php foreach ($sections as $sec):
                    $info = $section_labels[$sec['key']] ?? ['icon'=>'📌','label'=>$sec['key']];
                ?>
                <div class="section-row" data-key="<?php echo $sec['key']; ?>">
                    <span class="dashicons dashicons-menu drag-handle" title="بکشید برای مرتب‌سازی"></span>
                    <span class="section-icon"><?php echo $info['icon']; ?></span>
                    <span class="section-label"><?php echo $info['label']; ?></span>
                    <label class="module-toggle" style="margin-right:auto">
                        <input type="checkbox" name="sections[<?php echo $sec['key']; ?>][enabled]" value="1" <?php checked($sec['enabled']); ?>>
                        <span class="toggle-slider"></span>
                    </label>
                    <input type="hidden" name="sections[<?php echo $sec['key']; ?>][order]" class="order-input" value="<?php echo (int)$sec['order']; ?>">
                </div>
                <?php endforeach; ?>
            </div>
            <p class="submit">
                <input type="submit" name="novel_save_homepage" class="button button-primary button-large" value="💾 ذخیره ترتیب">
            </p>
        </form>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof jQuery === 'undefined' || !jQuery.fn.sortable) return;
            jQuery('#sortable-sections').sortable({
                handle: '.drag-handle',
                update: function() {
                    jQuery('#sortable-sections .section-row').each(function(i) {
                        jQuery(this).find('.order-input').val(i + 1);
                    });
                }
            });
        });
        </script>
    </div>
    <?php
}

// ══════════════════════════════════════════════════════════════════════════════
// ████████████████████  Admin AJAX ها  ████████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

/**
 * پاک کردن Cache
 */
add_action('wp_ajax_novel_admin_clear_cache', 'novel_admin_clear_cache');
function novel_admin_clear_cache() {
    check_ajax_referer('novel_admin_nonce', 'nonce');
    if (!current_user_can('manage_options')) wp_send_json_error();

    global $wpdb;
    $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_novel_%'");
    $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_timeout_novel_%'");

    wp_send_json_success(['message' => '✅ Cache پاک شد.']);
}

/**
 * تست ایمیل
 */
add_action('wp_ajax_novel_admin_test_email', 'novel_admin_test_email');
function novel_admin_test_email() {
    check_ajax_referer('novel_admin_nonce', 'nonce');
    if (!current_user_can('manage_options')) wp_send_json_error();

    $to     = get_option('admin_email');
    $result = novel_send_email($to, 'تست ایمیل — ' . get_bloginfo('name'), '<p>این یک ایمیل تست است. سیستم ایمیل درست کار می‌کند! ✅</p>', true);

    if ($result) {
        wp_send_json_success(['message' => "✅ ایمیل به {$to} ارسال شد."]);
    } else {
        wp_send_json_error(['message' => '❌ ارسال ناموفق. تنظیمات SMTP را بررسی کنید.']);
    }
}

/**
 * جستجوی کاربر در ادمین
 */
add_action('wp_ajax_novel_admin_find_user', 'novel_admin_find_user');
function novel_admin_find_user() {
    check_ajax_referer('novel_admin_nonce', 'nonce');
    if (!current_user_can('manage_options')) wp_send_json_error();

    $email = sanitize_email($_POST['email'] ?? '');
    $user  = get_user_by('email', $email);
    if (!$user) wp_send_json_error(['message' => 'کاربری با این ایمیل یافت نشد.']);

    wp_send_json_success([
        'user_id'  => $user->ID,
        'name'     => $user->display_name,
        'balance'  => novel_get_coin_balance($user->ID),
        'verified' => novel_is_email_verified($user->ID),
        'role'     => implode(', ', $user->roles),
    ]);
}

// ══════════════════════════════════════════════════════════════════════════════
// ████████████████████  تزریق CSS/JS سفارشی  ██████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

add_action('wp_head', 'novel_inject_custom_styles');
function novel_inject_custom_styles() {
    $primary   = get_option('novel_primary_color', '#7c3aed');
    $secondary = get_option('novel_secondary_color', '#4f46e5');
    $custom_css = get_option('novel_custom_css', '');
    ?>
    <style id="novel-theme-vars">
    :root {
        --novel-primary: <?php echo esc_attr($primary); ?>;
        --novel-secondary: <?php echo esc_attr($secondary); ?>;
        --novel-gradient: linear-gradient(135deg, <?php echo esc_attr($primary); ?>, <?php echo esc_attr($secondary); ?>);
    }
    <?php if ($custom_css) echo wp_strip_all_tags($custom_css); ?>
    </style>
    <?php
    $favicon = get_option('novel_favicon_url', '');
    if ($favicon): ?>
    <link rel="icon" type="image/x-icon" href="<?php echo esc_url($favicon); ?>">
    <?php endif;
}

add_action('wp_footer', 'novel_inject_custom_js', 99);
function novel_inject_custom_js() {
    $custom_js = get_option('novel_custom_js', '');
    if ($custom_js) {
        echo '<script id="novel-custom-js">' . wp_strip_all_tags($custom_js) . '</script>';
    }
}

// ══════════════════════════════════════════════════════════════════════════════
// ████████████████████  ستون‌های سفارشی Admin list  ███████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

// ستون‌های سفارشی پست نوع رمان
add_filter('manage_novel_posts_columns', 'novel_admin_novel_columns');
function novel_admin_novel_columns($cols) {
    return array_merge(
        array_slice($cols, 0, 2),
        ['novel_type' => 'نوع', 'novel_chapters' => 'فصل', 'novel_rating' => 'امتیاز', 'novel_followers' => 'دنبال‌کنندگان'],
        array_slice($cols, 2)
    );
}

add_action('manage_novel_posts_custom_column', 'novel_admin_novel_column_data', 10, 2);
function novel_admin_novel_column_data($col, $post_id) {
    switch ($col) {
        case 'novel_type':
            echo esc_html(get_post_meta($post_id, 'novel_type', true) ?: '—');
            break;
        case 'novel_chapters':
            global $wpdb;
            $cnt = (int)$wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON p.ID=m.post_id WHERE p.post_type='chapter' AND p.post_status='publish' AND m.meta_key='chapter_novel_id' AND m.meta_value=%d",
                $post_id
            ));
            echo novel_format_number($cnt);
            break;
        case 'novel_rating':
            $r = (float)get_post_meta($post_id, 'novel_rating', true);
            echo $r ? '⭐ ' . $r . '/۱۰' : '—';
            break;
        case 'novel_followers':
            echo novel_format_number((int)get_post_meta($post_id, 'novel_followers', true));
            break;
    }
}

add_filter('manage_novel_posts_sortable_columns', function($cols) {
    $cols['novel_rating']    = 'novel_rating';
    $cols['novel_followers'] = 'novel_followers';
    return $cols;
});
