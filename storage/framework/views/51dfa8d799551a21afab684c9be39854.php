<!doctype html>
<html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="csrf-token" content="<?php echo e(csrf_token()); ?>"><title><?php echo $__env->yieldContent('title'); ?> · Quản trị</title><?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css','resources/js/app.js']); ?>
<style>
/* Force table horizontal scroll on mobile */
@media (max-width: 768px) {
    /* Prevent horizontal overflow */
    body, .admin-body, .admin-main, .admin-content {
        overflow-x: hidden !important;
        max-width: 100vw !important;
        padding: 0 !important;
        margin: 0 !important;
    }
    
    .admin-content {
        padding: 8px !important;
    }
    
    /* Sections should not overflow */
    section {
        max-width: 100% !important;
        overflow-x: hidden !important;
        box-sizing: border-box !important;
        margin-left: 0 !important;
        margin-right: 0 !important;
    }
    
    /* Table scroll */
    section > div[style*="overflow-x:auto"] {
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch;
        max-width: 100vw !important;
        margin: 0 !important;
    }
    
    table {
        table-layout: auto !important;
        min-width: 900px !important;
        width: auto !important;
    }
    
    table[style*="table-layout:fixed"] {
        table-layout: auto !important;
        min-width: 900px !important;
    }
    
    table th, table td {
        white-space: nowrap !important;
        padding: 8px 6px !important;
        font-size: 12px !important;
    }
    
    /* Grid to single column */
    div[style*="grid-template-columns"],
    [style*="display:grid"][style*="grid-template-columns"] {
        display: flex !important;
        flex-direction: column !important;
        gap: 12px !important;
    }
    
    /* Admin title */
    .admin-title {
        flex-direction: column !important;
        gap: 12px !important;
        margin-bottom: 12px !important;
    }
    .admin-title h1 {
        font-size: 20px !important;
    }
    .admin-title > div {
        width: 100%;
    }
    .admin-title button, .admin-title .btn {
        flex: 1;
        font-size: 12px !important;
        padding: 8px 12px !important;
    }
    
    /* Sections padding - reduce to 8px for more space */
    section[style*="padding:24px"],
    section[style*="padding:20px"] {
        padding: 8px !important;
        margin-bottom: 12px !important;
    }
    .admin-content > div[style*="padding"] {
        padding: 8px !important;
    }
    
    /* Section headers */
    section h2[style*="font-size:16px"] {
        font-size: 15px !important;
        margin-bottom: 12px !important;
    }
    
    /* Filter form */
    form.user-filters,
    form[style*="display:flex"][style*="flex-wrap:wrap"] {
        flex-direction: column !important;
        gap: 10px !important;
        align-items: stretch !important;
    }
    
    form.user-filters input,
    form.user-filters select,
    form.user-filters button {
        width: 100% !important;
        min-width: 0 !important;
        max-width: 100% !important;
        flex: none !important;
        box-sizing: border-box !important;
    }
    
    /* Labels */
    label {
        padding-top: 0 !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
        margin-bottom: 6px !important;
        margin-left: 0 !important;
        margin-right: 0 !important;
        display: block !important;
        font-size: 13px !important;
        width: 100% !important;
    }
    
    /* Remove ALL margins */
    [style*="margin-left:156px"],
    [style*="margin-left:140px"],
    [style*="margin-left:180px"],
    [style*="margin-bottom:20px"] {
        margin-left: 0 !important;
        margin-right: 0 !important;
        margin-bottom: 12px !important;
    }
    
    /* Sidebar to top */
    [style*="border-left:1px solid"] {
        border-left: none !important;
        border-top: 1px solid #e5e7eb !important;
        margin-top: 20px !important;
    }
    
    /* Attachments */
    .attachment-item {
        flex-direction: column !important;
        align-items: flex-start !important;
    }
    
    /* Forms */
    form[style*="max-width"],
    form {
        max-width: 100% !important;
        width: 100% !important;
        box-sizing: border-box !important;
        padding: 0 !important;
        margin: 0 !important;
    }
    
    /* Form field containers - remove all padding */
    div[style*="margin-bottom:20px"],
    div[style*="margin-bottom:16px"] {
        margin-bottom: 12px !important;
        margin-left: 0 !important;
        margin-right: 0 !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
        max-width: 100% !important;
        width: 100% !important;
        box-sizing: border-box !important;
    }
    
    /* All divs containing inputs */
    div[style*="display:grid"] > div,
    div[style*="grid-template-columns"] > div {
        padding: 0 !important;
        margin: 0 0 12px 0 !important;
        max-width: 100% !important;
        width: 100% !important;
        box-sizing: border-box !important;
    }
    
    /* Inputs and textareas */
    input[type="text"],
    input[type="number"],
    input[type="file"],
    input[type="date"],
    textarea,
    select {
        max-width: 100% !important;
        width: 100% !important;
        box-sizing: border-box !important;
        font-size: 14px !important;
        margin-left: 0 !important;
        margin-right: 0 !important;
    }
    
    /* Buttons */
    button[type="submit"],
    button[type="reset"],
    .btn {
        width: 100% !important;
        box-sizing: border-box !important;
        margin-bottom: 8px !important;
    }
    
    /* Button containers */
    div[style*="display:flex"][style*="gap:10px"],
    div[style*="padding:16px 0"] {
        flex-direction: column !important;
        gap: 8px !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
    }
    
    /* Search form - make input full width */
    section form div[style*="display:flex"][style*="align-items:end"] {
        flex-direction: column !important;
        align-items: stretch !important;
        gap: 12px !important;
    }
    
    section form div[style*="display:flex"][style*="align-items:end"] > div {
        width: 100% !important;
        flex: none !important;
    }
    
    section form div[style*="display:flex"][style*="align-items:end"] button {
        width: 100% !important;
        flex: none !important;
    }
    
    /* Flex containers with gaps */
    div[style*="display:flex"][style*="gap"] {
        flex-wrap: wrap !important;
    }
    
    div[style*="display:flex"][style*="gap"] input,
    div[style*="display:flex"][style*="gap"] button {
        font-size: 13px !important;
        min-width: 0 !important;
        flex-shrink: 1 !important;
    }
    
    /* File input container */
    div[style*="display:flex"][style*="gap"] input[type="file"] {
        flex: 1 1 auto !important;
        min-width: 120px !important;
    }
    
    div[style*="display:flex"][style*="gap"] button[style*="white-space:nowrap"] {
        flex: 0 0 auto !important;
        white-space: nowrap !important;
        font-size: 11px !important;
        padding: 8px 10px !important;
    }
    
    /* Icon/question mark next to inputs */
    div[style*="display:flex"][style*="gap"] i[class*="fa-circle-question"] {
        display: none !important;
    }
    
    /* Small text */
    small {
        font-size: 11px !important;
        display: block !important;
        margin-top: 4px !important;
        margin-left: 0 !important;
        padding-left: 0 !important;
    }
}
</style>
<?php echo $__env->yieldPushContent('styles'); ?></head>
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
            <section class="admin-nav-group <?php echo e(request()->routeIs('admin.posts.*','admin.news-categories.*','admin.tags.*') ? 'open' : ''); ?>">
                <button class="admin-nav-toggle" type="button" onclick="window.location.href='<?php echo e(route('admin.posts.index')); ?>'" aria-expanded="<?php echo e(request()->routeIs('admin.posts.*','admin.news-categories.*','admin.tags.*') ? 'true' : 'false'); ?>"><i class="fa-regular fa-newspaper"></i><span>Tin tức & Sự kiện</span><i class="fa-solid fa-chevron-down nav-chevron" onclick="event.stopPropagation()"></i></button>
                <div class="admin-submenu">
                    <a class="<?php echo e(request()->routeIs('admin.posts.index','admin.posts.edit') ? 'active' : ''); ?>" href="<?php echo e(route('admin.posts.index')); ?>">Danh sách bài viết</a>
                    <?php if(auth()->user()->hasPermission('news.create')): ?><a class="<?php echo e(request()->routeIs('admin.posts.create') ? 'active' : ''); ?>" href="<?php echo e(route('admin.posts.create')); ?>">Thêm bài viết</a><?php endif; ?>
                    <a class="<?php echo e(request()->routeIs('admin.news-categories.*') ? 'active' : ''); ?>" href="<?php echo e(route('admin.news-categories.index')); ?>">Quản lý chuyên mục</a>
                    <a class="<?php echo e(request()->routeIs('admin.tags.*') ? 'active' : ''); ?>" href="<?php echo e(route('admin.tags.index')); ?>">Quản lý tags</a>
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