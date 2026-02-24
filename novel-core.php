<?php
/**
 * Novel Theme - Core
 * ساخت جداول دیتابیس + Activation + Migration + Cron
 *
 * @version 2.0.0
 * @package Novel_Theme
 */

if (!defined('ABSPATH')) exit;

// ═══════════════════════════════════════════════════════════════
// بخش ۱: ساخت ۳۲ جدول دیتابیس
// ═══════════════════════════════════════════════════════════════

function novel_create_tables() {
    global $wpdb;
    $charset_collate = $wpdb->get_charset_collate();

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    // ── جدول ۱: رأی دیدگاه‌ها ──
    $sql = "CREATE TABLE {$wpdb->prefix}comment_votes (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        comment_id BIGINT UNSIGNED NOT NULL,
        user_id BIGINT UNSIGNED NOT NULL,
        vote TINYINT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_vote (comment_id, user_id),
        INDEX idx_comment (comment_id)
    ) {$charset_collate};";
    dbDelta($sql);

    // ── جدول ۲: گزارش‌ها ──
    $sql = "CREATE TABLE {$wpdb->prefix}reports (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        reporter_id BIGINT UNSIGNED NOT NULL,
        reported_type VARCHAR(20) NOT NULL,
        reported_id BIGINT UNSIGNED NOT NULL,
        reason VARCHAR(50) NOT NULL,
        description TEXT NULL,
        status VARCHAR(20) DEFAULT 'pending',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        reviewed_at DATETIME NULL,
        reviewed_by BIGINT UNSIGNED NULL,
        INDEX idx_status (status),
        INDEX idx_type_id (reported_type, reported_id),
        UNIQUE KEY unique_report (reporter_id, reported_type, reported_id)
    ) {$charset_collate};";
    dbDelta($sql);

    // ── جدول ۳: ری‌اکشن دیدگاه ──
    $sql = "CREATE TABLE {$wpdb->prefix}comment_reactions (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        comment_id BIGINT UNSIGNED NOT NULL,
        user_id BIGINT UNSIGNED NOT NULL,
        reaction VARCHAR(20) NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_reaction (comment_id, user_id),
        INDEX idx_comment_reaction (comment_id, reaction)
    ) {$charset_collate};";
    dbDelta($sql);

    // ── جدول ۴: رأی قسمت ──
    $sql = "CREATE TABLE {$wpdb->prefix}chapter_votes (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        chapter_id BIGINT UNSIGNED NOT NULL,
        user_id BIGINT UNSIGNED NOT NULL,
        vote TINYINT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_vote (chapter_id, user_id),
        INDEX idx_chapter (chapter_id)
    ) {$charset_collate};";
    dbDelta($sql);

    // ── جدول ۵: مفید/غیرمفید نقد ──
    $sql = "CREATE TABLE {$wpdb->prefix}review_helpfulness (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        review_id BIGINT UNSIGNED NOT NULL,
        user_id BIGINT UNSIGNED NOT NULL,
        helpful TINYINT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_help (review_id, user_id),
        INDEX idx_review (review_id)
    ) {$charset_collate};";
    dbDelta($sql);

    // ── جدول ۶: نقد نویسنده ──
    $sql = "CREATE TABLE {$wpdb->prefix}author_reviews (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        author_id BIGINT UNSIGNED NOT NULL,
        reviewer_id BIGINT UNSIGNED NOT NULL,
        content TEXT NOT NULL,
        rating TINYINT UNSIGNED DEFAULT 0,
        parent_id BIGINT UNSIGNED DEFAULT 0,
        likes_count INT UNSIGNED DEFAULT 0,
        dislikes_count INT UNSIGNED DEFAULT 0,
        status VARCHAR(20) DEFAULT 'approved',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_author (author_id),
        INDEX idx_parent (parent_id)
    ) {$charset_collate};";
    dbDelta($sql);

    // ── جدول ۷: فالو کاربر←کاربر ──
    $sql = "CREATE TABLE {$wpdb->prefix}user_follows (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        follower_id BIGINT UNSIGNED NOT NULL,
        following_id BIGINT UNSIGNED NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_follow (follower_id, following_id),
        INDEX idx_following (following_id)
    ) {$charset_collate};";
    dbDelta($sql);

    // ── جدول ۸: دنبال کردن رمان ──
    $sql = "CREATE TABLE {$wpdb->prefix}novel_follows (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id BIGINT UNSIGNED NOT NULL,
        novel_id BIGINT UNSIGNED NOT NULL,
        notify TINYINT DEFAULT 1,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_follow (user_id, novel_id),
        INDEX idx_novel (novel_id)
    ) {$charset_collate};";
    dbDelta($sql);

    // ── جدول ۹: کتابخانه شخصی ──
    $sql = "CREATE TABLE {$wpdb->prefix}user_library (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id BIGINT UNSIGNED NOT NULL,
        novel_id BIGINT UNSIGNED NOT NULL,
        list_type VARCHAR(20) NOT NULL,
        progress INT UNSIGNED DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY unique_lib (user_id, novel_id),
        INDEX idx_user_list (user_id, list_type)
    ) {$charset_collate};";
    dbDelta($sql);

    // ── جدول ۱۰: تاریخچه مطالعه ──
    $sql = "CREATE TABLE {$wpdb->prefix}reading_history (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id BIGINT UNSIGNED NOT NULL,
        chapter_id BIGINT UNSIGNED NOT NULL,
        novel_id BIGINT UNSIGNED NOT NULL,
        read_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_read (user_id, chapter_id),
        INDEX idx_user_novel (user_id, novel_id),
        INDEX idx_read_at (user_id, read_at)
    ) {$charset_collate};";
    dbDelta($sql);

    // ── جدول ۱۱: اعلان‌ها ──
    $sql = "CREATE TABLE {$wpdb->prefix}notifications (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id BIGINT UNSIGNED NOT NULL,
        type VARCHAR(50) NOT NULL,
        title VARCHAR(300) NOT NULL,
        message TEXT NULL,
        link VARCHAR(500) NULL,
        is_read TINYINT DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_user_read (user_id, is_read),
        INDEX idx_created (created_at)
    ) {$charset_collate};";
    dbDelta($sql);

    // ── جدول ۱۲: سکه‌ها ──
    $sql = "CREATE TABLE {$wpdb->prefix}user_coins (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id BIGINT UNSIGNED NOT NULL,
        amount INT NOT NULL,
        balance INT UNSIGNED NOT NULL,
        type VARCHAR(30) NOT NULL,
        description VARCHAR(300) NULL,
        reference_id BIGINT UNSIGNED NULL,
        expires_at DATETIME NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_user (user_id),
        INDEX idx_expires (expires_at),
        INDEX idx_type (type)
    ) {$charset_collate};";
    dbDelta($sql);

    // ── جدول ۱۳: خرید قسمت با سکه ──
    $sql = "CREATE TABLE {$wpdb->prefix}chapter_purchases (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id BIGINT UNSIGNED NOT NULL,
        chapter_id BIGINT UNSIGNED NOT NULL,
        novel_id BIGINT UNSIGNED NOT NULL,
        coins_spent INT UNSIGNED NOT NULL,
        purchased_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_purchase (user_id, chapter_id),
        INDEX idx_novel (novel_id)
    ) {$charset_collate};";
    dbDelta($sql);

    // ── جدول ۱۴: درآمد نویسنده ──
    $sql = "CREATE TABLE {$wpdb->prefix}author_earnings (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        author_id BIGINT UNSIGNED NOT NULL,
        amount DECIMAL(12,0) NOT NULL,
        type VARCHAR(30) NOT NULL,
        reference_id BIGINT UNSIGNED NULL,
        novel_id BIGINT UNSIGNED NULL,
        chapter_id BIGINT UNSIGNED NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_author (author_id),
        INDEX idx_type (type)
    ) {$charset_collate};";
    dbDelta($sql);

    // ── جدول ۱۵: واریزی نویسنده ──
    $sql = "CREATE TABLE {$wpdb->prefix}author_payouts (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        author_id BIGINT UNSIGNED NOT NULL,
        amount DECIMAL(12,0) NOT NULL,
        status VARCHAR(20) DEFAULT 'pending',
        bank_info TEXT NULL,
        admin_note TEXT NULL,
        requested_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        paid_at DATETIME NULL,
        paid_by BIGINT UNSIGNED NULL,
        INDEX idx_author (author_id),
        INDEX idx_status (status)
    ) {$charset_collate};";
    dbDelta($sql);

    // ── جدول ۱۶: نظرسنجی ──
    $sql = "CREATE TABLE {$wpdb->prefix}polls (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(300) NOT NULL,
        description TEXT NULL,
        type VARCHAR(10) DEFAULT 'single',
        status VARCHAR(10) DEFAULT 'active',
        start_date DATETIME DEFAULT CURRENT_TIMESTAMP,
        end_date DATETIME NULL,
        created_by BIGINT UNSIGNED NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) {$charset_collate};";
    dbDelta($sql);

    // ── جدول ۱۷: گزینه‌های نظرسنجی ──
    $sql = "CREATE TABLE {$wpdb->prefix}poll_options (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        poll_id BIGINT UNSIGNED NOT NULL,
        option_text VARCHAR(300) NOT NULL,
        votes_count INT UNSIGNED DEFAULT 0,
        INDEX idx_poll (poll_id)
    ) {$charset_collate};";
    dbDelta($sql);

    // ── جدول ۱۸: رأی نظرسنجی ──
    $sql = "CREATE TABLE {$wpdb->prefix}poll_votes (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        poll_id BIGINT UNSIGNED NOT NULL,
        option_id BIGINT UNSIGNED NOT NULL,
        user_id BIGINT UNSIGNED NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_vote (poll_id, user_id)
    ) {$charset_collate};";
    dbDelta($sql);

    // ── جدول ۱۹: دستاوردها ──
    $sql = "CREATE TABLE {$wpdb->prefix}user_achievements (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id BIGINT UNSIGNED NOT NULL,
        achievement_key VARCHAR(50) NOT NULL,
        earned_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_ach (user_id, achievement_key),
        INDEX idx_user (user_id)
    ) {$charset_collate};";
    dbDelta($sql);

    // ── جدول ۲۰: بازدید ──
    $sql = "CREATE TABLE {$wpdb->prefix}novel_views (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        post_id BIGINT UNSIGNED NOT NULL,
        view_date DATE NOT NULL,
        view_count INT UNSIGNED DEFAULT 1,
        UNIQUE KEY unique_view (post_id, view_date),
        INDEX idx_date (view_date)
    ) {$charset_collate};";
    dbDelta($sql);

    // ── جدول ۲۱: مسابقه ──
    $sql = "CREATE TABLE {$wpdb->prefix}quizzes (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(300) NOT NULL,
        description TEXT NULL,
        novel_id BIGINT UNSIGNED NULL,
        quiz_type VARCHAR(20) DEFAULT 'manual',
        questions_count TINYINT UNSIGNED DEFAULT 10,
        time_per_question TINYINT UNSIGNED DEFAULT 20,
        prize_1st INT UNSIGNED DEFAULT 50,
        prize_2nd INT UNSIGNED DEFAULT 30,
        prize_3rd INT UNSIGNED DEFAULT 20,
        prize_participation INT UNSIGNED DEFAULT 2,
        status VARCHAR(20) DEFAULT 'draft',
        start_time DATETIME NULL,
        end_time DATETIME NULL,
        created_by BIGINT UNSIGNED NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_status (status),
        INDEX idx_novel (novel_id)
    ) {$charset_collate};";
    dbDelta($sql);

    // ── جدول ۲۲: سوالات مسابقه ──
    $sql = "CREATE TABLE {$wpdb->prefix}quiz_questions (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        quiz_id BIGINT UNSIGNED NOT NULL,
        question_text TEXT NOT NULL,
        options JSON NOT NULL,
        correct_option TINYINT UNSIGNED NOT NULL,
        difficulty TINYINT UNSIGNED DEFAULT 1,
        INDEX idx_quiz (quiz_id)
    ) {$charset_collate};";
    dbDelta($sql);

    // ── جدول ۲۳: تلاش مسابقه ──
    $sql = "CREATE TABLE {$wpdb->prefix}quiz_attempts (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        quiz_id BIGINT UNSIGNED NOT NULL,
        user_id BIGINT UNSIGNED NOT NULL,
        score INT UNSIGNED DEFAULT 0,
        correct_count TINYINT UNSIGNED DEFAULT 0,
        total_time INT UNSIGNED DEFAULT 0,
        prize_coins INT UNSIGNED DEFAULT 0,
        completed_at DATETIME NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_attempt (quiz_id, user_id),
        INDEX idx_quiz_score (quiz_id, score)
    ) {$charset_collate};";
    dbDelta($sql);

    // ── جدول ۲۴: پاسخ‌های مسابقه ──
    $sql = "CREATE TABLE {$wpdb->prefix}quiz_answers (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        attempt_id BIGINT UNSIGNED NOT NULL,
        question_id BIGINT UNSIGNED NOT NULL,
        selected_option TINYINT UNSIGNED NOT NULL,
        is_correct TINYINT NOT NULL,
        time_spent TINYINT UNSIGNED DEFAULT 0,
        INDEX idx_attempt (attempt_id)
    ) {$charset_collate};";
    dbDelta($sql);

    // ── جدول ۲۵: بنر نویسنده ──
    $sql = "CREATE TABLE {$wpdb->prefix}author_banners (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        author_id BIGINT UNSIGNED NOT NULL,
        novel_id BIGINT UNSIGNED NOT NULL,
        banner_image VARCHAR(500) NOT NULL,
        banner_link VARCHAR(500) NOT NULL,
        position VARCHAR(20) DEFAULT 'above_chapter',
        status VARCHAR(20) DEFAULT 'pending',
        admin_note TEXT NULL,
        impressions INT UNSIGNED DEFAULT 0,
        clicks INT UNSIGNED DEFAULT 0,
        revenue DECIMAL(12,0) DEFAULT 0,
        submitted_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        approved_at DATETIME NULL,
        approved_by BIGINT UNSIGNED NULL,
        expires_at DATETIME NULL,
        INDEX idx_author (author_id),
        INDEX idx_novel_status (novel_id, status),
        INDEX idx_expires (expires_at)
    ) {$charset_collate};";
    dbDelta($sql);

    // ── جدول ۲۶: صف ایمیل ──
    $sql = "CREATE TABLE {$wpdb->prefix}email_queue (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        to_email VARCHAR(200) NOT NULL,
        to_user_id BIGINT UNSIGNED NULL,
        subject VARCHAR(300) NOT NULL,
        body TEXT NOT NULL,
        status VARCHAR(10) DEFAULT 'pending',
        attempts TINYINT DEFAULT 0,
        scheduled_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        sent_at DATETIME NULL,
        error_message TEXT NULL,
        INDEX idx_status (status),
        INDEX idx_scheduled (scheduled_at)
    ) {$charset_collate};";
    dbDelta($sql);

    // ── جدول ۲۷: اتاق بحث ──
    $sql = "CREATE TABLE {$wpdb->prefix}discussion_rooms (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        novel_id BIGINT UNSIGNED NOT NULL,
        is_active TINYINT DEFAULT 1,
        is_locked TINYINT DEFAULT 0,
        online_count INT UNSIGNED DEFAULT 0,
        total_messages BIGINT UNSIGNED DEFAULT 0,
        pinned_message_id BIGINT UNSIGNED NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_novel (novel_id)
    ) {$charset_collate};";
    dbDelta($sql);

    // ── جدول ۲۸: پیام‌های اتاق بحث ──
    $sql = "CREATE TABLE {$wpdb->prefix}discussion_messages (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        room_id BIGINT UNSIGNED NOT NULL,
        user_id BIGINT UNSIGNED NOT NULL,
        message TEXT NOT NULL,
        message_type VARCHAR(10) DEFAULT 'text',
        is_spoiler TINYINT DEFAULT 0,
        reply_to BIGINT UNSIGNED NULL,
        meta_data JSON NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        expires_at DATETIME NOT NULL,
        INDEX idx_room_created (room_id, created_at),
        INDEX idx_expires (expires_at)
    ) {$charset_collate};";
    dbDelta($sql);

    // ── جدول ۲۹: mute اتاق بحث ──
    $sql = "CREATE TABLE {$wpdb->prefix}discussion_mutes (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        room_id BIGINT UNSIGNED NOT NULL,
        user_id BIGINT UNSIGNED NOT NULL,
        muted_by BIGINT UNSIGNED NOT NULL,
        reason VARCHAR(200) NULL,
        muted_until DATETIME NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_mute (room_id, user_id)
    ) {$charset_collate};";
    dbDelta($sql);

    // ── جدول ۳۰: پیش‌بینی داستان ──
    $sql = "CREATE TABLE {$wpdb->prefix}story_predictions (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        chapter_id BIGINT UNSIGNED NOT NULL,
        novel_id BIGINT UNSIGNED NOT NULL,
        author_id BIGINT UNSIGNED NOT NULL,
        question TEXT NOT NULL,
        options JSON NOT NULL,
        correct_option TINYINT NULL,
        status VARCHAR(10) DEFAULT 'active',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        resolved_at DATETIME NULL,
        INDEX idx_chapter (chapter_id),
        INDEX idx_status (status)
    ) {$charset_collate};";
    dbDelta($sql);

    // ── جدول ۳۱: رأی پیش‌بینی ──
    $sql = "CREATE TABLE {$wpdb->prefix}prediction_votes (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        prediction_id BIGINT UNSIGNED NOT NULL,
        user_id BIGINT UNSIGNED NOT NULL,
        selected_option TINYINT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_vote (prediction_id, user_id),
        INDEX idx_prediction (prediction_id)
    ) {$charset_collate};";
    dbDelta($sql);

    // ── جدول ۳۲: چالش هفتگی ──
    $sql = "CREATE TABLE {$wpdb->prefix}weekly_challenges (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        challenge_type VARCHAR(30) NOT NULL,
        target_count INT UNSIGNED NOT NULL,
        prize_coins INT UNSIGNED DEFAULT 5,
        week_start DATE NOT NULL,
        week_end DATE NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_week (week_start)
    ) {$charset_collate};";
    dbDelta($sql);

    novel_log('Database tables created/updated successfully.', 'info');
}

