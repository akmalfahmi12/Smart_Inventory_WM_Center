<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BranchController extends Controller
{
    public function index(Request $request)
    {
        $branches = Branch::query()
            ->when($request->filled('q'), function ($query) use ($request) {
                $keyword = trim((string) $request->q);

                $query->where(function ($subQuery) use ($keyword) {
                    $subQuery->where('kode_cabang', 'like', "%{$keyword}%")
                        ->orWhere('nama_cabang', 'like', "%{$keyword}%")
                        ->orWhere('alamat', 'like', "%{$keyword}%");
                });
            })
            ->when(
                $request->filled('status') && in_array($request->status, ['aktif', 'nonaktif'], true),
                fn ($query) => $query->where('status', $request->status)
            )
            ->orderByDesc('status')
            ->orderBy('nama_cabang')
            ->get();

        return view('branches.index', [
            'branches' => $branches,
            'pageTitle' => 'Master Cabang',
            'title' => 'Master Cabang',
        ]);
    }

    public function create()
    {
        return view('branches.create', [
            'pageTitle' => 'Tambah Cabang',
            'title' => 'Tambah Cabang',
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode_cabang' => ['required', 'string', 'max:20', 'unique:branches,kode_cabang'],
            'nama_cabang' => ['required', 'string', 'max:150'],
            'alamat' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
        ], [
            'kode_cabang.unique' => 'Kode cabang sudah terdaftar.',
            'kode_cabang.required' => 'Kode cabang wajib diisi.',
            'nama_cabang.required' => 'Nama cabang wajib diisi.',
            'alamat.required' => 'Alamat cabang wajib diisi.',
        ]);

        $validated['kode_cabang'] = strtoupper(trim($validated['kode_cabang']));
        $validated['nama_cabang'] = trim($validated['nama_cabang']);
        $validated['alamat'] = trim($validated['alamat']);

        $branch = new Branch();
        $branch->kode_cabang = $validated['kode_cabang'];
        $branch->nama_cabang = $validated['nama_cabang'];
        $branch->alamat = $validated['alamat'];
        $branch->status = $validated['status'];
        $branch->save();

        return redirect()
            ->route('branches.index')
            ->with('success', 'Cabang berhasil ditambahkan.');
    }

    public function edit(Branch $branch)
    {
        return view('branches.edit', [
            'branch' => $branch,
            'pageTitle' => 'Edit Cabang',
            'title' => 'Edit Cabang',
        ]);
    }

    public function update(Request $request, Branch $branch)
    {
        $validated = $request->validate([
            'kode_cabang' => [
                'required',
                'string',
                'max:20',
                Rule::unique('branches', 'kode_cabang')->ignore($branch->id),
            ],
            'nama_cabang' => ['required', 'string', 'max:150'],
            'alamat' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
        ], [
            'kode_cabang.unique' => 'Kode cabang sudah terdaftar.',
            'kode_cabang.required' => 'Kode cabang wajib diisi.',
            'nama_cabang.required' => 'Nama cabang wajib diisi.',
            'alamat.required' => 'Alamat cabang wajib diisi.',
        ]);

        $validated['kode_cabang'] = strtoupper(trim($validated['kode_cabang']));
        $validated['nama_cabang'] = trim($validated['nama_cabang']);
        $validated['alamat'] = trim($validated['alamat']);

        $branch->kode_cabang = $validated['kode_cabang'];
        $branch->nama_cabang = $validated['nama_cabang'];
        $branch->alamat = $validated['alamat'];
        $branch->status = $validated['status'];
        $branch->save();

        return redirect()
            ->route('branches.index')
            ->with('success', 'Data cabang berhasil diperbarui.');
    }

    public function toggleStatus(Branch $branch)
    {
        $branch->status = $branch->status === 'aktif' ? 'nonaktif' : 'aktif';
        $branch->save();

        return redirect()
            ->route('branches.index')
            ->with(
                'success',
                $branch->status === 'aktif'
                    ? 'Cabang berhasil diaktifkan kembali.'
                    : 'Cabang berhasil dinonaktifkan.'
            );
    }
}
