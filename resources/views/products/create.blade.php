@extends('layouts.app')

@section('content')
    <div class="card">
        <h2>Tambah Barang</h2>

        @if($errors->any())
            <ul style="color: red;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        <form action="/products" method="POST">
            @csrf

            <div class="form-group">
                <label>Nama Barang</label>
                <input type="text" name="nama_barang">
            </div>

            <div class="form-group">
                <label>SKU</label>
                <input type="text" name="sku">
            </div>

            <div class="form-group">
                <label>Jenis</label>
                <input type="text" name="jenis">
            </div>

            <div class="form-group">
                <label>Kategori</label>
                <input type="text" name="kategori">
            </div>

            <div class="form-group">
                <label>Stok</label>
                <input type="number" name="stok">
            </div>

            <div>
                <label>Satuan</label>
                <select name="satuan" required>
                    <option value="">-- Pilih Satuan --</option>
                    <option value="pcs" {{ old('satuan') == 'pcs' ? 'selected' : '' }}>pcs</option>
                    <option value="pack" {{ old('satuan') == 'pack' ? 'selected' : '' }}>pack</option>
                    <option value="box" {{ old('satuan') == 'box' ? 'selected' : '' }}>box</option>
                    <option value="dus" {{ old('satuan') == 'dus' ? 'selected' : '' }}>dus</option>
                    <option value="rim" {{ old('satuan') == 'rim' ? 'selected' : '' }}>rim</option>
                    <option value="botol" {{ old('satuan') == 'botol' ? 'selected' : '' }}>botol</option>
                    <option value="roll" {{ old('satuan') == 'roll' ? 'selected' : '' }}>roll</option>
                    <option value="set" {{ old('satuan') == 'set' ? 'selected' : '' }}>set</option>
                    <option value="unit" {{ old('satuan') == 'unit' ? 'selected' : '' }}>unit</option>
                    <option value="kg" {{ old('satuan') == 'kg' ? 'selected' : '' }}>kg</option>
                    <option value="liter" {{ old('satuan') == 'liter' ? 'selected' : '' }}>liter</option>
                </select>
            </div>

            <div class="form-group">
                <label>Harga</label>
                <input type="number" name="harga">
            </div>

            <div class="form-group">
                <label>Biaya Pemesanan</label>
                <input type="number" name="biaya_pemesanan" value="0">
                <small style="color: gray;">*Biaya yang dikeluarkan setiap kali melakukan pemesanan (digunakan untuk perhitungan EOQ).</small>
            </div>

            <button type="submit" class="button">Simpan</button>
            <a href="/products" class="button button-secondary">Kembali</a>
        </form>
    </div>
@endsection