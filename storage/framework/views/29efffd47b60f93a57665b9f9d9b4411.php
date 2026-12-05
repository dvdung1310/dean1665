<?php $__env->startSection('title','Liên hệ khách hàng'); ?>
<?php $__env->startSection('content'); ?>

<section class="user-filter-card">
    <div class="user-filter-head">
        <div>
            <h1>Liên hệ khách hàng</h1>
            <p>Lời nhắn gửi từ biểu mẫu liên hệ trên website.</p>
        </div>
    </div>
    <form class="user-filters" method="GET">
        <label class="user-search">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input name="q" value="<?php echo e(request('q')); ?>" placeholder="Tìm theo tên, số điện thoại hoặc email...">
        </label>
        <label class="user-select">
            <i class="fa-solid fa-filter"></i>
            <select name="status">
                <option value="">Tất cả trạng thái</option>
                <option value="new" <?php if(request('status')==='new'): echo 'selected'; endif; ?>>Mới</option>
                <option value="read" <?php if(request('status')==='read'): echo 'selected'; endif; ?>>Đã xem</option>
                <option value="replied" <?php if(request('status')==='replied'): echo 'selected'; endif; ?>>Đã phản hồi</option>
            </select>
            <i class="fa-solid fa-chevron-down"></i>
        </label>
        <button class="user-filter-submit" type="submit">
            <i class="fa-solid fa-sliders"></i> Lọc
        </button>
        <?php if(request()->hasAny(['q','status'])): ?>
            <a class="user-filter-reset" href="<?php echo e(route('admin.contact-messages.index')); ?>">
                <i class="fa-solid fa-rotate-left"></i> Đặt lại
            </a>
        <?php endif; ?>
    </form>
</section>

<section class="user-table-card">
    <div class="user-result-bar">
        <span>Hiển thị <b><?php echo e($messages->firstItem() ?? 0); ?>–<?php echo e($messages->lastItem() ?? 0); ?></b> trong <b><?php echo e($messages->total()); ?></b> liên hệ</span>
        <?php if(request()->hasAny(['q','status'])): ?><small>Kết quả đã được lọc</small><?php endif; ?>
    </div>
    <div class="table-wrap">
        <table class="user-table">
            <thead>
                <tr>
                    <th class="user-index">STT</th>
                    <th>Khách hàng</th>
                    <th>Liên hệ</th>
                    <th>Chủ đề</th>
                    <th>Tiêu đề</th>
                    <th>Nội dung</th>
                    <th>Trạng thái</th>
                    <th class="user-actions-head">Thao tác</th>
                </tr>
            </thead>
            <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $messages; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $msg): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <tr>
                <td class="user-index"><?php echo e(($messages->firstItem() ?? 1) + $loop->index); ?></td>
                <td>
                    <div class="user-identity">
                        <div>
                            <b><?php echo e($msg->name); ?></b>
                            <small><?php echo e($msg->created_at->format('d/m/Y H:i')); ?></small>
                        </div>
                    </div>
                </td>
                <td>
                    <span class="user-email"><i class="fa-solid fa-phone"></i><?php echo e($msg->phone); ?></span>
                    <?php if($msg->email): ?><span class="user-email"><i class="fa-regular fa-envelope"></i><?php echo e($msg->email); ?></span><?php endif; ?>
                    <?php if($msg->address): ?><span class="user-date"><small><?php echo e($msg->address); ?></small></span><?php endif; ?>
                </td>
                <td>
                    <?php if($msg->subject): ?>
                        <span class="user-role" style="width:fit-content;"><?php echo e($msg->subject); ?></span>
                    <?php else: ?>
                        <span style="color:#aaa;">—</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if($msg->title): ?>
                        <span style="font-size:13px;color:#374151;font-weight:500;"><?php echo e(Str::limit($msg->title, 40)); ?></span>
                    <?php else: ?>
                        <span style="color:#aaa;">—</span>
                    <?php endif; ?>
                </td>
                <td>
                    <span style="font-size:13px;color:#1f2937;line-height:1.4;">
                        <?php echo e(Str::limit($msg->message, 50)); ?>

                    </span>
                </td>
                <td>
                    <?php if($msg->status === 'new'): ?>
                        <span class="user-status" style="color:#f59e0b;background:#fef3c7;border:1px solid #fcd34d;">
                            <i style="background:#f59e0b;"></i> Mới
                        </span>
                    <?php elseif($msg->status === 'replied'): ?>
                        <span class="user-status" style="color:#10b981;background:#d1fae5;border:1px solid #6ee7b7;">
                            <i style="background:#10b981;"></i> Đã phản hồi
                        </span>
                    <?php else: ?>
                        <span class="user-status" style="color:#6b7280;background:#f3f4f6;border:1px solid #d1d5db;">
                            <i style="background:#6b7280;"></i> Đã xem
                        </span>
                    <?php endif; ?>
                </td>
                <td>
                    <div class="user-actions">
                        <a href="<?php echo e(route('admin.contact-messages.show',$msg)); ?>" title="Xem chi tiết">
                            <i class="fa-regular fa-eye"></i>
                        </a>
                        <form method="POST" action="<?php echo e(route('admin.contact-messages.destroy',$msg)); ?>"
                              onsubmit="return confirm('Xóa liên hệ này?')">
                            <?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?>
                            <button type="submit" title="Xóa">
                                <i class="fa-regular fa-trash-can"></i>
                            </button>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <tr>
                <td colspan="8">
                    <div class="user-empty">
                        <i class="fa-solid fa-envelope-open"></i>
                        <b>Không có liên hệ nào</b>
                        <span>Chưa có lời nhắn liên hệ từ khách hàng.</span>
                    </div>
                </td>
            </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if($messages->hasPages()): ?>
        <div class="user-pagination"><?php echo e($messages->links()); ?></div>
    <?php endif; ?>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\dean1665\resources\views/admin/contact-messages/index.blade.php ENDPATH**/ ?>