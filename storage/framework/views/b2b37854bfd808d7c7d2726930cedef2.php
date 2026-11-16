<?php $__env->startSection('title','Kiến thức & Tin tức'); ?>
<?php $__env->startSection('content'); ?>
<style>
    .post-filters{display:grid;grid-template-columns:minmax(240px,1fr) 170px 170px 150px auto auto;gap:12px;align-items:end;margin-bottom:22px}
    .post-filters label{display:flex;flex-direction:column;gap:7px;color:var(--muted);font-size:10px;font-weight:700;text-transform:uppercase}
    .post-filters input,.post-filters select{height:42px;border:1px solid var(--line);padding:0 12px;background:#fff;font:12px inherit;outline:none}
    .post-filters input:focus,.post-filters select:focus{border-color:#F37322;box-shadow:0 0 0 3px #f3732218}
    .post-filter-reset{height:42px;display:flex;align-items:center;padding:0 14px;color:var(--muted);font-size:12px}
    @media(max-width:1000px){.post-filters{grid-template-columns:1fr 1fr 1fr}.post-filters label:first-child{grid-column:span 2}}
    @media(max-width:600px){.post-filters{grid-template-columns:1fr 1fr}.post-filters label:first-child{grid-column:span 2}.post-filters .btn{width:100%}}
</style>
<div class="admin-title"><div><h1>Kiến thức &amp; Tin tức</h1><p>Quản lý nội dung hiển thị trên website.</p></div><?php if(auth()->user()->hasPermission('news.create')): ?><a class="btn" href="<?php echo e(route('admin.posts.create')); ?>">＋ Viết bài mới</a><?php endif; ?></div>
<section class="panel">
    <form class="post-filters" method="get" action="<?php echo e(route('admin.posts.index')); ?>">
        <label>Tìm bài viết<input name="q" value="<?php echo e(request('q')); ?>" placeholder="Nhập tiêu đề bài viết..."></label>
        <label>Từ ngày<input type="date" name="date_from" value="<?php echo e(request('date_from')); ?>"></label>
        <label>Đến ngày<input type="date" name="date_to" value="<?php echo e(request('date_to')); ?>"></label>
        <label>Hiển thị mỗi trang<select name="per_page"><?php $__currentLoopData = [10,15,25,50]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $size): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($size); ?>" <?php if((int)request('per_page',15)===$size): echo 'selected'; endif; ?>><?php echo e($size); ?> bài</option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></label>
        <button class="btn" type="submit">Lọc dữ liệu</button>
        <?php if(request()->hasAny(['q','date_from','date_to','per_page'])): ?><a class="post-filter-reset" href="<?php echo e(route('admin.posts.index')); ?>">Đặt lại</a><?php endif; ?>
    </form>
    <?php $__errorArgs = ['date_to'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="alert error">Ngày kết thúc phải bằng hoặc sau ngày bắt đầu.</div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    <div class="table-wrap"><table><thead><tr><th>Bài viết</th><th>Tác giả</th><th>Ngày xuất bản</th><th>Trạng thái</th><th></th></tr></thead><tbody>
    <?php $__empty_1 = true; $__currentLoopData = $posts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $post): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><tr><td><div class="table-product"><?php if($post->featuredImage): ?><img src="<?php echo e($post->featuredImage->url); ?>" alt=""><?php endif; ?><div><b><?php echo e($post->title); ?></b><small>/<?php echo e($post->slug); ?></small></div></div></td><td><?php echo e($post->author?->name ?: '—'); ?></td><td><?php echo e($post->published_at?->format('d/m/Y H:i') ?: '—'); ?></td><td><span class="badge <?php echo e($post->status==='published'?'on':'warn'); ?>"><?php echo e($post->status==='published'?'Đã đăng':'Bản nháp'); ?></span></td><td class="actions"><?php if($post->status==='published'): ?><a href="<?php echo e(route('news.show',$post->slug)); ?>" target="_blank">Xem</a><?php endif; ?> <?php if(auth()->user()->hasPermission('news.edit')): ?><a href="<?php echo e(route('admin.posts.edit',$post)); ?>">Sửa</a><form method="post" action="<?php echo e(route('admin.posts.destroy',$post)); ?>" onsubmit="return confirm('Xóa bài viết này?')"><?php echo csrf_field(); ?> <?php echo method_field('delete'); ?><button>Xóa</button></form><?php endif; ?></td></tr>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><tr><td colspan="5" class="empty">Không tìm thấy bài viết phù hợp.</td></tr><?php endif; ?>
    </tbody></table></div>
    <?php echo e($posts->links()); ?>

</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\dean1665\resources\views/admin/posts/index.blade.php ENDPATH**/ ?>