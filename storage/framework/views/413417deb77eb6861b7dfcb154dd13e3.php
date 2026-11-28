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
    <style>
        /* Force nav-dropdown to display on all screens */
        nav.store-nav .nav-links > .nav-dropdown {
            display: flex !important;
            align-items: stretch !important;
            height: 48px !important;
            margin: 0 !important;
            padding: 0 !important;
            position: relative !important;
        }
        
        nav.store-nav .nav-links > .nav-dropdown > a {
            display: flex !important;
            align-items: center !important;
            height: 100% !important;
            padding: 0 25px !important;
            color: white !important;
            text-decoration: none !important;
            font-size: 11px !important;
            text-transform: uppercase !important;
            font-weight: 700 !important;
            transition: background 0.2s !important;
        }
        
        nav.store-nav .nav-links > .nav-dropdown > a:hover,
        nav.store-nav .nav-links > .nav-dropdown > a.active {
            background: #0b4fc9 !important;
            color: white !important;
        }
        
        /* Force overflow visible on parent containers */
        nav.store-nav,
        nav.store-nav > .container,
        nav.store-nav .nav-links {
            overflow: visible !important;
        }
        
        /* Megamenu - hidden by default, JS controls show/hide */
        nav.store-nav .nav-links > .nav-dropdown > .nav-megamenu {
            position: fixed !important;
            width: 980px !important;
            max-width: 95vw !important;
            display: none !important;
            grid-template-columns: repeat(4, 1fr) !important;
            gap: 16px !important;
            background: white !important;
            padding: 20px !important;
            box-shadow: 0 18px 45px rgba(23, 63, 43, 0.14) !important;
            border-radius: 8px !important;
            overflow: hidden !important;
            z-index: 99999 !important;
        }
        
        .megamenu-post-card {
            background: #f8f9fa !important;
            border-radius: 8px !important;
            overflow: hidden !important;
            transition: transform 0.2s, box-shadow 0.2s !important;
            display: flex !important;
            flex-direction: column !important;
        }
        
        .megamenu-post-card:hover {
            transform: translateY(-2px) !important;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1) !important;
        }
        
        .megamenu-post-image {
            width: 100% !important;
            height: 140px !important;
            overflow: hidden !important;
            background: #e9ecef !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
        }
        
        .megamenu-post-image img {
            width: 100% !important;
            height: 100% !important;
            object-fit: cover !important;
        }
        
        .megamenu-post-placeholder {
            font-size: 48px !important;
            opacity: 0.3 !important;
        }
        
        .megamenu-post-body {
            padding: 14px !important;
            display: flex !important;
            flex-direction: column !important;
            gap: 8px !important;
            flex: 1 !important;
        }
        
        .megamenu-post-title {
            margin: 0 !important;
            font-size: 14px !important;
            font-weight: 600 !important;
            line-height: 1.4 !important;
        }
        
        .megamenu-post-title a {
            color: #212529 !important;
            text-decoration: none !important;
            display: -webkit-box !important;
            -webkit-line-clamp: 2 !important;
            -webkit-box-orient: vertical !important;
            overflow: hidden !important;
        }
        
        .megamenu-post-title a:hover {
            color: #0b3d91 !important;
        }
        
        .megamenu-post-meta {
            display: flex !important;
            flex-direction: column !important;
            gap: 4px !important;
            font-size: 11px !important;
            color: #6c757d !important;
        }
        
        .megamenu-post-meta time {
            font-weight: 500 !important;
        }
        
        .megamenu-post-link {
            color: #0b3d91 !important;
            font-size: 12px !important;
            font-weight: 600 !important;
            text-decoration: none !important;
            margin-top: auto !important;
        }
        
        .megamenu-post-link:hover {
            text-decoration: underline !important;
        }
        
        .megamenu-empty {
            grid-column: 1 / -1 !important;
            text-align: center !important;
            padding: 40px 20px !important;
            color: #6c757d !important;
        }
        
        @media(max-width:1100px) {
            nav.store-nav .nav-links > .nav-dropdown > .nav-megamenu {
                grid-template-columns: repeat(2, 1fr) !important;
                width: 500px !important;
            }
        }
        
        @media(max-width:600px) {
            nav.store-nav .nav-links > .nav-dropdown > .nav-megamenu {
                grid-template-columns: 1fr !important;
                width: 320px !important;
            }
        }
    </style>
    <nav class="store-nav header-menu"><div class="container">
        <button class="menu-toggle" aria-label="Mở menu"><i class="fa-solid fa-bars"></i></button>
        <div class="nav-links">
            <a class="home-icon <?php echo e(request()->routeIs('home')?'active':''); ?>" href="<?php echo e(route('home')); ?>" aria-label="Trang chủ"><i class="fa-solid fa-house"></i></a>
            <?php if($menuEnabled('home')): ?><a class="<?php echo e(request()->routeIs('home')?'active':''); ?>" href="<?php echo e(route('home')); ?>"><?php echo e($menuLabel('home','Trang chủ')); ?></a><?php endif; ?>
            <a class="<?php echo e(request()->routeIs('about')?'active':''); ?>" href="<?php echo e(route('about')); ?>">Giới thiệu</a>
            <a class="<?php echo e(request()->routeIs('honors')?'active':''); ?>" href="<?php echo e(route('honors')); ?>">Vinh danh</a>
            <div class="nav-dropdown">
                <a class="<?php echo e(request()->routeIs('news.*')?'active':''); ?>" href="<?php echo e(route('news.index')); ?>">Tin tức</a>
                <div class="nav-megamenu">
                    <?php $__empty_1 = true; $__currentLoopData = $headerRecentPosts ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $post): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <article class="megamenu-post-card">
                            <a href="<?php echo e(route('news.show', $post->slug)); ?>" class="megamenu-post-image">
                                <?php if($post->featuredImage): ?>
                                    <img src="<?php echo e($post->featuredImage->url); ?>" alt="<?php echo e($post->title); ?>" loading="lazy">
                                <?php else: ?>
                                    <span class="megamenu-post-placeholder">📰</span>
                                <?php endif; ?>
                            </a>
                            <div class="megamenu-post-body">
                                <h3 class="megamenu-post-title">
                                    <a href="<?php echo e(route('news.show', $post->slug)); ?>"><?php echo e($post->title); ?></a>
                                </h3>
                                <div class="megamenu-post-meta">
                                    <time><?php echo e($post->published_at?->format('d/m/Y H:i')); ?></time>
                                    <span>👁 <?php echo e(number_format($post->views ?? 0)); ?> lượt xem</span>
                                </div>
                                <a href="<?php echo e(route('news.show', $post->slug)); ?>" class="megamenu-post-link">Xem chi tiết →</a>
                            </div>
                        </article>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <div class="megamenu-empty">
                            <p>Chưa có bài viết mới</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <a class="<?php echo e(request()->routeIs('gallery')?'active':''); ?>" href="<?php echo e(route('gallery')); ?>">Hình ảnh</a>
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
<?php echo $__env->yieldPushContent('scripts'); ?>
</body></html>
<?php /**PATH C:\xampp\htdocs\dean1665\resources\views/layouts/app.blade.php ENDPATH**/ ?>