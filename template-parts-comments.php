<?php
/**
 * Template Part: بلاک دیدگاه
 * پارامترها: $args['post_id'], $args['type'] = comment|review|theory|voice
 */

if (!defined('ABSPATH')) exit;

$post_id   = $args['post_id'] ?? get_the_ID();
$type      = $args['type'] ?? 'comment';
$user_id   = get_current_user_id();
$nonce     = wp_create_nonce('novel_nonce');

$type_labels = [
    'comment' => ['label'=>'دیدگاه', 'icon'=>'💬', 'placeholder'=>'دیدگاه خود را بنویسید... (۱۰-۱۰۰۰ کاراکتر)'],
    'review'  => ['label'=>'نقد',    'icon'=>'⭐', 'placeholder'=>'نقد مفصل بنویسید... (حداقل ۲۰۰ کلمه)'],
    'theory'  => ['label'=>'تئوری',  'icon'=>'🧠', 'placeholder'=>'تئوری داستانی بنویسید... (حداقل ۲۵۰ کلمه)'],
    'voice'   => ['label'=>'یک‌خطی','icon'=>'🎤', 'placeholder'=>'یک جمله کوتاه... (حداکثر ۱۰۰ کاراکتر)'],
];
$tinfo = $type_labels[$type] ?? $type_labels['comment'];
?>
<div class="comments-block" id="comments-<?php echo $type; ?>-<?php echo $post_id; ?>"
     data-post="<?php echo $post_id; ?>" data-type="<?php echo $type; ?>">

    <!-- فرم ارسال دیدگاه -->
    <?php if ($user_id): ?>
    <div class="comment-form-wrap" id="comment-form-wrap-<?php echo $type; ?>">
        <?php if (!novel_is_email_verified($user_id)): ?>
        <div class="alert alert-warning" style="margin-bottom:12px">
            ⚠️ برای دیدگاه‌گذاری ابتدا ایمیل خود را تأیید کنید.
        </div>
        <?php else: ?>
        <form class="comment-form" id="comment-form-<?php echo $type; ?>" novalidate>
            <input type="hidden" name="action" value="novel_post_comment">
            <input type="hidden" name="nonce" value="<?php echo $nonce; ?>">
            <input type="hidden" name="post_id" value="<?php echo $post_id; ?>">
            <input type="hidden" name="comment_type" value="<?php echo $type; ?>">
            <input type="hidden" name="parent_id" value="0" class="reply-parent-id">
            <input type="hidden" name="reply_to_user" value="" class="reply-to-user">
            <input type="hidden" name="reply_to_text" value="" class="reply-to-text">
            <!-- Honeypot -->
            <div style="display:none" aria-hidden="true"><input type="text" name="website" tabindex="-1"></div>

            <!-- نمایش reply preview -->
            <div class="reply-preview" id="reply-preview-<?php echo $type; ?>" hidden>
                <div class="rp-inner">
                    <span class="rp-label">↩ پاسخ به:</span>
                    <span class="rp-text"></span>
                    <button type="button" class="rp-cancel" onclick="NovelComments.cancelReply('<?php echo $type; ?>')">✕</button>
                </div>
            </div>

            <div class="cf-user-row">
                <img src="<?php echo esc_url(novel_get_avatar($user_id, 40)); ?>" width="40" height="40" class="cf-avatar">
                <div class="cf-input-area">
                    <?php if (in_array($type,['review','voice'])): ?>
                    <div class="cf-rating-row">
                        <span>امتیاز: </span>
                        <div class="cf-stars" data-type="<?php echo $type; ?>">
                            <?php for ($i=1;$i<=5;$i++): ?>
                            <button type="button" class="cf-star" data-val="<?php echo $i; ?>">★</button>
                            <?php endfor; ?>
                        </div>
                        <input type="hidden" name="comment_rating" class="cf-rating-val" value="">
                    </div>
                    <?php endif; ?>
                    <textarea name="content" class="comment-textarea"
                              placeholder="<?php echo esc_attr($tinfo['placeholder']); ?>"
                              rows="<?php echo $type==='voice'?2:4; ?>"
                              <?php echo $type==='voice'?'maxlength="100"':'minlength="10"'; ?>></textarea>
                    <div class="cf-toolbar">
                        <div class="cf-tools-left">
                            <?php if ($type !== 'voice'): ?>
                            <label class="cf-spoiler-label">
                                <input type="checkbox" name="is_spoiler" value="1">
                                ⚠️ اسپویلر
                            </label>
                            <?php endif; ?>
                            <span class="char-counter cf-char-count">
                                <?php if ($type==='voice'): ?>0/100<?php else: ?>0<?php endif; ?>
                            </span>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm cf-submit">
                            <?php echo $tinfo['icon']; ?> ارسال <?php echo $tinfo['label']; ?>
                        </button>
                    </div>
                </div>
            </div>
        </form>
        <?php endif; ?>
    </div>
    <?php else: ?>
    <div class="comment-login-prompt">
        <a href="<?php echo esc_url(get_permalink(get_option('novel_auth_page_id')).'?action=login'); ?>" class="btn btn-outline">
            🔑 برای دیدگاه‌گذاری وارد شوید
        </a>
    </div>
    <?php endif; ?>

    <!-- نوار مرتب‌سازی -->
    <div class="comments-sort-bar">
        <div class="comments-sort-tabs" role="tablist">
            <button class="csort-btn active" data-sort="newest" role="tab">جدیدترین</button>
            <button class="csort-btn" data-sort="top_liked" role="tab">پربازخورد</button>
            <button class="csort-btn" data-sort="oldest" role="tab">قدیمی‌ترین</button>
        </div>
        <span class="comments-count-label" id="count-<?php echo $type; ?>-<?php echo $post_id; ?>">
            در حال بارگذاری...
        </span>
    </div>

    <!-- پین‌شده‌ها -->
    <div class="pinned-comments" id="pinned-<?php echo $type; ?>-<?php echo $post_id; ?>"></div>

    <!-- لیست دیدگاه‌ها -->
    <div class="comments-list" id="comments-list-<?php echo $type; ?>-<?php echo $post_id; ?>">
        <div class="loading-spinner">⏳ در حال بارگذاری دیدگاه‌ها...</div>
    </div>

    <!-- دکمه بارگذاری بیشتر -->
    <div class="load-more-wrap" id="load-more-<?php echo $type; ?>-<?php echo $post_id; ?>" hidden>
        <button class="btn btn-outline btn-sm comments-load-more"
                data-post="<?php echo $post_id; ?>"
                data-type="<?php echo $type; ?>"
                data-page="2"
                data-sort="newest">
            بارگذاری دیدگاه‌های بیشتر
        </button>
    </div>
</div>

<script>
(function() {
    // اینیشیالایز این بلاک دیدگاه
    if (typeof NovelComments !== 'undefined') {
        NovelComments.init(<?php echo $post_id; ?>, '<?php echo $type; ?>');
    } else {
        // صبر کن JS لود شود
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof NovelComments !== 'undefined') {
                NovelComments.init(<?php echo $post_id; ?>, '<?php echo $type; ?>');
            }
        });
    }
})();
</script>
