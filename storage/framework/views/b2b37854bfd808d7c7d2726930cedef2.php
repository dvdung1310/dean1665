<?php $__env->startSection('title','Danh sách bài viết'); ?>
<?php $__env->startSection('content'); ?>

<div class="admin-title">
    <div>
        <h1>Danh sách bài viết</h1>
    </div>
    <div style="display:flex;gap:10px;">
        <a class="btn secondary" href="<?php echo e(route('admin.posts.create')); ?>">
            <i class="fa-solid fa-plus"></i> Thêm tin tức
        </a>
        <button type="button" class="btn secondary">
            <i class="fa-solid fa-file-export"></i> Xuất Excel
        </button>
    </div>
</div>


<section style="background:#fff;padding:20px;border-radius:8px;margin-bottom:20px;border:1px solid #e5e7eb !important;">
    <form class="user-filters" method="get" action="<?php echo e(route('admin.posts.index')); ?>" style="display:flex;gap:12px;align-items:center;flex-wrap:wrap;">
        <input type="text" name="q" value="<?php echo e(request('q')); ?>" placeholder="Từ khóa tìm kiếm"
            style="flex:1;min-width:200px;padding:8px 12px;border:1px solid #d1d5db !important;border-radius:4px;font-size:13px;">
        
        <select name="category" style="padding:8px 12px;border:1px solid #d1d5db !important;border-radius:4px;font-size:13px;min-width:180px;">
            <option value="">Tìm kiếm theo →</option>
            <option value="title" <?php if(request('category')==='title'): echo 'selected'; endif; ?>>Tiêu đề</option>
            <option value="author" <?php if(request('category')==='author'): echo 'selected'; endif; ?>>Tác giả</option>
            <option value="content" <?php if(request('category')==='content'): echo 'selected'; endif; ?>>Nội dung</option>
        </select>

        <select name="status" style="padding:8px 12px;border:1px solid #d1d5db !important;border-radius:4px;font-size:13px;min-width:180px;">
            <option value="">Tất cả các chuyên mục</option>
            <?php $__currentLoopData = $categories ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cat): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <option value="<?php echo e($cat->id); ?>" <?php if(request('status')==$cat->id): echo 'selected'; endif; ?>><?php echo e($cat->name); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>

        <select name="per_page" style="padding:8px 12px;border:1px solid #d1d5db !important;border-radius:4px;font-size:13px;">
            <option value="-- Trạng thái --">-- Trạng thái --</option>
            <option value="published" <?php if(request('per_page')==='published'): echo 'selected'; endif; ?>>Xuất bản</option>
            <option value="draft" <?php if(request('per_page')==='draft'): echo 'selected'; endif; ?>>Bản nháp</option>
        </select>

        <input type="number" name="limit" value="<?php echo e(request('limit', 50)); ?>" placeholder="50"
            style="width:80px;padding:8px 12px;border:1px solid #d1d5db !important;border-radius:4px;font-size:13px;">

        <button type="submit" class="btn" style="padding:8px 20px;background:#0b7cbf;color:#fff;border:0;border-radius:4px;font-size:13px;font-weight:600;cursor:pointer;">
            Tìm kiếm
        </button>
    </form>
    
    <div style="margin-top:12px;font-size:12px;color:#6b7280;font-style:italic;">
        Từ khóa tìm kiếm không ít hơn 2 ký tự, không lớn hơn 64 ký tự, không dùng các mã html
    </div>
</div>


