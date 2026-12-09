<?php

namespace App\Http\Controllers\Backend\NotarisPanel;

use App\Constants\NotarisConstants;
use App\Http\Controllers\Controller;
use App\Models\NotarisServiceRequest;
use App\Repositories\Contracts\NotarisRepositoryInterface;
use App\Services\NotarisService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrderController extends Controller
{
    protected NotarisRepositoryInterface $notarisRepo;
    protected NotarisService $notarisService;

    public function __construct(
        NotarisRepositoryInterface $notarisRepo,
        NotarisService $notarisService
    ) {
        $this->notarisRepo = $notarisRepo;
        $this->notarisService = $notarisService;
    }

    /**
     * Display a listing of orders assigned to this Notaris.
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        $profile = $user->notarisProfile;

        if (!$profile) {
            return redirect()->route('dashboard.home')
                ->with('error', 'Profil rekanan Notaris tidak ditemukan.');
        }

        $filters = [
            'status' => $request->get('status'),
            'search' => $request->get('search'),
            'per_page' => $request->get('per_page', 10),
        ];

        $orders = $this->notarisRepo->getRequestsForNotaris($profile->id, $filters);

        // Status counts for tabs
        $reviewCount = NotarisServiceRequest::where('notaris_profile_id', $profile->id)->whereIn('status', ['review', 'waiting_approval'])->count();
        $statusCounts = [
            'all' => NotarisServiceRequest::where('notaris_profile_id', $profile->id)->count(),
            'assigned' => NotarisServiceRequest::where('notaris_profile_id', $profile->id)->where('status', 'assigned')->count(),
            'in_progress' => NotarisServiceRequest::where('notaris_profile_id', $profile->id)->where('status', 'in_progress')->count(),
            'review' => $reviewCount,
            'waiting_approval' => $reviewCount,
            'completed' => NotarisServiceRequest::where('notaris_profile_id', $profile->id)->where('status', 'completed')->count(),
        ];

        return view('layouts.notarispanel.orders.index', compact('profile', 'orders', 'filters', 'statusCounts'));
    }

    /**
     * Display the specified order details.
     */
    public function show($id)
    {
        $user = auth()->user();
        $profile = $user->notarisProfile;

        $order = NotarisServiceRequest::with([
            'service',
            'user',
            'branchLocation',
            'documents.uploader'
        ])
        ->where('notaris_profile_id', $profile->id)
        ->findOrFail($id);

        $inputDocuments = $order->documents->filter(fn($doc) => $doc->isInput());
        $outputDocuments = $order->documents->filter(fn($doc) => $doc->isOutput());

        return view('layouts.notarispanel.orders.show', compact('profile', 'order', 'inputDocuments', 'outputDocuments'));
    }

    /**
     * Start processing the order (transition from assigned to in_progress).
     */
    public function startOrder($id)
    {
        $user = auth()->user();
        $profile = $user->notarisProfile;

        $order = NotarisServiceRequest::where('notaris_profile_id', $profile->id)->findOrFail($id);

        if ($order->status === NotarisConstants::STATUS_ASSIGNED) {
            $order->update([
                'status'     => NotarisConstants::STATUS_IN_PROGRESS,
                'started_at' => now(),
            ]);

            return back()->with('success', 'Pengerjaan berkas ' . $order->order_number . ' telah resmi dimulai.');
        }

        return back()->with('info', 'Status berkas saat ini: ' . NotarisConstants::formatStatusLabel($order->status));
    }

    /**
     * Update order status progression (in_progress, review/waiting_approval, completed).
     */
    public function updateStatus(Request $request, $id)
    {
        $user = auth()->user();
        $profile = $user->notarisProfile;

        $order = NotarisServiceRequest::where('notaris_profile_id', $profile->id)->findOrFail($id);

        $request->validate([
            'status' => 'required|in:in_progress,review,waiting_approval,completed,cancelled',
            'notes'  => 'nullable|string|max:1000',
        ]);

        $rawStatus = $request->input('status');
        $newStatus = $rawStatus === 'waiting_approval' ? NotarisConstants::STATUS_REVIEW : $rawStatus;
        $notes = $request->input('notes');

        DB::beginTransaction();
        try {
            if ($newStatus === NotarisConstants::STATUS_COMPLETED) {
                // Must have at least 1 output document before completing
                $hasOutput = $order->documents()->where('type', 'output')->exists();
                if (!$hasOutput) {
                    return back()->with('error', 'Harap unggah minimal satu dokumen hasil legalitas (Akta/SK/Sertifikat) sebelum menyelesaikan pesanan.');
                }

                $this->notarisService->completeOrder($order->id, $user, $notes);
            } else {
                $updateData = ['status' => $newStatus];
                if ($notes) {
                    $updateData['notaris_notes'] = $notes;
                    if ($newStatus === NotarisConstants::STATUS_CANCELLED) {
                        $updateData['cancellation_reason'] = $notes;
                    }
                }
                if ($newStatus === NotarisConstants::STATUS_IN_PROGRESS && !$order->started_at) {
                    $updateData['started_at'] = now();
                }

                $order->update($updateData);
            }

            DB::commit();

            return back()->with('success', 'Status pesanan ' . $order->order_number . ' berhasil diperbarui ke "' . NotarisConstants::formatStatusLabel($newStatus) . '".');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating order status: ' . $e->getMessage());
            return back()->with('error', 'Gagal memperbarui status: ' . $e->getMessage());
        }
    }

    /**
     * Upload an output legal document (Akta, SK Kemenkumham, Sertifikat, dsb).
     * Supports single or multiple file uploads at once.
     */
    public function uploadOutput(Request $request, $id)
    {
        $user = auth()->user();
        $profile = $user->notarisProfile;

        $order = NotarisServiceRequest::where('notaris_profile_id', $profile->id)->findOrFail($id);

        $request->validate([
            'document_file'    => 'nullable|file|mimes:pdf,doc,docx,zip,jpg,jpeg,png|max:20480',
            'document_files'   => 'nullable|array',
            'document_files.*' => 'file|mimes:pdf,doc,docx,zip,jpg,jpeg,png|max:20480',
            'document_name'    => 'nullable|string|max:255',
            'notes'            => 'nullable|string|max:500',
        ]);

        $files = [];
        if ($request->hasFile('document_files')) {
            $files = $request->file('document_files');
        } elseif ($request->hasFile('document_file')) {
            $files = [$request->file('document_file')];
        }

        if (empty($files)) {
            return back()->with('error', 'Silakan pilih minimal satu berkas dokumen untuk diunggah.');
        }

        try {
            $baseName = $request->input('document_name') ?: 'Dokumen Legalitas';
            $isMulti = count($files) > 1;

            foreach ($files as $index => $file) {
                $docName = $isMulti ? ($baseName . ' (' . pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME) . ')') : $baseName;
                $this->notarisService->uploadDocument(
                    $order->id,
                    $file,
                    'output',
                    $docName,
                    $user,
                    $request->input('notes')
                );
            }

            // Otomatis majukan status ke 'review' (Review Dokumen) jika sebelumnya masih 'assigned' atau 'in_progress'
            if (in_array($order->status, [NotarisConstants::STATUS_ASSIGNED, NotarisConstants::STATUS_IN_PROGRESS])) {
                $order->update([
                    'status'     => NotarisConstants::STATUS_REVIEW,
                    'started_at' => $order->started_at ?? now(),
                ]);
            }

            $countMsg = count($files) . ' berkas dokumen';
            $msg = $order->status === NotarisConstants::STATUS_COMPLETED
                ? "{$countMsg} dokumen susulan berhasil diunggah dan terlampir pada berkas pesanan."
                : "{$countMsg} hasil legalitas berhasil diunggah. Status berkas otomatis diperbarui ke \"Review Dokumen\".";

            return back()->with('success', $msg);
        } catch (\Exception $e) {
            Log::error('Error uploading output document: ' . $e->getMessage());
            return back()->with('error', 'Gagal mengunggah dokumen: ' . $e->getMessage());
        }
    }

    /**
     * Verify customer input document (approve / reject).
     */
    public function verifyDocument(Request $request, $id, $docId)
    {
        $user = auth()->user();
        $profile = $user->notarisProfile;

        $order = NotarisServiceRequest::where('notaris_profile_id', $profile->id)->findOrFail($id);
        $doc = $order->documents()->findOrFail($docId);

        $request->validate([
            'status' => 'required|in:approved,rejected,pending',
            'notes'  => 'nullable|string|max:500',
        ]);

        $newStatus = $request->input('status');
        $notes = $request->input('notes');

        // Bisnis logic: Dokumen yang sudah lolos (ACC) tidak dapat ditolak
        if ($doc->status === 'approved' && $newStatus === 'rejected') {
            return back()->with('error', 'Dokumen yang telah disetujui (Lolos Verifikasi) tidak dapat ditolak.');
        }

        $doc->update([
            'status'      => $newStatus,
            'notes'       => $notes ?: $doc->notes,
            'verified_at' => now(),
            'verified_by' => $user->id,
        ]);

        // Jika pesanan masih berstatus 'assigned', otomatis ubah ke 'in_progress' karena berkas sedang aktif diverifikasi/dikerjakan
        if ($order->status === NotarisConstants::STATUS_ASSIGNED) {
            $order->update([
                'status'     => NotarisConstants::STATUS_IN_PROGRESS,
                'started_at' => now(),
            ]);
        }

        $statusLabel = match ($newStatus) {
            'approved' => 'LOLOS / Memenuhi Syarat',
            'rejected' => 'DITOLAK / Perlu Perbaikan',
            default    => 'Menunggu Verifikasi',
        };

        return back()->with('success', "Status dokumen \"{$doc->document_name}\" berhasil diverifikasi: {$statusLabel}.");
    }
}
