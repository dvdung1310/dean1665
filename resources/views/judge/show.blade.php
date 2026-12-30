@extends('layouts.judge')
@section('title',$item->title)
@section('content')
@php
    $stageConfig = \App\Http\Controllers\JudgePortalController::STAGES[$stage];
    $officer = $item->data['officer'] ?? [];
    $leader = $item->data['leader'] ?? [];
    $unitName = $item->data['institution']['name'] ?? null;
    $provinceName = $item->data['province']['name'] ?? null;
    $teamImage = $item->data['team_image'] ?? null;
    $sections = ['jd-officer' => 'Cán bộ nộp bài', 'jd-team' => 'Đội thi', 'jd-mentors' => 'Hướng dẫn', 'jd-project' => 'Dự án', 'jd-docs' => 'Tài liệu', 'jd-extra' => 'Bổ sung'];
    if ($talentStage) $sections = array_slice($sections, 0, 2, true) + ['jd-talent' => 'Talent Pool'] + array_slice($sections, 2, null, true);
    $dash = fn ($value) => filled($value) ? $value : '—';
    $sizeText = fn ($bytes) => $bytes ? ($bytes >= 1048576 ? number_format($bytes / 1048576, 1, ',', '.').' MB' : max(1, round($bytes / 1024)).' KB') : null;
    $mediaType = function ($document) {
        $extension = \Illuminate\Support\Str::lower(pathinfo($document->name, PATHINFO_EXTENSION));
        if ($document->disk === 'external' || \App\Support\ProjectAttachment::isLink($document->path)) return null;
        if (\Illuminate\Support\Str::startsWith((string) $document->mime_type, 'image/')) return 'image';
        if ($document->mime_type === 'application/pdf' || $extension === 'pdf') return 'pdf';
        if (\Illuminate\Support\Str::startsWith((string) $document->mime_type, 'video/') || $extension === 'mp4') return 'video';
        return null;
    };
    // Tài liệu dự thi theo đúng các mục của form nộp bài; công văn thuộc phần cán bộ nộp bài nên không hiển thị.
    $fileGroups = ['explanation' => ['Thuyết minh', true, 'fa-regular fa-file-pdf'], 'video' => ['Video thuyết minh', true, 'fa-solid fa-film'], 'evidence' => ['Minh chứng bổ sung', false, 'fa-regular fa-images']];
    $files = $documents->map(function ($document) use ($mediaType, $sizeText, $competition, $item) {
        $kind = \App\Support\SubmissionFiles::type($document);
        if ($kind === 'registration_letter') return null;
        $type = $mediaType($document);
        $prefix = ['explanation' => \App\Support\SubmissionFiles::EXPLANATION, 'video' => \App\Support\SubmissionFiles::VIDEO, 'evidence' => \App\Support\SubmissionFiles::EVIDENCE][$kind] ?? '';
        return (object) [
            'kind' => in_array($kind, ['explanation', 'video'], true) ? $kind : 'evidence',
            'type' => $type,
            'name' => $prefix && \Illuminate\Support\Str::startsWith($document->name, $prefix) ? \Illuminate\Support\Str::after($document->name, $prefix) : $document->name,
            'size' => $sizeText($document->size),
            'url' => $type ? route('judge.media', [$competition, $item->route_slug, $document->id]) : \App\Support\ProjectAttachment::url($document->path, $document->disk),
            'external' => $document->disk === 'external' || \App\Support\ProjectAttachment::isLink($document->path),
        ];
    })->filter();
    foreach ($item->data['project_images'] ?? [] as $index => $image) {
        $files->push((object) ['kind' => 'evidence', 'type' => 'image', 'name' => 'Ảnh minh chứng '.($index + 1), 'size' => null, 'url' => \App\Support\ProjectAttachment::url($image), 'external' => false]);
    }
    $files = $files->groupBy('kind');
    $firstViewable = collect(['explanation', 'video', 'evidence'])->flatMap(fn ($kind) => $files->get($kind, collect()))->first(fn ($file) => $file->type);
@endphp
<div class="jd-page">
<nav class="jd-breadcrumb"><a href="{{ route('judge.competition.projects',[$competition,'vong'=>$stage]) }}"><i class="fa-solid fa-arrow-left"></i> Dự án được phân công · {{ $stageConfig['label'] }}</a><span>/</span><b>{{ $item->code }}</b></nav>

<header class="jd-hero">
    <div class="jd-hero-main">
        <span class="jd-eyebrow">{{ $competition->name }} · <b>{{ $item->code }}</b></span>
        <h1>{{ $item->title }}</h1>
        <div class="jd-chips">
            <span class="jd-chip primary"><i class="fa-solid fa-layer-group"></i>{{ $category?->name ?? 'Chưa xác định lĩnh vực' }}</span>
            <span class="jd-chip"><i class="fa-solid fa-users"></i>{{ $audience?->name ?? '—' }}</span>
            @if($provinceName || $unitName)<span class="jd-chip"><i class="fa-solid fa-building-columns"></i>{{ collect([$unitName !== $provinceName ? $unitName : null, $provinceName])->filter()->implode(' · ') }}</span>@endif
            <span class="jd-chip"><i class="fa-regular fa-calendar"></i>Nộp {{ $item->submitted_at ? \Carbon\Carbon::parse($item->submitted_at)->format('d/m/Y H:i') : '—' }}</span>
        </div>
    </div>
</header>

