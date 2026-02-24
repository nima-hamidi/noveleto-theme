<?php
/**
 * Template: صفحه اصلی
 */

if (!defined('ABSPATH')) exit;

get_header();

global $wpdb;
$user_id  = get_current_user_id();
$sections = get_option('novel_homepage_sections', novel_get_default_sections());
usort($sections, fn($a, $b) => ($a['order'] ?? 0) - ($b['order'] ?? 0));

// پیش‌بارگذاری داده‌های موردنیاز
$featured_novels = get_posts(['post_type'=>'novel','posts_per_page'=>6,'post_status'=>'publish',
    'meta_key'=>'is_featured','meta_value'=>'1']);
if (empty($featured_novels)) {
    $featured_novels = get_posts(['post_type'=>'novel','posts_per_page'=>6,'post_status'=>'publish',
        'meta_key'=>'novel_rating','orderby'=>'meta_value_num','order'=>'DESC']);
}

$continue_reading = [];
if ($user_id && novel_is_module_active('history')) {
    $recent = $wpdb->get_results($wpdb->prepare(
        "SELECT rh.novel_id, rh.chapter_id, rh.read_at FROM {$wpdb->prefix}reading_history rh
         INNER JOIN (SELECT novel_id, MAX(read_at) as max_at FROM {$wpdb->prefix}reading_history WHERE user_id=%d GROUP BY novel_id) t
         ON rh.novel_id=t.novel_id AND rh.read_at=t.max_at
         WHERE rh.user_id=%d ORDER BY rh.read_at DESC LIMIT 6",
        $user_id, $user_id
    ));
    $continue_reading = $recent ?: [];
}

$daily_highlight = get_option('novel_daily_highlight');
$weekly_challenge = get_option('novel_weekly_challenge');

$active_quiz = $wpdb->get_row("SELECT * FROM {$wpdb->prefix}quizzes WHERE is_active=1 AND quiz_date=CURDATE() LIMIT 1");
$active_poll = $wpdb->get_row("SELECT * FROM {$wpdb->prefix}polls WHERE status='active' AND (novel_id IS NULL OR novel_id=0) AND (expires_at IS NULL OR expires_at>NOW()) ORDER BY created_at DESC LIMIT 1");

