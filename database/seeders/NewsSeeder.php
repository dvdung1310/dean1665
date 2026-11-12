<?php

namespace Database\Seeders;

use App\Models\{Post, User};
use Illuminate\Database\Seeder;

class NewsSeeder extends Seeder
{
    public function run(): void
    {
        $author = User::where('is_admin', true)->first();
        $posts = [
            ['hanh-trinh-nong-san-viet', 'Hành trình nông sản Việt', 'Câu chuyện về những giá trị bền vững.'],
            ['cach-chon-gao-ngon', 'Cách chọn gạo ngon', 'Những lưu ý để chọn nguyên liệu phù hợp.'],
            ['lich-nong-san-theo-mua', 'Lịch nông sản theo mùa', 'Lựa chọn đúng mùa để có chất lượng tốt nhất.'],
        ];

        foreach ($posts as $index => [$slug, $title, $excerpt]) {
            Post::updateOrCreate(['slug' => $slug], [
                'user_id' => $author?->id,
                'title' => $title,
                'excerpt' => $excerpt,
                'content' => '<h2>Dean1665</h2><p>'.$excerpt.'</p>',
                'status' => 'published',
                'published_at' => now()->subDays($index * 3),
            ]);
        }
    }
}