// ═══════════════════════════════════════════════════════════════
// بخش ۲: Migration
// ═══════════════════════════════════════════════════════════════

function novel_check_db_version() {
    $installed = get_option('novel_db_version', '0.0.0');
    if (version_compare($installed, NOVEL_DB_VERSION, '<')) {
        novel_run_migrations($installed, NOVEL_DB_VERSION);
        update_option('novel_db_version', NOVEL_DB_VERSION);
    }
}
add_action('init', 'novel_check_db_version');

function novel_run_migrations($from, $to) {
    novel_create_tables(); // dbDelta handles ALTER safely
    novel_log("DB migrated from {$from} to {$to}", 'info');
}

// ═══════════════════════════════════════════════════════════════
// بخش ۳: Activation Hook
// ═══════════════════════════════════════════════════════════════

function novel_activate() {
    novel_create_tables();
    novel_create_default_pages();
    novel_seed_taxonomies();
    novel_set_default_options();
    novel_schedule_crons();

    // ست نسخه DB
    update_option('novel_db_version', NOVEL_DB_VERSION);

    flush_rewrite_rules();
    novel_log('Theme activated.', 'info');
}
add_action('after_switch_theme', 'novel_activate');

// ═══════════════════════════════════════════════════════════════
// بخش ۴: Deactivation Hook
// ═══════════════════════════════════════════════════════════════

