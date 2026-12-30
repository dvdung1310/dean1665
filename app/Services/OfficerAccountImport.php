<?php

namespace App\Services;

use App\Models\{Competition, CompetitionInstitution, Submitter};
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{DB, Hash, Validator};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\{IOFactory, Spreadsheet};
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Tạo hàng loạt tài khoản cán bộ nộp bài từ file Excel (không có công văn: cán bộ tự nộp sau khi đăng nhập). */
class OfficerAccountImport
{
    public const MAX_ROWS = 500;
    public const COLUMNS = ['Họ và tên', 'Chức vụ', 'Số điện thoại', 'Email', 'Mật khẩu', 'Đối tượng dự thi', 'Tỉnh/Thành phố', 'Tên trường'];
    private const LETTERS = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];

    public function __construct(private OfficerAccount $officer) {}

    public function template(?Competition $competition): Spreadsheet
    {
        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet();
        $sheet->setTitle('Tai khoan');
        $sheet->fromArray([self::COLUMNS], null, 'A1');
        $this->styleHeader($sheet, 'A1:H1');
        foreach ([28, 28, 18, 32, 18, 32, 32, 44] as $index => $width) $sheet->getColumnDimension(self::LETTERS[$index])->setWidth($width);
        // Kiểu chữ để Excel không bỏ số 0 đầu của số điện thoại và mật khẩu.
        foreach (['C', 'E'] as $column) $sheet->getStyle($column.'2:'.$column.(self::MAX_ROWS + 1))->getNumberFormat()->setFormatCode('@');
        $sheet->freezePane('A2');

        $directory = $book->createSheet();
        $directory->setTitle('Danh muc');
        $directory->fromArray([['Đối tượng dự thi hợp lệ', 'Tỉnh/Thành phố hợp lệ', 'Trường hợp lệ', 'Tỉnh/Thành phố của trường']], null, 'A1');
        $this->styleHeader($directory, 'A1:D1');
        foreach (['A' => 34, 'B' => 38, 'C' => 60, 'D' => 38] as $column => $width) $directory->getColumnDimension($column)->setWidth($width);
        $units = $competition?->institutions ?? collect();
        $provinces = $units->filter->isProvince()->keyBy('id');
        $write = fn (string $cell, string $value) => $directory->setCellValueExplicit($cell, $value, DataType::TYPE_STRING);
        foreach ($competition?->audiences->values() ?? [] as $index => $audience) $write('A'.($index + 2), $audience->name);
        foreach ($provinces->values() as $index => $province) $write('B'.($index + 2), $province->name);
        foreach ($units->filter(fn ($unit) => $provinces->has($unit->parent_id))->values() as $index => $school) {
            $write('C'.($index + 2), $school->name);
            $write('D'.($index + 2), $provinces[$school->parent_id]->name);
        }

        $guide = $book->createSheet();
        $guide->setTitle('Huong dan');
        $guide->getColumnDimension('A')->setWidth(110);
        foreach ([
            'Mỗi dòng ở sheet "Tai khoan" là một tài khoản, tối đa '.self::MAX_ROWS.' dòng mỗi file. Không sửa dòng tiêu đề.',
            'Đối tượng dự thi: ghi đúng tên trong sheet "Danh muc". Nhiều đối tượng cùng khối cách nhau bằng dấu chấm phẩy (;).',
            'Đối tượng THCS/THPT (Sở): chỉ điền Tỉnh/Thành phố, để trống Tên trường.',
            'Đối tượng GDĐH/GDNN: điền cả Tỉnh/Thành phố và Tên trường, đúng như sheet "Danh muc".',
            'Mật khẩu từ 6 đến 100 ký tự. Email dùng để đăng nhập; email đã có tài khoản sẽ được bỏ qua, không bị ghi đè.',
            'Không cần công văn: cán bộ tự nộp công văn sau khi đăng nhập lần đầu.',
        ] as $index => $line) $guide->setCellValue('A'.($index + 1), $line);
        $book->setActiveSheetIndex(0);

        return $book;
    }

    /** Có lỗi ở bất kỳ dòng nào thì không tạo tài khoản nào. @return array{added:int,skipped:int} */
    public function import(UploadedFile $file, Competition $competition): array
    {
        $rows = $this->read($file);
        $existing = Submitter::whereIn('email', array_column($rows, 'email'))->pluck('email')
            ->mapWithKeys(fn ($email) => [Str::lower($email) => true]);
        $errors = $accounts = $seen = [];
        $skipped = 0;
        foreach ($rows as $number => $row) {
            $email = $row['email'];
            if ($email !== '' && isset($seen[$email])) {
                $errors[] = "Dòng {$number}: email {$email} trùng với dòng {$seen[$email]}.";
                continue;
            }
            $seen[$email] = $number;
            if ($existing->has($email)) {
                $skipped++;
                continue;
            }
            try {
                $accounts[] = $this->account($row, $competition);
            } catch (ValidationException $error) {
                $errors[] = "Dòng {$number}: ".collect($error->errors())->flatten()->first();
            }
        }
        if ($errors) $this->fail(implode(' ', array_slice($errors, 0, 10)).(count($errors) > 10 ? ' Và '.(count($errors) - 10).' lỗi khác.' : ''));

        // Băm mật khẩu cả file rất tốn CPU: dùng mức 10, lần đăng nhập đầu Laravel tự nâng lên mức cấu hình.
        $limit = (int) ini_get('max_execution_time');
        if ($limit > 0 && $limit < 180) set_time_limit(180);
        $rounds = min(10, (int) config('hashing.bcrypt.rounds', 12));
        foreach ($accounts as &$account) $account['password'] = Hash::make($account['password'], ['rounds' => $rounds]);
        unset($account);
        DB::transaction(function () use ($accounts) {
            foreach ($accounts as $account) Submitter::create($account);
        });

        return ['added' => count($accounts), 'skipped' => $skipped];
    }

    /** Các dòng có dữ liệu, theo số dòng trong Excel. */
    private function read(UploadedFile $file): array
    {
        $tooMany = 'Mỗi file chỉ được nhập tối đa '.self::MAX_ROWS.' tài khoản.';
        try {
            $reader = IOFactory::createReaderForFile($file->getRealPath());
            $reader->setReadDataOnly(true);
            $info = $reader->listWorksheetInfo($file->getRealPath())[0] ?? null;
            // Chặn file quá lớn trước khi nạp; dòng trống có định dạng vẫn được tính nên để dư.
            if (($info['totalRows'] ?? 0) > 5001) $this->fail($tooMany);
            $reader->setLoadSheetsOnly([$info['worksheetName'] ?? '']);
            $book = $reader->load($file->getRealPath());
        } catch (ValidationException $error) {
            throw $error;
        } catch (\Throwable) {
            $this->fail('Không đọc được file Excel. Vui lòng dùng file mẫu .xlsx hoặc .xls.');
        }

        try {
            $sheet = $book->getSheet(0);
            foreach (self::LETTERS as $index => $column) {
                if (Str::slug((string) $sheet->getCell($column.'1')->getValue()) !== Str::slug(self::COLUMNS[$index])) {
                    $this->fail('Dòng đầu phải gồm đúng các cột: '.implode(', ', self::COLUMNS).'.');
                }
            }
            $rows = $errors = [];
            for ($number = 2, $last = $sheet->getHighestDataRow(); $number <= $last; $number++) {
                $values = [];
                foreach (self::LETTERS as $column) {
                    $cell = $sheet->getCell($column.$number);
                    if ($cell->getDataType() === DataType::TYPE_FORMULA) {
                        $errors[] = "Dòng {$number}: không dùng công thức.";
                        continue 2;
                    }
                    $values[] = trim((string) $cell->getValue());
                }
                if (implode('', $values) === '') continue;
                $row = array_combine(['name', 'position', 'phone', 'email', 'password', 'audiences', 'province', 'school'], $values);
                $row['email'] = Str::lower($row['email']);
                $row['phone'] = preg_replace('/[\s.\-]+/', '', $row['phone']);
                // Excel lưu số điện thoại dạng số thì mất số 0 đầu.
                if (preg_match('/^[1-9][0-9]{8}$/', $row['phone'])) $row['phone'] = '0'.$row['phone'];
                $rows[$number] = $row;
            }
            if ($errors) $this->fail(implode(' ', array_slice($errors, 0, 10)));
            if (!$rows) $this->fail('File chưa có tài khoản nào để import.');
            if (count($rows) > self::MAX_ROWS) $this->fail($tooMany);

            return $rows;
        } finally {
            $book->disconnectWorksheets();
        }
    }

    private function account(array $row, Competition $competition): array
    {
        $d = Validator::make($row, [
            'name' => 'required|string|max:150', 'position' => 'required|string|max:150',
            'phone' => ['required', 'regex:/^0[0-9]{9}$/'], 'email' => 'required|email:rfc|max:190',
            'password' => 'required|string|min:6|max:100', 'audiences' => 'required',
        ], [
            'phone.regex' => 'Số điện thoại phải gồm 10 chữ số và bắt đầu bằng số 0.',
            'password.min' => 'Mật khẩu cần ít nhất 6 ký tự.',
            'audiences.required' => 'Vui lòng điền đối tượng dự thi.',
        ])->validate();

        $audiences = $competition->audiences->keyBy(fn ($audience) => Str::slug($audience->name));
        $chosen = collect(preg_split('/[;\n]+/u', $row['audiences']))->map(fn ($name) => trim($name))->filter()
            ->map(fn ($name) => $audiences->get(Str::slug($name))
                ?? $this->reject("đối tượng dự thi \"{$name}\" không có trong sheet Danh muc."));

        $group = $chosen->first()?->institutionGroup();
        $unitId = $provinceId = null;
        if ($group !== null) {
            $key = CompetitionInstitution::nameKey($row['province']);
            $province = $key === '' ? null : $competition->institutions
                ->first(fn ($unit) => $unit->isProvince() && CompetitionInstitution::nameKey($unit->name) === $key);
            if (!$province) $this->reject("Tỉnh/Thành phố \"{$row['province']}\" không có trong sheet Danh muc.");
            $unitId = $provinceId = $province->id;
            if ($group === 'school' && $row['school'] !== '') $this->reject('đối tượng THCS/THPT thì để trống Tên trường.');
            if ($group !== 'school') {
                $key = CompetitionInstitution::nameKey($row['school']);
                $school = $key === '' ? null : $competition->institutions->first(fn ($unit) => (int) $unit->parent_id === $province->id
                    && $unit->quota_group === $group && CompetitionInstitution::nameKey($unit->name) === $key);
                if (!$school) $this->reject("trường \"{$row['school']}\" không có trong sheet Danh muc với đúng khối và tỉnh thành.");
                $unitId = $school->id;
            }
        }
        $unit = $this->officer->unitValues($competition, [
            'officer_audience_ids' => $chosen->pluck('id')->all(), 'institution_id' => $unitId, 'province_id' => $provinceId,
        ], true);

        return collect($d)->only(['name', 'position', 'phone', 'email', 'password'])->all() + $unit;
    }

    private function styleHeader(Worksheet $sheet, string $range): void
    {
        $sheet->getStyle($range)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle($range)->getFill()->setFillType('solid')->getStartColor()->setRGB('0B3D91');
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['row' => $message]);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message]);
    }
}
