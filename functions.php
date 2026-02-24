<?php
/**
 * Novel Theme — Functions.php
 * لودر اصلی قالب ناول (نسخه نهایی)
 *
 * @version 2.0.0
 * @package Novel_Theme
 */

if (!defined('ABSPATH')) exit;

// ══════════════════════════════════════════════════════════════════════════════
// ████████████████████  ثابت‌های اصلی  ████████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

define('NOVEL_VERSION',    '2.0.0');
define('NOVEL_PATH',       get_template_directory());
define('NOVEL_DIR',        get_template_directory());    // alias
define('NOVEL_URL',        get_template_directory_uri());
define('NOVEL_DB_VERSION', '2.0.0');
define('NOVEL_MIN_PHP',    '8.0');

// ══════════════════════════════════════════════════════════════════════════════
// ████████████████████  بررسی نیازمندی‌ها  ████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

if (version_compare(PHP_VERSION, NOVEL_MIN_PHP, '<')) {
    add_action('admin_notices', function() {
        echo '<div class="notice notice-error"><p>⚠️ قالب ناول نیاز به PHP '.NOVEL_MIN_PHP.'+  دارد. نسخه فعلی: '.PHP_VERSION.'</p></div>';
    });
    return;
}

// ══════════════════════════════════════════════════════════════════════════════
// ████████████████████  بارگذاری فایل‌های اصلی  ███████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

/**
 * فایل‌های هسته‌ای — همیشه بار می‌شوند
 */
$novel_core_files = [
    'novel-core.php',        // جداول، فعال‌سازی، کران‌جاب
    'novel-modules.php',     // تمام AJAX ماژول‌ها
    'novel-assets.php',      // enqueue استایل/اسکریپت + theme_setup
];

foreach ($novel_core_files as $file) {
    $path = NOVEL_PATH . '/' . $file;
    if (file_exists($path)) {
        require_once $path;
    } else {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('[Novel Theme] فایل یافت نشد: ' . $path);
        }
    }
}

/**
 * فایل‌های ادمین — فقط در پنل مدیریت
 */
if (is_admin()) {
    $admin_path = NOVEL_PATH . '/novel-admin.php';
    if (file_exists($admin_path)) {
        require_once $admin_path;
    }
}

// ══════════════════════════════════════════════════════════════════════════════
// ████████████████████  پست تایپ‌های سفارشی  ████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

add_action('init', 'novel_register_post_types', 5);
function novel_register_post_types() {

    // ══ رمان ══
    register_post_type('novel', [
        'labels' => [
            'name'               => 'رمان‌ها',
            'singular_name'      => 'رمان',
            'add_new'            => 'افزودن رمان',
            'add_new_item'       => 'افزودن رمان جدید',
            'edit_item'          => 'ویرایش رمان',
            'new_item'           => 'رمان جدید',
            'view_item'          => 'مشاهده رمان',
            'search_items'       => 'جستجوی رمان',
            'not_found'          => 'رمانی یافت نشد',
            'not_found_in_trash' => 'رمانی در سطل زباله نیست',
            'menu_name'          => 'رمان‌ها',
        ],
        'public'             => true,
        'has_archive'        => true,
        'show_in_rest'       => true,
        'menu_icon'          => 'dashicons-book-alt',
        'menu_position'      => 5,
        'supports'           => ['title','editor','thumbnail','excerpt','author','custom-fields'],
        'rewrite'            => ['slug'=>'novel','with_front'=>false],
        'capability_type'    => 'post',
        'map_meta_cap'       => true,
        'template'           => [],
        'show_in_nav_menus'  => true,
    ]);

    // ══ فصل ══
    register_post_type('chapter', [
        'labels' => [
            'name'          => 'فصل‌ها',
            'singular_name' => 'فصل',
            'add_new'       => 'افزودن فصل',
            'edit_item'     => 'ویرایش فصل',
            'menu_name'     => 'فصل‌ها',
        ],
        'public'          => true,
        'has_archive'     => false,
        'show_in_rest'    => true,
        'menu_icon'       => 'dashicons-media-document',
        'menu_position'   => 6,
        'supports'        => ['title','editor','author','custom-fields'],
        'rewrite'         => ['slug'=>'chapter','with_front'=>false],
        'capability_type' => 'post',
        'map_meta_cap'    => true,
        'exclude_from_search' => true,
    ]);
}

