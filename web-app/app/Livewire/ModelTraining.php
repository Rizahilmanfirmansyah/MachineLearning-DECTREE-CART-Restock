<?php

namespace App\Livewire;

use App\Models\DecisionModel;
use App\Services\Cart\CartTrainingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Throwable;

class ModelTraining extends Component
{
    private const LABELS = ['restock_tinggi', 'stok_aman', 'kurangi_order'];

    public string $batchKey = '';

    public string $modelVersion = '';

    public string $maxDepth = '';

    public string $minSamplesLeaf = '1';

    public string $notes = '';

    public bool $activate = true;

    public int $selectedModelId = 0;

    public function mount(): void
    {
        $this->batchKey = (string) (DB::table('training_datasets')->whereNotNull('batch_key')->orderByDesc('batch_key')->value('batch_key') ?? '');
        $this->selectedModelId = (int) (DecisionModel::query()->where('is_active', true)->latest('trained_at')->value('id') ?? 0);
    }

    #[Computed]
    public function batches(): array
    {
        return DB::table('training_datasets')
            ->whereNotNull('batch_key')
            ->distinct()
            ->orderByDesc('batch_key')
            ->pluck('batch_key')
            ->all();
    }

    #[Computed]
    public function models(): array
    {
        return DecisionModel::query()
            ->select('id', 'model_version', 'training_batch_key', 'accuracy', 'precision_macro', 'recall_macro', 'f1_macro', 'train_rows', 'test_rows', 'is_active', 'trained_at')
            ->orderByDesc('trained_at')
            ->limit(25)
            ->get()
            ->map(fn (DecisionModel $model): array => [
                'id' => (int) $model->id,
                'model_version' => $model->model_version,
                'training_batch_key' => $model->training_batch_key,
                'accuracy' => $model->accuracy === null ? null : (float) $model->accuracy,
                'precision_macro' => $model->precision_macro === null ? null : (float) $model->precision_macro,
                'recall_macro' => $model->recall_macro === null ? null : (float) $model->recall_macro,
                'f1_macro' => $model->f1_macro === null ? null : (float) $model->f1_macro,
                'train_rows' => (int) $model->train_rows,
                'test_rows' => (int) $model->test_rows,
                'is_active' => (bool) $model->is_active,
                'trained_at' => $model->trained_at?->format('Y-m-d H:i'),
            ])
            ->all();
    }

    #[Computed]
    public function selectedModel(): ?array
    {
        if ($this->selectedModelId <= 0) {
            return null;
        }

        $model = DecisionModel::query()->find($this->selectedModelId);
        if (! $model) {
            return null;
        }

        return [
            'id' => (int) $model->id,
            'model_version' => $model->model_version,
            'training_batch_key' => $model->training_batch_key,
            'algorithm' => $model->algorithm,
            'criterion' => $model->criterion,
            'max_depth' => $model->max_depth,
            'min_samples_leaf' => $model->min_samples_leaf,
            'accuracy' => $model->accuracy === null ? null : (float) $model->accuracy,
            'precision_macro' => $model->precision_macro === null ? null : (float) $model->precision_macro,
            'recall_macro' => $model->recall_macro === null ? null : (float) $model->recall_macro,
            'f1_macro' => $model->f1_macro === null ? null : (float) $model->f1_macro,
            'train_rows' => (int) $model->train_rows,
            'test_rows' => (int) $model->test_rows,
            'is_active' => (bool) $model->is_active,
            'trained_at' => $model->trained_at?->format('Y-m-d H:i'),
            'notes' => $model->notes,
            'confusion_matrix_json' => is_array($model->confusion_matrix_json) ? $model->confusion_matrix_json : [],
            'class_distribution_json' => is_array($model->class_distribution_json) ? $model->class_distribution_json : [],
        ];
    }

    #[Computed]
    public function confusionMatrix(): array
    {
        $model = $this->selectedModel;
        if (! $model) {
            return ['labels' => [], 'rows' => []];
        }

        $matrix = array_values(array_filter(
            $model['confusion_matrix_json'],
            fn ($row) => is_array($row),
        ));
        $labels = array_keys($model['class_distribution_json']);

        if (count($labels) !== count($matrix)) {
            $labels = array_slice(self::LABELS, 0, count($matrix));
        }

        return ['labels' => $labels, 'rows' => $matrix];
    }

    public function trainFromBatch(CartTrainingService $service): void
    {
        $this->validate([
            'batchKey' => ['required', 'string', 'max:100'],
            'modelVersion' => ['nullable', 'string', 'max:100'],
            'maxDepth' => ['nullable', 'integer', 'min:1', 'max:20'],
            'minSamplesLeaf' => ['required', 'integer', 'min:1', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $options = [
            'activate' => $this->activate,
            'min_samples_leaf' => (int) $this->minSamplesLeaf,
            'notes' => $this->notes ?: null,
        ];

        if ($this->modelVersion !== '') {
            $options['model_version'] = $this->modelVersion;
        }
        if ($this->maxDepth !== '') {
            $options['max_depth'] = (int) $this->maxDepth;
        }

        try {
            $model = $service->trainFromBatch($this->batchKey, $options);
            $this->selectedModelId = (int) $model->id;
            $this->modelVersion = '';
            $this->notes = '';
            unset($this->models, $this->selectedModel, $this->confusionMatrix);
            session()->flash('status', 'Model '.$model->model_version.' trained and saved.');
        } catch (Throwable $exception) {
            session()->flash('error', 'Training failed: '.$exception->getMessage());
        }
    }

    public function activateModel(int $id): void
    {
        if (! DecisionModel::query()->where('id', $id)->exists()) {
            $this->addError('selectedModelId', 'Model not found.');

            return;
        }

        DB::transaction(function () use ($id) {
            DB::table('decision_models')->where('is_active', true)->update(['is_active' => false, 'updated_at' => now()]);
            DB::table('decision_models')->where('id', $id)->update(['is_active' => true, 'updated_at' => now()]);
        });

        $this->selectedModelId = $id;
        unset($this->models, $this->selectedModel);
        session()->flash('status', 'Model activated.');
    }

    public function selectModel(int $id): void
    {
        $this->selectedModelId = $id;
        unset($this->selectedModel, $this->confusionMatrix);
    }

    public function updatedBatchKey(): void
    {
        if ($this->modelVersion === '' && $this->batchKey !== '') {
            $this->modelVersion = Str::limit('cart_'.Str::slug($this->batchKey, '_').'_'.now()->format('Ymd_His'), 100, '');
        }
    }

    public function render()
    {
        return view('livewire.model-training');
    }
}
