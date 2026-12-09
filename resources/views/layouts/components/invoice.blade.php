@php
    use Carbon\Carbon;
    $date = Carbon::now()->format('d/m/Y'); // sama dengan "en-GB" format dd/mm/yyyy
@endphp

<div class="w-full bg-white shadow-sm sm:shadow-md rounded-xl sm:rounded-2xl px-3 sm:px-6 md:px-8 py-2.5 sm:py-3 flex flex-row items-center justify-between">
    <!-- Left Side (Title + Divider + Date) -->
    <div class="flex items-center space-x-2.5 sm:space-x-3">
        <h1 class="text-xs sm:text-base md:text-lg font-semibold text-gray-800 tracking-wide">
            Invoice
        </h1>
        <span class="w-[2px] h-3.5 sm:h-5 bg-orange-500"></span>
        <span class="text-[11px] sm:text-sm md:text-base text-gray-500">{{ $date }}</span>
    </div>
</div>
