# Breakdown: Auto-Generate Kontrak dari Invoice VO Manual (via Approval Finance)

> **Status:** Draft rencana — belum diimplementasikan.
> **Tanggal:** 2026-08-24
> **Scope:** Menambahkan opsi khusus **Virtual Office** pada alur *Invoice Manual* admin, sehingga setelah **finance meng-approve settlement**, kontrak otomatis terbit lengkap (seperti data booking form) dan langsung tampil di halaman kontrak customer sesuai email yang diinput admin.

---

## 1. Tujuan

Admin dapat membuat invoice VO secara manual (mis. deal offline / transfer manual). Setelah finance approve:

1. Kontrak VO **otomatis terbit** (record + PDF lazy), berstatus `active`.
2. Kontrak **langsung muncul di dashboard customer** sesuai email yang diinput admin.
3. **Setelah terbit, flow-nya identik** dengan customer yang order VO online lewat booking form (bisa TTD, download, perpanjang via addendum, dst).

Fitur ini **opsi tambahan** — alur online lewat booking form + Midtrans tidak diubah.

---

## 2. Keputusan Desain (hasil diskusi)

| # | Keputusan | Pilihan |
|---|-----------|---------|
| **Linkage customer** | Berbasis **email** (tanpa sistem akun terpisah). Akun otomatis dibuat `GoogleController` saat customer login Google; query kontrak sudah cocokkan `user_id` **atau** `email`. Opsional: jika User dengan email itu sudah ada saat approval, `user_id` di-set otomatis. | Email-based |
| **Tanggal mulai kontrak** | Tambah field khusus **"Tanggal Mulai Kontrak"** (VO only) → mengisi `transactions.contract_date`. **Independen** dari kapan kontrak aktif: record kontrak tetap dibuat & di-`active`-kan **saat finance approve**; field ini hanya menentukan tanggal cetak PDF & dasar hitung `end_date`. | Field khusus |
| **Trigger terbit** | **Paksa lewat approval finance.** Untuk `room_type = Virtual Office`, opsi status **"Settlement langsung" dinonaktifkan** di form manual — invoice VO manual selalu `pending` dulu, kontrak terbit saat `approveSettlement`. Satu jalur pemicu, konsisten. | Approval only |
| **Notifikasi** | Auto-kirim **WhatsApp** via `BalesOtomatisService` saat approve (parity dengan online). Tombol "Kirim WA" manual tetap ada sebagai fallback. Email settlement (`TransactionSettledMail`) tetap dikirim observer. | Auto WA + fallback |

---

## 3. Kondisi Kode Saat Ini (yang relevan)

### Alur kontrak otomatis (online, sebagai acuan)
`MidtransWebHookController::handleSettlement()` →
`$transaction->update(['status' => 'settlement'])` →
`TransactionObserver::updated()` (status jadi `settlement`) →
`event(TransactionSettled)` →
`CreateContractOnSettlement` (buat Contract VO, status `active`, hitung `end_date`, generate token QR) →
lalu webhook generate **invoice PDF** + **kirim WA** (`BalesOtomatisService::sendInvoice`).

### Alur invoice manual saat ini
- `InvoiceController::storeManual()` → `new Transaction()->saveQuietly()` (**bypass observer** agar tak dobel invoice) → buat Invoice manual.
- Karena `saveQuietly()`, event `TransactionSettled` **tidak fire** meski status = settlement → **kontrak tidak terbit**.
- Jalur ke settlement untuk invoice manual: `requestSettlement()` (admin ajukan) → `approveSettlement()` (finance) → `$invoice->transaction->update(['status'=>'settlement'])` → **update normal → observer fire → kontrak terbit** (untuk VO).

> **Kesimpulan:** Jalur `approveSettlement` **sudah** memicu observer. Yang kurang: (a) form manual belum mengambil `contract_date`; (b) approval belum generate invoice PDF + kirim WA seperti online; (c) beberapa bug bila `user_id` null.

### Modal manual (`components/modal-invoice-manual.blade.php`)
- Sudah punya field VO: Paket VO (`service_category_id`), Status PKP, Format Sewa (`paket` monthly/yearly), `bulan`/`tahun`, deposit.
- **Belum ada:** pemilih/penanda customer (`user_id` selalu null), field **Tanggal Mulai Kontrak**.
- Dropdown Status masih menampilkan **Settlement** untuk semua tipe.

