<div class="project-mentor-details">
    @forelse($mentors as $mentor)
        <article>
            <h4>{{ $mentor['name'] }}</h4>
            <dl>
                <div><dt>Đơn vị công tác</dt><dd>{{ $mentor['unit'] }}</dd></div>
                <div><dt>Vai trò hướng dẫn</dt><dd>{{ $mentor['role'] }}</dd></div>
            </dl>
        </article>
    @empty
        <p>Chưa có thông tin người hướng dẫn.</p>
    @endforelse
</div>
