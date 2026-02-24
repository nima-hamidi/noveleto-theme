<?php
/**
 * Template: صفحه خواندن فصل
 */

if (!defined('ABSPATH')) exit;

global $post, $wpdb;
$chapter_id = $post->ID;
$user_id    = get_current_user_id();
$novel_id   = (int)get_post_meta($chapter_id, 'chapter_novel_id', true);
$novel      = $novel_id ? get_post($novel_id) : null;
$ch_num     = get_post_meta($chapter_id, 'chapter_number', true);
$ch_volume  = get_post_meta($chapter_id, 'chapter_volume', true);
$is_vip     = get_post_meta($chapter_id, 'is_vip', true);
$coin_price = (int)get_post_meta($chapter_id, 'coin_price', true) ?: 5;
$ch_mood    = get_post_meta($chapter_id, 'chapter_mood', true);
$ch_recap   = get_post_meta($chapter_id, 'chapter_recap', true);
$word_count = (int)get_post_meta($chapter_id, 'chapter_word_count', true);
$read_time  = $word_count > 0 ? max(1, (int)ceil($word_count / 200)) : 0;

// بررسی دسترسی
$has_access = novel_has_chapter_access($chapter_id, $user_id);

// نویگیشن فصل‌ها
$all_chapters = get_posts([
    'post_type'      => 'chapter',
    'posts_per_page' => -1,
    'meta_key'       => 'chapter_novel_id',
    'meta_value'     => $novel_id,
    'meta_query'     => [['key' => 'chapter_number', 'type' => 'NUMERIC']],
    'orderby'        => 'meta_value_num',
    'order'          => 'ASC',
    'post_status'    => 'publish',
    'fields'         => 'ids',
]);

$current_index = array_search($chapter_id, $all_chapters);
$prev_chapter  = ($current_index !== false && $current_index > 0) ? $all_chapters[$current_index - 1] : null;
$next_chapter  = ($current_index !== false && $current_index < count($all_chapters) - 1) ? $all_chapters[$current_index + 1] : null;

// تنظیمات خواندن کاربر
$reading_prefs = $user_id ? (get_user_meta($user_id, 'novel_reading_prefs', true) ?: []) : [];
$font_size    = (int)($reading_prefs['font_size'] ?? 18);
$font_family  = $reading_prefs['font'] ?? 'Vazir';
$line_height  = (float)($reading_prefs['line_height'] ?? 1.9);
$theme_color  = $reading_prefs['theme'] ?? 'light';
$reading_width = $reading_prefs['width'] ?? 'medium';

// موسیقی محیطی
$mood_songs = [
    'epic_battle' => 'epic-battle.mp3',
    'sad'         => 'sad.mp3',
    'romantic'    => 'romantic.mp3',
    'mysterious'  => 'mysterious.mp3',
    'peaceful'    => 'peaceful.mp3',
    'horror'      => 'horror.mp3',
    'adventure'   => 'adventure.mp3',
    'celebration' => 'celebration.mp3',
];
$has_audio = $ch_mood && novel_is_module_active('ambient_audio') && isset($mood_songs[$ch_mood]);

// رأی کاربر
$user_vote = null;
if ($user_id) {
    $user_vote = $wpdb->get_var($wpdb->prepare(
        "SELECT vote FROM {$wpdb->prefix}chapter_votes WHERE chapter_id=%d AND user_id=%d",
        $chapter_id, $user_id
    ));
}
$ch_ups   = (int)get_post_meta($chapter_id, 'chapter_ups', true);
$ch_downs = (int)get_post_meta($chapter_id, 'chapter_downs', true);

// خواند گذشته؟
$progress = 0;
if ($user_id) {
    $progress = (int)$wpdb->get_var($wpdb->prepare(
        "SELECT progress FROM {$wpdb->prefix}reading_history WHERE user_id=%d AND chapter_id=%d",
        $user_id, $chapter_id
    ));
}
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?> dir="rtl" data-theme="<?php echo esc_attr($theme_color); ?>">
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php the_title(); ?> — فصل <?php echo novel_to_persian($ch_num); ?> | <?php bloginfo('name'); ?></title>
<meta name="robots" content="noindex,nofollow">
<style>
:root {
    --font-size: <?php echo $font_size; ?>px;
    --font-family: '<?php echo esc_attr($font_family); ?>', Tahoma, sans-serif;
    --line-height: <?php echo $line_height; ?>;
}
</style>
<?php wp_head(); ?>
</head>
<body class="chapter-reading-page reading-width-<?php echo esc_attr($reading_width); ?>" data-chapter="<?php echo $chapter_id; ?>" data-novel="<?php echo $novel_id; ?>">
<?php wp_body_open(); ?>