function novel_deactivate() {
    novel_unschedule_crons();
    flush_rewrite_rules();
    novel_log('Theme deactivated.', 'info');
}
add_action('switch_theme', 'novel_deactivate');

// ═══════════════════════════════════════════════════════════════
// بخش ۵: ساخت صفحات پیش‌فرض
// ═══════════════════════════════════════════════════════════════

function novel_create_default_pages() {
    $pages = [
        [
            'title'    => 'ورود و ثبت‌نام',
            'slug'     => 'auth',
            'template' => 'page-auth.php',
            'option'   => 'novel_auth_page_id',
        ],
        [
            'title'    => 'داشبورد',
            'slug'     => 'dashboard',
            'template' => 'page-dashboard.php',
            'option'   => 'novel_dashboard_page_id',
        ],
        [
            'title'    => 'رتبه‌بندی',
            'slug'     => 'rankings',
            'template' => 'page-rankings.php',
            'option'   => 'novel_rankings_page_id',
        ],
        [
            'title'    => 'نویسندگان',
            'slug'     => 'authors',
            'template' => 'page-authors.php',
            'option'   => 'novel_authors_page_id',
        ],
        [
            'title'    => 'قوانین سایت',
            'slug'     => 'rules',
            'template' => '',
            'option'   => 'novel_rules_page',
        ],
        [
            'title'    => 'قوانین دیدگاه‌گذاری',
            'slug'     => 'comment-rules',
            'template' => '',
            'option'   => 'novel_comment_rules_page',
        ],
    ];

    foreach ($pages as $page) {
        // بررسی وجود
        $existing = get_page_by_path($page['slug']);
        if ($existing) {
            update_option($page['option'], $existing->ID);
            continue;
        }

        $page_data = [
            'post_title'   => $page['title'],
            'post_name'    => $page['slug'],
            'post_status'  => 'publish',
            'post_type'    => 'page',
            'post_content' => '',
        ];

        $page_id = wp_insert_post($page_data);

        if ($page_id && !is_wp_error($page_id)) {
            if (!empty($page['template'])) {
                update_post_meta($page_id, '_wp_page_template', $page['template']);
            }
            update_option($page['option'], $page_id);
        }
    }

    // صفحه اصلی
    $front_page = get_page_by_path('home');
    if (!$front_page) {
        $home_id = wp_insert_post([
            'post_title'  => 'صفحه اصلی',
            'post_name'   => 'home',
            'post_status' => 'publish',
            'post_type'   => 'page',
        ]);
        if ($home_id && !is_wp_error($home_id)) {
            update_option('show_on_front', 'page');
            update_option('page_on_front', $home_id);
        }
    }
}

// ═══════════════════════════════════════════════════════════════
// بخش ۶: Seed Taxonomies
// ═══════════════════════════════════════════════════════════════

function novel_seed_taxonomies() {
    // ژانرها
    $genres = [
        'اکشن'       => 'action',
        'فانتزی'     => 'fantasy',
        'رمانس'      => 'romance',
        'ماجراجویی'  => 'adventure',
        'علمی‌تخیلی' => 'sci-fi',
        'وحشت'       => 'horror',
        'کمدی'       => 'comedy',
        'درام'       => 'drama',
        'رازآلود'    => 'mystery',
        'روانشناختی' => 'psychological',
        'هارم'       => 'harem',
        'اکه'        => 'isekai',
        'پرورشگاه'   => 'school-life',
        'بازی'       => 'game',
        'زامبی'      => 'zombie',
        'تاریخی'     => 'historical',
        'نمایشی'     => 'martial-arts',
        'دیستوپیا'   => 'dystopia',
        'فانتزی-شهری'=> 'urban-fantasy',
        'ابرقهرمان'  => 'superhero',
    ];

    foreach ($genres as $name => $slug) {
        if (!term_exists($slug, 'genre')) {
            wp_insert_term($name, 'genre', ['slug' => $slug]);
        }
    }

    // وضعیت‌ها
    $statuses = [
        'در حال انتشار' => 'ongoing',
        'تکمیل'        => 'completed',
        'متوقف'        => 'dropped',
        'در حال ترجمه' => 'translating',
    ];

    foreach ($statuses as $name => $slug) {
        if (!term_exists($slug, 'novel_status')) {
            wp_insert_term($name, 'novel_status', ['slug' => $slug]);
        }
    }
}

