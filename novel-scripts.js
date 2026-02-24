/**
 * Novel Theme - Scripts
 * فایل JS یکپارچه قالب ناول
 * @version 2.0.0
 */

(function($) {
'use strict';

// ══════════════════════════════════════════════════════════════════════════════
// ████████  پیکربندی و متغیرها  ███████████████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

const NC = window.novelAjax || window.NovelConfig || {};
NC.ajaxUrl = NC.ajaxUrl || '/wp-admin/admin-ajax.php';
NC.nonce   = NC.nonce || '';
NC.userId  = NC.userId || 0;
NC.strings = NC.strings || {};
NC.modules = NC.modules || {};

// ══════════════════════════════════════════════════════════════════════════════
// ████████  توابع کمکی  ███████████████████████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

const Novel = {

    // ارسال AJAX
    ajax(action, data = {}, method = 'POST') {
        return $.ajax({
            url: NC.ajaxUrl,
            type: method,
            data: { action, nonce: NC.nonce, ...data },
        });
    },

    // نمایش Toast
    toast(msg, type = 'success', duration = 3500) {
        const id  = 'toast-' + Date.now();
        const icons = { success: '✅', error: '❌', info: 'ℹ️', warning: '⚠️' };
        const el  = $(`
            <div class="toast toast-${type}" id="${id}" role="alert">
                <span class="toast-icon">${icons[type] || '💬'}</span>
                <span class="toast-text">${msg}</span>
                <button class="toast-close" onclick="document.getElementById('${id}').remove()">✕</button>
            </div>`);
        let container = $('#toast-container');
        if (!container.length) {
            container = $('<div id="toast-container" aria-live="polite"></div>').appendTo('body');
        }
        container.append(el);
        el.addClass('toast-in');
        setTimeout(() => el.addClass('toast-out').delay(400).queue(() => el.remove()), duration);
    },

    // تبدیل به فارسی
    toPersian(str) {
        return String(str).replace(/[0-9]/g, d => '۰۱۲۳۴۵۶۷۸۹'[d]);
    },

    // فرمت عدد
    formatNumber(n) {
        n = parseInt(n);
        if (n >= 1000000) return this.toPersian((n/1000000).toFixed(1)) + ' میلیون';
        if (n >= 1000)    return this.toPersian(n.toLocaleString('fa-IR'));
        return this.toPersian(n);
    },

    // ذخیره در localStorage
    store(key, val) {
        try { localStorage.setItem('novel_' + key, JSON.stringify(val)); } catch(e) {}
    },
    get(key, def = null) {
        try {
            const v = localStorage.getItem('novel_' + key);
            return v !== null ? JSON.parse(v) : def;
        } catch(e) { return def; }
    },

    // کنفرم ساده
    confirm(msg) { return window.confirm(msg); },

    // debounce
    debounce(fn, ms = 300) {
        let t;
        return (...args) => { clearTimeout(t); t = setTimeout(() => fn.apply(this, args), ms); };
    },

    // کپی متن
    copy(text) {
        navigator.clipboard?.writeText(text)
            .then(() => this.toast(NC.strings.copied || '✅ لینک کپی شد'))
            .catch(() => {
                const el = $('<textarea>').val(text).css({ position:'fixed', opacity:0 }).appendTo('body');
                el[0].select(); document.execCommand('copy'); el.remove();
                this.toast(NC.strings.copied || '✅ کپی شد');
            });
    },
};

// ══════════════════════════════════════════════════════════════════════════════
// ████████  دارک‌مود  ██████████████████████████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

const DarkMode = {
    init() {
        const saved = Novel.get('theme') || $('html,body').data('theme') || 'light';
        this.set(saved, false);
        $('#btn-dark-mode, .dark-mode-toggle').on('click', () => this.toggle());
    },
    set(theme, save = true) {
        $('html,body').attr('data-theme', theme);
        if (save) {
            Novel.store('theme', theme);
            if (NC.userId) Novel.ajax('novel_save_profile', { theme });
        }
    },
    toggle() {
        const cur = $('body').attr('data-theme') || 'light';
        this.set(cur === 'dark' ? 'light' : 'dark');
    },
};

// ══════════════════════════════════════════════════════════════════════════════
// ████████  هدر: منوی موبایل + جستجو + اعلان‌ها  ██████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

const Header = {
    init() {
        // منوی موبایل
        $('#btn-mobile-menu').on('click', () => {
            $('#mobile-nav').addClass('open');
            $('#mobile-overlay').fadeIn(200);
        });
        $('#mobile-overlay, #btn-close-mobile').on('click', () => {
            $('#mobile-nav').removeClass('open');
            $('#mobile-overlay').fadeOut(200);
        });

        // منوی کاربر
        $('#btn-user-menu').on('click', function(e) {
            e.stopPropagation();
            $(this).closest('.user-menu').toggleClass('open');
        });
        $(document).on('click', () => $('.user-menu').removeClass('open'));

        // جستجو
        $('#btn-search, .btn-search').on('click', () => {
            $('#search-modal').addClass('open');
            setTimeout(() => $('#search-modal input[name="q"]').focus(), 100);
        });
        $('#search-modal .modal-backdrop, #btn-close-search').on('click', () => {
            $('#search-modal').removeClass('open');
        });
        $(document).on('keydown', e => {
            if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                e.preventDefault();
                $('#search-modal').addClass('open');
                setTimeout(() => $('#search-modal input').focus(), 100);
            }
            if (e.key === 'Escape') {
                $('#search-modal').removeClass('open');
                $('.modal[role=dialog]').attr('hidden', true);
            }
        });

        // جستجوی زنده
        const liveSearch = Novel.debounce(function(q) {
            if (q.length < 2) return $('#search-suggestions').empty().hide();
            Novel.ajax('novel_search', { q, limit: 5 }).done(res => {
                if (!res.success || !res.data.length) {
                    $('#search-suggestions').empty().hide();
                    return;
                }
                const html = res.data.map(n => `
                    <a href="${n.url}" class="search-suggestion-item">
                        <img src="${n.cover}" width="32" height="44" alt="">
                        <div>
                            <div class="ss-title">${n.title}</div>
                            <div class="ss-meta">${n.author || ''} · ${n.genre || ''}</div>
                        </div>
                    </a>`).join('');
                $('#search-suggestions').html(html).show();
            });
        }, 350);
        $(document).on('input', '#search-modal input[name="q"]', function() {
            liveSearch($(this).val().trim());
        });

        // اعلان‌ها
        this.initNotifications();

        // اسکرول به بالا
        $(window).on('scroll.header', function() {
            const st = $(this).scrollTop();
            $('#btn-scroll-top, .scroll-top-btn').toggleClass('visible', st > 400);
            // progress bar
            const max = $(document).height() - $(window).height();
            const pct = max > 0 ? (st / max * 100) : 0;
            $('#page-progress').css('width', pct + '%');
        });
        $('#btn-scroll-top, .scroll-top-btn').on('click', () => $('html,body').animate({ scrollTop: 0 }, 400));

        // ارسال مجدد تأیید ایمیل
        $('#btn-resend-verify').on('click', function() {
            const $btn = $(this).prop('disabled', true).text('⏳ ارسال...');
            Novel.ajax('novel_resend_verification').done(res => {
                Novel.toast(res.data?.message || '📧 ایمیل ارسال شد', res.success ? 'success' : 'error');
            }).always(() => $btn.prop('disabled', false).text('📧 ارسال مجدد'));
        });

        // رد کردن بنر تأیید
        $('#btn-dismiss-verify').on('click', function() {
            $(this).closest('.verify-banner').slideUp(300);
        });
    },

    initNotifications() {
        if (!NC.modules.notifications || !NC.userId) return;
        const $btn   = $('#btn-notifications');
        const $badge = $btn.find('.notif-badge');
        const $list  = $('#notifications-dropdown-list');

        // بارگذاری اولیه تعداد
        Novel.ajax('novel_get_notifications', { limit: 1 }).done(res => {
            if (res.success && res.data.unread > 0) {
                $badge.text(Novel.toPersian(res.data.unread)).show();
            }
        });

        // باز کردن dropdown
        $btn.on('click', function(e) {
            e.stopPropagation();
            const $dd = $(this).closest('.notifications-wrap');
            const wasOpen = $dd.hasClass('open');
            $dd.toggleClass('open');
            if (!wasOpen) {
                Novel.ajax('novel_get_notifications', { limit: 15 }).done(res => {
                    if (!res.success) return;
                    $badge.text('').hide();
                    if (!res.data.items.length) {
                        $list.html('<div class="notif-empty">📭 اعلانی ندارید</div>');
                        return;
                    }
                    $list.html(res.data.items.map(n => `
                        <a href="${n.link || '#'}" class="notif-item ${n.is_read ? '' : 'unread'}">
                            <div class="ni-icon">${n.icon || '🔔'}</div>
                            <div class="ni-content">
                                <div class="ni-title">${n.title}</div>
                                <div class="ni-time">${n.time}</div>
                            </div>
                        </a>`).join(''));
                });
            }
        });

        // همه خوانده شد
        $(document).on('click', '#btn-mark-all-read', function() {
            Novel.ajax('novel_mark_all_read').done(res => {
                if (res.success) {
                    $badge.text('').hide();
                    $('.notif-item').removeClass('unread');
                    Novel.toast(NC.strings.notifMarked || '✅ همه خوانده شد');
                }
            });
        });

        $(document).on('click', function(e) {
            if (!$(e.target).closest('.notifications-wrap').length) {
                $('.notifications-wrap').removeClass('open');
            }
        });
    },
};

// ══════════════════════════════════════════════════════════════════════════════
// ████████  مودال گزارش  ██████████████████████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

const Report = {
    currentTarget: null,
    currentType: null,
    selectedReason: null,

    init() {
        $(document).on('click', '.btn-report', (e) => {
            const $btn = $(e.currentTarget);
            this.currentTarget = $btn.data('id');
            this.currentType   = $btn.data('type') || 'comment';
            this.selectedReason = null;
            $('#report-modal').removeAttr('hidden');
            $('.report-reason-btn').removeClass('selected');
            $('#report-description').val('');
        });

        $(document).on('click', '.report-reason-btn', (e) => {
            this.selectedReason = $(e.currentTarget).data('reason');
            $('.report-reason-btn').removeClass('selected');
            $(e.currentTarget).addClass('selected');
        });

        $(document).on('click', '#btn-submit-report', () => this.submit());
        $(document).on('click', '#btn-cancel-report, #report-modal .modal-backdrop', () => {
            $('#report-modal').attr('hidden', true);
        });
    },

    submit() {
        if (!NC.userId) return Novel.toast(NC.strings.loginRequired || 'وارد شوید', 'error');
        if (!this.selectedReason) return Novel.toast('لطفاً دلیل را انتخاب کنید', 'warning');
        Novel.ajax('novel_report', {
            target_id:   this.currentTarget,
            report_type: this.currentType,
            reason:      this.selectedReason,
            description: $('#report-description').val(),
        }).done(res => {
            Novel.toast(res.data?.message || NC.strings.reportSent, res.success ? 'success' : 'error');
            if (res.success) $('#report-modal').attr('hidden', true);
        });
    },
};

// ══════════════════════════════════════════════════════════════════════════════
// ████████  کتابخانه  █████████████████████████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

const Library = {
    init() {
        if (!NC.modules.library) return;
        $(document).on('click', '.btn-library', (e) => {
            e.preventDefault();
            if (!NC.userId) return window.location.href = NC.loginUrl;
            const $btn    = $(e.currentTarget);
            const novelId = $btn.data('novel');
            const $menu   = $btn.siblings('.library-dropdown-menu');
            $menu.length ? $menu.toggleClass('open') : this.showDropdown($btn, novelId);
        });

        $(document).on('click', '.library-status-btn', (e) => {
            const $btn    = $(e.currentTarget);
            const novelId = $btn.data('novel');
            const status  = $btn.data('status');
            Novel.ajax('novel_add_to_library', { novel_id: novelId, status }).done(res => {
                Novel.toast(res.data?.message || NC.strings.addedLibrary, res.success ? 'success' : 'error');
                if (res.success) {
                    $btn.closest('.library-dropdown-menu').removeClass('open');
                    $(`.btn-library[data-novel="${novelId}"]`).attr('data-status', status).addClass('in-library');
                }
            });
        });

        // بستن با کلیک بیرون
        $(document).on('click', function(e) {
            if (!$(e.target).closest('.library-wrap').length) {
                $('.library-dropdown-menu').removeClass('open');
            }
        });
    },

    showDropdown($btn, novelId) {
        const statuses = {
            'reading':      '📖 در حال خواندن',
            'plan_to_read': '📋 می‌خواهم بخوانم',
            'completed':    '✅ خواندم',
            'on_hold':      '⏸ متوقف',
            'dropped':      '❌ رها کردم',
        };
        const current = $btn.data('status') || '';
        const items   = Object.entries(statuses).map(([k,v]) =>
            `<button class="library-status-btn ${k===current?'active':''}" data-novel="${novelId}" data-status="${k}">${v}</button>`
        ).join('');
        const $menu = $(`<div class="library-dropdown-menu open">${items}</div>`);
        $btn.closest('.library-wrap, .library-action').append($menu);
    },
};

// ══════════════════════════════════════════════════════════════════════════════
// ████████  فالو کردن  ████████████████████████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

const Follow = {
    init() {
        if (!NC.modules.follow) return;
        $(document).on('click', '.btn-follow-novel, .btn-follow-user', function() {
            if (!NC.userId) return window.location.href = NC.loginUrl;
            const $btn   = $(this);
            const isNovel = $btn.hasClass('btn-follow-novel');
            const id     = $btn.data('novel') || $btn.data('user');
            const action = isNovel ? 'novel_toggle_follow' : 'novel_follow_user';
            Novel.ajax(action, { [isNovel ? 'novel_id' : 'user_id']: id }).done(res => {
                if (!res.success) return Novel.toast(res.data?.message, 'error');
                const following = res.data.following;
                $btn.toggleClass('following', following);
                $btn.text(following
                    ? (isNovel ? '❤ دنبال می‌کنم' : '✓ دنبال می‌کنم')
                    : (isNovel ? '+ دنبال کردن'   : '+ دنبال کردن'));
                const $cnt = $btn.closest('[data-id]').find('.followers-count');
                if ($cnt.length) $cnt.text(Novel.toPersian(res.data.count || 0));
            });
        });
    },
};

// ══════════════════════════════════════════════════════════════════════════════
// ████████  اشتراک‌گذاری  ██████████████████████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

const Share = {
    init() {
        $(document).on('click', '.btn-share', function() {
            const url   = $(this).data('url') || location.href;
            const title = $(this).data('title') || document.title;
            if (navigator.share) {
                navigator.share({ title, url }).catch(() => {});
            } else {
                Novel.copy(url);
            }
        });
    },
};

// ══════════════════════════════════════════════════════════════════════════════
// ████████  دیدگاه‌ها  █████████████████████████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

window.NovelComments = {
    loaded: {},

    init(postId, type = 'comment') {
        const key = `${postId}_${type}`;
        if (this.loaded[key]) return;
        this.loaded[key] = true;
        this.load(postId, type, 1, 'newest');
        this.bindForm(postId, type);
        this.bindSort(postId, type);
        this.bindLoadMore(postId, type);
    },

    // بارگذاری دیدگاه‌ها
    load(postId, type, page = 1, sort = 'newest') {
        const $list  = $(`#comments-list-${type}-${postId}`);
        const $count = $(`#count-${type}-${postId}`);
        const $more  = $(`#load-more-${type}-${postId}`);
        if (page === 1) $list.html('<div class="loading-spinner">⏳</div>');

        Novel.ajax('novel_get_comments', { post_id: postId, comment_type: type, page, sort, per_page: 10 })
            .done(res => {
                if (!res.success) return $list.html('<p class="text-muted">خطا در بارگذاری.</p>');
                const d = res.data;
                $count.text(`${Novel.toPersian(d.total)} ${type==='review'?'نقد':type==='theory'?'تئوری':'دیدگاه'}`);
                const html = this.renderList(d.comments, postId, type);
                page === 1 ? $list.html(html) : $list.append(html);
                if (d.has_more) {
                    $more.removeAttr('hidden').find('.comments-load-more').data('page', page + 1).data('sort', sort);
                } else {
                    $more.attr('hidden', true);
                }
                if (d.pinned?.length && page === 1) {
                    $(`#pinned-${type}-${postId}`).html(this.renderList(d.pinned, postId, type, true));
                }
            });
    },

    // رندر لیست
    renderList(comments, postId, type, pinned = false) {
        if (!comments.length) return '<p class="no-comments">هنوز دیدگاهی ثبت نشده.</p>';
        return comments.map(c => this.renderComment(c, postId, type, pinned)).join('');
    },

    renderComment(c, postId, type, pinned = false) {
        const spoilerWrap = c.is_spoiler
            ? `<div class="comment-spoiler"><div class="spoiler-overlay" onclick="this.style.display='none';this.nextElementSibling.style.display='block'"><span>⚠️ اسپویلر — کلیک کنید</span></div><div style="display:none">${c.content}</div></div>`
            : `<div class="comment-text">${c.content}</div>`;
        const ratingHtml = c.rating ? `<div class="comment-rating">${'⭐'.repeat(Math.round(c.rating))}</div>` : '';
        const reactions  = c.reactions ? this.renderReactions(c) : '';
        const canDelete  = NC.userId === c.user_id || (NC.isAdmin);
        const canPin     = NC.isAdmin || NC.isAuthor;
        return `
        <div class="comment-item ${pinned?'pinned-comment':''} ${c.parent_id?'reply-item':''}" 
             id="comment-${c.id}" data-id="${c.id}" data-post="${postId}" data-type="${type}">
            <div class="ci-header">
                <img src="${c.avatar}" class="ci-avatar" width="36" height="36" alt="">
                <div class="ci-author-info">
                    <span class="ci-author">${c.author}</span>
                    ${c.badge ? `<span class="user-badge-sm">${c.badge}</span>` : ''}
                    <span class="ci-time">${c.time_ago}</span>
                </div>
                ${pinned ? '<span class="pin-icon" title="سنجاق‌شده">📌</span>' : ''}
                <div class="ci-actions">
                    ${NC.userId ? `<button class="ci-btn btn-reply-trigger" data-id="${c.id}" data-author="${c.author}" data-text="${(c.content||'').substring(0,60)}">↩ پاسخ</button>` : ''}
                    ${canPin ? `<button class="ci-btn btn-pin-comment" data-id="${c.id}">${c.is_pinned?'📌 لغو سنجاق':'📌 سنجاق'}</button>` : ''}
                    ${canDelete ? `<button class="ci-btn btn-delete-comment" data-id="${c.id}" style="color:var(--danger)">🗑</button>` : ''}
                    <button class="ci-btn btn-report" data-id="${c.id}" data-type="comment">⚑</button>
                </div>
            </div>
            ${ratingHtml}
            ${spoilerWrap}
            ${reactions}
            <div class="ci-footer">
                <button class="ci-vote btn-like-comment ${c.my_vote==='like'?'liked':''}" data-id="${c.id}" data-vote="like">
                    👍 <span>${Novel.toPersian(c.likes || 0)}</span>
                </button>
                <button class="ci-vote btn-like-comment ${c.my_vote==='dislike'?'disliked':''}" data-id="${c.id}" data-vote="dislike">
                    👎 <span>${Novel.toPersian(c.dislikes || 0)}</span>
                </button>
                ${c.replies_count ? `<button class="ci-btn btn-load-replies" data-id="${c.id}">💬 ${Novel.toPersian(c.replies_count)} پاسخ</button>` : ''}
            </div>
            <div class="replies-container" id="replies-${c.id}"></div>
        </div>`;
    },

    renderReactions(c) {
        if (!NC.modules.reactions || !c.reactions) return '';
        const reactionEmojis = ['❤','😂','😮','😢','😡','👏'];
        return `<div class="comment-reactions">
            ${reactionEmojis.map(e => {
                const cnt = c.reactions[e] || 0;
                return `<button class="reaction-btn ${c.my_reaction===e?'active':''}" data-id="${c.id}" data-reaction="${e}">
                    ${e}${cnt > 0 ? `<span>${Novel.toPersian(cnt)}</span>` : ''}
                </button>`;
            }).join('')}
        </div>`;
    },

    // فرم ارسال
    bindForm(postId, type) {
        const formId = `#comment-form-${type}`;
        const $form  = $(formId);
        if (!$form.length) return;

        // شمارنده کاراکتر
        $form.on('input', 'textarea[name="content"]', function() {
            const len  = $(this).val().length;
            const max  = type === 'voice' ? 100 : 2000;
            $form.find('.cf-char-count').text(`${Novel.toPersian(len)}${max < 2000 ? '/'+Novel.toPersian(max) : ''}`);
        });

        // ستاره‌های رتبه‌بندی
        $form.on('click', '.cf-star', function() {
            const val = parseInt($(this).data('val'));
            $form.find('.cf-rating-val').val(val);
            $form.find('.cf-star').each(function(i) {
                $(this).toggleClass('active', i < val);
            });
        });

        // ارسال
        $form.on('submit', (e) => {
            e.preventDefault();
            if (!NC.userId) return window.location.href = NC.loginUrl;
            const $btn  = $form.find('.cf-submit').prop('disabled', true).text('⏳');
            const data  = {};
            $form.serializeArray().forEach(f => { data[f.name] = f.value; });
            Novel.ajax('novel_post_comment', data).done(res => {
                Novel.toast(res.data?.message || '✅ دیدگاه ثبت شد', res.success ? 'success' : 'error');
                if (res.success) {
                    $form.find('textarea').val('');
                    $form.find('.reply-parent-id').val('0');
                    $form.find('.cf-rating-val').val('');
                    $form.find('.cf-star').removeClass('active');
                    $(`#reply-preview-${type}`).attr('hidden', true);
                    this.load(postId, type, 1, 'newest');
                }
            }).always(() => $btn.prop('disabled', false).text(`✉ ارسال`));
        });
    },

    // پاسخ
    cancelReply(type) {
        $(`#reply-preview-${type}`).attr('hidden', true);
        $(`#comment-form-${type} .reply-parent-id`).val('0');
    },

    // مرتب‌سازی
    bindSort(postId, type) {
        $(document).on('click', `#comments-${type}-${postId} .csort-btn`, (e) => {
            const $btn = $(e.currentTarget);
            $btn.closest('.comments-sort-tabs').find('.csort-btn').removeClass('active');
            $btn.addClass('active');
            const sort = $btn.data('sort');
            $(`#load-more-${type}-${postId} .comments-load-more`).data('sort', sort);
            this.load(postId, type, 1, sort);
        });
    },

    // load more
    bindLoadMore(postId, type) {
        $(document).on('click', `#load-more-${type}-${postId} .comments-load-more`, (e) => {
            const $btn = $(e.currentTarget);
            const page = parseInt($btn.data('page')) || 2;
            const sort = $btn.data('sort') || 'newest';
            $btn.prop('disabled', true).text('⏳');
            this.load(postId, type, page, sort);
            $btn.prop('disabled', false).text('بارگذاری بیشتر');
        });
    },
};

// رویدادهای دیدگاه (پاسخ، لایک، حذف، ری‌اکشن)
$(document).on('click', '.btn-reply-trigger', function() {
    const id     = $(this).data('id');
    const author = $(this).data('author');
    const text   = $(this).data('text');
    const $block = $(this).closest('.comments-block');
    const type   = $block.data('type');
    const $form  = $(`#comment-form-${type}`);
    $form.find('.reply-parent-id').val(id);
    $(`#reply-preview-${type}`).removeAttr('hidden').find('.rp-text').text(`@${author}: ${text}...`);
    $form.find('textarea').focus();
    $('html,body').animate({ scrollTop: $form.offset().top - 80 }, 300);
});

$(document).on('click', '.btn-like-comment', function() {
    if (!NC.userId) return window.location.href = NC.loginUrl;
    const $btn = $(this);
    const id   = $btn.data('id');
    const vote = $btn.data('vote');
    Novel.ajax('novel_vote_comment', { comment_id: id, vote }).done(res => {
        if (!res.success) return Novel.toast(res.data?.message, 'error');
        const $item = $(`#comment-${id}`);
        $item.find('.btn-like-comment[data-vote="like"]').toggleClass('liked', res.data.user_vote==='like')
            .find('span').text(Novel.toPersian(res.data.likes));
        $item.find('.btn-like-comment[data-vote="dislike"]').toggleClass('disliked', res.data.user_vote==='dislike')
            .find('span').text(Novel.toPersian(res.data.dislikes));
    });
});

$(document).on('click', '.reaction-btn', function() {
    if (!NC.userId) return window.location.href = NC.loginUrl;
    const id       = $(this).data('id');
    const reaction = $(this).data('reaction');
    Novel.ajax('novel_react_comment', { comment_id: id, reaction }).done(res => {
        if (!res.success) return;
        const $item = $(`#comment-${id} .comment-reactions`);
        Object.entries(res.data.reactions).forEach(([emoji, cnt]) => {
            const $btn = $item.find(`.reaction-btn[data-reaction="${emoji}"]`);
            $btn.toggleClass('active', emoji === res.data.my_reaction);
            $btn.find('span').text(cnt > 0 ? Novel.toPersian(cnt) : '').toggle(cnt > 0);
        });
    });
});

$(document).on('click', '.btn-delete-comment', function() {
    if (!Novel.confirm(NC.strings.confirmDelete || 'حذف شود؟')) return;
    const id   = $(this).data('id');
    Novel.ajax('novel_delete_comment', { comment_id: id }).done(res => {
        Novel.toast(res.data?.message || '✅ حذف شد', res.success ? 'success' : 'error');
        if (res.success) $(`#comment-${id}`).fadeOut(300, function() { $(this).remove(); });
    });
});

$(document).on('click', '.btn-pin-comment', function() {
    const id = $(this).data('id');
    Novel.ajax('novel_pin_comment', { comment_id: id }).done(res => {
        Novel.toast(res.data?.message, res.success ? 'success' : 'error');
        if (res.success) location.reload();
    });
});

$(document).on('click', '.btn-load-replies', function() {
    const id   = $(this).data('id');
    const $con = $(`#replies-${id}`);
    if ($con.html().trim()) { $con.slideToggle(200); return; }
    Novel.ajax('novel_get_replies', { parent_id: id }).done(res => {
        if (!res.success) return;
        $con.html(res.data.map(c => NovelComments.renderComment(c, c.post_id, c.comment_type)).join('')).slideDown(200);
    });
});

// ══════════════════════════════════════════════════════════════════════════════
// ████████  صفحه اصلی  ████████████████████████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

const HomePage = {
    init() {
        const HD = window.HomeData;
        if (!HD) return;

        // اسلایدر
        if (typeof Swiper !== 'undefined' && document.querySelector('.hero-swiper')) {
            new Swiper('.hero-swiper', {
                loop: true, autoplay: { delay: 5000 },
                pagination: { el: '.swiper-pagination', clickable: true },
                navigation: { prevEl: '.swiper-button-prev', nextEl: '.swiper-button-next' },
                effect: 'fade',
            });
        }

        // تب‌های trending
        $(document).on('click', '.period-btn', function() {
            const period = $(this).data('period');
            $(this).addClass('active').siblings().removeClass('active');
            $('#trending-grid').html('<div class="loading-spinner">⏳</div>');
            Novel.ajax('novel_get_trending', { period }).done(res => {
                if (!res.success) return;
                // رندر مجدد کارت‌ها
                const html = res.data.map((n, i) => `
                    <div class="novel-card"><a href="${n.url}" class="novel-card-inner">
                        <div class="novel-thumb">
                            ${n.cover ? `<img src="${n.cover}" alt="${n.title}" loading="lazy">` : `<div class="thumb-placeholder">${n.title[0]}</div>`}
                            <div class="novel-rank">${Novel.toPersian(i+1)}</div>
                        </div>
                        <div class="novel-card-info">
                            <h3 class="novel-card-title">${n.title}</h3>
                            <div class="novel-card-stats">
                                ${n.rating ? `<span>⭐${Novel.toPersian(n.rating)}</span>` : ''}
                                <span>👁${Novel.formatNumber(n.views)}</span>
                            </div>
                        </div>
                    </a></div>`).join('');
                $('#trending-grid').html(html);
            });
        });

        // کوئیز
        if (HD.quizId) {
            $('#btn-start-quiz').on('click', () => NovelQuiz.open(HD.quizId));
        }

        // رأی‌گیری
        $(document).on('click', '.poll-option:not([disabled])', function() {
            if (!HD.userId) return window.location.href = HD.loginUrl;
            const pollId   = $(this).data('poll');
            const optionId = $(this).data('option');
            Novel.ajax('novel_vote_poll', { poll_id: pollId, option_id: optionId }).done(res => {
                if (!res.success) return Novel.toast(res.data?.message, 'error');
                const $poll = $(`#homepage-poll[data-poll="${pollId}"]`);
                $poll.find('.poll-option').each(function() {
                    const oid = $(this).data('option');
                    const pct = res.data.results[oid] || 0;
                    $(this).addClass('results-mode').prop('disabled', true)
                        .toggleClass('voted', parseInt(oid) === parseInt(optionId));
                    if (!$(this).find('.poll-percent').length) {
                        $(this).append(`<span class="poll-percent">${Novel.toPersian(pct)}%</span><div class="poll-bar" style="width:${pct}%"></div>`);
                    }
                });
                $poll.find('.poll-total-votes').text(Novel.formatNumber(res.data.total) + ' رأی').show();
            });
        });

        // خواندن با حال‌وهوا
        $(document).on('click', '.mood-btn', function() {
            const mood = $(this).data('mood');
            $('.mood-btn').removeClass('active');
            $(this).addClass('active');
            Novel.ajax('novel_get_mood_novels', { mood }).done(res => {
                if (!res.success) return;
                $('#mood-results-title').text($(this).find('.mood-label').text() + ' — رمان‌های پیشنهادی');
                const html = res.data.map(n => `
                    <div class="novel-card-compact">
                        <a href="${n.url}">
                            ${n.cover ? `<img src="${n.cover}" alt="${n.title}" loading="lazy">` : `<div class="thumb-placeholder">${n.title[0]}</div>`}
                            <div class="novel-card-compact-info">
                                <span class="ncc-title">${n.title}</span>
                                ${n.rating ? `<span class="ncc-rating">⭐${Novel.toPersian(n.rating)}</span>` : ''}
                            </div>
                        </a>
                    </div>`).join('');
                $('#mood-novels-grid').html(html);
                $('#mood-results').removeAttr('hidden');
            });
        });

        // شمارش معکوس چالش هفتگی
        $('.challenge-countdown[data-end]').each(function() {
            const endTs = new Date($(this).data('end')).getTime();
            const $el   = $(this).find('.countdown-timer');
            const tick  = () => {
                const diff = Math.max(0, endTs - Date.now());
                const h = Math.floor(diff/3600000);
                const m = Math.floor((diff%3600000)/60000);
                const s = Math.floor((diff%60000)/1000);
                $el.text(`${Novel.toPersian(h)}:${Novel.toPersian(String(m).padStart(2,'0'))}:${Novel.toPersian(String(s).padStart(2,'0'))}`);
                if (diff > 0) setTimeout(tick, 1000);
            };
            tick();
        });
    },
};

// ══════════════════════════════════════════════════════════════════════════════
// ████████  کوئیز  ████████████████████████████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

window.NovelQuiz = {
    quizId: null,
    answers: {},
    questions: [],
    current: 0,

    open(quizId) {
        this.quizId  = quizId;
        this.answers = {};
        this.current = 0;
        $('#quiz-modal').removeAttr('hidden');
        $('#quiz-loading').show();
        $('#quiz-content, #quiz-result').hide();
        Novel.ajax('novel_get_quiz', { quiz_id: quizId }).done(res => {
            $('#quiz-loading').hide();
            if (!res.success) return Novel.toast(res.data?.message || 'خطا', 'error');
            this.questions = res.data.questions;
            this.render();
        });
    },
    close() { $('#quiz-modal').attr('hidden', true); },

    render() {
        if (!this.questions.length) return;
        const q   = this.questions[this.current];
        const num = this.current + 1;
        const tot = this.questions.length;
        const html = `
            <div class="quiz-header">
                <span>${Novel.toPersian(num)} از ${Novel.toPersian(tot)}</span>
                <div class="quiz-progress-bar"><div style="width:${Math.round(num/tot*100)}%"></div></div>
            </div>
            <div class="quiz-question">${q.question}</div>
            <div class="quiz-options">
                ${Object.entries(q.options).map(([k,v]) => `
                    <button class="quiz-option" data-key="${k}">${v}</button>`).join('')}
            </div>`;
        $('#quiz-content').html(html).show();
        $('#quiz-content .quiz-option').on('click', (e) => {
            const chosen = $(e.currentTarget).data('key');
            this.answers[q.id] = chosen;
            const correct = chosen === q.correct;
            $('#quiz-content .quiz-option').each(function() {
                const k = $(this).data('key');
                if (k === chosen)    $(this).addClass(correct ? 'correct' : 'wrong');
                if (k === q.correct) $(this).addClass('correct');
                $(this).prop('disabled', true);
            });
            setTimeout(() => {
                if (this.current < this.questions.length - 1) {
                    this.current++;
                    this.render();
                } else {
                    this.submit();
                }
            }, 1000);
        });
    },

    submit() {
        $('#quiz-content').hide();
        $('#quiz-loading').text('⏳ ارسال پاسخ‌ها...').show();
        Novel.ajax('novel_submit_quiz', { quiz_id: this.quizId, answers: JSON.stringify(this.answers) }).done(res => {
            $('#quiz-loading').hide();
            if (!res.success) return Novel.toast(res.data?.message, 'error');
            const d = res.data;
            $('#quiz-result').html(`
                <div class="quiz-result-inner">
                    <div class="qr-icon">${d.score >= d.total/2 ? '🎉' : '😅'}</div>
                    <h3>${Novel.toPersian(d.score)} از ${Novel.toPersian(d.total)} درست</h3>
                    <p>${d.message || ''}</p>
                    ${d.coins_earned ? `<div class="qr-coins">🪙 +${Novel.toPersian(d.coins_earned)} سکه</div>` : ''}
                    <button class="btn btn-primary" onclick="NovelQuiz.close()">✅ بستن</button>
                </div>`).show();
        });
    },
};

// ══════════════════════════════════════════════════════════════════════════════
// ████████  صفحه رمان (single-novel)  ███████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

const SingleNovel = {
    init() {
        const ND = window.NovelData;
        if (!ND) return;

        // تب‌ها
        $(document).on('click', '.novel-tab-btn', function() {
            const tab = $(this).data('tab');
            $('.novel-tab-btn').removeClass('active');
            $(this).addClass('active');
            $('.novel-tab-pane').removeClass('active');
            $(`#tab-${tab}`).addClass('active');
            // بارگذاری دیدگاه اگر اولین بار
            if (['comments','reviews','theories'].includes(tab)) {
                const type = tab === 'comments' ? 'comment' : tab === 'reviews' ? 'review' : 'theory';
                NovelComments.init(ND.novelId, type);
            }
        });

        // جستجوی فصل
        $('#chapter-search').on('input', Novel.debounce(function() {
            const q = $(this).val().toLowerCase();
            $('.chapter-list-item').each(function() {
                $(this).toggle($(this).text().toLowerCase().includes(q));
            });
        }, 250));

        // مرتب‌سازی فصل‌ها
        $(document).on('click', '.sort-chapters-btn', function() {
            const order = $(this).data('order');
            $(this).data('order', order === 'asc' ? 'desc' : 'asc')
                .text(order === 'asc' ? '↑ صعودی' : '↓ نزولی');
            const $list = $(this).closest('.chapters-wrap').find('.chapter-volume-group');
            $list.get().reverse().forEach(el => $(el).parent().append(el));
        });

        // جمع‌وجور کردن جلد
        $(document).on('click', '.volume-header', function() {
            $(this).closest('.chapter-volume-group').find('.volume-chapters').slideToggle(200);
            $(this).find('.volume-toggle').toggleClass('collapsed');
        });

        // امتیاز
        this.initRating(ND);

        // خرید فصل
        this.initChapterBuy(ND);
    },

    initRating(ND) {
        let hovered = 0;
        $(document).on('mouseenter', '.star-rating-input .star-btn', function() {
            hovered = parseInt($(this).data('val'));
            $(this).closest('.star-rating-input').find('.star-btn').each(function(i) {
                $(this).toggleClass('hovered', i < hovered);
            });
        }).on('mouseleave', '.star-rating-input', function() {
            $(this).find('.star-btn').removeClass('hovered');
        }).on('click', '.star-rating-input .star-btn', function() {
            if (!NC.userId) return window.location.href = NC.loginUrl;
            const rating = parseInt($(this).data('val'));
            Novel.ajax('novel_rate', { novel_id: ND.novelId, rating }).done(res => {
                Novel.toast(res.data?.message || '⭐ امتیاز ثبت شد', res.success ? 'success' : 'error');
                if (res.success) {
                    $('.star-rating-input .star-btn').each(function(i) {
                        $(this).toggleClass('active', i < rating);
                    });
                    $('#novel-rating-display').text(Novel.toPersian(res.data.avg));
                }
            });
        });
    },

    initChapterBuy(ND) {
        $(document).on('click', '.chapter-list-item.vip-locked', function() {
            const chId    = $(this).data('chapter');
            const price   = $(this).data('price') || 0;
            const balance = $(this).data('balance') || ND.userBalance || 0;
            $('#modal-buy-chapter').removeAttr('hidden');
            $('#buy-chapter-id').val(chId);
            $('#buy-chapter-price').text(Novel.toPersian(price));
            $('#user-coin-balance').text(Novel.toPersian(balance));
            $('#btn-confirm-buy').toggle(NC.userId && balance >= price);
            $('#buy-login-link').toggle(!NC.userId);
        });

        $(document).on('click', '#btn-confirm-buy', function() {
            const chId = $('#buy-chapter-id').val();
            $(this).prop('disabled', true).text('⏳');
            Novel.ajax('novel_buy_chapter', { chapter_id: chId }).done(res => {
                Novel.toast(res.data?.message, res.success ? 'success' : 'error');
                if (res.success) {
                    $('#modal-buy-chapter').attr('hidden', true);
                    window.location.href = res.data.url || '';
                }
            }).always(() => $(this).prop('disabled', false).text('💰 تأیید خرید'));
        });

        $(document).on('click', '#modal-buy-chapter .modal-backdrop, #btn-cancel-buy', () => {
            $('#modal-buy-chapter').attr('hidden', true);
        });
    },
};

// ══════════════════════════════════════════════════════════════════════════════
// ████████  خواننده (reader)  ████████████████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

const Reader = {
    settingsOpen: false,
    ttsUtterance: null,
    audioPlaying: false,

    init() {
        const RD = window.ReaderData;
        if (!RD) return;
        this.bindSettings();
        this.bindProgress(RD);
        this.bindKeyboard(RD);
        if (RD.hasAccess) {
            this.initTTS();
            this.initAmbientAudio();
            this.bindVote(RD);
        }
        this.initNavigation(RD);
    },

    bindSettings() {
        const $panel = $('#reader-settings-panel');

        $('#btn-reader-settings').on('click', (e) => {
            e.stopPropagation();
            this.settingsOpen = !this.settingsOpen;
            $panel.toggleClass('open', this.settingsOpen);
        });
        $(document).on('click', (e) => {
            if (!$(e.target).closest('#reader-settings-panel, #btn-reader-settings').length) {
                $panel.removeClass('open');
                this.settingsOpen = false;
            }
        });

        // فونت‌سایز
        const $body = $('body');
        const get   = (k, def) => parseInt(Novel.get(k) || def);
        let fontSize = get('fontSize', 17);
        let lh       = parseFloat(Novel.get('lineHeight') || '1.9');

        const applyFont = () => {
            document.documentElement.style.setProperty('--reader-font-size', fontSize + 'px');
            document.documentElement.style.setProperty('--reader-line-height', lh);
            $('#font-size-display').text(Novel.toPersian(fontSize));
        };
        applyFont();

        $('#btn-font-minus').on('click', () => { fontSize = Math.max(13, fontSize - 1); applyFont(); Novel.store('fontSize', fontSize); });
        $('#btn-font-plus').on('click',  () => { fontSize = Math.min(26, fontSize + 1); applyFont(); Novel.store('fontSize', fontSize); });

        // فونت فامیلی
        $(document).on('change', '#font-family-select', function() {
            document.documentElement.style.setProperty('--reader-font-family', $(this).val());
            Novel.store('fontFamily', $(this).val());
        });

        // line-height
        $(document).on('input', '#line-height-range', function() {
            lh = parseFloat($(this).val());
            applyFont(); Novel.store('lineHeight', lh);
        });

        // عرض
        $(document).on('click', '.reader-width-btn', function() {
            $('.reader-width-btn').removeClass('active');
            $(this).addClass('active');
            const w = $(this).data('width') || '680px';
            document.documentElement.style.setProperty('--reader-width', w);
            Novel.store('readerWidth', w);
        });

        // تم
        $(document).on('click', '.reader-theme-btn', function() {
            $('.reader-theme-btn').removeClass('active');
            $(this).addClass('active');
            const theme = $(this).data('theme') || 'light';
            $('html').attr('data-theme', theme);
            Novel.store('readerTheme', theme);
        });

        // بارگذاری تنظیمات ذخیره‌شده
        const savedFont  = Novel.get('fontFamily');
        const savedWidth = Novel.get('readerWidth');
        const savedTheme = Novel.get('readerTheme');
        if (savedFont)  { document.documentElement.style.setProperty('--reader-font-family', savedFont); $(`#font-family-select option[value="${savedFont}"]`).prop('selected', true); }
        if (savedWidth) { document.documentElement.style.setProperty('--reader-width', savedWidth); $(`.reader-width-btn[data-width="${savedWidth}"]`).addClass('active'); }
        if (savedTheme) { $('html').attr('data-theme', savedTheme); $(`.reader-theme-btn[data-theme="${savedTheme}"]`).addClass('active'); }
    },

    bindProgress(RD) {
        const saved = Novel.get(`progress_${RD.chapterId}`) || 0;
        $('.reading-progress-bar, #page-progress').css('width', saved + '%');

        $(window).on('scroll.reader', Novel.debounce(() => {
            const $content = $('.chapter-content-body');
            if (!$content.length) return;
            const top     = $content.offset().top;
            const height  = $content.height();
            const scrolled = $(window).scrollTop() + $(window).height() - top;
            const pct     = Math.min(100, Math.max(0, Math.round(scrolled / height * 100)));
            $('.reading-progress-bar, #page-progress').css('width', pct + '%');
            Novel.store(`progress_${RD.chapterId}`, pct);
            if (pct > 80 && RD.userId) {
                Novel.ajax('novel_update_reading_progress', { chapter_id: RD.chapterId, progress: pct });
            }
        }, 1000));
    },

    bindKeyboard(RD) {
        $(document).on('keydown', (e) => {
            if ($(e.target).is('input,textarea,select')) return;
            if (e.key === 'ArrowRight' && RD.prevChapter) window.location.href = RD.prevChapter;
            if (e.key === 'ArrowLeft'  && RD.nextChapter) window.location.href = RD.nextChapter;
            if (e.key === 'f' || e.key === 'F') {
                e.preventDefault();
                document.documentElement.requestFullscreen?.() || document.exitFullscreen?.();
            }
        });
    },

    initTTS() {
        if (!NC.modules.tts || !('speechSynthesis' in window)) {
            $('#reader-tts-bar').remove(); return;
        }
        let speaking = false;
        let paused   = false;
        const getContent = () => $('.chapter-content-body').text();

        $('#btn-tts-toggle, #btn-tts').on('click', () => {
            $('#reader-tts-bar').slideToggle(200);
        });

        $('#btn-tts-play').on('click', () => {
            if (paused && speechSynthesis.paused) {
                speechSynthesis.resume();
                paused = false;
                $('#btn-tts-play').text('⏸ مکث');
                return;
            }
            if (speaking) {
                speechSynthesis.pause();
                paused = true;
                $('#btn-tts-play').text('▶ ادامه');
                return;
            }
            this.ttsUtterance = new SpeechSynthesisUtterance(getContent());
            this.ttsUtterance.lang = 'fa-IR';
            this.ttsUtterance.rate = parseFloat($('#tts-rate').val()) || 1;
            this.ttsUtterance.onstart = () => { speaking = true; $('#btn-tts-play').text('⏸ مکث'); };
            this.ttsUtterance.onend   = () => { speaking = paused = false; $('#btn-tts-play').text('▶ پخش'); };
            speechSynthesis.speak(this.ttsUtterance);
        });

        $('#btn-tts-stop').on('click', () => {
            speechSynthesis.cancel(); speaking = paused = false;
            $('#btn-tts-play').text('▶ پخش');
        });

        $('#tts-rate').on('change', function() {
            if (this.ttsUtterance) this.ttsUtterance.rate = parseFloat($(this).val());
        });
    },

    initAmbientAudio() {
        if (!NC.modules.audio) return;
        const $audio = $('#ambient-audio-player');
        if (!$audio.length) return;

        $('#btn-ambient-play').on('click', () => {
            const audio = $audio[0];
            if (audio.paused) { audio.play(); this.audioPlaying = true; $('#btn-ambient-play').text('⏸'); }
            else              { audio.pause(); this.audioPlaying = false; $('#btn-ambient-play').text('▶'); }
        });

        $audio.on('volumechange', function() {
            $('#ambient-volume-display').text(Novel.toPersian(Math.round(this.volume*100)) + '%');
        });
        $('#ambient-volume').on('input', function() { $audio[0].volume = parseFloat($(this).val()); });
    },

    bindVote(RD) {
        $(document).on('click', '.btn-chapter-vote', function() {
            if (!NC.userId) return window.location.href = NC.loginUrl;
            const vote = $(this).data('vote');
            Novel.ajax('novel_vote_chapter', { chapter_id: RD.chapterId, vote }).done(res => {
                if (!res.success) return Novel.toast(res.data?.message, 'error');
                $('.btn-chapter-vote[data-vote="up"]').toggleClass('voted', res.data.user_vote==='up')
                    .find('.vote-count').text(Novel.toPersian(res.data.up));
                $('.btn-chapter-vote[data-vote="down"]').toggleClass('voted', res.data.user_vote==='down')
                    .find('.vote-count').text(Novel.toPersian(res.data.down));
            });
        });
    },

    initNavigation(RD) {
        // ناوبار پایینی موبایل
        $('#reader-bottom-prev').on('click', () => { if (RD.prevChapter) window.location.href = RD.prevChapter; });
        $('#reader-bottom-next').on('click', () => { if (RD.nextChapter) window.location.href = RD.nextChapter; });
        $('#reader-bottom-settings').on('click', () => {
            this.settingsOpen = !this.settingsOpen;
            $('#reader-settings-panel').toggleClass('open', this.settingsOpen);
        });
    },
};

// ══════════════════════════════════════════════════════════════════════════════
// ████████  احراز هویت  ███████████████████████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

const Auth = {
    init() {
        const AD = window.AuthData;
        if (!AD) return;

        // ورود
        $('#form-login').on('submit', function(e) {
            e.preventDefault();
            const $btn = $(this).find('#btn-login').prop('disabled', true);
            $btn.find('.btn-text').hide();
            $btn.find('.btn-loading').show();
            const data = {};
            $(this).serializeArray().forEach(f => { data[f.name] = f.value; });
            Novel.ajax('novel_login', data).done(res => {
                if (!res.success) return Auth.showError(res.data?.message || 'خطا در ورود');
                Auth.showMessage(AD.strings.loginSuccess, 'success');
                setTimeout(() => window.location.href = res.data?.redirect || AD.dashboardUrl, 1000);
            }).always(() => {
                $btn.prop('disabled', false).find('.btn-text').show();
                $btn.find('.btn-loading').hide();
            });
        });

        // ثبت‌نام
        $('#form-register').on('submit', function(e) {
            e.preventDefault();
            if (!Auth.validateRegister()) return;
            const $btn = $(this).find('#btn-register').prop('disabled', true);
            const data = {};
            $(this).serializeArray().forEach(f => { data[f.name] = f.value; });
            Novel.ajax('novel_register', data).done(res => {
                if (!res.success) return Auth.showError(res.data?.message || 'خطا');
                Auth.showMessage(AD.strings.registerSuccess, 'success');
                if (res.data?.user_id) {
                    $('#form-register').hide();
                    $('#avatar-picker').removeAttr('hidden');
                    $('#avatar-picker input[name="user_id"]')?.val(res.data.user_id);
                }
            }).always(() => $btn.prop('disabled', false));
        });

        // ارسال فراموشی
        $('#form-forgot').on('submit', function(e) {
            e.preventDefault();
            const data = {};
            $(this).serializeArray().forEach(f => { data[f.name] = f.value; });
            Novel.ajax('novel_forgot_password', data).done(res => {
                Auth.showMessage(res.data?.message || AD.strings.forgotSuccess, res.success ? 'success' : 'error');
            });
        });

        // بازنشانی رمز
        $('#form-reset').on('submit', function(e) {
            e.preventDefault();
            const data = {};
            $(this).serializeArray().forEach(f => { data[f.name] = f.value; });
            if (data.new_password !== data.confirm_password) return Auth.showError('رمزها یکسان نیستند.');
            Novel.ajax('novel_reset_password', data).done(res => {
                Auth.showMessage(res.data?.message, res.success ? 'success' : 'error');
                if (res.success) setTimeout(() => window.location.href = res.data?.redirect || location.pathname, 1500);
            });
        });

        // سنجش قدرت رمز عبور
        $(document).on('input', '#reg-pass', function() {
            const val   = $(this).val();
            const score = Auth.passwordStrength(val);
            const labels = ['', AD.strings.weakPass, AD.strings.mediumPass, AD.strings.strongPass];
            const classes= ['', 'weak', 'medium', 'strong'];
            const pct    = [0, 33, 66, 100][score];
            $('#strength-fill').css('width', pct + '%').attr('class', 'strength-fill ' + (classes[score]||''));
            $('#strength-label').text(labels[score] || '');
        });

        // بررسی یکسانی رمز
        $(document).on('blur', '#reg-pass2', function() {
            const match = $(this).val() === $('#reg-pass').val();
            $(this).closest('.form-group').toggleClass('error', !match);
            $('#err-pass2').text(match ? '' : AD.strings.passMismatch);
        });

        // بررسی نام کاربری
        const checkName = Novel.debounce(function(name) {
            if (name.length < 3) return;
            Novel.ajax('novel_check_username', { name }).done(res => {
                const available = res.data?.available;
                $('#name-check-indicator').text(available ? AD.strings.nameAvailable : AD.strings.nameTaken)
                    .toggleClass('available', available).toggleClass('taken', !available);
            });
        }, 600);
        $(document).on('input', '#reg-name', function() { checkName($(this).val()); });

        // نمایش/مخفی رمز
        $(document).on('click', '.btn-toggle-pass', function() {
            const $inp = $(this).siblings('input');
            const type = $inp.attr('type') === 'password' ? 'text' : 'password';
            $inp.attr('type', type);
            $(this).text(type === 'password' ? '👁' : '🙈');
        });

        // انتخاب آواتار
        $(document).on('click', '.avatar-btn, .avatar-opt', function() {
            $(this).closest('.avatar-grid, .avatar-grid-small').find('.avatar-btn, .avatar-opt').removeClass('active');
            $(this).addClass('active');
        });
        $('#btn-save-avatar').on('click', function() {
            const id = $('.avatar-btn.active').data('id') || 1;
            Novel.ajax('novel_save_avatar', { avatar_id: id }).done(res => {
                if (res.success) window.location.href = AD.dashboardUrl;
            });
        });
    },

    validateRegister() {
        let ok = true;
        const name  = $('#reg-name').val().trim();
        const email = $('#reg-email').val().trim();
        const pass  = $('#reg-pass').val();
        const pass2 = $('#reg-pass2').val();
        const terms = $('#agree-terms').is(':checked');
        if (name.length < 3 || name.length > 20) { $('#err-name').text('نام ۳ تا ۲۰ کاراکتر باشد'); ok = false; }
        else $('#err-name').text('');
        if (!email.match(/^[^\s@]+@[^\s@]+\.[^\s@]+$/)) { $('#err-email').text('ایمیل نامعتبر'); ok = false; }
        else $('#err-email').text('');
        if (pass.length < 8) { $('#err-reg-pass').text('حداقل ۸ کاراکتر'); ok = false; }
        else $('#err-reg-pass').text('');
        if (pass !== pass2) { $('#err-pass2').text(window.AuthData?.strings?.passMismatch || 'رمزها یکسان نیستند'); ok = false; }
        else $('#err-pass2').text('');
        if (!terms) { $('#err-terms').text('قوانین را تأیید کنید'); ok = false; }
        else $('#err-terms').text('');
        return ok;
    },

    passwordStrength(pass) {
        if (pass.length < 6) return 1;
        let score = 1;
        if (/[A-Z]/.test(pass) || /[a-z]/.test(pass)) score++;
        if (/[0-9]/.test(pass)) score++;
        if (/[^A-Za-z0-9]/.test(pass)) score++;
        if (pass.length >= 12) score++;
        if (score <= 2) return 1;
        if (score <= 4) return 2;
        return 3;
    },

    showMessage(msg, type = 'success') {
        $('#auth-message').removeClass('hidden alert-success alert-error alert-info')
            .addClass(`alert alert-${type}`).text(msg);
    },
    showError(msg) { this.showMessage(msg, 'error'); },
};

// ══════════════════════════════════════════════════════════════════════════════
// ████████  داشبورد  ██████████████████████████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

const Dashboard = {
    init() {
        const DD = window.DashData;
        if (!DD) return;

        // تب‌ها
        $(document).on('click', '.dash-nav-item', function(e) {
            const tab = $(this).data('tab');
            if ($(this).is('a')) {
                e.preventDefault();
                window.history.pushState({}, '', '?tab=' + tab);
            }
            $(this).addClass('active').siblings().removeClass('active');
            Dashboard.loadTab(tab);
        });

        // بارگذاری تب فعال
        Dashboard.loadTab(DD.tab);

        // تغییر آواتار
        $('#btn-change-avatar').on('click', () => {
            $('#avatar-picker-inline').slideToggle(200);
        });
        $(document).on('click', '.avatar-opt', function() {
            const id = $(this).data('id');
            $(this).closest('.avatar-grid-small').find('.avatar-opt').removeClass('active');
            $(this).addClass('active');
            Novel.ajax('novel_save_avatar', { avatar_id: id }).done(res => {
                if (res.success) {
                    $('#current-avatar').attr('src', res.data?.url || '');
                    Novel.toast('✅ آواتار تغییر کرد');
                    $('#avatar-picker-inline').slideUp(200);
                }
            });
        });

        // پروفایل
        $(document).on('submit', '#form-profile, #form-privacy, #form-notif-prefs', function(e) {
            e.preventDefault();
            const data = {};
            $(this).serializeArray().forEach(f => {
                if (f.name.includes('[')) {
                    const m = f.name.match(/^([^\[]+)\[([^\]]+)\]$/);
                    if (m) { data[m[1]] = data[m[1]] || {}; data[m[1]][m[2]] = f.value; }
                } else {
                    data[f.name] = f.value;
                }
            });
            Novel.ajax('novel_save_profile', data).done(res => {
                Novel.toast(res.data?.message || NC.strings.saved, res.success ? 'success' : 'error');
            });
        });

        // تغییر رمز
        $('#btn-change-password').on('click', () => $('#change-password-form').slideToggle(200));
        $(document).on('submit', '#form-change-pass', function(e) {
            e.preventDefault();
            const data = {};
            $(this).serializeArray().forEach(f => { data[f.name] = f.value; });
            Novel.ajax('novel_change_password', data).done(res => {
                Novel.toast(res.data?.message, res.success ? 'success' : 'error');
                if (res.success && res.data?.logout) setTimeout(() => window.location.href = NC.loginUrl, 1500);
            });
        });

        // حذف حساب
        $('#btn-delete-account').on('click', () => $('#modal-delete-account').removeAttr('hidden'));
        $(document).on('submit', '#form-delete-account', function(e) {
            e.preventDefault();
            if (!Novel.confirm('حساب شما برای همیشه حذف می‌شود. مطمئنید؟')) return;
            const data = {};
            $(this).serializeArray().forEach(f => { data[f.name] = f.value; });
            Novel.ajax('novel_delete_account', data).done(res => {
                Novel.toast(res.data?.message, res.success ? 'success' : 'error');
                if (res.success) setTimeout(() => window.location.href = NC.homeUrl, 1500);
            });
        });

        // نویسنده: مودال رمان جدید
        $('#btn-new-novel, #btn-new-novel-2').on('click', () => $('#modal-new-novel').removeAttr('hidden'));
        $(document).on('click', '.btn-add-chapter', function() {
            $('#new-chapter-novel-id').val($(this).data('novel'));
            $('#modal-new-chapter').removeAttr('hidden');
        });
        $('#btn-request-payout').on('click', () => $('#modal-payout').removeAttr('hidden'));

        // ارسال رمان جدید
        $(document).on('submit', '#form-new-novel', function(e) {
            e.preventDefault();
            const data = {};
            $(this).serializeArray().forEach(f => { data[f.name] = f.value; });
            data['genres[]'] = [];
            $(this).find('input[name="genres[]"]:checked').each(function() { data['genres[]'].push($(this).val()); });
            Novel.ajax('novel_create_novel', data).done(res => {
                Novel.toast(res.data?.message, res.success ? 'success' : 'error');
                if (res.success) window.location.href = res.data?.edit_url || location.href;
            });
        });

        // ارسال فصل جدید
        $(document).on('submit', '#form-new-chapter', function(e) {
            e.preventDefault();
            const data = {};
            $(this).serializeArray().forEach(f => { data[f.name] = f.value; });
            Novel.ajax('novel_create_chapter', data).done(res => {
                Novel.toast(res.data?.message, res.success ? 'success' : 'error');
                if (res.success) location.reload();
            });
        });

        // VIP toggle
        $(document).on('change', '#chk-vip', function() {
            $('#vip-price-group').attr('hidden', !$(this).is(':checked'));
        });

        // شمارنده کلمات فصل
        $(document).on('input', '.chapter-editor', function() {
            const words = $(this).val().trim().split(/\s+/).filter(Boolean).length;
            const time  = Math.max(1, Math.ceil(words / 200));
            $('#word-count').text(Novel.toPersian(words));
            $('#read-time').text(Novel.toPersian(time));
        });

        // شمارنده کاراکتر بیوگرافی
        $(document).on('input', 'textarea[name="bio"]', function() {
            $('#bio-count').text(Novel.toPersian($(this).val().length));
        });

        // درخواست برداشت
        $(document).on('submit', '#form-payout', function(e) {
            e.preventDefault();
            const data = {};
            $(this).serializeArray().forEach(f => { data[f.name] = f.value; });
            Novel.ajax('novel_request_payout', data).done(res => {
                Novel.toast(res.data?.message, res.success ? 'success' : 'error');
                if (res.success) $('#modal-payout').attr('hidden', true);
            });
        });

        // درخواست نویسندگی
        $(document).on('submit', '#form-become-author', function(e) {
            e.preventDefault();
            const data = {};
            $(this).serializeArray().forEach(f => { data[f.name] = f.value; });
            Novel.ajax('novel_apply_author', data).done(res => {
                Novel.toast(res.data?.message, res.success ? 'success' : 'error');
                if (res.success) location.reload();
            });
        });
    },

    loadTab(tab) {
        if (tab === 'library') this.loadLibrary();
        if (tab === 'history') this.loadHistory();
        if (tab === 'wallet')  this.loadTransactions();
        if (tab === 'notifications') this.loadNotifications();
        if (tab === 'achievements')  this.loadAchievements();
    },

    loadLibrary(status = '', page = 1) {
        const $grid = $('#library-grid');
        if (page === 1) $grid.html('<div class="loading-spinner">⏳</div>');
        Novel.ajax('novel_get_library', { status, page, per_page: 12 }).done(res => {
            if (!res.success) return $grid.html('<p>خطا</p>');
            const d = res.data;
            if (!d.items.length && page === 1) {
                $grid.html('<div class="empty-state"><div class="empty-icon">📚</div><p>کتابخانه خالی است.</p></div>');
                return;
            }
            const html = d.items.map(n => `
                <div class="library-card" data-id="${n.id}">
                    <a href="${n.url}">
                        ${n.cover ? `<img src="${n.cover}" alt="${n.title}" loading="lazy">` : `<div class="thumb-placeholder">${n.title[0]}</div>`}
                        <div class="lc-info">
                            <div class="lc-title">${n.title}</div>
                            <div class="lc-progress-bar"><div style="width:${n.progress||0}%"></div></div>
                            <div class="lc-meta">${n.chapters_read||0}/${n.total_chapters} فصل · ${n.status_label||''}</div>
                        </div>
                    </a>
                    <button class="btn-remove-library" data-id="${n.id}" title="حذف از کتابخانه">✕</button>
                </div>`).join('');
            page === 1 ? $grid.html(html) : $grid.append(html);
            if (d.has_more) {
                $('#library-load-more').removeAttr('hidden');
                $('#btn-load-more-library').off('click').on('click', () => this.loadLibrary(status, page + 1));
            } else {
                $('#library-load-more').attr('hidden', true);
            }
        });

        // فیلتر وضعیت
        $('.filter-tab').off('click').on('click', function() {
            $(this).addClass('active').siblings().removeClass('active');
            Dashboard.loadLibrary($(this).data('status') || '', 1);
        });

        // حذف از کتابخانه
        $(document).off('click.lib').on('click.lib', '.btn-remove-library', function() {
            const id = $(this).data('id');
            Novel.ajax('novel_remove_from_library', { novel_id: id }).done(res => {
                if (res.success) $(`[data-id="${id}"]`).closest('.library-card').fadeOut(300, function() { $(this).remove(); });
            });
        });
    },

    clearHistory() {
        Novel.ajax('novel_clear_history').done(res => {
            Novel.toast(res.data?.message, res.success ? 'success' : 'error');
            if (res.success) $('#history-list').html('<div class="empty-state">📭 تاریخچه خالی شد.</div>');
        });
    },

    loadHistory(page = 1) {
        const $list = $('#history-list');
        Novel.ajax('novel_get_history', { page, per_page: 20 }).done(res => {
            if (!res.success) return;
            const d = res.data;
            if (!d.items.length && page === 1) {
                $list.html('<div class="empty-state"><p>📭 تاریخچه‌ای ندارید.</p></div>'); return;
            }
            const html = d.items.map(item => `
                <a href="${item.chapter_url}" class="history-item">
                    ${item.cover ? `<img src="${item.cover}" alt="" width="44" height="60">` : `<div class="cover-placeholder sm">${(item.novel_title||'')[0]}</div>`}
                    <div class="hi-info">
                        <div class="hi-novel">${item.novel_title}</div>
                        <div class="hi-chapter">فصل ${Novel.toPersian(item.chapter_num)}</div>
                        <div class="hi-progress-bar"><div style="width:${item.progress||0}%"></div></div>
                    </div>
                    <div class="hi-time">${item.time_ago}</div>
                </a>`).join('');
            page === 1 ? $list.html(html) : $list.append(html);
        });
    },

    loadTransactions() {
        Novel.ajax('novel_get_transactions', { per_page: 20 }).done(res => {
            if (!res.success) return;
            const html = res.data.map(t => `
                <div class="transaction-item">
                    <div class="tr-icon">${parseInt(t.amount) > 0 ? '🟢' : '🔴'}</div>
                    <div class="tr-desc">${t.description}</div>
                    <div class="tr-amount ${parseInt(t.amount) > 0 ? 'positive' : 'negative'}">
                        ${parseInt(t.amount) > 0 ? '+' : ''}${Novel.toPersian(t.amount)} سکه
                    </div>
                    <div class="tr-time">${t.time_ago}</div>
                </div>`).join('') || '<p class="text-muted">تراکنشی ندارید.</p>';
            $('#transactions-list').html(html);
        });

        // خرید سکه
        $(document).on('click', '.btn-buy-coins', function() {
            const pkg = $(this).data('package');
            window.location.href = (NC.shopUrl || '/shop') + '?package=' + pkg;
        });
    },

    loadNotifications() {
        Novel.ajax('novel_get_notifications', { limit: 30 }).done(res => {
            if (!res.success) return;
            const html = res.data.items.map(n => `
                <a href="${n.link || '#'}" class="notif-item ${n.is_read ? '' : 'unread'}">
                    <div class="ni-icon">${n.icon || '🔔'}</div>
                    <div class="ni-content">
                        <div class="ni-title">${n.title}</div>
                        ${n.message ? `<div class="ni-msg">${n.message}</div>` : ''}
                        <div class="ni-time">${n.time}</div>
                    </div>
                </a>`).join('') || '<div class="empty-state">📭 اعلانی ندارید.</div>';
            $('#notifications-list').html(html);
        });
    },

    loadAchievements() {
        Novel.ajax('novel_get_achievements').done(res => {
            if (!res.success) return;
            const html = res.data.map(a => `
                <div class="achievement-card ${a.earned ? 'earned' : 'locked'}">
                    <div class="ach-icon">${a.icon}</div>
                    <div class="ach-title">${a.title}</div>
                    <div class="ach-desc">${a.description}</div>
                    ${a.earned ? `<div class="ach-date">${a.earned_at}</div>` : ''}
                    ${a.coins_reward ? `<div class="ach-reward">🪙 ${Novel.toPersian(a.coins_reward)}</div>` : ''}
                    <div class="ach-progress-bar"><div style="width:${a.progress||0}%"></div></div>
                </div>`).join('') || '<p>دستاوردی یافت نشد.</p>';
            $('#achievements-grid').html(html);
        });
    },
};

// ══════════════════════════════════════════════════════════════════════════════
// ████████  پیش‌بینی‌ها  ██████████████████████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

$(document).on('submit', '.prediction-form', function(e) {
    e.preventDefault();
    if (!NC.userId) return window.location.href = NC.loginUrl;
    const data = {};
    $(this).serializeArray().forEach(f => { data[f.name] = f.value; });
    Novel.ajax('novel_submit_prediction', data).done(res => {
        Novel.toast(res.data?.message, res.success ? 'success' : 'error');
        if (res.success) location.reload();
    });
});

$(document).on('click', '.btn-vote-prediction', function() {
    if (!NC.userId) return window.location.href = NC.loginUrl;
    const id = $(this).data('id');
    Novel.ajax('novel_vote_prediction', { prediction_id: id }).done(res => {
        if (!res.success) return Novel.toast(res.data?.message, 'error');
        $(this).toggleClass('voted', res.data.voted)
            .find('.vote-count').text(Novel.toPersian(res.data.count));
    });
});

// ══════════════════════════════════════════════════════════════════════════════
// ████████  راه‌اندازی اصلی  ██████████████████████████████████████████████████
// ══════════════════════════════════════════════════════════════════════════════

$(document).ready(function() {

    // ماژول‌های اصلی
    DarkMode.init();
    Header.init();
    Report.init();
    Library.init();
    Follow.init();
    Share.init();

    // صفحات خاص
    if (window.HomeData)  HomePage.init();
    if (window.NovelData) SingleNovel.init();
    if (window.ReaderData) Reader.init();
    if (window.AuthData)  Auth.init();
    if (window.DashData)  Dashboard.init();

    // toast از query string
    const params = new URLSearchParams(location.search);
    if (params.get('email_verified') === '1')  Novel.toast('✅ ایمیل تأیید شد!', 'success', 5000);
    if (params.get('payment') === 'success')   Novel.toast('✅ پرداخت موفق!', 'success', 5000);
    if (params.get('payment') === 'failed')    Novel.toast('❌ پرداخت ناموفق', 'error', 5000);
    if (params.get('verify') === 'invalid')    Novel.toast('❌ لینک تأیید نامعتبر است', 'error', 5000);
    if (params.get('verify') === 'expired')    Novel.toast('⚠️ لینک تأیید منقضی شده', 'warning', 5000);

    // بستن مودال‌ها با کلیک backdrop
    $(document).on('click', '.modal-backdrop', function() {
        $(this).closest('.modal[role=dialog]').attr('hidden', true);
    });

    // بستن dropdown ها با کلیک بیرون
    $(document).on('click', function(e) {
        if (!$(e.target).closest('.user-menu').length) $('.user-menu').removeClass('open');
        if (!$(e.target).closest('.notifications-wrap').length) $('.notifications-wrap').removeClass('open');
    });

});

// expose
window.Novel    = Novel;
window.NovelDash = Dashboard;
window.NovelShare = Share;

})(jQuery);
