@extends('layouts.admin')
@section('title','Thiết lập cuộc thi')
@section('content')
@php
    $viewer = auth()->user();
    $canCreate = $viewer->hasPermission('competitions.create') || $viewer->hasPermission('submissions.rounds.manage');
@endphp
<div class="competition-page-head">
    <div><h1>Cuộc thi</h1><p>Mỗi cuộc thi có thời gian nhận bài, lĩnh vực và đối tượng riêng.</p></div>
    @if($canCreate)
        <a class="btn" href="{{ route('admin.competitions.create') }}"><i class="fa-solid fa-plus"></i> Tạo cuộc thi mới</a>
    @endif
</div>
<section class="competition-list-card">
    <table class="competition-table">
        <thead><tr><th>STT</th><th>Cuộc thi</th><th>Thời gian nhận bài</th><th>Lĩnh vực</th><th>Đối tượng</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
        <tbody>
        @forelse($competitions as $competition)
            @php
                $features = collect(config('permissions.competition_menu'))
                    ->filter(fn ($item, $feature) => $viewer->canOpenCompetitionSection($competition, $feature));
                $entry = $features->get('configuration') ?? $features->first();
                $canEdit = $viewer->hasCompetitionPermission($competition, 'competition.configuration')
                    || $viewer->hasCompetitionPermission($competition, 'submissions.rounds.manage');
                $canDelete = $viewer->hasCompetitionPermission($competition, 'submissions.rounds.manage');
            @endphp
            <tr>
                <td>{{ ($competitions->firstItem() ?? 1) + $loop->index }}</td>
                <td><div class="competition-name">
                    @if($competition->image)<img src="{{ $competition->image->url }}" alt="">@endif
                    <div><b>{{ $competition->name }}</b><small>{{ $competition->slug }}</small></div>
                </div></td>
                <td>{{ $competition->submission_starts_at->format('d/m/Y H:i') }}<small>đến {{ $competition->submission_ends_at->format('d/m/Y H:i') }}</small></td>
                <td><b>{{ $competition->categories_count }}</b></td>
                <td><b>{{ $competition->audiences_count }}</b></td>
                <td><span class="competition-status {{ $competition->is_active ? 'active' : 'off' }}">{{ $competition->is_active ? 'Đang hoạt động' : 'Tạm ẩn' }}</span></td>
                <td class="competition-actions">
                    @if($entry)
                        <a class="competition-manage-btn" href="{{ route('admin.competitions.'.$entry[1], $competition) }}"><i class="fa-solid fa-sliders"></i> {{ $entry[0] }}</a>
                    @endif
                    @if($canEdit)
                        <a class="competition-edit-btn" href="{{ route('admin.competitions.edit', $competition) }}"><i class="fa-regular fa-pen-to-square"></i> Sửa</a>
                    @endif
                    @if($canDelete)
                        <form method="post" action="{{ route('admin.competitions.destroy', $competition) }}">
                            @csrf
                            @method('delete')
                            <button class="competition-delete-btn" type="button" data-delete-competition data-competition-name="{{ $competition->name }}"><i class="fa-regular fa-trash-can"></i> Xóa</button>
                        </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="empty">Chưa có cuộc thi được cấp quyền.</td></tr>
        @endforelse
        </tbody>
    </table>
    @if($competitions->hasPages())<div class="competition-pagination">{{ $competitions->links() }}</div>@endif
</section>

<div class="competition-confirm-modal" data-competition-confirm aria-hidden="true">
    <button class="competition-confirm-backdrop" type="button" data-close-competition-confirm aria-label="Đóng popup"></button>
    <section class="competition-confirm-dialog" role="dialog" aria-modal="true" aria-labelledby="competition-confirm-title">
        <div class="competition-confirm-icon"><i class="fa-regular fa-trash-can"></i></div>
        <h2 id="competition-confirm-title">Xác nhận xóa cuộc thi</h2>
        <p>Bạn có chắc chắn muốn xóa <strong data-competition-confirm-name></strong>?</p>
        <div class="competition-confirm-warning"><i class="fa-solid fa-triangle-exclamation"></i><span>Toàn bộ lĩnh vực, đối tượng và dữ liệu liên quan sẽ bị xóa. Thao tác này không thể hoàn tác.</span></div>
        <div class="competition-confirm-actions"><button type="button" data-close-competition-confirm>Hủy bỏ</button><button type="button" data-confirm-competition-delete><i class="fa-regular fa-trash-can"></i> Xác nhận xóa</button></div>
    </section>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.querySelector('[data-competition-confirm]');
    if (!modal) return;
    const name = modal.querySelector('[data-competition-confirm-name]');
    const confirmButton = modal.querySelector('[data-confirm-competition-delete]');
    let activeForm = null;
    const close = () => { modal.classList.remove('open'); modal.setAttribute('aria-hidden', 'true'); document.body.classList.remove('competition-confirm-open'); activeForm = null; };
    document.querySelectorAll('[data-delete-competition]').forEach(button => button.addEventListener('click', () => {
        activeForm = button.closest('form');
        name.textContent = button.dataset.competitionName;
        modal.classList.add('open'); modal.setAttribute('aria-hidden', 'false'); document.body.classList.add('competition-confirm-open');
        confirmButton.focus();
    }));
    modal.querySelectorAll('[data-close-competition-confirm]').forEach(button => button.addEventListener('click', close));
    confirmButton.addEventListener('click', () => { if (!activeForm) return; confirmButton.disabled = true; confirmButton.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Đang xóa...'; activeForm.submit(); });
    document.addEventListener('keydown', event => { if (event.key === 'Escape' && modal.classList.contains('open')) close(); });
});
</script>
@endsection
