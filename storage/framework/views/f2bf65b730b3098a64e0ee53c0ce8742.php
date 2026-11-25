<?php $__env->startSection('title', 'Quản lý danh sách - ' . $honor->title); ?>
<?php $__env->startSection('content'); ?>
<div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 30px; padding: 20px; background: white; border-radius: 8px;">
    <div>
        <h1 style="margin: 0 0 8px 0; font-size: 28px;">Danh sách <?php echo e($honor->honorType->name); ?></h1>
        <p style="margin: 0; color: #666; font-size: 14px;">
            <?php echo e($honor->title); ?> - Năm <?php echo e($honor->year); ?>

        </p>
    </div>
    <div style="display: flex; gap: 12px;">
        <a href="<?php echo e(route('admin.honors.index')); ?>" style="display: inline-flex; align-items: center; gap: 8px; padding: 12px 24px; background: #6c757d; color: white; border-radius: 6px; font-weight: 600; text-decoration: none; white-space: nowrap;">
            <i class="fa-solid fa-arrow-left"></i> Quay lại
        </a>
        <a href="<?php echo e(route('admin.honors.individuals.create', $honor)); ?>" style="display: inline-flex; align-items: center; gap: 8px; padding: 12px 24px; background: linear-gradient(135deg,#0b3d91, #0b3d91); color: white; border-radius: 6px; font-weight: 600; text-decoration: none; white-space: nowrap;">
            <i class="fa-solid fa-plus"></i> Thêm người
        </a>
    </div>
</div>

<?php if(session('success')): ?>
<div class="alert success"><?php echo e(session('success')); ?></div>
<?php endif; ?>

<section class="panel">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th style="width: 80px">Ảnh</th>
                    <th>Họ tên</th>
                    <th style="width: 200px">Tiêu đề phụ</th>
                    <th style="width: 100px">Thứ tự</th>
                    <th style="width: 100px">Trạng thái</th>
                    <th style="width: 150px"></th>
                </tr>
            </thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $individuals; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $individual): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                    <td>
                        <?php if($individual->image): ?>
                        <img src="<?php echo e($individual->image->url); ?>" alt="<?php echo e($individual->name); ?>" style="width: 60px; height: 60px; object-fit: cover; border-radius: 50%;">
                        <?php else: ?>
                        <div style="width: 60px; height: 60px; background: #eee; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                            <i class="fa-solid fa-user" style="color: #999;"></i>
                        </div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <b><?php echo e($individual->name); ?></b>
                        <?php if($individual->detail): ?>
                        <small style="display: block; color: #666; margin-top: 4px;"><?php echo e(Str::limit(strip_tags($individual->detail), 80)); ?></small>
                        <?php endif; ?>
                    </td>
                    <td><?php echo e($individual->position ?: '-'); ?></td>
                    <td style="text-align: center;"><?php echo e($individual->sort_order); ?></td>
                    <td>
                        <span class="badge <?php echo e($individual->is_active ? 'on' : 'off'); ?>">
                            <?php echo e($individual->is_active ? 'Hiển thị' : 'Ẩn'); ?>

                        </span>
                    </td>
                    <td class="actions">
                        <a href="<?php echo e(route('admin.honors.individuals.edit', [$honor, $individual])); ?>">Sửa</a>
                        <form action="<?php echo e(route('admin.honors.individuals.destroy', [$honor, $individual])); ?>" method="post" style="display: inline;" onsubmit="return confirm('Bạn có chắc muốn xóa?')">
                            <?php echo csrf_field(); ?>
                            <?php echo method_field('delete'); ?>
                            <button type="submit" class="link-btn danger">Xóa</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr>
                    <td colspan="6" class="empty">Chưa có người nào trong danh sách này.</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php echo e($individuals->links()); ?>

</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\dean1665\resources\views/admin/honor-individuals/index.blade.php ENDPATH**/ ?>