</div><!-- /#main-wrapper -->

<!-- فوتر اصلی -->
<footer class="site-footer" id="site-footer">
    <div class="footer-container">

        <!-- بلوک اول — درباره سایت -->
        <div class="footer-block footer-about">
            <?php $logo = get_option('novel_logo_url',''); ?>
            <?php if ($logo): ?>
            <img src="<?php echo esc_url($logo); ?>" alt="<?php bloginfo('name'); ?>" height="36" class="footer-logo">
            <?php else: ?>
            <div class="footer-logo-text"><?php bloginfo('name'); ?></div>
            <?php endif; ?>
            <p class="footer-desc"><?php echo esc_html(get_option('novel_site_description', 'بهترین سایت رمان و ناول فارسی')); ?></p>

            <!-- شبکه‌های اجتماعی -->
            <div class="social-links">
                <?php
                $socials = [
                    'telegram'  => ['icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z"/></svg>', 'label' => 'تلگرام'],
                    'instagram' => ['icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 1 0 0 12.324 6.162 6.162 0 0 0 0-12.324zM12 16a4 4 0 1 1 0-8 4 4 0 0 1 0 8zm6.406-11.845a1.44 1.44 0 1 0 0 2.881 1.44 1.44 0 0 0 0-2.881z"/></svg>', 'label' => 'اینستاگرام'],
                    'twitter'   => ['icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>', 'label' => 'توییتر'],
                    'youtube'   => ['icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M23.495 6.205a3.007 3.007 0 0 0-2.088-2.088c-1.87-.501-9.396-.501-9.396-.501s-7.507-.01-9.396.501A3.007 3.007 0 0 0 .527 6.205a31.247 31.247 0 0 0-.522 5.805 31.247 31.247 0 0 0 .522 5.783 3.007 3.007 0 0 0 2.088 2.088c1.868.502 9.396.502 9.396.502s7.506 0 9.396-.502a3.007 3.007 0 0 0 2.088-2.088 31.247 31.247 0 0 0 .5-5.783 31.247 31.247 0 0 0-.5-5.805zM9.609 15.601V8.408l6.264 3.602z"/></svg>', 'label' => 'یوتیوب'],
                    'aparat'    => ['icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="12" r="10"/><polygon points="10,8 16,12 10,16" fill="white"/></svg>', 'label' => 'آپارات'],
                ];
                foreach ($socials as $key => $s):
                    $url = get_option("novel_social_{$key}", '');
                    if ($url): ?>
                <a href="<?php echo esc_url($url); ?>" class="social-link social-<?php echo $key; ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr($s['label']); ?>"><?php echo $s['icon']; ?></a>
                <?php endif; endforeach; ?>
            </div>
        </div>

        <!-- بلوک دوم — لینک‌های سریع -->
        <div class="footer-block footer-links">
            <h4 class="footer-heading">لینک‌های سریع</h4>
            <ul>
                <li><a href="<?php echo get_post_type_archive_link('novel'); ?>">📚 همه رمان‌ها</a></li>
                <li><a href="<?php echo esc_url(get_permalink(get_option('novel_rankings_page_id'))); ?>">🏆 رتبه‌بندی</a></li>
                <li><a href="<?php echo esc_url(get_permalink(get_option('novel_authors_page_id'))); ?>">✍️ نویسندگان</a></li>
                <?php if (novel_is_module_active('blog')): ?>
                <li><a href="<?php echo home_url('/blog/'); ?>">📰 مجله</a></li>
                <?php endif; ?>
                <?php if (novel_is_module_active('quiz')): ?>
                <li><a href="#quiz-section">🎯 کوئیز روزانه</a></li>
                <?php endif; ?>
                <?php $rules = get_option('novel_rules_page_id'); if ($rules): ?>
                <li><a href="<?php echo esc_url(get_permalink($rules)); ?>">📋 قوانین سایت</a></li>
                <?php endif; ?>
            </ul>
        </div>

        <!-- بلوک سوم — ژانرها -->
        <div class="footer-block footer-genres">
            <h4 class="footer-heading">ژانرها</h4>
            <div class="genre-tags">
                <?php
                $genres = get_terms(['taxonomy' => 'genre', 'hide_empty' => true, 'number' => 8]);
                foreach ($genres as $genre): ?>
                <a href="<?php echo esc_url(get_term_link($genre)); ?>" class="genre-tag"><?php echo esc_html($genre->name); ?></a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- بلوک چهارم — آمار -->
        <div class="footer-block footer-stats">
            <h4 class="footer-heading">آمار سایت</h4>
            <?php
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
            ?>
            <ul class="footer-stat-list">
                <li>📚 <strong><?php echo novel_format_number($stats['novels']); ?></strong> رمان</li>
                <li>📖 <strong><?php echo novel_format_number($stats['chapters']); ?></strong> فصل</li>
                <li>👥 <strong><?php echo novel_format_number($stats['users']); ?></strong> کاربر</li>
                <li>💬 <strong><?php echo novel_format_number($stats['comments']); ?></strong> دیدگاه</li>
            </ul>
            <?php if (!is_user_logged_in()): ?>
            <a href="<?php echo esc_url(get_permalink(get_option('novel_auth_page_id'))); ?>?action=register" class="btn btn-primary btn-sm" style="margin-top:15px;display:inline-block">
                🎉 همین الان ثبت‌نام کن!
            </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- پایین فوتر -->
    <div class="footer-bottom">
        <div class="footer-container">
            <p class="footer-copy">
                &copy; <?php echo novel_to_persian(date('Y')); ?> — <?php bloginfo('name'); ?> — تمام حقوق محفوظ است.
            </p>
            <div class="footer-bottom-links">
                <?php $rules_page = get_option('novel_rules_page_id'); if ($rules_page): ?>
                <a href="<?php echo esc_url(get_permalink($rules_page)); ?>">قوانین</a>
                <?php endif; ?>
                <a href="<?php echo home_url('/privacy/'); ?>">حریم خصوصی</a>
                <a href="<?php echo home_url('/contact/'); ?>">تماس با ما</a>
            </div>
        </div>
    </div>
