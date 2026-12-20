<?php

namespace App\Livewire;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockTransaction;
use App\Services\Cart\ProductFeatureService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

class ProductIndex extends Component
{
    use WithPagination;

    public string $search = '';

    public string $categoryName = '';

    public string $categorySlug = '';

    public ?int $editingCategoryId = null;

    public string $productCategoryId = '';

    public string $productSku = '';

    public string $productName = '';

    public string $productUnit = 'pcs';

    public string $productCostPrice = '0';

    public string $productSellingPrice = '0';

    public string $productMinStock = '0';

    public bool $productActive = true;

    public ?int $editingProductId = null;

    public string $stockProductId = '';

    public string $stockType = 'in';

    public string $stockQuantity = '1';

    public string $stockDate = '';

    public string $stockReference = '';

    private array $featureCache = [];

    public function mount(): void
    {
        $this->stockDate = now()->toDateString();
    }

    #[Computed]
    public function categories(): Collection
    {
        return Category::query()
            ->select('id', 'name', 'slug')
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function productOptions(): array
    {
        return Product::query()
            ->select('id', 'sku', 'name')
            ->orderBy('name')
            ->get()
            ->map(fn (Product $product): array => [
                'id' => (int) $product->id,
                'label' => $product->sku.' - '.$product->name,
            ])
            ->all();
    }

    #[Computed]
    public function products(): LengthAwarePaginator
    {
        return Product::query()
            ->select('id', 'category_id', 'sku', 'name', 'unit', 'cost_price', 'selling_price', 'min_stock', 'is_active')
            ->with('category:id,name')
            ->when($this->search !== '', function ($query) {
                $query->where(function ($query) {
                    $query->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('sku', 'like', '%'.$this->search.'%');
                });
            })
            ->orderByDesc('id')
            ->paginate(10);
    }

    public function saveCategory(): void
    {
        $uniqueRule = 'unique:categories,slug'.($this->editingCategoryId ? ','.$this->editingCategoryId : '');

        $this->validate([
            'categoryName' => ['required', 'string', 'max:100'],
            'categorySlug' => ['nullable', 'string', 'max:100', $uniqueRule],
        ]);

        Category::query()->updateOrCreate(
            ['id' => $this->editingCategoryId],
            [
                'name' => $this->categoryName,
                'slug' => $this->categorySlug ?: Str::slug($this->categoryName),
            ],
        );

        $this->resetCategoryForm();
        unset($this->categories);
        session()->flash('status', 'Category saved.');
    }

    public function editCategory(int $id): void
    {
        $category = Category::query()->select('id', 'name', 'slug')->findOrFail($id);
        $this->editingCategoryId = $category->id;
        $this->categoryName = $category->name;
        $this->categorySlug = $category->slug;
    }

    public function deleteCategory(int $id): void
    {
        try {
            Category::query()->where('id', $id)->delete();
            session()->flash('status', 'Category deleted.');
        } catch (QueryException) {
            session()->flash('error', 'Category is still referenced by products.');
        }

        if ($this->editingCategoryId === $id) {
            $this->resetCategoryForm();
        }

        unset($this->categories, $this->products);
    }

    public function saveProduct(): void
    {
        $uniqueRule = 'unique:products,sku'.($this->editingProductId ? ','.$this->editingProductId : '');

        $this->validate([
            'productCategoryId' => ['required', 'exists:categories,id'],
            'productSku' => ['required', 'string', 'max:100', $uniqueRule],
            'productName' => ['required', 'string', 'max:150'],
            'productUnit' => ['required', 'string', 'max:50'],
            'productCostPrice' => ['required', 'numeric', 'min:0'],
            'productSellingPrice' => ['required', 'numeric', 'min:0', 'gte:productCostPrice'],
            'productMinStock' => ['required', 'integer', 'min:0'],
        ]);

        Product::query()->updateOrCreate(
            ['id' => $this->editingProductId],
            [
                'category_id' => (int) $this->productCategoryId,
                'sku' => $this->productSku,
                'name' => $this->productName,
                'unit' => $this->productUnit,
                'cost_price' => (float) $this->productCostPrice,
                'selling_price' => (float) $this->productSellingPrice,
                'min_stock' => (int) $this->productMinStock,
                'is_active' => $this->productActive,
            ],
        );

        $this->resetProductForm();
        unset($this->products, $this->productOptions);
        session()->flash('status', 'Product saved.');
    }

    public function editProduct(int $id): void
    {
        $product = Product::query()
            ->select('id', 'category_id', 'sku', 'name', 'unit', 'cost_price', 'selling_price', 'min_stock', 'is_active')
            ->findOrFail($id);

        $this->editingProductId = $product->id;
        $this->productCategoryId = (string) $product->category_id;
        $this->productSku = $product->sku;
        $this->productName = $product->name;
        $this->productUnit = $product->unit;
        $this->productCostPrice = (string) $product->cost_price;
        $this->productSellingPrice = (string) $product->selling_price;
        $this->productMinStock = (string) $product->min_stock;
        $this->productActive = (bool) $product->is_active;
    }

    public function deleteProduct(int $id): void
    {
        try {
            Product::query()->where('id', $id)->delete();
            session()->flash('status', 'Product deleted.');
        } catch (QueryException) {
            session()->flash('error', 'Product is still referenced by transactions or datasets.');
        }

        if ($this->editingProductId === $id) {
            $this->resetProductForm();
        }

        unset($this->products, $this->productOptions);
    }

    public function recordStock(): void
    {
        $this->validate([
            'stockProductId' => ['required', 'exists:products,id'],
            'stockType' => ['required', 'in:in,out,adjustment'],
            'stockQuantity' => ['required', 'integer', 'min:1'],
            'stockDate' => ['required', 'date'],
            'stockReference' => ['nullable', 'string', 'max:100'],
        ]);

        StockTransaction::query()->create([
            'product_id' => (int) $this->stockProductId,
            'type' => $this->stockType,
            'quantity' => (int) $this->stockQuantity,
            'transaction_date' => $this->stockDate,
            'reference' => $this->stockReference ?: null,
        ]);

        $this->resetStockForm();
        $this->featureCache = [];
        unset($this->products);
        session()->flash('status', 'Stock transaction recorded.');
    }

    public function featuresFor(int $productId): array
    {
        if (! isset($this->featureCache[$productId])) {
            $product = Product::query()
                ->select('id', 'category_id', 'cost_price', 'selling_price')
                ->findOrFail($productId);

            $this->featureCache[$productId] = app(ProductFeatureService::class)->snapshot($product);
        }

        return $this->featureCache[$productId];
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        return view('livewire.product-index');
    }

    private function resetCategoryForm(): void
    {
        $this->reset(['categoryName', 'categorySlug', 'editingCategoryId']);
    }

    private function resetProductForm(): void
    {
        $this->reset([
            'productCategoryId',
            'productSku',
            'productName',
            'productUnit',
            'productCostPrice',
            'productSellingPrice',
            'productMinStock',
            'productActive',
            'editingProductId',
        ]);

        $this->productUnit = 'pcs';
        $this->productCostPrice = '0';
        $this->productSellingPrice = '0';
        $this->productMinStock = '0';
        $this->productActive = true;
    }

    private function resetStockForm(): void
    {
        $this->reset(['stockProductId', 'stockType', 'stockQuantity', 'stockReference']);
        $this->stockType = 'in';
        $this->stockQuantity = '1';
        $this->stockDate = now()->toDateString();
    }
}
