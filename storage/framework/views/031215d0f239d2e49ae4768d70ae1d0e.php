<?php $__env->startSection('title','Quản lý chuyên mục'); ?>
<?php $__env->startSection('content'); ?>

<div class="admin-title">
    <div>
        <h1>Quản lý chuyên mục</h1>
    </div>
    <div style="display:flex;gap:10px;">
        <button type="button" class="btn secondary">
            <i class="fa-solid fa-file-export"></i> Xuất Excel
        </button>
        <button type="button" class="btn secondary">
            <i class="fa-solid fa-cog"></i> Cấu hình
        </button>
    </div>
</div>


<section style="background:#fff;border-radius:8px;overflow:hidden;border:1px solid #e5e7eb !important;margin-bottom:20px;">
    <div style="overflow-x:auto;">
        <table style="width:100%;table-layout:fixed;border-collapse:collapse;font-size:13px;">
            <thead>
                <tr style="background:#f9fafb;">
                    <th style="padding:12px 10px;text-align:center;font-weight:600;width:70px;border:1px solid #d1d5db !important;">Vị trí</th>
                    <th style="padding:12px 10px;text-align:left;font-weight:600;width:300px;border:1px solid #d1d5db !important;">Tiêu đề</th>
                    <th style="padding:12px 10px;text-align:center;font-weight:600;width:280px;border:1px solid #d1d5db !important;">Cách thể hiện Chuyên mục</th>
                    <th style="padding:12px 10px;text-align:center;font-weight:600;width:300px;border:1px solid #d1d5db !important;">Trạng thái</th>
                    <th style="padding:12px 16px;text-align:center;font-weight:600;width:140px;border:1px solid #d1d5db !important;">Chức năng</th>
                </tr>
            </thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                    <td style="padding:8px;text-align:center;border:1px solid #d1d5db !important;">
                        <select style="width:50px;padding:4px 6px;border:1px solid #d1d5db;border-radius:3px;font-size:12px;">
                            <?php for($i = 1; $i <= 10; $i++): ?>
                            <option value="<?php echo e($i); ?>" <?php if(($index + 1) == $i): echo 'selected'; endif; ?>><?php echo e($i); ?></option>
                            <?php endfor; ?>
                        </select>
                    </td>
                    <td style="padding:8px 10px;border:1px solid #d1d5db !important;">
                        <span style="color:#0066cc;font-weight:400;"><?php echo e($category->name); ?></span>
                        <span style="color:#ff0000;font-weight:400;"> (<?php echo e($category->posts_count ?? 3); ?>)</span>
                    </td>
                    <td style="padding:8px;text-align:center;border:1px solid #d1d5db !important;">
                        <select style="width:100%;padding:5px 8px;border:1px solid #d1d5db;border-radius:3px;font-size:12px;">
                            <option>danh sách, mới lên trên</option>
                            <option>danh sách, cũ lên trên</option>
                            <option>theo tiêu đề, mới lên trên</option>
                            <option>theo tiêu đề, cũ lên trên</option>
                            <option selected>theo lượt, mới lên trên</option>
                            <option>theo lượt, cũ lên trên</option>
                            <option>chuyên mục, tin khác năm bên trái</option>
                            <option>chuyên mục, tin khác năm bên phải</option>
                            <option>chuyên mục, tin khác năm bên dưới</option>
                            <option>chuyên mục thành 2 cột</option>
                        </select>
                    </td>
                    <td style="padding:8px;text-align:center;border:1px solid #d1d5db !important;">
                        <select style="width:100%;padding:5px 8px;border:1px solid #d1d5db;border-radius:3px;font-size:12px;">
                            <option>Đình chỉ hoạt động</option>
                            <option <?php if($category->is_active): echo 'selected'; endif; ?>>Hoạt động, hiển thị trên trang chủ</option>
                            <option <?php if(!$category->is_active): echo 'selected'; endif; ?>>Hoạt động, không hiển thị trên trang chủ</option>
                        </select>
                    </td>
                    <td style="padding:8px;text-align:center;border:1px solid #d1d5db !important;">
                        <div style="display:flex;gap:5px;justify-content:center;align-items:center;">
                            <a href="<?php echo e(route('admin.posts.create')); ?>" 
                                style="display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;background:#22c55e;color:#fff;text-decoration:none;border-radius:3px;font-size:13px;"
                                title="Thêm bài viết">
                                <i class="fa-solid fa-plus"></i>
                            </a>
                            <a href="<?php echo e(route('admin.news-categories.edit', $category)); ?>" 
                                style="display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;background:#3b82f6;color:#fff;text-decoration:none;border-radius:3px;font-size:12px;"
                                title="Sửa">
                                <i class="fa-solid fa-pencil"></i>
                            </a>
                            <form method="post" action="<?php echo e(route('admin.news-categories.destroy', $category)); ?>" 
                                onsubmit="return confirm('Xóa chuyên mục này?')" style="display:inline;">
                                <?php echo csrf_field(); ?> <?php echo method_field('delete'); ?>
                                <button type="submit" 
                                    style="display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;background:#ef4444;color:#fff;border:0;border-radius:3px;font-size:12px;cursor:pointer;"
                                    title="Xóa">
                                    <i class="fa-solid fa-times"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr>
                    <td colspan="5" style="padding:40px;text-align:center;color:#9ca3af;border:1px solid #d1d5db !important;">
                        <i class="fa-solid fa-folder-open" style="font-size:48px;display:block;margin-bottom:12px;"></i>
                        <div style="font-size:14px;">Chưa có chuyên mục nào</div>
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<style>
@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.5; }
}
</style>


