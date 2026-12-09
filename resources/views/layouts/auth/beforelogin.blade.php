<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Before Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="icon" type="image/png" href="/assets/LOGO_URBAN_OFFICE.png?v=1">
</head>
<body class="min-h-screen min-h-[100dvh] bg-gradient-to-br from-orange-400 via-orange-500 to-orange-600 relative overflow-x-hidden">

<div x-data="{ isOpen: false }" :class="{ 'overflow-hidden': isOpen }" class="min-h-screen min-h-[100dvh] relative">

    <!-- Background -->
    <div class="absolute inset-0">
        <!-- Background image positioned on the right -->
        <div class="absolute right-0 top-0 w-full sm:w-4/5 md:w-2/3 lg:w-1/2 h-full overflow-hidden">
            <div class="absolute inset-0 w-full h-full">
                <img src="/assets/bg-tranparant.png"
                     alt="Professional Woman"
                     class="w-full h-full object-cover object-[75%_center] sm:object-bottom md:object-[center_bottom] lg:scale-105 opacity-15 sm:opacity-25 md:opacity-40 lg:opacity-50 transition-transform duration-300">
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="relative z-10 flex min-h-screen min-h-[95dvh] flex-col justify-between sm:justify-center px-5 py-6 sm:p-6 md:p-10 lg:p-16 overflow-y-auto">

        <!-- Grup Atas: Logo + Headline -->
        <div class="max-w-xl sm:max-w-2xl w-full">

            <!-- Logo -->
            <div class="bg-white rounded-xl sm:rounded-2xl overflow-hidden shadow-lg mb-6 sm:mb-8 inline-flex">
                <img src="/assets/urban office new logo.jpeg"
                     alt="Urban Office Logo"
                     class="h-10 sm:h-11 md:h-12 w-auto object-cover block">
            </div>

            <!-- Headline -->
            <h1 class="text-3xl sm:text-4xl md:text-5xl lg:text-6xl font-bold leading-tight text-white drop-shadow-lg">
                Bekerja Dari Mana Saja, Seperti Anda Berada Di Kantor
            </h1>
        </div>

        <!-- Grup Bawah: Google Button + Footer -->
        <div class="max-w-xl sm:max-w-2xl w-full sm:mt-8">

            <!-- Google Button - Official Logo Colors -->
            <a href="{{ url('auth/google') }}"
               class="group flex items-center justify-center gap-3 bg-white text-gray-800 font-semibold px-6 sm:px-8 py-3 sm:py-4 text-sm sm:text-base rounded-xl shadow-xl hover:shadow-2xl w-full max-w-md sm:max-w-lg border border-gray-200 hover:border-gray-300 transition-all duration-200">

                <!-- Google Logo Container -->
                <div class="relative w-5 h-5 sm:w-6 sm:h-6 shrink-0">
                    <svg class="w-5 h-5 sm:w-6 sm:h-6" viewBox="0 0 24 24">
                        <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                        <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                        <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                        <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                    </svg>
                </div>

                <span>Continue with Google</span>
            </a>

            <!-- Footer - Blade Basic -->
            <div class="mt-6 sm:mt-10 md:mt-12 text-xs sm:text-sm text-white/80 max-w-lg">
                <p>© {{ date('Y') }} WorkSpace. All rights reserved.</p>
                <div class="flex flex-wrap gap-x-3 gap-y-1 sm:gap-x-4 mt-2">
                    <button onclick="loadModal('privacy-policy')" class="hover:text-white underline cursor-pointer">
                        Privacy Policy
                    </button>
                    <button onclick="loadModal('terms-of-service')" class="hover:text-white underline cursor-pointer">
                        Terms of Service
                    </button>
                    <button onclick="loadModal('return-refund-policy')" class="hover:text-white underline cursor-pointer">
                        Return & Refund Policy
                    </button>
                    <button onclick="loadModal('delivery-policy')" class="hover:text-white underline cursor-pointer">
                        Delivery Policy
                    </button>
                </div>
            </div>

            <!-- Single Modal Container -->
            <div id="modalContainer" class="fixed inset-0 z-50 hidden [align-items:safe_center] justify-center p-4 bg-black/50 overflow-y-auto">
                <!-- Content akan diisi disini -->
            </div>
        </div>

    </div>

    <!-- Modal Google -->
    <div x-show="isOpen"
         x-cloak
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
         @click="isOpen = false">
        <div x-show="isOpen"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 transform scale-90"
             x-transition:enter-end="opacity-100 transform scale-100"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 transform scale-100"
             x-transition:leave-end="opacity-0 transform scale-90"
             class="bg-white rounded-xl shadow-2xl max-w-sm w-full relative"
             @click.stop>

            <!-- Header -->
            <div class="p-6 pb-4 border-b">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <svg class="w-6 h-6" viewBox="0 0 24 24">
                            <path fill="#4285f4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                            <path fill="#34a853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                            <path fill="#fbbc04" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                            <path fill="#ea4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                        </svg>
                        <h2 class="text-lg font-medium text-gray-900">Pilih akun</h2>
                    </div>
                    <button class="text-gray-400 hover:text-gray-600 p-1" @click="isOpen = false">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/>
                        </svg>
                    </button>
                </div>
                <p class="text-sm text-gray-600 mt-2">untuk melanjutkan ke WorkSpace</p>
            </div>

            <!-- Account List -->
            <div class="p-4">
                <!-- Account 1 -->
                <a href="#" class="flex items-center gap-3 p-3 rounded-lg hover:bg-gray-50 transition-colors duration-150 border border-transparent hover:border-gray-200">
                    <div class="w-10 h-10 rounded-full bg-blue-500 flex items-center justify-center text-white font-medium">
                        JD
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-medium text-gray-900 truncate">John Doe</p>
                        <p class="text-xs text-gray-500 truncate">john.doe@gmail.com</p>
                    </div>
                </a>

                <!-- Account 2 -->
                <a href="#" class="flex items-center gap-3 p-3 rounded-lg hover:bg-gray-50 transition-colors duration-150 border border-transparent hover:border-gray-200 mt-2">
                    <div class="w-10 h-10 rounded-full bg-green-500 flex items-center justify-center text-white font-medium">
                        AS
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-medium text-gray-900 truncate">Ahmad Setiawan</p>
                        <p class="text-xs text-gray-500 truncate">ahmad.setiawan@gmail.com</p>
                    </div>
                </a>

                <!-- Add Another Account -->
                <a href="#" class="flex items-center gap-3 p-3 rounded-lg hover:bg-gray-50 transition-colors duration-150 border border-transparent hover:border-gray-200 mt-4">
                    <div class="w-10 h-10 rounded-full border-2 border-gray-300 flex items-center justify-center">
                        <svg class="w-5 h-5 text-gray-400" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 3a1 1 0 011 1v5h5a1 1 0 110 2h-5v5a1 1 0 11-2 0v-5H4a1 1 0 110-2h5V4a1 1 0 011-1z" clip-rule="evenodd"/>
                        </svg>
                    </div>
                    <div class="flex-1">
                        <p class="text-sm font-medium text-gray-700">Gunakan akun lain</p>
                    </div>
                </a>
            </div>

            <!-- Footer -->
            <div class="px-6 py-4 border-t bg-gray-50 rounded-b-xl">
                <div class="flex justify-between text-xs text-gray-500">
                    <a href="#" class="hover:text-gray-700">Kebijakan Privasi</a>
                    <a href="#" class="hover:text-gray-700">Persyaratan Layanan</a>
                </div>
            </div>
        </div>
    </div>

