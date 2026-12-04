# Fix Video Upload - Tăng giới hạn upload PHP

## Vấn đề
Không upload được video MP4 vì giới hạn upload PHP quá nhỏ (40MB).

## Cách fix

### Bước 1: Mở file php.ini
1. Mở file: `C:\xampp\php\php.ini` bằng Notepad (Run as Administrator)
2. Hoặc dùng XAMPP Control Panel → Config → PHP (php.ini)

### Bước 2: Tìm và sửa các dòng sau
Tìm (Ctrl+F) và thay đổi giá trị:

```ini
upload_max_filesize = 500M
post_max_size = 500M
max_execution_time = 300
max_input_time = 300
memory_limit = 512M
```

**CHÚ Ý**: Xóa dấu `;` ở đầu dòng nếu có (dấu `;` là comment)

### Bước 3: Restart Apache
1. Mở XAMPP Control Panel
2. Click nút "Stop" ở Apache
3. Đợi 2 giây
4. Click nút "Start" ở Apache

### Bước 4: Kiểm tra
Chạy lệnh để xác nhận:
```bash
php -i | findstr "upload_max_filesize"
```

Kết quả phải là:
```
upload_max_filesize => 500M => 500M
```

### Bước 5: Thử upload video
1. Refresh trang form bài viết
2. Click "Chọn file"
3. Chọn file video MP4 (dưới 500MB)
4. Upload thành công!

## Nếu vẫn không được

### Kiểm tra thêm
1. Kiểm tra dung lượng ổ đĩa (disk space)
2. Kiểm tra quyền ghi thư mục `public/uploads/media/`
3. Xem Console (F12) có lỗi gì không
4. Kiểm tra file size video (phải < 500MB)

### Giảm kích thước video
Nếu video quá lớn, dùng công cụ nén:
- HandBrake (miễn phí)
- Online: cloudconvert.com
- FFmpeg: `ffmpeg -i input.mp4 -vcodec h264 -acodec aac output.mp4`

## Đã thay đổi trong code

✅ MediaController validation: tăng từ 100MB → 500MB
✅ Thêm hỗ trợ Word, Excel
✅ Validation MIME types: image, video, pdf, word, excel
✅ Tạo file `.user.ini` trong public/ (backup plan)

## Liên hệ
Nếu vẫn gặp vấn đề, kiểm tra:
1. Apache error log: `C:\xampp\apache\logs\error.log`
2. PHP error log: `C:\xampp\php\logs\php_error_log`
