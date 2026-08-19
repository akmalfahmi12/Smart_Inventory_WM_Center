@extends('layouts.user')

@section('content')
    <div class="card">
        <h2>Lihat Barang</h2>

        @if(isset($errorMessage) && $errorMessage)
            <p style="color: red;">{{ $errorMessage }}</p>
        @endif

        @if(session('success'))
            <p class="success">{{ session('success') }}</p>
        @endif

        @if(session('error'))
            <p style="color: red;">{{ session('error') }}</p>
        @endif

        @if($errors->any())
            <ul style="color: red;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Barang</th>
                    <th>SKU</th>
                    <th>Jenis</th>
                    <th>Kategori</th>
                    <th>Stok Cabang</th>
                    <th>Gunakan Barang</th>
                </tr>
            </thead>
            <tbody>
                @forelse($products as $product)
                    @php
                        $branchStock = $product->branchStocks->first();
                        $stokCabang = $branchStock ? $branchStock->stok : 0;
                    @endphp

                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $product->nama_barang }}</td>
                        <td>{{ $product->sku }}</td>
                        <td>{{ $product->jenis }}</td>
                        <td>{{ $product->kategori }}</td>
                        <td>{{ $stokCabang }}</td>
                        <td>
                            @if($stokCabang > 0)
                                <form action="/user/products/{{ $product->id }}/use" method="POST" style="display: flex; gap: 8px; align-items: center;">
                                    @csrf

                                    <input
                                        type="number"
                                        name="jumlah"
                                        min="1"
                                        max="{{ $stokCabang }}"
                                        placeholder="Jumlah"
                                        style="width: 100px; padding: 8px; border: 1px solid #cbd5e1; border-radius: 8px;"
                                    >

                                    <button type="submit" class="button" onclick="return confirm('Gunakan barang ini?')">
                                        Use
                                    </button>
                                </form>
                            @else
                                <span style="color: red; font-weight: bold;">Stok cabang habis</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">Belum ada data barang</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection