<?php

namespace Tests\Feature;

use App\Models\{Competition, Submitter, User};
use App\Services\{CompetitionTableManager, OfficerAccountImport};
use Illuminate\Foundation\Testing\{RefreshDatabase, RefreshDatabaseState};
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{DB, Hash, Storage};
use PhpOffice\PhpSpreadsheet\{IOFactory, Spreadsheet};
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class OfficerAccountAdminTest extends TestCase
{
    use RefreshDatabase;

    private function competition(): Competition
    {
        $c = Competition::create(['name' => 'Cuộc thi 2030', 'slug' => 'cuoc-thi-2030', 'submission_starts_at' => now()->subDay(), 'submission_ends_at' => now()->addDay(), 'is_active' => true]);
        foreach (['Học sinh THCS', 'Học sinh THPT', 'Sinh viên GDĐH'] as $name) $c->audiences()->create(['name' => $name]);
        $a = $c->institutions()->create(['name' => 'Tỉnh A', 'quota_group' => 'school']);
        $c->institutions()->create(['name' => 'Tỉnh B', 'quota_group' => 'school']);
        $c->institutions()->create(['name' => 'Trường Đại học A', 'quota_group' => 'university', 'parent_id' => $a->id]);

        return $c;
    }

    private function excel(array $rows, ?array $headers = null): UploadedFile
    {
        $book = new Spreadsheet();
        $book->getActiveSheet()->fromArray([$headers ?? OfficerAccountImport::COLUMNS, ...$rows], null, 'A1', true);
        $path = tempnam(sys_get_temp_dir(), 'officer');
        (new Xlsx($book))->save($path);
        $content = file_get_contents($path);
        unlink($path);

        return UploadedFile::fake()->createWithContent('tai-khoan.xlsx', $content);
    }

    public function test_admin_imports_accounts_from_excel_without_letters(): void
    {
        $this->competition();
        Submitter::create(['name' => 'Đã có', 'email' => 'taken@example.com', 'phone' => '0900000000', 'password' => 'secret123']);
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $import = fn (UploadedFile $file) => $this->post(route('admin.submitters.import'), ['file' => $file]);
        // Số điện thoại và mật khẩu dạng số: Excel làm mất số 0 đầu của số điện thoại.
        $school = ['Cán bộ Sở', 'Chuyên viên', 912345678, 'So@Example.com', 12345678, 'học sinh THCS; Học sinh THPT', 'Tỉnh A', ''];
        $university = ['Cán bộ Trường', 'Giảng viên', '0987654321', 'truong@example.com', 'matkhau1', 'Sinh viên GDĐH', 'Tỉnh A', 'Trường đại học A'];

        // Một dòng lỗi thì không tạo tài khoản nào; mọi lỗi kèm số dòng.
        $import($this->excel([$school, array_replace($university, [7 => 'Trường lạ']), array_replace($university, [3 => 'so@example.com']), array_replace($university, [2 => '123', 3 => 'm@example.com'])]))
            ->assertSessionHasErrors('file');
        $message = session('errors')->first('file');
        foreach (['Dòng 3: trường "Trường lạ"', 'Dòng 4: email so@example.com trùng với dòng 2', 'Dòng 5: Số điện thoại'] as $part) $this->assertStringContainsString($part, $message);
        foreach ([
            array_replace($university, [6 => 'Tỉnh B']), array_replace($university, [5 => 'Khác']), array_replace($university, [5 => '']),
            array_replace($university, [5 => 'Học sinh THPT;Sinh viên GDĐH', 7 => '']), array_replace($university, [5 => 'Học sinh THPT']),
            array_replace($university, [4 => '123']), array_replace($university, [3 => 'khong-phai-email']), array_replace($university, [0 => '=1+1']),
        ] as $row) {
            $import($this->excel([$school, $row]))->assertSessionHasErrors('file');
            $this->assertStringContainsString('Dòng 3', session('errors')->first('file'));
        }
        $import($this->excel([$school], ['Sai', 'cột']))->assertSessionHasErrors('file');
        $import($this->excel([]))->assertSessionHasErrors('file');
        $import(UploadedFile::fake()->createWithContent('gia.xlsx', 'không phải excel'))->assertSessionHasErrors('file');
        $this->assertSame(1, Submitter::count());

        $import($this->excel([$school, [], $university, array_replace($university, [3 => 'taken@example.com'])]))
            ->assertRedirect(route('admin.submitters.index'))->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Import thành công: tạo 2 tài khoản, bỏ qua 1 email đã có tài khoản.');
        $a = Submitter::where('email', 'so@example.com')->sole();
        $this->assertSame(['0912345678', ['Học sinh THCS', 'Học sinh THPT'], 'Tỉnh A', 'Tỉnh A', null], [$a->phone, $a->audiences, $a->unit, $a->unit_province, $a->registration_letter_path]);
        $b = Submitter::where('email', 'truong@example.com')->sole();
        $this->assertSame([['Sinh viên GDĐH'], 'Trường Đại học A', 'Tỉnh A'], [$b->audiences, $b->unit, $b->unit_province]);
        $this->assertSame('Đã có', Submitter::where('email', 'taken@example.com')->value('name'));

        $this->post(route('portal.login'), ['email' => 'so@example.com', 'password' => '12345678'])->assertRedirect(route('portal.letter'));
    }

    public function test_import_template_can_be_filled_and_imported(): void
    {
        $this->competition();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $content = $this->get(route('admin.submitters.import.template'))->assertOk()->streamedContent();
        $path = tempnam(sys_get_temp_dir(), 'officer');
        file_put_contents($path, $content);
        $book = IOFactory::createReader('Xlsx')->load($path);
        $directory = $book->getSheetByName('Danh muc');
        $this->assertSame(['Trường Đại học A', 'Tỉnh A'], [$directory->getCell('C2')->getValue(), $directory->getCell('D2')->getValue()]);
        $book->getSheet(0)->fromArray(['Cán bộ', 'Giảng viên', '0987654321', 'mau@example.com', 'matkhau1', 'Sinh viên GDĐH', 'Tỉnh A', 'Trường Đại học A'], null, 'A2');
        (new Xlsx($book))->save($path);
        $file = UploadedFile::fake()->createWithContent('mau.xlsx', file_get_contents($path));
        unlink($path);
        $this->post(route('admin.submitters.import'), ['file' => $file])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('submitters', ['email' => 'mau@example.com', 'phone' => '0987654321']);
    }

    public function test_admin_views_edits_and_deletes_an_account(): void
    {
        Storage::fake('local');
        $c = $this->competition();
        app(CompetitionTableManager::class)->provision($c);
        if (!DB::connection()->getPdo()->inTransaction()) {
            DB::connection()->getPdo()->beginTransaction();
            RefreshDatabaseState::$migrated = false;
        }
        $officer = $this->actingAsOfficer(['name' => 'Cán bộ Sở', 'email' => 'so@example.com', 'audiences' => ['Học sinh THPT'], 'unit' => 'Tỉnh A', 'unit_province' => 'Tỉnh A']);
        $letter = $officer->registration_letter_path;
        DB::table($c->table_prefix.'projects')->insert(['code' => 'DA-1', 'title' => 'Dự án xanh', 'status' => 'submitted', 'submitted_by' => $officer->id, 'data' => '{}', 'created_at' => now(), 'updated_at' => now()]);
        $urls = [route('admin.submitters.index'), route('admin.submitters.create'), route('admin.submitters.show', $officer), route('admin.submitters.edit', $officer), route('admin.submitters.letter', $officer), route('admin.submitters.import.template')];

        auth()->shouldUse('web'); // actingAs của cán bộ đã đổi guard mặc định.
        foreach ($urls as $url) $this->get($url)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['is_admin' => false]));
        foreach ($urls as $url) $this->get($url)->assertForbidden();

        $this->actingAs(User::factory()->create(['is_admin' => true]));
        foreach ($urls as $url) $this->get($url)->assertOk();
        $this->get($urls[0])->assertSee($urls[1])->assertSee(route('admin.submitters.import'));
        $this->get($urls[2])->assertSee('Dự án xanh')->assertSee('cong-van.pdf')->assertSee('Học sinh THPT');

        $base = ['name' => 'Tên mới', 'position' => 'Trưởng phòng', 'email' => 'moi@example.com', 'phone' => '0911111111'];
        $this->put(route('admin.submitters.update', $officer), $base)->assertSessionHasNoErrors();
        $officer->refresh();
        $this->assertSame(['Tên mới', 'moi@example.com', ['Học sinh THPT'], 'Tỉnh A', $letter], [$officer->name, $officer->email, $officer->audiences, $officer->unit, $officer->registration_letter_path]);
        $this->assertTrue(Hash::check('secret123', $officer->password));
        $province = $c->institutions()->where('name', 'Tỉnh B')->value('id');
        $this->put(route('admin.submitters.update', $officer), $base + ['password' => 'matkhaumoi', 'password_confirmation' => 'matkhaumoi', 'officer_audience_ids' => [$c->audiences()->where('name', 'Học sinh THCS')->value('id')], 'institution_id' => $province])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('matkhaumoi', $officer->refresh()->password));
        $this->assertSame([['Học sinh THCS'], 'Tỉnh B'], [$officer->audiences, $officer->unit]);

        $this->delete(route('admin.submitters.destroy', $officer))->assertRedirect(route('admin.submitters.index'));
        $this->assertModelMissing($officer);
        Storage::disk('local')->assertMissing($letter);
        $this->assertDatabaseHas($c->table_prefix.'projects', ['title' => 'Dự án xanh']);
    }
}
