<?php $__env->startSection('title','Danh mục hình ảnh'); ?>
<?php $__env->startSection('content'); ?>

<section class="role-filter-card">
    <div class="role-filter-head">
        <div>
            <h1>Danh mục hình ảnh</h1>
            <p>Quản lý các danh mục để phân loại hình ảnh trên website.</p>
        </div>
        <a class="role-add-btn" href="<?php echo e(route('admin.gallery-categories.create')); ?>">
            <i class="fa-solid fa-plus"></i> Thêm mới
        </a>
    </div>
    <form class="role-filters" method="get" action="<?php echo e(route('admin.gallery-categories.index')); ?>">
        <label class="role-search">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input name="q" value="<?php echo e($filters['q'] ?? ''); ?>" placeholder="Tìm theo tiêu đề...">
        </label>
        <button class="role-filter-submit" type="submit"><i class="fa-solid fa-sliders"></i> Lọc</button>
        <?php if($filters['q'] ?? null): ?>
            <a class="role-filter-reset" href="<?php echo e(route('admin.gallery-categories.index')); ?>">
                <i class="fa-solid fa-rotate-left"></i> Đặt lại
            </a>
        <?php endif; ?>
    </form>
</section>

<section class="role-table-card">
    <div class="role-result-bar">
        <span>Hiển thị <b><?php echo e($categories->firstItem() ?? 0); ?>–<?php echo e($categories->lastItem() ?? 0); ?></b> trong <b><?php echo e($categories->total()); ?></b> danh mục</span>
        <?php if($filters['q'] ?? null): ?><small>Kết quả đã được lọc</small><?php endif; ?>
    </div>
    <div class="table-wrap">
        <table class="role-table">
            <thead>
                <tr>
                    <th class="role-index">STT</th>
                    <th style="width:80px">Hình ảnh</th>
                    <th>Tiêu đề</th>
                    <th style="width:100px;text-align:center">Thứ tự</th>
                    <th style="width:110px">Trạng thái</th>
                    <th class="role-actions-head">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                    <td class="role-index"><?php echo e(($categories->firstItem() ?? 1) + $loop->index); ?></td>
                    <td>
                        <?php if($category->image): ?>
                            <img src="<?php echo e($category->image->url); ?>" alt="<?php echo e($category->title); ?>"
                                style="width:56px;height:56px;object-fit:cover;border-radius:7px;display:block;">
                        <?php else: ?>
                            <div style="width:56px;height:56px;background:#f1f4f8;border-radius:7px;display:flex;align-items:center;justify-content:center;">
                                <i class="fa-regular fa-image" style="color:#aaa;"></i>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td><b><?php echo e($category->title); ?></b></td>
                    <td style="text-align:center;"><?php echo e($category->sort_order); ?></td>
                    <td>
                        <span class="badge <?php echo e($category->is_active ? 'on' : 'off'); ?>">
                            <?php echo e($category->is_active ? 'Kích hoạt' : 'Ẩn'); ?>

                        </span>
                    </td>
                    <td>
                        <div class="role-actions">
                            <a href="<?php echo e(route('admin.gallery-categories.items.index', $category)); ?>" title="Danh sách ảnh"><i class="fa-solid fa-images"></i></a>
                            <a href="<?php echo e(route('admin.gallery-categories.edit', $category)); ?>" title="Sửa">
                                <i class="fa-regular fa-pen-to-square"></i>
                            </a>
                            <form method="post" action="<?php echo e(route('admin.gallery-categories.destroy', $category)); ?>"
                                onsubmit="return confirm('Xóa danh mục <?php echo e(addslashes($category->title)); ?>?')">
                                <?php echo csrf_field(); ?> <?php echo method_field('delete'); ?>
                                <button title="Xóa"><i class="fa-regular fa-trash-can"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr>
                    <td colspan="6">
                        <div class="role-empty">
                            <i class="fa-regular fa-images"></i>
                            <b>Chưa có danh mục nào</b>
                            <span>Nhấn "Thêm mới" để tạo danh mục hình ảnh đầu tiên.</span>
                        </div>
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if($categories->hasPages()): ?>
        <div class="role-pagination"><?php echo e($categories->links()); ?></div>
    <?php endif; ?>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\dean1665\resources\views/admin/gallery-categories/index.blade.php ENDPATH**/ ?>