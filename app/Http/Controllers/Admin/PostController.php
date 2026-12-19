<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Media, Post, NewsCategory};
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PostController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q'        => ['nullable', 'string', 'max:220'],
            'status'   => ['nullable', 'in:published,draft,scheduled,expired'],
            'category' => ['nullable', 'integer'],
            'date_from' => ['nullable', 'date'],
            'date_to'  => ['nullable', 'date', 'after_or_equal:date_from'],
            'per_page' => ['nullable', Rule::in(['10', '15', '25', '50'])],
        ]);
        $perPage = (int) ($filters['per_page'] ?? 15);
        $posts = Post::with(['author','featuredImage','newsCategory'])
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where('title', 'like', "%{$term}%"))
            ->when($filters['status'] ?? null, fn ($q, $s) => match ($s) {
                'draft' => $q->where('status', 'draft'),
                'published' => $q->published(),
                'scheduled' => $q->where('status', 'published')->where('published_at', '>', now()),
                'expired' => $q->where('status', 'published')->whereNotNull('expires_at')->where('expires_at', '<=', now()),
            })
            ->when($filters['category'] ?? null, fn ($q, $id) => ($category = NewsCategory::find($id)) ? $q->whereIn('news_category_id', $category->descendantIdsWithSelf()) : $q->whereRaw('1 = 0'))
            ->when($filters['date_from'] ?? null, fn ($q, $date) => $q->whereDate('published_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($q, $date) => $q->whereDate('published_at', '<=', $date))
            ->latest('published_at')->latest('id')->paginate($perPage)->withQueryString();

        $published = Post::where('status', 'published')->count();
        $drafts    = Post::where('status', 'draft')->count();

        $categories = NewsCategory::flatTree();

        return view('admin.posts.index', compact('posts', 'published', 'drafts', 'categories'));
    }
    public function create() { return $this->form(new Post); }
    public function store(Request $request)
    {
        $data = $this->data($request);
        $attachments = $this->attachmentIds($request);
        $data['user_id'] = auth()->id();
        $post = \Illuminate\Support\Facades\DB::transaction(function () use ($data, $attachments) {
            $post = Post::create($data);
            $this->saveAttachments($post, $attachments);
            return $post;
        });

        return redirect()->route('admin.posts.edit', $post)->with('success', $this->message($post, 'Đã tạo bài viết'));
    }
    public function edit(Post $post) { return $this->form($post); }
    public function update(Request $request, Post $post)
    {
        $data = $this->data($request, $post);
        $attachments = $this->attachmentIds($request);
        \Illuminate\Support\Facades\DB::transaction(function () use ($post, $data, $attachments) {
            $post->update($data);
            $this->saveAttachments($post, $attachments);
        });

        return redirect()->route('admin.posts.edit', $post)->with('success', $this->message($post, 'Đã cập nhật bài viết'));
    }
    public function destroy(Post $post)
    {
        $post->attachments()->detach();
        $post->delete();
        return redirect()->route('admin.posts.index')->with('success', 'Đã xóa bài viết.');
    }

    private function message(Post $post, string $prefix): string
    {
        return $prefix.match (true) {
            $post->status === 'draft' => ' (bản nháp, chưa hiển thị trên website).',
            $post->published_at?->isFuture() => ' và hẹn giờ đăng lúc '.$post->published_at->format('H:i d/m/Y').'.',
            $post->expires_at?->isPast() => ', nhưng bài đã quá thời gian hết hạn nên không hiển thị.',
            default => ' và đang hiển thị trên website.',
        };
    }
    private function form(Post $post) { 
        $post->load('attachments'); // Eager load attachments
        return view('admin.posts.form',[
            'post' => $post,
            'media' => Media::latest()->get(),
            'categories' => NewsCategory::flatTree(),
        ]); 
    }
    
    /** null = form không gửi danh sách đính kèm, giữ nguyên đính kèm hiện có. */
    private function attachmentIds(Request $request): ?array
    {
        if (!$request->has('attachment_ids')) return null;
        $validated = $request->validate(['attachment_ids' => 'nullable|array', 'attachment_ids.*' => 'integer|exists:media,id']);
        return array_values($validated['attachment_ids'] ?? []);
    }

    /** Lưu attachments (nhiều ảnh, video, PDF) vào bảng mediables theo thứ tự. */
    private function saveAttachments(Post $post, ?array $attachmentIds): void
    {
        if ($attachmentIds === null) return;
        $sync = [];
        foreach ($attachmentIds as $index => $mediaId) {
            $sync[$mediaId] = ['sort_order' => $index, 'is_primary' => false];
        }
        $post->attachments()->sync($sync);
    }

    private function data(Request $request, ?Post $post=null): array
    {
        $data=$request->validate([
            'title'=>'required|string|min:5|max:220','slug'=>['nullable','max:240',Rule::unique('posts','slug')->ignore($post?->id)],
            'excerpt'=>'nullable|max:700','content'=>'required','featured_image_id'=>'nullable|exists:media,id',
            'news_category_id'=>'nullable|integer|exists:news_categories,id',
            'status'=>['required',Rule::in(['draft','published'])],'published_at'=>'nullable|date',
            'video_url'=>'nullable|url|max:500',
            // Các trường mới
            'post_group'=>'nullable|in:featured,latest',
            'keywords'=>'nullable|string|max:1000',
            'tags'=>'nullable|string|max:1000',
            'featured_on_homepage'=>'nullable|boolean',
            'allow_comments'=>'nullable|boolean',
            'allow_print'=>'nullable|boolean',
            'allow_send'=>'nullable|boolean',
            'keep_copyright'=>'nullable|boolean',
            'layout_id'=>'nullable|integer|in:1,2,3',
            'expires_at'=>'nullable|date',
        ], [
            'title.required'=>'Vui lòng nhập tiêu đề bài viết.',
            'title.min'=>'Tiêu đề cần ít nhất 5 ký tự.',
            'content.required'=>'Vui lòng nhập nội dung bài viết.',
            'slug.unique'=>'Đường dẫn này đã được dùng cho bài viết khác.',
            'video_url.url'=>'Liên kết video không hợp lệ.',
        ]);
        if(filled($data['video_url']??null) && !(new Post(['video_url'=>$data['video_url']]))->video_embed_url){
            throw \Illuminate\Validation\ValidationException::withMessages(['video_url'=>'Chỉ hỗ trợ liên kết video YouTube hoặc Vimeo.']);
        }
        if(preg_replace('/[\s\x{00A0}]+/u','',html_entity_decode(strip_tags($data['content'],'<img><iframe><video><table>'),ENT_QUOTES|ENT_HTML5,'UTF-8'))===''){
            throw \Illuminate\Validation\ValidationException::withMessages(['content'=>'Vui lòng nhập nội dung bài viết.']);
        }
        
        // Convert checkbox values
        $data['featured_on_homepage'] = isset($data['featured_on_homepage']) && $data['featured_on_homepage'] === '1';
        $data['allow_comments'] = isset($data['allow_comments']) && $data['allow_comments'] === '1';
        $data['allow_print'] = isset($data['allow_print']) && $data['allow_print'] === '1';
        $data['allow_send'] = isset($data['allow_send']) && $data['allow_send'] === '1';
        $data['keep_copyright'] = isset($data['keep_copyright']) && $data['keep_copyright'] === '1';
        
        $data['slug']=Str::slug(($data['slug'] ?? null) ?: $data['title']);
        validator(['slug'=>$data['slug']], ['slug'=>['required',Rule::unique('posts','slug')->ignore($post?->id)]], ['slug.required'=>'Không tạo được đường dẫn từ tiêu đề, vui lòng nhập đường dẫn.','slug.unique'=>'Đường dẫn này đã được dùng cho bài viết khác.'])->validate();
        // Đăng: để trống thời gian thì đăng ngay; thời gian tương lai là hẹn giờ. Nháp: giữ thời gian đã chọn để lần đăng sau dùng lại.
        if($data['status']==='published' && empty($data['published_at'])) $data['published_at']=now();
        if(filled($data['expires_at']??null) && \Illuminate\Support\Carbon::parse($data['expires_at'])->lte(\Illuminate\Support\Carbon::parse($data['published_at'] ?? now()))){
            throw \Illuminate\Validation\ValidationException::withMessages(['expires_at'=>'Thời gian hết hạn phải sau thời gian đăng.']);
        }
        return $data;
    }
}
