<section class="competition-config-card competition-institution-card">
    <div class="competition-config-title">
        <div>
            <h2>Sở GD&ĐT, tỉnh thành và trường GDĐH/GDNN</h2>
            <p>THCS/THPT chọn Sở GD&ĐT. GDĐH/GDNN chọn tỉnh thành, sau đó chọn trường được liên kết tại đây.</p>
        </div>
        <b>{{ $provinces->count() }} tỉnh thành</b>
    </div>
    <form method="post" action="{{ route('admin.competitions.institutions.store',$competition) }}">
        @csrf
        <input name="name" placeholder="Tên trường GDĐH/GDNN" maxlength="150" required>
        <select name="parent_id" aria-label="Tỉnh thành" required>
            <option value="">Chọn tỉnh thành</option>
            @foreach($provinces as $province)<option value="{{ $province->id }}" @selected(old('parent_id')==$province->id)>{{ $province->name }}</option>@endforeach
        </select>
        <select name="quota_group" aria-label="Khối trường" required>
            <option value="university" @selected(old('quota_group')==='university')>GDĐH</option>
            <option value="vocational" @selected(old('quota_group')==='vocational')>GDNN</option>
        </select>
        <button type="submit"><i class="fa-solid fa-plus"></i> Thêm trường</button>
    </form>
    <div class="competition-school-import">
        <a href="{{ route('admin.competitions.institutions.template',$competition) }}"><i class="fa-solid fa-file-excel"></i> Tải Excel mẫu</a>
        <form method="post" enctype="multipart/form-data" action="{{ route('admin.competitions.institutions.import',$competition) }}">
            @csrf
            <label>Import danh sách trường <input type="file" name="file" accept=".xlsx,.xls" required></label>
            <button type="submit">Import Excel</button>
        </form>
    </div>
    @error('file')<p class="submission-error" role="alert">{{ $message }}</p>@enderror
    @foreach(['name','parent_id','quota_group'] as $field)@error($field)<p class="submission-error" role="alert">{{ $message }}</p>@enderror @endforeach
    <div class="competition-province-list">
        @foreach($provinces as $province)
            @php($schools=$schoolsByProvince->get($province->id,collect()))
            <details class="competition-province-item">
                <summary><strong>{{ $province->name }}</strong><small>{{ $schools->count() }} trường GDĐH/GDNN</small></summary>
                <div class="competition-items">
                    @forelse($schools as $school)
                        @include('admin.competitions.institution-school', ['item'=>$school])
                    @empty<p>Chưa có trường GDĐH/GDNN được liên kết.</p>@endforelse
                </div>
            </details>
        @endforeach
    </div>
    @if($unlinkedSchools->isNotEmpty())
        <details class="competition-province-item">
            <summary><strong>Trường chưa gắn tỉnh thành</strong><small>{{ $unlinkedSchools->count() }} trường</small></summary>
            <p>Gắn tỉnh thành để cán bộ có thể chọn trường khi nộp bài.</p>
            <div class="competition-items">@foreach($unlinkedSchools as $school)@include('admin.competitions.institution-school', ['item'=>$school])@endforeach</div>
        </details>
    @endif
</section>