<div class="judge-score-layout jd-layout">
<section class="judge-project-info jd-content">
    <nav class="jd-tabs" aria-label="Mục lục hồ sơ">@foreach($sections as $id => $label)<a href="#{{ $id }}">{{ $label }}</a>@endforeach</nav>

    <section class="jd-card" id="jd-officer">
        <h2><span><i class="fa-solid fa-user-tie"></i></span>Cán bộ nộp bài</h2>
        <dl class="jd-grid-dl">
            <div><dt>Họ và tên</dt><dd>{{ $dash($officer['name'] ?? null) }}</dd></div>
            <div><dt>Chức vụ</dt><dd>{{ $dash($officer['position'] ?? null) }}</dd></div>
            <div><dt>{{ $audience?->institutionGroup() === 'school' ? 'Tỉnh/Thành phố' : 'Đơn vị / Trường' }}</dt><dd>{{ $dash($unitName ?? ($officer['unit'] ?? null)) }}</dd></div>
            <div><dt>Điện thoại</dt><dd>{{ $dash($officer['phone'] ?? null) }}</dd></div>
            <div><dt>Email</dt><dd>{{ $dash($officer['email'] ?? null) }}</dd></div>
            <div><dt>Ngày nộp</dt><dd>{{ $item->submitted_at ? \Carbon\Carbon::parse($item->submitted_at)->format('d/m/Y H:i') : '—' }}</dd></div>
        </dl>
    </section>

    <section class="jd-card" id="jd-team">
        <h2><span>01</span>Thông tin đội thi <em>{{ $members->count() }}/{{ \App\Support\ProjectMembers::TEAM_MAX }} người</em></h2>
        <h3 class="jd-sub">Trưởng nhóm dự thi</h3>
        <dl class="jd-grid-dl">
            <div><dt>Họ và tên</dt><dd>{{ $dash($leader['name'] ?? null) }}</dd></div>
            <div><dt>Ngày sinh</dt><dd>{{ \App\Support\ProjectMembers::date($leader['birth_date'] ?? null) }}</dd></div>
            <div><dt>Trường học</dt><dd>{{ $dash($leader['school'] ?? null) }}</dd></div>
            <div><dt>Lớp/ngành học</dt><dd>{{ $dash($leader['class'] ?? null) }}</dd></div>
        </dl>
        <h3 class="jd-sub">Thành viên trong nhóm</h3>
        @include('competitions.member-table', ['members' => $members])
        <h3 class="jd-sub">Hình ảnh đội thi</h3>
        @if($teamImage)
            @php
                $teamImageUrl = \App\Support\ProjectAttachment::url($teamImage);
            @endphp
            <div class="judge-project-gallery jd-gallery"><button type="button" data-project-preview data-preview-type="image" data-preview-url="{{ $teamImageUrl }}" data-preview-name="Ảnh đội thi"><img src="{{ $teamImageUrl }}" alt="Ảnh đội thi" loading="lazy"><span>Ảnh đội thi</span><i class="fa-solid fa-magnifying-glass-plus jd-zoom"></i></button></div>
        @else
            <p class="jd-empty">Không có ảnh đội thi.</p>
        @endif
    </section>

    @if($talentStage)
    <section class="jd-card jd-talent" id="jd-talent">
        <h2><span><i class="fa-solid fa-star"></i></span>Bước 1: Chọn dự án vào Talent Pool</h2>
        <div class="jd-talent-pick">
            <p class="jd-talent-note">@if($talentOpen)<b>Bạn đã chọn dự án này vào Talent Pool.</b> Hãy chấm điểm từng thành viên ở Bước 2.@else{{ $talentChoice === false ? 'Bạn đã không chọn dự án này.' : 'Bạn chưa quyết định với dự án này.' }} Chọn dự án vào Talent Pool để mở phần chấm điểm từng thành viên (Bước 2).@endif</p>
            @include('judge.talent-pick', ['slug' => $item->route_slug, 'choice' => $talentChoice, 'return' => 'show'])
        </div>
    </section>
    @endif
    @if($talentOpen)
    @php
        $talentMax = array_sum(array_column($talentCriteria, 'max'));
        $memberErrors = collect($errors->getMessages())->filter(fn ($messages, $key) => str_starts_with($key, 'members.'))->flatten()->unique();
    @endphp
    <section class="jd-card jd-talent" id="jd-talent-members">
        <h2><span><i class="fa-solid fa-user-graduate"></i></span>Bước 2: Chấm điểm cá nhân các thành viên trong nhóm <em>Talent Pool</em></h2>
        <p class="jd-talent-note">Chấm từng thành viên theo 05 tiêu chí Talent Pool. Điểm cá nhân là <b>trung bình điểm của các thành viên BGK tham gia chấm</b>. Điều kiện đề xuất: từ <b>{{ number_format(\App\Services\TalentJudging::MIN_RATE * $talentMax, 0, ',', '.') }}/{{ number_format($talentMax, 0, ',', '.') }} điểm</b>, ít nhất <b>2/3</b> thành viên BGK có mặt đồng ý và tối đa <b>02 cá nhân/BGK</b> (không bắt buộc đủ). Để trống cả 05 tiêu chí nếu không chấm thành viên đó.</p>
        <details class="jd-talent-guide">
            <summary><i class="fa-solid fa-list-check"></i> Tiêu chí và biểu hiện cần xem xét</summary>
            <ol>@foreach($talentCriteria as $criterion)<li><b>{{ $criterion['name'] }}</b> <small>(tối đa {{ $criterion['max'] }} điểm)</small>@if($criterion['indicators'] !== '')<div>{!! nl2br(e($criterion['indicators'])) !!}</div>@endif</li>@endforeach</ol>
        </details>
        @if($memberErrors->isNotEmpty())<div class="jd-sheet-error"><i class="fa-solid fa-circle-exclamation"></i> {{ $memberErrors->first() }}</div>@endif
        @if($members->isEmpty())
            <p class="jd-empty">Dự án chưa có danh sách thành viên.</p>
        @else
        <form method="post" action="{{ route('judge.score-members', [$competition, $item->route_slug]) }}" data-talent-form>
            @csrf
            <div class="jd-talent-list">
            @foreach($members as $member)
                @php
                    $mine = $talentScores->get($member->id);
                    $old = fn ($i) => old("members.{$member->id}.scores.$i", $mine?->scores[$i] ?? null);
                    $agreed = old("members.{$member->id}.agree", $mine?->agree);
                @endphp
                <article class="jd-talent-member" data-talent-member data-max="{{ $talentMax }}">
                    <header>
                        <div><b>{{ $member->name }}</b><small>{{ $member->role === 'leader' ? 'Trưởng nhóm' : (($member->data['team_role'] ?? null) ?: 'Thành viên') }}@if(filled($member->data['school'] ?? null)) · {{ $member->data['school'] }}@endif</small></div>
                        <span class="jd-talent-total"><b data-talent-total>{{ $mine ? number_format($mine->total, 2, ',', '.') : '……' }}</b>/{{ number_format($talentMax, 0, ',', '.') }} điểm</span>
                    </header>
                    <div class="jd-talent-scores">
                        @foreach($talentCriteria as $i => $criterion)
                            <label title="{{ $criterion['indicators'] }}"><span>{{ $i + 1 }}. {{ $criterion['name'] }}</span><span class="jd-talent-field"><input type="number" inputmode="decimal" placeholder="—" step="0.5" min="0" max="{{ $criterion['max'] }}" name="members[{{ $member->id }}][scores][{{ $i }}]" value="{{ $old($i) }}" data-talent-score><em>/{{ $criterion['max'] }}</em></span></label>
                        @endforeach
                    </div>
                    <label class="jd-talent-agree"><input type="hidden" name="members[{{ $member->id }}][agree]" value="0"><input type="checkbox" name="members[{{ $member->id }}][agree]" value="1" @checked($agreed)> Đồng ý đề xuất thành viên này vào Talent Pool</label>
                </article>
            @endforeach
            </div>
            <div class="jd-sheet-actions jd-talent-actions"><button type="submit"><i class="fa-regular fa-floppy-disk"></i> Lưu điểm cá nhân</button></div>
        </form>
        @endif
    </section>
    @endif

    <section class="jd-card" id="jd-mentors">
        <h2><span><i class="fa-solid fa-chalkboard-user"></i></span>Thông tin người hướng dẫn</h2>
        @include('competitions.mentor-details', ['mentors' => $item->data['mentors'] ?? []])
    </section>

    <section class="jd-card" id="jd-project">
        <h2><span>02</span>Thông tin dự án</h2>
        <dl class="jd-grid-dl">
            <div><dt>Tên dự án</dt><dd>{{ $item->title }}</dd></div>
            <div><dt>Đối tượng dự thi</dt><dd>{{ $audience?->name ?? '—' }}</dd></div>
            <div><dt>Lĩnh vực dự thi</dt><dd>{{ $category?->name ?? '—' }}</dd></div>
            <div><dt>Tỉnh/Thành phố</dt><dd>{{ $dash($provinceName ?? ($audience?->institutionGroup() === 'school' ? $unitName : null)) }}</dd></div>
            <div><dt>Đơn vị dự thi</dt><dd>{{ $dash($unitName) }}</dd></div>
            <div><dt>Số trang nội dung thuyết minh</dt><dd>{{ $dash($item->data['explanation_content_pages'] ?? null) }}@if(!empty($item->data['explanation_pages_confirmed'])) <small class="jd-ok"><i class="fa-solid fa-circle-check"></i> Đơn vị đã xác nhận</small>@endif</dd></div>
        </dl>
        <h3 class="jd-sub">Ý tưởng dự án</h3>
        <div class="jd-text">{!! nl2br(e($item->data['idea'] ?? '—')) !!}</div>
        <h3 class="jd-sub">Mô tả dự án</h3>
        <div class="jd-text">{!! nl2br(e($item->data['description'] ?? '—')) !!}</div>
    </section>

    <section class="jd-card" id="jd-docs" data-media-viewer>
        <h2><span><i class="fa-solid fa-folder-open"></i></span>Tài liệu dự thi <em>{{ $files->flatten()->count() }} tệp</em></h2>
        <div class="jd-file-groups">
            @foreach($fileGroups as $kind => [$label, $required, $icon])
                <div class="jd-file-group" id="jd-docs-{{ $kind }}">
                    <h3><i class="{{ $icon }}"></i> {{ $label }}@if($required) <b>*</b>@endif <em>{{ $files->get($kind, collect())->count() }}</em></h3>
                    @forelse($files->get($kind, collect()) as $file)
                        @if($file->type)
                            <button type="button" data-media-item data-type="{{ $file->type }}" data-url="{{ $file->url }}" data-name="{{ $file->name }}" @class(['jd-file', 'active' => $firstViewable && $file->url === $firstViewable->url])>
                                <i class="{{ $file->type === 'pdf' ? 'fa-regular fa-file-pdf jd-ico pdf' : ($file->type === 'video' ? 'fa-solid fa-circle-play jd-ico video' : 'fa-regular fa-file-image jd-ico img') }}"></i>
                                <span>{{ $file->name }}@if($file->size)<small>{{ $file->size }}</small>@endif</span>
                                <b class="jd-action">{{ $file->type === 'pdf' ? 'Xem PDF' : ($file->type === 'video' ? 'Phát video' : 'Xem ảnh') }}</b>
                            </button>
                        @else
                            <a class="jd-file" href="{{ $file->url }}" @if($file->external) target="_blank" rel="noopener" @else download @endif><i class="fa-regular fa-file jd-ico"></i><span>{{ $file->name }}@if($file->size)<small>{{ $file->size }}</small>@endif</span><b class="jd-action">{{ $file->external ? 'Mở liên kết' : 'Tải xuống' }}</b></a>
                        @endif
                    @empty
                        <p class="jd-empty">{{ $required ? 'Hồ sơ chưa có '.\Illuminate\Support\Str::lower($label).'.' : 'Không có minh chứng bổ sung.' }}</p>
                    @endforelse
                </div>
            @endforeach
        </div>
        @if($firstViewable)
            <div class="jd-viewer-head"><i class="fa-solid fa-display"></i> <b data-media-title>{{ $firstViewable->name }}</b><div class="jd-zoom-bar" data-media-zoom hidden></div></div>
            <div class="jd-viewer-stage" data-media-stage></div>
            <a class="jd-open-tab" data-media-open target="_blank" rel="noopener" hidden><i class="fa-solid fa-up-right-from-square" aria-hidden="true"></i> Mở PDF toàn màn hình</a>
        @endif
    </section>

    <section class="jd-card" id="jd-extra">
        <h2><span><i class="fa-solid fa-circle-info"></i></span>Thông tin bổ sung</h2>
        <dl class="jd-stack-dl">@include('competitions.additional-info-details', ['additionalInfo' => $item->data['additional_info'] ?? []])</dl>
    </section>
