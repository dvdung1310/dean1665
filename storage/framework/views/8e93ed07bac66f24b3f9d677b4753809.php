<?php $__env->startSection('title','Tài khoản'); ?>
<?php $__env->startSection('content'); ?>
<div class="user-stats">
    <article><span class="user-stat-icon blue"><i class="fa-solid fa-users"></i></span><div><strong><?php echo e($stats['total']); ?></strong><b>Tổng tài khoản</b><small>Toàn bộ người dùng quản trị</small></div></article>
    <article><span class="user-stat-icon navy"><i class="fa-solid fa-user-shield"></i></span><div><strong><?php echo e($stats['admins']); ?></strong><b>Quản trị viên</b><small>Tài khoản có toàn quyền</small></div></article>
    <article><span class="user-stat-icon amber"><i class="fa-solid fa-user-gear"></i></span><div><strong><?php echo e($stats['staff']); ?></strong><b>Đã phân quyền</b><small>Đang thuộc ít nhất một vai trò</small></div></article>
    <article><span class="user-stat-icon green"><i class="fa-solid fa-user-clock"></i></span><div><strong><?php echo e($stats['unassigned']); ?></strong><b>Chưa phân quyền</b><small>Cần gán vai trò để truy cập</small></div></article>
</div>

<section class="user-filter-card">
    <div class="user-filter-head"><div><h1>Danh sách tài khoản</h1><p>Quản lý tài khoản và phạm vi chức năng được phép sử dụng.</p></div><a class="user-add-btn" href="<?php echo e(route('admin.users.create')); ?>"><i class="fa-solid fa-plus"></i> Thêm tài khoản</a></div>
    <form class="user-filters" method="get" action="<?php echo e(route('admin.users.index')); ?>">
        <label class="user-search"><i class="fa-solid fa-magnifying-glass"></i><input name="q" value="<?php echo e(request('q')); ?>" placeholder="Tìm theo tên hoặc email..."></label>
        <label class="user-select"><i class="fa-solid fa-user-tag"></i><select name="role"><option value="">Tất cả vai trò</option><?php $__currentLoopData = $roles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $role): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($role->id); ?>" <?php if((string)request('role') === (string)$role->id): echo 'selected'; endif; ?>><?php echo e($role->name); ?> (<?php echo e($role->users_count); ?>)</option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select><i class="fa-solid fa-chevron-down"></i></label>
        <label class="user-select"><i class="fa-solid fa-filter"></i><select name="type"><option value="">Tất cả loại tài khoản</option><option value="admin" <?php if(request('type')==='admin'): echo 'selected'; endif; ?>>Quản trị viên</option><option value="staff" <?php if(request('type')==='staff'): echo 'selected'; endif; ?>>Đã phân quyền</option><option value="unassigned" <?php if(request('type')==='unassigned'): echo 'selected'; endif; ?>>Chưa phân quyền</option></select><i class="fa-solid fa-chevron-down"></i></label>
        <button class="user-filter-submit" type="submit"><i class="fa-solid fa-sliders"></i> Lọc</button>
        <?php if(request()->hasAny(['q','role','type'])): ?><a class="user-filter-reset" href="<?php echo e(route('admin.users.index')); ?>"><i class="fa-solid fa-rotate-left"></i> Đặt lại</a><?php endif; ?>
    </form>
</section>

<section class="user-table-card">
    <div class="user-result-bar"><span>Hiển thị <b><?php echo e($users->firstItem() ?? 0); ?>–<?php echo e($users->lastItem() ?? 0); ?></b> trong <b><?php echo e($users->total()); ?></b> tài khoản</span><?php if(request()->hasAny(['q','role','type'])): ?><small>Kết quả đã được lọc</small><?php endif; ?></div>
    <div class="table-wrap"><table class="user-table"><thead><tr><th class="user-index">STT</th><th>Tài khoản</th><th>Liên hệ</th><th>Vai trò</th><th>Loại tài khoản</th><th>Cập nhật</th><th class="user-actions-head">Thao tác</th></tr></thead><tbody>
    <?php $__empty_1 = true; $__currentLoopData = $users; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $user): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <?php ($initial = mb_strtoupper(mb_substr(trim($user->name), 0, 1))); ?>
        <tr>
            <td class="user-index"><?php echo e(($users->firstItem() ?? 1) + $loop->index); ?></td>
            <td><div class="user-identity"><div><b><?php echo e($user->name); ?></b><small>ID #<?php echo e(str_pad($user->id,4,'0',STR_PAD_LEFT)); ?></small></div></div></td>
            <td><span class="user-email"><i class="fa-regular fa-envelope"></i><?php echo e($user->email); ?></span></td>
            <td><div class="user-role-list"><?php if($user->is_admin): ?><span class="user-role primary">Toàn quyền</span><?php else: ?> <?php $__empty_2 = true; $__currentLoopData = $user->roles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $role): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_2 = false; ?><span class="user-role"><?php echo e($role->name); ?></span><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_2): ?><span class="user-role empty">Chưa có vai trò</span><?php endif; ?> <?php endif; ?></div></td>
            <td><?php if($user->is_admin): ?><span class="user-status admin"><i></i> Quản trị viên</span><?php elseif($user->roles->isNotEmpty()): ?><span class="user-status active"><i></i> Đã phân quyền</span><?php else: ?><span class="user-status pending"><i></i> Chưa phân quyền</span><?php endif; ?></td>
            <td><span class="user-date"><?php echo e($user->updated_at->format('d/m/Y')); ?><small><?php echo e($user->updated_at->format('H:i')); ?></small></span></td>
            <td><div class="user-actions"><a href="<?php echo e(route('admin.users.edit',$user)); ?>" title="Chỉnh sửa"><i class="fa-regular fa-pen-to-square"></i></a><?php if(!$user->is_admin && !auth()->user()->is($user)): ?><form method="post" action="<?php echo e(route('admin.users.destroy',$user)); ?>" onsubmit="return confirm('Xóa tài khoản <?php echo e(addslashes($user->name)); ?>?')"><?php echo csrf_field(); ?> <?php echo method_field('delete'); ?><button title="Xóa"><i class="fa-regular fa-trash-can"></i></button></form><?php endif; ?></div></td>
        </tr>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><tr><td colspan="7"><div class="user-empty"><i class="fa-solid fa-user-slash"></i><b>Không tìm thấy tài khoản</b><span>Hãy thay đổi điều kiện lọc và thử lại.</span></div></td></tr><?php endif; ?>
    </tbody></table></div>
    <?php if($users->hasPages()): ?><div class="user-pagination"><?php echo e($users->links()); ?></div><?php endif; ?>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\dean1665\resources\views/admin/users/index.blade.php ENDPATH**/ ?>