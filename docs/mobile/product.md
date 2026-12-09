# Product implementation plan — Urban Office Customer Android

Versi: 0.1 · Tanggal: 30 Oktober 2026

Acuan: [PRD versi 0.4](../../PRD.md). Dokumen ini merupakan handoff implementasi, bukan bukti aplikasi atau API telah dibuat. Scope dokumen saat ini: perencanaan dua repository baru dan integrasi dengan sistem web existing.

## 1. Status aktual dan cara membaca

| Deliverable | Status | Bukti / batas |
| --- | --- | --- |
| Audit awal source customer Laravel | done | Inventaris PRD C01–C18; bukan audit production atau schema live |
| PRD customer Android | done | PRD 0.4 mencatat kebutuhan dan keputusan tertunda; bukan seluruh keputusan deployment sudah final |
| Rencana implementasi ini | done | Dokumen tersedia; tidak menandakan backlog implementasi selesai |
| Repository Flutter dan Express | planned | Belum dibuat pada pekerjaan ini |
| Implementasi mobile, API, worker dan CI | planned | Belum ada bukti build/test runtime baru |
| Audit production, UAT dan rilis | planned | Memerlukan baseline dan environment yang sesuai |

Status tugas yang diperbolehkan: `planned`, `in-progress`, `blocked`, `done`. Semua langkah M01–M30 di bawah berstatus `planned`. Dependency yang belum dikerjakan tidak otomatis berarti blocked; blocked dipakai saat pekerjaan aktif tidak dapat dilanjutkan karena hambatan konkret dan dicatat kebutuhannya.

Untuk menandai done, tautkan commit kedua repository yang relevan, kontrak API, tes dan review security/QA. Jangan menandai selesai berdasarkan kode yang baru di-generate, mock UI, checklist kosong atau scanner saja.

Urutan baca agent: `AGENTS.md` repository tujuan jika tersedia → PRD yang dipin versinya → product ini → ADR → OpenAPI dan ownership matrix → source/tes terkait. Jika instruksi atau bukti tidak konsisten, catat gap dan selesaikan pada batas pekerjaan terkait sebelum mengubah aturan bisnis.

## 2. Keputusan tetap dan batas kerja

1. Android Flutter hanya role customer. Admin, finance, mitra, notaris dan superadmin tetap web Laravel.
2. Express TypeScript menjalankan seluruh use case backend customer secara mandiri: auth, pricing, booking, payment, invoice, kontrak/PDF, benefit, file, pesan, legalitas customer, F&B, affiliate customer, push dan scheduler terkait.
3. Tidak ada `infrastructure/laravel/`, proxy API Laravel, pemanggilan PHP/Artisan, atau fallback runtime customer ke Laravel. Adapter legacy hanya memetakan data/file/status.
4. MySQL existing menjadi sumber data bisnis bersama. Tidak membuat master, akun atau histori duplikat untuk mobile.
5. Keputusan operasional petugas web dikirim melalui event durable/outbox; efek domain customer diproses Express sekali. Handler Laravel yang tumpang tindih harus dialihkan sebelum aktivasi fitur.
6. Flutter dan Express dibuat dalam repository terpisah; source Laravel saat ini merupakan referensi dan target perubahan interoperabilitas yang direncanakan terpisah.
7. Login: email/password, Continue with Google dan Continue with Yahoo. Yahoo merupakan implementasi baru; bukan memakai kolom `google_id` atau meminta izin membaca email.
8. Fitur Calls dan riwayat panggilan tidak masuk backlog, screen, API atau brief desain mobile.
9. Kontrak Virtual Office dan Private Office sama-sama masuk scope, dengan aturan khusus masing-masing. Jangan menerapkan batas durasi atau alokasi unit PO ke VO.
10. Desain disediakan user. Susunan screen dalam dokumen ini bersifat mapping kebutuhan, bukan pengganti desain final. Online-first dan bahasa Indonesia merupakan asumsi sampai ada keputusan berbeda.

Perubahan implementasi aplikasi, database, konfigurasi provider dan deployment belum dilakukan oleh pembuatan dokumen ini.

## 3. Peta repository dan dokumen kanonikal

Nama repository berikut merupakan usulan, bukan lokasi yang sudah tersedia:

| Repository / lokasi | Tanggung jawab | Dokumen wajib saat bootstrap |
| --- | --- | --- |
| `urbanoffice-customer-mobile` | Flutter, state UI, adapter platform dan consumer API | Root `AGENTS.md`, `product.md`, `docs/PRD.md`, `docs/decisions/`, kontrak OpenAPI versi terkunci |
| `urbanoffice-customer-api` | Express, domain customer, MySQL repository, provider dan worker | Root `AGENTS.md`, `product.md`, `docs/PRD.md`, `docs/openapi.yaml`, `docs/data-ownership.md`, `docs/events.md`, ADR |
| Laravel existing | Web petugas, master, keputusan operasional dan kompatibilitas data | Rencana integrasi web yang menyebut handler/event/cutover per kapabilitas |

OpenAPI kanonikal berada di API repository. Flutter mengonsumsi artefak kontrak versi tertentu; jangan mengedit salinannya secara independen. Kedua `product.md` baru mencatat tugas milik repository masing-masing dan referensi dependency lintas repo, bukan mengklaim status repo lain tanpa bukti.

Saat handoff ke repo baru, salin PRD dan product dengan metadata versi/source revision serta path dokumen setempat. Link `../../PRD.md` pada dokumen ini hanya berlaku di repo Laravel; wajib diperbarui ketika dipindahkan. Pin source Laravel ke commit/tag dan manifest patch karena working tree audit awal memiliki perubahan lokal.

## 4. Batas layer dan aturan anti-spaghetti

### Flutter

```text
lib/
  main.dart
  app/                 # bootstrap, router, DI, theme
  core/                # network, config, errors, secure storage, platform adapters
  shared/widgets/      # UI lintas fitur tanpa aturan bisnis
  features/<feature>/
    presentation/      # screens, widgets, controllers, state
    domain/            # entities, repository contracts, use_cases bila perlu
    data/              # dto, mappers, data_sources, repository implementations
```

Screen menyusun komponen dan meneruskan aksi; controller/view model mengelola state dan pemanggilan domain. Domain tidak mengimpor Flutter, HTTP atau SDK vendor. Data mengimplementasikan kontrak domain. `app/di` memasang implementasi. Tidak ada pemanggilan HTTP langsung dari widget, hitungan harga final di UI, atau import internal antarfitur.

### Express

```text
src/
  app.ts               # middleware dan routes
  server.ts            # startup/listen/shutdown
  bootstrap/           # composition root
  config/
  shared/              # errors, middleware, observability
  infrastructure/      # database, storage, payments, documents, messaging
  modules/<module>/
    index.ts           # public module interface
    presentation/      # routes, schema, controller, presenter
    application/       # use cases, transaction orchestration, event handlers
    domain/            # entities, invariants, repository/port contracts
    infrastructure/    # MySQL repositories dan mapper
  workers/             # worker entry points
```

Controller tidak memuat SQL/aturan bisnis. Domain/application tidak memakai Express Request/Response atau SDK provider. Lintas modul melalui public interface/port. Repository memuat query parameterized; identifier/sort dinamis harus allowlist. Hindari service tunggal untuk seluruh customer dan global mutable state.

### Ukuran dan pemisahan file

- Target file implementasi manual maksimal 250 baris; di atas 300 wajib split atau pengecualian beralasan yang direview dan tercatat. CI size gate memeriksa daftar pengecualian.
- Target fungsi sekitar 40 baris; lebih dari 60 memicu review pemisahan tanggung jawab.
- Pisahkan section form, card, filter, list, dialog dan ringkasan ke widget dengan parameter/callback bertipe bila memiliki tanggung jawab jelas. File induk hanya mengomposisi.
- Komponen khusus fitur tetap lokal. Pindahkan ke shared hanya ketika kontrak lintas fitur jelas; jangan sekadar memindahkan seluruh screen ke satu widget raksasa.
- Generated code/lockfile/fixture besar/dokumen dikecualikan dari ukuran; kode manual tidak boleh disamarkan sebagai generated.
- Jangan menggunakan `part`, utility generik, wrapper tanpa manfaat atau banyak flag boolean untuk menghindari desain modul yang benar.

## 5. Registry modul, file utama dan tanggung jawab

Semua path di bagian ini berada pada repository baru, belum dibuat. Jangan membuat seluruh file kosong sekaligus; buat ketika use case dikerjakan. Sesuaikan nama tanpa menghilangkan batas tanggung jawab.

### 5.1 Registry frontend

Prefix `features/` pada tabel berarti `lib/features/`. Tiap fitur memakai layer bagian 4 dan pola PRD bagian 8.

