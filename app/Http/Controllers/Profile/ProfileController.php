<?php
namespace App\Http\Controllers\Profile;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Http\Controllers\Controller;
use App\Models\Transaction;


class ProfileController extends Controller
{
    public function edit($id)
    {
        $user = User::findOrFail($id);

        // opsional: pastikan hanya user yang login bisa edit dirinya sendiri
        if ($user->id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        return view('layouts.components.editprofile', compact('user'));
    }

    public function update(Request $request, $id)
{
    $user = User::findOrFail($id);

    if ($user->id !== Auth::id()) {
        abort(403, 'Unauthorized action.');
    }

    $data = $request->validate([
        'name'          => 'required|string|max:255',
        'email'         => 'required|email|unique:users,email,' . $user->id,
        'telephone'     => 'nullable|string|max:20',
        'alamat'        => 'nullable|string|max:255',
        'paket'         => 'nullable|string|max:100',
        'profile_photo' => 'nullable|image|max:2048',
    ]);

    if ($request->hasFile('profile_photo')) {
        $file     = $request->file('profile_photo');
        $filename = time() . '.jpg';
        $savePath = storage_path('app/public/profile-photos/' . $filename);

        // Hapus foto lama jika ada
        if ($user->profile_photo) {
            $oldPath = storage_path('app/public/profile-photos/' . basename($user->profile_photo));
            if (file_exists($oldPath)) {
                unlink($oldPath);
            }
        }

        // Buat image resource dari file upload
        $ext = strtolower($file->getClientOriginalExtension());

        if ($ext === 'png') {
            $sourceImage = imagecreatefrompng($file->getRealPath());
        } elseif ($ext === 'webp') {
            $sourceImage = imagecreatefromwebp($file->getRealPath());
        } else {
            // jpg, jpeg, dan lainnya
            $sourceImage = imagecreatefromjpeg($file->getRealPath());
        }

        if (!$sourceImage) {
            return back()->withErrors(['profile_photo' => 'Gagal memproses gambar.']);
        }

        // Ambil ukuran asli
        $srcWidth  = imagesx($sourceImage);
        $srcHeight = imagesy($sourceImage);

        // Hitung crop area square dari tengah
        if ($srcWidth > $srcHeight) {
            $cropX    = (int)(($srcWidth - $srcHeight) / 2);
            $cropY    = 0;
            $cropSize = $srcHeight;
        } else {
            $cropX    = 0;
            $cropY    = (int)(($srcHeight - $srcWidth) / 2);
            $cropSize = $srcWidth;
        }

        // Buat canvas 400x400
        $targetSize = 400;
        $newImage   = imagecreatetruecolor($targetSize, $targetSize);

        // Handle transparency untuk PNG
        imagealphablending($newImage, false);
        imagesavealpha($newImage, true);

        // Resize & crop ke 400x400
        imagecopyresampled(
            $newImage, $sourceImage,
            0, 0,
            $cropX, $cropY,
            $targetSize, $targetSize,
            $cropSize, $cropSize
        );

        // Simpan sebagai JPG quality 90
        imagejpeg($newImage, $savePath, 90);

        // Cleanup memory
        imagedestroy($sourceImage);
        imagedestroy($newImage);

        $data['profile_photo'] = 'profile-photos/' . $filename;
    }

    $newEmail = strtolower(trim((string) $data['email']));
    $oldEmail = strtolower(trim((string) $user->email));
    $emailChanged = $newEmail !== $oldEmail;
    $data['email'] = $newEmail;

    $user->update($data);

    if ($emailChanged) {
        $user->forceFill(['email_verified_at' => null])->save();
        try {
            $user->sendEmailVerificationNotification();
        } catch (\Throwable $e) {
            \Log::warning('Gagal mengirim ulang email verifikasi pasca ubah email profil', [
                'user_id' => $user->id,
                'error'   => $e->getMessage(),
            ]);
        }

        return redirect()->route('dashboard.home')
            ->with('success', 'Profil diperbarui. Karena alamat email berubah, silakan verifikasi email baru Anda.');
    }

    return redirect()->route('dashboard.home')->with('success', 'Profil berhasil diperbarui!');
}

    public function showDashboard()
{
    if (!Auth::check()) {
        return redirect()->route('login');
    }
    
    // HARDCODE TEST - hapus setelah testing
    \Log::info('🔥🔥🔥 CONTROLLER SHOWDASHBOARD DIPANGGIL 🔥🔥🔥');

    $user = Auth::user();

    // Debug: Cek semua transaksi user ini
    $allTransactions = Transaction::where('user_id', $user->id)
        ->orderByDesc('created_at')
        ->get();

    \Log::info('=== DEBUG USER TRANSACTIONS ===');
    \Log::info('User ID: ' . $user->id);
    \Log::info('User Name: ' . $user->name);
    \Log::info('Total Transactions: ' . $allTransactions->count());

    foreach ($allTransactions as $index => $trans) {
        \Log::info("Transaction #{$index}: ID={$trans->id}, room_type={$trans->room_type}, created_at={$trans->created_at}");
    }

    // Ambil transaksi terbaru
    $latestTransaction = $allTransactions->first();

    // Tentukan status dengan pengecekan lebih detail
    if ($latestTransaction) {
        \Log::info('Latest Transaction Found:');
        \Log::info('  - ID: ' . $latestTransaction->id);
        \Log::info('  - room_type: ' . ($latestTransaction->room_type ?? 'NULL'));
        \Log::info('  - room_type empty check: ' . (empty($latestTransaction->room_type) ? 'YES' : 'NO'));
        \Log::info('  - created_at: ' . $latestTransaction->created_at);

        if (!empty($latestTransaction->room_type)) {
            $status = $latestTransaction->room_type;
            \Log::info('Status SET to: ' . $status);
        } else {
            $status = 'Guest';
            \Log::info('Status SET to Guest (room_type is empty)');
        }
    } else {
        $status = 'Guest';
        \Log::info('No transactions found, Status SET to Guest');
    }

    // HARDCODE TEST - paksa status jadi "TESTING 123"
    $status = 'TESTING 123';

    \Log::info('Final Status yang dikirim ke view: ' . $status);
    \Log::info('=== END DEBUG ===');

    return view('layouts.dashboard.home', [
        'user' => $user,
        'status' => $status,
    ]);
}
}
