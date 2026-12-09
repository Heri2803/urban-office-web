<?php

namespace App\Console\Commands;

use App\Models\Scopes\LocationScope;
use App\Models\ServicePhoto;
use App\Services\ServicePhotoOptimizer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ConvertServicePhotosToWebp extends Command
{
    protected $signature = 'service-photos:convert-webp
        {--dry-run : Simulasi tanpa mengubah file di storage atau data di database}
        {--keep-original : Pertahankan file lama (.jpg/.png) di storage setelah konversi sukses}
        {--force : Tetap konversi meskipun ukuran WebP tidak lebih kecil dari file asli}';

    protected $description = 'Konversi foto layanan lama (.jpg/.jpeg/.png) ke WebP terkompresi dan hapus file lama setelah commit';

    public function handle(ServicePhotoOptimizer $optimizer): int
    {
        if (! $optimizer->supportsWebp()) {
            $this->error('PHP GD dengan dukungan imagewebp() tidak tersedia di runtime ini.');
            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $keepOriginal = (bool) $this->option('keep-original');
        $force = (bool) $this->option('force');

        $this->info($dryRun
            ? 'Menjalankan simulasi (--dry-run) konversi Service Photos ke WebP...'
            : 'Memulai konversi Service Photos lama ke WebP...');

        $stats = [
            'scanned' => 0,
            'converted' => 0,
            'already_webp' => 0,
            'skipped_not_smaller' => 0,
            'missing' => 0,
            'unsupported' => 0,
            'failed' => 0,
            'bytes_before' => 0,
            'bytes_after' => 0,
            'originals_deleted' => 0,
        ];

        $photos = ServicePhoto::withoutGlobalScope(LocationScope::class)
            ->orderBy('id')
            ->get();

        foreach ($photos as $photo) {
            $stats['scanned']++;
            $oldPath = (string) $photo->file_path;

            if ($oldPath === '') {
                $stats['missing']++;
                $this->warn("[#{$photo->id}] SKIP (MISSING): file_path kosong");
                continue;
            }

            $result = $optimizer->convertStoredFile($oldPath, $force, $dryRun);
            $status = $result['status'] ?? 'failed';

            if ($status === 'already_webp') {
                $stats['already_webp']++;
                continue;
            }

            if ($status === 'missing') {
                $stats['missing']++;
                $this->warn("[#{$photo->id}] SKIP (MISSING): {$oldPath}");
                continue;
            }

            if ($status === 'unsupported') {
                $stats['unsupported']++;
                $this->line("[#{$photo->id}] SKIP (UNSUPPORTED): {$oldPath}");
                continue;
            }

            if ($status === 'skipped_not_smaller') {
                $stats['skipped_not_smaller']++;
                $this->line(sprintf(
                    '[#%d] SKIP (NOT SMALLER): %s (%s -> %s)',
                    $photo->id,
                    $oldPath,
                    $this->formatBytes((int) $result['original_size']),
                    $this->formatBytes((int) $result['new_size'])
                ));
                continue;
            }

            if ($status === 'would_convert') {
                $stats['converted']++;
                $stats['bytes_before'] += (int) $result['original_size'];
                $stats['bytes_after'] += (int) $result['new_size'];
                $this->line(sprintf(
                    '[#%d] DRY-RUN: %s -> %s (%s -> %s)',
                    $photo->id,
                    $oldPath,
                    $result['file_path'],
                    $this->formatBytes((int) $result['original_size']),
                    $this->formatBytes((int) $result['new_size'])
                ));
                continue;
            }

            if ($status !== 'converted') {
                $stats['failed']++;
                $this->error("[#{$photo->id}] FAILED: {$oldPath} (" . ($result['reason'] ?? 'unknown error') . ')');
                continue;
            }

            try {
                DB::transaction(function () use ($photo, $result) {
                    $photo->update([
                        'filename' => $result['filename'],
                        'file_path' => $result['file_path'],
                        'file_url' => $result['file_url'],
                        'file_size' => $result['file_size'],
                        'mime_type' => $result['mime_type'],
                    ]);
                });

                if (! $keepOriginal && $result['original_path'] !== $result['file_path']) {
                    if ($optimizer->deleteStoredFile($result['original_path'])) {
                        $stats['originals_deleted']++;
                    }
                }

                $stats['converted']++;
                $stats['bytes_before'] += (int) $result['original_size'];
                $stats['bytes_after'] += (int) $result['new_size'];

                $this->info(sprintf(
                    '[#%d] OK: %s -> %s (%s -> %s)%s',
                    $photo->id,
                    $oldPath,
                    $result['file_path'],
                    $this->formatBytes((int) $result['original_size']),
                    $this->formatBytes((int) $result['new_size']),
                    $keepOriginal ? ' [file asli disimpan]' : ' [file asli dihapus]'
                ));
            } catch (\Throwable $e) {
                $optimizer->deleteStoredFile($result['file_path']);
                $stats['failed']++;
                $this->error("[#{$photo->id}] DB ERROR: {$e->getMessage()}");
            }
        }

        $savedBytes = max(0, $stats['bytes_before'] - $stats['bytes_after']);
        $savedPercent = $stats['bytes_before'] > 0
            ? round(($savedBytes / $stats['bytes_before']) * 100, 1)
            : 0.0;

        $this->newLine();
        $this->table(
            ['Metrik', 'Nilai'],
            [
                ['Mode', $dryRun ? 'DRY-RUN (simulasi)' : ($keepOriginal ? 'EXECUTE (keep original)' : 'EXECUTE (hapus file lama)')],
                ['Total Dipindai', (string) $stats['scanned']],
                [$dryRun ? 'Akan Dikonversi' : 'Berhasil Dikonversi', (string) $stats['converted']],
                ['Sudah WebP', (string) $stats['already_webp']],
                ['Dilewati (Sudah Kecil)', (string) $stats['skipped_not_smaller']],
                ['File Hilang di Disk', (string) $stats['missing']],
                ['Gagal', (string) $stats['failed']],
                ['File Lama Dihapus', (string) $stats['originals_deleted']],
                ['Estimasi/Total Hemat', sprintf('%s (%s%%)', $this->formatBytes($savedBytes), $savedPercent)],
            ]
        );

        return $stats['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB'];
        $power = min((int) floor(log($bytes, 1024)), count($units) - 1);

        return round($bytes / (1024 ** $power), 2) . ' ' . $units[$power];
    }
}
