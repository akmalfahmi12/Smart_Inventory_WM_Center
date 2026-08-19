@extends('layouts.app')

@section('content')

<style>
    .approval-header {
        margin-bottom: 20px;
    }

    .approval-header h2 {
        margin: 0;
    }

    .approval-header p {
        margin: 6px 0 0;
        color: #64748b;
    }

    .approval-info {
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        border-radius: 12px;
        padding: 14px 16px;
        margin-bottom: 18px;
        color: #1e3a8a;
        line-height: 1.6;
    }

    .badge-waiting {
        display: inline-block;
        padding: 5px 9px;
        border-radius: 999px;
        background: #fef3c7;
        color: #92400e;
        font-size: 12px;
        font-weight: bold;
    }

    .btn-approve {
        background: #16a34a;
    }

    .btn-reject {
        background: #ef4444;
    }

    .btn-disabled {
        opacity: .5;
        cursor: not-allowed;
    }

    .empty-row {
        text-align: center;
        color: #64748b;
        padding: 25px !important;
    }
</style>


<div class="card">

    <div class="approval-header">

        <h2>
            Persetujuan Permintaan
        </h2>

        <p>
            Permintaan barang cabang yang telah ditinjau
            General Affairs dan menunggu keputusan Super Admin.
        </p>

    </div>


    <div class="approval-info">

        <strong>Alur Persetujuan</strong><br>

        Branch Coordinator mengajukan permintaan,
        General Affairs melakukan peninjauan,
        kemudian Super Admin memberikan keputusan akhir.

    </div>


    @if(session('success'))
        <p class="success">
            {{ session('success') }}
        </p>
    @endif


    @if(session('error'))
        <p style="color:red;">
            {{ session('error') }}
        </p>
    @endif


    <table>

        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>Cabang</th>
                <th>Pengaju</th>
                <th>Barang</th>
                <th>Jumlah</th>
                <th>Diajukan Oleh GA</th>
                <th>Waktu Eskalasi</th>
                <th>Status</th>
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
                        {{ $requestItem->tanggal_pengajuan }}
                    </td>


                    <td>
                        {{ $requestItem->branch->nama_cabang ?? '-' }}
                    </td>


                    <td>
                        {{ $requestItem->user->name ?? '-' }}
                    </td>


                    <td>

                        <strong>
                            {{ $requestItem->product->nama_barang ?? '-' }}
                        </strong>

                        @if($requestItem->product)

                            <br>

                            <small style="color:#64748b;">
                                {{ $requestItem->product->sku }}
                            </small>

                        @endif

                    </td>


                    <td>

                        {{ number_format(
                            $requestItem->jumlah,
                            0,
                            ',',
                            '.'
                        ) }}

                        {{ $requestItem->product->satuan ?? '' }}

                    </td>


                    <td>
                        {{ $requestItem->escalator->name ?? '-' }}
                    </td>


                    <td>

                        @if($requestItem->escalated_at)

                            {{ \Carbon\Carbon::parse(
                                $requestItem->escalated_at
                            )->format('d-m-Y H:i') }}

                        @else

                            -

                        @endif

                    </td>


                    <td>

                        <span class="badge-waiting">
                            Menunggu Keputusan
                        </span>

                    </td>


                    <td>

                        <form
                            action="{{ route(
                                'superadmin.approvals.process',
                                $requestItem->id
                            ) }}"
                            method="POST"
                            style="display:inline;"
                        >
                            @csrf

                            <input
                                type="hidden"
                                name="decision"
                                value="reject"
                            >

                            <button
                                type="submit"
                                class="button btn-reject"
                                onclick="return confirm(
                                    'Yakin ingin menolak permintaan ini?'
                                )"
                            >
                                Tolak
                            </button>
                        </form>


                        <form
                            action="{{ route(
                                'superadmin.approvals.process',
                                $requestItem->id
                            ) }}"
                            method="POST"
                            style="display:inline;"
                        >
                            @csrf

                            <input
                                type="hidden"
                                name="decision"
                                value="approve"
                            >

                            <button
                                type="submit"
                                class="button btn-approve"
                                onclick="return confirm(
                                    'Setujui permintaan ini?'
                                )"
                            >
                                Setujui
                            </button>
                        </form>

                    </td>

                </tr>

            @empty

                <tr>

                    <td
                        colspan="10"
                        class="empty-row"
                    >
                        Tidak ada permintaan yang menunggu persetujuan.
                    </td>

                </tr>

            @endforelse

        </tbody>

    </table>

</div>

@endsection