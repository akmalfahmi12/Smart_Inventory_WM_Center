@extends('layouts.app')

@section('content')

<style>
    .request-header {
        margin-bottom: 18px;
    }

    .request-header h2 {
        margin: 0;
    }

    .request-header p {
        margin: 6px 0 0;
        color: #64748b;
    }

    .request-tabs {
        display: flex;
        gap: 10px;
        margin-bottom: 18px;
        border-bottom: 1px solid #e2e8f0;
    }

    .request-tab {
        border: none;
        background: transparent;
        padding: 12px 16px;
        cursor: pointer;
        font-weight: 700;
        color: #64748b;
        border-bottom: 3px solid transparent;
    }

    .request-tab.active {
        color: #2563eb;
        border-bottom-color: #2563eb;
    }

    .tab-content {
        display: none;
    }

    .tab-content.active {
        display: block;
    }

    .source-badge {
        display: inline-block;
        padding: 5px 9px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 700;
    }

    .source-system {
        background: #dbeafe;
        color: #1d4ed8;
    }

    .source-manual {
        background: #f1f5f9;
        color: #475569;
    }

    .status-badge {
        display: inline-block;
        padding: 5px 9px;
        border-radius: 999px;
        font-weight: 700;
        font-size: 12px;
    }

    .status-kritis {
        background: #fee2e2;
        color: #991b1b;
    }

    .status-waspada {
        background: #fef3c7;
        color: #92400e;
    }

    .recommendation-info {
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #1e3a8a;
        padding: 14px;
        border-radius: 10px;
        margin-bottom: 16px;
        line-height: 1.6;
    }

    .empty-row {
        text-align: center;
        color: #64748b;
        padding: 25px !important;
    }

    table {
        width: 100%;
    }

    .eoq-value {
        color: #2563eb;
        font-weight: 700;
    }
</style>


