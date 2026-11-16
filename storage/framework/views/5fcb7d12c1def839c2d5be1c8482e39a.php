<?php $__env->startSection('title', $honor->exists ? 'Sửa Vinh danh' : 'Thêm Vinh danh'); ?>
<?php $__env->startSection('content'); ?>
<div class="admin-title">
    <div>
        <h1><?php echo e($honor->exists ? 'Sửa Vinh danh' : 'Thêm Vinh danh mới'); ?></h1>
        <p><?php echo e($honor->exists ? 'Cập nhật thông tin vinh danh' : 'Tạo vinh danh mới'); ?></p>
    </div>
    <div>
        <a href="<?php echo e(route('admin.honors.index')); ?>" class="btn secondary"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>
    </div>
</div>

<form method="post" action="<?php echo e($honor->exists ? route('admin.honors.update', $honor) : route('admin.honors.store')); ?>" class="admin-form">
    <?php echo csrf_field(); ?>
    <?php if($honor->exists): ?> <?php echo method_field('put'); ?> <?php endif; ?>

    <div style="display: grid; grid-template-columns: 1fr 320px; gap: 20px; align-items: start;">

        
        <div>
            <section class="panel">
                <h2>Thông tin cơ bản</h2>
                <div class="form-grid">
                    <label class="field <?php $__errorArgs = ['honor_type_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> error <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
                        Loại vinh danh <span class="required">*</span>
                        <div style="display: flex; gap: 8px;">
                            <select name="honor_type_id" id="honor-type-select" required style="flex: 1;">
                                <option value="">-- Chọn loại --</option>
                                <?php $__currentLoopData = $honorTypes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $type): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($type->id); ?>" data-color="<?php echo e($type->color); ?>" <?php if(old('honor_type_id', $honor->honor_type_id) == $type->id): echo 'selected'; endif; ?>>
                                    <?php echo e($type->name); ?>

                                </option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                            <button type="button" class="btn secondary" onclick="openAddHonorTypeModal()" style="white-space: nowrap;">
                                <i class="fa-solid fa-plus"></i> Thêm loại
                            </button>
                        </div>
                        <?php $__errorArgs = ['honor_type_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="error-msg"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </label>

                    <label class="field <?php $__errorArgs = ['year'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> error <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
                        Năm <span class="required">*</span>
                        <select name="year" required>
                            <option value="">-- Chọn năm --</option>
                            <?php $__currentLoopData = $years; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $y): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($y); ?>" <?php if(old('year', $honor->year) == $y): echo 'selected'; endif; ?>><?php echo e($y); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                        <?php $__errorArgs = ['year'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="error-msg"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </label>

                    <label class="field span-2 <?php $__errorArgs = ['title'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> error <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
                        Tiêu đề <span class="required">*</span>
                        <input type="text" name="title" value="<?php echo e(old('title', $honor->title)); ?>" maxlength="255" required>
                        <?php $__errorArgs = ['title'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="error-msg"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </label>

                    <label class="field span-2 <?php $__errorArgs = ['description'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> error <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
                        Mô tả
                        <textarea name="description" rows="4" maxlength="500"><?php echo e(old('description', $honor->description)); ?></textarea>
                        <?php $__errorArgs = ['description'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="error-msg"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </label>

                    <label class="field span-2 <?php $__errorArgs = ['link'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> error <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
                        Link chi tiết (tùy chọn)
                        <input type="url" name="link" value="<?php echo e(old('link', $honor->link)); ?>" placeholder="https://...">
                        <?php $__errorArgs = ['link'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="error-msg"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </label>
                </div>
            </section>
        </div>

        
        <div>
            <section class="panel">
                <h2>Hình ảnh</h2>
                <input id="featured-image-id" type="hidden" name="image_id" value="<?php echo e(old('image_id', $honor->image_id)); ?>">
                <div id="featured-preview" class="featured-preview <?php echo e($honor->image ? 'has-image' : ''); ?>" style="height: 200px; max-width: 100%; margin-bottom: 12px;">
                    <?php if($honor->image): ?>
                    <img src="<?php echo e($honor->image->url); ?>" alt="<?php echo e($honor->image->alt_text); ?>">
                    <?php else: ?>
                    <i class="fa-regular fa-image"></i>
                    <span>Chọn hình ảnh</span>
                    <?php endif; ?>
                </div>
                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                    <button type="button" class="media-modal-open">
                        <?php echo e($honor->image ? 'Thay đổi hình ảnh' : 'Chọn hình ảnh'); ?>

                    </button>
                    <button type="button" id="remove-featured" <?php echo e($honor->image ? '' : 'hidden'); ?> style="background: #dc3545; color: white; border: 0; padding: 10px 16px; border-radius: 4px; cursor: pointer; font-size: 12px;">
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
                    <input type="number" name="sort_order" value="<?php echo e(old('sort_order', $honor->sort_order ?? 0)); ?>" min="0" style="width: 100%;">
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
                    <input type="checkbox" name="is_active" value="1" <?php if(old('is_active', $honor->is_active ?? true)): echo 'checked'; endif; ?> style="width: 20px; height: 20px; cursor: pointer;">
                    <span style="font-weight: 600; font-size: 14px;">Kích hoạt hiển thị</span>
                </label>
            </section>

            <div class="form-actions" style="padding: 0;">
                <button type="submit" class="btn"><i class="fa-solid fa-check"></i> <?php echo e($honor->exists ? 'Cập nhật' : 'Tạo mới'); ?></button>
                <a href="<?php echo e(route('admin.honors.index')); ?>" class="btn secondary">Hủy</a>
            </div>
        </div>

    </div>
</form>

<div id="media-modal" class="media-modal" data-upload-url="<?php echo e(route('admin.media.upload')); ?>" aria-hidden="true">
    <div class="media-modal-backdrop" data-close-media></div>
    <section class="media-modal-dialog" role="dialog" aria-modal="true" aria-label="Chọn hình ảnh">
        <header>
            <div>
                <h2>Chọn hình ảnh</h2>
                <p>Tải ảnh mới hoặc chọn ảnh đã có trong thư viện.</p>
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
                <button type="button" class="modal-media-item <?php echo e(old('image_id', $honor->image_id) == $image->id ? 'selected' : ''); ?>" 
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
        <footer>
            <p id="selected-media-name" style="flex: 1; font-size: 13px; color: #666;">Chưa chọn ảnh</p>
            <button type="button" class="btn" id="confirm-featured" disabled>Chọn ảnh này</button>
            <button type="button" class="btn secondary" data-close-media>Hủy</button>
        </footer>
    </section>
</div>

<!-- Modal thêm loại vinh danh -->
<div id="add-honor-type-modal" class="media-modal" aria-hidden="true" style="display: none;">
    <div class="media-modal-backdrop" onclick="closeAddHonorTypeModal()"></div>
    <section class="media-modal-dialog" role="dialog" aria-modal="true" style="max-width: 500px;">
        <header>
            <div>
                <h2>Thêm loại vinh danh mới</h2>
                <p>Tạo loại vinh danh để phân loại các cá nhân, tập thể, dự án</p>
            </div>
            <button type="button" onclick="closeAddHonorTypeModal()" aria-label="Đóng">×</button>
        </header>
        <form id="add-honor-type-form" style="padding: 24px;">
            <?php echo csrf_field(); ?>
            <label style="display: block; margin-bottom: 20px;">
                <span style="display: block; margin-bottom: 8px; font-weight: 600;">Tên loại <span style="color: red;">*</span></span>
                <input type="text" name="name" id="new-honor-type-name" required 
                    style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px;" 
                    placeholder="Ví dụ: Cá nhân, Tập thể, Dự án...">
            </label>
            <label style="display: block; margin-bottom: 20px;">
                <span style="display: block; margin-bottom: 8px; font-weight: 600;">Màu sắc</span>
                <div style="display: flex; gap: 8px; align-items: center;">
                    <input type="color" name="color" id="new-honor-type-color" value="#2366d8" 
                        style="width: 60px; height: 40px; border: 1px solid #ddd; border-radius: 4px; cursor: pointer;">
                    <small style="color: #666;">Màu để phân biệt loại vinh danh</small>
                </div>
            </label>
            <div id="add-honor-type-error" style="display: none; padding: 12px; background: #fff0ed; color: #a03520; border-radius: 4px; margin-bottom: 16px;"></div>
        </form>
        <footer style="display: flex; justify-content: flex-end; gap: 12px; padding: 16px 24px; border-top: 1px solid #eee;">
            <button type="button" class="btn secondary" onclick="closeAddHonorTypeModal()">Hủy</button>
            <button type="button" class="btn" onclick="submitAddHonorType()">
                <i class="fa-solid fa-check"></i> Thêm loại
            </button>
        </footer>
    </section>
</div>

<script>
function openAddHonorTypeModal() {
    const modal = document.getElementById('add-honor-type-modal');
    modal.style.display = 'block';
    modal.classList.add('open');
    modal.setAttribute('aria-hidden', 'false');
    document.body.classList.add('modal-open');
    document.getElementById('new-honor-type-name').focus();
}

function closeAddHonorTypeModal() {
    const modal = document.getElementById('add-honor-type-modal');
    modal.style.display = 'none';
    modal.classList.remove('open');
    modal.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('modal-open');
    document.getElementById('add-honor-type-form').reset();
    document.getElementById('add-honor-type-error').style.display = 'none';
}

async function submitAddHonorType() {
    const nameInput = document.getElementById('new-honor-type-name');
    const colorInput = document.getElementById('new-honor-type-color');
    const errorDiv = document.getElementById('add-honor-type-error');
    
    const name = nameInput.value.trim();
    if (!name) {
        errorDiv.textContent = 'Vui lòng nhập tên loại vinh danh';
        errorDiv.style.display = 'block';
        nameInput.focus();
        return;
    }

    errorDiv.style.display = 'none';

    try {
        const response = await fetch('<?php echo e(route('admin.honor-types.store')); ?>', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json',
            },
            body: JSON.stringify({
                name: name,
                color: colorInput.value,
            }),
        });

        const data = await response.json();

        if (!response.ok) {
            throw new Error(data.message || 'Có lỗi xảy ra');
        }

        // Thêm option mới vào select
        const select = document.getElementById('honor-type-select');
        const option = new Option(data.honorType.name, data.honorType.id, true, true);
        option.dataset.color = data.honorType.color;
        select.add(option);
        
        closeAddHonorTypeModal();
        
        // Show success message
        const successDiv = document.createElement('div');
        successDiv.className = 'admin-flash success';
        successDiv.innerHTML = `<i class="fa-solid fa-circle-check"></i><span>Đã thêm loại "${data.honorType.name}" thành công!</span>`;
        document.querySelector('.admin-content').prepend(successDiv);
        setTimeout(() => successDiv.remove(), 3000);
        
    } catch (error) {
        errorDiv.textContent = error.message;
        errorDiv.style.display = 'block';
    }
}

// Enter to submit
document.getElementById('new-honor-type-name')?.addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        submitAddHonorType();
    }
});
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\dean1665\resources\views/admin/honors/form.blade.php ENDPATH**/ ?>