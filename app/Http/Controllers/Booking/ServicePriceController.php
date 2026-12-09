<?php
namespace App\Http\Controllers\Booking;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\ServicePrice;
use App\Models\RoomType;
use App\Models\ServiceHighlight;  // ← INI YANG PERLU DITAMBAHKAN
use App\Models\ServiceCategory;


class ServicePriceController extends Controller
{
    // get private office and meeting room
    public function getServicePrice(Request $request)
{
    $roomTypeId = $request->input('room_type_id');
    $roomId = $request->input('room_id'); // ✅ Tambahkan ini
    $locationId = $request->filled('location_id') && is_numeric($request->input('location_id'))
        ? (int) $request->input('location_id')
        : null;
    $serviceCategoryId = $request->input('service_category_id');
    $durationType = $request->input('duration_type');
    $duration = $request->input('duration');
    $coffeeBreakOption = $request->input('coffee_break_option');
    $people = request('people');
    
    // Logika otomatis pilih kategori HANYA untuk Meeting Room (room_type_id = 2)
    if ($roomTypeId == 2 && $people > 6) {
        $serviceCategoryId = 2; 
    }
    
    $query = DB::table('service_prices')
        ->select('id', 'location_id', 'base_price', 'coffee_break_price', 'deposit', 'duration_type', 'duration')
        ->whereNull('deleted_at')
        ->where(function ($q) {
            $q->whereNull('request_status')
              ->orWhereIn('request_status', ['active', 'approved']);
        })
        ->where('room_type_id', $roomTypeId)
        ->where('duration_type', $durationType) 
        ->where('duration', $duration);
    
    // ✅ Filter berdasarkan room_id jika tersedia
    if (!empty($roomId)) {
        $query->where('room_id', $roomId);
    } elseif ($locationId !== null) {
        // Prioritas 3 lapis: Cabang dipilih -> Global (NULL) -> Default Merr (location_id = 1)
        $query->where(function ($locQ) use ($locationId) {
            $locQ->where('location_id', $locationId)
                 ->orWhereNull('location_id')
                 ->orWhere('location_id', 1);
        })->orderByRaw(
            'CASE WHEN location_id = ? THEN 1 WHEN location_id IS NULL THEN 2 WHEN location_id = 1 THEN 3 ELSE 4 END ASC',
            [$locationId]
        );
    }
    
    // service_category_id HANYA untuk Meeting Room
    if ($roomTypeId == 2) {
        $query->where('service_category_id', $serviceCategoryId);
    }
    
    if (!empty($coffeeBreakOption)) {
        $cbStr = trim((string) $coffeeBreakOption);
        if (in_array(strtolower($cbStr), ['1', '1x'], true)) {
            $query->whereIn('coffee_break_option', ['1', '1x', '1X']);
        } elseif (in_array(strtolower($cbStr), ['2', '2x'], true)) {
            $query->whereIn('coffee_break_option', ['2', '2x', '2X']);
        } else {
            $query->where('coffee_break_option', $cbStr);
        }
    } else {
        $query->orderByRaw("CASE WHEN coffee_break_option IS NULL OR coffee_break_option IN ('', '0') THEN 0 ELSE 1 END ASC");
    }
    
    $price = $query->first();
    
    if (!$price) {
        return response()->json(['message' => 'Data tidak ditemukan'], 404);
    }
    
    return response()->json($price);
}
    
