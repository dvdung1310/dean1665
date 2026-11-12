<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Banner;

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
    public function news()
    {
        $posts=Post::with(['featuredImage','author'])->published()->latest('published_at')->paginate(9);
        return view('news.index',compact('posts'));
    }
    public function post(Post $post)
    {
        abort_unless($post->status==='published' && $post->published_at?->isPast(),404);
        $post->load(['featuredImage','author']);
        $related=Post::with('featuredImage')->published()->whereKeyNot($post->id)->latest('published_at')->take(3)->get();
        return view('news.show',compact('post','related'));
    }
}