// ══════════════════════════════════════════════════════════════════════════════
// ████████████████████  تاکسونومی‌های سفارشی  █████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

add_action('init', 'novel_register_taxonomies', 5);
function novel_register_taxonomies() {

    // ژانر
    register_taxonomy('genre', 'novel', [
        'labels' => [
            'name'          => 'ژانرها',
            'singular_name' => 'ژانر',
            'search_items'  => 'جستجوی ژانر',
            'all_items'     => 'همه ژانرها',
            'add_new_item'  => 'افزودن ژانر',
            'menu_name'     => 'ژانرها',
        ],
        'public'            => true,
        'hierarchical'      => true,
        'show_in_rest'      => true,
        'show_admin_column' => true,
        'rewrite'           => ['slug'=>'genre','hierarchical'=>false],
    ]);

    // تگ رمان
    register_taxonomy('novel_tag', 'novel', [
        'labels' => [
            'name'          => 'تگ‌ها',
            'singular_name' => 'تگ',
            'menu_name'     => 'تگ‌ها',
        ],
        'public'            => true,
        'hierarchical'      => false,
        'show_in_rest'      => true,
        'show_admin_column' => true,
        'rewrite'           => ['slug'=>'novel-tag','with_front'=>false],
    ]);

    // وضعیت رمان
    register_taxonomy('novel_status', 'novel', [
        'labels' => [
            'name'          => 'وضعیت',
            'singular_name' => 'وضعیت',
            'menu_name'     => 'وضعیت',
        ],
        'public'            => true,
        'hierarchical'      => true,
        'show_in_rest'      => true,
        'show_admin_column' => true,
        'rewrite'           => ['slug'=>'novel-status','with_front'=>false],
    ]);
}

// ══════════════════════════════════════════════════════════════════════════════
// ████████████████████  تنظیمات پیش‌فرض ماژول‌ها  █████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

function novel_get_default_modules() {
    return [
        'comments_advanced' => true,
        'reactions'         => true,
        'spoiler'           => true,
        'review'            => true,
        'theory'            => true,
        'voice'             => true,
        'library'           => true,
        'history'           => true,
        'notifications'     => true,
        'coins'             => true,
        'quiz'              => true,
        'polls'             => true,
        'achievements'      => true,
        'rankings'          => true,
        'author_panel'      => true,
        'author_banners'    => true,
        'discussions'       => true,
        'predictions'       => true,
        'daily_highlight'   => true,
        'weekly_challenge'  => true,
        'ambient_audio'     => true,
        'tts'               => false,
        'follow_system'     => true,
        'share'             => true,
        'dark_mode'         => true,
        'advanced_search'   => true,
        'blog'              => true,
        'maintenance'       => true,
    ];
}

function novel_get_default_sections() {
    return [
        ['key'=>'hero_slider',      'enabled'=>true,  'order'=>1],
        ['key'=>'continue_reading', 'enabled'=>true,  'order'=>2],
        ['key'=>'weekly_challenge', 'enabled'=>true,  'order'=>3],
        ['key'=>'trending',         'enabled'=>true,  'order'=>4],
        ['key'=>'active_quiz',      'enabled'=>true,  'order'=>5],
        ['key'=>'daily_highlight',  'enabled'=>true,  'order'=>6],
        ['key'=>'latest_updates',   'enabled'=>true,  'order'=>7],
        ['key'=>'popular_novels',   'enabled'=>true,  'order'=>8],
        ['key'=>'newest_novels',    'enabled'=>true,  'order'=>9],
        ['key'=>'top_authors',      'enabled'=>true,  'order'=>10],
        ['key'=>'cta_register',     'enabled'=>true,  'order'=>11],
        ['key'=>'recent_comments',  'enabled'=>true,  'order'=>12],
        ['key'=>'active_poll',      'enabled'=>true,  'order'=>13],
        ['key'=>'mood_reader',      'enabled'=>true,  'order'=>14],
    ];
}

