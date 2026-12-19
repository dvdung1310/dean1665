<li class="school-row" data-school data-name="{{ $item->name }}" data-parent="{{ $item->parent_id }}" data-group="{{ $item->quota_group }}" data-url="{{ route('admin.competitions.institutions.update',[$competition,$item]) }}">
    <span class="school-badge is-{{ $item->quota_group }}">{{ $item->quota_group==='university'?'GDĐH':'GDNN' }}</span>
    <b>{{ $item->name }}</b>
    <div class="school-actions">
        <button type="button" data-school-edit aria-expanded="false" aria-label="Sửa {{ $item->name }}"><i class="fa-solid fa-pen" aria-hidden="true"></i> Sửa</button>
        <form method="post" action="{{ route('admin.competitions.institutions.destroy',[$competition,$item]) }}" data-confirm="Xóa trường “{{ $item->name }}”?">
            @csrf @method('delete')
            <button type="submit" class="is-danger" aria-label="Xóa {{ $item->name }}"><i class="fa-regular fa-trash-can" aria-hidden="true"></i> Xóa</button>
        </form>
    </div>
</li>
