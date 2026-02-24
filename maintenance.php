<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>به زودی برمی‌گردیم | <?php bloginfo('name'); ?></title>
<meta name="robots" content="noindex,nofollow">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Vazir','Tahoma',sans-serif;background:linear-gradient(135deg,#0f0c29,#302b63,#24243e);min-height:100vh;display:flex;align-items:center;justify-content:center;color:#fff;text-align:center;padding:20px}
@import url('https://cdn.jsdelivr.net/gh/rastikerdar/vazir-font@v30.1.0/dist/font-face.css');
.card{background:rgba(255,255,255,.07);backdrop-filter:blur(20px);border:1px solid rgba(255,255,255,.15);border-radius:24px;padding:60px 40px;max-width:520px;width:100%;box-shadow:0 25px 60px rgba(0,0,0,.4)}
.logo{font-size:2rem;font-weight:900;background:linear-gradient(135deg,#a78bfa,#60a5fa);-webkit-background-clip:text;-webkit-text-fill-color:transparent;margin-bottom:8px}
.gear-icon{font-size:4rem;margin:20px 0;animation:spin 4s linear infinite;display:inline-block}
@keyframes spin{from{transform:rotate(0)}to{transform:rotate(360deg)}}
h1{font-size:1.8rem;font-weight:700;margin-bottom:12px}
p{color:rgba(255,255,255,.7);line-height:1.8;margin-bottom:20px}
.countdown{display:flex;gap:16px;justify-content:center;margin:28px 0}
.countdown-item{background:rgba(255,255,255,.1);border-radius:12px;padding:16px 20px;min-width:72px}
.countdown-num{font-size:2rem;font-weight:900;font-variant-numeric:tabular-nums;line-height:1}
.countdown-lbl{font-size:.72rem;color:rgba(255,255,255,.5);margin-top:4px}
.social-row{display:flex;gap:12px;justify-content:center;margin-top:20px}
.social-btn{display:inline-flex;align-items:center;gap:8px;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.2);border-radius:50px;padding:10px 20px;color:#fff;text-decoration:none;font-size:.9rem;transition:background .2s}
.social-btn:hover{background:rgba(255,255,255,.2)}
.progress-bar{height:6px;background:rgba(255,255,255,.1);border-radius:3px;overflow:hidden;margin-top:28px}
.progress-fill{height:100%;background:linear-gradient(90deg,#a78bfa,#60a5fa);border-radius:3px;transition:width 1s ease;width:0}
</style>
</head>
<body>
<div class="card">
    <?php $logo = get_option('novel_logo_url',''); ?>
    <?php if ($logo): ?>
    <img src="<?php echo esc_url($logo); ?>" alt="<?php bloginfo('name'); ?>" style="height:48px;margin-bottom:12px">
    <?php else: ?>
    <div class="logo"><?php bloginfo('name'); ?></div>
    <?php endif; ?>

    <div class="gear-icon">⚙️</div>

    <h1>در حال به‌روزرسانی هستیم</h1>

    <p><?php echo esc_html(get_option('novel_maintenance_message', 'سایت در حال بهبود است. به زودی با امکانات جدیدتر برمی‌گردیم!')); ?></p>

    <?php
    $end_time = get_option('novel_maintenance_end', '');
    if ($end_time):
        $end_ts = strtotime($end_time);
        if ($end_ts > time()):
    ?>
    <div class="countdown" id="countdown">
        <div class="countdown-item"><div class="countdown-num" id="cd-days">00</div><div class="countdown-lbl">روز</div></div>
        <div class="countdown-item"><div class="countdown-num" id="cd-hours">00</div><div class="countdown-lbl">ساعت</div></div>
        <div class="countdown-item"><div class="countdown-num" id="cd-mins">00</div><div class="countdown-lbl">دقیقه</div></div>
        <div class="countdown-item"><div class="countdown-num" id="cd-secs">00</div><div class="countdown-lbl">ثانیه</div></div>
    </div>
    <div class="progress-bar"><div class="progress-fill" id="progress-fill"></div></div>
    <script>
    (function(){
        const end = <?php echo $end_ts * 1000; ?>;
        const start = <?php echo current_time('timestamp') * 1000; ?>;
        function pad(n){return String(n).padStart(2,'0');}
        function toPersian(n){return String(n).replace(/\d/g,d=>'۰۱۲۳۴۵۶۷۸۹'[d]);}
        function update(){
            const now = Date.now();
            const diff = Math.max(0, end - now);
            const d = Math.floor(diff/86400000);
            const h = Math.floor((diff%86400000)/3600000);
            const m = Math.floor((diff%3600000)/60000);
            const s = Math.floor((diff%60000)/1000);
            document.getElementById('cd-days').textContent  = toPersian(pad(d));
            document.getElementById('cd-hours').textContent = toPersian(pad(h));
            document.getElementById('cd-mins').textContent  = toPersian(pad(m));
            document.getElementById('cd-secs').textContent  = toPersian(pad(s));
            const total = end - start;
            const elapsed = now - start;
            const pct = Math.min(100, Math.round(elapsed/total*100));
            document.getElementById('progress-fill').style.width = pct+'%';
            if(diff > 0) requestAnimationFrame(()=>setTimeout(update,1000));
        }
        update();
    })();
    </script>
    <?php endif; endif; ?>

    <!-- شبکه‌های اجتماعی -->
    <div class="social-row">
        <?php $tg = get_option('novel_social_telegram',''); if ($tg): ?>
        <a href="<?php echo esc_url($tg); ?>" class="social-btn" target="_blank" rel="noopener">📣 تلگرام</a>
        <?php endif; ?>
        <?php $ig = get_option('novel_social_instagram',''); if ($ig): ?>
        <a href="<?php echo esc_url($ig); ?>" class="social-btn" target="_blank" rel="noopener">📸 اینستاگرام</a>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
