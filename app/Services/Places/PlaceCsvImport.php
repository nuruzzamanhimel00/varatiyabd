<?php

namespace App\Services\Places;

use App\Enums\PlaceCategory;
use App\Enums\PlaceSource;
use App\Enums\PlaceStatus;
use App\Http\Requests\Property\PropertyFormRequest;
use App\Models\Place;
use App\Models\User;
use App\Services\Search\GeoDistance;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Admin import of authorised place data from a CSV file (SRS 7.9, 7.10).
 *
 * A dry run ({@see self::preview()}) reads and validates the whole file and
 * reports each row as ready, duplicate or invalid without touching the
 * database; {@see self::commit()} then stores the ready rows. Nothing is
 * fetched from outside: the admin supplies data they are licensed to use.
 *
 * @phpstan-type ImportRow array{name_bn: string|null, name_en: string|null, category: string, latitude: float, longitude: float, address: string|null, source_note: string|null}
 * @phpstan-type PreviewRow array{line: int, state: 'ready'|'duplicate'|'invalid', data: array<string, string|null>, row: ImportRow|null, errors: list<string>, duplicate_of: string|null}
 */
final class PlaceCsvImport
{
    public const COLUMNS = ['name_bn', 'name_en', 'category', 'latitude', 'longitude', 'address', 'source_note'];

    private const REQUIRED_COLUMNS = ['category', 'latitude', 'longitude'];

    public function __construct(private readonly PlaceDuplicates $duplicates) {}

    /**
     * Read and check a CSV file without saving anything.
     *
     * @return array{rows: list<PreviewRow>, summary: array{total: int, ready: int, duplicate: int, invalid: int}}
     *
     * @throws ValidationException when the file as a whole is unusable.
     */
    public function preview(string $path): array
    {
        $records = $this->read($path);
        $rows = [];
        $accepted = [];

        foreach ($records as $line => $record) {
            $rows[] = $this->inspect($line, $record, $accepted);
        }

        $count = fn (string $state): int => count(array_filter($rows, fn (array $row): bool => $row['state'] === $state));

        return [
            'rows' => $rows,
            'summary' => [
                'total' => count($rows),
                'ready' => $count('ready'),
                'duplicate' => $count('duplicate'),
                'invalid' => $count('invalid'),
            ],
        ];
    }

    /**
     * Store the ready rows of a preview. Rows land as `pending` unless the
     * admin marks them verified, which requires confirming the data is
     * licensed; that confirmation is written into each row's source note.
     *
     * @param  array<mixed>  $rows  Rows of a preview.
     */
    public function commit(array $rows, User $admin, bool $markVerified, bool $confirmedLicensed): int
    {
        if ($markVerified && ! $confirmedLicensed) {
            throw ValidationException::withMessages(['confirm_licensed' => __('places.import.errors.confirm_licensed')]);
        }

        $stamp = now()->toDateString();
        $licence = $markVerified
            ? "Licence confirmed by admin #{$admin->getKey()} on {$stamp}: data is authorised for use."
            : null;

        return DB::transaction(function () use ($rows, $admin, $markVerified, $licence): int {
            $created = 0;

            foreach ($rows as $entry) {
                $row = $this->readyRow($entry);

                if ($row === null) {
                    continue;
                }

                Place::query()->create([
                    'name_bn' => $row['name_bn'],
                    'name_en' => $row['name_en'],
                    'slug' => Place::uniqueSlug($row['name_en'], $row['name_bn']),
                    'category' => $row['category'],
                    'address' => $row['address'],
                    'latitude' => $row['latitude'],
                    'longitude' => $row['longitude'],
                    'source' => PlaceSource::Import,
                    'source_note' => trim(implode("\n", array_filter([$row['source_note'], $licence]))) ?: null,
                    'status' => $markVerified ? PlaceStatus::Verified : PlaceStatus::Pending,
                    'is_public' => true,
                    'verified_by' => $markVerified ? $admin->getKey() : null,
                    'verified_at' => $markVerified ? now() : null,
                ]);

                $created++;
            }

            return $created;
        });
    }

    /**
     * The importable record of a preview entry, or null for rows that are not ready.
     *
     * @return ImportRow|null
     */
    private function readyRow(mixed $entry): ?array
    {
        if (! is_array($entry) || ($entry['state'] ?? null) !== 'ready' || ! is_array($entry['row'] ?? null)) {
            return null;
        }

        $row = $entry['row'];

        return [
            'name_bn' => isset($row['name_bn']) ? (string) $row['name_bn'] : null,
            'name_en' => isset($row['name_en']) ? (string) $row['name_en'] : null,
            'category' => (string) ($row['category'] ?? ''),
            'latitude' => (float) ($row['latitude'] ?? 0),
            'longitude' => (float) ($row['longitude'] ?? 0),
            'address' => isset($row['address']) ? (string) $row['address'] : null,
            'source_note' => isset($row['source_note']) ? (string) $row['source_note'] : null,
        ];
    }

    /**
     * The data rows of the file keyed by their line number in the file.
     *
     * @return array<int, array<string, string|null>>
     */
    private function read(string $path): array
    {
        $handle = fopen($path, 'rb');

        if ($handle === false) {
            throw ValidationException::withMessages(['file' => __('places.import.errors.unreadable')]);
        }

        try {
            $header = $this->readHeader($handle);
            $records = [];
            $line = 1;

            while (($cells = fgetcsv($handle, 0, ',', '"', '')) !== false) {
                $line++;

                if ($cells === [null] || $this->isBlank($cells)) {
                    continue;
                }

                if (count($records) >= (int) config('places.import.max_rows', 500)) {
                    throw ValidationException::withMessages(['file' => __('places.import.errors.too_many_rows', ['max' => config('places.import.max_rows', 500)])]);
                }

                $record = [];

                foreach ($header as $position => $column) {
                    $record[$column] = $this->clean($cells[$position] ?? null);
                }

                $records[$line] = $record;
            }
        } finally {
            fclose($handle);
        }

        if ($records === []) {
            throw ValidationException::withMessages(['file' => __('places.import.errors.empty')]);
        }

        return $records;
    }

