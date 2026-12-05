<?php $__env->startSection('title', 'Liên hệ'); ?>
<?php $__env->startSection('content'); ?>

<?php
$contactAddress = setting('contact.address', 'Số 10 Đại Cồ Việt, Hà Nội');
$contactPhone = setting('contact.phone', '024-38691944');
$contactEmail = setting('contact.email', 'info@dean1665.vn');
$contactMapEmbed = setting('contact.map_embed', '');
$contactDescription = setting('contact.description', 'Với kinh nghiệm hoạt động trong lĩnh vực nông sản, chúng tôi cam kết mang đến sản phẩm chất lượng cao, phục vụ nhu cầu khách hàng. Hãy liên hệ với chúng tôi ngay hôm nay!');

// Default map if no embed set
if (empty($contactMapEmbed)) {
$contactMapEmbed = '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3724.4868890234!2d105.8253844!3d21.0122287!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3135ab8c600bfc3d%3A0x68130c2a66c1aa4c!2zVHLGsOG7nW5nIMSQ4bqhaSBo4buNYyBOZ29haSBUaMawxqFuZw!5e0!3m2!1svi!2s!4v1234567890123" frameborder="0" allowfullscreen loading="lazy"></iframe>';
}
?>

<style>
    body {
        background: #fff !important
    }

    .contact-container {
        max-width: 1200px;
        margin: 30px auto;
        padding: 0 20px;
        background: #fff !important
    }

    .contact-grid {
        display: grid;
        grid-template-columns: 1fr 380px;
        gap: 30px;
        align-items: start;
        background: #fff !important
    }

    .contact-map-section {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        padding: 30px;
        box-shadow: 0 0 10px rgba(0, 0, 0, 0.2)
    }

    .contact-map {
        width: 100%;
        height: 300px;
        border-radius: 8px;
        margin-bottom: 20px;
        overflow: hidden
    }

    .contact-map iframe {
        width: 100%;
        height: 100%;
        border: 0
    }

    .contact-info {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 20px;
        margin-top: 20px
    }

    .contact-info-item {
        text-align: center;
        padding: 30px 20px;
        background: rgb(240, 240, 240);
        border-radius: 8px;
        border: 1px solid rgb(225, 225, 225);
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        box-shadow: 0 0 10px rgba(0, 0, 0, 0.2)
    }

    .contact-info-item i {
        font-size: 40px;
        color: #F37322;
        margin-bottom: 12px;
        display: block
    }

    .contact-info-item h3 {
        font-size: 15px;
        font-weight: 700;
        color: #1a1a1a;
        margin: 0 0 10px;
        text-transform: uppercase
    }

    .contact-info-item p {
        font-size: 14px;
        color: #666;
        margin: 0;
        line-height: 1.5
    }

    .contact-form-section {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        padding: 30px
    }
    .contact-form-section h2 {
        font-size: 18px;
        font-weight: 700;
        color: #1a1a1a;
        margin: 0 0 20px;
        padding-bottom: 12px;
        border-bottom: 2px solid #F37322
    }

    .contact-form .field {
        margin-bottom: 16px
    }

    .contact-form .field label {
        display: block;
        font-size: 13px;
        font-weight: 600;
        color: #374151;
        margin-bottom: 6px
    }

    .contact-form .field input,
    .contact-form .field select,
    .contact-form .field textarea {
        width: 100%;
        padding: 10px 12px;
        background: rgb(245, 245, 245) !important;
        color: #495057 !important;
        border: 1px solid #ced4da !important;
        border-radius: 6px;
        font-size: 14px;
        transition: border .2s, background .2s
    }

    .contact-form .field input:focus,
    .contact-form .field textarea:focus,
    .contact-form .field select:focus {
        outline: 0;
        border-color: #0b3d91 !important;
        background: #fff !important
    }

    .contact-form .field-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px
    }

    .contact-form .error-msg {
        color: #dc2626;
        font-size: 12px;
        margin-top: 4px;
        display: block
    }

    .contact-form .btn-submit {
        background: #F37322;
        color: #fff;
        border: 0;
        padding: 12px 24px;
        border-radius: 6px;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        width: 100%;
        transition: background .2s;
        position: relative
    }

    .contact-form .btn-submit:hover:not(:disabled) {
        background: #d85f1a
    }

    .contact-form .btn-submit:disabled {
        opacity: 0.7;
        cursor: not-allowed
    }

    .contact-form .btn-submit .spinner {
        display: none;
        width: 16px;
        height: 16px;
        border: 2px solid rgba(255, 255, 255, 0.3);
        border-top-color: #fff;
        border-radius: 50%;
        animation: spin 0.6s linear infinite;
        margin-right: 8px
    }

    .contact-form .btn-submit.loading .spinner {
        display: inline-block
    }

    @keyframes spin {
        to {
            transform: rotate(360deg)
        }
    }

    .contact-form .success-msg {
        background: #d1fae5;
        color: #065f46;
        padding: 16px 20px;
        border-radius: 8px;
        margin-bottom: 20px;
        font-size: 15px;
        font-weight: 600;
        border: 2px solid #10b981;
        animation: slideDown 0.3s ease-out
    }

    .contact-form .error-msg {
        background: #fee2e2;
        color: #dc2626;
        padding: 16px 20px;
        border-radius: 8px;
        margin-bottom: 20px;
        font-size: 15px;
        font-weight: 600;
        border: 2px solid #ef4444
    }

    @keyframes slideDown {
        from {
            opacity: 0;
            transform: translateY(-10px)
        }

        to {
            opacity: 1;
            transform: translateY(0)
        }
    }

    .related-posts {
        position: sticky;
        top: 100px
    }

    .related-posts h2 {
        font-size: 18px;
        font-weight: 700;
        color: #1a1a1a;
        margin: 0 0 20px;
        padding-bottom: 12px;
        border-bottom: 2px solid #F37322
    }

    .related-post {
        display: flex;
        gap: 12px;
        padding-bottom: 16px !important;
        margin-bottom: 16px !important;
        border-bottom: 1px solid #f0f0f0;
        box-shadow: 0 0 10px rgba(0, 0, 0, 0.2);
        padding: 12px;
        border-radius: 8px;
        background: #fff
    }

    .related-post:last-child {
        border: 0;
        margin-bottom: 0;
        padding-bottom: 0
    }

    .related-post img {
        width: 90px;
        height: 70px;
        object-fit: cover;
        border-radius: 6px;
        flex-shrink: 0
    }

    .related-post-content h3 {
        margin: 0 0 6px;
        font-size: 14px;
        line-height: 1.4
    }

    .related-post-content h3 a {
        color: #1a1a1a;
        text-decoration: none;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden
    }

    .related-post-content h3 a:hover {
        color: #F37322
    }

    .related-post-meta {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 12px;
        color: #999
    }

    @media(max-width:1024px) {
        .contact-grid {
            grid-template-columns: 1fr
        }

        .related-posts {
            position: static;
            margin-top: 30px
        }
    }

    @media(max-width:768px) {
        .contact-info {
            grid-template-columns: 1fr
        }

        .contact-form .field-row {
            grid-template-columns: 1fr
        }
    }
