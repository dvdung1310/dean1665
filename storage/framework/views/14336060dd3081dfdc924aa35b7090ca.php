<?php $__env->startSection('title', 'Tổng quan'); ?>
<?php $__env->startSection('content'); ?>
<div class="admin-title"><div><h1>Tổng quan</h1><p>Tình hình website hôm nay.</p></div></div>
<div class="stats dashboard-stats">
    <?php if(auth()->user()->hasPermission('news.view')): ?><a href="<?php echo e(route('admin.posts.index')); ?>"><article><span><i class="fa-regular fa-newspaper"></i></span><div><b><?php echo e($posts); ?></b><small>Bài viết</small></div><i class="fa-solid fa-arrow-right stat-arrow"></i></article></a><?php endif; ?>
    <?php if(collect(['news.create','news.edit','honors.manage','videos.manage'])->contains(fn($p)=>auth()->user()->hasPermission($p))): ?><a href="<?php echo e(route('admin.media.index')); ?>"><article><span><i class="fa-regular fa-image"></i></span><div><b><?php echo e($media); ?></b><small>Ảnh trong thư viện</small></div><i class="fa-solid fa-arrow-right stat-arrow"></i></article></a><?php endif; ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\dean1665\resources\views/admin/dashboard.blade.php ENDPATH**/ ?>