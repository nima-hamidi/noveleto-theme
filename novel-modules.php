<?php
/**
 * Novel Theme - Modules
 * تمام ماژول‌های سیستم
 *
 * @version 2.0.0
 * @package Novel_Theme
 */

if (!defined('ABSPATH')) exit;

// ══════════════════════════════════════════════════════════════════════════════
// ██████████████████  بخش AUTH — سیستم کاربری  ████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

/**
 * ثبت‌نام AJAX
 */
add_action('wp_ajax_nopriv_novel_register', 'novel_ajax_register');
function novel_ajax_register() {
    if (!check_ajax_referer('novel_nonce', 'nonce', false)) {
        wp_send_json_error(['message' => 'درخواست نامعتبر است.']);
    }

    // Anti-bot: حداقل ۳ ثانیه
    $form_start = absint($_POST['form_start'] ?? 0);
    if ($form_start && (time() - $form_start) < 3) {
        wp_send_json_error(['message' => 'درخواست خیلی سریع ارسال شد.']);
    }

    // Honeypot
    if (!empty($_POST['website'])) {
        wp_send_json_error(['message' => 'خطا در ارسال فرم.']);
    }

    // Rate limit: ۳ ثبت‌نام / ساعت / IP
    $ip        = sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? '');
    $rate_key  = 'novel_reg_rate_' . md5($ip);
    $attempts  = (int) get_transient($rate_key);
    if ($attempts >= 3) {
        wp_send_json_error(['message' => 'تعداد تلاش‌های مجاز تمام شد. یک ساعت دیگر امتحان کنید.']);
    }

    $display_name = sanitize_text_field($_POST['display_name'] ?? '');
    $email        = sanitize_email($_POST['email'] ?? '');
    $password     = $_POST['password'] ?? '';

    // اعتبارسنجی نام
    if (mb_strlen($display_name) < 3 || mb_strlen($display_name) > 20) {
        wp_send_json_error(['field' => 'display_name', 'message' => 'نام نمایشی باید ۳ تا ۲۰ کاراکتر باشد.']);
    }
    if (!preg_match('/^[\x{0600}-\x{06FF}\s\x{200C}a-zA-Z0-9_]+$/u', $display_name)) {
        wp_send_json_error(['field' => 'display_name', 'message' => 'نام نمایشی فقط شامل فارسی، انگلیسی، اعداد و _ باشد.']);
    }
    if (get_user_by('display_name', $display_name)) {
        wp_send_json_error(['field' => 'display_name', 'message' => 'این نام قبلاً گرفته شده است.']);
    }

    // اعتبارسنجی ایمیل
    if (!is_email($email)) {
        wp_send_json_error(['field' => 'email', 'message' => 'ایمیل نامعتبر است.']);
    }
    if (email_exists($email)) {
        wp_send_json_error(['field' => 'email', 'message' => 'این ایمیل قبلاً ثبت شده است.']);
    }

    // اعتبارسنجی رمز عبور
    if (strlen($password) < 8) {
        wp_send_json_error(['field' => 'password', 'message' => 'رمز عبور حداقل ۸ کاراکتر باشد.']);
    }
    if (!preg_match('/[0-9]/', $password)) {
        wp_send_json_error(['field' => 'password', 'message' => 'رمز عبور باید حداقل یک عدد داشته باشد.']);
    }

    // ساخت نام کاربری از ایمیل
    $username = sanitize_user(strstr($email, '@', true) . '_' . wp_generate_password(4, false));
    while (username_exists($username)) {
        $username = sanitize_user(strstr($email, '@', true) . '_' . wp_generate_password(4, false));
    }

    $user_id = wp_insert_user([
        'user_login'   => $username,
        'user_email'   => $email,
        'user_pass'    => $password,
        'display_name' => $display_name,
        'role'         => 'subscriber',
    ]);

    if (is_wp_error($user_id)) {
        wp_send_json_error(['message' => $user_id->get_error_message()]);
    }

    // متادیتای کاربر
    update_user_meta($user_id, 'email_verified', 0);
    update_user_meta($user_id, 'coin_balance', 0);
    update_user_meta($user_id, 'novel_comment_total', 0);
    update_user_meta($user_id, 'novel_avatar', rand(1, 114));

    // توکن تأیید
    $token  = wp_generate_password(32, false);
    $expiry = time() + 86400;
    update_user_meta($user_id, 'email_verify_token', $token);
    update_user_meta($user_id, 'email_verify_expiry', $expiry);

    // ارسال ایمیل تأیید
    $verify_url = home_url('/?novel_verify_email=' . $token);
    $subject    = 'تأیید ایمیل — ' . get_bloginfo('name');
    $body       = novel_email_verify_template($display_name, $verify_url);
    novel_send_email($email, $subject, $body, true);

    // Rate limit آپدیت
    set_transient($rate_key, $attempts + 1, HOUR_IN_SECONDS);

    // اعلان خوش‌آمدگویی
    novel_send_notification($user_id, 'system', '🎉 خوش آمدید!', 'حساب شما با موفقیت ایجاد شد. ایمیل تأیید ارسال شد.');

    wp_send_json_success(['message' => 'ثبت‌نام موفق! لینک تأیید به ایمیل شما ارسال شد.']);
}

/**
 * ورود AJAX
 */
add_action('wp_ajax_nopriv_novel_login', 'novel_ajax_login');
function novel_ajax_login() {
    if (!check_ajax_referer('novel_nonce', 'nonce', false)) {
        wp_send_json_error(['message' => 'درخواست نامعتبر است.']);
    }

    // Honeypot
    if (!empty($_POST['website'])) {
        wp_send_json_error(['message' => 'خطا در ارسال فرم.']);
    }

    // Rate limit: ۵ تلاش / ۱۵ دقیقه / IP
    $ip       = sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? '');
    $rate_key = 'novel_login_attempts_' . md5($ip);
    $attempts = (int) get_transient($rate_key);
    if ($attempts >= 5) {
        $remaining = (int) ceil(get_transient($rate_key . '_expiry') / 60);
        wp_send_json_error(['message' => 'تعداد تلاش‌های مجاز تمام شد. ۱۵ دقیقه صبر کنید.', 'wait' => 900]);
    }

    $login    = sanitize_text_field($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = !empty($_POST['remember']);

    if (empty($login) || empty($password)) {
        wp_send_json_error(['message' => 'ایمیل/نام کاربری و رمز عبور الزامی است.']);
    }

    // پیدا کردن کاربر (ایمیل یا username)
    $user = is_email($login) ? get_user_by('email', $login) : get_user_by('login', $login);

    if (!$user || !wp_check_password($password, $user->user_pass, $user->ID)) {
        set_transient($rate_key, $attempts + 1, 15 * MINUTE_IN_SECONDS);
        wp_send_json_error(['message' => 'ایمیل یا رمز عبور اشتباه است.']);
    }

    // بررسی مسدودی
    if (get_user_meta($user->ID, 'novel_banned', true)) {
        wp_send_json_error(['message' => 'حساب شما مسدود شده است. با پشتیبانی تماس بگیرید.']);
    }

    // ورود
    wp_set_current_user($user->ID);
    wp_set_auth_cookie($user->ID, $remember);

    // پاک کردن rate limit
    delete_transient($rate_key);

    // redirect
    $redirect = sanitize_url($_POST['redirect_to'] ?? '');
    $dashboard_id = get_option('novel_dashboard_page_id');
    if (!$redirect && $dashboard_id) {
        $redirect = get_permalink($dashboard_id);
    }
    if (!$redirect) $redirect = home_url();

    wp_send_json_success(['message' => 'ورود موفق!', 'redirect' => $redirect]);
}

/**
 * بررسی یکتایی نام نمایشی — AJAX
 */
add_action('wp_ajax_nopriv_novel_check_display_name', 'novel_check_display_name');
add_action('wp_ajax_novel_check_display_name', 'novel_check_display_name');
function novel_check_display_name() {
    check_ajax_referer('novel_nonce', 'nonce');
    $name = sanitize_text_field($_POST['name'] ?? '');
    if (mb_strlen($name) < 3) {
        wp_send_json_error(['message' => 'حداقل ۳ کاراکتر وارد کنید.']);
    }
    $exists = get_users(['search' => $name, 'search_columns' => ['display_name'], 'number' => 1]);
    if (!empty($exists)) {
        wp_send_json_error(['message' => 'این نام قبلاً گرفته شده است.']);
    }
    wp_send_json_success(['message' => 'نام در دسترس است ✅']);
}

/**
 * ارسال مجدد ایمیل تأیید — AJAX
 */
add_action('wp_ajax_novel_resend_verification', 'novel_resend_verification');
function novel_resend_verification() {
    check_ajax_referer('novel_nonce', 'nonce');
    $user_id  = get_current_user_id();
    if (!$user_id) wp_send_json_error(['message' => 'لطفاً وارد شوید.']);

    $cooldown_key = 'novel_resend_verify_' . $user_id;
    if (get_transient($cooldown_key)) {
        wp_send_json_error(['message' => 'لطفاً ۲ دقیقه صبر کنید.']);
    }

    $token  = wp_generate_password(32, false);
    $expiry = time() + 86400;
    update_user_meta($user_id, 'email_verify_token', $token);
    update_user_meta($user_id, 'email_verify_expiry', $expiry);

    $user       = get_userdata($user_id);
    $verify_url = home_url('/?novel_verify_email=' . $token);
    $body       = novel_email_verify_template($user->display_name, $verify_url);
    novel_send_email($user->user_email, 'تأیید ایمیل — ' . get_bloginfo('name'), $body, true);

    set_transient($cooldown_key, 1, 2 * MINUTE_IN_SECONDS);
    wp_send_json_success(['message' => 'لینک جدید ارسال شد. صندوق ایمیل و پوشه spam را بررسی کنید.']);
}

/**
 * قالب ایمیل تأیید
 */