function novel_is_module_active($module) {
    static $modules_cache = null;
    if ($modules_cache === null) {
        $modules_cache = get_option('novel_modules', novel_get_default_modules());
    }
    return !empty($modules_cache[$module]);
}

// ══════════════════════════════════════════════════════════════════════════════
// ████████████████████  توابع کمکی عمومی  ████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

function novel_to_persian($string) {
    return str_replace(['0','1','2','3','4','5','6','7','8','9'],
                       ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], (string)$string);
}

function novel_format_number($number) {
    $number = (int)$number;
    if ($number >= 1000000) return novel_to_persian(number_format($number/1000000,1)) . ' میلیون';
    if ($number >= 1000)    return novel_to_persian(number_format($number,0,'.',','));
    return novel_to_persian($number);
}

function novel_time_ago($timestamp) {
    if (!is_numeric($timestamp)) $timestamp = strtotime($timestamp);
    $diff = current_time('timestamp') - (int)$timestamp;
    if ($diff < 60)       return 'همین الان';
    if ($diff < 3600)     return novel_to_persian(floor($diff/60)) . ' دقیقه پیش';
    if ($diff < 86400)    return novel_to_persian(floor($diff/3600)) . ' ساعت پیش';
    if ($diff < 604800)   return novel_to_persian(floor($diff/86400)) . ' روز پیش';
    if ($diff < 2592000)  return novel_to_persian(floor($diff/604800)) . ' هفته پیش';
    if ($diff < 31536000) return novel_to_persian(floor($diff/2592000)) . ' ماه پیش';
    return novel_to_persian(floor($diff/31536000)) . ' سال پیش';
}

function novel_jalali_date($format = 'Y/m/d', $timestamp = null) {
    if ($timestamp === null) $timestamp = current_time('timestamp');
    $gy = (int)date('Y',$timestamp); $gm = (int)date('m',$timestamp); $gd = (int)date('d',$timestamp);
    $g_d_no = 365*$gy + (int)(($gy+3)/4) - (int)(($gy+99)/100) + (int)(($gy+399)/400);
    foreach ([31,28,31,30,31,30,31,31,30,31,30,31] as $i=>$days) { if ($i < $gm-1) $g_d_no += $days; }
    if ($gm > 2 && (($gy%4===0 && $gy%100!==0) || ($gy%400===0))) $g_d_no++;
    $g_d_no += $gd - 1;
    $j_d_no  = $g_d_no - 79;
    $j_np    = (int)($j_d_no/12053); $j_d_no %= 12053;
    $jy      = 979 + 33*$j_np + 4*(int)($j_d_no/1461); $j_d_no %= 1461;
    if ($j_d_no >= 366) { $jy += (int)(($j_d_no-1)/365); $j_d_no = ($j_d_no-1)%365; }
    $jm = 0;
    foreach ([31,31,31,31,31,31,30,30,30,30,30,29] as $i=>$days) {
        if ($i<11 && $j_d_no>=$days) { $j_d_no -= $days; $jm++; } else break;
    }
    $jd      = $j_d_no + 1;
    $months  = ['فروردین','اردیبهشت','خرداد','تیر','مرداد','شهریور','مهر','آبان','آذر','دی','بهمن','اسفند'];
    $r = $format;
    $r = str_replace('Y', novel_to_persian($jy), $r);
    $r = str_replace('y', novel_to_persian(substr($jy,2)), $r);
    $r = str_replace('m', novel_to_persian(str_pad($jm+1,2,'0',STR_PAD_LEFT)), $r);
    $r = str_replace('n', novel_to_persian($jm+1), $r);
    $r = str_replace('M', $months[$jm], $r);
    $r = str_replace('d', novel_to_persian(str_pad($jd,2,'0',STR_PAD_LEFT)), $r);
    $r = str_replace('j', novel_to_persian($jd), $r);
    $r = str_replace('H', novel_to_persian(date('H',$timestamp)), $r);
    $r = str_replace('i', novel_to_persian(date('i',$timestamp)), $r);
    return $r;
}

