<?php $__env->startSection('title','Liên hệ khách hàng'); ?>
<?php $__env->startSection('content'); ?>
<div class="admin-title"><div><h1>Liên hệ khách hàng</h1><p>Lời nhắn gửi từ biểu mẫu liên hệ trên website.</p></div></div>
<section class="panel">
    <form class="order-filters"><input name="q" value="<?php echo e(request('q')); ?>" placeholder="Tên, số điện thoại hoặc email"><select name="status"><option value="">Tất cả trạng thái</option><option value="new" <?php if(request('status')==='new'): echo 'selected'; endif; ?>>Mới</option><option value="read" <?php if(request('status')==='read'): echo 'selected'; endif; ?>>Đã xem</option><option value="replied" <?php if(request('status')==='replied'): echo 'selected'; endif; ?>>Đã phản hồi</option></select><button class="btn">Lọc</button></form>
    <div class="table-wrap"><table><thead><tr><th>Khách hàng</th><th>Liên hệ</th><th>Nội dung</th><th>Email thông báo</th><th>Trạng thái</th><th></th></tr></thead><tbody>
    <?php $__empty_1 = true; $__currentLoopData = $messages; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $message): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><tr><td><b><?php echo e($message->name); ?></b><small><?php echo e($message->created_at->format('d/m/Y H:i')); ?></small></td><td><b><?php echo e($message->phone); ?></b><small><?php echo e($message->email ?: 'Không có email'); ?></small></td><td><?php echo e(Str::limit($message->message, 80)); ?></td><td><span class="badge <?php echo e($message->mail_sent_at?'on':'warn'); ?>"><?php echo e($message->mail_sent_at?'Đã gửi':'Chưa gửi'); ?></span></td><td><span class="badge <?php echo e($message->status==='new'?'warn':'on'); ?>"><?php echo e(['new'=>'Mới','read'=>'Đã xem','replied'=>'Đã phản hồi'][$message->status]); ?></span></td><td class="actions"><a href="<?php echo e(route('admin.contact-messages.show',$message)); ?>">Chi tiết</a></td></tr>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><tr><td colspan="6" class="empty">Chưa có lời nhắn liên hệ.</td></tr><?php endif; ?>
    </tbody></table></div><?php echo e($messages->links()); ?>

</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\dean1665\resources\views/admin/contact-messages/index.blade.php ENDPATH**/ ?>