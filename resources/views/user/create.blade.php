@extends('layouts.app')

@section('content')
    <div class="card">
        <h2>Tambah Pengguna</h2>

        @if($errors->any())
            <ul style="color: red;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        <form action="/users" method="POST">
            @csrf

            <div class="form-group">
                <label>Nama</label>
                <input type="text" name="name" value="{{ old('name') }}">
            </div>

            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" value="{{ old('email') }}">
            </div>

            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password">
            </div>

            <div class="form-group">
                <label>Role</label>
                <select name="role" style="width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 8px; margin-top: 6px;">
                    <option value="">-- Pilih Role --</option>

                    <option
                        value="user"
                        {{ old('role') === 'user' ? 'selected' : '' }}
                    >
                        User / Branch Coordinator
                    </option>

                    <option
                        value="admin"
                        {{ old('role') === 'admin' ? 'selected' : '' }}
                    >
                        Admin / General Affairs
                    </option>

                    <option
                        value="superadmin"
                        {{ old('role') === 'superadmin' ? 'selected' : '' }}
                    >
                        Super Admin / Head HRGA
                    </option>
                </select>
            </div>

            <div class="form-group">
                <label>Cabang</label>
                <select name="branch_id" style="width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 8px; margin-top: 6px;">
                    <option value="">-- Pilih Cabang --</option>
                    @foreach($branches as $branch)
                        <option value="{{ $branch->id }}" {{ old('branch_id') == $branch->id ? 'selected' : '' }}>
                            {{ $branch->nama_cabang }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label>Status</label>
                <select name="status" style="width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 8px; margin-top: 6px;">
                    <option value="aktif">Aktif</option>
                    <option value="nonaktif">Nonaktif</option>
                </select>
            </div>

            <button type="submit" class="button">Simpan</button>
            <a href="/users" class="button button-secondary">Kembali</a>
        </form>
    </div>
@endsection