| Fitur | Screen/komponen/state utama yang direncanakan | Kontrak domain |
| --- | --- | --- |
| `auth` | login, register, reset; provider buttons; auth controller/state | AuthRepository, customer session, provider handoff |
| `profile` | profile/edit, photo picker, form state | ProfileRepository; field update allowlist |
| `catalog` | city/location/service/room detail; filter, photo gallery | CatalogRepository; availability dan feature capabilities |
| `booking` | booking form, date/participant/company sections, quote summary, history/detail, modification form | BookingRepository; server quote, allowed actions, modification |
| `payments` | payment launch/status/recovery; payment controller | PaymentRepository; payment session/status, tanpa client settlement |
| `invoices` | list/search/detail/PDF action | InvoiceRepository; pagination, private artifact access |
| `contracts` | list/detail, VO renewal, PO lease/termin, document preview/sign | ContractRepository; VO/PO capability dan document version |
| `rewards` | promo/voucher, bonus balance/history/eligibility | RewardRepository; redemption server-side |
| `messages` | conversation list/thread, composer/attachment, read state | MessageRepository; transaksi dan ownership |
| `documents` | VO document checklist, upload/replace/status | DocumentRepository; purpose dan verification state |
| `letters` | inbox/search/filter/detail/read/download | LetterRepository; recipient access |
| `legal_services` | catalog/order form/my requests/progress/input-output documents | LegalServiceRepository; customer request ownership |
| `cafe` | branch menu, cart, delivery option, order summary | CafeRepository; menu/booking eligibility |
| `affiliate` | join/bank, dashboard/referral/commission/proof | AffiliateRepository; customer-owned profile |
| `notifications` | inbox/unread, notification navigation, device lifecycle | NotificationRepository; account-bound installation |

`lib/core/platform/` memiliki adapter kamera, lokasi, file, push dan pembayaran. SDK platform tidak tersebar di screen. Cache/token/draft dibersihkan saat logout/pergantian akun. App router memvalidasi deep link sebelum navigasi.

### 5.2 Registry backend

Prefix `modules/` berarti `src/modules/`. Untuk setiap use case: schema/controller pada presentation, orkestrasi pada application, invariant/port pada domain, SQL pada infrastructure.

| Modul | Contoh application file | Batas tanggung jawab |
| --- | --- | --- |
| `auth` | `login.use-case.ts`, `refresh-session.use-case.ts`, `verify-provider.use-case.ts`, `reset-password.use-case.ts` | Credential compatibility, provider subject, session/revocation, reset tunggal |
| `profile` | `update-profile.use-case.ts` | Update field customer, email verification, foto |
| `catalog` | `list-locations.use-case.ts`, `check-availability.use-case.ts` | Master aktif, pemetaan schema legacy, invalidasi cache |
| `booking` | `quote-booking.use-case.ts`, `create-booking.use-case.ts`, `modify-booking.use-case.ts` | Harga server, availability, order/idempotency dan modification intent |
| `payments` | `create-payment-session.use-case.ts`, `process-payment-event.handler.ts`, `reconcile-payment.use-case.ts` | Provider verification, nominal, state, settlement orchestration; bukan controller webhook besar |
| `invoices` | `issue-invoice.use-case.ts`, `render-invoice.use-case.ts` | Nomor stabil, satu invoice kanonikal, artifact lifecycle |
| `contracts` | `renew-vo.use-case.ts`, `create-po-lease.use-case.ts`, `activate-lease.handler.ts`, `sign-document.use-case.ts` | VO/PO invariant terpisah, chain, unit lock, termin, snapshot/version |
| `rewards` | `validate-promo.use-case.ts`, `claim-voucher.use-case.ts`, `finalize-bonus.handler.ts` | Kuota, eligibility, saldo/claim atomic; tidak bergantung observer PHP |
| `messages` | `send-message.use-case.ts`, `mark-conversation-read.use-case.ts` | Percakapan/participant dan attachment references |
| `documents` | `upload-document.use-case.ts`, `replace-document.use-case.ts` | Purpose, ownership, staged upload, metadata dan akses privat |
| `letters` | `list-letters.use-case.ts`, `mark-letter-read.use-case.ts` | Penerima surat dan artifact access |
| `legal_services` | `create-legal-order.use-case.ts`, `replace-input-document.use-case.ts` | Harga/promo/order, progress read, input/output permission |
| `cafe` | `create-cafe-order.use-case.ts` | Menu server, quantity, cabang aktif dan room delivery |
| `affiliate` | `register-affiliate.use-case.ts`, `update-bank.use-case.ts`, `record-commission.handler.ts` | Referral/komisi/rekening; keputusan payout petugas di luar endpoint customer |
| `notifications` | `register-device.use-case.ts`, `deliver-notification.handler.ts` | Device account binding, inbox, deduplication dan delivery retry |

`infrastructure/database/` menyediakan pool dan transaction context; gunakan transaksi yang sama pada perubahan bisnis dan outbox. `infrastructure/documents/` menyediakan renderer; `infrastructure/payments/` adapter provider; `infrastructure/messaging/` outbox transport dan provider delivery. Worker memanggil handler application, tidak membuat aturan bisnis paralel.