</footer>

<!-- منوی شناور موبایل (Bottom Navigation) -->
<nav class="bottom-nav" id="bottom-nav" aria-label="ناوبری پایین">
    <a href="<?php echo home_url(); ?>" class="bottom-nav-item <?php echo is_front_page() ? 'active' : ''; ?>">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
        <span>خانه</span>
    </a>
    <a href="<?php echo get_post_type_archive_link('novel'); ?>" class="bottom-nav-item">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
        <span>رمان‌ها</span>
    </a>
    <button class="bottom-nav-item" id="bottom-search-btn">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        <span>جستجو</span>
    </button>
    <?php if (is_user_logged_in()): ?>
    <a href="<?php echo esc_url(get_permalink(get_option('novel_dashboard_page_id'))); ?>?tab=library" class="bottom-nav-item">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
        <span>کتابخانه</span>
    </a>
    <a href="<?php echo esc_url(get_permalink(get_option('novel_dashboard_page_id'))); ?>" class="bottom-nav-item">
        <img src="<?php echo esc_url(novel_get_avatar(get_current_user_id(), 24)); ?>" width="24" height="24" style="border-radius:50%">
        <span>پروفایل</span>
    </a>
    <?php else: ?>
    <a href="<?php echo esc_url(get_permalink(get_option('novel_auth_page_id'))); ?>" class="bottom-nav-item">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
        <span>ورود</span>
    </a>
    <?php endif; ?>
</nav>

<!-- دکمه اسکرول به بالا -->
<button class="btn-scroll-top" id="btn-scroll-top" aria-label="رفتن به بالا" hidden>
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="18 15 12 9 6 15"/></svg>
</button>

<!-- پنجره گزارش -->
<div class="report-modal" id="report-modal" role="dialog" aria-label="گزارش محتوا" hidden>
    <div class="modal-backdrop" onclick="document.getElementById('report-modal').hidden=true"></div>
    <div class="modal-inner">
        <h3>🚩 گزارش محتوا</h3>
        <div class="report-reasons">
            <?php foreach (['spam'=>'اسپم / تبلیغات','inappropriate'=>'محتوای نامناسب','spoiler'=>'اسپویلر بدون هشدار','harassment'=>'آزار و اذیت','copyright'=>'نقض کپی‌رایت','other'=>'سایر'] as $key=>$label): ?>
            <button class="reason-btn" data-reason="<?php echo $key; ?>"><?php echo $label; ?></button>
            <?php endforeach; ?>
        </div>
        <textarea id="report-description" placeholder="توضیح بیشتر (اختیاری)" rows="3"></textarea>
        <div class="modal-actions">
            <button class="btn btn-primary" id="btn-submit-report">ارسال گزارش</button>
            <button class="btn btn-ghost" onclick="document.getElementById('report-modal').hidden=true">انصراف</button>
        </div>
    </div>
</div>

<!-- کانتینر Toast پیام‌ها -->
<div id="toast-container" aria-live="polite"></div>

<?php wp_footer(); ?>
</body>
</html>
