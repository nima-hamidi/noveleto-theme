<?php
/**
 * Template Part: پیش‌بینی‌ها
 * پارامترها: $args['novel_id']
 */

if (!defined('ABSPATH')) exit;

$novel_id = $args['novel_id'] ?? get_the_ID();
$user_id  = get_current_user_id();
$nonce    = wp_create_nonce('novel_nonce');

global $wpdb;

// تعداد پیش‌بینی‌های کاربر
$my_count = $user_id ? (int)$wpdb->get_var($wpdb->prepare(
    "SELECT COUNT(*) FROM {$wpdb->prefix}predictions WHERE novel_id=%d AND user_id=%d",
    $novel_id, $user_id
)) : 0;
?>
<div class="predictions-block" id="predictions-<?php echo $novel_id; ?>"
     data-novel="<?php echo $novel_id; ?>">

    <!-- فرم ارسال پیش‌بینی -->
    <?php if ($user_id): ?>
    <?php if (!novel_is_email_verified($user_id)): ?>
    <div class="alert alert-warning">⚠️ برای ارسال پیش‌بینی ابتدا ایمیل را تأیید کنید.</div>
    <?php elseif ($my_count < 3): ?>
    <div class="prediction-form-wrap">
        <form class="prediction-form" id="prediction-form-<?php echo $novel_id; ?>" novalidate>
            <input type="hidden" name="action" value="novel_submit_prediction">
            <input type="hidden" name="nonce" value="<?php echo $nonce; ?>">
            <input type="hidden" name="novel_id" value="<?php echo $novel_id; ?>">
            <div class="pf-header">
                <img src="<?php echo esc_url(novel_get_avatar($user_id, 36)); ?>" width="36" height="36">
                <textarea name="prediction_text" class="form-input"
                          placeholder="پیش‌بینی خود را بنویسید... (۲۰-۳۰۰ کاراکتر)"
                          minlength="20" maxlength="300" rows="3"></textarea>
            </div>
            <div class="pf-footer">
                <span class="char-counter">0/300</span>
                <span class="pf-remaining"><?php echo novel_to_persian(3 - $my_count); ?> پیش‌بینی باقی</span>
                <button type="submit" class="btn btn-primary btn-sm">🔮 ارسال پیش‌بینی</button>
            </div>
        </form>
    </div>
    <?php else: ?>
    <div class="alert alert-info">📝 به حداکثر ۳ پیش‌بینی رسیدید.</div>
    <?php endif; ?>
    <?php else: ?>
    <div class="prediction-login-prompt">
        <a href="<?php echo esc_url(get_permalink(get_option('novel_auth_page_id')).'?action=login'); ?>" class="btn btn-outline btn-sm">
            🔑 برای ارسال پیش‌بینی وارد شوید
        </a>
    </div>
    <?php endif; ?>

    <!-- لیست پیش‌بینی‌ها -->
    <div class="predictions-list" id="predictions-list-<?php echo $novel_id; ?>">
        <?php
        $predictions = $wpdb->get_results($wpdb->prepare(
            "SELECT p.*, u.display_name FROM {$wpdb->prefix}predictions p
             LEFT JOIN {$wpdb->users} u ON p.user_id=u.ID
             WHERE p.novel_id=%d ORDER BY p.vote_count DESC, p.created_at DESC LIMIT 20",
            $novel_id
        ));

        if (empty($predictions)):
        ?>
        <div class="empty-state">
            <div class="empty-icon">🔮</div>
            <p>هنوز پیش‌بینی‌ای وجود ندارد. اولین نفر باشید!</p>
        </div>
        <?php else: foreach ($predictions as $p):
            $my_vote = $user_id ? (bool)$wpdb->get_var($wpdb->prepare(
                "SELECT id FROM {$wpdb->prefix}prediction_votes WHERE prediction_id=%d AND user_id=%d",
                $p->id, $user_id
            )) : false;
        ?>
        <div class="prediction-item <?php echo $p->is_correct == 1 ? 'correct' : ($p->is_correct == 0 && $p->is_correct !== null ? 'wrong' : ''); ?>"
             id="prediction-<?php echo $p->id; ?>">

            <div class="pi-header">
                <img src="<?php echo esc_url(novel_get_avatar($p->user_id, 32)); ?>" width="32" height="32">
                <span class="pi-author"><?php echo esc_html($p->display_name); ?></span>
                <?php if ($p->is_correct == 1): ?>
                <span class="pi-result correct">✅ درست بود!</span>
                <?php elseif ($p->is_correct !== null && $p->is_correct == 0): ?>
                <span class="pi-result wrong">❌ اشتباه بود</span>
                <?php endif; ?>
                <span class="pi-date"><?php echo novel_time_ago($p->created_at); ?></span>
            </div>

            <p class="pi-text"><?php echo esc_html($p->prediction_text); ?></p>

            <div class="pi-footer">
                <button class="btn-vote-prediction <?php echo $my_vote ? 'voted' : ''; ?>"
                        data-id="<?php echo $p->id; ?>"
                        data-novel="<?php echo $novel_id; ?>">
                    👍 <span class="vote-count"><?php echo novel_format_number($p->vote_count); ?></span>
                </button>
                <?php if ($user_id == $p->user_id): ?>
                <span class="pi-mine">پیش‌بینی من</span>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; endif; ?>
    </div>
</div>
