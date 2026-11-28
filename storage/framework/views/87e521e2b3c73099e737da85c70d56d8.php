<?php $__env->startSection('title','Liên hệ: '.$contactMessage->name); ?>
<?php $__env->startSection('content'); ?>

<div class="admin-title">
    <div>
        <h1><?php echo e($contactMessage->name); ?></h1>
        <p>Gửi lúc <?php echo e($contactMessage->created_at->format('d/m/Y H:i')); ?></p>
    </div>
    <a class="btn secondary" href="<?php echo e(route('admin.contact-messages.index')); ?>">
        <i class="fa-solid fa-arrow-left"></i> Quay lại
    </a>
</div>

<div class="admin-order-grid">
    
    <section class="panel">
        <h2>Thông tin liên hệ</h2>
        <dl class="contact-info-grid">
            <div class="info-row">
                <dt>Họ và tên</dt>
                <dd><?php echo e($contactMessage->name); ?></dd>
            </div>
            <div class="info-row">
                <dt>Số điện thoại</dt>
                <dd><a href="tel:<?php echo e($contactMessage->phone); ?>" style="color:#0b3d91;font-weight:600;"><?php echo e($contactMessage->phone); ?></a></dd>
            </div>
            <div class="info-row">
                <dt>Email</dt>
                <dd>
                    <?php if($contactMessage->email): ?>
                        <a href="mailto:<?php echo e($contactMessage->email); ?>" style="color:#0b3d91;font-weight:600;"><?php echo e($contactMessage->email); ?></a>
                    <?php else: ?> <span style="color:#aaa;">—</span> <?php endif; ?>
                </dd>
            </div>
            <?php if($contactMessage->address): ?>
            <div class="info-row">
                <dt>Địa chỉ</dt>
                <dd><?php echo e($contactMessage->address); ?></dd>
            </div>
            <?php endif; ?>
            <?php if($contactMessage->subject): ?>
            <div class="info-row">
                <dt>Chủ đề</dt>
                <dd><span class="user-role" style="background:#10b981;color:#fff;padding:4px 10px;border-radius:4px;font-size:12px;font-weight:600;"><?php echo e($contactMessage->subject); ?></span></dd>
            </div>
            <?php endif; ?>
            <?php if($contactMessage->title): ?>
            <div class="info-row">
                <dt>Tiêu đề</dt>
                <dd style="font-weight:600;color:#1f2937;"><?php echo e($contactMessage->title); ?></dd>
            </div>
            <?php endif; ?>
            <div class="info-row">
                <dt>Thông báo mail</dt>
                <dd>
                    <?php if($contactMessage->mail_sent_at): ?>
                        <span style="color:#10b981;font-weight:600;">✓ Đã gửi lúc <?php echo e($contactMessage->mail_sent_at->format('d/m/Y H:i')); ?></span>
                    <?php else: ?>
                        <span style="color:#f59e0b;font-weight:600;">⚠ Chưa gửi được</span>
                    <?php endif; ?>
                </dd>
            </div>
        </dl>

        <h2 style="margin-top:24px;padding-top:24px;border-top:1px solid #e5e7eb;">Nội dung</h2>
        <div class="message-content"><?php echo e($contactMessage->message); ?></div>

        
        <div style="margin-top:24px;padding-top:16px;border-top:1px solid #e5e7eb;">
            <form method="POST" action="<?php echo e(route('admin.contact-messages.destroy',$contactMessage)); ?>"
                  onsubmit="return confirm('Bạn có chắc muốn xóa liên hệ này không?')">
                <?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?>
                <button type="submit" class="btn" style="background:#dc3545;border-color:#dc3545;">
                    <i class="fa-solid fa-trash"></i> Xóa liên hệ này
                </button>
            </form>
        </div>
    </section>

    
    <aside>
        <form class="panel order-update-form" method="POST"
              action="<?php echo e(route('admin.contact-messages.update',$contactMessage)); ?>">
            <?php echo csrf_field(); ?> <?php echo method_field('PUT'); ?>
            <h2>Xử lý liên hệ</h2>
            <label class="field">
                Trạng thái
                <select name="status">
                    <option value="new"     <?php if($contactMessage->status==='new'): echo 'selected'; endif; ?>>🟡 Mới</option>
                    <option value="read"    <?php if($contactMessage->status==='read'): echo 'selected'; endif; ?>>🔵 Đã xem</option>
                    <option value="replied" <?php if($contactMessage->status==='replied'): echo 'selected'; endif; ?>>🟢 Đã phản hồi</option>
                </select>
            </label>
            <button class="btn" style="width:100%;margin-top:12px;">Cập nhật trạng thái</button>
        </form>

        <section class="panel" style="margin-top:16px;">
            <h2>Liên hệ nhanh</h2>
            <div style="display:flex;flex-direction:column;gap:10px;margin-top:12px;">
                <a href="tel:<?php echo e($contactMessage->phone); ?>"
                   style="display:flex;align-items:center;gap:8px;padding:10px 14px;background:#e7f4e9;color:#1a6e30;border-radius:6px;font-size:14px;font-weight:600;text-decoration:none;">
                    <i class="fa-solid fa-phone"></i> <?php echo e($contactMessage->phone); ?>

                </a>
                <?php if($contactMessage->email): ?>
                <a href="mailto:<?php echo e($contactMessage->email); ?>"
                   style="display:flex;align-items:center;gap:8px;padding:10px 14px;background:#e7f0ff;color:#1a3a9e;border-radius:6px;font-size:14px;font-weight:600;text-decoration:none;">
                    <i class="fa-solid fa-envelope"></i> <?php echo e($contactMessage->email); ?>

                </a>
                <?php endif; ?>
            </div>
        </section>
    </aside>
</div>

<style>
.contact-info-grid {
    display: flex;
    flex-direction: column;
    gap: 0;
    margin: 0;
}

.info-row {
    display: grid;
    grid-template-columns: 150px 1fr;
    gap: 16px;
    padding: 12px 0;
    border-bottom: 1px solid #e5e7eb;
}

.info-row:last-child {
    border-bottom: none;
}

.info-row dt {
    font-size: 13px;
    font-weight: 600;
    color: #6b7280;
    margin: 0;
}

.info-row dd {
    font-size: 14px;
    color: #1f2937;
    margin: 0;
}

.message-content {
    background: #f9fafb;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    padding: 16px;
    line-height: 1.7;
    white-space: pre-wrap;
    font-size: 14px;
    color: #374151;
    margin-top: 12px;
}
</style>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\dean1665\resources\views/admin/contact-messages/show.blade.php ENDPATH**/ ?>