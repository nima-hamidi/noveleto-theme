<?php
/**
 * Template Name: صفحه احراز هویت
 */

if (!defined('ABSPATH')) exit;

// اگر لاگین است ریدایرکت
if (is_user_logged_in()) {
    $dashboard = get_option('novel_dashboard_page_id');
    wp_redirect($dashboard ? get_permalink($dashboard) : home_url());
    exit;
}

$action      = sanitize_text_field($_GET['action'] ?? 'login');
$redirect_to = sanitize_url($_GET['redirect_to'] ?? '');
$reset_code  = sanitize_text_field($_GET['reset_code'] ?? '');

get_header();
?>
<main class="auth-page" id="main-content">
    <div class="auth-container">

        <!-- سمت راست: تصویر/برند -->
        <div class="auth-brand">
            <div class="auth-brand-inner">
                <?php $logo = get_option('novel_logo_url',''); ?>
                <?php if ($logo): ?>
                <img src="<?php echo esc_url($logo); ?>" alt="<?php bloginfo('name'); ?>" class="auth-logo">
                <?php else: ?>
                <div class="auth-logo-text"><?php bloginfo('name'); ?></div>
                <?php endif; ?>
                <h2 class="auth-brand-title">به دنیای رمان خوش آمدید</h2>
                <p class="auth-brand-desc"><?php echo esc_html(get_option('novel_site_description','')); ?></p>
                <div class="auth-brand-stats">
                    <?php $stats = novel_get_site_stats(); ?>
                    <div class="auth-stat"><strong><?php echo novel_format_number($stats['novels']); ?></strong> رمان</div>
                    <div class="auth-stat"><strong><?php echo novel_format_number($stats['chapters']); ?></strong> فصل</div>
                    <div class="auth-stat"><strong><?php echo novel_format_number($stats['users']); ?></strong> کاربر</div>
                </div>
            </div>
        </div>

        <!-- سمت چپ: فرم‌ها -->
        <div class="auth-form-wrap">
            <!-- تب‌های ورود / ثبت‌نام -->
            <div class="auth-tabs" role="tablist">
                <button class="auth-tab <?php echo $action==='login'?'active':''; ?>"
                        role="tab" data-tab="login" onclick="switchAuthTab('login')">ورود</button>
                <button class="auth-tab <?php echo $action==='register'?'active':''; ?>"
                        role="tab" data-tab="register" onclick="switchAuthTab('register')">ثبت‌نام</button>
            </div>

            <!-- پیام‌های وضعیت -->
            <div id="auth-message" class="auth-message hidden" role="alert"></div>

            <!-- فرم ورود -->
            <form class="auth-form <?php echo $action==='login'?'active':''; ?>" id="form-login" data-tab="login" novalidate>
                <input type="hidden" name="action" value="novel_login">
                <input type="hidden" name="nonce" value="<?php echo wp_create_nonce('novel_nonce'); ?>">
                <?php if ($redirect_to): ?>
                <input type="hidden" name="redirect_to" value="<?php echo esc_attr($redirect_to); ?>">
                <?php endif; ?>
                <!-- Honeypot -->
                <div style="display:none" aria-hidden="true">
                    <input type="text" name="website" tabindex="-1" autocomplete="off">
                </div>

                <div class="form-group">
                    <label for="login-email" class="form-label">ایمیل یا نام کاربری</label>
                    <div class="input-wrap">
                        <svg class="input-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        <input type="text" id="login-email" name="login" class="form-input" placeholder="ایمیل یا نام کاربری" dir="ltr" autocomplete="username" required>
                    </div>
                    <div class="field-error" id="err-login"></div>
                </div>

                <div class="form-group">
                    <label for="login-pass" class="form-label">
                        رمز عبور
                        <a href="#" class="forgot-link" onclick="switchAuthTab('forgot');return false;">فراموشی رمز عبور؟</a>
                    </label>
                    <div class="input-wrap">
                        <svg class="input-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        <input type="password" id="login-pass" name="password" class="form-input" placeholder="رمز عبور" autocomplete="current-password" required>
                        <button type="button" class="btn-toggle-pass" aria-label="نمایش رمز">👁</button>
                    </div>
                    <div class="field-error" id="err-pass"></div>
                </div>

                <div class="form-group form-check">
                    <label><input type="checkbox" name="remember" value="1"> مرا به خاطر بسپار</label>
                </div>

                <button type="submit" class="btn btn-primary btn-full btn-lg" id="btn-login">
                    <span class="btn-text">ورود به حساب</span>
                    <span class="btn-loading hidden">⏳</span>
                </button>
            </form>

            <!-- فرم ثبت‌نام -->
            <form class="auth-form <?php echo $action==='register'?'active':''; ?>" id="form-register" data-tab="register" novalidate>
                <input type="hidden" name="action" value="novel_register">
                <input type="hidden" name="nonce" value="<?php echo wp_create_nonce('novel_nonce'); ?>">
                <input type="hidden" name="form_start" id="form-start-time">
                <div style="display:none" aria-hidden="true">
                    <input type="text" name="website" tabindex="-1" autocomplete="off">
                </div>

                <div class="form-group">
                    <label for="reg-name" class="form-label">نام نمایشی <small>(۳-۲۰ کاراکتر)</small></label>
                    <div class="input-wrap">
                        <svg class="input-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        <input type="text" id="reg-name" name="display_name" class="form-input" placeholder="نام نمایشی" maxlength="20" required>
                        <span class="name-check-indicator" id="name-check-indicator"></span>
                    </div>
                    <div class="field-error" id="err-name"></div>
                </div>

                <div class="form-group">
                    <label for="reg-email" class="form-label">ایمیل</label>
                    <div class="input-wrap">
                        <svg class="input-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,12 2,6"/></svg>
                        <input type="email" id="reg-email" name="email" class="form-input" placeholder="ایمیل" dir="ltr" autocomplete="email" required>
                    </div>
                    <div class="field-error" id="err-email"></div>
                </div>

                <div class="form-group">
                    <label for="reg-pass" class="form-label">رمز عبور <small>(حداقل ۸ کاراکتر + عدد)</small></label>
                    <div class="input-wrap">
                        <svg class="input-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        <input type="password" id="reg-pass" name="password" class="form-input" placeholder="رمز عبور" autocomplete="new-password" required>
                        <button type="button" class="btn-toggle-pass" aria-label="نمایش رمز">👁</button>
                    </div>
                    <div class="password-strength" id="pass-strength">
                        <div class="strength-bar"><div class="strength-fill" id="strength-fill"></div></div>
                        <span class="strength-label" id="strength-label"></span>
                    </div>
                    <div class="field-error" id="err-reg-pass"></div>
                </div>

                <div class="form-group">
                    <label for="reg-pass2" class="form-label">تکرار رمز عبور</label>
                    <div class="input-wrap">
                        <input type="password" id="reg-pass2" class="form-input" placeholder="تکرار رمز عبور" autocomplete="new-password" required>
                    </div>
                    <div class="field-error" id="err-pass2"></div>
                </div>

                <div class="form-group form-check">
                    <label>
                        <input type="checkbox" name="agree_terms" id="agree-terms" required>
                        <a href="<?php echo esc_url(get_permalink(get_option('novel_rules_page_id'))); ?>" target="_blank">قوانین سایت</a> را خوانده‌ام و می‌پذیرم.
                    </label>
                    <div class="field-error" id="err-terms"></div>
                </div>

                <button type="submit" class="btn btn-primary btn-full btn-lg" id="btn-register">
                    <span class="btn-text">🎉 ثبت‌نام رایگان</span>
                    <span class="btn-loading hidden">⏳</span>
                </button>
            </form>

            <!-- فراموشی رمز عبور -->
            <form class="auth-form <?php echo $action==='forgot'?'active':''; ?>" id="form-forgot" data-tab="forgot" novalidate>
                <input type="hidden" name="action" value="novel_forgot_password">
                <input type="hidden" name="nonce" value="<?php echo wp_create_nonce('novel_nonce'); ?>">
                <h3 class="forgot-title">بازیابی رمز عبور</h3>
                <p>ایمیل ثبت‌نام‌شده را وارد کنید. لینک بازیابی برایتان ارسال می‌شود.</p>
                <div class="form-group">
                    <div class="input-wrap">
                        <input type="email" name="email" class="form-input" placeholder="ایمیل" dir="ltr" required>
                    </div>
                    <div class="field-error" id="err-forgot-email"></div>
                </div>
                <button type="submit" class="btn btn-primary btn-full">📧 ارسال لینک بازیابی</button>
                <button type="button" class="btn btn-ghost btn-full" onclick="switchAuthTab('login')">← بازگشت به ورود</button>
            </form>

            <!-- بازنشانی رمز -->
            <?php if ($reset_code): ?>
            <form class="auth-form active" id="form-reset" novalidate>
                <input type="hidden" name="action" value="novel_reset_password">
                <input type="hidden" name="nonce" value="<?php echo wp_create_nonce('novel_nonce'); ?>">
                <input type="hidden" name="reset_code" value="<?php echo esc_attr($reset_code); ?>">
                <h3>رمز عبور جدید</h3>
                <div class="form-group">
                    <div class="input-wrap">
                        <input type="password" name="new_password" class="form-input" placeholder="رمز عبور جدید" autocomplete="new-password" required>
                    </div>
                </div>
                <div class="form-group">
                    <div class="input-wrap">
                        <input type="password" name="confirm_password" class="form-input" placeholder="تکرار رمز عبور" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-full">✅ تغییر رمز عبور</button>
            </form>
            <?php endif; ?>

            <!-- انتخاب آواتار (بعد از ثبت‌نام) -->
            <div class="avatar-picker" id="avatar-picker" hidden>
                <h3>🎨 آواتار خود را انتخاب کنید</h3>
                <div class="avatar-grid">
                    <?php for ($i = 1; $i <= 114; $i++): ?>
                    <button class="avatar-btn" data-id="<?php echo $i; ?>" title="آواتار <?php echo $i; ?>">
                        <img src="<?php echo esc_url(NOVEL_URL.'/assets/avatars/avatar-'.$i.'.png'); ?>"
                             alt="آواتار <?php echo $i; ?>" width="56" height="56" loading="lazy">
                    </button>
                    <?php endfor; ?>
                </div>
                <button class="btn btn-primary" id="btn-save-avatar">✅ انتخاب و ادامه</button>
            </div>
        </div>
    </div>
