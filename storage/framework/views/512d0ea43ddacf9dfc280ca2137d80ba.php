<?php $__env->startSection('title',$post->title); ?>
<?php $__env->startSection('content'); ?>
<style>
    .post-toc{margin:0 0 35px;padding:22px 25px;border:1px solid #f0ded2;border-left:4px solid #F37322;background:#fff8f3}
    .post-toc h2{margin:0 0 12px;color:#F37322;font:700 20px 'Be Vietnam Pro',sans-serif}
    .post-toc ol{margin:0;padding-left:22px}.post-toc li{margin:8px 0;color:#F37322;font-size:13px;line-height:1.5}
    .post-toc li.toc-level-3{margin-left:20px;font-size:12px}.post-toc a:hover{text-decoration:underline}
    .post-content h2,.post-content h3{scroll-margin-top:110px}
    
    /* Attachments styling */
    .post-attachments-images a:hover{transform:translateY(-4px);box-shadow:0 8px 20px rgba(0,0,0,.15)}
    .post-attachments-pdfs a:hover{background:#d85f1a}
    
    /* Responsive 2-column layout */
    @media(max-width:1024px){
        .container[style*="grid-template-columns"]{grid-template-columns:1fr!important;}
        aside[style*="position:sticky"]{position:static!important;margin-top:30px;}
    }
    
    @media(max-width:768px){
        .post-detail[style]{padding:24px!important;}
        .post-attachments-images div{grid-template-columns:repeat(auto-fill,minmax(150px,1fr))!important;gap:12px!important}
        .post-attachments-images a img{height:150px!important}
        .post-attachments-videos div{grid-template-columns:1fr!important}
        .post-attachments-pdfs iframe{height:400px!important}
    }
    @media(max-width:560px){.post-toc{padding:18px 16px}.post-toc li.toc-level-3{margin-left:10px}}
</style>
<div class="container breadcrumb"><a href="<?php echo e(route('home')); ?>">Trang chủ</a> / <a href="<?php echo e(route('news.index')); ?>">Kiến thức &amp; Tin tức</a> / <?php echo e(Str::limit($post->title,55)); ?></div>

<div class="container" style="display:grid;grid-template-columns:1fr 380px;gap:30px;margin:30px auto;align-items:start;">
    
    
    <article class="post-detail" style="background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:0px 40px 40px 40px;box-shadow:0 4px 12px rgba(0,0,0,0.08);">
        
        <header>
            <h1 style="font-size:28px;font-weight:700;line-height:1.3;color:#1a1a1a;margin:0 0 16px 0;text-transform:uppercase; text-align: left;">
                <?php echo e($post->title); ?>

            </h1>
            <div style="display:flex;align-items:center;gap:24px;font-size:14px;color:#6b7280;margin-top:12px;">
                <div style="display:flex;align-items:center;gap:6px;">
                    <i class="fa-regular fa-calendar" style="color:#F37322;"></i>
                    <span><?php echo e($post->published_at ? ($post->published_at->format('l') === 'Thursday' ? 'Thứ sáu' : 'Thứ ' . ($post->published_at->dayOfWeek + 1)) . ' - ' . $post->published_at->format('d/m/Y H:i') : 'Chưa đăng'); ?></span>
                </div>
                <div style="display:flex;align-items:center;gap:6px;">
                    <i class="fa-regular fa-eye" style="color:#F37322;"></i>
                    <span><?php echo e(number_format($post->views ?? 0)); ?> lượt xem</span>
                </div>
            </div>
        </header>

        <?php if($post->excerpt): ?>
        <p style="font-size:15px;line-height:1.6;color:#4b5563;margin:0 0 24px 0;font-style:italic;padding:16px 20px;background:#f9fafb;border-left:4px solid #F37322;border-radius:4px;">
            <?php echo e($post->excerpt); ?>

        </p>
        <?php endif; ?>

        <nav class="post-toc" id="post-toc" aria-label="Mục lục bài viết" hidden><h2>Mục lục bài viết</h2><ol></ol></nav>
        <div class="post-content ck-content" id="post-content-detail"><?php echo $post->content; ?></div>
        
        
        <?php if($post->video_embed_url): ?>
        <section class="post-embed-video" style="margin:40px 0;">
            <h2 style="font-size:20px;font-weight:700;color:#1a1a1a;margin:0 0 20px;padding-bottom:12px;border-bottom:3px solid #F37322;display:flex;align-items:center;gap:8px;"><i class="fa-solid fa-video" style="color:#F37322;"></i> Video liên quan</h2>
            <div style="position:relative;width:100%;padding-bottom:56.25%;background:#000;border-radius:8px;overflow:hidden;">
                <iframe src="<?php echo e($post->video_embed_url); ?>" 
                        style="position:absolute;top:0;left:0;width:100%;height:100%;border:0;" 
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                        allowfullscreen></iframe>
            </div>
        </section>
        <?php endif; ?>
        
        
        <?php if($post->attachments && $post->attachments->count()): ?>
            <?php
                $images = $post->attachments->filter(fn($a) => str_starts_with($a->mime_type, 'image/'));
                $videos = $post->attachments->filter(fn($a) => str_starts_with($a->mime_type, 'video/'));
                $pdfs = $post->attachments->filter(fn($a) => $a->mime_type === 'application/pdf');
            ?>
            
            
            <?php if($images->count()): ?>
            <section class="post-attachments-images" style="margin:40px 0;">
                <h2 style="font-size:20px;font-weight:700;color:#1a1a1a;margin:0 0 20px;padding-bottom:12px;border-bottom:3px solid #F37322;display:flex;align-items:center;gap:8px;"><i class="fa-solid fa-image" style="color:#F37322;"></i> Hình ảnh đính kèm</h2>
                <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:16px;">
                    <?php $__currentLoopData = $images; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $image): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <a href="<?php echo e($image->url); ?>" target="_blank" style="display:block;border:1px solid #e5e7eb;border-radius:8px;overflow:hidden;transition:transform .2s,box-shadow .2s;">
                        <img src="<?php echo e($image->url); ?>" alt="<?php echo e($image->alt_text ?: $image->name); ?>" 
                             style="width:100%;height:200px;object-fit:cover;display:block;">
                    </a>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            </section>
            <?php endif; ?>
            
            
            <?php if($videos->count()): ?>
            <section class="post-attachments-videos" style="margin:40px 0;">
                <h2 style="font-size:20px;font-weight:700;color:#1a1a1a;margin:0 0 20px;padding-bottom:12px;border-bottom:3px solid #F37322;">🎬 Video đính kèm</h2>
                <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(400px,1fr));gap:20px;">
                    <?php $__currentLoopData = $videos; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $video): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div style="border:1px solid #e5e7eb;border-radius:8px;overflow:hidden;background:#000;">
                        <video controls style="width:100%;max-height:400px;display:block;" preload="metadata">
                            <source src="<?php echo e($video->url); ?>" type="<?php echo e($video->mime_type); ?>">
                            Trình duyệt không hỗ trợ video.
                        </video>
                        <?php if($video->name): ?>
                        <div style="padding:10px 12px;background:#fff;font-size:13px;color:#666;">
                            <?php echo e($video->name); ?>

                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            </section>
            <?php endif; ?>
            
            
            <?php if($pdfs->count()): ?>
            <section class="post-attachments-pdfs" style="margin:40px 0;">
                <h2 style="font-size:20px;font-weight:700;color:#1a1a1a;margin:0 0 20px;padding-bottom:12px;border-bottom:3px solid #F37322;display:flex;align-items:center;gap:8px;"><i class="fa-solid fa-file-pdf" style="color:#F37322;"></i> Tài liệu đính kèm</h2>
                <div style="display:grid;gap:16px;">
                    <?php $__currentLoopData = $pdfs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $pdf): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div style="border:1px solid #e5e7eb;border-radius:8px;overflow:hidden;background:#fff;">
                        <iframe src="<?php echo e($pdf->url); ?>" style="width:100%;height:600px;border:0;display:block;"></iframe>
                        <div style="padding:12px 16px;background:#f9fafb;border-top:1px solid #e5e7eb;display:flex;align-items:center;justify-content:space-between;">
                            <span style="font-size:14px;font-weight:600;color:#1a1a1a;"><?php echo e($pdf->name); ?></span>
                            <a href="<?php echo e($pdf->url); ?>" download target="_blank" 
                               style="display:inline-flex;align-items:center;gap:6px;padding:8px 16px;background:#F37322;color:#fff;border-radius:6px;font-size:13px;font-weight:600;text-decoration:none;transition:background .2s;">
                                <i class="fa-solid fa-download"></i> Tải về
                            </a>
                        </div>
                    </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            </section>
            <?php endif; ?>
        <?php endif; ?>

        
        <?php if($post->contact_fanpage || $post->contact_email): ?>
        <section style="margin:40px 0;padding:24px;background:#fff8f3;border:1px solid #f0ded2;border-left:4px solid #F37322;border-radius:8px;">
            <h3 style="font-size:16px;font-weight:700;color:#1a1a1a;margin:0 0 16px 0;">
                Mọi thông tin vui lòng liên hệ:
            </h3>
            <div style="display:flex;flex-direction:column;gap:12px;">
                <?php if($post->contact_fanpage): ?>
                <div style="display:flex;align-items: center;gap:10px;">
                    <i class="fa-solid fa-thumbs-up" style="color:#1877f2;font-size:18px;margin-top:2px;"></i>
                    <div>
                        <strong style="font-size:14px;color:#1f2937;">Inbox fanpage:</strong>
                        <span style="font-size:14px;color:#4b5563;margin-left:6px;"><?php echo e($post->contact_fanpage); ?></span>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if($post->contact_email): ?>
                <div style="display:flex;align-items:center;gap:10px;">
                    <i class="fa-solid fa-envelope" style="color:#ea4335;font-size:18px;margin-top:2px;"></i>
                    <div>
                        <strong style="font-size:14px;color:#1f2937;">Email:</strong>
                        <a href="mailto:<?php echo e($post->contact_email); ?>" style="font-size:14px;color:#0066cc;margin-left:6px;text-decoration:none;">
                            <?php echo e($post->contact_email); ?>

                        </a>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </section>
        <?php endif; ?>
    </article>

    
    <aside style="position:sticky;top:100px;">
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:24px;box-shadow:0 4px 12px rgba(0,0,0,0.08);">
            <h2 style="font-size:18px;font-weight:700;color:#1a1a1a;margin:0 0 20px;padding-bottom:12px;border-bottom:2px solid #F37322;">📰 Tin tức liên quan</h2>
            <?php if($related->count()): ?>
                <div style="display:flex;flex-direction:column;gap:16px;">
                    <?php $__currentLoopData = $related; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <article style="display:flex;gap:12px;padding-bottom:16px;border-bottom:1px solid #f0f0f0;">
                        <a href="<?php echo e(route('news.show',$item->slug)); ?>" style="flex-shrink:0;width:90px;height:70px;border-radius:6px;overflow:hidden;background:#f5f5f5;display:flex;align-items:center;justify-content:center;">
                            <?php if($item->featuredImage): ?>
                                <img src="<?php echo e($item->featuredImage->url); ?>" alt="<?php echo e($item->title); ?>" style="width:100%;height:100%;object-fit:cover;">
                            <?php else: ?>
                                <span style="font-size:28px;">📰</span>
                            <?php endif; ?>
                        </a>
                        <div style="flex:1;min-width:0;">
                            <h3 style="margin:0 0 6px;font-size:14px;line-height:1.4;"><a href="<?php echo e(route('news.show',$item->slug)); ?>" style="color:#1a1a1a;text-decoration:none;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;"><?php echo e($item->title); ?></a></h3>
                            <div style="display:flex;align-items:center;gap:10px;font-size:12px;color:#999;">
                                <span><i class="fa-regular fa-calendar"></i> <?php echo e($item->published_at->format('d/m/Y')); ?></span>
                                <span><i class="fa-regular fa-eye"></i> <?php echo e($item->views); ?></span>
                            </div>
                        </div>
                    </article>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
                <a href="<?php echo e(route('news.index', ['category' => $post->newsCategory?->slug])); ?>" 
                   style="display:block;margin-top:16px;text-align:center;padding:10px;background:#f9fafb;color:#F37322;border-radius:6px;font-size:13px;font-weight:600;text-decoration:none;transition:background .2s;">
                    Xem tất cả <i class="fa-solid fa-arrow-right"></i>
                </a>
            <?php else: ?>
                <p style="color:#999;font-size:14px;text-align:center;margin:20px 0;">Chưa có bài viết liên quan</p>
            <?php endif; ?>
        </div>
    </aside>

</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const content = document.getElementById('post-content-detail');
    const toc = document.getElementById('post-toc');
    if (!content || !toc) return;
    const headings = [...content.querySelectorAll('h2, h3')];
    if (!headings.length) return;
    const usedIds = new Set();
    headings.forEach((heading, index) => {
        let id = heading.textContent.trim().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') || `muc-${index + 1}`;
        const baseId = id;
        let suffix = 2;
        while (usedIds.has(id) || document.getElementById(id)) id = `${baseId}-${suffix++}`;
        usedIds.add(id);
        heading.id = id;
        const item = document.createElement('li');
        item.className = `toc-level-${heading.tagName.slice(1)}`;
        const link = document.createElement('a');
        link.href = `#${id}`;
        link.textContent = heading.textContent;
        item.appendChild(link);
        toc.querySelector('ol').appendChild(item);
    });
    toc.hidden = false;
});
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\dean1665\resources\views/news/show.blade.php ENDPATH**/ ?>