## 6. Aturan shared MySQL dan interoperabilitas web

Sebelum direct write, `docs/data-ownership.md` harus memuat tabel, kolom/operasi, owner writer, reader, invariant, lock order, sumber event dan handler lama yang akan dihentikan. Audit schema aktual dan history; jangan menebak dari nama model saja.

| Data/proses | Owner yang direncanakan | Interoperabilitas wajib |
| --- | --- | --- |
| Master cabang/ruang/harga/menu/promo approval | Laravel web; Express baca | Filter status/cabang dan invalidasi cache |
| Credential customer/session/reset | Express untuk alur customer | Hash existing kompatibel; reset web customer diselaraskan; role petugas tidak dimutasi |
| Order/payment/invoice customer | Express | Semua jalur web/mobile/manual yang dialihkan memiliki writer lifecycle tunggal |
| Kontrak/addendum/termin/bonus/komisi transaksi | Express domain handlers | Observer/listener Laravel tidak melakukan efek yang sama untuk scope ini |
| Keputusan approval/verifikasi/payout petugas | Laravel web untuk keputusan | Event atomik mengantarkan intent yang sah ke Express untuk efek domain customer |
| File/artefak | Express untuk alur customer; shared storage terkontrol | Path legacy dipetakan, ownership setiap akses, tidak memakai endpoint PHP |
| Inbox/push/scheduler customer | Express | Event web dan mobile dideduplikasi; scheduler lama yang overlap dialihkan |

Event operasional harus memiliki ID unik, tipe/versi, actor/role yang diverifikasi, aggregate ID, timestamp, correlation ID dan payload minimum. Jangan mempercayai event approval yang dapat ditulis client customer. Akses publisher/DB dan allowlist event dibatasi.

Keputusan petugas dan outbox disimpan atomik di Laravel; hasil worker Express dan deduplication state disimpan atomik pada transaksi domain. Status UI membedakan requested/processing/succeeded/failed. Event berulang tidak menggandakan efek, event lama tidak membatalkan status sah, event salah/gagal masuk reconciliation dengan alasan. Payload event final dirancang pada M04; istilah status ini belum merupakan enum schema.

Migration shared schema hanya satu pipeline. Pertahankan history existing dahulu; otoritas migration bukan ketergantungan runtime Laravel. Tidak menjalankan auto-sync/migrate saat API start, mengubah migration applied, menerapkan enum/unique sebelum audit data, atau memakai production sebagai test database.

## 7. Backlog implementasi berurutan

Semua status awal `planned`. Satu langkah dapat memuat beberapa PR kecil; tiap PR/perubahan fungsi tetap memiliki review. Kolom dependency adalah exit gate sebelum langkah dapat dinyatakan selesai, bukan larangan melakukan investigasi mandiri lebih awal.