// ═══════════════════════════════════════════════════════════════
// بخش ۷: تنظیمات پیش‌فرض
// ═══════════════════════════════════════════════════════════════

function novel_set_default_options() {
    $defaults = [
        'novel_primary_color'         => '#7c3aed',
        'novel_user_writing'          => true,
        'novel_maintenance'           => false,
        'novel_maintenance_message'   => 'سایت در حال به‌روزرسانی است. به زودی برمی‌گردیم.',
        'novel_banner_active'         => false,
        'novel_banner_text'           => '',
        'novel_banner_color'          => 'info',
        'novel_social_telegram'       => '',
        'novel_social_instagram'      => '',
        'novel_social_twitter'        => '',
        'novel_coin_expiry_days'      => 30,
        'novel_author_share_percent'  => 70,
        'novel_bad_words'             => '',
        'novel_comment_min_length'    => 10,
        'novel_comment_max_length'    => 1000,
        'novel_review_min_words'      => 200,
        'novel_theory_min_words'      => 250,
        'novel_edit_time_minutes'     => 15,
        'novel_max_pins'              => 3,
        'novel_chat_message_life'     => 48,
        'novel_chat_max_length'       => 300,
        'novel_chat_min_chapters'     => 5,
        'novel_banner_expiry_days'    => 30,
        'novel_banner_max_active'     => 3,
        'novel_banner_click_revenue'  => 1000,
        'novel_banner_max_size'       => 500,
        'novel_min_payout'            => 100000,
        'novel_quiz_daily_auto'       => false,
        'novel_quiz_daily_time'       => '12:00',
        'novel_coin_packages'         => json_encode([
            ['name' => 'پایه',   'coins' => 10,  'price' => 10000],
            ['name' => 'نقره‌ای', 'coins' => 50,  'price' => 45000],
            ['name' => 'طلایی',  'coins' => 100, 'price' => 80000],
            ['name' => 'الماسی', 'coins' => 300, 'price' => 200000],
        ]),
        'novel_homepage_sections'     => json_encode([
            'slider'          => ['active' => true,  'order' => 1],
            'continue'        => ['active' => true,  'order' => 2],
            'weekly_challenge'=> ['active' => true,  'order' => 3],
            'trending'        => ['active' => true,  'order' => 4],
            'active_quiz'     => ['active' => true,  'order' => 5],
            'daily_highlight' => ['active' => true,  'order' => 6],
            'latest_updates'  => ['active' => true,  'order' => 7],
            'popular'         => ['active' => true,  'order' => 8],
            'newest'          => ['active' => true,  'order' => 9],
            'top_authors'     => ['active' => true,  'order' => 10],
            'recent_comments' => ['active' => true,  'order' => 11],
            'active_poll'     => ['active' => true,  'order' => 12],
            'mood_reader'     => ['active' => true,  'order' => 13],
        ]),
        'novel_modules'               => json_encode([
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
        ]),
    ];

    foreach ($defaults as $key => $value) {
        if (get_option($key) === false) {
            add_option($key, $value);
        }
    }
}

// ═══════════════════════════════════════════════════════════════
// بخش ۸: Cron Schedules
// ═══════════════════════════════════════════════════════════════

add_filter('cron_schedules', 'novel_cron_schedules');
function novel_cron_schedules($schedules) {
    $schedules['every_minute'] = [
        'interval' => 60,
        'display'  => 'هر دقیقه',
    ];
    $schedules['every_5min'] = [
        'interval' => 300,
        'display'  => 'هر ۵ دقیقه',
    ];
    return $schedules;
}

function novel_schedule_crons() {
    if (!wp_next_scheduled('novel_every_minute')) {
        wp_schedule_event(time(), 'every_minute', 'novel_every_minute');
    }
    if (!wp_next_scheduled('novel_every_5min')) {
        wp_schedule_event(time(), 'every_5min', 'novel_every_5min');
    }
    if (!wp_next_scheduled('novel_hourly')) {
        wp_schedule_event(time(), 'hourly', 'novel_hourly');
    }
    if (!wp_next_scheduled('novel_daily')) {
        wp_schedule_event(time(), 'daily', 'novel_daily');
    }
}

function novel_unschedule_crons() {
    $hooks = ['novel_every_minute', 'novel_every_5min', 'novel_hourly', 'novel_daily'];
    foreach ($hooks as $hook) {
        $ts = wp_next_scheduled($hook);
        if ($ts) wp_unschedule_event($ts, $hook);
    }
}

// ── Cron: هر دقیقه — پردازش صف ایمیل ──
add_action('novel_every_minute', 'novel_process_email_queue');
function novel_process_email_queue() {
    global $wpdb;

    $emails = $wpdb->get_results($wpdb->prepare(
        "SELECT id, to_email, subject, body
         FROM {$wpdb->prefix}email_queue
         WHERE status='pending' AND attempts < 3
         ORDER BY scheduled_at ASC
         LIMIT %d",
        20
    ));

    if (empty($emails)) return;

    foreach ($emails as $email) {
        $headers  = ['Content-Type: text/html; charset=UTF-8'];
        $sent     = wp_mail($email->to_email, $email->subject, $email->body, $headers);
        $status   = $sent ? 'sent' : 'failed';
        $error    = $sent ? null : 'ارسال ناموفق بود';

        $wpdb->update(
            $wpdb->prefix . 'email_queue',
            [
                'status'        => $status,
                'attempts'      => $wpdb->get_var("SELECT attempts FROM {$wpdb->prefix}email_queue WHERE id={$email->id}") + 1,
                'sent_at'       => $sent ? current_time('mysql') : null,
                'error_message' => $error,
            ],
            ['id' => $email->id],
            ['%s', '%d', '%s', '%s'],
            ['%d']
        );
    }
}

// ── Cron: هر ۵ دقیقه — آپدیت تعداد آنلاین اتاق‌ها ──
add_action('novel_every_5min', 'novel_update_room_online_counts');
function novel_update_room_online_counts() {
    global $wpdb;

    $threshold = date('Y-m-d H:i:s', time() - 120); // ۲ دقیقه

    $rooms = $wpdb->get_results("SELECT id, novel_id FROM {$wpdb->prefix}discussion_rooms WHERE is_active=1");
    if (empty($rooms)) return;

    foreach ($rooms as $room) {
        // کاربران فعال اتاق (last_room_activity ذخیره در usermeta)
        $count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->usermeta}
             WHERE meta_key = %s AND meta_value > %s",
            'novel_room_activity_' . $room->novel_id,
            $threshold
        ));

        $wpdb->update(
            $wpdb->prefix . 'discussion_rooms',
            ['online_count' => (int) $count],
            ['id' => $room->id],
            ['%d'], ['%d']
        );
    }
}

// ── Cron: هر ساعت — انقضای سکه + پاکسازی اتاق بحث ──
add_action('novel_hourly', 'novel_hourly_tasks');
function novel_hourly_tasks() {
    global $wpdb;

    // پاکسازی پیام‌های منقضی اتاق بحث
    $deleted = $wpdb->query(
        "DELETE FROM {$wpdb->prefix}discussion_messages WHERE expires_at < NOW()"
    );
    if ($deleted) novel_log("Deleted {$deleted} expired chat messages.", 'info');

    // آپدیت total_views از wp_novel_views
    novel_update_total_views();
}

