<?php $__env->startSection('title','Quản lý Tags'); ?>
<?php $__env->startSection('content'); ?>

<div class="admin-title">
    <div>
        <h1>Quản lý Tags</h1>
    </div>
    <div style="display:flex;gap:10px;">
        <button type="button" class="btn secondary" onclick="window.print()">
            <i class="fa-solid fa-print"></i> In
        </button>
        <button type="button" class="btn secondary">
            <i class="fa-solid fa-cog"></i> Cấu hình
        </button>
    </div>
</div>


<section style="background:#fff;border-radius:8px;padding:20px;border:1px solid #e5e7eb !important;margin-bottom:20px;">
    <form method="get" action="<?php echo e(route('admin.tags.index')); ?>" style="max-width:600px;">
        <div style="display:flex;gap:10px;align-items:end;margin-bottom:10px;">
            <div style="flex:1;">
                <label style="display:block;font-size:13px;font-weight:500;margin-bottom:6px;">Từ khóa tìm kiếm</label>
                <input type="text" name="search" value="<?php echo e(request('search')); ?>" 
                    placeholder="Từ khóa tìm kiếm"
                    style="width:100%;padding:8px 12px;border:1px solid #d1d5db !important;border-radius:4px;font-size:13px;">
            </div>
            <button type="submit" 
                style="padding:9px 20px;background:#17a2b8;color:#fff;border:0;border-radius:4px;font-size:13px;font-weight:600;cursor:pointer;white-space:nowrap;">
                Tìm kiếm
            </button>
        </div>
        <small style="color:#6b7280;font-size:12px;font-style:italic;display:block;">
            Từ khóa tìm kiếm không ít hơn 2 ký tự, không lớn hơn 64 ký tự, không dùng các mã html
        </small>
    </form>
</section>


<section style="background:#fff;border-radius:8px;overflow:hidden;border:1px solid #e5e7eb !important;margin-bottom:20px;">
    <div style="overflow-x:auto;">
        <table style="width:100%;table-layout:fixed;border-collapse:collapse;font-size:13px;">
            <thead>
                <tr style="background:#f9fafb;">
                    <th style="padding:12px 10px;text-align:center;font-weight:600;width:50px;border:1px solid #d1d5db !important;">
                        <input type="checkbox" id="check-all" style="width:16px;height:16px;">
                    </th>
                    <th style="padding:12px 10px;text-align:left;font-weight:600;border:1px solid #d1d5db !important;">Liên kết tĩnh</th>
                    <th style="padding:12px 10px;text-align:left;font-weight:600;width:300px;border:1px solid #d1d5db !important;">Từ khóa</th>
                    <th style="padding:12px 10px;text-align:center;font-weight:600;width:120px;border:1px solid #d1d5db !important;">Số liên kết</th>
                    <th style="padding:12px 16px;text-align:center;font-weight:600;width:120px;border:1px solid #d1d5db !important;"></th>
                </tr>
            </thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $tags; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tag): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                    <td style="padding:8px 10px;text-align:center;border:1px solid #d1d5db !important;">
                        <input type="checkbox" class="tag-checkbox" value="<?php echo e($tag->id); ?>" style="width:16px;height:16px;">
                    </td>
                    <td style="padding:8px 10px;border:1px solid #d1d5db !important;">
                        <a href="<?php echo e(route('admin.tags.edit', $tag)); ?>" 
                            style="color:#0066cc;text-decoration:none;"
                            title="<?php echo e($tag->slug); ?>">
                            <?php echo e($tag->slug); ?>

                        </a>
                    </td>
                    <td style="padding:8px 10px;border:1px solid #d1d5db !important;">
                        <div style="display:flex;align-items:center;gap:6px;">
                            <span><?php echo e($tag->keyword ?? $tag->name); ?></span>
                            <i class="fa-solid fa-triangle-exclamation" style="color:#dc2626;font-size:14px;" title="Cảnh báo"></i>
                        </div>
                    </td>
                    <td style="padding:8px 10px;text-align:center;border:1px solid #d1d5db !important;">
                        <?php echo e($tag->posts_count ?? 0); ?>

                    </td>
                    <td style="padding:8px 10px;text-align:center;border:1px solid #d1d5db !important;">
                        <div style="display:flex;gap:8px;justify-content:center;align-items:center;">
                            <a href="<?php echo e(route('admin.tags.edit', $tag)); ?>" 
                                style="color:#0066cc;text-decoration:none;font-size:14px;"
                                title="Sửa">
                                <i class="fa-regular fa-pen-to-square"></i> Sửa
                            </a>
                            <form method="post" action="<?php echo e(route('admin.tags.destroy', $tag)); ?>" 
                                onsubmit="return confirm('Xóa tag này?')" style="display:inline;">
                                <?php echo csrf_field(); ?> <?php echo method_field('delete'); ?>
                                <button type="submit" 
                                    style="color:#dc2626;background:none;border:0;cursor:pointer;font-size:14px;padding:0;"
                                    title="Xóa">
                                    <i class="fa-regular fa-trash-can"></i> Xóa
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr>
                    <td colspan="5" style="padding:40px;text-align:center;color:#9ca3af;border:1px solid #d1d5db !important;">
                        <i class="fa-solid fa-tag" style="font-size:48px;display:block;margin-bottom:12px;"></i>
                        <div style="font-size:14px;">Chưa có tag nào</div>
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    
    <div style="padding:16px;border-top:1px solid #e5e7eb;display:flex;justify-content:space-between;align-items:center;">
        <button type="button" id="bulk-delete-btn" 
            style="padding:8px 16px;background:#dc2626;color:#fff;border:0;border-radius:4px;font-size:13px;font-weight:600;cursor:pointer;display:none;">
            Xóa
        </button>
        <small style="color:#6b7280;font-size:12px;font-style:italic;">
            Để hiển thị các tags khác, bạn dùng chức năng tìm kiếm để hiển thị nhiều kết quả hơn
        </small>
    </div>

    <?php if($tags->hasPages()): ?>
    <div style="padding:16px;border-top:1px solid #e5e7eb;">
        <?php echo e($tags->links()); ?>

    </div>
    <?php endif; ?>