</section>
<div class="jd-panel-backdrop" data-panel-close></div>
<aside class="judge-score-panel jd-panel" id="jd-score-panel" aria-label="{{ $projectScoring ? 'Phiếu chấm' : 'Talent Pool' }}" @if($errors->hasAny(['criteria_scores', 'criteria_scores.*', 'score', 'comments', 'reason'])) data-panel-autoopen @endif>
<div class="jd-panel-head"><h2><i class="fa-solid {{ $projectScoring ? 'fa-star-half-stroke' : 'fa-user-graduate' }}"></i> {{ $projectScoring ? 'Phiếu chấm' : 'Talent Pool' }}</h2><span @class(['is-final' => $stage === 'chung-ket'])>{{ $stageConfig['round'] }}</span><button type="button" class="jd-panel-close" data-panel-close aria-label="Đóng"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button></div>
@if(count($stages) > 1)
    <nav class="jd-stage-switch" aria-label="Chọn vòng chấm">
        @foreach($stages as $key)
            <a href="{{ route('judge.show', [$competition, $item->route_slug, 'vong' => $key]) }}" @class(['active' => $stage === $key])><i class="fa-solid {{ $key === 'chung-ket' ? 'fa-trophy' : 'fa-clipboard-check' }}"></i> {{ \App\Http\Controllers\JudgePortalController::scoresProjects($key) ? 'Phiếu' : 'Chấm' }} {{ Str::lower(\App\Http\Controllers\JudgePortalController::STAGES[$key]['label']) }}</a>
        @endforeach
    </nav>
@endif
@include('judge.project-analysis')
@if($semifinal)
    <div class="jd-semifinal">
        <span>Điểm trung bình Vòng bán kết<small>{{ $semifinal->average === null ? 'Dự án chưa có phiếu bán kết đã nộp' : 'Trung bình '.$semifinal->judges.' phiếu giám khảo đã nộp' }}</small></span>
        <div><b>{{ $semifinal->average === null ? '–' : number_format($semifinal->average, 2, ',', '.') }}</b>@if($semifinal->average !== null && $semifinal->max > 0)<em>/{{ rtrim(rtrim(number_format($semifinal->max, 2, ',', '.'), '0'), ',') }}</em>@endif</div>
    </div>
@endif
@if(!$projectScoring)
    @php
        $myTotals = $members->map(fn ($member) => $talentScores->get($member->id)?->total)->filter(fn ($total) => $total !== null);
    @endphp
    <ol class="jd-steps">
        <li @class(['done' => $talentChoice !== null])>
            <b>Bước 1: Chọn vào Talent Pool</b><small>{{ $talentOpen ? 'Bạn đã chọn dự án này.' : ($talentChoice === false ? 'Bạn đã không chọn dự án này.' : 'Bạn chưa quyết định với dự án này.') }}</small>
            @include('judge.talent-pick', ['slug' => $item->route_slug, 'choice' => $talentChoice, 'return' => 'show'])
        </li>
        <li @class(['done' => $myTotals->isNotEmpty(), 'off' => !$talentOpen])>
            <b>Bước 2: Chấm điểm từng thành viên</b><small>{{ $talentOpen ? 'Đã chấm '.$myTotals->count().'/'.$members->count().' thành viên.' : 'Mở sau khi bạn chọn dự án.' }}</small>
            @if($talentOpen)<a href="#jd-talent-members" data-panel-close><i class="fa-solid fa-user-graduate" aria-hidden="true"></i> {{ $myTotals->isNotEmpty() ? 'Xem / sửa điểm thành viên' : 'Chấm thành viên' }}</a>@endif
        </li>
    </ol>