function novel_update_total_views() {
    global $wpdb;

    $results = $wpdb->get_results(
        "SELECT post_id, SUM(view_count) as total
         FROM {$wpdb->prefix}novel_views
         GROUP BY post_id"
    );

    foreach ($results as $row) {
        update_post_meta($row->post_id, 'total_views', $row->total);
    }

    // بروز weekly_views و monthly_views
    $weekly = $wpdb->get_results($wpdb->prepare(
        "SELECT post_id, SUM(view_count) as total
         FROM {$wpdb->prefix}novel_views
         WHERE view_date >= %s
         GROUP BY post_id",
        date('Y-m-d', strtotime('-7 days'))
    ));
    foreach ($weekly as $row) {
        update_post_meta($row->post_id, 'weekly_views', $row->total);
    }

    $monthly = $wpdb->get_results($wpdb->prepare(
        "SELECT post_id, SUM(view_count) as total
         FROM {$wpdb->prefix}novel_views
         WHERE view_date >= %s
         GROUP BY post_id",
        date('Y-m-d', strtotime('-30 days'))
    ));
    foreach ($monthly as $row) {
        update_post_meta($row->post_id, 'monthly_views', $row->total);
    }
}

// ── Cron: روزانه ──
add_action('novel_daily', 'novel_daily_tasks');
function novel_daily_tasks() {
    global $wpdb;

    // ① انقضای سکه‌ها
    novel_expire_coins();

    // ② انقضای بنرها
    novel_expire_banners();

    // ③ پاکسازی صف ایمیل قدیمی (بیش از ۳۰ روز)
    $wpdb->query(
        "DELETE FROM {$wpdb->prefix}email_queue WHERE status='sent' AND sent_at < DATE_SUB(NOW(), INTERVAL 30 DAY)"
    );

    // ④ داستان روز خودکار
    novel_select_daily_highlight();

    // ⑤ چالش هفتگی (شنبه = ۷)
    if (date('w') == 6) { // شنبه
        novel_create_weekly_challenge();
    }

    // ⑥ مسابقه روزانه خودکار
    if (get_option('novel_quiz_daily_auto')) {
        novel_create_daily_quiz();
    }

    // ⑦ هشدار انقضای بنر (۳ روز مانده)
    novel_banner_expiry_alerts();

    novel_log('Daily tasks completed.', 'info');
}

function novel_expire_coins() {
    global $wpdb;

    // سکه‌هایی که منقضی شده‌اند
    $expired = $wpdb->get_results(
        "SELECT user_id, SUM(amount) as total
         FROM {$wpdb->prefix}user_coins
         WHERE type IN ('purchase','reward') AND expires_at IS NOT NULL AND expires_at < NOW() AND amount > 0
         GROUP BY user_id"
    );

    foreach ($expired as $row) {
        $balance = novel_get_coin_balance($row->user_id);
        $deduct  = min($row->total, $balance);
        if ($deduct <= 0) continue;

        $new_balance = $balance - $deduct;
        $wpdb->insert(
            $wpdb->prefix . 'user_coins',
            [
                'user_id'     => $row->user_id,
                'amount'      => -$deduct,
                'balance'     => $new_balance,
                'type'        => 'expired',
                'description' => 'انقضای سکه‌ها',
                'created_at'  => current_time('mysql'),
            ],
            ['%d', '%d', '%d', '%s', '%s', '%s']
        );
        update_user_meta($row->user_id, 'coin_balance', $new_balance);
        delete_transient('novel_coins_' . $row->user_id);
        novel_send_notification($row->user_id, 'coin_expired', "⏰ {$deduct} سکه شما منقضی شد", '');
    }

    // صفر کردن مقدار منقضی‌شده
    $wpdb->query(
        "UPDATE {$wpdb->prefix}user_coins SET amount=0 WHERE expires_at IS NOT NULL AND expires_at < NOW() AND amount > 0"
    );
}

function novel_expire_banners() {
    global $wpdb;

    $expired_banners = $wpdb->get_results(
        "SELECT id, author_id FROM {$wpdb->prefix}author_banners WHERE status='approved' AND expires_at IS NOT NULL AND expires_at < NOW()"
    );

    foreach ($expired_banners as $banner) {
        $wpdb->update(
            $wpdb->prefix . 'author_banners',
            ['status' => 'expired'],
            ['id' => $banner->id],
            ['%s'], ['%d']
        );
        novel_send_notification($banner->author_id, 'banner_expiring', '⏰ بنر تبلیغاتی شما منقضی شد', '');
    }
}

function novel_banner_expiry_alerts() {
    global $wpdb;

    $alert_date = date('Y-m-d H:i:s', strtotime('+3 days'));
    $banners = $wpdb->get_results($wpdb->prepare(
        "SELECT id, author_id, expires_at FROM {$wpdb->prefix}author_banners
         WHERE status='approved' AND expires_at BETWEEN NOW() AND %s",
        $alert_date
    ));

    foreach ($banners as $banner) {
        $days = ceil((strtotime($banner->expires_at) - time()) / 86400);
        novel_send_notification($banner->author_id, 'banner_expiring',
            "⚠️ بنر شما {$days} روز دیگر منقضی می‌شود", '');
    }
}

function novel_select_daily_highlight() {
    global $wpdb;

    $today = date('Y-m-d');

    // بررسی اگر ادمین دستی انتخاب کرده
    $manual = $wpdb->get_var($wpdb->prepare(
        "SELECT post_id FROM {$wpdb->postmeta}
         WHERE meta_key='is_daily_highlight' AND meta_value=%s",
        $today
    ));

    if ($manual) {
        update_option('novel_daily_highlight', $manual);
        return;
    }

    // انتخاب خودکار: قسمتی با بیشترین likes + views امروز
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    $result    = $wpdb->get_var($wpdb->prepare(
        "SELECT nv.post_id
         FROM {$wpdb->prefix}novel_views nv
         INNER JOIN {$wpdb->posts} p ON p.ID = nv.post_id AND p.post_type='chapter' AND p.post_status='publish'
         WHERE nv.view_date = %s
         ORDER BY nv.view_count DESC
         LIMIT 1",
        $yesterday
    ));

    if ($result) {
        update_option('novel_daily_highlight', $result);
        // جایزه برای نویسنده
        $novel_id = get_post_meta($result, 'chapter_novel_id', true);
        if ($novel_id) {
            $author_id = get_post_field('post_author', $novel_id);
            if ($author_id) {
                novel_add_coins($author_id, 10, 'reward', 'قسمت روز انتخاب شدید 🌟');
            }
        }
    }
}

function novel_create_weekly_challenge() {
    global $wpdb;

    $week_start = date('Y-m-d'); // شنبه
    $week_end   = date('Y-m-d', strtotime('+6 days'));

    // بررسی وجود
    $exists = $wpdb->get_var($wpdb->prepare(
        "SELECT id FROM {$wpdb->prefix}weekly_challenges WHERE week_start=%s",
        $week_start
    ));
    if ($exists) return;

    $types = [
        ['type' => 'reading_count',  'target' => 10,  'label' => '۱۰ قسمت بخوان'],
        ['type' => 'comment_count',  'target' => 5,   'label' => '۵ دیدگاه بنویس'],
        ['type' => 'review_count',   'target' => 1,   'label' => '۱ نقد بنویس'],
        ['type' => 'new_novel_count','target' => 3,   'label' => '۳ رمان جدید شروع کن'],
        ['type' => 'quiz_count',     'target' => 1,   'label' => 'در ۱ مسابقه شرکت کن'],
    ];

    $chosen = $types[array_rand($types)];

    $wpdb->insert(
        $wpdb->prefix . 'weekly_challenges',
        [
            'challenge_type' => $chosen['type'],
            'target_count'   => $chosen['target'],
            'prize_coins'    => 5,
            'week_start'     => $week_start,
            'week_end'       => $week_end,
            'created_at'     => current_time('mysql'),
        ],
        ['%s', '%d', '%d', '%s', '%s', '%s']
    );

    novel_log("Weekly challenge created: {$chosen['type']}", 'info');
}

