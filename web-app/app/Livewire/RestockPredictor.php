<?php

namespace App\Livewire;

use App\Models\DecisionModel;
use App\Models\Product;
use App\Services\Cart\CartPredictionService;
use App\Services\Cart\ProductFeatureService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Throwable;

class RestockPredictor extends Component
{
    private const AUDIT_STATUSES = ['menunggu', 'disetujui', 'ditolak'];

    public string $productId = '';

    public string $modelVersion = '';

    public string $overrideCategoryLabel = '';

    public string $overrideWeeklySalesQty = '0';

    public string $overrideRemainingStock = '0';

    public string $overrideTurnoverRate = '0';

    public string $overrideDemandTrendPct = '0';

    public string $overrideMarginPct = '0';

    public string $auditStatus = 'menunggu';

    public ?int $lastPredictionId = null;

    public function mount(): void
    {
        $this->productId = (string) (DB::table('products')->where('is_active', true)->orderBy('name')->value('id')
            ?? DB::table('products')->orderBy('name')->value('id')
            ?? '');
        $this->modelVersion = (string) (DecisionModel::query()->where('is_active', true)->latest('trained_at')->value('model_version') ?? '');
        $this->loadFeatureSnapshot();
    }

    #[Computed]
    public function productOptions(): array
    {
        return DB::table('products')
            ->select('id', 'sku', 'name')
            ->orderBy('name')
            ->get()
            ->map(fn($product): array => [
                'id' => (int) $product->id,
                'label' => $product->sku . ' - ' . $product->name,
            ])
            ->all();
    }

    #[Computed]
    public function modelOptions(): array
    {
        return DecisionModel::query()
            ->select('id', 'model_version', 'is_active')
            ->orderByDesc('trained_at')
            ->limit(25)
            ->get()
            ->map(fn(DecisionModel $model): array => [
                'model_version' => $model->model_version,
                'label' => $model->model_version . ($model->is_active ? ' (active)' : ''),
            ])
            ->all();
    }

    #[Computed]
    public function lastPrediction(): ?array
    {
        if ($this->lastPredictionId === null) {
            return null;
        }

        $row = DB::table('restock_predictions')->where('id', $this->lastPredictionId)->first();
        if (!$row) {
            return null;
        }

        return [
            'id' => (int) $row->id,
            'predicted_label' => $this->labelLabel((string) $row->predicted_label),
            'confidence' => $row->confidence === null ? null : (float) $row->confidence,
            'matched_rule_id' => $row->matched_rule_id === null ? null : (int) $row->matched_rule_id,
            'recommended_qty' => $row->recommended_qty === null ? null : (int) $row->recommended_qty,
            'source' => $row->source,
            'features' => $this->decodeJson($row->features_snapshot_json),
            'audit' => $this->decodeAudit($row->notes),
            'predicted_at' => Carbon::parse($row->predicted_at)->format('Y-m-d H:i'),
        ];
    }

    #[Computed]
    public function auditRows(): array
    {
        return DB::table('restock_predictions as rp')
            ->leftJoin('products as p', 'p.id', '=', 'rp.product_id')
            ->leftJoin('decision_models as dm', 'dm.id', '=', 'rp.decision_model_id')
            ->select('rp.id', 'rp.predicted_label', 'rp.confidence', 'rp.recommended_qty', 'rp.source', 'rp.notes', 'rp.predicted_at', 'p.sku', 'dm.model_version')
            ->orderByDesc('rp.predicted_at')
            ->limit(15)
            ->get()
            ->map(fn($row): array => [
                'id' => (int) $row->id,
                'sku' => $row->sku ?? '-',
                'model_version' => $row->model_version ?? '-',
                'predicted_label' => $this->labelLabel((string) $row->predicted_label),
                'confidence' => $row->confidence === null ? null : (float) $row->confidence,
                'recommended_qty' => $row->recommended_qty === null ? null : (int) $row->recommended_qty,
                'source' => $row->source,
                'audit' => $this->decodeAudit($row->notes),
            ])
            ->all();
    }

    public function loadFeatureSnapshot(): void
    {
        if ($this->productId === '') {
            return;
        }

        $product = Product::query()
            ->select('id', 'category_id', 'cost_price', 'selling_price')
            ->find((int) $this->productId);
        if (!$product) {
            return;
        }

        $snapshot = app(ProductFeatureService::class)->snapshot($product);
        $this->overrideCategoryLabel = (string) ($snapshot['category_label'] ?? '');
        $this->overrideWeeklySalesQty = (string) ($snapshot['weekly_sales_qty'] ?? 0);
        $this->overrideRemainingStock = (string) ($snapshot['remaining_stock'] ?? 0);
        $this->overrideTurnoverRate = (string) ($snapshot['turnover_rate'] ?? 0);
        $this->overrideDemandTrendPct = (string) ($snapshot['demand_trend_pct'] ?? 0);
        $this->overrideMarginPct = (string) ($snapshot['margin_pct'] ?? 0);
    }

