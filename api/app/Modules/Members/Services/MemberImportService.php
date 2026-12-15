<?php

declare(strict_types=1);

namespace App\Modules\Members\Services;

use App\Core\Domain\Exceptions\DomainRuleViolationException;
use App\Modules\Members\DTOs\MemberData;
use App\Modules\Members\Repositories\Contracts\MemberRepositoryContract;
use App\Modules\Memberships\Models\Enums\MembershipPlanCategory;
use App\Modules\Memberships\Models\Enums\MembershipStatus;
use App\Modules\Memberships\Models\Membership;
use App\Modules\Memberships\Models\MembershipPlan;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use DateTimeInterface;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Csv;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * Loads the reception spreadsheet (name, surname, phone, registration date,
 * package start, package end) into members. Existing phones are left as they
 * are. A row without package dates still becomes a member who can sign in,
 * but the door stays closed until a package is assigned.
 */
class MemberImportService
{
    private const MAX_ROWS = 5000;

    public function __construct(
        private readonly MemberService $members,
        private readonly MemberRepositoryContract $repository,
    ) {}

    /**
     * @return array{created: int, skipped: int, errors: array<int, array{row: int, code: string}>}
     */
    public function import(string $path, int $createdBy, string $extension = 'csv'): array
    {
        $rows = $this->readRows($path, $extension);
        $header = array_shift($rows);

        if (! is_array($header)) {
            throw DomainRuleViolationException::because('The file is empty.');
        }

        $columns = $this->mapHeader($header);

        if (! isset($columns['phone'], $columns['first_name'], $columns['last_name'])) {
            throw DomainRuleViolationException::because('The file needs columns for first name, last name and phone.');
        }

        $plan = $this->importedPlan();
        $created = 0;
        $skipped = 0;
        $errors = [];

        foreach ($rows as $offset => $row) {
            if ($offset >= self::MAX_ROWS) {
                $errors[] = ['row' => $offset + 2, 'code' => 'too_many_rows'];
                break;
            }

            if (! is_array($row) || $this->rowIsEmpty($row)) {
                continue;
            }

            $line = $offset + 2;
            $outcome = $this->importRow($row, $columns, $plan, $createdBy);

            if ($outcome === 'created') {
                $created++;
            } elseif ($outcome === 'skipped') {
                $skipped++;
            } else {
                $errors[] = ['row' => $line, 'code' => $outcome];
            }
        }

        return [
            'created' => $created,
            'skipped' => $skipped,
            'errors' => array_slice($errors, 0, 50),
        ];
    }

    /**
     * @param  array<int, mixed>  $header
     * @return array<string, int>
     */
    private function mapHeader(array $header): array
    {
        $columns = [];

        foreach ($header as $index => $label) {
            $key = $this->headerKey((string) $label);

            if ($key !== null && ! isset($columns[$key])) {
                $columns[$key] = (int) $index;
            }
        }

        return $columns;
    }

    private function headerKey(string $label): ?string
    {
        $key = mb_strtolower(trim($label));
        $key = ltrim($key, "\xEF\xBB\xBF");
        $key = str_replace(['.', '_'], ' ', $key);
        $key = (string) preg_replace('/\s+/', ' ', $key);

        if (in_array($key, ['όνομα', 'ονομα', 'first name', 'firstname', 'name'], true)) {
            return 'first_name';
        }

        if (in_array($key, ['επώνυμο', 'επωνυμο', 'επίθετο', 'επιθετο', 'last name', 'lastname', 'surname'], true)) {
            return 'last_name';
        }

        if (str_contains($key, 'τηλ') || in_array($key, ['phone', 'telephone', 'mobile'], true)) {
            return 'phone';
        }

        if (str_contains($key, 'εγγραφ') || in_array($key, ['joined', 'joined at', 'registration date', 'registered'], true)) {
            return 'joined_at';
        }

        if (str_contains($key, 'έναρξ') || str_contains($key, 'εναρξ') || str_contains($key, 'start')) {
            return 'starts_at';
        }

        if (str_contains($key, 'λήξ') || str_contains($key, 'ληξ') || str_contains($key, 'expir') || str_contains($key, 'end')) {
            return 'ends_at';
        }

        return null;
    }

