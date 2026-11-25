<?php
    $pageKey = request()->routeIs('news.*') ? 'news' : (request()->routeIs('contact') ? 'contact' : 'home');
    $defaultTitle = trim($__env->yieldContent('title')) ?: ($siteSettings['site.name'] ?? 'Dean1665');
    $seoTitle = filled($siteSettings["seo.$pageKey.title"] ?? null) ? $siteSettings["seo.$pageKey.title"] : $defaultTitle;
    $seoDescription = filled($siteSettings["seo.$pageKey.description"] ?? null) ? $siteSettings["seo.$pageKey.description"] : 'Dean1665.';
    $seoImage = $siteSettings["seo.$pageKey.image_url"] ?? asset('images/brand/thanhdat-logo.png');
    if (isset($post) && request()->routeIs('news.show')) { $seoTitle=$post->title; $seoDescription=$post->excerpt ?: $seoDescription; $seoImage=$post->featuredImage?->url ?: $seoImage; }
    $menuEnabled = fn ($key) => ($siteSettings["menu.$key.enabled"] ?? '1') === '1';
    $menuLabel = fn ($key, $default) => filled($siteSettings["menu.$key.label"] ?? null) ? $siteSettings["menu.$key.label"] : $default;
?>
<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="description" content="<?php echo e($seoDescription); ?>"><meta property="og:title" content="<?php echo e($seoTitle); ?>"><meta property="og:description" content="<?php echo e($seoDescription); ?>"><meta property="og:image" content="<?php echo e($seoImage); ?>"><title><?php echo e($seoTitle); ?></title><?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css','resources/js/app.js']); ?><?php echo $__env->yieldPushContent('styles'); ?></head><body id="top">
<header class="store-header reference-header">
    <img class="header-pattern" src="<?php echo e(asset('images/brand/header-pattern.png')); ?>" alt="" aria-hidden="true">
    <div class="header-brand-row container">
        <a class="header-logo-position header-logo-left" href="<?php echo e(route('home')); ?>"><?php if(filled($siteSettings['header.left_logo_url']??null)): ?><img src="<?php echo e($siteSettings['header.left_logo_url']); ?>" alt="Logo trái"><?php endif; ?></a>
        <div class="header-logo-position header-logo-right"><?php if(filled($siteSettings['header.right_logo_url']??null)): ?><img src="<?php echo e($siteSettings['header.right_logo_url']); ?>" alt="Logo phải"><?php endif; ?></div>
    </div>
    <nav class="store-nav header-menu"><div class="container">
        <button class="menu-toggle" aria-label="Mở menu"><i class="fa-solid fa-bars"></i></button>
        <div class="nav-links">
            <a class="home-icon <?php echo e(request()->routeIs('home')?'active':''); ?>" href="<?php echo e(route('home')); ?>" aria-label="Trang chủ"><i class="fa-solid fa-house"></i></a>
            <?php if($menuEnabled('home')): ?><a class="<?php echo e(request()->routeIs('home')?'active':''); ?>" href="<?php echo e(route('home')); ?>"><?php echo e($menuLabel('home','Trang chủ')); ?></a><?php endif; ?>
            <a class="<?php echo e(request()->routeIs('about')?'active':''); ?>" href="<?php echo e(route('about')); ?>">Giới thiệu</a>
            <a class="<?php echo e(request()->routeIs('honors')?'active':''); ?>" href="<?php echo e(route('honors')); ?>">Vinh danh</a>
            <?php if($menuEnabled('news')): ?><a class="<?php echo e(request()->routeIs('news.*')?'active':''); ?>" href="<?php echo e(route('news.index')); ?>"><?php echo e($menuLabel('news','Tin tức')); ?></a><?php endif; ?>
            <?php if($menuEnabled('contact')): ?><a class="<?php echo e(request()->routeIs('contact')?'active':''); ?>" href="<?php echo e(route('contact')); ?>"><?php echo e($menuLabel('contact','Liên hệ')); ?></a><?php endif; ?>
            <a href="<?php echo e(route('policy')); ?>">Chính sách</a><a href="<?php echo e(route('login')); ?>">Tài khoản</a>
        </div>
    </div></nav>
</header>
<main><?php echo $__env->yieldContent('content'); ?></main>
<footer class="official-footer">
    <img class="official-footer-pattern" src="<?php echo e(asset('images/brand/header-pattern.png')); ?>" alt="" aria-hidden="true">
    <div class="container official-footer-grid">
        <section class="official-footer-unit">
            <?php if(filled($siteSettings['header.left_logo_url']??null)): ?><img class="official-footer-main-logo" src="<?php echo e($siteSettings['header.left_logo_url']); ?>" alt="Logo đơn vị"><?php endif; ?>
            <p>Trang thông tin giới thiệu, chia sẻ kiến thức và kết nối những giá trị tích cực hướng đến cộng đồng.</p>
            <?php if(filled($siteSettings['header.right_logo_url']??null)): ?><div class="official-footer-sponsor"><img src="<?php echo e($siteSettings['header.right_logo_url']); ?>" alt="Logo đơn vị đồng hành"><span>Đơn vị đồng hành xây dựng và vận hành website</span></div><?php endif; ?>
        </section>
        <section class="official-footer-info">
            <h3>CỔNG THÔNG TIN CHÍNH THỨC DEAN1665</h3>
            <p>Chịu trách nhiệm nội dung và vận hành: <strong>Ban quản trị Dean1665</strong></p>
            <p>Thông tin được cập nhật nhằm phục vụ hoạt động giới thiệu, chia sẻ và kết nối cộng đồng.</p>
            <div class="official-contact-block"><h4>Thông tin liên hệ</h4><p><i class="fa-solid fa-location-dot"></i><span>NS 30, Ngõ 50, Tổ 6 Mễ Trì Thượng, Nam Từ Liêm, Hà Nội</span></p><p><i class="fa-solid fa-phone"></i><a href="tel:0938905582">0938 905 582</a></p><p><i class="fa-regular fa-envelope"></i><a href="mailto:congtytdfoods@gmail.com">congtytdfoods@gmail.com</a></p></div>
        </section>
        <section class="official-footer-connect">
            <h3>Kết nối cùng Dean1665</h3>
            <div class="official-footer-links"><a href="<?php echo e(route('about')); ?>">Giới thiệu</a><a href="<?php echo e(route('news.index')); ?>">Tin tức &amp; Sự kiện</a><a href="<?php echo e(route('policy')); ?>">Chính sách</a><a href="<?php echo e(route('contact')); ?>">Liên hệ</a></div>
            <h4>Theo dõi chúng tôi</h4><div class="official-socials"><a href="#" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a><a href="#" aria-label="YouTube"><i class="fa-brands fa-youtube"></i></a></div>
        </section>
    </div>
    <div class="official-footer-bottom"><div class="container"><span>© <?php echo e(date('Y')); ?> Dean1665. Mọi quyền được bảo lưu.</span><span>Website thông tin chính thức</span></div></div>
    <a class="back-to-top" href="#top" aria-label="Lên đầu trang"><i class="fa-solid fa-chevron-up"></i></a>
</footer>
</body></html>
<?php /**PATH C:\xampp\htdocs\dean1665\resources\views/layouts/app.blade.php ENDPATH**/ ?>