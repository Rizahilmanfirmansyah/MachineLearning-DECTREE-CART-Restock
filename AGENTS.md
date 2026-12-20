# AGENTS.md — umkm-restock-cart

## Gambaran & Status Nyata
- Monorepo DSS prioritas restock UMKM berbasis CART Decision Tree (Gini Index); bukan git repo, tidak ada CI.
- `web-app/`: Laravel 13 + Livewire 4 + Bootstrap 5 (Vite). DB runtime target MySQL lokal. `web-app/.env` lokal (gitignored) saat ini `DB_DATABASE=db_restock`; `web-app/.env.example` pakai `umkm_restock_cart` — jangan asumsi nama DB, ikuti `.env` lokal.
- `ml-service/`: FastAPI + scikit-learn. Entrypoint `ml-service/app/main.py`; endpoint di `app/api/v1/cart.py` (`/health`, `/api/v1/cart/train`, `/api/v1/cart/predict`). Artefak model `.joblib` di `ml-service/artifacts/`.
- Abaikan `web-app/AGENTS.md` dan `web-app/CLAUDE.md` (bootstrap Laravel Boost generik, bukan aturan project ini). `LOCAL_SMOKE_TEST.md` berisi alur smoke test end-to-end yang valid.

## Perintah Penting (jalankan dari folder yang disebut)
- `web-app/` setup: `composer run setup` (install, copy `.env` jika belum ada, key:generate, migrate --force, `npm install --ignore-scripts`, `npm run build`).
- `web-app/` dev: `php artisan serve` (backend, port 8000). Frontend: `npm run dev` / `npm run build`. (`composer run dev` = `php artisan dev`; andalkan `php artisan serve` bila ragu.)
- `web-app/` test: `composer run test` (clear config lalu `php artisan test`). Satu file/tes: `php artisan test tests/Feature/NamaTest.php` atau `php artisan test --filter=nama_test`.
- `web-app/` lint: `vendor\bin\pint` (ada di `vendor/bin`, tanpa config pint). Tidak ada PHPStan/Psalm.
- `ml-service/`: `python -m venv .venv`; `.\.venv\Scripts\python -m pip install -r requirements.txt`; jalankan `.\.venv\Scripts\python -m uvicorn app.main:app --host 127.0.0.1 --port 8001`.
- Verifikasi cepat: `web-app` -> `php -l` file PHP yang diubah. `ml-service` -> `python -m compileall app`.

## Kontrak Data (Terkunci — jangan rename diam-diam)
- Target: `restock_label` (`restock_tinggi`, `stok_aman`, `kurangi_order`).
- Fitur: numerik `weekly_sales_qty`, `remaining_stock`, `turnover_rate`, `demand_trend_pct`, `margin_pct`; kategorikal `category_label`.
- Antar-layanan: header `X-API-Key` (`CART_ML_API_KEY` harus sama di `web-app/.env` dan `ml-service/.env`) + `X-Request-Id`. Config Laravel: `config('services.cart_ml.*')`.
- Endpoint FastAPI: `GET /health`, `POST /api/v1/cart/train`, `POST /api/v1/cart/predict`.
- 9 tabel inti MySQL (urutan migrasi aman FK): `users`, `categories`, `products`, `stock_transactions`, `training_datasets`, `decision_models`, `decision_tree_nodes`, `decision_rules`, `restock_predictions`.
- Jika butuh *breaking change* nama kolom/key JSON, **berhenti dan laporkan alasannya** sebelum mengubah.

## Batasan Arsitektur & Kode
- Entrypoint web: `web-app/routes/web.php` (auth; `/products`, `/datasets`, `/models`, `/tree`, `/predict`; `POST /datasets/import`). UI Livewire di `app/Livewire/*`; import CSV di `app/Http/Controllers/CsvImportController.php`.
- Komunikasi Livewire/controller -> FastAPI **hanya** lewat `web-app/app/Services/Cart/` (`CartMlClient`, `CartTrainingService`, `CartPredictionService`, `ProductFeatureService`); jangan HTTP langsung dari komponen Livewire.
- Eloquent untuk CRUD/relasi normal; Query Builder (`DB::table`) untuk *bulk insert* `decision_tree_nodes`/`decision_rules` dan pembacaan `training_datasets`/agregasi fitur.
- Cast JSON (`array`) wajib untuk `confusion_matrix_json`, `class_distribution_json`, `conditions_json`, `features_snapshot_json` (hindari *double-encode*).
- Simpan `decision_models` + `decision_tree_nodes` + `decision_rules` dalam satu `DB::transaction()`; map `parent_key -> id` *top-down* by `depth` sebelum tautkan `leaf_node_id`.
- `CartTrainingService` butuh batch dengan row `split_role` `train` dan `test` (keduanya non-kosong) — kalau tidak, throw.
- Prediksi: pertahankan fallback `traverseLocalTree()` di `CartPredictionService` bila ML timeout/down, dan catat ke log; `source` prediksi `ml`/`fallback`.
- Python: pisahkan `evaluator.py` dari `trainer.py`; fit `OneHotEncoder` hanya di data `train`, reuse artefak yang sama untuk `test` dan `/predict`.
- Jangan hardcode secret/API key/DB credential. Root `.gitignore` sudah abaikan `web-app/.env`, `ml-service/.venv/`, `ml-service/__pycache__/`, `ml-service/artifacts/*`, `ml-service/.env`.

## Gotcha Verifikasi
- `phpunit.xml` memaksa SQLite in-memory (`DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`), bukan MySQL; perbedaan FK/tipe bisa muncul saat fitur DB nyata.
- `TrainingDatasetSeeder` memakai `batch_key=smoke_batch_1` (6 train, 3 test) dan menghapus batch itu dulu; user seeded `test@example.com` / `password`.
- CSV import (`/datasets/import`) menerima alias header (`split_usage`->`split_role`, `batch_code`->`batch_key`, dll), validasi label/split ketat, chunk insert 200, max 5000 baris.
- Setelah edit `web-app/`: `php -l` file yang diubah; jalankan test relevan. Setelah edit `ml-service/`: `python -m compileall app`. Laporkan file diubah, hasil verifikasi, dan asumsi/risiko mismatch (mis. `train_rows` kosong, kategori baru saat `OneHotEncoder`, fallback prediksi).
