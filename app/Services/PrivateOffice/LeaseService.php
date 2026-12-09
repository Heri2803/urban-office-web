<?php

namespace App\Services\PrivateOffice;

use App\Constants\NotarisConstants;
use App\Models\Addendum;
use App\Models\Contract;
use App\Models\Location;
use App\Models\NotarisProfile;
use App\Models\NotarisService as NotarisServiceModel;
use App\Models\Room;
use App\Models\ServicePrice;
use App\Models\Transaction;
use App\Models\User;
use App\Services\NotarisService as NotarisWorkflowService;
use App\Support\PrivateOfficeSnapshot;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LeaseService
{
    public function enabled(): void
    {
        abort_unless(config('private_office.enabled'), 503, 'Workflow kontrak PO belum diaktifkan.');
    }

    public function authorize(Contract $contract, User $actor, bool $manage = false): void
    {
        $transaction = $contract->transaction;
        if (in_array($actor->role, ['finance', 'superadmin'], true)) {
            return;
        }
        if ($actor->role === 'admin') {
            abort_unless($actor->location_id && (int) $actor->location_id === (int) $transaction?->location_id, 403);

            return;
        }
        abort_if($manage, 403);
        $legacyEmailClaim = ! $transaction?->user_id
            && ($contract->po_snapshot['legacy_email_claim'] ?? false) === true
            && $actor->email_verified_at
            && strcasecmp((string) $transaction?->email, (string) $actor->email) === 0;
        abort_unless($transaction && (($transaction->user_id && (int) $transaction->user_id === (int) $actor->id) || $legacyEmailClaim), 403);
    }

    public function latest(Contract $contract): Model
    {
        return $contract->addendums()->whereIn('status', ['active', 'renewed', 'expired'])
            ->whereHas('transaction', fn ($query) => $query->where('status', 'settlement'))
            ->orderByDesc('addendum_order')->orderByDesc('id')->first() ?? $contract;
    }

    public function quote(Room $room, int $months, ?int $priceId = null): array
    {
        $query = ServicePrice::withoutGlobalScopes()->where('room_id', $room->id)
            ->where(fn ($q) => $q->where('location_id', $room->location_id)->orWhereNull('location_id'))
            ->where('request_status', 'active')
            ->whereHas('roomType', fn ($q) => $q->where('name', 'Private Office'));
        if ($priceId) {
            $query->whereKey($priceId);
        }
        $prices = $query->orderBy('id')->get();
        $price = $prices->first(function ($p) use ($months) {
            if ($p->duration_type === 'year') {
                return $months === (int) $p->duration * 12;
            }
            if ($p->duration_type === 'month') {
                return $months === (int) $p->duration;
            }
            return false;
        }) ?? $prices->first(fn ($p) => $p->duration_type === 'month' && (int) $p->duration === 1);
        if (! $price || (float) $price->base_price <= 0) {
            throw ValidationException::withMessages(['room_id' => 'Harga PO aktif untuk unit/durasi tersebut belum tersedia.']);
        }
        $priceMonths = (int) $price->duration * ($price->duration_type === 'year' ? 12 : 1);

        return [(int) round((float) $price->base_price * $months / max(1, $priceMonths)), (int) round((float) $price->deposit), $price->service_category_id];
    }

    public function available(int $roomId, string $start, string $end, ?int $ignoreContract = null): bool
    {
        return $this->conflictPeriod($roomId, $start, $end, $ignoreContract) === null;
    }

    /**
     * Kembalikan detail periode bentrok pertama jika unit tidak tersedia pada rentang tanggal.
     */
    public function conflictPeriod(int $roomId, string $start, string $end, ?int $ignoreContract = null): ?array
    {
        $room = Room::findOrFail($roomId);
        if ($room->status === 'maintenance' && (! $room->maintenance_start || ! $room->maintenance_end)) {
            return [
                'reason'     => 'maintenance',
                'start_date' => $room->maintenance_start ? substr((string) $room->maintenance_start, 0, 10) : null,
                'end_date'   => $room->maintenance_end ? substr((string) $room->maintenance_end, 0, 10) : null,
            ];
        }
        if ($room->maintenance_start && $room->maintenance_end
            && substr($room->maintenance_start, 0, 10) <= $end && substr($room->maintenance_end, 0, 10) >= $start) {
            return [
                'reason'     => 'maintenance',
                'start_date' => substr($room->maintenance_start, 0, 10),
                'end_date'   => substr($room->maintenance_end, 0, 10),
            ];
        }
        $allocationQuery = DB::table('po_room_allocations')->where('room_id', $roomId)->whereNull('released_at')
            ->where('start_date', '<=', $end)->where('end_date', '>=', $start);
        if ($ignoreContract) {
            $allocationQuery->where('contract_id', '!=', $ignoreContract);
        }
        $allocation = $allocationQuery->orderBy('start_date')->first(['start_date', 'end_date']);
        if ($allocation) {
            return [
                'reason'     => 'allocation',
                'start_date' => (string) $allocation->start_date,
                'end_date'   => (string) $allocation->end_date,
            ];
        }
        // Historical settled PO bookings without allocations still own their periods.
        $legacy = Transaction::withoutGlobalScopes()->where('room_id', $roomId)
            ->where('status', 'settlement')->whereNotIn('id', DB::table('po_installment_payments')->select('transaction_id'))
            ->whereDate('booking_date', '<=', $end)
            ->where(function ($query) use ($start) {
                $query->whereHas('contract', fn ($contract) => $contract->whereNull('end_date')->orWhereDate('end_date', '>=', $start))
                    ->orWhereDoesntHave('contract');
            })
            ->with('contract')->cursor();
        foreach ($legacy as $transaction) {
            if ($ignoreContract && (int) $transaction->contract?->id === $ignoreContract) {
                continue;
            }
            if ($transaction->contract?->status === 'terminated') {
                continue;
            }
            $legacyStart = $transaction->contract?->start_date?->toDateString() ?? $transaction->booking_date?->toDateString();
            if (! $legacyStart) {
                continue;
            }
            $legacyEnd = $transaction->contract?->end_date?->toDateString();
            if (! $legacyEnd) {
                $legacyEnd = $transaction->calcBookingEnd($transaction->paket, ['tahun' => $transaction->tahun, 'bulan' => $transaction->bulan,
                    'minggu' => $transaction->minggu, 'hari' => $transaction->hari, 'jam' => $transaction->jam],
                    \Carbon\Carbon::parse($legacyStart.' '.($transaction->start_time ?: '00:00:00')))->subSecond()->toDateString();
            }
            if ($legacyStart <= $end && $legacyEnd >= $start) {
                return [
                    'reason'     => 'legacy',
                    'start_date' => $legacyStart,
                    'end_date'   => $legacyEnd,
                ];
            }
        }

        return null;
    }

    public function create(array $input, User $actor, bool $manual = false, ?Contract $parent = null, string $kind = 'renewal'): Model
    {
        $this->enabled();
        $periodMode = ($input['period_mode'] ?? 'duration') === 'custom_end_date' ? 'custom_end_date' : 'duration';
        if ($manual) {
            abort_unless(in_array($actor->role, ['admin', 'finance', 'superadmin'], true), 403);
        }
        if ($periodMode === 'custom_end_date') {
            abort_unless($manual, 403, 'Mode custom tanggal berakhir hanya tersedia untuk pembuatan invoice manual internal.');
            abort_if($parent !== null, 422, 'Mode custom tanggal berakhir hanya berlaku untuk kontrak awal, bukan addendum.');
        }
        if ($parent) {
            $this->authorize($parent, $actor, $manual);
            abort_unless($parent->type === 'Private Office' && $parent->status !== 'terminated', 422, 'Kontrak induk PO tidak valid.');
            if (! $manual && $kind === 'renewal') {
                abort_unless($parent->isSigned(), 422, 'Kontrak harus ditandatangani terlebih dahulu sebelum mengajukan perpanjangan.');
                $latestDoc = $this->latest($parent);
                $hasUnpaid = DB::table('po_lease_installments')
                    ->where('contract_id', $parent->id)
                    ->when($latestDoc instanceof Addendum, fn ($q) => $q->where('addendum_id', $latestDoc->id), fn ($q) => $q->whereNull('addendum_id'))
                    ->whereNull('paid_at')
                    ->exists();
                abort_if($hasUnpaid, 422, 'Perpanjangan kontrak hanya dapat diajukan setelah seluruh termin pembayaran masa sewa saat ini lunas.');
            }
        }

        return DB::transaction(function () use ($input, $actor, $manual, $parent, $kind, $periodMode) {
            $room = Room::with('location.city')->whereKey($input['room_id'])->lockForUpdate()->firstOrFail();
            if ($parent) {
                $parent = Contract::whereKey($parent->id)->lockForUpdate()->firstOrFail();
            }
            abort_unless($room->location && $room->location->is_active, 422, 'Cabang tidak aktif.');
            if ($manual && $actor->role === 'admin') {
                abort_unless($actor->location_id && (int) $actor->location_id === (int) $room->location_id, 403);
            }
            $poType = \App\Models\RoomType::where('name', 'Private Office')->value('id');
            abort_unless($poType && $room->supportsRoomType($poType), 422, 'Pilih unit Private Office.');
            $latest = $parent ? $this->latest($parent) : null;
            if ($parent) {
                abort_unless(in_array($latest->status, ['active', 'expired', 'renewed'], true), 422, 'Parent belum sah.');
                abort_unless($parent->transaction?->status === 'settlement', 422, 'Kontrak induk belum dibayar.');
            }
            $periods = app(LeasePeriodService::class);
            if ($periodMode === 'custom_end_date') {
                if (empty($input['custom_end_date'])) {
                    throw ValidationException::withMessages(['custom_end_date' => 'Tanggal berakhir wajib diisi untuk mode custom.']);
                }
                [$start, $end, $months, $days, $durationText] = $periods->resolveCustomEndDate(
                    $input['start_date'],
                    (string) $input['custom_end_date']
                );
            } else {
                [$start, $end, $months] = $periods->resolvePeriod($input['start_date'], $input['duration_type'], (int) $input['duration']);
                $days = 0;
                $durationText = LeasePeriodService::formatDurationText($months, 0);
            }
            $latestSnapshot = $latest?->po_snapshot ?? [];
            $currentRoomId = $latestSnapshot['room']['id'] ?? $parent?->transaction?->room_id;
            if ($parent && $kind === 'renewal') {
                abort_unless((int) $room->location_id === (int) $parent->transaction->location_id, 422, 'Pindah unit saat perpanjangan harus dalam cabang yang sama.');
                abort_unless($start > $latest->end_date->toDateString(), 422, 'Renewal harus setelah akhir periode terakhir.');
            }
            if ($parent && $kind === 'transfer') {
                abort_unless($manual, 403);
                abort_unless((int) $room->location_id === (int) $parent->transaction->location_id, 422, 'Pindah unit harus dalam cabang yang sama.');
                abort_unless((int) $room->id !== (int) $currentRoomId, 422, 'Unit tujuan harus berbeda.');
                abort_unless($start >= max(now()->toDateString(), $latest->start_date->toDateString()) && $start <= $latest->end_date->toDateString(), 422, 'Tanggal pindah di luar periode berjalan.');
                $end = $latest->end_date->toDateString();
            }
            if ($conflict = $this->conflictPeriod($room->id, $start, $end, $kind === 'transfer' ? $parent?->id : null)) {
                $conflictMsg = ($conflict['start_date'] && $conflict['end_date'])
                    ? 'Unit tidak tersedia pada periode tersebut (bentrok dengan jadwal '
                        .CarbonImmutable::parse($conflict['start_date'])->format('d/m/Y')
                        .' s/d '
                        .CarbonImmutable::parse($conflict['end_date'])->format('d/m/Y').').'
                    : 'Unit sedang dalam status maintenance dan tidak tersedia.';

                throw ValidationException::withMessages(['room_id' => $conflictMsg]);
            }
            if ($manual) {
                $rent = (int) $input['rent_amount'];
                $deposit = $parent ? 0 : (int) ($input['deposit'] ?? 0);
                $category = $input['service_category_id'] ?? null;
            } else {
                try {
                    [$rent, $deposit, $category] = $this->quote($room, $months, $input['service_price_id'] ?? null);
                } catch (ValidationException $e) {
                    if ($parent && (int) $room->id === (int) $currentRoomId && ! empty($latestSnapshot['rent_amount'])) {
                        $baseMonthly = (int) round((float) $latestSnapshot['rent_amount'] / max(1, (int) ($latestSnapshot['months'] ?? 12)));
                        $rent = $baseMonthly * $months;
                        $deposit = 0;
                        $category = $parent->transaction?->service_category_id;
                    } else {
                        throw $e;
                    }
                }
                $deposit = $parent ? 0 : $deposit;
            }
            $discount = 0;
            if (! $manual && ! empty($input['promo_code'])) {
                $promo = app(\App\Services\PromoService::class)->validate($input['promo_code'], $actor->id, $rent, (string) $room->location_id, 'Private Office');
                if (! ($promo['valid'] ?? false)) {
                    throw ValidationException::withMessages(['promo_code' => $promo['message'] ?? 'Promo tidak valid.']);
                }
                $discount = min($rent, max(0, (int) round($promo['discount_amount'] ?? 0)));
            }
            $enableBundling = ! empty($input['enable_bundling']);
            $useNotarisPartner = $enableBundling && ! empty($input['bundling_use_notaris_partner']);
            $bundlingService = null;
            $notarisProfile = null;
            $bundlingAmount = 0;

            if ($enableBundling) {
                abort_unless($manual, 422, 'Opsi bundling pada alur ini hanya tersedia untuk invoice manual internal.');
                abort_if($parent !== null, 422, 'Bundling pendirian badan usaha hanya berlaku untuk kontrak awal, bukan addendum atau perpanjangan.');

                $bundlingService = NotarisServiceModel::whereKey((int) ($input['bundling_notaris_service_id'] ?? 0))
                    ->where('is_active', true)
                    ->when(
                        Schema::hasColumn('notaris_services', 'show_in_manual_invoice'),
                        fn ($q) => $q->where('show_in_manual_invoice', true),
                        fn ($q) => $q->where('category', NotarisConstants::CATEGORY_BUNDLING)
                    )
                    ->first();
                abort_unless($bundlingService, 422, 'Paket bundling pendirian badan usaha tidak valid atau tidak aktif.');

                $bundlingAmount = (int) round((float) ($input['bundling_amount'] ?? 0));
                abort_unless($bundlingAmount > 0, 422, 'Nominal biaya bundling pendirian harus lebih dari 0.');

                if ($useNotarisPartner && ! empty($input['bundling_notaris_profile_id'])) {
                    $notarisProfile = NotarisProfile::whereKey((int) $input['bundling_notaris_profile_id'])
                        ->where('status', NotarisConstants::PROFILE_STATUS_APPROVED)
                        ->first();
                    abort_unless($notarisProfile, 422, 'Akun rekanan notaris tidak valid atau belum berstatus approved.');
                }
            }

            $total = $rent - $discount + $deposit + $bundlingAmount;
            $upfrontFixed = $deposit + $bundlingAmount;
            abort_unless($total > 0 || ($manual && $kind === 'transfer'), 422, 'Nominal harus positif.');
            $schedule = $this->schedule($input, $total, $start, $end, $manual, $deposit, $months, $periodMode, $bundlingAmount);
            abort_unless($schedule[0]['amount'] >= $upfrontFixed, 422, 'Termin pertama harus mencakup seluruh deposit dan biaya bundling pendirian.');
            $owner = $parent?->transaction?->user_id
                ? User::find($parent->transaction->user_id)
                : ($manual
                    ? (! empty($input['user_id'])
                        ? User::findOrFail($input['user_id'])
                        : (! empty($input['email'])
                            ? User::whereRaw('LOWER(email) = ?', [strtolower(trim($input['email']))])->first()
                            : null))
                    : $actor);
            if ($manual && ! $owner && ! empty($input['email'])) {
                $owner = User::create([
                    'name' => $input['nama_lengkap'] ?? $input['company_name'] ?? 'Customer',
                    'email' => strtolower(trim($input['email'])),
                    'role' => 'customer',
                    'password' => bcrypt(Str::random(24)),
                ]);
                $owner->forceFill(['email_verified_at' => now()])->save();
            }
            if ($manual && ! $owner) {
                throw ValidationException::withMessages(['user_id' => 'Kontrak manual harus ditautkan ke akun customer dengan email terverifikasi.']);
            }
            $party = $parent ? ($parent->po_snapshot['party'] ?? []) : [];
            $party = array_merge($party, array_filter(array_intersect_key($input, array_flip(['nama_lengkap', 'company_name', 'entity_type', 'business_field', 'company_address', 'representative_address', 'representative_position', 'nik', 'identity_type', 'npwp', 'email', 'phone'])), fn ($v) => $v !== null));
            if ($parent) {
                $party = $latestSnapshot['party'] ?? $parent->po_snapshot['party'];
            }
            if ($owner) {
                $party['email'] = $owner->email;
            }
            $key = hash('sha256', json_encode([$actor->id, $owner?->id, $parent?->id, $kind, $room->id, $start, $end, $rent, $deposit, $discount, $bundlingAmount, $bundlingService?->id, $useNotarisPartner, $notarisProfile?->id, $party, $schedule]));
            $existing = DB::table('po_lease_installments')->where('request_key', $key)->first();
            if ($existing) {
                $existingTransaction = Transaction::withoutGlobalScopes()->find($existing->transaction_id);
                if ($existingTransaction && ($existingTransaction->status === 'settlement' || ($existingTransaction->status === 'pending'
                    && (! $existingTransaction->expired_at || CarbonImmutable::parse($existingTransaction->expired_at)->isFuture())))) {
                    return $existing->addendum_id ? Addendum::findOrFail($existing->addendum_id) : Contract::findOrFail($existing->contract_id);
                }
                DB::table('po_lease_installments')->where('id', $existing->id)->update(['request_key' => null]);
            }
            $snapshot = [
                'template_version' => config('private_office.template_version'), 'kind' => $parent ? $kind : 'initial',
                'clauses' => json_decode(file_get_contents(resource_path('data/private-office-clauses.json')), true),
                'party' => $party, 'room' => ['id' => $room->id, 'number' => $room->room_number, 'floor' => $room->floor, 'size_m2' => $room->size_m2, 'capacity' => $room->capacity],
                'location' => ['id' => $room->location_id, 'name' => $room->location->name, 'address' => $room->location->address, 'city' => $room->location->city?->name],
                'start_date' => $start, 'end_date' => $end, 'months' => $months, 'days' => $days,
                'period_mode' => $periodMode, 'duration_text' => $durationText, 'contract_date' => $input['contract_date'] ?? now()->toDateString(),
                'rent_amount' => $rent, 'discount_amount' => $discount, 'deposit' => $deposit, 'bundling_amount' => $bundlingAmount, 'total_amount' => $total,
                'bundling' => $enableBundling ? [
                    'service_id' => $bundlingService->id,
                    'service_name' => $bundlingService->name,
                    'amount' => $bundlingAmount,
                    'use_notaris_partner' => $useNotarisPartner,
                    'notaris_profile_id' => $notarisProfile?->id,
                ] : null,
                'schedule' => $schedule, 'facilities' => $input['facilities'] ?? '', 'notes' => $input['notes'] ?? '',
                'previous_document_id' => $latest?->id, 'previous_number' => $latest ? ($latest instanceof Addendum ? $latest->addendum_number : $latest->contract_number) : null,
                'previous_room_id' => $currentRoomId,
            ];
            $base = array_merge(array_intersect_key($party, array_flip((new Transaction)->getFillable())), [
                'user_id' => $owner?->id ?? $parent?->transaction?->user_id, 'city_id' => $room->location->city_id,
                'location_id' => $room->location_id, 'room_id' => $room->id, 'room_type' => 'Private Office',
                'service_category_id' => $category, 'booking_date' => $start, 'contract_date' => $snapshot['contract_date'],
                'paket' => 'monthly', 'bulan' => $months > 0 ? $months : null, 'hari' => $days > 0 ? $days : null, 'tahun' => null, 'start_time' => null,
                'status' => 'pending', 'payment_type' => $manual ? 'manual' : null, 'gross_amount' => $schedule[0]['amount'],
                'deposit' => min($deposit, $schedule[0]['amount']),
                'bundling_notaris_service_id' => $enableBundling ? $bundlingService->id : null,
                'bundling_amount' => $bundlingAmount,
                'bundling_use_notaris_partner' => $useNotarisPartner,
                'discount_amount' => $discount, 'promo_code' => $input['promo_code'] ?? null,
                'order_id' => ($manual ? 'MANUAL-ORDER-' : 'ORDER-').strtoupper(Str::random(10)).'-'.time(), 'created_by' => $actor->id,
                'transaction_time' => now(),
                'expired_at' => now()->addHours($manual ? Transaction::manualExpiryHours() : Transaction::snapExpiryHours()),
            ]);
            $base = array_intersect_key($base, array_flip(Schema::getColumnListing('transactions')));
            $transaction = new Transaction($base);
            $transaction->saveQuietly();
            $invoice = $this->invoice($transaction, $actor->id, $manual);
            if (! $parent) {
                $document = Contract::create([
                    'transaction_id' => $transaction->id, 'invoice_id' => $invoice->id, 'created_by' => $actor->id,
                    'type' => 'Private Office', 'status' => 'draft', 'payment_scheme' => count($schedule) > 1 ? 'monthly' : 'full',
                    'contract_date' => $snapshot['contract_date'], 'start_date' => $start, 'end_date' => $end,
                ]);
                $contract = $document;
            } else {
                $order = max(1, (int) $parent->addendums()->max('addendum_order')) + 1;
                $document = Addendum::create([
                    'contract_id' => $parent->id, 'transaction_id' => $transaction->id, 'invoice_id' => $invoice->id,
                    'parent_addendum_id' => $latest instanceof Addendum ? $latest->id : null,
                    'addendum_order' => $order, 'sequence_number' => $order, 'addendum_date' => $start,
                    'start_date' => $start, 'end_date' => $end, 'duration' => $months, 'duration_type' => 'month',
                    'gross_amount' => $total, 'status' => 'draft', 'created_by' => $actor->id,
                ]);
                $contract = $parent;
            }
            $document->forceFill(['po_snapshot' => $snapshot, 'po_processing_status' => 'pending'] + ($parent ? ['po_kind' => $kind] : []))->save();
            foreach ($schedule as $index => $item) {
                $installmentId = DB::table('po_lease_installments')->insertGetId([
                    'contract_id' => $contract->id, 'addendum_id' => $parent ? $document->id : null,
                    'transaction_id' => $index === 0 ? $transaction->id : null, 'position' => $index + 1,
                    'amount' => $item['amount'], 'due_date' => $item['due_date'], 'request_key' => $index === 0 ? $key : null,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                if ($index === 0) {
                    DB::table('po_installment_payments')->insert(['installment_id' => $installmentId, 'transaction_id' => $transaction->id, 'created_at' => now(), 'updated_at' => now()]);
                }
            }
            $this->audit($contract->id, $parent ? $document->id : null, $transaction->id, 'created', ['kind' => $snapshot['kind']], $actor->id);

            if (! $parent && $enableBundling && $useNotarisPartner && $bundlingService) {
                app(NotarisWorkflowService::class)->createManualBundlingRequest(
                    $transaction,
                    $bundlingService,
                    $rent,
                    $bundlingAmount,
                    $notarisProfile,
                    $contract,
                    $input['notes'] ?? null
                );
            }

            return $document;
        }, 3);
    }

    public function issueFromTransaction(Transaction $transaction, User $actor, array $legalInput = []): Contract
    {
        $this->enabled();
        abort_unless(in_array($actor->role, ['admin', 'finance', 'superadmin'], true), 403);
        abort_unless($transaction->room_type === 'Private Office', 422, 'Transaksi ini bukan layanan Private Office.');
        abort_unless($transaction->status === 'settlement', 422, 'Hanya transaksi yang sudah lunas (settlement) yang dapat langsung diterbitkan kontraknya.');

        $contract = DB::transaction(function () use ($transaction, $actor, $legalInput) {
            $transaction = Transaction::withoutGlobalScopes()->whereKey($transaction->id)->lockForUpdate()->firstOrFail();

            $room = $transaction->room_id
                ? Room::with('location.city')->whereKey($transaction->room_id)->lockForUpdate()->first()
                : null;
            $locationId = $room?->location_id ?? $transaction->location_id;
            $location = $room?->location ?? ($locationId ? Location::with('city')->find($locationId) : null);
            abort_unless($locationId && $location, 422, 'Lokasi transaksi Private Office tidak ditemukan.');
            if ($actor->role === 'admin') {
                abort_unless($actor->location_id && (int) $actor->location_id === (int) $locationId, 403);
            }

            $cleanLegal = array_filter(
                array_intersect_key($legalInput, array_flip([
                    'contract_date',
                    'nama_lengkap',
                    'company_name',
                    'entity_type',
                    'business_field',
                    'company_address',
                    'representative_position',
                    'nik',
                    'identity_type',
                    'npwp',
                ])),
                fn ($v) => $v !== null && $v !== ''
            );

            if (! empty($cleanLegal)) {
                $txColumns = array_flip(Schema::getColumnListing('transactions'));
                $txUpdates = array_intersect_key($cleanLegal, $txColumns);
                if (! empty($txUpdates)) {
                    $transaction->forceFill($txUpdates)->saveQuietly();
                }
            }

            $existingContract = $transaction->contract
                ?? $transaction->renewalAddendum?->contract;

            if (! $existingContract && Schema::hasTable('po_lease_installments')) {
                $linkedContractId = DB::table('po_lease_installments')
                    ->where('transaction_id', $transaction->id)
                    ->value('contract_id');

                if (! $linkedContractId && Schema::hasTable('po_installment_payments')) {
                    $linkedContractId = DB::table('po_installment_payments as pip')
                        ->join('po_lease_installments as pli', 'pli.id', '=', 'pip.installment_id')
                        ->where('pip.transaction_id', $transaction->id)
                        ->value('pli.contract_id');
                }

                if ($linkedContractId) {
                    $existingContract = Contract::find($linkedContractId);
                }
            }

            if ($existingContract) {
                $existingContract = Contract::whereKey($existingContract->id)->lockForUpdate()->firstOrFail();
                if (! empty($cleanLegal) && ! $transaction->renewalAddendum) {
                    $snapshot = is_array($existingContract->po_snapshot) ? $existingContract->po_snapshot : [];
                    $party = array_merge($snapshot['party'] ?? [], $cleanLegal);
                    $snapshot['party'] = $party;
                    if (! empty($cleanLegal['contract_date'])) {
                        $snapshot['contract_date'] = $cleanLegal['contract_date'];
                        $existingContract->contract_date = $cleanLegal['contract_date'];
                    }
                    $existingContract->forceFill([
                        'contract_date' => $existingContract->contract_date,
                        'po_snapshot' => $snapshot,
                    ])->save();

                    if ($existingContract->status === 'active') {
                        $this->createVersion($existingContract->id, null, $snapshot);
                        $this->audit($existingContract->id, null, $transaction->id, 'legal_updated', ['fields' => array_keys($cleanLegal)], $actor->id);
                    }
                }

                return $existingContract;
            }

            $startDate = ($transaction->booking_date ?? $transaction->created_at ?? now())->toDateString();
            if ((int) $transaction->tahun >= 1 || $transaction->paket === 'yearly') {
                [$start, $end, $months] = app(LeasePeriodService::class)->resolvePeriod($startDate, 'year', max(1, (int) ($transaction->tahun ?: 1)));
            } elseif ((int) $transaction->bulan >= 1 || $transaction->paket === 'monthly') {
                [$start, $end, $months] = app(LeasePeriodService::class)->resolvePeriod($startDate, 'month', max(1, (int) ($transaction->bulan ?: 1)));
            } else {
                $days = max(1, (int) ($transaction->hari ?: ($transaction->minggu ? $transaction->minggu * 7 : 30)));
                $start = CarbonImmutable::parse($startDate)->toDateString();
                $end = CarbonImmutable::parse($startDate)->addDays($days - 1)->toDateString();
                $months = max(1, (int) ceil($days / 30));
            }

            $total = max(0, (int) round((float) $transaction->gross_amount));
            $deposit = max(0, min($total, (int) round((float) ($transaction->deposit ?? 0))));
            $discount = max(0, (int) round((float) ($transaction->discount_amount ?? 0)));
            $rent = max(0, $total - $deposit + $discount);
            $contractDate = $cleanLegal['contract_date']
                ?? ($transaction->contract_date ?? $transaction->booking_date ?? $transaction->created_at ?? now())->toDateString();

            $party = array_filter([
                'nama_lengkap' => $cleanLegal['nama_lengkap'] ?? ($transaction->nama_lengkap ?: ($transaction->user?->name ?? 'Penyewa')),
                'company_name' => $cleanLegal['company_name'] ?? ($transaction->company_name ?: ($transaction->nama_lengkap ?: 'Penyewa Private Office')),
                'entity_type' => $cleanLegal['entity_type'] ?? $transaction->entity_type,
                'business_field' => $cleanLegal['business_field'] ?? $transaction->business_field,
                'company_address' => $cleanLegal['company_address'] ?? $transaction->company_address,
                'representative_position' => $cleanLegal['representative_position'] ?? null,
                'nik' => $cleanLegal['nik'] ?? $transaction->nik,
                'identity_type' => $cleanLegal['identity_type'] ?? ($transaction->identity_type ?: 'ktp'),
                'npwp' => $cleanLegal['npwp'] ?? $transaction->npwp,
                'email' => $transaction->email ?: $transaction->user?->email,
                'phone' => $transaction->phone,
            ], fn ($v) => $v !== null && $v !== '');

            $schedule = [['amount' => $total, 'due_date' => $start]];

            $snapshot = [
                'template_version' => config('private_office.template_version'),
                'kind' => 'initial',
                'clauses' => json_decode(file_get_contents(resource_path('data/private-office-clauses.json')), true),
                'party' => $party,
                'room' => [
                    'id' => $room?->id,
                    'number' => $room?->room_number ?? ($transaction->room_number ?: '-'),
                    'floor' => $room?->floor ?? '-',
                    'size_m2' => $room?->size_m2 ?? '-',
                    'capacity' => $room?->capacity,
                    'location' => $location->name,
                ],
                'location' => [
                    'id' => $locationId,
                    'name' => $location->name,
                    'address' => $location->address,
                    'city' => $location->city?->name,
                ],
                'start_date' => $start,
                'end_date' => $end,
                'months' => $months,
                'contract_date' => $contractDate,
                'rent_amount' => $rent,
                'discount_amount' => $discount,
                'deposit' => $deposit,
                'total_amount' => $total,
                'schedule' => $schedule,
                'facilities' => '',
                'notes' => '',
                'previous_document_id' => null,
                'previous_number' => null,
                'previous_room_id' => null,
            ];

            $invoice = $transaction->invoice ?: $this->invoice($transaction, $actor->id, true);
            if ($invoice->status !== 'settlement') {
                $invoice->forceFill(['status' => 'settlement'])->save();
            }

            $document = Contract::create([
                'transaction_id' => $transaction->id,
                'invoice_id' => $invoice->id,
                'created_by' => $actor->id,
                'type' => 'Private Office',
                'status' => 'draft',
                'payment_scheme' => 'full',
                'contract_date' => $contractDate,
                'start_date' => $start,
                'end_date' => $end,
            ]);
            $document->forceFill([
                'po_snapshot' => $snapshot,
                'po_processing_status' => 'pending',
            ])->save();

            $installmentId = DB::table('po_lease_installments')
                ->where('transaction_id', $transaction->id)
                ->value('id');

            if (! $installmentId) {
                $installmentId = DB::table('po_lease_installments')->insertGetId([
                    'contract_id' => $document->id,
                    'addendum_id' => null,
                    'transaction_id' => $transaction->id,
                    'position' => 1,
                    'amount' => $total,
                    'due_date' => $start,
                    'request_key' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            if (! DB::table('po_installment_payments')->where('transaction_id', $transaction->id)->exists()) {
                DB::table('po_installment_payments')->insert([
                    'installment_id' => $installmentId,
                    'transaction_id' => $transaction->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $this->audit($document->id, null, $transaction->id, 'created_from_settled_transaction', ['order_id' => $transaction->order_id], $actor->id);

            return $document;
        }, 3);

        $this->settle($transaction->fresh());

        return $contract->fresh();
    }

    public function schedule(array $input, int $total, string $start, string $end, bool $manual, int $deposit = 0, ?int $periodMonths = null, string $periodMode = 'duration', int $bundlingAmount = 0): array
    {
        if ($manual && ! empty($input['installments'])) {
            $schedule = array_map(fn ($item) => ['amount' => (int) $item['amount'], 'due_date' => CarbonImmutable::parse($item['due_date'])->toDateString()], $input['installments']);
        } else {
            $count = (int) ($input['installment_count'] ?? 1);
            abort_unless($count >= 1 && $count <= 60 && ($total === 0 ? $count === 1 : $total >= $count), 422, 'Jumlah termin tidak valid.');
            $unit = $input['duration_type'] ?? 'month';
            $duration = (int) ($input['duration'] ?? 1);
            $totalMonths = $periodMode === 'custom_end_date'
                ? max(0, (int) $periodMonths)
                : (in_array($unit, ['yearly', 'year'], true) ? $duration * 12 : $duration);
            if ($periodMode === 'custom_end_date' && $totalMonths < 2 && $count > 1) {
                throw ValidationException::withMessages([
                    'installment_count' => 'Rentang sewa kurang dari 2 bulan hanya mendukung 1x pembayaran penuh (tanpa termin).',
                ]);
            }
            if ($periodMode === 'custom_end_date' && $count > 1 && $count > $totalMonths) {
                throw ValidationException::withMessages([
                    'installment_count' => 'Jumlah termin melebihi batas rentang tanggal berakhir kontrak.',
                ]);
            }
            $schedule = [];
            $upfrontFixed = $deposit + $bundlingAmount;
            $rentTotal = max(0, $total - $upfrontFixed);
            $base = intdiv($rentTotal, $count);
            $stepMonths = ($count > 1 && $totalMonths >= $count) ? intdiv($totalMonths, $count) : 1;
            for ($i = 0; $i < $count; $i++) {
                $dueDate = CarbonImmutable::parse($start)->addMonthsNoOverflow($i * $stepMonths)->toDateString();
                if ($periodMode === 'custom_end_date' && $count > 1 && $dueDate > $end) {
                    throw ValidationException::withMessages([
                        'installment_count' => 'Jumlah termin melebihi batas rentang tanggal berakhir kontrak.',
                    ]);
                }
                $schedule[] = [
                    'amount' => $base + ($i === 0 ? $upfrontFixed : 0) + ($i === $count - 1 ? $rentTotal % $count : 0),
                    'due_date' => $dueDate,
                ];
            }
        }
        abort_unless(count($schedule) >= 1 && count($schedule) <= 60 && array_sum(array_column($schedule, 'amount')) === $total, 422, 'Total termin harus sama dengan nilai kontrak.');
        $last = null;
        foreach ($schedule as $item) {
            abort_unless(($item['amount'] > 0 || ($total === 0 && count($schedule) === 1))
                && $item['due_date'] >= $start && $item['due_date'] <= $end
                && (! $last || $item['due_date'] >= $last), 422, 'Nominal/tanggal termin harus berurutan dan berada dalam periode kontrak.');
            $last = $item['due_date'];
        }

        return $schedule;
    }

    public function invoice(Transaction $transaction, int $actorId, bool $manual): \App\Models\Invoice
    {
        return \App\Models\Invoice::firstOrCreate(['transaction_id' => $transaction->id], [
            // Do not invoke legacy getNextSequence(): it rewrites historical
            // invoice numbers as a side effect. Transaction ID is stable and unique.
            'invoice_number' => $transaction->order_id.'/PO/'.now()->format('Ymd').'/'.str_pad($transaction->id, 3, '0', STR_PAD_LEFT).'/'.now()->year,
            'status' => 'pending', 'created_by' => $actorId,
            'settlement_request_status' => $manual ? 'pending' : null, 'settlement_requested_by' => $manual ? $actorId : null,
        ]);
    }

    public function checkout(Transaction $transaction): string
    {
        return DB::transaction(function () use ($transaction) {
            $transaction = Transaction::withoutGlobalScopes()->whereKey($transaction->id)->lockForUpdate()->firstOrFail();
            abort_unless($transaction->status === 'pending' && (! $transaction->expired_at || CarbonImmutable::parse($transaction->expired_at)->isFuture()), 422, 'Pembayaran tidak dapat dilanjutkan.');
            if (! $transaction->snap_token) {
                $transaction->forceFill(['snap_token' => app(PaymentGateway::class)->token($transaction)])->saveQuietly();
            }

            return $transaction->snap_token;
        });
    }

    public function installment(int $id, User $actor, bool $manual): Transaction
    {
        return DB::transaction(function () use ($id, $actor, $manual) {
            $item = DB::table('po_lease_installments')->where('id', $id)->lockForUpdate()->first();
            abort_unless($item, 404);
            $contract = Contract::findOrFail($item->contract_id);
            $this->authorize($contract, $actor, $manual);
            abort_if($contract->status === 'terminated', 422, 'Kontrak dihentikan.');
            if ($item->transaction_id) {
                $existing = Transaction::withoutGlobalScopes()->findOrFail($item->transaction_id);
                if ($item->paid_at || ($existing->status === 'pending' && (! $existing->expired_at || CarbonImmutable::parse($existing->expired_at)->isFuture()))) {
                    return $existing;
                }
            }
            $first = DB::table('po_lease_installments')->where('contract_id', $item->contract_id)->where('addendum_id', $item->addendum_id)->orderBy('position')->first();
            abort_unless($item->position === 1 || $first?->paid_at, 422, 'Termin pertama belum dibayar.');
            $source = Transaction::withoutGlobalScopes()->findOrFail($first->transaction_id);
            $transaction = $source->replicate();
            $transaction->forceFill([
                'order_id' => ($manual ? 'MANUAL-ORDER-' : 'ORDER-').strtoupper(Str::random(10)).'-'.time(),
                'gross_amount' => $item->amount,
                'deposit' => $item->position === 1 ? $source->deposit : 0,
                'bundling_notaris_service_id' => $item->position === 1 ? $source->bundling_notaris_service_id : null,
                'bundling_amount' => $item->position === 1 ? $source->bundling_amount : 0,
                'bundling_use_notaris_partner' => $item->position === 1 ? (bool) $source->bundling_use_notaris_partner : false,
                'discount_amount' => 0, 'promo_code' => null, 'status' => 'pending', 'payment_type' => $manual ? 'manual' : null,
                'snap_token' => null, 'redirect_url' => null, 'transaction_time' => now(),
                'expired_at' => now()->addHours($manual ? Transaction::manualExpiryHours() : Transaction::snapExpiryHours()), 'created_by' => $actor->id,
            ])->saveQuietly();
            $this->invoice($transaction, $actor->id, $manual);
            DB::table('po_lease_installments')->where('id', $id)->update(['transaction_id' => $transaction->id, 'updated_at' => now()]);
            DB::table('po_installment_payments')->insert(['installment_id' => $id, 'transaction_id' => $transaction->id, 'created_at' => now(), 'updated_at' => now()]);
            $this->audit($contract->id, $item->addendum_id, $transaction->id, 'installment_created', ['position' => $item->position], $actor->id);

            return $transaction;
        });
    }

    public function handles(Transaction $transaction): bool
    {
        return $transaction->room_type === 'Private Office' && Schema::hasTable('po_lease_installments')
            && DB::table('po_installment_payments')->where('transaction_id', $transaction->id)->exists();
    }

    public function paymentItem(int $transactionId): ?object
    {
        return DB::table('po_lease_installments as i')->join('po_installment_payments as p', 'p.installment_id', '=', 'i.id')
            ->where('p.transaction_id', $transactionId)->select('i.*')->first();
    }

    public function settle(Transaction $transaction): void
    {
        if (! $this->handles($transaction) || $transaction->status !== 'settlement') {
            return;
        }
        $item = $this->paymentItem($transaction->id);
        $document = $item->addendum_id ? Addendum::findOrFail($item->addendum_id) : Contract::findOrFail($item->contract_id);
        $snapshot = $document->po_snapshot;
        DB::transaction(function () use ($transaction, $item, $document, $snapshot) {
            $snapshotRoomId = $snapshot['room']['id'] ?? null;
            $roomIds = array_filter([$snapshotRoomId, (($snapshot['kind'] ?? null) === 'transfer' ? ($snapshot['previous_room_id'] ?? null) : null)]);
            if (! empty($roomIds)) {
                Room::whereIn('id', $roomIds)->orderBy('id')->lockForUpdate()->get();
            }
            $contract = Contract::whereKey($item->contract_id)->lockForUpdate()->firstOrFail();
            $lockedItem = DB::table('po_lease_installments')->where('id', $item->id)->lockForUpdate()->first();
            if ($lockedItem->paid_at && (int) $lockedItem->paid_transaction_id !== (int) $transaction->id) {
                DB::table('po_installment_payments')->where('transaction_id', $transaction->id)->update(['outcome' => 'duplicate_received', 'updated_at' => now()]);
                $this->audit($contract->id, $item->addendum_id, $transaction->id, 'extra_payment_received');

                return;
            }
            DB::table('po_lease_installments')->where('id', $item->id)->update(['paid_at' => $lockedItem->paid_at ?? now(), 'paid_transaction_id' => $transaction->id, 'updated_at' => now()]);
            DB::table('po_installment_payments')->where('transaction_id', $transaction->id)->update(['outcome' => 'applied', 'updated_at' => now()]);
            if (! $lockedItem->paid_at && config('private_office.notifications_enabled')) {
                \App\Jobs\NotifyPrivateOfficePayment::dispatch($transaction->id)->afterCommit();
            }
            $document->refresh();
            if ($item->position > 1 || DB::table('po_room_allocations')->where('contract_id', $item->contract_id)->where('addendum_id', $item->addendum_id)->exists()) {
                return;
            }
            if ($contract->status === 'terminated' || ($snapshotRoomId && ! $this->available((int) $snapshotRoomId, $snapshot['start_date'], $snapshot['end_date'], ($snapshot['kind'] ?? null) === 'transfer' ? $contract->id : null))) {
                $document->forceFill(['po_processing_status' => 'conflict', 'po_processing_reason' => 'Pembayaran diterima; unit/periode perlu direkonsiliasi Finance.'])->save();
                DB::table('po_installment_payments')->where('transaction_id', $transaction->id)->update(['outcome' => 'allocation_conflict']);
                $this->audit($contract->id, $item->addendum_id, $transaction->id, 'settlement_conflict');

                return;
            }
            if ($document instanceof Addendum) {
                $parent = $this->latest($contract);
                $expected = $snapshot['previous_document_id'];
                if ((int) $parent->id !== (int) $expected || ($parent instanceof Addendum) !== (bool) $document->parent_addendum_id) {
                    $document->forceFill(['po_processing_status' => 'conflict', 'po_processing_reason' => 'Rantai dokumen telah berubah; perlu rekonsiliasi.'])->save();
                    DB::table('po_installment_payments')->where('transaction_id', $transaction->id)->update(['outcome' => 'chain_conflict', 'updated_at' => now()]);
                    $this->audit($contract->id, $item->addendum_id, $transaction->id, 'chain_conflict', [
                        'expected_document_id' => $expected,
                        'current_document_id' => $parent->id,
                        'current_document_type' => $parent instanceof Addendum ? 'addendum' : 'contract',
                    ]);

                    return;
                }
                if ($snapshot['kind'] === 'transfer') {
                    DB::table('po_room_allocations')->where('contract_id', $contract->id)->whereNull('released_at')
                        ->where('start_date', '>=', $snapshot['start_date'])->where('end_date', '<=', $snapshot['end_date'])
                        ->update(['released_at' => now(), 'updated_at' => now()]);
                    DB::table('po_room_allocations')->where('contract_id', $contract->id)->whereNull('released_at')
                        ->where('start_date', '<=', $snapshot['start_date'])->where('end_date', '>=', $snapshot['start_date'])
                        ->update(['end_date' => CarbonImmutable::parse($snapshot['start_date'])->subDay()->toDateString(), 'updated_at' => now()]);
                }
                // PO uses processing metadata for successor state; legacy enum may lack renewed.
                $parent->forceFill(['po_processing_status' => 'renewed'])->save();
            }
            if ($snapshotRoomId) {
                DB::table('po_room_allocations')->insert([
                    'room_id' => $snapshotRoomId, 'contract_id' => $contract->id, 'addendum_id' => $item->addendum_id,
                    'start_date' => $snapshot['start_date'], 'end_date' => $snapshot['end_date'], 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            $roman = fn (int $number) => $this->roman($number);
            $date = CarbonImmutable::parse($snapshot['contract_date']);
            $number = $transaction->order_id.'/'.($document instanceof Addendum ? 'ADD-'.$roman($document->addendum_order).'/' : '').'SO/'.str_pad($document->id, 3, '0', STR_PAD_LEFT).'/Urban Office/'.$roman($date->month).'/'.$date->year;
            $numberField = $document instanceof Addendum ? 'addendum_number' : 'contract_number';
            $document->forceFill(['status' => 'active', 'po_processing_status' => 'active', 'po_processing_reason' => null,
                $numberField => $document->getRawOriginal($numberField) ?: $number,
                'public_token' => $document->public_token ?: Str::random(64),
                'token_expires_at' => $document->token_expires_at ?: now()->addDays((int) config('private_office.verification_token_days', 3650))])->save();
            $this->createVersion($contract->id, $item->addendum_id, $snapshot);
            $this->audit($contract->id, $item->addendum_id, $transaction->id, 'activated');

            if (($snapshot['kind'] ?? 'initial') !== 'transfer') {
                app(\App\Services\CafeVoucherService::class)->grantForSettledTransaction($transaction->fresh() ?? $transaction);
            }

            if (! $item->addendum_id) {
                app(NotarisWorkflowService::class)->activateManualBundlingForTransaction(
                    $transaction,
                    $contract,
                    auth()->id()
                );
            }
        }, 3);
    }

    public function createVersion(int $contractId, ?int $addendumId, array $snapshot): int
    {
        $version = (int) DB::table('po_document_versions')->where('contract_id', $contractId)->where('addendum_id', $addendumId)->max('version') + 1;

        return DB::table('po_document_versions')->insertGetId([
            'contract_id' => $contractId,
            'addendum_id' => $addendumId,
            'document_key' => $addendumId ? 'A'.$addendumId : 'C'.$contractId,
            'version' => $version,
            'snapshot' => PrivateOfficeSnapshot::encode($snapshot),
            'snapshot_hash' => PrivateOfficeSnapshot::hash($snapshot),
            'created_by' => auth()->id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function updatePartyPosition(Contract $contract, ?Addendum $addendum, ?string $rawPosition, User $actor): void
    {
        $position = filled($rawPosition) ? trim($rawPosition) : null;

        DB::transaction(function () use ($contract, $addendum, $position, $actor) {
            $lockedContract = Contract::whereKey($contract->id)->lockForUpdate()->firstOrFail();
            $document = $addendum
                ? Addendum::whereKey($addendum->id)->where('contract_id', $lockedContract->id)->lockForUpdate()->firstOrFail()
                : $lockedContract;

            abort_if($lockedContract->status === 'terminated' || $document->status === 'terminated', 422, 'Dokumen yang sudah dihentikan tidak dapat diubah.');

            $snapshot = PrivateOfficeSnapshot::decode($document->po_snapshot);
            abort_if($snapshot === [], 422, 'Snapshot dokumen Private Office tidak ditemukan.');

            $snapshot['party']['representative_position'] = $position;
            $document->forceFill(['po_snapshot' => $snapshot])->save();

            $targetTx = $addendum ? $addendum->transaction : $lockedContract->transaction;
            if ($targetTx) {
                $targetTx->representative_position = $position;
                $targetTx->saveQuietly();
            }

            $latestVersion = DB::table('po_document_versions')
                ->where('contract_id', $lockedContract->id)
                ->where('addendum_id', $addendum?->id)
                ->orderByDesc('version')
                ->first();

            if ($latestVersion) {
                $newVersionId = $this->createVersion($lockedContract->id, $addendum?->id, $snapshot);
                if ($latestVersion->signed_at && $latestVersion->signature_path) {
                    DB::table('po_document_versions')->where('id', $newVersionId)->update([
                        'signature_path' => $latestVersion->signature_path,
                        'signed_name' => $latestVersion->signed_name,
                        'signed_at' => $latestVersion->signed_at,
                        'signed_ip' => $latestVersion->signed_ip,
                        'updated_at' => now(),
                    ]);
                }
                if (! empty($document->ematerai_pdf_path) && \Illuminate\Support\Facades\Schema::hasColumn($document->getTable(), 'ematerai_pdf_needs_refresh')) {
                    $document->forceFill(['ematerai_pdf_needs_refresh' => true])->saveQuietly();
                }
            }

            $this->audit($lockedContract->id, $addendum?->id, $targetTx?->id, 'party_position_updated', ['representative_position' => $position], $actor->id);
        });
    }

    public function audit(?int $contractId, ?int $addendumId, ?int $transactionId, string $action, array $details = [], ?int $actorId = null): void
    {
        DB::table('po_lease_audit_events')->insert(['contract_id' => $contractId, 'addendum_id' => $addendumId, 'transaction_id' => $transactionId,
            'actor_id' => $actorId ?? auth()->id(), 'action' => $action, 'details' => json_encode($details), 'created_at' => now(), 'updated_at' => now()]);
    }

    private function roman(int $number): string
    {
        $result = '';
        foreach ([1000 => 'M', 900 => 'CM', 500 => 'D', 400 => 'CD', 100 => 'C', 90 => 'XC', 50 => 'L', 40 => 'XL', 10 => 'X', 9 => 'IX', 5 => 'V', 4 => 'IV', 1 => 'I'] as $value => $symbol) {
            while ($number >= $value) {
                $result .= $symbol;
                $number -= $value;
            }
        }

        return $result;
    }
}
