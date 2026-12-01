<?php

namespace App\Services;

use App\Models\FeeHead;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

/** Adds new fee heads and updates existing ones (matched by code) from a spreadsheet. All rows import, or none do. */
class FeeHeadImportService
{
    public const COLUMNS = ['code', 'name', 'description', 'is_active'];

    private const REQUIRED_COLUMNS = ['code', 'name'];

    private const MAX_ROWS = 1000;

    private const TRUE_VALUES = ['yes', 'true', '1', 'active'];

    private const FALSE_VALUES = ['no', 'false', '0', 'inactive'];

    public function __construct(private FeeService $fees) {}

    /** @return array{created: int, updated: int} */
    public function import(UploadedFile $file, User $actor): array
    {
        $rows = $this->read($file);
        $this->validate($rows);

        return DB::transaction(function () use ($rows, $actor): array {
            $created = 0;
            $updated = 0;

            foreach ($rows as $row) {
                $active = $this->boolean($row['is_active']);
                $existing = FeeHead::query()->whereRaw('lower(code) = ?', [strtolower($row['code'])])->first();

                if ($existing) {
                    // On update, blank description / is_active cells leave the saved value unchanged.
                    $data = ['code' => $row['code'], 'name' => $row['name']];
                    if ($row['description'] !== null) {
                        $data['description'] = $row['description'];
                    }
                    if ($active !== null) {
                        $data['is_active'] = $active;
                    }
                    $this->fees->updateFeeHead($existing, $data, $actor);
                    $updated++;

                    continue;
                }

                $this->fees->createFeeHead([
                    'code' => $row['code'],
                    'name' => $row['name'],
                    'description' => $row['description'],
                    'is_active' => $active ?? true,
                ], $actor);
                $created++;
            }

            return ['created' => $created, 'updated' => $updated];
        });
    }

    /** @return list<array{line: int, code: string, name: string, description: ?string, is_active: ?string}> */
    private function read(UploadedFile $file): array
    {
        try {
            $matrix = IOFactory::load($file->getRealPath())->getActiveSheet()->toArray(null, true, true, false);
        } catch (Throwable) {
            throw ValidationException::withMessages(['file' => 'The file could not be read. Upload a .xlsx, .xls or .csv file.']);
        }

        $headerIndex = null;
        foreach ($matrix as $index => $cells) {
            if ($this->isBlank($cells)) {
                continue;
            }
            $headerIndex = $index;
            break;
        }

        if ($headerIndex === null) {
            throw ValidationException::withMessages(['file' => 'The file is empty.']);
        }

        $header = array_map(
            fn ($name): string => str_replace([' ', '-'], '_', strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $name)))),
            $matrix[$headerIndex],
        );

        $missing = array_diff(self::REQUIRED_COLUMNS, $header);
        if ($missing !== []) {
            throw ValidationException::withMessages([
                'file' => 'Missing column(s): '.implode(', ', $missing).'. Expected headings: '.implode(', ', self::COLUMNS).'.',
            ]);
        }

        $rows = [];
        foreach (array_slice($matrix, $headerIndex + 1, null, true) as $index => $cells) {
            if ($this->isBlank($cells)) {
                continue;
            }
            if (count($rows) >= self::MAX_ROWS) {
                throw ValidationException::withMessages(['file' => 'A file can contain at most '.self::MAX_ROWS.' fee heads.']);
            }

            $row = ['line' => $index + 1];
            foreach (self::COLUMNS as $column) {
                $position = array_search($column, $header, true);
                $value = $position === false ? '' : trim((string) ($cells[$position] ?? ''));
                $row[$column] = $value === '' ? null : $value;
            }
            $rows[] = $row;
        }

        if ($rows === []) {
            throw ValidationException::withMessages(['file' => 'The file has headings but no fee heads.']);
        }

        return $rows;
    }

    private function validate(array $rows): void
    {
        $messages = [];
        $seen = [];

        foreach ($rows as $row) {
            $validator = Validator::make($row, [
                'code' => ['required', 'string', 'max:50'],
                'name' => ['required', 'string', 'max:255'],
                'description' => ['nullable', 'string', 'max:1000'],
                'is_active' => ['nullable', Rule::in([...self::TRUE_VALUES, ...self::FALSE_VALUES])],
            ], [], ['is_active' => 'is_active']);

            $problems = $validator->errors()->all();

            if ($row['code'] !== null) {
                $key = strtolower($row['code']);
                if (isset($seen[$key])) {
                    $problems[] = "The code {$row['code']} is repeated (first used on line {$seen[$key]}).";
                }
                $seen[$key] ??= $row['line'];
            }

            foreach ($problems as $problem) {
                $messages[] = "Line {$row['line']}: {$problem}";
            }
        }

        if ($messages !== []) {
            $shown = array_slice($messages, 0, 10);
            $more = count($messages) - count($shown);

            throw ValidationException::withMessages([
                'file' => 'Nothing was imported. '.implode(' ', $shown).($more > 0 ? " …and {$more} more." : ''),
            ]);
        }
    }

    private function boolean(?string $value): ?bool
    {
        if ($value === null) {
            return null;
        }

        return in_array(strtolower($value), self::TRUE_VALUES, true);
    }

    private function isBlank(array $cells): bool
    {
        return count(array_filter($cells, fn ($cell) => trim((string) $cell) !== '')) === 0;
    }
}
