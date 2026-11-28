<?php $__env->startSection('title','Tin tức & Sự kiện'); ?>
<?php $__env->startSection('content'); ?>
<section class="section container news-index-section">
    <?php if($posts->count()): ?>
        <div class="news-4col-grid">
            <?php $__currentLoopData = $posts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $post): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <article class="news-4col-card">
                <a class="news-4col-image" href="<?php echo e(route('news.show', $post->slug)); ?>">
                    <?php if($post->featuredImage): ?>
                        <img src="<?php echo e($post->featuredImage->url); ?>" alt="<?php echo e($post->featuredImage->alt_text ?: $post->title); ?>" loading="lazy">
                    <?php else: ?>
                        <span class="news-4col-placeholder"><i class="fa-regular fa-newspaper"></i></span>
                    <?php endif; ?>
                </a>
                <div class="news-4col-body">
                    <h3 class="news-4col-title">
                        <a href="<?php echo e(route('news.show', $post->slug)); ?>"><?php echo e($post->title); ?></a>
                    </h3>
                    <div class="news-4col-meta">
                        <time><i class="fa-regular fa-clock"></i> <?php echo e($post->published_at->format('d/m/Y H:i')); ?></time>
                        <span><i class="fa-regular fa-eye"></i> <?php echo e(number_format($post->views ?? 0)); ?> lượt xem</span>
                    </div>
                    <a class="news-4col-link" href="<?php echo e(route('news.show', $post->slug)); ?>">Xem chi tiết →</a>
                </div>
            </article>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
        <div class="news-pagination"><?php echo e($posts->links()); ?></div>
    <?php else: ?>
        <div class="empty">Tin tức đang được cập nhật.</div>
    <?php endif; ?>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\dean1665\resources\views/news/index.blade.php ENDPATH**/ ?>