<?php
/**
 * Novel Theme - Asset Manager
 * مدیریت CSS / JS قالب
 */

if (!defined('ABSPATH')) exit;

// ══════════════════════════════════════════════════════════════════════════════
// ████████  ثبت و بارگذاری Styles  ████████████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

add_action('wp_enqueue_scripts', 'novel_enqueue_styles');
function novel_enqueue_styles() {
    $v = NOVEL_VERSION;

    // فونت وزیر
    wp_enqueue_style('vazir-font',
        'https://cdn.jsdelivr.net/gh/rastikerdar/vazir-font@v30.1.0/dist/font-face.css',
        [], null
    );

    // Swiper (اسلایدر)
    if (is_front_page() || is_singular('novel')) {
        wp_enqueue_style('swiper', 'https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css', [], '11');
    }

    // استایل اصلی
    wp_enqueue_style('novel-main', NOVEL_URL . '/assets/css/main.css', ['vazir-font'], $v);

    // استایل‌های صفحه‌ای
    if (is_front_page()) {
        wp_enqueue_style('novel-home', NOVEL_URL . '/assets/css/home.css', ['novel-main'], $v);
    }
    if (is_singular('novel')) {
        wp_enqueue_style('novel-single', NOVEL_URL . '/assets/css/single-novel.css', ['novel-main'], $v);
    }
    if (is_singular('chapter')) {
        wp_enqueue_style('novel-reader', NOVEL_URL . '/assets/css/reader.css', ['novel-main'], $v);
    }
    if (is_post_type_archive('novel') || is_tax('genre') || is_tax('novel_status')) {
        wp_enqueue_style('novel-archive', NOVEL_URL . '/assets/css/archive.css', ['novel-main'], $v);
    }
    if (is_page(get_option('novel_dashboard_page_id'))) {
        wp_enqueue_style('novel-dashboard', NOVEL_URL . '/assets/css/dashboard.css', ['novel-main'], $v);
    }
    if (is_page(get_option('novel_auth_page_id'))) {
        wp_enqueue_style('novel-auth', NOVEL_URL . '/assets/css/auth.css', ['novel-main'], $v);
    }
}

// ══════════════════════════════════════════════════════════════════════════════
// ████████  ثبت و بارگذاری Scripts  ███████████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