    // Ambil semua paket untuk Virtual Office (room_type_id = 5)
    public function getVirtualOfficePackages(\Illuminate\Http\Request $request)
    {
        $locationId = $request->query('location_id');

        $packages = ServicePrice::with('category')
            ->where('room_type_id', 5)
            ->where('request_status', 'active')
            ->when($locationId, function ($q) use ($locationId) {
                $q->where('location_id', $locationId);
            }, function ($q) {
                $q->where(function ($sub) {
                    $sub->where('location_id', 1)->orWhereNull('location_id');
                });
            })
            ->orderBy('base_price', 'asc')
            ->get([
                'id', 
                'location_id',
                'service_category_id', 
                'base_price', 
                'previous_price',
                'deposit', 
                'duration_type', 
                'duration'
            ]);
    
        // Fallback: Jika suatu cabang belum memiliki setup harga spesifik di DB,
        // gunakan paket standar reguler (Starter, Luxury, Priority) dari lokasi 1 agar dropdown tidak kosong
        if ($packages->isEmpty() && $locationId) {
            $packages = ServicePrice::with('category')
                ->where('room_type_id', 5)
                ->where('request_status', 'active')
                ->where('location_id', 1)
                ->whereIn('service_category_id', [3, 4, 5])
                ->orderBy('base_price', 'asc')
                ->get([
                    'id', 
                    'location_id',
                    'service_category_id', 
                    'base_price', 
                    'previous_price',
                    'deposit', 
                    'duration_type', 
                    'duration'
                ]);
        }
    
        if ($packages->isEmpty()) {
            return response()->json([
                'success' => true,
                'data' => [],
            ]);
        }
    
        $formatted = $packages->map(function ($item) {
            $catName = $item->category->name ?? 'Tanpa Nama';

            // Highlights dinamis sesuai benefit paket VO
            $highlights = [];
            $lowerCat = strtolower(trim($catName));
            if (str_contains($lowerCat, 'business')) {
                $highlights = [
                    ['id' => 1, 'name' => 'Alamat Domisili Bisnis Prestisius (Alamat Saja)'],
                    ['id' => 2, 'name' => 'Layanan Penerimaan Surat & Paket'],
                ];
            } elseif (str_contains($lowerCat, 'starter')) {
                $highlights = [
                    ['id' => 1, 'name' => 'Alamat Domisili Bisnis Prestisius'],
                    ['id' => 2, 'name' => 'Bonus Meeting Room 4 Jam / Bulan'],
                    ['id' => 3, 'name' => 'Website Company Profile'],
                ];
            } elseif (str_contains($lowerCat, 'luxury')) {
                $highlights = [
                    ['id' => 1, 'name' => 'Alamat Domisili Bisnis Prestisius'],
                    ['id' => 2, 'name' => 'Bonus Meeting Room 4 Jam / Bulan'],
                    ['id' => 3, 'name' => 'Website Company Profile'],
                ];
            } elseif (str_contains($lowerCat, 'priority')) {
                $highlights = [
                    ['id' => 1, 'name' => 'Alamat Domisili Bisnis Prestisius'],
                    ['id' => 2, 'name' => 'Bonus Meeting Room 8 Jam / Bulan'],
                    ['id' => 3, 'name' => 'Free Coworking Space 1 Orang'],
                    ['id' => 4, 'name' => 'Website Company Profile'],
                ];
            }

            return [
                'id' => $item->id,
                'location_id' => $item->location_id,
                'value' => strtolower(str_replace(' ', '_', $catName)),
                'name' => $catName,
                'service_category_id' => $item->service_category_id,
                'duration_type' => $item->duration_type,
                'duration' => $item->duration,
                'base_price' => (float) $item->base_price,
                'previous_price' => $item->previous_price ? (float) $item->previous_price : null,
                'deposit' => (float) ($item->deposit ?? 0),
                'highlights' => $highlights,
            ];
        });
    
        return response()->json([
            'success' => true,
            'data' => $formatted,
        ]);
    }
    
    /**
     * Prioritas 3 lapis per slot paket:
     * 1. Tarif khusus cabang yang dipilih (location_id = $locationId)
     * 2. Tarif Global (location_id IS NULL)
     * 3. Tarif default Urban Office - Merr (location_id = 1)
     */
    private function resolveBranchPricesWithFallback($rows, ?int $locationId, callable $slotKeyResolver)
    {
        $selectedBySlot = [];

        foreach ($rows as $row) {
            $rowLoc = $row->location_id !== null ? (int) $row->location_id : null;

            if ($locationId !== null) {
                if ($rowLoc === $locationId) {
                    $priority = 1;
                } elseif ($rowLoc === null) {
                    $priority = 2;
                } elseif ($rowLoc === 1) {
                    $priority = 3;
                } else {
                    continue; // Abaikan tarif khusus cabang lain
                }
            } else {
                if ($rowLoc === null) {
                    $priority = 1;
                } elseif ($rowLoc === 1) {
                    $priority = 2;
                } else {
                    $priority = 3;
                }
            }

            $slotKey = $slotKeyResolver($row);
            if (!isset($selectedBySlot[$slotKey]) || $priority < $selectedBySlot[$slotKey]['priority']) {
                $selectedBySlot[$slotKey] = [
                    'priority' => $priority,
                    'row'      => $row,
                ];
            }
        }

        return collect($selectedBySlot)->pluck('row')->values();
    }

