@extends('private-office.pdf-layout')

@section('document')
@php
    // Helper Konversi Angka ke Kata (Terbilang)
    $terbilang = function ($nilai) use (&$terbilang) {
        $nilai = abs((int) $nilai);
        $huruf = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
        $temp = '';
        if ($nilai < 12) {
            $temp = ' ' . $huruf[$nilai];
        } elseif ($nilai < 20) {
            $temp = $terbilang($nilai - 10) . ' belas';
        } elseif ($nilai < 100) {
            $temp = $terbilang((int) ($nilai / 10)) . ' puluh' . $terbilang($nilai % 10);
        } elseif ($nilai < 200) {
            $temp = ' seratus' . $terbilang($nilai - 100);
        } elseif ($nilai < 1000) {
            $temp = $terbilang((int) ($nilai / 100)) . ' ratus' . $terbilang($nilai % 100);
        } elseif ($nilai < 2000) {
            $temp = ' seribu' . $terbilang($nilai - 1000);
        } elseif ($nilai < 1000000) {
            $temp = $terbilang((int) ($nilai / 1000)) . ' ribu' . $terbilang($nilai % 1000);
        } elseif ($nilai < 1000000000) {
            $temp = $terbilang((int) ($nilai / 1000000)) . ' juta' . $terbilang($nilai % 1000000);
        }
        return $temp;
    };

    $contractDate = \Carbon\Carbon::parse($snapshot['contract_date'] ?? now())->locale('id');
    $hariKontrak = $contractDate->translatedFormat('l');
    $tglInt = (int) $contractDate->format('d');
    $bulanNama = $contractDate->translatedFormat('F');
    $thnInt = (int) $contractDate->format('Y');

    $startCarbon = \Carbon\Carbon::parse($snapshot['start_date'] ?? now())->locale('id');
    $endCarbon = \Carbon\Carbon::parse($snapshot['end_date'] ?? now())->locale('id');
    $startFormatted = $startCarbon->translatedFormat('d F Y');
    $endFormatted = $endCarbon->translatedFormat('d F Y');

    $periodInfo = \App\Services\PrivateOffice\LeasePeriodService::snapshotPeriod(
        is_array($snapshot) ? $snapshot : [],
        $snapshot['start_date'] ?? ($contract ?? null)?->start_date?->toDateString(),
        $snapshot['end_date'] ?? ($contract ?? null)?->end_date?->toDateString()
    );
    $months = $periodInfo['months'];
    $days = $periodInfo['days'];
    $monthsText = trim($terbilang(max(1, $months))) ?: (string) max(1, $months);
    $durationLegalText = \App\Services\PrivateOffice\LeasePeriodService::formatDurationText($months, $days, $terbilang);

    $party = $snapshot['party'] ?? [];
    $companyName = $party['company_name'] ?? 'Penyewa';
    $namaLengkap = (!empty($party['nama_lengkap']) && $party['nama_lengkap'] !== '-') ? $party['nama_lengkap'] : '';
    $businessField = !empty($party['business_field']) && $party['business_field'] !== '-' ? $party['business_field'] : 'perdagangan dan jasa';

    $rawCompanyAddr = trim((string) ($party['company_address'] ?? ''));
    $rawRepAddr = trim((string) ($party['representative_address'] ?? ''));
    $cleanCompanyAddr = ($rawCompanyAddr !== '' && $rawCompanyAddr !== '-') ? $rawCompanyAddr : '';
    $cleanRepAddr = ($rawRepAddr !== '' && $rawRepAddr !== '-') ? $rawRepAddr : '';
    $companyAddress = $cleanCompanyAddr ?: $cleanRepAddr;
    $repAddress = $cleanRepAddr ?: $cleanCompanyAddr;
    $repAddressPhrase = !empty($repAddress) ? ' yang beralamat di ' . $repAddress : '';

    $identityType = strtoupper($party['identity_type'] ?? 'KTP');
    $rawNik = trim((string) ($party['nik'] ?? ''));
    $nik = ($rawNik !== '' && $rawNik !== '-') ? $rawNik : '';
    $rawNpwp = trim((string) ($party['npwp'] ?? ''));
    $npwp = ($rawNpwp !== '' && $rawNpwp !== '-') ? $rawNpwp : '';
    $partyEmail = (!empty($party['email']) && $party['email'] !== '-') ? $party['email'] : '';
    $partyPhone = (!empty($party['phone']) && $party['phone'] !== '-') ? $party['phone'] : '';
    $partyContactStr = implode(' / ', array_filter([$partyPhone, $partyEmail])) ?: '';

    $entityTypeKey = strtolower(trim((string) ($party['entity_type'] ?? '')));
    if (!in_array($entityTypeKey, ['pt', 'cv', 'pt_perorangan', 'perorangan', 'koperasi', 'persekutuan_perdata', 'firma'], true)) {
        $upperRaw = strtoupper(trim($companyName));
        if (
            str_contains($upperRaw, 'PT PERORANGAN') ||
            str_contains($upperRaw, 'PT. PERORANGAN') ||
            str_contains($upperRaw, 'PERSEROAN PERORANGAN') ||
            str_contains($upperRaw, 'PERUSAHAAN PERSEORANGAN') ||
            str_contains($upperRaw, 'PT PERSEORANGAN')
        ) {
            $entityTypeKey = 'pt_perorangan';
        } elseif (
            str_starts_with($upperRaw, 'PT ') ||
            str_starts_with($upperRaw, 'PT. ') ||
            str_starts_with($upperRaw, 'PT.') ||
            str_contains($upperRaw, ' PT ') ||
            str_contains($upperRaw, '(PT)')
        ) {
            $entityTypeKey = 'pt';
        } elseif (
            str_starts_with($upperRaw, 'CV ') ||
            str_starts_with($upperRaw, 'CV. ') ||
            str_starts_with($upperRaw, 'CV.') ||
            str_contains($upperRaw, ' CV ') ||
            str_contains($upperRaw, '(CV)')
        ) {
            $entityTypeKey = 'cv';
        } elseif (str_contains($upperRaw, 'KOPERASI') || str_starts_with($upperRaw, 'KOP.')) {
            $entityTypeKey = 'koperasi';
        } elseif (str_contains($upperRaw, 'PERSEKUTUAN PERDATA')) {
            $entityTypeKey = 'persekutuan_perdata';
        } elseif (
            str_starts_with($upperRaw, 'FIRMA ') ||
            str_starts_with($upperRaw, 'FA. ') ||
            str_starts_with($upperRaw, 'FA ') ||
            str_contains($upperRaw, 'FIRMA')
        ) {
            $entityTypeKey = 'firma';
        } elseif (
            $upperRaw === strtoupper(trim($namaLengkap)) ||
            str_contains($upperRaw, 'PERORANGAN')
        ) {
            $entityTypeKey = 'perorangan';
        } else {
            $entityTypeKey = 'default';
        }
    }

    $identitasTeks = match (strtolower($party['identity_type'] ?? 'ktp')) {
        'sim' => $nik !== '' ? "pemegang Nomor Surat Izin Mengemudi (SIM) {$nik}" : "pemegang Surat Izin Mengemudi (SIM)",
        'passport', 'paspor' => $nik !== '' ? "pemegang Nomor Paspor {$nik}" : "pemegang Paspor",
        default => $nik !== '' ? "pemegang Nomor Induk Kependudukan (NIK) {$nik} (KTP)" : "pemegang Kartu Tanda Penduduk (KTP)",
    };

    $companyPihakPertama = config('company.name', 'PT. URBAN KREASI BERSAMA');
    $directorPihakPertama = config('company.director', 'HARRIS');
    $titlePihakPertama = config('company.representative_title', 'Direktur');
    $cityPihakPertama = config('company.representative_city', 'Surabaya');
    $addressPihakPertama = config('company.full_address', 'Jl. Dr. Ir. H. Soekarno No. 470 RT 002 RW 009 Kel. Kedung Baruk Kec. Rungkut, Surabaya Jawa Timur 60298');
    $phonePihakPertama = config('company.phone', '031-87855578');
    $npwpPihakPertama = config('company.npwp', '92.347.130.4.615.000');
    $bankNamePihakPertama = config('company.bank_name', 'Bank Mandiri');
    $bankBranchPihakPertama = config('company.bank_branch', 'Cabang Surabaya Merr');
    $bankAccountPihakPertama = config('company.bank_account', '140-00-8785555-8');
    $bankHolderPihakPertama = config('company.bank_holder', 'PT. Urban Kreasi Bersama');

    $location = $snapshot['location'] ?? [];
    $locationName = $location['name'] ?? config('company.name_short', 'Urban Office');
    $locationCity = $location['city'] ?? config('company.city', 'Surabaya');
    $buildingAddress = !empty($location['address'])
        ? $location['address']
        : $addressPihakPertama;

    $room = $snapshot['room'] ?? [];
    $roomNumber = $room['number'] ?? '-';
    $roomFloor = $room['floor'] ?? '1';
    $roomSize = $room['size_m2'] ?? '16';
    $roomSizeInt = is_numeric($roomSize) ? (int) $roomSize : 16;
    $roomSizeWords = is_numeric($roomSize) ? trim($terbilang($roomSizeInt)) : (string) $roomSize;
    $roomCapacity = (int) ($room['capacity'] ?? 0);

    $rentAmount = (int) ($snapshot['rent_amount'] ?? 0);
    $discountAmount = (int) ($snapshot['discount_amount'] ?? 0);
    $netRentAmount = max(0, $rentAmount - $discountAmount);
    $depositAmount = (int) ($snapshot['deposit'] ?? 0);
    $totalAmount = (int) ($snapshot['total_amount'] ?? ($netRentAmount + $depositAmount));

    $rentWords = $rentAmount > 0 ? ucwords(trim($terbilang($rentAmount))) : 'Nol';
    $netRentWords = $netRentAmount > 0 ? ucwords(trim($terbilang($netRentAmount))) : 'Nol';
    $totalWords = $totalAmount > 0 ? ucwords(trim($terbilang($totalAmount))) : 'Nol';
    $depositWords = $depositAmount > 0 ? ucwords(trim($terbilang($depositAmount))) : 'Nol';

    $schedule = is_array($snapshot['schedule'] ?? null) ? $snapshot['schedule'] : [];
    $terminCount = max(1, count($schedule));
