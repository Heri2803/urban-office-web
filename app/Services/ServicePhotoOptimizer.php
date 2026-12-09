<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ServicePhotoOptimizer
{
    public const DIRECTORY = 'service-photos';
    public const MAX_WIDTH = 1600;
    public const WEBP_QUALITY = 82;

    /**
     * Cek apakah runtime PHP mendukung konversi GD ke WebP.
     */
    public function supportsWebp(): bool
    {
        return function_exists('imagewebp') && function_exists('imagecreatefromstring');
    }

    /**
     * Optimalkan & simpan UploadedFile ke disk public (service-photos/) sebagai WebP.
     * File mentah diproses di memori sehingga hanya 1 file akhir yang tersimpan di disk.
     *
     * @return array{
     *     filename: string,
     *     file_path: string,
     *     file_url: string,
     *     file_size: int,
     *     mime_type: string,
     *     converted: bool
     * }
     */
    public function storeUploaded(UploadedFile $file, ?string $baseSlug = null): array
    {
        $rawName = $baseSlug ?: pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $slug = Str::slug($rawName) ?: 'service-photo';
        $uniqueBase = $slug . '_' . time() . '_' . Str::random(6);

        $origExt = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $rawBinary = @file_get_contents($file->getRealPath());

        if ($this->supportsWebp() && $rawBinary !== false && $rawBinary !== '') {
            $encoded = $this->encodeToWebpBinary($rawBinary);

            if ($encoded !== null) {
                $finalBinary = $encoded['binary'];

                // Jika input sudah WebP dan tidak di-resize serta hasil re-encode tidak lebih kecil, pakai binary asli.
                if ($origExt === 'webp' && ! $encoded['resized'] && strlen($finalBinary) >= strlen($rawBinary)) {
                    $finalBinary = $rawBinary;
                }

                $filename = $uniqueBase . '.webp';
                $relativePath = self::DIRECTORY . '/' . $filename;

                Storage::disk('public')->put($relativePath, $finalBinary);

                return [
                    'filename' => $filename,
                    'file_path' => $relativePath,
                    'file_url' => $this->buildPublicUrl($relativePath),
                    'file_size' => strlen($finalBinary),
                    'mime_type' => 'image/webp',
                    'converted' => $origExt !== 'webp',
                ];
            }
        }

        // Fallback aman jika GD WebP tidak tersedia atau gagal decode
        $filename = $uniqueBase . '.' . $origExt;
        $relativePath = $file->storeAs(self::DIRECTORY, $filename, 'public');
        $storedSize = Storage::disk('public')->exists($relativePath)
            ? (int) Storage::disk('public')->size($relativePath)
            : (int) $file->getSize();

        return [
            'filename' => $filename,
            'file_path' => $relativePath,
            'file_url' => $this->buildPublicUrl($relativePath),
            'file_size' => $storedSize,
            'mime_type' => $file->getMimeType() ?: 'image/jpeg',
            'converted' => false,
        ];
    }

    /**
     * Konversi file gambar lama yang sudah ada di storage/app/public ke WebP.
     * Tidak menghapus file lama; caller menghapus file lama setelah DB commit sukses.
     *
     * @return array<string, mixed>
     */
    public function convertStoredFile(string $existingFilePath, bool $force = false, bool $dryRun = false): array
    {
        $relativePath = $this->normalizeRelativePath($existingFilePath);

        if ($relativePath === '' || ! Storage::disk('public')->exists($relativePath)) {
            return ['status' => 'missing', 'original_path' => $relativePath];
        }

        $ext = strtolower(pathinfo($relativePath, PATHINFO_EXTENSION));
        if ($ext === 'webp') {
            return ['status' => 'already_webp', 'original_path' => $relativePath];
        }

        if (! in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
            return ['status' => 'unsupported', 'original_path' => $relativePath, 'extension' => $ext];
        }

        if (! $this->supportsWebp()) {
            return ['status' => 'failed', 'reason' => 'PHP GD imagewebp() tidak tersedia di server ini'];
        }

        $rawBinary = Storage::disk('public')->get($relativePath);
        $originalSize = strlen($rawBinary);

        $encoded = $this->encodeToWebpBinary($rawBinary);
        if ($encoded === null) {
            return ['status' => 'failed', 'reason' => 'Gagal memproses gambar melalui GD'];
        }

        $newSize = strlen($encoded['binary']);
        if (! $force && ! $encoded['resized'] && $newSize >= $originalSize) {
            return [
                'status' => 'skipped_not_smaller',
                'original_path' => $relativePath,
                'original_size' => $originalSize,
                'new_size' => $newSize,
            ];
        }

        $dir = trim(dirname($relativePath), './');
        $targetDir = ($dir !== '' && $dir !== '.') ? $dir : self::DIRECTORY;
        $baseName = pathinfo($relativePath, PATHINFO_FILENAME) ?: 'service-photo';
        $newFilename = $baseName . '.webp';
        $newRelativePath = $targetDir . '/' . $newFilename;

        if (! $dryRun && Storage::disk('public')->exists($newRelativePath) && $newRelativePath !== $relativePath) {
            $newFilename = $baseName . '_' . Str::random(4) . '.webp';
            $newRelativePath = $targetDir . '/' . $newFilename;
        }

        if ($dryRun) {
            return [
                'status' => 'would_convert',
                'original_path' => $relativePath,
                'filename' => $newFilename,
                'file_path' => $newRelativePath,
                'original_size' => $originalSize,
                'new_size' => $newSize,
            ];
        }

        $written = Storage::disk('public')->put($newRelativePath, $encoded['binary']);
        if (! $written || ! Storage::disk('public')->exists($newRelativePath) || Storage::disk('public')->size($newRelativePath) <= 0) {
            Storage::disk('public')->delete($newRelativePath);
            return ['status' => 'failed', 'reason' => 'Gagal menulis file WebP ke disk'];
        }

        return [
            'status' => 'converted',
            'original_path' => $relativePath,
            'filename' => $newFilename,
            'file_path' => $newRelativePath,
            'file_url' => $this->buildPublicUrl($newRelativePath),
            'file_size' => $newSize,
            'mime_type' => 'image/webp',
            'original_size' => $originalSize,
            'new_size' => $newSize,
        ];
    }

    /**
     * Hapus file fisik dari disk public secara aman.
     */
    public function deleteStoredFile(?string $filePath): bool
    {
        if (! $filePath) {
            return false;
        }

        $relativePath = $this->normalizeRelativePath($filePath);
        if ($relativePath === '') {
            return false;
        }

        if (Storage::disk('public')->exists($relativePath)) {
            return Storage::disk('public')->delete($relativePath);
        }

        return false;
    }

    /**
     * Decode gambar via GD, resize proporsional bila melebihi MAX_WIDTH, lalu encode ke WebP.
     *
     * @return array{binary: string, resized: bool}|null
     */
    private function encodeToWebpBinary(string $rawBinary, int $maxWidth = self::MAX_WIDTH, int $quality = self::WEBP_QUALITY): ?array
    {
        $source = @imagecreatefromstring($rawBinary);
        if (! $source) {
            return null;
        }

        $width = imagesx($source);
        $height = imagesy($source);
        if ($width <= 0 || $height <= 0) {
            imagedestroy($source);
            return null;
        }

        if (! imageistruecolor($source)) {
            imagepalettetotruecolor($source);
        }
        imagealphablending($source, true);
        imagesavealpha($source, true);

        $canvas = $source;
        $resized = false;

        if ($width > $maxWidth) {
            $targetWidth = $maxWidth;
            $targetHeight = max(1, (int) round($height * ($maxWidth / $width)));
            $target = imagecreatetruecolor($targetWidth, $targetHeight);
            imagealphablending($target, false);
            imagesavealpha($target, true);
            $transparent = imagecolorallocatealpha($target, 0, 0, 0, 127);
            imagefill($target, 0, 0, $transparent);
            imagecopyresampled($target, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);
            imagedestroy($source);
            $canvas = $target;
            $resized = true;
        }

        ob_start();
        $ok = @imagewebp($canvas, null, $quality);
        $webpBinary = ob_get_clean();
        imagedestroy($canvas);

        if (! $ok || $webpBinary === false || $webpBinary === '') {
            return null;
        }

        return [
            'binary' => $webpBinary,
            'resized' => $resized,
        ];
    }

    private function normalizeRelativePath(string $path): string
    {
        $clean = ltrim(str_replace('\\', '/', trim($path)), '/');
        return (string) preg_replace('#^storage/#', '', $clean);
    }

    private function buildPublicUrl(string $relativePath): string
    {
        $segments = array_map('rawurlencode', explode('/', $relativePath));
        return '/storage/' . implode('/', $segments);
    }
}
