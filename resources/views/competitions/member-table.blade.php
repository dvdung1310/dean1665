{{-- Bảng thành viên đội thi. $members: collection các dòng DB (data là JSON hoặc mảng) --}}
@php
    $memberList = collect($members)->map(function ($member) {
        $member = clone $member;
        $member->data = is_array($member->data) ? $member->data : (json_decode($member->data ?: '{}', true) ?: []);
        return $member;
    })->sortBy(fn ($member) => $member->role === 'leader' ? 0 : 1)->values();
@endphp
<div class="pm-table-wrap">
    <table class="pm-table">
        <thead>
            <tr>
                <th>STT</th><th>Họ và tên</th><th>Ngày sinh</th><th>Trường/lớp hoặc ngành học</th><th>Vai trò</th><th>Phần việc trực tiếp thực hiện</th>
            </tr>
        </thead>
        <tbody>
        @forelse($memberList as $member)
            @php
                $d = $member->data;
                $study = collect([$d['class'] ?? null, $d['school'] ?? null])->filter()->implode(' – ');
                $isLeader = $member->role === 'leader';
            @endphp
            <tr>
                <td class="pm-stt">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</td>
                <td>
                    <b class="pm-name">{{ $member->name }}</b>
                    @if($isLeader)<span class="pm-badge">Trưởng nhóm</span>@endif
                    @if($member->phone || $member->email)
                        <small class="pm-contact">{{ collect([$member->phone, $member->email])->filter()->implode(' · ') }}</small>
                    @endif
                </td>
                <td class="pm-nowrap">{{ \App\Support\ProjectMembers::date($d['birth_date'] ?? null) }}</td>
                <td>{{ $study ?: '—' }}</td>
                <td class="pm-role">{{ $isLeader ? 'Trưởng nhóm' : (($d['team_role'] ?? null) ?: 'Thành viên') }}</td>
                <td class="pm-task">{{ ($d['task'] ?? null) ?: '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="pm-empty">Chưa có thông tin thành viên.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
