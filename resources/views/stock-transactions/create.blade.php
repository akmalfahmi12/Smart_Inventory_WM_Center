@extends('layouts.app')

@section('content')
    <div class="card">
        <h2>Tambah Transaksi Stok</h2>

        @if($errors->any())
            <ul style="color: red;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        <form action="/stock-transactions" method="POST">
            @csrf

            <div class="form-group">
                <label>Nama Barang</label>
                <select name="product_id" style="width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 8px; margin-top: 6px;">
                    <option value="">-- Pilih Barang --</option>
                    @foreach($products as $product)
                        <option value="{{ $product->id }}">
                            {{ $product->nama_barang }} - Stok saat ini: {{ $product->stok }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label>Tipe Transaksi</label>
                <select name="tipe" style="width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 8px; margin-top: 6px;">
                    <option value="">-- Pilih Tipe --</option>
                    <option value="masuk">Barang Masuk</option>
                    <option value="keluar">Barang Keluar</option>
                </select>
            </div>

            <div class="form-group">
                <label>Jumlah</label>
                <input type="number" name="jumlah" min="1">
            </div>

            <div class="form-group">
                <label>Tanggal</label>
                <input type="date" name="tanggal" value="{{ date('Y-m-d') }}">
            </div>

            <div class="form-group">
                <label>Keterangan</label>
                <input type="text" name="keterangan" placeholder="Contoh: Pembelian barang / digunakan operasional">
            </div>

            <button type="submit" class="button">Simpan</button>
            <a href="/stock-transactions" class="button button-secondary">Kembali</a>
        </form>
    </div>
@endsection