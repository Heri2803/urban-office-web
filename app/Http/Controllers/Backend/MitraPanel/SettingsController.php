<?php

namespace App\Http\Controllers\Backend\MitraPanel;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class SettingsController extends Controller
{
    /**
     * Display settings page
     */
    public function index()
    {
        return view('layouts.mitrapanel.settings'); // Sesuaikan dengan path view Anda
    }

    /**
     * Get profile data for logged in user
     */
    public function getProfileData(Request $request)
    {
        try {
            $user = Auth::user();
            
            \Log::info('🔍 DEBUG - Using user data only');

            // ✅ GUNAKAN DATA USER SAJA (KARENA MITRA DATA MASIH NULL)
            $profileData = [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->telephone,
                'address' => $user->alamat,
                'photo' => $user->profile_photo ? url('/profile-photo/' . basename($user->profile_photo)) : null,
                'company_name' => $user->name, // Default ke nama user
                'business_type' => '',
                'npwp' => '',
            ];

            \Log::info('✅ FINAL - Profile data (user only):', $profileData);

            return response()->json([
                'success' => true,
                'profile' => $profileData
            ]);

        } catch (\Exception $e) {
            \Log::error('Error in getProfileData: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data profil: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update profile data
     */
        public function updateProfile(Request $request)
    {
        try {
            $user = Auth::user();
            
            \Log::info('🔄 Starting profile update for user:', ['user_id' => $user->id]);

            $validated = $request->validate([
                'name'          => 'required|string|max:255',
                'email'         => 'required|email|unique:users,email,' . $user->id,
                'phone'         => 'required|string|max:15',
                'address'       => 'required|string',
                'company_name'  => 'required|string|max:255',
                'business_type' => 'nullable|string',
                'npwp'          => 'nullable|string',
                'photo'         => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048'
            ]);

            \Log::info('✅ Validation passed');

            $user->update([
                'name'      => $validated['name'],
                'email'     => $validated['email'],
                'telephone' => $validated['phone'],
                'alamat'    => $validated['address']
            ]);

            \Log::info('✅ User data updated');

            if ($user->mitra) {
                $user->mitra->update([
                    'company_name'  => $validated['company_name'],
                    'business_type' => $validated['business_type'],
                    'npwp'          => $validated['npwp']
                ]);
                \Log::info('✅ Mitra data updated');
            } else {
                \Log::warning('❌ Mitra relation not found for user:', ['user_id' => $user->id]);
            }

            if ($request->hasFile('photo') && $request->file('photo')->isValid()) {
                \Log::info('🔄 Processing photo upload');
                
                $file     = $request->file('photo');
                $filename = time() . '.jpg';
                $savePath = storage_path('app/public/profile-photos/' . $filename);

                // Hapus foto lama
                if ($user->profile_photo) {
                    $oldPath = storage_path('app/public/profile-photos/' . basename($user->profile_photo));
                    if (file_exists($oldPath)) {
                        unlink($oldPath);
                    }
                }
                
                // Resize pakai GD
                $ext = strtolower($file->getClientOriginalExtension());
                if ($ext === 'png') {
                    $sourceImage = imagecreatefrompng($file->getRealPath());
                } elseif ($ext === 'webp') {
                    $sourceImage = imagecreatefromwebp($file->getRealPath());
                } else {
                    $sourceImage = imagecreatefromjpeg($file->getRealPath());
                }

                if (!$sourceImage) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Gagal memproses gambar.'
                    ], 422);
                }

                $srcWidth  = imagesx($sourceImage);
                $srcHeight = imagesy($sourceImage);

                if ($srcWidth > $srcHeight) {
                    $cropX    = (int)(($srcWidth - $srcHeight) / 2);
                    $cropY    = 0;
                    $cropSize = $srcHeight;
                } else {
                    $cropX    = 0;
                    $cropY    = (int)(($srcHeight - $srcWidth) / 2);
                    $cropSize = $srcWidth;
                }

                $targetSize = 400;
                $newImage   = imagecreatetruecolor($targetSize, $targetSize);
                imagealphablending($newImage, false);
                imagesavealpha($newImage, true);

                imagecopyresampled(
                    $newImage, $sourceImage,
                    0, 0,
                    $cropX, $cropY,
                    $targetSize, $targetSize,
                    $cropSize, $cropSize
                );

                imagejpeg($newImage, $savePath, 90);
                imagedestroy($sourceImage);
                imagedestroy($newImage);

                $user->update(['profile_photo' => 'profile-photos/' . $filename]);
                $user->refresh();

                \Log::info('✅ Photo uploaded and resized:', ['filename' => $filename]);
            }

            // Hanya satu return di sini
            return response()->json([
                'success'   => true,
                'message'   => 'Profil berhasil diperbarui',
                'photo_url' => $user->profile_photo ? url('/profile-photo/' . basename($user->profile_photo)) : null
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            \Log::error('Validation error updating profile: ' . json_encode($e->errors()));
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors'  => $e->errors()
            ], 422);
            
        } catch (\Exception $e) {
            \Log::error('Error updating profile: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal memperbarui profil: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update password
     */
    public function updatePassword(Request $request)
    {
        try {
            $user = Auth::user();
            
            $validated = $request->validate([
                'current_password' => 'required',
                'new_password' => 'required|min:8|confirmed',
            ]);

            // Check current password
            if (!Hash::check($validated['current_password'], $user->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Password saat ini salah'
                ], 422);
            }

            // Update password
            $user->update([
                'password' => Hash::make($validated['new_password'])
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Password berhasil diubah'
            ]);

        } catch (\Exception $e) {
            Log::error('Error updating password: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengubah password: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update notifications
     */
    public function updateNotifications(Request $request)
    {
        try {
            $user = Auth::user();
            
            $validated = $request->validate([
                'settings' => 'required|array'
            ]);

            // Simpan preference notifications ke database
            // Sesuaikan dengan struktur database Anda
            $user->update([
                'notification_settings' => json_encode($validated['settings'])
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Preferensi notifikasi berhasil disimpan'
            ]);

        } catch (\Exception $e) {
            Log::error('Error updating notifications: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan preferensi notifikasi: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Legacy update method (jika sudah ada)
     */
    public function update(Request $request)
    {
        // Method lama, bisa diisi atau dihapus tergantung kebutuhan
        return $this->updateProfile($request);
    }
}
