@extends('layouts.app')

@section('content')

<style>
    .review-wrapper {
        max-width: 900px;
        margin: 0 auto;
    }

    .review-header {
        margin-bottom: 20px;
    }

    .review-header h2 {
        margin: 0;
        color: #1e293b;
    }

    .review-header p {
        margin: 6px 0 0;
        color: #64748b;
        line-height: 1.6;
    }

    .review-card {
        background: #ffffff;
        border-radius: 16px;
        padding: 24px;
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.06);
        margin-bottom: 20px;
    }

    .source-box {
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #1e3a8a;
        border-radius: 12px;
        padding: 14px 16px;
        margin-bottom: 20px;
        line-height: 1.6;
    }

    .detail-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
    }

    .detail-item {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 15px;
    }

    .detail-label {
        font-size: 12px;
        color: #64748b;
        margin-bottom: 6px;
        text-transform: uppercase;
        font-weight: 700;
    }

    .detail-value {
        font-size: 17px;
        font-weight: 700;
        color: #1e293b;
    }

    .status-badge {
        display: inline-block;
        padding: 6px 11px;
        border-radius: 999px;
        font-size: 13px;
        font-weight: 700;
    }

    .status-kritis {
        background: #fee2e2;
        color: #991b1b;
    }

    .status-waspada {
        background: #fef3c7;
        color: #92400e;
    }

    .eoq-box {
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        border-radius: 14px;
        padding: 20px;
        margin-top: 20px;
    }

    .eoq-label {
        color: #1e40af;
        font-size: 13px;
        font-weight: 700;
        margin-bottom: 5px;
    }

    .eoq-value {
        color: #1d4ed8;
        font-size: 30px;
        font-weight: 800;
    }

    .eoq-description {
        color: #475569;
        margin-top: 7px;
        line-height: 1.6;
    }

    .action-wrapper {
        display: flex;
        gap: 10px;
        justify-content: flex-end;
        margin-top: 22px;
    }

    .btn-back {
        display: inline-block;
        padding: 10px 16px;
        border-radius: 8px;
        background: #64748b;
        color: white;
        text-decoration: none;
        font-weight: 700;
    }

    .btn-disabled {
        border: none;
        padding: 10px 16px;
        border-radius: 8px;
        font-weight: 700;
        opacity: .5;
        cursor: not-allowed;
    }

    .btn-reject {
        background: #ef4444;
        color: white;
    }

    .btn-approve {
        background: #16a34a;
        color: white;
    }

    @media (max-width: 700px) {
        .detail-grid {
            grid-template-columns: 1fr;
        }

        .action-wrapper {
            flex-direction: column;
        }
    }
</style>