    //Ambil semua paket untuk Coworking Space (room_type_id = 3)
    public function getCoworkingPasses(Request $request)
    {
        $locationId = $request->filled('location_id') && is_numeric($request->query('location_id'))
            ? (int) $request->query('location_id')
            : null;

        $rawPasses = \App\Models\ServicePrice::withoutGlobalScope(\App\Models\Scopes\LocationScope::class)
            ->where('room_type_id', 3)
            ->where(function ($q) {
                $q->whereNull('request_status')
                  ->orWhereIn('request_status', ['active', 'approved']);
            })
            ->orderBy('duration')
            ->get(['id', 'location_id', 'service_category_id', 'duration_type', 'duration', 'base_price']);

        $passes = $this->resolveBranchPricesWithFallback($rawPasses, $locationId, function ($item) {
            $durType = strtolower((string) $item->duration_type) === 'hours' ? 'hour' : strtolower((string) $item->duration_type);
            return ($item->service_category_id ?? 'none') . '|' . $durType . '|' . (int) $item->duration;
        });

        if ($passes->isEmpty()) {
            return response()->json(['message' => 'No coworking passes found'], 404);
        }
    
        // Format respons agar mudah digunakan di frontend
        $formatted = $passes->map(function ($item) {
            $name = '';
            $category = ''; //Untuk membedakan normal vs student
    
            // ðŸ†• Tentukan kategori berdasarkan service_category_id
            if ($item->service_category_id == 7) {
                $category = 'normal';
            } elseif ($item->service_category_id == 8) {
                $category = 'student';
            }
    
            // Tentukan nama otomatis berdasarkan tipe durasi
            if ($item->duration_type === 'hour') {
                if ($item->duration == 1) {
                    $name = 'Per Jam';
                } elseif ($item->duration == 6) {
                    $name = ($category === 'student' ? 'Student Pass 6 Jam' : 'Daily Pass 6 Jam');
                } elseif ($item->duration == 8) {
                    $name = ($category === 'student' ? 'Student Pass 8 Jam' : 'Daily Pass 8 Jam');
                } else {
                    $name = 'Pass ' . $item->duration . ' Jam';
                }
            } elseif ($item->duration_type === 'month') {
                $name = 'Membership Bulanan';
            }
    
            // ðŸ†• Buat value yang unique dengan menambahkan kategori
            $baseValue = strtolower(str_replace(' ', '_', $name));
            
            return [
                'id' => $item->id,
                'service_category_id' => $item->service_category_id,
                'value' => $baseValue, // ðŸ†• Value sudah unique karena nama sudah beda
                'name' => $name,
                'category' => $category, // ðŸ†• Tambahkan field category
                'duration_type' => $item->duration_type,
                'duration' => $item->duration,
                'price' => $item->base_price,
            ];
        });
    
        return response()->json($formatted);
    }
    
    //Ambil data untuk event space
    public function getEventSpacePrices(Request $request)
    {
        $locationId = $request->filled('location_id') && is_numeric($request->query('location_id'))
            ? (int) $request->query('location_id')
            : null;

        $rawPrices = ServicePrice::withoutGlobalScope(\App\Models\Scopes\LocationScope::class)
            ->where('room_type_id', 4)
            ->where(function ($q) {
                $q->whereNull('request_status')
                  ->orWhereIn('request_status', ['active', 'approved']);
            })
            ->orderBy('duration')
            ->get(['id', 'location_id', 'duration_type', 'duration', 'base_price', 'coffee_break_price', 'coffee_break_option']);

        $prices = $this->resolveBranchPricesWithFallback($rawPrices, $locationId, function ($item) {
            $durType = strtolower((string) $item->duration_type) === 'hours' ? 'hour' : strtolower((string) $item->duration_type);
            $cbRaw = strtolower(trim((string) ($item->coffee_break_option ?? '')));
            $cbNorm = match ($cbRaw) {
                '1', '1x' => '1',
                '2', '2x' => '2',
                default   => 'none',
            };
            return $durType . '|' . (int) $item->duration . '|' . $cbNorm;
        });

        if ($prices->isEmpty()) {
            return response()->json(['message' => 'No event space prices found'], 404);
        }

        // Format response untuk frontend
        $formatted = $prices->map(function ($item) {
            // Tentukan value berdasarkan duration
            $value = '';
            if ($item->duration_type === 'hour') {
                if ($item->duration == 4) $value = '4h';
                elseif ($item->duration == 8) $value = '8h';
                else $value = $item->duration . 'h';
            } elseif ($item->duration_type === 'day') {
                $value = 'daily';
            } elseif ($item->duration_type === 'week') {
                $value = 'weekly';
            } elseif ($item->duration_type === 'month') {
                $value = 'monthly';
            }

            // Parse coffee break option (format: "1x" atau "2x")
            $coffeeBreakCount = null;
            if ($item->coffee_break_option) {
                // Extract number dari format "1x" atau "2x"
                preg_match('/(\d+)x?/i', $item->coffee_break_option, $matches);
                $coffeeBreakCount = isset($matches[1]) ? (int)$matches[1] : null;
            }

            return [
                'id' => $item->id,
                'value' => $value,
                'duration_type' => $item->duration_type,
                'duration' => $item->duration,
                'base_price' => $item->base_price, // Tanpa coffee break
                'coffee_break_price' => $item->coffee_break_price, // Dengan coffee break
                'coffee_break_option' => $item->coffee_break_option, // "1x" atau "2x"
                'coffee_break_count' => $coffeeBreakCount, // 1 atau 2
            ];
        });

        return response()->json($formatted);
    }
    
}
