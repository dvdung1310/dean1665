@extends('layouts.app')
@section('title','Tin tức & Sự kiện')
@section('content')
<section class="section container news-index-section">
    @if($posts->count())
        <div class="news-4col-grid">
            @foreach($posts as $post)
            <article class="news-4col-card">
                <a class="news-4col-image" href="{{ route('news.show', $post->slug) }}">
                    @if($post->featuredImage)
                        <img src="{{ $post->featuredImage->url }}" alt="{{ $post->featuredImage->alt_text ?: $post->title }}" loading="lazy">
                    @else
                        <span class="news-4col-placeholder"><i class="fa-regular fa-newspaper"></i></span>
                    @endif
                </a>
                <div class="news-4col-body">
                    <h3 class="news-4col-title">
                        <a href="{{ route('news.show', $post->slug) }}">{{ $post->title }}</a>
                    </h3>
                    <div class="news-4col-meta">
                        <time><i class="fa-regular fa-clock"></i> {{ $post->published_at->format('d/m/Y H:i') }}</time>
                        <span><i class="fa-regular fa-eye"></i> {{ number_format($post->views ?? 0) }} lượt xem</span>
                    </div>
                    <a class="news-4col-link" href="{{ route('news.show', $post->slug) }}">Xem chi tiết →</a>
                </div>
            </article>
            @endforeach
        </div>
        <div class="news-pagination">{{ $posts->links() }}</div>
    @else
        <div class="empty">Tin tức đang được cập nhật.</div>
    @endif
</section>
@endsection
