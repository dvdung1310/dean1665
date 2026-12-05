<link rel="stylesheet" href="{{ asset('css/submission-assistant.css') }}">
<div class="submission-assistant" data-assistant data-endpoint="{{ route('submission-assistant.ask', [], false) }}">
    <section id="submission-assistant-panel" class="submission-assistant__panel" aria-labelledby="submission-assistant-title" hidden>
        <header class="submission-assistant__header">
            <div>
                <h2 id="submission-assistant-title">Trợ lý Dean1665</h2>
                <p data-assistant-mode>{{ filled(config('services.openai.key')) ? 'Hỗ trợ bằng AI' : 'Hướng dẫn tự động' }}</p>
            </div>
            <button type="button" data-assistant-close aria-label="Đóng trợ lý"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
        </header>
        <div class="submission-assistant__conversation" data-assistant-log role="log" aria-label="Cuộc trò chuyện" tabindex="0">
            <p class="submission-assistant__message">Chào bạn! Mình có thể giải đáp về Đề án 1665 và hướng dẫn nộp hoặc sửa dự án.</p>
        </div>
        <div class="submission-assistant__suggestions" data-assistant-suggestions aria-label="Câu hỏi gợi ý">
            <button type="button">Nộp bài thế nào?</button>
            <button type="button">Hạn nộp là khi nào?</button>
            <button type="button">Hồ sơ cần tệp gì?</button>
        </div>
        <form class="submission-assistant__form" method="post" action="{{ route('submission-assistant.ask') }}">
            @csrf
            <input name="question" type="text" maxlength="700" placeholder="Nhập câu hỏi…" aria-label="Câu hỏi của bạn" required>
            <button type="submit" aria-label="Gửi câu hỏi"><i class="fa-solid fa-paper-plane" aria-hidden="true"></i></button>
        </form>
        <p class="submission-assistant__status" data-assistant-status role="status"></p>
        <nav class="submission-assistant__links" aria-label="Đường dẫn hỗ trợ">
            <a href="{{ route('submissions.index') }}">Nộp bài</a>
            <a href="{{ route('account') }}">Tài khoản dự thi</a>
            <a href="{{ route('contact') }}">Liên hệ</a>
        </nav>
        <p class="submission-assistant__privacy">Không nhập mật khẩu hoặc thông tin cá nhân.</p>
    </section>
    <button class="submission-assistant__toggle" type="button" data-assistant-toggle aria-controls="submission-assistant-panel" aria-expanded="false">
        <i class="fa-regular fa-comments" aria-hidden="true"></i><span>Trợ lý Dean1665</span>
    </button>
</div>
<script src="{{ asset('js/submission-assistant.js') }}" defer></script>
