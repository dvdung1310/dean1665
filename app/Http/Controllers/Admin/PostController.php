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
            'status'   => ['nullable', 'in:published,draft'],
            'date_from' => ['nullable', 'date'],
            'date_to'  => ['nullable', 'date', 'after_or_equal:date_from'],
            'per_page' => ['nullable', Rule::in(['10', '15', '25', '50'])],
        ]);
        $perPage = (int) ($filters['per_page'] ?? 15);
        $posts = Post::with(['author','featuredImage'])
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where('title', 'like', "%{$term}%"))
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filters['date_from'] ?? null, fn ($q, $date) => $q->whereDate('published_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($q, $date) => $q->whereDate('published_at', '<=', $date))
            ->latest('published_at')->latest('id')->paginate($perPage)->withQueryString();

        $published = Post::where('status', 'published')->count();
        $drafts    = Post::where('status', 'draft')->count();

        return view('admin.posts.index', compact('posts', 'published', 'drafts'));
    }
    public function create() { return $this->form(new Post); }
    public function store(Request $request)
    {
        $data = $this->data($request); 
        $data['user_id'] = auth()->id();
        $post = Post::create($data);
        
        // Lưu attachments (nhiều ảnh, video, PDF)
        $this->saveAttachments($post, $request);
        
        return redirect()->route('admin.posts.index')->with('success','Đã tạo bài viết.');
    }
    public function edit(Post $post) { return $this->form($post); }
    public function update(Request $request, Post $post)
    {
        $post->update($this->data($request,$post));
        
        // Cập nhật attachments
        $this->saveAttachments($post, $request);
        
        return redirect()->route('admin.posts.index')->with('success','Đã cập nhật bài viết.');
    }
    public function destroy(Post $post) { $post->delete(); return back()->with('success','Đã xóa bài viết.'); }
    private function form(Post $post) { 
        $post->load('attachments'); // Eager load attachments
        return view('admin.posts.form',[
            'post' => $post,
            'media' => Media::latest()->get(),
            'categories' => NewsCategory::flatTree(),
        ]); 
    }
    
    /** Lưu attachments (nhiều ảnh, video, PDF) vào bảng mediables */
    private function saveAttachments(Post $post, Request $request): void
    {
        $validated = $request->validate([
            'attachment_ids'    => 'nullable|array',
            'attachment_ids.*'  => 'exists:media,id',
        ]);
        
        $attachmentIds = $validated['attachment_ids'] ?? [];
        
        if (empty($attachmentIds)) {
            $post->attachments()->detach();
            return;
        }
        
        // Sync attachments với sort_order
        $sync = [];
        foreach ($attachmentIds as $index => $mediaId) {
            $sync[$mediaId] = [
                'sort_order'  => $index,
                'is_primary'  => false,
            ];
        }
        $post->attachments()->sync($sync);
    }
    private function data(Request $request, ?Post $post=null): array
    {
        $data=$request->validate([
            'title'=>'required|max:220','slug'=>['nullable','max:240',Rule::unique('posts','slug')->ignore($post?->id)],
            'excerpt'=>'nullable|max:700','content'=>'required','featured_image_id'=>'nullable|exists:media,id',
            'news_category_id'=>'nullable|exists:news_categories,id',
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
            'layout_id'=>'nullable|integer',
            'expires_at'=>'nullable|date',
        ]);
        
        // Convert checkbox values
        $data['featured_on_homepage'] = isset($data['featured_on_homepage']) && $data['featured_on_homepage'] === '1';
        $data['allow_comments'] = isset($data['allow_comments']) && $data['allow_comments'] === '1';
        $data['allow_print'] = isset($data['allow_print']) && $data['allow_print'] === '1';
        $data['allow_send'] = isset($data['allow_send']) && $data['allow_send'] === '1';
        $data['keep_copyright'] = isset($data['keep_copyright']) && $data['keep_copyright'] === '1';
        
        $data['slug']=Str::slug($data['slug'] ?: $data['title']);
        validator(['slug'=>$data['slug']], ['slug'=>Rule::unique('posts','slug')->ignore($post?->id)])->validate();
        if($data['status']==='published' && empty($data['published_at'])) $data['published_at']=now();
        if($data['status']==='draft') $data['published_at']=null;
        return $data;
    }
}