---

## 4. Bug/Gap yang Harus Ditangani

Ketika transaksi manual `user_id = NULL` lalu di-approve, observer akan jalan dan menyentuh beberapa titik yang berasumsi ada user:

| Lokasi | Masalah | Perbaikan |
|--------|---------|-----------|
| `TransactionObserver::updated()` L78 | `Mail::to($transaction->user->email)` → `$transaction->user` **null** → error (kena try/catch, email tak terkirim) | Fallback ke `$transaction->email`: `optional($transaction->user)->email ?? $transaction->email` |
| `TransactionObserver::giveBonusForVirtualOffice()` | Bikin `UserBonus` dengan `user_id` null | **Skip bonus** bila `user_id` null (atau materialisasi belakangan). Bonus butuh akun user. |
| `CreateContractOnSettlement` | Tidak set `created_by` | Boleh dibiarkan (nullable). Opsional isi admin bila diinginkan. |

---

## 5. Rencana Perubahan (per file)

### 5.1 Form / Modal — `resources/views/layouts/admin/components/modal-invoice-manual.blade.php`
- **Tambah field "Tanggal Mulai Kontrak"** di blok Virtual Office (`x-show`/`x-if room_type === 'Virtual Office'`), bind `manualForm.contract_date`, default = hari ini, `required` khusus VO.
- **Nonaktifkan opsi "Settlement" pada dropdown Status bila VO**: saat `room_type === 'Virtual Office'`, sembunyikan/disable `<option value="settlement">` dan paksa `manualForm.status = 'pending'`. Beri catatan: *"Invoice VO wajib melalui approval finance untuk menerbitkan kontrak."*
- (Opsional) Tambah info bahwa kontrak akan tampil di dashboard customer sesuai **email** yang diinput.
- Tambahkan `contract_date` ke objek `manualForm` di komponen Alpine (state) + reset-nya.

### 5.2 Controller — `app/Http/Controllers/backend/Admin/InvoiceController.php`

**`storeManual()`**
- Tambah aturan validasi: `'contract_date' => 'required_if:room_type,Virtual Office|nullable|date'`.
- **Guard server-side:** jika `room_type === 'Virtual Office'` dan `status === 'settlement'` → tolak (paksa `pending`). Cegah bypass via request langsung.
- Simpan `contract_date` ke transaksi (tambahkan ke `fill([...])`).
- **Soft-link user:** sebelum simpan, `User::where('email', $request->email)->value('id')` → set `user_id` bila ketemu (biar langsung ke-scope by user_id; kalau belum ada, biarkan null → nanti kecocokan via email saat login Google).

**`approveSettlement()`** (titik utama parity dengan online)
- Setelah `$invoice->transaction->update(['status'=>'settlement'])` (yang sudah memicu observer → kontrak terbit), tambahkan langkah meniru webhook online **khusus** agar lengkap:
  1. `$transaction->refresh()->loadMissing('invoice')`.
  2. Generate **invoice PDF**: `app(InvoicePdfService::class)->generateAndStore($transaction)` → dapat `$pdfUrl`.
  3. Kirim **WA**: `app(BalesOtomatisService::class)->sendInvoice($transaction, $invoice, $pdfUrl)`.
  4. Bungkus try/catch + `Log` (jangan gagalkan approval bila WA/PDF error, sama seperti webhook).
- Contract sendiri **tidak** perlu dibuat manual di sini — sudah ditangani `CreateContractOnSettlement` via observer. Cukup pastikan idempotent (listener sudah punya guard "kontrak sudah ada" + guard addendum).

> **Catatan konsistensi:** `CreateContractOnSettlement` memakai `$transaction->contract_date ?? now()`. Karena kini `contract_date` diisi dari form, `start_date` & `end_date` kontrak otomatis mengikuti input admin.

### 5.3 Observer — `app/Observers/TransactionObserver.php`
- Perbaiki `updated()` L78: email fallback `optional($transaction->user)->email ?? $transaction->email` (dan skip kirim bila dua-duanya kosong).
- `giveBonusForVirtualOffice()`: `if (!$transaction->user_id) { return; }` di awal (skip bonus untuk transaksi tanpa akun).

