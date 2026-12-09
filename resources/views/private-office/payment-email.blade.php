<p>Pembayaran Private Office untuk order {{ $transaction->order_id }}, termin {{ $item->position }}, sebesar Rp {{ number_format($transaction->gross_amount,0,',','.') }} telah tercatat.</p>
<p>Silakan masuk untuk melihat invoice, status alokasi ruangan, serta dokumen kontrak/addendum. Pencatatan pembayaran tidak menggantikan pemeriksaan status alokasi jika terjadi konflik unit.</p>
<p><a href="{{ route('po.show',$item->contract_id) }}">Buka kontrak Private Office</a></p>