@endphp

<div class="title">
    <div class="title-main">PERJANJIAN SEWA MENYEWA PRIVATE OFFICE</div>
    <div class="title-number">{{ !empty($isPendingInvoicePreview) ? 'Referensi Invoice' : 'Nomor' }} : {{ $number }}</div>
</div>

<p>Perjanjian Sewa Menyewa ini (untuk selanjutnya disebut sebagai “<strong>Perjanjian</strong>”) dibuat dan ditanda tangani di {{ $locationCity }} pada hari {{ $hariKontrak }} Tanggal {{ ucwords(trim($terbilang($tglInt))) }} Bulan {{ $bulanNama }} Tahun {{ ucwords(trim($terbilang($thnInt))) }} ({{ $contractDate->format('d - m - Y') }}) oleh dan antara :</p>

<div class="indent">
    <span class="num">1.</span><strong>{{ $companyPihakPertama }}</strong> suatu perseroan terbatas yang didirikan berdasarkan ketentuan Undang-undang Republik Indonesia, berkedudukan di {{ $cityPihakPertama }} untuk selanjutnya disebut sebagai “<strong>Pemilik Gedung</strong>” yang dalam hal ini diwakili oleh {{ $directorPihakPertama }} yang beralamat kantor di {{ $addressPihakPertama }} dengan NIK 3275031706020019 (KTP) yang dalam hal ini bertindak dalam kedudukannya selaku {{ $titlePihakPertama }} oleh dan karenanya bertindak untuk dan atas nama Pemilik Gedung (untuk selanjutnya disebut sebagai “<strong>Pihak Pertama</strong>”);
</div>

<div class="indent">
    <span class="num">2.</span>@if($entityTypeKey === 'pt')<strong>{{ $companyName }}</strong>, suatu perseroan terbatas yang didirikan dan tunduk berdasarkan ketentuan peraturan perundang-undangan Negara Republik Indonesia, yang bergerak di bidang {{ $businessField }}, berkedudukan di {{ $locationCity }}, dalam hal ini diwakili secara sah oleh {{ $namaLengkap }}{{ $repAddressPhrase ? $repAddressPhrase . ',' : '' }} {{ $identitasTeks }}, bertindak dalam kedudukannya selaku {{ !empty($party['representative_position']) && $party['representative_position'] !== '-' ? $party['representative_position'] : 'Direktur' }}, dan oleh karenanya berhak dan sah bertindak untuk dan atas nama {{ $companyName }} (untuk selanjutnya disebut sebagai “<strong>Pihak Kedua</strong>”);@elseif($entityTypeKey === 'cv')<strong>{{ $companyName }}</strong>, suatu persekutuan komanditer (Commanditaire Vennootschap) yang didirikan dan tunduk berdasarkan ketentuan hukum Negara Republik Indonesia, yang bergerak di bidang {{ $businessField }}, berkedudukan di {{ $locationCity }}, dalam hal ini diwakili secara sah oleh {{ $namaLengkap }}{{ $repAddressPhrase ? $repAddressPhrase . ',' : '' }} {{ $identitasTeks }}, bertindak dalam kedudukannya selaku {{ !empty($party['representative_position']) && $party['representative_position'] !== '-' ? $party['representative_position'] : 'Persero Pengurus/Direktur' }}, dan oleh karenanya berhak dan sah bertindak untuk dan atas nama {{ $companyName }} (untuk selanjutnya disebut sebagai “<strong>Pihak Kedua</strong>”);@elseif($entityTypeKey === 'pt_perorangan')<strong>{{ $companyName }}</strong>, suatu Perseroan Perorangan Usaha Mikro dan Kecil yang didirikan dan terdaftar secara sah berdasarkan peraturan perundang-undangan Negara Republik Indonesia, yang bergerak di bidang {{ $businessField }}, berkedudukan di {{ $locationCity }}, dalam hal ini diwakili secara sah oleh {{ $namaLengkap }}{{ $repAddressPhrase ? $repAddressPhrase . ',' : '' }} {{ $identitasTeks }}, bertindak selaku {{ !empty($party['representative_position']) && $party['representative_position'] !== '-' ? $party['representative_position'] : 'Pendiri dan Direktur' }}, dan oleh karenanya sah bertindak untuk dan atas nama {{ $companyName }} (untuk selanjutnya disebut sebagai “<strong>Pihak Kedua</strong>”);@elseif($entityTypeKey === 'perorangan')<strong>{{ $companyName }}</strong>, suatu usaha perorangan yang berkedudukan di {{ $locationCity }}, yang bergerak di bidang {{ $businessField }}, dalam hal ini diwakili secara sah oleh {{ $namaLengkap }}{{ $repAddressPhrase ? $repAddressPhrase . ',' : '' }} {{ $identitasTeks }}, bertindak selaku {{ !empty($party['representative_position']) && $party['representative_position'] !== '-' ? $party['representative_position'] : 'Pemilik Usaha' }}, dan oleh karenanya berhak dan sah bertindak untuk dan atas nama {{ $companyName }} (untuk selanjutnya disebut sebagai “<strong>Pihak Kedua</strong>”);@elseif($entityTypeKey === 'koperasi')<strong>{{ $companyName }}</strong>, suatu badan hukum koperasi yang didirikan dan tunduk berdasarkan ketentuan Undang-Undang Perkoperasian Republik Indonesia, yang bergerak di bidang {{ $businessField }}, berkedudukan di {{ $locationCity }}, dalam hal ini diwakili secara sah oleh {{ $namaLengkap }}{{ $repAddressPhrase ? $repAddressPhrase . ',' : '' }} {{ $identitasTeks }}, bertindak dalam kedudukannya selaku {{ !empty($party['representative_position']) && $party['representative_position'] !== '-' ? $party['representative_position'] : 'Pengurus/Ketua' }}, dan oleh karenanya sah bertindak untuk dan atas nama {{ $companyName }} (untuk selanjutnya disebut sebagai “<strong>Pihak Kedua</strong>”);@elseif($entityTypeKey === 'persekutuan_perdata')<strong>{{ $companyName }}</strong>, suatu persekutuan perdata yang didirikan berdasarkan ketentuan Kitab Undang-Undang Hukum Perdata Indonesia, yang bergerak di bidang {{ $businessField }}, berkedudukan di {{ $locationCity }}, dalam hal ini diwakili secara sah oleh {{ $namaLengkap }}{{ $repAddressPhrase ? $repAddressPhrase . ',' : '' }} {{ $identitasTeks }}, bertindak selaku {{ !empty($party['representative_position']) && $party['representative_position'] !== '-' ? $party['representative_position'] : 'Sekutu Pengurus' }}, dan oleh karenanya sah bertindak untuk dan atas nama {{ $companyName }} (untuk selanjutnya disebut sebagai “<strong>Pihak Kedua</strong>”);@elseif($entityTypeKey === 'firma')<strong>{{ $companyName }}</strong>, suatu persekutuan firma yang didirikan dan tunduk berdasarkan ketentuan peraturan perundang-undangan Negara Republik Indonesia, yang bergerak di bidang {{ $businessField }}, berkedudukan di {{ $locationCity }}, dalam hal ini diwakili secara sah oleh {{ $namaLengkap }}{{ $repAddressPhrase ? $repAddressPhrase . ',' : '' }} {{ $identitasTeks }}, bertindak dalam kedudukannya selaku {{ !empty($party['representative_position']) && $party['representative_position'] !== '-' ? $party['representative_position'] : 'Sekutu Pengurus/Pimpinan Firma' }}, dan oleh karenanya berhak dan sah bertindak untuk dan atas nama {{ $companyName }} (untuk selanjutnya disebut sebagai “<strong>Pihak Kedua</strong>”);@else<strong>{{ $companyName }}</strong>, suatu badan usaha/perusahaan yang bergerak di bidang {{ $businessField }}, berkedudukan di {{ $locationCity }}, yang dalam hal ini diwakili secara sah oleh {{ $namaLengkap }}{{ $repAddressPhrase ? $repAddressPhrase . ',' : '' }} dengan {{ $identitasTeks }}, dan oleh karenanya sah untuk bertindak atas nama {{ $companyName }} (untuk selanjutnya disebut sebagai “<strong>Pihak Kedua</strong>”);@endif