function novel_email_verify_template($name, $verify_url) {
    $site = get_bloginfo('name');
    return "<!DOCTYPE html><html dir='rtl' lang='fa'><head><meta charset='UTF-8'>
    <style>body{font-family:Tahoma,sans-serif;background:#f4f4f4;margin:0;padding:20px;direction:rtl}
    .wrap{max-width:600px;margin:0 auto;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,.1)}
    .header{background:linear-gradient(135deg,#7c3aed,#4f46e5);padding:40px;text-align:center;color:#fff}
    .body{padding:40px}.btn{display:inline-block;background:linear-gradient(135deg,#7c3aed,#4f46e5);color:#fff;
    padding:15px 40px;border-radius:30px;text-decoration:none;font-size:16px;font-weight:bold;margin:20px 0}
    .footer{background:#f8f8f8;padding:20px;text-align:center;color:#888;font-size:13px}
    </style></head><body>
    <div class='wrap'><div class='header'><h1>🔐 تأیید ایمیل</h1><p>{$site}</p></div>
    <div class='body'><p>سلام <strong>" . esc_html($name) . "</strong> عزیز!</p>
    <p>برای فعال‌سازی حساب کاربری خود روی دکمه زیر کلیک کنید:</p>
    <div style='text-align:center'><a href='" . esc_url($verify_url) . "' class='btn'>✅ تأیید ایمیل</a></div>
    <p style='color:#888;font-size:13px'>⏰ این لینک ۲۴ ساعت اعتبار دارد.<br>اگر این درخواست را نداده‌اید، این ایمیل را نادیده بگیرید.</p></div>
    <div class='footer'>© {$site} — با ❤ برای خوانندگان فارسی‌زبان</div></div></body></html>";
}

/**
 * ذخیره پروفایل کاربر — AJAX
 */
add_action('wp_ajax_novel_save_profile', 'novel_save_profile');
function novel_save_profile() {
    check_ajax_referer('novel_nonce', 'nonce');
    $user_id = get_current_user_id();
    if (!$user_id) wp_send_json_error(['message' => 'لطفاً وارد شوید.']);

    $display_name = sanitize_text_field($_POST['display_name'] ?? '');
    $bio          = sanitize_textarea_field(mb_substr($_POST['bio'] ?? '', 0, 200));
    $telegram     = sanitize_url($_POST['telegram'] ?? '');
    $instagram    = sanitize_url($_POST['instagram'] ?? '');

    // اعتبارسنجی نام
    if (mb_strlen($display_name) >= 3 && mb_strlen($display_name) <= 20) {
        $existing = get_users(['search' => $display_name, 'search_columns' => ['display_name'], 'exclude' => [$user_id], 'number' => 1]);
        if (empty($existing)) {
            wp_update_user(['ID' => $user_id, 'display_name' => $display_name]);
        }
    }

    update_user_meta($user_id, 'description', $bio);
    if ($telegram && strpos($telegram, 'https://t.me/') === 0)        update_user_meta($user_id, 'novel_telegram', $telegram);
    if ($instagram && strpos($instagram, 'https://instagram.com/') === 0) update_user_meta($user_id, 'novel_instagram', $instagram);

    // تنظیمات حریم خصوصی
    $privacy = [
        'show_online'  => !empty($_POST['show_online']),
        'show_library' => !empty($_POST['show_library']),
        'show_stats'   => !empty($_POST['show_stats']),
    ];
    update_user_meta($user_id, 'novel_privacy', $privacy);

    // تنظیمات اعلان
    $notif = [
        'comment_reply' => !empty($_POST['notif_reply']),
        'comment_like'  => !empty($_POST['notif_like']),
        'mention'       => !empty($_POST['notif_mention']),
        'new_chapter'   => !empty($_POST['notif_chapter']),
        'quiz_started'  => !empty($_POST['notif_quiz']),
        'email_comment_reply' => !empty($_POST['email_reply']),
    ];
    update_user_meta($user_id, 'novel_notification_prefs', $notif);

    wp_send_json_success(['message' => 'تغییرات ذخیره شد ✅']);
}

/**
 * تغییر آواتار — AJAX
 */
add_action('wp_ajax_novel_change_avatar', 'novel_change_avatar');
function novel_change_avatar() {
    check_ajax_referer('novel_nonce', 'nonce');
    $user_id    = get_current_user_id();
    $avatar_num = absint($_POST['avatar_id'] ?? 0);

    if (!$user_id) wp_send_json_error(['message' => 'لطفاً وارد شوید.']);
    if ($avatar_num < 1 || $avatar_num > 114) wp_send_json_error(['message' => 'آواتار نامعتبر است.']);

    update_user_meta($user_id, 'novel_avatar', $avatar_num);
    wp_send_json_success(['avatar_url' => novel_get_avatar($user_id)]);
}

/**
 * حذف حساب کاربری — AJAX
 */
add_action('wp_ajax_novel_delete_account', 'novel_delete_account');
function novel_delete_account() {
    check_ajax_referer('novel_nonce', 'nonce');
    $user_id  = get_current_user_id();
    if (!$user_id) wp_send_json_error(['message' => 'لطفاً وارد شوید.']);

    $password = $_POST['password'] ?? '';
    $user     = get_userdata($user_id);
    if (!wp_check_password($password, $user->user_pass, $user_id)) {
        wp_send_json_error(['message' => 'رمز عبور اشتباه است.']);
    }

    global $wpdb;

    // دیدگاه‌ها: 익명 نگه داشته شوند
    $wpdb->update($wpdb->comments, ['comment_author' => 'کاربر حذف‌شده', 'comment_author_email' => '', 'user_id' => 0], ['user_id' => $user_id]);

    // رمان‌های نویسنده → draft
    $wpdb->update($wpdb->posts, ['post_status' => 'draft'], ['post_author' => $user_id, 'post_type' => 'novel']);

    // حذف از جداول سفارشی
    foreach (['user_library', 'reading_history', 'novel_follows', 'user_follows', 'user_coins', 'chapter_purchases', 'user_achievements', 'notifications'] as $table) {
        $wpdb->delete($wpdb->prefix . $table, ['user_id' => $user_id]);
    }

    // ارسال ایمیل تأیید حذف
    $body = "<p>حساب کاربری شما در " . get_bloginfo('name') . " با موفقیت حذف شد.</p>";
    novel_send_email($user->user_email, 'حذف حساب کاربری', $body, true);

    wp_logout();
    require_once ABSPATH . 'wp-admin/includes/user.php';
    wp_delete_user($user_id);

    wp_send_json_success(['redirect' => home_url()]);
}

// ══════════════════════════════════════════════════════════════════════════════
// ██████████████████  بخش COMMENTS — دیدگاه‌های پیشرفته  ████████████████████
// ══════════════════════════════════════════════════════════════════════════════

/**
 * Walker سفارشی دیدگاه‌ها
 */
class Novel_Comment_Walker extends Walker_Comment {

    protected function output_comment($comment, $depth, $args) {
        $GLOBALS['comment'] = $comment;
        $this->html5_comment($comment, $depth, $args);
    }

    protected function html5_comment($comment, $depth, $args) {
        $user_id   = (int) $comment->user_id;
        $badges    = $user_id ? novel_get_user_badge($user_id) : [];
        $is_pinned = get_comment_meta($comment->comment_ID, 'is_pinned', true);
        $is_spoiler= get_comment_meta($comment->comment_ID, 'is_spoiler', true);
        $type      = get_comment_meta($comment->comment_ID, 'comment_type', true) ?: 'comment';
        $likes     = (int) get_comment_meta($comment->comment_ID, 'likes_count', true);
        $dislikes  = (int) get_comment_meta($comment->comment_ID, 'dislikes_count', true);
        $replies   = (int) get_comment_meta($comment->comment_ID, 'reply_count', true);
        $edited    = get_comment_meta($comment->comment_ID, 'last_edited', true);
        $reply_to  = get_comment_meta($comment->comment_ID, 'reply_to_user', true);
        $reply_txt = get_comment_meta($comment->comment_ID, 'reply_to_text', true);

        // بررسی نویسنده رمان
        global $post;
        $is_novel_author = ($post && $user_id === (int)$post->post_author);

        // ری‌اکشن‌ها
        global $wpdb;
        $reactions = [];
        if (novel_is_module_active('reactions')) {
            $rows = $wpdb->get_results($wpdb->prepare(
                "SELECT reaction, COUNT(*) as cnt FROM {$wpdb->prefix}comment_reactions
                 WHERE comment_id=%d GROUP BY reaction",
                $comment->comment_ID
            ));
            foreach ($rows as $r) $reactions[$r->reaction] = (int)$r->cnt;
        }

        $reaction_icons = ['love'=>'😍','shocked'=>'🤯','sad'=>'😢','angry'=>'😡','fire'=>'🔥'];

        // بررسی وضعیت لایک کاربر فعلی
        $current_user_id = get_current_user_id();
        $my_vote = 0;
        if ($current_user_id) {
            $my_vote = (int)$wpdb->get_var($wpdb->prepare(
                "SELECT vote FROM {$wpdb->prefix}comment_votes WHERE comment_id=%d AND user_id=%d",
                $comment->comment_ID, $current_user_id
            ));
        }

        $comment_class = 'novel-comment';
        if ($is_pinned) $comment_class .= ' is-pinned';
        if ($type !== 'comment') $comment_class .= ' type-' . esc_attr($type);

        $edit_deadline = $edited ? 0 : (strtotime($comment->comment_date_gmt) + (int)get_option('novel_comment_edit_minutes', 15) * 60);
        $can_edit      = ($user_id && $user_id === $current_user_id && !$edited && time() < $edit_deadline);
        ?>
        <li id="comment-<?php echo $comment->comment_ID; ?>" class="<?php echo $comment_class; ?>" data-id="<?php echo $comment->comment_ID; ?>" data-depth="<?php echo (int)$depth; ?>">
            <article class="comment-body">

                <?php if ($is_pinned): ?>
                <div class="pin-label">📌 پین شده</div>
                <?php endif; ?>

                <header class="comment-header">
                    <div class="comment-author-wrap">
                        <div class="comment-avatar-wrap">
                            <img src="<?php echo esc_url(novel_get_avatar($user_id, 40)); ?>"
                                 alt="<?php echo esc_attr($comment->comment_author); ?>"
                                 width="40" height="40"
                                 class="comment-avatar"
                                 loading="lazy"
                                 data-user-id="<?php echo $user_id; ?>">
                            <?php if ($user_id): ?>
                            <?php $last_active = get_user_meta($user_id, 'novel_last_active', true);
                                  if ($last_active && (current_time('timestamp') - $last_active) < 300): ?>
                            <span class="online-dot"></span>
                            <?php endif; ?>
                            <?php endif; ?>
                        </div>
                        <div class="comment-author-info">
                            <span class="comment-author-name">
                                <?php if ($user_id): ?>
                                <a href="<?php echo esc_url(get_author_posts_url($user_id)); ?>"><?php echo esc_html($comment->comment_author); ?></a>
                                <?php else: echo esc_html($comment->comment_author); endif; ?>
                                <?php foreach ($badges as $badge): ?>
                                <span class="badge <?php echo esc_attr($badge['class']); ?>"><?php echo esc_html($badge['label']); ?></span>
                                <?php endforeach; ?>
                                <?php if ($is_novel_author): ?>
                                <span class="badge badge-novel-author">✍️ نویسنده</span>
                                <?php endif; ?>
                            </span>
                            <span class="comment-date">
                                <time datetime="<?php echo $comment->comment_date_gmt; ?>" title="<?php echo novel_jalali_date('Y/m/d H:i', strtotime($comment->comment_date)); ?>">
                                    <?php echo novel_time_ago($comment->comment_date); ?>
                                </time>
                                <?php if ($edited): ?><span class="edited-label">(ویرایش‌شده)</span><?php endif; ?>
                            </span>
                        </div>
                    </div>
                </header>

                <div class="comment-content-wrap">
                    <?php if ($reply_to && $reply_txt): ?>
                    <div class="comment-reference" data-target="<?php echo esc_attr($comment->comment_parent); ?>">
                        <span class="ref-arrow">↩️</span>
                        <strong><?php echo esc_html($reply_to); ?>:</strong>
                        «<?php echo esc_html(mb_substr(strip_tags($reply_txt), 0, 60)); ?>...»
                    </div>
                    <?php endif; ?>

                    <?php if ($is_spoiler): ?>
                    <div class="spoiler-box" data-comment-id="<?php echo $comment->comment_ID; ?>">
                        <div class="spoiler-overlay">
                            <span class="spoiler-icon">⚠️</span>
                            <p>اسپویلر!</p>
                            <button class="btn-show-spoiler" type="button">🔓 نمایش محتوا</button>
                        </div>
                        <div class="spoiler-content blurred">
                            <?php echo wp_kses_post(novel_process_mentions(wpautop($comment->comment_content))); ?>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="comment-content">
                        <?php if ($type === 'theory'): ?><span class="theory-badge">🧠 تئوری</span><?php endif; ?>
                        <?php echo wp_kses_post(novel_process_mentions(wpautop($comment->comment_content))); ?>
                    </div>
                    <?php endif; ?>

                    <?php if (in_array($type, ['review','voice'])): ?>
                    <?php $rating = (int)get_comment_meta($comment->comment_ID, 'comment_rating', true); ?>
                    <div class="comment-rating">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                        <span class="star <?php echo $i <= $rating ? 'filled' : ''; ?>">★</span>
                        <?php endfor; ?>
                    </div>
                    <?php endif; ?>
                </div>

                <?php if (novel_is_module_active('reactions') && !empty($reactions)): ?>
                <div class="comment-reactions">
                    <?php foreach ($reaction_icons as $key => $icon): ?>
                    <?php if (!empty($reactions[$key])): ?>
                    <button class="reaction-btn" data-comment="<?php echo $comment->comment_ID; ?>" data-reaction="<?php echo $key; ?>">
                        <?php echo $icon; ?><span><?php echo novel_format_number($reactions[$key]); ?></span>
                    </button>
                    <?php endif; ?>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <footer class="comment-footer">
                    <div class="comment-actions">
                        <button class="btn-vote <?php echo $my_vote === 1 ? 'active' : ''; ?>"
                                data-comment="<?php echo $comment->comment_ID; ?>" data-vote="1" title="لایک">
                            👍 <span class="likes-count"><?php echo novel_format_number($likes); ?></span>
                        </button>
                        <button class="btn-vote <?php echo $my_vote === -1 ? 'active' : ''; ?>"
                                data-comment="<?php echo $comment->comment_ID; ?>" data-vote="-1" title="دیسلایک">
                            👎 <span class="dislikes-count"><?php echo novel_format_number($dislikes); ?></span>
                        </button>

                        <?php if (is_user_logged_in() && novel_is_email_verified(get_current_user_id())): ?>
                        <button class="btn-react" data-comment="<?php echo $comment->comment_ID; ?>" title="ری‌اکشن">
                            😊+
                        </button>
                        <button class="btn-reply" data-comment="<?php echo $comment->comment_ID; ?>"
                                data-author="<?php echo esc_attr($comment->comment_author); ?>"
                                data-text="<?php echo esc_attr(mb_substr(strip_tags($comment->comment_content), 0, 60)); ?>">
                            💬 پاسخ
                        </button>
                        <?php endif; ?>

                        <?php if ($can_edit): ?>
                        <button class="btn-edit" data-comment="<?php echo $comment->comment_ID; ?>" data-deadline="<?php echo $edit_deadline; ?>">
                            ✏️ ویرایش
                        </button>
                        <?php endif; ?>

                        <?php if (current_user_can('moderate_comments') || ($post && $current_user_id === (int)$post->post_author)): ?>
                        <button class="btn-pin <?php echo $is_pinned ? 'pinned' : ''; ?>"
                                data-comment="<?php echo $comment->comment_ID; ?>"
                                data-post="<?php echo $comment->comment_post_ID; ?>">
                            📌 <?php echo $is_pinned ? 'آنپین' : 'پین'; ?>
                        </button>
                        <?php endif; ?>

                        <?php if (is_user_logged_in()): ?>
                        <button class="btn-report" data-comment="<?php echo $comment->comment_ID; ?>">🚩</button>
                        <?php endif; ?>

                        <?php if ($type === 'review' && is_user_logged_in()): ?>
                        <?php
                            $my_helpful = $current_user_id ? (int)$wpdb->get_var($wpdb->prepare(
                                "SELECT helpful FROM {$wpdb->prefix}review_helpfulness WHERE review_id=%d AND user_id=%d",
                                $comment->comment_ID, $current_user_id
                            )) : -1;
                            $helpful_yes = (int)get_comment_meta($comment->comment_ID, 'helpful_yes', true);
                            $helpful_no  = (int)get_comment_meta($comment->comment_ID, 'helpful_no', true);
                        ?>
                        <div class="helpful-wrap">
                            <span>این نقد مفید بود؟</span>
                            <button class="btn-helpful <?php echo $my_helpful === 1 ? 'active' : ''; ?>" data-review="<?php echo $comment->comment_ID; ?>" data-val="1">
                                👍 بله (<?php echo $helpful_yes; ?>)
                            </button>
                            <button class="btn-helpful <?php echo $my_helpful === 0 ? 'active' : ''; ?>" data-review="<?php echo $comment->comment_ID; ?>" data-val="0">
                                👎 خیر (<?php echo $helpful_no; ?>)
                            </button>
                        </div>
                        <?php endif; ?>
                    </div>

                    <?php if ($replies > 0): ?>
                    <button class="btn-show-replies" data-comment="<?php echo $comment->comment_ID; ?>">
                        <?php echo novel_to_persian($replies); ?> پاسخ 💬
                    </button>
                    <?php endif; ?>
                </footer>

                <div class="reply-form-wrap" id="reply-form-<?php echo $comment->comment_ID; ?>" style="display:none"></div>
                <div class="edit-form-wrap" id="edit-form-<?php echo $comment->comment_ID; ?>" style="display:none">
                    <textarea class="edit-textarea"><?php echo esc_textarea($comment->comment_content); ?></textarea>
                    <button class="btn-save-edit" data-comment="<?php echo $comment->comment_ID; ?>">💾 ذخیره</button>
                    <button class="btn-cancel-edit">❌ انصراف</button>
                </div>
                <div class="replies-wrap" id="replies-<?php echo $comment->comment_ID; ?>"></div>

            </article>
        </li>
        <?php
    }
}

/**
 * پردازش منشن‌ها در محتوای دیدگاه
 */
function novel_process_mentions($content) {
    return preg_replace_callback('/@([\w\x{0600}-\x{06FF}\x{200C}]+)/u', function($matches) {
        $username = $matches[1];
        $user     = get_user_by('display_name', $username);
        if (!$user) $user = get_user_by('login', $username);
        if ($user) {
            return '<a href="' . esc_url(get_author_posts_url($user->ID)) . '" class="mention">@' . esc_html($username) . '</a>';
        }
        return '@' . esc_html($username);
    }, $content);
}

/**
 * ارسال دیدگاه — AJAX
 */
add_action('wp_ajax_novel_post_comment', 'novel_ajax_post_comment');
function novel_ajax_post_comment() {
    if (!check_ajax_referer('novel_nonce', 'nonce', false)) {
        wp_send_json_error(['message' => 'درخواست نامعتبر است.']);
    }

    $user_id = get_current_user_id();
    if (!$user_id) wp_send_json_error(['message' => 'برای ارسال دیدگاه وارد شوید.']);
    if (!novel_is_email_verified($user_id)) wp_send_json_error(['message' => 'ابتدا ایمیل خود را تأیید کنید.']);

    // Rate limit
    $rate_key = 'novel_comment_rate_' . $user_id;
    $rate     = get_transient($rate_key);
    if ($rate && $rate['count'] >= 20) wp_send_json_error(['message' => 'سقف ارسال ساعتی تمام شد.']);
    if ($rate && (time() - $rate['last']) < 30) {
        $wait = 30 - (time() - $rate['last']);
        wp_send_json_error(['message' => "لطفاً {$wait} ثانیه صبر کنید.", 'wait' => $wait]);
    }

    // Honeypot
    if (!empty($_POST['url'])) wp_send_json_error(['message' => 'خطا.']);

    $post_id    = absint($_POST['post_id'] ?? 0);
    $parent_id  = absint($_POST['parent_id'] ?? 0);
    $type       = sanitize_text_field($_POST['comment_type'] ?? 'comment');
    $content    = sanitize_textarea_field($_POST['content'] ?? '');
    $is_spoiler = !empty($_POST['is_spoiler']) ? 1 : 0;
    $rating     = absint($_POST['rating'] ?? 0);

    if (!get_post($post_id)) wp_send_json_error(['message' => 'پست یافت نشد.']);

    // حداقل/حداکثر
    $min_chars = (int)get_option('novel_comment_min_chars', 10);
    $max_chars = (int)get_option('novel_comment_max_chars', 1000);
    $min_review = (int)get_option('novel_review_min_words', 200);
    $min_theory = (int)get_option('novel_theory_min_words', 250);

    $len = mb_strlen($content);
    if ($type === 'comment' || $type === 'theory') {
        if ($len < $min_chars) wp_send_json_error(['message' => "دیدگاه حداقل {$min_chars} کاراکتر باشد."]);
        if ($len > $max_chars) wp_send_json_error(['message' => "دیدگاه حداکثر {$max_chars} کاراکتر باشد."]);
        if ($type === 'theory') {
            $words = count(preg_split('/\s+/', trim($content)));
            if ($words < $min_theory) wp_send_json_error(['message' => "تئوری حداقل {$min_theory} کلمه باشد."]);
        }
    } elseif ($type === 'review') {
        $words = count(preg_split('/\s+/', trim($content)));
        if ($words < $min_review) wp_send_json_error(['message' => "نقد حداقل {$min_review} کلمه باشد."]);
        if ($rating < 1 || $rating > 5) wp_send_json_error(['message' => 'لطفاً امتیاز بدهید.']);
    } elseif ($type === 'voice') {
        $max_voice = (int)get_option('novel_voice_max_chars', 100);
        if ($len > $max_voice) wp_send_json_error(['message' => "یک‌خطی حداکثر {$max_voice} کاراکتر باشد."]);
        if ($rating < 1 || $rating > 5) wp_send_json_error(['message' => 'لطفاً امتیاز بدهید.']);

        // هر کاربر ۱ یک‌خطی / رمان
        $existing_voice = get_comments([
            'post_id'    => $post_id,
            'user_id'    => $user_id,
            'meta_key'   => 'comment_type',
            'meta_value' => 'voice',
            'count'      => true,
        ]);
        if ($existing_voice > 0) wp_send_json_error(['message' => 'قبلاً یک‌خطی ارسال کرده‌اید. ویرایش کنید.']);
    }

    // بررسی تکراری
    $hash = md5($content . $user_id . $post_id);
    if (get_transient('novel_comment_hash_' . $hash)) wp_send_json_error(['message' => 'این دیدگاه قبلاً ارسال شده است.']);

    // بررسی لینک‌های زیاد
    $link_count = preg_match_all('/https?:\/\//i', $content);
    if ($link_count > 2) wp_send_json_error(['message' => 'حداکثر ۲ لینک مجاز است.']);

    // ارسال دیدگاه
    $user   = get_userdata($user_id);
    $data   = [
        'comment_post_ID'      => $post_id,
        'comment_content'      => $content,
        'comment_parent'       => $parent_id,
        'user_id'              => $user_id,
        'comment_author'       => $user->display_name,
        'comment_author_email' => $user->user_email,
        'comment_author_url'   => '',
        'comment_approved'     => 1,
    ];

    $comment_id = wp_insert_comment($data);
    if (!$comment_id) wp_send_json_error(['message' => 'خطا در ارسال دیدگاه.']);

    // متادیتا
    add_comment_meta($comment_id, 'comment_type', $type);
    add_comment_meta($comment_id, 'is_spoiler', $is_spoiler);
    if ($rating) add_comment_meta($comment_id, 'comment_rating', $rating);
    add_comment_meta($comment_id, 'likes_count', 0);
    add_comment_meta($comment_id, 'dislikes_count', 0);
    add_comment_meta($comment_id, 'reply_count', 0);

    // اطلاعات پاسخ به
    if ($parent_id) {
        $parent = get_comment($parent_id);
        if ($parent) {
            add_comment_meta($comment_id, 'reply_to_user', $parent->comment_author);
            add_comment_meta($comment_id, 'reply_to_text', mb_substr(strip_tags($parent->comment_content), 0, 60));
            // آپدیت شمارنده پاسخ والد
            update_comment_meta($parent->comment_ID, 'reply_count', (int)get_comment_meta($parent->comment_ID, 'reply_count', true) + 1);

            // اعلان به صاحب دیدگاه والد
            if ($parent->user_id && $parent->user_id != $user_id) {
                $post = get_post($post_id);
                novel_send_notification(
                    $parent->user_id,
                    'comment_reply',
                    "💬 {$user->display_name} پاسخ داد",
                    mb_substr($content, 0, 100),
                    get_comment_link($comment_id)
                );
            }
        }
    }

    // پردازش منشن‌ها
    preg_match_all('/@([\w\x{0600}-\x{06FF}\x{200C}]+)/u', $content, $mentions);
    if (!empty($mentions[1])) {
        foreach ($mentions[1] as $mentioned) {
            $mentioned_user = get_user_by('display_name', $mentioned) ?: get_user_by('login', $mentioned);
            if ($mentioned_user && $mentioned_user->ID !== $user_id) {
                novel_send_notification(
                    $mentioned_user->ID,
                    'mention',
                    "👤 {$user->display_name} شما را منشن کرد",
                    mb_substr($content, 0, 100),
                    get_comment_link($comment_id)
                );
            }
        }
    }

    // آپدیت شمارنده دیدگاه کاربر
    $current_total = (int)get_user_meta($user_id, 'novel_comment_total', true);
    update_user_meta($user_id, 'novel_comment_total', $current_total + 1);

    // بررسی دستاوردها
    novel_check_comment_achievements($user_id, $current_total + 1);

    // Rate limit آپدیت
    set_transient($rate_key, ['count' => ($rate['count'] ?? 0) + 1, 'last' => time()], HOUR_IN_SECONDS);
    set_transient('novel_comment_hash_' . $hash, 1, 5 * MINUTE_IN_SECONDS);

    // invalidate cache
    delete_transient('novel_comment_count_' . $post_id);

    // بازگردانی HTML دیدگاه
    ob_start();
    $walker = new Novel_Comment_Walker();
    $walker->start_el('', get_comment($comment_id), 0, ['style' => 'ol']);
    $html = ob_get_clean();

    wp_send_json_success(['message' => 'دیدگاه ارسال شد ✅', 'html' => $html, 'comment_id' => $comment_id]);
}

/**
 * بررسی دستاوردهای دیدگاه
 */
function novel_check_comment_achievements($user_id, $count) {
    if (!novel_is_module_active('achievements')) return;
    $milestones = [1 => 'first_comment', 11 => 'commenter_100', 51 => 'commenter_500'];
    // نزدیک‌ترین milestone
    foreach ($milestones as $min => $key) {
        if ($count >= $min) {
            novel_check_achievement($user_id, $key);
        }
    }
}

/**
 * لود دیدگاه‌های بیشتر — AJAX (Load More)
 */
add_action('wp_ajax_nopriv_novel_load_comments', 'novel_load_comments');
add_action('wp_ajax_novel_load_comments', 'novel_load_comments');
function novel_load_comments() {
    check_ajax_referer('novel_nonce', 'nonce');

    $post_id = absint($_POST['post_id'] ?? 0);
    $type    = sanitize_text_field($_POST['comment_type'] ?? 'comment');
    $sort    = sanitize_text_field($_POST['sort'] ?? 'newest');
    $page    = absint($_POST['page'] ?? 1);
    $per     = 20;

    $valid_types = ['comment', 'review', 'theory', 'voice'];
    if (!in_array($type, $valid_types)) $type = 'comment';

    $orderby = 'comment_date';
    $order   = 'DESC';
    if ($sort === 'oldest')   { $order = 'ASC'; }
    if ($sort === 'top_liked') { $orderby = 'comment_meta_value'; }

    $args = [
        'post_id'    => $post_id,
        'status'     => 'approve',
        'parent'     => 0,
        'number'     => $per,
        'offset'     => ($page - 1) * $per,
        'orderby'    => $orderby,
        'order'      => $order,
        'meta_query' => [['key' => 'comment_type', 'value' => $type]],
    ];

    if ($sort === 'top_liked') {
        $args['meta_key']   = 'likes_count';
        $args['meta_type']  = 'NUMERIC';
    }

    // پین‌شده‌ها اول (فقط صفحه اول)
    $pinned_html = '';
    if ($page === 1 && $type === 'comment') {
        $pinned = get_comments(['post_id' => $post_id, 'status' => 'approve', 'parent' => 0,
            'meta_query' => [['key' => 'is_pinned', 'value' => '1']]]);
        if ($pinned) {
            $pinned_ids = array_map(fn($c) => $c->comment_ID, $pinned);
            $args['comment__not_in'] = $pinned_ids;
            ob_start();
            wp_list_comments(['walker' => new Novel_Comment_Walker(), 'style' => 'ol', 'max_depth' => 4], $pinned);
            $pinned_html = ob_get_clean();
        }
    }

    $comments = get_comments($args);
    $total    = get_comments_number($post_id);

    ob_start();
    wp_list_comments(['walker' => new Novel_Comment_Walker(), 'style' => 'ol', 'max_depth' => 4], $comments);
    $html = ob_get_clean();

    wp_send_json_success([
        'html'        => $pinned_html . $html,
        'pinned_html' => $pinned_html,
        'count'       => count($comments),
        'total'       => (int)$total,
        'has_more'    => (($page * $per) < $total),
    ]);
}

/**
 * لود پاسخ‌های یک دیدگاه — AJAX
 */
add_action('wp_ajax_nopriv_novel_load_replies', 'novel_load_replies');
add_action('wp_ajax_novel_load_replies', 'novel_load_replies');
function novel_load_replies() {
    check_ajax_referer('novel_nonce', 'nonce');
    $comment_id = absint($_POST['comment_id'] ?? 0);

    $replies = get_comments(['parent' => $comment_id, 'status' => 'approve', 'orderby' => 'comment_date', 'order' => 'ASC']);

    ob_start();
    wp_list_comments(['walker' => new Novel_Comment_Walker(), 'style' => 'ol', 'max_depth' => 4], $replies);
    $html = ob_get_clean();

    wp_send_json_success(['html' => $html]);
}

/**
 * لایک/دیسلایک دیدگاه — AJAX
 */
add_action('wp_ajax_novel_vote_comment', 'novel_vote_comment');
function novel_vote_comment() {
    check_ajax_referer('novel_nonce', 'nonce');
    $user_id    = get_current_user_id();
    if (!$user_id || !novel_is_email_verified($user_id)) {
        wp_send_json_error(['message' => 'برای رأی‌دادن وارد شوید.']);
    }

    $comment_id = absint($_POST['comment_id'] ?? 0);
    $vote       = (int)($_POST['vote'] ?? 0);
    if (!in_array($vote, [-1, 1])) wp_send_json_error(['message' => 'رأی نامعتبر.']);

    global $wpdb;
    $table  = $wpdb->prefix . 'comment_votes';
    $exists = $wpdb->get_row($wpdb->prepare("SELECT id, vote FROM {$table} WHERE comment_id=%d AND user_id=%d", $comment_id, $user_id));

    if ($exists) {
        if ($exists->vote == $vote) {
            $wpdb->delete($table, ['id' => $exists->id]);
            $new_vote = 0;
        } else {
            $wpdb->update($table, ['vote' => $vote], ['id' => $exists->id], ['%d'], ['%d']);
            $new_vote = $vote;
        }
    } else {
        $wpdb->insert($table, ['comment_id' => $comment_id, 'user_id' => $user_id, 'vote' => $vote, 'created_at' => current_time('mysql')], ['%d','%d','%d','%s']);
        $new_vote = $vote;
    }

    // آپدیت denormalized
    $likes    = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$table} WHERE comment_id=%d AND vote=1", $comment_id));
    $dislikes = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$table} WHERE comment_id=%d AND vote=-1", $comment_id));
    update_comment_meta($comment_id, 'likes_count', $likes);
    update_comment_meta($comment_id, 'dislikes_count', $dislikes);
    delete_transient('novel_comment_count_' . get_comment($comment_id)->comment_post_ID);

    // اعلان لایک به صاحب دیدگاه
    if ($new_vote === 1) {
        $comment = get_comment($comment_id);
        if ($comment->user_id && $comment->user_id != $user_id) {
            $voter = get_userdata($user_id);
            novel_send_notification($comment->user_id, 'comment_like',
                "👍 {$voter->display_name} دیدگاه شما را لایک کرد",
                '', get_comment_link($comment_id)
            );
        }
    }

    wp_send_json_success(['likes' => $likes, 'dislikes' => $dislikes, 'user_vote' => $new_vote]);
}

/**
 * ری‌اکشن دیدگاه — AJAX
 */
add_action('wp_ajax_novel_react_comment', 'novel_react_comment');
function novel_react_comment() {
    check_ajax_referer('novel_nonce', 'nonce');
    $user_id = get_current_user_id();
    if (!$user_id || !novel_is_email_verified($user_id)) {
        wp_send_json_error(['message' => 'لطفاً وارد شوید.']);
    }

    $comment_id = absint($_POST['comment_id'] ?? 0);
    $reaction   = sanitize_text_field($_POST['reaction'] ?? '');
    $valid      = ['love','shocked','sad','angry','fire'];
    if (!in_array($reaction, $valid)) wp_send_json_error(['message' => 'ری‌اکشن نامعتبر.']);

    global $wpdb;
    $table   = $wpdb->prefix . 'comment_reactions';
    $exists  = $wpdb->get_row($wpdb->prepare("SELECT id, reaction FROM {$table} WHERE comment_id=%d AND user_id=%d", $comment_id, $user_id));

    if ($exists) {
        if ($exists->reaction === $reaction) {
            $wpdb->delete($table, ['id' => $exists->id]);
        } else {
            $wpdb->update($table, ['reaction' => $reaction], ['id' => $exists->id], ['%s'], ['%d']);
        }
    } else {
        $wpdb->insert($table, ['comment_id' => $comment_id, 'user_id' => $user_id, 'reaction' => $reaction, 'created_at' => current_time('mysql')], ['%d','%d','%s','%s']);
    }

    // آپدیت نمایش ری‌اکشن‌ها
    $rows = $wpdb->get_results($wpdb->prepare("SELECT reaction, COUNT(*) as cnt FROM {$table} WHERE comment_id=%d GROUP BY reaction", $comment_id));
    $reactions = [];
    foreach ($rows as $r) $reactions[$r->reaction] = (int)$r->cnt;

    wp_send_json_success(['reactions' => $reactions]);
}

/**
 * مفید/غیرمفید نقد — AJAX
 */
add_action('wp_ajax_novel_helpful_review', 'novel_helpful_review');
function novel_helpful_review() {
    check_ajax_referer('novel_nonce', 'nonce');
    $user_id   = get_current_user_id();
    if (!$user_id) wp_send_json_error(['message' => 'وارد شوید.']);

    $review_id = absint($_POST['review_id'] ?? 0);
    $val       = absint($_POST['helpful'] ?? 0);

    global $wpdb;
    $table  = $wpdb->prefix . 'review_helpfulness';
    $exists = $wpdb->get_row($wpdb->prepare("SELECT id FROM {$table} WHERE review_id=%d AND user_id=%d", $review_id, $user_id));

    if ($exists) {
        $wpdb->update($table, ['helpful' => $val], ['id' => $exists->id], ['%d'], ['%d']);
    } else {
        $wpdb->insert($table, ['review_id' => $review_id, 'user_id' => $user_id, 'helpful' => $val, 'created_at' => current_time('mysql')], ['%d','%d','%d','%s']);
    }

    $yes = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$table} WHERE review_id=%d AND helpful=1", $review_id));
    $no  = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$table} WHERE review_id=%d AND helpful=0", $review_id));
    update_comment_meta($review_id, 'helpful_yes', $yes);
    update_comment_meta($review_id, 'helpful_no', $no);

    wp_send_json_success(['helpful_yes' => $yes, 'helpful_no' => $no]);
}