function novel_get_avatar($user_id, $size = 64) {
    if (!$user_id) return NOVEL_URL . '/assets/images/default-avatar.png';
    $num = get_user_meta($user_id,'novel_avatar',true);
    if ($num && $num >= 1 && $num <= 114) return NOVEL_URL . '/assets/avatars/avatar-' . (int)$num . '.png';
    return get_avatar_url($user_id, ['size'=>$size,'default'=>'identicon']);
}

function novel_is_email_verified($user_id) {
    return (bool)get_user_meta($user_id,'email_verified',true);
}

function novel_get_coin_balance($user_id) {
    return (int)get_user_meta($user_id,'coin_balance',true);
}

function novel_get_site_stats() {
    $stats = get_transient('novel_site_stats');
    if ($stats === false) {
        global $wpdb;
        $stats = [
            'novels'   => (int)wp_count_posts('novel')->publish,
            'chapters' => (int)wp_count_posts('chapter')->publish,
            'users'    => (int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->users}"),
            'comments' => (int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->comments} WHERE comment_approved=1"),
        ];
        set_transient('novel_site_stats', $stats, HOUR_IN_SECONDS);
    }
    return $stats;
}

function novel_get_reading_time($content) {
    $words = preg_match_all('/\S+/u', strip_tags($content), $m);
    return max(1,(int)ceil($words/200));
}

function novel_is_maintenance() {
    return (bool)get_option('novel_maintenance', false);
}

function novel_log($message, $level='info', $context=[]) {
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log(sprintf('[Novel %s] [%s] %s %s', NOVEL_VERSION, strtoupper($level),
            $message, !empty($context) ? json_encode($context,JSON_UNESCAPED_UNICODE) : ''));
    }
}

function novel_get_comment_level($count) {
    if ($count >= 201) return ['key'=>'level-master', 'label'=>'🎓 استاد',    'class'=>'badge-level-master'];
    if ($count >= 51)  return ['key'=>'level-critic', 'label'=>'🎭 منتقد',    'class'=>'badge-level-critic'];
    if ($count >= 11)  return ['key'=>'level-reader', 'label'=>'📖 خواننده',  'class'=>'badge-level-reader'];
    return                    ['key'=>'level-newbie', 'label'=>'🌱 تازه‌وارد','class'=>'badge-level-newbie'];
}

function novel_get_user_badges($user_id) {
    $user = get_userdata($user_id);
    if (!$user) return [];
    $badges = [];
    if (in_array('administrator',$user->roles)) $badges[] = ['key'=>'admin','label'=>'👑 مدیر','class'=>'badge-admin'];
    elseif (in_array('editor',$user->roles))    $badges[] = ['key'=>'editor','label'=>'📝 ویراستار','class'=>'badge-editor'];
    elseif (in_array('author',$user->roles))    $badges[] = ['key'=>'author','label'=>'✍️ نویسنده','class'=>'badge-official'];
    if (function_exists('rcp_get_customer_by_user_id')) {
        $customer = rcp_get_customer_by_user_id($user_id);
        if ($customer && function_exists('rcp_customer_has_active_membership') && rcp_customer_has_active_membership($customer)) {
            $badges[] = ['key'=>'premium','label'=>'✅ عضو ویژه','class'=>'badge-premium'];
        }
    }
    $count = (int)get_user_meta($user_id,'novel_comment_total',true);
    $badges[] = novel_get_comment_level($count);
    return $badges;
}

