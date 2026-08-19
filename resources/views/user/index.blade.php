@extends('layouts.app')

@section('content')
    <div class="card">
        <h2>Manajemen Pengguna</h2>

        @if(session('success'))
            <p class="success">{{ session('success') }}</p>
        @endif

        @if(session('error'))
            <p style="color: red;">{{ session('error') }}</p>
        @endif

        <a href="/users/create" class="button">Tambah Pengguna</a>

        <br><br>

        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Cabang</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $user->name }}</td>
                        <td>{{ $user->email }}</td>
                        <td>
                            @if($user->role === 'superadmin')
                                Super Admin
                            @elseif($user->role === 'admin')
                                Admin
                            @else
                                User
                            @endif
                        </td>
                        <td>{{ $user->branch->nama_cabang ?? '-' }}</td>
                        <td>
                            @if($user->status === 'aktif')
                                <span style="color: green; font-weight: bold;">Aktif</span>
                            @else
                                <span style="color: red; font-weight: bold;">Nonaktif</span>
                            @endif
                        </td>
                        <td>
                            <a href="/users/{{ $user->id }}/edit" class="button">Edit</a>

                            <form action="/users/{{ $user->id }}" method="POST" style="display:inline;">
                                @csrf
                                @method('DELETE')

                                <button type="submit" class="button" style="background:#ef4444;" onclick="return confirm('Yakin mau hapus pengguna ini?')">
                                    Hapus
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">Belum ada data pengguna</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection