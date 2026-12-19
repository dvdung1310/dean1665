<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Banner;
use App\Models\Honor;

class HomeController extends Controller
{
    public function index()
    {
        return view('home', [
            'banners' => Banner::with('image')->where('placement','home')->where('is_active',true)->orderBy('sort_order')->get(),
            'latestPosts' => Post::with('featuredImage')->published()->latest('published_at')->take(4)->get(),
        ]);
    }
    public function about()
    {
        return view('about', [
            'banners' => Banner::with('image')->where('placement', 'about')->where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }
    public function honors()
    {
        $years = Honor::active()
            ->select('year')
            ->distinct()
            ->orderBy('year', 'desc')
            ->pluck('year');
        
        $honorTypes = \App\Models\HonorType::active()->orderBy('sort_order')->get();
        
        $honorsByYear = [];
        foreach ($years as $year) {
            $honorsByYear[$year] = [];
            foreach ($honorTypes as $type) {
                $honorsByYear[$year][$type->slug] = Honor::with(['image', 'honorType'])
                    ->active()
                    ->byYear($year)
                    ->where('honor_type_id', $type->id)
                    ->orderBy('sort_order')
                    ->get();
            }
        }
        
        return view('honors', [
            'years' => $years,
            'honorsByYear' => $honorsByYear,
            'honorTypes' => $honorTypes,
            'banners' => Banner::with('image')->where('placement', 'honors')->where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function honorDetail($year, $type)
    {
        $honorType = \App\Models\HonorType::where('slug', $type)->firstOrFail();
        
        $honors = Honor::with(['image', 'honorType', 'individuals' => function($query) {
                $query->active()->orderBy('sort_order');
            }])
            ->active()
            ->byYear($year)
            ->where('honor_type_id', $honorType->id)
            ->orderBy('sort_order')
            ->get();
        
        // Lấy tất cả individuals từ các honors
        $allIndividuals = collect();
        foreach ($honors as $honor) {
            $allIndividuals = $allIndividuals->merge($honor->individuals);
        }
        
        return view('honors-detail', [
            'year' => $year,
            'honorType' => $honorType,
            'honors' => $honors,
            'individuals' => $allIndividuals->sortBy('sort_order'),
        ]);
    }
    public function news(\Illuminate\Http\Request $request)
    {
        // ?category=slug: lọc theo danh mục đang hiển thị, gồm cả danh mục con.
        $category=null;
        if(filled($slug=$request->query('category'))){
            $category=\App\Models\NewsCategory::active()->where('slug',$slug)->firstOrFail();
        }
        // ?q=từ khóa: tìm trong tiêu đề, tóm tắt, từ khóa và thẻ.
        $search=$request->query('q');
        $search=is_string($search)?mb_substr(\Illuminate\Support\Str::squish($search),0,100):'';
        $posts=Post::with(['featuredImage','author','newsCategory'])->published()
            ->when($search!=='',fn($query)=>$query->whereAny(['title','excerpt','keywords','tags'],'like','%'.addcslashes($search,'%_\\').'%'))
            ->when($category,fn($query)=>$query->whereIn('news_category_id',$category->descendantIdsWithSelf()))
            ->latest('published_at')->paginate(9)->withQueryString();
        $categories=\App\Models\NewsCategory::active()->roots()->orderBy('sort_order')->orderBy('name')->get();
        return view('news.index',compact('posts','category','categories','search'));
    }
    public function gallery()
    {
        $categories = \App\Models\GalleryCategory::with('image')
            ->active()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('gallery', compact('categories'));
    }

    public function galleryCategory(\App\Models\GalleryCategory $galleryCategory)
    {
        $items = $galleryCategory->items()
            ->with('image')
            ->active()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('gallery-category', compact('galleryCategory', 'items'));
    }

    public function galleryItem(\App\Models\GalleryCategory $galleryCategory, \App\Models\GalleryItem $item)
    {
        $item->load('image', 'photos.media');

        return view('gallery-item', compact('galleryCategory', 'item'));
    }
    public function post(Post $post)
    {
        abort_unless($post->isVisible(),404);
        $post->load(['featuredImage','author','attachments','newsCategory']);
        
        // Tăng lượt xem (1 session chỉ tính 1 lần)
        $viewedKey = 'post_viewed_' . $post->id;
        if (!session()->has($viewedKey)) {
            $post->increment('views');
            session()->put($viewedKey, true);
        }
        
        // Lấy bài viết liên quan cùng danh mục
        $related = Post::with('featuredImage')
            ->published()
            ->whereKeyNot($post->id)
            ->when($post->news_category_id, fn($q) => $q->where('news_category_id', $post->news_category_id))
            ->latest('published_at')
            ->take(5)
            ->get();
        
        // Nếu không đủ 5 bài cùng danh mục, lấy thêm bài mới nhất
        if ($related->count() < 5) {
            $additionalPosts = Post::with('featuredImage')
                ->published()
                ->whereKeyNot($post->id)
                ->whereNotIn('id', $related->pluck('id'))
                ->latest('published_at')
                ->take(5 - $related->count())
                ->get();
            $related = $related->merge($additionalPosts);
        }
        
        return view('news.show',compact('post','related'));
    }
}
