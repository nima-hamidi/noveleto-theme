<?php
/**
 * Template: آرشیو رمان‌ها
 */

if (!defined('ABSPATH')) exit;
get_header();

$sort       = sanitize_text_field($_GET['sort'] ?? 'newest');
$genre_id   = absint($_GET['genre'] ?? 0);
$status_id  = absint($_GET['status'] ?? 0);
$novel_type = sanitize_text_field($_GET['type'] ?? '');
$age_rating = sanitize_text_field($_GET['age'] ?? '');
$paged      = max(1, absint($_GET['paged'] ?? get_query_var('paged') ?? 1));
$search_q   = sanitize_text_field($_GET['q'] ?? '');
$per        = 24;

$args = [
    'post_type'      => 'novel',
    'post_status'    => 'publish',
    'posts_per_page' => $per,
    'paged'          => $paged,
];

if ($search_q) $args['s'] = $search_q;

$meta_query = [];
if ($novel_type) $meta_query[] = ['key'=>'novel_type','value'=>$novel_type];
if ($age_rating) $meta_query[] = ['key'=>'novel_age_rating','value'=>$age_rating];
if (!empty($meta_query)) $args['meta_query'] = $meta_query;

$tax_query = [];
if ($genre_id)  $tax_query[] = ['taxonomy'=>'genre','terms'=>[$genre_id],'field'=>'term_id'];
if ($status_id) $tax_query[] = ['taxonomy'=>'novel_status','terms'=>[$status_id],'field'=>'term_id'];
if (!empty($tax_query)) $args['tax_query'] = $tax_query;

switch ($sort) {
    case 'newest':   $args['orderby']='date'; $args['order']='DESC'; break;
    case 'oldest':   $args['orderby']='date'; $args['order']='ASC'; break;
    case 'popular':  $args['meta_key']='novel_followers'; $args['orderby']='meta_value_num'; $args['order']='DESC'; break;
    case 'top_rated':$args['meta_key']='novel_rating';   $args['orderby']='meta_value_num'; $args['order']='DESC'; break;
    case 'most_read':$args['meta_key']='total_views';    $args['orderby']='meta_value_num'; $args['order']='DESC'; break;
    default:         $args['orderby']='date'; $args['order']='DESC';
}

