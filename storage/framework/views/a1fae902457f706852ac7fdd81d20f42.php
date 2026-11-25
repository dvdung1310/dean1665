<?php $__env->startSection('title', $individual->exists ? 'Sửa thông tin' : 'Thêm người mới'); ?>
<?php $__env->startSection('content'); ?>
<div class="admin-title">
    <div>
        <h1><?php echo e($individual->exists ? 'Sửa thông tin' : 'Thêm người mới'); ?></h1>
        <p><?php echo e($honor->title); ?> - Năm <?php echo e($honor->year); ?></p>
    </div>
    <div>
        <a href="<?php echo e(route('admin.honors.individuals.index', $honor)); ?>" class="btn secondary">
            <i class="fa-solid fa-arrow-left"></i> Quay lại
        </a>
    </div>
</div>

<form method="post" action="<?php echo e($individual->exists ? route('admin.honors.individuals.update', [$honor, $individual]) : route('admin.honors.individuals.store', $honor)); ?>" class="admin-form">
    <?php echo csrf_field(); ?>
    <?php if($individual->exists): ?> <?php echo method_field('put'); ?> <?php endif; ?>

    <div style="display: grid; grid-template-columns: 1fr 320px; gap: 20px; align-items: start;">

        
        <div>
            <section class="panel">
                <h2>Thông tin cơ bản</h2>
                <div class="form-grid">
                    <label class="field span-2 <?php $__errorArgs = ['name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> error <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
                        Họ tên <span class="required">*</span>
                        <input type="text" name="name" value="<?php echo e(old('name', $individual->name)); ?>" maxlength="255" required>
                        <?php $__errorArgs = ['name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="error-msg"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </label>

                    <label class="field span-2 <?php $__errorArgs = ['position'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> error <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
                        Tiêu đề phụ
                        <input type="text" name="position" value="<?php echo e(old('position', $individual->position)); ?>" maxlength="255" placeholder="Ví dụ: Giám đốc, Trưởng phòng...">
                        <?php $__errorArgs = ['position'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="error-msg"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </label>

                    <label class="field span-2 <?php $__errorArgs = ['detail'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> error <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
                        Chi tiết / Thành tích
                    </label>
                    <div class="span-2">
                        <textarea id="post-content" name="detail" data-upload-url="<?php echo e(route('admin.media.upload')); ?>"><?php echo e(old('detail', $individual->detail)); ?></textarea>
                    </div>
                    <?php $__errorArgs = ['detail'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="error-msg span-2"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
            </section>
        </div>

        
        <div>
            <section class="panel">
                <h2>Ảnh đại diện</h2>
                <input id="featured-image-id" type="hidden" name="image_id" value="<?php echo e(old('image_id', $individual->image_id)); ?>">
                <div id="featured-preview" class="featured-preview <?php echo e($individual->image ? 'has-image' : ''); ?>" style="height: 200px; max-width: 200px; border-radius: 50%; margin: 0 auto 12px;">
                    <?php if($individual->image): ?>
                    <img src="<?php echo e($individual->image->url); ?>" alt="<?php echo e($individual->name); ?>" style="border-radius: 50%;">
                    <?php else: ?>
                    <i class="fa-solid fa-user" style="font-size: 48px;"></i>
                    <span>Chọn ảnh</span>
                    <?php endif; ?>
                </div>
                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                    <button type="button" class="media-modal-open">
                        <?php echo e($individual->image ? 'Thay đổi ảnh' : 'Chọn ảnh'); ?>

                    </button>
                    <button type="button" id="remove-featured" <?php echo e($individual->image ? '' : 'hidden'); ?> style="background: #dc3545; color: white; border: 0; padding: 10px 16px; border-radius: 4px; cursor: pointer; font-size: 12px;">
                        <i class="fa-solid fa-trash"></i> Xóa ảnh
                    </button>
                </div>
                <?php $__errorArgs = ['image_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="error-msg" style="display: block; margin-top: 8px;"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </section>

            <section class="panel">
                <h2>Hiển thị</h2>
                <label class="field <?php $__errorArgs = ['sort_order'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> error <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" style="margin-bottom: 16px;">
                    Thứ tự sắp xếp
                    <input type="number" name="sort_order" value="<?php echo e(old('sort_order', $individual->sort_order ?? 0)); ?>" min="0" style="width: 100%;">
                    <small style="display: block; margin-top: 4px; color: #666; font-size: 11px;">Số nhỏ hơn sẽ hiển thị trước</small>
                    <?php $__errorArgs = ['sort_order'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="error-msg"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </label>

                <label class="field checkbox-field" style="display: flex; align-items: center; gap: 12px; padding: 12px; background: #f8f9fa; border-radius: 6px; cursor: pointer;">
                    <input type="checkbox" name="is_active" value="1" <?php if(old('is_active', $individual->is_active ?? true)): echo 'checked'; endif; ?> style="width: 20px; height: 20px; cursor: pointer;">
                    <span style="font-weight: 600; font-size: 14px;">Hiển thị trên trang web</span>
                </label>
            </section>

            <div class="form-actions" style="padding: 0;">
                <button type="submit" class="btn"><i class="fa-solid fa-check"></i> <?php echo e($individual->exists ? 'Cập nhật' : 'Tạo mới'); ?></button>
                <a href="<?php echo e(route('admin.honors.individuals.index', $honor)); ?>" class="btn secondary">Hủy</a>
            </div>
        </div>

    </div>
</form>

<div id="media-modal" class="media-modal" data-upload-url="<?php echo e(route('admin.media.upload')); ?>" aria-hidden="true">
    <div class="media-modal-backdrop" data-close-media></div>
    <section class="media-modal-dialog" role="dialog" aria-modal="true" aria-label="Chọn hình ảnh">
        <header>
            <div>
                <h2>Chọn ảnh đại diện</h2>
                <p>Tải ảnh mới hoặc chọn ảnh đã có trong thư viện</p>
            </div>
            <button type="button" data-close-media aria-label="Đóng">×</button>
        </header>
        <div class="media-tabs">
            <button class="active" type="button" data-media-tab="library">Thư viện ảnh</button>
            <button type="button" data-media-tab="upload">Tải ảnh mới</button>
        </div>
        <div class="media-tab-pane active" data-media-pane="library">
            <div id="modal-media-grid" class="modal-media-grid">
                <?php $__currentLoopData = $media; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $image): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <button type="button" class="modal-media-item <?php echo e(old('image_id', $individual->image_id) == $image->id ? 'selected' : ''); ?>" 
                    data-media-id="<?php echo e($image->id); ?>" 
                    data-media-url="<?php echo e($image->url); ?>" 
                    data-media-name="<?php echo e($image->name); ?>">
                    <img src="<?php echo e($image->url); ?>" alt="<?php echo e($image->alt_text); ?>">
                    <span><?php echo e($image->name); ?></span>
                </button>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </div>
        <div class="media-tab-pane" data-media-pane="upload">
            <input id="featured-upload" type="file" accept="image/*" style="display: none;">
            <div class="wp-upload-box" style="border: 2px dashed #ddd; border-radius: 8px; padding: 40px; text-align: center; cursor: pointer; background: #f9f9f9;" onclick="document.getElementById('featured-upload').click();">
                <i class="fa-solid fa-cloud-arrow-up" style="font-size: 48px; color: #999; display: block; margin-bottom: 16px;"></i>
                <p style="margin: 0; color: #666;">Kéo thả ảnh vào đây hoặc click để chọn file</p>
                <small style="color: #999; display: block; margin-top: 8px;">Hỗ trợ: JPG, PNG, GIF (tối đa 5MB)</small>
            </div>
            <div id="upload-progress" class="upload-progress" hidden style="margin-top: 16px; padding: 12px; background: #e7f4e9; border-radius: 4px; color: #236436;">
                <i class="fa-solid fa-spinner fa-spin"></i> Đang tải ảnh lên...
            </div>
        </div>
        <footer style="display: flex; justify-content: space-between; padding: 16px 24px; border-top: 1px solid #eee;">
            <p id="selected-media-name" style="flex: 1; font-size: 13px; color: #666; margin: 0;">Chưa chọn ảnh</p>
            <div style="display: flex; gap: 12px;">
                <button type="button" class="btn" id="confirm-featured" disabled>Chọn ảnh này</button>
                <button type="button" class="btn secondary" data-close-media>Hủy</button>
            </div>
        </footer>
    </section>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\dean1665\resources\views/admin/honor-individuals/form.blade.php ENDPATH**/ ?>