<div class="card">

    <div class="request-header">
        <h2>Permintaan Barang</h2>

        <p>
            Meninjau rekomendasi pengadaan dari sistem dan
            permintaan barang yang diajukan oleh cabang.
        </p>
    </div>


    @if(session('success'))
        <p class="success">
            {{ session('success') }}
        </p>
    @endif


    @if(session('error'))
        <p style="color: red;">
            {{ session('error') }}
        </p>
    @endif


    {{-- TAB --}}
    <div class="request-tabs">

        <button
            type="button"
            class="request-tab active"
            data-target="system-tab"
        >
            Rekomendasi Sistem
            ({{ $systemRecommendations->count() }})
        </button>


        <button
            type="button"
            class="request-tab"
            data-target="manual-tab"
        >
            Permintaan Cabang
            ({{ $requests->count() }})
        </button>

    </div>



    {{-- ========================================================= --}}
    {{-- TAB 1 : REKOMENDASI SISTEM --}}
    {{-- ========================================================= --}}

    <div
        id="system-tab"
        class="tab-content active"
    >

        <div class="recommendation-info">

            <strong>Rekomendasi Sistem</strong><br>

            Daftar ini dihasilkan otomatis ketika stok aktual
            telah mencapai atau berada di bawah Reorder Point.

            Jumlah rekomendasi pengadaan menggunakan hasil
            Economic Order Quantity (EOQ) periode terbaru.

        </div>


        <table>

            <thead>
                <tr>
                    <th>No</th>
                    <th>Sumber</th>
                    <th>Cabang</th>
                    <th>Barang</th>
                    <th>Stok</th>
                    <th>Safety Stock</th>
                    <th>ROP</th>
                    <th>Rekomendasi EOQ</th>
                    <th>Status Stok</th>
                    <th>Periode</th>
                    <th>Aksi</th>
                </tr>
            </thead>


            <tbody>

                @forelse($systemRecommendations as $item)

                    <tr>

                        <td>
                            {{ $loop->iteration }}
                        </td>


                        <td>
                            <span class="source-badge source-system">
                                Sistem
                            </span>
                        </td>


                        <td>
                            {{ $item->nama_cabang }}
                        </td>


                        <td>
                            <strong>
                                {{ $item->nama_barang }}
                            </strong>

                            <div style="font-size:12px; color:#94a3b8; margin-top:4px;">
                                {{ $item->sku }}
                            </div>
                        </td>


                        <td>
                            {{ number_format($item->stok, 0, ',', '.') }}
                            {{ $item->satuan }}
                        </td>


                        <td>
                            {{ number_format($item->safety_stock, 0, ',', '.') }}
                        </td>


                        <td>
                            {{ number_format($item->reorder_point, 0, ',', '.') }}
                        </td>


                        <td>
                            <span class="eoq-value">

                                {{ number_format($item->eoq_result, 0, ',', '.') }}

                                {{ $item->satuan }}

                            </span>
                        </td>


                        <td>

                            @if($item->status_stok === 'Kritis')

                                <span class="status-badge status-kritis">
                                    Kritis
                                </span>

                            @elseif($item->status_stok === 'Waspada')

                                <span class="status-badge status-waspada">
                                    Waspada
                                </span>

                            @endif

                        </td>


                        <td>
                            {{ $item->periode }}
                        </td>


                        <td>
                            <a
                                href="{{ route('requests.system-review', [
                                    'branch_id' => $item->branch_id,
                                    'product_id' => $item->product_id,
                                    'periode' => $item->periode,
                                ]) }}"
                                class="button"
                            >
                                Tinjau
                            </a>
                        </td>

                    </tr>

                @empty

                    <tr>
                        <td
                            colspan="11"
                            class="empty-row"
                        >
                            Tidak ada rekomendasi pengadaan aktif.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

        {{-- ========================================================= --}}
        {{-- RIWAYAT REKOMENDASI SISTEM YANG SUDAH DITINJAU --}}
        {{-- ========================================================= --}}

        <div style="margin-top: 28px;">

            <h3 style="margin-bottom: 6px;">
                Riwayat Rekomendasi Sistem
            </h3>

            <p style="margin-top: 0; margin-bottom: 16px; color: #64748b;">
                Rekomendasi sistem yang sudah ditinjau oleh General Affairs.
            </p>


            <table>

                <thead>
                    <tr>
                        <th>No</th>
                        <th>Sumber</th>
                        <th>Tanggal</th>
                        <th>Barang</th>
                        <th>Jumlah EOQ</th>
                        <th>Periode</th>
                        <th>Keputusan</th>
                        <th>Catatan</th>
                    </tr>
                </thead>


                <tbody>

                    @forelse($systemRequests as $systemRequest)

                        <tr>

                            <td>
                                {{ $loop->iteration }}
                            </td>


                            <td>
                                <span class="source-badge source-system">
                                    Sistem
                                </span>
                            </td>


                            <td>
                                {{ $systemRequest->tanggal_pengajuan }}
                            </td>


                            <td>
                                <strong>
                                    {{ $systemRequest->product->nama_barang ?? '-' }}
                                </strong>
                            </td>


                            <td>
                                {{ number_format($systemRequest->jumlah, 0, ',', '.') }}

                                {{ $systemRequest->product->satuan ?? '' }}
                            </td>


                            <td>
                                {{ $systemRequest->recommendation_period ?? '-' }}
                            </td>


                            <td>

                                @if($systemRequest->status === 'approved')

                                    <span style="
                                        display:inline-block;
                                        padding:5px 9px;
                                        border-radius:999px;
                                        background:#dcfce7;
                                        color:#166534;
                                        font-weight:700;
                                        font-size:12px;
                                    ">
                                        Disetujui
                                    </span>

                                @elseif($systemRequest->status === 'rejected')

                                    <span style="
                                        display:inline-block;
                                        padding:5px 9px;
                                        border-radius:999px;
                                        background:#fee2e2;
                                        color:#991b1b;
                                        font-weight:700;
                                        font-size:12px;
                                    ">
                                        Ditolak
                                    </span>

                                @else

                                    {{ ucfirst($systemRequest->status) }}

                                @endif

                            </td>


                            <td>
                                {{ $systemRequest->catatan_admin ?? '-' }}
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td
                                colspan="8"
                                class="empty-row"
                            >
                                Belum ada rekomendasi sistem yang ditinjau.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>



    {{-- ========================================================= --}}
    {{-- TAB 2 : PERMINTAAN CABANG --}}
    {{-- ========================================================= --}}

    <div
        id="manual-tab"
        class="tab-content"
    >

        <table>

            <thead>
                <tr>
                    <th>No</th>
                    <th>Sumber</th>
                    <th>Tanggal</th>
                    <th>Pengaju</th>
                    <th>Barang</th>
                    <th>Jumlah</th>
                    <th>Status Permintaan</th>
                    <th>Status Pengiriman</th>
                    <th>Catatan</th>
                    <th>Aksi</th>
                </tr>
            </thead>


            <tbody>

                @forelse($requests as $requestItem)

                    <tr>

                        <td>
                            {{ $loop->iteration }}
                        </td>


                        <td>
                            <span class="source-badge source-manual">
                                Cabang
                            </span>
                        </td>


                        <td>
                            {{ $requestItem->tanggal_pengajuan }}
                        </td>


                        <td>
                            {{ $requestItem->user->name ?? '-' }}
                        </td>


                        <td>
                            {{ $requestItem->product->nama_barang ?? '-' }}
                        </td>


                        <td>
                            {{ $requestItem->jumlah }}
                        </td>


                        <td>

                            @if(
                                $requestItem->status === 'pending'
                                && $requestItem->escalated_at === null
                            )

                                <form
                                    action="{{ route('requests.escalate', $requestItem->id) }}"
                                    method="POST"
                                    style="display:inline;"
                                >
                                    @csrf

                                    <button
                                        type="submit"
                                        class="button"
                                        onclick="return confirm('Ajukan permintaan ini ke Super Admin?')"
                                    >
                                        Ajukan ke Super Admin
                                    </button>
                                </form>


                                <form
                                    action="/requests/{{ $requestItem->id }}/reject"
                                    method="POST"
                                    style="display:inline;"
                                >
                                    @csrf

                                    <input
                                        type="hidden"
                                        name="catatan_admin"
                                        value="Permintaan ditolak oleh General Affairs"
                                    >

                                    <button
                                        type="submit"
                                        class="button"
                                        style="background:#ef4444;"
                                        onclick="return confirm('Tolak permintaan ini?')"
                                    >
                                        Tolak
                                    </button>
                                </form>


                            @elseif(
                                $requestItem->status === 'pending'
                                && $requestItem->escalated_at !== null
                            )

                                <span style="
                                    color:#2563eb;
                                    font-weight:bold;
                                ">
                                    Menunggu keputusan Super Admin
                                </span>

                            @elseif($requestItem->status === 'approved')

                                <span style="color:green; font-weight:bold;">
                                    Disetujui
                                </span>

                            @elseif($requestItem->status === 'rejected')

                                <span style="color:red; font-weight:bold;">
                                    Ditolak
                                </span>

                            @else

                                -

                            @endif

                        </td>


                        <td>

                            @if($requestItem->delivery_status === 'belum_dikirim')

                                <span style="color:gray; font-weight:bold;">
                                    Belum Dikirim
                                </span>

                            @elseif($requestItem->delivery_status === 'dikirim')

                                <span style="color:blue; font-weight:bold;">
                                    Dikirim
                                </span>

                            @elseif($requestItem->delivery_status === 'diterima')

                                <span style="color:green; font-weight:bold;">
                                    Diterima
                                </span>

                            @else

                                -

                            @endif

                        </td>


                        <td>
                            {{ $requestItem->catatan ?? '-' }}
                        </td>


                        <td>

                            @if($requestItem->status === 'pending')

                                <form
                                    action="/requests/{{ $requestItem->id }}/approve"
                                    method="POST"
                                    style="display:inline;"
                                >
                                    @csrf

                                    <button
                                        type="submit"
                                        class="button"
                                        onclick="return confirm('Setujui permintaan ini?')"
                                    >
                                        Approve
                                    </button>

                                </form>


                                <form
                                    action="/requests/{{ $requestItem->id }}/reject"
                                    method="POST"
                                    style="display:inline;"
                                >
                                    @csrf

                                    <input
                                        type="hidden"
                                        name="catatan_admin"
                                        value="Permintaan ditolak oleh admin"
                                    >

                                    <button
                                        type="submit"
                                        class="button"
                                        style="background:#ef4444;"
                                        onclick="return confirm('Tolak permintaan ini?')"
                                    >
                                        Reject
                                    </button>

                                </form>


                            @elseif(
                                $requestItem->status === 'approved'
                                &&
                                $requestItem->delivery_status !== 'diterima'
                            )

                                <form
                                    action="/requests/{{ $requestItem->id }}/delivery-status"
                                    method="POST"
                                >
                                    @csrf


                                    <select
                                        name="delivery_status"
                                        style="
                                            padding:8px;
                                            border-radius:8px;
                                            border:1px solid #cbd5e1;
                                        "
                                    >

                                        <option
                                            value="belum_dikirim"
                                            {{ $requestItem->delivery_status === 'belum_dikirim' ? 'selected' : '' }}
                                        >
                                            Belum Dikirim
                                        </option>

                                        <option
                                            value="dikirim"
                                            {{ $requestItem->delivery_status === 'dikirim' ? 'selected' : '' }}
                                        >
                                            Dikirim
                                        </option>

                                    </select>


                                    <button
                                        type="submit"
                                        class="button"
                                    >
                                        Update
                                    </button>

                                </form>


                            @else

                                Sudah selesai

                            @endif

                        </td>

                    </tr>

                @empty

                    <tr>
                        <td
                            colspan="10"
                            class="empty-row"
                        >
                            Belum ada permintaan barang dari cabang.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

</div>



<script>

    document
        .querySelectorAll('.request-tab')
        .forEach(function (button) {

            button.addEventListener(
                'click',
                function () {

                    document
                        .querySelectorAll('.request-tab')
                        .forEach(function (tab) {
                            tab.classList.remove('active');
                        });


                    document
                        .querySelectorAll('.tab-content')
                        .forEach(function (content) {
                            content.classList.remove('active');
                        });


                    button.classList.add('active');


                    document
                        .getElementById(
                            button.dataset.target
                        )
                        .classList.add('active');

                }
            );

        });

</script>

@endsection