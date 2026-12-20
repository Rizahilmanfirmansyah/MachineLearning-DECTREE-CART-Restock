<div class="d-flex flex-column gap-4">
    <div class="card app-card">
        <div class="card-header">
            <h1 class="h4 fw-bold mb-0">Restock predictor</h1>
        </div>
        <div class="card-body">
            <p class="text-secondary small">Simulasi override fitur tetap melewati CartPredictionService; fallback tree lokal dipakai bila ML gagal.</p>
            <form wire:submit.prevent="predict" class="row g-3 align-items-end">
                <div class="col-md-6 col-xl-3">
                    <label for="productId" class="form-label">Product</label>
                    <select id="productId" wire:model.live="productId" class="form-select">
                        <option value="">Pilih product...</option>
                        @foreach ($this->productOptions as $product)
                            <option value="{{ $product['id'] }}">{{ $product['label'] }}</option>
                        @endforeach
                    </select>
                    @error('productId') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <div class="col-md-6 col-xl-3">
                    <label for="modelVersion" class="form-label">model_version</label>
                    <select id="modelVersion" wire:model="modelVersion" class="form-select">
                        <option value="">Pilih model...</option>
                        @foreach ($this->modelOptions as $model)
                            <option value="{{ $model['model_version'] }}">{{ $model['model_version'] }}</option>
                        @endforeach
                    </select>
                    @error('modelVersion') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <div class="col-md-6 col-xl-3">
                    <label for="overrideCategoryLabel" class="form-label">category_label</label>
                    <input id="overrideCategoryLabel" wire:model="overrideCategoryLabel" type="text" class="form-control">
                </div>
                <div class="col-md-6 col-xl-3">
                    <label for="overrideWeeklySalesQty" class="form-label">weekly_sales_qty</label>
                    <input id="overrideWeeklySalesQty" wire:model="overrideWeeklySalesQty" type="number" step="0.0001" min="0" class="form-control">
                    @error('overrideWeeklySalesQty') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <div class="col-md-6 col-xl-3">
                    <label for="overrideRemainingStock" class="form-label">remaining_stock</label>
                    <input id="overrideRemainingStock" wire:model="overrideRemainingStock" type="number" step="1" min="0" class="form-control">
                    @error('overrideRemainingStock') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <div class="col-md-6 col-xl-3">
                    <label for="overrideTurnoverRate" class="form-label">turnover_rate</label>
                    <input id="overrideTurnoverRate" wire:model="overrideTurnoverRate" type="number" step="0.000001" min="0" class="form-control">
                    @error('overrideTurnoverRate') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <div class="col-md-6 col-xl-3">
                    <label for="overrideDemandTrendPct" class="form-label">demand_trend_pct</label>
                    <input id="overrideDemandTrendPct" wire:model="overrideDemandTrendPct" type="number" step="0.01" class="form-control">
                    @error('overrideDemandTrendPct') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <div class="col-md-6 col-xl-3">
                    <label for="overrideMarginPct" class="form-label">margin_pct</label>
                    <input id="overrideMarginPct" wire:model="overrideMarginPct" type="number" step="0.01" class="form-control">
                    @error('overrideMarginPct') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <div class="col-12 d-flex gap-2">
                    <button type="button" class="btn btn-outline-secondary" wire:click="loadFeatureSnapshot">Pakai snapshot produk</button>
                    <button type="submit" class="btn btn-primary">Predict</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card app-card">
        <div class="card-header">Hasil prediksi terakhir</div>
        <div class="card-body">
            @if ($this->lastPrediction)
                <div class="row g-4">
                    <div class="col-lg-7">
                        <table class="table table-sm align-middle mb-0">
                            <tbody>
                                <tr><th style="width: 45%;">Label</th><td><span class="badge bg-primary">{{ $this->lastPrediction['predicted_label'] }}</span></td></tr>
                                <tr><th>matched_rule_id</th><td>{{ $this->lastPrediction['matched_rule_id'] ?? '-' }}</td></tr>
                                <tr><th>confidence</th><td>{{ $this->lastPrediction['confidence'] !== null ? number_format($this->lastPrediction['confidence'], 6) : '-' }}</td></tr>
                                <tr><th>recommended_qty</th><td>{{ $this->lastPrediction['recommended_qty'] ?? '-' }}</td></tr>
                                <tr><th>source</th><td><span class="badge text-bg-light">{{ $this->lastPrediction['source'] }}</span></td></tr>
                                <tr><th>predicted_at</th><td>{{ $this->lastPrediction['predicted_at'] }}</td></tr>
                                <tr><th>Status audit</th><td>{{ $this->lastPrediction['audit']['status'] ?? 'menunggu' }}</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="col-lg-5">
                        <form wire:submit.prevent="saveLastAudit" class="row g-3 align-items-end">
                            <div class="col-sm-8">
                                <label for="auditStatus" class="form-label">Update status audit</label>
                                <select id="auditStatus" wire:model="auditStatus" class="form-select">
                                    @foreach (['menunggu', 'disetujui', 'ditolak'] as $status)
                                        <option value="{{ $status }}">{{ $status }}</option>
                                    @endforeach
                                </select>
                                @error('auditStatus') <span class="field-error">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-sm-4">
                                <button type="submit" class="btn btn-primary w-100">Simpan audit</button>
                            </div>
                        </form>
                    </div>
                </div>
            @else
                <p class="text-secondary mb-0">Belum ada prediksi pada sesi ini.</p>
            @endif
        </div>
    </div>

    <div class="card app-card">
        <div class="card-header">Audit prediksi terbaru</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle mb-0">
                    <thead><tr><th>ID</th><th>SKU</th><th>Model</th><th>Label</th><th>Confidence</th><th>Qty</th><th>Source</th><th>Audit</th><th>Action</th></tr></thead>
                    <tbody>
                        @forelse ($this->auditRows as $row)
                            <tr>
                                <td class="code-key">{{ $row['id'] }}</td>
                                <td class="code-key">{{ $row['sku'] }}</td>
                                <td class="code-key">{{ $row['model_version'] }}</td>
                                <td><span class="badge bg-primary">{{ $row['predicted_label'] }}</span></td>
                                <td>{{ $row['confidence'] !== null ? number_format($row['confidence'], 4) : '-' }}</td>
                                <td>{{ $row['recommended_qty'] ?? '-' }}</td>
                                <td><span class="badge text-bg-light">{{ $row['source'] }}</span></td>
                                <td>{{ $row['audit']['status'] ?? 'menunggu' }}</td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-outline-success" wire:click="updateAudit({{ $row['id'] }}, 'disetujui')">Setujui</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center text-secondary py-4">Belum ada prediksi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