</section>


<section style="background:#fff;border-radius:8px;padding:24px;border:1px solid #e5e7eb !important;">
    <h2 style="font-size:16px;font-weight:600;margin:0 0 20px 0;padding-bottom:12px;border-bottom:2px solid #e5e7eb;display:flex;align-items:center;gap:8px;">
        <i class="fa-solid fa-plus-circle" style="color:#0b7cbf;"></i>
        Thêm Tags
    </h2>
    
    <form method="post" action="<?php echo e(route('admin.tags.store')); ?>" enctype="multipart/form-data">
        <?php echo csrf_field(); ?>
        
        <div style="display:grid;grid-template-columns:140px 1fr;gap:16px;margin-bottom:20px;align-items:start;">
            <label style="font-size:13px;font-weight:500;padding-top:8px;">
                Liên kết tĩnh: <span style="color:red;">*</span>
            </label>
            <div style="width:100%;">
                <input type="text" name="slug" required
                    style="width:100%;padding:8px 12px;border:1px solid #d1d5db !important;border-radius:4px;font-size:13px;box-sizing:border-box;">
                <small style="color:#6b7280;font-size:11px;display:block;margin-top:4px;">
                    Số ký tự: 0. Nên nhập tối đa 65 ký tự
                </small>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:140px 1fr;gap:16px;margin-bottom:20px;align-items:center;">
            <label style="font-size:13px;font-weight:500;">Từ khóa:</label>
            <input type="text" name="keyword"
                style="width:100%;padding:8px 12px;border:1px solid #d1d5db !important;border-radius:4px;font-size:13px;box-sizing:border-box;">
        </div>

        <div style="display:grid;grid-template-columns:140px 1fr;gap:16px;margin-bottom:20px;align-items:start;">
            <label style="font-size:13px;font-weight:500;padding-top:8px;">Miêu tả:</label>
            <div style="width:100%;">
                <textarea name="description" rows="4"
                    style="width:100%;padding:8px 12px;border:1px solid #d1d5db !important;border-radius:4px;font-size:13px;resize:vertical;box-sizing:border-box;"></textarea>
                <small style="color:#6b7280;font-size:11px;display:block;margin-top:4px;">
                    Số ký tự: 0. Nên nhập tối đa 160 ký tự
                </small>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:140px 1fr;gap:16px;margin-bottom:20px;align-items:center;">
            <label style="font-size:13px;font-weight:500;">Hình minh họa:</label>
            <div style="display:flex;gap:8px;align-items:center;">
                <input type="file" name="image" accept="image/*"
                    style="flex:1;padding:8px 12px;border:1px solid #d1d5db !important;border-radius:4px;font-size:13px;">
                <button type="button" 
                    style="padding:8px 16px;background:#17a2b8;color:#fff;border:0;border-radius:4px;font-size:13px;font-weight:500;cursor:pointer;white-space:nowrap;">
                    Browse server
                </button>
            </div>
        </div>

        <div style="padding:16px 0;border-top:1px solid #e5e7eb;display:flex;gap:10px;">
            <button type="submit" 
                style="padding:9px 24px;background:#17a2b8;color:#fff;border:0;border-radius:4px;font-size:13px;font-weight:600;cursor:pointer;">
                <i class="fa-solid fa-save"></i> Lưu thay đổi
            </button>
        </div>
    </form>
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Check all functionality
    const checkAll = document.getElementById('check-all');
    const checkboxes = document.querySelectorAll('.tag-checkbox');
    const bulkDeleteBtn = document.getElementById('bulk-delete-btn');

    checkAll?.addEventListener('change', function() {
        checkboxes.forEach(cb => cb.checked = this.checked);
        toggleBulkDelete();
    });

    checkboxes.forEach(cb => {
        cb.addEventListener('change', toggleBulkDelete);
    });

    function toggleBulkDelete() {
        const checkedCount = document.querySelectorAll('.tag-checkbox:checked').length;
        if (bulkDeleteBtn) {
            bulkDeleteBtn.style.display = checkedCount > 0 ? 'block' : 'none';
        }
    }
});
</script>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\dean1665\resources\views/admin/tags/index.blade.php ENDPATH**/ ?>