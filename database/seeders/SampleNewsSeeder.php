<?php

namespace Database\Seeders;

use App\Models\{Media, NewsCategory, Post, User};
use Illuminate\Database\Seeder;

/**
 * 8 bài tin tức mẫu để xem giao diện. Chạy lại không tạo trùng và không ghi đè bài đã sửa.
 * Không chạy trên máy chủ chính thức.
 */
class SampleNewsSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('Bỏ qua bài mẫu trên máy chủ chính thức.');
            return;
        }

        $author = User::where('is_admin', true)->first();
        $categories = [];
        foreach (['huong-dan-du-thi' => 'Hướng dẫn dự thi', 'kien-thuc-khoi-nghiep' => 'Kiến thức khởi nghiệp', 'goc-nha-truong' => 'Góc nhà trường'] as $slug => $name) {
            $categories[$slug] = NewsCategory::firstOrCreate(['slug' => $slug], ['name' => $name, 'sort_order' => count($categories) + 1, 'is_active' => true])->id;
        }

        $added = 0;
        foreach ($this->posts() as $index => [$slug, $cover, $category, $title, $excerpt, $body]) {
            if (Post::where('slug', $slug)->exists()) continue;
            $path = 'images/news-samples/'.$cover.'.svg';
            $image = Media::firstOrCreate(['path' => $path], [
                'name' => $title, 'file_name' => $cover.'.svg', 'disk' => 'assets',
                'mime_type' => 'image/svg+xml', 'size' => filesize(public_path($path)), 'alt_text' => $title,
            ]);
            Post::create([
                'user_id' => $author?->id, 'news_category_id' => $categories[$category], 'featured_image_id' => $image->id,
                'title' => $title, 'slug' => $slug, 'excerpt' => $excerpt,
                'content' => $body.'<p><em>Bài viết mẫu dùng để xem giao diện.</em></p>',
                'tags' => 'bài mẫu', 'status' => 'published', 'published_at' => now()->subDays($index * 2)->subHour(),
            ]);
            $added++;
        }
        $this->command?->info("Đã thêm {$added} bài tin tức mẫu.");
    }

    /** [slug, ảnh bìa, danh mục, tiêu đề, tóm tắt, nội dung] */
    private function posts(): array
    {
        return [
            ['chuan-bi-ho-so-du-thi-khoi-nghiep', 'chuan-bi-ho-so', 'huong-dan-du-thi', 'Chuẩn bị hồ sơ dự thi khởi nghiệp: những việc nên làm sớm',
                'Hồ sơ đầy đủ giúp đội thi tránh sai sót vào phút chót. Dưới đây là các việc nên hoàn thành trước khi bắt đầu nộp bài.',
                '<h2>Đọc kỹ thể lệ</h2><p>Trước khi viết hồ sơ, cả đội nên cùng đọc thể lệ để thống nhất về đối tượng, lĩnh vực và các tài liệu bắt buộc. Ghi lại những điểm chưa rõ để hỏi cán bộ phụ trách.</p><h2>Phân công người phụ trách</h2><ul><li>Một người tổng hợp bản thuyết minh.</li><li>Một người phụ trách video và hình ảnh.</li><li>Một người kiểm tra thông tin thành viên và minh chứng.</li></ul><h2>Kiểm tra trước khi nộp</h2><p>Hãy mở lại từng tệp trên một máy khác, đối chiếu tên dự án và thông tin thành viên. Nên nộp sớm để còn thời gian xử lý nếu có sự cố.</p>'],
            ['viet-ban-thuyet-minh-du-an-mach-lac', 'viet-thuyet-minh', 'huong-dan-du-thi', 'Viết bản thuyết minh dự án mạch lạc, dễ theo dõi',
                'Một bản thuyết minh tốt trả lời rõ ba câu hỏi: giải quyết vấn đề gì, cho ai và bằng cách nào.',
                '<h2>Bắt đầu từ vấn đề</h2><p>Mô tả vấn đề bằng tình huống cụ thể mà nhóm đã quan sát được. Người đọc cần hiểu vì sao vấn đề đáng được giải quyết trước khi xem giải pháp.</p><h2>Trình bày giải pháp</h2><p>Nêu cách sản phẩm hoạt động, điểm khác biệt và những gì nhóm đã làm được. Phân biệt rõ kết quả đã có với kế hoạch sắp tới.</p><blockquote>Câu ngắn, số liệu có nguồn và hình minh họa đúng chỗ luôn thuyết phục hơn những lời khẳng định chung chung.</blockquote><h2>Đọc lại với góc nhìn người ngoài</h2><p>Nhờ một người chưa biết dự án đọc thử. Những chỗ họ phải hỏi lại chính là những chỗ cần viết rõ hơn.</p>'],
            ['kinh-nghiem-quay-video-gioi-thieu-du-an', 'quay-video', 'huong-dan-du-thi', 'Quay video giới thiệu dự án chỉ với điện thoại',
                'Không cần thiết bị đắt tiền, đội thi vẫn có thể làm video rõ ràng nếu chuẩn bị kịch bản, ánh sáng và âm thanh cẩn thận.',
                '<h2>Viết kịch bản ngắn</h2><p>Chia video thành các phần: vấn đề, giải pháp, sản phẩm, đội ngũ. Đọc thử thành tiếng và bấm giờ để không vượt thời lượng quy định.</p><h2>Chú ý ánh sáng và âm thanh</h2><ul><li>Đặt máy cố định, quay theo chiều ngang.</li><li>Để nguồn sáng ở phía trước người nói.</li><li>Chọn nơi yên tĩnh và thu thử trước khi quay chính thức.</li></ul><h2>Cho thấy sản phẩm thật</h2><p>Cảnh sản phẩm đang được sử dụng thường dễ hiểu hơn nhiều trang trình chiếu. Thêm phụ đề để người xem theo dõi thuận tiện.</p>'],
            ['tim-y-tuong-khoi-nghiep-tu-van-de-quanh-minh', 'tim-y-tuong', 'kien-thuc-khoi-nghiep', 'Tìm ý tưởng khởi nghiệp từ những vấn đề quanh mình',
                'Ý tưởng tốt thường bắt đầu từ một bất tiện rất đời thường. Điều quan trọng là quan sát kỹ và hỏi đúng người.',
                '<h2>Quan sát trước khi sáng tạo</h2><p>Trong một tuần, hãy ghi lại những việc khiến bạn, gia đình hoặc bạn bè mất thời gian. Mỗi ghi chép là một gợi ý cho dự án.</p><h2>Trò chuyện với người dùng</h2><p>Hỏi họ đang giải quyết vấn đề ra sao, tốn bao nhiêu công sức và điều gì khiến họ chưa hài lòng. Tránh giới thiệu giải pháp quá sớm.</p><h2>Chọn một vấn đề đủ nhỏ</h2><p>Một vấn đề nhỏ nhưng rõ ràng giúp nhóm thử nghiệm nhanh và học được nhiều hơn so với một mục tiêu quá rộng.</p>'],
            ['mo-hinh-kinh-doanh-tren-mot-trang-giay', 'mo-hinh-kinh-doanh', 'kien-thuc-khoi-nghiep', 'Trình bày mô hình kinh doanh trên một trang giấy',
                'Tóm tắt dự án trên một trang giúp cả nhóm nhìn thấy bức tranh chung và nhận ra những giả định cần kiểm chứng.',
                '<h2>Các nội dung cần có</h2><ol><li>Khách hàng và vấn đề của họ.</li><li>Giá trị dự án mang lại.</li><li>Cách tiếp cận khách hàng.</li><li>Nguồn thu và các khoản chi chính.</li><li>Nguồn lực và đối tác cần có.</li></ol><h2>Đánh dấu điều chưa chắc chắn</h2><p>Dùng một màu riêng cho những thông tin mới chỉ là phỏng đoán. Đây là danh sách việc cần kiểm tra tiếp theo.</p><h2>Cập nhật thường xuyên</h2><p>Bản tóm tắt không phải tài liệu viết một lần. Sau mỗi lần thử nghiệm, nhóm nên điều chỉnh lại cho đúng thực tế.</p>'],
            ['lam-viec-nhom-hieu-qua-trong-du-an-sinh-vien', 'lam-viec-nhom', 'kien-thuc-khoi-nghiep', 'Làm việc nhóm hiệu quả trong dự án học sinh, sinh viên',
                'Vai trò rõ ràng và thói quen trao đổi đều đặn giúp nhóm đi đường dài, nhất là khi phải cân bằng với việc học.',
                '<h2>Thống nhất vai trò</h2><p>Mỗi thành viên nên phụ trách một mảng cụ thể và biết ai là người quyết định khi có ý kiến khác nhau.</p><h2>Họp ngắn, có ghi chép</h2><p>Một buổi trao đổi hằng tuần với ba câu hỏi là đủ: đã làm gì, sẽ làm gì và đang vướng ở đâu.</p><h2>Xử lý bất đồng</h2><p>Hãy tranh luận dựa trên phản hồi của người dùng và kết quả thử nghiệm, thay vì dựa vào cảm nhận cá nhân.</p>'],
            ['thuyet-trinh-du-an-truoc-hoi-dong', 'thuyet-trinh', 'kien-thuc-khoi-nghiep', 'Thuyết trình dự án tự tin trước hội đồng',
                'Chuẩn bị kỹ câu mở đầu, luyện tập có bấm giờ và dự đoán câu hỏi sẽ giúp phần trình bày trôi chảy hơn.',
                '<h2>Mở đầu bằng câu chuyện</h2><p>Một tình huống thật, kể trong khoảng nửa phút, giúp người nghe hiểu ngay vấn đề mà dự án hướng tới.</p><h2>Mỗi trang một ý</h2><p>Trang trình chiếu nên ít chữ, dùng hình ảnh hoặc biểu đồ dễ đọc từ xa. Phần chi tiết để dành cho lúc trả lời câu hỏi.</p><h2>Luyện trả lời câu hỏi</h2><p>Nhóm nên liệt kê trước các câu hỏi khó và phân công người trả lời. Nếu chưa có câu trả lời, hãy nói rõ nhóm sẽ kiểm chứng bằng cách nào.</p>'],
            ['nha-truong-dong-hanh-cung-hoc-sinh-khoi-nghiep', 'nha-truong-dong-hanh', 'goc-nha-truong', 'Nhà trường đồng hành cùng học sinh, sinh viên khởi nghiệp',
                'Từ câu lạc bộ, không gian thử nghiệm đến người hướng dẫn, nhà trường có nhiều cách để nuôi dưỡng tinh thần đổi mới sáng tạo.',
                '<h2>Tạo không gian thử nghiệm</h2><p>Câu lạc bộ và các buổi chia sẻ chuyên đề là nơi người học gặp gỡ, trao đổi ý tưởng và tìm đồng đội.</p><h2>Kết nối người hướng dẫn</h2><p>Thầy cô, cựu sinh viên và doanh nghiệp tại địa phương có thể góp ý về chuyên môn, thị trường và cách triển khai.</p><h2>Ghi nhận sự cố gắng</h2><p>Bên cạnh kết quả cuộc thi, nhà trường nên ghi nhận quá trình học hỏi. Một dự án chưa thành công vẫn mang lại nhiều kinh nghiệm quý.</p>'],
        ];
    }
}