    /**
     * @param  array<int, mixed>  $row
     * @param  array<string, int>  $columns
     */
    private function importRow(array $row, array $columns, MembershipPlan $plan, int $createdBy): string
    {
        $firstName = trim((string) ($row[$columns['first_name']] ?? ''));
        $lastName = trim((string) ($row[$columns['last_name']] ?? ''));
        $phone = trim((string) ($row[$columns['phone']] ?? ''));
        $digits = preg_replace('/\D/', '', $phone) ?? '';

        if ($firstName === '' || $lastName === '') {
            return 'missing_name';
        }

        if (strlen($digits) < 10) {
            return 'missing_phone';
        }

        if ($this->repository->findByPhone($phone) !== null) {
            return 'skipped';
        }

        $joined = isset($columns['joined_at']) ? $this->parseDate($row[$columns['joined_at']] ?? null) : null;
        $starts = isset($columns['starts_at']) ? $this->parseDate($row[$columns['starts_at']] ?? null) : null;
        $ends = isset($columns['ends_at']) ? $this->parseDate($row[$columns['ends_at']] ?? null) : null;
        $hasStart = isset($columns['starts_at']) && $this->cellFilled($row[$columns['starts_at']] ?? null);
        $hasEnd = isset($columns['ends_at']) && $this->cellFilled($row[$columns['ends_at']] ?? null);

        if (($hasStart && $starts === null) || ($hasEnd && $ends === null)) {
            return 'bad_date';
        }

        if (($starts === null) !== ($ends === null)) {
            return 'bad_date';
        }

        if ($starts !== null && $ends !== null && $ends->lt($starts)) {
            return 'bad_date';
        }

        $member = $this->members->create(new MemberData(
            firstName: $firstName,
            lastName: $lastName,
            phone: $phone,
            joinedAt: $joined ?? $starts ?? CarbonImmutable::today(),
            notes: 'Imported from spreadsheet.',
        ), $createdBy, false);

        if ($starts !== null && $ends !== null) {
            $today = CarbonImmutable::today();
            $status = $ends->lt($today)
                ? MembershipStatus::Expired
                : ($starts->gt($today) ? MembershipStatus::Pending : MembershipStatus::Active);

            Membership::query()->create([
                'member_id' => $member->id,
                'plan_id' => $plan->id,
                'status' => $status->value,
                'starts_at' => $starts->toDateString(),
                'ends_at' => $ends->toDateString(),
                'price_cents' => 0,
                'vat_rate' => 24.0,
                'notes' => 'Imported from spreadsheet.',
                'created_by' => $createdBy,
            ]);
        }

        return 'created';
    }

    private function importedPlan(): MembershipPlan
    {
        return MembershipPlan::query()->firstOrCreate(
            ['slug' => 'imported'],
            [
                'name' => 'Εισαγωγή',
                'category' => MembershipPlanCategory::Subscription,
                'duration_days' => 30,
                'price_cents' => 0,
                'vat_rate' => 24.0,
                'is_active' => false,
            ],
        );
    }

    private function parseDate(mixed $value): ?CarbonImmutable
    {
        if ($value instanceof DateTimeInterface) {
            return CarbonImmutable::instance(DateTimeImmutable::createFromInterface($value))->startOfDay();
        }

        if (is_numeric($value) && (float) $value > 20000) {
            try {
                return CarbonImmutable::instance(ExcelDate::excelToDateTimeObject((float) $value))->startOfDay();
            } catch (\Throwable) {
                return null;
            }
        }

        $text = trim((string) $value);

        if ($text === '') {
            return null;
        }

        foreach (['d/m/Y', 'd-m-Y', 'd.m.Y', 'Y-m-d', 'j/n/Y', 'j-n-Y'] as $format) {
            $parsed = DateTimeImmutable::createFromFormat('!'.$format, $text);
            $errors = DateTimeImmutable::getLastErrors();

            if ($parsed instanceof DateTimeImmutable && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
                return CarbonImmutable::instance($parsed)->startOfDay();
            }
        }

        return null;
    }

    private function cellFilled(mixed $value): bool
    {
        if ($value instanceof DateTimeInterface) {
            return true;
        }

        if (is_numeric($value)) {
            return true;
        }

        return trim((string) $value) !== '';
    }

    /**
     * @param  array<int, mixed>  $row
     */
    private function rowIsEmpty(array $row): bool
    {
        foreach ($row as $value) {
            if (trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    private function readRows(string $path, string $extension): array
    {
        $reader = match (strtolower($extension)) {
            'xlsx' => IOFactory::createReader('Xlsx'),
            'xls' => IOFactory::createReader('Xls'),
            default => IOFactory::createReader('Csv'),
        };

        if ($reader instanceof Csv) {
            $sample = (string) file_get_contents($path, false, null, 0, 4000);
            $reader->setDelimiter(substr_count($sample, ';') > substr_count($sample, ',') ? ';' : ',');
            $reader->setInputEncoding('UTF-8');
        }

        $rows = $reader->load($path)->getActiveSheet()->toArray(null, true, false, false);

        return array_values(array_filter(
            $rows,
            static fn (mixed $row): bool => is_array($row),
        ));
    }
}
