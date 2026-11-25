<?php $__env->startSection('title','Quản lý Vinh danh'); ?>
<?php $__env->startSection('content'); ?>

<?php if(session('success')): ?>
<div class="admin-flash success" data-admin-flash><i class="fa-solid fa-circle-check"></i><span><?php echo e(session('success')); ?></span><button type="button" aria-label="Đóng"><i class="fa-solid fa-xmark"></i></button></div>
<?php endif; ?>

<section class="role-filter-card">
    <div class="role-filter-head">
        <div><h1>Danh sách Vinh danh</h1><p>Quản lý cá nhân, tập thể, dự án được vinh danh.</p></div>
        <a class="role-add-btn" href="<?php echo e(route('admin.honors.create')); ?>"><i class="fa-solid fa-plus"></i> Thêm mới</a>
    </div>
    <form class="role-filters" method="get" action="<?php echo e(route('admin.honors.index')); ?>">
        <label class="role-select"><i class="fa-solid fa-layer-group"></i>
            <select name="type">
                <option value="">Tất cả loại</option>
                <?php $__currentLoopData = $honorTypes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $type): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($type->id); ?>" <?php if(($filters['type'] ?? '') == $type->id): echo 'selected'; endif; ?>><?php echo e($type->name); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
            <i class="fa-solid fa-chevron-down"></i>
        </label>
        <label class="role-select"><i class="fa-solid fa-calendar"></i>
            <select name="year">
                <option value="">Tất cả năm</option>
                <?php $__currentLoopData = $years; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $y): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($y); ?>" <?php if(($filters['year'] ?? '') == $y): echo 'selected'; endif; ?>><?php echo e($y); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
            <i class="fa-solid fa-chevron-down"></i>
        </label>
        <label class="role-search"><i class="fa-solid fa-magnifying-glass"></i><input name="q" value="<?php echo e($filters['q'] ?? ''); ?>" placeholder="Tìm theo tiêu đề..."></label>
        <button class="role-filter-submit" type="submit"><i class="fa-solid fa-sliders"></i> Lọc</button>
        <?php if(array_filter($filters)): ?><a class="role-filter-reset" href="<?php echo e(route('admin.honors.index')); ?>"><i class="fa-solid fa-rotate-left"></i> Đặt lại</a><?php endif; ?>
    </form>
</section>

<section class="role-table-card">
    <div class="role-result-bar">
        <span>Hiển thị <b><?php echo e($honors->firstItem() ?? 0); ?>–<?php echo e($honors->lastItem() ?? 0); ?></b> trong <b><?php echo e($honors->total()); ?></b> mục</span>
        <?php if(array_filter($filters)): ?><small>Kết quả đã được lọc</small><?php endif; ?>
    </div>
    <div class="table-wrap">
        <table class="role-table">
            <thead>
                <tr>
                    <th style="width: 80px">Hình ảnh</th>
                    <th>Tiêu đề</th>
                    <th style="width: 120px">Loại</th>
                    <th style="width: 80px">Năm</th>
                    <th style="width: 90px; text-align:center;">Thứ tự</th>
                    <th style="width: 110px">Trạng thái</th>
                    <th class="role-actions-head" style="width: 160px">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $honors; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $honor): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                    <td>
                        <?php if($honor->image): ?>
                            <img src="<?php echo e($honor->image->url); ?>" alt="<?php echo e($honor->title); ?>" style="width: 56px; height: 56px; object-fit: cover; border-radius: 7px;">
                        <?php else: ?>
                            <div style="width: 56px; height: 56px; background: #f1f4f8; border-radius: 7px; display: flex; align-items: center; justify-content: center;">
                                <i class="fa-regular fa-image" style="color: #aaa;"></i>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <b><?php echo e($honor->title); ?></b>
                        <?php if($honor->description): ?>
                            <small style="display: block; color: #666; margin-top: 3px;"><?php echo e(Str::limit($honor->description, 60)); ?></small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php
                            $bgColor = $honor->honorType->color ?? '#2366d8';
                            $hex = ltrim($bgColor, '#');
                            $r = hexdec(substr($hex, 0, 2));
                            $g = hexdec(substr($hex, 2, 2));
                            $b = hexdec(substr($hex, 4, 2));
                            $textColor = ((0.299*$r + 0.587*$g + 0.114*$b)/255) > 0.5 ? '#000' : '#fff';
                        ?>
                        <span style="display:inline-block;padding:5px 11px;background:<?php echo e($bgColor); ?>;color:<?php echo e($textColor); ?>;border-radius:4px;font-size:12px;font-weight:600;">
                            <?php echo e($honor->honorType->name ?? 'N/A'); ?>

                        </span>
                    </td>
                    <td><b><?php echo e($honor->year); ?></b></td>
                    <td style="text-align:center;"><?php echo e($honor->sort_order); ?></td>
                    <td>
                        <span class="badge <?php echo e($honor->is_active ? 'on' : 'off'); ?>">
                            <?php echo e($honor->is_active ? 'Kích hoạt' : 'Ẩn'); ?>

                        </span>
                    </td>
                    <td>
                        <div class="role-actions">
                            <a href="<?php echo e(route('admin.honors.individuals.index', $honor)); ?>" title="Danh sách cá nhân"><i class="fa-solid fa-users"></i></a>
                            <a href="<?php echo e(route('admin.honors.edit', $honor)); ?>" title="Sửa"><i class="fa-regular fa-pen-to-square"></i></a>
                            <form method="post" action="<?php echo e(route('admin.honors.destroy', $honor)); ?>" onsubmit="return confirm('Xóa vinh danh <?php echo e(addslashes($honor->title)); ?>?')">
                                <?php echo csrf_field(); ?> <?php echo method_field('delete'); ?>
                                <button title="Xóa"><i class="fa-regular fa-trash-can"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="7"><div class="role-empty"><i class="fa-solid fa-award"></i><b>Không tìm thấy vinh danh nào</b><span>Hãy thay đổi điều kiện lọc hoặc thêm mới.</span></div></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if($honors->hasPages()): ?><div class="role-pagination"><?php echo e($honors->links()); ?></div><?php endif; ?>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\dean1665\resources\views/admin/honors/index.blade.php ENDPATH**/ ?>