<!-- هدر خواندن (مینیمال) -->
<header class="reader-header" id="reader-header">
    <div class="reader-header-inner">
        <div class="reader-header-right">
            <?php if ($novel): ?>
            <a href="<?php echo esc_url(get_permalink($novel_id)); ?>" class="back-to-novel" title="بازگشت به رمان">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                <span class="novel-name-short"><?php echo esc_html(mb_substr($novel->post_title, 0, 20)); ?></span>
            </a>
            <?php endif; ?>
        </div>
        <div class="reader-header-center">
            <span class="reader-chapter-info">
                <?php echo esc_html($ch_volume ? $ch_volume . ' — ' : ''); ?>فصل <?php echo novel_to_persian($ch_num); ?>
            </span>
        </div>
        <div class="reader-header-right">
            <!-- تنظیمات -->
            <button class="btn-icon" id="btn-reader-settings" aria-label="تنظیمات خواندن">⚙️</button>
            <!-- TTS -->
            <?php if (novel_is_module_active('tts')): ?>
            <button class="btn-icon" id="btn-tts" aria-label="خواندن متن">🔊</button>
            <?php endif; ?>
            <!-- موسیقی -->
            <?php if ($has_audio): ?>
            <button class="btn-icon" id="btn-audio" aria-label="موسیقی محیطی">🎵</button>
            <?php endif; ?>
        </div>
    </div>
    <!-- نوار پیشرفت خواندن -->
    <div class="reading-progress-bar" id="reading-progress-bar">
        <div class="progress-fill" style="width:<?php echo $progress; ?>%"></div>
    </div>
</header>