</div>

<script>
// Modifikasi fetch URL
async function loadModal(modalType) {
    event.preventDefault();

    try {
        showLoading();

        const url = `/policy-modal/${modalType}?_=${Date.now()}`;
        console.log('📡 Fetching from:', url);

        const response = await fetch(url);

        console.log('Response status:', response.status);
        console.log('Response ok:', response.ok);

        if (!response.ok) {
            const errorText = await response.text();
            console.error('Response error text:', errorText.substring(0, 200));
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }

        const html = await response.text();
        console.log('✅ Success! Response length:', html.length);
        console.log('First 200 chars:', html.substring(0, 200));

        showModal(html);

    } catch (error) {
        console.error('❌ Error loading modal:', error);
        console.error('Error stack:', error.stack);

        showDebugModal(modalType, error);
    }
}

function showDebugModal(modalType, error) {
    const container = document.getElementById('modalContainer');

    container.innerHTML = `
        <div class="bg-white rounded-xl shadow-2xl max-w-3xl w-full">
            <div class="p-6 border-b bg-red-50">
                <h2 class="text-xl font-bold text-red-700">🛠️ Debug Information</h2>
                <p class="text-sm text-red-600">Modal: ${modalType}</p>
            </div>

            <div class="p-6">
                <div class="mb-6">
                    <h3 class="font-semibold text-gray-800 mb-2">❌ Error:</h3>
                    <div class="bg-gray-100 p-3 rounded font-mono text-sm">
                        ${error.message}
                    </div>
                </div>

                <div class="mb-6">
                    <h3 class="font-semibold text-gray-800 mb-2">🔗 Test These URLs Directly:</h3>
                    <div class="space-y-2">
                        <a href="/load-modal.php?type=${modalType}"
                           target="_blank"
                           class="block p-3 bg-blue-50 rounded border border-blue-200 hover:bg-blue-100">
                            <span class="font-medium text-blue-700">Test 1:</span>
                            <code class="text-sm ml-2">/load-modal.php?type=${modalType}</code>
                        </a>

                        <a href="/load-modal.php?type=${modalType}"
                           target="_blank"
                           class="block p-3 bg-yellow-50 rounded border border-yellow-200 hover:bg-yellow-100">
                            <span class="font-medium text-yellow-700">Test 2:</span>
                            <code class="text-sm ml-2">/load-modal.php?type=${modalType}</code>
                            <span class="text-xs text-yellow-600 ml-2">(without /myurbanoffice/)</span>
                        </a>
                    </div>
                </div>

                <div class="mb-6 p-4 bg-green-50 rounded-lg border border-green-200">
                    <h3 class="font-semibold text-green-800 mb-2">📁 Expected File Locations:</h3>
                    <ul class="space-y-2 text-sm">
                        <li class="flex items-start">
                            <span class="inline-block w-6 h-6 bg-green-100 text-green-600 rounded-full text-center mr-2">1</span>
                            <div>
                                <p class="font-medium">PHP File:</p>
                                <code class="text-xs block bg-white p-1 rounded mt-1">public/load-modal.php</code>
                            </div>
                        </li>
                        <li class="flex items-start">
                            <span class="inline-block w-6 h-6 bg-green-100 text-green-600 rounded-full text-center mr-2">2</span>
                            <div>
                                <p class="font-medium">Blade File:</p>
                                <code class="text-xs block bg-white p-1 rounded mt-1">resources/views/layouts/components/${modalType}.blade.php</code>
                            </div>
                        </li>
                    </ul>
                </div>

                <div class="p-4 bg-purple-50 rounded-lg border border-purple-200">
                    <h3 class="font-semibold text-purple-800 mb-2">⚡ Quick Fix:</h3>
                    <button onclick="testDirectLoad('${modalType}')"
                            class="px-4 py-2 bg-purple-500 text-white rounded hover:bg-purple-600">
                        Test Direct Load
                    </button>
                    <button onclick="useInlineFallback('${modalType}')"
                            class="ml-3 px-4 py-2 bg-orange-500 text-white rounded hover:bg-orange-600">
                        Use Inline Content
                    </button>
                </div>
            </div>

            <div class="p-6 border-t">
                <button onclick="closeModal()"
                        class="px-6 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600">
                    Close Debug
                </button>
            </div>
        </div>
    `;

    container.classList.remove('hidden');
    container.classList.add('flex');
    document.body.style.overflow = 'hidden';
}