add_action('wp_enqueue_scripts', 'novel_enqueue_scripts');
function novel_enqueue_scripts() {
    $v = NOVEL_VERSION;

    // Swiper
    if (is_front_page() || is_singular('novel')) {
        wp_enqueue_script('swiper', 'https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js', [], '11', true);
    }

    // Chart.js (صفحه اصلی و داشبورد)
    if (is_front_page() || is_page(get_option('novel_dashboard_page_id'))) {
        wp_enqueue_script('chartjs', 'https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js', [], '4', true);
    }

    // اسکریپت اصلی
    wp_enqueue_script('novel-main', NOVEL_URL . '/assets/js/main.js',
        ['jquery'], $v, true);

    // اسکریپت دیدگاه‌ها (همه‌جا)
    if (is_singular(['novel','chapter']) || is_page(get_option('novel_dashboard_page_id'))) {
        wp_enqueue_script('novel-comments', NOVEL_URL . '/assets/js/comments.js',
            ['novel-main'], $v, true);
    }

    // اسکریپت صفحه اصلی
    if (is_front_page()) {
        wp_enqueue_script('novel-home', NOVEL_URL . '/assets/js/home.js',
            ['novel-main', 'swiper'], $v, true);
    }

    // اسکریپت رمان
    if (is_singular('novel')) {
        wp_enqueue_script('novel-single', NOVEL_URL . '/assets/js/single-novel.js',
            ['novel-main', 'novel-comments'], $v, true);
    }

    // اسکریپت خواننده
    if (is_singular('chapter')) {
        wp_enqueue_script('novel-reader', NOVEL_URL . '/assets/js/reader.js',
            ['novel-main'], $v, true);
    }

    // اسکریپت داشبورد
    if (is_page(get_option('novel_dashboard_page_id'))) {
        wp_enqueue_script('novel-dashboard', NOVEL_URL . '/assets/js/dashboard.js',
            ['novel-main', 'chartjs'], $v, true);
    }

    // اسکریپت احراز هویت
    if (is_page(get_option('novel_auth_page_id'))) {
        wp_enqueue_script('novel-auth', NOVEL_URL . '/assets/js/auth.js',
            ['novel-main'], $v, true);
    }

    // Localize برای JS
    wp_localize_script('novel-main', 'NovelConfig', [
        'ajaxUrl'    => admin_url('admin-ajax.php'),
        'nonce'      => wp_create_nonce('novel_nonce'),
        'userId'     => get_current_user_id(),
        'isLoggedIn' => is_user_logged_in(),
        'verified'   => is_user_logged_in() ? novel_is_email_verified(get_current_user_id()) : false,
        'loginUrl'   => get_permalink(get_option('novel_auth_page_id')) . '?action=login',
        'homeUrl'    => home_url(),
        'siteTitle'  => get_bloginfo('name'),
        'rtl'        => true,
        'modules'    => [
            'library'       => novel_is_module_active('library'),
            'coins'         => novel_is_module_active('coins'),
            'follow'        => novel_is_module_active('follow_system'),
            'notifications' => novel_is_module_active('notifications'),
            'comments'      => novel_is_module_active('comments_advanced'),
            'reactions'     => novel_is_module_active('reactions'),
            'quiz'          => novel_is_module_active('quiz'),
            'discussions'   => novel_is_module_active('discussions'),
            'share'         => novel_is_module_active('share'),
            'tts'           => novel_is_module_active('tts'),
            'audio'         => novel_is_module_active('ambient_audio'),
        ],
        'i18n' => [
            'loading'           => 'در حال بارگذاری...',
            'loadMore'          => 'بارگذاری بیشتر',
            'noMore'            => 'دیدگاه دیگری وجود ندارد',
            'loginRequired'     => 'برای این عمل باید وارد شوید.',
            'verifyRequired'    => 'ابتدا ایمیل خود را تأیید کنید.',
            'error'             => 'خطایی رخ داد. دوباره امتحان کنید.',
            'saved'             => '✅ ذخیره شد',
            'deleted'           => '✅ حذف شد',
            'confirm'           => 'آیا مطمئنید؟',
            'reportSent'        => '✅ گزارش ارسال شد',
            'notifMarked'       => '✅ همه خوانده شد',
            'copySuccess'       => '✅ لینک کپی شد',
            'addedLibrary'      => '✅ به کتابخانه اضافه شد',
            'removedLibrary'    => 'از کتابخانه حذف شد',
            'following'         => '✓ دنبال می‌کنم',
            'follow'            => '+ دنبال کردن',
            'insufficientCoins' => 'موجودی سکه کافی نیست.',
            'buyChapter'        => 'خرید فصل',
            'readNow'           => 'مطالعه',
        ],
    ]);
}

// ══════════════════════════════════════════════════════════════════════════════
// ████████  Theme Support و Image Sizes  ██████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

add_action('after_setup_theme', 'novel_theme_setup');
function novel_theme_setup() {
    load_theme_textdomain('novel', NOVEL_PATH . '/languages');

    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('automatic-feed-links');
    add_theme_support('html5', ['search-form','comment-form','comment-list','gallery','caption','script','style']);
    add_theme_support('customize-selective-refresh-widgets');
    add_theme_support('wp-block-styles');

    // سایزهای تصویر سفارشی
    add_image_size('novel-thumb',    160, 220, true);   // کارت رمان
    add_image_size('novel-cover',    400, 560, true);   // جلد رمان
    add_image_size('novel-banner',   1200, 400, true);  // بنر رمان
    add_image_size('novel-medium',   320, 440, true);   // متوسط
    add_image_size('novel-avatar',   120, 120, true);   // آواتار بزرگ

    // منوها
    register_nav_menus([
        'primary' => 'منوی اصلی',
        'footer'  => 'منوی فوتر',
        'mobile'  => 'منوی موبایل',
    ]);
}

// ══════════════════════════════════════════════════════════════════════════════
// ████████  پردازش صف ایمیل  ██████████████████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

