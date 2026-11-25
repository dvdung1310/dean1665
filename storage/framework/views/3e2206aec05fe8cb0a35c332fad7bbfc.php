<?php $__env->startSection('title', 'Vinh danh - Dean1665'); ?>

<?php $__env->startPush('styles'); ?>
<link rel="stylesheet" href="<?php echo e(asset('css/honors.css')); ?>">
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
<section class="honors-header">
    <div class="container">
        <div class="honors-header-content">
            <div class="honors-header-left">
                <img src="<?php echo e(asset('images/brand/logo-dean.png')); ?>" alt="Logo" class="honors-logo">
            </div>
            <div class="honors-header-right">
                <div class="honors-partner-logo">
                    <img src="<?php echo e(asset('images/brand/logo-main-3.png')); ?>" alt="Logo đối tác">
                </div>
            </div>
        </div>
    </div>
</section>

<section class="honors-breadcrumb">
    <div class="container">
        <a href="<?php echo e(route('home')); ?>">Trang chủ</a> // <span>Vinh danh</span>
    </div>
</section>
<section class="honors-img">
    <div class="honors-img-bg" style="--honors-bg: url('http://127.0.0.1:8000/images/brand/vinhdanhbg-dung.png');height: 200px;background-repeat: no-repeat;width: 100%;">
        <div class="title-honors-img">
            <p>VINH DANH</p>
        </div>
    </div>
</section>
<section class="honors-onor">
    <div class="container">
        <?php $__empty_1 = true; $__currentLoopData = $years; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $year): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <div class="honors-year-title">
            <h2>NĂM <span class="year-highlight"><?php echo e($year); ?></span></h2>
        </div>
        
        <div class="honors-cards-container">
            <?php $__currentLoopData = $honorTypes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $type): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php ($honors = $honorsByYear[$year][$type->slug] ?? collect()); ?>
                <?php $__empty_2 = true; $__currentLoopData = $honors; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $honor): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_2 = false; ?>
                <div class="honor-card-box card-<?php echo e($type->slug); ?>">
                    <a href="<?php echo e(route('honors.detail', ['year' => $year, 'type' => $type->slug])); ?>" style="text-decoration: none; color: inherit; display: block;">
                        <div class="honor-card-inner">
                            <div class="honor-hexagon-wrapper">
                                <div class="honor-hexagon">
                                    <?php if($honor->image): ?>
                                    <img src="<?php echo e($honor->image->url); ?>" alt="<?php echo e($honor->title); ?>">
                                    <?php else: ?>
                                    <img src="<?php echo e(asset('images/brand/artboard-73_1.png')); ?>" alt="<?php echo e($honor->title); ?>">
                                    <?php endif; ?>
                                </div>
                                <div class="honor-dots">
                                    <span class="dot dot-1"></span>
                                    <span class="dot dot-2"></span>
                                    <span class="dot dot-3"></span>
                                </div>
                            </div>
                            <div class="honor-card-info">
                                <p class="honor-label">Vinh danh</p>
                                <h3 class="honor-title"><?php echo e(strtoupper($honor->title)); ?></h3>
                                <p class="honor-desc"><?php echo e($honor->description ?: 'Vinh danh những đóng góp nổi bật'); ?></p>
                                <span class="honor-btn">
                                    Chi tiết <i class="fa-solid fa-circle-arrow-right"></i>
                                </span>
                            </div>
                        </div>
                    </a>
                </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_2): ?>
                <?php if($loop->parent->first): ?>
                <!-- Fallback card nếu loại này chưa có data trong năm này -->
                <div class="honor-card-box card-<?php echo e($type->slug); ?>">
                    <a href="<?php echo e(route('honors.detail', ['year' => $year, 'type' => $type->slug])); ?>" style="text-decoration: none; color: inherit; display: block;">
                        <div class="honor-card-inner">
                            <div class="honor-hexagon-wrapper">
                                <div class="honor-hexagon">
                                    <img src="<?php echo e(asset('images/brand/artboard-73_1.png')); ?>" alt="<?php echo e($type->name); ?>">
                                </div>
                                <div class="honor-dots">
                                    <span class="dot dot-1"></span>
                                    <span class="dot dot-2"></span>
                                    <span class="dot dot-3"></span>
                                </div>
                            </div>
                            <div class="honor-card-info">
                                <p class="honor-label">Vinh danh</p>
                                <h3 class="honor-title"><?php echo e(strtoupper($type->name)); ?></h3>
                                <p class="honor-desc">Vinh danh các <?php echo e($type->name); ?> có đóng góp nổi bật</p>
                                <span class="honor-btn">
                                    Chi tiết <i class="fa-solid fa-circle-arrow-right"></i>
                                </span>
                            </div>
                        </div>
                    </a>
                </div>
                <?php endif; ?>
                <?php endif; ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <!-- Hiển thị mặc định nếu chưa có data năm nào -->
        <div class="honors-year-title">
            <h2>NĂM <span class="year-highlight"><?php echo e(date('Y')); ?></span></h2>
        </div>
        
        <div class="honors-cards-container">
            <?php $__currentLoopData = $honorTypes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $type): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div class="honor-card-box card-<?php echo e($type->slug); ?>">
                <a href="<?php echo e(route('honors.detail', ['year' => date('Y'), 'type' => $type->slug])); ?>" style="text-decoration: none; color: inherit; display: block;">
                    <div class="honor-card-inner">
                        <div class="honor-hexagon-wrapper">
                            <div class="honor-hexagon">
                                <img src="<?php echo e(asset('images/brand/artboard-73_1.png')); ?>" alt="<?php echo e($type->name); ?>">
                            </div>
                            <div class="honor-dots">
                                <span class="dot dot-1"></span>
                                <span class="dot dot-2"></span>
                                <span class="dot dot-3"></span>
                            </div>
                        </div>
                        <div class="honor-card-info">
                            <p class="honor-label">Vinh danh</p>
                            <h3 class="honor-title"><?php echo e(strtoupper($type->name)); ?></h3>
                            <p class="honor-desc">Vinh danh các <?php echo e($type->name); ?> có đóng góp nổi bật</p>
                            <span class="honor-btn">
                                Chi tiết <i class="fa-solid fa-circle-arrow-right"></i>
                            </span>
                        </div>
                    </div>
                </a>
            </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
        <?php endif; ?>
    </div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\dean1665\resources\views/honors.blade.php ENDPATH**/ ?>