</div>

<p>Pihak Pertama dan Pihak Kedua untuk selanjutnya secara bersama-sama disebut sebagai “Para Pihak”.</p>

<p>Para Pihak terlebih dahulu menerangkan hal-hal sebagai berikut :</p>

<div class="bahwa-row">
    <span class="bahwa-label">Bahwa,</span>Pihak Pertama adalah pemilik/pengelola dan/atau yang berhak atas Gedung Urban Office di {{ $buildingAddress }} (untuk selanjutnya disebut sebagai “<strong>Ruangan Sewa</strong>”);
</div>

<div class="bahwa-row">
    <span class="bahwa-label">Bahwa,</span>Pihak Kedua bermaksud untuk menyewa Ruangan Sewa milik Pihak Pertama tersebut yang akan digunakan sebagai ruangan kantor Pihak Kedua.
</div>

<div class="bahwa-row">
    <span class="bahwa-label">Bahwa,</span>Diatas Ruangan Sewa tersebut akan dipergunakan antara lain untuk kantor oleh Pihak Kedua.
</div>

<p>Berdasarkan hal-hal tersebut di atas, Para Pihak setuju untuk membuat Perjanjian ini dengan syarat dan ketentuan sebagai berikut :</p>

{{-- ============================================================
     PASAL 1 - DEFINISI
============================================================ --}}
<div class="pasal-title">PASAL 1<br>D E F I N I S I</div>

<p>Dalam perjanjian ini istilah-istilah berikut ini kecuali dikehendaki lain oleh hubungan kalimat, mempunyai arti sebagai berikut:</p>

<div class="p1"><span class="num">1.1</span>“Gedung” adalah bangunan yang berdiri di atas bidang tanah tersebut di atas, berikut dengan segala fasilitasnya;</div>
<div class="p1"><span class="num">1.2</span>“Ruangan Sewa” adalah ruangan didalam Gedung sebagaimana tersebut di atas yang disediakan oleh Pihak Pertama dan dipergunakan oleh Pihak Kedua untuk kantor termasuk hak untuk menggunakan fasilitas umum pada Gedung dan hak untuk masuk dan keluar Gedung dan hak-hak lainnya yang akan ditentukan selanjutnya dalam Perjanjian ini;</div>
<div class="p1"><span class="num">1.3</span>“Jangka Waktu Sewa” adalah jangka waktu sebagaimana ditentukan dalam Pasal 2 Perjanjian ini, jangka waktu mana dapat diperpanjang berdasarkan ketentuan-ketentuan dalam Perjanjian ini;</div>
<div class="p1"><span class="num">1.4</span>“Uang Sewa” adalah jumlah Uang Sewa yang dibayarkan oleh Pihak Kedua kepada Pihak Pertama sesuai dengan Pasal 5 Perjanjian ini;</div>
<div class="p1"><span class="num">1.5</span>“Uang Jaminan” adalah jumlah uang yang harus dibayarkan oleh Pihak Kedua kepada Pihak Pertama sebagai jaminan sebagaimana dimaksud pada Pasal 5.4 Perjanjian ini;</div>
<div class="p1"><span class="num">1.6</span>“Tanggal Serah Terima Ruangan” adalah tanggal dimana Ruangan Sewa diserahkan kepada Pihak Kedua untuk menempati sebagaimana dimaksud sesuai dengan Berita Acara Serah Terima;</div>
<div class="p1"><span class="num">1.7</span>“Fasilitas Umum” adalah bagian-bagian dari Gedung yang disediakan oleh Pihak Pertama dipergunakan secara umum bersama Pihak Pertama, Pihak Kedua, penyewa lainnya dan orang-orang lain yang diperkenankan untuk menggunakannya berdasarkan Perjanjian ini, termasuk ruang masuk, tangga, selasar, lorong-lorong, toilet dan sarana parkir;</div>
<div class="p1"><span class="num">1.8</span>“Tanggal Mulai Operasi” adalah tanggal dimana Pihak Kedua mulai operasional.</div>

{{-- ============================================================
     PASAL 2 - JANGKA WAKTU SEWA DAN HAK OPSI
============================================================ --}}
<div class="pasal-title">PASAL 2<br>JANGKA WAKTU SEWA DAN HAK OPSI</div>

<div class="p1" style="margin-bottom: 2px;"><span class="num">2.1</span>Jangka Waktu Sewa</div>
<div class="p1-cont">Perjanjian ini dilangsungkan untuk jangka waktu {{ $durationLegalText }} kecuali diakhiri lebih awal oleh salah satu Pihak berdasarkan ketentuan dalam Perjanjian ini, terhitung sejak tanggal {{ $startFormatted }} hingga {{ $endFormatted }}.</div>

<div class="p1" style="margin-bottom: 2px;"><span class="num">2.2</span>Hak Opsi</div>
<div class="p2"><span class="sub">2.2.1</span>Setelah berakhirnya Jangka Waktu Sewa, Pihak Kedua mempunyai Hak Opsi untuk memperpanjang Jangka Waktu Sewa ini untuk masa periode berikutnya.</div>
<div class="p2"><span class="sub">2.2.2</span>Apabila Pihak Kedua hendak menggunakan Hak Opsinya untuk memperpanjang Jangka Waktu Sewa, maka Pihak Kedua wajib memberitahukan maksudnya secara tertulis kepada Pihak Pertama selambat-lambatnya 1 (satu) bulan sebelum Jangka Waktu Sewa berakhir.</div>
<div class="p2-cont">Apabila Pihak Kedua tidak memberitahukan niatnya tersebut kepada Pihak Pertama dalam jangka waktu tersebut di atas, maka Pihak Pertama akan memberitahukan secara tertulis kepada Pihak Kedua bahwa Pihak Pertama belum menerima pemberitahuan mengenai Hak Opsi tersebut dari Pihak Kedua.</div>
<div class="p2-cont">Pihak Kedua mempunyai waktu 14 (empat belas) hari sejak tanggal diterimanya pemberitahuan dari Pihak Pertama untuk memberitahukan maksudnya untuk menggunakan Hak Opsinya atau tidak. Jika lewat dari 14 (empat belas) hari tersebut Pihak Kedua tidak menggunakan Hak Opsinya maka Pihak Pertama dapat bernegosiasi dengan pihak lainnya mengenai penggunaan Ruangan Sewa.</div>
<div class="p2"><span class="sub">2.2.3</span>Syarat-syarat dan ketentuan untuk perpanjangan Sewa-menyewa akan disetujui bersama oleh Para Pihak dimana Uang Sewa untuk perpanjangan tersebut akan ditentukan dalam Rupiah berdasarkan kesepakatan Para Pihak yang mana dilakukan dengan prinsip musyawarah untuk mufakat, dengan memperhatikan kondisi Ruangan Sewa dan status Pihak Kedua sebagai penyewa utama.</div>

{{-- ============================================================
     PASAL 3 - PENGGUNAAN RUANGAN SEWA
============================================================ --}}
<div class="keep-together" style="page-break-inside: avoid;">
    <div class="pasal-title">PASAL 3<br>PENGGUNAAN RUANGAN SEWA</div>

    <div class="p1"><span class="num">3.1</span>Pihak Kedua diperkenankan untuk memakai/menggunakan Ruangan Sewa untuk kantor.</div>
    <div class="p1"><span class="num">3.2</span>Pihak Kedua memiliki hak sepenuhnya untuk melakukan segala bentuk kegiatan operasional yang menunjang dan untuk kepentingan bisnis dari Pihak Kedua di Ruangan Sewa.</div>
    <div class="p1"><span class="num">3.3</span>Pihak Kedua tidak akan menggunakan Ruangan Sewa untuk menjalankan kegiatan dan/atau tindakan melanggar hukum dan ilegal yang dapat merugikan Para Pihak.</div>
</div>

