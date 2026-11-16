<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title>Đăng nhập quản trị · Dean1665</title>
    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css','resources/js/app.js']); ?>
</head>
<body class="auth-body">
<main class="auth-shell">
    <section class="auth-intro" aria-label="Giới thiệu hệ thống quản trị">
        <a class="auth-brand" href="<?php echo e(route('home')); ?>"><span class="auth-brand-mark"><i class="fa-solid fa-d"></i></span><span><b>DEAN1665</b><small>Hệ thống quản trị nội dung</small></span></a>
        <div class="auth-intro-copy">
            <p class="auth-kicker">CỔNG QUẢN TRỊ DEAN1665</p>
            <h1>Quản lý tập trung,<br>vận hành hiệu quả.</h1><p>Quản lý nội dung, hồ sơ dự án và dữ liệu cuộc thi trên một nền tảng an toàn, thống nhất.</p>
        </div>
        <div class="auth-intro-footer"><span></span><span></span><small>© <?php echo e(date('Y')); ?> Dean1665</small></div><div class="auth-rings" aria-hidden="true"></div>
    </section>
    <section class="auth-form-side"><div class="auth-form-wrap">
        <div class="auth-mobile-brand"><span class="auth-brand-mark"><i class="fa-solid fa-d"></i></span><b>DEAN1665</b></div>
        <span class="auth-form-icon"><i class="fa-solid fa-lock"></i></span><h2>Chào mừng trở lại</h2><p>Đăng nhập bằng tài khoản quản trị được cấp.</p>
        <?php if($errors->any()): ?><div class="auth-error" role="alert"><i class="fa-solid fa-circle-exclamation"></i><span><?php echo e($errors->first()); ?></span></div><?php endif; ?>
        <form class="auth-form" method="post" action="<?php echo e(route('login')); ?>"><?php echo csrf_field(); ?>
            <label for="email">Email đăng nhập</label><div class="auth-input <?php echo e($errors->has('email') ? 'has-error' : ''); ?>"><i class="fa-regular fa-envelope"></i><input id="email" type="email" name="email" value="<?php echo e(old('email')); ?>" placeholder="admin@dean1665.vn" required autofocus autocomplete="username"></div>
            <label for="password">Mật khẩu</label><div class="auth-input"><i class="fa-solid fa-lock"></i><input id="password" type="password" name="password" placeholder="Nhập mật khẩu" required autocomplete="current-password"><button type="button" class="auth-password-toggle" aria-label="Hiện mật khẩu" data-password-toggle><i class="fa-regular fa-eye"></i></button></div>
            <label class="auth-remember"><input type="checkbox" name="remember" value="1"><span>Ghi nhớ đăng nhập</span></label>
            <button class="auth-submit" type="submit"><span>Đăng nhập</span><i class="fa-solid fa-arrow-right-to-bracket"></i></button>
        </form>
        <div class="auth-help"><i class="fa-solid fa-shield-halved"></i><span>Chỉ dành cho người dùng được cấp quyền.<br>Liên hệ quản trị viên nếu bạn cần hỗ trợ.</span></div>
        <a class="auth-back" href="<?php echo e(route('home')); ?>"><i class="fa-solid fa-arrow-left"></i> Quay lại trang chủ</a>
    </div></section>
</main>
<script>document.querySelector('[data-password-toggle]')?.addEventListener('click',function(){const input=document.getElementById('password'),visible=input.type==='text';input.type=visible?'password':'text';this.setAttribute('aria-label',visible?'Hiện mật khẩu':'Ẩn mật khẩu');this.querySelector('i').className=visible?'fa-regular fa-eye':'fa-regular fa-eye-slash'});</script>
</body></html>
<?php /**PATH C:\xampp\htdocs\dean1665\resources\views/auth/login.blade.php ENDPATH**/ ?>