function showLoading() {
    const container = document.getElementById('modalContainer');
    container.innerHTML = `
        <div class="bg-white rounded-xl p-8">
            <div class="flex flex-col items-center">
                <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-orange-500 mb-4"></div>
                <p class="text-gray-600">Loading...</p>
            </div>
        </div>
    `;
    container.classList.remove('hidden');
    container.classList.add('flex');
    document.body.style.overflow = 'hidden';
}

function showModal(html) {
    const container = document.getElementById('modalContainer');
    container.innerHTML = html;
    container.classList.remove('hidden');
    container.classList.add('flex');
    document.body.style.overflow = 'hidden';

    setTimeout(() => {
        const closeBtns = container.querySelectorAll('[onclick*="close"]');
        closeBtns.forEach(btn => {
            btn.onclick = closeModal;
        });
    }, 100);
}

function addCloseListeners() {
    const container = document.getElementById('modal-container');

    container.addEventListener('click', function(e) {
        if (e.target === container) {
            closeModal();
        }
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && !container.classList.contains('hidden')) {
            closeModal();
        }
    });
}

function closeModal() {
    const container = document.getElementById('modalContainer');
    container.classList.add('hidden');
    container.classList.remove('flex');
    document.body.style.overflow = 'auto';
}

document.getElementById('modalContainer').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});
</script>

<style>
    [x-cloak] { display: none !important; }
</style>

</body>
</html>