{{-- ============================================================
     PASAL 4 - PEKERJAAN RENOVASI DAN PEMASANGAN INTERIOR DAN DEKORASI SERTA PERALATAN
============================================================ --}}
<div class="keep-together" style="page-break-inside: avoid;">
    <div class="pasal-title">PASAL 4<br>PEKERJAAN RENOVASI DAN PEMASANGAN INTERIOR<br>DAN DEKORASI SERTA PERALATAN</div>

    <div class="p1"><span class="num">4.1</span>Pihak Kedua selama Jangka Waktu Sewa diperkenankan untuk melakukan pekerjaan Penataan atas Ruangan Sewa dan pemasangan furniture serta peralatan Pihak Kedua dengan mempertimbangkan kewajaran luas dan penggunaan Ruangan Sewa.</div>
    <div class="p1"><span class="num">4.2</span>Sebelum Pihak Kedua melakukan pekerjaan sebagaimana tersebut pada Pasal 4 ayat (1) di atas, maka Pihak Kedua wajib mengajukan perijinan kepada Pihak Pertama untuk disetujui, dan Pihak Pertama mempunyai hak untuk menyetujui ataupun tidak menyetujui. Penataan furniture yang tidak berhubungan dengan struktur Ruangan Sewa, tidak memerlukan persetujuan terlebih dahulu dari Pihak Pertama.</div>
    <div class="p1"><span class="num">4.3</span>Ruangan Sewa akan diserahkan kepada Pihak Kedua dalam keadaan ada furniture (meja kursi) atau dalam keadaan lain sebagaimana ditentukan dalam Perjanjian ini pada saat Perjanjian ditandatangani sehingga semua Pihak yang telah menggunakan sebelumnya harus mengosongkan Ruangan Sewa sebelum tanggal tersebut.</div>
    <div class="p1"><span class="num">4.4</span>Setelah berakhirnya Jangka Waktu Sewa, maka Pihak Kedua diwajibkan untuk mengembalikan Ruangan Sewa beserta segala isinya yang telah disediakan Pihak Pertama pada waktu awal Sewa kepada Pihak Pertama dalam keadaan baik seperti semula pada Tanggal Serah Terima Ruangan dan pada akhir Jangka Waktu Sewa Pihak Kedua berhak untuk mengambil kembali seluruh peralatan-peralatan yang dipasang oleh dan atas biaya Pihak Kedua kecuali peralatan-peralatan yang bersifat tetap dan permanen akan menjadi milik Pihak Pertama dengan persetujuan dan pertimbangan Pihak Kedua terlebih dahulu.</div>
</div>

{{-- ============================================================
     PASAL 5 - UANG SEWA, UANG JAMINAN DAN CARA PEMBAYARAN
============================================================ --}}
<div class="pasal-title">PASAL 5<br>UANG SEWA, UANG JAMINAN<br>DAN CARA PEMBAYARAN</div>

<div class="p1" style="margin-bottom: 2px;"><span class="num">5.1</span>Uang Sewa</div>
<div class="p1-cont">
    Besarnya Uang Sewa atas Ruangan Sewa kantor dengan luas {{ $roomSize }} m2 (Ruang {{ $roomNumber }}, lantai {{ $roomFloor }} {{ $locationName }}) ditetapkan sebesar Rp {{ number_format($rentAmount, 0, ',', '.') }},- ({{ $rentWords }} Rupiah) untuk {{ $durationLegalText }}.
    @if($discountAmount > 0)
        Setelah dikurangi potongan harga sebesar Rp {{ number_format($discountAmount, 0, ',', '.') }},-, total Uang Sewa yang disepakati adalah sebesar Rp {{ number_format($netRentAmount, 0, ',', '.') }},- ({{ $netRentWords }} Rupiah).
    @endif
</div>

<div class="p1" style="margin-bottom: 2px;"><span class="num">5.2</span>Cara Pembayaran</div>
<div class="p1-cont">
    @if($depositAmount > 0)
        Total kewajiban pembayaran yang terdiri dari Uang Sewa sebesar Rp {{ number_format($netRentAmount, 0, ',', '.') }},- ({{ $netRentWords }} Rupiah) dan Uang Jaminan sebesar Rp {{ number_format($depositAmount, 0, ',', '.') }},- ({{ $depositWords }} Rupiah) sehingga berjumlah keseluruhan sebesar Rp {{ number_format($totalAmount, 0, ',', '.') }},- ({{ $totalWords }} Rupiah) akan dibayarkan dalam {{ $terminCount }} termin yaitu :
    @else
        Total Uang Sewa untuk {{ $durationLegalText }} sejumlah Rp {{ number_format($netRentAmount, 0, ',', '.') }},- ({{ $netRentWords }} Rupiah) akan dibayarkan dalam {{ $terminCount }} termin yaitu :
    @endif
</div>

@foreach($schedule as $idx => $item)
    @php
        $dueCarbon = \Carbon\Carbon::parse($item['due_date'] ?? now())->locale('id');
        $stepAmount = (int) ($item['amount'] ?? 0);
        $stepWords = $stepAmount > 0 ? ucwords(trim($terbilang($stepAmount))) : 'Nol';
    @endphp
    <div class="p2-tight" style="margin-bottom: 4px;">
        <span class="sub-sm">{{ $idx + 1 }}.</span>Rp {{ number_format($stepAmount, 0, ',', '.') }},- ({{ $stepWords }} Rupiah) @if($idx === 0 && $depositAmount > 0) (termasuk Uang Jaminan sebesar Rp {{ number_format($depositAmount, 0, ',', '.') }},-) @endif setelah perjanjian ditandatangani oleh Para Pihak serta seluruh dokumen pendukung diterima lengkap dan benar oleh Pihak Kedua atau tanggal {{ $dueCarbon->translatedFormat('d F Y') }}.
    </div>
@endforeach

<div class="p1-cont" style="margin-top: 5px;">
    Dengan ketentuan bilamana Pihak Kedua tidak memenuhi kewajibannya tepat pada waktunya atau setelah tenggang waktu 7 (tujuh) hari kerja, maka Pihak Kedua diwajibkan untuk membayar denda sebesar 10% untuk tiap-tiap hari terlambat membayar angsuran Uang Sewa tersebut, yang harus dibayar tiap-tiap hari dengan seketika dan sekali lunas dengan cara ditransfer ke rekening Pihak Pertama. Jumlah Uang Sewa tersebut adalah untuk luas Ruangan Sewa seluas lebih kurang {{ $roomSize }} ({{ $roomSizeWords }}) m2.
</div>

<div class="p1"><span class="num">5.3</span>Pembayaran Uang Sewa dapat dilakukan dengan cara transfer melalui rekening {{ $bankNamePihakPertama }} {{ $bankBranchPihakPertama }} dengan nomor rekening {{ $bankAccountPihakPertama }} atas nama {{ $bankHolderPihakPertama }} dan untuk setiap pembayaran Pihak Kedua akan diberi Invoice/Tagihan tersendiri oleh Pihak Pertama.</div>

<div class="p1" style="margin-bottom: 2px;"><span class="num">5.4</span>Uang Jaminan</div>
<div class="p2"><span class="sub">5.4.1</span>Untuk menjamin pembayaran kewajiban Pihak Kedua kepada Pihak Pertama berdasarkan Perjanjian ini, maka Pihak Kedua wajib membayar kepada Pihak Pertama Uang Jaminan sebesar Rp. {{ number_format($depositAmount, 0, ',', '.') }},- ({{ $depositWords }} Rupiah) yang akan dibayar pada saat Perjanjian ditandatangani.</div>
<div class="p2"><span class="sub">5.4.2</span>Uang Jaminan atau deposit merupakan dana untuk menjamin bilamana terjadi kerusakan atau kehilangan furniture, AC dan lainnya yang terdapat pada Ruangan Sewa.</div>
<div class="p2"><span class="sub">5.4.3</span>Uang Jaminan tersebut akan dikembalikan oleh Pihak Pertama kepada Pihak Kedua paling lambat 30 (tiga puluh) hari setelah Pihak Kedua menyerahkan kembali Ruangan Sewa sesuai ketentuan Pasal 16 ayat (16.2) Perjanjian ini, dengan ketentuan Pihak Kedua telah melunasi/memenuhi seluruh kewajibannya berdasarkan Perjanjian ini.</div>
<div class="p2"><span class="sub">5.4.4</span>Bilamana Pihak Kedua lalai membayar kewajibannya kepada Pihak Pertama berdasarkan Perjanjian ini, maka Pihak Kedua dengan ini memberikan kuasa kepada Pihak Pertama untuk menggunakan Uang Jaminan untuk membayar kewajibannya.</div>
<div class="p2"><span class="sub">5.4.5</span>Uang Jaminan akan hangus/tidak dibalikkan ketika Perjanjian diputus karena kesalahan Pihak Kedua.</div>

{{-- ============================================================
     PASAL 6 - FASILITAS-FASILITAS DAN SPESIFIKASI TANAH DAN BANGUNAN
============================================================ --}}
<div class="pasal-title">PASAL 6<br>FASILITAS-FASILITAS DAN SPESIFIKASI<br>TANAH DAN BANGUNAN</div>

<div class="p1" style="margin-bottom: 1px;"><span class="num">6.1</span>Fasilitas-fasilitas Ruangan Sewa</div>
<div class="p1-cont" style="margin-bottom: 2px;">Atas biaya Pihak Pertama di dalam Ruangan Sewa akan dilengkapi dengan fasilitas-fasilitas yang dipakai oleh Pihak Kedua sebagai berikut:</div>
<div class="p2-tight"><span class="sub-sm">1.</span>Meja Kerja{{ $roomCapacity > 0 ? " ({$roomCapacity} unit)" : '' }}</div>
<div class="p2-tight"><span class="sub-sm">2.</span>Kursi Kerja{{ $roomCapacity > 0 ? " ({$roomCapacity} unit)" : '' }}</div>
<div class="p2-tight"><span class="sub-sm">3.</span>Lemari Cabinet</div>
<div class="p2-tight"><span class="sub-sm">4.</span>AC</div>
<div class="p2-tight"><span class="sub-sm">5.</span>Listrik, Internet Wifi</div>
<div class="p2-tight"><span class="sub-sm">6.</span>Mini Pantry (Free Mineral Water, Teh, Kopi)</div>
<div class="p2-tight"><span class="sub-sm">7.</span>Musholla</div>
<div class="p2-tight"><span class="sub-sm">8.</span>Toilet setiap Lantai</div>
<div class="p2-tight"><span class="sub-sm">9.</span>Cleaning Service</div>
<div class="p2-tight"><span class="sub-sm">10.</span>Free Parking</div>
<div class="p2-tight"><span class="sub-sm">11.</span>Printing Dokumen 15 Lembar per bulan</div>
<div class="p2-tight"><span class="sub-sm">12.</span>Free Claim Meeting Room 2x2 jam tiap bulan dengan kapasitas untuk 6 orang</div>
<div class="p2-tight"><span class="sub-sm">13.</span>Free Akses Coworking Cafe</div>
<div class="p2-tight"><span class="sub-sm">14.</span>Notifikasi Surat/Dokumen yang Masuk</div>
<div class="p2-tight" style="margin-bottom: 4px;"><span class="sub-sm">15.</span>Resepsionis</div>

