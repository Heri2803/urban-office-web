<?php

namespace App\Http\Controllers\Backend\NotarisPanel;

use App\Http\Controllers\Controller;
use App\Models\NotarisServiceDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    /**
     * Securely download a service document (input requirement or output result).
     */
    public function download($id)
    {
        $user = auth()->user();
        $doc = NotarisServiceDocument::with('serviceRequest')->findOrFail($id);
        $req = $doc->serviceRequest;

        // Authorization check:
        // Must be superadmin, admin, or the assigned Notaris, or the customer owner
        $isAssignedNotaris = $user->isNotaris() && $user->notaris_profile_id === $req->notaris_profile_id;
        $isCustomerOwner   = $user->id === $req->user_id;
        $isAdminOrSuper    = in_array($user->role, ['superadmin', 'admin']);

        if (!$isAssignedNotaris && !$isCustomerOwner && !$isAdminOrSuper) {
            abort(403, 'Anda tidak memiliki akses ke dokumen ini.');
        }

        if (!Storage::disk('public')->exists($doc->file_path)) {
            return back()->with('error', 'Berkas dokumen fisik tidak ditemukan di storage server.');
        }

        $extension = pathinfo($doc->file_path, PATHINFO_EXTENSION);
        $downloadFileName = $doc->document_name;
        if (!str_ends_with(strtolower($downloadFileName), '.' . strtolower($extension))) {
            $downloadFileName .= '.' . $extension;
        }

        return Storage::disk('public')->download($doc->file_path, $downloadFileName);
    }

    /**
     * Preview service document inline in browser (for PDF and images).
     */
    public function view($id)
    {
        $user = auth()->user();
        $doc = NotarisServiceDocument::with('serviceRequest')->findOrFail($id);
        $req = $doc->serviceRequest;

        // Authorization check:
        $isAssignedNotaris = $user->isNotaris() && $user->notaris_profile_id === $req->notaris_profile_id;
        $isCustomerOwner   = $user->id === $req->user_id;
        $isAdminOrSuper    = in_array($user->role, ['superadmin', 'admin']);

        if (!$isAssignedNotaris && !$isCustomerOwner && !$isAdminOrSuper) {
            abort(403, 'Anda tidak memiliki akses ke dokumen ini.');
        }

        if (!Storage::disk('public')->exists($doc->file_path)) {
            return back()->with('error', 'Berkas dokumen fisik tidak ditemukan di storage server.');
        }

        $filePath = Storage::disk('public')->path($doc->file_path);
        return response()->file($filePath, [
            'Content-Type' => $doc->mime_type ?: (file_exists($filePath) ? mime_content_type($filePath) : 'application/octet-stream'),
            'Content-Disposition' => 'inline; filename="' . ($doc->original_filename ?: basename($filePath)) . '"',
        ]);
    }
}