function novel_process_email_queue($limit = 20) {
    global $wpdb;
    $table = $wpdb->prefix . 'email_queue';

    $emails = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM {$table} WHERE status='pending' AND attempts<3
         AND (scheduled_at IS NULL OR scheduled_at<=NOW())
         ORDER BY created_at ASC LIMIT %d",
        $limit
    ));

    $processed = 0;
    foreach ($emails as $email) {
        $headers = [
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . get_bloginfo('name') . ' <' . get_option('admin_email') . '>',
        ];

        $sent = wp_mail($email->to_email, $email->subject, $email->body, $headers);

        if ($sent) {
            $wpdb->update($table, ['status'=>'sent','sent_at'=>current_time('mysql')], ['id'=>$email->id]);
            $processed++;
        } else {
            $wpdb->query($wpdb->prepare(
                "UPDATE {$table} SET attempts=attempts+1, status=IF(attempts+1>=3,'failed','pending') WHERE id=%d",
                $email->id
            ));
        }
    }

    return $processed;
}

// کران‌جاب پردازش صف ایمیل
add_action('novel_process_email_queue', function() {
    novel_process_email_queue(30);
});

// ══════════════════════════════════════════════════════════════════════════════
// ████████  هوک‌های اضافی  ████████████████████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

// جلوگیری از دسترسی مستقیم به xmlrpc
add_filter('xmlrpc_enabled', '__return_false');

// حذف ورژن از URL ها
add_filter('the_generator', '__return_empty_string');

// بهینه‌سازی هدر
remove_action('wp_head', 'print_emoji_detection_script', 7);
remove_action('wp_print_styles', 'print_emoji_styles');
remove_action('wp_head', 'wp_shortlink_wp_head');
remove_action('wp_head', 'adjacent_posts_rel_link_wp_head');

// غیرفعال کردن Gutenberg برای پست‌های عادی (اختیاری)
add_filter('use_block_editor_for_post_type', function($use, $post_type) {
    if (in_array($post_type, ['novel','chapter'])) return false;
    return $use;
}, 10, 2);

// Dequeue استایل‌های غیرضروری
add_action('wp_enqueue_scripts', function() {
    if (!is_admin()) {
        wp_dequeue_style('wp-block-library');
        wp_dequeue_style('wp-block-library-theme');
        wp_dequeue_style('classic-theme-styles');
    }
}, 100);

// اضافه کردن body classes مفید
add_filter('body_class', function($classes) {
    $user_id = get_current_user_id();
    if ($user_id) {
        $classes[] = 'logged-in-user';
        if (novel_is_email_verified($user_id)) $classes[] = 'email-verified';
        if (current_user_can('author')) $classes[] = 'is-author';
    }
    $theme = get_user_meta($user_id, 'novel_theme', true) ?: 'light';
    $classes[] = 'theme-' . $theme;
    return $classes;
});

// ══════════════════════════════════════════════════════════════════════════════
// ████████  Cron Job ها  ██████████████████████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

// آپدیت بازدید روزانه/هفتگی/ماهانه
add_action('novel_update_view_stats', 'novel_run_view_stats_update');
function novel_run_view_stats_update() {
    global $wpdb;

    // آپدیت بازدید روزانه
    $daily = $wpdb->get_results(
        "SELECT novel_id, COUNT(*) as cnt FROM {$wpdb->prefix}novel_views
         WHERE DATE(viewed_at)=CURDATE() GROUP BY novel_id"
    );
    foreach ($daily as $r) update_post_meta($r->novel_id,'daily_views',$r->cnt);

    // هفتگی
    $weekly = $wpdb->get_results(
        "SELECT novel_id, COUNT(*) as cnt FROM {$wpdb->prefix}novel_views
         WHERE viewed_at>=DATE_SUB(NOW(),INTERVAL 7 DAY) GROUP BY novel_id"
    );
    foreach ($weekly as $r) update_post_meta($r->novel_id,'weekly_views',$r->cnt);

    // ماهانه
    $monthly = $wpdb->get_results(
        "SELECT novel_id, COUNT(*) as cnt FROM {$wpdb->prefix}novel_views
         WHERE viewed_at>=DATE_SUB(NOW(),INTERVAL 30 DAY) GROUP BY novel_id"
    );
    foreach ($monthly as $r) update_post_meta($r->novel_id,'monthly_views',$r->cnt);

    // total
    $total = $wpdb->get_results(
        "SELECT novel_id, COUNT(*) as cnt FROM {$wpdb->prefix}novel_views GROUP BY novel_id"
    );
    foreach ($total as $r) update_post_meta($r->novel_id,'total_views',$r->cnt);
}

