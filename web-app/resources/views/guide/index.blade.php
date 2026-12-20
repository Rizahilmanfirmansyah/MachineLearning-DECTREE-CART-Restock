@php
        $menus = [
            [
                'label' => 'Products',
                'path' => '/products',
                'url' => route('products.index'),
                'ringkas' => 'Master data & stok',
                'fungsi' => 'Mengelola master kategori, katalog produk (SKU, harga beli/jual, min stock), dan transaksi stok masuk/keluar yang menghitung fitur turunan weekly_qty, remaining, turnover, trend, dan margin.',
                'steps' => [
                    'Buat kategori dan produk baru.',
                    'Catat transaksi stok masuk/keluar agar fitur turunan tidak bernilai 0.',
                    'Snapshot produk di sini dapat dipakai di menu Predict.',
                ],
                'catatan' => 'Pembaruan stok di menu ini tidak otomatis melatih ulang model CART di menu Datasets/Models.',
            ],
            [
                'label' => 'Datasets',
                'path' => '/datasets',
                'url' => route('datasets.index'),
                'ringkas' => 'Batch latih & uji',
                'fungsi' => 'Mengelola batch data latih/uji dari CSV atau seeder untuk algoritma CART dengan label kurangi_order, stok_aman, dan restock_tinggi serta pembagian train dan test.',
                'steps' => [
                    'Import CSV dengan header wajib atau gunakan batch yang tersedia, lalu pastikan batch_code jelas.',
                    'Periksa distribusi label kurangi_order, stok_aman, dan restock_tinggi.',
                    'Pastikan data train dan test sama-sama terisi; gunakan Move to train / Move to test bila perlu.',
                ],
                'catatan' => 'Data train dipakai membentuk aturan pohon, sedangkan data test dipakai menguji akurasi model.',
            ],
            [
                'label' => 'Models',
                'path' => '/models',
                'url' => route('models.index'),
                'ringkas' => 'Latih & aktifkan model',
                'fungsi' => 'Mengirim batch ke FastAPI untuk melatih model CART berdasarkan batch_key, menyimpan model_version, metrik evaluasi, confusion matrix, dan status model aktif.',
                'steps' => [
                    'Pilih batch_key yang sudah siap di menu Datasets.',
                    'Atur model_version, max_depth (kedalaman maksimum pohon), dan min_samples_leaf (minimum sampel di daun); untuk baseline kosongkan max_depth dan isi min_samples_leaf = 1.',
                    'Centang Aktifkan model bila ingin langsung dipakai, lalu klik Train from batch.',
                ],
                'catatan' => 'Jika jumlah data test kecil, akurasi sensitif terhadap satu kesalahan. Gunakan batch yang seimbang untuk presentasi.',
            ],
            [
                'label' => 'Tree',
                'path' => '/tree',
                'url' => route('tree.index'),
                'ringkas' => 'Audit logika pohon',
                'fungsi' => 'Memvisualisasikan struktur node biner CART (split fitur, nilai Gini, jumlah sampel, distribusi kelas) dan aturan IF-THEN dari model yang dipilih.',
                'steps' => [
                    'Pilih versi model pada dropdown Model.',
                    'Telusuri cabang dari node akar #0 ke daun untuk memvalidasi aturan secara domain UMKM.',
                    'Pastikan nilai Gini turun menuju 0 pada node daun yang murni.',
                ],
                'catatan' => 'Pohon dan aturan mengikuti model terakhir yang dilatih di menu Models.',
            ],
            [
                'label' => 'Predict',
                'path' => '/predict',
                'url' => route('predict.index'),
                'ringkas' => 'Simulasi & audit',
                'fungsi' => 'Menjalankan inferensi rekomendasi restock melalui CartPredictionService dengan fallback pohon lokal bila ML service tidak aktif, lalu menyimpan riwayat ke Audit prediksi terbaru.',
                'steps' => [
                    'Pilih produk, lalu klik Pakai snapshot produk untuk mengisi fitur otomatis dari menu Products.',
                    'Pilih model_version yang ingin diuji.',
                    'Ubah nilai fitur untuk simulasi skenario bila perlu, lalu klik Predict.',
                    'Periksa label hasil, confidence, source, dan catatan di tabel Audit prediksi terbaru.',
                ],
                'catatan' => 'Prediksi tidak mengubah model. Setiap hasil tersimpan sebagai riwayat audit dan statusnya dapat diperbarui.',
            ],
        ];
    @endphp

    <div class="d-flex flex-column gap-4">
        <div class="card app-card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div>
                    <h1 class="h4 fw-bold mb-1">Panduan Aplikasi</h1>
                    <p class="text-secondary small mb-0">Alur penggunaan UMKM Restock CART dari data dasar hingga audit prediksi.</p>
                </div>
                <a href="{{ route('products.index') }}" class="btn btn-primary btn-sm">Mulai dari Products</a>
            </div>
        </div>

        <section class="card app-card">
            <div class="card-header">Ringkasan Alur Sistem</div>
            <div class="card-body">
                <div class="row row-cols-1 row-cols-md-2 row-cols-xl-5 g-3">
                    @foreach ($menus as $index => $menu)
                        <div class="col">
                            <div class="border rounded-3 bg-light p-3 h-100">
                                <span class="badge text-bg-primary mb-2">{{ $index + 1 }}</span>
                                <div class="fw-semibold small">{{ $menu['label'] }}</div>
                                <div class="text-secondary small">{{ $menu['ringkas'] }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <p class="text-secondary small mb-0 mt-3">
                    Ikuti urutan Products → Datasets → Models → Tree → Predict. Setiap tahap menyiapkan input bagi tahap berikutnya.
                </p>
            </div>
        </section>

        <section class="card app-card">
            <div class="card-header">Tautan Cepat</div>
            <div class="card-body d-flex flex-wrap gap-2">
                @foreach ($menus as $menu)
                    <a href="{{ $menu['url'] }}" class="btn btn-sm btn-outline-primary">{{ $menu['label'] }}</a>
                @endforeach
            </div>
        </section>

        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h2 class="h5 fw-bold mb-0">Panduan per Menu</h2>
            <span class="text-secondary small">Fungsi, langkah kerja, dan catatan penting tiap halaman.</span>
        </div>

        <section class="row g-4">
            @foreach ($menus as $menu)
                <div class="col-xl-6">
                    <div class="card app-card h-100">
                        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <span class="fw-semibold">{{ $menu['label'] }}</span>
                            <span class="badge text-bg-light code-key">{{ $menu['path'] }}</span>
                        </div>
                        <div class="card-body d-flex flex-column gap-3">
                            <div>
                                <div class="text-secondary text-uppercase small fw-semibold">Fungsi</div>
                                <div class="small mt-1">{{ $menu['fungsi'] }}</div>
                            </div>
                            <div>
                                <div class="text-secondary text-uppercase small fw-semibold">Yang harus dilakukan</div>
                                <ol class="small mb-0 mt-1 ps-3">
                                    @foreach ($menu['steps'] as $step)
                                        <li>{{ $step }}</li>
                                    @endforeach
                                </ol>
                            </div>
                            <div class="alert alert-light border small mb-0 py-2">
                                <strong>Catatan penting:</strong> {{ $menu['catatan'] }}
                            </div>
                        </div>
                        <div class="card-footer bg-white border-0 d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <span class="text-secondary small">Tautan Cepat: {{ $menu['ringkas'] }}</span>
                            <a href="{{ $menu['url'] }}" class="btn btn-sm btn-outline-primary">Buka {{ $menu['label'] }}</a>
                        </div>
                    </div>
                </div>
            @endforeach
        </section>
</div>
