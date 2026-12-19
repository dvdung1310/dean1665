<article @class(['news-card', 'is-lead' => $lead ?? false])>
    <a class="news-card__image" href="{{ route('news.show', $post->slug) }}" tabindex="-1" aria-hidden="true">
        @if($post->featuredImage)<img src="{{ $post->featuredImage->url }}" alt="" @if(!($lead ?? false)) loading="lazy" @endif>@else<i class="fa-regular fa-newspaper"></i>@endif
    </a>
    <div class="news-card__body">
        @if($post->newsCategory?->is_active)<span class="news-card__tag">{{ $post->newsCategory->name }}</span>@endif
        <h2><a href="{{ route('news.show', $post->slug) }}">{{ $post->title }}</a></h2>
        @if(filled($post->excerpt))<p>{{ $post->excerpt }}</p>@endif
        <div class="news-card__meta">
            <time datetime="{{ $post->published_at->toDateString() }}"><i class="fa-regular fa-calendar" aria-hidden="true"></i> {{ $post->published_at->format('d/m/Y') }}</time>
            <span><i class="fa-regular fa-eye" aria-hidden="true"></i> {{ number_format($post->views ?? 0) }} lượt xem</span>
        </div>
    </div>
</article>
