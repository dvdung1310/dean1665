<?php

namespace Tests\Feature;

use App\Models\{Competition, CompetitionInstitution, Submitter, User};
use App\Services\CompetitionTableManager;
use App\Support\{CompetitionProvinces, OfficerAudiences};
use Database\Seeders\CompetitionInstitutionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class CompetitionProvincesTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_uses_province_names_and_renames_former_department_names(): void
    {
        $competition = Competition::create(['name' => 'Cuộc thi', 'slug' => 'cuoc-thi-tinh', 'is_active' => true, 'submission_starts_at' => now()->subDay(), 'submission_ends_at' => now()->addDay()]);
        $old = $competition->institutions()->create(['name' => 'Sở Giáo dục và Đào tạo tỉnh Đồng Nai', 'quota_group' => 'school']);
        $hanoi = $competition->institutions()->create(['name' => 'Sở Giáo dục và Đào tạo Thành phố Hà Nội', 'quota_group' => 'school_extended']);
        $school = $competition->institutions()->create(['name' => 'Trường Đại học A', 'quota_group' => 'university', 'parent_id' => $old->id]);

        $this->seed(CompetitionInstitutionSeeder::class);
        $this->seed(CompetitionInstitutionSeeder::class);

        $provinces = $competition->institutions()->whereNull('parent_id')->get();
        $this->assertCount(34, $provinces);
        $this->assertEqualsCanonicalizing(CompetitionProvinces::NAMES, $provinces->pluck('name')->all());
        $this->assertSame(['Tỉnh Đồng Nai', 'Thành phố Hà Nội'], [$old->fresh()->name, $hanoi->fresh()->name]);
        $this->assertEqualsCanonicalizing(['Thành phố Hà Nội', 'Thành phố Hồ Chí Minh'], $provinces->where('quota_group', 'school_extended')->pluck('name')->all());

        // Tài khoản cán bộ còn lưu tên Sở cũ vẫn khớp đúng đơn vị.
        $competition = $competition->fresh();
        $account = new Submitter(['unit' => 'Sở Giáo dục và Đào tạo tỉnh Đồng Nai']);
        $this->assertSame($old->id, OfficerAudiences::institutionId($competition, $account));
        $account = new Submitter(['unit' => 'Trường Đại học A', 'unit_province' => 'Sở Giáo dục và Đào tạo tỉnh Đồng Nai']);
        $this->assertSame($school->id, OfficerAudiences::institutionId($competition, $account));

        // Xếp theo tên riêng, không theo chữ "Tỉnh"/"Thành phố".
        $sorted = $provinces->sortBy(fn ($item) => CompetitionInstitution::sortKey($item->name), SORT_STRING)->pluck('name')->values();
        $this->assertSame(['Tỉnh An Giang', 'Tỉnh Bắc Ninh', 'Tỉnh Cà Mau', 'Tỉnh Cao Bằng', 'Thành phố Cần Thơ'], $sorted->take(5)->all());
    }

    public function test_admin_renames_province_and_linked_records_follow(): void
    {
        $competition = Competition::create(['name' => 'Cuộc thi', 'slug' => 'cuoc-thi-doi-ten', 'is_active' => true, 'submission_starts_at' => now()->subDay(), 'submission_ends_at' => now()->addDay()]);
        app(CompetitionTableManager::class)->provision($competition);
        $this->restoreTransactionAfterProvisioning();
        CompetitionProvinces::seed($competition);
        $province = $competition->institutions()->where('name', 'Tỉnh Đồng Nai')->first();
        $school = $competition->institutions()->create(['name' => 'Trường Đại học A', 'quota_group' => 'university', 'parent_id' => $province->id]);
        $projects = DB::table($competition->table_prefix.'projects');
        $project = fn (array $data) => (clone $projects)->insertGetId(['code' => (string) Str::uuid(), 'title' => 'Dự án', 'status' => 'submitted', 'data' => json_encode($data)]);
        $provinceRef = ['id' => $province->id, 'name' => 'Tỉnh Đồng Nai'];
        $byProvince = $project(['institution' => $provinceRef, 'province' => $provinceRef, 'idea' => 'Giữ nguyên']);
        $bySchool = $project(['institution' => ['id' => $school->id, 'name' => $school->name], 'province' => $provinceRef]);
        $account = fn (string $email, array $values) => Submitter::create(['name' => 'Cán bộ', 'email' => $email, 'phone' => '0900000000', 'password' => 'secret123'] + $values);
        $former = $account('a@example.com', ['unit' => 'Sở Giáo dục và Đào tạo tỉnh Đồng Nai', 'unit_province' => 'Sở Giáo dục và Đào tạo tỉnh Đồng Nai']);
        $schoolOfficer = $account('b@example.com', ['unit' => $school->name, 'unit_province' => 'Tỉnh Đồng Nai']);
        $other = $account('c@example.com', ['unit' => 'Tỉnh An Giang', 'unit_province' => 'Tỉnh An Giang']);

        $url = route('admin.competitions.provinces.update', [$competition, $province]);
        $this->actingAs(User::factory()->create(['is_admin' => false]))->patch($url, ['name' => 'Đồng Nai mới']);
        $this->assertSame('Tỉnh Đồng Nai', $province->fresh()->name);

        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get(route('admin.competitions.show', $competition))->assertOk()->assertSee($url, false);
        $this->patch($url, ['name' => ' '])->assertSessionHasErrors('name');
        $this->patch($url, ['name' => 'Tỉnh An Giang'])->assertSessionHasErrors('name');
        $this->patch(route('admin.competitions.provinces.update', [$competition, $school]), ['name' => 'Khác'])->assertNotFound();
        $this->patch($url, ['name' => '  Đồng Nai   mới '])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame('Đồng Nai mới', $province->fresh()->name);
        $data = fn (int $id) => json_decode((clone $projects)->where('id', $id)->value('data'), true);
        $this->assertSame(['Đồng Nai mới', 'Đồng Nai mới', 'Giữ nguyên'], [$data($byProvince)['institution']['name'], $data($byProvince)['province']['name'], $data($byProvince)['idea']]);
        $this->assertSame(['Trường Đại học A', 'Đồng Nai mới'], [$data($bySchool)['institution']['name'], $data($bySchool)['province']['name']]);
        $this->assertSame(['Đồng Nai mới', 'Đồng Nai mới'], [$former->fresh()->unit, $former->fresh()->unit_province]);
        $this->assertSame(['Trường Đại học A', 'Đồng Nai mới'], [$schoolOfficer->fresh()->unit, $schoolOfficer->fresh()->unit_province]);
        $this->assertSame('Tỉnh An Giang', $other->fresh()->unit);
        $this->assertSame($province->id, OfficerAudiences::institutionId($competition->fresh(), $former->fresh()));

        // Chạy lại seeder không thêm lại tên gốc.
        $this->seed(CompetitionInstitutionSeeder::class);
        $this->assertSame(34, $competition->provinces()->count());
        $this->assertSame('Đồng Nai mới', $province->fresh()->name);

        // Import trường: nhận cả file mẫu cũ ghi tên Sở và file mẫu mới.
        foreach ([['Tên Sở', 'Sở Giáo dục và Đào tạo tỉnh An Giang', 'Trường B'], ['Tỉnh/Thành phố', 'Đồng Nai mới', 'Trường C']] as [$header, $provinceName, $schoolName]) {
            $book = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $book->getActiveSheet()->fromArray([['Tên trường', $header, 'Đối tượng dự thi'], [$schoolName, $provinceName, 'Khối GDĐH']]);
            $path = tempnam(sys_get_temp_dir(), 'import').'.xlsx';
            (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save($path);
            $this->post(route('admin.competitions.institutions.import', $competition), ['file' => new UploadedFile($path, 'truong.xlsx', null, null, true)])->assertSessionHasNoErrors();
            @unlink($path);
        }
        $this->assertSame($province->id, $competition->institutions()->where('name', 'Trường C')->value('parent_id'));
        $this->assertSame('Tỉnh An Giang', $competition->institutions()->where('name', 'Trường B')->first()->parent->name);
    }

    public function test_project_list_shows_the_province_of_each_project(): void
    {
        $competition = Competition::create(['name' => 'Cuộc thi', 'slug' => 'cuoc-thi-cot-tinh', 'is_active' => true, 'submission_starts_at' => now()->subDay(), 'submission_ends_at' => now()->addDay()]);
        app(CompetitionTableManager::class)->provision($competition);
        $this->restoreTransactionAfterProvisioning();
        $province = $competition->institutions()->create(['name' => 'Tỉnh A', 'quota_group' => 'school']);
        $school = $competition->institutions()->create(['name' => 'Trường Đại học A', 'quota_group' => 'university', 'parent_id' => $province->id]);
        $orphan = $competition->institutions()->create(['name' => 'Trường chưa gắn tỉnh', 'quota_group' => 'university']);
        $project = fn (array $data) => DB::table($competition->table_prefix.'projects')->insertGetId(['code' => (string) Str::uuid(), 'title' => 'Dự án', 'status' => 'submitted', 'data' => json_encode($data)]);
        $expected = [
            $project(['institution' => ['id' => $province->id], 'province' => ['id' => $province->id]]) => 'Tỉnh A',
            $project(['institution' => ['id' => $school->id]]) => 'Tỉnh A',
            $project(['province' => ['id' => 999999, 'name' => 'Tỉnh đã xóa']]) => 'Tỉnh đã xóa',
            $project(['institution' => ['id' => $orphan->id]]) => null,
            $project([]) => null,
        ];

        $response = $this->actingAs(User::factory()->create(['is_admin' => true]))->get(route('admin.competitions.projects.index', $competition))->assertOk()
            ->assertSee('<th data-col="province">Tỉnh/Thành phố</th>', false)->assertSee('<td data-col="province">Tỉnh A</td>', false)
            ->assertSee('<td data-col="province">—</td>', false)->assertSee('data-column-menu', false);
        $this->assertEquals($expected, $response->viewData('projectProvinces')->all());
    }

    public function test_project_list_filters_by_several_provinces_and_universities(): void
    {
        $competition = Competition::create(['name' => 'Cuộc thi', 'slug' => 'cuoc-thi-loc-nhieu', 'is_active' => true, 'submission_starts_at' => now()->subDay(), 'submission_ends_at' => now()->addDay()]);
        app(CompetitionTableManager::class)->provision($competition);
        $this->restoreTransactionAfterProvisioning();
        [$a, $b, $c] = array_map(fn ($name) => $competition->institutions()->create(['name' => $name, 'quota_group' => 'school']), ['Tỉnh A', 'Tỉnh B', 'Tỉnh C']);
        $schoolA = $competition->institutions()->create(['name' => 'Đại học A', 'quota_group' => 'university', 'parent_id' => $a->id]);
        $schoolC = $competition->institutions()->create(['name' => 'Đại học C', 'quota_group' => 'university', 'parent_id' => $c->id]);
        $project = fn (array $data) => DB::table($competition->table_prefix.'projects')->insertGetId(['code' => (string) Str::uuid(), 'title' => 'Dự án', 'status' => 'submitted', 'data' => json_encode($data)]);
        $inA = $project(['institution' => ['id' => $a->id], 'province' => ['id' => $a->id]]);
        $inB = $project(['institution' => ['id' => $b->id], 'province' => ['id' => $b->id]]);
        $inC = $project(['province' => ['id' => $c->id]]);
        $atA = $project(['institution' => ['id' => $schoolA->id]]);
        $atC = $project(['institution' => ['id' => $schoolC->id], 'province' => ['id' => $c->id]]);
        $project([]);

        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $url = fn (array $query, string $route = 'index') => route('admin.competitions.projects.'.$route, ['competition' => $competition] + $query);
        $cases = [
            [['province_ids' => "$a->id,$b->id"], [$inA, $inB, $atA]],
            [['province_ids' => 'all'], [$inA, $inB, $inC, $atA, $atC]],
            [['institution_ids' => 'all'], [$atA, $atC]],
            [['institution_ids' => "$schoolA->id,$schoolC->id"], [$atA, $atC]],
            [['province_ids' => "$a->id,$b->id", 'institution_ids' => 'all'], [$atA]],
            // Bộ lọc bên ngoài bị bỏ qua khi đã chọn ở "Bộ lọc +".
            [['province_ids' => (string) $b->id, 'province_id' => $c->id, 'institution_id' => $schoolC->id], [$inB]],
            [['province_id' => $c->id], [$inC, $atC]],
            [['province_ids' => '999999'], []],
        ];
        foreach ($cases as [$query, $expected]) {
            $response = $this->get($url($query))->assertOk();
            $this->assertEqualsCanonicalizing($expected, $response->viewData('projects')->pluck('id')->all(), json_encode($query));
        }
        $this->get($url(['province_ids' => '1,x']))->assertSessionHasErrors('province_ids');
        $this->get($url(['province_ids' => "$a->id,$b->id"], 'export'))->assertOk();
        $this->get(route('admin.competitions.reports.registrations', ['competition' => $competition, 'province_ids' => "$a->id,$b->id", 'institution_ids' => 'all']))->assertOk();
    }

    public function test_admin_adds_and_deletes_provinces_without_breaking_linked_data(): void
    {
        $competition = Competition::create(['name' => 'Cuộc thi', 'slug' => 'cuoc-thi-them-xoa', 'is_active' => true, 'submission_starts_at' => now()->subDay(), 'submission_ends_at' => now()->addDay()]);
        app(CompetitionTableManager::class)->provision($competition);
        $this->restoreTransactionAfterProvisioning();
        $store = route('admin.competitions.provinces.store', $competition);
        $destroy = fn ($item) => route('admin.competitions.provinces.destroy', [$competition, $item]);

        $this->actingAs(User::factory()->create(['is_admin' => false]))->post($store, ['name' => 'Tỉnh A', 'province_quota_group' => 'school']);
        $this->assertSame(0, $competition->provinces()->count());

        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->post($store, ['name' => ' Tỉnh   A ', 'province_quota_group' => 'school_extended'])->assertSessionHasNoErrors();
        $province = $competition->provinces()->sole();
        $this->assertSame(['Tỉnh A', 'school_extended'], [$province->name, $province->quota_group]);
        $this->post($store, ['name' => 'Tỉnh A', 'province_quota_group' => 'school'])->assertSessionHasErrors('name');
        $this->post($store, ['name' => 'Tỉnh B', 'province_quota_group' => 'university'])->assertSessionHasErrors('province_quota_group');
        $this->get(route('admin.competitions.show', $competition))->assertOk()->assertSee('Thêm tỉnh thành')->assertSee('Xóa tỉnh thành');

        $school = $competition->institutions()->create(['name' => 'Trường A', 'quota_group' => 'university', 'parent_id' => $province->id]);
        $this->delete($destroy($province))->assertSessionHasErrors('province');
        $this->delete($destroy($school))->assertNotFound();
        $school->delete();

        $projects = DB::table($competition->table_prefix.'projects');
        $id = (clone $projects)->insertGetId(['code' => (string) Str::uuid(), 'title' => 'Dự án', 'status' => 'submitted', 'data' => json_encode(['province' => ['id' => $province->id, 'name' => 'Tỉnh A']])]);
        $this->delete($destroy($province))->assertSessionHasErrors('province');
        $this->assertNotNull($province->fresh());
        (clone $projects)->where('id', $id)->delete();

        $this->delete($destroy($province))->assertSessionHasNoErrors()->assertRedirect();
        $this->assertNull($province->fresh());
    }

    private function restoreTransactionAfterProvisioning(): void
    {
        // MySQL commits the test transaction when provisioning creates project tables.
        $pdo = DB::connection()->getPdo();
        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            \Illuminate\Foundation\Testing\RefreshDatabaseState::$migrated = false;
        }
    }
}
