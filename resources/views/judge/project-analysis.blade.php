<link rel="stylesheet" href="{{ asset('css/judge-project-analysis.css') }}">
<section class="judge-analysis" aria-labelledby="judge-analysis-title" data-judge-analysis
    data-url="{{ route('judge.analyze', [$competition, $item->id], false) }}"
    data-token="{{ csrf_token() }}">
    <h3 id="judge-analysis-title">Phân tích hồ sơ bằng AI</h3>
    @if(filled(config('services.openai.key')))
        <button class="judge-analysis__button" type="button" data-analysis-open aria-haspopup="dialog">
            Xem phân tích <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>
        </button>
        <dialog class="judge-analysis__dialog" data-analysis-dialog aria-labelledby="judge-analysis-dialog-title">
            <header class="judge-analysis__header">
                <h2 id="judge-analysis-dialog-title">Phân tích hồ sơ bằng AI</h2>
                <button type="button" class="judge-analysis__close" data-analysis-close aria-label="Đóng" autofocus>×</button>
            </header>
            <div class="judge-analysis__content">
        <details class="judge-analysis__details" open>
            <summary>Tóm tắt hồ sơ</summary>
            <button class="judge-analysis__button" type="button" data-analysis-summary>Tạo tóm tắt</button>
            <p class="judge-analysis__result" data-analysis-overview hidden></p>
        </details>
        <p class="judge-analysis__status" data-analysis-status role="status"></p>

        @if($rounds->contains(fn ($round) => !empty($round->criteria)))
            <details class="judge-analysis__details">
                <summary>Phân tích theo tiêu chí</summary>
                <label for="judge-analysis-criterion">Tiêu chí chấm điểm</label>
                <select id="judge-analysis-criterion" data-analysis-criterion>
                    @foreach($rounds->filter(fn ($round) => !empty($round->criteria)) as $round)
                        <optgroup label="{{ $round->name }}">
                            @foreach($round->criteria as $criterion)
                                <option value="{{ $criterion['id'] }}" data-round="{{ $round->id }}">{{ $criterion['name'] }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                <button class="judge-analysis__button" type="button" data-analysis-review>Xem minh chứng</button>
                <p class="judge-analysis__result" data-analysis-review-result hidden></p>
            </details>
        @endif
        <details class="judge-analysis__sources" data-analysis-sources hidden>
            <summary data-analysis-sources-label>Tệp dùng để phân tích</summary>
            <ul data-analysis-sources-list></ul>
        </details>
        <small>Giám khảo đối chiếu minh chứng và tự quyết định điểm.</small>
            </div>
        </dialog>
        <script src="{{ asset('js/judge-project-analysis.js') }}" defer></script>
    @else
        <p>Tính năng phân tích AI chưa được cấu hình trên máy chủ.</p>
    @endif
</section>