function novel_has_chapter_access($chapter_id, $user_id) {
    if (!get_post_meta($chapter_id,'is_vip',true)) return true;
    if (!$user_id) return false;
    if (current_user_can('administrator') || current_user_can('editor')) return true;
    if (function_exists('rcp_get_customer_by_user_id')) {
        $customer = rcp_get_customer_by_user_id($user_id);
        if ($customer && function_exists('rcp_customer_has_active_membership') && rcp_customer_has_active_membership($customer)) return true;
    }
    global $wpdb;
    return (bool)$wpdb->get_var($wpdb->prepare(
        "SELECT id FROM {$wpdb->prefix}chapter_purchases WHERE user_id=%d AND chapter_id=%d",
        $user_id, $chapter_id
    ));
}

// ══════════════════════════════════════════════════════════════════════════════
// ████████████████████  ارسال اعلان و ایمیل  ██████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

function novel_send_notification($user_id, $type, $title, $message='', $link='') {
    if (!novel_is_module_active('notifications') || !$user_id) return;
    $prefs = get_user_meta($user_id,'novel_notification_prefs',true);
    if (is_array($prefs) && isset($prefs[$type]) && !$prefs[$type]) return;
    global $wpdb;
    $wpdb->insert($wpdb->prefix.'notifications', [
        'user_id'    => $user_id,
        'type'       => $type,
        'title'      => wp_kses_post($title),
        'message'    => wp_kses_post($message),
        'link'       => esc_url_raw($link),
        'is_read'    => 0,
        'created_at' => current_time('mysql'),
    ], ['%d','%s','%s','%s','%s','%d','%s']);
    delete_transient('novel_unread_notif_' . $user_id);
}

if (!function_exists('novel_send_email')) {
    function novel_send_email($to, $subject, $html_body, $immediate = false) {
        if (!is_email($to)) return false;
        $headers = ['Content-Type: text/html; charset=UTF-8',
                    'From: '.get_bloginfo('name').' <'.get_option('admin_email').'>'];
        if ($immediate) return wp_mail($to, $subject, $html_body, $headers);
        global $wpdb;
        return (bool)$wpdb->insert($wpdb->prefix.'email_queue', [
            'to_email'=>$to,'subject'=>$subject,'body'=>$html_body,
            'status'=>'pending','attempts'=>0,'scheduled_at'=>current_time('mysql'),
            'created_at'=>current_time('mysql'),
        ],['%s','%s','%s','%s','%d','%s','%s']);
    }
}

// ══════════════════════════════════════════════════════════════════════════════
// ████████████████████  سکه  ██████████████████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

if (!function_exists('novel_add_coins')) {
    function novel_add_coins($user_id, $amount, $description='', $type='gift', $reference_id=0, $expires_days=null) {
        if (!$user_id || $amount <= 0) return false;
        $balance     = novel_get_coin_balance($user_id);
        $new_balance = $balance + $amount;
        global $wpdb;
        $expires_at  = $expires_days ? date('Y-m-d H:i:s', strtotime("+{$expires_days} days")) : null;
        $wpdb->insert($wpdb->prefix.'user_coins',[
            'user_id'=>$user_id,'amount'=>$amount,'balance'=>$new_balance,
            'type'=>$type,'description'=>$description,'reference_id'=>$reference_id,
            'status'=>'active','expires_at'=>$expires_at,'created_at'=>current_time('mysql'),
        ],['%d','%d','%d','%s','%s','%d','%s','%s','%s']);
        update_user_meta($user_id,'coin_balance',$new_balance);
        delete_transient('novel_coins_'.$user_id);
        return true;
    }
}