@else
@forelse($rounds as $round)
    @php
        $score = $scores[$round->id] ?? null;
        $sheet = $sheets[$round->id] ?? null;
        $locked = (bool) $sheet?->isLocked();
        $values = $sheet?->criteria_scores ?? ($score?->criteria_scores ?? []);
        $comments = old('round_id') == $round->id ? old('comments') : ($sheet?->comments ?? $score?->comments);
        $parentIds = collect($round->criteria)->pluck('parent_id')->filter()->unique();
        $reopened = !$locked && $sheet ? $sheet->events->firstWhere('action', 'reopened') : null;
    @endphp
    <form class="jd-sheet" method="post" action="{{ route('judge.score', [$competition, $item->route_slug]) }}" data-score-sheet>
        @csrf
        <input type="hidden" name="round_id" value="{{ $round->id }}">
        <div class="jd-sheet-status {{ $locked ? 'locked' : ($sheet ? 'draft' : 'new') }}">
            @if($locked)
                <i class="fa-solid fa-lock"></i><span><b>Đã nộp · phiếu đã khóa</b><small>Nộp lúc {{ $sheet->submitted_at?->format('d/m/Y H:i') }}. Cần sửa thì mở lại phiếu và ghi lý do.</small></span>
                <button type="button" class="jd-sheet-unlock" data-reopen-sheet="reopen-{{ $round->id }}"><i class="fa-solid fa-lock-open"></i> Mở lại</button>
            @elseif($sheet)
                <i class="fa-regular fa-pen-to-square"></i><span><b>Bản nháp</b><small>Lưu lúc {{ $sheet->saved_at?->format('d/m/Y H:i') }}. Chưa nộp phiếu.</small></span>
            @else
                <i class="fa-regular fa-file-lines"></i><span><b>Chưa chấm</b><small>Có thể lưu nháp nhiều lần trước khi nộp.</small></span>
            @endif
        </div>
        @error('reason')<div class="jd-sheet-error"><i class="fa-solid fa-circle-exclamation"></i> {{ $message }}</div>@enderror
        @if($reopened)
            <div class="jd-sheet-reopen"><i class="fa-solid fa-unlock"></i><span><b>{{ $reopened->user_id === auth()->id() ? 'Bạn đã mở lại phiếu' : 'Ban Tổ chức đã mở lại phiếu' }}</b><small>{{ $reopened->created_at?->format('d/m/Y H:i') }} · Lý do: {{ $reopened->reason }}. Chấm lại xong hãy nộp phiếu để khóa.</small></span></div>
        @endif
        <div class="judge-criteria-inputs">
        @forelse($round->criteria as $criterion)
            @php
                $isParent = $parentIds->contains($criterion['id']);
                $scoreMax = (float) $criterion['max_score'];
                $current = old('round_id') == $round->id ? old('criteria_scores.'.$criterion['id']) : ($values[$criterion['id']] ?? null);
                $options = collect(range(0, (int) floor($scoreMax * 2)))->map(fn ($i) => $i / 2);
                if ($options->last() < $scoreMax) $options->push($scoreMax);
                if (filled($current) && !$options->contains(fn ($v) => abs($v - (float) $current) < 0.0001)) $options = $options->push((float) $current)->sort()->values();
            @endphp
            <label @class(['criterion-parent' => $isParent])>
                <span>{{ $criterion['name'] }} <small>Tối đa {{ number_format($scoreMax, 2, ',', '.') }}</small></span>
                @if($isParent)
                    <em>Tự động tổng hợp từ tiêu chí con</em>
                @else
                    <select name="criteria_scores[{{ $criterion['id'] }}]" data-score-field data-max="{{ $scoreMax }}" data-name="{{ $criterion['name'] }}" @disabled($locked)>
                        <option value="">Chọn</option>
                        @foreach($options as $option)<option value="{{ $option }}" @selected(filled($current) && abs($option - (float) $current) < 0.0001)>{{ str_replace('.', ',', (string) (float) $option) }}</option>@endforeach
                    </select>
                @endif
            </label>
        @empty
            <p class="jd-sheet-empty"><i class="fa-regular fa-rectangle-list"></i> {{ $stageConfig['round'] }} chưa có tiêu chí chấm cho nhóm đối tượng của dự án. Vui lòng chờ Ban Tổ chức cấu hình.</p>
        @endforelse
        </div>
        <label class="jd-comment">Nhận xét<textarea name="comments" rows="4" maxlength="3000" placeholder="Nhận xét về điểm mạnh, hạn chế và góp ý cho dự án" @disabled($locked)>{{ $comments }}</textarea></label>
        <div class="jd-sheet-foot">
        <div class="jd-sheet-total"><span>Tổng điểm<small>Đã chấm <span data-score-count>–</span> tiêu chí</small></span><div><b data-score-total>{{ number_format((float) ($locked ? ($score?->total_score ?? 0) : 0), 2, ',', '.') }}</b><em>/{{ rtrim(rtrim(number_format((float) collect($round->criteria)->reject(fn ($criterion) => $parentIds->contains($criterion['id']))->sum('max_score'), 2, ',', '.'), '0'), ',') }}</em></div></div>
        @unless($locked)
            <div class="jd-sheet-actions">
                <button type="submit" name="action" value="draft" class="ghost" @disabled(empty($round->criteria))><i class="fa-regular fa-floppy-disk"></i> Lưu nháp</button>
                <button type="submit" name="action" value="submit" data-confirm-submit @disabled(empty($round->criteria))><i class="fa-solid fa-paper-plane"></i> Nộp phiếu</button>
            </div>
        @endunless
        </div>
        @unless($locked)<p class="jd-sheet-hint">Nộp phiếu khi đã chấm đủ tiêu chí. Sau khi nộp, phiếu sẽ bị khóa.</p>@endunless
        @if($sheet && $sheet->events->isNotEmpty())
            <details class="jd-sheet-log">
                <summary><i class="fa-solid fa-clock-rotate-left"></i> Nhật ký phiếu ({{ $sheet->events->count() }})</summary>
                <ol>
                    @foreach($sheet->events as $event)
                        <li><b>{{ $event->actionLabel() }}</b><small>{{ $event->created_at?->format('d/m/Y H:i') }}@if($event->user) · {{ $event->user_id === auth()->id() ? 'Bạn' : $event->user->name }}@endif @if($event->total_score !== null) · {{ number_format((float) $event->total_score, 2, ',', '.') }} điểm @endif</small>@if($event->reason)<em>Lý do: {{ $event->reason }}</em>@endif</li>
                    @endforeach
                </ol>
            </details>
        @endif
    </form>
    @if($locked)
        <form method="post" action="{{ route('judge.reopen', [$competition, $item->route_slug]) }}" id="reopen-{{ $round->id }}" hidden>
            @csrf
            <input type="hidden" name="round_id" value="{{ $round->id }}">
            <input type="hidden" name="reason">
        </form>
    @endif
@empty
    <p class="jd-sheet-empty"><i class="fa-regular fa-rectangle-list"></i> Cuộc thi chưa có {{ Str::lower($stageConfig['round']) }}.</p>
@endforelse
@endif
</aside></div>
@php
    $barSheet = $rounds->isNotEmpty() ? ($sheets[$rounds->first()->id] ?? null) : null;