    /**
     * @param  resource  $handle
     * @return list<string> Known column names by position (unknown columns are ignored).
     */
    private function readHeader($handle): array
    {
        $cells = fgetcsv($handle, 0, ',', '"', '');

        if ($cells === false || $cells === [null]) {
            throw ValidationException::withMessages(['file' => __('places.import.errors.empty')]);
        }

        $names = array_map(
            fn (?string $cell): string => mb_strtolower(trim(str_replace("\u{FEFF}", '', (string) $cell))),
            $cells,
        );

        if (array_diff(self::REQUIRED_COLUMNS, $names) !== [] || array_intersect(['name_bn', 'name_en'], $names) === []) {
            throw ValidationException::withMessages(['file' => __('places.import.errors.header', ['columns' => implode(', ', self::COLUMNS)])]);
        }

        return array_map(fn (string $name): string => in_array($name, self::COLUMNS, true) ? $name : "ignored_{$name}", $names);
    }

    /**
     * @param  array<int, string|null>  $cells
     */
    private function isBlank(array $cells): bool
    {
        foreach ($cells as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * A trimmed cell, or null when empty. Rejects text that is not valid UTF-8.
     */
    private function clean(?string $cell): ?string
    {
        $value = trim((string) $cell);

        if ($value === '') {
            return null;
        }

        if (! mb_check_encoding($value, 'UTF-8')) {
            throw ValidationException::withMessages(['file' => __('places.import.errors.encoding')]);
        }

        return $value;
    }

    /**
     * Validate one record and compare it with the stored places and the rows already accepted.
     *
     * @param  array<string, string|null>  $record
     * @param  list<array{row: ImportRow, label: string}>  $accepted
     * @return PreviewRow
     */
    private function inspect(int $line, array $record, array &$accepted): array
    {
        $data = array_intersect_key($record, array_flip(self::COLUMNS));
        $data['category'] = isset($data['category']) ? str_replace([' ', '-'], '_', mb_strtolower($data['category'])) : null;

        foreach (['latitude', 'longitude'] as $axis) {
            $data[$axis] = isset($data[$axis]) ? strtr($data[$axis], array_combine(mb_str_split('০১২৩৪৫৬৭৮৯'), str_split('0123456789'))) : null;
        }

        $validator = Validator::make($data, [
            'name_bn' => ['nullable', 'string', 'max:190', 'required_without:name_en'],
            'name_en' => ['nullable', 'string', 'max:190', 'required_without:name_bn'],
            'category' => ['required', Rule::in(PlaceCategory::values())],
            'latitude' => ['required', 'numeric', 'between:'.PropertyFormRequest::LAT_MIN.','.PropertyFormRequest::LAT_MAX],
            'longitude' => ['required', 'numeric', 'between:'.PropertyFormRequest::LNG_MIN.','.PropertyFormRequest::LNG_MAX],
            'address' => ['nullable', 'string', 'max:1000'],
            'source_note' => ['nullable', 'string', 'max:500'],
        ], attributes: [
            'name_bn' => 'name_bn',
            'name_en' => 'name_en',
            'category' => 'category',
            'latitude' => 'latitude',
            'longitude' => 'longitude',
            'address' => 'address',
            'source_note' => 'source_note',
        ]);

        if ($validator->fails()) {
            return [
                'line' => $line,
                'state' => 'invalid',
                'data' => $data,
                'row' => null,
                'errors' => array_values(array_unique($validator->errors()->all())),
                'duplicate_of' => null,
            ];
        }

        $row = [
            'name_bn' => $data['name_bn'] ?? null,
            'name_en' => $data['name_en'] ?? null,
            'category' => (string) $data['category'],
            'latitude' => (float) $data['latitude'],
            'longitude' => (float) $data['longitude'],
            'address' => $data['address'] ?? null,
            'source_note' => $data['source_note'] ?? null,
        ];

        $existing = $this->duplicates->find($row['name_bn'], $row['name_en'], $row['latitude'], $row['longitude']);
        $duplicateOf = $existing === [] ? null : $existing[0]['place']->displayName('en');

        if ($duplicateOf === null) {
            $duplicateOf = $this->duplicateInFile($row, $accepted);
        }

        if ($duplicateOf === null) {
            $accepted[] = ['row' => $row, 'label' => (string) ($row['name_en'] ?? $row['name_bn'])];
        }

        return [
            'line' => $line,
            'state' => $duplicateOf === null ? 'ready' : 'duplicate',
            'data' => $data,
            'row' => $row,
            'errors' => [],
            'duplicate_of' => $duplicateOf,
        ];
    }

    /**
     * Name of an earlier row of the same file that is the same landmark, if any.
     *
     * @param  ImportRow  $row
     * @param  list<array{row: ImportRow, label: string}>  $accepted
     */
    private function duplicateInFile(array $row, array $accepted): ?string
    {
        $radiusKm = (int) config('places.duplicate_radius_m', 300) / 1000;
        $keys = PlaceDuplicates::keys($row['name_bn'], $row['name_en']);

        foreach ($accepted as $earlier) {
            $other = $earlier['row'];

            if (array_intersect($keys, PlaceDuplicates::keys($other['name_bn'], $other['name_en'])) !== []
                && GeoDistance::between($row['latitude'], $row['longitude'], $other['latitude'], $other['longitude']) <= $radiusKm) {
                return $earlier['label'];
            }
        }

        return null;
    }
}