</main>

<script>
window.AuthData = {
    nonce: '<?php echo wp_create_nonce('novel_nonce'); ?>',
    ajaxUrl: '<?php echo admin_url('admin-ajax.php'); ?>',
    dashboardUrl: '<?php echo esc_js(get_permalink(get_option('novel_dashboard_page_id')) ?: home_url()); ?>',
    redirectTo: '<?php echo esc_js($redirect_to); ?>',
    strings: {
        loginSuccess: '✅ ورود موفق! در حال انتقال...',
        registerSuccess: '🎉 ثبت‌نام موفق! لینک تأیید به ایمیل ارسال شد.',
        forgotSuccess: '📧 لینک بازیابی ارسال شد.',
        resetSuccess: '✅ رمز عبور تغییر کرد!',
        weakPass: 'ضعیف', mediumPass: 'متوسط', strongPass: 'قوی',
        passMismatch: 'رمزهای عبور یکسان نیستند.',
        termsRequired: 'پذیرش قوانین الزامی است.',
        nameAvailable: '✅ نام در دسترس است',
        nameTaken: '❌ این نام قبلاً گرفته شده',
    }
};

function switchAuthTab(tab) {
    document.querySelectorAll('.auth-tab,.auth-form').forEach(el => el.classList.remove('active'));
    const tabBtn = document.querySelector(`[data-tab="${tab}"]`);
    if (tabBtn && tabBtn.classList.contains('auth-tab')) tabBtn.classList.add('active');
    const formEl = document.getElementById(`form-${tab}`);
    if (formEl) formEl.classList.add('active');
    document.getElementById('auth-message').classList.add('hidden');
    history.replaceState(null,'',location.pathname + '?action=' + tab);
}