if (!function_exists('novel_deduct_coins')) {
    function novel_deduct_coins($user_id, $amount, $description='', $type='spend', $reference_id=0) {
        if (!$user_id || $amount <= 0) return false;
        $balance = novel_get_coin_balance($user_id);
        if ($balance < $amount) return false;
        global $wpdb;
        $new_balance = $balance - $amount;
        $wpdb->insert($wpdb->prefix.'user_coins',[
            'user_id'=>$user_id,'amount'=>-$amount,'balance'=>$new_balance,
            'type'=>$type,'description'=>$description,'reference_id'=>$reference_id,
            'status'=>'spent','created_at'=>current_time('mysql'),
        ],['%d','%d','%d','%s','%s','%d','%s','%s']);
        update_user_meta($user_id,'coin_balance',$new_balance);
        delete_transient('novel_coins_'.$user_id);
        return true;
    }
}

// ══════════════════════════════════════════════════════════════════════════════
// ████████████████████  هوک‌های کاربر  ████████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

add_action('user_register', 'novel_on_user_register');
function novel_on_user_register($user_id) {
    update_user_meta($user_id,'email_verified',0);
    update_user_meta($user_id,'coin_balance',0);
    update_user_meta($user_id,'novel_comment_total',0);
    update_user_meta($user_id,'novel_avatar',rand(1,114));
    // توکن تأیید ایمیل
    $token = wp_generate_password(32,false);
    update_user_meta($user_id,'email_verify_token',$token);
    update_user_meta($user_id,'email_verify_expiry',time()+86400);
    // ارسال ایمیل تأیید
    $user = get_userdata($user_id);
    if ($user) {
        $verify_url = add_query_arg('novel_verify_email',$token,home_url());
        novel_send_email($user->user_email,
            'تأیید ایمیل — '.get_bloginfo('name'),
            '<p>سلام '.$user->display_name.'،</p>
             <p>برای تأیید ایمیل روی لینک زیر کلیک کنید:</p>
             <p><a href="'.esc_url($verify_url).'">تأیید ایمیل ✅</a></p>
             <p><small>این لینک ۲۴ ساعت اعتبار دارد.</small></p>',
            false
        );
    }
}

// تأیید ایمیل
add_action('init', 'novel_handle_email_verification');
function novel_handle_email_verification() {
    if (empty($_GET['novel_verify_email'])) return;
    $token = sanitize_text_field($_GET['novel_verify_email']);
    global $wpdb;
    $user = $wpdb->get_row($wpdb->prepare(
        "SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key='email_verify_token' AND meta_value=%s", $token
    ));
    if (!$user) { wp_redirect(home_url('/?verify=invalid')); exit; }
    $expiry = (int)get_user_meta($user->user_id,'email_verify_expiry',true);
    if ($expiry < time()) { wp_redirect(home_url('/?verify=expired')); exit; }
    update_user_meta($user->user_id,'email_verified',1);
    delete_user_meta($user->user_id,'email_verify_token');
    delete_user_meta($user->user_id,'email_verify_expiry');
    // سکه خوش‌آمدگویی
    novel_add_coins($user->user_id,10,'سکه خوش‌آمدگویی','welcome',0,30);
    if (!is_user_logged_in()) {
        wp_set_current_user($user->user_id);
        wp_set_auth_cookie($user->user_id);
    }
    $dashboard = get_option('novel_dashboard_page_id');
    wp_redirect(add_query_arg('email_verified',1,$dashboard ? get_permalink($dashboard) : home_url()));
    exit;
}

// آپدیت آنلاین
add_action('wp_loaded','novel_update_online_status');
function novel_update_online_status() {
    if (is_user_logged_in() && !is_admin() && !wp_doing_ajax()) {
        update_user_meta(get_current_user_id(),'novel_last_active',current_time('timestamp'));
    }
}

// ══════════════════════════════════════════════════════════════════════════════
// ████████████████████  تعمیرات  ██████████████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

add_action('template_redirect','novel_maintenance_redirect');
function novel_maintenance_redirect() {
    if (!novel_is_module_active('maintenance')) return;
    if (!novel_is_maintenance()) return;
    if (current_user_can('manage_options')) return;
    if (is_login()) return;
    $maintenance_file = NOVEL_PATH . '/maintenance.php';
    if (file_exists($maintenance_file)) {
        status_header(503);
        header('Retry-After: 3600');
        include $maintenance_file;
        exit;
    }
}