<main class="reader-main">

    <!-- پنل تنظیمات خواندن -->
    <div class="reader-settings-panel" id="reader-settings-panel" hidden>
        <div class="settings-group">
            <label>اندازه فونت</label>
            <div class="font-size-controls">
                <button class="btn-sm" id="font-decrease">A-</button>
                <span id="font-size-display"><?php echo $font_size; ?></span>
                <button class="btn-sm" id="font-increase">A+</button>
            </div>
        </div>
        <div class="settings-group">
            <label>فونت</label>
            <select id="font-family-select">
                <?php foreach (['Vazir'=>'وزیر','IRANSans'=>'ایران‌سنس','Shabnam'=>'شبنم','Sahel'=>'ساحل'] as $f=>$n): ?>
                <option value="<?php echo $f; ?>" <?php selected($font_family,$f); ?>><?php echo $n; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="settings-group">
            <label>فاصله خطوط</label>
            <input type="range" id="line-height-range" min="1.4" max="2.8" step="0.1" value="<?php echo $line_height; ?>">
        </div>
        <div class="settings-group">
            <label>عرض متن</label>
            <div class="width-options">
                <?php foreach (['narrow'=>'باریک','medium'=>'متوسط','wide'=>'عریض'] as $w=>$n): ?>
                <button class="width-btn <?php echo $reading_width===$w?'active':''; ?>" data-width="<?php echo $w; ?>"><?php echo $n; ?></button>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="settings-group">
            <label>تم</label>
            <div class="theme-options">
                <button class="theme-btn light <?php echo $theme_color==='light'?'active':''; ?>" data-theme="light">☀️ روشن</button>
                <button class="theme-btn sepia <?php echo $theme_color==='sepia'?'active':''; ?>" data-theme="sepia">📜 کتابی</button>
                <button class="theme-btn dark <?php echo $theme_color==='dark'?'active':''; ?>" data-theme="dark">🌙 تاریک</button>
                <button class="theme-btn amoled <?php echo $theme_color==='amoled'?'active':''; ?>" data-theme="amoled">⬛ AMOLED</button>
            </div>
        </div>
    </div>

    <article class="chapter-content-wrap <?php echo !$has_access ? 'locked-content' : ''; ?>" id="chapter-article">

        <?php if (!$has_access && $is_vip): ?>
        <!-- محتوای قفل‌شده -->
        <div class="chapter-preview">
            <?php
            $content  = $post->post_content;
            $words    = preg_split('/\s+/u', strip_tags($content));
            $preview  = implode(' ', array_slice($words, 0, 100));
            echo wpautop(esc_html($preview));
            ?>
            <div class="preview-fade"></div>
        </div>
        <div class="locked-overlay">
            <div class="locked-box">
                <div class="lock-icon">🔒</div>
                <h3>این فصل VIP است</h3>
                <p>برای مطالعه این فصل نیاز به <?php echo novel_format_number($coin_price); ?> سکه دارید.</p>
                <?php if ($user_id): ?>
                <p class="user-balance-info">موجودی شما: <strong><?php echo novel_format_number(novel_get_coin_balance($user_id)); ?></strong> 💰</p>
                <div style="display:flex;gap:10px;justify-content:center">
                    <button class="btn btn-primary" onclick="novelBuyChapterDirect(<?php echo $chapter_id; ?>, <?php echo $coin_price; ?>)">
                        💰 خرید (<?php echo novel_to_persian($coin_price); ?> سکه)
                    </button>
                    <a href="<?php echo esc_url(get_permalink(get_option('novel_dashboard_page_id'))); ?>?tab=wallet" class="btn btn-outline">
                        💳 شارژ کیف‌پول
                    </a>
                </div>
                <?php else: ?>
                <a href="<?php echo esc_url(get_permalink(get_option('novel_auth_page_id'))); ?>?redirect_to=<?php echo urlencode(get_permalink($chapter_id)); ?>" class="btn btn-primary">
                    🔑 ورود به حساب
                </a>
                <?php endif; ?>
                <a href="<?php echo esc_url(get_permalink($novel_id)); ?>" class="btn btn-ghost">بازگشت به رمان</a>
            </div>
        </div>
        <?php else: ?>

        <!-- محتوای فصل -->
        <div class="chapter-meta-top">
            <?php if ($ch_volume): ?>
            <div class="chapter-volume"><?php echo esc_html($ch_volume); ?></div>
            <?php endif; ?>
            <h1 class="chapter-title">
                فصل <?php echo novel_to_persian($ch_num); ?>
                <?php if ($post->post_title && $post->post_title !== "فصل {$ch_num}"): ?>
                — <?php the_title(); ?>
                <?php endif; ?>
            </h1>
            <div class="chapter-info-row">
                <?php if ($read_time): ?>
                <span>⏱ ~<?php echo novel_to_persian($read_time); ?> دقیقه مطالعه</span>
                <?php endif; ?>
                <?php if ($word_count): ?>
                <span>📝 <?php echo novel_format_number($word_count); ?> کلمه</span>
                <?php endif; ?>
                <span>📅 <?php echo novel_jalali_date('j M Y', strtotime($post->post_date)); ?></span>
            </div>
        </div>

        <!-- خلاصه قسمت قبل -->
        <?php if ($ch_recap): ?>
        <div class="chapter-recap">
            <div class="recap-header">📋 خلاصه قسمت قبل</div>
            <p><?php echo esc_html($ch_recap); ?></p>
        </div>
        <?php endif; ?>

        <!-- نوار موسیقی -->
        <?php if ($has_audio): ?>
        <div class="ambient-audio-bar" id="audio-bar">
            <button class="btn-play-audio" id="btn-play-audio">
                <svg id="audio-play-icon" width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                <svg id="audio-pause-icon" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" style="display:none"><rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/></svg>
                <span>🎵 موسیقی محیطی</span>
            </button>
            <input type="range" id="audio-volume" min="0" max="1" step="0.1" value="0.3">
            <audio id="chapter-audio" loop preload="none">
                <source src="<?php echo esc_url(NOVEL_URL . '/assets/audio/' . $mood_songs[$ch_mood]); ?>" type="audio/mpeg">
            </audio>
        </div>
        <?php endif; ?>

        <!-- TTS player -->
        <?php if (novel_is_module_active('tts')): ?>
        <div class="tts-bar" id="tts-bar" hidden>
            <button id="tts-play">▶</button>
            <button id="tts-pause" hidden>⏸</button>
            <button id="tts-stop">⏹</button>
            <div class="tts-progress"><div id="tts-fill"></div></div>
            <select id="tts-rate"><option value="0.7">کند</option><option value="1" selected>عادی</option><option value="1.3">سریع</option></select>
        </div>
        <?php endif; ?>

        <!-- متن اصلی -->
        <div class="chapter-text" id="chapter-text">
            <?php the_content(); ?>
        </div>

        <!-- پایان فصل -->
        <div class="chapter-end-actions">
            <!-- رأی‌دادن به فصل -->
            <?php if (novel_is_module_active('reactions')): ?>
            <div class="chapter-vote">
                <p>این فصل را چطور ارزیابی می‌کنید؟</p>
                <div class="vote-buttons">
                    <button class="btn-vote <?php echo $user_vote === 'up' ? 'active' : ''; ?>"
                            data-chapter="<?php echo $chapter_id; ?>" data-vote="up">
                        👍 <span class="ups-count"><?php echo novel_format_number($ch_ups); ?></span>
                    </button>
                    <button class="btn-vote <?php echo $user_vote === 'down' ? 'active' : ''; ?>"
                            data-chapter="<?php echo $chapter_id; ?>" data-vote="down">
                        👎 <span class="downs-count"><?php echo novel_format_number($ch_downs); ?></span>
                    </button>
                </div>
            </div>
            <?php endif; ?>

            <!-- اشتراک‌گذاری -->
            <?php if (novel_is_module_active('share')): ?>
            <div class="chapter-share">
                <button class="btn btn-ghost btn-sm" onclick="navigator.share ? navigator.share({title:'<?php echo esc_js($post->post_title); ?>',url:location.href}) : (window.NovelShare && window.NovelShare.open())">
                    📤 اشتراک‌گذاری این فصل
                </button>
            </div>
            <?php endif; ?>
        </div>

        <?php endif; // end has_access ?>

        <!-- ناوبری فصل -->
        <nav class="chapter-navigation" aria-label="ناوبری فصل">
            <?php if ($prev_chapter): ?>
            <a href="<?php echo esc_url(get_permalink($prev_chapter)); ?>" class="nav-prev" rel="prev">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                <span>
                    <small>فصل قبل</small>
                    <?php echo esc_html(mb_substr(get_the_title($prev_chapter), 0, 30)); ?>
                </span>
            </a>
            <?php else: ?>
            <div class="nav-disabled">— اول سری —</div>
            <?php endif; ?>

            <a href="<?php echo esc_url(get_permalink($novel_id)); ?>" class="nav-center" title="فهرست فصل‌ها">
                ☰
            </a>

            <?php if ($next_chapter): ?>
            <a href="<?php echo esc_url(get_permalink($next_chapter)); ?>" class="nav-next" rel="next">
                <span>
                    <small>فصل بعد</small>
                    <?php
                    $next_is_vip = get_post_meta($next_chapter, 'is_vip', true);
                    $next_access = novel_has_chapter_access($next_chapter, $user_id);
                    echo esc_html(mb_substr(get_the_title($next_chapter), 0, 30));
                    if ($next_is_vip && !$next_access) echo ' 🔒';
                    ?>
                </span>
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
            </a>
            <?php else: ?>
            <div class="nav-disabled">— آخر سری —</div>
            <?php endif; ?>
        </nav>

        <!-- دیدگاه‌های فصل -->
        <?php if (novel_is_module_active('comments_advanced') && $has_access): ?>
        <div class="chapter-comments-section">
            <h3>💬 دیدگاه‌های این فصل</h3>
            <?php if (novel_is_module_active('discussions') && $novel_id): ?>
            <div class="chapter-chat-toggle">
                <button class="btn btn-outline btn-sm" id="btn-toggle-chat">💬 اتاق گفتگوی زنده</button>
            </div>
            <div class="chapter-chat-room" id="chapter-chat-room" hidden
                 data-room="<?php echo $chapter_id; ?>"
                 data-novel="<?php echo $novel_id; ?>">
            </div>
            <?php endif; ?>
            <?php get_template_part('part-comments', null, ['post_id' => $chapter_id, 'type' => 'comment']); ?>
        </div>
        <?php endif; ?>

    </article>