</style>

<div class="contact-container" style="background:#fff!important;">
    <div class="contact-grid" style="background:#fff!important;">
        <div style="background:#fff!important;">
            
            <div class="contact-map-section" style="background:#fff!important;">
                <div class="contact-map">
                    <?php echo $contactMapEmbed; ?>

                </div>

                <p style="font-size:14px;color:#666;line-height:1.6;margin-bottom:20px;">
                    <?php echo e($contactDescription); ?>

                </p>

                <div class="contact-info">
                    <div class="contact-info-item">
                        <i class="fa-solid fa-location-dot"></i>
                        <h3>ĐỊA CHỈ</h3>
                        <p><?php echo e($contactAddress); ?></p>
                    </div>
                    <div class="contact-info-item">
                        <i class="fa-solid fa-phone"></i>
                        <h3>SĐT</h3>
                        <p><?php echo e($contactPhone); ?></p>
                    </div>
                    <div class="contact-info-item">
                        <i class="fa-solid fa-envelope"></i>
                        <h3>EMAIL</h3>
                        <p><?php echo e($contactEmail); ?></p>
                    </div>
                </div>
            </div>

            
            <div class="contact-form-section" style="margin-top:30px;background:#fff!important;">
                <h2>GỬI PHẢN HỒI</h2>

                <?php if(session('contact_success')): ?>
                <div class="success-msg" style="display:flex;align-items:center;gap:10px;">
                    <i class="fa-solid fa-circle-check" style="font-size:20px;"></i>
                    <span><?php echo e(session('contact_success')); ?></span>
                </div>
                <?php endif; ?>

                <?php if($errors->any()): ?>
                <div class="error-msg" style="background:#fee;color:#c00;padding:12px;border-radius:6px;margin-bottom:16px;font-size:14px;">
                    <i class="fa-solid fa-circle-exclamation"></i> <?php echo e($errors->first()); ?>

                </div>
                <?php endif; ?>

                <form class="contact-form" method="POST" action="<?php echo e(route('contact.store')); ?>">
                    <?php echo csrf_field(); ?>

                    <div class="field-row">
                        <div class="field">
                            <label>Họ và tên</label>
                            <input type="text" name="name" value="<?php echo e(old('name')); ?>" placeholder="Họ và tên" required>
                            <?php $__errorArgs = ['name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="error-msg"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>
                        <div class="field">
                            <label>Email</label>
                            <input type="email" name="email" value="<?php echo e(old('email')); ?>" placeholder="Email">
                            <?php $__errorArgs = ['email'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="error-msg"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>
                    </div>

                    <div class="field-row">
                        <div class="field">
                            <label>Điện thoại</label>
                            <input type="text" name="phone" value="<?php echo e(old('phone')); ?>" placeholder="Điện thoại" required>
                            <?php $__errorArgs = ['phone'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="error-msg"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>
                        <div class="field">
                            <label>Địa chỉ</label>
                            <input type="text" name="address" value="<?php echo e(old('address')); ?>" placeholder="Địa chỉ">
                        </div>
                    </div>

                    <div class="field-row">
                        <div class="field">
                            <label>Chọn chủ đề</label>
                            <select name="subject">
                                <option value="">Chủ đề bạn quan tâm</option>
                                <option value="Hỏi về sản phẩm" <?php echo e(old('subject')=='Hỏi về sản phẩm' ? 'selected' : ''); ?>>Hỏi về sản phẩm</option>
                                <option value="Hợp tác kinh doanh" <?php echo e(old('subject')=='Hợp tác kinh doanh' ? 'selected' : ''); ?>>Hợp tác kinh doanh</option>
                                <option value="Khiếu nại" <?php echo e(old('subject')=='Khiếu nại' ? 'selected' : ''); ?>>Khiếu nại</option>
                                <option value="Khác" <?php echo e(old('subject')=='Khác' ? 'selected' : ''); ?>>Khác</option>
                            </select>
                        </div>
                        <div class="field">
                            <label>Tiêu đề</label>
                            <input type="text" name="title" value="<?php echo e(old('title')); ?>" placeholder="Tiêu đề">
                        </div>
                    </div>

                    <div class="field">
                        <label>Nội dung</label>
                        <textarea name="message" rows="6" placeholder="Nội dung" required><?php echo e(old('message')); ?></textarea>
                        <?php $__errorArgs = ['message'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="error-msg"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </div>

                    
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:20px;margin-top:20px;">
                        <div>
                            <div class="g-recaptcha" data-sitekey="<?php echo e(env('RECAPTCHA_SITE_KEY')); ?>"></div>
                            <?php $__errorArgs = ['g-recaptcha-response'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                <span class="error-msg" style="display:block;margin-top:8px;"><?php echo e($message); ?></span>
                            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>
                        <button type="submit" class="btn-submit" style="width:auto;padding:12px 40px;">
                            <span class="spinner"></span>
                            <span class="btn-text">GỬI ĐI</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        
        <aside class="related-posts">
            <div class="contact-form-section sidebar-box">
                <h2>📰 Tin xem nhiều</h2>
                <?php
                $popularPosts = \App\Models\Post::with('featuredImage')
                ->published()
                ->orderBy('views', 'desc')
                ->take(10)
                ->get();
                ?>

                <?php if($popularPosts->count()): ?>
                <?php $__currentLoopData = $popularPosts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <article class="related-post">
                    <a href="<?php echo e(route('news.show', $item->slug)); ?>" style="flex-shrink:0;">
                        <?php if($item->featuredImage): ?>
                        <img src="<?php echo e($item->featuredImage->url); ?>" alt="<?php echo e($item->title); ?>">
                        <?php else: ?>
                        <div style="width:90px;height:70px;background:#f5f5f5;display:flex;align-items:center;justify-content:center;border-radius:6px;font-size:28px;">📰</div>
                        <?php endif; ?>
                    </a>
                    <div class="related-post-content">
                        <h3><a href="<?php echo e(route('news.show', $item->slug)); ?>"><?php echo e($item->title); ?></a></h3>
                        <div class="related-post-meta">
                            <span><i class="fa-regular fa-calendar"></i> <?php echo e($item->published_at->format('d/m/Y H:i')); ?></span>
                        </div>
                    </div>
                </article>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <?php else: ?>
                <p style="text-align:center;color:#999;padding:20px 0;">Chưa có bài viết</p>
                <?php endif; ?>
            </div>
        </aside>
    </div>
</div>

<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
<script src="https://www.google.com/recaptcha/api.js" async defer></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.querySelector('.contact-form');
        const submitBtn = form?.querySelector('.btn-submit');

        if (form && submitBtn) {
            form.addEventListener('submit', function(e) {
                // Add loading state
                submitBtn.disabled = true;
                submitBtn.classList.add('loading');

                const btnText = submitBtn.querySelector('.btn-text');
                if (btnText) {
                    btnText.textContent = 'Đang gửi...';
                }
            });
        }

        // Show success message if exists
        const successMsg = document.querySelector('.success-msg');
        if (successMsg) {
            // Scroll to message
            successMsg.scrollIntoView({
                behavior: 'smooth',
                block: 'center'
            });

            // Auto hide after 8 seconds
            setTimeout(() => {
                successMsg.style.opacity = '0';
                successMsg.style.transition = 'opacity 0.5s';
                setTimeout(() => successMsg.remove(), 500);
            }, 8000);
        }
    });
</script>
<?php $__env->stopPush(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\dean1665\resources\views/contact.blade.php ENDPATH**/ ?>