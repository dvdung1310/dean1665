<?php $__env->startSection('title', 'Giới thiệu - Dean1665'); ?>

<?php $__env->startSection('content'); ?>
<?php if($banners->isNotEmpty()): ?>
<section class="banner-slider" data-banner-slider>
    <div class="banner-track">
        <?php $__currentLoopData = $banners; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $banner): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <article class="banner-slide <?php echo e($loop->first?'active':''); ?> <?php echo e($banner->text_color==='light'?'text-light':''); ?> <?php echo e($banner->display_mode==='image_only'?'banner-image-only':''); ?>" style="background-image:url('<?php echo e($banner->image->url); ?>')">
            <?php if($banner->display_mode!=='image_only'): ?><div class="banner-overlay"></div><div class="container"><div class="banner-copy"><?php if($banner->eyebrow): ?><span><i class="fa-solid fa-leaf"></i> <?php echo e($banner->eyebrow); ?></span><?php endif; ?><h1><?php echo e($banner->title); ?></h1><?php if($banner->subtitle): ?><h2><?php echo e($banner->subtitle); ?></h2><?php endif; ?> <?php if($banner->description): ?><p><?php echo e($banner->description); ?></p><?php endif; ?> <?php if($banner->button_label): ?><a class="btn" href="<?php echo e($banner->button_url?:route('contact')); ?>"><?php echo e($banner->button_label); ?> <i class="fa-solid fa-arrow-right"></i></a><?php endif; ?></div></div><?php endif; ?>
        </article>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
    <?php if($banners->count()>1): ?><button class="banner-arrow prev" type="button" aria-label="Banner trước"><i class="fa-solid fa-chevron-left"></i></button><button class="banner-arrow next" type="button" aria-label="Banner tiếp theo"><i class="fa-solid fa-chevron-right"></i></button><div class="banner-dots"><?php $__currentLoopData = $banners; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $banner): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><button class="<?php echo e($loop->first?'active':''); ?>" type="button" data-banner-index="<?php echo e($loop->index); ?>" aria-label="Banner <?php echo e($loop->iteration); ?>"></button><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div><?php endif; ?>
</section>
<?php else: ?>
<section class="about-new-hero">
    <div class="container about-new-hero-grid">
        <div class="about-new-copy">
            <span class="about-kicker"><i class="fa-solid fa-leaf"></i> Câu chuyện Dean1665</span>
            <h1>Gìn giữ tinh hoa<br><strong>nông sản Việt</strong></h1>
            <p>Chúng tôi kết nối những vùng nguyên liệu tử tế với người tiêu dùng, để mỗi sản phẩm đến tay bạn đều rõ nguồn gốc, trọn vị tự nhiên và chứa đựng niềm tự hào quê hương.</p>
            <div class="about-actions">
                <a class="about-primary" href="<?php echo e(route('contact')); ?>">Liên hệ với chúng tôi <i class="fa-solid fa-arrow-right"></i></a>
                <a class="about-secondary" href="<?php echo e(route('contact')); ?>"><i class="fa-solid fa-phone"></i> Liên hệ chúng tôi</a>
            </div>
        </div>
        <div class="about-new-visual" aria-hidden="true">
            <div class="about-visual-main"><i class="fa-solid fa-seedling"></i></div>
            <div class="about-floating-card card-origin"><i class="fa-solid fa-location-dot"></i><span><b>Nguồn gốc rõ ràng</b><small>Từ vùng trồng uy tín</small></span></div>
            <div class="about-floating-card card-quality"><i class="fa-solid fa-shield-heart"></i><span><b>Chất lượng chọn lọc</b><small>An tâm mỗi ngày</small></span></div>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="about-stats">
    <div class="container">
        <article><i class="fa-solid fa-map-location-dot"></i><div><strong>30+</strong><span>Tỉnh thành đồng hành</span></div></article>
        <article><i class="fa-solid fa-box-open"></i><div><strong>100+</strong><span>Sản phẩm chọn lọc</span></div></article>
        <article><i class="fa-solid fa-users"></i><div><strong>5.000+</strong><span>Khách hàng tin chọn</span></div></article>
        <article><i class="fa-solid fa-truck-fast"></i><div><strong>Toàn quốc</strong><span>Giao hàng tận nơi</span></div></article>
    </div>
</section>