function novel_create_daily_quiz() {
    global $wpdb;

    // بررسی وجود مسابقه فعال امروز
    $today   = date('Y-m-d');
    $exists  = $wpdb->get_var($wpdb->prepare(
        "SELECT id FROM {$wpdb->prefix}quizzes
         WHERE quiz_type='daily' AND DATE(start_time)=%s AND status IN ('active','draft')",
        $today
    ));
    if ($exists) return;

    $time  = get_option('novel_quiz_daily_time', '12:00');
    $start = date('Y-m-d') . ' ' . $time . ':00';
    $end   = date('Y-m-d H:i:s', strtotime($start) + 86400);

    $quiz_id = $wpdb->insert(
        $wpdb->prefix . 'quizzes',
        [
            'title'              => 'مسابقه روزانه ' . novel_jalali_date('j F Y', time()),
            'quiz_type'          => 'daily',
            'questions_count'    => 10,
            'time_per_question'  => 20,
            'prize_1st'          => (int) get_option('novel_quiz_prize_1', 50),
            'prize_2nd'          => (int) get_option('novel_quiz_prize_2', 30),
            'prize_3rd'          => (int) get_option('novel_quiz_prize_3', 20),
            'prize_participation'=> (int) get_option('novel_quiz_prize_part', 2),
            'status'             => 'active',
            'start_time'         => $start,
            'end_time'           => $end,
            'created_by'         => 1,
            'created_at'         => current_time('mysql'),
        ],
        ['%s', '%s', '%d', '%d', '%d', '%d', '%d', '%d', '%s', '%s', '%s', '%d', '%s']
    );

    if ($quiz_id) {
        novel_log("Daily quiz created for {$today}.", 'info');
    }
}

// ═══════════════════════════════════════════════════════════════
// بخش ۹: Error Logging
// ═══════════════════════════════════════════════════════════════

function novel_log($message, $level = 'info', $context = []) {
    if (!defined('WP_DEBUG') || !WP_DEBUG) return;
    if (!defined('WP_DEBUG_LOG') || !WP_DEBUG_LOG) return;

    $ctx_str = empty($context) ? '' : ' | ' . json_encode($context, JSON_UNESCAPED_UNICODE);
    $log     = sprintf(
        '[Novel %s] [%s] %s%s',
        NOVEL_VERSION,
        strtoupper($level),
        $message,
        $ctx_str
    );
    error_log($log);
}

// ═══════════════════════════════════════════════════════════════
// بخش ۱۰: تاریخ شمسی (الگوریتم خوارزمی — بدون کتابخانه)
// ═══════════════════════════════════════════════════════════════

function novel_jalali_date($format = 'Y/m/d', $timestamp = null) {
    if ($timestamp === null) $timestamp = time();

    list($gy, $gm, $gd) = explode('/', date('Y/m/d', $timestamp));
    list($jy, $jm, $jd) = novel_gregorian_to_jalali((int)$gy, (int)$gm, (int)$gd);

    $month_names = [
        1=>'فروردین',2=>'اردیبهشت',3=>'خرداد',
        4=>'تیر',    5=>'مرداد',  6=>'شهریور',
        7=>'مهر',    8=>'آبان',   9=>'آذر',
        10=>'دی',   11=>'بهمن',  12=>'اسفند',
    ];
    $day_names = ['یک‌شنبه','دوشنبه','سه‌شنبه','چهارشنبه','پنج‌شنبه','جمعه','شنبه'];

    $dow  = (int) date('w', $timestamp);
    $jdow = $day_names[$dow];

    $replacements = [
        'Y' => novel_to_persian($jy),
        'y' => novel_to_persian(substr($jy, -2)),
        'm' => str_pad($jm, 2, '0', STR_PAD_LEFT),
        'n' => $jm,
        'd' => str_pad($jd, 2, '0', STR_PAD_LEFT),
        'j' => $jd,
        'F' => $month_names[$jm],
        'M' => $month_names[$jm],
        'l' => $jdow,
        'D' => mb_substr($jdow, 0, 2),
        'H' => date('H', $timestamp),
        'i' => date('i', $timestamp),
        's' => date('s', $timestamp),
        'A' => date('H', $timestamp) < 12 ? 'قبل از ظهر' : 'بعد از ظهر',
    ];

    $result = '';
    $len    = strlen($format);
    for ($i = 0; $i < $len; $i++) {
        $char   = $format[$i];
        $result .= isset($replacements[$char]) ? $replacements[$char] : $char;
    }

    return $result;
}

function novel_gregorian_to_jalali($gy, $gm, $gd) {
    $g_d_no = 365 * $gy + (int)(($gy + 3) / 4) - (int)(($gy + 99) / 100) + (int)(($gy + 399) / 400);
    $g_days_in_month = [31,28,31,30,31,30,31,31,30,31,30,31];
    for ($i = 0; $i < $gm - 1; $i++) {
        $g_d_no += $g_days_in_month[$i];
    }
    if ($gm > 2 && (($gy % 4 == 0 && $gy % 100 != 0) || ($gy % 400 == 0))) $g_d_no++;
    $g_d_no += $gd - 1;

    $j_d_no = $g_d_no - 79;
    $j_np   = (int)($j_d_no / 12053);
    $j_d_no %= 12053;
    $jy     = 979 + 33 * $j_np + 4 * (int)($j_d_no / 1461);
    $j_d_no %= 1461;

    if ($j_d_no >= 366) {
        $jy += (int)(($j_d_no - 1) / 365);
        $j_d_no = ($j_d_no - 1) % 365;
    }

    $j_days_in_month = [31,31,31,31,31,31,30,30,30,30,30,29];
    $jm = 0;
    for ($i = 0; $i < 11; $i++) {
        $jm = $i + 1;
        if ($j_d_no < $j_days_in_month[$i]) break;
        $j_d_no -= $j_days_in_month[$i];
    }
    $jd = $j_d_no + 1;

    return [$jy, $jm, $jd];
}

// ═══════════════════════════════════════════════════════════════
// بخش ۱۱: تابع‌های کمکی عمومی
// ═══════════════════════════════════════════════════════════════

/**
 * بررسی فعال بودن ماژول
 */
function novel_is_module_active($module) {
    $modules_json = get_option('novel_modules', '{}');
    $modules      = json_decode($modules_json, true);
    return isset($modules[$module]) ? (bool) $modules[$module] : true;
}

/**
 * تبدیل اعداد انگلیسی به فارسی
 */
function novel_to_persian($string) {
    $en = ['0','1','2','3','4','5','6','7','8','9'];
    $fa = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
    return str_replace($en, $fa, (string)$string);
}

/**
 * فرمت عدد با جداکننده هزارگان فارسی
 */
function novel_format_number($number) {
    return novel_to_persian(number_format((int)$number));
}

/**
 * زمان نسبی فارسی
 */
function novel_time_ago($timestamp) {
    if (is_string($timestamp)) $timestamp = strtotime($timestamp);
    $diff = time() - $timestamp;

    if ($diff < 60)        return 'همین الان';
    if ($diff < 3600)      return novel_to_persian(floor($diff / 60)) . ' دقیقه پیش';
    if ($diff < 86400)     return novel_to_persian(floor($diff / 3600)) . ' ساعت پیش';
    if ($diff < 604800)    return novel_to_persian(floor($diff / 86400)) . ' روز پیش';
    if ($diff < 2592000)   return novel_to_persian(floor($diff / 604800)) . ' هفته پیش';
    if ($diff < 31536000)  return novel_to_persian(floor($diff / 2592000)) . ' ماه پیش';
    return novel_to_persian(floor($diff / 31536000)) . ' سال پیش';
}