foreach ($sections as $sec) :
    if (empty($sec['enabled'])) continue;
    $key = $sec['key'];

    switch ($key) :

    // ══════════ اسلایدر اصلی ══════════
    case 'hero_slider': ?>
    <section class="hero-slider-section" id="hero-slider">
        <div class="swiper hero-swiper">
            <div class="swiper-wrapper">
                <?php foreach ($featured_novels as $novel) :
                    $cover = get_the_post_thumbnail_url($novel->ID, 'large') ?: '';
                    $genres = wp_get_post_terms($novel->ID, 'genre', ['fields'=>'names']);
                    $rating = (float)get_post_meta($novel->ID, 'novel_rating', true);
                    $ch_count = count(get_posts(['post_type'=>'chapter','posts_per_page'=>-1,'fields'=>'ids',
                        'meta_key'=>'chapter_novel_id','meta_value'=>$novel->ID]));
                ?>
                <div class="swiper-slide hero-slide" style="background-image:url('<?php echo esc_url($cover); ?>')">
                    <div class="hero-overlay"></div>
                    <div class="hero-content">
                        <div class="hero-meta">
                            <span class="hero-type"><?php echo esc_html(get_post_meta($novel->ID,'novel_type',true) ?: 'WN'); ?></span>
                            <?php foreach (array_slice($genres,0,2) as $g): ?>
                            <span class="hero-genre"><?php echo esc_html($g); ?></span>
                            <?php endforeach; ?>
                        </div>
                        <h2 class="hero-title"><?php echo esc_html($novel->post_title); ?></h2>
                        <p class="hero-excerpt"><?php echo esc_html(wp_trim_words($novel->post_content, 20)); ?></p>
                        <div class="hero-stats">
                            <?php if ($rating): ?>
                            <span>⭐ <?php echo novel_to_persian($rating); ?>/۱۰</span>
                            <?php endif; ?>
                            <span>📚 <?php echo novel_format_number($ch_count); ?> فصل</span>
                        </div>
                        <div class="hero-actions">
                            <a href="<?php echo esc_url(get_permalink($novel->ID)); ?>" class="btn btn-primary">مطالعه</a>
                            <?php if (novel_is_module_active('library')): ?>
                            <button class="btn btn-glass btn-library" data-novel="<?php echo $novel->ID; ?>" data-status="">+ کتابخانه</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="swiper-pagination"></div>
            <div class="swiper-button-prev"></div>
            <div class="swiper-button-next"></div>
        </div>
    </section>
    <?php break;

    // ══════════ ادامه مطالعه ══════════
    case 'continue_reading':
        if (empty($continue_reading)) break; ?>
    <section class="section-continue-reading" id="continue-reading">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">▶ ادامه مطالعه</h2>
                <a href="<?php echo esc_url(get_permalink(get_option('novel_dashboard_page_id')).'?tab=history'); ?>" class="section-more">همه تاریخچه</a>
            </div>
            <div class="continue-list">
                <?php foreach ($continue_reading as $r) :
                    $novel = get_post($r->novel_id);
                    $chapter = get_post($r->chapter_id);
                    if (!$novel || !$chapter) continue;
                    $ch_num = get_post_meta($r->chapter_id, 'chapter_number', true);
                    $progress = (int)$wpdb->get_var($wpdb->prepare(
                        "SELECT progress FROM {$wpdb->prefix}reading_history WHERE user_id=%d AND chapter_id=%d",
                        $user_id, $r->chapter_id
                    ));
                ?>
                <a href="<?php echo esc_url(get_permalink($r->chapter_id)); ?>" class="continue-card">
                    <div class="continue-cover">
                        <?php if (has_post_thumbnail($r->novel_id)): ?>
                        <img src="<?php echo esc_url(get_the_post_thumbnail_url($r->novel_id,'thumbnail')); ?>" alt="" loading="lazy">
                        <?php else: ?>
                        <div class="cover-placeholder"><?php echo mb_substr($novel->post_title,0,1); ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="continue-info">
                        <div class="continue-novel"><?php echo esc_html(mb_substr($novel->post_title,0,25)); ?></div>
                        <div class="continue-chapter">فصل <?php echo novel_to_persian($ch_num); ?></div>
                        <div class="continue-progress-bar">
                            <div class="progress-fill" style="width:<?php echo $progress; ?>%"></div>
                        </div>
                        <div class="continue-time"><?php echo novel_time_ago($r->read_at); ?></div>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php break;

    // ══════════ چالش هفتگی ══════════
    case 'weekly_challenge':
        if (!novel_is_module_active('weekly_challenge') || empty($weekly_challenge)) break; ?>
    <section class="section-weekly-challenge" id="weekly-challenge">
        <div class="container">
            <div class="challenge-card">
                <div class="challenge-icon">🏆</div>
                <div class="challenge-content">
                    <div class="challenge-label">چالش هفتگی</div>
                    <h3 class="challenge-title"><?php echo esc_html($weekly_challenge['title'] ?? 'چالش این هفته'); ?></h3>
                    <p class="challenge-desc"><?php echo esc_html($weekly_challenge['description'] ?? ''); ?></p>
                    <?php if (!empty($weekly_challenge['prize'])): ?>
                    <div class="challenge-prize">🎁 جایزه: <strong><?php echo novel_format_number($weekly_challenge['prize']); ?> سکه</strong></div>
                    <?php endif; ?>
                    <?php if (!empty($weekly_challenge['ends_at'])): ?>
                    <div class="challenge-countdown" data-end="<?php echo esc_attr($weekly_challenge['ends_at']); ?>">
                        <span class="countdown-label">پایان چالش:</span>
                        <span class="countdown-timer"></span>
                    </div>
                    <?php endif; ?>
                </div>
                <?php if (!empty($weekly_challenge['progress']) && $user_id): ?>
                <div class="challenge-progress">
                    <div class="progress-circle" data-value="<?php echo (int)$weekly_challenge['progress']; ?>">
                        <svg viewBox="0 0 100 100">
                            <circle class="bg" cx="50" cy="50" r="45"/>
                            <circle class="fill" cx="50" cy="50" r="45" stroke-dasharray="<?php echo (int)$weekly_challenge['progress'] * 2.827; ?> 282.7"/>
                        </svg>
                        <span><?php echo novel_to_persian($weekly_challenge['progress']); ?>%</span>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
    <?php break;

    // ══════════ پرطرفدارترین‌ها ══════════
    case 'trending': ?>
    <section class="section-trending" id="trending">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">🔥 محبوب‌ترین‌ها</h2>
                <div class="period-tabs">
                    <button class="period-btn active" data-period="week">هفته</button>
                    <button class="period-btn" data-period="month">ماه</button>
                    <button class="period-btn" data-period="all">همه</button>
                </div>
                <a href="<?php echo esc_url(get_permalink(get_option('novel_rankings_page_id'))); ?>" class="section-more">رتبه‌بندی کامل</a>
            </div>
            <div class="novel-grid trending-grid" id="trending-grid">
                <?php
                $trending = get_posts(['post_type'=>'novel','posts_per_page'=>12,'post_status'=>'publish',
                    'meta_key'=>'weekly_views','orderby'=>'meta_value_num','order'=>'DESC',
                    'meta_query'=>[['key'=>'weekly_views','type'=>'NUMERIC']]]);
                if (empty($trending)) {
                    $trending = get_posts(['post_type'=>'novel','posts_per_page'=>12,'post_status'=>'publish',
                        'orderby'=>'date','order'=>'DESC']);
                }
                foreach ($trending as $i => $novel):
                    $rating = (float)get_post_meta($novel->ID,'novel_rating',true);
                    $views  = (int)get_post_meta($novel->ID,'weekly_views',true);
                    $status = wp_get_post_terms($novel->ID,'novel_status',['fields'=>'names']);
                ?>
                <div class="novel-card" data-id="<?php echo $novel->ID; ?>">
                    <a href="<?php echo esc_url(get_permalink($novel->ID)); ?>" class="novel-card-inner">
                        <div class="novel-thumb">
                            <?php if (has_post_thumbnail($novel->ID)): ?>
                            <img src="<?php echo esc_url(get_the_post_thumbnail_url($novel->ID,'medium')); ?>"
                                 alt="<?php echo esc_attr($novel->post_title); ?>"
                                 loading="lazy" width="160" height="220">
                            <?php else: ?>
                            <div class="thumb-placeholder"><?php echo mb_substr($novel->post_title,0,1); ?></div>
                            <?php endif; ?>
                            <div class="novel-rank"><?php echo novel_to_persian($i+1); ?></div>
                            <?php if (!empty($status)): ?>
                            <div class="novel-status-badge"><?php echo esc_html($status[0]); ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="novel-card-info">
                            <h3 class="novel-card-title"><?php echo esc_html($novel->post_title); ?></h3>
                            <?php $genres = wp_get_post_terms($novel->ID,'genre',['fields'=>'names']); ?>
                            <div class="novel-card-genres">
                                <?php foreach (array_slice($genres,0,2) as $g): ?>
                                <span class="genre-tag-sm"><?php echo esc_html($g); ?></span>
                                <?php endforeach; ?>
                            </div>
                            <div class="novel-card-stats">
                                <?php if ($rating): ?><span>⭐ <?php echo novel_to_persian($rating); ?></span><?php endif; ?>
                                <?php if ($views): ?><span>👁 <?php echo novel_format_number($views); ?></span><?php endif; ?>
                            </div>
                        </div>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php break;

    // ══════════ کوئیز فعال ══════════
    case 'active_quiz':
        if (!novel_is_module_active('quiz') || empty($active_quiz)) break; ?>
    <section class="section-quiz" id="quiz-section">
        <div class="container">
            <div class="quiz-banner">
                <div class="quiz-banner-icon">🎯</div>
                <div class="quiz-banner-content">
                    <h3><?php echo esc_html($active_quiz->title); ?></h3>
                    <p>در کوئیز امروز شرکت کن و سکه جایزه بگیر!</p>
                    <div class="quiz-prizes">
                        <?php $prizes = get_option('novel_quiz_prizes',['1st'=>50,'2nd'=>30,'3rd'=>20,'participant'=>2]); ?>
                        <span>🥇 <?php echo novel_to_persian($prizes['1st'] ?? 50); ?> سکه</span>
                        <span>🥈 <?php echo novel_to_persian($prizes['2nd'] ?? 30); ?> سکه</span>
                        <span>🥉 <?php echo novel_to_persian($prizes['3rd'] ?? 20); ?> سکه</span>
                        <span>🎖 شرکت: <?php echo novel_to_persian($prizes['participant'] ?? 2); ?> سکه</span>
                    </div>
                    <?php
                    $participated = false;
                    if ($user_id) {
                        $participated = (bool)$wpdb->get_var($wpdb->prepare(
                            "SELECT id FROM {$wpdb->prefix}quiz_attempts WHERE quiz_id=%d AND user_id=%d",
                            $active_quiz->id, $user_id
                        ));
                    }
                    ?>
                    <?php if ($participated): ?>
                    <button class="btn btn-glass" disabled>✅ شرکت کردید</button>
                    <?php else: ?>
                    <button class="btn btn-primary" id="btn-start-quiz" data-quiz="<?php echo $active_quiz->id; ?>">
                        ▶ شروع کوئیز
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
    <?php break;

    // ══════════ برگزیده روز ══════════
    case 'daily_highlight':
        if (!novel_is_module_active('daily_highlight') || empty($daily_highlight)) break;
        $hl_chapter = isset($daily_highlight['chapter_id']) ? get_post($daily_highlight['chapter_id']) : null;
        if (!$hl_chapter) break;
        $hl_novel_id = get_post_meta($hl_chapter->ID, 'chapter_novel_id', true);
        $hl_novel    = $hl_novel_id ? get_post($hl_novel_id) : null;
    ?>
    <section class="section-highlight" id="daily-highlight">
        <div class="container">
            <div class="highlight-card">
                <div class="highlight-label">🌟 برگزیده روز</div>
                <div class="highlight-inner">
                    <?php if ($hl_novel && has_post_thumbnail($hl_novel_id)): ?>
                    <img src="<?php echo esc_url(get_the_post_thumbnail_url($hl_novel_id,'medium')); ?>" class="highlight-cover" alt="">
                    <?php endif; ?>
                    <div class="highlight-info">
                        <?php if ($hl_novel): ?>
                        <div class="highlight-novel"><?php echo esc_html($hl_novel->post_title); ?></div>
                        <?php endif; ?>
                        <h3 class="highlight-chapter"><?php echo esc_html($hl_chapter->post_title); ?></h3>
                        <p class="highlight-excerpt"><?php echo esc_html(wp_trim_words(strip_tags($hl_chapter->post_content), 25)); ?></p>
                        <div class="highlight-stats">
                            <span>❤️ <?php echo novel_format_number($daily_highlight['likes'] ?? 0); ?> لایک</span>
                            <span>👁 <?php echo novel_format_number($daily_highlight['views'] ?? 0); ?> بازدید</span>
                        </div>
                        <a href="<?php echo esc_url(get_permalink($hl_chapter->ID)); ?>" class="btn btn-primary">📖 مطالعه</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <?php break;

    // ══════════ آخرین به‌روزرسانی‌ها ══════════
    case 'latest_updates': ?>
    <section class="section-updates" id="latest-updates">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">🆕 آخرین به‌روزرسانی‌ها</h2>
                <a href="<?php echo get_post_type_archive_link('novel'); ?>" class="section-more">همه رمان‌ها</a>
            </div>
            <div class="updates-list">
                <?php
                $latest_chapters = get_posts(['post_type'=>'chapter','posts_per_page'=>10,'post_status'=>'publish','orderby'=>'date','order'=>'DESC']);
                foreach ($latest_chapters as $ch) :
                    $novel_id_ch = (int)get_post_meta($ch->ID,'chapter_novel_id',true);
                    if (!$novel_id_ch) continue;
                    $novel_ch = get_post($novel_id_ch);
                    if (!$novel_ch) continue;
                    $ch_num = get_post_meta($ch->ID,'chapter_number',true);
                    $is_vip = get_post_meta($ch->ID,'is_vip',true);
                ?>
                <a href="<?php echo esc_url(get_permalink($ch->ID)); ?>" class="update-item">
                    <div class="update-cover">
                        <?php if (has_post_thumbnail($novel_id_ch)): ?>
                        <img src="<?php echo esc_url(get_the_post_thumbnail_url($novel_id_ch,'thumbnail')); ?>" alt="" loading="lazy">
                        <?php else: ?>
                        <div class="cover-placeholder sm"><?php echo mb_substr($novel_ch->post_title,0,1); ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="update-info">
                        <div class="update-novel"><?php echo esc_html(mb_substr($novel_ch->post_title,0,28)); ?></div>
                        <div class="update-chapter">
                            فصل <?php echo novel_to_persian($ch_num); ?>
                            <?php if ($is_vip): ?><span class="vip-badge-sm">VIP</span><?php endif; ?>
                        </div>
                    </div>
                    <div class="update-time"><?php echo novel_time_ago($ch->post_date); ?></div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php break;

    // ══════════ رمان‌های پرطرفدار ══════════
    case 'popular_novels': ?>
    <section class="section-popular" id="popular-novels">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">📚 رمان‌های پرطرفدار</h2>
                <a href="<?php echo get_post_type_archive_link('novel').'?sort=popular'; ?>" class="section-more">بیشتر</a>
            </div>
            <div class="novel-scroll-row">
                <?php
                $popular = get_posts(['post_type'=>'novel','posts_per_page'=>10,'post_status'=>'publish',
                    'meta_key'=>'novel_followers','orderby'=>'meta_value_num','order'=>'DESC',
                    'meta_query'=>[['key'=>'novel_followers','type'=>'NUMERIC']]]);
                foreach ($popular as $novel) :
                    $genres = wp_get_post_terms($novel->ID,'genre',['fields'=>'names']);
                    $rating = (float)get_post_meta($novel->ID,'novel_rating',true);
                ?>
                <div class="novel-card-compact">
                    <a href="<?php echo esc_url(get_permalink($novel->ID)); ?>">
                        <?php if (has_post_thumbnail($novel->ID)): ?>
                        <img src="<?php echo esc_url(get_the_post_thumbnail_url($novel->ID,'medium')); ?>" alt="<?php echo esc_attr($novel->post_title); ?>" loading="lazy">
                        <?php else: ?>
                        <div class="thumb-placeholder"><?php echo mb_substr($novel->post_title,0,1); ?></div>
                        <?php endif; ?>
                        <div class="novel-card-compact-info">
                            <span class="ncc-title"><?php echo esc_html(mb_substr($novel->post_title,0,20)); ?></span>
                            <?php if ($rating): ?><span class="ncc-rating">⭐<?php echo novel_to_persian($rating); ?></span><?php endif; ?>
                            <?php if (!empty($genres)): ?><span class="ncc-genre"><?php echo esc_html($genres[0]); ?></span><?php endif; ?>
                        </div>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php break;

    // ══════════ جدیدترین رمان‌ها ══════════
    case 'newest_novels': ?>
    <section class="section-newest" id="newest-novels">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">✨ جدیدترین رمان‌ها</h2>
                <a href="<?php echo get_post_type_archive_link('novel').'?sort=newest'; ?>" class="section-more">بیشتر</a>
            </div>
            <div class="novel-grid grid-4">
                <?php
                $newest = get_posts(['post_type'=>'novel','posts_per_page'=>8,'post_status'=>'publish','orderby'=>'date','order'=>'DESC']);
                foreach ($newest as $novel) :
                    $rating = (float)get_post_meta($novel->ID,'novel_rating',true);
                    $genres = wp_get_post_terms($novel->ID,'genre',['fields'=>'names']);
                ?>
                <div class="novel-card">
                    <a href="<?php echo esc_url(get_permalink($novel->ID)); ?>" class="novel-card-inner">
                        <div class="novel-thumb">
                            <?php if (has_post_thumbnail($novel->ID)): ?>
                            <img src="<?php echo esc_url(get_the_post_thumbnail_url($novel->ID,'medium')); ?>" alt="" loading="lazy">
                            <?php else: ?>
                            <div class="thumb-placeholder"><?php echo mb_substr($novel->post_title,0,1); ?></div>
                            <?php endif; ?>
                            <div class="novel-new-badge">جدید</div>
                        </div>
                        <div class="novel-card-info">
                            <h3 class="novel-card-title"><?php echo esc_html($novel->post_title); ?></h3>
                            <div class="novel-card-genres">
                                <?php foreach (array_slice($genres,0,2) as $g): ?>
                                <span class="genre-tag-sm"><?php echo esc_html($g); ?></span>
                                <?php endforeach; ?>
                            </div>
                            <?php if ($rating): ?>
                            <div class="novel-card-stats"><span>⭐ <?php echo novel_to_persian($rating); ?>/۱۰</span></div>
                            <?php endif; ?>
                        </div>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php break;

    // ══════════ برترین نویسندگان ══════════
    case 'top_authors': ?>
    <section class="section-authors" id="top-authors">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">✍️ برترین نویسندگان</h2>
                <a href="<?php echo esc_url(get_permalink(get_option('novel_authors_page_id'))); ?>" class="section-more">همه نویسندگان</a>
            </div>
            <div class="authors-row">
                <?php
                $authors = get_users(['role'=>'author','number'=>8,'meta_key'=>'novel_total_reads',
                    'orderby'=>'meta_value_num','order'=>'DESC']);
                if (empty($authors)) {
                    $authors = get_users(['role'=>'author','number'=>8]);
                }
                foreach ($authors as $author) :
                    $novel_count = count(get_posts(['post_type'=>'novel','author'=>$author->ID,'post_status'=>'publish','fields'=>'ids','posts_per_page'=>-1]));
                    $total_reads = (int)get_user_meta($author->ID,'novel_total_reads',true);
                    $is_following = $user_id ? (bool)$wpdb->get_var($wpdb->prepare(
                        "SELECT id FROM {$wpdb->prefix}user_follows WHERE follower_id=%d AND following_id=%d",
                        $user_id, $author->ID
                    )) : false;
                ?>
                <div class="author-card">
                    <a href="<?php echo esc_url(get_author_posts_url($author->ID)); ?>" class="author-avatar-link">
                        <img src="<?php echo esc_url(novel_get_avatar($author->ID, 72)); ?>" alt="<?php echo esc_attr($author->display_name); ?>" width="72" height="72">
                    </a>
                    <h4 class="author-name"><a href="<?php echo esc_url(get_author_posts_url($author->ID)); ?>"><?php echo esc_html($author->display_name); ?></a></h4>
                    <div class="author-meta">
                        <span>📚 <?php echo novel_to_persian($novel_count); ?> رمان</span>
                        <?php if ($total_reads): ?><span>👁 <?php echo novel_format_number($total_reads); ?></span><?php endif; ?>
                    </div>
                    <?php if (novel_is_module_active('follow_system') && $user_id && $user_id !== $author->ID): ?>
                    <button class="btn btn-sm btn-follow <?php echo $is_following?'following':''; ?>" data-user="<?php echo $author->ID; ?>">
                        <?php echo $is_following ? '✓ دنبال می‌کنم' : '+ دنبال کردن'; ?>
                    </button>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php break;

    // ══════════ دعوت به ثبت‌نام ══════════
    case 'cta_register':
        if (is_user_logged_in()) break; ?>
    <section class="section-cta" id="cta-register">
        <div class="container">
            <div class="cta-card">
                <div class="cta-emoji">🚀</div>
                <h2 class="cta-title">همین الان شروع کن!</h2>
                <p class="cta-desc">به جامعه هزاران خواننده رمان فارسی بپیوند. کتابخانه شخصی، دیدگاه‌گذاری، سکه و بیشتر...</p>
                <div class="cta-benefits">
                    <span>✅ کتابخانه شخصی</span>
                    <span>✅ اعلان فصل جدید</span>
                    <span>✅ ۱۰ سکه هدیه خوش‌آمدگویی</span>
                    <span>✅ شرکت در کوئیز</span>
                </div>
                <div class="cta-actions">
                    <a href="<?php echo esc_url(get_permalink(get_option('novel_auth_page_id')).'?action=register'); ?>" class="btn btn-primary btn-lg">🎉 ثبت‌نام رایگان</a>
                    <a href="<?php echo esc_url(get_permalink(get_option('novel_auth_page_id')).'?action=login'); ?>" class="btn btn-ghost btn-lg">ورود</a>
                </div>
            </div>
        </div>
    </section>
    <?php break;

    // ══════════ آخرین دیدگاه‌ها ══════════
    case 'recent_comments': ?>
    <section class="section-recent-comments" id="recent-comments">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">💬 آخرین دیدگاه‌ها</h2>
            </div>
            <div class="comments-masonry">
                <?php
                $recent_comments = get_comments(['number'=>6,'status'=>'approve','orderby'=>'comment_date','order'=>'DESC']);
                foreach ($recent_comments as $comment) :
                    $post_title = get_the_title($comment->comment_post_ID);
                    $post_url   = get_permalink($comment->comment_post_ID);
                    $type       = get_comment_meta($comment->comment_ID,'comment_type',true) ?: 'comment';
                    $likes      = (int)get_comment_meta($comment->comment_ID,'likes_count',true);
                ?>
                <div class="comment-snippet">
                    <div class="cs-header">
                        <img src="<?php echo esc_url(novel_get_avatar($comment->user_id, 36)); ?>" width="36" height="36" alt="">
                        <div class="cs-author-info">
                            <span class="cs-author"><?php echo esc_html($comment->comment_author); ?></span>
                            <span class="cs-time"><?php echo novel_time_ago($comment->comment_date); ?></span>
                        </div>
                        <?php if ($type !== 'comment'): ?>
                        <span class="cs-type-badge"><?php echo $type==='review'?'⭐ نقد':($type==='theory'?'🧠 تئوری':'💬'); ?></span>
                        <?php endif; ?>
                    </div>
                    <p class="cs-text"><?php echo esc_html(mb_substr(strip_tags($comment->comment_content),0,100)); ?>...</p>
                    <div class="cs-footer">
                        <a href="<?php echo esc_url($post_url); ?>" class="cs-novel"><?php echo esc_html(mb_substr($post_title,0,25)); ?></a>
                        <?php if ($likes): ?><span class="cs-likes">👍 <?php echo novel_format_number($likes); ?></span><?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php break;

    // ══════════ نظرسنجی ══════════
    case 'active_poll':
        if (!novel_is_module_active('polls') || empty($active_poll)) break; ?>
    <section class="section-poll" id="active-poll">
        <div class="container">
            <div class="poll-widget" id="homepage-poll" data-poll="<?php echo $active_poll->id; ?>">
                <h3 class="poll-question"><?php echo esc_html($active_poll->question); ?></h3>
                <?php
                $poll_options = $wpdb->get_results($wpdb->prepare(
                    "SELECT id, option_text, votes FROM {$wpdb->prefix}poll_options WHERE poll_id=%d ORDER BY id",
                    $active_poll->id
                ));
                $total_votes  = array_sum(array_column($poll_options,'votes'));
                $my_vote      = $user_id ? (int)$wpdb->get_var($wpdb->prepare(
                    "SELECT option_id FROM {$wpdb->prefix}poll_votes WHERE poll_id=%d AND user_id=%d",
                    $active_poll->id, $user_id
                )) : 0;
                ?>
                <div class="poll-options">
                    <?php foreach ($poll_options as $opt) :
                        $pct = $total_votes > 0 ? round($opt->votes / $total_votes * 100) : 0;
                        $voted = ($my_vote === (int)$opt->id);
                    ?>
                    <button class="poll-option <?php echo $voted?'voted':''; ?> <?php echo $my_vote?'results-mode':''; ?>"
                            data-poll="<?php echo $active_poll->id; ?>"
                            data-option="<?php echo $opt->id; ?>"
                            <?php echo $my_vote?'disabled':''; ?>>
                        <span class="poll-option-text"><?php echo esc_html($opt->option_text); ?></span>
                        <?php if ($my_vote): ?>
                        <span class="poll-percent"><?php echo novel_to_persian($pct); ?>%</span>
                        <div class="poll-bar" style="width:<?php echo $pct; ?>%"></div>
                        <?php endif; ?>
                    </button>
                    <?php endforeach; ?>
                </div>
                <?php if ($total_votes): ?>
                <p class="poll-total-votes"><?php echo novel_format_number($total_votes); ?> رأی</p>
                <?php endif; ?>
            </div>
        </div>
    </section>
    <?php break;

    // ══════════ خواندن با حال‌وهوا ══════════
    case 'mood_reader': ?>
    <section class="section-mood" id="mood-reader">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">🎵 با چه حال‌وهوایی می‌خوانی؟</h2>
            </div>
            <div class="mood-selector">
                <?php
                $moods = [
                    'epic_battle' => ['icon'=>'⚔️','label'=>'حماسی','color'=>'#e53e3e'],
                    'romantic'    => ['icon'=>'❤','label'=>'رمانتیک','color'=>'#ed64a6'],
                    'mysterious'  => ['icon'=>'🌙','label'=>'مرموز','color'=>'#6b46c1'],
                    'sad'         => ['icon'=>'😢','label'=>'غمگین','color'=>'#4299e1'],
                    'adventure'   => ['icon'=>'🗺','label'=>'ماجراجویی','color'=>'#38a169'],
                    'peaceful'    => ['icon'=>'🌸','label'=>'آرام','color'=>'#81e6d9'],
                    'horror'      => ['icon'=>'👻','label'=>'ترسناک','color'=>'#1a202c'],
                    'celebration' => ['icon'=>'🎉','label'=>'شادمانی','color'=>'#f6e05e'],
                ];
                foreach ($moods as $key => $mood): ?>
                <button class="mood-btn" data-mood="<?php echo $key; ?>" style="--mood-color:<?php echo $mood['color']; ?>">
                    <span class="mood-icon"><?php echo $mood['icon']; ?></span>
                    <span class="mood-label"><?php echo $mood['label']; ?></span>
                </button>
                <?php endforeach; ?>
            </div>
            <div class="mood-results" id="mood-results" hidden>
                <h4 id="mood-results-title"></h4>
                <div class="novel-grid grid-4" id="mood-novels-grid"></div>
            </div>
        </div>
    </section>
    <?php break;

    endswitch;