// انقضای سکه‌ها
add_action('novel_expire_coins', 'novel_run_expire_coins');
function novel_run_expire_coins() {
    global $wpdb;
    $expired = $wpdb->query(
        "UPDATE {$wpdb->prefix}user_coins SET status='expired'
         WHERE status='active' AND expires_at IS NOT NULL AND expires_at<NOW()"
    );

    if ($expired > 0) {
        // آپدیت موجودی برای تمام کاربرانی که سکه‌شان منقضی شد
        $users = $wpdb->get_col(
            "SELECT DISTINCT user_id FROM {$wpdb->prefix}user_coins
             WHERE status='expired' AND expires_at>=DATE_SUB(NOW(),INTERVAL 1 HOUR)"
        );
        foreach ($users as $uid) {
            $balance = novel_get_coin_balance_realtime($uid);
            update_user_meta($uid, 'coin_balance', $balance);
        }
    }
}

function novel_get_coin_balance_realtime($user_id) {
    global $wpdb;
    return (int)$wpdb->get_var($wpdb->prepare(
        "SELECT COALESCE(SUM(amount),0) FROM {$wpdb->prefix}user_coins
         WHERE user_id=%d AND status='active' AND amount>0 AND (expires_at IS NULL OR expires_at>NOW())",
        $user_id
    ));
}

// برگزیده روز
add_action('novel_daily_highlight', 'novel_run_daily_highlight');
function novel_run_daily_highlight() {
    global $wpdb;
    $yesterday = date('Y-m-d', strtotime('-1 day'));

    $top_chapter = $wpdb->get_row($wpdb->prepare(
        "SELECT chapter_id, COUNT(*) as views FROM {$wpdb->prefix}novel_views
         WHERE DATE(viewed_at)=%s AND chapter_id IS NOT NULL AND chapter_id>0
         GROUP BY chapter_id ORDER BY views DESC LIMIT 1",
        $yesterday
    ));

    if ($top_chapter) {
        $likes = (int)$wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}comment_votes cv
             JOIN {$wpdb->comments} c ON cv.comment_id=c.comment_ID
             WHERE c.comment_post_ID=%d AND cv.vote='up' AND DATE(cv.created_at)=%s",
            $top_chapter->chapter_id, $yesterday
        ));

        update_option('novel_daily_highlight', [
            'chapter_id' => $top_chapter->chapter_id,
            'views'      => $top_chapter->views,
            'likes'      => $likes,
            'date'       => $yesterday,
        ]);
    }
}

// پاک‌سازی بازدیدهای قدیمی
add_action('novel_cleanup_old_views', 'novel_run_cleanup_old_views');
function novel_run_cleanup_old_views() {
    $days = (int)get_option('novel_views_retention_days', 90);
    if ($days <= 0) return;
    global $wpdb;
    $wpdb->query($wpdb->prepare(
        "DELETE FROM {$wpdb->prefix}novel_views WHERE viewed_at<DATE_SUB(NOW(),INTERVAL %d DAY)",
        $days
    ));
    // پاک کردن پیام‌های چت منقضی
    $wpdb->query("DELETE FROM {$wpdb->prefix}discussion_messages WHERE expires_at<NOW()");
}

// ══════════════════════════════════════════════════════════════════════════════
// ████████  get_user_badge ساده‌شده (فارغ از novel_get_user_badges)  ██████████
// ══════════════════════════════════════════════════════════════════════════════

if (!function_exists('novel_get_user_badge')) {
    function novel_get_user_badge($user_id) {
        $badges = novel_get_user_badges($user_id);
        return !empty($badges) ? $badges[0]['label'] : '';
    }
}

// ══════════════════════════════════════════════════════════════════════════════
// ████████  ارسال ایمیل HTML مستقیم  ██████████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

// override تابع novel_send_email برای ارسال مستقیم HTML
if (!function_exists('novel_send_email')) {
    function novel_send_email($to, $subject, $html_body, $immediate = false) {
        if (!is_email($to)) return false;
        $headers = [
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . get_bloginfo('name') . ' <' . get_option('admin_email') . '>',
        ];
        if ($immediate) {
            return wp_mail($to, $subject, $html_body, $headers);
        }
        global $wpdb;
        return (bool)$wpdb->insert($wpdb->prefix . 'email_queue', [
            'to_email'     => $to,
            'subject'      => $subject,
            'body'         => $html_body,
            'status'       => 'pending',
            'attempts'     => 0,
            'scheduled_at' => current_time('mysql'),
            'created_at'   => current_time('mysql'),
        ], ['%s','%s','%s','%s','%d','%s','%s']);
    }
}