/**
 * دریافت آواتار کاربر
 */
function novel_get_avatar($user_id, $size = 64) {
    $avatar_num = get_user_meta($user_id, 'novel_avatar', true);
    if ($avatar_num && (int)$avatar_num > 0) {
        return NOVEL_URL . '/assets/avatars/avatar-' . intval($avatar_num) . '.png';
    }
    return get_avatar_url($user_id, ['size' => $size]);
}

/**
 * بررسی تأیید ایمیل
 */
function novel_is_email_verified($user_id) {
    return (bool) get_user_meta((int)$user_id, 'email_verified', true);
}

/**
 * دریافت موجودی سکه
 */
function novel_get_coin_balance($user_id) {
    $cached = get_transient('novel_coins_' . $user_id);
    if ($cached !== false) return (int)$cached;

    $balance = (int) get_user_meta($user_id, 'coin_balance', true);
    set_transient('novel_coins_' . $user_id, $balance, 300);
    return $balance;
}

/**
 * تخمین زمان مطالعه
 */
function novel_get_reading_time($content) {
    $word_count = str_word_count(strip_tags($content));
    // برای فارسی: محاسبه بر اساس تعداد کلمه با فاصله
    $fa_words   = preg_split('/\s+/u', trim(strip_tags($content)));
    $fa_count   = count(array_filter($fa_words));
    return max(1, (int)ceil($fa_count / 200));
}

/**
 * دریافت بج کاربر
 */
function novel_get_user_badge($user_id) {
    $user = get_userdata($user_id);
    if (!$user) return [];

    $badges = [];

    // نقش
    if (in_array('administrator', $user->roles)) {
        $badges[] = ['icon' => '👑', 'label' => 'مدیر', 'class' => 'badge-admin'];
    } elseif (in_array('editor', $user->roles)) {
        $badges[] = ['icon' => '📝', 'label' => 'ویراستار', 'class' => 'badge-editor'];
    } elseif (in_array('author', $user->roles)) {
        $badges[] = ['icon' => '✍️', 'label' => 'نویسنده رسمی', 'class' => 'badge-author'];
    }

    // اشتراک RCP
    if (function_exists('rcp_get_customer_by_user_id')) {
        $customer = rcp_get_customer_by_user_id($user_id);
        if ($customer && rcp_customer_has_active_membership($customer)) {
            $badges[] = ['icon' => '✅', 'label' => 'عضو ویژه', 'class' => 'badge-vip'];
        }
    }

    // سطح دیدگاه‌گذار
    $level = novel_get_comment_level($user_id);
    if ($level) $badges[] = $level;

    return $badges;
}

/**
 * سطح دیدگاه‌گذار
 */
function novel_get_comment_level($user_id) {
    $count = (int) get_user_meta($user_id, 'novel_comment_total', true);

    if ($count >= 201) return ['icon' => '🎓', 'label' => 'استاد',     'class' => 'badge-master'];
    if ($count >= 51)  return ['icon' => '🎭', 'label' => 'منتقد',     'class' => 'badge-critic'];
    if ($count >= 11)  return ['icon' => '📖', 'label' => 'خواننده',   'class' => 'badge-reader'];
    if ($count >= 1)   return ['icon' => '🌱', 'label' => 'تازه‌وارد', 'class' => 'badge-newbie'];

    return null;
}

/**
 * ارسال اعلان درون‌سایتی
 */
function novel_send_notification($user_id, $type, $title, $message = '', $link = '') {
    if (!novel_is_module_active('notifications')) return;
    if (!$user_id) return;

    // بررسی تنظیمات کاربر
    $prefs = get_user_meta($user_id, 'novel_notification_prefs', true);
    if (is_array($prefs) && isset($prefs[$type]) && !$prefs[$type]) return;

    global $wpdb;
    $wpdb->insert(
        $wpdb->prefix . 'notifications',
        [
            'user_id'    => (int)$user_id,
            'type'       => sanitize_text_field($type),
            'title'      => sanitize_text_field($title),
            'message'    => sanitize_textarea_field($message),
            'link'       => esc_url_raw($link),
            'is_read'    => 0,
            'created_at' => current_time('mysql'),
        ],
        ['%d', '%s', '%s', '%s', '%s', '%d', '%s']
    );

    delete_transient('novel_unread_notif_' . $user_id);
}

/**
 * ارسال ایمیل (فوری یا صف)
 */
function novel_send_email($to_email, $type, $data = [], $immediate = false) {
    if (function_exists('novel_render_email')) {
        $rendered = novel_render_email($type, $data);
        $subject  = $rendered['subject'] ?? 'پیام از ' . get_bloginfo('name');
        $body     = $rendered['body'] ?? '';
    } else {
        $subject = 'پیام از ' . get_bloginfo('name');
        $body    = isset($data['message']) ? $data['message'] : '';
    }

    if ($immediate) {
        wp_mail($to_email, $subject, $body, ['Content-Type: text/html; charset=UTF-8']);
        return;
    }

    global $wpdb;
    $wpdb->insert(
        $wpdb->prefix . 'email_queue',
        [
            'to_email'     => sanitize_email($to_email),
            'subject'      => $subject,
            'body'         => $body,
            'status'       => 'pending',
            'scheduled_at' => current_time('mysql'),
        ],
        ['%s', '%s', '%s', '%s', '%s']
    );
}

/**
 * بررسی وضعیت آنلاین
 */
function novel_is_user_online($user_id) {
    $last = (int) get_user_meta($user_id, 'novel_last_active', true);
    if (!$last) return false;
    return (time() - $last) < 300; // 5 دقیقه
}

/**
 * بررسی اشتراک RCP
 */
function novel_user_has_subscription($user_id) {
    if (!function_exists('rcp_get_customer_by_user_id')) return false;
    $customer = rcp_get_customer_by_user_id($user_id);
    if (!$customer) return false;
    return rcp_customer_has_active_membership($customer);
}

/**
 * بررسی دسترسی کاربر به قسمت
 */
function novel_user_can_read_chapter($user_id, $chapter_id) {
    $is_vip = get_post_meta($chapter_id, 'is_vip', true);
    if (!$is_vip) return true;

    if (!$user_id) return false;
    if (novel_user_has_subscription($user_id)) return true;

    global $wpdb;
    $purchased = $wpdb->get_var($wpdb->prepare(
        "SELECT id FROM {$wpdb->prefix}chapter_purchases WHERE user_id=%d AND chapter_id=%d",
        $user_id, $chapter_id
    ));
    return (bool)$purchased;
}

/**
 * بررسی حالت تعمیرات
 */
function novel_is_maintenance() {
    return (bool) get_option('novel_maintenance', false);
}

/**
 * ثبت بازدید قسمت (سبک)
 */
function novel_record_chapter_view($post_id) {
    global $wpdb;
    $today = date('Y-m-d');

    $wpdb->query($wpdb->prepare(
        "INSERT INTO {$wpdb->prefix}novel_views (post_id, view_date, view_count)
         VALUES (%d, %s, 1)
         ON DUPLICATE KEY UPDATE view_count = view_count + 1",
        $post_id, $today
    ));
}

// ═══════════════════════════════════════════════════════════════
// بخش ۱۲: Redirect ورود سفارشی
// ═══════════════════════════════════════════════════════════════

add_action('init', 'novel_redirect_login');
function novel_redirect_login() {
    $page_now   = $GLOBALS['pagenow'] ?? '';
    $action     = isset($_GET['action']) ? $_GET['action'] : '';
    $whitelist  = ['logout', 'postpass', 'lostpassword', 'rp', 'resetpass'];

    if ($page_now === 'wp-login.php' && !in_array($action, $whitelist)) {
        $auth_page_id = get_option('novel_auth_page_id');
        if ($auth_page_id) {
            $login_url = add_query_arg('action', 'login', get_permalink($auth_page_id));
            wp_redirect($login_url);
            exit;
        }
    }
}

