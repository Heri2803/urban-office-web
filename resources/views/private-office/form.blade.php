@extends('private-office.layout')
@section('content')
@php($source = $contract?->po_snapshot ?? [])
<h1>{{ $contract ? ($kind === 'transfer' ? 'Addendum pindah unit' : 'Perpanjangan Private Office') : ($manage ? 'Invoice kontrak Private Office' : 'Booking Private Office') }}</h1>
<p class="muted">Unit dialokasikan setelah pembayaran termin pertama dikonfirmasi. Invoice pending tidak menahan ruangan.</p>
<form method="POST" action="{{ $contract ? route('po.renew.store',$contract) : route('po.store') }}" class="card">@csrf
<input type="hidden" name="kind" value="{{ $kind }}">
@if($contract)<p>Kontrak induk: <strong>{{ $contract->contract_number }}</strong>. Dokumen terakhir: {{ $latest instanceof \App\Models\Addendum ? $latest->addendum_number : $latest->contract_number }}.</p>@endif
<div class="grid"><div><label>Unit<select name="room_id" required>@foreach($rooms as $room)<option value="{{ $room->id }}" @selected((int)old('room_id',$latest?->po_snapshot['room']['id'] ?? 0)===$room->id)>{{ $room->location?->name }} — {{ $room->room_number }} ({{ $room->size_m2 }} m²)</option>@endforeach</select></label></div>
<div><label>Tanggal perjanjian<input type="date" name="contract_date" value="{{ old('contract_date',now()->toDateString()) }}" required></label></div>
<div><label>{{ $kind==='transfer' ? 'Tanggal efektif pindah' : 'Mulai sewa' }}<input type="date" name="start_date" value="{{ old('start_date',$latest?->end_date?->copy()->addDay()->toDateString() ?? now()->toDateString()) }}" required></label></div>
<div><label>Durasi<input type="number" name="duration" min="1" max="60" value="{{ old('duration',3) }}" required></label><select name="duration_type"><option value="month">Bulan</option><option value="year">Tahun</option></select>@if($kind==='transfer')<small>Akhir periode tetap mengikuti dokumen terakhir.</small>@endif</div>
<div><label>Jumlah termin<input id="installment-count" type="number" name="installment_count" min="1" max="60" value="{{ old('installment_count',1) }}"></label><small>Dibagi merata; sisa pembulatan masuk termin terakhir. Termin pertama mengaktifkan seluruh masa sewa.</small></div>
@if($manage)<div><label>Nilai sewa / selisih pindah (Rp)<input type="number" name="rent_amount" min="0" value="{{ old('rent_amount') }}" required></label></div><div><label>Deposit (Rp)<input type="number" name="deposit" min="0" value="{{ old('deposit',0) }}" @readonly($contract)></label></div>@endif
</div>
<h2>Identitas penyewa dan penandatangan</h2><div class="grid">
@if($manage && !$contract)<label>Akun customer terverifikasi<select name="user_id" required><option value="">Pilih customer</option>@foreach($customers as $customer)<option value="{{ $customer->id }}" @selected((int)old('user_id')===$customer->id)>{{ $customer->name }} — {{ $customer->email }}</option>@endforeach</select></label>@endif
@foreach(['nama_lengkap'=>'Nama penandatangan','company_name'=>'Nama perusahaan','email'=>'Email','phone'=>'Telepon','company_address'=>'Alamat perusahaan','representative_address'=>'Alamat penandatangan','representative_position'=>'Jabatan','business_field'=>'Bidang usaha','nik'=>'Nomor identitas','npwp'=>'NPWP'] as $field=>$label)
<label>{{ $label }}<input name="{{ $field }}" value="{{ old($field,$source['party'][$field] ?? ($field==='email' && !$manage ? auth()->user()->email : ($field==='nama_lengkap' && !$manage ? auth()->user()->name : ''))) }}" @required(in_array($field,['nama_lengkap','company_name','email','phone']))></label>
@endforeach</div>
<label>Fasilitas yang disepakati<textarea name="facilities" rows="4">{{ old('facilities',$source['facilities'] ?? '') }}</textarea></label>
<label>Catatan kesepakatan<textarea name="notes" rows="3">{{ old('notes') }}</textarea></label>
@if(!$manage)<label>Kode promo<input name="promo_code" value="{{ old('promo_code') }}"></label><p>Harga menggunakan master harga aktif unit. Rincian harga dan termin tersedia pada invoice sebelum Anda membayar.</p>@else
<label><input id="custom-schedule-toggle" type="checkbox" @checked(old('installments'))> Atur nominal dan tanggal tiap termin</label>
<div id="custom-schedule" class="card" style="display:none"><p><strong>Jadwal termin manual</strong></p><p class="muted">Jumlah seluruh termin wajib sama dengan nilai sewa + deposit. Termin pertama wajib mencakup deposit.</p><div id="installment-rows"></div><button type="button" id="add-installment">Tambah termin</button></div>
<p>Invoice manual menunggu persetujuan settlement oleh Finance.</p>@endif
@if($contract)<p>Renewal/perubahan unit tidak menagih deposit baru.</p>@endif
<button type="submit">Buat invoice dan draft</button>
</form>
@if($manage)
<script>
(() => {
 const toggle=document.getElementById('custom-schedule-toggle'), box=document.getElementById('custom-schedule'), rows=document.getElementById('installment-rows'), count=document.getElementById('installment-count');
 const old=@json(old('installments', []));
 function row(value={}) { const i=rows.children.length; const el=document.createElement('div'); el.className='grid installment-row'; const amountLabel=document.createElement('label'); amountLabel.append(`Nominal termin ${i+1}`); const amount=document.createElement('input'); amount.type='number'; amount.min='0'; amount.name=`installments[${i}][amount]`; amount.required=true; amount.value=String(value.amount ?? ''); amountLabel.append(amount); const dateLabel=document.createElement('label'); dateLabel.append('Jatuh tempo'); const due=document.createElement('input'); due.type='date'; due.name=`installments[${i}][due_date]`; due.required=true; due.value=String(value.due_date ?? ''); dateLabel.append(due); const remove=document.createElement('button'); remove.type='button'; remove.className='remove-installment'; remove.textContent='Hapus'; remove.onclick=()=>{el.remove(); renumber();}; el.append(amountLabel,dateLabel,remove); rows.appendChild(el); }
 function renumber(){[...rows.children].forEach((el,i)=>{el.querySelectorAll('input').forEach(input=>input.name=input.name.replace(/installments\[\d+\]/,`installments[${i}]`));el.querySelector('label').firstChild.textContent=`Nominal termin ${i+1}`;});count.value=Math.max(1,rows.children.length);}
 function sync(){box.style.display=toggle.checked?'block':'none'; count.disabled=toggle.checked; if(toggle.checked&&!rows.children.length) row(); [...rows.querySelectorAll('input')].forEach(input=>input.disabled=!toggle.checked);}
 old.forEach(row); toggle.onchange=sync; document.getElementById('add-installment').onclick=()=>{row();renumber();}; sync();
})();
</script>
@endif
@endsection