// تنظیم زمان شروع فرم (ضد ربات)
const startEl = document.getElementById('form-start-time');
if (startEl) startEl.value = Math.floor(Date.now()/1000);
</script>

<?php
// AJAX بازیابی رمز
add_action('wp_ajax_nopriv_novel_forgot_password', 'novel_ajax_forgot_password');
function novel_ajax_forgot_password() {
    check_ajax_referer('novel_nonce','nonce');
    $email = sanitize_email($_POST['email'] ?? '');
    if (!is_email($email)) wp_send_json_error(['message'=>'ایمیل نامعتبر است.']);

    $user = get_user_by('email', $email);
    if (!$user) {
        // عمداً همان پیام را بده (امنیتی)
        wp_send_json_success(['message'=>'اگر این ایمیل ثبت شده باشد، لینک ارسال شد.']);
    }

    $rate_key = 'novel_forgot_' . md5($email);
    if (get_transient($rate_key)) wp_send_json_error(['message'=>'۵ دقیقه صبر کنید.']);

    $token  = wp_generate_password(32, false);
    $expiry = time() + 3600;
    update_user_meta($user->ID, 'password_reset_token', $token);
    update_user_meta($user->ID, 'password_reset_expiry', $expiry);

    $reset_url = add_query_arg(['action'=>'reset','reset_code'=>$token], get_permalink(get_option('novel_auth_page_id')));
    $body = "<p>برای بازنشانی رمز عبور خود روی لینک زیر کلیک کنید:</p>
             <p><a href='" . esc_url($reset_url) . "'>بازنشانی رمز عبور</a></p>
             <p><small>این لینک ۱ ساعت اعتبار دارد.</small></p>";
    novel_send_email($email, 'بازیابی رمز عبور — ' . get_bloginfo('name'), $body, true);

    set_transient($rate_key, 1, 5 * MINUTE_IN_SECONDS);
    wp_send_json_success(['message'=>'لینک بازیابی به ایمیل ارسال شد.']);
}

