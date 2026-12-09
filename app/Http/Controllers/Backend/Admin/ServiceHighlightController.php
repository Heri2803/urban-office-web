<?php

namespace App\Http\Controllers\Backend\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ScopesByLocation;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\ServiceHighlight;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceHighlightController extends Controller
{
    use ScopesByLocation;

    /**
     * Get initial data for service highlights page
     */
    public function getInitialData(): JsonResponse
    {
        try {
            $roomTypes = RoomType::with(['rooms' => function ($query) {
                $query->active()->orderBy('room_number');
                $this->applyLocationScope($query);
            }])->active()->get();

            $highlights = ServiceHighlight::with(['roomTypes', 'rooms'])
                ->ordered()
                ->get();

            $rooms = $this->applyLocationScope(Room::active()->with('roomType'))->get();

            return response()->json([
                'success' => true,
                'data' => [
                    'roomTypes' => $roomTypes,
                    'highlights' => $highlights,
                    'rooms' => $rooms,
                ],
            ]);
        } catch (\Exception $e) {
            \Log::error('=== ERROR in getInitialData ===');
            \Log::error('Message: ' . $e->getMessage());
            \Log::error('File: ' . $e->getFile() . ':' . $e->getLine());

            return response()->json([
                'success' => false,
                'message' => 'Failed to load data',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Display a listing of highlights
     */
    public function index(): JsonResponse
    {
        return $this->getInitialData();
    }

    /**
     * Store a newly created highlight
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'description' => 'nullable|string',
                'is_active' => 'boolean',
                'show_in_all_services' => 'boolean',
                'selected_room_types' => 'nullable|array',
                'selected_room_types.*' => 'exists:room_types,id',
                'selected_rooms' => 'nullable|array',
                'selected_rooms.*' => 'exists:rooms,id',
            ]);

            // Create highlight
            $highlight = ServiceHighlight::create([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'is_active' => $validated['is_active'] ?? true,
                'show_in_all_services' => $validated['show_in_all_services'] ?? false,
                'sort_order' => (int) ServiceHighlight::max('sort_order') + 1,
            ]);

            // Attach room types if not showing in all services
            if (!$highlight->show_in_all_services && !empty($validated['selected_room_types'])) {
                $highlight->roomTypes()->sync($validated['selected_room_types']);
            }

            // Attach specific rooms if provided
            if (!$highlight->show_in_all_services && !empty($validated['selected_rooms'])) {
                if ($this->canBypassLocation()) {
                    $highlight->rooms()->sync($validated['selected_rooms']);
                } else {
                    $currentAdminLocationId = $this->currentLocationId();
                    $allowedRoomIds = Room::where('location_id', $currentAdminLocationId)
                        ->whereIn('id', $validated['selected_rooms'])
                        ->pluck('id')
                        ->toArray();
                    $highlight->rooms()->sync($allowedRoomIds);
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Highlight created successfully',
                'highlight' => $highlight->load(['roomTypes', 'rooms']),
            ]);

        } catch (\Exception $e) {
            \Log::error('Store highlight error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to create highlight',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Display the specified highlight
     */
    public function show(ServiceHighlight $serviceHighlight): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $serviceHighlight->load(['roomTypes', 'rooms']),
        ]);
    }

    /**
     * Update the specified highlight
     */
    public function update(Request $request, ServiceHighlight $serviceHighlight): JsonResponse
    {
        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'description' => 'nullable|string',
                'is_active' => 'boolean',
                'show_in_all_services' => 'boolean',
                'selected_room_types' => 'nullable|array',
                'selected_room_types.*' => 'exists:room_types,id',
                'selected_rooms' => 'nullable|array',
                'selected_rooms.*' => 'exists:rooms,id',
            ]);

            // Update highlight
            $serviceHighlight->update([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'is_active' => $validated['is_active'] ?? true,
                'show_in_all_services' => $validated['show_in_all_services'] ?? false,
            ]);

            // Sync room types
            if ($serviceHighlight->show_in_all_services) {
                $serviceHighlight->roomTypes()->detach();
                $serviceHighlight->rooms()->detach();
            } else {
                $serviceHighlight->roomTypes()->sync($validated['selected_room_types'] ?? []);

                // Sync rooms, preserving rooms from other branches for regular admins
                if ($this->canBypassLocation()) {
                    $serviceHighlight->rooms()->sync($validated['selected_rooms'] ?? []);
                } else {
                    $currentAdminLocationId = $this->currentLocationId();
                    $otherBranchRoomIds = $serviceHighlight->rooms()
                        ->where('location_id', '!=', $currentAdminLocationId)
                        ->pluck('rooms.id')
                        ->toArray();
                    $newBranchRoomIds = Room::where('location_id', $currentAdminLocationId)
                        ->whereIn('id', $validated['selected_rooms'] ?? [])
                        ->pluck('id')
                        ->toArray();
                    $serviceHighlight->rooms()->sync(array_merge($otherBranchRoomIds, $newBranchRoomIds));
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Highlight updated successfully',
                'highlight' => $serviceHighlight->load(['roomTypes', 'rooms']),
            ]);

        } catch (\Exception $e) {
            \Log::error('Update highlight error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to update highlight',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Remove the specified highlight
     */
    public function destroy(ServiceHighlight $serviceHighlight): JsonResponse
    {
        try {
            $serviceHighlight->roomTypes()->detach();
            $serviceHighlight->rooms()->detach();
            $serviceHighlight->delete();

            return response()->json([
                'success' => true,
                'message' => 'Highlight deleted successfully',
            ]);

        } catch (\Exception $e) {
            \Log::error('Delete highlight error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to delete highlight',
            ]);
        }
    }

    /**
     * Toggle highlight active status
     */
    public function toggleStatus(ServiceHighlight $serviceHighlight): JsonResponse
    {
        try {
            $serviceHighlight->update([
                'is_active' => !$serviceHighlight->is_active,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Status updated successfully',
                'is_active' => $serviceHighlight->is_active,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update status',
            ], 500);
        }
    }

    /**
     * Reorder highlights
     */
    public function reorder(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'order' => 'required|array',
                'order.*.id' => 'required|exists:service_highlights,id',
                'order.*.sort_order' => 'required|integer',
            ]);

            foreach ($request->order as $item) {
                ServiceHighlight::where('id', $item['id'])
                    ->update(['sort_order' => $item['sort_order']]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Order updated successfully',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update order',
            ], 500);
        }
    }
}