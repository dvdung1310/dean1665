{{-- Bước 1 ở Vòng chung kết: giám khảo chọn / không chọn dự án vào Talent Pool. $choice: true, false hoặc null (chưa quyết định); $return: 'list' hoặc 'show' --}}
<form class="talent-pick" method="post" action="{{ route('judge.talent-pick', [$competition, $slug]) }}">
    @csrf @method('put')
    <input type="hidden" name="from" value="{{ $return }}">
    @if($choice !== true)<button type="submit" name="selected" value="1"><i class="fa-regular fa-star" aria-hidden="true"></i> Chọn vào Talent Pool</button>@endif
    @if($choice !== false)<button type="submit" name="selected" value="0" class="is-no"><i class="fa-solid fa-xmark" aria-hidden="true"></i> Không chọn</button>@endif
</form>
@once
<style>
.talent-pick{display:flex;flex-wrap:wrap;gap:6px;margin:0}
.talent-pick button{display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:36px;padding:0 13px;border:1px solid #0b3d91!important;border-radius:8px!important;background:#0b3d91;color:#fff;font-size:13px;font-weight:700;white-space:nowrap;cursor:pointer}
.talent-pick button:hover{background:#082f70}
.jd-page .talent-pick button.is-no,.talent-pick button.is-no{border-color:#d0d5dd!important;background:#fff;color:#475467}.talent-pick button.is-no:hover{border-color:#f04438!important;color:#b42318}
.col-status .talent-pick{margin-top:7px}.col-status .talent-pick button{min-height:32px;padding:0 10px;font-size:12px}
.judge-project-table .badge.picked{background:#eef4ff;color:#0b3d91}.judge-project-table .badge.declined{background:#f2f4f7;color:#475467}
</style>
@endonce