/**
 * پین/آنپین دیدگاه — AJAX
 */
add_action('wp_ajax_novel_pin_comment', 'novel_pin_comment');
function novel_pin_comment() {
    check_ajax_referer('novel_nonce', 'nonce');
    $user_id    = get_current_user_id();
    $comment_id = absint($_POST['comment_id'] ?? 0);
    $post_id    = absint($_POST['post_id'] ?? 0);

    $post = get_post($post_id);
    if (!$post) wp_send_json_error(['message' => 'پست یافت نشد.']);
    if (!current_user_can('moderate_comments') && $post->post_author != $user_id) {
        wp_send_json_error(['message' => 'دسترسی ندارید.']);
    }

    $is_pinned = get_comment_meta($comment_id, 'is_pinned', true);
    if ($is_pinned) {
        delete_comment_meta($comment_id, 'is_pinned');
        wp_send_json_success(['pinned' => false]);
    } else {
        $max_pins = (int)get_option('novel_comment_max_pins', 3);
        $current_pins = get_comments(['post_id' => $post_id, 'meta_key' => 'is_pinned', 'meta_value' => '1', 'count' => true]);
        if ($current_pins >= $max_pins) wp_send_json_error(['message' => "حداکثر {$max_pins} پین مجاز است."]);
        update_comment_meta($comment_id, 'is_pinned', 1);
        wp_send_json_success(['pinned' => true]);
    }
}

/**
 * ویرایش دیدگاه — AJAX
 */
add_action('wp_ajax_novel_edit_comment', 'novel_edit_comment');
function novel_edit_comment() {
    check_ajax_referer('novel_nonce', 'nonce');
    $user_id    = get_current_user_id();
    $comment_id = absint($_POST['comment_id'] ?? 0);
    $content    = sanitize_textarea_field($_POST['content'] ?? '');

    $comment = get_comment($comment_id);
    if (!$comment || (int)$comment->user_id !== $user_id) {
        wp_send_json_error(['message' => 'دسترسی ندارید.']);
    }

    $deadline = strtotime($comment->comment_date_gmt) + (int)get_option('novel_comment_edit_minutes', 15) * 60;
    if (time() > $deadline) wp_send_json_error(['message' => 'زمان ویرایش تمام شده است.']);

    $min  = (int)get_option('novel_comment_min_chars', 10);
    $max  = (int)get_option('novel_comment_max_chars', 1000);
    if (mb_strlen($content) < $min || mb_strlen($content) > $max) {
        wp_send_json_error(['message' => "طول مجاز: {$min} تا {$max} کاراکتر."]);
    }

    wp_update_comment(['comment_ID' => $comment_id, 'comment_content' => $content]);
    update_comment_meta($comment_id, 'last_edited', current_time('timestamp'));

    wp_send_json_success(['message' => 'ویرایش ذخیره شد ✅', 'content' => wpautop(esc_html($content))]);
}

/**
 * گزارش دیدگاه/قسمت/کاربر — AJAX
 */
add_action('wp_ajax_novel_report', 'novel_ajax_report');
function novel_ajax_report() {
    check_ajax_referer('novel_nonce', 'nonce');
    $user_id       = get_current_user_id();
    if (!$user_id) wp_send_json_error(['message' => 'وارد شوید.']);

    $type          = sanitize_text_field($_POST['reported_type'] ?? '');
    $id            = absint($_POST['reported_id'] ?? 0);
    $reason        = sanitize_text_field($_POST['reason'] ?? '');
    $description   = sanitize_textarea_field($_POST['description'] ?? '');

    if (!in_array($type, ['comment','chapter','user'])) wp_send_json_error(['message' => 'نوع نامعتبر.']);

    global $wpdb;
    $exists = $wpdb->get_var($wpdb->prepare(
        "SELECT id FROM {$wpdb->prefix}reports WHERE reporter_id=%d AND reported_type=%s AND reported_id=%d",
        $user_id, $type, $id
    ));
    if ($exists) wp_send_json_error(['message' => 'قبلاً گزارش داده‌اید.']);

    $wpdb->insert($wpdb->prefix . 'reports', [
        'reporter_id'   => $user_id,
        'reported_type' => $type,
        'reported_id'   => $id,
        'reason'        => $reason,
        'description'   => $description,
        'status'        => 'pending',
        'created_at'    => current_time('mysql'),
    ], ['%d','%s','%d','%s','%s','%s','%s']);

    wp_send_json_success(['message' => 'گزارش ثبت شد ✅ و بررسی خواهد شد.']);
}

/**
 * جستجوی منشن — AJAX
 */
add_action('wp_ajax_novel_mention_search', 'novel_mention_search');
function novel_mention_search() {
    check_ajax_referer('novel_nonce', 'nonce');
    $q = sanitize_text_field($_POST['q'] ?? '');
    if (strlen($q) < 1) wp_send_json_error();

    $users = get_users(['search' => "*{$q}*", 'search_columns' => ['display_name','user_login'], 'number' => 5, 'fields' => ['ID','display_name']]);
    $result = array_map(fn($u) => ['id' => $u->ID, 'name' => $u->display_name, 'avatar' => novel_get_avatar($u->ID, 32)], $users);
    wp_send_json_success(['users' => $result]);
}

// ══════════════════════════════════════════════════════════════════════════════
// ██████████████████  بخش NOVEL — رمان و فصل  █████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

/**
 * ثبت بازدید فصل — AJAX
 */