</main>

<!-- ناوبری شناور پایین صفحه (موبایل) -->
<div class="reader-bottom-nav" id="reader-bottom-nav">
    <?php if ($prev_chapter): ?>
    <a href="<?php echo esc_url(get_permalink($prev_chapter)); ?>" class="rbn-btn" rel="prev">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
    </a>
    <?php endif; ?>
    <a href="<?php echo esc_url(get_permalink($novel_id)); ?>" class="rbn-btn rbn-list">☰</a>
    <button class="rbn-btn rbn-settings" onclick="document.getElementById('reader-settings-panel').hidden=!document.getElementById('reader-settings-panel').hidden">⚙️</button>
    <?php if ($next_chapter): ?>
    <a href="<?php echo esc_url(get_permalink($next_chapter)); ?>" class="rbn-btn" rel="next">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
    </a>
    <?php endif; ?>
</div>

<script>
window.ReaderData = {
    chapterId: <?php echo $chapter_id; ?>,
    novelId: <?php echo $novel_id; ?>,
    userId: <?php echo $user_id ?: 0; ?>,
    nonce: '<?php echo wp_create_nonce('novel_nonce'); ?>',
    ajaxUrl: '<?php echo admin_url('admin-ajax.php'); ?>',
    hasAccess: <?php echo $has_access ? 'true' : 'false'; ?>,
    prevChapter: <?php echo $prev_chapter ? json_encode(get_permalink($prev_chapter)) : 'null'; ?>,
    nextChapter: <?php echo $next_chapter ? json_encode(get_permalink($next_chapter)) : 'null'; ?>,
    savedProgress: <?php echo $progress; ?>,
};
</script>

<?php wp_footer(); ?>
</body>
</html>
