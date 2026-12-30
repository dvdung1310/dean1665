@extends('layouts.app')
@section('title','Dự án của tôi')
@section('content')
@php
    $statusLabels = ['draft' => 'Nháp', 'submitted' => 'Nộp chính thức', 'reviewed' => 'Thẩm định'];
    $deletable = \App\Http\Controllers\SubmitterPortalController::DELETABLE_STATUSES;
@endphp
<section class="portal-page pt-page"><div class="container">
    <header class="pt-head">
        <div>
            <h1>Dự án của tôi</h1>
            <p>Xin chào, <b>{{ auth('submitter')->user()->name }}</b> · {{ $projects->count() }} dự án</p>
        </div>
        <div class="pt-head-actions">
            <a class="pt-btn" href="{{ route('portal.profile') }}"><i class="fa-regular fa-id-card"></i> Thông tin cán bộ</a>
            <a class="pt-btn primary" href="{{ route('submissions.index') }}"><i class="fa-solid fa-plus"></i> Nộp dự án mới</a>
            <form method="post" action="{{ route('portal.logout') }}">@csrf<button class="pt-btn"><i class="fa-solid fa-right-from-bracket"></i> Đăng xuất</button></form>
        </div>
    </header>

    @if(session('success'))<div class="pt-flash success" role="status"><i class="fa-solid fa-circle-check"></i> {{ session('success') }}</div>@endif
    @if(session('error'))<div class="pt-flash error" role="alert"><i class="fa-solid fa-circle-exclamation"></i> {{ session('error') }}</div>@endif

    @unless($hasLetter)<div class="pt-flash error" role="alert"><i class="fa-solid fa-triangle-exclamation"></i> <span>Tài khoản chưa có công văn cử dự thi. <a href="{{ route('portal.letter') }}" style="text-decoration:underline;font-weight:700">Nộp công văn</a> để có thể nộp bài.</span></div>@endunless

    <div class="pt-card">
        @if($projects->isEmpty())
            <div class="pt-empty">
                <i class="fa-regular fa-folder-open"></i>
                <p>Bạn chưa có dự án nào.</p>
                <a class="pt-btn primary" href="{{ route('submissions.index') }}"><i class="fa-solid fa-plus"></i> Nộp dự án</a>
            </div>
        @else
        <div class="pt-table-wrap">
            <table class="pt-table">
                <thead>
                    <tr>
                        <th class="pt-col-index">#</th>
                        <th>Dự án</th>
                        <th>Cuộc thi</th>
                        <th>Trạng thái</th>
                        <th>Ngày nộp</th>
                        <th class="pt-col-actions">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                @foreach($projects as $p)
                    @php
                        $canEdit = $p->can_edit;
                        $canDelete = in_array($p->status, $deletable, true) && !$p->review?->decision;
                    @endphp
                    <tr>
                        <td class="pt-col-index" data-label="#">{{ $loop->iteration }}</td>
                        <td data-label="Dự án">
                            <a class="pt-project" href="{{ route('portal.show', [$p->competition, $p->id]) }}">
                                @if(filled($p->data['team_image'] ?? null))
                                    <img src="{{ \App\Support\ProjectAttachment::url($p->data['team_image']) }}" alt="Ảnh đội thi {{ $p->title }}">
                                @else
                                    <span class="pt-thumb-empty"><i class="fa-regular fa-image"></i></span>
                                @endif
                                <span>
                                    <b>{{ $p->title }}</b>
                                    <small>Mã: {{ $p->code }}</small>
                                </span>
                            </a>
                        </td>
                        <td data-label="Cuộc thi">{{ $p->competition->name }}</td>
                        <td data-label="Trạng thái"><span class="pt-status {{ $p->status }}">{{ $statusLabels[$p->status] ?? 'Đã lưu' }}</span>@if($p->review?->decision)<small style="display:block;margin-top:4px;font-weight:700;color:{{ ['valid'=>'#027a48','supplement'=>'#b54708','invalid'=>'#b42318'][$p->review->decision] }}">{{ $p->review->decisionLabel() }}@if($p->review->decision==='supplement' && $p->review->supplement_deadline) · hạn {{ $p->review->supplement_deadline->format('d/m H:i') }}@endif</small>@endif</td>
                        <td data-label="Ngày nộp">{{ $p->submitted_at ? date('d/m/Y H:i', strtotime($p->submitted_at)) : '—' }}</td>
                        <td class="pt-col-actions" data-label="Thao tác">
                            <div class="pt-actions">
                                <a class="pt-icon" href="{{ route('portal.show', [$p->competition, $p->id]) }}" title="Xem chi tiết" aria-label="Xem chi tiết"><i class="fa-regular fa-eye"></i></a>
                                @if($canEdit)
                                    <a class="pt-icon" href="{{ route('portal.edit', [$p->competition, $p->id]) }}" title="Sửa dự án" aria-label="Sửa dự án"><i class="fa-solid fa-pen"></i></a>
                                @endif
                                @if($canDelete)
                                    <form method="post" action="{{ route('portal.destroy', [$p->competition, $p->id]) }}" data-delete-project data-title="{{ $p->title }}" data-code="{{ $p->code }}">
                                        @csrf @method('delete')
                                        <button class="pt-icon danger" title="Xóa dự án" aria-label="Xóa dự án"><i class="fa-regular fa-trash-can"></i></button>
                                    </form>
                                @else
                                    <span class="pt-icon disabled" title="Dự án đã thẩm định, không thể xóa" aria-label="Không thể xóa"><i class="fa-solid fa-lock"></i></span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>
