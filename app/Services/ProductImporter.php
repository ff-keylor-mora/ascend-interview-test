<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Product;
use App\Support\ProductName;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use Throwable;

/**
 * Two-step spreadsheet import: preview() reads the first column and classifies
 * each name; commit() saves the new ones. The preview is cached under a token so
 * the coordinator can review it before anything is written.
 *
 * @phpstan-type ImportPreview array{token: string, new: list<string>, duplicates: list<string>, invalid: list<string>, total: int}
 */
final class ProductImporter
{
    public const MAX_ROWS = 2000;

    private const CACHE_PREFIX = 'product-import:';

    private const CACHE_MINUTES = 30;

    /** First-row values treated as a header and skipped. */
    private const HEADER_WORDS = ['product', 'products', 'product name', 'name', 'item', 'items', 'description'];

    /**
     * @return ImportPreview
     *
     * @throws ValidationException
     */
    public function preview(UploadedFile $file): array
    {
        $names = $this->readFirstColumn($file);

        $existing = Product::query()->pluck('normalized_name')->flip();
        $seen = [];
        $new = $duplicates = $invalid = [];

        foreach ($names as $raw) {
            $display = ProductName::display($raw);
            if ($display === '') {
                continue;
            }
            if (mb_strlen($display) > ProductName::MAX_LENGTH) {
                $invalid[] = Str::limit($display, 60);

                continue;
            }

            $key = ProductName::normalize($display);
            if ($existing->has($key) || isset($seen[$key])) {
                $duplicates[] = $display;

                continue;
            }

            $seen[$key] = true;
            $new[] = $display;
        }

        $token = (string) Str::uuid();
        Cache::put(self::CACHE_PREFIX.$token, $new, now()->addMinutes(self::CACHE_MINUTES));

        return [
            'token' => $token,
            'new' => $new,
            'duplicates' => $duplicates,
            'invalid' => $invalid,
            'total' => count($names),
        ];
    }

    /**
     * Save the new products from a preview. Returns how many were created.
     *
     * @throws ValidationException
     */
    public function commit(string $token): int
    {
        /** @var list<string>|null $names */
        $names = Cache::pull(self::CACHE_PREFIX.$token);

        if ($names === null) {
            throw ValidationException::withMessages([
                'token' => 'This import preview has expired. Please upload the file again.',
            ]);
        }

        return DB::transaction(function () use ($names): int {
            $created = 0;
            foreach ($names as $name) {
                // Re-check: the list may have changed since the preview.
                if (Product::findByName($name) === null) {
                    Product::create(['name' => $name]);
                    $created++;
                }
            }

            return $created;
        });
    }

    /**
     * @return list<string>
     *
     * @throws ValidationException
     */
    private function readFirstColumn(UploadedFile $file): array
    {
        $reader = $this->readerFor($file);
        $names = [];

        try {
            $reader->open((string) $file->getRealPath());

            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $first = $this->firstCell($row->toArray());
                    if ($first === null) {
                        continue;
                    }
                    if ($names === [] && in_array(mb_strtolower(trim($first)), self::HEADER_WORDS, true)) {
                        continue;
                    }
                    $names[] = $first;

                    if (count($names) > self::MAX_ROWS) {
                        throw ValidationException::withMessages([
                            'file' => 'The file has more than '.self::MAX_ROWS.' rows. Please split it.',
                        ]);
                    }
                }
                break; // Only the first sheet.
            }
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable) {
            throw ValidationException::withMessages([
                'file' => 'We could not read this file. Save it as .xlsx or .csv and try again.',
            ]);
        } finally {
            $reader->close();
        }

        if ($names === []) {
            throw ValidationException::withMessages([
                'file' => 'The file is empty. Put one product name per row in the first column.',
            ]);
        }

        return $names;
    }

    private function readerFor(UploadedFile $file): CsvReader|XlsxReader
    {
        $extension = strtolower($file->getClientOriginalExtension());

        return $extension === 'xlsx' ? new XlsxReader : new CsvReader;
    }

    /**
     * Column A only — other columns (quantities, notes…) are ignored.
     *
     * @param  array<int, mixed>  $cells
     */
    private function firstCell(array $cells): ?string
    {
        $value = $cells[0] ?? null;

        return is_scalar($value) && trim((string) $value) !== '' ? (string) $value : null;
    }
}