@if(!empty($snapshot['facilities']))
    <div class="p1-cont" style="margin-bottom: 4px;">Fasilitas tambahan sesuai kesepakatan: {{ $snapshot['facilities'] }}</div>
@endif

<div class="p1" style="margin-bottom: 1px;"><span class="num">6.2</span>Fasilitas-fasilitas Umum di dalam Gedung</div>
<div class="p1-cont" style="margin-bottom: 2px;">Atas biaya Pihak Pertama Gedung akan dilengkapi dengan fasilitas-fasilitas yang bisa dipakai oleh Pihak Kedua sebagai berikut:</div>
<div class="p2-tight"><span class="sub-sm">a.</span>Fire Extinguisher di tempat umum.</div>
<div class="p2-tight"><span class="sub-sm">b.</span>Sarana parkir</div>
<div class="p2-tight"><span class="sub-sm">c.</span>Listrik dari Perusahaan Listrik Negara (PLN).</div>
<div class="p2-tight"><span class="sub-sm">d.</span>Air bersih dari Perusahaan Daerah Air Minum (PDAM).</div>
<div class="p2-tight"><span class="sub-sm">e.</span>Toilet.</div>
<div class="p2-tight"><span class="sub-sm">f.</span>Wifi / Internet.</div>
<div class="p2-tight" style="margin-bottom: 4px;"><span class="sub-sm">g.</span>Free refill air mineral, kopi dan teh setiap hari jam operational office.</div>

<div class="p1"><span class="num">6.3</span>Fasilitas-fasilitas dalam Pasal 6 ayat (6.1) dan ayat (6.2) tersebut diatas tersedia dan berfungsi bagi Pihak Kedua setiap hari, mulai dari hari Senin sampai dengan hari Sabtu, tidak termasuk hari libur atau hari besar lainnya; 8 (delapan) jam sehari yakni pada jam 08.00 – 16.00 WIB kecuali dalam keadaan darurat yang diluar kemampuan Pihak Pertama.</div>
<div class="p1"><span class="num">6.4</span>Fasilitas-fasilitas dalam Pasal 6 ayat (6.1) dan ayat (6.2) tersebut di atas tersedia dan berfungsi bagi Pihak Kedua selama jam operasional Gedung sebagaimana yang ditetapkan pada Pasal 17 ayat (17.4).</div>
<div class="p1"><span class="num">6.5</span>Seluruh biaya-biaya untuk fasilitas dan spesifikasi yang disediakan oleh Pihak Pertama sebagaimana disebutkan pada Pasal 6 ayat (6.1) dan ayat (6.2) di atas telah termasuk dalam Uang Sewa dan Uang Jaminan yang harus dibayar berdasarkan Perjanjian ini.</div>
<div class="p1"><span class="num">6.6</span>Bilamana di kemudian hari Pihak Kedua menghendaki perubahan atau penambahan atas fasilitas dan /atau Spesifikasi Ruangan Sewa yang menyimpang dari yang harus disediakan oleh Pihak Pertama seperti tersebut diatas, maka biaya perubahan atau penambahan tersebut menjadi tanggung jawab dari Pihak Kedua. Dan harus dikembalikan seperti kondisi awal ketika selesai masa kontrak oleh Pihak Kedua.</div>

{{-- ============================================================
     PASAL 7 - PAJAK-PAJAK
============================================================ --}}
<div class="pasal-title">PASAL 7<br>PAJAK-PAJAK</div>

<div class="p1"><span class="num">7.1</span>Pajak-pajak yang menurut ketentuan perundang-undangan menjadi kewajiban Pihak Pertama, akan ditanggung oleh Pihak Pertama sepenuhnya; demikian pula yang menjadi kewajiban Pihak Kedua akan ditanggung oleh Pihak Kedua sepenuhnya.</div>
<div class="p1"><span class="num">7.2</span>Pajak Bumi dan Bangunan (PBB) atas Gedung dan/atau Ruangan Sewa, serta pajak-pajak lain yang berhubungan dengan kepemilikan atau pengelolaan atas Gedung dan/atau Ruangan, adalah tanggungan oleh Pihak Pertama.</div>
<div class="p1"><span class="num">7.3</span>Pajak Sewa-menyewa (PPh pasal 4 ayat 2) sebesar 10% akan dipotong oleh pihak kedua, mengenai bukti potong akan dikirimkan oleh pihak kedua kepada pihak pertama maksimal pada tanggal 20 di bulan berikutnya berupa bukti pembayaran pajak sewa.</div>

{{-- ============================================================
     PASAL 8 - KEWAJIBAN-KEWAJIBAN DAN TANGGUNG JAWAB PIHAK PERTAMA
============================================================ --}}
<div class="pasal-title">PASAL 8<br>KEWAJIBAN-KEWAJIBAN DAN TANGGUNG JAWAB PIHAK PERTAMA</div>

<div class="p1" style="margin-bottom: 2px;"><span class="num">8.1</span>Sehubungan dengan penyediaan Ruangan Sewa oleh Pihak Pertama untuk dipergunakan Pihak Kedua, maka Pihak Pertama berkewajiban dan bertanggung jawab:</div>
<div class="p2"><span class="sub">8.1.1</span>Memelihara/merawat dan/atau memperbaiki Gedung beserta segala Fasilitas Umum dan fasilitas lainnya dari Gedung atas biayanya sendiri terhadap segala perbaikan, kerusakan dan/atau penggantian yang timbul supaya Gedung dan Ruangan Sewa beserta dengan fasilitasnya tetap dalam keadaan terpelihara bersih/baik dan dapat berfungsi sebagaimana mestinya.</div>
<div class="p2"><span class="sub">8.1.2</span>Memberikan pelayanan/service secara teratur pada semua Fasilitas Umum dan fasilitas lainnya dari Gedung, agar fasilitas tersebut dapat bekerja dengan baik setiap hari, serta memperbaiki dengan segera segala kerusakan apapun dari padanya yang disebabkan oleh karena bahan atau pekerjaan yang kurang sempurna.</div>
<div class="p2"><span class="sub">8.1.3</span>Menyediakan <em>cleaning service</em> dan melakukan pembersihan masing-masing ruangan 1 kali dalam seminggu ketika ada Pihak Kedua di dalam Ruangan Sewa .</div>
<div class="p2"><span class="sub">8.1.4</span>Apabila ada gangguan atas fasilitas Negara seperti PLN dan PDAM bukan tanggungjawab Pihak Pertama dan Pihak Kedua membebaskan segala kerugian yang terjadi karena gangguan tersebut.</div>

<div class="p1" style="margin-bottom: 2px;"><span class="num">8.2</span>Demikian pula agar fasilitas-fasilitas seperti tercantum dalam Pasal 6 ayat (6.2) di atas, senantiasa harus tetap berjalan dan bekerja dengan baik dan kontinu.</div>
<div class="p2"><span class="sub">8.2.1</span>Apabila dalam 3 x 24 (tiga kali dua puluh empat) jam setelah adanya pemberitahuan dari Pihak Kedua kepada Pihak Pertama tentang adanya kerusakan atau tidak berfungsinya fasilitas-fasilitas tersebut pada Pasal 6 ayat (6.2) di atas, atau atas fasilitas-fasilitas lainya yang terdapat dalam Gedung sesuai Pasal 6 ayat (6.2) yang mana kerusakan atau tidak berfungsinya fasilitas tersebut merugikan Pihak Kedua dan bukan merupakan tanggung jawab Pihak Kedua, sedangkan Pihak Pertama lalai melaksanakan perbaikan/kewajibannya, maka dengan pemberitahuan tertulis terlebih dahulu Pihak Kedua berhak untuk melaksanakan perbaikan sendiri atas biaya Pihak Pertama.</div>
<div class="p2"><span class="sub">8.2.2</span>Pihak Pertama wajib mengembalikan seluruh biaya-biaya yang telah dikeluarkan oleh Pihak Kedua dengan memperhitungkan kewajiban Pihak Kedua dalam melaksanakan pembayaran Uang Sewa atau pembayaran lainnya kepada Pihak Pertama.</div>

