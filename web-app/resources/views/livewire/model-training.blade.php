<div class="d-flex flex-column gap-4">
    <div class="card app-card">
        <div class="card-header">
            <h1 class="h4 fw-bold mb-0">Model training</h1>
        </div>
        <div class="card-body">
            <p class="text-secondary small">Training data dikirim ke CART ML service hanya lewat CartTrainingService.</p>
            <form wire:submit.prevent="trainFromBatch" class="row g-3 align-items-end">
                <div class="col-md-6 col-xl-3">
                    <label for="batchKey" class="form-label">batch_key</label>
                    <select id="batchKey" wire:model.live="batchKey" class="form-select">
                        <option value="">Pilih batch...</option>
                        @foreach ($this->batches as $batch)
                            <option value="{{ $batch }}">{{ $batch }}</option>
                        @endforeach
                    </select>
                    @error('batchKey') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <div class="col-md-6 col-xl-3">
                    <label for="modelVersion" class="form-label">model_version (opsional)</label>
                    <input id="modelVersion" wire:model="modelVersion" type="text" class="form-control">
                    @error('modelVersion') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <div class="col-md-6 col-xl-2">
                    <label for="maxDepth" class="form-label">max_depth</label>
                    <input id="maxDepth" wire:model="maxDepth" type="number" min="1" max="20" class="form-control">
                    @error('maxDepth') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <div class="col-md-6 col-xl-2">
                    <label for="minSamplesLeaf" class="form-label">min_samples_leaf</label>
                    <input id="minSamplesLeaf" wire:model="minSamplesLeaf" type="number" min="1" class="form-control">
                    @error('minSamplesLeaf') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <div class="col-md-8 col-xl-4">
                    <label for="notes" class="form-label">Notes</label>
                    <input id="notes" wire:model="notes" type="text" class="form-control">
                </div>
                <div class="col-md-4 col-xl-2">
                    <div class="form-check mb-2">
                        <input id="activate" wire:model="activate" type="checkbox" class="form-check-input">
                        <label for="activate" class="form-check-label">Aktifkan model</label>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Train from batch</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card app-card">
        <div class="card-header">Metrik model terpilih</div>
        <div class="card-body">
            @if ($this->selectedModel)
                <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                    <strong>{{ $this->selectedModel['model_version'] }}</strong>
                    @if ($this->selectedModel['is_active'])
                        <span class="badge bg-success">ACTIVE</span>
                    @else
                        <span class="badge bg-secondary">inactive</span>
                    @endif
                    <span class="text-secondary small">
                        batch: {{ $this->selectedModel['training_batch_key'] }} | trained: {{ $this->selectedModel['trained_at'] }}
                    </span>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-4">
                        <thead>
                            <tr><th>Accuracy</th><th>Precision</th><th>Recall</th><th>F1</th><th>Train</th><th>Test</th></tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>{{ $this->selectedModel['accuracy'] !== null ? number_format($this->selectedModel['accuracy'], 4) : '-' }}</td>
                                <td>{{ $this->selectedModel['precision_macro'] !== null ? number_format($this->selectedModel['precision_macro'], 4) : '-' }}</td>
                                <td>{{ $this->selectedModel['recall_macro'] !== null ? number_format($this->selectedModel['recall_macro'], 4) : '-' }}</td>
                                <td>{{ $this->selectedModel['f1_macro'] !== null ? number_format($this->selectedModel['f1_macro'], 4) : '-' }}</td>
                                <td>{{ $this->selectedModel['train_rows'] }}</td>
                                <td>{{ $this->selectedModel['test_rows'] }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <h2 class="h6 fw-semibold">Confusion matrix</h2>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Actual / Predicted</th>
                                @foreach ($this->confusionMatrix['labels'] as $label)
                                    <th>{{ $label }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($this->confusionMatrix['rows'] as $index => $row)
                                <tr>
                                    <td>{{ $this->confusionMatrix['labels'][$index] ?? $index }}</td>
                                    @foreach ($row as $value)
                                        <td>{{ $value }}</td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr><td colspan="{{ max(2, count($this->confusionMatrix['labels']) + 1) }}" class="text-center text-secondary py-3">Belum ada confusion matrix.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-secondary mb-0">Belum ada model. Latih batch terlebih dahulu.</p>
            @endif
        </div>
    </div>

    <div class="card app-card">
        <div class="card-header">Daftar model</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle mb-0">
                    <thead>
                        <tr><th>Version</th><th>Batch</th><th>Accuracy</th><th>F1</th><th>Trained</th><th>Status</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($this->models as $model)
                            <tr>
                                <td class="code-key">{{ $model['model_version'] }}</td>
                                <td class="code-key">{{ $model['training_batch_key'] }}</td>
                                <td>{{ $model['accuracy'] !== null ? number_format($model['accuracy'], 4) : '-' }}</td>
                                <td>{{ $model['f1_macro'] !== null ? number_format($model['f1_macro'], 4) : '-' }}</td>
                                <td>{{ $model['trained_at'] }}</td>
                                <td>
                                    <span class="badge {{ $model['is_active'] ? 'bg-success' : 'bg-secondary' }}">
                                        {{ $model['is_active'] ? 'active' : 'inactive' }}
                                    </span>
                                </td>
                                <td class="text-nowrap">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="selectModel({{ $model['id'] }})">Lihat</button>
                                    @unless ($model['is_active'])
                                        <button type="button" class="btn btn-sm btn-outline-primary" wire:click="activateModel({{ $model['id'] }})">Aktifkan</button>
                                    @endunless
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-secondary py-4">Belum ada model tersimpan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @error('selectedModelId') <div class="card-footer bg-white border-0"><span class="field-error">{{ $message }}</span></div> @enderror
    </div>
</div>