$query = new WP_Query($args);
$genres  = get_terms(['taxonomy'=>'genre','hide_empty'=>true,'orderby'=>'count','order'=>'DESC']);
$statuses= get_terms(['taxonomy'=>'novel_status','hide_empty'=>true]);
?>
<main class="archive-page" id="main-content">
<div class="container">

    <!-- هدر آرشیو -->
    <div class="archive-header">
        <h1 class="archive-title">
            <?php
            if ($genre_id && ($genre = get_term($genre_id,'genre'))) {
                echo '📚 رمان‌های ژانر: ' . esc_html($genre->name);
            } elseif ($search_q) {
                echo '🔍 نتایج جستجو: «' . esc_html($search_q) . '»';
            } else {
                echo '📚 همه رمان‌ها';
            }
            ?>
        </h1>
        <p class="archive-count"><?php echo novel_format_number($query->found_posts); ?> رمان یافت شد</p>
    </div>

    <div class="archive-layout">

        <!-- سایدبار فیلترها -->
        <aside class="archive-sidebar">
            <!-- جستجو -->
            <div class="filter-section">
                <form method="get" id="archive-search-form">
                    <div class="input-wrap">
                        <input type="text" name="q" value="<?php echo esc_attr($search_q); ?>"
                               class="form-input" placeholder="🔍 جستجو در رمان‌ها...">
                        <button type="submit" class="btn btn-primary btn-sm">جستجو</button>
                    </div>
                </form>
            </div>

            <!-- مرتب‌سازی -->
            <div class="filter-section">
                <h4 class="filter-title">مرتب‌سازی</h4>
                <div class="sort-options">
                    <?php
                    $sorts = ['newest'=>'🆕 جدیدترین','popular'=>'🔥 محبوب‌ترین','top_rated'=>'⭐ بهترین امتیاز','most_read'=>'👁 پربازدیدترین','oldest'=>'📅 قدیمی‌ترین'];
                    foreach ($sorts as $k=>$l): ?>
                    <a href="<?php echo add_query_arg(['sort'=>$k,'paged'=>1]); ?>"
                       class="sort-option <?php echo $sort===$k?'active':''; ?>"><?php echo $l; ?></a>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- ژانر -->
            <div class="filter-section">
                <h4 class="filter-title">ژانر</h4>
                <a href="<?php echo remove_query_arg('genre'); ?>" class="filter-tag <?php echo !$genre_id?'active':''; ?>">همه</a>
                <?php foreach ($genres as $g): ?>
                <a href="<?php echo add_query_arg(['genre'=>$g->term_id,'paged'=>1]); ?>"
                   class="filter-tag <?php echo $genre_id===$g->term_id?'active':''; ?>">
                    <?php echo esc_html($g->name); ?>
                    <span class="tag-count"><?php echo novel_to_persian($g->count); ?></span>
                </a>
                <?php endforeach; ?>
            </div>

            <!-- وضعیت -->
            <?php if (!empty($statuses)): ?>
            <div class="filter-section">
                <h4 class="filter-title">وضعیت</h4>
                <a href="<?php echo remove_query_arg('status'); ?>" class="filter-tag <?php echo !$status_id?'active':''; ?>">همه</a>
                <?php foreach ($statuses as $s): ?>
                <a href="<?php echo add_query_arg(['status'=>$s->term_id,'paged'=>1]); ?>"
                   class="filter-tag <?php echo $status_id===$s->term_id?'active':''; ?>"><?php echo esc_html($s->name); ?></a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <!-- نوع -->
            <div class="filter-section">
                <h4 class="filter-title">نوع</h4>
                <a href="<?php echo remove_query_arg('type'); ?>" class="filter-tag <?php echo !$novel_type?'active':''; ?>">همه</a>
                <a href="<?php echo add_query_arg(['type'=>'WN','paged'=>1]); ?>" class="filter-tag <?php echo $novel_type==='WN'?'active':''; ?>">WN</a>
                <a href="<?php echo add_query_arg(['type'=>'LN','paged'=>1]); ?>" class="filter-tag <?php echo $novel_type==='LN'?'active':''; ?>">LN</a>
            </div>

            <!-- رده سنی -->
            <div class="filter-section">
                <h4 class="filter-title">رده سنی</h4>
                <a href="<?php echo remove_query_arg('age'); ?>" class="filter-tag <?php echo !$age_rating?'active':''; ?>">همه</a>
                <?php foreach (['all'=>'همه سنین','13+'=>'۱۳+','16+'=>'۱۶+','18+'=>'۱۸+'] as $k=>$l): ?>
                <a href="<?php echo add_query_arg(['age'=>$k,'paged'=>1]); ?>"
                   class="filter-tag <?php echo $age_rating===$k?'active':''; ?>"><?php echo $l; ?></a>
                <?php endforeach; ?>
            </div>

            <!-- پاک کردن فیلترها -->
            <?php if ($genre_id || $status_id || $novel_type || $age_rating || $search_q): ?>
            <a href="<?php echo get_post_type_archive_link('novel'); ?>" class="btn btn-ghost btn-sm btn-full">✕ پاک کردن فیلترها</a>
            <?php endif; ?>
        </aside>

        <!-- گرید رمان‌ها -->
        <div class="archive-main">

            <!-- کنترل نمایش -->
            <div class="archive-toolbar">
                <div class="view-toggles">
                    <button class="view-btn active" data-view="grid" title="گرید">⊞</button>
                    <button class="view-btn" data-view="list" title="لیست">☰</button>
                </div>
                <div class="result-info">
                    <?php
                    $from = ($paged-1)*$per + 1;
                    $to   = min($paged*$per, $query->found_posts);
                    echo novel_to_persian($from) . '–' . novel_to_persian($to) . ' از ' . novel_format_number($query->found_posts);
                    ?>
                </div>
            </div>

            <?php if ($query->have_posts()): ?>
            <div class="novel-grid archive-grid" id="archive-grid">
                <?php while ($query->have_posts()) : $query->the_post(); ?>
                <?php
                $novel_id  = get_the_ID();
                $rating    = (float)get_post_meta($novel_id,'novel_rating',true);
                $followers = (int)get_post_meta($novel_id,'novel_followers',true);
                $type      = get_post_meta($novel_id,'novel_type',true) ?: 'WN';
                $age       = get_post_meta($novel_id,'novel_age_rating',true);
                $genres_p  = wp_get_post_terms($novel_id,'genre',['fields'=>'names']);
                $status_t  = wp_get_post_terms($novel_id,'novel_status',['fields'=>'names']);
                $ch_count  = (int)get_post_meta($novel_id,'chapter_count_cache',true);
                if (!$ch_count) {
                    global $wpdb;
                    $ch_count = (int)$wpdb->get_var($wpdb->prepare(
                        "SELECT COUNT(*) FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON p.ID=m.post_id
                         WHERE p.post_type='chapter' AND p.post_status='publish' AND m.meta_key='chapter_novel_id' AND m.meta_value=%d",
                        $novel_id
                    ));
                    update_post_meta($novel_id,'chapter_count_cache',$ch_count);
                }
                ?>
                <div class="novel-card" data-id="<?php echo $novel_id; ?>">
                    <a href="<?php the_permalink(); ?>" class="novel-card-inner">
                        <div class="novel-thumb">
                            <?php if (has_post_thumbnail()): ?>
                            <img src="<?php echo esc_url(get_the_post_thumbnail_url($novel_id,'medium')); ?>"
                                 alt="<?php the_title_attribute(); ?>"
                                 loading="lazy" width="160" height="220">
                            <?php else: ?>
                            <div class="thumb-placeholder"><?php echo mb_substr(get_the_title(),0,1); ?></div>
                            <?php endif; ?>

                            <div class="thumb-badges">
                                <span class="badge-type-sm"><?php echo $type; ?></span>
                                <?php if ($age && $age !== 'all'): ?>
                                <span class="badge-age-sm"><?php echo esc_html($age); ?></span>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($status_t)): ?>
                            <div class="novel-status-overlay"><?php echo esc_html($status_t[0]); ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="novel-card-info">
                            <h3 class="novel-card-title"><?php the_title(); ?></h3>
                            <div class="novel-card-author">
                                <img src="<?php echo esc_url(novel_get_avatar(get_the_author_meta('ID'),20)); ?>" width="20" height="20">
                                <?php the_author(); ?>
                            </div>
                            <div class="novel-card-genres">
                                <?php foreach (array_slice($genres_p,0,2) as $g): ?>
                                <span class="genre-tag-sm"><?php echo esc_html($g); ?></span>
                                <?php endforeach; ?>
                            </div>
                            <div class="novel-card-stats">
                                <?php if ($rating): ?><span>⭐<?php echo novel_to_persian($rating); ?></span><?php endif; ?>
                                <span>📚<?php echo novel_format_number($ch_count); ?></span>
                                <?php if ($followers): ?><span>👥<?php echo novel_format_number($followers); ?></span><?php endif; ?>
                            </div>
                        </div>
                    </a>
                </div>
                <?php endwhile; wp_reset_postdata(); ?>
            </div>

            <!-- صفحه‌بندی -->
            <?php if ($query->max_num_pages > 1): ?>
            <div class="archive-pagination">
                <?php
                echo paginate_links([
                    'base'      => add_query_arg('paged','%#%'),
                    'format'    => '',
                    'current'   => $paged,
                    'total'     => $query->max_num_pages,
                    'prev_text' => '← قبلی',
                    'next_text' => 'بعدی →',
                    'type'      => 'list',
                ]);
                ?>
            </div>
            <?php endif; ?>

            <?php else: ?>
            <div class="no-results">
                <div class="no-results-icon">📭</div>
                <h3>رمانی یافت نشد</h3>
                <p>فیلترها را تغییر دهید یا کلیدواژه دیگری جستجو کنید.</p>
                <a href="<?php echo get_post_type_archive_link('novel'); ?>" class="btn btn-primary">نمایش همه رمان‌ها</a>
            </div>
            <?php endif; ?>

        </div><!-- /.archive-main -->
    </div><!-- /.archive-layout -->
</div><!-- /.container -->
</main>

<?php get_footer(); ?>
