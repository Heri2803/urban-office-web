# Implementation Plan (PRD): Bundling Pendirian Badan Usaha pada Invoice Manual Admin

## 1. Prinsip Minimalist Engineering (Ponytail Ladder)

1. **Anak Tangga 1 — YAGNI:**
   - **Tidak membuat tabel baru** (tidak perlu `invoice_items` atau `bundling_orders`).
   - Tidak membuat tipe layanan/kontrak baru yang menduplikasi alur VO/PO.
2. **Anak Tangga 2 — REUSE:**
   - Memakai ulang katalog `notaris_services` (kategori `bundling`, aktif), akun rekanan `notaris_profiles` (`status = 'approved'`), dan entitas `notaris_service_requests` (yang sudah memiliki `transaction_id`, `contract_id`, `notaris_profile_id`, `notaris_service_id`, `vo_component_price`, `agreed_price`, `notaris_fee`, `urban_fee`).
   - Memakai ulang kalkulator fee di [`App\Services\NotarisService::calculateFeeBreakdown()`](app/Services/NotarisService.php) agar pembagian `notaris_fee`, `official_fee_passthrough`, dan `urban_fee` 100% konsisten dengan alur `/legalitas`.
   - Memakai ulang alur kontrak VO ([`InvoiceController::storeManual`](app/Http/Controllers/Backend/Admin/InvoiceController.php#L360) + `CreateContractOnSettlement`) dan alur kontrak PO ([`PrivateOffice\LeaseService`](app/Services/PrivateOffice/LeaseService.php)) termasuk `custom_end_date` dan `po_lease_installments`.
   - Memakai ulang trait [`ScopesByLocation`](app/Http/Controllers/Concerns/ScopesByLocation.php) untuk isolasi multi-cabang.
3. **Anak Tangga 3 — NATIVE & FRAMEWORK:**
   - Migrasi minimal 3 kolom nullable pada tabel `transactions`, transaksi atomik `DB::transaction()`, validasi Laravel standar, dan reactivity Alpine.js bawaan di `modal-invoice-manual.blade.php` & `management-invoice.blade.php`.
4. **Anak Tangga 4 — MINIMAL VIABLE DIFF:**
   - Pemisahan data bundling tersentralisasi di 1 helper method/service kecil (`syncManualBundlingNotarisRequest` / `activateManualBundlingOnSettlement`) yang dipanggil bersama oleh jalur VO (`InvoiceController`) dan jalur PO (`LeaseService`).

---

## 2. Desain Skema Database & Data Flow

### 2.1. Migrasi Minimal pada Tabel `transactions`
Menambahkan 3 kolom ringan (nullable/default) pada tabel `transactions`:

| Kolom | Tipe | Default | Fungsi |
| :--- | :--- | :--- | :--- |
| `bundling_notaris_service_id` | `foreignId()->nullable()->constrained('notaris_services')->nullOnDelete()` | `null` | ID paket bundling dari katalog `notaris_services` (bila invoice memakai bundling). |
| `bundling_amount` | `decimal(15, 2)` | `0` | Nominal biaya pendirian badan usaha (editable) yang ditagihkan penuh pada transaksi ini (Termin 1 untuk PO bertermin; selalu `0` untuk Termin 2..N). |
| `bundling_use_notaris_partner` | `boolean` | `false` | Penanda apakah pengerjaan legalitas masuk ke Portal Rekanan Notaris (`true`) atau Internal / Non-Rekanan (`false`). |

**Relasi baru pada `App\Models\Transaction`:**
- `bundlingNotarisService(): BelongsTo(NotarisService::class, 'bundling_notaris_service_id')`
- `notarisServiceRequest(): HasOne(NotarisServiceRequest::class, 'transaction_id')`

### 2.2. Perhitungan Nominal & Aturan Termin

#### A. Virtual Office + Bundling
- Input form:
  - `gross_amount` (field UI "Total Sewa") = `$rentAmount` (editable, `>= 0`)
  - `bundling_amount` (field UI "Biaya Bundling Pendirian") = `$bundlingAmount` (editable, `> 0` saat bundling aktif)
  - `deposit` = `$depositAmount` (editable, `>= 0`)
- Nilai tersimpan di `transactions`:
  - `transactions.gross_amount = $rentAmount + $bundlingAmount + $depositAmount`
  - `transactions.bundling_amount = $bundlingAmount`
  - `transactions.deposit = $depositAmount`
  - Status dipaksa `pending` (wajib approval Finance).

#### B. Private Office (Bulanan / Tahunan, Kontrak Awal) + Bundling
- Guard ketat:
  - Bundling **hanya diperbolehkan** untuk kontrak awal (`!$parent` / `!is_renewal`) dengan format `monthly` atau `yearly`.
  - Jika `is_renewal = true` (Addendum Renewal / Transfer) atau format `hourly`/`daily`/`weekly`, bundling ditolak dengan `422` (dan di UI otomatis disembunyikan & di-reset).
- Perhitungan di [`LeaseService::create()`](app/Services/PrivateOffice/LeaseService.php#L204-L299) & [`LeaseService::schedule()`](app/Services/PrivateOffice/LeaseService.php#L525-L573):
  - `$rent = (int) $input['rent_amount']` *(murni harga sewa PO)*
  - `$deposit = (int) ($input['deposit'] ?? 0)`
  - `$bundlingAmount = (int) ($input['bundling_amount'] ?? 0)` *(0 jika tidak bundling)*
  - `$total = $rent - $discount + $deposit + $bundlingAmount`
  - Di `schedule()`:
    - `$upfrontFixed = $deposit + $bundlingAmount`
    - `$rentTotal = max(0, $total - $upfrontFixed)` *(tepat sama dengan `$rent - $discount`)*
    - `$base = intdiv($rentTotal, $count)`
    - **Termin 1 (`$i === 0`):** `$base + $upfrontFixed + ($count === 1 ? $rentTotal % $count : 0)`
      → Mencakup **Sewa Termin 1 + Deposit (100%) + Biaya Bundling (100%)**!
    - **Termin 2 .. N-1:** `$base` *(murni cicilan sewa PO)*
    - **Termin N (`$count > 1`):** `$base + ($rentTotal % $count)` *(murni cicilan sewa PO + sisa pembulatan)*
    - Guard invarians: `abort_unless($schedule[0]['amount'] >= ($deposit + $bundlingAmount), 422, ...)` dan `array_sum(schedule) === $total`.
  - Di `po_snapshot`:
    - `rent_amount` tetap `$rent` (nilai sewa di kontrak PO tidak tercampur biaya notaris!).
    - Tambahkan kunci opsional `bundling`: `['enabled' => true, 'notaris_service_id' => ..., 'service_name' => ..., 'amount' => $bundlingAmount, 'use_notaris_partner' => ..., 'notaris_profile_id' => ...]`.
  - Di `transactions` (Termin 1):
    - `gross_amount = $schedule[0]['amount']`
    - `deposit = min($deposit, $schedule[0]['amount'])`
    - `bundling_notaris_service_id`, `bundling_amount = $bundlingAmount`, `bundling_use_notaris_partner`.
  - Di `LeaseService::installment()` (pembuatan transaksi **Termin 2..N** via `$source->replicate()`):
    - Wajib me-reset: `'bundling_amount' => 0`, `'bundling_notaris_service_id' => null`, `'bundling_use_notaris_partner' => false` (sama seperti `'deposit' => 0` untuk `$item->position > 1`) agar Termin 2..N **tidak pernah** menagih ulang biaya bundling!

### 2.3. Siklus Status (*State Machine*) Integrasi Rekanan Notaris

```mermaid
stateDiagram-v2
    [*] --> PendingInvoice : Admin buat Invoice Manual Bundling
    PendingInvoice --> NonPartnerSettled : Finance Approve (Non-Rekanan)
    PendingInvoice --> PartnerOrderPending : Pilihan "Rekanan Notaris" (buat NotarisServiceRequest unpaid / pending_payment)
    PartnerOrderPending --> PartnerInProgress : Finance Approve (Akun Notaris sudah dipilih) -> paid + in_progress + link contract_id
    PartnerOrderPending --> PartnerWaitingAssign : Finance Approve (Akun Notaris belum dipilih) -> paid + waiting_assignment + link contract_id
```

1. **Saat `storeManual` / `LeaseService::create` (jika `bundling_use_notaris_partner = true`):**
   - Validasi `bundling_notaris_service_id` (wajib ada, `is_active = true`, `category = 'bundling'`).
   - Validasi `bundling_notaris_profile_id` (`nullable|exists:notaris_profiles,id`; jika diisi, wajib `status === 'approved'`).
   - Hitung fee breakdown melalui `NotarisService::calculateFeeBreakdown($notarisService, $notarisProfile, ['vo_price' => $rentAmount, 'custom_agreed_price' => $bundlingAmount])` (menghasilkan `agreed_price`, `official_fee_passthrough`, `net_service_price`, `notaris_fee_percentage`, `notaris_fee`, `urban_fee`).
   - Buat 1 record `NotarisServiceRequest` tertaut ke `transaction_id` (dan `contract_id` draft bila sudah ada):
     - `request_number`: `NOT-MAN-YYYYMMDD-XXXX` (unik)
     - `payment_status`: `NotarisConstants::PAYMENT_UNPAID`
     - `payment_type`: `'manual'`
     - `status`: `NotarisConstants::STATUS_PENDING_PAYMENT`
     - `notaris_profile_id`: `$notarisProfile?->id`
     - `total_package_price`: `$rentAmount + $bundlingAmount`
     - `vo_component_price`: `$rentAmount`
     - `agreed_price`: `$bundlingAmount`
     - `applicant_name`: `$transaction->nama_lengkap`
     - `company_name`: `$transaction->company_name`
     - `location_id`: `$transaction->location_id`
     - `user_id`: `$transaction->user_id`
2. **Saat Finance `approveSettlement` (VO di `InvoiceController::approveSettlement` & PO di `LeaseService::settle`):**
   - Panggil helper idempoten `NotarisService::activateManualBundlingForTransaction(Transaction $transaction, ?Contract $contract, int $actorId)`:
     - Cari `NotarisServiceRequest::where('transaction_id', $transaction->id)->first()`.
     - Jika ada dan belum `paid`:
       - Set `payment_status = 'paid'`, `paid_at = now()`, `contract_id = $contract?->id ?? $req->contract_id`.
       - Jika `$req->notaris_profile_id` sudah terisi → set `status = 'in_progress'`, `assigned_at = now()`, `assigned_by = $actorId`.
       - Jika `$req->notaris_profile_id` kosong → set `status = 'waiting_assignment'`.
     - Guard idempotensi: jika sudah `paid`, tidak dijalankan ulang dan **tidak memanggil `createVirtualOfficeBookingForBundling()`** (karena transaksi & kontrak VO/PO sudah dibuat oleh jalur Invoice Manual itu sendiri — mencegah kontrak ganda!).

### 2.4. Pembaruan PDF Invoice (`resources/views/layouts/invoices/pdf.blade.php`)
- Pada `InvoiceController::downloadPdf()` & `InvoicePdfService`, eager load `transaction.bundlingNotarisService`.
- Perhitungan di `pdf.blade.php`:
  - `$bundlingAmount = (float) ($transaction->bundling_amount ?? 0);`
  - `$sewaAmount = max(0, $transaction->gross_amount - ($showDeposit ? ($transaction->deposit ?? 0) : 0) - ($transaction->lunch_total ?? 0) - $bundlingAmount);`
- Tampilan tabel rincian:
  - Header layanan menampilkan `+ Bundling {Nama Paket}` bila `$bundlingAmount > 0`.
  - Baris baru tepat di bawah `Total Biaya Sewa`:
    `Biaya Bundling ({Nama Paket Legalitas})` → `Rp. {bundlingAmount}` *(bila transaksi PO Termin 1 dengan >1 termin, tambahkan subteks kecil `"Dibayar penuh di awal (Termin 1)"`)*.
  - `Subtotal` = `$sewaAmount + $bundlingAmount + ($transaction->lunch_total ?? 0)` (dan `Grand Total` = `Subtotal + Deposit - Diskon` → selalu 100% klop dengan `gross_amount`).

### 2.5. UI Modal Invoice Manual (`modal-invoice-manual.blade.php` & `management-invoice.blade.php`)
- Controller `InvoiceController::index()` mengirimkan 2 dataset ringan ke view:
  - `$bundlingNotarisServices`: `NotarisService::active()->byCategory(NotarisConstants::CATEGORY_BUNDLING)->get(['id', 'code', 'name', 'base_price', 'official_fee', 'notaris_fee', 'service_price_id'])` (plus estimasi `default_bundling_price` = selisih komponen legalitas).
  - `$approvedNotarisProfiles`: `NotarisProfile::where('status', NotarisConstants::PROFILE_APPROVED)->orderBy('nama_lengkap')->get(['id', 'nama_lengkap', 'office_name', 'wilayah_kerja', 'fee_share'])`.
- Di `modal-invoice-manual.blade.php`:
  - Blok **Bundling Pendirian Badan Usaha** tampil saat `canUseBundling` (`manualForm.room_type === 'Virtual Office' || (manualForm.room_type === 'Private Office' && ['monthly', 'yearly'].includes(manualForm.paket) && !isPoRenewal)`).
  - Checkbox toggle `manualForm.enable_bundling`.
  - Saat aktif:
    1. Dropdown **Paket Bundling Pendirian** (`manualForm.bundling_notaris_service_id`). Memilih paket otomatis mengisi `manualForm.bundling_amount` (tetap bisa diedit bebas).
    2. Input **Biaya Bundling Pendirian (Rp)** (`manualForm.bundling_amount`, `type="number" min="1"`).
    3. Radio pilihan **Masuk ke Rekanan Notaris?**:
       - `false` → **Tidak (Internal / Non-Rekanan Notaris)**
       - `true` → **Ya, melalui Rekanan Notaris** → memunculkan dropdown **Pilih Akun Rekanan Notaris** (`manualForm.bundling_notaris_profile_id`) menampilkan `nama_lengkap — wilayah_kerja (Fee X%)` + opsi *"Belum ditentukan (Assign nanti di Finance Notaris)"*.
    4. **Badge Informasi Pembayaran Bundling** (amber/blue callout menonjol):
       - Menjelaskan tegas bahwa **cicilan termin hanya menghitung harga sewa Private Office**, sedangkan **Biaya Bundling Pendirian Badan Usaha (dan Deposit) dibayarkan penuh 100% di awal (Termin 1)**.
  - Kotak **Total Preview** & **Rincian Pembayaran Per Termin**:
    - Menampilkan baris `Total Sewa`, `Biaya Bundling Pendirian` (saat aktif), `Deposit`, dan `Grand Total`.
    - Pada preview **Termin 1**: menampilkan rincian `Sewa Termin 1 + Deposit + Biaya Bundling (100% di awal)` + badge kecil `Bundling dibayar penuh di Termin 1`.
    - Pada preview **Termin 2 s/d N**: menampilkan murni `Cicilan Sewa PO` (tanpa biaya bundling).
  - Validasi `isDepositExceeded`: deposit dibandingkan terhadap `Total Sewa` (bukan tercampur bundling).

### 2.6. Matriks Keamanan & Edge Cases
- **Multi-Branch Isolation (`ScopesByLocation`):** Admin cabang hanya boleh membuat invoice manual bundling di `location_id` miliknya; percobaan menembak `location_id` cabang lain mengembalikan **`403 Forbidden`**.
- **Anti Self-Approval Admin:** Baik VO maupun PO Bundling tetap dipaksa status `pending` saat dibuat; hanya role `finance` yang dapat mengeksekusi `approveSettlement`.
- **Akun Notaris Non-Approved:** Jika payload mengirim `bundling_notaris_profile_id` dengan status `pending`/`rejected`/`suspended`, backend menolak dengan **`422`**.
- **Pencegahan Kontrak VO Ganda:** Karena `NotarisServiceRequest` dari Invoice Manual sudah memiliki `transaction_id` & `contract_id` sendiri, `activateManualBundlingForTransaction()` menandai `paid` tanpa memanggil `createVirtualOfficeBookingForBundling()`, dan `SyncBundlingContractsCommand` juga tidak akan membuat kontrak ganda karena `contract_id` sudah terisi.
- **Customer Tanpa Akun (`user_id = null`) pada VO Bundling:** `NotarisServiceRequest.user_id` harus dicek apakah nullable di migrasi `2026_09_20_000001_create_notaris_tables.php`! *(Task 1 akan memverifikasi dan menautkan `user_id` via lookup email / auto-create atau membuat kolom `user_id` nullable bila diperlukan agar tidak memicu constraint error).*

---

## 3. Task Decomposition (File & Test Pinning)

| Task | Deskripsi | File Target | Validasi / Test |
| :--- | :--- | :--- | :--- |
| **Task 1** | Buat migrasi minimal (3 kolom bundling pada `transactions` + cek nullability `notaris_service_requests.user_id`) dan tambahkan fillable/cast/relasi pada `Transaction`. | **Create:** `database/migrations/2026_11_19_170000_add_bundling_fields_to_transactions_table.php`<br>**Edit:** `app/Models/Transaction.php` | `php artisan migrate` berjalan bersih & reversible (`migrate:rollback`). |
| **Task 2** | Tambahkan helper domain di `NotarisService` (`createManualBundlingRequest()` & `activateManualBundlingForTransaction()`) yang memakai ulang `calculateFeeBreakdown()` & bersifat idempoten. | **Edit:** `app/Services/NotarisService.php` | Unit/Feature test: fee breakdown terhitung akurat, status awal `unpaid`/`pending_payment`, setelah aktivasi menjadi `paid` + `in_progress` (jika notaris dipilih) atau `waiting_assignment` (jika belum dipilih), idempoten jika dipanggil 2x. |
| **Task 3** | Integrasikan bundling pada jalur **VO** (`InvoiceController::index`, `storeManual`, `approveSettlement`, `downloadPdf`) & jalur **PO** (`PrivateOfficeLeaseController::store`, `LeaseService::create`, `schedule`, `installment`, `settle`). | **Edit:** `app/Http/Controllers/Backend/Admin/InvoiceController.php`<br>**Edit:** `app/Http/Controllers/PrivateOfficeLeaseController.php`<br>**Edit:** `app/Services/PrivateOffice/LeaseService.php`<br>**Edit:** `app/Services/InvoicePdfService.php` | Feature test: VO + Bundling (Rekanan & Non-Rekanan); PO Tahunan Termin 4x + Bundling (Termin 1 = Sewa/4 + Deposit + Bundling 100%, Termin 2–4 = Sewa/4 saja, `bundling_amount = 0`); PO Renewal + Bundling ditolak `422`; Admin cabang lain ditolak `403`. |
| **Task 4** | Perbarui UI Modal Invoice Manual (`modal-invoice-manual.blade.php` & `management-invoice.blade.php`) dan template PDF Invoice (`layouts/invoices/pdf.blade.php`). | **Edit:** `resources/views/layouts/admin/components/modal-invoice-manual.blade.php`<br>**Edit:** `resources/views/layouts/admin/management-invoice.blade.php`<br>**Edit:** `resources/views/layouts/invoices/pdf.blade.php` | `php artisan view:cache` lulus; HTML PDF invoice memuat baris `Biaya Bundling` terpisah & `Total Biaya Sewa` murni tanpa tumpang tindih; Badge Informasi Termin tampil jelas. |
| **Task 5** | Tulis & jalankan Feature Test menyeluruh + update `AGENTS.md` Section 5. | **Create:** `tests/Feature/ManualInvoiceBundlingTest.php`<br>**Edit:** `AGENTS.md` | `php artisan test tests/Feature/ManualInvoiceBundlingTest.php --fail-on-warning --fail-on-risky` lulus 100%. |