<div class="p1"><span class="num">8.3</span>Pihak Pertama tidak berkewajiban dan tidak bertanggung jawab untuk memelihara, merawat, memperbaiki dan/atau memberikan pelayanan/service atas fasilitas Ruangan Sewa yang disediakan atau ditambah oleh Pihak Kedua sendiri.</div>

{{-- ============================================================
     PASAL 9 - KEWAJIBAN-KEWAJIBAN DAN TANGGUNG JAWAB PIHAK KEDUA
============================================================ --}}
<div class="pasal-title">PASAL 9<br>KEWAJIBAN-KEWAJIBAN DAN<br>TANGGUNG JAWAB PIHAK KEDUA</div>

<p>Sehubungan dengan penggunaan Ruangan Sewa oleh Pihak Kedua, maka Pihak Kedua berkewajiban dan bertanggung jawab :</p>

<div class="p1"><span class="num">9.1</span>Membayar Uang Sewa kepada Pihak Pertama, seperti yang telah ditetapkan pada Perjanjian ini.</div>
<div class="p1"><span class="num">9.2</span>Bilamana Selama Jangka Waktu Sewa ini berlangsung, Pihak Kedua melakukan pengadaan jaringan telepon segala bukti pelunasan/kwitansi-kwitansi dari rekening-rekening tersebut harus diserahkan oleh Pihak Kedua kepada Pihak Pertama pada saat berakhirnya Masa Sewa, dengan tidak mengurangi hak dari Pihak Pertama untuk sewaktu-waktu walaupun Sewa masih berlangsung, melihat dan meminta bukti pelunasan/kwitansi-kwitansi tersebut.</div>
<div class="p1-cont">Disamping itu pula Pihak Kedua akan tetap bertanggung jawab dan membayar biaya-biaya penyambungan kembali manakala dikemudian hari atas aliran-aliran tersebut diputuskan oleh pihak yang berwajib/berwenang yang terbukti oleh Para Pihak disebabkan karena kesalahan atau kelalaian Pihak Kedua.</div>
<div class="p1"><span class="num">9.3</span>Tidak diperkenankan meletakkan atau menempatkan barang dan atau barang dagangan melewati batas Ruangan Sewa yang telah ditentukan sesuai Gambar Denah yang telah ditandatangani oleh kedua belah Pihak; kecuali dengan persetujuan terlebih dahulu dari Pihak Pertama.</div>
<div class="p1"><span class="num">9.4</span>Memelihara Ruangan Sewa beserta isinya termasuk furniture, AC, partisi, lantai dan segala fasilitas di dalam pasal 6 ayat (6.1) dengan sebaik-baiknya dan wajib memperbaiki kerusakan-kerusakan pada Ruangan Sewa dan isinya atau Gedung yang diakibatkan karena kesalahan Pihak Kedua atau para karyawan atau staf nya. Apabila Pihak Kedua tidak segera memperbaiki kerusakan yang terjadi maka Pihak Pertama akan melakukan perbaikan dan segala biaya ditanggung oleh Pihak Kedua.</div>

{{-- ============================================================
     PASAL 10 - ASURANSI
============================================================ --}}
<div class="pasal-title">PASAL 10<br>A S U R A N S I</div>

<div class="p1"><span class="num">10.1</span>Pihak Pertama wajib mengasuransikan Gedung serta Ruangan Sewa dan segala fasilitas dan peralatannya (tidak termasuk fasilitas dan peralatan yang dimiliki oleh Pihak Kedua) dari bahaya kebakaran, kerusuhan atau bahaya/risiko lainnya biaya mana menjadi tanggung jawab Pihak Pertama.</div>
<div class="p1"><span class="num">10.2</span>Pihak Kedua wajib mengasuransikan peralatan dan barang-barang milik Pihak Kedua yang berada dalam Ruangan Sewa terhadap bahaya kebakaran atau bahaya/resiko lainnya (pencurian, kebakaran) yang dipandang perlu dari waktu ke waktu; biaya mana menjadi tanggung jawab Pihak Kedua.</div>
<div class="p1"><span class="num">10.3</span>Bilamana terjadi musibah kebakaran atas Ruangan Sewa dan/atau Gedung yang mengakibatkan Ruangan Sewa dan/atau Gedung tidak dapat beroperasi sebagaimana mestinya, maka Pihak Pertama harus segera memperbaiki/membangun kembali Ruangan Sewa dan/atau Gedung seperti sedia kala sehingga usaha Pihak Kedua dapat beroperasi kembali sebagaimana mestinya.</div>
<div class="p1"><span class="num">10.4</span>Selama masa perbaikan/pembangunan kembali Ruangan Sewa dan/atau Gedung, maka Jangka Waktu Sewa dianggap diperpanjang sejak terjadinya peristiwa tersebut sampai dengan Ruangan Sewa dan/atau Gedung dapat dipergunakan kembali sebagaimana mestinya; dan selama Masa Sewa tersebut Pihak Kedua dibebaskan dari pengenaan Uang Sewa dan/atau biaya lainnya.</div>
<div class="p1"><span class="num">10.5</span>Bilamana dalam jangka waktu 1 (satu) bulan sejak terjadinya peristiwa tersebut ditambahkan dengan waktu yang diperlukan untuk klaim asuransi, Pihak Pertama belum mulai melakukan perbaikan/pembangunan kembali atas Ruangan Sewa dan/atau Gedung, atau penyelesaian perbaikan/pembangunan kembali memerlukan waktu cukup lama lebih dari 1 (satu) bulan, maka Pihak Kedua berhak untuk mengakhiri Perjanjian ini secara sepihak tanpa penalty apapun dan Pihak Pertama wajib untuk segera mengembalikan Uang Sewa dan Uang Jaminan yang sudah dibayar oleh Pihak Kedua untuk Jangka Waktu Sewa yang belum dinikmati.</div>

{{-- ============================================================
     PASAL 11 - FORCE MAJEURE
============================================================ --}}
<div class="pasal-title">PASAL 11<br>FORCE MAJEURE</div>

<div class="p1"><span class="num">11.1</span>Bilamana Ruangan Sewa dan/atau Gedung mengalami kerusakan yang diakibatkan Force Majeure misalnya kebakaran, banjir, gempa bumi, angin ribut atau bencana alam lainnya atau huru-hara massa dan sebagainya; maka Para Pihak dibebaskan dari tuntutan satu kepada yang lain, kecuali untuk yang sudah ada sebelum terjadinya kejadian Force Majeure.</div>
<div class="p1"><span class="num">11.2</span>Dalam kejadian ini, Pihak Pertama tidak bertanggung jawab atas kerusakan-kerusakan yang dialami pada interior/dekorasi serta barang-barang dan peralatan bukan milik Pihak Pertama yang disimpan/berada didalam Ruangan Sewa; tetapi Pihak Pertama diwajibkan untuk segera memperbaiki /membangun kembali Ruangan Sewa dan/atau Gedung tersebut seperti sedia kala, sehingga usaha Pihak Kedua dapat beroperasi kembali sebagaimana mestinya dengan atas dasar biaya yang ditanggung oleh Pihak Pertama.</div>
<div class="p1"><span class="num">11.3</span>Selama masa perbaikan/pembangunan kembali atas Ruangan Sewa dan/atau Gedung tersebut; maka Jangka Waktu Sewa dianggap diperpanjang sejak terjadinya peristiwa tersebut sampai dengan Ruangan Sewa dan/atau Gedung dapat dipergunakan kembali sebagaimana mestinya dan Pihak Kedua dapat beroperasi kembali; dan selama masa tersebut Pihak Kedua dibebaskan dari Pengenaan Uang Sewa, atau biaya lainnya.</div>
<div class="p1"><span class="num">11.4</span>Bilamana dalam jangka waktu 1 (satu) bulan sejak terjadinya musibah/peristiwa tersebut, Pihak Pertama belum mulai melakukan perbaikan/pembangunan kembali atas Gedung dan/atau Ruangan Sewa; atau penyelesaian perbaikan/pembangunan kembali memerlukan waktu yang cukup lama, lebih dari 1 (satu) bulan; maka Pihak Kedua berhak untuk mengakhiri Perjanjian secara sepihak tanpa penalty apapun dari Pihak Pertama wajib untuk segera mengembalikan Uang Sewa dan untuk Jangka Waktu Sewa yang belum dinikmati.</div>

{{-- ============================================================
     PASAL 12 - JAMINAN PIHAK PERTAMA
============================================================ --}}
<div class="pasal-title">PASAL 12<br>JAMINAN PIHAK PERTAMA</div>

