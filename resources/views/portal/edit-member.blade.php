<div class="member-row" data-index="{{ $index }}">
    <span class="member-index" data-edit-member-number></span>
    @foreach(['name'=>'Họ và tên', 'phone'=>'Số điện thoại', 'email'=>'Email', 'class'=>'Lớp/Năm học'] as $key => $label)
        <input name="members[{{ $index }}][{{ $key }}]" value="{{ $member[$key] ?? '' }}"
            placeholder="{{ $label }}" aria-label="{{ $label }}"
            type="{{ $key === 'email' ? 'email' : ($key === 'phone' ? 'tel' : 'text') }}" @required($key === 'name')>
    @endforeach
    <button type="button" data-remove-member aria-label="Xóa thành viên" title="Xóa thành viên">×</button>
</div>
