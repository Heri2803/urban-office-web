<?php
// app/Http/Controllers/Backend/Admin/ServicePhotoController.php

namespace App\Http\Controllers\Backend\Admin;

use App\Http\Controllers\Concerns\ScopesByLocation;
use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Scopes\LocationScope;
use App\Models\ServicePhoto;
use App\Services\ServicePhotoOptimizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ServicePhotoController extends Controller
{
    use ScopesByLocation;

    public function __construct(private ServicePhotoOptimizer $optimizer)
    {
    }

    /**
     * Serve stored service photo safely from storage/app/public/service-photos.
     */
    public function servePhoto(string $filename)
    {
        if (
            $filename !== basename($filename)
            || str_contains($filename, '..')
            || ! preg_match('/^[A-Za-z0-9._() -]+$/', $filename)
        ) {
            abort(404);
        }

        $baseDir = realpath(storage_path('app/public/service-photos'));
        $path = $baseDir ? realpath($baseDir . DIRECTORY_SEPARATOR . $filename) : false;

        if (! $path || ! is_file($path) || ! str_starts_with($path, $baseDir . DIRECTORY_SEPARATOR)) {
            abort(404);
        }

        $mimeType = mime_content_type($path) ?: 'application/octet-stream';

        return response()->file($path, [
            'Content-Type' => $mimeType,
            'Cache-Control' => 'public, max-age=86400',
            'Content-Length' => filesize($path),
        ]);
    }

    /**
     * Display a listing of the resource with filters
     */
    public function index(Request $request)
    {
        try {
            $query = ServicePhoto::withoutGlobalScope(LocationScope::class)
                ->with(['roomType', 'location', 'room'])
                ->orderBy('room_type_id')
                ->orderBy('room_id')
                ->orderBy('is_primary', 'desc')
                ->orderBy('created_at', 'desc');

            // Multi-branch isolation: admin terkunci ke cabangnya (fail-closed jika null), finance/superadmin bypass
            $this->applyLocationScope($query);

            // Filter tambahan location_id hanya efektif bagi user lintas-cabang (finance/superadmin)
            if ($request->filled('location_id') && $this->canBypassLocation()) {
                $query->where('location_id', $request->location_id);
            }

            // Filter by room type
            if ($request->filled('room_type_id')) {
                $query->where('room_type_id', $request->room_type_id);
            }

            // Filter by room
            if ($request->filled('room_id')) {
                $query->where('room_id', $request->room_id);
            }

            $photos = $query->get();

            return response()->json($photos);
        } catch (\Exception $e) {
            Log::error('Error loading photos: ' . $e->getMessage());
            return response()->json([
                'error' => 'Failed to load photos',
                'details' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get all locations with photo counts
     */
    public function getLocations(Request $request)
    {
        try {
            $query = Location::withoutGlobalScope(LocationScope::class)
                ->withCount(['servicePhotos' => function ($q) {
                    $q->withoutGlobalScope(LocationScope::class);
                }])
                ->orderBy('name');

            $this->applyLocationScope($query, 'id');

            return response()->json($query->get());
        } catch (\Exception $e) {
            Log::error('Error loading locations: ' . $e->getMessage());
            return response()->json([
                'error' => 'Failed to load locations',
                'details' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get all room types (with optional location filter)
     */
    public function getRoomTypes(Request $request)
    {
        try {
            $query = RoomType::query();

            // Jika minta semua room types (untuk modal upload & tabs)
            if ($request->has('all') && $request->boolean('all')) {
                $roomTypes = $query->orderBy('name')->get(['id', 'name']);
                return response()->json($roomTypes);
            }

            if ($this->canBypassLocation()) {
                if ($request->filled('location_id')) {
                    $query->whereHas('rooms', function ($q) use ($request) {
                        $q->where('location_id', $request->location_id);
                    });
                }
            } else {
                $locationId = $this->currentLocationId();
                if (is_null($locationId)) {
                    return response()->json([]);
                }

                $query->whereHas('rooms', function ($q) use ($locationId) {
                    $q->where('location_id', $locationId);
                });
            }

            $roomTypes = $query->orderBy('name')->get(['id', 'name']);

            return response()->json($roomTypes);
        } catch (\Exception $e) {
            Log::error('Error loading room types: ' . $e->getMessage());
            return response()->json([], 500);
        }
    }

    /**
     * Get rooms with filters and photo counts
     */
    public function getRooms(Request $request)
    {
        try {
            $query = Room::with([
                'roomType',
                'location' => fn ($q) => $q->withoutGlobalScope(LocationScope::class),
            ]);

            $this->applyLocationScope($query);

            if ($request->filled('location_id') && $this->canBypassLocation()) {
                $query->where('location_id', $request->location_id);
            }

            // Handle NULL room_type_id (ruangan multi-purpose)
            if ($request->has('room_type_id')) {
                $roomTypeId = $request->room_type_id;

                if ($roomTypeId === 'null' || $roomTypeId === null) {
                    $query->whereNull('room_type_id');
                } elseif ($roomTypeId !== '') {
                    $query->where('room_type_id', $roomTypeId);
                }
            }

            $rooms = $query->withCount(['servicePhotos' => function ($q) {
                    $q->withoutGlobalScope(LocationScope::class);
                }])
                ->orderBy('room_number')
                ->get()
                ->map(function ($room) {
                    $roomTypeName = $room->roomType ? $room->roomType->name : 'General';
                    $locationName = $room->location ? $room->location->name : 'N/A';

                    return [
                        'id' => $room->id,
                        'room_number' => $room->room_number,
                        'room_type_id' => $room->room_type_id,
                        'room_type_name' => $roomTypeName,
                        'location_id' => $room->location_id,
                        'location_name' => $locationName,
                        'floor' => $room->floor,
                        'capacity' => $room->capacity,
                        'status' => $room->status,
                        'service_photos_count' => $room->service_photos_count ?? 0,
                        'display_name' => "{$room->room_number} - {$roomTypeName}",
                        'is_general' => is_null($room->room_type_id),
                    ];
                });

            return response()->json($rooms);
        } catch (\Exception $e) {
            Log::error('Error loading rooms: ' . $e->getMessage());
            return response()->json([
                'error' => 'Failed to load rooms',
                'details' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Store a newly created resource in storage
     */
    public function store(Request $request)
    {
        $request->validate([
            'location_id' => 'required|exists:locations,id',
            'room_type_id' => 'required|exists:room_types,id',
            'room_id' => 'nullable|exists:rooms,id',
            'photo' => 'required|image|mimes:jpeg,png,jpg,webp|max:5120',
            'caption' => 'nullable|string|max:500',
        ]);

        $this->authorizeLocationId($request->location_id);

        $storedFilePath = null;

        try {
            DB::beginTransaction();

            if ($request->filled('room_id')) {
                $roomError = $this->validateRoomConsistency(
                    (int) $request->room_id,
                    (int) $request->location_id,
                    (int) $request->room_type_id
                );
                if ($roomError !== null) {
                    DB::rollBack();
                    return $roomError;
                }
            }

            $file = $request->file('photo');
            $stored = $this->optimizer->storeUploaded($file);
            $storedFilePath = $stored['file_path'];

            $query = ServicePhoto::withoutGlobalScope(LocationScope::class)
                ->where('location_id', $request->location_id)
                ->where('room_type_id', $request->room_type_id);

            if ($request->filled('room_id')) {
                $query->where('room_id', $request->room_id);
            } else {
                $query->whereNull('room_id');
            }

            $isFirstPhoto = $query->count() === 0;

            $photo = ServicePhoto::create([
                'location_id' => $request->location_id,
                'room_type_id' => $request->room_type_id,
                'room_id' => $request->room_id,
                'filename' => $stored['filename'],
                'original_name' => $file->getClientOriginalName(),
                'file_path' => $stored['file_path'],
                'file_url' => $stored['file_url'],
                'file_size' => $stored['file_size'],
                'mime_type' => $stored['mime_type'],
                'caption' => $request->caption,
                'is_primary' => $isFirstPhoto,
                'uploaded_by' => auth()->id(),
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'photo' => $photo->load(['roomType', 'location', 'room']),
                'message' => 'Photo uploaded successfully',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            if ($storedFilePath) {
                $this->optimizer->deleteStoredFile($storedFilePath);
            }

            Log::error('Upload photo error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to upload photo: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update the specified resource in storage
     */
    public function update(Request $request, int $servicePhoto)
    {
        $photo = ServicePhoto::withoutGlobalScope(LocationScope::class)->findOrFail($servicePhoto);
        $this->authorizeLocationId($photo->location_id);

        $validatedData = $request->validate([
            'filename' => 'required|string|max:255',
            'caption' => 'nullable|string',
            'is_primary' => 'sometimes|boolean',
            'new_photo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'room_id' => 'sometimes|nullable|exists:rooms,id',
        ]);

        $oldFilePath = $photo->file_path;
        $newFilePath = null;

        try {
            DB::beginTransaction();

            $oldRoomId = $photo->room_id;

            // Handle new file upload if provided (tulis file WebP baru dulu; hapus file lama SETELAH commit)
            if ($request->hasFile('new_photo')) {
                $file = $request->file('new_photo');
                $stored = $this->optimizer->storeUploaded($file);
                $newFilePath = $stored['file_path'];

                $photo->update([
                    'filename' => $stored['filename'],
                    'original_name' => $file->getClientOriginalName(),
                    'file_path' => $stored['file_path'],
                    'file_url' => $stored['file_url'],
                    'file_size' => $stored['file_size'],
                    'mime_type' => $stored['mime_type'],
                    'caption' => $validatedData['caption'] ?? $photo->caption,
                ]);
            } else {
                $photo->update([
                    'filename' => $validatedData['filename'],
                    'caption' => $validatedData['caption'] ?? $photo->caption,
                ]);
            }

            // Handle pemindahan foto ke ruangan lain (room reassignment)
            $roomChanged = false;
            if ($request->has('room_id')) {
                $newRoomId = $request->input('room_id');
                $newRoomId = ($newRoomId === '' || $newRoomId === null) ? null : (int) $newRoomId;

                if ($newRoomId !== $oldRoomId) {
                    if ($newRoomId !== null) {
                        $roomError = $this->validateRoomConsistency(
                            $newRoomId,
                            (int) $photo->location_id,
                            (int) $photo->room_type_id
                        );
                        if ($roomError !== null) {
                            DB::rollBack();
                            if ($newFilePath) {
                                $this->optimizer->deleteStoredFile($newFilePath);
                            }
                            return $roomError;
                        }
                    }

                    $photo->update(['room_id' => $newRoomId]);
                    $roomChanged = true;
                }
            }

            // Handle primary photo setting
            $isPrimary = filter_var($request->input('is_primary', false), FILTER_VALIDATE_BOOLEAN);

            if ($isPrimary && ! $photo->is_primary) {
                $query = ServicePhoto::withoutGlobalScope(LocationScope::class)
                    ->where('location_id', $photo->location_id)
                    ->where('room_type_id', $photo->room_type_id);

                if ($photo->room_id) {
                    $query->where('room_id', $photo->room_id);
                } else {
                    $query->whereNull('room_id');
                }

                $query->where('id', '!=', $photo->id)
                    ->update(['is_primary' => false]);

                $photo->update(['is_primary' => true]);
            } elseif (! $isPrimary && $photo->is_primary) {
                $photo->update(['is_primary' => false]);
            }

            if ($roomChanged) {
                $this->normalizePrimary($photo->location_id, $photo->room_type_id, $oldRoomId);
                $this->normalizePrimary($photo->location_id, $photo->room_type_id, $photo->room_id);
            }

            DB::commit();

            // Hapus file fisik lama HANYA setelah DB berhasil commit agar aman terhadap rollback
            if ($newFilePath && $oldFilePath && $oldFilePath !== $newFilePath) {
                $this->optimizer->deleteStoredFile($oldFilePath);
            }

            return response()->json([
                'success' => true,
                'message' => 'Photo updated successfully',
                'photo' => $photo->fresh()->load(['roomType', 'location', 'room']),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            if ($newFilePath) {
                $this->optimizer->deleteStoredFile($newFilePath);
            }

            Log::error('Update photo error: ' . $e->getMessage(), [
                'photo_id' => $photo->id,
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update photo: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Set photo as primary
     */
    public function setPrimary(int $servicePhoto)
    {
        $photo = ServicePhoto::withoutGlobalScope(LocationScope::class)->findOrFail($servicePhoto);
        $this->authorizeLocationId($photo->location_id);

        try {
            DB::beginTransaction();

            $query = ServicePhoto::withoutGlobalScope(LocationScope::class)
                ->where('location_id', $photo->location_id)
                ->where('room_type_id', $photo->room_type_id);

            if ($photo->room_id) {
                $query->where('room_id', $photo->room_id);
            } else {
                $query->whereNull('room_id');
            }

            $query->where('id', '!=', $photo->id)
                ->update(['is_primary' => false]);

            $photo->update(['is_primary' => true]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Photo set as primary successfully',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Set primary error: ' . $e->getMessage(), [
                'photo_id' => $photo->id,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to set primary photo: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage
     */
    public function destroy(int $servicePhoto)
    {
        $photo = ServicePhoto::withoutGlobalScope(LocationScope::class)->findOrFail($servicePhoto);
        $this->authorizeLocationId($photo->location_id);

        try {
            DB::beginTransaction();

            $roomTypeId = $photo->room_type_id;
            $locationId = $photo->location_id;
            $roomId = $photo->room_id;
            $wasPrimary = $photo->is_primary;
            $filePathToDelete = $photo->file_path;

            $photo->delete();

            if ($wasPrimary) {
                $query = ServicePhoto::withoutGlobalScope(LocationScope::class)
                    ->where('location_id', $locationId)
                    ->where('room_type_id', $roomTypeId);

                if ($roomId) {
                    $query->where('room_id', $roomId);
                } else {
                    $query->whereNull('room_id');
                }

                $newPrimary = $query->orderBy('created_at', 'asc')->first();
                if ($newPrimary) {
                    $newPrimary->update(['is_primary' => true]);
                }
            }

            DB::commit();

            // Hapus file fisik setelah DB commit sukses
            $this->optimizer->deleteStoredFile($filePathToDelete);

            return response()->json([
                'success' => true,
                'message' => 'Photo deleted successfully',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Delete photo error: ' . $e->getMessage(), [
                'photo_id' => $photo->id,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to delete photo: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Validasi konsistensi room_id terhadap location_id dan room_type_id (termasuk ruangan multi-purpose).
     */
    private function validateRoomConsistency(int $roomId, int $locationId, int $roomTypeId)
    {
        $room = Room::find($roomId);
        if (! $room) {
            return response()->json([
                'success' => false,
                'message' => 'Ruangan tidak ditemukan',
            ], 404);
        }

        if ((int) $room->location_id !== $locationId) {
            return response()->json([
                'success' => false,
                'message' => 'Ruangan tidak berada di lokasi yang dipilih',
            ], 422);
        }

        if (! $room->supportsRoomType($roomTypeId)) {
            return response()->json([
                'success' => false,
                'message' => 'Ruangan tidak sesuai dengan tipe ruangan yang dipilih',
            ], 422);
        }

        return null;
    }

    /**
     * Pastikan sebuah scope (location + room_type + room) punya TEPAT SATU primary.
     */
    private function normalizePrimary($locationId, $roomTypeId, $roomId)
    {
        $query = ServicePhoto::withoutGlobalScope(LocationScope::class)
            ->where('location_id', $locationId)
            ->where('room_type_id', $roomTypeId);

        if ($roomId) {
            $query->where('room_id', $roomId);
        } else {
            $query->whereNull('room_id');
        }

        $photos = $query->orderBy('created_at', 'asc')->orderBy('id', 'asc')->get();

        if ($photos->isEmpty()) {
            return;
        }

        $primaries = $photos->where('is_primary', true);

        if ($primaries->count() === 0) {
            $photos->first()->update(['is_primary' => true]);
        } elseif ($primaries->count() > 1) {
            $keepId = $primaries->first()->id;
            ServicePhoto::withoutGlobalScope(LocationScope::class)
                ->whereIn('id', $primaries->pluck('id'))
                ->where('id', '!=', $keepId)
                ->update(['is_primary' => false]);
        }
    }

    /**
     * Bulk upload multiple photos
     */
    public function bulkUpload(Request $request)
    {
        $request->validate([
            'location_id' => 'required|exists:locations,id',
            'room_type_id' => 'required|exists:room_types,id',
            'room_id' => 'nullable|exists:rooms,id',
            'photos' => 'required|array|min:1',
            'photos.*' => 'image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        $this->authorizeLocationId($request->location_id);

        $storedPaths = [];

        try {
            DB::beginTransaction();

            $uploadedPhotos = [];
            $locationId = (int) $request->location_id;
            $roomTypeId = (int) $request->room_type_id;
            $roomId = $request->filled('room_id') ? (int) $request->room_id : null;

            if ($roomId !== null) {
                $roomError = $this->validateRoomConsistency($roomId, $locationId, $roomTypeId);
                if ($roomError !== null) {
                    DB::rollBack();
                    return $roomError;
                }
            }

            $query = ServicePhoto::withoutGlobalScope(LocationScope::class)
                ->where('location_id', $locationId)
                ->where('room_type_id', $roomTypeId);

            if ($roomId) {
                $query->where('room_id', $roomId);
            } else {
                $query->whereNull('room_id');
            }

            $hasExistingPhotos = $query->exists();

            foreach ($request->file('photos') as $file) {
                $stored = $this->optimizer->storeUploaded($file);
                $storedPaths[] = $stored['file_path'];

                $photo = ServicePhoto::create([
                    'location_id' => $locationId,
                    'room_type_id' => $roomTypeId,
                    'room_id' => $roomId,
                    'filename' => $stored['filename'],
                    'original_name' => $file->getClientOriginalName(),
                    'file_path' => $stored['file_path'],
                    'file_url' => $stored['file_url'],
                    'file_size' => $stored['file_size'],
                    'mime_type' => $stored['mime_type'],
                    'caption' => '',
                    'is_primary' => ! $hasExistingPhotos,
                    'uploaded_by' => auth()->id(),
                ]);

                $uploadedPhotos[] = $photo;
                $hasExistingPhotos = true;
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'photos' => $uploadedPhotos,
                'message' => count($uploadedPhotos) . ' photos uploaded successfully',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            foreach ($storedPaths as $path) {
                $this->optimizer->deleteStoredFile($path);
            }

            Log::error('Bulk upload error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to upload photos: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get photo statistics (scoped by branch)
     */
    public function getStats(Request $request)
    {
        try {
            $photosQuery = ServicePhoto::withoutGlobalScope(LocationScope::class);
            $this->applyLocationScope($photosQuery);

            $locationsQuery = Location::withoutGlobalScope(LocationScope::class)
                ->withCount(['servicePhotos' => fn ($q) => $q->withoutGlobalScope(LocationScope::class)]);
            $this->applyLocationScope($locationsQuery, 'id');

            $roomsQuery = Room::query();
            $this->applyLocationScope($roomsQuery);

            $stats = [
                'total_photos' => $photosQuery->count(),
                'total_locations' => $locationsQuery->count(),
                'total_rooms' => $roomsQuery->count(),
                'total_room_types' => RoomType::count(),
                'photos_by_location' => $locationsQuery->get(),
                'photos_by_room_type' => RoomType::withCount(['photos' => function ($q) {
                    $q->withoutGlobalScope(LocationScope::class);
                    $this->applyLocationScope($q);
                }])->get(),
            ];

            if ($request->filled('location_id')) {
                $this->authorizeLocationId($request->location_id);
                $stats['location_details'] = Location::withoutGlobalScope(LocationScope::class)
                    ->withCount(['servicePhotos' => fn ($q) => $q->withoutGlobalScope(LocationScope::class)])
                    ->with(['servicePhotos' => function ($query) {
                        $query->withoutGlobalScope(LocationScope::class)
                            ->with(['roomType', 'room'])
                            ->limit(10);
                    }])
                    ->find($request->location_id);
            }

            return response()->json([
                'success' => true,
                'stats' => $stats,
            ]);
        } catch (\Exception $e) {
            Log::error('Get stats error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to get statistics',
            ], 500);
        }
    }
}
