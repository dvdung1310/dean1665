<?php $__env->startSection('title','Vai trò & phân quyền'); ?>
<?php $__env->startSection('content'); ?>
<div class="role-stats">
    <article><span class="role-stat-icon blue"><i class="fa-solid fa-shield-halved"></i></span><div><strong><?php echo e($stats['total']); ?></strong><b>Tổng vai trò</b><small>Các nhóm quyền trong hệ thống</small></div></article>
    <article><span class="role-stat-icon green"><i class="fa-solid fa-user-check"></i></span><div><strong><?php echo e($stats['assigned']); ?></strong><b>Đang sử dụng</b><small>Đã được gán cho tài khoản</small></div></article>
    <article><span class="role-stat-icon amber"><i class="fa-solid fa-user-clock"></i></span><div><strong><?php echo e($stats['unused']); ?></strong><b>Chưa sử dụng</b><small>Chưa gán cho tài khoản nào</small></div></article>
    <article><span class="role-stat-icon navy"><i class="fa-solid fa-key"></i></span><div><strong><?php echo e($stats['permissions']); ?></strong><b>Quyền chức năng</b><small>Đang được cấu hình</small></div></article>
</div>

<section class="role-filter-card">
    <div class="role-filter-head"><div><h1>Danh sách vai trò</h1><p>Thiết lập nhóm quyền và phạm vi chức năng cho tài khoản quản trị.</p></div><a class="role-add-btn" href="<?php echo e(route('admin.roles.create')); ?>"><i class="fa-solid fa-plus"></i> Thêm vai trò</a></div>
    <form class="role-filters" method="get" action="<?php echo e(route('admin.roles.index')); ?>">
        <label class="role-search"><i class="fa-solid fa-magnifying-glass"></i><input name="q" value="<?php echo e(request('q')); ?>" placeholder="Tìm theo tên hoặc mã vai trò..."></label>
        <label class="role-select"><i class="fa-solid fa-layer-group"></i><select name="module"><option value="">Tất cả phân hệ</option><option value="dashboard" <?php if(request('module')==='dashboard'): echo 'selected'; endif; ?>>Tổng quan</option><option value="submissions" <?php if(request('module')==='submissions'): echo 'selected'; endif; ?>>Nộp bài</option><option value="news" <?php if(request('module')==='news'): echo 'selected'; endif; ?>>Tin tức</option><option value="honors" <?php if(request('module')==='honors'): echo 'selected'; endif; ?>>Vinh danh</option><option value="videos" <?php if(request('module')==='videos'): echo 'selected'; endif; ?>>Video khởi nghiệp</option><option value="accounts" <?php if(request('module')==='accounts'): echo 'selected'; endif; ?>>Tài khoản</option><option value="contacts" <?php if(request('module')==='contacts'): echo 'selected'; endif; ?>>Liên hệ</option></select><i class="fa-solid fa-chevron-down"></i></label>
        <label class="role-select"><i class="fa-solid fa-users"></i><select name="usage"><option value="">Tất cả trạng thái</option><option value="assigned" <?php if(request('usage')==='assigned'): echo 'selected'; endif; ?>>Đang sử dụng</option><option value="unused" <?php if(request('usage')==='unused'): echo 'selected'; endif; ?>>Chưa sử dụng</option></select><i class="fa-solid fa-chevron-down"></i></label>
        <button class="role-filter-submit" type="submit"><i class="fa-solid fa-sliders"></i> Lọc</button>
        <?php if(request()->hasAny(['q','module','usage'])): ?><a class="role-filter-reset" href="<?php echo e(route('admin.roles.index')); ?>"><i class="fa-solid fa-rotate-left"></i> Đặt lại</a><?php endif; ?>
    </form>
</section>

<section class="role-table-card">
    <div class="role-result-bar"><span>Hiển thị <b><?php echo e($roles->firstItem() ?? 0); ?>–<?php echo e($roles->lastItem() ?? 0); ?></b> trong <b><?php echo e($roles->total()); ?></b> vai trò</span><?php if(request()->hasAny(['q','module','usage'])): ?><small>Kết quả đã được lọc</small><?php endif; ?></div>
    <div class="table-wrap"><table class="role-table"><thead><tr><th class="role-index">STT</th><th>Vai trò</th><th>Quyền được cấp</th><th>Số quyền</th><th>Tài khoản</th><th>Trạng thái</th><th class="role-actions-head">Thao tác</th></tr></thead><tbody>
    <?php $__empty_1 = true; $__currentLoopData = $roles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $role): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><tr>
        <td class="role-index"><?php echo e(($roles->firstItem() ?? 1) + $loop->index); ?></td>
        <td><div class="role-identity"><div><b><?php echo e($role->name); ?></b><small><?php echo e($role->slug); ?></small></div></div></td>
        <td><div class="role-permission-list"><?php $__currentLoopData = array_slice($role->permissions ?? [],0,3); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $permission): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><span title="<?php echo e($permission); ?>"><?php echo e($permissionLabels[$permission] ?? $permission); ?></span><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?> <?php if(count($role->permissions ?? []) > 3): ?><em>+<?php echo e(count($role->permissions)-3); ?> quyền</em><?php endif; ?></div></td>
        <td><span class="role-count"><?php echo e(count($role->permissions ?? [])); ?></span></td>
        <td><span class="role-users"><i class="fa-regular fa-user"></i><b><?php echo e($role->users_count); ?></b> tài khoản</span></td>
        <td><?php if($role->users_count): ?><span class="role-status active"><i></i> Đang sử dụng</span><?php else: ?><span class="role-status unused"><i></i> Chưa sử dụng</span><?php endif; ?></td>
        <td><div class="role-actions"><a href="<?php echo e(route('admin.roles.edit',$role)); ?>" title="Sửa quyền"><i class="fa-regular fa-pen-to-square"></i></a><form method="post" action="<?php echo e(route('admin.roles.destroy',$role)); ?>" onsubmit="return confirm('Xóa vai trò <?php echo e(addslashes($role->name)); ?>?')"><?php echo csrf_field(); ?> <?php echo method_field('delete'); ?><button title="Xóa" <?php if($role->users_count): echo 'disabled'; endif; ?>><i class="fa-regular fa-trash-can"></i></button></form></div></td>
    </tr><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><tr><td colspan="7"><div class="role-empty"><i class="fa-solid fa-shield-halved"></i><b>Không tìm thấy vai trò</b><span>Hãy thay đổi điều kiện lọc và thử lại.</span></div></td></tr><?php endif; ?>
    </tbody></table></div>
    <?php if($roles->hasPages()): ?><div class="role-pagination"><?php echo e($roles->links()); ?></div><?php endif; ?>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\dean1665\resources\views/admin/roles/index.blade.php ENDPATH**/ ?>