endforeach;

// مودال کوئیز
if (novel_is_module_active('quiz') && !empty($active_quiz)): ?>
<div class="quiz-modal" id="quiz-modal" hidden role="dialog" aria-label="کوئیز روزانه">
    <div class="modal-backdrop" onclick="NovelQuiz.close()"></div>
    <div class="modal-inner quiz-modal-inner">
        <div id="quiz-loading" class="quiz-loading">⏳ در حال بارگذاری سوالات...</div>
        <div id="quiz-content" hidden></div>
        <div id="quiz-result" hidden></div>
    </div>
</div>
<?php endif; ?>

<script>
window.HomeData = {
    userId: <?php echo $user_id ?: 0; ?>,
    nonce: '<?php echo wp_create_nonce('novel_nonce'); ?>',
    ajaxUrl: '<?php echo admin_url('admin-ajax.php'); ?>',
    quizId: <?php echo !empty($active_quiz) ? (int)$active_quiz->id : 0; ?>,
    modules: {
        library: <?php echo novel_is_module_active('library') ? 'true' : 'false'; ?>,
        coins: <?php echo novel_is_module_active('coins') ? 'true' : 'false'; ?>,
        follow: <?php echo novel_is_module_active('follow_system') ? 'true' : 'false'; ?>,
        quiz: <?php echo novel_is_module_active('quiz') ? 'true' : 'false'; ?>,
    },
    loginUrl: '<?php echo esc_js(get_permalink(get_option('novel_auth_page_id')).'?action=login'); ?>',
};
</script>

<?php get_footer(); ?>