// ══════════════════════════════════════════════════════════════════════════════
// ████████████████████  SEO و متادیتا  ███████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

add_action('wp_head','novel_output_seo_meta',1);
function novel_output_seo_meta() {
    if (is_singular('novel')) {
        global $post;
        $rating_count = count(get_post_meta($post->ID,'user_ratings',true) ?: []);
        $rating_avg   = (float)get_post_meta($post->ID,'novel_rating',true);
        $schema = ['@context'=>'https://schema.org','@type'=>'Book',
            'name'=>get_the_title(),'inLanguage'=>'fa',
            'url'=>get_permalink(),'image'=>get_the_post_thumbnail_url($post->ID,'large')?: '',
            'author'=>['@type'=>'Person','name'=>get_the_author_meta('display_name',$post->post_author)]];
        if ($rating_count > 0) {
            $schema['aggregateRating'] = ['@type'=>'AggregateRating','ratingValue'=>round($rating_avg,1),
                'ratingCount'=>$rating_count,'bestRating'=>10,'worstRating'=>1];
        }
        echo '<script type="application/ld+json">'.json_encode(array_filter($schema),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES).'</script>'."\n";
        echo '<meta property="og:type" content="book">'."\n";
        echo '<meta property="og:title" content="'.esc_attr(get_the_title()).'">'."\n";
        echo '<meta property="og:url" content="'.esc_url(get_permalink()).'">'."\n";
        if (has_post_thumbnail()) echo '<meta property="og:image" content="'.esc_url(get_the_post_thumbnail_url(null,'novel-banner')).'">'."\n";
        $desc = wp_trim_words(strip_tags($post->post_content),20);
        if ($desc) echo '<meta property="og:description" content="'.esc_attr($desc).'">'."\n";
        echo '<meta property="og:locale" content="fa_IR">'."\n";
    }
    if (is_singular('chapter')) {
        echo '<meta name="robots" content="noindex,nofollow">'."\n";
    }
}

// کنونیکال
add_action('wp_head','novel_canonical',2);
function novel_canonical() {
    if (is_singular() || is_front_page()) {
        echo '<link rel="canonical" href="'.esc_url(get_permalink()).'">'."\n";
    }
}

// ══════════════════════════════════════════════════════════════════════════════
// ████████████████████  فیلترهای دیدگاه  ██████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

add_filter('pre_comment_content','novel_filter_comment_content');
function novel_filter_comment_content($content) {
    $words = array_filter(array_map('trim',explode("\n",get_option('novel_bad_words',''))));
    foreach ($words as $w) {
        $content = preg_replace('/\b'.preg_quote($w,'/').'(?=[^\w]|$)/ui',str_repeat('*',mb_strlen($w)),$content);
    }
    return $content;
}

add_filter('pre_comment_approved','novel_auto_approve_comment',10,2);
function novel_auto_approve_comment($approved,$data) {
    if (!empty($data['user_ID']) && novel_is_email_verified($data['user_ID'])) return 1;
    return $approved;
}

// ══════════════════════════════════════════════════════════════════════════════
// ████████████████████  بهینه‌سازی  ██████████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

// حذف آیتم‌های غیرضروری از هد
remove_action('wp_head','rsd_link');
remove_action('wp_head','wlwmanifest_link');
remove_action('wp_head','wp_generator');
remove_action('wp_head','print_emoji_detection_script',7);
remove_action('wp_print_styles','print_emoji_styles');
remove_action('wp_head','wp_shortlink_wp_head');
remove_action('wp_head','adjacent_posts_rel_link_wp_head');
add_filter('xmlrpc_enabled','__return_false');
add_filter('the_generator','__return_empty_string');
add_filter('embed_oembed_html',fn($h) => '<div class="embed-responsive">'.$h.'</div>');

