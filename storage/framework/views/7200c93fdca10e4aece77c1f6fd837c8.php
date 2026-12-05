<!doctype html>
<html lang="vi"><body style="font-family:Arial,sans-serif;color:#172b4d;line-height:1.6">
<h2 style="color:#F37322">Có liên hệ mới từ website</h2>
<p><b>Khách hàng:</b> <?php echo e($contactMessage->name); ?></p>
<p><b>Số điện thoại:</b> <a href="tel:<?php echo e($contactMessage->phone); ?>"><?php echo e($contactMessage->phone); ?></a></p>
<p><b>Email:</b> <?php echo e($contactMessage->email ?: 'Không cung cấp'); ?></p>
<p><b>Nội dung:</b></p>
<div style="padding:16px;background:#fff8f3;border-left:4px solid #F37322"><?php echo nl2br(e($contactMessage->message)); ?></div>
</body></html>
<?php /**PATH C:\xampp\htdocs\dean1665\resources\views/emails/contact-message.blade.php ENDPATH**/ ?>