add_action('wp_ajax_nopriv_novel_record_view', 'novel_record_view');
add_action('wp_ajax_novel_record_view', 'novel_record_view');
function novel_record_view() {
    check_ajax_referer('novel_nonce', 'nonce');

    $chapter_id = absint($_POST['chapter_id'] ?? 0);
    $novel_id   = absint($_POST['novel_id'] ?? 0);
    $user_id    = get_current_user_id();
    $ip         = sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? '');

    if (!$chapter_id || !$novel_id) wp_send_json_error();

    // جلوگیری از ثبت تکراری ۳۰ دقیقه‌ای
    $view_key = 'novel_view_' . md5($ip . $user_id . $chapter_id);
    if (get_transient($view_key)) {
        wp_send_json_success(['duplicate' => true]);
    }

    global $wpdb;

    // ثبت بازدید
    $wpdb->insert($wpdb->prefix . 'novel_views', [
        'novel_id'   => $novel_id,
        'chapter_id' => $chapter_id,
        'user_id'    => $user_id ?: null,
        'ip_hash'    => md5($ip),
        'viewed_at'  => current_time('mysql'),
    ], ['%d','%d','%d','%s','%s']);

    set_transient($view_key, 1, 30 * MINUTE_IN_SECONDS);

    // ثبت تاریخچه خواندن
    if ($user_id && novel_is_module_active('history')) {
        $exists = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}reading_history WHERE user_id=%d AND chapter_id=%d",
            $user_id, $chapter_id
        ));
        if ($exists) {
            $wpdb->update($wpdb->prefix . 'reading_history', ['read_at' => current_time('mysql')], ['id' => $exists], ['%s'], ['%d']);
        } else {
            $wpdb->insert($wpdb->prefix . 'reading_history', [
                'user_id'    => $user_id,
                'novel_id'   => $novel_id,
                'chapter_id' => $chapter_id,
                'read_at'    => current_time('mysql'),
            ], ['%d','%d','%d','%s']);
        }
        // آپدیت آخرین فصل خوانده‌شده در کتابخانه
        $wpdb->update($wpdb->prefix . 'user_library', ['last_chapter_id' => $chapter_id, 'updated_at' => current_time('mysql')],
            ['user_id' => $user_id, 'novel_id' => $novel_id], ['%d','%s'], ['%d','%d']);
    }

    // آپدیت last_active کاربر
    if ($user_id) update_user_meta($user_id, 'novel_last_active', current_time('timestamp'));

    wp_send_json_success(['recorded' => true]);
}

/**
 * ذخیره پیشرفت خواندن (progress scroll) — AJAX
 */
add_action('wp_ajax_novel_save_progress', 'novel_save_progress');
function novel_save_progress() {
    check_ajax_referer('novel_nonce', 'nonce');
    $user_id    = get_current_user_id();
    if (!$user_id) wp_send_json_error();

    $chapter_id = absint($_POST['chapter_id'] ?? 0);
    $progress   = min(100, max(0, absint($_POST['progress'] ?? 0)));

    global $wpdb;
    $wpdb->update($wpdb->prefix . 'reading_history',
        ['progress' => $progress],
        ['user_id' => $user_id, 'chapter_id' => $chapter_id],
        ['%d'], ['%d','%d']
    );
    wp_send_json_success();
}

/**
 * اضافه/حذف از کتابخانه — AJAX
 */
add_action('wp_ajax_novel_toggle_library', 'novel_toggle_library');
function novel_toggle_library() {
    check_ajax_referer('novel_nonce', 'nonce');
    $user_id  = get_current_user_id();
    if (!$user_id) wp_send_json_error(['message' => 'وارد شوید.']);
    if (!novel_is_module_active('library')) wp_send_json_error(['message' => 'ماژول غیرفعال است.']);

    $novel_id = absint($_POST['novel_id'] ?? 0);
    $status   = sanitize_text_field($_POST['status'] ?? 'reading');
    $valid_statuses = ['reading','completed','dropped','plan_to_read','on_hold'];
    if (!in_array($status, $valid_statuses)) $status = 'reading';

    global $wpdb;
    $table  = $wpdb->prefix . 'user_library';
    $exists = $wpdb->get_row($wpdb->prepare("SELECT id, status FROM {$table} WHERE user_id=%d AND novel_id=%d", $user_id, $novel_id));

    if ($exists) {
        if ($exists->status === $status) {
            // حذف
            $wpdb->delete($table, ['id' => $exists->id]);
            // کاهش فالوور
            $wpdb->query($wpdb->prepare("UPDATE {$wpdb->prefix}posts SET post_modified=post_modified WHERE ID=%d", $novel_id));
            delete_post_meta($novel_id, 'bookmarks_cache');
            novel_update_novel_followers($novel_id, -1);
            wp_send_json_success(['action' => 'removed', 'message' => 'از کتابخانه حذف شد.']);
        } else {
            // تغییر وضعیت
            $wpdb->update($table, ['status' => $status, 'updated_at' => current_time('mysql')], ['id' => $exists->id], ['%s','%s'], ['%d']);
            wp_send_json_success(['action' => 'updated', 'status' => $status]);
        }
    } else {
        $wpdb->insert($table, [
            'user_id'    => $user_id,
            'novel_id'   => $novel_id,
            'status'     => $status,
            'created_at' => current_time('mysql'),
            'updated_at' => current_time('mysql'),
        ], ['%d','%d','%s','%s','%s']);
        novel_update_novel_followers($novel_id, 1);
        wp_send_json_success(['action' => 'added', 'status' => $status]);
    }
}

function novel_update_novel_followers($novel_id, $delta) {
    $current = (int)get_post_meta($novel_id, 'novel_followers', true);
    update_post_meta($novel_id, 'novel_followers', max(0, $current + $delta));
}

/**
 * دنبال‌کردن نویسنده — AJAX
 */
add_action('wp_ajax_novel_toggle_follow', 'novel_toggle_follow');
function novel_toggle_follow() {
    check_ajax_referer('novel_nonce', 'nonce');
    $user_id      = get_current_user_id();
    if (!$user_id) wp_send_json_error(['message' => 'وارد شوید.']);
    if (!novel_is_module_active('follow_system')) wp_send_json_error(['message' => 'ماژول غیرفعال است.']);

    $target_id = absint($_POST['target_id'] ?? 0);
    if ($target_id === $user_id) wp_send_json_error(['message' => 'نمی‌توانید خودتان را دنبال کنید.']);

    global $wpdb;
    $table  = $wpdb->prefix . 'user_follows';
    $exists = $wpdb->get_var($wpdb->prepare("SELECT id FROM {$table} WHERE follower_id=%d AND following_id=%d", $user_id, $target_id));

    if ($exists) {
        $wpdb->delete($table, ['id' => $exists]);
        wp_send_json_success(['following' => false, 'message' => 'دنبال‌کردن لغو شد.']);
    } else {
        $wpdb->insert($table, ['follower_id' => $user_id, 'following_id' => $target_id, 'created_at' => current_time('mysql')], ['%d','%d','%s']);
        // اعلان
        $follower = get_userdata($user_id);
        novel_send_notification($target_id, 'follow',
            "👤 {$follower->display_name} شما را دنبال کرد",
            '',
            get_author_posts_url($user_id)
        );
        wp_send_json_success(['following' => true]);
    }
}

/**
 * دنبال‌کردن رمان (اعلان فصل جدید) — AJAX
 */
add_action('wp_ajax_novel_toggle_novel_follow', 'novel_toggle_novel_follow');
function novel_toggle_novel_follow() {
    check_ajax_referer('novel_nonce', 'nonce');
    $user_id  = get_current_user_id();
    if (!$user_id) wp_send_json_error(['message' => 'وارد شوید.']);

    $novel_id = absint($_POST['novel_id'] ?? 0);

    global $wpdb;
    $table  = $wpdb->prefix . 'novel_follows';
    $exists = $wpdb->get_var($wpdb->prepare("SELECT id FROM {$table} WHERE user_id=%d AND novel_id=%d", $user_id, $novel_id));

    if ($exists) {
        $wpdb->delete($table, ['id' => $exists]);
        wp_send_json_success(['following' => false]);
    } else {
        $wpdb->insert($table, ['user_id' => $user_id, 'novel_id' => $novel_id, 'created_at' => current_time('mysql')], ['%d','%d','%s']);
        wp_send_json_success(['following' => true]);
    }
}

/**
 * اعلان به دنبال‌کنندگان رمان هنگام انتشار فصل جدید
 */
add_action('publish_chapter', 'novel_notify_novel_followers', 10, 2);
function novel_notify_novel_followers($post_id, $post) {
    if ($post->post_type !== 'chapter') return;

    $novel_id = (int)get_post_meta($post_id, 'chapter_novel_id', true);
    if (!$novel_id) return;

    $novel  = get_post($novel_id);
    if (!$novel) return;

    global $wpdb;
    $followers = $wpdb->get_col($wpdb->prepare(
        "SELECT user_id FROM {$wpdb->prefix}novel_follows WHERE novel_id=%d",
        $novel_id
    ));

    $chapter_num = get_post_meta($post_id, 'chapter_number', true);
    $title = "📖 فصل {$chapter_num} «{$novel->post_title}» منتشر شد";
    $msg   = "فصل جدیدی از رمان موردعلاقه‌تان منتشر شد!";

    foreach ($followers as $follower_id) {
        novel_send_notification($follower_id, 'new_chapter', $title, $msg, get_permalink($post_id));
    }
}

/**
 * خرید فصل VIP با سکه — AJAX
 */
add_action('wp_ajax_novel_buy_chapter', 'novel_buy_chapter');
function novel_buy_chapter() {
    check_ajax_referer('novel_nonce', 'nonce');
    $user_id    = get_current_user_id();
    if (!$user_id) wp_send_json_error(['message' => 'وارد شوید.']);
    if (!novel_is_module_active('coins')) wp_send_json_error(['message' => 'سیستم سکه غیرفعال است.']);

    $chapter_id = absint($_POST['chapter_id'] ?? 0);
    $chapter    = get_post($chapter_id);
    if (!$chapter || $chapter->post_type !== 'chapter') wp_send_json_error(['message' => 'فصل یافت نشد.']);

    $is_vip   = get_post_meta($chapter_id, 'is_vip', true);
    if (!$is_vip) wp_send_json_error(['message' => 'این فصل رایگان است.']);

    global $wpdb;

    // بررسی خرید قبلی
    $already = $wpdb->get_var($wpdb->prepare(
        "SELECT id FROM {$wpdb->prefix}chapter_purchases WHERE user_id=%d AND chapter_id=%d",
        $user_id, $chapter_id
    ));
    if ($already) wp_send_json_error(['message' => 'قبلاً خریداری کرده‌اید.', 'already_bought' => true]);

    $price   = (int)get_post_meta($chapter_id, 'coin_price', true) ?: 5;
    $balance = novel_get_coin_balance($user_id);

    if ($balance < $price) {
        wp_send_json_error(['message' => "موجودی ناکافی. {$price} سکه لازم دارید، شما {$balance} دارید.", 'need_coins' => true]);
    }

    // کسر سکه (FIFO از قدیمی‌ترین)
    $deducted = novel_deduct_coins($user_id, $price, "خرید فصل {$chapter->post_title}", 'chapter_purchase', $chapter_id);
    if (!$deducted) wp_send_json_error(['message' => 'خطا در پردازش سکه.']);

    // ثبت خرید
    $wpdb->insert($wpdb->prefix . 'chapter_purchases', [
        'user_id'      => $user_id,
        'chapter_id'   => $chapter_id,
        'novel_id'     => (int)get_post_meta($chapter_id, 'chapter_novel_id', true),
        'coins_spent'  => $price,
        'purchased_at' => current_time('mysql'),
    ], ['%d','%d','%d','%d','%s']);

    // سهم نویسنده
    $novel_id  = (int)get_post_meta($chapter_id, 'chapter_novel_id', true);
    $novel     = get_post($novel_id);
    if ($novel) {
        $share_pct    = (float)get_option('novel_author_share_percent', 70) / 100;
        $author_coins = (int)floor($price * $share_pct);
        if ($author_coins > 0) {
            novel_add_coins($novel->post_author, $author_coins, "سهم از فروش فصل {$chapter->post_title}", 'author_earning', $chapter_id);
            // ثبت در درآمد نویسنده
            $wpdb->insert($wpdb->prefix . 'author_earnings', [
                'author_id'    => $novel->post_author,
                'chapter_id'   => $chapter_id,
                'buyer_id'     => $user_id,
                'coins_earned' => $author_coins,
                'earned_at'    => current_time('mysql'),
            ], ['%d','%d','%d','%d','%s']);
        }
    }

    wp_send_json_success(['message' => "✅ فصل خریداری شد! {$price} سکه کسر شد.", 'new_balance' => novel_get_coin_balance($user_id)]);
}

/**
 * بررسی دسترسی فصل — helper
 */
function novel_has_chapter_access($chapter_id, $user_id = 0) {
    if (!$user_id) $user_id = get_current_user_id();
    $is_vip = get_post_meta($chapter_id, 'is_vip', true);
    if (!$is_vip) return true;
    if (!$user_id) return false;
    if (current_user_can('edit_posts')) return true;

    global $wpdb;
    return (bool)$wpdb->get_var($wpdb->prepare(
        "SELECT id FROM {$wpdb->prefix}chapter_purchases WHERE user_id=%d AND chapter_id=%d",
        $user_id, $chapter_id
    ));
}

/**
 * AJAX بررسی دسترسی فصل (برای SPA)
 */
add_action('wp_ajax_novel_check_chapter_access', 'novel_check_chapter_access_ajax');
add_action('wp_ajax_nopriv_novel_check_chapter_access', 'novel_check_chapter_access_ajax');
function novel_check_chapter_access_ajax() {
    check_ajax_referer('novel_nonce', 'nonce');
    $chapter_id = absint($_POST['chapter_id'] ?? 0);
    $user_id    = get_current_user_id();
    wp_send_json_success(['has_access' => novel_has_chapter_access($chapter_id, $user_id)]);
}

/**
 * رأی‌دادن به فصل (آپ/داون) — AJAX
 */
add_action('wp_ajax_novel_vote_chapter', 'novel_vote_chapter');
function novel_vote_chapter() {
    check_ajax_referer('novel_nonce', 'nonce');
    $user_id    = get_current_user_id();
    if (!$user_id || !novel_is_email_verified($user_id)) {
        wp_send_json_error(['message' => 'لطفاً وارد و ایمیل تأیید شوید.']);
    }

    $chapter_id = absint($_POST['chapter_id'] ?? 0);
    $vote       = sanitize_text_field($_POST['vote'] ?? '');
    if (!in_array($vote, ['up','down'])) wp_send_json_error(['message' => 'رأی نامعتبر.']);

    global $wpdb;
    $table  = $wpdb->prefix . 'chapter_votes';
    $exists = $wpdb->get_row($wpdb->prepare("SELECT id, vote FROM {$table} WHERE chapter_id=%d AND user_id=%d", $chapter_id, $user_id));

    if ($exists) {
        if ($exists->vote === $vote) {
            $wpdb->delete($table, ['id' => $exists->id]);
            $user_vote = null;
        } else {
            $wpdb->update($table, ['vote' => $vote], ['id' => $exists->id], ['%s'], ['%d']);
            $user_vote = $vote;
        }
    } else {
        $wpdb->insert($table, ['chapter_id' => $chapter_id, 'user_id' => $user_id, 'vote' => $vote, 'created_at' => current_time('mysql')], ['%d','%d','%s','%s']);
        $user_vote = $vote;
    }

    $ups   = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$table} WHERE chapter_id=%d AND vote='up'", $chapter_id));
    $downs = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$table} WHERE chapter_id=%d AND vote='down'", $chapter_id));
    update_post_meta($chapter_id, 'chapter_ups', $ups);
    update_post_meta($chapter_id, 'chapter_downs', $downs);

    wp_send_json_success(['ups' => $ups, 'downs' => $downs, 'user_vote' => $user_vote]);
}

/**
 * نرخ‌بندی رمان — AJAX
 */
add_action('wp_ajax_novel_rate_novel', 'novel_rate_novel');
function novel_rate_novel() {
    check_ajax_referer('novel_nonce', 'nonce');
    $user_id  = get_current_user_id();
    if (!$user_id || !novel_is_email_verified($user_id)) {
        wp_send_json_error(['message' => 'ابتدا ایمیل تأیید کنید.']);
    }

    $novel_id = absint($_POST['novel_id'] ?? 0);
    $rating   = min(10, max(1, absint($_POST['rating'] ?? 0)));

    // بررسی حداقل مطالعه
    global $wpdb;
    $read_chapters = (int)$wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$wpdb->prefix}reading_history WHERE user_id=%d AND novel_id=%d",
        $user_id, $novel_id
    ));
    if ($read_chapters < 3) wp_send_json_error(['message' => 'برای امتیازدهی حداقل ۳ فصل بخوانید.']);

    $existing_key = "novel_rating_{$novel_id}";
    $user_ratings = get_post_meta($novel_id, 'user_ratings', true) ?: [];

    $user_ratings[$user_id] = $rating;
    update_post_meta($novel_id, 'user_ratings', $user_ratings);

    $avg   = round(array_sum($user_ratings) / count($user_ratings), 1);
    $count = count($user_ratings);
    update_post_meta($novel_id, 'novel_rating', $avg);
    update_post_meta($novel_id, 'novel_rating_count', $count);

    wp_send_json_success([
        'rating' => $avg,
        'count'  => $count,
        'my_rating' => $rating,
        'message' => "امتیاز {$rating}/۱۰ ثبت شد ✅",
    ]);
}

