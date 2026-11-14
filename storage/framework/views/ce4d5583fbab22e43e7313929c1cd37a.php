<?php $__env->startSection('title', 'Vinh danh ' . $honorType->name . ' năm ' . $year . ' - Dean1665'); ?>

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
        <a href="<?php echo e(route('home')); ?>">Trang chủ</a> // 
        <a href="<?php echo e(route('honors')); ?>">Vinh danh</a> // 
        <span>Năm <?php echo e($year); ?> - <?php echo e($honorType->name); ?></span>
    </div>
</section>

<section class="honors-onor">
    <div class="container">
        <div class="honors-year-title">
            <h2>NĂM <span class="year-highlight"><?php echo e($year); ?></span></h2>
        </div>
        
        <div class="honors-cards-container" style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; max-width: 1200px; margin: 0 auto;">
            <?php $__empty_1 = true; $__currentLoopData = $individuals; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $individual): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <div class="honor-individual-card" style="background: white; border-radius: 12px; cursor: pointer; display: flex; gap: 24px; align-items: center;" onclick="openIndividualModal(<?php echo e($individual->id); ?>)">
                <div style="border-radius: 12px; overflow: hidden; border: 3px solid #f0f0f0; flex-shrink: 0; display: flex; align-items: center; justify-content: center; background: #f9f9f9; height: 200px;">
                    <?php if($individual->image): ?>
                    <img src="<?php echo e($individual->image->url); ?>" alt="<?php echo e($individual->name); ?>" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                    <?php else: ?>
                    <div style="width: 100%; height: 100%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center;">
                        <i class="fa-solid fa-user" style="font-size: 80px; color: white;"></i>
                    </div>
                    <?php endif; ?>
                </div>
                <div style="flex: 1; text-align: left;">
                    <h3 style="margin: 0 0 8px 0; font-size: 20px; font-weight: 600; color: #333;"><?php echo e($individual->name); ?></h3>
                    <?php if($individual->position): ?>
                    <p style="margin: 0; color: #2366d8; font-size: 15px; font-weight: 500; display: flex; align-items: center; gap: 8px;">
                       
                        <?php echo e($individual->position); ?>

                    </p>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <div style="grid-column: 1/-1; text-align: center; padding: 60px 20px; color: #666;">
                <i class="fa-regular fa-folder-open" style="font-size: 64px; display: block; margin-bottom: 20px; opacity: 0.3;"></i>
                <h3 style="margin: 0 0 8px 0; font-size: 20px;">Chưa có dữ liệu</h3>
                <p style="margin: 0;">Hiện chưa có danh sách <?php echo e($honorType->name); ?> được vinh danh năm <?php echo e($year); ?>.</p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Modal chi tiết individual -->
        <div id="individual-modal" onclick="if(event.target===this) closeIndividualModal()" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 9999; overflow-y: auto; padding: 40px 0;">
            <div class="individual-modal-content" style="background: white; border-radius: 16px; max-width: 950px; margin: 0 auto; position: relative; padding: 24px; width: fit-content;">
                <button onclick="closeIndividualModal()" style="position: absolute; top: 12px; right: 12px; width: 36px; height: 36px; border: none; background: #f5f5f5; border-radius: 50%; cursor: pointer; font-size: 18px; color: #666; transition: all 0.2s; z-index: 1;" onmouseover="this.style.background='#e0e0e0'" onmouseout="this.style.background='#f5f5f5'">
                    <i class="fa-solid fa-xmark"></i>
                </button>
                
                <div id="modal-content">
                    <!-- Content sẽ được inject bằng JavaScript -->
                </div>
            </div>
        </div>

        <div style="text-align: center; margin-top: 40px;">
            <a href="<?php echo e(route('honors')); ?>" class="honor-btn" style="display: inline-flex; align-items: center; gap: 8px; padding: 12px 24px; background: linear-gradient(135deg,#2366d8,#347cf0); color: white; border-radius: 6px; font-weight: 600; text-decoration: none;">
                <i class="fa-solid fa-arrow-left"></i> Quay lại trang Vinh danh
            </a>
        </div>
    </div>
</section>

<script>
const individualsData = <?php echo json_encode($individuals->keyBy('id')->map(function($ind) {
    return [
        'id' => $ind->id,
        'name' => $ind->name,
        'position' => $ind->position,
        'detail' => $ind->detail,
        'image_url' => $ind->image?->url,
    ];
})); ?>;

function openIndividualModal(id) {
    const individual = individualsData[id];
    if (!individual) {
        console.error('Individual not found:', id);
        return;
    }

    const modal = document.getElementById('individual-modal');
    const content = document.getElementById('modal-content');
    
    // Clean detail HTML - remove empty paragraphs and nbsp
    let cleanDetail = individual.detail || '';
    if (cleanDetail) {
        cleanDetail = cleanDetail
            .replace(/<p>(\s|&nbsp;|<br\s*\/?>)*<\/p>/gi, '') // Remove empty p tags
            .replace(/^(\s|&nbsp;|<br\s*\/?>)+/gi, '') // Remove leading whitespace
            .replace(/(\s|&nbsp;|<br\s*\/?>)+$/gi, '') // Remove trailing whitespace
            .trim();
        
        // Check if after cleaning, only HTML tags left (no actual text content)
        const tempDiv = document.createElement('div');
        tempDiv.innerHTML = cleanDetail;
        const textContent = tempDiv.textContent || tempDiv.innerText || '';
        if (!textContent.trim()) {
            cleanDetail = ''; // No actual content, treat as empty
        }
    }
    
    let imageHtml = '';
    if (individual.image_url) {
        imageHtml = `<div style="flex-shrink: 0; border-radius: 12px; overflow: hidden; border: 4px solid #f0f0f0;">
            <img src="${individual.image_url}" alt="${escapeHtml(individual.name)}" style="display: block; max-width: 380px; height: auto;">
        </div>`;
    } else {
        imageHtml = `<div style="width: 380px; height: 380px; border-radius: 12px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <i class="fa-solid fa-user" style="font-size: 120px; color: white;"></i>
        </div>`;
    }

    content.innerHTML = `
        <div style="display: flex; gap: 24px;">
            ${imageHtml}
            <div style="flex: 1; min-width: 0; display: flex; flex-direction: column;">
                <h2 style="margin: 0 0 12px 0; font-size: 28px; font-weight: 700; color: #333;">${escapeHtml(individual.name)}</h2>
                ${individual.position ? `<p style="margin: 0 0 20px 0; font-size: 16px; font-weight: 600; color: #2366d8; display: flex; align-items: center; gap: 8px;">
                  
                    ${escapeHtml(individual.position)}
                </p>` : ''}
                ${cleanDetail ? `
                    <div style="color: #555; font-size: 15px; line-height: 1.8; overflow-y: auto;">
                        ${cleanDetail}
                    </div>
                ` : ''}
            </div>
        </div>
    `;
    
    modal.style.display = 'block';
    document.body.style.overflow = 'hidden';
}

function closeIndividualModal() {
    const modal = document.getElementById('individual-modal');
    modal.style.display = 'none';
    document.body.style.overflow = '';
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Close modal khi click vào backdrop
document.getElementById('individual-modal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        closeIndividualModal();
    }
});

// Close modal khi nhấn ESC
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeIndividualModal();
    }
});
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH F:\dean1665\resources\views/honors-detail.blade.php ENDPATH**/ ?>