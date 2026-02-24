<?php
/**
 * Template: صفحه تکی رمان
 */

if (!defined('ABSPATH')) exit;

get_header();

global $post, $wpdb;
$novel_id   = $post->ID;
$user_id    = get_current_user_id();

// اطلاعات رمان
$novel_type  = get_post_meta($novel_id, 'novel_type', true) ?: 'WN';
$en_name     = get_post_meta($novel_id, 'novel_english_name', true);
$translator  = get_post_meta($novel_id, 'novel_translator', true);
$age_rating  = get_post_meta($novel_id, 'novel_age_rating', true) ?: 'all';
$has_anime   = get_post_meta($novel_id, 'has_anime', true);
$anime_url   = get_post_meta($novel_id, 'anime_url', true);
$has_manga   = get_post_meta($novel_id, 'has_manga', true);
$manga_url   = get_post_meta($novel_id, 'manga_url', true);
$rating      = (float)get_post_meta($novel_id, 'novel_rating', true);
$followers   = (int)get_post_meta($novel_id, 'novel_followers', true);
$total_views = (int)get_post_meta($novel_id, 'total_views', true);

// ژانرها و وضعیت
$genres     = wp_get_post_terms($novel_id, 'genre');
$status_arr = wp_get_post_terms($novel_id, 'novel_status');
$status_name= $status_arr ? $status_arr[0]->name : '';
$status_slug= $status_arr ? $status_arr[0]->slug : '';

// فصل‌ها
$chapters = get_posts([
    'post_type'      => 'chapter',
    'posts_per_page' => -1,
    'meta_key'       => 'chapter_novel_id',
    'meta_value'     => $novel_id,
    'meta_query'     => [['key' => 'chapter_number', 'type' => 'NUMERIC']],
    'orderby'        => 'meta_value_num',
    'order'          => 'ASC',
    'post_status'    => 'publish',
]);
$chapter_count = count($chapters);

// وضعیت کاربر
$in_library  = false;
$library_status = '';
$user_rating = null;
$my_follow_novel = false;

if ($user_id) {
    $lib_row = $wpdb->get_row($wpdb->prepare("SELECT status FROM {$wpdb->prefix}user_library WHERE user_id=%d AND novel_id=%d", $user_id, $novel_id));
    if ($lib_row) { $in_library = true; $library_status = $lib_row->status; }

    $user_ratings = get_post_meta($novel_id, 'user_ratings', true) ?: [];
    $user_rating  = $user_ratings[$user_id] ?? null;

    $my_follow_novel = (bool)$wpdb->get_var($wpdb->prepare(
        "SELECT id FROM {$wpdb->prefix}novel_follows WHERE user_id=%d AND novel_id=%d", $user_id, $novel_id
    ));
}

// آخرین فصل خوانده‌شده
$continue_chapter = null;
if ($user_id && $chapter_count > 0) {
    $last_read = $wpdb->get_var($wpdb->prepare(
        "SELECT chapter_id FROM {$wpdb->prefix}reading_history WHERE user_id=%d AND novel_id=%d ORDER BY read_at DESC LIMIT 1",
        $user_id, $novel_id
    ));
    if ($last_read) {
        foreach ($chapters as $i => $ch) {
            if ($ch->ID == $last_read) {
                $continue_chapter = $chapters[$i + 1] ?? $chapters[$i];
                break;
            }
        }
    }
}
$first_chapter = $chapters[0] ?? null;

// بنرهای فعال نویسنده برای این رمان
$banners = $wpdb->get_results($wpdb->prepare(
    "SELECT * FROM {$wpdb->prefix}author_banners WHERE novel_id=%d AND status='active' AND expires_at>NOW() LIMIT 3",
    $novel_id
));