### 5.4 (Opsional) Notifikasi WA berbasis tombol
Jika ingin tetap ada trigger manual: sudah tersedia `InvoiceController::sendWhatsApp()` (buka `wa.me`). Tidak perlu kode baru — cukup pastikan tombolnya tampil di baris invoice/kontrak.

---

## 6. Alur End-to-End (setelah implementasi)

```
Admin ──> Modal Invoice Manual (pilih VO)
          - isi data customer (email!), lokasi, paket VO, durasi (bulan/tahun),
            Total Sewa, Deposit, Tanggal Mulai Kontrak
          - Status dipaksa = pending (opsi settlement disembunyikan utk VO)
              │
              ▼
storeManual(): Transaction saveQuietly() + Invoice manual (status pending)
              (user_id di-set bila email match; else null)
              │
Admin ──> "Ajukan Settlement" (requestSettlement) ── upload bukti bayar (opsional)
              │
Finance ─> "Approve" (approveSettlement)
              │  transaction.status = settlement (update NORMAL)
              ├─► TransactionObserver::updated()
              │     ├─ email TransactionSettledMail (fallback email transaksi)
              │     ├─ bonus VO (skip bila user_id null)
              │     ├─ sync invoice status
              │     └─ event TransactionSettled
              │            └─► CreateContractOnSettlement
              │                  → Contract VO status=active,
              │                    contract_date/start/end dari transaksi,
              │                    contract_number + token QR
              ├─► generate Invoice PDF (InvoicePdfService)
              └─► kirim WA (BalesOtomatisService) ke nomor input admin
              │
              ▼
Customer login (Continue with Google, email sama)
   → GoogleController buat/temukan akun
   → Halaman Kontrak customer menampilkan kontrak (match user_id / email)
   → TTD, Download PDF, Perpanjang (Addendum) — SAMA seperti flow online
```

---

## 7. Edge Cases & Guard

- **Anti-dobel kontrak:** `CreateContractOnSettlement` sudah cek `contract()->exists()` dan guard addendum (perpanjangan). Approval ulang tak membuat kontrak baru.
- **Non-VO manual:** listener hanya proses `room_type = 'Virtual Office'`; tipe lain tetap tak berkontrak (tak berubah).
- **Approve idempotent:** `approveSettlement` sudah menolak bila `settlement_request_status !== 'pending'`. PDF/WA hanya jalan sekali.
- **Email tanpa akun:** kontrak tersimpan `user_id` null; tampil begitu customer login Google dengan email itu (via kecocokan email di query kontrak). Tidak perlu akun dibuat lebih awal.
- **Tanggal mulai kontrak di masa depan/mundur:** status tetap `active` saat approve; `remaining_days`/`end_date` dihitung dari `start_date` input. Pastikan ini sesuai ekspektasi bisnis.
- **VO dipaksa pending:** validasi ganda (frontend disable + guard server-side di `storeManual`).

---

## 8. Checklist Pengujian

- [ ] Buat invoice VO manual (email = akun customer belum ada) → status terkunci `pending`.
- [ ] `contract_date` tersimpan di transaksi.
- [ ] Ajukan settlement → finance approve → kontrak `active` terbit dengan `start_date`/`end_date` sesuai input.
- [ ] Login Google dengan email tsb → kontrak tampil di dashboard customer.
- [ ] Customer bisa TTD → download PDF (regenerate dengan TTD) → perpanjang (addendum draft + Midtrans).
- [ ] WA terkirim ke nomor input admin (cek log `[BalesOtomatis]`).
- [ ] Email settlement tak error saat `user_id` null (cek log).
- [ ] Approve ulang / sync tidak membuat kontrak/PDF dobel.
- [ ] Invoice VO manual dengan email = akun yang **sudah** ada → `user_id` ter-set, kontrak langsung match by user_id.
- [ ] Tipe non-VO manual tetap tak menerbitkan kontrak.

---

## 9. Di Luar Scope (tidak diubah)

- Alur booking online + Midtrans webhook.
- Struktur PDF kontrak/invoice, tanda tangan direktur (statis).
- Mekanisme perpanjangan (addendum) — tetap seperti sekarang.
- Sistem login selain Google.
