<?php

namespace App\Http\Controllers\Backend\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\RoomType;
use App\Models\ServicePhoto;
use App\Services\ServicePhotoOptimizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ServicePhotoController extends Controller
{
    public function __construct(private ServicePhotoOptimizer $optimizer)
    {
    }

    /**
     * Display global service photos from database.
     */
    public function index(Request $request)
    {
        $roomTypes = RoomType::orderBy('name')->get();
        $locations = Location::orderBy('name')->get();

        // Query photos with relations
        $photosQuery = ServicePhoto::with([
            'location:id,name',
            'roomType:id,name',
            'room:id,room_number',
            'uploader:id,name,email'
        ])->orderBy('created_at', 'desc');

        $photos = $photosQuery->get();

        // Calculate real stats
        $totalPhotos = $photos->count();
        $activePhotos = $photos->filter(fn ($p) => ! empty($p->file_path))->count();
        $archivedPhotos = $totalPhotos - $activePhotos;

        $totalBranches = $locations->count();
        $usedBranches = $photos->pluck('location_id')->filter()->unique()->count();

        // Photo count per room type
        $roomTypeCounts = [];
        foreach ($roomTypes as $type) {
            $roomTypeCounts[$type->id] = $photos->where('room_type_id', $type->id)->count();
        }

        // Format photo payload for frontend
        $photosPayload = $photos->map(function ($p) {
            $url = $p->accessible_url ?: asset('assets/default-room.jpg');

            return [
                'id'            => $p->id,
                'filename'      => $p->filename ?: ($p->original_name ?: 'photo_' . $p->id . '.jpg'),
                'original_name' => $p->original_name ?: $p->filename,
                'file_path'     => $p->file_path,
                'url'           => $url,
                'file_size'     => $p->formatted_size,
                'caption'       => $p->caption ?: 'Tidak ada deskripsi',
                'is_primary'    => (bool) $p->is_primary,
                'room_type_id'  => $p->room_type_id,
                'room_type'     => optional($p->roomType)->name ?? 'General',
                'location_id'   => $p->location_id,
                'location_name' => optional($p->location)->name ?? 'Semua Cabang',
                'room_id'       => $p->room_id,
                'room_number'   => optional($p->room)->room_number ? 'Room ' . optional($p->room)->room_number : null,
                'uploaded_by'   => optional($p->uploader)->name ?? 'System',
                'uploaded_at'   => $p->created_at ? $p->created_at->format('d M Y, H:i') : '-',
                'status'        => ! empty($p->file_path) ? 'active' : 'unused',
            ];
        })->values();

        return view('layouts.superadmin.content-photos', [
            'photos'          => $photosPayload,
            'roomTypes'       => $roomTypes,
            'locations'       => $locations,
            'stats'           => [
                'total'        => $totalPhotos,
                'active'       => $activePhotos,
                'archived'     => $archivedPhotos,
                'usedBranches' => "{$usedBranches}/{$totalBranches}",
            ],
            'roomTypeCounts'  => $roomTypeCounts,
        ]);
    }

    /**
     * Store new uploaded service photos (auto-optimized to WebP).
     */
    public function store(Request $request)
    {
        $request->validate([
            'photos'         => 'required|array|min:1',
            'photos.*'       => 'required|image|mimes:jpeg,jpg,png,webp|max:5120', // Max 5MB per file
            'room_type_id'   => 'nullable|exists:room_types,id',
            'location_id'    => 'nullable|exists:locations,id',
            'room_id'        => 'nullable|exists:rooms,id',
            'caption'        => 'nullable|string|max:255',
            'is_primary'     => 'nullable|boolean',
        ]);

        $uploadedCount = 0;
        $storedPaths = [];
        $user = auth()->user();

        try {
            DB::transaction(function () use ($request, $user, &$uploadedCount, &$storedPaths) {
                foreach ($request->file('photos') as $file) {
                    $originalName = $file->getClientOriginalName();
                    $stored = $this->optimizer->storeUploaded($file, 'service');
                    $storedPaths[] = $stored['file_path'];

                    $photo = ServicePhoto::create([
                        'room_id'       => $request->room_id,
                        'location_id'   => $request->location_id,
                        'room_type_id'  => $request->room_type_id,
                        'filename'      => $stored['filename'],
                        'original_name' => $originalName,
                        'file_path'     => $stored['file_path'],
                        'file_url'      => $stored['file_url'],
                        'file_size'     => $stored['file_size'],
                        'mime_type'     => $stored['mime_type'],
                        'caption'       => $request->caption,
                        'is_primary'    => $request->boolean('is_primary'),
                        'uploaded_by'   => $user ? $user->id : null,
                    ]);

                    if ($request->boolean('is_primary')) {
                        $photo->setAsPrimary();
                    }

                    $uploadedCount++;
                }
            });
        } catch (\Throwable $e) {
            foreach ($storedPaths as $path) {
                $this->optimizer->deleteStoredFile($path);
            }
            throw $e;
        }

        return redirect()->route('superadmin.content-management.photos')
            ->with('success', "Berhasil mengunggah {$uploadedCount} foto layanan baru!");
    }

    /**
     * Set a photo as primary.
     */
    public function setPrimary($id)
    {
        $photo = ServicePhoto::findOrFail($id);
        $photo->setAsPrimary();

        if (request()->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Foto telah dijadikan Primary Photo!']);
        }

        return redirect()->back()->with('success', 'Foto telah dijadikan Primary Photo!');
    }

    /**
     * Delete a service photo.
     */
    public function destroy($id)
    {
        $photo = ServicePhoto::findOrFail($id);
        $filePathToDelete = $photo->file_path;

        DB::transaction(function () use ($photo) {
            $photo->delete();
        });

        // Hapus file fisik setelah transaksi DB sukses
        $this->optimizer->deleteStoredFile($filePathToDelete);

        if (request()->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Foto berhasil dihapus!']);
        }

        return redirect()->back()->with('success', 'Foto berhasil dihapus!');
    }
}
