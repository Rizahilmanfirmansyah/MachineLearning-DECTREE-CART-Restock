<div class="d-flex flex-column gap-4">
    <div class="card app-card">
        <div class="card-header">
            <h1 class="h4 fw-bold mb-0">Decision tree inspector</h1>
        </div>
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-6 col-xl-4">
                    <label for="selectedModelId" class="form-label">Model</label>
                    <select id="selectedModelId" wire:model.live="selectedModelId" class="form-select">
                        <option value="0">Pilih model...</option>
                        @foreach ($this->modelOptions as $model)
                            <option value="{{ $model['id'] }}">{{ $model['model_version'] }}</option>
                        @endforeach
                    </select>
                </div>
                @if ($this->selectedModel)
                    <div class="col-md-6 col-xl-8 d-flex flex-wrap align-items-center gap-2">
                        <strong>{{ $this->selectedModel['model_version'] }}</strong>
                        @if ($this->selectedModel['is_active'])
                            <span class="badge bg-success">ACTIVE</span>
                        @else
                            <span class="badge bg-secondary">inactive</span>
                        @endif
                    </div>
                @endif
            </div>

            <h2 class="h6 fw-semibold mt-4">Legenda fitur</h2>
            <div class="table-responsive">
                <table class="table table-sm table-striped align-middle mb-0">
                    <thead><tr><th>Key</th><th>Label</th></tr></thead>
                    <tbody>
                        @foreach ($this->featureLabels as $key => $label)
                            <tr><td class="code-key">{{ $key }}</td><td>{{ $label }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card app-card">
        <div class="card-header">Struktur node biner</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle mb-0">
                    <thead>
                        <tr><th>Node</th><th>Parent</th><th>Depth</th><th>Kondisi / Prediksi</th><th>Children</th><th>Samples</th><th>Gini</th><th>Distribusi</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($this->nodes as $node)
                            <tr>
                                <td class="text-nowrap code-key">{{ str_repeat('— ', $node['depth']) }}#{{ $node['node_key'] }}</td>
                                <td>{{ $node['parent_node_key'] ?? '-' }}</td>
                                <td>{{ $node['depth'] }}</td>
                                <td class="text-break"><span class="badge text-bg-light fw-normal">{{ $node['description'] }}</span></td>
                                <td>{{ $node['children'] === [] ? '-' : implode(', ', $node['children']) }}</td>
                                <td>{{ $node['samples'] }}</td>
                                <td>{{ $node['gini'] !== null ? number_format($node['gini'], 6) : '-' }}</td>
                                <td class="small">{{ $node['distribution'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-secondary py-4">Belum ada node untuk model ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card app-card">
        <div class="card-header">Aturan IF-THEN</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle mb-0">
                    <thead><tr><th>#</th><th>IF</th><th>THEN</th><th>Confidence</th><th>Support</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse ($this->rules as $rule)
                            <tr>
                                <td>{{ $rule['rule_order'] }}</td>
                                <td class="text-break"><span class="badge text-bg-light fw-normal">{{ $rule['conditions_text'] }}</span></td>
                                <td><span class="badge bg-primary">{{ $rule['predicted_label'] }}</span></td>
                                <td>{{ $rule['confidence'] !== null ? number_format($rule['confidence'], 4) : '-' }}</td>
                                <td>{{ $rule['support_count'] }}</td>
                                <td>
                                    <span class="badge {{ $rule['is_active'] ? 'bg-success' : 'bg-secondary' }}">
                                        {{ $rule['is_active'] ? 'active' : 'inactive' }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-secondary py-4">Belum ada aturan untuk model ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
