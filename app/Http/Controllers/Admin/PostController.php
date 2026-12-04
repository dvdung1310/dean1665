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
        $categories = NewsCategory::flatTree();

        return view('admin.posts.index', compact('posts', 'published', 'drafts', 'categories'));
    }
    public function create() { return $this->form(new Post); }
    public function store(Request $request)
    {
        $data = $this->data($request); 
        $data['user_id'] = auth()->id();
        // author_name mặc định là tên người đăng nếu để trống
        if (empty($data['author_name'])) {
            $data['author_name'] = auth()->user()->name;
        }
        
        // Tách tags ra trước khi create
        $tagIds = $data['tags'] ?? [];
        unset($data['tags']);
        
        $post = Post::create($data);
        
        // Sync tags
        if (!empty($tagIds)) {
            $post->tags()->sync($tagIds);
        }
        
        $this->saveAttachments($post, $request);
        return redirect()->route('admin.posts.index')->with('success','Đã tạo bài viết.');
    }
    public function edit(Post $post) { return $this->form($post); }
    public function update(Request $request, Post $post)
    {
        $data = $this->data($request, $post);
        
        // Tách tags ra trước khi update
        $tagIds = $data['tags'] ?? [];
        unset($data['tags']);
        
        $post->update($data);
        
        // Sync tags
        $post->tags()->sync($tagIds);
        
        // Cập nhật attachments
        $this->saveAttachments($post, $request);
        
        return redirect()->route('admin.posts.index')->with('success','Đã cập nhật bài viết.');
    }
    public function destroy(Post $post) { $post->delete(); return back()->with('success','Đã xóa bài viết.'); }
    private function form(Post $post) { 
        $post->load('attachments', 'tags'); // Eager load attachments and tags
        
        // Get all categories - simple approach
        $categories = NewsCategory::orderBy('sort_order')->orderBy('name')->get();
        
        return view('admin.posts.form',[
            'post' => $post,
            'media' => Media::latest()->get(),
            'categories' => $categories,
            'tags' => \App\Models\Tag::orderBy('name')->get(),
        ]); 
    }
    
    private function flattenCategories($categories, &$result, $depth = 0)
    {
        foreach ($categories as $category) {
            $category->depth_prefix = str_repeat('— ', $depth);
            $result[] = $category;
            if ($category->children->isNotEmpty()) {
                $this->flattenCategories($category->children, $result, $depth + 1);
            }
        }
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
            'title'              => 'required|max:220',
            'slug'               => ['nullable','max:240',Rule::unique('posts','slug')->ignore($post?->id)],
            'excerpt'            => 'nullable|max:700',
            'introduction'       => 'nullable|string',
            'content'            => 'required',
            'featured_image_id'  => 'nullable|exists:media,id',
            'news_category_id'   => 'nullable|exists:news_categories,id',
            'status'             => ['nullable', Rule::in(['draft','published'])],
            'published_at'       => 'nullable|date',
            'video_url'          => 'nullable|url|max:500',
            'post_group'         => 'nullable|in:featured,latest',
            'keywords'           => 'nullable|string|max:1000',
            'tags'               => 'nullable|array',
            'tags.*'             => 'exists:tags,id',
            'featured_on_homepage' => 'nullable',
            'allow_comments'     => 'nullable',
            'allow_print'        => 'nullable',
            'allow_send'         => 'nullable',
            'keep_copyright'     => 'nullable',
            'layout_id'          => 'nullable|integer',
            'expires_at'         => 'nullable|date',
            'author_name'        => 'nullable|string|max:200',
            'source_name'        => 'nullable|string|max:300',
            'source_link_new_tab'=> 'nullable',
            'seo_title'          => 'nullable|string|max:255',
            'seo_description'    => 'nullable|string|max:500',
            'archive_after_expire'=> 'nullable',
            'published_date'     => 'nullable|date|after_or_equal:1970-01-01|before_or_equal:2099-12-31',
            'published_hour'     => 'nullable|string|in:00,01,02,03,04,05,06,07,08,09,10,11,12,13,14,15,16,17,18,19,20,21,22,23',
            'published_minute'   => 'nullable|string|in:00,05,10,15,20,25,30,35,40,45,50,55',
            'expires_date'       => 'nullable|date|after_or_equal:1970-01-01|before_or_equal:2099-12-31',
            'expires_hour'       => 'nullable|string|in:00,01,02,03,04,05,06,07,08,09,10,11,12,13,14,15,16,17,18,19,20,21,22,23',
            'expires_minute'     => 'nullable|string|in:00,05,10,15,20,25,30,35,40,45,50,55',
            'contact_fanpage'    => 'nullable|string|max:300',
            'contact_email'      => 'nullable|email|max:150',
        ]);

        // Xác định status từ button submit hoặc field status
        $status = $request->input('status', 'draft');
        $data['status'] = in_array($status, ['draft','published']) ? $status : 'draft';

        // Convert checkbox (chỉ gửi lên khi checked, không gửi = false)
        $data['featured_on_homepage'] = $request->has('featured_on_homepage');
        $data['allow_comments']       = $request->has('allow_comments');
        $data['allow_print']          = $request->has('allow_print');
        $data['allow_send']           = $request->has('allow_send');
        $data['keep_copyright']       = $request->has('keep_copyright');
        $data['source_link_new_tab']  = $request->has('source_link_new_tab');
        $data['archive_after_expire'] = $request->has('archive_after_expire');

        // Ghép ngày + giờ + phút thành published_at / expires_at
        $pubDate = $request->input('published_date');
        $pubH    = $request->input('published_hour', '00');
        $pubM    = $request->input('published_minute', '00');
        
        if ($pubDate) {
            $data['published_at'] = "{$pubDate} {$pubH}:{$pubM}:00";
        } else {
            $data['published_at'] = null;
        }

        $expDate = $request->input('expires_date');
        $expH    = $request->input('expires_hour', '00');
        $expM    = $request->input('expires_minute', '00');
        
        if ($expDate) {
            $data['expires_at'] = "{$expDate} {$expH}:{$expM}:00";
        } else {
            $data['expires_at'] = null;
        }

        $data['slug'] = Str::slug($data['slug'] ?: $data['title']);
        validator(['slug'=>$data['slug']], ['slug'=>Rule::unique('posts','slug')->ignore($post?->id)])->validate();

        // Nếu đăng bài mà không có published_at thì set now()
        if ($data['status'] === 'published' && empty($data['published_at'])) {
            $data['published_at'] = now();
        }
        if ($data['status'] === 'draft') {
            $data['published_at'] = null;
        }

        return $data;
    }
}
