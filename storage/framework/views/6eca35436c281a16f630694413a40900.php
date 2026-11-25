<?php $__env->startSection('title', 'Banner'); ?>
<?php $__env->startSection('content'); ?>
<section class="panel banner-one-screen">
    <div class="banner-manager-summary"><span><b><?php echo e($banners->count()); ?></b> ảnh banner hiện có</span><small>Ảnh mới tải lên sẽ xuất hiện ngay trong danh sách phía dưới.</small></div>
    <form class="banner-quick-add" method="post" enctype="multipart/form-data" action="<?php echo e(route('admin.banners.store')); ?>"><?php echo csrf_field(); ?>
        <label><input id="banner-quick-input" type="file" name="image" accept="image/jpeg,image/png,image/webp" data-max-bytes="52428800" required><span><i class="fa-solid fa-plus"></i><b>Chọn ảnh</b></span></label>
        <div id="banner-quick-preview" class="banner-quick-preview"><i class="fa-regular fa-image"></i><span>Chưa chọn ảnh</span></div>
        <button class="btn" type="submit" data-upload-submit><i class="fa-solid fa-upload"></i> <span>Tải ảnh lên</span></button><small class="banner-upload-limit">Tối đa 50MB</small>
    </form>
</section>

<section class="panel"><div class="simple-banner-grid">
    <?php $__empty_1 = true; $__currentLoopData = $banners; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $banner): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <article>
            <img src="<?php echo e($banner->image->url); ?>" alt="Ảnh banner">
            <div class="banner-inline-actions">
                <form class="banner-inline-replace" method="post" enctype="multipart/form-data" action="<?php echo e(route('admin.banners.update',$banner)); ?>"><?php echo csrf_field(); ?> <?php echo method_field('put'); ?>
                    <label><input type="file" name="image" accept="image/jpeg,image/png,image/webp" required><span><i class="fa-regular fa-image"></i> Chọn ảnh thay thế</span></label>
                    <button type="submit"><i class="fa-solid fa-floppy-disk"></i> Lưu</button>
                </form>
                <form method="post" action="<?php echo e(route('admin.banners.destroy',$banner)); ?>" onsubmit="return confirm('Xóa ảnh banner này?')"><?php echo csrf_field(); ?> <?php echo method_field('delete'); ?><button class="banner-delete"><i class="fa-regular fa-trash-can"></i> Xóa</button></form>
            </div>
        </article>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <div class="empty">Chưa có ảnh banner.</div>
    <?php endif; ?>
</div></section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\dean1665\resources\views/admin/banners/index.blade.php ENDPATH**/ ?>