</div></section>

<dialog class="pt-modal" id="pt-delete-modal" aria-labelledby="pt-delete-title" aria-describedby="pt-delete-desc">
    <div class="pt-modal-icon"><i class="fa-regular fa-trash-can"></i></div>
    <h2 id="pt-delete-title">Xóa dự án?</h2>
    <p id="pt-delete-desc">Bạn sắp xóa dự án <b data-modal-title></b> <span class="pt-modal-code" data-modal-code></span></p>
    <ul class="pt-modal-warn">
        <li><i class="fa-solid fa-circle-exclamation"></i><span>Toàn bộ thông tin, thành viên và tệp đính kèm (ảnh, thuyết minh, video, minh chứng…) sẽ bị xóa vĩnh viễn.</span></li>
        <li><i class="fa-solid fa-circle-exclamation"></i><span>Hành động này <b>không thể hoàn tác</b>.</span></li>
    </ul>
    <div class="pt-modal-actions">
        <button type="button" class="pt-btn" data-modal-cancel>Hủy</button>
        <button type="button" class="pt-btn danger" data-modal-confirm><i class="fa-regular fa-trash-can"></i> Xóa dự án</button>
    </div>
</dialog>

<script>
(() => {
    const modal = document.getElementById('pt-delete-modal');
    if (!modal) return;
    const confirmBtn = modal.querySelector('[data-modal-confirm]');
    let target = null;
    const close = () => { modal.classList.remove('open'); setTimeout(() => modal.close(), 150); };
    document.querySelectorAll('[data-delete-project]').forEach(form => {
        form.addEventListener('submit', event => {
            if (form.dataset.confirmed) return;
            event.preventDefault();
            target = form;
            modal.querySelector('[data-modal-title]').textContent = '“' + form.dataset.title + '”';
            modal.querySelector('[data-modal-code]').textContent = '(' + form.dataset.code + ')';
            confirmBtn.disabled = false;
            confirmBtn.innerHTML = '<i class="fa-regular fa-trash-can"></i> Xóa dự án';
            modal.showModal();
            requestAnimationFrame(() => modal.classList.add('open'));
            modal.querySelector('[data-modal-cancel]').focus();
        });
    });
    confirmBtn.addEventListener('click', () => {
        if (!target) return;
        confirmBtn.disabled = true;
        confirmBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Đang xóa...';
        target.dataset.confirmed = '1';
        target.submit();
    });
    modal.querySelector('[data-modal-cancel]').addEventListener('click', close);
    modal.addEventListener('cancel', event => { event.preventDefault(); if (!confirmBtn.disabled) close(); });
    modal.addEventListener('click', event => { if (event.target === modal && !confirmBtn.disabled) close(); });
})();
</script>
@endsection