/**
 * امتیازات دیگران — AJAX (برای نمودار توزیع)
 */
add_action('wp_ajax_nopriv_novel_get_ratings', 'novel_get_ratings');
add_action('wp_ajax_novel_get_ratings', 'novel_get_ratings');
function novel_get_ratings() {
    check_ajax_referer('novel_nonce', 'nonce');
    $novel_id    = absint($_POST['novel_id'] ?? 0);
    $user_ratings = get_post_meta($novel_id, 'user_ratings', true) ?: [];
    $dist = array_fill(1, 10, 0);
    foreach ($user_ratings as $r) {
        if (isset($dist[$r])) $dist[$r]++;
    }
    $user_id  = get_current_user_id();
    $my_rating = $user_id ? ($user_ratings[$user_id] ?? null) : null;

    wp_send_json_success([
        'avg'       => count($user_ratings) ? round(array_sum($user_ratings) / count($user_ratings), 1) : 0,
        'count'     => count($user_ratings),
        'dist'      => $dist,
        'my_rating' => $my_rating,
    ]);
}

// ══════════════════════════════════════════════════════════════════════════════
// ██████████████████  بخش AUTHORS — پنل نویسنده  ██████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

/**
 * ارسال درخواست نویسنده — AJAX
 */
add_action('wp_ajax_novel_apply_author', 'novel_apply_author');
function novel_apply_author() {
    check_ajax_referer('novel_nonce', 'nonce');
    $user_id = get_current_user_id();
    if (!$user_id) wp_send_json_error(['message' => 'وارد شوید.']);
    if (!novel_is_module_active('author_panel')) wp_send_json_error(['message' => 'پنل نویسنده غیرفعال است.']);

    if (get_user_meta($user_id, 'novel_author_status', true) === 'pending') {
        wp_send_json_error(['message' => 'درخواست قبلی شما در حال بررسی است.']);
    }
    if (user_can($user_id, 'author') || user_can($user_id, 'editor')) {
        wp_send_json_error(['message' => 'شما از قبل نویسنده هستید.']);
    }

    // حداقل ۵ دیدگاه
    $comment_count = (int)get_user_meta($user_id, 'novel_comment_total', true);
    if ($comment_count < 5) {
        wp_send_json_error(['message' => 'برای درخواست نویسندگی حداقل ۵ دیدگاه ارسال کنید.']);
    }

    $pen_name    = sanitize_text_field($_POST['pen_name'] ?? '');
    $bio         = sanitize_textarea_field(mb_substr($_POST['bio'] ?? '', 0, 500));
    $sample_text = sanitize_textarea_field($_POST['sample_text'] ?? '');
    $reason      = sanitize_textarea_field($_POST['reason'] ?? '');

    if (mb_strlen($pen_name) < 2) wp_send_json_error(['message' => 'نام قلمی الزامی است.']);
    if (mb_strlen($sample_text) < 200) wp_send_json_error(['message' => 'نمونه نوشتاری حداقل ۲۰۰ کاراکتر باشد.']);

    update_user_meta($user_id, 'novel_author_status', 'pending');
    update_user_meta($user_id, 'novel_author_application', [
        'pen_name'    => $pen_name,
        'bio'         => $bio,
        'sample_text' => $sample_text,
        'reason'      => $reason,
        'applied_at'  => current_time('mysql'),
    ]);

    // اعلان ادمین
    $admin_email = get_option('admin_email');
    $user = get_userdata($user_id);
    novel_send_email($admin_email, "درخواست نویسندگی از {$user->display_name}", 
        "<p>کاربر <strong>{$user->display_name}</strong> درخواست نویسندگی ارسال کرد.</p>
         <p><a href='" . admin_url('users.php?s=' . urlencode($user->user_email)) . "'>بررسی در پنل</a></p>", true);

    wp_send_json_success(['message' => 'درخواست ارسال شد ✅ تیم ما ظرف ۴۸ ساعت بررسی می‌کند.']);
}

/**
 * ایجاد رمان جدید توسط نویسنده — AJAX
 */
add_action('wp_ajax_novel_create_novel', 'novel_create_novel');
function novel_create_novel() {
    check_ajax_referer('novel_nonce', 'nonce');
    $user_id = get_current_user_id();
    if (!$user_id || !current_user_can('author')) {
        wp_send_json_error(['message' => 'دسترسی ندارید.']);
    }

    $title       = sanitize_text_field($_POST['title'] ?? '');
    $content     = wp_kses_post($_POST['content'] ?? '');
    $novel_type  = sanitize_text_field($_POST['novel_type'] ?? 'WN');
    $age_rating  = sanitize_text_field($_POST['age_rating'] ?? 'all');
    $genres      = array_map('absint', (array)($_POST['genres'] ?? []));
    $status_term = sanitize_text_field($_POST['status_term'] ?? '');

    if (mb_strlen($title) < 2) wp_send_json_error(['message' => 'عنوان رمان الزامی است.']);
    if (mb_strlen($content) < 100) wp_send_json_error(['message' => 'توضیحات حداقل ۱۰۰ کاراکتر باشد.']);
    if (empty($genres)) wp_send_json_error(['message' => 'حداقل یک ژانر انتخاب کنید.']);

    // حداکثر ۵ رمان فعال
    $active_novels = count(get_posts(['post_type' => 'novel', 'author' => $user_id, 'post_status' => 'publish', 'fields' => 'ids', 'posts_per_page' => -1]));
    if ($active_novels >= 5) wp_send_json_error(['message' => 'حداکثر ۵ رمان می‌توانید داشته باشید.']);

    $post_id = wp_insert_post([
        'post_type'    => 'novel',
        'post_title'   => $title,
        'post_content' => $content,
        'post_status'  => 'publish',
        'post_author'  => $user_id,
    ]);

    if (is_wp_error($post_id)) wp_send_json_error(['message' => $post_id->get_error_message()]);

    update_post_meta($post_id, 'novel_type', in_array($novel_type, ['LN','WN']) ? $novel_type : 'WN');
    update_post_meta($post_id, 'novel_age_rating', $age_rating);
    update_post_meta($post_id, 'novel_rating', 0);
    update_post_meta($post_id, 'novel_followers', 0);

    wp_set_post_terms($post_id, $genres, 'genre');

    if ($status_term) {
        $term = get_term_by('name', $status_term, 'novel_status');
        if ($term) wp_set_post_terms($post_id, [$term->term_id], 'novel_status');
    }

    wp_send_json_success([
        'message'  => 'رمان ایجاد شد ✅',
        'novel_id' => $post_id,
        'edit_url' => get_permalink($post_id),
    ]);
}

/**
 * ایجاد فصل جدید توسط نویسنده — AJAX
 */
add_action('wp_ajax_novel_create_chapter', 'novel_create_chapter');
function novel_create_chapter() {
    check_ajax_referer('novel_nonce', 'nonce');
    $user_id = get_current_user_id();
    if (!$user_id || !current_user_can('author')) {
        wp_send_json_error(['message' => 'دسترسی ندارید.']);
    }

    $novel_id      = absint($_POST['novel_id'] ?? 0);
    $novel         = get_post($novel_id);
    if (!$novel || (int)$novel->post_author !== $user_id) {
        wp_send_json_error(['message' => 'رمان یافت نشد یا دسترسی ندارید.']);
    }

    $title          = sanitize_text_field($_POST['title'] ?? '');
    $content        = wp_kses_post($_POST['content'] ?? '');
    $chapter_number = absint($_POST['chapter_number'] ?? 0);
    $chapter_volume = sanitize_text_field($_POST['chapter_volume'] ?? '');
    $is_vip         = !empty($_POST['is_vip']) ? 1 : 0;
    $coin_price     = max(1, absint($_POST['coin_price'] ?? 5));
    $chapter_mood   = sanitize_text_field($_POST['chapter_mood'] ?? '');
    $chapter_recap  = sanitize_textarea_field(mb_substr($_POST['chapter_recap'] ?? '', 0, 200));
    $publish_date   = sanitize_text_field($_POST['publish_date'] ?? '');

    if (mb_strlen($content) < 100) wp_send_json_error(['message' => 'محتوا حداقل ۱۰۰ کاراکتر باشد.']);

    // شماره فصل خودکار اگر نداشت
    if (!$chapter_number) {
        $last = get_posts(['post_type' => 'chapter', 'meta_key' => 'chapter_novel_id', 'meta_value' => $novel_id,
            'meta_query' => [['key' => 'chapter_number', 'type' => 'NUMERIC']], 'orderby' => 'meta_value', 'order' => 'DESC', 'fields' => 'ids', 'posts_per_page' => 1]);
        $chapter_number = $last ? (int)get_post_meta($last[0], 'chapter_number', true) + 1 : 1;
    }

    $status    = ($publish_date && strtotime($publish_date) > time()) ? 'future' : 'publish';
    $post_date = $publish_date ? date('Y-m-d H:i:s', strtotime($publish_date)) : current_time('mysql');

    $post_id = wp_insert_post([
        'post_type'    => 'chapter',
        'post_title'   => $title ?: "فصل {$chapter_number}",
        'post_content' => $content,
        'post_status'  => $status,
        'post_author'  => $user_id,
        'post_date'    => $post_date,
        'post_parent'  => $novel_id,
    ]);

    if (is_wp_error($post_id)) wp_send_json_error(['message' => $post_id->get_error_message()]);

    update_post_meta($post_id, 'chapter_novel_id', $novel_id);
    update_post_meta($post_id, 'chapter_number', $chapter_number);
    update_post_meta($post_id, 'chapter_volume', $chapter_volume);
    update_post_meta($post_id, 'is_vip', $is_vip);
    update_post_meta($post_id, 'coin_price', $coin_price);
    update_post_meta($post_id, 'chapter_mood', $chapter_mood);
    update_post_meta($post_id, 'chapter_recap', $chapter_recap);
    update_post_meta($post_id, 'chapter_word_count', str_word_count(strip_tags($content)));

    wp_send_json_success([
        'message'    => 'فصل ایجاد شد ✅',
        'chapter_id' => $post_id,
        'url'        => get_permalink($post_id),
    ]);
}

/**
 * درخواست برداشت درآمد — AJAX
 */
add_action('wp_ajax_novel_request_payout', 'novel_request_payout');
function novel_request_payout() {
    check_ajax_referer('novel_nonce', 'nonce');
    $user_id = get_current_user_id();
    if (!$user_id || !current_user_can('author')) {
        wp_send_json_error(['message' => 'دسترسی ندارید.']);
    }

    // بررسی درخواست معلق
    global $wpdb;
    $pending = $wpdb->get_var($wpdb->prepare(
        "SELECT id FROM {$wpdb->prefix}author_payouts WHERE author_id=%d AND status='pending'",
        $user_id
    ));
    if ($pending) wp_send_json_error(['message' => 'درخواست قبلی هنوز در حال پردازش است.']);

    $balance = novel_get_coin_balance($user_id);
    $min     = (int)get_option('novel_payout_min_coins', 1000);
    if ($balance < $min) {
        wp_send_json_error(['message' => "موجودی حداقل {$min} سکه برای برداشت لازم است. شما {$balance} دارید."]);
    }

    $amount        = absint($_POST['amount'] ?? $balance);
    $amount        = min($amount, $balance);
    $payment_method = sanitize_text_field($_POST['payment_method'] ?? 'bank_transfer');
    $payment_info  = sanitize_textarea_field($_POST['payment_info'] ?? '');

    if (empty($payment_info)) wp_send_json_error(['message' => 'اطلاعات پرداخت الزامی است.']);

    $wpdb->insert($wpdb->prefix . 'author_payouts', [
        'author_id'     => $user_id,
        'coins_amount'  => $amount,
        'status'        => 'pending',
        'payment_method'=> $payment_method,
        'payment_info'  => $payment_info,
        'requested_at'  => current_time('mysql'),
    ], ['%d','%d','%s','%s','%s','%s']);

    // اعلان ادمین
    $user = get_userdata($user_id);
    $admin_email = get_option('admin_email');
    novel_send_email($admin_email, "درخواست برداشت از {$user->display_name}",
        "<p><strong>{$user->display_name}</strong> درخواست برداشت <strong>{$amount}</strong> سکه داد.</p>
         <p>اطلاعات پرداخت: " . nl2br(esc_html($payment_info)) . "</p>
         <p><a href='" . admin_url('admin.php?page=novel-payouts') . "'>پنل مدیریت</a></p>", true);

    wp_send_json_success(['message' => 'درخواست برداشت ثبت شد ✅ ظرف ۷۲ ساعت پردازش می‌شود.']);
}

/**
 * تمدید/ایجاد بنر نویسنده — AJAX
 */
add_action('wp_ajax_novel_create_banner', 'novel_create_banner');
function novel_create_banner() {
    check_ajax_referer('novel_nonce', 'nonce');
    $user_id = get_current_user_id();
    if (!$user_id || !current_user_can('author')) wp_send_json_error(['message' => 'دسترسی ندارید.']);
    if (!novel_is_module_active('author_banners')) wp_send_json_error(['message' => 'ماژول بنر غیرفعال است.']);

    $novel_id   = absint($_POST['novel_id'] ?? 0);
    $novel      = get_post($novel_id);
    if (!$novel || (int)$novel->post_author !== $user_id) wp_send_json_error(['message' => 'رمان یافت نشد.']);

    $banner_text = sanitize_textarea_field(mb_substr($_POST['banner_text'] ?? '', 0, 200));
    $days        = max(1, min(90, absint($_POST['days'] ?? 30)));

    global $wpdb;
    $max_banners = (int)get_option('novel_banner_max_active', 3);
    $active      = (int)$wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$wpdb->prefix}author_banners WHERE author_id=%d AND status='active' AND expires_at>NOW()",
        $user_id
    ));
    if ($active >= $max_banners) wp_send_json_error(['message' => "حداکثر {$max_banners} بنر فعال مجاز است."]);

    $cost    = $days * 10; // ۱۰ سکه در روز
    $balance = novel_get_coin_balance($user_id);
    if ($balance < $cost) wp_send_json_error(['message' => "هزینه {$days} روز: {$cost} سکه — موجودی شما: {$balance}"]);

    novel_deduct_coins($user_id, $cost, "بنر رمان {$novel->post_title}", 'banner_purchase', $novel_id);

    $wpdb->insert($wpdb->prefix . 'author_banners', [
        'author_id'   => $user_id,
        'novel_id'    => $novel_id,
        'banner_text' => $banner_text,
        'status'      => 'active',
        'clicks'      => 0,
        'impressions' => 0,
        'expires_at'  => date('Y-m-d H:i:s', strtotime("+{$days} days")),
        'created_at'  => current_time('mysql'),
    ], ['%d','%d','%s','%s','%d','%d','%s','%s']);

    wp_send_json_success(['message' => "✅ بنر برای {$days} روز فعال شد. {$cost} سکه کسر شد."]);
}

// ══════════════════════════════════════════════════════════════════════════════
// ██████████████████  بخش NOTIFICATIONS — اعلان‌ها  ████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

/**
 * دریافت اعلان‌ها — AJAX
 */
add_action('wp_ajax_novel_get_notifications', 'novel_get_notifications');
function novel_get_notifications() {
    check_ajax_referer('novel_nonce', 'nonce');
    $user_id = get_current_user_id();
    if (!$user_id) wp_send_json_error();

    $page = max(1, absint($_POST['page'] ?? 1));
    $per  = 20;

    global $wpdb;
    $notifications = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}notifications WHERE user_id=%d ORDER BY created_at DESC LIMIT %d OFFSET %d",
        $user_id, $per, ($page - 1) * $per
    ));

    $total  = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->prefix}notifications WHERE user_id=%d", $user_id));
    $unread = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->prefix}notifications WHERE user_id=%d AND is_read=0", $user_id));

    wp_send_json_success([
        'notifications' => $notifications,
        'total'         => $total,
        'unread'        => $unread,
        'has_more'      => (($page * $per) < $total),
    ]);
}

/**
 * خواندن همه اعلان‌ها — AJAX
 */
add_action('wp_ajax_novel_mark_all_read', 'novel_mark_all_read');
function novel_mark_all_read() {
    check_ajax_referer('novel_nonce', 'nonce');
    $user_id = get_current_user_id();
    if (!$user_id) wp_send_json_error();

    global $wpdb;
    $wpdb->update($wpdb->prefix . 'notifications', ['is_read' => 1, 'read_at' => current_time('mysql')],
        ['user_id' => $user_id, 'is_read' => 0], ['%d','%s'], ['%d','%d']);

    delete_transient('novel_unread_notif_' . $user_id);
    wp_send_json_success(['unread' => 0]);
}

/**
 * خواندن یک اعلان — AJAX
 */
add_action('wp_ajax_novel_mark_read', 'novel_mark_read');
function novel_mark_read() {
    check_ajax_referer('novel_nonce', 'nonce');
    $user_id = get_current_user_id();
    $notif_id = absint($_POST['notif_id'] ?? 0);
    if (!$user_id || !$notif_id) wp_send_json_error();

    global $wpdb;
    $wpdb->update($wpdb->prefix . 'notifications',
        ['is_read' => 1, 'read_at' => current_time('mysql')],
        ['id' => $notif_id, 'user_id' => $user_id],
        ['%d','%s'], ['%d','%d']
    );
    delete_transient('novel_unread_notif_' . $user_id);
    wp_send_json_success();
}

