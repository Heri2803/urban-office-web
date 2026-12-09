@extends('private-office.layout')
@section('content')
@php($manage=in_array(auth()->user()->role,['admin','finance','superadmin']))
@php($ownerTransaction=$contract->transaction)
@php($canSign=$ownerTransaction->user_id && (int)$ownerTransaction->user_id===(int)auth()->id())
<h1>{{ $contract->po_snapshot['party']['company_name'] ?? 'Private Office' }}</h1>
<p>{{ $contract->contract_number ?: 'Kontrak draft' }} <span class="badge">{{ $contract->po_processing_status ?: $contract->status }}</span></p>
@if($contract->po_processing_reason)<p class="card error">{{ $contract->po_processing_reason }}</p>@endif
<div class="actions">@if($contract->status !== 'terminated' && $contract->status !== 'draft')<a class="button" href="{{ route('po.renew',$contract) }}">Perpanjang</a>@if($manage)<a class="button" href="{{ route('po.renew',[$contract,'kind'=>'transfer']) }}">Pindah Unit</a>@endif @endif</div>
<div class="card"><h2>Termin pembayaran</h2><table><thead><tr><th>Dokumen / termin</th><th>Jatuh tempo</th><th>Nominal</th><th>Status</th><th>Tindakan</th></tr></thead><tbody>
@foreach($installments as $item)<tr><td>{{ $item->addendum_id ? 'Addendum #'.$item->addendum_id : 'Kontrak awal' }} / {{ $item->position }}<small>{{ $item->order_id }}</small></td><td>{{ $item->due_date }}</td><td>Rp {{ number_format($item->amount,0,',','.') }}</td><td>{{ $item->paid_at ? 'Dibayar' : ($item->payment_status ?: 'Belum ditagih') }}</td><td>
@if(!$item->paid_at)
@if($manage)<form method="POST" action="{{ route('po.pay',$item->id) }}">@csrf<button>Siapkan invoice termin</button></form>@if(auth()->user()->role==='finance' && (empty($contract->invoice?->contract_preview) || $item->addendum_id || (int) $item->position !== 1))<form method="POST" action="{{ route('po.confirm',$item->id) }}" onsubmit="return confirm('Konfirmasi pembayaran manual telah diterima?')">@csrf<button>Konfirmasi settlement manual</button></form>@endif
@else<button type="button" onclick="payInstallment({{ $item->id }})">Bayar termin</button>@endif
@endif</td></tr>@endforeach</tbody></table><p id="payment-message" role="status"></p></div>
<div class="card"><h2>Kontrak dan addendum</h2>
@foreach(collect([$contract])->merge($contract->addendums->sortBy('addendum_order')) as $document)
@php($isAddendum=$document instanceof \App\Models\Addendum)
@php($routeParams=$isAddendum ? [$contract,$document] : [$contract])
@php($documentVersions=$versions->filter(fn($v)=>(int)($v->addendum_id ?? 0)===(int)($isAddendum ? $document->id : 0)))
<section class="card"><h3>{{ $isAddendum ? ($document->po_kind==='transfer' ? 'Pindah unit — ' : 'Perpanjangan — ').$document->addendum_number : ($document->contract_number ?: 'Kontrak awal draft') }}</h3><p>{{ $document->start_date?->format('d/m/Y') }} – {{ $document->end_date?->format('d/m/Y') }} · {{ $document->po_processing_status ?: $document->status }}</p>
@if($document->po_processing_reason)<p class="error">{{ $document->po_processing_reason }}</p>@endif
@if($documentVersions->isNotEmpty())
@php($current=$documentVersions->first())
<div class="actions"><a href="{{ route($isAddendum?'po.addendum.document':'po.document',$routeParams) }}" target="_blank">Pratinjau / PDF untuk E-Materai</a>
@if(app(\App\Services\PrivateOffice\DocumentService::class)->ready($current))<a href="{{ route($isAddendum?'po.addendum.document':'po.document',$routeParams) }}?final=1" target="_blank">Unduh final</a>@else<span class="muted">{{ $current->signed_at ? 'Menunggu PDF bermaterai' : 'Menunggu tanda tangan' }}</span>@endif</div>
@if($document->status!=='terminated' && $contract->status!=='terminated')
@if($canSign)
<details><summary>Tanda tangan / revisi tanda tangan</summary><p>Penandatangan: {{ $document->po_snapshot['party']['nama_lengkap'] ?? '' }}. Tanda tangan ulang membuat versi baru; versi final lama tetap diarsipkan.</p><form method="POST" action="{{ route($isAddendum?'po.addendum.sign':'po.sign',$routeParams) }}" onsubmit="return saveSignature(this)">@csrf<canvas width="500" height="180" aria-label="Area tanda tangan"></canvas><input type="hidden" name="signature"><div class="actions"><button type="button" onclick="clearSignature(this)">Bersihkan</button><button>Simpan tanda tangan</button></div></form></details>
@endif
@if($manage)<details><summary>Upload PDF final bermaterai</summary><p>Gunakan PDF pratinjau versi terbaru yang sudah ditandatangani dan diproses E-Materai. Identifier versi harus tetap terbaca.</p><form method="POST" enctype="multipart/form-data" action="{{ route($isAddendum?'po.addendum.stamp':'po.stamp',$routeParams) }}">@csrf<input type="file" name="final_pdf" accept="application/pdf" required><button>Upload PDF final</button></form></details>
<details><summary>Ubah jabatan penanggung jawab</summary><form method="POST" action="{{ route($isAddendum?'po.addendum.party-position':'po.party-position',$routeParams) }}">@csrf<label>Jabatan Penanggung Jawab (Opsional)<input type="text" name="representative_position" maxlength="100" value="{{ $document->po_snapshot['party']['representative_position'] ?? '' }}" placeholder="Contoh: Direktur, Pemilik Usaha, atau Penyewa"></label><button>Simpan jabatan</button></form></details>@endif
@endif
<details><summary>Arsip versi</summary>@foreach($documentVersions as $v)<p>Versi {{ $v->version }} · {{ $v->created_at }} @if(app(\App\Services\PrivateOffice\DocumentService::class)->ready($v))<a target="_blank" href="{{ route($isAddendum?'po.addendum.document':'po.document',$routeParams) }}?final=1&amp;version={{ $v->version }}">PDF final arsip</a>@endif</p>@endforeach</details>
@endif</section>@endforeach</div>
@if($manage)<details class="card"><summary>Audit tindakan</summary>@foreach($events as $event)<p>{{ $event->created_at }} · {{ $event->action }} · pelaku #{{ $event->actor_id ?: 'sistem' }}</p>@endforeach</details>
@if($contract->status!=='terminated')<details class="card"><summary>Hentikan kontrak dan rantai addendum</summary><form method="POST" action="{{ route('po.terminate',$contract) }}" onsubmit="return confirm('Hentikan seluruh rantai dan lepaskan alokasi ruangan?')">@csrf<label>Alasan<textarea name="reason" required></textarea></label><button>Hentikan kontrak</button></form></details>@endif @endif
<script src="{{ config('midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}" data-client-key="{{ config('midtrans.client_key') }}"></script>
<script>
document.querySelectorAll('canvas').forEach(c=>{let drawing=false;const ctx=c.getContext('2d');ctx.lineWidth=2;const point=e=>{const r=c.getBoundingClientRect();return [(e.clientX-r.left)*c.width/r.width,(e.clientY-r.top)*c.height/r.height]};c.addEventListener('pointerdown',e=>{drawing=true;c.setPointerCapture(e.pointerId);ctx.beginPath();ctx.moveTo(...point(e))});c.addEventListener('pointermove',e=>{if(drawing){ctx.lineTo(...point(e));ctx.stroke();c.dataset.drawn='1'}});c.addEventListener('pointerup',()=>drawing=false);c.addEventListener('pointercancel',()=>drawing=false)});
function saveSignature(form){const c=form.querySelector('canvas');if(!c.dataset.drawn){alert('Tuliskan tanda tangan terlebih dahulu.');return false}form.querySelector('[name=signature]').value=c.toDataURL('image/png');return true}
function clearSignature(button){const c=button.closest('form').querySelector('canvas');c.getContext('2d').clearRect(0,0,c.width,c.height);delete c.dataset.drawn}
async function payInstallment(id){const message=document.getElementById('payment-message');message.textContent='Menyiapkan pembayaran…';try{const r=await fetch(@json(url('/private-office/installments'))+'/'+id+'/pay',{method:'POST',headers:{'X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content,'Accept':'application/json'}});const d=await r.json();if(!r.ok)throw Error(d.message||'Pembayaran belum dapat diproses');window.snap.pay(d.snap_token,{onSuccess:()=>location.reload(),onPending:()=>location.reload(),onError:()=>{message.textContent='Pembayaran belum berhasil. Silakan periksa kembali.'}});message.textContent=''}catch(e){message.textContent=e.message}}
</script>
@endsection