| ID | Dependency | Pekerjaan / repository | Deliverable dan acceptance utama |
| --- | --- | --- | --- |
| M01 | — | Baseline source/deployment dan role matrix; docs | Commit/tag + manifest patch, daftar fitur customer aktif/gated, bukti schema read-only dan mapping PRD C01–C18 |
| M02 | M01 | Audit data/side effect dan ownership | Field/type/FK/cast/index/timezone, lifecycle observer/listener/scheduler, konflik legacy serta writer matrix tersedia |
| M03 | M01 | Mapping desain dan ADR fondasi; dua repo | Peta screen/state desain user, state management tunggal, runtime/dependency supported, Android minimum; unresolved gap dicatat |
| M04 | M02 | OpenAPI/event contract dan cutover design; API + web integration docs | Endpoint PRD 11, DTO/error/pagination/ID/uang/waktu, event approval/outbox, payment writer, reset authority, order pending dan rollback dipetakan |
| M05 | M03,M04 | Bootstrap dua repository | Struktur PRD 8–10, AGENTS/product/ADR lokal, config tervalidasi, mock provider dan environment test terisolasi; tanpa mengubah DB kerja |
| M06 | M05 | CI dan review gates; dua repo | Format/analyze/type/lint/test/boundary/size, secret scan/static analysis/dependency audit tersedia; pengecualian beralasan |
| M07 | M02,M04,M05 | Infrastruktur DB, transaction/idempotency/outbox, logs; API | Transaction context, payload-hash key, retry bounded, dedup/reconciliation dan log redaction diuji MySQL |
| M08 | M04,M07 | Auth email/password/session/reset; API + mobile | Akun existing dapat login, non-customer ditolak, OTP/refresh/revocation dan logout antar akun diuji |
| M09 | M08 | Google dan Yahoo; API + mobile | Provider identity, linking aman, state/nonce, backend secret dan handoff sekali pakai; cancellation/replay diuji dengan konfigurasi staging |
| M10 | M08 | Profil dan kamera/file adapter; dua repo | Field allowlist, email reverify, foto ≤2 MB, permission denial/picker/preview dan cache cleanup |
| M11 | M02,M07 | Katalog dan GPS; dua repo | Master aktif/room availability, filter manual, koordinat tervalidasi atau gate jarak; GPS ditolak tidak memblokir katalog |
| M12 | M07,M08,M11 | Pricing, promo/voucher dan quote; dua repo | Total authoritative, deposit/fee/promo/cafe breakdown, expiry/requote dan kuota concurrency diuji |
| M13 | M12 | Booking order customer; dua repo | Input per layanan, server eligibility, durable order dan idempotency; double tap dan availability race lulus |
| M14 | M04,M07,M13 | Payment session/webhook/reconciliation; API + mobile | Provider signature/order/nominal, app killed/return, timeout unknown, duplicate/late event; tidak ada settlement dari client |
| M15 | M02,M07,M14 | Invoice/bonus/promo/komisi settlement; API + mobile | Side-effect inventory diport lengkap, nomor/invoice stabil, saldo dan komisi tidak ganda; order nol mengikuti hak sah |
| M16 | M13,M14,M15 | Histori/modifikasi booking; dua repo | Extend/reschedule/participants/addon, parent-child, paid-once, cancel pending child tanpa membatalkan induk |
| M17 | M02,M07,M15 | Storage privat, dokumen dan renderer mandiri; API | Shared storage/key legacy, staged upload/replacement, download ownership dan renderer PDF tanpa Laravel |
| M18 | M04,M15,M17 | Kontrak/addendum Virtual Office; dua repo | F05-A/B: 12–60 bulan, parent/date/tier/promo, deposit renewal nol, pending reuse, signature/version, final PDF readiness |
| M19 | M04,M15,M17 | Private Office lease; dua repo | F05-A/C: flag/permission, settlement lock unit, conflict finance, termin, renewal deposit nol, transfer hanya bila eligible |
| M20 | M08,M15 | UI bonus/voucher dan histori manfaat; mobile + API queries | Balance/expiry/eligibility dan histori lengkap; bukan penjumlahan halaman aktif |
| M21 | M08,M17 | Pesan, lampiran dan dokumen VO; dua repo | Thread transaksi, send retry, read, document purpose/status/replace; tidak ada customer verify |
| M22 | M08,M17 | Surat masuk; dua repo | Recipient check untuk list/detail/read/download, filter/search dan file missing |
| M23 | M12,M14,M17 | Legalitas customer; dua repo | Catalog/order/payment/progress, input vs output, file maks 10 MB sesuai purpose; operasional notaris tetap web |
| M24 | M11,M14,M16 | Kafe/F&B; dua repo | Branch/menu aktif, cart, dine-in/room delivery, booking ownership/cabang, nominal server dan invoice |
| M25 | M08,M15,M17 | Affiliate customer/referral; dua repo | Join/bank/link/komisi/proof; atribusi web-app dikunci; tidak ada payout endpoint customer |
| M26 | M04,M07,M08 | Native push/inbox dan pengingat; dua repo + event web | Device binding, event durable, dedup/backoff, foreground/background/killed/deep link dan permission denied |
| M27 | M04,M07 dan kapabilitas domain terkait | Implementasi interoperabilitas dan cutover writer; web + API | Outbox petugas atomik, observer/scheduler lama dialihkan per scope, web customer menulis via Express; pending lama dan event replay diuji |
| M28 | M06,M09–M27 | E2E, security/regresi dan load staging | Ownership lintas akun, concurrency MySQL, provider sandbox, desain user, native permission dan target PRD 14 tervalidasi |
| M29 | M28 | UAT dan rehearsal rollback | Customer dan petugas web memakai data sama; Express tetap berjalan tanpa HTTP/PHP Laravel untuk use case customer; failure/reconciliation terpantau |
| M30 | M29 | Persiapan rilis dan staged rollout | Artefak build/version, secrets/config review, backup/recovery/migration checklist, monitoring dan release gate lengkap; deployment mengikuti otorisasi rilis yang berlaku |

M26 dimulai pada fondasi perangkat/event sejak M05–M08; exit-nya mencakup seluruh trigger fitur. M27 dikerjakan bersama tiap kapabilitas, bukan menunggu semua fitur selesai. Tidak mengaktifkan M14–M25 pada traffic nyata sebelum bagian cutover M27 yang relevan lulus. Jadwal reminder belum disepakati tidak diaktifkan berdasarkan tebakan.

