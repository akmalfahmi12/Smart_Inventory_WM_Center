<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserManagementController extends Controller
{
    public function index()
    {
        $users = User::with('branch')->latest()->get();

        return view('user.index', [
            'users' => $users,
            'pageTitle' => 'Manajemen Pengguna',
            'title' => 'Manajemen Pengguna',
        ]);
    }

    public function create()
    {
        $branches = Branch::where('status', 'aktif')->orderBy('nama_cabang')->get();

        return view('user.create', [
            'branches' => $branches,
            'pageTitle' => 'Tambah Pengguna',
            'title' => 'Tambah Pengguna',
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6',
            'role' => 'required|in:admin,user,superadmin',
            'cabang' => 'nullable',
            'status' => 'required|in:aktif,nonaktif',
            'branch_id' => 'nullable|exists:branches,id',
        ]);

        User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
            'cabang' => $request->cabang,
            'status' => $request->status,
            'branch_id' => $request->role === 'superadmin'
                ? null
                : $request->branch_id,
        ]);

        return redirect('/users')->with('success', 'Pengguna berhasil ditambahkan');
    }

    public function edit(User $user)
    {
        $branches = Branch::where('status', 'aktif')->orderBy('nama_cabang')->get();

        return view('user.edit', [
            'user' => $user,
            'branches' => $branches,
            'pageTitle' => 'Edit Pengguna',
            'title' => 'Edit Pengguna',
        ]);
    }

    public function update(Request $request, User $user)
    {
        $request->validate([
            'name' => 'required',
            'email' => [
                'required',
                'email',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'password' => 'nullable|min:6',
            'role' => 'required|in:admin,user,superadmin',
            'branch_id' => 'nullable|exists:branches,id',
            'status' => 'required|in:aktif,nonaktif',
        ]);

        $data = [
            'name' => $request->name,
            'email' => $request->email,
            'role' => $request->role,
            'branch_id' => $request->role === 'superadmin'
                ? null
                : $request->branch_id,
            'status' => $request->status,
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        return redirect('/users')->with('success', 'Pengguna berhasil diperbarui');
    }

    public function destroy(User $user)
    {
        if (auth()->id() === $user->id) {
            return redirect('/users')->with('error', 'Akun yang sedang login tidak boleh dihapus.');
        }

        $user->delete();

        return redirect('/users')->with('success', 'Pengguna berhasil dihapus');
    }
}