<div class="p1" style="margin-bottom: 2px;"><span class="num">12.1</span>Pihak Pertama menjamin kepada Pihak Kedua, bahwa :</div>
<div class="p2"><span class="sub">12.1.1</span>Pihak Kedua dapat menggunakan Ruangan Sewa tanpa mendapat gangguan dari pihak lain yang menyatakan mempunyai atau ikut mempunyai sesuatu hak atas Ruangan Sewa atau Gedung.</div>
<div class="p2"><span class="sub">12.1.2</span>Gedung dan/atau Ruangan Sewa tidak mempunyai kerusakan strukturil atau kerusakan berat lainnya termasuk kerusakan tersembunyi dan kebocoran.</div>
<div class="p2"><span class="sub">12.1.3</span>Pihak Pertama adalah Pihak yang berhak untuk mengelola/menyewakan Gedung dan Ruangan Sewa yang bebas dari sitaan dan tidak dalam sengketa; serta Pihak Kedua mengenai pemakaiannya tidak diganggu oleh siapapun juga.</div>
<div class="p2"><span class="sub">12.1.4</span>Ruangan Sewa akan diserahkan kepada Pihak Kedua bersih dan bebas dari segala kesepakatan-kesepakatan penyewaan dalam segala bentuk, konsesi, perijinan, jaminan, tuntutan dan agunan selain dari kesepakatan-kesepakatan yang dikemukakan kepada dan diterima oleh Pihak Kedua secara tertulis pada saat atau sebelum Perjanjian ini ditandatangani.</div>
<div class="p2"><span class="sub">12.1.5</span>Pajak-pajak yang harus dibayar sehubungan dengan Gedung telah dibayar lunas.</div>
<div class="p2"><span class="sub">12.1.6</span>Tata letak Gedung adalah diperuntukkan untuk digunakan sebagai daerah komersil, termasuk penggunaan sebagai suatu Kantor dan Ruangan Sewa dapat dipergunakan sebagai Kantor</div>
<div class="p2"><span class="sub">12.1.7</span>Selama Jangka Waktu Sewa Pihak Pertama harus memelihara semua ijin-ijin dan persetujuan dan harus melaksanakan semua pembayaran dan harus memenuhi semua syarat-syarat dan ketentuan yang diharuskan dalam setiap Perjanjian penggunaan tanah, persewaan, pinjaman atau perjanjian pembiayaan lainnya yang berhubungan dengan Gedung atau bagian manapun dari padanya.</div>
<div class="p2"><span class="sub">12.1.8</span>Gedung dan semua fasilitas dan sistem didalamnya yang dibangun atau dipasang oleh atau atas nama Pihak Pertama adalah sesuai dengan ijin-ijin yang ada dan Undang-undang yang berlaku dan/atau untuk masa selama Jangka Waktu Sewa harus dipatuhi oleh Gedung.</div>

<div class="p1"><span class="num">12.2</span>Apabila ternyata dikemudian hari jaminan-jaminan yang diberikan oleh Pihak Pertama tersebut diatas tidak benar, maka Pihak Pertama wajib mengganti segala kerugian yang diderita oleh Pihak Kedua dan Pihak Kedua berhak untuk menunda pembayaran Uang Sewa atau pembayaran lainnya sampai dengan kerugian tersebut diganti sepenuhnya serta menghentikan/memutuskan Perjanjian ini secara sepihak.</div>
<div class="p1"><span class="num">12.3</span>Dalam hal terjadi kerusakan pada apa yang disebut dalam Pasal 10 ayat (10.4) atau Pasal 11 ayat (11.1) diatas, maka Pihak Pertama mengikatkan dan mewajibkan diri serta berjanji untuk dan atas biaya Pihak Pertama sendiri memperbaiki kerusakan itu secara baik dan seketika.</div>

{{-- ============================================================
     PASAL 13 - PROMOSI
============================================================ --}}
<div class="pasal-title">PASAL 13<br>P R O M O S I</div>

<div class="p1"><span class="num">13.1</span>Pihak Pertama bertanggung jawab atas pelaksanaan dan pengorganisasian promosi sehubungan dengan Gedung.</div>
<div class="p1"><span class="num">13.2</span>Pihak Kedua dapat melakukan promosi keberadaannya dalam Gedung, dengan terlebih dahulu memberitahukan bentuk dan isi promosi tersebut kepada Pihak Pertama.</div>

{{-- ============================================================
     PASAL 14 - PENGALIHAN DAN PENGGUNAAN RUANGAN SEWA SECARA BERSAMA-SAMA
============================================================ --}}
<div class="pasal-title">PASAL 14<br>PENGALIHAN DAN PENGGUNAAN RUANGAN SEWA<br>SECARA BERSAMA-SAMA</div>

<div class="p1"><span class="num">14.1</span>Pihak Kedua dilarang meminjamkan kepada pihak-pihak lain menggunakan sebagian atau keseluruhan daripada Ruangan Sewa .</div>

{{-- ============================================================
     PASAL 15 - PERJANJIAN TANPA GANGGUAN (NON DISTURBANCE)
============================================================ --}}
<div class="pasal-title">PASAL 15<br>PERJANJIAN TANPA GANGGUAN (<em>NON DISTURBANCE</em>)</div>

<p>Pihak Pertama dengan ini setuju menyatakan bahwa Perjanjian ini merupakan pula Perjanjian Tanpa Gangguan (non disturbance) dimana seluruh pihak-pihak yang berkepentingan dan mempunyai hak atas Pihak Pertama termasuk para penjamin (bila ada) memberikan kepada Pihak Kedua yang sah untuk meneruskan penggunaan Ruangan Sewa berdasarkan persyaratan dan ketentuan yang sama jika terjadi pengalihan kepemilikan sekarang maupun dikemudian hari baik secara sukarela ataupun secara terpaksa.</p>

{{-- ============================================================
     PASAL 16 - BERAKHIRNYA PERJANJIAN
============================================================ --}}
<div class="pasal-title">PASAL 16<br>BERAKHIRNYA PERJANJIAN</div>

<div class="p1" style="margin-bottom: 2px;"><span class="num">16.1</span>Perjanjian ini akan/dapat berakhir atau diakhiri bilamana terjadi hal-hal tersebut di bawah ini :</div>
<div class="p2"><span class="sub">16.1.1</span>Berakhir Jangka Waktu Sewa sebagaimana tersebut pada Pasal 2 ayat (2.1) diatas atau diakhirinya oleh Pihak Kedua sebagaimana tersebut pada Pasal 10 ayat (10.5) atau Pasal 11 ayat (11.4) diatas.</div>
<div class="p2"><span class="sub">16.1.2</span>Pihak Kedua tidak membayar Uang Sewa, dan pembayaran lainnya sebagaimana ditentukan dalam Perjanjian ini dan Pihak Kedua telah diberikan 3 (tiga) kali peringatan tertulis oleh Pihak Pertama dengan tenggang waktu untuk tiap teguran 10 (sepuluh) hari dengan tetap dikenakan denda sebagaimana tersebut dalam Pasal 5 ayat (5.2).</div>
<div class="p2"><span class="sub">16.1.3</span>Pihak Kedua melakukan praktik usaha atau tindakan melanggar hukum.</div>
<div class="p2"><span class="sub">16.1.4</span>Pihak Kedua dengan sengaja merusak, membakar Gedung atau pun Ruang Sewa</div>
<div class="p2"><span class="sub">16.1.5</span>Pihak Pertama tidak memenuhi kewajibannya sebagaimana yang ditentukan pada Pasal 8 diatas.</div>

<div class="p1"><span class="num">16.2</span>Bilamana Perjanjian ini berakhir dan tidak diperpanjang seperti dimaksud Pasal 2 ayat (2.2) diatas, atau diakhiri, maka pada hari terakhir Masa Sewa setelah Perjanjian ini berakhir dan/atau diakhiri Pihak Kedua wajib menyerahkan Ruangan Sewa dalam keadaan baik dan terawat kepada Pihak Pertama dan dalam keadaan seperti awal apa adanya (dalam arti tidak dihuni/diduduki/dikuasai oleh siapapun juga) tanpa mewajibkan Pihak Pertama untuk menyediakan tempat atau bangunan/ruangan lain sebagai pengganti akomodasi.</div>
<div class="p1-cont">Pihak Kedua telah terbukti lalai, apabila Pihak Kedua setelah lewatnya jangka waktu 1 (satu) minggu setelah Perjanjian ini berakhir tidak mengembalikan Ruangan Sewa tersebut tepat pada waktunya, sedang untuk kelalaian mana tidak diperlukan lagi suatu teguran dengan surat juru sita atau surat-surat lain semacam itu, maka Pihak Kedua diwajibkan untuk membayar denda sebesar Rp 500.000,- (lima ratus ribu Rupiah) per hari, untuk tiap-tiap hari terlambat mengembalikan Ruangan Sewa tersebut, yang harus dibayar tiap-tiap hari dengan seketika dan sekali lunas dengan cara ditransfer ke rekening Pihak Pertama.</div>
<div class="p1-cont">Tanpa mengurangi aturan tentang denda tersebut diatas, maka Pihak Kedua sekarang ini tetapi untuk nantinya apabila Pihak Kedua lalai untuk menyerahkan Ruangan Sewa tersebut tepat pada waktunya memberi kuasa kepada Pihak Pertama tidak dapat dicabut kembali dan tidak menjadi batal karena sebab-sebab tersebut dalam Pasal 1813 Kitab Undang-undang Hukum Perdata, untuk dan atas nama, biaya dan resiko Pihak Kedua mengosongkan Ruangan Sewa tersebut dan bilamana perlu dengan pengawasan dari Pihak yang berwajib/berwenang.</div>

{{-- ============================================================
     PASAL 17 - KETENTUAN-KETENTUAN LAIN
============================================================ --}}
<div class="pasal-title">PASAL 17<br>KETENTUAN-KETENTUAN LAIN</div>

