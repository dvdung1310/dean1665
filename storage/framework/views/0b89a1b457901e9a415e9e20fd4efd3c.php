<?php $__env->startSection('title', 'Dean1665'); ?>
<?php $__env->startSection('content'); ?>

<?php if($banners->isNotEmpty()): ?>
<section class="banner-slider" data-banner-slider>
    <div class="banner-track"><?php $__currentLoopData = $banners; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $banner): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><article class="banner-slide banner-image-only <?php echo e($loop->first?'active':''); ?>"><img src="<?php echo e($banner->image->url); ?>" alt="Banner Dean1665" <?php if(!$loop->first): ?> loading="lazy" <?php endif; ?>></article><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div>
    <?php if($banners->count()>1): ?><button class="banner-arrow prev" type="button" aria-label="Ảnh trước"><i class="fa-solid fa-chevron-left"></i></button><button class="banner-arrow next" type="button" aria-label="Ảnh tiếp theo"><i class="fa-solid fa-chevron-right"></i></button><div class="banner-dots"><?php $__currentLoopData = $banners; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $banner): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><button class="<?php echo e($loop->first?'active':''); ?>" type="button" data-banner-index="<?php echo e($loop->index); ?>" aria-label="Ảnh <?php echo e($loop->iteration); ?>"></button><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div><?php endif; ?>
</section>
<?php endif; ?>

<section class="intro-home-section">
    <div class="container intro-home-grid">
        <?php ($introButtonText=$siteSettings['home.intro.button_text']??'Xem thêm'); ?>
        <?php ($introButtonUrl=$siteSettings['home.intro.button_url']??route('about')); ?>
        <div class="intro-home-copy">
            <span class="home-section-label">GIỚI THIỆU</span>
            <h1><?php echo e($siteSettings['home.intro.title']??'Kết nối giá trị Việt, hướng đến phát triển bền vững'); ?></h1>
            <div class="intro-home-content"><?php echo nl2br(e($siteSettings['home.intro.content']??'Dean1665 xây dựng một không gian chia sẻ thông tin, câu chuyện và những giá trị tích cực.')); ?></div>
            <?php if(filled($introButtonText)): ?><a class="intro-home-link intro-home-button" href="<?php echo e(filled($introButtonUrl)?$introButtonUrl:route('about')); ?>"><?php echo e($introButtonText); ?> <i class="fa-solid fa-arrow-right"></i></a><?php endif; ?>
        </div>
        <?php ($introMediaType=$siteSettings['home.intro.media_type']??'image'); ?>
        <?php ($introVideoUrl=$siteSettings['home.intro.video_url']??''); ?>
        <?php ($youtubeId=null); ?>
        <?php if($introVideoUrl && preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?v=|embed/|shorts/))([A-Za-z0-9_-]{6,})~',$introVideoUrl,$videoMatch)): ?><?php ($youtubeId=$videoMatch[1]); ?><?php endif; ?>
        <div class="intro-home-media">
            <?php if($introMediaType==='video' && filled($introVideoUrl)): ?>
                <?php if($youtubeId): ?><iframe src="https://www.youtube.com/embed/<?php echo e($youtubeId); ?>" title="Video giới thiệu" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe><?php else: ?><video controls preload="metadata" src="<?php echo e($introVideoUrl); ?>"></video><?php endif; ?>
            <?php elseif(filled($siteSettings['home.intro.image_url']??null)): ?>
                <img src="<?php echo e($siteSettings['home.intro.image_url']); ?>" alt="Giới thiệu Dean1665">
            <?php else: ?>
                <img src="<?php echo e(asset('images/home/gt_sp.png')); ?>" alt="Giới thiệu Dean1665">
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="home-values-section">
    <div class="container">
        <div class="home-section-heading"><div><span class="home-section-label">GIÁ TRỊ THEO ĐUỔI</span><h2>Điều chúng tôi luôn trân trọng</h2></div><p>Những nguyên tắc định hướng cách Dean1665 xây dựng nội dung và kết nối với cộng đồng.</p></div>
        <div class="home-values-grid">
            <article><span><i class="fa-regular fa-lightbulb"></i></span><h3>Chia sẻ kiến thức</h3><p>Nội dung rõ ràng, dễ tiếp cận và mang lại giá trị thực tế cho người đọc.</p></article>
            <article><span><i class="fa-solid fa-seedling"></i></span><h3>Phát triển bền vững</h3><p>Ưu tiên những câu chuyện và giải pháp hướng đến giá trị lâu dài.</p></article>
            <article><span><i class="fa-regular fa-handshake"></i></span><h3>Kết nối cộng đồng</h3><p>Tạo không gian để các ý tưởng tích cực được gặp gỡ và lan tỏa.</p></article>
        </div>
    </div>
</section>

<section class="home-news-section">
    <div class="container">
        <div class="home-section-heading news-heading"><div><span class="home-section-label">TIN TỨC &amp; SỰ KIỆN</span><h2>Nội dung mới nhất</h2></div><a href="<?php echo e(route('news.index')); ?>">Xem tất cả <i class="fa-solid fa-arrow-right"></i></a></div>
        <?php if($latestPosts->isNotEmpty()): ?>
        <div class="home-news-layout">
            <?php ($featuredPost=$latestPosts->first()); ?>
            <article class="home-news-featured">
                <a class="home-news-featured-image" href="<?php echo e(route('news.show',$featuredPost->slug)); ?>"><?php if($featuredPost->featuredImage): ?><img src="<?php echo e($featuredPost->featuredImage->url); ?>" alt="<?php echo e($featuredPost->title); ?>"><?php else: ?><span><i class="fa-regular fa-newspaper"></i></span><?php endif; ?></a>
                <div><time><?php echo e($featuredPost->published_at->format('d/m/Y')); ?></time><h3><a href="<?php echo e(route('news.show',$featuredPost->slug)); ?>"><?php echo e($featuredPost->title); ?></a></h3><p><?php echo e(Str::limit($featuredPost->excerpt,170)); ?></p><a class="news-read-link" href="<?php echo e(route('news.show',$featuredPost->slug)); ?>">Đọc bài viết <i class="fa-solid fa-arrow-right"></i></a></div>
            </article>
            <div class="home-news-list"><?php $__currentLoopData = $latestPosts->skip(1); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $post): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><article><a class="home-news-list-image" href="<?php echo e(route('news.show',$post->slug)); ?>"><?php if($post->featuredImage): ?><img src="<?php echo e($post->featuredImage->url); ?>" alt="<?php echo e($post->title); ?>"><?php else: ?><i class="fa-regular fa-newspaper"></i><?php endif; ?></a><div><time><?php echo e($post->published_at->format('d/m/Y')); ?></time><h3><a href="<?php echo e(route('news.show',$post->slug)); ?>"><?php echo e($post->title); ?></a></h3><p><?php echo e(Str::limit($post->excerpt,90)); ?></p></div></article><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div>
        </div>
        <?php else: ?><div class="empty">Tin tức đang được cập nhật.</div><?php endif; ?>
    </div>
</section>

<section class="home-contact-strip"><div class="container"><div><span class="home-section-label">KẾT NỐI CÙNG DEAN1665</span><h2>Bạn muốn tìm hiểu thêm hoặc hợp tác cùng chúng tôi?</h2></div><a href="<?php echo e(route('contact')); ?>">Liên hệ ngay <i class="fa-solid fa-arrow-right"></i></a></div></section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\dean1665\resources\views/home.blade.php ENDPATH**/ ?>