// Schema.org
$schema = [
    '@context'    => 'https://schema.org',
    '@type'       => 'Book',
    'name'        => $post->post_title,
    'author'      => ['@type' => 'Person', 'name' => get_the_author()],
    'description' => wp_trim_words($post->post_content, 50),
    'image'       => get_the_post_thumbnail_url($novel_id, 'large') ?: '',
    'aggregateRating' => $rating > 0 ? [
        '@type'       => 'AggregateRating',
        'ratingValue' => $rating,
        'bestRating'  => 10,
        'ratingCount' => count(get_post_meta($novel_id, 'user_ratings', true) ?: []),
    ] : null,
];
?>
<script type="application/ld+json"><?php echo json_encode(array_filter($schema), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?></script>

<main class="novel-single-page" id="main-content">
    <div class="container">

        <!-- هدر رمان -->
        <div class="novel-header-section">
            <div class="novel-cover-wrap">
                <?php if (has_post_thumbnail()): ?>
                <img src="<?php echo esc_url(get_the_post_thumbnail_url($novel_id, 'large')); ?>"
                     alt="<?php echo esc_attr($post->post_title); ?>"
                     class="novel-cover"
                     loading="eager">
                <?php else: ?>
                <div class="novel-cover novel-cover-placeholder">
                    <span><?php echo mb_substr($post->post_title, 0, 1); ?></span>
                </div>
                <?php endif; ?>

                <!-- نشان‌ها -->
                <div class="cover-badges">
                    <span class="badge-type"><?php echo $novel_type; ?></span>
                    <?php if ($age_rating !== 'all'): ?>
                    <span class="badge-age"><?php echo esc_html($age_rating); ?></span>
                    <?php endif; ?>
                    <?php if ($has_anime): ?>
                    <span class="badge-anime" title="نسخه انیمه دارد">🎬</span>
                    <?php endif; ?>
                    <?php if ($has_manga): ?>
                    <span class="badge-manga" title="نسخه مانگا دارد">📔</span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="novel-info-main">
                <h1 class="novel-title"><?php the_title(); ?></h1>
                <?php if ($en_name): ?>
                <p class="novel-en-name"><?php echo esc_html($en_name); ?></p>
                <?php endif; ?>

                <!-- متادیتا -->
                <div class="novel-meta-row">
                    <a href="<?php echo get_author_posts_url($post->post_author); ?>" class="meta-item">
                        <img src="<?php echo esc_url(novel_get_avatar($post->post_author, 28)); ?>" width="28" height="28" style="border-radius:50%">
                        <?php echo get_the_author(); ?>
                    </a>
                    <?php if ($translator): ?>
                    <span class="meta-item">🔄 <?php echo esc_html($translator); ?></span>
                    <?php endif; ?>
                    <?php if ($status_name): ?>
                    <span class="meta-item status-<?php echo esc_attr($status_slug); ?>"><?php echo esc_html($status_name); ?></span>
                    <?php endif; ?>
                </div>

                <!-- امتیاز -->
                <div class="novel-rating-section">
                    <div class="star-rating" data-rating="<?php echo $rating; ?>">
                        <?php for ($i = 1; $i <= 10; $i++): ?>
                        <button class="star-btn <?php echo $i <= round($rating) ? 'filled' : ''; ?> <?php echo $user_rating == $i ? 'my-rating' : ''; ?>"
                                data-value="<?php echo $i; ?>"
                                data-novel="<?php echo $novel_id; ?>"
                                aria-label="امتیاز <?php echo novel_to_persian($i); ?>">★</button>
                        <?php endfor; ?>
                    </div>
                    <span class="rating-number"><?php echo $rating > 0 ? novel_to_persian($rating) . '/۱۰' : 'بدون امتیاز'; ?></span>
                    <span class="rating-count">(<?php echo novel_format_number(count(get_post_meta($novel_id, 'user_ratings', true) ?: [])); ?> رأی)</span>
                </div>

                <!-- آمار -->
                <div class="novel-stats-row">
                    <div class="stat-pill">
                        <span class="stat-val"><?php echo novel_format_number($chapter_count); ?></span>
                        <span class="stat-lbl">فصل</span>
                    </div>
                    <div class="stat-pill">
                        <span class="stat-val"><?php echo novel_format_number($total_views); ?></span>
                        <span class="stat-lbl">بازدید</span>
                    </div>
                    <div class="stat-pill">
                        <span class="stat-val"><?php echo novel_format_number($followers); ?></span>
                        <span class="stat-lbl">دنبال‌کننده</span>
                    </div>
                    <div class="stat-pill">
                        <span class="stat-val"><?php echo novel_format_number(get_comments_number($novel_id)); ?></span>
                        <span class="stat-lbl">دیدگاه</span>
                    </div>
                </div>

                <!-- ژانرها -->
                <div class="genre-tags-wrap">
                    <?php foreach ($genres as $genre): ?>
                    <a href="<?php echo esc_url(get_term_link($genre)); ?>" class="genre-tag"><?php echo esc_html($genre->name); ?></a>
                    <?php endforeach; ?>
                </div>

                <!-- دکمه‌های اقدام -->
                <div class="novel-actions">
                    <?php if ($first_chapter): ?>
                    <a href="<?php echo esc_url($continue_chapter ? get_permalink($continue_chapter->ID) : get_permalink($first_chapter->ID)); ?>"
                       class="btn btn-primary btn-lg">
                        <?php echo $continue_chapter ? '▶ ادامه مطالعه' : '📖 شروع مطالعه'; ?>
                        <?php if ($continue_chapter): ?>
                        <small>فصل <?php echo novel_to_persian(get_post_meta($continue_chapter->ID, 'chapter_number', true)); ?></small>
                        <?php endif; ?>
                    </a>
                    <?php endif; ?>

                    <!-- کتابخانه -->
                    <?php if (novel_is_module_active('library')): ?>
                    <div class="library-dropdown-wrap">
                        <button class="btn btn-outline btn-lg btn-library <?php echo $in_library ? 'in-library' : ''; ?>"
                                id="btn-library-<?php echo $novel_id; ?>"
                                data-novel="<?php echo $novel_id; ?>"
                                data-status="<?php echo esc_attr($library_status); ?>">
                            <?php if ($in_library):
                                $status_icons = ['reading'=>'📖','completed'=>'✅','dropped'=>'❌','plan_to_read'=>'📋','on_hold'=>'⏸'];
                                echo ($status_icons[$library_status] ?? '📚') . ' در کتابخانه';
                            else: ?>
                            + افزودن به کتابخانه
                            <?php endif; ?>
                        </button>
                        <div class="library-status-menu" id="library-menu-<?php echo $novel_id; ?>" hidden>
                            <?php foreach (['reading'=>'📖 در حال خواندن','plan_to_read'=>'📋 می‌خواهم بخوانم','on_hold'=>'⏸ متوقف','completed'=>'✅ خوانده‌ام','dropped'=>'❌ رها کردم'] as $s=>$l): ?>
                            <button class="library-status-btn <?php echo $library_status===$s?'active':''; ?>" data-status="<?php echo $s; ?>" data-novel="<?php echo $novel_id; ?>"><?php echo $l; ?></button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- دنبال کردن -->
                    <?php if (novel_is_module_active('follow_system')): ?>
                    <button class="btn btn-ghost btn-follow-novel <?php echo $my_follow_novel ? 'following' : ''; ?>"
                            data-novel="<?php echo $novel_id; ?>">
                        <?php echo $my_follow_novel ? '🔔 دنبال می‌کنم' : '🔔 دنبال کردن'; ?>
                    </button>
                    <?php endif; ?>

                    <!-- اشتراک‌گذاری -->
                    <?php if (novel_is_module_active('share')): ?>
                    <button class="btn btn-ghost" id="btn-share-novel"
                            data-url="<?php echo esc_attr(get_permalink($novel_id)); ?>"
                            data-title="<?php echo esc_attr($post->post_title); ?>">
                        📤 اشتراک‌گذاری
                    </button>
                    <?php endif; ?>
                </div>

                <!-- بنرهای نویسنده -->
                <?php if (!empty($banners) && novel_is_module_active('author_banners')): ?>
                <div class="novel-banners">
                    <?php foreach ($banners as $banner): ?>
                    <a href="<?php echo esc_url(get_permalink($banner->novel_id)); ?>"
                       class="novel-banner-item"
                       data-banner="<?php echo $banner->id; ?>"
                       onclick="novelTrackBannerClick(<?php echo $banner->id; ?>)">
                        <?php echo esc_html($banner->banner_text ?: "📢 رمان جدید از نویسنده «" . get_the_author_meta('display_name', $banner->author_id) . "»"); ?>
                    </a>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <!-- لینک انیمه/مانگا -->
                <?php if ($has_anime && $anime_url): ?>
                <a href="<?php echo esc_url($anime_url); ?>" target="_blank" rel="noopener" class="adaptation-link">
                    🎬 تماشای انیمه
                </a>
                <?php endif; ?>
                <?php if ($has_manga && $manga_url): ?>
                <a href="<?php echo esc_url($manga_url); ?>" target="_blank" rel="noopener" class="adaptation-link">
                    📔 مطالعه مانگا
                </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- تب‌های محتوا -->
        <div class="novel-content-tabs">
            <div class="tabs-nav" role="tablist">
                <button class="tab-btn active" role="tab" data-tab="synopsis">📝 خلاصه</button>
                <button class="tab-btn" role="tab" data-tab="chapters">📚 فصل‌ها (<?php echo novel_format_number($chapter_count); ?>)</button>
                <button class="tab-btn" role="tab" data-tab="comments">💬 دیدگاه‌ها</button>
                <?php if (novel_is_module_active('review')): ?>
                <button class="tab-btn" role="tab" data-tab="reviews">⭐ نقدها</button>
                <?php endif; ?>
                <?php if (novel_is_module_active('theory')): ?>
                <button class="tab-btn" role="tab" data-tab="theories">🧠 تئوری‌ها</button>
                <?php endif; ?>
                <?php if (novel_is_module_active('predictions')): ?>
                <button class="tab-btn" role="tab" data-tab="predictions">🔮 پیش‌بینی</button>
                <?php endif; ?>
                <?php if (novel_is_module_active('polls')): ?>
                <button class="tab-btn" role="tab" data-tab="poll">📊 نظرسنجی</button>
                <?php endif; ?>
            </div>

            <!-- خلاصه -->
            <div class="tab-content active" id="tab-synopsis" role="tabpanel">
                <div class="novel-synopsis">
                    <?php the_content(); ?>
                </div>
                <?php if ($en_name): ?>
                <p class="en-name-display">نام انگلیسی: <em><?php echo esc_html($en_name); ?></em></p>
                <?php endif; ?>
                <?php
                $nonce_rate = wp_create_nonce('novel_nonce');
                // نمودار توزیع امتیاز
                if ($rating > 0): ?>
                <div class="rating-distribution" id="rating-dist-<?php echo $novel_id; ?>" data-novel="<?php echo $novel_id; ?>">
                    <h4>توزیع امتیازات</h4>
                    <div class="dist-chart"></div>
                </div>
                <?php endif; ?>
            </div>

            <!-- فصل‌ها -->
            <div class="tab-content" id="tab-chapters" role="tabpanel">
                <div class="chapters-toolbar">
                    <div class="chapter-search">
                        <input type="text" id="chapter-filter" placeholder="🔍 فیلتر فصل..." class="form-input">
                    </div>
                    <div class="chapter-sort">
                        <button class="sort-btn active" data-sort="asc">↑ قدیم به جدید</button>
                        <button class="sort-btn" data-sort="desc">↓ جدید به قدیم</button>
                    </div>
                </div>

                <?php
                // گروه‌بندی بر اساس جلد
                $volumes = [];
                foreach ($chapters as $ch) {
                    $vol = get_post_meta($ch->ID, 'chapter_volume', true) ?: 'فصل‌های اصلی';
                    $volumes[$vol][] = $ch;
                }
                ?>
                <div class="chapters-list" id="chapters-list">
                    <?php foreach ($volumes as $vol_name => $vol_chapters): ?>
                    <div class="volume-group">
                        <?php if (count($volumes) > 1): ?>
                        <button class="volume-header" onclick="this.nextElementSibling.classList.toggle('collapsed')">
                            📁 <?php echo esc_html($vol_name); ?>
                            <span class="vol-chapter-count"><?php echo novel_to_persian(count($vol_chapters)); ?> فصل</span>
                            <svg class="chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
                        </button>
                        <?php endif; ?>
                        <div class="volume-chapters">
                            <?php foreach ($vol_chapters as $ch):
                                $ch_num    = get_post_meta($ch->ID, 'chapter_number', true);
                                $is_vip    = get_post_meta($ch->ID, 'is_vip', true);
                                $coin_price = (int)get_post_meta($ch->ID, 'coin_price', true) ?: 5;
                                $has_access = novel_has_chapter_access($ch->ID, $user_id);
                                $ch_mood    = get_post_meta($ch->ID, 'chapter_mood', true);
                                $word_count = (int)get_post_meta($ch->ID, 'chapter_word_count', true);
                                $read_time  = $word_count > 0 ? novel_get_reading_time_from_words($word_count) : 0;
                                $mood_icons = ['epic_battle'=>'⚔️','sad'=>'😢','romantic'=>'❤','mysterious'=>'🌙','peaceful'=>'🌸','horror'=>'👻','adventure'=>'🗺','celebration'=>'🎉'];

                                // بررسی خوانده‌شدن
                                $is_read = false;
                                if ($user_id) {
                                    $is_read = (bool)$wpdb->get_var($wpdb->prepare(
                                        "SELECT id FROM {$wpdb->prefix}reading_history WHERE user_id=%d AND chapter_id=%d",
                                        $user_id, $ch->ID
                                    ));
                                }
                            ?>
                            <div class="chapter-row <?php echo $is_read ? 'read' : ''; ?>" data-title="<?php echo esc_attr($ch->post_title); ?>" data-num="<?php echo (int)$ch_num; ?>">
                                <a href="<?php echo $has_access ? esc_url(get_permalink($ch->ID)) : 'javascript:void(0)'; ?>"
                                   class="chapter-link <?php echo !$has_access ? 'locked' : ''; ?>"
                                   <?php if (!$has_access && $is_vip): ?>data-chapter="<?php echo $ch->ID; ?>" data-price="<?php echo $coin_price; ?>" onclick="novelShowBuyChapter(this)"<?php endif; ?>>

                                    <span class="ch-number"><?php echo novel_to_persian($ch_num); ?></span>
                                    <div class="ch-info">
                                        <span class="ch-title"><?php echo esc_html($ch->post_title); ?></span>
                                        <div class="ch-meta">
                                            <?php if ($ch_mood && isset($mood_icons[$ch_mood])): ?>
                                            <span class="ch-mood"><?php echo $mood_icons[$ch_mood]; ?></span>
                                            <?php endif; ?>
                                            <?php if ($word_count): ?>
                                            <span class="ch-words"><?php echo novel_format_number($word_count); ?> کلمه</span>
                                            <?php endif; ?>
                                            <?php if ($read_time): ?>
                                            <span class="ch-time">~<?php echo novel_to_persian($read_time); ?> دقیقه</span>
                                            <?php endif; ?>
                                            <span class="ch-date"><?php echo novel_time_ago($ch->post_date); ?></span>
                                        </div>
                                    </div>
                                    <div class="ch-right">
                                        <?php if ($is_vip && !$has_access): ?>
                                        <span class="vip-lock">🔒 <?php echo novel_to_persian($coin_price); ?>💰</span>
                                        <?php elseif ($is_vip && $has_access): ?>
                                        <span class="vip-owned">✅ خریداری‌شده</span>
                                        <?php endif; ?>
                                        <?php if ($is_read): ?><span class="read-check">✓</span><?php endif; ?>
                                    </div>
                                </a>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- دیدگاه‌ها -->
            <div class="tab-content" id="tab-comments" role="tabpanel">
                <?php get_template_part('part-comments', null, ['post_id' => $novel_id, 'type' => 'comment']); ?>
            </div>

            <!-- نقدها -->
            <?php if (novel_is_module_active('review')): ?>
            <div class="tab-content" id="tab-reviews" role="tabpanel">
                <?php get_template_part('part-comments', null, ['post_id' => $novel_id, 'type' => 'review']); ?>
            </div>
            <?php endif; ?>

            <!-- تئوری‌ها -->
            <?php if (novel_is_module_active('theory')): ?>
            <div class="tab-content" id="tab-theories" role="tabpanel">
                <?php get_template_part('part-comments', null, ['post_id' => $novel_id, 'type' => 'theory']); ?>
            </div>
            <?php endif; ?>

            <!-- پیش‌بینی -->
            <?php if (novel_is_module_active('predictions')): ?>
            <div class="tab-content" id="tab-predictions" role="tabpanel">
                <?php get_template_part('part-predictions', null, ['novel_id' => $novel_id]); ?>
            </div>
            <?php endif; ?>

            <!-- نظرسنجی -->
            <?php if (novel_is_module_active('polls')): ?>
            <div class="tab-content" id="tab-poll" role="tabpanel">
                <div id="novel-poll-container" data-novel="<?php echo $novel_id; ?>">
                    <div class="loading-spinner">⏳ در حال بارگذاری...</div>
                </div>
            </div>
            <?php endif; ?>
        </div>

    </div><!-- /.container -->
</main>

<!-- مودال خرید فصل -->
<div class="buy-chapter-modal" id="buy-chapter-modal" hidden role="dialog">
    <div class="modal-backdrop" onclick="document.getElementById('buy-chapter-modal').hidden=true"></div>
    <div class="modal-inner">
        <h3>🔒 خرید فصل VIP</h3>
        <p>برای مطالعه این فصل باید آن را خریداری کنید.</p>
        <div class="buy-chapter-info">
            <div class="buy-balance">موجودی شما: <strong id="user-balance"><?php echo $user_id ? novel_format_number(novel_get_coin_balance($user_id)) : '—'; ?></strong> 💰</div>
            <div class="buy-price">قیمت فصل: <strong id="chapter-price-display">—</strong> 💰</div>
        </div>
        <?php if (!$user_id): ?>
        <a href="<?php echo esc_url(get_permalink(get_option('novel_auth_page_id'))); ?>" class="btn btn-primary">ورود برای خرید</a>
        <?php else: ?>
        <div class="modal-actions">
            <button class="btn btn-primary" id="btn-confirm-buy">✅ خرید و مطالعه</button>
            <a href="<?php echo esc_url(get_permalink(get_option('novel_dashboard_page_id'))); ?>?tab=wallet" class="btn btn-ghost">💰 شارژ کیف‌پول</a>
            <button class="btn btn-ghost" onclick="document.getElementById('buy-chapter-modal').hidden=true">انصراف</button>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
// داده‌های رمان برای JS
window.NovelData = {
    novelId: <?php echo $novel_id; ?>,
    userId: <?php echo $user_id; ?>,
    nonce: '<?php echo wp_create_nonce('novel_nonce'); ?>',
    ajaxUrl: '<?php echo admin_url('admin-ajax.php'); ?>',
    strings: {
        addLibrary: '+ افزودن به کتابخانه',
        inLibrary: '📚 در کتابخانه',
        rateFirst: 'برای امتیازدهی حداقل ۳ فصل بخوانید.',
        loginRequired: 'برای این عمل باید وارد شوید.',
        loginUrl: '<?php echo esc_js(get_permalink(get_option('novel_auth_page_id'))); ?>',
    }
};
</script>

<?php get_footer(); ?>

<?php
function novel_get_reading_time_from_words($words) {
    return max(1, (int)ceil($words / 200));
}
?>
