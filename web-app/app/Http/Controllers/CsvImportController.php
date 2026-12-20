<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;

class CsvImportController extends Controller
{
    private const LABELS = ['restock_tinggi', 'stok_aman', 'kurangi_order'];

    private const MAX_ROWS = 5000;

    private const CHUNK_SIZE = 200;

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
            'batch_code' => ['nullable', 'string', 'max:100'],
            'split_usage' => ['nullable', 'in:train,test'],
            'restock_label' => ['nullable', 'in:'.implode(',', self::LABELS)],
        ]);

        $handle = fopen($validated['csv_file']->getRealPath(), 'r');
        if ($handle === false) {
            return back()->withErrors(['csv_file' => 'Unable to read uploaded CSV.'])->withInput();
        }

        $headers = fgetcsv($handle);
        fclose($handle);

        if (! is_array($headers)) {
            return back()->withErrors(['csv_file' => 'CSV header is missing.'])->withInput();
        }

        $headers = $this->normalizeHeaders($headers);
        $required = [
            'category_label',
            'weekly_sales_qty',
            'remaining_stock',
            'turnover_rate',
            'demand_trend_pct',
            'margin_pct',
            'restock_label',
            'split_role',
        ];

        if (empty($validated['batch_code']) && ! in_array('batch_key', $headers, true)) {
            $required[] = 'batch_key';
        }

        $missing = array_diff($required, $headers);
        if (! empty($missing)) {
            return back()->withErrors(['csv_file' => 'Missing CSV columns: '.implode(', ', $missing)])->withInput();
        }

        [$rows, $errors] = $this->parseRows(
            $validated['csv_file']->getRealPath(),
            $headers,
            $validated['batch_code'] ?? null,
            $validated['split_usage'] ?? null,
            $validated['restock_label'] ?? null,
        );

        if ($errors->isNotEmpty()) {
            return back()->withErrors($errors)->withInput();
        }

        DB::transaction(function () use ($rows) {
            foreach (array_chunk($rows, self::CHUNK_SIZE) as $chunk) {
                DB::table('training_datasets')->insert($chunk);
            }
        });

        return back()->with('status', sprintf('Imported %d rows into batch %s.', count($rows), $this->batchLabel($rows)));
    }

    private function parseRows(
        string $path,
        array $headers,
        ?string $requestedBatch,
        ?string $requestedSplit,
        ?string $requestedLabel,
    ): array {
        $handle = fopen($path, 'r');
        fgetcsv($handle);

        $rows = [];
        $errors = new MessageBag;
        $line = 1;

        while (($data = fgetcsv($handle)) !== false) {
            $line++;

            if (count($data) === 1 && trim((string) $data[0]) === '') {
                continue;
            }

            if (count($rows) >= self::MAX_ROWS) {
                $errors->add('csv_file', 'CSV exceeds the '.self::MAX_ROWS.' row limit.');
                break;
            }

            $data = array_pad(array_slice($data, 0, count($headers)), count($headers), null);
            $row = array_combine($headers, $data);

            if ($requestedSplit !== null) {
                $row['split_role'] = $requestedSplit;
            }
            if ($requestedLabel !== null) {
                $row['restock_label'] = $requestedLabel;
            }

            $validator = Validator::make($row, $this->rules(), [], $this->labels());
            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $message) {
                    $errors->add('row_'.$line, $message);
                }

                continue;
            }

            $batchCode = $this->sanitizeBatchCode($requestedBatch ?: ($row['batch_key'] ?? ''));
            if ($batchCode === '') {
                $errors->add('row_'.$line, 'batch_code is required.');

                continue;
            }

            $productId = null;
            if (! empty($row['sku'] ?? null)) {
                $sku = trim((string) $row['sku']);
                $productId = DB::table('products')->where('sku', $sku)->value('id');
                if ($productId === null) {
                    $errors->add('row_'.$line, 'SKU not found: '.$sku);

                    continue;
                }
            }

            $rows[] = [
                'product_id' => $productId,
                'category_label' => trim((string) $row['category_label']),
                'weekly_sales_qty' => (int) round((float) $row['weekly_sales_qty']),
                'remaining_stock' => (int) round((float) $row['remaining_stock']),
                'turnover_rate' => (float) $row['turnover_rate'],
                'demand_trend_pct' => (float) $row['demand_trend_pct'],
                'margin_pct' => (float) $row['margin_pct'],
                'restock_label' => $row['restock_label'],
                'split_role' => $row['split_role'],
                'batch_key' => $batchCode,
                'source_period_start' => ($row['source_period_start'] ?? null) ?: null,
                'source_period_end' => ($row['source_period_end'] ?? null) ?: null,
                'notes' => ($row['notes'] ?? null) ?: null,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        fclose($handle);

        return [$rows, $errors];
    }

    private function normalizeHeaders(array $headers): array
    {
        $aliases = [
            'split_usage' => 'split_role',
            'split' => 'split_role',
            'batch_code' => 'batch_key',
            'batch' => 'batch_key',
        ];

        return array_values(array_map(function ($header) use ($aliases) {
            $header = strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $header) ?? ''));
            $header = str_replace([' ', '-'], '_', $header);

            return $aliases[$header] ?? $header;
        }, $headers));
    }

    private function rules(): array
    {
        return [
            'category_label' => ['required', 'string', 'max:100'],
            'weekly_sales_qty' => ['required', 'numeric', 'min:0'],
            'remaining_stock' => ['required', 'numeric', 'min:0'],
            'turnover_rate' => ['required', 'numeric', 'min:0'],
            'demand_trend_pct' => ['required', 'numeric'],
            'margin_pct' => ['required', 'numeric'],
            'restock_label' => ['required', 'in:'.implode(',', self::LABELS)],
            'split_role' => ['required', 'in:train,test'],
            'batch_key' => ['nullable', 'string', 'max:100'],
            'sku' => ['nullable', 'string', 'max:100'],
            'source_period_start' => ['nullable', 'date'],
            'source_period_end' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    private function labels(): array
    {
        return [
            'restock_label.in' => 'restock_label must be restock_tinggi, stok_aman, or kurangi_order.',
            'split_role.in' => 'split_usage must be train or test.',
        ];
    }

    private function sanitizeBatchCode(string $value): string
    {
        $value = trim($value);

        return preg_replace('/[^A-Za-z0-9_.-]+/', '_', $value) ?? '';
    }

    private function batchLabel(array $rows): string
    {
        return (string) ($rows[0]['batch_key'] ?? '-');
    }
}
