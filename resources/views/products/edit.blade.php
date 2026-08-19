@extends('layouts.app')

@section('content')
    <div class="card">
        <h2>Edit Barang</h2>

        @if($errors->any())
            <ul style="color: red;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        <form action="/products/{{ $product->id }}" method="POST">
            @csrf
            @method('PUT')

            <div class="form-group">
                <label>Nama Barang</label>
                <input type="text" name="nama_barang" value="{{ $product->nama_barang }}">
            </div>

            <div class="form-group">
                <label>SKU</label>
                <input type="text" name="sku" value="{{ $product->sku }}">
            </div>

            <div class="form-group">
                <label>Jenis</label>
                <input type="text" name="jenis" value="{{ $product->jenis }}">
            </div>

            <div class="form-group">
                <label>Kategori</label>
                <input type="text" name="kategori" value="{{ $product->kategori }}">
            </div>

            <div class="form-group">
                <label>Stok</label>
                <input type="number" name="stok" value="{{ $product->stok }}">
            </div>

            <div style="margin-bottom: 16px;">
                <label>Satuan</label>
                <select 
                    name="satuan" 
                    required
                    style="width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 8px;"
                >
                    <option value="">-- Pilih Satuan --</option>
                    <option value="pcs" {{ old('satuan', $product->satuan) == 'pcs' ? 'selected' : '' }}>pcs</option>
                    <option value="pack" {{ old('satuan', $product->satuan) == 'pack' ? 'selected' : '' }}>pack</option>
                    <option value="box" {{ old('satuan', $product->satuan) == 'box' ? 'selected' : '' }}>box</option>
                    <option value="dus" {{ old('satuan', $product->satuan) == 'dus' ? 'selected' : '' }}>dus</option>
                    <option value="rim" {{ old('satuan', $product->satuan) == 'rim' ? 'selected' : '' }}>rim</option>
                    <option value="botol" {{ old('satuan', $product->satuan) == 'botol' ? 'selected' : '' }}>botol</option>
                    <option value="roll" {{ old('satuan', $product->satuan) == 'roll' ? 'selected' : '' }}>roll</option>
                    <option value="set" {{ old('satuan', $product->satuan) == 'set' ? 'selected' : '' }}>set</option>
                    <option value="unit" {{ old('satuan', $product->satuan) == 'unit' ? 'selected' : '' }}>unit</option>
                    <option value="kg" {{ old('satuan', $product->satuan) == 'kg' ? 'selected' : '' }}>kg</option>
                    <option value="liter" {{ old('satuan', $product->satuan) == 'liter' ? 'selected' : '' }}>liter</option>
                </select>
            </div>

            <div class="form-group">
                <label>Harga</label>
                <input type="number" name="harga" value="{{ $product->harga }}">
            </div>

            <div class="form-group">
                <label>Biaya Pemesanan</label>
                <input type="number" name="biaya_pemesanan" value="{{ $product->biaya_pemesanan }}">
                <small style="color: gray;">*Biaya yang dikeluarkan setiap kali melakukan pemesanan (digunakan untuk perhitungan EOQ).</small>
            </div>

            <button type="submit" class="button">Update</button>
            <a href="/products" class="button button-secondary">Kembali</a>
        </form>
    </div>
@endsection