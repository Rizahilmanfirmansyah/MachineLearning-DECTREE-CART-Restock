<div class="d-flex flex-column gap-4">
    <div class="card app-card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h1 class="h4 fw-bold mb-1">Products</h1>
                <p class="text-secondary small mb-0">Derived features dihitung dari transaksi stok untuk baris dataset.</p>
            </div>
            <div class="flex-grow-1" style="max-width: 320px;">
                <input wire:model.live="search" type="search" class="form-control" placeholder="Cari SKU atau nama produk">
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xl-4">
            <form class="card app-card h-100" wire:submit.prevent="saveCategory">
                <div class="card-header">{{ $editingCategoryId ? 'Edit category' : 'New category' }}</div>
                <div class="card-body vstack gap-3">
                    <div>
                        <label for="categoryName" class="form-label">Name</label>
                        <input id="categoryName" wire:model="categoryName" type="text" class="form-control">
                        @error('categoryName') <span class="field-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label for="categorySlug" class="form-label">Slug</label>
                        <input id="categorySlug" wire:model="categorySlug" type="text" class="form-control">
                        @error('categorySlug') <span class="field-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="d-flex gap-2 mt-auto">
                        <button type="submit" class="btn btn-primary">Save category</button>
                        @if ($editingCategoryId)
                            <button type="button" class="btn btn-outline-secondary" wire:click="resetCategoryForm">Cancel</button>
                        @endif
                    </div>
                </div>
            </form>
        </div>

        <div class="col-xl-4">
            <form class="card app-card h-100" wire:submit.prevent="saveProduct">
                <div class="card-header">{{ $editingProductId ? 'Edit product' : 'New product' }}</div>
                <div class="card-body vstack gap-3">
                    <div>
                        <label for="productCategoryId" class="form-label">Category</label>
                        <select id="productCategoryId" wire:model="productCategoryId" class="form-select">
                            <option value="">Select...</option>
                            @foreach ($this->categories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                        @error('productCategoryId') <span class="field-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label for="productSku" class="form-label">SKU</label>
                            <input id="productSku" wire:model="productSku" type="text" class="form-control">
                            @error('productSku') <span class="field-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="col-sm-6">
                            <label for="productName" class="form-label">Name</label>
                            <input id="productName" wire:model="productName" type="text" class="form-control">
                            @error('productName') <span class="field-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="col-sm-6">
                            <label for="productUnit" class="form-label">Unit</label>
                            <input id="productUnit" wire:model="productUnit" type="text" class="form-control">
                        </div>
                        <div class="col-sm-6">
                            <label for="productMinStock" class="form-label">Min stock</label>
                            <input id="productMinStock" wire:model="productMinStock" type="number" step="1" class="form-control">
                        </div>
                        <div class="col-sm-6">
                            <label for="productCostPrice" class="form-label">Cost</label>
                            <input id="productCostPrice" wire:model="productCostPrice" type="number" step="0.01" class="form-control">
                            @error('productCostPrice') <span class="field-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="col-sm-6">
                            <label for="productSellingPrice" class="form-label">Selling price</label>
                            <input id="productSellingPrice" wire:model="productSellingPrice" type="number" step="0.01" class="form-control">
                            @error('productSellingPrice') <span class="field-error">{{ $message }}</span> @enderror
                        </div>
                    </div>
                    <div class="form-check">
                        <input id="productActive" wire:model="productActive" type="checkbox" class="form-check-input">
                        <label for="productActive" class="form-check-label">Active</label>
                    </div>
                    <div class="d-flex gap-2 mt-auto">
                        <button type="submit" class="btn btn-primary">Save product</button>
                        @if ($editingProductId)
                            <button type="button" class="btn btn-outline-secondary" wire:click="resetProductForm">Cancel</button>
                        @endif
                    </div>
                </div>
            </form>
        </div>

        <div class="col-xl-4">
            <form class="card app-card h-100" wire:submit.prevent="recordStock">
                <div class="card-header">Record stock transaction</div>
                <div class="card-body vstack gap-3">
                    <div>
                        <label for="stockProductId" class="form-label">Product</label>
                        <select id="stockProductId" wire:model="stockProductId" class="form-select">
                            <option value="">Select...</option>
                            @foreach ($this->productOptions as $product)
                                <option value="{{ $product['id'] }}">{{ $product['label'] }}</option>
                            @endforeach
                        </select>
                        @error('stockProductId') <span class="field-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label for="stockType" class="form-label">Type</label>
                            <select id="stockType" wire:model="stockType" class="form-select">
                                <option value="in">In</option>
                                <option value="out">Out</option>
                                <option value="adjustment">Adjustment</option>
                            </select>
                        </div>
                        <div class="col-sm-6">
                            <label for="stockQuantity" class="form-label">Quantity</label>
                            <input id="stockQuantity" wire:model="stockQuantity" type="number" step="1" class="form-control">
                        </div>
                        <div class="col-sm-6">
                            <label for="stockDate" class="form-label">Date</label>
                            <input id="stockDate" wire:model="stockDate" type="date" class="form-control">
                        </div>
                        <div class="col-sm-6">
                            <label for="stockReference" class="form-label">Reference</label>
                            <input id="stockReference" wire:model="stockReference" type="text" class="form-control">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary mt-auto">Record stock</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card app-card">
        <div class="card-header">Product list</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>SKU</th>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Min</th>
                            <th>Weekly qty</th>
                            <th>Remaining</th>
                            <th>Turnover</th>
                            <th>Trend</th>
                            <th>Margin</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->products as $product)
                            @php
                                $features = $this->featuresFor($product->id);
                            @endphp
                            <tr>
                                <td class="code-key">{{ $product->sku }}</td>
                                <td>{{ $product->name }}</td>
                                <td><span class="badge text-bg-light">{{ $product->category?->name }}</span></td>
                                <td>{{ number_format((float) $product->selling_price, 2) }}</td>
                                <td>{{ $product->min_stock }}</td>
                                <td>{{ $features['weekly_sales_qty'] }}</td>
                                <td>{{ $features['remaining_stock'] }}</td>
                                <td>{{ number_format($features['turnover_rate'], 4) }}</td>
                                <td>{{ number_format($features['demand_trend_pct'], 2) }}%</td>
                                <td>{{ number_format($features['margin_pct'], 2) }}%</td>
                                <td class="text-nowrap">
                                    <button type="button" class="btn btn-sm btn-outline-primary" wire:click="editProduct({{ $product->id }})">Edit</button>
                                    <button type="button" class="btn btn-sm btn-outline-danger" wire:click="deleteProduct({{ $product->id }})">Delete</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="11" class="text-center text-secondary py-4">No products found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer bg-white border-0">
            {{ $this->products->links('pagination::bootstrap-5') }}
        </div>
    </div>

    <div class="card app-card">
        <div class="card-header">Categories</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped align-middle mb-0">
                    <thead><tr><th>Name</th><th>Slug</th><th>Actions</th></tr></thead>
                    <tbody>
                        @forelse ($this->categories as $category)
                            <tr>
                                <td>{{ $category->name }}</td>
                                <td class="code-key">{{ $category->slug }}</td>
                                <td class="text-nowrap">
                                    <button type="button" class="btn btn-sm btn-outline-primary" wire:click="editCategory({{ $category->id }})">Edit</button>
                                    <button type="button" class="btn btn-sm btn-outline-danger" wire:click="deleteCategory({{ $category->id }})">Delete</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-secondary py-4">No categories found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