@endphp
<div class="jd-bar" data-score-bar>
    <div>
        @if(!$projectScoring)
        <small><span class="jd-bar-stage">{{ $stageConfig['label'] }} · </span>Talent Pool</small>
        <b>{{ $talentOpen ? 'Đã chọn' : ($talentChoice === false ? 'Không chọn' : 'Chưa chọn') }}</b>
        @else
        <small><span class="jd-bar-stage">{{ $stageConfig['label'] }} · </span>@if($barSheet?->isLocked())Đã nộp phiếu @else<span data-score-count>–</span> tiêu chí @endif</small>
        <b data-bar-total>—</b>
        @endif
    </div>
    @if($talentOpen && $members->isNotEmpty())<a href="#jd-talent-members"><i class="fa-solid fa-user-graduate" aria-hidden="true"></i> Cá nhân</a>@endif
    <button type="button" data-panel-open aria-controls="jd-score-panel" aria-expanded="false"><i class="fa-solid {{ $projectScoring ? 'fa-star-half-stroke' : 'fa-star' }}" aria-hidden="true"></i> {{ !$projectScoring ? 'Talent Pool' : ($barSheet?->isLocked() ? 'Xem phiếu' : 'Chấm điểm') }}</button>
</div>
</div>
<div class="jd-dialog" data-sheet-dialog aria-hidden="true">
    <div class="jd-dialog-backdrop" data-dialog-close></div>
    <section class="jd-dialog-box" role="dialog" aria-modal="true" aria-labelledby="jd-dialog-title">
        <button type="button" class="jd-dialog-x" data-dialog-close aria-label="Đóng"><i class="fa-solid fa-xmark"></i></button>
        <div class="jd-dialog-icon" data-dialog-icon></div>
        <h2 id="jd-dialog-title" data-dialog-title></h2>
        <p data-dialog-text></p>
        <div data-dialog-body></div>
        <div class="jd-dialog-actions" data-dialog-actions></div>
    </section>