/**
 * دریافت شمار اعلان‌های خوانده‌نشده — AJAX (برای هدر)
 */
add_action('wp_ajax_novel_get_unread_count', 'novel_get_unread_count');
function novel_get_unread_count() {
    check_ajax_referer('novel_nonce', 'nonce');
    $user_id = get_current_user_id();
    if (!$user_id) wp_send_json_success(['count' => 0]);

    $cache_key = 'novel_unread_notif_' . $user_id;
    $count     = get_transient($cache_key);
    if ($count === false) {
        global $wpdb;
        $count = (int)$wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}notifications WHERE user_id=%d AND is_read=0",
            $user_id
        ));
        set_transient($cache_key, $count, 5 * MINUTE_IN_SECONDS);
    }

    wp_send_json_success(['count' => $count]);
}

// ══════════════════════════════════════════════════════════════════════════════
// ██████████████████  بخش COINS — سیستم سکه  ██████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

/**
 * اضافه‌کردن سکه (از هر منبع)
 */
function novel_add_coins($user_id, $amount, $description, $type = 'gift', $reference_id = 0, $expiry_days = 0) {
    global $wpdb;

    $expiry = null;
    if (!$expiry_days) $expiry_days = (int)get_option('novel_coin_expiry_days', 30);
    if ($expiry_days > 0) $expiry = date('Y-m-d H:i:s', strtotime("+{$expiry_days} days"));

    $wpdb->insert($wpdb->prefix . 'user_coins', [
        'user_id'      => $user_id,
        'amount'       => $amount,
        'type'         => $type,
        'description'  => $description,
        'reference_id' => $reference_id,
        'status'       => 'active',
        'expires_at'   => $expiry,
        'created_at'   => current_time('mysql'),
    ], ['%d','%d','%s','%s','%d','%s','%s','%s']);

    // آپدیت موجودی cached
    $balance = novel_get_coin_balance($user_id);
    update_user_meta($user_id, 'coin_balance', $balance);

    return $balance;
}

/**
 * کسر سکه — FIFO از قدیمی‌ترین
 */
function novel_deduct_coins($user_id, $amount, $description, $type = 'purchase', $reference_id = 0) {
    global $wpdb;

    $to_deduct   = $amount;
    $active_coins = $wpdb->get_results($wpdb->prepare(
        "SELECT id, amount FROM {$wpdb->prefix}user_coins
         WHERE user_id=%d AND status='active' AND (expires_at IS NULL OR expires_at>NOW())
         ORDER BY created_at ASC",
        $user_id
    ));

    $total_available = array_sum(array_column($active_coins, 'amount'));
    if ($total_available < $amount) return false;

    foreach ($active_coins as $coin) {
        if ($to_deduct <= 0) break;
        $deduct_from_this = min($to_deduct, (int)$coin->amount);
        $remaining        = (int)$coin->amount - $deduct_from_this;

        if ($remaining === 0) {
            $wpdb->update($wpdb->prefix . 'user_coins', ['status' => 'spent', 'amount' => 0], ['id' => $coin->id], ['%s','%d'], ['%d']);
        } else {
            $wpdb->update($wpdb->prefix . 'user_coins', ['amount' => $remaining], ['id' => $coin->id], ['%d'], ['%d']);
        }
        $to_deduct -= $deduct_from_this;
    }

    // ثبت تراکنش منفی
    $wpdb->insert($wpdb->prefix . 'user_coins', [
        'user_id'      => $user_id,
        'amount'       => -$amount,
        'type'         => $type,
        'description'  => $description,
        'reference_id' => $reference_id,
        'status'       => 'spent',
        'created_at'   => current_time('mysql'),
    ], ['%d','%d','%s','%s','%d','%s','%s']);

    $balance = novel_get_coin_balance($user_id);
    update_user_meta($user_id, 'coin_balance', $balance);

    return true;
}

/**
 * خرید پکیج سکه — AJAX (ریدایرکت به درگاه)
 */
add_action('wp_ajax_novel_buy_coins', 'novel_buy_coins');
function novel_buy_coins() {
    check_ajax_referer('novel_nonce', 'nonce');
    $user_id = get_current_user_id();
    if (!$user_id) wp_send_json_error(['message' => 'وارد شوید.']);
    if (!novel_is_module_active('coins')) wp_send_json_error(['message' => 'سیستم سکه غیرفعال است.']);

    $package_key = sanitize_text_field($_POST['package'] ?? '');
    $packages    = get_option('novel_coin_packages', []);
    if (empty($packages[$package_key])) wp_send_json_error(['message' => 'پکیج یافت نشد.']);

    $pkg     = $packages[$package_key];
    $coins   = (int)$pkg['coins'];
    $price   = (int)$pkg['price'];

    // ایجاد سفارش
    global $wpdb;
    $order_id = wp_generate_password(12, false);
    set_transient("novel_coin_order_{$order_id}", [
        'user_id'  => $user_id,
        'coins'    => $coins,
        'price'    => $price,
        'package'  => $package_key,
        'created'  => time(),
    ], HOUR_IN_SECONDS);

    // در پروژه واقعی اینجا ریدایرکت به درگاه پرداخت می‌شود
    // فعلاً موک
    $gateway_url = home_url("/?novel_payment_gateway=1&order={$order_id}");

    wp_send_json_success(['redirect' => $gateway_url, 'order_id' => $order_id]);
}

/**
 * تأیید پرداخت سکه (callback از درگاه)
 */
add_action('template_redirect', 'novel_payment_callback');
function novel_payment_callback() {
    if (!isset($_GET['novel_payment_gateway'])) return;

    $order_id = sanitize_text_field($_GET['order'] ?? '');
    $status   = sanitize_text_field($_GET['status'] ?? 'failed');

    $order = get_transient("novel_coin_order_{$order_id}");
    if (!$order) {
        wp_die('سفارش یافت نشد یا منقضی شده است.', 'خطا', ['response' => 404]);
    }

    $redirect_page = get_permalink(get_option('novel_dashboard_page_id')) . '?tab=wallet';

    if ($status !== 'success') {
        delete_transient("novel_coin_order_{$order_id}");
        wp_redirect(add_query_arg('payment', 'failed', $redirect_page));
        exit;
    }

    // تأیید موفق
    novel_add_coins($order['user_id'], $order['coins'],
        "خرید پکیج {$order['package']} — {$order['coins']} سکه",
        'purchase', 0, 0 // ۰ = بدون انقضا
    );

    novel_send_notification($order['user_id'], 'coins',
        "💰 {$order['coins']} سکه به حسابتان اضافه شد",
        "خرید موفق! سکه‌ها در کیف‌پول شما قرار گرفت.",
        $redirect_page
    );

    delete_transient("novel_coin_order_{$order_id}");
    wp_redirect(add_query_arg('payment', 'success', $redirect_page));
    exit;
}

/**
 * تاریخچه تراکنش‌های سکه — AJAX
 */
add_action('wp_ajax_novel_coin_history', 'novel_coin_history');
function novel_coin_history() {
    check_ajax_referer('novel_nonce', 'nonce');
    $user_id = get_current_user_id();
    if (!$user_id) wp_send_json_error();

    $page = max(1, absint($_POST['page'] ?? 1));
    $per  = 20;

    global $wpdb;
    $rows = $wpdb->get_results($wpdb->prepare(
        "SELECT amount, type, description, status, created_at, expires_at
         FROM {$wpdb->prefix}user_coins
         WHERE user_id=%d ORDER BY created_at DESC LIMIT %d OFFSET %d",
        $user_id, $per, ($page - 1) * $per
    ));

    $total   = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->prefix}user_coins WHERE user_id=%d", $user_id));
    $balance = novel_get_coin_balance($user_id);

    wp_send_json_success(['transactions' => $rows, 'total' => $total, 'balance' => $balance, 'has_more' => (($page * $per) < $total)]);
}

// ══════════════════════════════════════════════════════════════════════════════
// ██████████████████  بخش SEARCH — جستجوی پیشرفته  ████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

add_action('wp_ajax_nopriv_novel_search', 'novel_advanced_search');
add_action('wp_ajax_novel_search', 'novel_advanced_search');
function novel_advanced_search() {
    check_ajax_referer('novel_nonce', 'nonce');

    $q           = sanitize_text_field($_POST['q'] ?? '');
    $genre       = absint($_POST['genre'] ?? 0);
    $type        = sanitize_text_field($_POST['novel_type'] ?? '');
    $status      = absint($_POST['status'] ?? 0);
    $age_rating  = sanitize_text_field($_POST['age_rating'] ?? '');
    $sort        = sanitize_text_field($_POST['sort'] ?? 'relevance');
    $page        = max(1, absint($_POST['page'] ?? 1));
    $per         = 12;

    $args = [
        'post_type'      => 'novel',
        'post_status'    => 'publish',
        'posts_per_page' => $per,
        'paged'          => $page,
    ];

    if ($q) $args['s'] = $q;

    $meta_query = [];
    if ($type) $meta_query[] = ['key' => 'novel_type', 'value' => $type];
    if ($age_rating) $meta_query[] = ['key' => 'novel_age_rating', 'value' => $age_rating];
    if (!empty($meta_query)) $args['meta_query'] = $meta_query;

    $tax_query = [];
    if ($genre) $tax_query[] = ['taxonomy' => 'genre', 'terms' => [$genre], 'field' => 'term_id'];
    if ($status) $tax_query[] = ['taxonomy' => 'novel_status', 'terms' => [$status], 'field' => 'term_id'];
    if (!empty($tax_query)) $args['tax_query'] = $tax_query;

    // مرتب‌سازی
    switch ($sort) {
        case 'newest':     $args['orderby'] = 'date';            $args['order'] = 'DESC'; break;
        case 'popular':    $args['meta_key'] = 'novel_followers'; $args['orderby'] = 'meta_value_num'; $args['order'] = 'DESC'; break;
        case 'top_rated':  $args['meta_key'] = 'novel_rating';   $args['orderby'] = 'meta_value_num'; $args['order'] = 'DESC'; break;
        case 'most_read':  $args['meta_key'] = 'total_views';    $args['orderby'] = 'meta_value_num'; $args['order'] = 'DESC'; break;
    }

    $query   = new WP_Query($args);
    $results = [];

    foreach ($query->posts as $post) {
        $genres      = wp_get_post_terms($post->ID, 'genre', ['fields' => 'names']);
        $status_term = wp_get_post_terms($post->ID, 'novel_status', ['fields' => 'names']);
        $results[]   = [
            'id'          => $post->ID,
            'title'       => $post->post_title,
            'excerpt'     => wp_trim_words($post->post_content, 20),
            'url'         => get_permalink($post->ID),
            'thumb'       => get_the_post_thumbnail_url($post->ID, 'medium') ?: '',
            'rating'      => (float)get_post_meta($post->ID, 'novel_rating', true),
            'followers'   => (int)get_post_meta($post->ID, 'novel_followers', true),
            'novel_type'  => get_post_meta($post->ID, 'novel_type', true),
            'genres'      => $genres,
            'status'      => $status_term[0] ?? '',
        ];
    }

    // Autocomplete suggestions (فقط صفحه اول)
    $suggestions = [];
    if ($q && $page === 1) {
        $suggest_args = ['post_type' => 'novel', 's' => $q, 'posts_per_page' => 5, 'fields' => ['ID','post_title']];
        $suggest_query = new WP_Query($suggest_args);
        foreach ($suggest_query->posts as $p) {
            $suggestions[] = ['id' => $p->ID, 'title' => $p->post_title, 'url' => get_permalink($p->ID), 'thumb' => get_the_post_thumbnail_url($p->ID, 'thumbnail') ?: ''];
        }
    }

    wp_send_json_success([
        'results'     => $results,
        'total'       => $query->found_posts,
        'pages'       => $query->max_num_pages,
        'has_more'    => ($page < $query->max_num_pages),
        'suggestions' => $suggestions,
    ]);
}

/**
 * پیشنهادهای جستجو — AJAX (زنده)
 */
add_action('wp_ajax_nopriv_novel_search_suggest', 'novel_search_suggest');
add_action('wp_ajax_novel_search_suggest', 'novel_search_suggest');
function novel_search_suggest() {
    check_ajax_referer('novel_nonce', 'nonce');
    $q = sanitize_text_field($_POST['q'] ?? '');
    if (mb_strlen($q) < 2) wp_send_json_success(['items' => []]);

    $cache_key = 'novel_suggest_' . md5($q);
    $cached    = get_transient($cache_key);
    if ($cached !== false) wp_send_json_success(['items' => $cached]);

    $posts = get_posts(['post_type' => 'novel', 's' => $q, 'posts_per_page' => 8, 'post_status' => 'publish']);
    $items = [];
    foreach ($posts as $p) {
        $items[] = [
            'title'  => $p->post_title,
            'url'    => get_permalink($p->ID),
            'thumb'  => get_the_post_thumbnail_url($p->ID, 'thumbnail') ?: '',
            'rating' => (float)get_post_meta($p->ID, 'novel_rating', true),
            'type'   => get_post_meta($p->ID, 'novel_type', true),
        ];
    }

    set_transient($cache_key, $items, 10 * MINUTE_IN_SECONDS);
    wp_send_json_success(['items' => $items]);
}

// ══════════════════════════════════════════════════════════════════════════════
// ██████████████████  بخش LIBRARY — کتابخانه و تاریخچه  ████████████████████
// ══════════════════════════════════════════════════════════════════════════════

/**
 * دریافت کتابخانه کاربر — AJAX
 */
add_action('wp_ajax_novel_get_library', 'novel_get_library');
function novel_get_library() {
    check_ajax_referer('novel_nonce', 'nonce');
    $user_id = get_current_user_id();
    if (!$user_id) wp_send_json_error(['message' => 'وارد شوید.']);

    $status = sanitize_text_field($_POST['status'] ?? '');
    $page   = max(1, absint($_POST['page'] ?? 1));
    $per    = 20;

    global $wpdb;
    $where = $wpdb->prepare("WHERE l.user_id=%d", $user_id);
    if ($status) $where .= $wpdb->prepare(" AND l.status=%s", $status);

    $total = (int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}user_library l {$where}");

    $rows = $wpdb->get_results(
        "SELECT l.*, l.last_chapter_id FROM {$wpdb->prefix}user_library l {$where}
         ORDER BY l.updated_at DESC LIMIT {$per} OFFSET " . (($page - 1) * $per)
    );

    $items = [];
    foreach ($rows as $r) {
        $post      = get_post($r->novel_id);
        if (!$post) continue;
        $chapters  = (int)$wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}posts WHERE post_type='chapter' AND post_status='publish'
             AND ID IN (SELECT post_id FROM {$wpdb->prefix}postmeta WHERE meta_key='chapter_novel_id' AND meta_value=%d)",
            $r->novel_id
        ));
        $last_chapter_title = $r->last_chapter_id ? get_the_title($r->last_chapter_id) : '';
        $items[] = [
            'novel_id'          => $r->novel_id,
            'title'             => $post->post_title,
            'thumb'             => get_the_post_thumbnail_url($r->novel_id, 'medium') ?: '',
            'url'               => get_permalink($r->novel_id),
            'status'            => $r->status,
            'total_chapters'    => $chapters,
            'last_chapter_id'   => $r->last_chapter_id,
            'last_chapter_title'=> $last_chapter_title,
            'last_chapter_url'  => $r->last_chapter_id ? get_permalink($r->last_chapter_id) : '',
            'updated_at'        => $r->updated_at,
            'updated_ago'       => novel_time_ago($r->updated_at),
            'novel_rating'      => (float)get_post_meta($r->novel_id, 'novel_rating', true),
        ];
    }

    wp_send_json_success(['items' => $items, 'total' => $total, 'has_more' => (($page * $per) < $total)]);
}

/**
 * دریافت تاریخچه خواندن — AJAX
 */
add_action('wp_ajax_novel_get_history', 'novel_get_history');
function novel_get_history() {
    check_ajax_referer('novel_nonce', 'nonce');
    $user_id = get_current_user_id();
    if (!$user_id) wp_send_json_error();
    if (!novel_is_module_active('history')) wp_send_json_error(['message' => 'ماژول غیرفعال است.']);

    $page = max(1, absint($_POST['page'] ?? 1));
    $per  = 30;

    global $wpdb;
    $rows = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}reading_history WHERE user_id=%d ORDER BY read_at DESC LIMIT %d OFFSET %d",
        $user_id, $per, ($page - 1) * $per
    ));
    $total = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->prefix}reading_history WHERE user_id=%d", $user_id));

    $items = [];
    foreach ($rows as $r) {
        $chapter = get_post($r->chapter_id);
        $novel   = get_post($r->novel_id);
        if (!$chapter || !$novel) continue;
        $items[] = [
            'chapter_id'    => $r->chapter_id,
            'chapter_title' => $chapter->post_title,
            'chapter_url'   => get_permalink($r->chapter_id),
            'novel_id'      => $r->novel_id,
            'novel_title'   => $novel->post_title,
            'novel_url'     => get_permalink($r->novel_id),
            'novel_thumb'   => get_the_post_thumbnail_url($r->novel_id, 'thumbnail') ?: '',
            'progress'      => (int)$r->progress,
            'read_ago'      => novel_time_ago($r->read_at),
            'read_at'       => $r->read_at,
        ];
    }

    wp_send_json_success(['items' => $items, 'total' => $total, 'has_more' => (($page * $per) < $total)]);
}

