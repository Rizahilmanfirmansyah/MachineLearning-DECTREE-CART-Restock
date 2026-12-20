<div class="d-flex flex-column gap-4">
    <div class="card app-card">
        <div class="card-header">
            <h1 class="h4 fw-bold mb-0">Training datasets</h1>
        </div>
        <div class="card-body">
            <form action="{{ route('datasets.import') }}" method="POST" enctype="multipart/form-data" class="row g-3 align-items-end">
                @csrf
                <div class="col-md-6 col-xl-3">
                    <label for="csv_file" class="form-label">CSV file</label>
                    <input id="csv_file" name="csv_file" type="file" class="form-control" accept=".csv,text/csv" required>
                </div>
                <div class="col-md-6 col-xl-3">
                    <label for="batch_code" class="form-label">batch_code</label>
                    <input id="batch_code" name="batch_code" type="text" class="form-control" value="{{ old('batch_code') }}" placeholder="batch_2">
                </div>
                <div class="col-md-6 col-xl-3">
                    <label for="split_usage" class="form-label">split_usage</label>
                    <select id="split_usage" name="split_usage" class="form-select">
                        <option value="">From CSV</option>
                        <option value="train" @selected(old('split_usage') === 'train')>train</option>
                        <option value="test" @selected(old('split_usage') === 'test')>test</option>
                    </select>
                </div>
                <div class="col-md-6 col-xl-3">
                    <label for="restock_label" class="form-label">restock_label</label>
                    <select id="restock_label" name="restock_label" class="form-select">
                        <option value="">From CSV</option>
                        @foreach (['restock_tinggi', 'stok_aman', 'kurangi_order'] as $label)
                            <option value="{{ $label }}" @selected(old('restock_label') === $label)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary">Import batch</button>
                </div>
            </form>
            <p class="text-secondary small mb-0 mt-3">
                Required CSV headers: category_label, weekly_sales_qty, remaining_stock, turnover_rate,
                demand_trend_pct, margin_pct, restock_label. Optional: split_usage, batch_code, sku.
            </p>
        </div>
    </div>

    <div class="card app-card">
        <div class="card-header">Filter</div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label for="batchFilter" class="form-label">batch_key</label>
                    <select id="batchFilter" wire:model.live="batchFilter" class="form-select">
                        <option value="">All batches</option>
                        @foreach ($this->batches as $batch)
                            <option value="{{ $batch }}">{{ $batch }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="labelFilter" class="form-label">restock_label</label>
                    <select id="labelFilter" wire:model.live="labelFilter" class="form-select">
                        <option value="">All labels</option>
                        @foreach (['restock_tinggi', 'stok_aman', 'kurangi_order'] as $label)
                            <option value="{{ $label }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="splitFilter" class="form-label">split_usage</label>
                    <select id="splitFilter" wire:model.live="splitFilter" class="form-select">
                        <option value="">All splits</option>
                        <option value="train">train</option>
                        <option value="test">test</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card app-card h-100">
                <div class="card-header">Class distribution</div>
                <div class="card-body p-0">
                    <table class="table table-striped align-middle mb-0">
                        <thead><tr><th>Label</th><th>train</th><th>test</th></tr></thead>
                        <tbody>
                            @foreach (['restock_tinggi', 'stok_aman', 'kurangi_order'] as $label)
                                <tr>
                                    <td>{{ $label }}</td>
                                    <td>{{ $this->distribution[$label]['train'] ?? 0 }}</td>
                                    <td>{{ $this->distribution[$label]['test'] ?? 0 }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card app-card h-100">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <span class="fw-semibold">Label ringkas</span>
                    <span class="text-secondary small">train + test</span>
                </div>
                <div class="card-body">
                    <div class="d-flex flex-wrap gap-2">
                        @foreach (['restock_tinggi' => 'bg-primary', 'stok_aman' => 'bg-success', 'kurangi_order' => 'bg-warning text-dark'] as $label => $class)
                            <span class="badge {{ $class }}">
                                {{ $label }}: {{ ($this->distribution[$label]['train'] ?? 0) + ($this->distribution[$label]['test'] ?? 0) }}
                            </span>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card app-card">
        <div class="card-header">Rows</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Batch</th>
                            <th>Category</th>
                            <th>Weekly qty</th>
                            <th>Remaining</th>
                            <th>Label</th>
                            <th>split_usage</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->rows as $row)
                            @php
                                $nextSplit = $row->split_role === 'train' ? 'test' : 'train';
                            @endphp
                            <tr>
                                <td class="code-key">{{ $row->id }}</td>
                                <td class="code-key">{{ $row->batch_key }}</td>
                                <td>{{ $row->category_label }}</td>
                                <td>{{ $row->weekly_sales_qty }}</td>
                                <td>{{ $row->remaining_stock }}</td>
                                <td><span class="badge text-bg-light">{{ $row->restock_label }}</span></td>
                                <td><span class="badge {{ $row->split_role === 'train' ? 'bg-primary' : 'bg-info text-dark' }}">{{ $row->split_role }}</span></td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="changeSplit({{ $row->id }}, '{{ $nextSplit }}')">
                                        Move to {{ $nextSplit }}
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-secondary py-4">No rows found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer bg-white border-0">
            {{ $this->rows->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>