// Dequeue بلاک‌های Gutenberg
add_action('wp_enqueue_scripts',function(){ wp_dequeue_style('wp-block-library'); },100);

// غیرفعال Gutenberg برای رمان و فصل
add_filter('use_block_editor_for_post_type',function($use,$type){
    return in_array($type,['novel','chapter']) ? false : $use;
},10,2);

// body class
add_filter('body_class',function($classes) {
    $uid = get_current_user_id();
    if ($uid) {
        if (novel_is_email_verified($uid)) $classes[] = 'email-verified';
        if (current_user_can('author'))     $classes[] = 'is-author';
        $theme = get_user_meta($uid,'novel_theme',true) ?: 'light';
        $classes[] = 'theme-'.$theme;
    }
    if (novel_is_maintenance()) $classes[] = 'maintenance-mode';
    return $classes;
});

// ══════════════════════════════════════════════════════════════════════════════
// ████████████████████  کران‌جاب‌ها  ███████████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

add_filter('cron_schedules','novel_cron_schedules');
function novel_cron_schedules($schedules) {
    $schedules['novel_5min']  = ['interval'=>300,   'display'=>'هر ۵ دقیقه'];
    $schedules['novel_15min'] = ['interval'=>900,   'display'=>'هر ۱۵ دقیقه'];
    $schedules['novel_daily'] = ['interval'=>86400, 'display'=>'روزانه رمان'];
    return $schedules;
}

// ثبت کران‌جاب‌ها
if (!wp_next_scheduled('novel_process_email_queue')) {
    wp_schedule_event(time(),'novel_5min','novel_process_email_queue');
}
if (!wp_next_scheduled('novel_update_view_stats')) {
    wp_schedule_event(time(),'hourly','novel_update_view_stats');
}
if (!wp_next_scheduled('novel_expire_coins')) {
    wp_schedule_event(time(),'twicedaily','novel_expire_coins');
}
if (!wp_next_scheduled('novel_daily_highlight')) {
    wp_schedule_event(strtotime('today midnight'),'novel_daily','novel_daily_highlight');
}
if (!wp_next_scheduled('novel_cleanup_old_views')) {
    wp_schedule_event(time(),'weekly','novel_cleanup_old_views');
}

// ══════════════════════════════════════════════════════════════════════════════
// ████████████████████  CSS متغیرهای رنگ سفارشی  █████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

add_action('wp_head','novel_inject_custom_styles',99);
function novel_inject_custom_styles() {
    $primary   = sanitize_hex_color(get_option('novel_primary_color','#7c3aed')) ?: '#7c3aed';
    $secondary = sanitize_hex_color(get_option('novel_secondary_color','#4f46e5')) ?: '#4f46e5';
    $favicon   = get_option('novel_favicon_url','');
    echo "<style id=\"novel-theme-vars\">:root{--novel-primary:{$primary};--novel-secondary:{$secondary};--novel-gradient:linear-gradient(135deg,{$primary},{$secondary});}</style>\n";
    $custom_css = get_option('novel_custom_css','');
    if ($custom_css) echo "<style id=\"novel-custom-css\">".wp_strip_all_tags($custom_css)."</style>\n";
    if ($favicon) echo '<link rel="icon" href="'.esc_url($favicon).'">'."\n";
}

add_action('wp_footer','novel_inject_custom_js',99);
function novel_inject_custom_js() {
    $js = get_option('novel_custom_js','');
    if ($js) echo '<script id="novel-custom-js">'.wp_strip_all_tags($js).'</script>'."\n";
}

// ══════════════════════════════════════════════════════════════════════════════
// ████████████████████  ریست‌لینک  ███████████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

add_action('after_switch_theme','novel_flush_rewrite_rules');
function novel_flush_rewrite_rules() {
    novel_register_post_types();
    novel_register_taxonomies();
    flush_rewrite_rules();
}
