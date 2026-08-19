@extends('layouts.user')

@section('content')
    <style>
        .request-card {
            max-width: 820px;
            margin: 0 auto;
        }

        .request-header {
            margin-bottom: 24px;
        }

        .request-header h2 {
            margin: 0;
            font-size: 26px;
            color: #111827;
        }

        .request-header p {
            margin: 8px 0 0;
            color: #64748b;
            line-height: 1.6;
        }

        .form-row {
            margin-bottom: 18px;
        }

        .form-row label {
            display: block;
            font-weight: bold;
            color: #334155;
            margin-bottom: 8px;
        }

        .form-control {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            font-size: 15px;
            outline: none;
            background: white;
        }

        .form-control:focus {
            border-color: #10b981;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.15);
        }

        .form-help {
            display: block;
            margin-top: 6px;
            font-size: 13px;
            color: #64748b;
        }

        .info-box {
            display: none;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 18px;
            margin-bottom: 18px;
        }

        .info-box h3 {
            margin: 0 0 14px;
            font-size: 18px;
            color: #0f172a;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
        }

        .info-item {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 14px;
        }

        .info-label {
            font-size: 13px;
            color: #64748b;
            margin-bottom: 8px;
        }

        .info-value {
            font-size: 24px;
            font-weight: 800;
            color: #0f172a;
        }

        .recommendation {
            color: #2563eb;
        }

        .status-pill {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: bold;
        }

        .status-aman {
            background: #dcfce7;
            color: #166534;
        }

        .status-waspada {
            background: #fef3c7;
            color: #92400e;
        }

        .status-kritis {
            background: #fee2e2;
            color: #991b1b;
        }

        .status-belum {
            background: #e2e8f0;
            color: #475569;
        }

        .status-menipis {
            background: #fef3c7;
            color: #92400e;
        }

        .status-habis {
            background: #fee2e2;
            color: #991b1b;
        }

        .mode-box {
            display: flex;
            gap: 14px;
            flex-wrap: wrap;
            margin-top: 8px;
        }

        .mode-option {
            display: flex;
            align-items: center;
            gap: 8px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 11px 13px;
            border-radius: 10px;
            cursor: pointer;
        }

        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 24px;
        }

        .error-box {
            background: #fee2e2;
            color: #991b1b;
            padding: 14px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .success-box {
            background: #dcfce7;
            color: #166534;
            padding: 14px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .error-box ul {
            margin: 0;
            padding-left: 20px;
        }

        @media (max-width: 800px) {
            .info-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 520px) {
            .info-grid {
                grid-template-columns: 1fr;
            }

            .form-actions {
                flex-direction: column;
            }
        }
    </style>

    <div class="card request-card">
        <div class="request-header">
            <h2>Ajukan Permintaan Barang</h2>
            <p>
                Ketik nama barang atau SKU, lalu pilih dari daftar.
                Sistem akan menampilkan stok aktual, Safety Stock, Reorder Point,
                EOQ, status persediaan, dan rekomendasi pengadaan.
            </p>
        </div>

        @if(isset($errorMessage) && $errorMessage)
            <div class="error-box">{{ $errorMessage }}</div>
        @endif

        @if(session('success'))
            <div class="success-box">{{ session('success') }}</div>
        @endif

        @if(session('error'))
            <div class="error-box">{{ session('error') }}</div>
        @endif

        @if($errors->any())
            <div class="error-box">
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="/user/requests" method="POST" id="requestForm">
            @csrf

            <div class="form-row">
                <label>Nama Barang</label>

                <input
                    type="text"
                    id="product_search"
                    class="form-control"
                    list="product_list"
                    placeholder="Ketik nama barang atau SKU..."
                    autocomplete="off"
                    required
                >

                <input type="hidden" name="product_id" id="product_id">

                <datalist id="product_list">
                    @foreach($products as $product)
                        <option value="{{ $product->nama_barang }} - {{ $product->sku }}"></option>
                    @endforeach
                </datalist>

                <span class="form-help">
                    Pilih barang dari daftar autocomplete agar stok dan rekomendasi muncul.
                </span>
            </div>

            <div id="infoBarang" class="info-box">
                <h3>Informasi Barang</h3>

                <div class="info-grid">

                    <div class="info-item">
                        <div class="info-label">Stok Aktual</div>
                        <div class="info-value">
                            <span id="stokText">0</span>
                            <small id="satuanText"></small>
                        </div>
                    </div>


                    <div class="info-item">
                        <div class="info-label">Safety Stock</div>
                        <div class="info-value">
                            <span id="safetyStockText">-</span>
                            <small id="satuanText2"></small>
                        </div>
                    </div>


                    <div class="info-item">
                        <div class="info-label">Reorder Point (ROP)</div>
                        <div class="info-value">
                            <span id="ropText">-</span>
                            <small id="satuanText3"></small>
                        </div>
                    </div>


                    <div class="info-item">
                        <div class="info-label">EOQ</div>
                        <div class="info-value">
                            <span id="eoqText">-</span>
                            <small id="satuanText4"></small>
                        </div>
                    </div>


                    <div class="info-item">
                        <div class="info-label">Status</div>
                        <div id="statusText"></div>
                    </div>


                    <div class="info-item">
                        <div class="info-label">Rekomendasi Sistem</div>
                        <div class="info-value recommendation">
                            <span id="rekomendasiText">-</span>
                            <small id="satuanText5"></small>
                        </div>
                    </div>

                </div>

            <div class="form-row">
                <label>Metode Jumlah Permintaan</label>

                <div class="mode-box">
                    <label class="mode-option">
                        <input type="radio" name="mode_jumlah" value="manual" checked>
                        Isi manual
                    </label>

                    <label class="mode-option">
                        <input type="radio" name="mode_jumlah" value="rekomendasi">
                        Gunakan rekomendasi sistem
                    </label>
                </div>
            </div>

            <div class="form-row">
                <label>Jumlah Permintaan</label>
                <input
                    type="number"
                    name="jumlah"
                    id="jumlah"
                    class="form-control"
                    min="1"
                    value="{{ old('jumlah') }}"
                    placeholder="Contoh: 5"
                >

                <span class="form-help">
                    Jika memilih rekomendasi sistem, jumlah akan otomatis mengikuti rekomendasi.
                </span>
            </div>

            <div class="form-row">
                <label>Keterangan</label>
                <input
                    type="text"
                    name="keterangan"
                    class="form-control"
                    value="{{ old('keterangan') }}"
                    placeholder="Contoh: Untuk kebutuhan operasional"
                >
            </div>

            <div class="form-actions">
                <button type="submit" class="button">Ajukan Permintaan</button>
                <a href="/user/request-status" class="button" style="background:#64748b;">Lihat Status</a>
            </div>
        </form>
    </div>

        @php
            $productsForJs = ($products ?? collect())->map(function ($product) {
                return [
                    'id' => $product->id,
                    'label' => $product->nama_barang . ' - ' . $product->sku,
                    'nama_barang' => $product->nama_barang,
                    'sku' => $product->sku,

                    'stok' => $product->stok,

                    'safety_stock' => $product->safety_stock,
                    'rop' => $product->reorder_point,
                    'eoq' => $product->eoq_result,

                    'status' => $product->status_stok,

                    'rekomendasi' => $product->rekomendasi,
                    'rekomendasi_tersedia' => $product->rekomendasi_tersedia,

                    'satuan' => $product->satuan,
                ];
            })->values();
        @endphp

    <script>
        const productsData = @json($productsForJs);

        const requestForm = document.getElementById('requestForm');
        const productSearch = document.getElementById('product_search');
        const productIdInput = document.getElementById('product_id');

        const infoBarang = document.getElementById('infoBarang');
        const stokText = document.getElementById('stokText');
        const safetyStockText = document.getElementById('safetyStockText');
        const ropText = document.getElementById('ropText');
        const eoqText = document.getElementById('eoqText');

        const rekomendasiText = document.getElementById('rekomendasiText');
        const statusText = document.getElementById('statusText');

        const jumlahInput = document.getElementById('jumlah');

        const satuanText = document.getElementById('satuanText');
        const satuanText2 = document.getElementById('satuanText2');
        const satuanText3 = document.getElementById('satuanText3');
        const satuanText4 = document.getElementById('satuanText4');
        const satuanText5 = document.getElementById('satuanText5');

        const modeRadios =
            document.querySelectorAll('input[name="mode_jumlah"]');

        const manualRadio =
            document.querySelector(
                'input[name="mode_jumlah"][value="manual"]'
            );

        const rekomendasiRadio =
            document.querySelector(
                'input[name="mode_jumlah"][value="rekomendasi"]'
            );

        function getSelectedProductData() {

            const keyword = productSearch.value.trim();

            const product = productsData.find(function (item) {
                return item.label === keyword;
            });


            if (!product) {

                productIdInput.value = '';

                return null;
            }


            productIdInput.value = product.id;


            return {

                id: product.id,

                stok: Number(product.stok ?? 0),

                safetyStock:
                    product.safety_stock !== null
                        ? Number(product.safety_stock)
                        : null,

                rop:
                    product.rop !== null
                        ? Number(product.rop)
                        : null,

                eoq:
                    product.eoq !== null
                        ? Number(product.eoq)
                        : null,

                status:
                    product.status ?? 'Belum Dihitung',

                rekomendasi:
                    Number(product.rekomendasi ?? 0),

                rekomendasiTersedia:
                    Boolean(product.rekomendasi_tersedia),

                satuan:
                    product.satuan || '',
            };
        }

        function getModeJumlah() {
            const checked = document.querySelector('input[name="mode_jumlah"]:checked');
            return checked ? checked.value : 'manual';
        }

        function updateJumlahInput() {

            const data = getSelectedProductData();

            const mode = getModeJumlah();


            if (!data) {

                jumlahInput.readOnly = false;

                return;
            }


            /*
            |--------------------------------------------------------------------------
            | Rekomendasi hanya tersedia untuk Waspada / Kritis
            |--------------------------------------------------------------------------
            */

            if (!data.rekomendasiTersedia) {

                rekomendasiRadio.disabled = true;

                if (rekomendasiRadio.checked) {

                    manualRadio.checked = true;

                    jumlahInput.value = '';
                }

                jumlahInput.readOnly = false;

                return;
            }


            rekomendasiRadio.disabled = false;


            if (mode === 'rekomendasi') {

                jumlahInput.value =
                    data.rekomendasi;

                jumlahInput.readOnly = true;

            } else {

                jumlahInput.readOnly = false;
            }
        }

        function updateInfoBarang() {

            const data = getSelectedProductData();


            if (!data) {

                infoBarang.style.display = 'none';

                return;
            }


            infoBarang.style.display = 'block';


            /*
            |--------------------------------------------------------------------------
            | Stok aktual
            |--------------------------------------------------------------------------
            */

            stokText.textContent = data.stok;

            satuanText.textContent = data.satuan;


            /*
            |--------------------------------------------------------------------------
            | Safety Stock
            |--------------------------------------------------------------------------
            */

            if (data.safetyStock !== null) {

                safetyStockText.textContent =
                    data.safetyStock;

                satuanText2.textContent =
                    data.satuan;

            } else {

                safetyStockText.textContent = '-';

                satuanText2.textContent = '';
            }


            /*
            |--------------------------------------------------------------------------
            | ROP
            |--------------------------------------------------------------------------
            */

            if (data.rop !== null) {

                ropText.textContent =
                    data.rop;

                satuanText3.textContent =
                    data.satuan;

            } else {

                ropText.textContent = '-';

                satuanText3.textContent = '';
            }


            /*
            |--------------------------------------------------------------------------
            | EOQ
            |--------------------------------------------------------------------------
            */

            if (data.eoq !== null) {

                eoqText.textContent =
                    data.eoq;

                satuanText4.textContent =
                    data.satuan;

            } else {

                eoqText.textContent = '-';

                satuanText4.textContent = '';
            }


            /*
            |--------------------------------------------------------------------------
            | Status stok
            |--------------------------------------------------------------------------
            */

            if (data.status === 'Aman') {

                statusText.innerHTML =
                    '<span class="status-pill status-aman">Aman</span>';

            } else if (data.status === 'Waspada') {

                statusText.innerHTML =
                    '<span class="status-pill status-waspada">Waspada</span>';

            } else if (data.status === 'Kritis') {

                statusText.innerHTML =
                    '<span class="status-pill status-kritis">Kritis</span>';

            } else {

                statusText.innerHTML =
                    '<span class="status-pill status-belum">Belum Dihitung</span>';
            }


            /*
            |--------------------------------------------------------------------------
            | Rekomendasi sistem
            |--------------------------------------------------------------------------
            */

            if (data.rekomendasiTersedia) {

                rekomendasiText.textContent =
                    data.rekomendasi;

                satuanText5.textContent =
                    data.satuan;

            } else {

                if (data.status === 'Aman') {

                    rekomendasiText.textContent =
                        'Tidak perlu pengadaan';

                } else {

                    rekomendasiText.textContent =
                        'Belum tersedia';
                }

                satuanText5.textContent = '';
            }


            updateJumlahInput();
        }

        productSearch.addEventListener('input', updateInfoBarang);
        productSearch.addEventListener('change', updateInfoBarang);

        modeRadios.forEach(function (radio) {
            radio.addEventListener('change', updateJumlahInput);
        });

        requestForm.addEventListener('submit', function (event) {
            const data = getSelectedProductData();

            if (!data || !productIdInput.value) {
                event.preventDefault();
                alert('Pilih barang dari daftar autocomplete terlebih dahulu.');
                return;
            }

            if (getModeJumlah() === 'manual') {
                const jumlah = parseInt(jumlahInput.value || 0);

                if (jumlah < 1) {
                    event.preventDefault();
                    alert('Jumlah permintaan harus diisi minimal 1.');
                }
            }
        });
    </script>
@endsection