// ═══════════════════════════════════════════════════════════════
// بخش ۱۳: حالت تعمیرات
// ═══════════════════════════════════════════════════════════════

add_action('template_redirect', 'novel_maintenance_redirect');
function novel_maintenance_redirect() {
    if (!novel_is_maintenance()) return;
    if (current_user_can('manage_options')) return;
    if (is_user_logged_in() && current_user_can('edit_posts')) return;

    // نمایش صفحه تعمیرات
    status_header(503);
    header('Retry-After: 3600');
    include NOVEL_DIR . '/maintenance.php';
    exit;
}

// ═══════════════════════════════════════════════════════════════
// بخش ۱۴: ثبت تاریخچه مطالعه هنگام باز کردن قسمت
// ═══════════════════════════════════════════════════════════════

add_action('template_redirect', 'novel_track_chapter_read');
function novel_track_chapter_read() {
    if (!is_singular('chapter')) return;

    global $post, $wpdb;
    $chapter_id = $post->ID;
    $novel_id   = (int) get_post_meta($chapter_id, 'chapter_novel_id', true);

    // ثبت بازدید
    novel_record_chapter_view($chapter_id);

    // تاریخچه کاربر
    if (is_user_logged_in()) {
        $user_id = get_current_user_id();

        // ثبت تاریخچه
        $wpdb->query($wpdb->prepare(
            "INSERT IGNORE INTO {$wpdb->prefix}reading_history (user_id, chapter_id, novel_id, read_at)
             VALUES (%d, %d, %d, %s)
             ON DUPLICATE KEY UPDATE read_at = %s",
            $user_id, $chapter_id, $novel_id,
            current_time('mysql'), current_time('mysql')
        ));

        // آپدیت progress در کتابخانه
        if ($novel_id) {
            $chapter_num = (int) get_post_meta($chapter_id, 'chapter_number', true);
            if ($chapter_num) {
                $wpdb->query($wpdb->prepare(
                    "UPDATE {$wpdb->prefix}user_library
                     SET progress = GREATEST(progress, %d), updated_at = %s
                     WHERE user_id = %d AND novel_id = %d",
                    $chapter_num, current_time('mysql'), $user_id, $novel_id
                ));
            }
        }

        // آپدیت bookmark
        if ($novel_id) {
            update_user_meta($user_id, 'novel_bookmark_' . $novel_id, $chapter_id);
        }

        // بررسی دستاورد تاریخچه
        if (novel_is_module_active('achievements')) {
            $history_count = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->prefix}reading_history WHERE user_id=%d",
                $user_id
            ));
            novel_check_achievement($user_id, 'chapters_100', $history_count);
            novel_check_achievement($user_id, 'chapters_1000', $history_count);
        }
    }
}

// ═══════════════════════════════════════════════════════════════
// بخش ۱۵: دستاوردها — بررسی ساده
// ═══════════════════════════════════════════════════════════════

function novel_check_achievement($user_id, $key, $current_value = null) {
    if (!novel_is_module_active('achievements')) return;

    global $wpdb;

    // بررسی قبلاً گرفته نشده
    $exists = $wpdb->get_var($wpdb->prepare(
        "SELECT id FROM {$wpdb->prefix}user_achievements WHERE user_id=%d AND achievement_key=%s",
        $user_id, $key
    ));
    if ($exists) return;

    $achievements = novel_get_achievement_list();
    if (!isset($achievements[$key])) return;

    $ach     = $achievements[$key];
    $earned  = false;

    if ($current_value !== null && isset($ach['threshold'])) {
        $earned = $current_value >= $ach['threshold'];
    }

    if (!$earned) return;

    $wpdb->insert(
        $wpdb->prefix . 'user_achievements',
        ['user_id' => $user_id, 'achievement_key' => $key, 'earned_at' => current_time('mysql')],
        ['%d', '%s', '%s']
    );

    novel_send_notification($user_id, 'achievement', "🏆 دستاورد جدید: {$ach['title']}!", '');
    novel_add_coins($user_id, 1, 'reward', "دستاورد: {$ach['title']}");
}

function novel_get_achievement_list() {
    return [
        'first_comment'   => ['icon' => '💬', 'title' => 'اولین دیدگاه',       'threshold' => 1],
        'commenter_100'   => ['icon' => '🗣',  'title' => 'صد دیدگاه',          'threshold' => 100],
        'commenter_500'   => ['icon' => '📢',  'title' => 'صدای بلند',          'threshold' => 500],
        'first_review'    => ['icon' => '📝',  'title' => 'اولین نقد',          'threshold' => 1],
        'reviewer_20'     => ['icon' => '🎭',  'title' => 'منتقد حرفه‌ای',      'threshold' => 20],
        'first_theory'    => ['icon' => '🧠',  'title' => 'اولین تئوری',        'threshold' => 1],
        'reader_10'       => ['icon' => '📖',  'title' => '۱۰ رمان خوانده',    'threshold' => 10],
        'reader_50'       => ['icon' => '📚',  'title' => 'کتابخوان',           'threshold' => 50],
        'chapters_100'    => ['icon' => '📄',  'title' => '۱۰۰ قسمت خوانده',  'threshold' => 100],
        'chapters_1000'   => ['icon' => '🏆',  'title' => 'هزارخوان',           'threshold' => 1000],
        'liked_50'        => ['icon' => '👍',  'title' => 'محبوب',              'threshold' => 50],
        'liked_500'       => ['icon' => '❤️',  'title' => 'ستاره',              'threshold' => 500],
        'follower_10'     => ['icon' => '👥',  'title' => '۱۰ فالوور',         'threshold' => 10],
        'follower_100'    => ['icon' => '🌟',  'title' => 'اینفلوئنسر',         'threshold' => 100],
        'quiz_first'      => ['icon' => '🎮',  'title' => 'اولین مسابقه',       'threshold' => 1],
        'quiz_champion'   => ['icon' => '🏆',  'title' => 'چمپیون',             'threshold' => 1],
        'quiz_perfect'    => ['icon' => '💯',  'title' => 'بی‌نقص',             'threshold' => 1],
        'quiz_master'     => ['icon' => '🧙',  'title' => 'استاد مسابقه',       'threshold' => 50],
        'prophet_10'      => ['icon' => '🔮',  'title' => 'پیشگوی کوچک',       'threshold' => 10],
        'prophet_50'      => ['icon' => '🌟',  'title' => 'پیشگو',              'threshold' => 50],
        'first_chat'      => ['icon' => '💬',  'title' => 'اولین پیام اتاق',    'threshold' => 1],
        'chatter_500'     => ['icon' => '📢',  'title' => 'پرحرف',              'threshold' => 500],
        'daily_star'      => ['icon' => '⭐',  'title' => 'ستاره روز',          'threshold' => 5],
        'challenger_4'    => ['icon' => '🎯',  'title' => 'چالش‌پذیر',          'threshold' => 4],
        'challenger_12'   => ['icon' => '🏅',  'title' => 'قهرمان چالش',        'threshold' => 12],
    ];
}

// ═══════════════════════════════════════════════════════════════
// بخش ۱۶: آمار سایت (برای فوتر)
// ═══════════════════════════════════════════════════════════════

function novel_get_site_stats() {
    $cache_key = 'novel_site_stats';
    $cached    = get_transient($cache_key);
    if ($cached) return $cached;

    global $wpdb;

    $stats = [
        'novels'   => wp_count_posts('novel')->publish ?? 0,
        'chapters' => wp_count_posts('chapter')->publish ?? 0,
        'users'    => (int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->users}"),
        'comments' => wp_count_comments()->approved ?? 0,
    ];

    set_transient($cache_key, $stats, HOUR_IN_SECONDS);
    return $stats;
}