/**
 * پاک‌کردن تاریخچه — AJAX
 */
add_action('wp_ajax_novel_clear_history', 'novel_clear_history');
function novel_clear_history() {
    check_ajax_referer('novel_nonce', 'nonce');
    $user_id = get_current_user_id();
    if (!$user_id) wp_send_json_error();

    global $wpdb;
    $wpdb->delete($wpdb->prefix . 'reading_history', ['user_id' => $user_id], ['%d']);
    wp_send_json_success(['message' => 'تاریخچه پاک شد ✅']);
}

// ══════════════════════════════════════════════════════════════════════════════
// ██████████████████  بخش POLLS — نظرسنجی‌ها  █████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

add_action('wp_ajax_nopriv_novel_get_poll', 'novel_get_poll');
add_action('wp_ajax_novel_get_poll', 'novel_get_poll');
function novel_get_poll() {
    check_ajax_referer('novel_nonce', 'nonce');
    $novel_id = absint($_POST['novel_id'] ?? 0);
    $user_id  = get_current_user_id();

    global $wpdb;
    $poll = $wpdb->get_row($wpdb->prepare(
        "SELECT p.*, GROUP_CONCAT(o.id, ':', o.option_text, ':', o.votes ORDER BY o.id SEPARATOR '||') as options_raw
         FROM {$wpdb->prefix}polls p
         LEFT JOIN {$wpdb->prefix}poll_options o ON p.id=o.poll_id
         WHERE p.novel_id=%d AND p.status='active' AND (p.expires_at IS NULL OR p.expires_at>NOW())
         GROUP BY p.id
         ORDER BY p.created_at DESC LIMIT 1",
        $novel_id
    ));

    if (!$poll) wp_send_json_success(['poll' => null]);

    $options = [];
    foreach (explode('||', $poll->options_raw) as $raw) {
        [$opt_id, $text, $votes] = explode(':', $raw, 3);
        $options[] = ['id' => (int)$opt_id, 'text' => $text, 'votes' => (int)$votes];
    }

    $my_vote = $user_id ? (int)$wpdb->get_var($wpdb->prepare(
        "SELECT option_id FROM {$wpdb->prefix}poll_votes WHERE poll_id=%d AND user_id=%d",
        $poll->id, $user_id
    )) : 0;

    $total_votes = array_sum(array_column($options, 'votes'));

    wp_send_json_success([
        'poll' => [
            'id'          => (int)$poll->id,
            'question'    => $poll->question,
            'options'     => $options,
            'total_votes' => $total_votes,
            'my_vote'     => $my_vote,
            'expires_at'  => $poll->expires_at,
        ]
    ]);
}

add_action('wp_ajax_novel_vote_poll', 'novel_vote_poll');
function novel_vote_poll() {
    check_ajax_referer('novel_nonce', 'nonce');
    $user_id = get_current_user_id();
    if (!$user_id) wp_send_json_error(['message' => 'وارد شوید.']);

    $poll_id   = absint($_POST['poll_id'] ?? 0);
    $option_id = absint($_POST['option_id'] ?? 0);

    global $wpdb;
    $exists = $wpdb->get_var($wpdb->prepare(
        "SELECT id FROM {$wpdb->prefix}poll_votes WHERE poll_id=%d AND user_id=%d",
        $poll_id, $user_id
    ));
    if ($exists) wp_send_json_error(['message' => 'قبلاً رأی داده‌اید.']);

    // اعتبارسنجی option
    $option = $wpdb->get_row($wpdb->prepare("SELECT id FROM {$wpdb->prefix}poll_options WHERE id=%d AND poll_id=%d", $option_id, $poll_id));
    if (!$option) wp_send_json_error(['message' => 'گزینه نامعتبر.']);

    $wpdb->insert($wpdb->prefix . 'poll_votes', ['poll_id' => $poll_id, 'option_id' => $option_id, 'user_id' => $user_id, 'voted_at' => current_time('mysql')], ['%d','%d','%d','%s']);
    $wpdb->query($wpdb->prepare("UPDATE {$wpdb->prefix}poll_options SET votes=votes+1 WHERE id=%d", $option_id));

    $options = $wpdb->get_results($wpdb->prepare("SELECT id, option_text, votes FROM {$wpdb->prefix}poll_options WHERE poll_id=%d ORDER BY id", $poll_id));
    $total   = array_sum(array_column($options, 'votes'));

    wp_send_json_success(['options' => $options, 'total_votes' => $total, 'my_vote' => $option_id]);
}

// ══════════════════════════════════════════════════════════════════════════════
// ██████████████████  بخش QUIZ — کوئیز  ███████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

add_action('wp_ajax_novel_get_daily_quiz', 'novel_get_daily_quiz');
add_action('wp_ajax_nopriv_novel_get_daily_quiz', 'novel_get_daily_quiz');
function novel_get_daily_quiz() {
    check_ajax_referer('novel_nonce', 'nonce');
    if (!novel_is_module_active('quiz')) wp_send_json_error(['message' => 'ماژول غیرفعال است.']);

    global $wpdb;
    $quiz = $wpdb->get_row(
        "SELECT * FROM {$wpdb->prefix}quizzes WHERE is_active=1 AND quiz_date=CURDATE() LIMIT 1"
    );
    if (!$quiz) wp_send_json_success(['quiz' => null, 'message' => 'امروز کوئیزی موجود نیست.']);

    $user_id = get_current_user_id();
    $participated = false;
    if ($user_id) {
        $participated = (bool)$wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}quiz_attempts WHERE quiz_id=%d AND user_id=%d",
            $quiz->id, $user_id
        ));
    }

    $questions = $wpdb->get_results($wpdb->prepare(
        "SELECT id, question_text, option_a, option_b, option_c, option_d FROM {$wpdb->prefix}quiz_questions
         WHERE quiz_id=%d ORDER BY question_order",
        $quiz->id
    ));

    wp_send_json_success([
        'quiz' => [
            'id'           => (int)$quiz->id,
            'title'        => $quiz->title,
            'questions'    => $questions,
            'time_per_q'   => (int)get_option('novel_quiz_time_per_question', 20),
            'participated' => $participated,
        ]
    ]);
}

add_action('wp_ajax_novel_submit_quiz', 'novel_submit_quiz');
function novel_submit_quiz() {
    check_ajax_referer('novel_nonce', 'nonce');
    $user_id = get_current_user_id();
    if (!$user_id || !novel_is_email_verified($user_id)) {
        wp_send_json_error(['message' => 'ابتدا ایمیل تأیید کنید.']);
    }
    if (!novel_is_module_active('quiz')) wp_send_json_error(['message' => 'ماژول غیرفعال است.']);

    $quiz_id = absint($_POST['quiz_id'] ?? 0);
    $answers = (array)($_POST['answers'] ?? []);

    global $wpdb;

    $already = $wpdb->get_var($wpdb->prepare(
        "SELECT id FROM {$wpdb->prefix}quiz_attempts WHERE quiz_id=%d AND user_id=%d",
        $quiz_id, $user_id
    ));
    if ($already) wp_send_json_error(['message' => 'قبلاً شرکت کرده‌اید.']);

    // محاسبه نمره
    $questions = $wpdb->get_results($wpdb->prepare(
        "SELECT id, correct_answer FROM {$wpdb->prefix}quiz_questions WHERE quiz_id=%d",
        $quiz_id
    ));
    $total   = count($questions);
    $correct = 0;
    $answer_log = [];

    foreach ($questions as $q) {
        $my_answer  = sanitize_text_field($answers[$q->id] ?? '');
        $is_correct = ($my_answer === $q->correct_answer);
        if ($is_correct) $correct++;
        $answer_log[$q->id] = ['answer' => $my_answer, 'correct' => $is_correct];
    }

    $score = $total > 0 ? round(($correct / $total) * 100) : 0;
    $time_spent = absint($_POST['time_spent'] ?? 0);

    $attempt_id = $wpdb->insert($wpdb->prefix . 'quiz_attempts', [
        'quiz_id'    => $quiz_id,
        'user_id'    => $user_id,
        'score'      => $score,
        'correct'    => $correct,
        'total'      => $total,
        'time_spent' => $time_spent,
        'attempted_at'=> current_time('mysql'),
    ], ['%d','%d','%d','%d','%d','%d','%s']);

    // ذخیره پاسخ‌ها
    foreach ($answer_log as $qid => $a) {
        $wpdb->insert($wpdb->prefix . 'quiz_answers', [
            'attempt_id'  => $wpdb->insert_id,
            'question_id' => $qid,
            'user_answer' => $a['answer'],
            'is_correct'  => $a['correct'] ? 1 : 0,
        ], ['%d','%d','%s','%d']);
    }

    // پاداش سکه بر اساس رتبه‌بندی
    $prizes = get_option('novel_quiz_prizes', ['1st' => 50, '2nd' => 30, '3rd' => 20, 'participant' => 2]);
    $rank   = novel_get_quiz_rank($quiz_id, $user_id, $score);
    $coins_won = 0;

    if ($rank === 1 && isset($prizes['1st']))           $coins_won = (int)$prizes['1st'];
    elseif ($rank === 2 && isset($prizes['2nd']))       $coins_won = (int)$prizes['2nd'];
    elseif ($rank === 3 && isset($prizes['3rd']))       $coins_won = (int)$prizes['3rd'];
    elseif (isset($prizes['participant']))              $coins_won = (int)$prizes['participant'];

    if ($coins_won > 0) {
        novel_add_coins($user_id, $coins_won, "جایزه کوئیز روزانه — رتبه {$rank}", 'quiz_prize', $quiz_id, 30);
        novel_send_notification($user_id, 'coins', "🏆 {$coins_won} سکه جایزه کوئیز!", "نمره شما: {$score}٪ — رتبه {$rank}");
    }

    wp_send_json_success([
        'score'      => $score,
        'correct'    => $correct,
        'total'      => $total,
        'coins_won'  => $coins_won,
        'rank'       => $rank,
        'answers'    => $answer_log,
    ]);
}

function novel_get_quiz_rank($quiz_id, $user_id, $user_score) {
    global $wpdb;
    $rank = 1 + (int)$wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$wpdb->prefix}quiz_attempts
         WHERE quiz_id=%d AND user_id!=%d AND score>%d",
        $quiz_id, $user_id, $user_score
    ));
    return $rank;
}

// ══════════════════════════════════════════════════════════════════════════════
// ██████████████████  بخش DISCUSSIONS — اتاق گفتگو  ████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

/**
 * ارسال پیام در اتاق گفتگو — AJAX
 */
add_action('wp_ajax_novel_send_chat_message', 'novel_send_chat_message');
function novel_send_chat_message() {
    check_ajax_referer('novel_nonce', 'nonce');
    $user_id = get_current_user_id();
    if (!$user_id || !novel_is_email_verified($user_id)) {
        wp_send_json_error(['message' => 'ابتدا ایمیل تأیید کنید.']);
    }
    if (!novel_is_module_active('discussions')) wp_send_json_error(['message' => 'چت غیرفعال است.']);

    $room_id  = absint($_POST['room_id'] ?? 0);
    $novel_id = absint($_POST['novel_id'] ?? 0);
    $content  = sanitize_textarea_field(mb_substr($_POST['content'] ?? '', 0, (int)get_option('novel_discussion_max_chars', 300)));

    if (empty($content)) wp_send_json_error(['message' => 'پیام خالی است.']);

    // بررسی حداقل فصل‌های خوانده‌شده
    global $wpdb;
    $min_chapters = (int)get_option('novel_discussion_min_chapters', 5);
    if ($novel_id && $min_chapters > 0) {
        $read_count = (int)$wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}reading_history WHERE user_id=%d AND novel_id=%d",
            $user_id, $novel_id
        ));
        if ($read_count < $min_chapters) {
            wp_send_json_error(['message' => "برای چت باید حداقل {$min_chapters} فصل بخوانید."]);
        }
    }

    // بررسی بلاک
    $muted = $wpdb->get_var($wpdb->prepare(
        "SELECT id FROM {$wpdb->prefix}discussion_mutes WHERE room_id=%d AND user_id=%d AND (expires_at IS NULL OR expires_at>NOW())",
        $room_id, $user_id
    ));
    if ($muted) wp_send_json_error(['message' => 'شما در این اتاق بلاک هستید.']);

    // Rate limit: ۱ پیام / ۵ ثانیه
    $rate_key = 'novel_chat_rate_' . $user_id;
    if (get_transient($rate_key)) wp_send_json_error(['message' => '۵ ثانیه صبر کنید.', 'wait' => 5]);
    set_transient($rate_key, 1, 5);

    $ttl_hours  = (int)get_option('novel_discussion_msg_ttl', 48);
    $expires_at = date('Y-m-d H:i:s', strtotime("+{$ttl_hours} hours"));

    $wpdb->insert($wpdb->prefix . 'discussion_messages', [
        'room_id'    => $room_id,
        'user_id'    => $user_id,
        'content'    => $content,
        'expires_at' => $expires_at,
        'created_at' => current_time('mysql'),
    ], ['%d','%d','%s','%s','%s']);

    $user = get_userdata($user_id);

    wp_send_json_success([
        'message' => [
            'id'         => $wpdb->insert_id,
            'content'    => $content,
            'user_id'    => $user_id,
            'username'   => $user->display_name,
            'avatar'     => novel_get_avatar($user_id, 32),
            'badges'     => novel_get_user_badge($user_id),
            'created_at' => current_time('mysql'),
        ]
    ]);
}

/**
 * دریافت پیام‌های اتاق — AJAX (polling)
 */
add_action('wp_ajax_nopriv_novel_get_chat_messages', 'novel_get_chat_messages');
add_action('wp_ajax_novel_get_chat_messages', 'novel_get_chat_messages');
function novel_get_chat_messages() {
    check_ajax_referer('novel_nonce', 'nonce');
    $room_id    = absint($_POST['room_id'] ?? 0);
    $after_id   = absint($_POST['after_id'] ?? 0);

    global $wpdb;
    $where = $wpdb->prepare("WHERE room_id=%d AND expires_at>NOW()", $room_id);
    if ($after_id) $where .= $wpdb->prepare(" AND id>%d", $after_id);

    $rows = $wpdb->get_results("{$wpdb->prefix}discussion_messages is missing" ?
        "SELECT m.*, u.display_name as username FROM {$wpdb->prefix}discussion_messages m
         LEFT JOIN {$wpdb->users} u ON m.user_id=u.ID
         {$where} ORDER BY m.created_at ASC LIMIT 50" :
        "SELECT m.*, u.display_name as username FROM {$wpdb->prefix}discussion_messages m
         LEFT JOIN {$wpdb->users} u ON m.user_id=u.ID
         {$where} ORDER BY m.created_at ASC LIMIT 50"
    );

    $messages = array_map(function($r) {
        return [
            'id'         => (int)$r->id,
            'content'    => $r->content,
            'user_id'    => (int)$r->user_id,
            'username'   => $r->username ?: 'کاربر',
            'avatar'     => novel_get_avatar($r->user_id, 32),
            'created_at' => $r->created_at,
            'time_ago'   => novel_time_ago($r->created_at),
        ];
    }, $rows ?: []);

    // آپدیت آنلاین بودن کاربر
    $uid = get_current_user_id();
    if ($uid) {
        $wpdb->query($wpdb->prepare(
            "INSERT INTO {$wpdb->prefix}discussion_rooms (id, online_count) VALUES(%d, 1)
             ON DUPLICATE KEY UPDATE online_count=online_count",
            $room_id
        ));
        update_user_meta($uid, 'novel_last_active', current_time('timestamp'));
    }

    wp_send_json_success(['messages' => $messages]);
}

// ══════════════════════════════════════════════════════════════════════════════
// ██████████████████  بخش ACHIEVEMENTS — دستاوردها  ████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

/**
 * لیست تمام دستاوردهای ممکن
 */
function novel_get_all_achievements() {
    return [
        'first_comment'     => ['icon' => '💬', 'title' => 'اولین قدم', 'desc' => 'اولین دیدگاه را ارسال کردید', 'coins' => 5],
        'commenter_100'     => ['icon' => '✍️', 'title' => 'نویسنده‌ی کامنت', 'desc' => '۱۰۰ دیدگاه ارسال کردید', 'coins' => 20],
        'commenter_500'     => ['icon' => '🏆', 'title' => 'افسانه‌ی کامنت', 'desc' => '۵۰۰ دیدگاه ارسال کردید', 'coins' => 50],
        'first_review'      => ['icon' => '⭐', 'title' => 'منتقد نو', 'desc' => 'اولین نقد را نوشتید', 'coins' => 10],
        'first_theory'      => ['icon' => '🧠', 'title' => 'تئوریسین', 'desc' => 'اولین تئوری را ارسال کردید', 'coins' => 10],
        'library_10'        => ['icon' => '📚', 'title' => 'کتابخوان', 'desc' => '۱۰ رمان به کتابخانه اضافه کردید', 'coins' => 15],
        'library_50'        => ['icon' => '🗄️', 'title' => 'کتابدار', 'desc' => '۵۰ رمان در کتابخانه دارید', 'coins' => 30],
        'read_1_novel'      => ['icon' => '📖', 'title' => 'خواننده', 'desc' => 'یک رمان را کامل خواندید', 'coins' => 20],
        'read_10_novels'    => ['icon' => '📕', 'title' => 'خواننده حرفه‌ای', 'desc' => '۱۰ رمان کامل خواندید', 'coins' => 50],
        'quiz_winner'       => ['icon' => '🥇', 'title' => 'قهرمان کوئیز', 'desc' => 'اول شدید در یک کوئیز', 'coins' => 30],
        'follower_100'      => ['icon' => '👥', 'title' => 'محبوب', 'desc' => '۱۰۰ دنبال‌کننده دارید', 'coins' => 50],
        'email_verified'    => ['icon' => '✅', 'title' => 'تأیید شده', 'desc' => 'ایمیل خود را تأیید کردید', 'coins' => 5],
        'profile_complete'  => ['icon' => '🎨', 'title' => 'پروفایل کامل', 'desc' => 'پروفایل خود را تکمیل کردید', 'coins' => 10],
    ];
}