## 8. Matriks keterlacakan PRD

| Kebutuhan | Langkah utama | Bukti penerimaan |
| --- | --- | --- |
| C01–C03 / F01: email, Google, Yahoo, reset, profil | M08–M10 | Existing account, provider linking, OTP/session, profile/camera dan cross-account tests |
| C04–C05 / F02–F03: katalog, booking | M11–M14 | Active catalog, quote server, concurrency dan idempotent checkout |
| C06,C11 / F06: promo/voucher/bonus | M12,M15,M20 | Kuota/saldo atomic, eligibility dan histori |
| C07 / F03: payment/invoice | M14–M15,M17 | Signature/amount/order, replay, PDF/ownership dan provider recovery |
| C08 / F04: histori/modifikasi | M16 | Parent-child integrity dan settlement-once |
| C09 / F05-B: Virtual Office | M18 | VO duration/date/renewal chain/signature/final PDF tests |
| C10 / F05-C: Private Office | M19 | Unit-lock/paid conflict/termin/deposit/permission tests |
| C12 / F07: pesan/dokumen | M17,M21 | Ownership, retry, input validation dan private file access |
| C13 / F07: surat | M22 | Recipient/read/download tests |
| C14 / F08: legalitas | M23 | Order/payment/progress dan input/output document tests |
| C15 / F09: kafe | M24 | Menu/cabang, room delivery ownership dan nominal tests |
| C16 / F10: affiliate | M25 | Referral attribution, bank/proof ownership, duplicate commission tests |
| C17–C18 / native: push, kamera, GPS, upload | M10,M11,M17,M26 | Permission denied, account switch, background/killed, retry/oversize |
| Struktur clean dan security/QA tiap perubahan | M05–M06 dan setiap langkah | Boundary/size gates, laporan review dan re-review fix |
| Mandiri Express + MySQL bersama | M02,M04,M07,M27–M29 | Single writer, operational event contract dan Laravel-runtime-unavailable test |

## 9. Prosedur kerja wajib agent per langkah

1. Baca acuan dan status terakhir. Tentukan Mxx, PRD C/F, dependency, file/fungsi yang disentuh dan kriteria penerimaan. Periksa existing code sebelum membuat duplikasi.
2. Tulis rencana perubahan singkat: kontrak yang berubah, ownership, transaction boundary, efek samping, file induk/komponen dan tes risiko. Keputusan desain rutin diselesaikan dari bukti/ADR; jangan mengulang permintaan izin yang sudah diberikan.
3. Jika kontrak API/event/schema berubah, perbarui kontraknya terlebih dahulu dan identifikasi consumer. Jangan membangun Flutter melawan payload imajiner atau mengubah MySQL sepihak.
4. Implementasikan potongan yang lengkap dan reviewable. Screen/controller induk tetap ringkas. Jangan mengaktifkan jalur produksi sebelum dependency dan cutover siap.
5. Lakukan review security/QA pada semua fungsi baru/diubah beserta jalur pemanggil. Jalankan pemeriksaan otomatis dan tes sesuai risiko.
6. Jika ada bug, lakukan prosedur bagian 10 sebelum patch. Jika bukti kurang, tanyakan informasi spesifik yang tidak dapat ditemukan dari source/log aman; jangan menebak akar masalah.
7. Perbaiki temuan kritis/sedang, ulangi tes dan review area fix. Catat temuan rendah dengan owner/target serta area yang belum diuji.
8. Simpan laporan checkpoint, hasil perintah dan referensi commit/kontrak. Update status hanya ketika bukti cukup. Kerjakan independent work yang tidak terhalang bila satu dependency blocked.

### Template checkpoint

```markdown
Langkah: Mxx — [nama]
Status: planned / in-progress / blocked / done
PRD: [Cxx / Fxx / bagian]
Repository dan revision: [identitas aktual; jangan isi hash perkiraan]
Dependency: [Mxx dan bukti]
Kontrak: [OpenAPI/event/schema version]
File/fungsi: [path aktual + tanggung jawab]
Perubahan: [perilaku sebelum/sesudah]
Verifikasi: [perintah, hasil, tes relevan dan area yang belum diuji]
Review: [link docs/reviews/...]
Blocker/keputusan: [bukti, informasi yang dibutuhkan; kosong jika tidak ada]
Tindak lanjut: [temuan rendah, owner, target dan langkah berikut]
```

## 10. Security dan QA sebelum setiap checkpoint selesai

Agent bertindak sebagai security engineer dan QA engineer terhadap diff aktual, bukan hanya ringkasan implementasi. Tiap fungsi baru/diubah harus tercakup; boleh mengelompokkan fungsi terkait dalam satu changeset. Review ulang setiap fix. Aturan ini berlaku pada Flutter, Express, worker, konfigurasi, schema/event contract dan perubahan interoperabilitas web.

