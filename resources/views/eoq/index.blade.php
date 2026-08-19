@extends('layouts.app')

@section('content')

    <div style="
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 24px;
    ">
        <h2>Daftar EOQ Barang (Otomatis)</h2>
    </div>


    {{-- FILTER CABANG --}}
    <div class="card" style="margin-bottom: 24px;">

        <form
            action="{{ route('eoq.index') }}"
            method="GET"
            style="
                display: flex;
                gap: 16px;
                align-items: flex-end;
            "
        >

            <div
                class="form-group"
                style="margin-bottom: 0; flex: 1;"
            >

                <label>Filter Cabang</label>

                <select
                    name="branch_id"
                    required
                    style="
                        width: 100%;
                        padding: 10px;
                        border: 1px solid #cbd5e1;
                        border-radius: 8px;
                    "
                >

                    <option value="">
                        -- Pilih Cabang --
                    </option>

                    @foreach($branches as $branch)

                        <option
                            value="{{ $branch->id }}"
                            {{ $selectedBranchId == $branch->id ? 'selected' : '' }}
                        >
                            {{ $branch->nama_cabang }}
                        </option>

                    @endforeach

                </select>

            </div>


            <button
                type="submit"
                class="button"
            >
                Tampilkan
            </button>

        </form>

    </div>


    @if($selectedBranchId)


        {{-- INFORMASI FORECAST --}}
        @if($latestForecastPeriod)

            <div
                class="card"
                style="margin-bottom: 16px;"
            >

                <strong>
                    Periode Forecast:
                </strong>

                {{ $latestForecastPeriod }}

                <br>

                <span style="color: #64748b;">
                    Demand EOQ diambil dari hasil forecasting terbaru
                    yang tersimpan pada sistem.
                </span>

            </div>

        @endif


        {{-- TABEL EOQ --}}
        <div
            class="card"
            style="overflow-x: auto;"
        >

            <table
                class="table"
                style="
                    width: 100%;
                    min-width: 1200px;
                "
            >

                <thead>

                    <tr>

                        <th>
                            No
                        </th>

                        <th>
                            Barang (SKU)
                        </th>

                        <th>
                            Kategori
                        </th>

                        <th>
                            Satuan
                        </th>

                        <th style="
                            text-align: right;
                            white-space: nowrap;
                        ">
                            Demand (D)
                        </th>

                        <th style="
                            text-align: right;
                            white-space: nowrap;
                        ">
                            Biaya Pesan (S)
                        </th>

                        <th style="
                            text-align: right;
                            white-space: nowrap;
                        ">
                            Biaya Simpan (H/Bulan)
                        </th>

                        <th style="
                            text-align: right;
                            white-space: nowrap;
                            background-color: #f8fafc;
                        ">
                            Hasil EOQ
                        </th>

                        <th style="
                            text-align: right;
                            white-space: nowrap;
                        ">
                            Lead Time
                        </th>

                        <th style="
                            text-align: right;
                            white-space: nowrap;
                        ">
                            Safety Stock
                        </th>

                        <th style="
                            text-align: right;
                            white-space: nowrap;
                        ">
                            ROP
                        </th>

                    </tr>

                </thead>


                <tbody>

                    @forelse($eoqData as $index => $item)

                        <tr>

                            {{-- NO --}}
                            <td>
                                {{ $index + 1 }}
                            </td>


                            {{-- BARANG --}}
                            <td>

                                <strong>
                                    {{ $item->nama_barang }}
                                </strong>

                                <br>

                                <small style="color: #64748b;">
                                    {{ $item->sku }}
                                </small>

                            </td>


                            {{-- KATEGORI --}}
                            <td>
                                {{ $item->kategori }}
                            </td>


                            {{-- SATUAN --}}
                            <td>
                                {{ $item->satuan }}
                            </td>


                            {{-- DEMAND --}}
                            <td style="
                                text-align: right;
                                white-space: nowrap;
                            ">
                                {{ number_format($item->demand) }}
                            </td>


                            {{-- BIAYA PESAN --}}
                            <td style="
                                text-align: right;
                                white-space: nowrap;
                            ">
                                Rp {{ number_format(
                                    $item->biaya_pemesanan,
                                    0,
                                    ',',
                                    '.'
                                ) }}
                            </td>


                            {{-- BIAYA SIMPAN --}}
                            <td style="
                                text-align: right;
                                white-space: nowrap;
                            ">
                                Rp {{ number_format(
                                    $item->biaya_penyimpanan,
                                    0,
                                    ',',
                                    '.'
                                ) }}
                            </td>


                            {{-- EOQ --}}
                            <td style="
                                text-align: right;
                                white-space: nowrap;
                                font-weight: bold;
                                font-size: 1.1em;
                                color: #0284c7;
                                background-color: #f8fafc;
                            ">
                                {{ number_format($item->eoq_result) }}
                            </td>


                            {{-- LEAD TIME --}}
                            <td style="
                                text-align: right;
                                white-space: nowrap;
                            ">

                                {{ $item->lead_time !== null
                                    ? number_format($item->lead_time) . ' hari'
                                    : '-'
                                }}

                            </td>


                            {{-- SAFETY STOCK --}}
                            <td style="
                                text-align: right;
                                white-space: nowrap;
                                font-weight: bold;
                                color: #d97706;
                            ">

                                {{ $item->safety_stock !== null
                                    ? number_format($item->safety_stock)
                                        . ' '
                                        . $item->satuan
                                    : '-'
                                }}

                            </td>


                            {{-- ROP --}}
                            <td style="
                                text-align: right;
                                white-space: nowrap;
                                font-weight: bold;
                                color: #dc2626;
                            ">

                                {{ $item->reorder_point !== null
                                    ? number_format($item->reorder_point)
                                        . ' '
                                        . $item->satuan
                                    : '-'
                                }}

                            </td>

                        </tr>


                    @empty

                        <tr>

                            <td
                                colspan="11"
                                style="
                                    text-align: center;
                                    color: #64748b;
                                    padding: 24px;
                                "
                            >

                                Belum ada hasil forecasting
                                untuk cabang ini.

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>


    @else

        <div
            class="card"
            style="
                text-align: center;
                padding: 48px;
                color: #64748b;
            "
        >

            <p>
                Silakan pilih cabang di atas untuk
                menampilkan perhitungan EOQ secara otomatis.
            </p>

        </div>

    @endif

@endsection