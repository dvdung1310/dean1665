{{-- Một cờ kiểm tra. Biến: $competition, $flag (App\Models\ProjectFlag), $competitions (id => Competition cho liên kết sang cuộc thi khác), $canEdit. --}}
<article class="flag-card is-{{ $flag->status }}" id="flag-{{ $flag->id }}">
    <div class="flag-card-head">
        <h3><i class="fa-solid fa-flag" aria-hidden="true"></i> {{ $flag->typeLabel() }}</h3>
        <span class="flag-badge {{ $flag->status }}">{{ $flag->statusLabel() }}</span>
        @if($flag->auto)<span class="flag-badge muted">Hệ thống tự phát hiện</span>@else<span class="flag-badge muted">Ban Tổ chức gắn cờ{{ $flag->creator ? ' · '.$flag->creator->name : '' }}</span>@endif
        @if($flag->auto && !$flag->still_detected)<span class="flag-badge muted" title="Dữ liệu đã được sửa, cờ chỉ còn lưu trong lịch sử">Đã gỡ cờ – dữ liệu đã sửa</span>@endif
    </div>
    <p class="flag-reason">{{ $flag->reason }}</p>
    @if(!empty($flag->details['lines']))
        <ul class="flag-lines">@foreach($flag->details['lines'] as $line)<li>{{ $line }}</li>@endforeach</ul>
    @endif
    @if(!empty($flag->details['links']))
        <ul class="flag-links">
            @foreach($flag->details['links'] as $link)
                @php($linkCompetition = (int) $link['competition_id'] === $competition->id ? $competition : ($competitions[$link['competition_id']] ?? null))
                <li>
                    @if($linkCompetition)
                        <a href="{{ route('admin.competitions.projects.show', [$linkCompetition, $link['project_id']]) }}" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i> {{ $link['code'] }} — {{ $link['title'] }}</a>
                    @else
                        <span>{{ $link['code'] }} — {{ $link['title'] }}</span>
                    @endif
                    @foreach($link['note'] ?? [] as $note)<small>{{ $note }}</small>@endforeach
                </li>
            @endforeach
        </ul>
    @endif
    <p class="flag-policy">Hướng xử lý: {{ $flag->policy() }}</p>
    <p class="flag-meta">
        Gắn cờ lúc {{ $flag->detected_at?->format('d/m/Y H:i') ?? $flag->created_at->format('d/m/Y H:i') }}
        @if($flag->resolved_at) · Kết luận lúc {{ $flag->resolved_at->format('d/m/Y H:i') }}{{ $flag->resolver ? ' bởi '.$flag->resolver->name : '' }}@endif
        @if($flag->note) · Ghi chú: <b>{{ $flag->note }}</b>@endif
    </p>
    @if($canEdit)
        <form class="flag-actions" method="post" action="{{ route('admin.competitions.flags.update', [$competition, $flag]) }}">
            @csrf @method('PATCH')
            <select name="status" aria-label="Trạng thái gắn cờ">
                @foreach(\App\Models\ProjectFlag::STATUSES as $value => $label)<option value="{{ $value }}" @selected($flag->status === $value)>{{ $label }}</option>@endforeach
            </select>
            <input name="note" maxlength="2000" placeholder="Ghi chú / kết quả xác minh (bắt buộc khi kết luận)">
            <button type="submit">Cập nhật</button>
        </form>
    @endif
    @if($flag->events->isNotEmpty())
        <details class="flag-history">
            <summary>Lịch sử gắn cờ ({{ $flag->events->count() }})</summary>
            <ol>
                @foreach($flag->events as $event)
                    <li><time>{{ $event->created_at?->format('d/m/Y H:i') }}</time> ·
                        @if($event->from_status && $event->from_status !== $event->to_status){{ \App\Models\ProjectFlag::STATUSES[$event->from_status] ?? $event->from_status }} → @endif<b>{{ \App\Models\ProjectFlag::STATUSES[$event->to_status] ?? $event->to_status }}</b>
                        · {{ $event->user?->name ?? 'Hệ thống' }}@if($event->note): {{ $event->note }}@endif
                    </li>
                @endforeach
            </ol>
        </details>
    @endif
</article>
