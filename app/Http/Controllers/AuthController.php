<?php

namespace App\Http\Controllers;

use App\Models\ServicePhoto;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    // Tampilkan halaman login
    public function showLogin()
    {
        if (session('user_logged_in')) {
            return redirect()->route('dashboard.home');
        }

        return view('layouts.auth.login');
    }

    // Proses login (pakai database) - MODIFIKASI INI
        public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => 'required|email',
            'password' => 'required|min:6',
        ]);
        
        if (Auth::attempt($credentials)) {
            $user = Auth::user();

            // Wajib verifikasi email terlebih dahulu sebelum bisa login (kecuali Google OAuth)
            if ($user && is_null($user->email_verified_at)) {
                $unverifiedEmail = $user->email;
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('home')
                    ->with('open_auth_modal', true)
                    ->with('unverified_email', $unverifiedEmail)
                    ->with('verification_required', 'Akun Anda belum diverifikasi. Silakan klik tautan verifikasi yang dikirim ke ' . $unverifiedEmail . ' terlebih dahulu sebelum login.')
                    ->with('error', 'Perlu verifikasi email terlebih dahulu sebelum bisa login.')
                    ->withErrors(['email' => 'Email Anda belum diverifikasi. Silakan cek kotak masuk email Anda terlebih dahulu sebelum login.'])
                    ->withInput($request->only('email'));
            }

            $request->session()->regenerate();

            // Tautkan transaksi manual terdahulu (user_id masih null) untuk akun yang email-nya sudah terverifikasi
            if ($user && $user->email_verified_at !== null && !empty($user->email)) {
                \App\Models\Transaction::withoutGlobalScopes()
                    ->whereNull('user_id')
                    ->whereRaw('LOWER(TRIM(email)) = ?', [strtolower(trim((string) $user->email))])
                    ->update(['user_id' => $user->id]);
            }

            // ✅ Super Admin langsung ke panel Super Admin
            if ($user->role === 'superadmin') {
                return redirect()->route('superadmin.dashboard')
                    ->with('success', 'Login berhasil! Selamat datang, Super Admin.');
            }

            // ✅ Rekanan Notaris diarahkan ke notarispanel jika sudah approved
            if ($user->role === 'notaris') {
                if ($user->notarisProfile && $user->notarisProfile->isApproved()) {
                    return redirect()->route('notarispanel.dashboard')
                        ->with('success', 'Login berhasil! Selamat datang di Portal Rekanan Notaris.');
                }
                return redirect()->route('dashboard.home')
                    ->with('warning', 'Akun Rekanan Notaris Anda sedang menunggu verifikasi/persetujuan Superadmin.');
            }

            // ❌ HAPUS REDIRECT LANGSUNG KE MITRA
            // if ($user->isMitra()) {
            //     return redirect()->route('mitrapanel.dashboard')
            //         ->with('success', 'Login berhasil! Selamat datang di Panel Mitra.');
            // }

            $safeRedirect = $this->resolveSafeRedirect($request->input('redirect_to'));
            if ($safeRedirect) {
                return redirect($safeRedirect)
                    ->with('success', 'Login berhasil!');
            }

            // ✅ SELALU REDIRECT KE CUSTOMER DASHBOARD DULU
            return redirect()->route('dashboard.home')
                ->with('success', 'Login berhasil!');
        }

        return back()->withErrors([
            'email' => 'Email atau password salah.',
        ])->onlyInput('email');
    }

    // Tampilkan halaman register
    public function showRegister()
    {
        return view('layouts.auth.register');
    }

    // Proses register (simpan user baru ke database)
    public function register(Request $request)
    {
        $request->validate([
            'name'          => 'required|string|max:255',
            'email'         => 'required|string|email|max:255|unique:users',
            'password'      => 'required|string|min:6|confirmed',
            'profile_photo' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        $profilePath = null;
        if ($request->hasFile('profile_photo')) {
            $profilePath = $request->file('profile_photo')->store('profile-photos', 'public');
        }

        $user = User::create([
            'name'          => $request->name,
            'email'         => strtolower(trim((string) $request->email)),
            'password'      => Hash::make($request->password),
            'profile_photo' => $profilePath,
            // mitra_id akan null by default (customer)
        ]);

        // Kirim email verifikasi (dari info@urbanoffice.id); user TIDAK otomatis login
        // dan wajib memverifikasi email terlebih dahulu sebelum bisa login.
        try {
            event(new \Illuminate\Auth\Events\Registered($user));
        } catch (\Throwable $e) {
            \Log::warning('Gagal mengirim email verifikasi registrasi: ' . $e->getMessage(), [
                'user_id' => $user->id,
            ]);
        }

        $safeRedirect = $this->resolveSafeRedirect($request->input('redirect_to'));

        $redirect = redirect()->route('home')
            ->with('open_auth_modal', true)
            ->with('unverified_email', $user->email)
            ->with('verification_required', 'Registrasi berhasil! Anda perlu verifikasi email terlebih dahulu sebelum bisa login. Silakan klik tautan verifikasi yang dikirim ke ' . $user->email . '.')
            ->with('warning', 'Registrasi berhasil! Perlu verifikasi email terlebih dahulu sebelum bisa login.');

        if ($safeRedirect) {
            $redirect->with('auth_redirect_to', $safeRedirect);
        }

        return $redirect;
    }

    /**
     * Kirim ulang email verifikasi untuk user yang belum bisa login karena belum verifikasi.
     */
    public function resendGuestVerification(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email|max:255',
        ]);

        $normalizedEmail = strtolower(trim((string) $validated['email']));
        $user = User::whereRaw('LOWER(TRIM(email)) = ?', [$normalizedEmail])->first();

        if ($user && is_null($user->email_verified_at)) {
            try {
                $user->sendEmailVerificationNotification();
            } catch (\Throwable $e) {
                \Log::warning('Gagal mengirim ulang email verifikasi guest: ' . $e->getMessage(), [
                    'user_id' => $user->id,
                ]);
            }
        }

        return redirect()->route('home')
            ->with('open_auth_modal', true)
            ->with('unverified_email', $normalizedEmail)
            ->with('verification_required', 'Jika email ' . $normalizedEmail . ' terdaftar dan belum diverifikasi, tautan verifikasi baru telah dikirim ke kotak masuk Anda.')
            ->with('success', 'Permintaan kirim ulang verifikasi email telah diproses.');
    }

    /**
     * Validasi URL redirect pasca-login/register agar aman dari Open Redirect.
     */
    private function resolveSafeRedirect(?string $redirectTo): ?string
    {
        if (! $redirectTo || ! is_string($redirectTo)) {
            return null;
        }

        $redirectTo = trim($redirectTo);
        if ($redirectTo === '' || preg_match('/[\r\n\\\\\x00-\x1f]/', $redirectTo) === 1) {
            return null;
        }
        if (str_starts_with($redirectTo, '/') && ! str_starts_with($redirectTo, '//')) {
            return $redirectTo;
        }

        if (! filter_var($redirectTo, FILTER_VALIDATE_URL)) {
            return null;
        }
        $scheme = strtolower((string) parse_url($redirectTo, PHP_URL_SCHEME));
        if (! in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        $requestHost = request()->getHost();
        $targetHost = parse_url($redirectTo, PHP_URL_HOST);

        if ($targetHost && (($appHost && strcasecmp($targetHost, $appHost) === 0) || ($requestHost && strcasecmp($targetHost, $requestHost) === 0))) {
            return $redirectTo;
        }

        return null;
    }

    // Proses logout (Customer, Admin, Finance, Mitra, Notaris, Superadmin -> ke Beranda publik '/')
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')
            ->with('success', 'Logout berhasil!');
    }

    // Halaman Beranda publik ('/') untuk guest; user yang sudah login diarahkan ke /dashboard/home
    public function publicHome()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard.home');
        }

        return $this->renderDashboardHome();
    }

    // Ambil user info dari session - OPTIONAL (bisa pakai auth() langsung)
    public static function getUser()
    {
        if (!Auth::check()) {
            return null;
        }

        $user = Auth::user();
        return [
            'id'         => $user->id,
            'email'      => $user->email,
            'name'       => $user->name,
            'is_mitra'   => $user->isMitra(),
            'is_notaris' => $user->isNotaris(),
            'login_time' => now()->toDateTimeString()
        ];
    }
    
     public function hide()
        {
            // Guest yang mengakses /dashboard/home diarahkan ke root '/' agar URL /dashboard/home
            // hanya tampil setelah user benar-benar login.
            if (!Auth::check()) {
                session()->reflash();
                return redirect()->route('home');
            }

            return $this->renderDashboardHome();
        }

     private function renderDashboardHome()
        {
            $userId = auth()->id();

            if ($userId) {
                $unreadTransactions = \App\Models\Transaction::where('user_id', $userId)
                    ->where('is_read', false)
                    ->count();
            } else {
                $unreadTransactions = 0;
            }

            // Ambil Banner berdasarkan kategori (Promo Type 1)
            $now = now();
            $activeBannersQuery = \App\Models\Promo::where('promo_type_id', 1)
                ->where('status', 'active')
                ->where('is_approved', true)
                ->where('start_date', '<=', $now->copy()->endOfDay())
                ->where('end_date', '>=', $now->copy()->startOfDay())
                ->orderBy('priority', 'asc')
                ->get();
                
            $heroBanners = $activeBannersQuery->where('promo_category_id', 1)->values();
            $sectionBanners = $activeBannersQuery->where('promo_category_id', 2)->values();
            $popupBanners = $activeBannersQuery->where('promo_category_id', 3)->values();
            
            $user = AuthController::getUser();
            $latestArticles = $this->getLatestWebsiteArticles(4);
            $workspaceShowcase = $this->getWorkspaceShowcaseItems();

            $activeCafeVouchers = collect();
            $publicCafeVoucherRules = collect();
            $voucherSvc = app(\App\Services\CafeVoucherService::class);
            $claimLoc = $voucherSvc->voucherClaimLocation();
            $cafePoolSummary = $voucherSvc->monthlyPoolSummary($claimLoc);

            if ($userId) {
                $activeCafeVouchers = $voucherSvc->eligibleVouchersForUser((int) $userId, [], null, $claimLoc);
            }

            if ($activeCafeVouchers->isEmpty() && \Illuminate\Support\Facades\Schema::hasTable('cafe_voucher_rules')) {
                $publicCafeVoucherRules = \App\Models\CafeVoucherRule::where('is_active', true)
                    ->orderByDesc('id')
                    ->take(6)
                    ->get();
            }

            return view('layouts.dashboard.home', compact(
                'user',
                'unreadTransactions',
                'heroBanners',
                'sectionBanners',
                'popupBanners',
                'latestArticles',
                'workspaceShowcase',
                'activeCafeVouchers',
                'publicCafeVoucherRules',
                'cafePoolSummary'
            ));
        }

    private function getWorkspaceShowcaseItems(): array
    {
        $targetRoomTypes = [
            'Virtual Office',
            'Meeting Room',
            'Event Space',
            'Private Office',
            'Coworking Space',
        ];

        $descriptions = [
            'Virtual Office'  => 'Alamat bisnis prestisius & legalitas perusahaan siap pakai.',
            'Meeting Room'    => 'Ruang rapat profesional siap pakai untuk presentasi dan diskusi tim.',
            'Event Space'     => 'Ruang acara fleksibel untuk seminar, workshop, dan gathering.',
            'Private Office'  => 'Ruang kantor privat eksklusif dengan fasilitas lengkap.',
            'Coworking Space' => 'Area kerja kolaboratif nyaman dengan internet berkecepatan tinggi.',
        ];

        $fallbackAssets = [
            'Virtual Office'  => asset('assets/thumbnail_new.jpg'),
            'Meeting Room'    => asset('assets/thumbnail-3.jpg'),
            'Event Space'     => asset('assets/thumbnail-5.jpg'),
            'Private Office'  => asset('assets/thumbnail-4.jpg'),
            'Coworking Space' => asset('assets/thumbnail-2.jpg'),
        ];

        try {
            $rows = DB::table('service_prices')
                ->join('locations', 'locations.id', '=', 'service_prices.location_id')
                ->join('citys', 'citys.id', '=', 'locations.city_id')
                ->join('room_types', 'room_types.id', '=', 'service_prices.room_type_id')
                ->leftJoin('location_room_type', function ($join) {
                    $join->on('location_room_type.location_id', '=', 'locations.id')
                        ->on('location_room_type.room_type_id', '=', 'room_types.id');
                })
                ->whereNull('service_prices.deleted_at')
                ->where(function ($q) {
                    $q->whereNull('service_prices.request_status')
                      ->orWhere('service_prices.request_status', 'active');
                })
                ->where('locations.is_active', true)
                ->whereIn('room_types.name', $targetRoomTypes)
                ->where(function ($q) {
                    $q->whereNull('location_room_type.is_active')
                      ->orWhere('location_room_type.is_active', true);
                })
                ->where('service_prices.base_price', '>', 0)
                ->groupBy(
                    'locations.id',
                    'locations.name',
                    'citys.id',
                    'citys.name',
                    'room_types.id',
                    'room_types.name'
                )
                ->selectRaw('locations.id as location_id, locations.name as location_name, citys.id as city_id, citys.name as city_name, room_types.id as room_type_id, room_types.name as room_type_name, MIN(service_prices.base_price) as min_price')
                ->get();

            if ($rows->isEmpty()) {
                return [];
            }

            $photos = ServicePhoto::whereIn('room_type_id', $rows->pluck('room_type_id')->unique()->all())
                ->orderByDesc('is_primary')
                ->orderByRaw('CASE WHEN room_id IS NULL THEN 0 ELSE 1 END ASC')
                ->orderBy('id')
                ->get(['id', 'location_id', 'room_type_id', 'room_id', 'file_path', 'file_url', 'is_primary']);

            $photosByBranchType = [];
            $photosByType = [];

            foreach ($photos as $photo) {
                $url = $this->resolveServicePhotoPath($photo);
                if ($url === null) {
                    continue;
                }
                $photosByBranchType[$photo->location_id][$photo->room_type_id][] = $url;
                $photosByType[$photo->room_type_id][] = $url;
            }

            $typeFallbackCycle = [];
            $branchBuckets = [];

            foreach ($rows as $row) {
                $locId = (int) $row->location_id;
                $cityId = (int) $row->city_id;
                $rtId = (int) $row->room_type_id;
                $rtName = (string) $row->room_type_name;

                if (!empty($photosByBranchType[$locId][$rtId])) {
                    $image = $photosByBranchType[$locId][$rtId][0];
                } elseif (!empty($photosByType[$rtId])) {
                    $idx = $typeFallbackCycle[$rtId] ?? 0;
                    $pool = $photosByType[$rtId];
                    $image = $pool[$idx % count($pool)];
                    $typeFallbackCycle[$rtId] = $idx + 1;
                } else {
                    $image = $fallbackAssets[$rtName] ?? asset('assets/thumbnail_new.jpg');
                }

                $minPrice = (int) round((float) $row->min_price);

                $branchBuckets[$locId][] = [
                    'city_id'        => $cityId,
                    'city_name'      => (string) $row->city_name,
                    'location_id'    => $locId,
                    'location_name'  => (string) $row->location_name,
                    'room_type'      => $rtName,
                    'title'          => (string) $row->location_name,
                    'description'    => $descriptions[$rtName] ?? 'Layanan ruang kerja fleksibel Urban Office.',
                    'starting_price' => 'Mulai Rp ' . number_format($minPrice, 0, ',', '.'),
                    'image'          => $image,
                    'fallback_image' => $fallbackAssets[$rtName] ?? asset('assets/thumbnail_new.jpg'),
                    'url'            => route('dashboard.booking', [
                        'city_id'     => $cityId,
                        'location_id' => $locId,
                        'room_type'   => $rtName,
                    ]),
                ];
            }

            // Acak urutan cabang dan layanan dalam tiap cabang, lalu gabung round-robin
            // agar semua cabang aktif tampil merata sejak slide pertama.
            $bucketList = array_values($branchBuckets);
            foreach ($bucketList as &$bucket) {
                shuffle($bucket);
            }
            unset($bucket);
            shuffle($bucketList);

            $interleaved = [];
            $maxDepth = max(array_map('count', $bucketList));
            for ($depth = 0; $depth < $maxDepth; $depth++) {
                foreach ($bucketList as $bucket) {
                    if (isset($bucket[$depth])) {
                        $interleaved[] = $bucket[$depth];
                    }
                }
            }

            return $interleaved;
        } catch (\Throwable $e) {
            Log::warning('Failed building workspace showcase items: ' . $e->getMessage());
            return [];
        }
    }

    private function resolveServicePhotoPath(ServicePhoto $photo): ?string
    {
        $source = null;
        if (!empty($photo->file_path)) {
            $source = Storage::disk('public')->url($photo->file_path);
        } elseif (!empty($photo->file_url)) {
            $source = $photo->file_url;
        }

        if (empty($source)) {
            return null;
        }

        $path = parse_url($source, PHP_URL_PATH);
        if (is_string($path) && str_starts_with($path, '/')) {
            $query = parse_url($source, PHP_URL_QUERY);
            return $query ? $path . '?' . $query : $path;
        }

        return $this->sanitizeHttpUrl((string) $source);
    }

    private function getLatestWebsiteArticles(int $limit = 4): array
    {
        $limit = max(1, $limit);
        $cacheKey = 'home_latest_articles_' . $limit;

        $cached = Cache::get($cacheKey);
        if (is_array($cached) && count($cached) > 0) {
            return array_slice($cached, 0, $limit);
        }

        $websiteUrl = rtrim((string) config('services.website.url', 'https://urbanoffice.co.id'), '/');

        try {
            $posts = DB::connection('website_db')
                ->table('posts')
                ->select(['id', 'title', 'slug', 'excerpt', 'content', 'featured_image', 'published_at', 'created_at'])
                ->where('status', 'published')
                ->whereNotNull('slug')
                ->where('slug', '!=', '')
                ->orderByRaw('COALESCE(published_at, created_at) DESC')
                ->orderByDesc('id')
                ->limit($limit)
                ->get();

            $articles = [];
            foreach ($posts as $post) {
                $slug = trim((string) ($post->slug ?? ''), '/');
                $title = trim((string) ($post->title ?? ''));
                if ($slug === '' || $title === '') {
                    continue;
                }

                $encodedSlug = implode('/', array_map('rawurlencode', explode('/', $slug)));
                $articleUrl = $this->sanitizeHttpUrl($websiteUrl . '/blog/' . $encodedSlug . '/');
                if ($articleUrl === null) {
                    continue;
                }

                $rawExcerpt = trim((string) ($post->excerpt ?? ''));
                $rawContent = trim((string) ($post->content ?? ''));
                $sourceDesc = $rawExcerpt !== '' ? $rawExcerpt : $rawContent;
                $cleanDesc = trim((string) preg_replace(
                    '/\s+/u',
                    ' ',
                    html_entity_decode(strip_tags($sourceDesc), ENT_QUOTES | ENT_HTML5, 'UTF-8')
                ));

                $featuredImage = trim((string) ($post->featured_image ?? ''));
                $imageUrl = null;
                if ($featuredImage !== '') {
                    $hasScheme = preg_match('/^[a-z][a-z0-9+.-]*:/i', $featuredImage) === 1;
                    $candidateImage = $hasScheme
                        ? $featuredImage
                        : $websiteUrl . '/' . ltrim($featuredImage, '/');
                    $imageUrl = $this->sanitizeHttpUrl($candidateImage);
                }

                $articles[] = [
                    'title' => $title,
                    'description' => Str::limit($cleanDesc, 120),
                    'image' => $imageUrl ?? asset('assets/SEO-URBAN-21-2.jpg'),
                    'url' => $articleUrl,
                ];
            }

            if (count($articles) > 0) {
                Cache::put($cacheKey, $articles, now()->addMinutes(5));
                return $articles;
            }
        } catch (\Throwable $e) {
            Log::warning('Failed loading latest website articles from website_db: ' . $e->getMessage());
        }

        return $this->defaultWebsiteArticles($limit);
    }

    private function sanitizeHttpUrl(string $url): ?string
    {
        $url = trim($url);
        if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        return in_array($scheme, ['http', 'https'], true) ? $url : null;
    }

    private function defaultWebsiteArticles(int $limit = 4): array
    {
        $defaults = [
            [
                'title' => 'Tren Investasi 2025',
                'description' => 'Investor global semakin memprioritaskan perusahaan yang berkomitmen pada praktik bisnis berkelanjutan.',
                'image' => asset('assets/SEO-URBAN-21-2.jpg'),
                'url' => 'https://urbanoffice.co.id/tren-investasi-2025-apa-yang-harus-diperhatikan-pebisnis/',
            ],
            [
                'title' => 'Cash Flow Sehat Kunci Utama Manajemen Keuangan',
                'description' => 'Untuk menjaga cash flow sehat, Anda harus selalu memantau angka ini secara rutin.',
                'image' => asset('assets/SEO-URBAN-20.jpg'),
                'url' => 'https://urbanoffice.co.id/cash-flow-sehat-kunci-utama-manajemen-keuangan/',
            ],
            [
                'title' => 'Perbandingan Sistem Kerja',
                'description' => 'Pelajari sistem kerja terbaru untuk membantu produktivitas pekerjaan Anda',
                'image' => asset('assets/SEO-URBAN-18.jpg'),
                'url' => 'https://urbanoffice.co.id/perbandingan-sistem-kerja-remote-vs-hybrid-vs-kantor/',
            ],
            [
                'title' => 'Tips Manajemen Keuangan',
                'description' => 'Kelola keuangan bisnis dengan lebih efektif dan efisien.',
                'image' => asset('assets/SEO-URBAN-16.jpg'),
                'url' => 'https://urbanoffice.co.id/sri-mulyani-mundur-dan-ihsg-anjlok-apa-dampaknya/',
            ],
        ];

        return array_slice($defaults, 0, max(1, $limit));
    }

}