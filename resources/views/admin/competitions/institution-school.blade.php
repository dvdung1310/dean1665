<article>
    <div><b>{{ $item->name }}</b><small>{{ $item->quota_group==='university'?'GDĐH':'GDNN' }}</small></div>
    <details>
        <summary aria-label="Sửa {{ $item->name }}">Sửa</summary>
        <form method="post" action="{{ route('admin.competitions.institutions.update',[$competition,$item]) }}">
            @csrf @method('patch')
            <input name="name" value="{{ $item->name }}" maxlength="150" required aria-label="Tên trường">
            <select name="parent_id" required aria-label="Tỉnh thành">
                @foreach($provinces as $province)<option value="{{ $province->id }}" @selected($item->parent_id==$province->id)>{{ $province->name }}</option>@endforeach
            </select>
            <select name="quota_group" required aria-label="Khối trường">
                <option value="university" @selected($item->quota_group==='university')>GDĐH</option>
                <option value="vocational" @selected($item->quota_group==='vocational')>GDNN</option>
            </select>
            <button type="submit">Lưu</button>
        </form>
    </details>
    <form method="post" action="{{ route('admin.competitions.institutions.destroy',[$competition,$item]) }}" onsubmit="return confirm('Xóa trường này?')">
        @csrf @method('delete')<button type="submit" aria-label="Xóa {{ $item->name }}"><i class="fa-regular fa-trash-can"></i></button>
    </form>
</article>
