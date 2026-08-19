<?php

namespace App\Http\Controllers;
use App\Models\ItemRequest;
use Illuminate\Http\Request;
class SuperAdminApprovalController extends Controller

{
    public function index()
    {
        $requests = ItemRequest::with([
                'user',
                'product',
                'branch',
                'escalator',
            ])

            // Hanya permintaan manual dari cabang
            ->where('source', 'manual')

            // Belum ada keputusan final
            ->where('status', 'pending')

            // Sudah ditinjau dan diajukan GA
            ->whereNotNull('escalated_at')

            ->orderByDesc('escalated_at')
            ->get();


        return view('superadmin.approvals.index', [
            'requests' => $requests,
            'pageTitle' => 'Persetujuan Permintaan',
            'title' => 'Persetujuan Permintaan',
        ]);
    }

    public function process(
        Request $request,
        ItemRequest $itemRequest
    )
    {
        $request->validate([
            'decision' => 'required|in:approve,reject',
        ]);


        /*
        |--------------------------------------------------------------------------
        | Hanya permintaan manual cabang
        |--------------------------------------------------------------------------
        */
        if ($itemRequest->source !== 'manual') {

            return back()->with(
                'error',
                'Hanya permintaan manual cabang yang dapat diproses oleh Super Admin.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | Harus sudah diajukan oleh General Affairs
        |--------------------------------------------------------------------------
        */
        if ($itemRequest->escalated_at === null) {

            return back()->with(
                'error',
                'Permintaan ini belum diajukan oleh General Affairs.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | Harus masih menunggu keputusan
        |--------------------------------------------------------------------------
        */
        if ($itemRequest->status !== 'pending') {

            return back()->with(
                'error',
                'Permintaan ini sudah pernah diproses.'
            );
        }


        $approved = $request->decision === 'approve';


        $decisionNote = $approved
            ? 'Permintaan disetujui oleh Super Admin.'
            : 'Permintaan ditolak oleh Super Admin.';


        $oldNote = trim(
            (string) $itemRequest->catatan_admin
        );


        $itemRequest->update([
            'status' => $approved
                ? 'approved'
                : 'rejected',

            'approved_by' => auth()->id(),

            'approved_at' => now(),

            'catatan_admin' => $oldNote !== ''
                ? $oldNote . ' ' . $decisionNote
                : $decisionNote,
        ]);


        if ($approved) {

            return redirect()
                ->route('superadmin.approvals.index')
                ->with(
                    'success',
                    'Permintaan berhasil disetujui dan siap diproses pada menu Pengadaan.'
                );
        }


        return redirect()
            ->route('superadmin.approvals.index')
            ->with(
                'success',
                'Permintaan berhasil ditolak.'
            );
    }
}