### Checklist audit

| Area | Pemeriksaan |
| --- | --- |
| Input | Tipe, length/range/enum, nested object, body/file limit, unknown field dan mass assignment; backend validation wajib |
| Secrets | Server keys/token/credential tidak ada di source, Flutter assets, response, fixture atau log; bedakan public identifier dari secret |
| Injection | Parameterized SQL, allowlist identifier/sort/filter; telusuri command/path/template/URL injection bila relevan; NoSQL N/A kecuali digunakan |
| Authentication | Session/provider token signature/issuer/audience/expiry, OTP, state/nonce, refresh reuse, revocation dan throttling |
| Authorization | Role, ownership/nested object, cabang, field allowlist, private file dan worker event trust |
| Data sensitif | DTO allowlist, redaksi log/APM/error/push/deep link, cache/session clearing dan signed URL |
| Integritas | Nominal server, webhook verification, replay/order/idempotency, lock/concurrency, rollback dan single writer |
| QA | Happy path, input salah, akun lain, batas nilai, retry/timeout, permission denied dan dampak regresi |

Jika ada laporan bug: catat expected/actual dan reproduksi → baca trace/dataflow → uji hipotesis pada environment aman → jelaskan akar masalah dengan bukti → baru patch minimum → regression test/re-review. Fakta dan dugaan harus dipisahkan. Jika gejala/reproduksi/environment/log belum cukup, minta data teredaksi yang spesifik sebelum memberikan fix; jangan meminta secret atau menebak.

### Format laporan dan severity

Lokasi: `docs/reviews/step-Mxx-security-qa.md` pada repository terkait. Gunakan revisi/tanggal/checkpoint bila satu langkah memiliki beberapa PR; laporan versi lama tidak otomatis berlaku untuk diff baru.

```markdown
Review Langkah Mxx — [ringkasan]
Revision/cakupan: [file/fungsi, caller dan dependency yang diperiksa]

| Severity | Lokasi/file:baris | Deskripsi dan bukti | Rekomendasi fix |
| --- | --- | --- | --- |
| [Kritis/Sedang/Rendah] | [lokasi aktual] | [prasyarat, dampak, bukti tanpa secret] | [tindakan spesifik] |

Bug: [gejala/reproduksi jika ada]
Akar masalah: [bukti sebelum patch; bila belum diketahui, pertanyaan yang diperlukan]
Perbaikan: [patch atau referensi diff setelah penyebab dijelaskan]
Verifikasi: [tes/perintah + hasil, N/A, belum dijalankan dan batas kesimpulan]
Temuan rendah: [owner, target penyelesaian dan backlog]
Status: PASS / BLOCKED — FIX REQUIRED / BLOCKED — NEED INFORMATION
```

Urutan temuan kritis → sedang → rendah berdasarkan dampak dan kemungkinan eksploitasi. Account takeover, kebocoran lintas customer, injection exploitable, secret server terekspos dan manipulasi pembayaran termasuk kritis. Kelemahan nyata berdampak terbatas/berprasyarat masuk sedang; hardening kecil tanpa eksploitasi besar terbukti masuk rendah. Jangan menurunkan severity untuk meloloskan gate.

Kritis/sedang harus diperbaiki dan diverifikasi sebelum done/rilis. Rendah dilacak dengan owner/target. Jika tidak ada temuan, nyatakan “Tidak ditemukan temuan pada cakupan yang diperiksa”, tabel tetap tanpa baris temuan dan lampirkan pemeriksaan aktual. PASS bukan jaminan sistem bebas celah; pemeriksaan wajib yang belum dilakukan atau informasi bug yang kurang harus disebut dan status tidak boleh PASS jika menghalangi gate.

### Pemeriksaan otomatis saat bootstrap

Flutter: format, analyze, tes, import boundary, file size dan secret scan. Express: format/lint, TypeScript strict, unit/integration/contract test, circular/layer imports, size, secret scan dan static security analysis. Dependency audit saat manifest/lockfile berubah dan sebelum rilis. Scanner melengkapi review manual; tidak otomatis menemukan ownership atau race bug.

Command konkret ditetapkan M05–M06 berdasarkan tooling terpasang dan disimpan pada package scripts/CI serta AGENTS. Jangan mencatat perintah usulan sebagai hasil tes lulus. Validasi MySQL lock memakai instance terisolasi, bukan SQLite atau production. Provider payment memakai sandbox; email/push menggunakan mock atau akun test yang disetujui.

## 11. Keputusan dan blocker register