<section class="about-new-story container">
    <div class="about-story-visual">
        <img src="<?php echo e(asset('images/home/gt_sp.png')); ?>" alt="Nông sản Việt từ nguồn nguyên liệu tử tế">
        <span><i class="fa-solid fa-heart"></i> Tử tế từ nguồn nguyên liệu</span>
    </div>
    <div class="about-story-content">
        <span class="about-kicker"><i class="fa-solid fa-book-open"></i> Khởi nguồn từ sự tử tế</span>
        <h2>Mỗi sản phẩm là một câu chuyện về đất và người</h2>
        <p>Nông sản ngon không chỉ đến từ giống cây tốt, mà còn được tạo nên bởi thổ nhưỡng, bàn tay cần mẫn và sự tôn trọng tự nhiên. Vì vậy, chúng tôi dành thời gian tìm hiểu từng vùng trồng, lựa chọn những đối tác có cùng cam kết về chất lượng.</p>
        <p>Từ thu hoạch, sơ chế đến đóng gói và vận chuyển, mỗi công đoạn đều được chăm chút để sản phẩm giữ được hương vị đặc trưng khi đến với gia đình Việt.</p>
        <div class="about-checks">
            <span><i class="fa-solid fa-circle-check"></i> Chọn lọc kỹ lưỡng</span>
            <span><i class="fa-solid fa-circle-check"></i> Minh bạch nguồn gốc</span>
            <span><i class="fa-solid fa-circle-check"></i> Đóng gói chỉn chu</span>
        </div>
    </div>
</section>

<section class="about-mission">
    <div class="container about-mission-grid">
        <article><div class="about-icon"><i class="fa-solid fa-bullseye"></i></div><span>Sứ mệnh</span><h3>Đưa nông sản Việt đến gần hơn với mọi gia đình</h3><p>Tạo một cầu nối đáng tin cậy, nơi khách hàng dễ dàng tìm thấy sản phẩm ngon, an toàn và mang đậm bản sắc từng vùng miền.</p></article>
        <article><div class="about-icon"><i class="fa-solid fa-eye"></i></div><span>Tầm nhìn</span><h3>Trở thành địa chỉ nông sản Việt được tin yêu</h3><p>Xây dựng hệ sinh thái bền vững, cùng nhà sản xuất địa phương nâng cao giá trị và lan tỏa niềm tự hào hàng Việt.</p></article>
    </div>
</section>

<section class="about-values-new container">
    <div class="about-center-head"><span class="about-kicker"><i class="fa-solid fa-gem"></i> Giá trị chúng tôi theo đuổi</span><h2>Tử tế trong từng lựa chọn</h2><p>Không chỉ bán sản phẩm, chúng tôi muốn kiến tạo một chuỗi giá trị có trách nhiệm với khách hàng, nhà nông và cộng đồng.</p></div>
    <div class="about-value-new-grid">
        <article><div class="about-icon"><i class="fa-solid fa-medal"></i></div><h3>Chất lượng thật</h3><p>Ưu tiên chất lượng thực tế và hương vị tự nhiên thay vì những lời quảng cáo hào nhoáng.</p></article>
        <article><div class="about-icon"><i class="fa-solid fa-magnifying-glass-location"></i></div><h3>Minh bạch</h3><p>Cung cấp thông tin rõ ràng để khách hàng an tâm trong từng quyết định mua sắm.</p></article>
        <article><div class="about-icon"><i class="fa-solid fa-handshake-angle"></i></div><h3>Đồng hành</h3><p>Hợp tác công bằng, lâu dài và cùng người sản xuất địa phương phát triển bền vững.</p></article>
        <article><div class="about-icon"><i class="fa-solid fa-heart-circle-check"></i></div><h3>Tận tâm</h3><p>Lắng nghe, hỗ trợ nhanh chóng và trân trọng mọi trải nghiệm của khách hàng.</p></article>
    </div>
</section>

<section class="about-process-new">
    <div class="container">
        <div class="about-center-head"><span class="about-kicker"><i class="fa-solid fa-route"></i> Hành trình nông sản sạch</span><h2>Từ vùng nguyên liệu đến bàn ăn</h2></div>
        <div class="about-process-grid">
            <article><b>01</b><span><i class="fa-solid fa-plant-wilt"></i></span><h3>Chọn vùng nguyên liệu</h3><p>Hợp tác cùng nhà vườn và đơn vị sản xuất uy tín.</p></article>
            <article><b>02</b><span><i class="fa-solid fa-clipboard-check"></i></span><h3>Kiểm soát chất lượng</h3><p>Sàng lọc cẩn thận theo đặc tính từng sản phẩm.</p></article>
            <article><b>03</b><span><i class="fa-solid fa-box"></i></span><h3>Đóng gói chỉn chu</h3><p>Giữ sản phẩm sạch, an toàn và trọn vẹn hương vị.</p></article>
            <article><b>04</b><span><i class="fa-solid fa-truck-fast"></i></span><h3>Giao tận tay bạn</h3><p>Vận chuyển nhanh chóng và hỗ trợ khách hàng tận tâm.</p></article>
        </div>
    </div>
</section>

<section class="about-new-cta">
    <div class="container"><div><span>CÙNG LAN TỎA GIÁ TRỊ VIỆT</span><h2>Sẵn sàng đồng hành cùng chúng tôi?</h2><p>Hãy liên hệ để cùng xây dựng những giá trị bền vững.</p></div><div><a href="<?php echo e(route('contact')); ?>">Liên hệ hợp tác <i class="fa-solid fa-arrow-right"></i></a></div></div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\dean1665\resources\views/about.blade.php ENDPATH**/ ?>