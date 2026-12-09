<?php

namespace App\Services\PrivateOffice;

use App\Models\Addendum;
use App\Models\Contract;
use App\Models\User;
use App\Services\ManualContractPreviewService;
use App\Support\PrivateOfficeSnapshot;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Smalot\PdfParser\Parser;

class DocumentService
{
    public function version(Contract $contract, ?Addendum $addendum = null, ?int $number = null): object
    {
        $query = DB::table('po_document_versions')->where('contract_id', $contract->id)->where('addendum_id', $addendum?->id);
        if ($number) {
            $query->where('version', $number);
        }
        $version = $query->orderByDesc('version')->first();

        if (! $version) {
            $document = $addendum ?? $contract;
            $snapshot = PrivateOfficeSnapshot::decode($document->po_snapshot);
            if (! empty($snapshot)) {
                return (object) [
                    'id' => 0,
                    'contract_id' => $contract->id,
                    'addendum_id' => $addendum?->id,
                    'document_key' => $addendum ? 'A'.$addendum->id : 'C'.$contract->id,
                    'version' => 1,
                    'snapshot' => PrivateOfficeSnapshot::encode($snapshot),
                    'snapshot_hash' => PrivateOfficeSnapshot::hash($snapshot),
                    'signature_path' => $document->signature_path ?? null,
                    'signed_at' => $document->signed_at ?? null,
                    'final_path' => null,
                    'final_hash' => null,
                    'source_hash' => null,
                    'created_by' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        abort_unless($version, 422, 'Dokumen belum aktif atau perlu rekonsiliasi.');
        $snapshot = PrivateOfficeSnapshot::decode($version->snapshot);
        abort_unless($snapshot !== [] && hash_equals((string) $version->snapshot_hash, PrivateOfficeSnapshot::hash($snapshot)), 500, 'Integritas snapshot dokumen tidak valid.');

        return $version;
    }

    public function marker(object $version): string
    {
        return 'PO-DOC-C'.$version->contract_id.'-A'.($version->addendum_id ?? 0).'-V'.$version->version.'-'.substr($version->snapshot_hash, 0, 12);
    }

    public function ready(object $version): bool
    {
        $disk = Storage::disk(config('private_office.disk'));

        if ($version->signature_path && ! $disk->exists($version->signature_path)) {
            return false;
        }

        return $version->source_hash
            && $version->final_path && $disk->exists($version->final_path)
            && hash_file('sha256', $disk->path($version->final_path)) === $version->final_hash;
    }

    public function sign(Contract $contract, ?Addendum $addendum, string $data, User $actor, string $ip): void
    {
        abort_if(! $addendum && ManualContractPreviewService::isPendingManualContract($contract), 403);
        $document = $addendum ?? $contract;
        abort_if($contract->status === 'terminated' || in_array($document->status, ['draft', 'terminated'], true), 422, 'Dokumen tidak dapat ditandatangani.');
        if (! preg_match('#\Adata:image/png;base64,([A-Za-z0-9+/=\r\n]+)\z#', $data, $matches)) {
            throw ValidationException::withMessages(['signature' => 'Tanda tangan harus PNG.']);
        }
        $bytes = base64_decode($matches[1], true);
        $info = $bytes === false ? false : @getimagesizefromstring($bytes);
        if (! $info || $info[2] !== IMAGETYPE_PNG || strlen($bytes) > 2 * 1024 * 1024 || $info[0] > 3000 || $info[1] > 3000) {
            throw ValidationException::withMessages(['signature' => 'Gambar tanda tangan tidak valid.']);
        }
        DB::transaction(function () use ($contract, $addendum, $actor, $ip, $bytes) {
            Contract::whereKey($contract->id)->lockForUpdate()->firstOrFail();
            $contract->refresh();
            $addendum?->refresh();
            $version = $this->version($contract, $addendum);
            if ($version->signed_at || $version->final_path) {
                app(LeaseService::class)->createVersion($contract->id, $addendum?->id, PrivateOfficeSnapshot::decode($version->snapshot));
                $version = $this->version($contract, $addendum);
            }
            $path = config('private_office.directory').'/signatures/'.Str::uuid().'.png';
            Storage::disk(config('private_office.disk'))->put($path, $bytes);
            $signedName = PrivateOfficeSnapshot::decode($version->snapshot)['party']['nama_lengkap'] ?? $actor->name;
            $now = now();
            DB::table('po_document_versions')->where('id', $version->id)->update([
                'signature_path' => $path,
                'signed_name' => $signedName,
                'signed_at' => $now,
                'signed_ip' => $ip,
                'updated_at' => $now,
            ]);

            $document = $addendum ?? $contract;
            $document->forceFill([
                'signature_path' => $path,
                'signed_by_name' => $signedName,
                'signed_at' => $now,
                'signed_ip' => $ip,
            ])->saveQuietly();

            app(LeaseService::class)->audit($contract->id, $addendum?->id, null, 'signed', ['version' => $version->version], $actor->id);
        });
    }

    public function attach(Contract $contract, ?Addendum $addendum, UploadedFile $file, User $actor): void
    {
        abort_if(! $addendum && ManualContractPreviewService::isPendingManualContract($contract), 403);
        DB::transaction(function () use ($contract, $addendum, $file, $actor) {
            Contract::whereKey($contract->id)->lockForUpdate()->firstOrFail();
            $contract->refresh();
            $addendum?->refresh();
            $version = $this->version($contract, $addendum);
            $isAdmin = in_array($actor->role, ['admin', 'finance', 'superadmin'], true);
            if (! $isAdmin) {
                abort_unless($version->signed_at && Storage::disk(config('private_office.disk'))->exists($version->signature_path), 422, 'Tanda tangan diperlukan sebelum PDF final.');
                abort_if($version->final_path, 422, 'Versi final sudah diterbitkan; buat revisi melalui tanda tangan ulang.');
            } elseif ($version->final_path) {
                app(LeaseService::class)->createVersion($contract->id, $addendum?->id, PrivateOfficeSnapshot::decode($version->snapshot));
                $version = $this->version($contract, $addendum);
            }
            if ($file->getSize() > (int) config('private_office.max_final_pdf_kb', 8192) * 1024) {
                throw ValidationException::withMessages(['final_pdf' => 'Ukuran PDF final melebihi batas yang diizinkan.']);
            }
            try {
                $parser = new Parser;
                $uploadedPdf = $parser->parseFile($file->getRealPath());
                $text = $uploadedPdf->getText();
            } catch (\Throwable $exception) {
                throw ValidationException::withMessages(['final_pdf' => 'PDF tidak dapat dibaca. Gunakan PDF digital sesuai versi dokumen.']);
            }
            if (count($uploadedPdf->getPages()) > (int) config('private_office.max_final_pdf_pages', 40)) {
                throw ValidationException::withMessages(['final_pdf' => 'Jumlah halaman PDF final melebihi batas yang diizinkan.']);
            }
            $normalize = fn ($value) => preg_replace('/[^A-Za-z0-9]/', '', $value);
            if (! str_contains($normalize($text), $normalize($this->marker($version)))) {
                throw ValidationException::withMessages(['final_pdf' => 'Identitas versi PDF tidak cocok dengan dokumen ini.']);
            }
            $snapshot = PrivateOfficeSnapshot::decode($version->snapshot);
            $documentNumber = $addendum?->addendum_number ?? $contract->contract_number;
            $criticalValues = [
                'nomor dokumen' => $documentNumber,
                'nama perusahaan' => $snapshot['party']['company_name'] ?? null,
                'nama penandatangan' => $snapshot['party']['nama_lengkap'] ?? null,
                'nomor identitas' => $snapshot['party']['nik'] ?? null,
                'NPWP' => $snapshot['party']['npwp'] ?? null,
                'nomor unit' => $snapshot['room']['number'] ?? null,
                'nilai sewa' => $snapshot['rent_amount'] ?? null,
                'total' => $snapshot['total_amount'] ?? null,
            ];
            $normalizedText = $normalize($text);
            foreach (array_filter($criticalValues, static fn ($value) => $value !== null && $value !== '') as $label => $criticalValue) {
                $normalizedValue = $normalize((string) $criticalValue);
                if (strlen($normalizedValue) >= 3 && ! str_contains($normalizedText, $normalizedValue)) {
                    throw ValidationException::withMessages(['final_pdf' => 'Data '.$label.' pada PDF final berbeda dari versi yang diterbitkan.']);
                }
            }

            $sourceBinary = $this->render($contract, $addendum, $version)->output();
            try {
                $sourcePdf = $parser->parseContent($sourceBinary);
                $sourceText = $sourcePdf->getText();
            } catch (\Throwable) {
                throw ValidationException::withMessages(['final_pdf' => 'Dokumen sumber tidak dapat diverifikasi.']);
            }
            if (count($uploadedPdf->getPages()) < count($sourcePdf->getPages())) {
                throw ValidationException::withMessages(['final_pdf' => 'PDF final kehilangan satu atau lebih halaman dokumen sumber.']);
            }
            if ($this->textCoverage($sourceText, $text) < (float) config('private_office.minimum_pdf_text_similarity', 0.92)) {
                throw ValidationException::withMessages(['final_pdf' => 'Isi PDF final berbeda dari dokumen yang diterbitkan.']);
            }
            $path = $file->storeAs(config('private_office.directory').'/final', Str::uuid().'.pdf', config('private_office.disk'));
            DB::table('po_document_versions')->where('id', $version->id)->update([
                'source_hash' => $this->sourceTextHash($sourceText),
                'final_path' => $path,
                'final_hash' => hash_file('sha256', $file->getRealPath()),
                'updated_at' => now(),
            ]);
            app(LeaseService::class)->audit($contract->id, $addendum?->id, null, 'final_pdf_attached', ['version' => $version->version], $actor->id);
        });
    }

    public function response(Contract $contract, ?Addendum $addendum = null, bool $final = false, ?int $versionNumber = null, bool $watermark = false)
    {
        abort_if(! $addendum && ManualContractPreviewService::isPendingManualContract($contract), 403);
        $document = $addendum ?? $contract;
        if (! $versionNumber && method_exists($document, 'hasEmateraiPdf') && $document->hasEmateraiPdf()) {
            $contractNumber = $addendum ? ($document->addendum_number ?: 'Addendum-' . $document->id) : ($document->contract_number ?: 'Kontrak-' . $document->id);
            $safeFilename = Str::slug(str_replace('/', '-', $contractNumber)) . '-Bermaterai.pdf';
            $disposition = $final ? 'attachment; filename="' . $safeFilename . '"' : 'inline; filename="' . $safeFilename . '"';

            return response(Storage::disk('public')->get($document->ematerai_pdf_path), 200, array_merge($this->privateHeaders(), [
                'Content-Disposition' => $disposition,
            ]));
        }

        $version = $this->version($contract, $addendum, $versionNumber);
        $disk = Storage::disk(config('private_office.disk'));

        $hasEmaterai = (method_exists($document, 'hasEmaterai') && $document->hasEmaterai())
            || (method_exists($document, 'hasEmateraiPdf') && $document->hasEmateraiPdf())
            || ! empty($document->ematerai_path);

        if ($final) {
            if ($version->final_path && $this->ready($version)) {
                return response($disk->get($version->final_path), 200, array_merge($this->privateHeaders(), [
                    'Content-Disposition' => 'attachment; filename="Private-Office-Final.pdf"',
                ]));
            }

            // Izinkan pengunduhan dokumen resmi jika sudah ditandatangani dan dibubuhi e-materai
            $isSigned = !empty($document->signed_at) || !empty($version->signed_at);
            abort_unless($isSigned && $hasEmaterai, 422, 'Dokumen resmi belum siap diunduh (memerlukan tanda tangan dan E-Materai).');

            $cleanPath = config('private_office.directory').'/previews/'.$version->snapshot_hash.'-'.hash('sha256', (string) $version->signature_path.'|'.(string) ($document->ematerai_path ?? '').'|clean').'-so-v18.pdf';
            if (! $disk->exists($cleanPath)) {
                $disk->put($cleanPath, $this->render($contract, $addendum, $version, false)->output());
            }

            $contractNumber = $addendum ? ($document->addendum_number ?: 'Addendum-' . $document->id) : ($document->contract_number ?: 'Kontrak-' . $document->id);
            $cleanFilename = Str::slug(str_replace('/', '-', $contractNumber)) . '.pdf';
            return response($disk->get($cleanPath), 200, array_merge($this->privateHeaders(), [
                'Content-Disposition' => 'attachment; filename="' . $cleanFilename . '"',
            ]));
        }

        $hasEmaterai = (method_exists($document, 'hasEmaterai') && $document->hasEmaterai())
            || (method_exists($document, 'hasEmateraiPdf') && $document->hasEmateraiPdf())
            || ! empty($document->ematerai_path);

        $shouldWatermark = $watermark && ! $hasEmaterai;
        $watermarkKey = $shouldWatermark ? 'draft' : 'clean';

        $emateraiKey = (string) ($document->ematerai_path ?? '') . '|' . (string) ($document->ematerai_serial_number ?? '');
        $previewPath = config('private_office.directory').'/previews/'.$version->snapshot_hash.'-'.hash('sha256', (string) $version->signature_path.'|'.$emateraiKey.'|'.$watermarkKey).'-so-v18.pdf';
        if (! $disk->exists($previewPath)) {
            $disk->put($previewPath, $this->render($contract, $addendum, $version, $shouldWatermark)->output());
        }

        return response($disk->get($previewPath), 200, array_merge($this->privateHeaders(), [
            'Content-Disposition' => 'inline; filename="Private-Office-'.($addendum ? 'Addendum-' : 'Contract-').($addendum?->id ?? $contract->id).'-v'.$version->version.'.pdf"',
        ]));
    }

    public function pendingPreview(Contract $contract, array $snapshot, string $invoiceNumber, bool $watermark = true): \Illuminate\Http\Response
    {
        $version = (object) ['snapshot' => $snapshot, 'signature_path' => null, 'addendum_id' => null];
        $pdf = $this->render($contract, null, $version, $watermark, $invoiceNumber);

        return response($pdf->output(), 200, array_merge($this->privateHeaders(), [
            'Content-Disposition' => 'inline; filename="Draf-Kontrak-PO.pdf"',
        ]));
    }

    private function render(Contract $contract, ?Addendum $addendum, object $version, bool $watermark = false, ?string $invoiceReference = null)
    {
        @ini_set('memory_limit', '512M');
        @set_time_limit(120);
        $disk = Storage::disk(config('private_office.disk'));
        $snapshot = PrivateOfficeSnapshot::decode($version->snapshot);
        abort_if($snapshot === [], 500, 'Snapshot dokumen tidak dapat didekripsi.');
        $isPendingInvoicePreview = $invoiceReference !== null;
        $signature = $version->signature_path && $disk->exists($version->signature_path) ? 'data:image/png;base64,'.base64_encode($disk->get($version->signature_path)) : null;
        $document = $addendum ?? $contract;
        if (! $isPendingInvoicePreview && ! $document->public_token) {
            $document->refresh();
        }
        $emateraiImage = null;
        if (! $isPendingInvoicePreview && ! empty($document->ematerai_path) && Storage::disk('public')->exists($document->ematerai_path)) {
            $ext = strtolower(pathinfo($document->ematerai_path, PATHINFO_EXTENSION));
            $mime = in_array($ext, ['jpg', 'jpeg'], true) ? 'image/jpeg' : 'image/png';
            $emateraiImage = 'data:'.$mime.';base64,'.base64_encode(Storage::disk('public')->get($document->ematerai_path));
        }
        $number = $addendum ? ($addendum->addendum_number ?: ('Addendum #' . ($addendum->addendum_order ?? $addendum->id))) : $contract->contract_number;
        $verifyUrl = $isPendingInvoicePreview ? null : route('po.verify', $document->public_token ?: ($contract->public_token ?: Str::random(64)));
        $qr = $verifyUrl ? base64_encode((string) \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(100)->generate($verifyUrl)) : null;
        $coverSoPath = public_path('assets/cover SO.jpeg');
        $coverAddendumPath = public_path('assets/cover_addendum.jpg');
        $bgPagePath = public_path('assets/template bg page perjanjian.jpeg');
        $stampPath = public_path('assets/stempel_urban.png');

        $hasEmaterai = ! empty($emateraiImage) || (method_exists($document, 'hasEmaterai') && $document->hasEmaterai()) || (method_exists($document, 'hasEmateraiPdf') && $document->hasEmateraiPdf());
        $isPreview = $watermark && ($isPendingInvoicePreview || ! $hasEmaterai);

        return Pdf::loadView($addendum ? 'private-office.addendum-pdf' : 'private-office.contract-pdf', [
            'snapshot' => $snapshot, 'version' => $version, 'number' => $invoiceReference ?? $number,
            'marker' => $isPendingInvoicePreview ? null : $this->marker($version),
            'signature' => $signature, 'qr' => $qr, 'verifyUrl' => $verifyUrl, 'contract' => $contract,
            'addendum' => $addendum,
            'parentAddendum' => $addendum?->parentAddendum,
            'clauses' => $snapshot['clauses'] ?? [],
            'directorSignature' => ! $isPendingInvoicePreview && is_file(public_path('assets/TT.png')) ? 'data:image/png;base64,'.base64_encode(file_get_contents(public_path('assets/TT.png'))) : null,
            'stampImage' => ! $isPendingInvoicePreview && is_file($stampPath) ? 'data:image/png;base64,'.base64_encode(file_get_contents($stampPath)) : null,
            'emateraiImage' => $emateraiImage,
            'emateraiSerial' => $document->ematerai_serial_number ?? null,
            'logo' => is_file(public_path('assets/LOGO_URBAN_OFFICE.png')) ? 'data:image/png;base64,'.base64_encode(file_get_contents(public_path('assets/LOGO_URBAN_OFFICE.png'))) : null,
            'coverBase64' => is_file($coverSoPath) ? 'data:image/jpeg;base64,'.base64_encode(file_get_contents($coverSoPath)) : null,
            'coverAddendumBase64' => is_file($coverAddendumPath) ? 'data:image/jpeg;base64,'.base64_encode(file_get_contents($coverAddendumPath)) : null,
            'bgBase64' => is_file($bgPagePath) ? 'data:image/jpeg;base64,'.base64_encode(file_get_contents($bgPagePath)) : null,
            'isPreview' => $isPreview, 'isPendingInvoicePreview' => $isPendingInvoicePreview,
        ])->setPaper('A4', 'portrait');
    }

    private function textCoverage(string $source, string $candidate): float
    {
        $tokens = static function (string $text): array {
            preg_match_all('/[\pL\pN]{3,}/u', mb_strtolower($text), $matches);

            return array_values(array_unique($matches[0]));
        };
        $required = $tokens($source);
        if ($required === []) {
            return 0.0;
        }
        $present = array_flip($tokens($candidate));
        $matched = count(array_filter($required, static fn ($token) => isset($present[$token])));

        return $matched / count($required);
    }

    private function sourceTextHash(string $text): string
    {
        $normalized = preg_replace('/[^\pL\pN]+/u', '', mb_strtolower($text));

        return hash('sha256', (string) $normalized);
    }

    private function privateHeaders(): array
    {
        return [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'no-referrer',
        ];
    }
}
