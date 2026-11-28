<!doctype html>
<html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="csrf-token" content="<?php echo e(csrf_token()); ?>"><title><?php echo $__env->yieldContent('title'); ?> · Quản trị</title><?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css','resources/js/app.js']); ?><?php echo $__env->yieldPushContent('styles'); ?></head>
<body class="admin-body">
<aside class="admin-side admin-menu-site">
    <button class="admin-side-collapse" type="button" aria-label="Thu gọn menu" title="Thu gọn menu"><i class="fa-regular fa-square-caret-left"></i></button>
    <a class="admin-logo admin-text-logo" href="<?php echo e(route(auth()->user()->adminHomeRoute())); ?>"><span class="logo-full">Dean1665</span><span class="logo-short">D</span></a>
    <nav class="admin-nav">
        <?php if(auth()->user()->hasPermission('dashboard.view')): ?><a class="admin-nav-link <?php echo e(request()->routeIs('admin.dashboard') ? 'active' : ''); ?>" href="<?php echo e(route('admin.dashboard')); ?>"><i class="fa-solid fa-table-cells-large"></i><span>Tổng quan</span></a><?php endif; ?>

        <?php if(auth()->user()->hasPermission('honors.manage')): ?><a class="admin-nav-link <?php echo e(request()->routeIs('admin.honors.*') ? 'active' : ''); ?>" href="<?php echo e(route('admin.honors.index')); ?>"><i class="fa-solid fa-award"></i><span>Vinh danh</span></a><?php endif; ?>

        <section class="admin-nav-group <?php echo e(request()->routeIs('admin.banners.*') ? 'open' : ''); ?>">
            <button class="admin-nav-toggle" type="button" aria-expanded="<?php echo e(request()->routeIs('admin.banners.*') ? 'true' : 'false'); ?>"><i class="fa-regular fa-clipboard"></i><span>Nội dung website</span><i class="fa-solid fa-chevron-down nav-chevron"></i></button>
            <div class="admin-submenu">
                <?php if(auth()->user()->hasPermission('honors.manage')): ?><a class="<?php echo e(request()->routeIs('admin.banners.*') ? 'active' : ''); ?>" href="<?php echo e(route('admin.banners.index')); ?>">Banner</a><?php endif; ?>
            </div>
        </section>

        <?php if(auth()->user()->hasPermission('news.view')): ?>
            <section class="admin-nav-group <?php echo e(request()->routeIs('admin.posts.*','admin.news-categories.*') ? 'open' : ''); ?>">
                <button class="admin-nav-toggle" type="button" aria-expanded="<?php echo e(request()->routeIs('admin.posts.*','admin.news-categories.*') ? 'true' : 'false'); ?>"><i class="fa-regular fa-newspaper"></i><span>Tin tức & Sự kiện</span><i class="fa-solid fa-chevron-down nav-chevron"></i></button>
                <div class="admin-submenu">
                    <a class="<?php echo e(request()->routeIs('admin.posts.*') ? 'active' : ''); ?>" href="<?php echo e(route('admin.posts.index')); ?>">Danh sách bài viết</a>
                    <?php if(auth()->user()->hasPermission('news.create','news.edit')): ?><a class="<?php echo e(request()->routeIs('admin.news-categories.*') ? 'active' : ''); ?>" href="<?php echo e(route('admin.news-categories.index')); ?>">Danh mục tin tức</a><?php endif; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if(auth()->user()->hasPermission('honors.manage')): ?><a class="admin-nav-link <?php echo e(request()->routeIs('admin.gallery-categories.*') ? 'active' : ''); ?>" href="<?php echo e(route('admin.gallery-categories.index')); ?>"><i class="fa-regular fa-images"></i><span>Danh mục ảnh</span></a><?php endif; ?>

        <?php if(auth()->user()->hasPermission('contacts.manage')): ?>
            <?php
                $newContactsCount = \App\Models\ContactMessage::where('status', 'new')->count();
            ?>
            <a class="admin-nav-link <?php echo e(request()->routeIs('admin.contact-messages.*') ? 'active' : ''); ?>" href="<?php echo e(route('admin.contact-messages.index')); ?>">
                <i class="fa-regular fa-envelope"></i>
                <span>Liên hệ khách hàng</span>
                <?php if($newContactsCount > 0): ?>
                    <span class="nav-badge"><?php echo e($newContactsCount); ?></span>
                <?php endif; ?>
            </a>
        <?php endif; ?>

        <?php if(auth()->user()->hasPermission('accounts.manage') || auth()->user()->hasPermission('news.permissions.manage')): ?><section class="admin-nav-group <?php echo e(request()->routeIs('admin.users.*','admin.roles.*') ? 'open' : ''); ?>"><button class="admin-nav-toggle" type="button" aria-expanded="<?php echo e(request()->routeIs('admin.users.*','admin.roles.*') ? 'true' : 'false'); ?>"><i class="fa-solid fa-user-shield"></i><span>Tài khoản &amp; quyền</span><i class="fa-solid fa-chevron-down nav-chevron"></i></button><div class="admin-submenu"><?php if(auth()->user()->hasPermission('accounts.manage')): ?><a class="<?php echo e(request()->routeIs('admin.users.*') ? 'active' : ''); ?>" href="<?php echo e(route('admin.users.index')); ?>">Tài khoản</a><?php endif; ?><a class="<?php echo e(request()->routeIs('admin.roles.*') ? 'active' : ''); ?>" href="<?php echo e(route('admin.roles.index')); ?>">Vai trò &amp; phân quyền</a></div></section><?php endif; ?>

        <a class="admin-nav-link <?php echo e(request()->routeIs('admin.profile.*') ? 'active' : ''); ?>" href="<?php echo e(route('admin.profile.edit')); ?>"><i class="fa-regular fa-user"></i><span>Thông tin cá nhân</span></a>

        <section class="admin-nav-group <?php echo e(request()->routeIs('admin.media.*','admin.settings.*') ? 'open' : ''); ?>">
            <button class="admin-nav-toggle" type="button" aria-expanded="<?php echo e(request()->routeIs('admin.media.*','admin.settings.*') ? 'true' : 'false'); ?>"><i class="fa-solid fa-database"></i><span>Hệ thống</span><i class="fa-solid fa-chevron-down nav-chevron"></i></button>
            <div class="admin-submenu">
                <?php if(collect(['news.create','news.edit','honors.manage','videos.manage'])->contains(fn($p)=>auth()->user()->hasPermission($p))): ?><a class="<?php echo e(request()->routeIs('admin.media.*') ? 'active' : ''); ?>" href="<?php echo e(route('admin.media.index')); ?>">Thư viện ảnh</a><?php endif; ?>
                <?php if(auth()->user()->hasPermission('accounts.manage')): ?><a class="<?php echo e(request()->routeIs('admin.settings.*') ? 'active' : ''); ?>" href="<?php echo e(route('admin.settings.edit')); ?>">Cấu hình website</a><?php endif; ?>
            </div>
        </section>

        <a class="admin-nav-link" href="<?php echo e(route('home')); ?>" target="_blank"><i class="fa-solid fa-arrow-up-right-from-square"></i><span>Xem website</span></a>
    </nav>
    <form class="admin-logout" method="post" action="<?php echo e(route('logout')); ?>"><?php echo csrf_field(); ?><button><i class="fa-solid fa-right-from-bracket"></i><span>Đăng xuất</span></button></form>