<div class="review-wrapper">

    <div class="review-header">

        <h2>
            Tinjau Rekomendasi Sistem
        </h2>

        <p>
            General Affairs meninjau rekomendasi pengadaan
            yang dihasilkan otomatis berdasarkan kondisi stok,
            Safety Stock, Reorder Point, dan EOQ.
        </p>

    </div>


    <div class="review-card">

        <div class="source-box">

            <strong>Sumber: Sistem</strong><br>

            Rekomendasi ini muncul karena stok aktual telah
            mencapai atau berada di bawah Reorder Point.

        </div>


        <div class="detail-grid">


            {{-- CABANG --}}
            <div class="detail-item">

                <div class="detail-label">
                    Cabang
                </div>

                <div class="detail-value">
                    {{ $recommendation->nama_cabang }}
                </div>

            </div>


            {{-- BARANG --}}
            <div class="detail-item">

                <div class="detail-label">
                    Barang
                </div>

                <div class="detail-value">
                    {{ $recommendation->nama_barang }}
                </div>

                <div style="font-size:12px; color:#94a3b8; margin-top:4px;">
                    {{ $recommendation->sku }}
                </div>

            </div>


            {{-- STOK --}}
            <div class="detail-item">

                <div class="detail-label">
                    Stok Aktual
                </div>

                <div class="detail-value">

                    {{ number_format(
                        $recommendation->stok,
                        0,
                        ',',
                        '.'
                    ) }}

                    {{ $recommendation->satuan }}

                </div>

            </div>


            {{-- SAFETY STOCK --}}
            <div class="detail-item">

                <div class="detail-label">
                    Safety Stock
                </div>

                <div class="detail-value">

                    {{ number_format(
                        $recommendation->safety_stock,
                        0,
                        ',',
                        '.'
                    ) }}

                    {{ $recommendation->satuan }}

                </div>

            </div>


            {{-- ROP --}}
            <div class="detail-item">

                <div class="detail-label">
                    Reorder Point
                </div>

                <div class="detail-value">

                    {{ number_format(
                        $recommendation->reorder_point,
                        0,
                        ',',
                        '.'
                    ) }}

                    {{ $recommendation->satuan }}

                </div>

            </div>


            {{-- STATUS --}}
            <div class="detail-item">

                <div class="detail-label">
                    Status Stok
                </div>

                <div class="detail-value">

                    @if($recommendation->status_stok === 'Kritis')

                        <span class="status-badge status-kritis">
                            Kritis
                        </span>

                    @elseif($recommendation->status_stok === 'Waspada')

                        <span class="status-badge status-waspada">
                            Waspada
                        </span>

                    @endif

                </div>

            </div>


            {{-- LEAD TIME --}}
            <div class="detail-item">

                <div class="detail-label">
                    Lead Time
                </div>

                <div class="detail-value">

                    @if($recommendation->lead_time !== null)

                        {{ number_format(
                            $recommendation->lead_time,
                            0,
                            ',',
                            '.'
                        ) }}
                        Hari

                    @else

                        -

                    @endif

                </div>

            </div>


            {{-- PERIODE --}}
            <div class="detail-item">

                <div class="detail-label">
                    Periode Perhitungan
                </div>

                <div class="detail-value">
                    {{ $recommendation->periode }}
                </div>

            </div>

        </div>



        {{-- EOQ --}}
        <div class="eoq-box">

            <div class="eoq-label">
                Rekomendasi Jumlah Pengadaan (EOQ)
            </div>

            <div class="eoq-value">

                {{ number_format(
                    $recommendation->eoq_result,
                    0,
                    ',',
                    '.'
                ) }}

                {{ $recommendation->satuan }}

            </div>

            <div class="eoq-description">
                Jumlah ini merupakan rekomendasi jumlah pemesanan
                berdasarkan hasil perhitungan Economic Order Quantity
                pada periode {{ $recommendation->periode }}.
            </div>

        </div>



        {{-- ACTION --}}
        <div class="action-wrapper">

            <a
                href="/requests"
                class="btn-back"
            >
                Kembali
            </a>


            <form
            action="{{ route('requests.system-process') }}"
            method="POST"
            style="display:inline;"
        >
            @csrf

            <input type="hidden" name="branch_id" value="{{ $recommendation->branch_id }}">
            <input type="hidden" name="product_id" value="{{ $recommendation->product_id }}">
            <input type="hidden" name="periode" value="{{ $recommendation->periode }}">
            <input type="hidden" name="decision" value="reject">

            <button
                type="submit"
                class="btn-disabled btn-reject"
                style="opacity:1; cursor:pointer;"
                onclick="return confirm('Tolak rekomendasi sistem ini?')"
            >
                Tolak Rekomendasi
            </button>
        </form>


        <form
            action="{{ route('requests.system-process') }}"
            method="POST"
            style="display:inline;"
        >
            @csrf

            <input type="hidden" name="branch_id" value="{{ $recommendation->branch_id }}">
            <input type="hidden" name="product_id" value="{{ $recommendation->product_id }}">
            <input type="hidden" name="periode" value="{{ $recommendation->periode }}">
            <input type="hidden" name="decision" value="approve">

            <button
                type="submit"
                class="btn-disabled btn-approve"
                style="opacity:1; cursor:pointer;"
                onclick="return confirm('Setujui rekomendasi sistem ini?')"
            >
                Setujui Rekomendasi
            </button>
        </form>

        </div>

    </div>

</div>

@endsection