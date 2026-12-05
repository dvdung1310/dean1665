<label class="full wide">Sử dụng công cụ trí tuệ nhân tạo (AI)
    <textarea name="ai_usage" rows="3" maxlength="5000" placeholder="Nêu công cụ AI đã dùng và cách sử dụng, nếu có">{{ old('ai_usage', $additionalInfo['ai_usage'] ?? '') }}</textarea>
</label>
<label class="full wide">Lịch sử tham gia các cuộc thi liên quan
    <textarea name="competition_history" rows="3" maxlength="5000" placeholder="Nêu tên cuộc thi, thời gian và kết quả, nếu có">{{ old('competition_history', $additionalInfo['competition_history'] ?? '') }}</textarea>
</label>
<label class="full wide">Nội dung phát triển mới của dự án
    <textarea name="new_development" rows="3" maxlength="10000" placeholder="Nêu điểm mới được phát triển so với các lần tham gia trước, nếu có">{{ old('new_development', $additionalInfo['new_development'] ?? '') }}</textarea>
</label>
