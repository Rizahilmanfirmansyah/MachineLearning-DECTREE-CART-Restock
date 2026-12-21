# Smoke test lokal CART

Tanpa Docker. Jalankan dua terminal: `web-app` dan `ml-service`.

## 1. Siapkan database + seeder

Dari `web-app/` (sekali awal, atau setelah mengubah aset frontend):

```powershell
npm install
npm run build
php artisan migrate:fresh --force
php artisan db:seed --force
php artisan db:seed --class=TrainingDatasetSeeder --force
```

Seeder membuat user `test@example.com` / `password`, 3 categories + 9 products (`BP-*`, `MN-*`, `SN-*`), dan batch `smoke_batch_1` (6 train, 3 test). Seeder produk belum membuat transaksi stok, sehingga fitur turunan defaultnya nol sampai transaksi dicatat.

## 2. Jalankan CART ML service

Dari `ml-service/`:

```powershell
python -m venv .venv
.\.venv\Scripts\python -m pip install -r requirements.txt
.\.venv\Scripts\python -m uvicorn app.main:app --host 127.0.0.1 --port 8001
```

Cek cepat:

```powershell
curl http://127.0.0.1:8001/health
```

Pastikan `web-app/.env` dan `ml-service/.env` memakai `CART_ML_API_KEY` yang sama. Nilai contoh: `cart-local-dev-key`.

## 3. Latih satu batch kecil

Dari `web-app/`:

```powershell
php artisan tinker
```

Lalu di tinker:

```php
$model = app(App\Services\Cart\CartTrainingService::class)
    ->trainFromBatch('smoke_batch_1', ['activate' => true]);

echo $model->model_version.PHP_EOL;
echo 'nodes='.DB::table('decision_tree_nodes')->where('decision_model_id', $model->id)->count().PHP_EOL;
echo 'rules='.DB::table('decision_rules')->where('decision_model_id', $model->id)->count().PHP_EOL;

DB::table('decision_tree_nodes')
    ->where('decision_model_id', $model->id)
    ->orderBy('depth')
    ->orderBy('node_key')
    ->get(['node_key', 'parent_node_key', 'depth', 'split_feature', 'operator', 'predicted_label']);

DB::table('decision_rules')
    ->where('decision_model_id', $model->id)
    ->orderBy('rule_order')
    ->get(['id', 'rule_order', 'conditions_json', 'predicted_label', 'confidence']);
```

Ekspektasi: node root + daun (`nodes >= 3`) dan minimal satu aturan per daun (`rules >= 2`). `conditions_json` dan `class_distribution_json` sudah berupa JSON valid, bukan string JSON ganda.

## 4. Jalankan satu prediksi

Jalankan frontend Laravel di terminal ketiga:

```powershell
php artisan serve
```

Buka `http://127.0.0.1:8000/login`, login sebagai `test@example.com` / `password`, lalu buka `http://127.0.0.1:8000/predict`. Pilih salah satu product dari seeder + model aktif, ubah satu atau dua fitur, klik **Predict**.

Alternatif tanpa browser:

```powershell
php artisan tinker
```

```php
$product = App\Models\Product::where('sku', 'MN-001')->firstOrFail();
$model = App\Models\DecisionModel::where('is_active', true)->latest('trained_at')->firstOrFail();
$prediction = app(App\Services\Cart\CartPredictionService::class)->predictForProduct(
    $product,
    $model,
    null,
    ['weekly_sales_qty' => 100, 'remaining_stock' => 5],
);

echo $prediction->id.PHP_EOL;
```

## 5. Cek record prediksi

Dari tinker yang sama:

```php
DB::table('restock_predictions')
    ->orderByDesc('id')
    ->limit(1)
    ->get([
        'id',
        'product_id',
        'decision_model_id',
        'matched_rule_id',
        'predicted_label',
        'confidence',
        'recommended_qty',
        'source',
        'features_snapshot_json',
        'predicted_at',
    ]);
```

Ekspektasi: ada satu baris baru dengan `features_snapshot_json` berisi override, `confidence` 0..1, dan `source` `ml` atau `fallback`. Bila `matched_rule_id` null, cek apakah aturan lokal cocok dengan `conditions_json`.