<section style="background:#fff;border-radius:8px;overflow:hidden;border:1px solid #e5e7eb !important;">
    <div style="overflow-x:auto;">
        <table style="width:100%;table-layout:fixed;border-collapse:collapse;font-size:13px;">
            <thead>
                <tr style="background:#f9fafb;">
                    <th style="padding:12px 10px;text-align:center;font-weight:600;width:50px;border:1px solid #d1d5db !important;">
                        <input type="checkbox" style="width:16px;height:16px;cursor:pointer;">
                    </th>
                    <th style="padding:12px 10px;text-align:left;font-weight:600;border:1px solid #d1d5db !important;">Tiêu đề</th>
                    <th style="padding:12px 10px;text-align:center;font-weight:600;width:160px;border:1px solid #d1d5db !important;">Thời gian đăng</th>
                    <th style="padding:12px 10px;text-align:center;font-weight:600;width:130px;border:1px solid #d1d5db !important;">Người tạo</th>
                    <th style="padding:12px 10px;text-align:center;font-weight:600;width:110px;border:1px solid #d1d5db !important;">Trạng thái</th>
                    <th style="padding:12px 10px;text-align:center;font-weight:600;width:70px;border:1px solid #d1d5db !important;">
                        <i class="fa-regular fa-eye" title="Lượt xem"></i>
                    </th>
                    <th style="padding:12px 10px;text-align:center;font-weight:600;width:70px;border:1px solid #d1d5db !important;">
                        <i class="fa-regular fa-comment" title="Bình luận"></i>
                    </th>
                    <th style="padding:12px 10px;text-align:center;font-weight:600;width:70px;border:1px solid #d1d5db !important;">
                        <i class="fa-solid fa-tag" title="Tags"></i>
                    </th>
                    <th style="padding:12px 16px;text-align:center;font-weight:600;width:180px;border:1px solid #d1d5db !important;">Chức năng</th>
                </tr>
            </thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $posts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $post): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                    <td style="padding:10px;text-align:center;border:1px solid #e5e7eb !important;">
                        <input type="checkbox" value="<?php echo e($post->id); ?>" style="width:16px;height:16px;cursor:pointer;">
                    </td>
                    <td style="padding:10px;border:1px solid #e5e7eb !important;max-width:300px;">
                        <a href="<?php echo e(route('admin.posts.edit', $post)); ?>" 
                            style="color:#0b3d91;font-weight:500;text-decoration:none;display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:100%;"
                            title="<?php echo e($post->title); ?>">
                            <?php echo e($post->title); ?>

                        </a>
                    </td>
                    <td style="padding:10px;text-align:center;color:#6b7280;border:1px solid #e5e7eb !important;">
                        <?php echo e($post->published_at ? $post->published_at->format('H:i d/m/Y') : '—'); ?>

                    </td>
                    <td style="padding:10px;text-align:center;border:1px solid #e5e7eb !important;">
                        <?php echo e($post->author?->name ?: 'admin11'); ?>

                    </td>
                    <td style="padding:10px;text-align:center;border:1px solid #e5e7eb !important;">
                        <?php if($post->status === 'published'): ?>
                        <span style="display:inline-block;padding:4px 10px;background:#dcfce7;color:#166534;border-radius:4px;font-size:12px;font-weight:500;">
                            Xuất bản
                        </span>
                        <?php else: ?>
                        <span style="display:inline-block;padding:4px 10px;background:#fef3c7;color:#92400e;border-radius:4px;font-size:12px;font-weight:500;">
                            Bản nháp
                        </span>
                        <?php endif; ?>
                    </td>
                    <td style="padding:10px;text-align:center;color:#6b7280;border:1px solid #e5e7eb !important;">
                        <?php echo e($post->views ?? 0); ?>

                    </td>
                    <td style="padding:10px;text-align:center;color:#6b7280;border:1px solid #e5e7eb !important;">
                        <?php echo e($post->comments_count ?? 0); ?>

                    </td>
                    <td style="padding:10px;text-align:center;color:#6b7280;border:1px solid #e5e7eb !important;">
                        <?php echo e($post->tags ? count(explode(',', $post->tags)) : 0); ?>

                    </td>
                    <td style="padding:10px 16px;text-align:center;border:1px solid #e5e7eb !important;">
                        <div style="display:flex;gap:6px;justify-content:center;align-items:center;">
                            <?php if(auth()->user()->hasPermission('news.edit')): ?>
                            <a href="<?php echo e(route('admin.posts.edit', $post)); ?>" 
                                style="display:inline-flex;align-items:center;gap:4px;padding:6px 12px;background:#0b7cbf;color:#fff;text-decoration:none;border-radius:4px;font-size:12px;font-weight:600;"
                                title="Sửa">
                                <i class="fa-regular fa-pen-to-square"></i> Sửa
                            </a>
                            <form method="post" action="<?php echo e(route('admin.posts.destroy', $post)); ?>" 
                                onsubmit="return confirm('Xóa bài viết này?')" style="display:inline;">
                                <?php echo csrf_field(); ?> <?php echo method_field('delete'); ?>
                                <button type="submit" 
                                    style="display:inline-flex;align-items:center;gap:4px;padding:6px 12px;background:#dc2626;color:#fff;border:0;border-radius:4px;font-size:12px;font-weight:600;cursor:pointer;"
                                    title="Xóa">
                                    <i class="fa-regular fa-trash-can"></i> Xóa
                                </button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr>
                    <td colspan="9" style="padding:40px;text-align:center;color:#9ca3af;border:1px solid #e5e7eb !important;">
                        <i class="fa-regular fa-newspaper" style="font-size:48px;display:block;margin-bottom:12px;"></i>
                        <div style="font-size:14px;">Không có bài viết nào</div>
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <?php if($posts->hasPages()): ?>
    <div style="padding:16px 20px;border-top:1px solid #e5e7eb !important;display:flex;justify-content:space-between;align-items:center;">
        <div style="font-size:13px;color:#6b7280;">
            Hiển thị <?php echo e($posts->firstItem() ?? 0); ?>–<?php echo e($posts->lastItem() ?? 0); ?> trong <?php echo e($posts->total()); ?> bài viết
        </div>
        <?php echo e($posts->links()); ?>

    </div>
    <?php endif; ?>
</section>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\dean1665\resources\views/admin/posts/index.blade.php ENDPATH**/ ?>