/**
 * بررسی و اهدای دستاورد
 */
function novel_check_achievement($user_id, $achievement_key) {
    if (!novel_is_module_active('achievements')) return false;

    $all = novel_get_all_achievements();
    if (!isset($all[$achievement_key])) return false;

    global $wpdb;
    $exists = $wpdb->get_var($wpdb->prepare(
        "SELECT id FROM {$wpdb->prefix}user_achievements WHERE user_id=%d AND achievement_key=%s",
        $user_id, $achievement_key
    ));
    if ($exists) return false; // قبلاً گرفته

    $ach = $all[$achievement_key];
    $wpdb->insert($wpdb->prefix . 'user_achievements', [
        'user_id'         => $user_id,
        'achievement_key' => $achievement_key,
        'earned_at'       => current_time('mysql'),
    ], ['%d','%s','%s']);

    if ($ach['coins'] > 0) {
        novel_add_coins($user_id, $ach['coins'], "دستاورد: {$ach['title']}", 'achievement', 0, 365);
    }

    novel_send_notification($user_id, 'achievement',
        "{$ach['icon']} دستاورد جدید: {$ach['title']}",
        $ach['desc'],
        ''
    );

    return true;
}

/**
 * دریافت دستاوردهای کاربر — AJAX
 */
add_action('wp_ajax_novel_get_achievements', 'novel_get_achievements');
add_action('wp_ajax_nopriv_novel_get_achievements', 'novel_get_achievements');
function novel_get_achievements() {
    check_ajax_referer('novel_nonce', 'nonce');
    $target_id = absint($_POST['user_id'] ?? get_current_user_id());

    global $wpdb;
    $earned = $wpdb->get_results($wpdb->prepare(
        "SELECT achievement_key, earned_at FROM {$wpdb->prefix}user_achievements WHERE user_id=%d",
        $target_id
    ));
    $earned_keys = array_column($earned, 'earned_at', 'achievement_key');
    $all         = novel_get_all_achievements();
    $result      = [];

    foreach ($all as $key => $ach) {
        $result[] = [
            'key'       => $key,
            'icon'      => $ach['icon'],
            'title'     => $ach['title'],
            'desc'      => $ach['desc'],
            'coins'     => $ach['coins'],
            'earned'    => isset($earned_keys[$key]),
            'earned_at' => $earned_keys[$key] ?? null,
        ];
    }

    wp_send_json_success(['achievements' => $result, 'earned_count' => count($earned_keys), 'total' => count($all)]);
}

// ══════════════════════════════════════════════════════════════════════════════
// ██████████████████  بخش RANKINGS — رتبه‌بندی‌ها  █████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

add_action('wp_ajax_nopriv_novel_get_rankings', 'novel_get_rankings');
add_action('wp_ajax_novel_get_rankings', 'novel_get_rankings');
function novel_get_rankings() {
    check_ajax_referer('novel_nonce', 'nonce');
    if (!novel_is_module_active('rankings')) wp_send_json_error();

    $tab    = sanitize_text_field($_POST['tab'] ?? 'weekly_views');
    $period = sanitize_text_field($_POST['period'] ?? 'week');
    $limit  = min(50, max(10, absint($_POST['limit'] ?? 20)));

    $cache_key = "novel_rankings_{$tab}_{$period}_{$limit}";
    $cached    = get_transient($cache_key);
    if ($cached !== false) wp_send_json_success($cached);

    global $wpdb;
    $results = [];

    if ($tab === 'weekly_views' || $tab === 'daily_views' || $tab === 'monthly_views') {
        $col   = str_replace('_views', '_view_count', $tab); // weekly_view_count etc
        $meta_key = $period === 'week' ? 'weekly_views' : ($period === 'day' ? 'daily_views' : 'monthly_views');

        $posts = get_posts([
            'post_type'      => 'novel',
            'post_status'    => 'publish',
            'posts_per_page' => $limit,
            'meta_key'       => $meta_key,
            'orderby'        => 'meta_value_num',
            'order'          => 'DESC',
            'meta_query'     => [['key' => $meta_key, 'type' => 'NUMERIC']],
        ]);
        foreach ($posts as $i => $p) {
            $results[] = [
                'rank'      => $i + 1,
                'id'        => $p->ID,
                'title'     => $p->post_title,
                'url'       => get_permalink($p->ID),
                'thumb'     => get_the_post_thumbnail_url($p->ID, 'thumbnail') ?: '',
                'views'     => novel_format_number((int)get_post_meta($p->ID, $meta_key, true)),
                'rating'    => (float)get_post_meta($p->ID, 'novel_rating', true),
                'followers' => novel_format_number((int)get_post_meta($p->ID, 'novel_followers', true)),
                'author'    => get_the_author_meta('display_name', $p->post_author),
            ];
        }
    } elseif ($tab === 'top_commenters') {
        $users = get_users(['meta_key' => 'novel_comment_total', 'orderby' => 'meta_value_num', 'order' => 'DESC', 'number' => $limit]);
        foreach ($users as $i => $u) {
            $results[] = [
                'rank'    => $i + 1,
                'user_id' => $u->ID,
                'name'    => $u->display_name,
                'avatar'  => novel_get_avatar($u->ID, 40),
                'url'     => get_author_posts_url($u->ID),
                'comments'=> novel_format_number((int)get_user_meta($u->ID, 'novel_comment_total', true)),
                'badges'  => novel_get_user_badge($u->ID),
            ];
        }
    } elseif ($tab === 'top_authors') {
        $users = get_users(['role' => 'author', 'meta_key' => 'novel_total_reads', 'orderby' => 'meta_value_num', 'order' => 'DESC', 'number' => $limit]);
        foreach ($users as $i => $u) {
            $novel_count = count(get_posts(['post_type' => 'novel', 'author' => $u->ID, 'post_status' => 'publish', 'fields' => 'ids', 'posts_per_page' => -1]));
            $results[]   = [
                'rank'        => $i + 1,
                'user_id'     => $u->ID,
                'name'        => $u->display_name,
                'avatar'      => novel_get_avatar($u->ID, 40),
                'url'         => get_author_posts_url($u->ID),
                'novel_count' => $novel_count,
                'total_reads' => novel_format_number((int)get_user_meta($u->ID, 'novel_total_reads', true)),
                'badges'      => novel_get_user_badge($u->ID),
            ];
        }
    }

    $data = ['results' => $results, 'tab' => $tab, 'period' => $period];
    set_transient($cache_key, $data, 30 * MINUTE_IN_SECONDS);
    wp_send_json_success($data);
}

// ══════════════════════════════════════════════════════════════════════════════
// ██████████████████  بخش PREDICTIONS — پیش‌بینی داستان  ███████████████████
// ══════════════════════════════════════════════════════════════════════════════

add_action('wp_ajax_novel_get_predictions', 'novel_get_predictions');
add_action('wp_ajax_nopriv_novel_get_predictions', 'novel_get_predictions');
function novel_get_predictions() {
    check_ajax_referer('novel_nonce', 'nonce');
    if (!novel_is_module_active('predictions')) wp_send_json_error();

    $novel_id = absint($_POST['novel_id'] ?? 0);
    $user_id  = get_current_user_id();
    $page     = max(1, absint($_POST['page'] ?? 1));
    $per      = 10;

    global $wpdb;
    $table   = $wpdb->prefix . 'story_predictions';
    $total   = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$table} WHERE novel_id=%d", $novel_id));
    $rows    = $wpdb->get_results($wpdb->prepare(
        "SELECT p.*, u.display_name, COUNT(v.id) as vote_count FROM {$table} p
         LEFT JOIN {$wpdb->users} u ON p.user_id=u.ID
         LEFT JOIN {$wpdb->prefix}prediction_votes v ON v.prediction_id=p.id
         WHERE p.novel_id=%d
         GROUP BY p.id ORDER BY vote_count DESC, p.created_at DESC
         LIMIT %d OFFSET %d",
        $novel_id, $per, ($page - 1) * $per
    ));

    $predictions = array_map(function($r) use ($user_id, $wpdb) {
        $my_vote = $user_id ? (bool)$wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}prediction_votes WHERE prediction_id=%d AND user_id=%d",
            $r->id, $user_id
        )) : false;
        return [
            'id'            => (int)$r->id,
            'content'       => $r->content,
            'user_name'     => $r->display_name,
            'user_id'       => (int)$r->user_id,
            'avatar'        => novel_get_avatar($r->user_id, 36),
            'vote_count'    => (int)$r->vote_count,
            'my_vote'       => $my_vote,
            'is_correct'    => (bool)$r->is_correct,
            'revealed_at'   => $r->revealed_at,
            'created_ago'   => novel_time_ago($r->created_at),
        ];
    }, $rows);

    wp_send_json_success(['predictions' => $predictions, 'total' => $total, 'has_more' => (($page * $per) < $total)]);
}

add_action('wp_ajax_novel_submit_prediction', 'novel_submit_prediction');
function novel_submit_prediction() {
    check_ajax_referer('novel_nonce', 'nonce');
    $user_id = get_current_user_id();
    if (!$user_id) wp_send_json_error(['message' => 'وارد شوید.']);
    if (!novel_is_module_active('predictions')) wp_send_json_error();

    $novel_id = absint($_POST['novel_id'] ?? 0);
    $content  = sanitize_textarea_field(mb_substr($_POST['content'] ?? '', 0, 300));
    if (mb_strlen($content) < 20) wp_send_json_error(['message' => 'پیش‌بینی حداقل ۲۰ کاراکتر باشد.']);

    // حداکثر ۳ پیش‌بینی / رمان / کاربر
    global $wpdb;
    $count = (int)$wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$wpdb->prefix}story_predictions WHERE novel_id=%d AND user_id=%d",
        $novel_id, $user_id
    ));
    if ($count >= 3) wp_send_json_error(['message' => 'حداکثر ۳ پیش‌بینی برای هر رمان مجاز است.']);

    $wpdb->insert($wpdb->prefix . 'story_predictions', [
        'novel_id'   => $novel_id,
        'user_id'    => $user_id,
        'content'    => $content,
        'is_correct' => 0,
        'created_at' => current_time('mysql'),
    ], ['%d','%d','%s','%d','%s']);

    wp_send_json_success(['message' => 'پیش‌بینی ثبت شد ✅', 'id' => $wpdb->insert_id]);
}

add_action('wp_ajax_novel_vote_prediction', 'novel_vote_prediction');
function novel_vote_prediction() {
    check_ajax_referer('novel_nonce', 'nonce');
    $user_id       = get_current_user_id();
    if (!$user_id) wp_send_json_error(['message' => 'وارد شوید.']);
    $prediction_id = absint($_POST['prediction_id'] ?? 0);

    global $wpdb;
    $exists = $wpdb->get_var($wpdb->prepare(
        "SELECT id FROM {$wpdb->prefix}prediction_votes WHERE prediction_id=%d AND user_id=%d",
        $prediction_id, $user_id
    ));

    if ($exists) {
        $wpdb->delete($wpdb->prefix . 'prediction_votes', ['id' => $exists]);
        $voted = false;
    } else {
        $wpdb->insert($wpdb->prefix . 'prediction_votes', ['prediction_id' => $prediction_id, 'user_id' => $user_id, 'created_at' => current_time('mysql')], ['%d','%d','%s']);
        $voted = true;
    }

    $count = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->prefix}prediction_votes WHERE prediction_id=%d", $prediction_id));
    wp_send_json_success(['voted' => $voted, 'count' => $count]);
}

// ══════════════════════════════════════════════════════════════════════════════
// ██████████████████  هوک‌های کمکی  ████████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

/**
 * تأیید ایمیل از لینک
 */
add_action('init', 'novel_process_email_verification');
function novel_process_email_verification() {
    if (!isset($_GET['novel_verify_email'])) return;
    $token = sanitize_text_field($_GET['novel_verify_email']);

    global $wpdb;
    $user = $wpdb->get_row($wpdb->prepare(
        "SELECT user_id, meta_value as expiry FROM {$wpdb->usermeta}
         WHERE meta_key='email_verify_token' AND meta_value!=%s
         AND user_id IN (SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key='email_verify_token' AND meta_value=%s)
         LIMIT 1", '', $token
    ));

    // روش بهتر: مستقیم از meta
    $users = get_users(['meta_key' => 'email_verify_token', 'meta_value' => $token]);
    if (empty($users)) {
        wp_die('لینک نامعتبر است.', 'خطا', ['response' => 404]);
    }

    $user_obj = $users[0];
    $expiry   = (int)get_user_meta($user_obj->ID, 'email_verify_expiry', true);
    if (time() > $expiry) {
        wp_die('لینک منقضی شده است. <a href="' . esc_url(get_permalink(get_option('novel_auth_page_id'))) . '">ارسال مجدد</a>', 'خطا');
    }

    update_user_meta($user_obj->ID, 'email_verified', 1);
    delete_user_meta($user_obj->ID, 'email_verify_token');
    delete_user_meta($user_obj->ID, 'email_verify_expiry');

    // دستاورد تأیید ایمیل
    novel_check_achievement($user_obj->ID, 'email_verified');

    // هدیه سکه اولین ثبت‌نام
    if ((int)get_user_meta($user_obj->ID, 'coin_balance', true) === 0) {
        novel_add_coins($user_obj->ID, 10, 'هدیه خوش‌آمدگویی 🎁', 'welcome_gift', 0, 90);
        novel_send_notification($user_obj->ID, 'coins', '🎁 ۱۰ سکه هدیه!', 'به عنوان خوش‌آمدگویی ۱۰ سکه دریافت کردید.');
    }

    wp_redirect(add_query_arg('email_verified', '1', home_url()));
    exit;
}

/**
 * آپدیت آخرین فعالیت کاربر
 */
add_action('wp_ajax_novel_heartbeat', 'novel_user_heartbeat');
function novel_user_heartbeat() {
    $user_id = get_current_user_id();
    if ($user_id) update_user_meta($user_id, 'novel_last_active', current_time('timestamp'));
    wp_send_json_success();
}

/**
 * دریافت آمار کاربر — AJAX
 */
add_action('wp_ajax_novel_get_user_stats', 'novel_get_user_stats');
function novel_get_user_stats() {
    check_ajax_referer('novel_nonce', 'nonce');
    $target_id = absint($_POST['user_id'] ?? get_current_user_id());
    $user      = get_userdata($target_id);
    if (!$user) wp_send_json_error();

    global $wpdb;

    $privacy = get_user_meta($target_id, 'novel_privacy', true) ?: [];
    $is_own  = (get_current_user_id() === $target_id);

    $library_count = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->prefix}user_library WHERE user_id=%d", $target_id));
    $follow_count  = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->prefix}user_follows WHERE following_id=%d", $target_id));
    $following     = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->prefix}user_follows WHERE follower_id=%d", $target_id));
    $comments      = (int)get_user_meta($target_id, 'novel_comment_total', true);
    $achievements  = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->prefix}user_achievements WHERE user_id=%d", $target_id));

    $is_followed = false;
    $cur         = get_current_user_id();
    if ($cur && $cur !== $target_id) {
        $is_followed = (bool)$wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}user_follows WHERE follower_id=%d AND following_id=%d",
            $cur, $target_id
        ));
    }

    wp_send_json_success([
        'user_id'       => $target_id,
        'display_name'  => $user->display_name,
        'avatar'        => novel_get_avatar($target_id),
        'bio'           => get_user_meta($target_id, 'description', true),
        'badges'        => novel_get_user_badge($target_id),
        'comment_level' => novel_get_comment_level($target_id),
        'library'       => (!empty($privacy['show_library']) || $is_own) ? $library_count : null,
        'followers'     => $follow_count,
        'following'     => $following,
        'comments'      => $comments,
        'achievements'  => $achievements,
        'coin_balance'  => $is_own ? novel_get_coin_balance($target_id) : null,
        'is_followed'   => $is_followed,
        'joined_ago'    => novel_time_ago($user->user_registered),
    ]);
}

/**
 * اِنکوئو email وریفیکیشن در هدر dashboard
 */
add_action('wp_ajax_novel_check_verify_status', 'novel_check_verify_status');
function novel_check_verify_status() {
    check_ajax_referer('novel_nonce', 'nonce');
    $user_id = get_current_user_id();
    wp_send_json_success(['verified' => $user_id ? novel_is_email_verified($user_id) : false]);
}
