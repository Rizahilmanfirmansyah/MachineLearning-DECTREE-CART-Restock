<?php

namespace App\Livewire;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

class DatasetManager extends Component
{
    use WithPagination;

    public string $batchFilter = '';

    public string $labelFilter = '';

    public string $splitFilter = '';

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
    public function rows(): LengthAwarePaginator
    {
        return DB::table('training_datasets')
            ->select('id', 'category_label', 'weekly_sales_qty', 'remaining_stock', 'restock_label', 'split_role', 'batch_key')
            ->when($this->batchFilter !== '', fn ($query) => $query->where('batch_key', $this->batchFilter))
            ->when($this->labelFilter !== '', fn ($query) => $query->where('restock_label', $this->labelFilter))
            ->when($this->splitFilter !== '', fn ($query) => $query->where('split_role', $this->splitFilter))
            ->orderByDesc('id')
            ->paginate(10);
    }

    #[Computed]
    public function distribution(): array
    {
        $records = DB::table('training_datasets')
            ->selectRaw('restock_label, split_role, COUNT(*) as total')
            ->when($this->batchFilter !== '', fn ($query) => $query->where('batch_key', $this->batchFilter))
            ->groupBy('restock_label', 'split_role')
            ->orderBy('restock_label')
            ->orderBy('split_role')
            ->get();

        $result = [];
        foreach ($records as $record) {
            $result[$record->restock_label][$record->split_role] = (int) $record->total;
        }

        return $result;
    }

    public function changeSplit(int $rowId, string $splitUsage): void
    {
        if (! in_array($splitUsage, ['train', 'test'], true)) {
            $this->addError('splitFilter', 'split_usage must be train or test.');

            return;
        }

        DB::table('training_datasets')
            ->where('id', $rowId)
            ->update(['split_role' => $splitUsage, 'updated_at' => now()]);

        unset($this->rows, $this->distribution);
        session()->flash('status', 'split_usage updated.');
    }

    public function updatedBatchFilter(): void
    {
        $this->resetPage();
        unset($this->distribution, $this->rows);
    }

    public function updatedLabelFilter(): void
    {
        $this->resetPage();
        unset($this->rows);
    }

    public function updatedSplitFilter(): void
    {
        $this->resetPage();
        unset($this->rows);
    }

    public function render()
    {
        return view('livewire.dataset-manager');
    }
}