</div>
<div class="project-preview-modal" data-project-preview-modal aria-hidden="true"><button class="project-preview-backdrop" type="button" data-close-project-preview aria-label="Đóng"></button><section role="dialog" aria-modal="true"><header><h2 data-project-preview-title>Xem tài liệu</h2><div class="jd-zoom-bar" data-preview-zoom hidden></div><button type="button" data-close-project-preview aria-label="Đóng"><i class="fa-solid fa-xmark"></i></button></header><div data-project-preview-content></div></section></div>
<style>.jd-page img,[data-project-preview-content] img{-webkit-touch-callout:none;-webkit-user-drag:none}</style>
<script src="{{ asset('js/media-zoom.js').'?v='.filemtime(public_path('js/media-zoom.js')) }}"></script>
<script>
// Ảnh, video hồ sơ chỉ để xem: chặn menu chuột phải (Lưu ảnh) và kéo thả ra ngoài.
['contextmenu', 'dragstart'].forEach(type => document.addEventListener(type, event => {
    if (event.target.closest?.('.jd-page img, .jd-page video, [data-project-preview-content] img, [data-project-preview-content] video')) event.preventDefault();
}));
</script>
<script>document.addEventListener('DOMContentLoaded',()=>{const modal=document.querySelector('[data-project-preview-modal]');if(!modal)return;const content=modal.querySelector('[data-project-preview-content]'),title=modal.querySelector('[data-project-preview-title]'),zoom=window.createMediaZoom(modal.querySelector('[data-preview-zoom]'),content);const close=()=>{modal.classList.remove('open','image-preview','pdf-preview');modal.setAttribute('aria-hidden','true');content.replaceChildren();document.body.classList.remove('project-preview-open')};document.querySelectorAll('[data-project-preview]').forEach(button=>button.addEventListener('click',()=>{const type=button.dataset.previewType,url=button.dataset.previewUrl;title.textContent=button.dataset.previewName;modal.classList.remove('image-preview','pdf-preview');if(type==='image')modal.classList.add('image-preview');if(type==='pdf')modal.classList.add('pdf-preview');const viewer=document.createElement(type==='pdf'?'iframe':type==='video'?'video':'img');viewer.src=type==='pdf'?url+'#toolbar=0&navpanes=0&view=FitH':url;if(type==='video'){viewer.controls=true;viewer.autoplay=true;viewer.setAttribute('controlsList','nodownload noremoteplayback')}else if(type==='pdf')viewer.title='Tài liệu PDF';else viewer.alt=button.dataset.previewName;content.replaceChildren(viewer);modal.classList.add('open');modal.setAttribute('aria-hidden','false');document.body.classList.add('project-preview-open');zoom.attach(viewer,type)}));modal.querySelectorAll('[data-close-project-preview]').forEach(button=>button.addEventListener('click',close));document.addEventListener('keydown',event=>{if(event.key==='Escape'&&modal.classList.contains('open'))close()})});</script>
<script>
(() => {
    const stage = document.querySelector('[data-media-stage]');
    const items = [...document.querySelectorAll('[data-media-item]')];
    const zoom = stage && window.createMediaZoom(document.querySelector('[data-media-zoom]'), stage);
    const show = item => {
        if (!stage || !item) return;
        items.forEach(other => other.classList.toggle('active', other === item));
        const { type, url, name } = item.dataset;
        let viewer;
        if (type === 'video') {
            viewer = document.createElement('video');
            Object.assign(viewer, { src: url, controls: true, preload: 'metadata', playsInline: true, disablePictureInPicture: true });
            viewer.setAttribute('controlsList', 'nodownload noremoteplayback');
            viewer.addEventListener('contextmenu', event => event.preventDefault());
        } else if (type === 'pdf') {
            viewer = document.createElement('iframe');
            viewer.src = url + '#toolbar=0&navpanes=0&view=FitH';
            viewer.title = name;
        } else {
            viewer = document.createElement('img');
            viewer.src = url;
            viewer.alt = name;
        }
        stage.className = 'jd-viewer-stage is-' + type;
        stage.replaceChildren(viewer);
        zoom.attach(viewer, type);
        const openTab = document.querySelector('[data-media-open]');
        openTab.hidden = type !== 'pdf';
        openTab.href = url;
    };
    const title = document.querySelector('[data-media-title]');
    items.forEach(item => item.addEventListener('click', () => {
        show(item);
        if (title) title.textContent = item.dataset.name;
        stage?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }));
    show(items.find(item => item.classList.contains('active')) || items[0]);

    const dialog = document.querySelector('[data-sheet-dialog]');
    const closeDialog = () => { dialog.classList.remove('open'); dialog.setAttribute('aria-hidden', 'true'); document.body.style.overflow = ''; };
    const openDialog = ({ tone, icon, title, text, list, summary, reason, actions }) => {
        const el = (tag, cls, txt) => { const n = document.createElement(tag); if (cls) n.className = cls; if (txt !== undefined) n.textContent = txt; return n; };
        dialog.querySelector('.jd-dialog-box').dataset.tone = tone;
        dialog.querySelector('[data-dialog-icon]').innerHTML = '<i class="fa-solid ' + icon + '"></i>';
        dialog.querySelector('[data-dialog-title]').textContent = title;
        dialog.querySelector('[data-dialog-text]').textContent = text;
        const body = dialog.querySelector('[data-dialog-body]');
        body.replaceChildren();
        if (list?.length) { const ul = el('ul', 'jd-dialog-list'); list.forEach(name => ul.append(el('li', '', name))); body.append(ul); }
        let reasonField = null;
        if (reason) {
            const label = el('label', 'jd-dialog-reason', 'Lý do mở lại *');
            reasonField = el('textarea'); reasonField.rows = 3; reasonField.maxLength = 1000; reasonField.placeholder = 'Ví dụ: nhập nhầm điểm tiêu chí 2, cần chấm lại';
            const err = el('small', 'jd-dialog-error');
            label.append(reasonField, err); body.append(label);
            reasonField.addEventListener('input', () => { err.textContent = ''; label.classList.remove('invalid'); });
            reasonField.fail = message => { err.textContent = message; label.classList.add('invalid'); reasonField.focus(); };
        }
        if (summary) { const dl = el('dl', 'jd-dialog-summary'); summary.forEach(([k, v]) => { const row = el('div'); row.append(el('dt', '', k), el('dd', '', v)); dl.append(row); }); body.append(dl); }
        const bar = dialog.querySelector('[data-dialog-actions]');
        bar.replaceChildren();
        actions.forEach(action => {
            const b = el('button', action.primary ? 'primary' : 'ghost');
            b.type = 'button';
            if (action.icon) b.innerHTML = '<i class="fa-solid ' + action.icon + '"></i> ';
            b.append(action.label);
            b.addEventListener('click', () => { if (action.run(reasonField) === false) return; closeDialog(); });
            bar.append(b);
        });
        dialog.classList.add('open'); dialog.setAttribute('aria-hidden', 'false'); document.body.style.overflow = 'hidden';
        (reasonField || bar.querySelector('.primary'))?.focus();
    };
    dialog?.querySelectorAll('[data-dialog-close]').forEach(b => b.addEventListener('click', closeDialog));
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && dialog?.classList.contains('open')) closeDialog(); });

    document.querySelectorAll('[data-reopen-sheet]').forEach(button => button.addEventListener('click', () => {
        const target = document.getElementById(button.dataset.reopenSheet);
        openDialog({
            tone: 'warn', icon: 'fa-lock-open',
            title: 'Mở lại phiếu chấm?',
            text: 'Phiếu sẽ chuyển về bản nháp để bạn sửa. Điểm đã nộp vẫn được giữ cho tới khi bạn nộp lại. Lý do sẽ được ghi vào nhật ký phiếu.',
            reason: true,
            actions: [
                { label: 'Hủy', run: () => {} },
                { label: 'Mở lại phiếu', primary: true, icon: 'fa-lock-open', run: field => {
                    const value = field.value.trim();
                    if (value.length < 5) { field.fail(value ? 'Lý do cần ít nhất 5 ký tự.' : 'Vui lòng ghi lý do mở lại phiếu.'); return false; }
                    target.querySelector('[name=reason]').value = value; target.submit();
                } },
            ],
        });
    }));

    document.querySelectorAll('[data-score-sheet]').forEach(form => {
        const fields = [...form.querySelectorAll('[data-score-field]')];
        const total = form.querySelector('[data-score-total]');
        const update = () => {
            if (!fields.length || fields.every(field => field.disabled)) return;
            const sum = fields.reduce((value, field) => value + (Number(field.value) || 0), 0);
            total.textContent = sum.toLocaleString('vi-VN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        };
        fields.forEach(field => field.addEventListener('change', update));
        update();
        fields.forEach(field => field.addEventListener('change', () => field.closest('label')?.classList.toggle('jd-missing', false)));
        const submitButton = form.querySelector('[data-confirm-submit]');
        let confirmed = false;
        submitButton?.addEventListener('click', event => {
            if (confirmed) return;
            event.preventDefault();
            const missing = fields.filter(field => !field.value);
            if (missing.length) {
                fields.forEach(field => field.closest('label')?.classList.toggle('jd-missing', !field.value));
                openDialog({
                    tone: 'warn', icon: 'fa-triangle-exclamation',
                    title: 'Chưa chấm đủ tiêu chí',
                    text: 'Còn ' + missing.length + ' tiêu chí chưa chấm. Vui lòng chấm đủ trước khi nộp phiếu.',
                    list: missing.map(field => field.dataset.name),
                    actions: [{ label: 'Chấm tiếp', primary: true, run: () => { missing[0].focus(); missing[0].scrollIntoView({ behavior: 'smooth', block: 'center' }); } }],
                });
                return;
            }
            openDialog({
                tone: 'info', icon: 'fa-paper-plane',
                title: 'Nộp phiếu chấm?',
                text: 'Sau khi nộp, phiếu sẽ bị khóa. Nếu cần sửa, bạn có thể tự mở lại phiếu và ghi lý do.',
                summary: [['Số tiêu chí đã chấm', fields.length + '/' + fields.length], ['Tổng điểm', total.textContent]],
                actions: [
                    { label: 'Xem lại', run: () => {} },
                    { label: 'Nộp phiếu', primary: true, icon: 'fa-paper-plane', run: () => { confirmed = true; submitButton.click(); } },
                ],
            });
        });
    });
})();
</script>
<style>
.jd-tabs a{border:1px solid #b9c7da!important;background:#fff;color:#344054;cursor:pointer}
.jd-tabs a:hover,.jd-tabs a:focus-visible{border-color:#0b3d91!important;background:#eef3fb;color:#0b3d91}
.jd-talent-note{margin:0 0 10px;color:#475467;font-size:13px;line-height:1.65}
.jd-talent-guide{margin:0 0 14px;padding:10px 14px;border:1px solid #dbe3ed!important;border-radius:8px!important;background:#f7f9fc}.jd-talent-guide summary{cursor:pointer;color:#0b3d91;font-weight:700;font-size:13px}
.jd-talent-guide ol{margin:10px 0 0;padding-left:20px;font-size:13px;line-height:1.6}.jd-talent-guide li{margin-bottom:8px}.jd-talent-guide li div{color:#475467}
.jd-talent-list{display:grid;gap:14px}
.jd-talent-member{overflow:hidden;border:1px solid #d0dbe9!important;border-radius:10px!important;background:#fff}
.jd-talent-member header{display:flex;justify-content:space-between;align-items:center;gap:12px;margin:0;padding:10px 16px;border-bottom:1px solid #e1e8f1;background:#f5f8fc}
.jd-talent-member header>div{min-width:0;overflow-wrap:anywhere}
.jd-talent-member header b{color:#172b4d;font-size:15px}.jd-talent-member header small{display:block;color:#667085;font-size:12px}
.jd-talent-total{flex:none;padding:4px 12px;border:1px solid #c9d8ee!important;border-radius:999px!important;background:#fff;white-space:nowrap;color:#475467;font-size:12px}.jd-talent-member .jd-talent-total b{color:#0b3d91;font-size:16px}
.jd-talent-scores{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;padding:14px 16px}
.jd-talent-scores label{display:flex;flex-direction:column;justify-content:space-between;gap:8px;min-width:0;font-size:12.5px;line-height:1.45;color:#344054}
.jd-talent-field{display:flex;align-items:center;height:40px;border:1px solid #b9c7da!important;border-radius:8px!important;background:#fff;overflow:hidden}
.jd-talent-field:focus-within{border-color:#0b3d91!important;box-shadow:0 0 0 3px #dbe6f7}
.jd-talent-field:has(input:invalid){border-color:#f04438!important;box-shadow:0 0 0 3px #fee4e2}
.jd-talent-scores .jd-talent-field input{flex:1;width:100%;min-width:0;height:100%;padding:0 10px;border:0!important;outline:0;box-shadow:none!important;background:transparent;color:#101828;font-size:15px;font-weight:700}
.jd-talent-scores .jd-talent-field input::placeholder{color:#b3bdcb;font-weight:400}
.jd-talent-field em{flex:none;padding:0 10px;border-left:1px solid #e1e8f1;color:#667085;font-size:12.5px;font-style:normal;line-height:38px;background:#f7f9fc}
.jd-talent-agree{display:flex;align-items:center;gap:9px;margin:0;padding:10px 16px;border-top:1px solid #e1e8f1;font-size:13px;font-weight:600;color:#0b3d91;cursor:pointer}
.jd-talent-agree input[type=checkbox]{flex:none;width:17px;height:17px;margin:0;accent-color:#0b3d91}
.jd-talent-agree:has(input:checked){background:#eef4ff}
.jd-sheet-actions.jd-talent-actions{display:flex;justify-content:flex-end;margin-top:14px}
.jd-talent-actions button{min-width:220px;padding:0 20px}
@media(max-width:560px){.jd-talent-scores{grid-template-columns:1fr;gap:10px}.jd-talent-scores label{flex-direction:row;align-items:center;gap:12px}.jd-talent-scores label>span:first-child{flex:1}.jd-talent-field{flex:0 0 124px}.jd-talent-actions button{width:100%}}
.jd-card h2 span i{font-size:13px}
.judge-criteria-inputs label.jd-missing select{border-color:#f04438!important;box-shadow:0 0 0 3px #fee4e2}
.judge-criteria-inputs label.jd-missing>span{color:#b42318}
.jd-dialog{position:fixed;inset:0;z-index:1000;display:none;align-items:center;justify-content:center;padding:20px}
.jd-dialog.open{display:flex}
.jd-dialog-backdrop{position:absolute;inset:0;background:rgba(15,23,42,.55);backdrop-filter:blur(2px);animation:jdFade .15s ease}
.jd-dialog-box{position:relative;width:100%;max-width:440px;max-height:calc(100vh - 40px);overflow:auto;padding:28px 26px 22px;border-radius:16px!important;background:#fff;box-shadow:0 24px 60px rgba(15,23,42,.3);text-align:center;animation:jdPop .18s ease}
.jd-dialog-x{position:absolute;top:12px;right:12px;width:32px;height:32px;border:0!important;border-radius:8px!important;background:transparent;color:#98a2b3;cursor:pointer}
.jd-dialog-x:hover{background:#f2f4f7;color:#344054}
.jd-dialog-icon{display:grid;place-items:center;width:56px;height:56px;margin:0 auto 14px;border-radius:50%!important;font-size:22px}
.jd-dialog-box[data-tone=warn] .jd-dialog-icon{background:#fef0c7;color:#dc6803;box-shadow:0 0 0 8px #fffaeb}
.jd-dialog-box[data-tone=info] .jd-dialog-icon{background:#dbe6f7;color:#0b3d91;box-shadow:0 0 0 8px #f4f7fc}
.jd-dialog-box h2{margin:0 0 6px;color:#101828;font-size:18px;font-weight:800}
.jd-dialog-box>p{margin:0 0 14px;color:#475467;font-size:14px;line-height:1.55}
.jd-dialog-list{margin:0 0 16px;padding:10px 14px;list-style:none;border:1px solid #fedf89!important;border-radius:10px!important;background:#fffcf5;text-align:left;max-height:200px;overflow:auto}
.jd-dialog-list li{position:relative;padding:5px 0 5px 18px;color:#344054;font-size:13.5px}
.jd-dialog-list li+li{border-top:1px dashed #fde9b6}
.jd-dialog-list li:before{content:"";position:absolute;left:2px;top:12px;width:7px;height:7px;border-radius:50%;background:#f79009}
.jd-dialog-summary{display:grid;gap:0;margin:0 0 16px;border:1px solid #e4e7ec!important;border-radius:10px!important;overflow:hidden;text-align:left}
.jd-dialog-summary div{display:flex;justify-content:space-between;gap:12px;padding:10px 14px}
.jd-dialog-summary div+div{border-top:1px solid #eaecf0}
.jd-dialog-summary dt{color:#667085;font-size:13.5px}
.jd-dialog-summary dd{margin:0;color:#101828;font-weight:700}
.jd-dialog-summary div:last-child{background:#f4f7fc}
.jd-dialog-summary div:last-child dd{color:#0b3d91;font-size:18px}
.jd-dialog-actions{display:flex;gap:10px;justify-content:center}
.jd-dialog-actions button{flex:1;display:inline-flex;align-items:center;justify-content:center;gap:6px;min-height:42px;padding:0 16px;border-radius:10px!important;font-weight:700;font-size:14px;cursor:pointer}
.jd-dialog-actions .primary{border:1px solid #0b3d91!important;background:#0b3d91;color:#fff}
.jd-dialog-actions .primary:hover{background:#08306f}
.jd-dialog-box[data-tone=warn] .jd-dialog-actions .primary{border-color:#dc6803!important;background:#dc6803}
.jd-dialog-actions .ghost{border:1px solid #d0d5dd!important;background:#fff;color:#344054}
.jd-dialog-actions .ghost:hover{background:#f9fafb}
.jd-dialog-actions button:focus{outline:none}
.jd-dialog-actions button:focus-visible{outline:3px solid #c7d7f0;outline-offset:2px}
@keyframes jdFade{from{opacity:0}}
@keyframes jdPop{from{opacity:0;transform:translateY(8px) scale(.97)}}
.jd-file-groups{display:grid;gap:14px;margin-bottom:14px}
.jd-file-group h3{display:flex;align-items:center;gap:8px;margin:0 0 8px;color:#101828;font-size:14px;font-weight:800}
.jd-file-group h3 i{color:#0b3d91}
.jd-file-group h3 b{color:#d92d20}
.jd-file-group h3 em{margin-left:auto;padding:1px 8px;border-radius:999px!important;background:#f2f4f7;color:#475467;font-size:11.5px;font-style:normal}
.jd-file{display:flex;align-items:center;gap:12px;width:100%;margin-bottom:6px;padding:10px 12px;border:1px solid #e4e7ec!important;border-radius:8px!important;background:#fff;color:#344054;text-align:left;cursor:pointer}
.jd-file span{flex:1;min-width:0;overflow-wrap:anywhere;font-size:13.5px;font-weight:600}
.jd-file span small{display:block;color:#667085;font-size:12px;font-weight:500}
.jd-file:hover{border-color:#9fb3d1!important}
.jd-file.active{border-color:#0b3d91!important;background:#f4f7fc;box-shadow:inset 3px 0 #0b3d91}
.jd-viewer-head{display:flex;align-items:center;gap:8px;margin:4px 0 8px;color:#0b3d91;font-size:13.5px}
.jd-viewer-head b{color:#101828;overflow-wrap:anywhere}
.jd-viewer-head .jd-zoom-bar{margin-left:auto}
.jd-zoom-bar{display:flex;flex:none;align-items:center;gap:4px}
.jd-zoom-bar[hidden]{display:none}
.project-preview-modal header .jd-zoom-bar{margin:0 12px 0 auto}
.jd-page .jd-zoom-bar button,.project-preview-modal header .jd-zoom-bar button{display:grid;place-items:center;width:32px;height:32px;padding:0;border:1px solid #d0d5dd!important;border-radius:7px!important;background:#fff;color:#0b3d91;font-size:12px;cursor:pointer}
.jd-zoom-bar button:not(:disabled):hover{background:#f4f7fc!important}
.jd-zoom-bar button:disabled{opacity:.4;cursor:not-allowed}
.jd-zoom-bar select{width:80px;height:32px;padding:0 6px;border:1px solid #d0d5dd!important;border-radius:7px!important;background:#fff;color:#101828;font:inherit;font-size:13px;font-weight:700}
.jd-viewer-stage.is-zoomed{display:block;overflow:auto}
.jd-viewer-stage.is-zoomed.is-image{max-height:78vh}
.is-zoomed>img,.is-zoomed>iframe{display:block;margin:0 auto}
.jd-viewer-stage{display:grid;place-items:center;min-height:320px;border:1px solid #e4e7ec!important;border-radius:10px!important;background:#0f172a;overflow:hidden}
.jd-viewer-stage.is-pdf{background:#f2f4f7}
.jd-viewer-stage.is-image{background:#f8fafc}
.jd-viewer-stage iframe{width:100%;height:min(78vh,900px);border:0;background:#fff}
.jd-viewer-stage video{width:100%;max-height:72vh;background:#000}
.jd-viewer-stage img{max-width:100%;max-height:72vh;object-fit:contain}
.jd-semifinal{display:flex;align-items:center;justify-content:space-between;gap:12px;margin:0 0 12px;padding:10px 12px;border:1px solid #c7d5e6!important;border-radius:8px!important;background:#eef4fc;color:#344054;font-size:13px;font-weight:700}
.jd-semifinal small{display:block;margin-top:2px;color:#667085;font-size:12px;font-weight:400}
.jd-semifinal>div{flex:none;white-space:nowrap}.jd-semifinal b{color:#0b3d91;font-size:20px}.jd-semifinal em{color:#667085;font-size:13px;font-style:normal}
.jd-talent-pick{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px}.jd-talent-pick .jd-talent-note{flex:1 1 280px;margin:0}
.jd-steps{display:grid;gap:10px;margin:0 0 16px;padding:0;list-style:none}
.jd-steps li{display:grid;gap:4px;padding:12px 14px;border:1px solid #c7d5e6!important;border-left:4px solid #98a2b3!important;border-radius:8px!important;background:#fff;color:#172b4d;font-size:14px}
.jd-steps li.done{border-left-color:#12b76a!important}.jd-steps li.off{background:#f7f9fc;color:#667085}
.jd-steps small{color:#667085;font-size:12.5px}
.jd-steps .talent-pick,.jd-steps li>a{margin-top:6px}.jd-steps .talent-pick button{flex:1 1 auto}
.jd-steps li>a{display:flex;align-items:center;justify-content:center;gap:7px;min-height:36px;border:1px solid #0b3d91!important;border-radius:8px!important;color:#0b3d91;font-size:13px;font-weight:700;text-decoration:none}
.jd-sheet{display:grid;gap:12px}
.jd-sheet-status,.jd-sheet-reopen{display:flex;align-items:flex-start;gap:10px;padding:10px 12px;border-radius:8px!important;font-size:13px}
.jd-sheet-status i,.jd-sheet-reopen i{margin-top:2px}
.jd-sheet-status span,.jd-sheet-reopen span{display:grid;gap:2px}
.jd-sheet-status small,.jd-sheet-reopen small{color:inherit;opacity:.85;font-size:12px}
.jd-sheet-status.new{background:#f2f4f7;color:#344054}
.jd-sheet-status.draft{background:#fffaeb;color:#93370d}
.jd-sheet-status.locked{background:#ecfdf3;color:#05603a}
.jd-sheet-reopen{background:#eff8ff;color:#175cd3}
.jd-sheet-status span{flex:1}
.jd-panel-head span.is-final{background:#fef0c7!important;color:#b54708!important}
.jd-stage-switch{display:flex;gap:4px;margin:0 0 12px;padding:4px;border-radius:10px!important;background:#f2f4f7}
.jd-stage-switch a{flex:1;display:inline-flex;align-items:center;justify-content:center;gap:6px;padding:8px 10px;border-radius:8px!important;color:#475467;font-size:13px;font-weight:700;text-decoration:none}
.jd-stage-switch a.active{background:#fff;color:#0b3d91;box-shadow:0 1px 3px rgba(16,24,40,.12)}
.jd-sheet-empty{display:flex;gap:8px;align-items:flex-start;margin:0;padding:12px 14px;border:1px dashed #d0d5dd!important;border-radius:10px!important;background:#f9fafb;color:#475467;font-size:13.5px;line-height:1.5}
.jd-sheet-unlock{flex:none;align-self:center;display:inline-flex;align-items:center;gap:6px;height:32px;padding:0 12px;border:1px solid #fdb022!important;border-radius:8px!important;background:#fff;color:#b54708;font-size:12.5px;font-weight:700;cursor:pointer;white-space:nowrap}
.jd-sheet-unlock:hover{background:#fffaeb}
.jd-sheet-error{display:flex;gap:8px;align-items:center;padding:9px 12px;border-radius:8px!important;background:#fef3f2;color:#b42318;font-size:13px}
.jd-dialog-reason{display:grid;gap:6px;margin:0 0 16px;text-align:left;color:#344054;font-size:13px;font-weight:700}
.jd-dialog-reason textarea{width:100%;padding:10px 12px;border:1px solid #d0d5dd!important;border-radius:10px!important;font:inherit;font-weight:500;resize:vertical}
.jd-dialog-reason textarea:focus{outline:none;border-color:#0b3d91!important;box-shadow:0 0 0 3px #dbe6f7}
.jd-dialog-reason.invalid textarea{border-color:#f04438!important;box-shadow:0 0 0 3px #fee4e2}
.jd-dialog-error{color:#b42318;font-size:12.5px;font-weight:600}
.jd-dialog-error:empty{display:none}
.jd-sheet select:disabled,.jd-sheet textarea:disabled{background:#f8fafc;color:#344054;cursor:not-allowed}
.jd-sheet-total{display:flex;align-items:center;justify-content:space-between;padding:10px 12px;border:1px dashed #c7d5e6!important;border-radius:8px!important;font-size:13px;color:#475467}
.jd-sheet-total b{font-size:20px;color:#0b3d91}
.jd-sheet-actions{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.jd-sheet-actions button{display:inline-flex;align-items:center;justify-content:center;gap:6px;height:42px;border:0;border-radius:8px!important;background:#0b3d91;color:#fff;font-weight:700;cursor:pointer}
.jd-sheet-actions button.ghost{border:1px solid #0b3d91!important;background:#fff;color:#0b3d91}
.jd-sheet-actions button:disabled{opacity:.5;cursor:not-allowed}
.jd-sheet-hint{margin:0;color:#667085;font-size:12px}
.jd-sheet-log summary{cursor:pointer;color:#475467;font-size:12.5px;font-weight:700}
.jd-sheet-log ol{display:grid;gap:8px;margin:10px 0 0;padding:0 0 0 16px}
.jd-sheet-log li{font-size:12.5px;color:#344054}
.jd-sheet-log li small{display:block;color:#667085}
.jd-sheet-log li em{display:block;color:#175cd3;font-style:normal}
</style>
<script>
document.querySelectorAll('[data-talent-member]').forEach(card => {
    const inputs = [...card.querySelectorAll('[data-talent-score]')];
    const total = card.querySelector('[data-talent-total]');
    const update = () => {
        const values = inputs.map(input => input.value === '' ? null : Number(input.value));
        total.textContent = values.every(value => value === null) ? '……' : values.reduce((sum, value) => sum + (value ?? 0), 0).toLocaleString('vi-VN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    };
    inputs.forEach(input => input.addEventListener('input', update));
});
</script>
<script src="{{ asset('js/judge-score-bar.js').'?v='.filemtime(public_path('js/judge-score-bar.js')) }}" defer></script>
@endsection