| ID | Hal yang belum dikunci | Aksi / waktu | Status |
| --- | --- | --- | --- |
| D01 | Commit/tag/patch baseline dan fitur production | Audit M01; local source bukan bukti deployment | open |
| D02 | Schema aktual dan data legacy tanpa owner | M02 read-only; rancangan linking tidak memakai email bebas | open |
| D03 | Desain mobile dan state/error per screen | Mapping M03 dengan desain user sebelum UI produksi terkait | open |
| D04 | State management, runtime/version dan minimum Android | ADR M03 berdasarkan kompatibilitas SDK; Riverpod masih usulan | open |
| D05 | Payment merchant/channel, pending lama dan webhook routing | M04/M14; Express sudah ditetapkan sebagai owner customer | open |
| D06 | Storage/legacy file, renderer PDF dan retensi | M04/M17; akses langsung Express, bukan API PHP | open |
| D07 | Yahoo developer app, callback, identity scope dan secret delivery | M09 staging; no mail access; secret manager | open |
| D08 | Koordinat cabang dan pemeliharaan master peta | M11; manual search tetap tersedia | open |
| D09 | FCM, trigger/pengingat dan preferensi | Fondasi M05/M26; jadwal belum disepakati tidak ditebak | open |
| D10 | Guest/referral app-web attribution dan self-referral existing | M04/M25; keputusan sebelum referral checkout aktif | open |
| D11 | PO flag dan customer permission transfer/legacy issuance | M01/M19; bukan semua route auth dapat diakses customer | open |
| D12 | Customer web, reset tunggal dan event keputusan petugas | M04/M27; web yang bertahan tidak membuat lifecycle writer kedua | open |
| D13 | Account closure/deletion dan retensi arsip bisnis | Sebelum rilis publik; tidak menghapus invoice/kontrak sepihak | open |
| D14 | Performance device/load profile dan target operasional | M28 berdasarkan PRD 14; bukan klaim benchmark existing | open |

`open` di register keputusan tidak berarti seluruh proyek blocked. Agent memajukan pekerjaan yang tidak bergantung keputusan tersebut; meminta informasi ketika keputusan mulai menghalangi langkah konkret.

## 12. Exit gate fitur dan rilis

Sebuah langkah selesai jika kontrak/implementasi consumer sesuai, acceptance PRD terpenuhi, struktur clean terjaga, tes risiko lulus, dan laporan review security/QA tersedia. Tidak ada temuan kritis/sedang yang belum diselesaikan. Bukti mencantumkan revision serta perintah/hasil aktual; checklist tanpa bukti tidak cukup.

Sebelum rilis, buktikan:

- Seluruh C01–C18 yang berlaku tertelusur ke implementasi/tes; fitur gated memiliki keputusan dan kondisi aktivasi, bukan hilang tanpa penjelasan.
- Android dapat menyelesaikan alur customer melalui Express ketika HTTP/PHP worker Laravel tidak tersedia, selama MySQL/storage/provider tersedia. Keputusan petugas yang belum dibuat tetap memerlukan web; itu bukan dependency pelaksanaan backend customer.
- Web membaca order/hasil Express dan keputusan petugas memicu efek domain tepat sekali secara idempotent; tidak ada observer/scheduler/settlement writer ganda.
- Pending order dan file/nomor/history legacy tetap dapat dipulihkan; konflik pembayaran tidak menghilangkan uang atau menghasilkan dua alokasi unit.
- Kamera/GPS/push ditolak, file gagal, app killed saat payment, token expired, logout/ganti akun dan deep link lintas akun tertangani.
- Build Android, environment, secret/config, CI, observability, queue failures, backup/recovery dan rollback telah diverifikasi pada staging yang sesuai.

Rollback memakai release Express kompatibel sebelumnya atau menghentikan mutasi fitur bermasalah sambil menyimpan antrean/reconciliation. Tidak fallback ke Laravel dan tidak menghapus pembayaran, dokumen sah atau dedup history. Tindakan production mengikuti otorisasi rilis yang berlaku; dokumen ini tidak menjalankan deployment.

## 13. Langkah pertama untuk agent implementasi

Mulai M01 dan M02: kunci baseline source, bedakan fitur deployed/gated, audit schema secara read-only, petakan side effect dan writer. Siapkan M03–M04 dari bukti yang diperoleh. Jangan langsung generate seluruh screen atau seluruh CRUD berdasarkan nama tabel.

Belum ada kode Flutter/Express atau CI yang dibuat dalam handoff ini. Root `product.md` Private Office tetap merupakan dokumen terpisah; instruksi dan status di sana tidak otomatis menjadi rencana customer Android.