</aside>
<main class="admin-main"><header><div class="admin-header-title"><button class="admin-toggle"><i class="fa-solid fa-bars"></i></button><h1><?php echo $__env->yieldContent('title'); ?></h1></div><a class="admin-header-user" href="<?php echo e(route('admin.profile.edit')); ?>"><i class="fa-regular fa-circle-user"></i><b><?php echo e(auth()->user()->name); ?></b></a></header><div class="admin-content"><?php if(session('success')): ?><div class="admin-flash success" data-admin-flash><i class="fa-solid fa-circle-check"></i><span><?php echo e(session('success')); ?></span><button type="button" aria-label="Đóng"><i class="fa-solid fa-xmark"></i></button></div><?php endif; ?> <?php if($errors->any()): ?><div class="admin-flash error" data-admin-flash><i class="fa-solid fa-circle-exclamation"></i><span><?php echo e($errors->first()); ?></span><button type="button" aria-label="Đóng"><i class="fa-solid fa-xmark"></i></button></div><?php endif; ?> <?php echo $__env->yieldContent('content'); ?></div></main>
<?php echo $__env->yieldPushContent('scripts'); ?>
</body></html>
<?php /**PATH C:\xampp\htdocs\dean1665\resources\views/layouts/admin.blade.php ENDPATH**/ ?>