    public function predict(CartPredictionService $service): void
    {
        foreach ([
            'overrideWeeklySalesQty',
            'overrideRemainingStock',
            'overrideTurnoverRate',
            'overrideDemandTrendPct',
            'overrideMarginPct',
        ] as $field) {
            $this->{$field} = str_replace(',', '.', trim($this->{$field}));
        }

        $this->validate([
            'productId' => ['required', 'exists:products,id'],
            'modelVersion' => ['required', 'string', 'max:100'],
            'overrideCategoryLabel' => ['nullable', 'string', 'max:100'],
            'overrideWeeklySalesQty' => ['required', 'numeric', 'min:0'],
            'overrideRemainingStock' => ['required', 'numeric', 'min:0'],
            'overrideTurnoverRate' => ['required', 'numeric', 'min:0'],
            'overrideDemandTrendPct' => ['required', 'numeric'],
            'overrideMarginPct' => ['required', 'numeric'],
        ]);

        $product = Product::query()
            ->select('id', 'category_id', 'cost_price', 'selling_price')
            ->find((int) $this->productId);
        $model = DecisionModel::query()->where('model_version', $this->modelVersion)->first();

        $cleanModelVersion = trim((string) preg_replace('/\s*\(active\)$/i', '', $this->modelVersion));
        $model = DecisionModel::query()->where('model_version', $cleanModelVersion)->first();

        if (!$product || !$model) {
            $this->addError('modelVersion', 'Product or model version not found.');

            return;
        }

        $overrides = [
            'category_label' => $this->overrideCategoryLabel,
            'weekly_sales_qty' => $this->overrideWeeklySalesQty,
            'remaining_stock' => $this->overrideRemainingStock,
            'turnover_rate' => $this->overrideTurnoverRate,
            'demand_trend_pct' => $this->overrideDemandTrendPct,
            'margin_pct' => $this->overrideMarginPct,
        ];

        try {
            $prediction = $service->predictForProduct($product, $model, (string) Str::uuid(), $overrides);
            $this->lastPredictionId = (int) $prediction->id;
            $this->auditStatus = 'menunggu';
            unset($this->lastPrediction, $this->auditRows);
            session()->flash('status', 'Prediksi tersimpan dengan source ' . $prediction->source . '.');
        } catch (Throwable $exception) {
            session()->flash('error', 'Prediksi gagal: ' . $exception->getMessage());
        }
    }

    public function updateAudit(int $id, string $status): void
    {
        if (!in_array($status, self::AUDIT_STATUSES, true)) {
            $this->addError('auditStatus', 'Status audit tidak valid.');

            return;
        }

        $row = DB::table('restock_predictions')->where('id', $id)->first('notes');
        if (!$row) {
            $this->addError('auditStatus', 'Prediksi tidak ditemukan.');

            return;
        }

        $audit = $this->decodeAudit($row->notes);
        $audit['status'] = $status;
        $audit['updated_at'] = now()->toIso8601String();

        DB::table('restock_predictions')->where('id', $id)->update([
            'notes' => json_encode($audit, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'updated_at' => now(),
        ]);

        $this->auditStatus = $status;
        unset($this->lastPrediction, $this->auditRows);
        session()->flash('status', 'Status audit diperbarui menjadi ' . $status . '.');
    }

    public function saveLastAudit(): void
    {
        if ($this->lastPredictionId === null) {
            $this->addError('auditStatus', 'Prediksi tidak ditemukan.');

            return;
        }

        $this->updateAudit($this->lastPredictionId, $this->auditStatus);
    }

    public function updatedProductId(): void
    {
        $this->loadFeatureSnapshot();
    }

    public function render()
    {
        return view('livewire.restock-predictor');
    }

    private function decodeAudit(?string $notes): array
    {
        if ($notes && str_starts_with($notes, '{')) {
            $decoded = json_decode($notes, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return ['status' => 'menunggu', 'note' => $notes];
    }

    private function decodeJson(mixed $raw): array
    {
        if (is_array($raw)) {
            return $raw;
        }

        if (!is_string($raw) || $raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    private function labelLabel(string $label): string
    {
        return ucwords(str_replace('_', ' ', $label));
    }
}
