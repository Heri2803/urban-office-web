@extends('private-office.layout')
@section('content')
@php($isInternalPo = in_array(auth()->user()->role, ['admin', 'finance', 'superadmin'], true))
<div class="actions"><h1>Kontrak Private Office</h1><a class="button" href="{{ $isInternalPo ? route('admin.invoices.index', ['open_manual' => 1, 'service' => 'Private Office']) : route('po.create') }}">{{ $isInternalPo ? 'Buat invoice PO' : 'Booking Private Office' }}</a></div>
<p class="muted">Kontrak, termin pembayaran, dan riwayat addendum dalam satu tempat.</p>
<div class="card"><table><thead><tr><th>Nomor / perusahaan</th><th>Unit</th><th>Periode</th><th>Status</th><th></th></tr></thead><tbody>
@forelse($contracts as $contract)
<tr><td>{{ $contract->contract_number ?: 'Draft — '.$contract->transaction?->order_id }}<small>{{ $contract->po_snapshot['party']['company_name'] ?? '' }}</small></td><td>{{ $contract->po_snapshot['room']['number'] ?? '' }}</td><td>{{ $contract->start_date?->format('d/m/Y') }} – {{ $contract->end_date?->format('d/m/Y') }}</td><td>{{ $contract->po_processing_status ?: $contract->status }}</td><td><a href="{{ route('po.show',$contract) }}">Buka kontrak</a></td></tr>
@empty<tr><td colspan="5">Belum ada kontrak PO pada workflow ini.</td></tr>@endforelse
</tbody></table>{{ $contracts->links() }}</div>
@endsection