<div class="p1"><span class="num">17.1</span>Semua surat-menyurat yang perlu dikirim untuk melaksanakan Perjanjian, harus dikirim dengan pos tercatat atau disampaikan secara pribadi yang di alamatkan pada alamat dibawah ini :</div>

<table class="info-plain" style="margin-bottom: 8px;">
    <tr>
        <td colspan="3">Pihak Pertama :</td>
    </tr>
    <tr>
        <td style="width: 110px;">Nama</td>
        <td style="width: 14px;">:</td>
        <td><strong>{{ $companyPihakPertama }}</strong></td>
    </tr>
    <tr>
        <td>Alamat</td>
        <td>:</td>
        <td>{{ $addressPihakPertama }}</td>
    </tr>
    <tr>
        <td>Telepon/Fax</td>
        <td>:</td>
        <td>{{ $phonePihakPertama }}</td>
    </tr>
    <tr>
        <td>NPWP</td>
        <td>:</td>
        <td>{{ $npwpPihakPertama }}</td>
    </tr>
    <tr>
        <td>Rekening</td>
        <td>:</td>
        <td>{{ $bankAccountPihakPertama }}<br>{{ $bankNamePihakPertama }} {{ $bankBranchPihakPertama }}</td>
    </tr>
</table>

<table class="info-plain" style="margin-bottom: 8px;">
    <tr>
        <td style="width: 110px;">Pihak Kedua</td>
        <td style="width: 14px;">:</td>
        <td></td>
    </tr>
    <tr>
        <td>Nama</td>
        <td>:</td>
        <td><strong>{{ $companyName }}</strong></td>
    </tr>
    <tr>
        <td>Alamat</td>
        <td>:</td>
        <td>{{ $companyAddress }}</td>
    </tr>
    <tr>
        <td>Telepon/Email</td>
        <td>:</td>
        <td>{{ $partyContactStr }}</td>
    </tr>
    <tr>
        <td>NPWP</td>
        <td>:</td>
        <td>{{ $npwp }}</td>
    </tr>
</table>

<div class="p1-cont">Perubahan-perubahan pada alamat-alamat tersebut diatas, wajib diberitahukan oleh Pihak yang melakukan perubahan kepada Pihak lainnya</div>

<div class="p1"><span class="num">17.2</span>Apabila Pihak Kedua dibubarkan dan/atau dilikuidasi atau berpindah kepemilikannya; maka dalam hal kejadian demikian pengganti hak dari Pihak Kedua wajib untuk melakukan Perjanjian ini dengan ketentuan-ketentuan yang ditetapkan dalam Perjanjian ini.</div>
<div class="p1"><span class="num">17.3</span>Dengan ditandatanganinya Perjanjian oleh Para Pihak, sekali-kali tidak mengurangi hak dari Pihak Pertama untuk mengatur mengenai penggunaan atas tempat-tempat lain didalam Gedung yang berada diluar Ruangan Sewa, dengan ketentuan bahwa pengaturan tersebut tidak akan menghalangi atau menutupi Ruangan Sewa dan tidak akan merugikan usaha Pihak Kedua.</div>
<div class="p1"><span class="num">17.4</span>Jam Operasional Kantor adalah setiap hari dari hari Senin sampai dengan hari Sabtu dari jam 08.00 WIB (delapan Waktu Indonesia Bagian Barat) sampai dengan jam 16.00 WIB (enam belas Waktu Indonesia Bagian Barat).</div>
<div class="p1-cont">Untuk Jam Operasional Kantor atau Jam Kerja diluar ketentuan tersebut diatas, maka Pihak Kedua akan dikenakan biaya over time sebesar Rp200.000,- (dua ratus ribu Rupiah) / jam. Semua fasilitas AC, listrik akan dipadamkan maksimal pada pukul 17.00 sehingga peralatan yang perlu dinyalakan 24 jam harus diberitahukan kepada Pihak Pertama dengan biaya khusus.</div>
<div class="p1"><span class="num">17.5</span>Pihak Kedua membebaskan Pihak Pertama dari biaya kerugian sebagai akibat dari kelalaian Pihak Kedua dalam memenuhi kewajiban dalam Perjanjian ini. Demikian pula Pihak Pertama membebaskan Pihak Kedua dari biaya dan kerugian sebagai akibat dari kelalaian Pihak Pertama dalam memenuhi kewajiban dalam Perjanjian ini.</div>
<div class="p1"><span class="num">17.6</span>Hal-hal yang tidak atau belum cukup diatur dalam Perjanjian ini akan diatur kemudian oleh Para Pihak dalam ketentuan tertulis yang ditandatangani oleh Para Pihak; dan bila terjadi perselisihan paham diantara Para Pihak, akan diselesaikan secara musyawarah. Tetapi apabila penyelesaian perselisihan berdasarkan musyawarah diantara Para Pihak tersebut tidak berhasil, maka akan diselesaikan/diputuskan melalui pengadilan.</div>
<div class="p1"><span class="num">17.7</span>Peraturan-peraturan dan Perundang-undangan Hukum yang berlaku di Negara Republik Indonesia berlaku terhadap Perjanjian ini.</div>
<div class="p1"><span class="num">17.8</span>Mengenai apakah Perjanjian ini sebagaimana dimaksud dalam Perjanjian ini, kedua belah Pihak sepakat untuk melepaskan ketentuan Pasal 1266 Kitab Undang-undang Hukum Perdata Indonesia sepanjang diperlukannya putusan pengadilan untuk Perjanjian ini.</div>
<div class="p1"><span class="num">17.9</span>Tidak ada satu pun yang dituangkan dalam Perjanjian ini yang dapat dibuat oleh Pihak ataupun oleh Pihak Ketiga dapat dianggap menciptakan hubungan, kemitraan, atau suatu hubungan principal dengan agenda antara Para Pihak dalam Perjanjian ini.</div>
<div class="p1"><span class="num">17.10</span>Segala bentuk kegiatan dalam Gedung ini harus legal dan bilamana terjadi kegiatan yang melanggar hukum maka Pihak Kedua akan dikeluarkan dari Gedung ini dan secara otomatis Perjanjian ini berakhir tanpa pengembalian /pembayaran apapun dari Pihak Pertama (tanpa ganti rugi).</div>
<div class="p1"><span class="num">17.11</span>Segala kegiatan Pihak Kedua menjadi tanggung jawab sepenuhnya Pihak Kedua.</div>
<div class="p1"><span class="num">17.12</span>Segala kegiatan usaha Pihak Kedua baik di dalam Ruang Sewa maupun di luar Ruang Sewa, diluar tanggung jawab Pihak Pertama dan membebaskan Pihak Pertama dari segala tanggung jawab atas kegiatan usaha Pihak Kedua.</div>
<div class="p1"><span class="num">17.13</span>Apabila Pihak Kedua melakukan kegiatan usaha yang melawan hukum maka Perjanjian dapat diputus sewaktu-waktu oleh Pihak Pertama tanpa ganti rugi dan Pihak Kedua harus keluar saat itu juga.</div>
<div class="p1"><span class="num">17.14</span>Pihak Pertama mengasuransikan Gedung &amp; segala fasilitasnya dari pencurian dan kebakaran, tetapi tidak mengasuransikan barang – barang Pihak Kedua yang dibawa /ditaruh didalam Ruang Sewa termasuk stok barang maupun Peralatan milik Pihak Kedua sehingga Pihak Kedua harus mengasuransikan sendiri.</div>
<div class="p1"><span class="num">17.15</span>Segala kerusakan peralatan /furniture/AC didalam Ruang Sewa yang terjadi pada saat Masa Sewa akan dibebankan pada Pihak Kedua. Segala perbaikan atas kerusakan itu akan diperbaiki Pihak Pertama dan segala biaya perbaikan termasuk AC, furniture /lampu, lantai , jendela dan pintu menjadi tanggungan Pihak Kedua .</div>
<div class="p1"><span class="num">17.16</span>Pihak Kedua wajib memelihara/menjaga semua fasilitas bersama. Apabila terjadi kerusakan fasilitas bersama karena tindakan yang disengaja akan menjadi tanggung jawab Pihak Kedua.</div>
<div class="p1"><span class="num">17.17</span>Pihak-pihak yang bisa masuk kedalam Ruang Sewa hanya orang yang terdaftar sesuai kapasitas ruang. Untuk tamu Pihak Kedua bisa diterima di lounge/café Lantai 1 yang menjadi bagian fasilitas dari Gedung ini.</div>

@if(!empty($snapshot['notes']))
    <div class="p1"><span class="num">17.18</span>Catatan Kesepakatan Tambahan: {{ $snapshot['notes'] }}</div>
@endif

{{-- ============================================================
     PASAL 18 - DOMISILI
============================================================ --}}
<div class="pasal-title">PASAL 18<br>D O M I S I L I</div>

<p>Tentang Perjanjian ini dan segala akibat hukumnya, Para Pihak menerangkan telah memilih tempat kediaman hukum yang sah dan tetap (domisili) di Kantor Kepaniteraan Pengadilan Negeri di {{ $locationCity }}.</p>
@endsection