add_action('wp_ajax_nopriv_novel_reset_password', 'novel_ajax_reset_password');
function novel_ajax_reset_password() {
    check_ajax_referer('novel_nonce','nonce');
    $token    = sanitize_text_field($_POST['reset_code'] ?? '');
    $new_pass = $_POST['new_password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if ($new_pass !== $confirm) wp_send_json_error(['message'=>'رمزها یکسان نیستند.']);
    if (strlen($new_pass) < 8) wp_send_json_error(['message'=>'حداقل ۸ کاراکتر.']);

    $users = get_users(['meta_key'=>'password_reset_token','meta_value'=>$token]);
    if (empty($users)) wp_send_json_error(['message'=>'لینک نامعتبر یا منقضی است.']);

    $user   = $users[0];
    $expiry = (int)get_user_meta($user->ID, 'password_reset_expiry', true);
    if (time() > $expiry) wp_send_json_error(['message'=>'لینک منقضی شده است.']);

    wp_set_password($new_pass, $user->ID);
    delete_user_meta($user->ID, 'password_reset_token');
    delete_user_meta($user->ID, 'password_reset_expiry');

    wp_send_json_success(['message'=>'✅ رمز عبور تغییر کرد!', 'redirect'=>get_permalink(get_option('novel_auth_page_id')).'?action=login']);
}

get_footer();