<section style="background:#fff;border-radius:8px;padding:24px;border:1px solid #e5e7eb !important;">
    <h2 style="font-size:16px;font-weight:600;margin:0 0 20px 0;padding-bottom:12px;border-bottom:2px solid #e5e7eb;display:flex;align-items:center;gap:8px;">
        <i class="fa-solid fa-plus-circle" style="color:#0b7cbf;"></i>
        Thêm chuyên mục
    </h2>
    
    <form method="post" action="<?php echo e(route('admin.news-categories.store')); ?>" enctype="multipart/form-data">
        <?php echo csrf_field(); ?>
        
        <div style="display:grid;grid-template-columns:180px 1fr;gap:16px;margin-bottom:20px;align-items:start;">
            <label style="font-size:13px;font-weight:500;padding-top:8px;">
                Tiêu đề: <span style="color:red;">*</span>
            </label>
            <div>
                <input type="text" name="name" required
                    style="width:100%;padding:8px 12px;border:1px solid #d1d5db !important;border-radius:4px;font-size:13px;">
                <small style="color:#6b7280;font-size:11px;display:block;margin-top:4px;">
                    Số ký tự: 0. Nên nhập tối đa 65 ký tự
                </small>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:180px 1fr;gap:16px;margin-bottom:20px;align-items:start;">
            <label style="font-size:13px;font-weight:500;padding-top:8px;">Liên kết tĩnh:</label>
            <div style="display:flex;gap:8px;align-items:center;">
                <input type="text" name="slug"
                    style="flex:1;padding:8px 12px;border:1px solid #d1d5db !important;border-radius:4px;font-size:13px;">
                <button type="button" style="padding:8px 12px;border:1px solid #d1d5db !important;background:#fff;border-radius:4px;cursor:pointer;">
                    <i class="fa-solid fa-rotate-right" style="font-size:12px;"></i>
                </button>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:180px 1fr;gap:16px;margin-bottom:20px;align-items:center;">
            <label style="font-size:13px;font-weight:500;">Thuộc chuyên mục:</label>
            <select name="parent_id" style="width:100%;padding:8px 12px;border:1px solid #d1d5db !important;border-radius:4px;font-size:13px;">
                <option value="">Là chuyên mục chính</option>
                <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cat): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($cat->id); ?>"><?php echo e($cat->name); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>

        <div style="display:grid;grid-template-columns:180px 1fr;gap:16px;margin-bottom:20px;align-items:center;">
            <label style="font-size:13px;font-weight:500;">Từ khóa:</label>
            <input type="text" name="keywords"
                style="width:100%;padding:8px 12px;border:1px solid #d1d5db !important;border-radius:4px;font-size:13px;">
        </div>

        <div style="display:grid;grid-template-columns:180px 1fr;gap:16px;margin-bottom:20px;align-items:start;">
            <label style="font-size:13px;font-weight:500;padding-top:8px;">Miêu tả:</label>
            <div>
                <textarea name="description" rows="4"
                    style="width:100%;padding:8px 12px;border:1px solid #d1d5db !important;border-radius:4px;font-size:13px;resize:vertical;"></textarea>
                <small style="color:#6b7280;font-size:11px;display:block;margin-top:4px;">
                    Số ký tự: 0. Nên nhập tối đa 160 ký tự
                </small>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:180px 1fr;gap:16px;margin-bottom:20px;align-items:start;">
            <label style="font-size:13px;font-weight:500;padding-top:8px;">Tùy chỉnh Tiêu đề site:</label>
            <div>
                <input type="text" name="seo_title"
                    style="width:100%;padding:8px 12px;border:1px solid #d1d5db !important;border-radius:4px;font-size:13px;">
                <small style="color:#6b7280;font-size:11px;display:block;margin-top:4px;">
                    Số ký tự: 0. Nên nhập tối đa 65 ký tự
                </small>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:180px 1fr;gap:16px;margin-bottom:20px;align-items:center;">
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

        <div style="display:grid;grid-template-columns:180px 1fr;gap:16px;margin-bottom:20px;align-items:start;">
            <label style="font-size:13px;font-weight:500;padding-top:8px;">Các nhóm được xem chi tiết bài viết:</label>
            <div style="display:grid;grid-template-columns:repeat(2, 1fr);gap:8px;">
                <label style="display:flex;align-items:center;gap:6px;font-size:13px;font-weight:400;cursor:pointer;">
                    <input type="checkbox" name="view_groups[]" value="admin" style="width:16px;height:16px;">
                    <span>Quản trị tối cao</span>
                </label>
                <label style="display:flex;align-items:center;gap:6px;font-size:13px;font-weight:400;cursor:pointer;">
                    <input type="checkbox" name="view_groups[]" value="moderator" style="width:16px;height:16px;">
                    <span>Điều hành chung</span>
                </label>
                <label style="display:flex;align-items:center;gap:6px;font-size:13px;font-weight:400;cursor:pointer;">
                    <input type="checkbox" name="view_groups[]" value="manager" style="width:16px;height:16px;">
                    <span>Quản lý module</span>
                </label>
                <label style="display:flex;align-items:center;gap:6px;font-size:13px;font-weight:400;cursor:pointer;">
                    <input type="checkbox" name="view_groups[]" value="member" style="width:16px;height:16px;">
                    <span>Thành viên chính thức</span>
                </label>
                <label style="display:flex;align-items:center;gap:6px;font-size:13px;font-weight:400;cursor:pointer;">
                    <input type="checkbox" name="view_groups[]" value="new_member" style="width:16px;height:16px;">
                    <span>Thành viên mới</span>
                </label>
                <label style="display:flex;align-items:center;gap:6px;font-size:13px;font-weight:400;cursor:pointer;">
                    <input type="checkbox" name="view_groups[]" value="guest" style="width:16px;height:16px;">
                    <span>Khách</span>
                </label>
                <label style="display:flex;align-items:center;gap:6px;font-size:13px;font-weight:700;cursor:pointer;">
                    <input type="checkbox" name="view_groups[]" value="all" checked style="width:16px;height:16px;">
                    <span>Tất cả</span>
                </label>
                <label style="display:flex;align-items:center;gap:6px;font-size:13px;font-weight:400;cursor:pointer;">
                    <input type="checkbox" name="view_groups[]" value="bgk_semi" style="width:16px;height:16px;">
                    <span>BGK Vòng bán kết</span>
                </label>
                <label style="display:flex;align-items:center;gap:6px;font-size:13px;font-weight:400;cursor:pointer;">
                    <input type="checkbox" name="view_groups[]" value="bgk_final" style="width:16px;height:16px;">
                    <span>BGK Vòng Chung kết</span>
                </label>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:180px 1fr;gap:16px;margin-bottom:20px;align-items:start;">
            <label style="font-size:13px;font-weight:500;padding-top:8px;">Nội dung chi tiết:</label>
            <div>
                <textarea name="content" id="category-content" rows="10"
                    style="width:100%;padding:8px 12px;border:1px solid #d1d5db !important;border-radius:4px;font-size:13px;"></textarea>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:180px 1fr;gap:16px;margin-bottom:20px;align-items:start;">
            <label style="font-size:13px;font-weight:500;padding-top:8px;">Hiển thị nội dung chi tiết khi xem chủ đề:</label>
            <div style="display:flex;flex-direction:column;gap:8px;">
                <label style="display:flex;align-items:center;gap:6px;font-size:13px;font-weight:400;cursor:pointer;">
                    <input type="radio" name="show_content" value="none" checked style="width:16px;height:16px;">
                    <span>Không hiển thị</span>
                </label>
                <label style="display:flex;align-items:center;gap:6px;font-size:13px;font-weight:400;cursor:pointer;">
                    <input type="radio" name="show_content" value="first_page" style="width:16px;height:16px;">
                    <span>Hiển thị tại trang số 1 của chủ đề</span>
                </label>
                <label style="display:flex;align-items:center;gap:6px;font-size:13px;font-weight:400;cursor:pointer;">
                    <input type="radio" name="show_content" value="all_pages" style="width:16px;height:16px;">
                    <span>Hiển thị ở tất cả các trang của chủ đề</span>
                </label>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:180px 1fr;gap:16px;margin-bottom:20px;align-items:start;">
            <label style="font-size:13px;font-weight:500;padding-top:8px;">Hiển thị các block phụ:</label>
            <div style="display:flex;flex-direction:column;gap:8px;">
                <label style="display:flex;align-items:center;gap:6px;font-size:13px;font-weight:400;cursor:pointer;">
                    <input type="checkbox" name="blocks[]" value="top" style="width:16px;height:16px;">
                    <span>Block bên trên chuyên mục</span>
                </label>
                <label style="display:flex;align-items:center;gap:6px;font-size:13px;font-weight:400;cursor:pointer;">
                    <input type="checkbox" name="blocks[]" value="bottom" style="width:16px;height:16px;">
                    <span>Block bên dưới chuyên mục</span>
                </label>
            </div>
        </div>

        <div style="padding:16px 0;border-top:1px solid #e5e7eb;display:flex;gap:10px;">
            <button type="submit" 
                style="padding:9px 24px;background:#17a2b8;color:#fff;border:0;border-radius:4px;font-size:13px;font-weight:600;cursor:pointer;">
                <i class="fa-solid fa-save"></i> Lưu thay đổi
            </button>
            <button type="reset" 
                style="padding:9px 24px;background:#6b7280;color:#fff;border:0;border-radius:4px;font-size:13px;font-weight:600;cursor:pointer;">
                <i class="fa-solid fa-rotate-left"></i> Làm lại
            </button>
        </div>
    </form>
</section>

<?php $__env->startPush('scripts'); ?>
<script src="https://cdn.tiny.cloud/1/7vcvi49h0xfqt2vk291iz4jcfni87y9h0gpobgm4fbsq2xla/tinymce/7/tinymce.min.js" referrerpolicy="origin"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    if (typeof tinymce !== 'undefined') {
        tinymce.init({
            selector: '#category-content',
            height: 300,
            menubar: true,
            plugins: [
                'advlist', 'autolink', 'lists', 'link', 'image', 'charmap', 'preview',
                'anchor', 'searchreplace', 'visualblocks', 'code', 'fullscreen',
                'insertdatetime', 'media', 'table', 'help', 'wordcount'
            ],
            toolbar: 'undo redo | blocks | bold italic underline strikethrough | ' +
                'alignleft aligncenter alignright alignjustify | ' +
                'bullist numlist outdent indent | removeformat | code | help',
            language: 'vi',
            content_style: 'body { font-family:Arial,sans-serif; font-size:13px }'
        });
    }
});
</script>
<?php $__env->stopPush(); ?>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\dean1665\resources\views/admin/news-categories/index.blade.php ENDPATH**/ ?>