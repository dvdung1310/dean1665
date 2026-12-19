<?php

namespace Tests\Feature;

use App\Models\{Media, NewsCategory, Post, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Luồng tin tức: danh mục đa cấp → soạn bài (nháp / đăng / hẹn giờ / hết hạn) → hiển thị và lọc ngoài website. */
class NewsFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['is_admin' => true]);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge(['title' => 'Khai mạc cuộc thi khởi nghiệp', 'content' => '<p>Nội dung bài viết</p>', 'status' => 'published'], $overrides);
    }

    public function test_category_forms_render_and_tree_rules_are_enforced(): void
    {
        $this->actingAs($this->admin)->get(route('admin.news-categories.create'))->assertOk()
            ->assertSee('Thêm danh mục mới')->assertSee('data-slug-source', false)->assertSee('Kích hoạt');

        $this->post(route('admin.news-categories.store'), ['name' => 'Tin hoạt động', 'is_active' => '1'])->assertRedirect(route('admin.news-categories.index'));
        $parent = NewsCategory::sole();
        $this->assertSame('tin-hoat-dong', $parent->slug);
        $this->assertTrue($parent->is_active);

        $this->post(route('admin.news-categories.store'), ['name' => 'Tin hoạt động'])->assertSessionHasErrors('slug'); // trùng slug
        $this->post(route('admin.news-categories.store'), ['name' => 'Hoạt động tỉnh', 'parent_id' => $parent->id])->assertSessionHasNoErrors();
        $child = NewsCategory::where('slug', 'hoat-dong-tinh')->sole();
        $this->assertFalse($child->is_active); // không tích thì ẩn

        // Không được chọn chính nó hoặc con của nó làm cha.
        $this->put(route('admin.news-categories.update', $parent), ['name' => 'Tin hoạt động', 'parent_id' => $child->id])->assertSessionHasErrors('parent_id');
        $this->put(route('admin.news-categories.update', $parent), ['name' => 'Tin hoạt động', 'parent_id' => $parent->id])->assertSessionHasErrors('parent_id');
        $this->get(route('admin.news-categories.edit', $parent))->assertOk()->assertSee('Sửa danh mục')->assertSee('danh mục con')->assertDontSee('value="'.$child->id.'"', false);
    }

    public function test_post_draft_publish_schedule_and_expiry_flow(): void
    {
        $category = NewsCategory::create(['name' => 'Tin tức', 'slug' => 'tin-tuc', 'is_active' => true]);
        $this->actingAs($this->admin)->get(route('admin.posts.create'))->assertOk()
            ->assertSee('Viết bài mới')->assertSee('Tóm tắt')->assertSee('Tin tức')->assertDontSee('khai_quat_dat_duoc');

        // Nháp: chưa hiện ngoài website.
        $this->post(route('admin.posts.store'), $this->payload(['status' => 'draft', 'news_category_id' => $category->id, 'excerpt' => 'Tóm tắt ngắn']))
            ->assertSessionHasNoErrors()->assertSessionHas('success', fn ($message) => str_contains($message, 'bản nháp'));
        $post = Post::sole();
        $this->assertSame('khai-mac-cuoc-thi-khoi-nghiep', $post->slug);
        $this->assertSame($this->admin->id, $post->user_id);
        $this->get(route('news.show', $post->slug))->assertNotFound();

        // Đăng: hiện ngay.
        $this->put(route('admin.posts.update', $post), $this->payload(['news_category_id' => $category->id, 'slug' => $post->slug]))->assertRedirect(route('admin.posts.edit', $post));
        $this->get(route('news.show', $post->slug))->assertOk()->assertSee('Khai mạc cuộc thi khởi nghiệp');
        $this->get(route('news.index'))->assertOk()->assertSee('Khai mạc cuộc thi khởi nghiệp');

        // Hẹn giờ: chưa hiện cho tới giờ đăng.
        $this->post(route('admin.posts.store'), $this->payload(['title' => 'Bài hẹn giờ đăng', 'published_at' => now()->addDay()->format('Y-m-d\TH:i')]))
            ->assertSessionHas('success', fn ($message) => str_contains($message, 'hẹn giờ'));
        $scheduled = Post::where('slug', 'bai-hen-gio-dang')->sole();
        $this->get(route('news.show', $scheduled->slug))->assertNotFound();
        $this->get(route('admin.posts.index', ['status' => 'scheduled']))->assertOk()->assertSee('Bài hẹn giờ đăng')->assertDontSee('Khai mạc cuộc thi khởi nghiệp');

        // Hết hạn: tự ẩn.
        $post->update(['expires_at' => now()->subMinute()]);
        $this->get(route('news.show', $post->slug))->assertNotFound();
        $this->get(route('news.index'))->assertDontSee('Khai mạc cuộc thi khởi nghiệp');
        $this->get(route('admin.posts.index', ['status' => 'expired']))->assertSee('Khai mạc cuộc thi khởi nghiệp');
    }

    public function test_post_validation_messages(): void
    {
        $this->actingAs($this->admin);
        $this->post(route('admin.posts.store'), $this->payload(['title' => 'Ngắn']))->assertSessionHasErrors('title');
        $this->post(route('admin.posts.store'), $this->payload(['content' => '<p>&nbsp;</p>']))->assertSessionHasErrors('content');
        $this->post(route('admin.posts.store'), $this->payload(['video_url' => 'https://example.com/video.mp4']))->assertSessionHasErrors('video_url');
        $this->post(route('admin.posts.store'), $this->payload(['published_at' => '2026-12-10T10:00', 'expires_at' => '2026-12-09T10:00']))->assertSessionHasErrors('expires_at');
        $this->post(route('admin.posts.store'), $this->payload(['video_url' => 'https://youtu.be/dQw4w9WgXcQ']))->assertSessionHasNoErrors();
        $this->post(route('admin.posts.store'), $this->payload())->assertSessionHasErrors('slug'); // trùng đường dẫn
        $this->assertSame(1, Post::count());
    }

    public function test_updating_post_keeps_attachments_and_delete_cleans_up(): void
    {
        $this->actingAs($this->admin)->post(route('admin.posts.store'), $this->payload())->assertSessionHasNoErrors();
        $post = Post::sole();
        $media = Media::create(['name' => 'tai-lieu.pdf', 'file_name' => 'tai-lieu.pdf', 'path' => 'media/tai-lieu.pdf', 'disk' => 'public', 'mime_type' => 'application/pdf', 'size' => 10]);
        $post->attachments()->attach($media->id, ['sort_order' => 0, 'is_primary' => false]);

        // Form không gửi danh sách đính kèm: giữ nguyên.
        $this->put(route('admin.posts.update', $post), $this->payload(['slug' => $post->slug, 'title' => 'Khai mạc cuộc thi (cập nhật)']))->assertSessionHasNoErrors();
        $this->assertSame(1, $post->attachments()->count());
        $this->assertSame('khai-mac-cuoc-thi-khoi-nghiep', $post->fresh()->slug); // giữ đường dẫn khi đổi tiêu đề

        $this->delete(route('admin.posts.destroy', $post))->assertRedirect(route('admin.posts.index'));
        $this->assertSame(0, DB::table('mediables')->count());
    }

    public function test_public_news_filters_by_active_category_including_children(): void
    {
        $parent = NewsCategory::create(['name' => 'Sự kiện', 'slug' => 'su-kien', 'is_active' => true]);
        $child = NewsCategory::create(['name' => 'Sự kiện tỉnh', 'slug' => 'su-kien-tinh', 'parent_id' => $parent->id, 'is_active' => true]);
        $hidden = NewsCategory::create(['name' => 'Nội bộ', 'slug' => 'noi-bo', 'is_active' => false]);
        $make = fn (string $title, ?int $category) => Post::create(['title' => $title, 'slug' => \Illuminate\Support\Str::slug($title), 'content' => 'x', 'status' => 'published', 'published_at' => now()->subHour(), 'news_category_id' => $category]);
        $make('Bài danh mục cha', $parent->id);
        $make('Bài danh mục con', $child->id);
        $make('Bài chưa phân loại', null);

        $this->get(route('news.index'))->assertOk()->assertSee('Sự kiện')->assertDontSee('Nội bộ')->assertSee('Bài chưa phân loại');
        // Menu tin mới ở header luôn có bài mới nhất, nên kiểm tra danh sách bài của trang.
        $titles = fn (array $query) => $this->get(route('news.index', $query))->assertOk()->viewData('posts')->pluck('title')->sort()->values()->all();
        $this->assertSame(['Bài danh mục cha', 'Bài danh mục con'], $titles(['category' => 'su-kien']));
        $this->assertSame(['Bài danh mục con'], $titles(['category' => 'su-kien-tinh']));
        $this->get(route('news.index', ['category' => 'su-kien']))->assertSee('<h1 class="news-category-title">Sự kiện</h1>', false);
        // Tìm kiếm: không phân biệt dấu, kết hợp được với danh mục, ký tự % không khớp mọi bài.
        $this->assertSame(['Bài danh mục cha', 'Bài danh mục con'], $titles(['q' => '  danh   muc ']));
        $this->assertSame(['Bài danh mục con'], $titles(['q' => 'danh mục', 'category' => 'su-kien-tinh']));
        $this->assertSame([], $titles(['q' => '%']));
        $this->get(route('news.index', ['q' => '<b>x</b>']))->assertSee('Không có bài viết phù hợp')->assertDontSee('<b>x</b>', false);
        $this->get(route('news.index').'?q[]=x')->assertOk();
        $this->get(route('news.index', ['category' => 'noi-bo']))->assertNotFound();
        $this->get(route('news.index', ['category' => 'khong-ton-tai']))->assertNotFound();
    }
}
