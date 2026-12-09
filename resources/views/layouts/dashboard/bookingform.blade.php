@extends('layouts.app')

@section('content')
<div class="flex min-h-screen bg-gradient-to-br from-gray-50 to-gray-100">

    {{-- Naikkan konten di desktop untuk membatalkan ruang kosong ~50px dari navbar-back
         (tombol Kembali/Beranda) yang di desktop tersembunyi di belakang sidebar.
         Pakai CSS murni (bukan class Tailwind baru) karena app memakai build statis. --}}
    <style>
        @media (min-width: 768px) {
            .booking-desktop-shift { margin-top: 0; }
        }

        /* Standarisasi semua field form (input, select, textarea) agar seragam & proporsional */
        select.form-select,
        select,
        input[type="text"],
        input[type="email"],
        input[type="tel"],
        input[type="date"],
        input[type="time"],
        input[type="number"],
        textarea {
            font-size: 0.875rem !important; /* 14px */
            line-height: 1.25rem !important;
            padding-top: 0.625rem !important; /* 10px */
            padding-bottom: 0.625rem !important;
            padding-left: 0.75rem !important;
            padding-right: 0.75rem !important;
            border-width: 1.5px !important;
            border-radius: 0.625rem !important;
        }

        select.form-select, select {
            padding-right: 2.25rem !important;
        }

        select.form-select option, select option {
            font-size: 0.875rem !important; /* 14px */
            line-height: 1.25rem !important;
            padding: 0.5rem 0.75rem !important;
            color: #1f2937 !important;
            font-weight: 400 !important;
            background-color: #ffffff !important;
        }

        @media (max-width: 640px) {
            select.form-select,
            select,
            input[type="text"],
            input[type="email"],
            input[type="tel"],
            input[type="date"],
            input[type="time"],
            input[type="number"],
            textarea {
                font-size: 0.8125rem !important; /* 13px */
                padding-top: 0.5rem !important; /* 8px */
                padding-bottom: 0.5rem !important;
                padding-left: 0.625rem !important;
                padding-right: 0.625rem !important;
            }

            select.form-select, select {
                padding-right: 2rem !important;
            }

            select.form-select option, select option {
                font-size: 0.8125rem !important; /* 13px */
                padding: 0.375rem 0.5rem !important;
            }
        }

        /* Layout responsif Nama, Telepon, Email & Dropdown Badan Usaha (tahan bundle CSS statis) */
        .booking-contact-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.625rem;
        }
        .booking-email-col,
        .booking-company-col {
            grid-column: span 2 / span 2;
        }
        @media (min-width: 640px) {
            .booking-contact-grid {
                gap: 1rem;
            }
        }
        @media (min-width: 768px) {
            .booking-contact-grid.booking-contact-grid--auth {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
            .booking-email-col,
            .booking-company-col {
                grid-column: span 1 / span 1;
            }
        }
        select.booking-entity-select {
            width: auto !important;
            min-width: 5.5rem !important;
            max-width: 52% !important;
            padding-left: 0.65rem !important;
            padding-right: 1.75rem !important;
            border-width: 0 !important;
            border-right-width: 1.5px !important;
            border-radius: 0 !important;
            background-position: right 0.45rem center !important;
        }
        .booking-service-section {
            margin-top: 0.625rem !important;
        }
    </style>

    {{-- Content --}}
    <div class="booking-desktop-shift flex-1 w-full min-w-0 ml-0 md:ml-60 lg:ml-64 xl:ml-64 p-4 md:p-6 pb-28 md:pb-6 mb-12">

        {{-- User Status --}}
        <div class="mb-6 transition-all duration-700 ease-out opacity-100 translate-y-0">
            @include('layouts.components.userstatus', [
                'name' => Auth::user()->name ?? 'Pengunjung',
                'status' => Auth::check() ? 'Customer' : 'Guest'
            ])
        </div>

        {{-- Main Content Container --}}
        <div class="flex flex-col lg:flex-row gap-6">
            
            {{-- Room Card (Mobile: Urutan Pertama) --}}
            <div class="w-full lg:w-1/3 order-1 lg:order-1 mb-6 lg:mb-0">
                @include('layouts.components.roomcard')
            </div>

            {{-- Booking Form Section (Mobile: Urutan Kedua) --}}
            <div class="w-full lg:w-2/3 order-2 lg:order-2" x-data="enhancedBookingForm()" @open-google-modal.window="showGoogleAuthModal = true">

                {{-- Modal Login / Register Just-In-Time sebelum Snap Payment --}}
                <div x-show="showGoogleAuthModal" x-cloak style="z-index: 10010;" class="fixed inset-0 overflow-y-auto bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
                    <div @click.away="showGoogleAuthModal = false"
                         x-show="showGoogleAuthModal"
                         x-transition:enter="ease-out duration-300"
                         x-transition:enter-start="opacity-0 scale-95"
                         x-transition:enter-end="opacity-100 scale-100"
                         class="bg-white rounded-3xl max-w-md w-full p-6 sm:p-8 shadow-2xl text-center relative border border-gray-100">

                        <button type="button" @click="showGoogleAuthModal = false" class="absolute top-4 right-4 text-gray-400 hover:text-gray-600 w-8 h-8 rounded-full flex items-center justify-center hover:bg-gray-100 transition text-xl leading-none">
                            &times;
                        </button>

                        @include('layouts.components.auth-modal-tabs', ['isCheckout' => true])
                    </div>
                </div>

                {{-- Alert Tagihan Termin Pending (Mobile: di antara card image dan form; Desktop: di atas form) --}}
                @if(!empty($pendingPoInstallment))
                <div class="mb-4 bg-orange-50 border border-orange-200 rounded-xl p-3 sm:p-3.5 shadow-sm transition-all duration-200">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="w-8 h-8 rounded-lg bg-orange-500 text-white flex items-center justify-center shrink-0 shadow-sm">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </span>
                            <div class="min-w-0 text-xs sm:text-sm">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="font-bold text-gray-800">
                                        Termin {{ $pendingPoInstallment['position'] }}/{{ $pendingPoInstallment['total_position'] }}
                                        @if(!empty($pendingPoInstallment['unit_label']))
                                            <span class="text-gray-500 font-medium">({{ $pendingPoInstallment['unit_label'] }})</span>
                                        @endif:
                                    </span>
                                    <span class="font-extrabold text-orange-600">
                                        Rp {{ number_format($pendingPoInstallment['amount'], 0, ',', '.') }},-
                                    </span>
                                    @if(!empty($pendingPoInstallment['due_date']))
                                        <span class="text-gray-500 text-[11px] sm:text-xs">
                                            &bull; Tempo: {{ $pendingPoInstallment['due_date'] }}
                                        </span>
                                    @endif
                                </div>
                                <p class="text-[11px] text-gray-500 hidden sm:block truncate mt-0.5">
                                    Selesaikan pembayaran termin untuk menjaga kelancaran hak sewa ruangan Anda.
                                </p>
                            </div>
                        </div>
                        <a href="{{ route('customer.contracts.index', ['service' => 'po', 'open_termin' => $pendingPoInstallment['contract_id']]) }}" 
                           class="inline-flex items-center justify-center gap-1.5 px-3.5 py-1.5 sm:py-2 bg-orange-500 hover:bg-orange-600 text-white text-xs font-bold rounded-lg shadow-sm hover:shadow transition shrink-0 self-stretch sm:self-auto text-center">
                            <span>Bayar Sekarang</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                        </a>
                    </div>
                </div>
                @endif

                <div class="bg-white shadow-lg hover:shadow-xl rounded-xl p-4 md:p-6">
                    
                    {{-- Header --}}
                    <div class="mb-6">
                        <h2 class="text-xl md:text-2xl font-bold text-gray-800 mb-2">Form Booking</h2>
                        <p class="text-gray-600">Isi form di bawah untuk melakukan pemesanan ruang kerja</p>
                    </div>

                    {{-- Form --}}
                    <div class="space-y-6">
                        
                        {{-- Step 1: Kota & Detail Location --}}
                        <div class="grid grid-cols-2 gap-2.5 sm:gap-4">
                            <div>
                                <label class="block text-xs sm:text-sm font-semibold text-gray-800 mb-1.5 sm:mb-2">
                                    Pilih Kota <span class="text-red-500">*</span>
                                </label>
                                <select x-model="city" @change="onCityChange()" 
                                    class="form-select border-2 border-gray-300 focus:border-orange-500 focus:ring focus:ring-orange-200 rounded-lg p-2.5 sm:p-3 w-full text-xs sm:text-sm text-gray-800 font-medium transition-all duration-200 hover:border-gray-400 bg-white">
                                    <option value="">-- Pilih Kota --</option>
                                    <template x-for="c in cities" :key="c.id">
                                        <option :value="c.id" x-text="c.name"></option>
                                    </template>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs sm:text-sm font-semibold text-gray-800 mb-1.5 sm:mb-2">
                                    Detail Lokasi <span class="text-red-500">*</span>
                                </label>
                                <select x-model="location" @change="onLocationChange()"
                                    :disabled="!city"
                                    class="form-select border-2 border-gray-300 focus:border-orange-500 focus:ring focus:ring-orange-200 rounded-lg p-2.5 sm:p-3 w-full text-xs sm:text-sm text-gray-800 font-medium transition-all duration-200 hover:border-gray-400 bg-white disabled:bg-gray-100 disabled:cursor-not-allowed">
                                    <option value="">-- Pilih Lokasi --</option>
                                    <template x-for="loc in locations" :key="loc.id">
                                        <option :value="loc.id" x-text="loc.name"></option>
                                    </template>
                                </select>
                                <p x-show="!city" class="text-xs text-gray-500 mt-1">Pilih kota terlebih dahulu</p>
                            </div>
                        </div>

                        {{-- Step 2: Tabs Pilih Jenis Ruang (terkunci sampai Kota & Detail Lokasi dipilih) --}}
                        <div class="booking-service-section">
                            <label class="block text-xs sm:text-sm font-semibold text-gray-800 mb-2">
                                Pilih Jenis Layanan <span class="text-red-500">*</span>
                            </label>
                            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2 md:gap-3">
                                <template x-for="roomType in roomTypes" :key="roomType">
                                    <button type="button"
                                            @click="location && !isServiceUnavailable(roomType) && selectRoomType(roomType)"
                                            :disabled="!location || isServiceUnavailable(roomType)"
                                            class="relative px-3 md:px-4 py-3 rounded-lg font-semibold text-sm md:text-base transition-all duration-300 flex flex-col items-center justify-center text-center"
                                            :class="[
                                                (!location || isServiceUnavailable(roomType))
                                                    ? 'bg-gray-100 text-gray-400 opacity-60 cursor-not-allowed border border-dashed border-gray-300'
                                                    : (selectedRoomType === roomType 
                                                        ? 'bg-orange-500 hover:bg-orange-600 text-white shadow-lg transform hover:scale-105' 
                                                        : 'bg-gray-100 hover:bg-gray-200 text-gray-800 hover:shadow-md transform hover:scale-105')
                                            ]"
                                            :title="!location ? 'Pilih kota dan detail lokasi terlebih dahulu' : (isServiceUnavailable(roomType) ? getServiceUnavailableReason(roomType) : '')">
                                        <span x-text="roomType" :class="{'line-through': location && isServiceUnavailable(roomType)}"></span>
                                        <template x-if="location && isServiceUnavailable(roomType)">
                                            <span class="inline-block mt-1 text-xs font-medium text-red-600 bg-red-50 px-1.5 py-0.5 rounded border border-red-200 leading-tight" 
                                                  x-text="getServiceUnavailableReason(roomType) || 'Tidak Tersedia'"></span>
                                        </template>
                                    </button>
                                </template>
                            </div>
                            <p x-show="!location" class="text-xs text-gray-500 mt-2">Pilih kota dan detail lokasi terlebih dahulu</p>
                        </div>
                        
                        <div class="grid grid-cols-2 gap-2.5 sm:gap-4">
                            {{-- Tanggal Booking --}}
                            <div x-show="needsBookingDate()">
                                <label class="block text-xs sm:text-sm font-semibold text-gray-800 mb-1.5 sm:mb-2">
                                    Tanggal Mulai <span class="text-red-500">*</span>
                                </label>
                                <input type="date" 
                                    x-model="bookingDate" 
                                    :min="getTodayDate()"
                                    @change="loadAvailableRooms()" 
                                    class="form-input border-2 border-gray-300 focus:border-orange-500 focus:ring focus:ring-orange-200 rounded-lg p-2.5 sm:p-3 w-full text-xs sm:text-sm text-gray-800 font-medium transition-all duration-200 hover:border-gray-400">
                            </div>
                            <div>
                                <label class="block text-xs sm:text-sm font-semibold text-gray-800 mb-1.5 sm:mb-2">
                                    Waktu Mulai Akses <span class="text-red-500">*</span>
                                </label>
                                <input type="time"
                                    x-model="startTime"
                                    :min="getMinStartTime()"
                                    @change="validateStartTime()" 
                                    class="form-input border-2 border-gray-300 focus:border-orange-500 focus:ring 
                                            focus:ring-orange-200 rounded-lg p-2.5 sm:p-3 w-full text-xs sm:text-sm text-gray-800 font-medium
                                            placeholder-gray-500 transition-all duration-200 hover:border-gray-400">
                            </div>
                        </div>

                        {{-- PRIVATE OFFICE: Durasi Sewa, Jumlah & Jumlah Orang sejajar sebelum Pilih Ruangan --}}
                        <div x-show="selectedRoomType === 'Private Office'" x-transition>
                            <div class="grid gap-2 sm:gap-4 items-end"
                                 :style="privateOfficeDuration ? 'grid-template-columns: minmax(0, 1.35fr) minmax(0, 1fr) minmax(0, 0.9fr);' : 'grid-template-columns: minmax(0, 1fr);'">
                                <div class="min-w-0">
                                    <label class="block text-xs sm:text-sm font-semibold text-gray-800 mb-1.5 sm:mb-2 whitespace-nowrap truncate">
                                        Durasi Sewa <span class="text-red-500">*</span>
                                    </label>
                                    <select x-model="privateOfficeDuration"
                                            @change="fetchServicePrice(selectedRoom, selectedRoomType); refreshSummaryIfActive()"
                                            class="form-select border-2 border-gray-300 focus:border-orange-500 focus:ring focus:ring-orange-200 rounded-lg p-2.5 sm:p-3 w-full text-xs sm:text-sm text-gray-800 font-medium transition-all duration-200 bg-white">
                                        <option value="">-- Pilih Durasi --</option>
                                        <option value="hourly">Per Jam</option>
                                        <option value="daily">Per Hari</option>
                                        <option value="weekly">Per Minggu</option>
                                        <option value="monthly">Per Bulan</option>
                                        <option value="yearly">Per Tahun</option>
                                    </select>
                                </div>

                                <div x-show="shouldShowQuantityInput()" class="min-w-0">
                                    <label class="block text-xs sm:text-sm font-semibold text-gray-800 mb-1.5 sm:mb-2 whitespace-nowrap truncate">
                                        <span x-text="getQuantityLabel()"></span> <span class="text-red-500">*</span>
                                    </label>
                                    <input type="number"
                                           x-model="quantity"
                                           min="1"
                                           :placeholder="getQuantityPlaceholder()"
                                           class="form-input border-2 border-gray-300 focus:border-orange-500 focus:ring focus:ring-orange-200 rounded-lg p-2.5 sm:p-3 w-full text-xs sm:text-sm text-gray-800 font-medium placeholder-gray-500 transition-all duration-200 hover:border-gray-400">
                                </div>

                                <div x-show="shouldShowPeopleInput()" class="min-w-0">
                                    <label class="block text-xs sm:text-sm font-semibold text-gray-800 mb-1.5 sm:mb-2 whitespace-nowrap truncate">
                                        Jml Orang <span class="text-red-500">*</span>
                                    </label>
                                    <input type="number"
                                           x-model="numPeople"
                                           @input="validateCapacity()"
                                           min="1"
                                           placeholder="Orang"
                                           class="form-input border-2 border-gray-300 focus:border-orange-500 focus:ring focus:ring-orange-200 rounded-lg p-2.5 sm:p-3 w-full text-xs sm:text-sm text-gray-800 font-medium placeholder-gray-500 transition-all duration-200 hover:border-gray-400">
                                </div>
                            </div>
                            <p x-show="capacityWarning"
                               x-text="capacityWarning"
                               class="text-[11px] sm:text-xs text-red-600 mt-1.5"></p>
                        </div>

                        {{-- MEETING ROOM: Durasi, Coffee Break, Jumlah & Jumlah Orang sebelum Pilih Ruangan --}}
                        <div x-show="selectedRoomType === 'Meeting Room'" x-transition class="space-y-3">
                            <div class="grid grid-cols-2 gap-2.5 sm:gap-4">
                                <div>
                                    <label class="block text-xs sm:text-sm font-semibold text-gray-800 mb-1.5 sm:mb-2">
                                        Durasi <span class="text-red-500">*</span>
                                    </label>
                                    <select x-model="meetingDuration"
                                        class="form-select border-2 border-gray-300 focus:border-orange-500 focus:ring focus:ring-orange-200 rounded-lg p-2.5 sm:p-3 w-full text-xs sm:text-sm text-gray-800 font-medium transition-all duration-200 bg-white">
                                        <option value="">-- Pilih Durasi --</option>
                                        <option value="1h">1 Jam</option>
                                        <option value="4h">4 Jam</option>
                                        <option value="8h">8 Jam</option>
                                        <option value="custom">Custom (Jam Manual)</option>
                                        <option value="daily">Per Hari</option>
                                        <option value="weekly">Per Minggu</option>
                                        <option value="monthly">Per Bulan</option>
                                    </select>

                                    <template x-if="meetingDuration === 'custom'">
                                        <div class="mt-2">
                                            <label class="block text-xs sm:text-sm font-semibold text-gray-700 mb-1">Masukkan Jumlah Jam</label>
                                            <input type="number" min="1" x-model="customMeetingHours"
                                                   placeholder="Masukkan jumlah jam"
                                                   class="form-input border-2 border-gray-300 focus:border-orange-500 focus:ring focus:ring-orange-200 rounded-lg p-2.5 sm:p-3 w-full text-xs sm:text-sm text-gray-800 placeholder-gray-500 transition-all duration-200 hover:border-gray-400">
                                        </div>
                                    </template>
                                </div>

                                <div>
                                    <label class="block text-xs sm:text-sm font-semibold text-gray-800 mb-1.5 sm:mb-2">
                                        Coffee Break <span class="text-red-500">*</span>
                                    </label>
                                    <select x-model="meetingCoffeeBreak"
                                        class="form-select border-2 border-gray-300 focus:border-orange-500 focus:ring focus:ring-orange-200 rounded-lg p-2.5 sm:p-3 w-full text-xs sm:text-sm text-gray-800 font-medium transition-all duration-200 bg-white">
                                        <option value="">-- Pilih Opsi --</option>
                                        <option value="none">Tanpa Coffee Break</option>
                                        <option value="1x">1x Coffee Break</option>
                                        <template x-if="meetingDuration === '8h' || (meetingDuration === 'custom' && parseInt(customMeetingHours) >= 8)">
                                            <option value="2x">2x Coffee Break</option>
                                        </template>
                                    </select>
                                </div>
                            </div>

                            <div x-show="shouldShowPeopleInput() || shouldShowQuantityInput()" class="grid grid-cols-2 gap-2.5 sm:gap-4">
                                <div x-show="shouldShowPeopleInput()" :class="shouldShowQuantityInput() ? 'col-span-1' : 'col-span-2'">
                                    <label class="block text-xs sm:text-sm font-semibold text-gray-800 mb-1.5 sm:mb-2">
                                        Jumlah Orang <span class="text-red-500">*</span>
                                    </label>
                                    <input type="number"
                                           x-model="numPeople"
                                           @input="validateCapacity()"
                                           min="1"
                                           placeholder="Jumlah orang"
                                           class="form-input border-2 border-gray-300 focus:border-orange-500 focus:ring focus:ring-orange-200 rounded-lg p-2.5 sm:p-3 w-full text-xs sm:text-sm text-gray-800 font-medium placeholder-gray-500 transition-all duration-200 hover:border-gray-400">
                                    <p x-show="capacityWarning"
                                       x-text="capacityWarning"
                                       class="text-[11px] sm:text-xs text-red-600 mt-1"></p>
                                </div>

                                <div x-show="shouldShowQuantityInput()" class="col-span-1">
                                    <label class="block text-xs sm:text-sm font-semibold text-gray-800 mb-1.5 sm:mb-2">
                                        <span x-text="getQuantityLabel()"></span> <span class="text-red-500">*</span>
                                    </label>
                                    <input type="number"
                                           x-model="quantity"
                                           min="1"
                                           :placeholder="getQuantityPlaceholder()"
                                           class="form-input border-2 border-gray-300 focus:border-orange-500 focus:ring focus:ring-orange-200 rounded-lg p-2.5 sm:p-3 w-full text-xs sm:text-sm text-gray-800 font-medium placeholder-gray-500 transition-all duration-200 hover:border-gray-400">
                                </div>
                            </div>
                        </div>

                        {{-- SHARING ROOM: Durasi Sewa, Jumlah & Jumlah Orang sejajar sebelum Pilih Ruangan --}}
                        <div x-show="selectedRoomType === 'Sharing Room'" x-transition>
                            <div class="grid gap-2 sm:gap-4 items-end"
                                 :style="sharingRoomDuration ? 'grid-template-columns: minmax(0, 1.35fr) minmax(0, 1fr) minmax(0, 0.9fr);' : 'grid-template-columns: minmax(0, 1fr);'">
                                <div class="min-w-0">
                                    <label class="block text-xs sm:text-sm font-semibold text-gray-800 mb-1.5 sm:mb-2 whitespace-nowrap truncate">
                                        Durasi Sewa <span class="text-red-500">*</span>
                                    </label>
                                    <select x-model="sharingRoomDuration"
                                            @change="fetchServicePrice()"
                                            class="form-select border-2 border-gray-300 focus:border-orange-500 focus:ring focus:ring-orange-200 rounded-lg p-2.5 sm:p-3 w-full text-xs sm:text-sm text-gray-800 font-medium bg-white">
                                        <option value="">-- Pilih Durasi --</option>
                                        <option value="monthly">Per Bulan</option>
                                        <option value="yearly">Per Tahun</option>
                                    </select>
                                </div>

                                <div x-show="shouldShowQuantityInput()" class="min-w-0">
                                    <label class="block text-xs sm:text-sm font-semibold text-gray-800 mb-1.5 sm:mb-2 whitespace-nowrap truncate">
                                        <span x-text="getQuantityLabel()"></span> <span class="text-red-500">*</span>
                                    </label>
                                    <input type="number"
                                           x-model="quantity"
                                           min="1"
                                           :placeholder="getQuantityPlaceholder()"
                                           class="form-input border-2 border-gray-300 focus:border-orange-500 focus:ring focus:ring-orange-200 rounded-lg p-2.5 sm:p-3 w-full text-xs sm:text-sm text-gray-800 font-medium placeholder-gray-500 transition-all duration-200 hover:border-gray-400">
                                </div>

                                <div x-show="shouldShowPeopleInput()" class="min-w-0">
                                    <label class="block text-xs sm:text-sm font-semibold text-gray-800 mb-1.5 sm:mb-2 whitespace-nowrap truncate">
                                        Jml Orang <span class="text-red-500">*</span>
                                    </label>
                                    <input type="number"
                                           x-model="numPeople"
                                           @input="validateCapacity()"
                                           min="1"
                                           placeholder="Orang"
                                           class="form-input border-2 border-gray-300 focus:border-orange-500 focus:ring focus:ring-orange-200 rounded-lg p-2.5 sm:p-3 w-full text-xs sm:text-sm text-gray-800 font-medium placeholder-gray-500 transition-all duration-200 hover:border-gray-400">
                                </div>
                            </div>
                            <p x-show="capacityWarning"
                               x-text="capacityWarning"
                               class="text-[11px] sm:text-xs text-red-600 mt-1.5"></p>
                        </div>

                        {{-- Dropdown Ruangan (Private Office, Meeting Room, Sharing Room) — SETELAH Tanggal, Waktu & Durasi --}}
                        <div x-show="['Private Office', 'Meeting Room', 'Sharing Room'].includes(selectedRoomType) && location" 
                             x-transition
                             class="grid grid-cols-1">
                            <div>
                                <label class="block text-xs sm:text-sm font-semibold text-gray-800 mb-1.5 sm:mb-2">
                                    Pilih Ruangan <span class="text-red-500">*</span>
                                </label>
                                <select x-model="selectedRoom"
                                    @change="onRoomChange()"
                                    :disabled="!isRoomSelectionReady()"
                                    :class="!isRoomSelectionReady() ? 'bg-gray-100 text-gray-400 cursor-not-allowed' : 'bg-white text-gray-800'"
                                    class="form-select border-2 border-gray-300 focus:border-orange-500 focus:ring focus:ring-orange-200 rounded-lg p-2.5 sm:p-3 w-full text-xs sm:text-sm font-medium transition-all duration-200 hover:border-gray-400">
                                    
                                    <option value="" x-text="isRoomSelectionReady() ? '-- Pilih Ruangan --' : '-- Isi tanggal, waktu, durasi & jumlah dulu --'"></option>
                                    
                                    <template x-if="isRoomSelectionReady() && availableRooms && availableRooms.length > 0">
                                        <template x-for="room in availableRooms" :key="room.id">
                                            <option 
                                                :value="room.id"
                                                :disabled="!room.is_selectable"
                                                x-text="`${room.room_number || 'Tanpa Nomor'} - Kapasitas ${room.capacity ?? 'tidak diketahui'} orang (${room.size_m2 ?? 'ukuran belum tersedia'} m²) - Status: ${room.status}`">
                                            </option>
                                        </template>
                                    </template>
                        
                                    <template x-if="isRoomSelectionReady() && !isLoadingRooms && availableRooms && availableRooms.length === 0">
                                        <option disabled value="">Tidak ada ruangan tersedia untuk jadwal & durasi ini</option>
                                    </template>
                        
                                </select>

                                <p x-show="!isRoomSelectionReady()" class="text-[11px] sm:text-xs text-gray-500 mt-1">
                                    Isi tanggal mulai, waktu mulai akses, durasi sewa, dan jumlah terlebih dahulu untuk mengecek ketersediaan ruangan.
                                </p>
                        
                                <!-- Detail ruangan -->
                                <p x-show="selectedRoom" class="text-xs text-gray-500 mt-1">
                                    <span x-text="getRoomDetails()"></span>
                                </p>
                            </div>
                        </div>

                        {{-- PRIVATE OFFICE: Pilihan Skema Termin (di bawah Pilih Ruangan) --}}
                        <div x-show="selectedRoomType === 'Private Office' && ['monthly', 'yearly'].includes(privateOfficeDuration) && privateOfficeInstallmentOptions.length > 1" x-transition>
                            <label class="block text-xs sm:text-sm font-semibold text-gray-800 mb-1.5 sm:mb-2">
                                Skema Pembayaran <span class="text-red-500">*</span>
                            </label>
                            <div class="grid grid-cols-2 gap-2 sm:gap-3">
                                <template x-for="opt in privateOfficeInstallmentOptions" :key="opt.count">
                                    <div @click="privateOfficeInstallmentCount = opt.count; refreshSummaryIfActive()"
                                         :class="{'border-orange-500 bg-orange-50/70 ring-2 ring-orange-200': privateOfficeInstallmentCount === opt.count, 'border-gray-200 hover:border-orange-300 bg-white': privateOfficeInstallmentCount !== opt.count}"
                                         class="cursor-pointer border-2 rounded-xl p-2.5 sm:p-3.5 transition-all duration-200 flex flex-col justify-between">
                                        <div class="flex items-center justify-between mb-1">
                                            <span class="font-bold text-xs sm:text-sm text-gray-900" x-text="opt.label"></span>
                                            <span :class="privateOfficeInstallmentCount === opt.count ? 'bg-orange-500 text-white' : 'bg-gray-100 text-gray-500'" class="w-4 h-4 sm:w-5 sm:h-5 rounded-full flex items-center justify-center text-[10px] sm:text-xs shrink-0 ml-1">
                                                <svg x-show="privateOfficeInstallmentCount === opt.count" class="w-3 h-3 sm:w-3.5 sm:h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                            </span>
                                        </div>
                                        <p class="text-[11px] sm:text-xs text-gray-500" x-text="opt.desc"></p>
                                    </div>
                                </template>
                            </div>
                        </div>
                        {{-- VIRTUAL OFFICE: Paket & Durasi Sewa (Berdampingan di semua tampilan: mobile, tablet, desktop) --}}
                        <div x-show="selectedRoomType === 'Virtual Office'" x-transition>
                            <div class="grid grid-cols-2 gap-2.5 sm:gap-4">
                                <div class="col-span-1">
                                    <label class="block text-xs sm:text-sm font-semibold text-gray-800 mb-1.5 sm:mb-2">
                                        Pilih Paket <span class="text-red-500">*</span>
                                    </label>
                                    <select x-model="virtualOfficePackage"
                                            @change="calculatePrice()"
                                            class="form-select border-2 border-gray-300 focus:border-orange-500 focus:ring focus:ring-orange-200 rounded-lg p-2.5 sm:p-3 w-full text-xs sm:text-sm text-gray-800 font-medium transition-all duration-200 bg-white">
                                        <option value="">-- Pilih Paket --</option>
                                        
                                        {{-- Dynamic options dari database --}}
                                        <template x-for="service in servicePrices" :key="service.id">
                                            <option :value="service.value"
                                                    x-text="`${service.name} - Rp ${formatPrice(service.base_price)} / Tahun`">
                                            </option>
                                        </template>
                                    </select>
                                </div>

                                <div class="col-span-1">
                                    <label class="block text-xs sm:text-sm font-semibold text-gray-800 mb-1.5 sm:mb-2">
                                        Durasi Sewa <span class="text-red-500">*</span>
                                    </label>
                                    <select x-model="virtualOfficeDuration"
                                            @change="calculatePrice()"
                                            class="form-select border-2 border-gray-300 focus:border-orange-500 focus:ring focus:ring-orange-200 rounded-lg p-2.5 sm:p-3 w-full text-xs sm:text-sm text-gray-800 font-medium bg-white">
                                        <option value="">-- Pilih Durasi --</option>
                                        <!--<option value="monthly">Per Bulan</option>-->
                                        <option value="yearly">Per Tahun</option>
                                    </select>
                                </div>
                            </div>
                        
                            {{-- VERSI SUPER CLEAN --}}
                            <div x-show="virtualOfficePackage" class="mt-4">
                                <template x-for="service in servicePrices" :key="service.id">
                                    <div x-show="service.value === virtualOfficePackage && service.highlights && service.highlights.length > 0"
                                         class="border-l-3 border-orange-500 pl-4 py-2">
                                        
                                        <h5 class="text-gray-800 font-semibold text-sm mb-3">
                                            <span class="text-orange-500">✦</span>
                                            Keunggulan Paket <span class="text-orange-600" x-text="service.name"></span>:
                                        </h5>
                                        
                                        <ul class="space-y-2">
                                            <template x-for="highlight in service.highlights" :key="highlight.id">
                                                <li class="flex">
                                                    <span class="text-orange-500 font-bold mr-2">•</span>
                                                    <span class="text-orange-500 font-bold text-sm" 
                                                          x-text="highlight.name">
                                                    </span>
                                                </li>
                                            </template>
                                        </ul>
                                    </div>
                                </template>
                            </div>
                        
                            {{-- ✅ Jumlah Bulan/Tahun & Status PKP (Sejajar 2 kolom di semua tampilan responsif; opsi hanya Non PKP) --}}
                            <div class="grid grid-cols-2 gap-2.5 sm:gap-4 mt-3">
                                <div x-show="virtualOfficeDuration === 'monthly'" x-transition class="col-span-1">
                                    <label class="block text-xs sm:text-sm font-semibold text-gray-800 mb-1.5 sm:mb-2">
                                        Jumlah Bulan <span class="text-red-500">*</span>
                                    </label>
                                    <input type="number" 
                                           min="1" 
                                           x-model.number="virtualOfficeMonths"
                                           @input="calculatePrice()"
                                           class="form-input border-2 border-gray-300 focus:border-orange-500 focus:ring focus:ring-orange-200 rounded-lg p-2.5 sm:p-3 w-full text-xs sm:text-sm text-gray-800 font-medium transition-all duration-200 bg-white"
                                           placeholder="Min. 1" />
                                    <p class="text-xs text-gray-600 mt-1">* Minimum 1 bulan</p>
                                </div>

                                <div x-show="virtualOfficeDuration === 'yearly'" x-transition class="col-span-1">
                                    <label class="block text-xs sm:text-sm font-semibold text-gray-800 mb-1.5 sm:mb-2">
                                        Jumlah Tahun <span class="text-red-500">*</span>
                                    </label>
                                    <input type="number" 
                                           min="1" 
                                           x-model.number="virtualOfficeYears"
                                           @input="calculatePrice()"
                                           class="form-input border-2 border-gray-300 focus:border-orange-500 focus:ring focus:ring-orange-200 rounded-lg p-2.5 sm:p-3 w-full text-xs sm:text-sm text-gray-800 font-medium transition-all duration-200 bg-white"
                                           placeholder="Masukkan jumlah tahun" />
                                    <p class="text-xs text-orange-600 mt-1">* Otomatis dikalikan 12 bulan per tahun</p>
                                </div>

                                <div :class="['monthly', 'yearly'].includes(virtualOfficeDuration) ? 'col-span-1' : 'col-span-2'">
                                    <label class="block text-xs sm:text-sm font-semibold text-gray-800 mb-1.5 sm:mb-2">
                                        Status PKP <span class="text-red-500">*</span>
                                    </label>
                                    <select x-model="statusPkp"
                                        class="form-select border-2 border-gray-300 focus:border-orange-500 focus:ring focus:ring-orange-200 rounded-lg p-2.5 sm:p-3 w-full text-xs sm:text-sm text-gray-800 font-medium transition-all duration-200 hover:border-gray-400 bg-white">
                                        <option value="Non PKP">Non PKP</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        {{-- COWORKING: Opsi Pass --}}
                        <div x-show="selectedRoomType === 'Coworking Space'" x-transition>
                            <label class="block text-sm font-semibold text-gray-800 mb-2">
                                Pilih Pass <span class="text-red-500">*</span>
                            </label>
                        
                            <div class="space-y-2">
                                {{-- 🆕 Dynamic dari database --}}
                                <template x-for="pass in coworkingPasses" :key="pass.id">
                                    <label class="flex items-center p-3 border-2 rounded-lg cursor-pointer transition-all"
                                        :class="coworkingPass === pass.value ? 'border-orange-500 bg-orange-50' : 'border-gray-300 hover:border-gray-400'">
                                        <input type="radio" 
                                               x-model="coworkingPass" 
                                               :value="pass.value" 
                                               class="mr-3 text-orange-500 focus:ring-orange-500">
                                        <div class="flex-1">
                                            <span class="font-semibold" x-text="pass.name"></span>
                                            <span class="text-gray-600 text-sm ml-2" x-text="formatPassPrice(pass)"></span>
                                        </div>
                                    </label>
                                </template>
                            </div>
                        
                            {{-- ✅ Input Jumlah Jam (muncul hanya jika pilih Per Jam) --}}
                            <div x-show="coworkingPass === 'per_jam'" x-transition class="mt-4">
                                <label class="block text-sm font-semibold text-gray-800 mb-2">
                                    Jumlah Jam <span class="text-red-500">*</span>
                                </label>
                                <input type="number" 
                                       x-model.number="coworkingHours" 
                                       min="1" 
                                       max="5"
                                       class="form-input border-2 border-gray-300 focus:border-orange-500 focus:ring focus:ring-orange-200 rounded-lg p-3 w-full text-gray-800 font-medium transition-all duration-200 bg-white"
                                       placeholder="Masukkan jumlah jam (1–5)">
                                <p class="text-xs text-gray-500 mt-1">* Maksimal 5 jam.</p>
                            </div>
                            {{-- ✅ Input Jumlah Bulan (Membership Bulanan) --}}
                            <div x-show="coworkingPass === 'membership_bulanan'" x-transition class="mt-4">
                                <label class="block text-sm font-semibold text-gray-800 mb-2">
                                    Jumlah Bulan <span class="text-red-500">*</span>
                                </label>
                                <input type="number"
                                       x-model.number="coworkingMonths"
                                       min="1"
                                       @input="calculatePrice()"
                                       class="form-input border-2 border-gray-300 focus:border-orange-500 focus:ring focus:ring-orange-200 rounded-lg p-3 w-full text-gray-800 font-medium transition-all duration-200 bg-white"
                                       placeholder="Masukkan jumlah bulan">
                                <p class="text-xs text-gray-500 mt-1">* Harga dikalikan jumlah bulan.</p>
                                
                                {{-- Preview total --}}
                                <div x-show="coworkingMonths > 0" class="mt-2 p-3 bg-orange-50 border border-orange-200 rounded-lg">
                                    <p class="text-sm text-orange-700">
                                        <span class="font-semibold">Estimasi Total:</span>
                                        <span x-text="formatCurrency(getCoworkingMembershipTotal())"></span>
                                    </p>
                                </div>
                            </div>
                        </div>
                        {{-- EVENT SPACE: Durasi & Coffee Break --}}
                        <div x-show="selectedRoomType === 'Event Space'" x-transition class="grid grid-cols-2 gap-2.5 sm:gap-4">
                            <div>
                                <label class="block text-xs sm:text-sm font-semibold text-gray-800 mb-1.5 sm:mb-2">
                                    Durasi <span class="text-red-500">*</span>
                                </label>
                                <select x-model="eventDuration"
                                    class="form-select border-2 border-gray-300 focus:border-orange-500 focus:ring focus:ring-orange-200 rounded-lg p-2.5 sm:p-3 w-full text-xs sm:text-sm text-gray-800 font-medium transition-all duration-200 bg-white">
                                    <option value="">-- Pilih Durasi --</option>
                                    <option value="4h">4 Jam</option>
                                    <option value="8h">8 Jam</option>
                                    <option value="daily">Per Hari</option>
                                    <option value="weekly">Per Minggu</option>
                                    <option value="monthly">Per Bulan</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs sm:text-sm font-semibold text-gray-800 mb-1.5 sm:mb-2">
                                    Coffee Break <span class="text-red-500">*</span>
                                </label>
                                <select x-model="eventCoffeeBreak"
                                    class="form-select border-2 border-gray-300 focus:border-orange-500 focus:ring focus:ring-orange-200 rounded-lg p-2.5 sm:p-3 w-full text-xs sm:text-sm text-gray-800 font-medium transition-all duration-200 bg-white">
                                    <option value="">-- Pilih Opsi --</option>
                                    <option value="none">Tanpa Coffee Break</option>
                                    <option value="1x">1x Coffee Break</option>
                                    <option value="2x">2x Coffee Break</option>
                                </select>
                            </div>
                        </div>

                        {{-- Input Jumlah Orang & Jumlah Durasi khusus layanan non-ruangan (Event Space & Coworking Space) --}}
                        <div x-show="!['Private Office', 'Meeting Room', 'Sharing Room'].includes(selectedRoomType) && (shouldShowPeopleInput() || shouldShowQuantityInput())" class="grid grid-cols-2 gap-2.5 sm:gap-4">
                            {{-- 🆕 Field Jumlah Orang --}}
                            <div x-show="shouldShowPeopleInput()" :class="shouldShowQuantityInput() ? 'col-span-1' : 'col-span-2'">
                                <label class="block text-xs sm:text-sm font-semibold text-gray-800 mb-1.5 sm:mb-2">
                                    Jumlah Orang <span class="text-red-500">*</span>
                                </label>
                                <input type="number"
                                       x-model="numPeople"
                                       @input="validateCapacity()"
                                       min="1"
                                       placeholder="Jumlah orang"
                                       class="form-input border-2 border-gray-300 focus:border-orange-500 focus:ring focus:ring-orange-200 rounded-lg p-2.5 sm:p-3 w-full text-xs sm:text-sm text-gray-800 font-medium placeholder-gray-500 transition-all duration-200 hover:border-gray-400">
                                
                                <p x-show="capacityWarning"
                                   x-text="capacityWarning"
                                   class="text-[11px] sm:text-xs text-red-600 mt-1"></p>
                            </div>
                            
                            {{-- 🆕 Input Jumlah Hari / Minggu / Bulan / Tahun --}}
                            <div x-show="shouldShowQuantityInput()" class="col-span-1">
                                <label class="block text-xs sm:text-sm font-semibold text-gray-800 mb-1.5 sm:mb-2">
                                    <span x-text="getQuantityLabel()"></span> <span class="text-red-500">*</span>
                                </label>
                                <input type="number"
                                       x-model="quantity"
                                       min="1"
                                       :placeholder="getQuantityPlaceholder()"
                                       class="form-input border-2 border-gray-300 focus:border-orange-500 focus:ring focus:ring-orange-200 rounded-lg p-2.5 sm:p-3 w-full text-xs sm:text-sm text-gray-800 font-medium placeholder-gray-500 transition-all duration-200 hover:border-gray-400">
                            </div>
                        </div>
                        
                        <div x-show="['Meeting Room', 'Event Space', 'Private Office', 'Coworking Space'].includes(selectedRoomType)" x-transition class="bg-orange-50 border border-orange-200 rounded-xl p-4 md:p-6">
                            <div class="mb-4">
                                <h3 class="text-lg font-semibold text-gray-800 flex items-center mb-2">
                                    <svg class="w-5 h-5 mr-2 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    Tambah Lunch/Catering
                                </h3>
                                <p class="text-sm text-gray-600">Opsional - pilih menu lunch Anda</p>
                            </div>
                        
                            {{-- Simple Dropdown --}}
                            <div class="space-y-4">
                                {{-- Pilih Menu Lunch --}}
                                <div>
                                    <label class="block text-sm font-semibold text-gray-800 mb-2">
                                        Pilih Menu Lunch
                                    </label>
                                    <select x-model="selectedLunchOption" 
                                            @change="onLunchOptionChange()"
                                            class="form-select border-2 border-gray-300 focus:border-orange-500 focus:ring focus:ring-orange-200 rounded-lg p-3 w-full text-gray-800 font-medium transition-all duration-200 hover:border-gray-400 bg-white">
                                        <option value="">-- Pilih Menu Lunch --</option>
                                        <template x-for="lunch in availableLunches" :key="lunch.id">
                                            <option :value="lunch.id" 
                                                    x-text="`${lunch.name} - Rp ${formatPrice(lunch.price)}`">
                                            </option>
                                        </template>
                                    </select>
                                </div>
                        
                                {{-- Quantity Input --}}
                                <div x-show="selectedLunchOption">
                                    <label class="block text-sm font-semibold text-gray-800 mb-2">
                                        Jumlah Porsi <span class="text-red-500">*</span>
                                    </label>
                                    <input type="number" 
                                           x-model.number="lunchQuantity"
                                           min="1" 
                                           max="50"
                                           @input="calculateLunchTotal()"
                                           class="form-input border-2 border-gray-300 focus:border-orange-500 focus:ring focus:ring-orange-200 rounded-lg p-3 w-full text-gray-800 font-medium transition-all duration-200 hover:border-gray-400 bg-white"
                                           placeholder="Masukkan jumlah porsi">
                                    <p class="text-xs text-gray-500 mt-1">* Minimum 1 porsi, maksimal 50 porsi</p>
                                </div>
                        
                                {{-- Lunch Summary --}}
                                <div x-show="selectedLunchOption && lunchQuantity > 0" 
                                     class="bg-green-50 border border-green-200 rounded-lg p-4">
                                    <h4 class="font-semibold text-green-800 mb-2 flex items-center">
                                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                        Ringkasan Lunch
                                    </h4>
                                    <div class="space-y-1 text-sm text-green-700">
                                        <div class="flex justify-between">
                                            <span x-text="getSelectedLunchName()"></span>
                                            <span x-text="'Rp ' + formatPrice(getSelectedLunchPrice())"></span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span>Jumlah:</span>
                                            <span x-text="lunchQuantity + ' porsi'"></span>
                                        </div>
                                        <div class="flex justify-between font-semibold border-t border-green-200 pt-1">
                                            <span>Total Lunch:</span>
                                            <span x-text="'Rp ' + formatPrice(lunchTotal)"></span>
                                        </div>
                                    </div>
                                </div>
                        
                                {{-- Clear Button --}}
                                <div x-show="selectedLunchOption" class="flex justify-end">
                                    <button type="button"
                                            @click="clearLunchSelection()"
                                            class="text-red-500 hover:text-red-700 text-sm font-semibold flex items-center">
                                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                        Hapus Lunch
                                    </button>
                                </div>
                            </div>
                        </div>

                        {{-- Nama, Phone, & Email (Guest: 2 kolom sejajar; Login: Mobile 2+1, Tablet/Desktop 3 kolom sejajar) --}}
                        <div class="booking-contact-grid @auth booking-contact-grid--auth @endauth">
                            <div class="col-span-1">
                                <label class="block text-xs sm:text-sm font-semibold text-gray-800 mb-1.5 sm:mb-2">
                                    <span x-text="nameLabel"></span> <span class="text-red-500">*</span>
                                </label>
                                <input type="text" 
                                       x-model="namaLengkap" 
                                       :placeholder="namePlaceholder"
                                       class="form-input border-2 border-gray-300 focus:border-orange-500 focus:ring focus:ring-orange-200 rounded-lg p-2.5 sm:p-3 w-full text-xs sm:text-sm text-gray-800 font-medium placeholder-gray-500 transition-all duration-200 hover:border-gray-400">
                            </div>

                            <div class="col-span-1">
                                <label class="block text-xs sm:text-sm font-semibold text-gray-800 mb-1.5 sm:mb-2">
                                    <span x-text="phoneLabel"></span> <span class="text-red-500">*</span>
                                </label>
                                <input type="text" 
                                       x-model="phone" 
                                       :placeholder="phonePlaceholder"
                                       class="form-input border-2 border-gray-300 focus:border-orange-500 focus:ring focus:ring-orange-200 rounded-lg p-2.5 sm:p-3 w-full text-xs sm:text-sm text-gray-800 font-medium placeholder-gray-500 transition-all duration-200 hover:border-gray-400">
                            </div>
                            
                            @auth
                            <div class="booking-email-col">
                                <label class="block text-xs sm:text-sm font-semibold text-gray-800 mb-1.5 sm:mb-2">
                                    Email <span class="text-red-500">*</span>
                                </label>
                                <input type="email"
                                       x-model="email"
                                       readonly
                                       placeholder="email@example.com"
                                       class="form-input border-2 border-gray-200 text-gray-600 bg-gray-100 cursor-not-allowed rounded-lg p-2.5 sm:p-3 w-full text-xs sm:text-sm font-medium transition-all duration-200">
                                <p class="text-xs text-gray-500 mt-1">Email mengikuti akun Anda dan tidak dapat diubah.</p>
                            </div>
                            @endauth
                        </div>

                        {{-- NIK, Jenis Badan Usaha, Nama Perusahaan, Bidang Usaha, & Tanggal Kontrak --}}
                        <div x-show="['Virtual Office', 'Private Office'].includes(selectedRoomType)" x-transition class="grid grid-cols-2 gap-2.5 sm:gap-4 mt-4">
                            {{-- Jenis Identitas --}}
                            <div class="col-span-1">
                                <label class="block text-xs sm:text-sm font-semibold text-gray-800 mb-1.5 sm:mb-2">
                                    Jenis Identitas <span class="text-red-500">*</span>
                                </label>
                                <select x-model="identityType"
                                    class="form-select border-2 border-gray-300 focus:border-orange-500 focus:ring focus:ring-orange-200 rounded-lg p-2.5 sm:p-3 w-full text-xs sm:text-sm text-gray-800 font-medium transition-all duration-200 hover:border-gray-400 bg-white">
                                    <option value="ktp">KTP</option>
                                    <option value="sim">SIM</option>
                                    <option value="passport">Paspor</option>
                                </select>
                            </div>

                            {{-- Nomor Identitas (dinamis sesuai jenis) --}}
                            <div class="col-span-1">
                                <label class="block text-xs sm:text-sm font-semibold text-gray-800 mb-1.5 sm:mb-2">
                                    <span x-text="identityLabel"></span> <span class="text-red-500">*</span>
                                </label>
                                <input type="text" x-model="nik"
                                    :placeholder="identityPlaceholder"
                                    :maxlength="identityType === 'ktp' ? 16 : 30"
                                    class="form-input border-2 border-gray-300 focus:border-orange-500 focus:ring focus:ring-orange-200 rounded-lg p-2.5 sm:p-3 w-full text-xs sm:text-sm text-gray-800 font-medium placeholder-gray-500 transition-all duration-200 hover:border-gray-400">
                            </div>

                            {{-- Field Terpadu: Jenis Badan Usaha & Nama Perusahaan --}}
                            {{-- Pada Desktop: md:col-span-1 agar simetris 1 kolom, tidak lagi offside! --}}
                            {{-- Pada Mobile: col-span-2 agar prefix dropdown + input teks memiliki ruang lega --}}
                            <div x-show="['Virtual Office', 'Private Office'].includes(selectedRoomType)" class="booking-company-col" x-transition>
                                <label class="block text-xs sm:text-sm font-semibold text-gray-800 mb-1.5 sm:mb-2">
                                    Badan Usaha &amp; Nama Perusahaan 
                                    <span x-show="selectedRoomType === 'Virtual Office' || (selectedRoomType === 'Private Office' && entityType && entityType !== 'perorangan')" class="text-red-500">*</span>
                                    <span x-show="selectedRoomType === 'Private Office' && (!entityType || entityType === 'perorangan')" class="text-gray-400 font-normal text-xs">(Opsional jika sewa perorangan)</span>
                                </label>
                                <div class="relative flex items-center border-2 border-gray-300 focus-within:border-orange-500 focus-within:ring focus-within:ring-orange-200 rounded-lg overflow-hidden transition-all duration-200 bg-white hover:border-gray-400">
                                    {{-- Dropdown Jenis Badan Usaha (Prefix Addon) --}}
                                    <select x-model="entityType"
                                        class="booking-entity-select shrink-0 bg-orange-50/80 hover:bg-orange-100 text-orange-800 font-bold text-xs sm:text-sm py-2.5 sm:py-3 border-0 border-r-2 border-orange-200 focus:ring-0 focus:outline-none cursor-pointer transition-colors select-none">
                                        <option value="pt">PT</option>
                                        <option value="cv">CV</option>
                                        <option value="pt_perorangan">PT Perorangan</option>
                                        <option value="perorangan">Perorangan</option>
                                        <option value="koperasi">Koperasi</option>
                                        <option value="firma">Firma (Fa)</option>
                                        <option value="persekutuan_perdata">Persekutuan Perdata</option>
                                    </select>

                                    {{-- Input Nama Perusahaan --}}
                                    <input type="text" x-model="companyCoreName"
                                        :placeholder="entityType === 'perorangan' ? 'Nama usaha/penyewa (opsional)' : 'Masukkan nama perusahaan...'"
                                        class="w-full p-2.5 sm:p-3 text-xs sm:text-sm text-gray-800 font-medium placeholder-gray-400 border-0 focus:ring-0 focus:outline-none bg-transparent">
                                </div>
                                <p class="text-[11px] sm:text-xs text-gray-500 mt-1" x-show="fullCompanyName">
                                    Nama resmi pada dokumen: <strong class="text-orange-600" x-text="fullCompanyName"></strong>
                                </p>
                            </div>

                            {{-- Jabatan Penanggung Jawab (Virtual Office & Private Office) --}}
                            <div x-show="['Private Office', 'Virtual Office'].includes(selectedRoomType)" class="col-span-1">
                                <label class="block text-xs sm:text-sm font-semibold text-gray-800 mb-1.5 sm:mb-2">
                                    Jabatan Penanggung Jawab <span class="text-gray-400 font-normal text-xs">(Opsional)</span>
                                </label>
                                <input type="text" x-model="representativePosition" maxlength="100" placeholder="Contoh: Direktur, Pemilik Usaha, atau Penyewa"
                                    class="form-input border-2 border-gray-300 focus:border-orange-500 focus:ring focus:ring-orange-200 rounded-lg p-2.5 sm:p-3 w-full text-xs sm:text-sm text-gray-800 font-medium placeholder-gray-500 transition-all duration-200 hover:border-gray-400">
                            </div>

                            {{-- NPWP --}}
                            <div :class="selectedRoomType === 'Virtual Office' ? 'booking-company-col' : 'col-span-1'">
                                <label class="block text-xs sm:text-sm font-semibold text-gray-800 mb-1.5 sm:mb-2">
                                    NPWP <span class="text-gray-400 font-normal text-xs">(Opsional)</span>
                                </label>
                                <input type="text" x-model="npwp" placeholder="Nomor Pokok Wajib Pajak" maxlength="30"
                                    class="form-input border-2 border-gray-300 focus:border-orange-500 focus:ring focus:ring-orange-200 rounded-lg p-2.5 sm:p-3 w-full text-xs sm:text-sm text-gray-800 font-medium placeholder-gray-500 transition-all duration-200 hover:border-gray-400">
                            </div>

                            {{-- Bidang Usaha & Tanggal Kontrak (Sejajar 2 kolom di semua tampilan responsif) --}}
                            <div class="col-span-2 grid grid-cols-2 gap-2.5 sm:gap-4" x-show="selectedRoomType === 'Virtual Office'">
                                <div class="col-span-1">
                                    <label class="block text-xs sm:text-sm font-semibold text-gray-800 mb-1.5 sm:mb-2">
                                        Bidang Usaha <span class="text-red-500">*</span>
                                    </label>
                                    <input type="text" x-model="businessField" placeholder="Contoh: Perdagangan, Jasa, F&B"
                                        class="form-input border-2 border-gray-300 focus:border-orange-500 focus:ring focus:ring-orange-200 rounded-lg p-2.5 sm:p-3 w-full text-xs sm:text-sm text-gray-800 font-medium placeholder-gray-500 transition-all duration-200 hover:border-gray-400">
                                </div>

                                <div class="col-span-1">
                                    <label class="block text-xs sm:text-sm font-semibold text-gray-800 mb-1.5 sm:mb-2">
                                        Tanggal Kontrak (Opsional)
                                    </label>
                                    <input type="date" x-model="contractDate"
                                        class="form-input border-2 border-gray-300 focus:border-orange-500 focus:ring focus:ring-orange-200 rounded-lg p-2.5 sm:p-3 w-full text-xs sm:text-sm text-gray-800 font-medium placeholder-gray-500 transition-all duration-200 hover:border-gray-400">
                                    <p class="text-xs text-gray-500 mt-1">
                                        Tanggal penandatanganan kontrak. <strong>Jika dikosongkan</strong>, kontrak aktif otomatis mengikuti tanggal pembayaran.
                                    </p>
                                </div>
                            </div>

                            {{-- Bidang Usaha (Untuk Private Office, sejajar dengan NPWP) --}}
                            <div x-show="selectedRoomType !== 'Virtual Office'" class="col-span-1">
                                <label class="block text-xs sm:text-sm font-semibold text-gray-800 mb-1.5 sm:mb-2">
                                    Bidang Usaha <span class="text-gray-400 font-normal text-xs">(Opsional)</span>
                                </label>
                                <input type="text" x-model="businessField" placeholder="Contoh: Perdagangan, Jasa, F&B"
                                    class="form-input border-2 border-gray-300 focus:border-orange-500 focus:ring focus:ring-orange-200 rounded-lg p-2.5 sm:p-3 w-full text-xs sm:text-sm text-gray-800 font-medium placeholder-gray-500 transition-all duration-200 hover:border-gray-400">
                            </div>

                            {{-- Alamat Domisili / Perusahaan --}}
                            <div class="col-span-2">
                                <label class="block text-xs sm:text-sm font-semibold text-gray-800 mb-1.5 sm:mb-2">
                                    Alamat Domisili / Perusahaan <span class="text-gray-400 font-normal text-[11px] sm:text-xs">(Untuk dicantumkan pada Kontrak Perjanjian)</span>
                                </label>
                                <textarea x-model="companyAddress" rows="2" placeholder="Masukkan alamat lengkap domisili KTP atau kantor perusahaan..."
                                    class="form-input border-2 border-gray-300 focus:border-orange-500 focus:ring focus:ring-orange-200 rounded-lg p-2.5 sm:p-3 w-full text-xs sm:text-sm text-gray-800 font-medium placeholder-gray-500 transition-all duration-200 hover:border-gray-400"></textarea>
                            </div>
                        </div>
                        
                        {{-- Catatan Tambahan --}}
                        <div class="mt-4">
                            <label class="block text-sm font-semibold text-gray-800 mb-2">
                                Catatan Tambahan (Opsional)
                            </label>
                            <textarea x-model="notes" rows="3" placeholder="Tulis catatan atau request khusus Anda di sini..."
                                class="form-input border-2 border-gray-300 focus:border-orange-500 focus:ring focus:ring-orange-200 rounded-lg p-3 w-full text-gray-800 font-medium placeholder-gray-500 transition-all duration-200 hover:border-gray-400"></textarea>
                        </div>
                        
                        {{-- Promo Code Section --}}
                        <div class="mt-6 p-4 bg-white border-2 border-gray-200 rounded-xl shadow-sm">
                            <div class="flex flex-col items-start gap-2 sm:flex-row sm:items-center sm:justify-between mb-2">
                                <label class="text-sm font-bold text-gray-800 flex items-center">
                                    <svg class="w-5 h-5 mr-2 text-orange-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                                    </svg>
                                    Gunakan Kode Promo
                                </label>
                                @auth
                                <button type="button" @click="showPromoModal = true" class="text-sm text-blue-600 hover:text-blue-800 font-semibold flex items-center bg-blue-50 hover:bg-blue-100 px-3 py-1 rounded-full transition-colors shrink-0 whitespace-nowrap">
                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"></path></svg>
                                    Lihat Kupon Saya
                                </button>
                                @endauth
                            </div>
                            
                            <div class="flex flex-col sm:flex-row gap-2 relative">
                                <input type="text" x-model="promoCode" placeholder="Masukkan kode promo"
                                    :disabled="appliedPromo || isApplyingPromo"
                                    class="form-input flex-1 border-2 border-gray-300 focus:border-orange-500 focus:ring focus:ring-orange-200 rounded-lg p-3 text-gray-800 font-medium uppercase placeholder-gray-400 transition-all duration-200 hover:border-gray-400 disabled:bg-gray-100 disabled:text-gray-500">
                                
                                <template x-if="!appliedPromo">
                                    <button type="button" @click="applyPromoCode()"
                                        :disabled="isApplyingPromo"
                                        class="bg-orange-600 hover:bg-orange-700 text-white font-semibold py-3 px-6 rounded-lg transition-colors flex items-center disabled:opacity-50">
                                        <span x-show="!isApplyingPromo">Gunakan</span>
                                        <span x-show="isApplyingPromo" class="flex items-center">
                                            <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                            </svg>
                                            Tunggu...
                                        </span>
                                    </button>
                                </template>

                                <template x-if="appliedPromo">
                                    <button type="button" @click="removePromoCode()"
                                        class="bg-red-500 hover:bg-red-600 text-white font-semibold py-3 px-6 rounded-lg transition-colors">
                                        Hapus
                                    </button>
                                </template>
                            </div>
                            
                            <!-- Promo Message -->
                            <div x-show="promoMessage" x-transition class="mt-2 text-sm flex items-center" 
                                 :class="promoError ? 'text-red-500' : 'text-green-600'">
                                <svg x-show="!promoError" class="w-4 h-4 mr-1 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                <svg x-show="promoError" class="w-4 h-4 mr-1 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                <span x-text="promoMessage"></span>
                            </div>
                        </div>

                        {{-- Bonus Meeting (voucher dari Virtual Office) — kartu pemicu; pilihan di modal --}}
                        <div x-show="selectedRoomType === 'Meeting Room' && eligibleBonuses.length > 0" x-transition
                             class="mb-6 bg-gradient-to-br from-orange-50 to-orange-100 border-2 border-orange-300 rounded-xl p-4">
                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <p class="text-sm font-bold text-gray-800">🎁 Bonus Meeting (Virtual Office)</p>
                                    <p x-show="!selectedBonus" class="text-xs text-gray-500 mt-1">Anda punya bonus jam meeting yang bisa dipakai.</p>
                                    <p x-show="selectedBonus" class="text-xs text-orange-700 mt-1"
                                       x-text="selectedBonus ? (selectedBonus.company_name + ' — ' + selectedBonus.package + ' • menanggung ' + Math.min((selectedBonus.remaining_this_month || 0), meetingHoursValue()) + ' dari ' + meetingHoursValue() + ' jam') : ''"></p>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <button type="button" @click="showBonusModal = true"
                                            class="bg-orange-600 hover:bg-orange-700 text-white text-sm font-semibold px-4 py-2 rounded-lg">
                                        <span x-show="!selectedBonus">Gunakan Bonus</span>
                                        <span x-show="selectedBonus">Ganti</span>
                                    </button>
                                    <button type="button" x-show="selectedBonus" @click="clearBonus()"
                                            class="text-red-500 hover:text-red-600 text-sm font-semibold px-2 py-2">Lepas</button>
                                </div>
                            </div>
                        </div>

                        {{-- Modal pemilih bonus meeting (komponen terpisah) --}}
                        @include('layouts.dashboard.partials.bonus-meeting-modal')

                        {{-- Modal informasi popup (pengganti alert browser bawaan) --}}
                        @include('layouts.dashboard.partials.info-modal')

                        {{-- Checkout Summary (Hidden until checkout clicked) --}}
                        <div x-show="showSummary" x-transition id="booking-summary-section"
                             class="relative bg-gradient-to-br from-orange-50 to-orange-100 border-2 border-orange-300 rounded-xl p-6 space-y-4">
                        
                            {{-- Overlay transparan saat recalculating --}}
                            <div x-show="isRecalculating" 
                                 x-transition.opacity
                                 class="absolute inset-0 bg-white bg-opacity-40 rounded-xl z-10">
                            </div>
                        
                            {{-- Header --}}
                            <h3 class="text-lg font-bold text-gray-800 mb-4 flex items-center justify-between">
                                
                                {{-- Title --}}
                                <span class="flex items-center">
                                    <svg class="w-5 h-5 mr-2 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    Ringkasan Pemesanan
                                </span>
                        
                                {{-- Spinner: muncul saat isRecalculating --}}
                                <span x-show="isRecalculating" 
                                      class="flex items-center text-sm text-orange-500 font-normal">
                                    <svg class="animate-spin w-4 h-4 mr-1" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" 
                                                stroke="currentColor" stroke-width="4"/>
                                        <path class="opacity-75" fill="currentColor" 
                                              d="M4 12a8 8 0 018-8V0C5.373 0 14.627 0 12 8z"/>
                                    </svg>
                                    Memperbarui...
                                </span>
                        
                                {{-- Badge Diperbarui: muncul 3 detik setelah recalculate selesai --}}
                                <span x-show="summaryJustUpdated && !isRecalculating"
                                      x-transition.opacity
                                      class="flex items-center text-sm text-green-600 font-normal">
                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                    </svg>
                                    Diperbarui
                                    <span class="ml-1 text-xs text-green-500" x-text="summaryLastUpdated"></span>
                                </span>
                        
                            </h3>
                            
                            <div class="space-y-2 text-sm">
                                <div class="flex justify-between">
                                    <span class="text-gray-700">Jenis Layanan:</span>
                                    <span class="font-semibold" x-text="selectedRoomType"></span>
                                </div>
                                <div x-show="summary.details" class="flex justify-between">
                                    <span class="text-gray-700">Detail:</span>
                                    <span class="font-semibold text-right" x-text="summary.details"></span>
                                </div>
                                
                                {{-- LUNCH BREAKDOWN --}}
                                <template x-if="selectedLunchOption && lunchQuantity > 0">
                                    <div>
                                        <div class="border-t border-orange-300 pt-2 mt-2"></div>
                                        <div class="text-green-600 font-semibold mb-2">🍽️ Lunch/Catering:</div>
                                        <div class="flex justify-between text-green-700 text-xs">
                                            <span x-text="`${lunchQuantity}x ${getSelectedLunchName()}`"></span>
                                            <span x-text="formatCurrency(lunchTotal)"></span>
                                        </div>
                                        <div class="flex justify-between text-green-700 font-semibold border-t border-green-200 pt-1 mt-1 text-sm">
                                            <span>Subtotal Lunch:</span>
                                            <span x-text="formatCurrency(lunchTotal)"></span>
                                        </div>
                                    </div>
                                </template>
                                
                                <div class="border-t border-orange-300 pt-2 mt-2"></div>
                                
                                {{-- BREAKDOWN SUBTOTAL --}}
                                <div class="space-y-1">
                                    <div class="flex justify-between">
                                        <span class="text-gray-700">Subtotal Layanan:</span>
                                        <span class="font-semibold" x-text="formatCurrency(summary.roomSubtotal)"></span>
                                    </div>
                                    <template x-if="selectedLunchOption && lunchQuantity > 0">
                                        <div class="flex justify-between text-green-600">
                                            <span>Subtotal Lunch:</span>
                                            <span class="font-semibold" x-text="formatCurrency(lunchTotal)"></span>
                                        </div>
                                    </template>
                                    <div class="flex justify-between border-t border-gray-300 pt-1">
                                        <span class="text-gray-700 font-semibold">Total Subtotal:</span>
                                        <span class="font-semibold" x-text="formatCurrency(summary.subtotal)"></span>
                                    </div>
                                </div>
                                
                                <template x-if="summary.promoDiscount > 0">
                                    <div class="flex justify-between text-green-600 font-semibold items-center">
                                        <span class="flex items-center">
                                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" /></svg>
                                            Diskon Promo (<span x-text="appliedPromo?.code"></span>):
                                        </span>
                                        <span x-text="'- ' + formatCurrency(summary.promoDiscount)"></span>
                                    </div>
                                </template>

                                <template x-if="summary.bonusDiscount > 0">
                                    <div class="flex justify-between text-green-600 font-semibold items-center">
                                        <span class="flex items-center">
                                            🎁 Bonus Meeting<span x-show="selectedBonus" x-text="' (' + (selectedBonus?.package || '') + ')'"></span>:
                                        </span>
                                        <span x-text="'- ' + formatCurrency(summary.bonusDiscount)"></span>
                                    </div>
                                </template>

                                <div class="flex justify-between text-orange-600">
                                    <span>Admin Fee (10%):</span>
                                    <span class="font-semibold" x-text="formatCurrency(summary.adminFee)"></span>
                                </div>
                                <div class="flex justify-between text-red-600">
                                    <span>Potongan (10%):</span>
                                    <span class="font-semibold" x-text="formatCurrency(summary.adminFee)"></span>
                                </div>
                                <div x-show="summary.deposit > 0" class="flex justify-between text-blue-600">
                                    <span>Deposit Jaminan:</span>
                                    <span class="font-semibold" x-text="formatCurrency(summary.deposit)"></span>
                                </div>

                                {{-- Ringkasan Khusus Private Office Skema Termin (Hanya Tampil Jika Sewa Tahunan & Memilih Opsi Termin > 1x) --}}
                                <template x-if="isPrivateOfficeYearlyInstallment()">
                                    <div class="border-t border-orange-300 pt-2.5 mt-2.5 space-y-2">
                                        {{-- Header Seksi Termin --}}
                                        <div class="flex items-center justify-between text-xs sm:text-sm">
                                            <span class="font-bold text-gray-800 flex items-center gap-1.5">
                                                <svg class="w-4 h-4 text-orange-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                                Jadwal Pembayaran Termin:
                                            </span>
                                            <span class="font-bold text-orange-700 bg-orange-200/80 border border-orange-300 px-2 py-0.5 rounded-full text-[10px] sm:text-xs" x-text="`${privateOfficeSchedule.length}x Termin`"></span>
                                        </div>

                                        <div class="flex justify-between text-xs text-gray-700">
                                            <span>Total Kontrak 1 Tahun (+Deposit):</span>
                                            <span class="font-bold text-gray-900" x-text="formatCurrency(summary.totalContract)"></span>
                                        </div>

                                        {{-- Rincian Tiap Termin (Menyatu tanpa box putih) --}}
                                        <div class="space-y-1.5 pt-1">
                                            <template x-for="item in privateOfficeSchedule" :key="item.installment">
                                                <div class="flex items-center justify-between text-xs py-1.5 px-2 rounded-lg transition-colors"
                                                     :class="item.isFirst ? 'bg-orange-200/50 border border-orange-300/80 font-semibold' : 'border border-transparent text-gray-700'">
                                                    <div class="flex items-center gap-1.5">
                                                        <span :class="item.isFirst ? 'bg-orange-500 text-white' : 'bg-orange-100 text-orange-800 border border-orange-200'" 
                                                              class="px-1.5 py-0.5 rounded text-[10px] font-bold" 
                                                              x-text="`Termin ${item.installment}`"></span>
                                                        <span x-show="item.isFirst" class="text-[10px] font-bold text-orange-800 bg-orange-100 px-1 py-0.2 rounded border border-orange-200">Bayar Sekarang</span>
                                                        <span x-show="!item.isFirst" class="text-[11px] text-gray-500" x-text="`Jatuh tempo: ${item.dueDate}`"></span>
                                                    </div>
                                                    <div class="text-right">
                                                        <span :class="item.isFirst ? 'text-orange-700 font-bold' : 'text-gray-800 font-semibold'" x-text="formatCurrency(item.amount)"></span>
                                                        <span x-show="item.isFirst && item.depositPart > 0" class="block text-[9px] text-gray-500 font-normal" x-text="`(Sewa ${formatCurrency(item.rentPart)} + Dep ${formatCurrency(item.depositPart)})`"></span>
                                                    </div>
                                                </div>
                                            </template>
                                        </div>

                                        <div class="flex justify-between text-[11px] text-gray-600 pt-1 border-t border-orange-200">
                                            <span>Sisa Termin Berikutnya:</span>
                                            <span class="font-bold text-gray-800" x-text="formatCurrency(summary.remainingAmount)"></span>
                                        </div>
                                    </div>
                                </template>

                                <div class="border-t-2 border-orange-400 pt-2 mt-2"></div>
                                <div class="flex justify-between text-base sm:text-lg">
                                    <div>
                                        <span class="font-bold text-gray-800" x-text="isPrivateOfficeYearlyInstallment() ? 'Tagihan Hari Ini (Termin 1):' : 'Total Bayar:'"></span>
                                        <p x-show="isPrivateOfficeYearlyInstallment()" class="text-[10px] sm:text-xs text-gray-500 font-normal">
                                            Termin 1 mencakup sewa termin pertama & deposit jaminan.
                                        </p>
                                    </div>
                                    <span class="font-extrabold text-orange-600 text-right" x-text="formatCurrency(summary.total)"></span>
                                </div>
                            </div>
                        </div>

                        {{-- Buttons --}}
                        <div class="space-y-3">
                            {{-- Checkout Button (Always visible) --}}
                            <button @click="handleCheckout()" type="button"
                                    :disabled="isSubmitting"
                                    x-show="!showSummary"
                                    class="w-full bg-gradient-to-r from-blue-500 to-blue-600 hover:from-blue-600 hover:to-blue-700 text-white font-bold py-4 rounded-lg shadow-lg hover:shadow-xl transition-all duration-300 transform hover:scale-105 hover:-translate-y-1 disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none">
                                <span class="flex items-center justify-center">
                                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                    </svg>
                                    <span x-text="isSubmitting ? 'Memproses...' : 'Checkout'"></span>
                                </span>
                            </button>

                            {{-- Mulai Sewa Button (Only visible after checkout) --}}
                            <button @click="submitBooking()" type="button"
                                    :disabled="isSubmitting"
                                    x-show="showSummary"
                                    x-transition
                                    class="w-full bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 text-white font-bold py-4 rounded-lg shadow-lg hover:shadow-xl transition-all duration-300 transform hover:scale-105 hover:-translate-y-1 disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none">
                                <span class="flex items-center justify-center">
                                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                    <span x-text="isSubmitting ? 'Memproses Pembayaran...' : 'Mulai Sewa'"></span>
                                </span>
                            </button>

                            {{-- Edit/Cancel Button --}}
                            <button @click="cancelCheckout()" type="button"
                                    x-show="showSummary"
                                    x-transition
                                    class="w-full bg-gray-200 hover:bg-gray-300 text-gray-700 font-semibold py-3 rounded-lg transition-all duration-300">
                                Edit Pemesanan
                            </button>
                        </div>

                        {{-- Info Tambahan --}}
                        <div class="text-center mt-4">
                            <p class="text-gray-600 text-sm px-2 leading-relaxed">
                                Pastikan data yang Anda masukkan sudah benar sebelum melakukan checkout
                            </p>
                        </div>
                    </div>
                    {{-- Modal Kupon Saya & Promo Banner --}}
                        <div x-show="showPromoModal" class="fixed inset-0 z-50 overflow-y-auto" style="display: none;">
                            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:p-0">
                                <div x-show="showPromoModal" x-transition.opacity class="fixed inset-0 transition-opacity bg-gray-900 bg-opacity-75 backdrop-blur-sm" @click="showPromoModal = false"></div>

                                <div x-show="showPromoModal" 
                                     x-transition:enter="ease-out duration-300" 
                                     x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" 
                                     x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100" 
                                     x-transition:leave="ease-in duration-200" 
                                     x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100" 
                                     x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" 
                                     class="relative inline-block w-full max-w-2xl p-6 overflow-hidden text-left align-middle transition-all transform bg-white shadow-2xl rounded-2xl">
                                    
                                    <div class="flex justify-between items-center mb-6">
                                        <h3 class="text-2xl font-bold text-gray-900">Kupon & Promo Saya</h3>
                                        <button type="button" @click="showPromoModal = false" class="text-gray-400 hover:text-gray-500 hover:bg-gray-100 p-2 rounded-full transition-colors">
                                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                        </button>
                                    </div>

                                    <div class="space-y-6 max-h-[60vh] overflow-y-auto pr-2">
                                        
                                        <!-- Banner Promos (Public) -->
                                        <template x-if="publicPromos && publicPromos.length > 0">
                                            <div class="mb-4">
                                                <h4 class="text-sm font-semibold text-gray-500 uppercase tracking-wider mb-2">Promo Menarik (Spesial)</h4>
                                                <div class="space-y-3">
                                                    <template x-for="promo in publicPromos" :key="promo.id">
                                                        <div class="border border-green-200 bg-green-50 rounded-xl p-4 flex flex-col sm:flex-row gap-4 justify-between items-center hover:border-green-300 transition-colors group">
                                                            <div class="flex-1">
                                                                <div class="flex items-center gap-2 mb-1">
                                                                    <span class="bg-green-100 text-green-800 text-xs font-semibold px-2.5 py-0.5 rounded">Promo Eksklusif</span>
                                                                    <span class="text-xs text-gray-500 font-mono" x-text="promo.code"></span>
                                                                </div>
                                                                <h4 class="font-bold text-gray-900 text-lg" x-text="promo.name"></h4>
                                                                <p class="text-sm text-gray-600 line-clamp-1" x-text="promo.description"></p>
                                                                <p class="text-xs text-gray-500 mt-1">
                                                                    Berlaku untuk: <span class="font-medium text-gray-700" x-text="formatServiceTypes(promo.service_types)"></span>
                                                                    <span class="mx-1">&middot;</span>
                                                                    Exp: <span class="font-medium text-gray-700" x-text="formatExpiry(promo.end_date)"></span>
                                                                </p>
                                                            </div>
                                                            <div class="flex flex-col gap-1 items-end shrink-0 w-full sm:w-auto">
                                                                <p x-show="summary.subtotal < promo.min_transaction" class="text-xs text-red-500 font-medium">Min. Trx: Rp <span x-text="formatPrice(promo.min_transaction)"></span></p>
                                                                <button type="button" @click="promoCode = promo.code; showPromoModal = false; applyPromoCode()" 
                                                                        :disabled="summary.subtotal < promo.min_transaction"
                                                                        :class="summary.subtotal < promo.min_transaction ? 'bg-gray-400 cursor-not-allowed' : 'bg-green-600 hover:bg-green-700'"
                                                                        class="text-white font-semibold py-2 px-6 rounded-lg transition-colors w-full sm:w-auto">
                                                                    Gunakan
                                                                </button>
                                                            </div>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                        </template>

                                        <!-- User Vouchers -->
                                        <div>
                                            <h4 class="text-sm font-semibold text-gray-500 uppercase tracking-wider mb-2" x-show="publicPromos && publicPromos.length > 0">Kupon Tersimpan</h4>
                                            <template x-if="userVouchers.length === 0">
                                                <div class="text-center py-6 border-2 border-dashed border-gray-200 rounded-xl">
                                                    <svg class="w-12 h-12 text-gray-300 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"></path></svg>
                                                    <p class="text-gray-500 font-medium text-sm">Anda belum memiliki kupon tersimpan.</p>
                                                    <a href="{{ route('deals') }}" class="text-blue-600 hover:underline mt-1 text-sm inline-block">Cari Kupon Disini</a>
                                                </div>
                                            </template>
                                            <template x-for="voucher in userVouchers" :key="voucher.id">
                                                <div class="border border-gray-200 rounded-xl p-4 flex flex-col sm:flex-row gap-4 justify-between items-center hover:border-blue-300 hover:bg-blue-50 transition-colors group mb-3">
                                                    <div class="flex-1">
                                                        <div class="flex items-center gap-2 mb-1">
                                                            <span class="bg-blue-100 text-blue-800 text-xs font-semibold px-2.5 py-0.5 rounded" x-text="voucher.promo_type_id == 3 ? 'Voucher Khusus' : 'Diskon'"></span>
                                                            <span class="text-xs text-gray-500 font-mono" x-text="voucher.code"></span>
                                                        </div>
                                                        <h4 class="font-bold text-gray-900 text-lg" x-text="voucher.name"></h4>
                                                        <p class="text-sm text-gray-600 line-clamp-1" x-text="voucher.description"></p>
                                                        <p class="text-xs text-gray-500 mt-1">
                                                            Berlaku untuk: <span class="font-medium text-gray-700" x-text="formatServiceTypes(voucher.service_types)"></span>
                                                            <span class="mx-1">&middot;</span>
                                                            Exp: <span class="font-medium text-gray-700" x-text="formatExpiry(voucher.end_date)"></span>
                                                        </p>
                                                    </div>
                                                    <div class="flex flex-col gap-1 items-end shrink-0 w-full sm:w-auto">
                                                        <p x-show="summary.subtotal < voucher.min_transaction" class="text-xs text-red-500 font-medium">Min. Trx: Rp <span x-text="formatPrice(voucher.min_transaction)"></span></p>
                                                        <button type="button" @click="promoCode = voucher.code; showPromoModal = false; applyPromoCode()" 
                                                                :disabled="summary.subtotal < voucher.min_transaction"
                                                                :class="summary.subtotal < voucher.min_transaction ? 'bg-gray-400 cursor-not-allowed' : 'bg-blue-600 hover:bg-blue-700'"
                                                                class="text-white font-semibold py-2 px-6 rounded-lg transition-colors w-full sm:w-auto">
                                                            Gunakan
                                                        </button>
                                                    </div>
                                                </div>
                                            </template>
                                        </div>
                                        
                                    </div>
                                </div>
                            </div>
                        </div>

                    {{-- Loading Overlay saat Auto Resume Checkout setelah login Google --}}
                    <div x-show="isResumingCheckout" x-cloak class="fixed inset-0 z-[120] bg-white/95 backdrop-blur-md flex flex-col items-center justify-center p-6 text-center">
                        <div class="relative w-16 h-16 mb-4">
                            <div class="w-16 h-16 border-4 border-orange-200 border-t-orange-600 rounded-full animate-spin"></div>
                        </div>
                        <h3 class="text-xl font-bold text-gray-800 mb-1">Menyiapkan Pembayaran...</h3>
                        <p class="text-sm text-gray-600 max-w-sm">Login Google berhasil. Sedang memproses pesanan Anda dan membuka Midtrans, mohon tunggu sebentar...</p>
                    </div>

                </div>
            </div>

        </div>
    </div>
</div>

{{-- Alpine.js - Load once saja, cek dulu apakah sudah ada --}}
<script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>

{{-- Midtrans Snap JS --}}
@if(config('midtrans.is_production'))
    {{-- PRODUCTION --}}
    <script type="text/javascript" 
            src="https://app.midtrans.com/snap/snap.js" 
            data-client-key="{{ config('midtrans.client_key') }}">
    </script>
    <script>console.log('✅ Midtrans PRODUCTION mode aktif');</script>
@else
    {{-- SANDBOX (fallback) --}}
    <script type="text/javascript" 
            src="https://app.sandbox.midtrans.com/snap/snap.js" 
            data-client-key="{{ config('midtrans.client_key') }}">
    </script>
    <script>console.warn('⚠️ Midtrans SANDBOX mode aktif (development only)');</script>
@endif

<script>
function enhancedBookingForm() {
    return {
        // Form States
        city: '',
        location: '',
        selectedRoomType: '',
        selectedRoom: '',
        quantity: '',
        numPeople: '',
        bookingDate: '',
        startTime: '',
        startTimeError: '',
        namaLengkap: @json($user?->name ?? ''),
        email: @json($user?->email ?? ''),
        phone: @json($user?->telephone ?? ''),
        isLoggedIn: @json(auth()->check()),
        showGoogleAuthModal: @json(!auth()->check() && ($errors->has('email') || $errors->has('password') || $errors->has('name'))),
        statusPkp: 'Non PKP',
        nik: '',
        identityType: 'ktp',
        companyName: '',
        entityType: 'pt',
        companyCoreName: '',
        companyAddress: '',
        representativePosition: '',
        npwp: '',
        businessField: '',
        contractDate: '',
        notes: '',
        
        // Room Type Specific
        privateOfficeDuration: '',
        privateOfficeInstallmentCount: 1,
        virtualOfficePackage: '',
        virtualOfficeDuration: '', 
        virtualOfficeMonths: 1, 
        virtualOfficeYears: 1,
        coworkingHours: 1,
        coworkingPass: '',
        eventDuration: '',
        eventCoffeeBreak: '',
        meetingDuration: '',
        meetingCoffeeBreak: '',
        customMeetingHours: '',
        sharingRoomDuration: '',
        coworkingMonths: 1,
        
        // Data from Backend
        cities: [],
        locations: [],
        availableRooms: [],
        roomDetails: null,
        servicePriceDetails: {},
        servicePrices: [], 
        eventSpacePrices: [],
        highlightCategories: [],          
        selectedCategoryId: null,         
        filteredServicePrices: [],
        
        // Room Types
        roomTypes: ['Virtual Office', 'Private Office', 'Meeting Room', 'Event Space', 'Coworking Space', 'Sharing Room'],
        branchServiceAvailability: {},

        // Pop Up Modal Information States (Pengganti browser alert)
        showInfoModal: false,
        infoModalTitle: 'Informasi',
        infoModalMessage: '',
        infoModalType: 'warning', // 'warning', 'info', 'error', 'success'
        infoModalBtnText: 'Tutup',
        infoModalRedirectUrl: null,

        openInfoModal(message, title = 'Informasi', type = 'warning', btnText = 'Tutup', redirectUrl = null) {
            this.infoModalTitle = title;
            this.infoModalMessage = message;
            this.infoModalType = type;
            this.infoModalBtnText = btnText;
            this.infoModalRedirectUrl = redirectUrl;
            this.showInfoModal = true;
        },

        closeInfoModal() {
            this.showInfoModal = false;
            if (this.infoModalRedirectUrl) {
                window.location.href = this.infoModalRedirectUrl;
            }
        },

        // Cek apakah layanan dinonaktifkan di cabang tertentu
        isServiceUnavailable(roomTypeName) {
            if (!this.location) return false;
            const service = this.branchServiceAvailability[roomTypeName];
            return service ? !service.available : false;
        },

        // Ambil alasan penonaktifan layanan di cabang
        getServiceUnavailableReason(roomTypeName) {
            if (!this.location) return '';
            const service = this.branchServiceAvailability[roomTypeName];
            return (service && service.reason) ? service.reason : 'Layanan tidak tersedia di cabang ini';
        },

        // Muat status ketersediaan layanan untuk lokasi cabang terpilih
        async loadBranchServiceAvailability() {
            if (!this.location) {
                this.branchServiceAvailability = {};
                return;
            }
            try {
                const response = await fetch(`/room-types?location_id=${encodeURIComponent(this.location)}`);
                if (!response.ok) return;
                const result = await response.json();
                if (result.success && Array.isArray(result.data)) {
                    const map = {};
                    result.data.forEach(item => {
                        map[item.name] = {
                            available: item.is_available,
                            reason: item.reason
                        };
                    });
                    this.branchServiceAvailability = map;

                    // Jika tipe ruangan yang sedang dipilih saat ini dinonaktifkan di cabang ini
                    if (this.selectedRoomType && this.isServiceUnavailable(this.selectedRoomType)) {
                        this.openInfoModal(
                            `Mohon maaf untuk sekarang ${this.selectedRoomType} sedang tidak bisa di akses untuk sementara waktu.`,
                            'Layanan Tidak Tersedia',
                            'warning'
                        );
                        this.clearSelectedService();
                    }
                }
            } catch (error) {
                console.error('❌ Error loading branch service availability:', error);
            }
        },
        
        // Coworking Passes
        coworkingPasses: [],
        
        // UI States
        showSummary: false,
        isSubmitting: false,
        isResumingCheckout: false,
        capacityWarning: '',
        
        // Summary
        summary: {
            subtotal: 0,
            adminFee: 0,
            deposit: 0,
            total: 0,
            details: ''
        },
        summaryLastUpdated: null,
        summaryJustUpdated: false,
        summaryUpdateTimer: null,
        isRecalculating: false,
        
        availableLunches: [],
        selectedLunchOption: '',        
        lunchQuantity: 1,                
        lunchTotal: 0,                  
        showLunchOptions: false,        
        selectedLunches: [],           
        
        // Promo Code States
        eligibleBonuses: [],
        selectedBonusId: null,
        bonusManuallyCleared: false,
        showBonusModal: false,
        promoCode: '',
        appliedPromo: null,
        isApplyingPromo: false,
        promoMessage: '',
        promoError: false,
        showPromoModal: false,
        userVouchers: @json($user ? $user->promos : []),
        publicPromos: @json($publicPromos ?? []),
        
        // update when choose private office & virtual office
        get isBusinessService() {
            return ['Private Office', 'Virtual Office'].includes(this.selectedRoomType);
        },
        
        get nameLabel() {
            return this.isBusinessService ? 'Nama Direktur' : 'Nama Lengkap';
        },
        
        get phoneLabel() {
            return this.isBusinessService ? 'Nomor Telepon Direktur' : 'Nomor Telepon';
        },
        
        get namePlaceholder() {
            return this.isBusinessService ? 'Masukkan nama direktur' : 'Masukkan nama lengkap';
        },
        
        get phonePlaceholder() {
            return this.isBusinessService ? 'Contoh: 081234567890' : 'Contoh: 081234567890';
        },

        get identityLabel() {
            return {
                ktp: 'Nomor KTP (NIK)',
                sim: 'Nomor SIM',
                passport: 'Nomor Paspor',
            }[this.identityType] || 'Nomor Identitas';
        },

        get identityPlaceholder() {
            return {
                ktp: 'Masukkan 16 digit NIK (KTP)',
                sim: 'Masukkan Nomor SIM',
                passport: 'Contoh: A1234567',
            }[this.identityType] || 'Nomor Identitas';
        },

        get entityPrefix() {
            const prefixes = {
                'pt': 'PT',
                'cv': 'CV',
                'pt_perorangan': 'PT Perorangan',
                'koperasi': 'Koperasi',
                'persekutuan_perdata': 'Persekutuan Perdata',
                'firma': 'Firma',
                'perorangan': '',
            };
            return prefixes[this.entityType] || '';
        },

        get fullCompanyName() {
            if (this.selectedRoomType === 'Virtual Office' || this.selectedRoomType === 'Private Office') {
                const core = (this.companyCoreName || '').trim();
                if (!core) {
                    return this.selectedRoomType === 'Private Office' ? (this.namaLengkap || '') : '';
                }
                return (this.entityPrefix && this.entityType !== 'perorangan') ? `${this.entityPrefix} ${core}` : core;
            }
            return (this.companyName || '').trim();
        },

        // Load cities from Backend
        async loadCities() {
            try {
                const response = await fetch('/cities');
                
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                }
                
                const result = await response.json();
                
                // Check API success flag
                if (!result.success) {
                    throw new Error(result.message || 'Failed to load cities');
                }
                
                // Extract data from response
                this.cities = result.data || [];
                
            } catch (error) {
                console.error('❌ Error loading cities:', error);
                
                // User-friendly fallback
                this.cities = [
                    { id: 1, name: 'Surabaya' },
                    { id: 2, name: 'Jakarta' },
                    { id: 3, name: 'Bandung' }
                ];
                
                // Optional: Show toast notification if you implement it
                // this.toast('Menggunakan data kota default', 'warning');
            }
        },

        clearSelectedService() {
            this.selectedRoomType = '';
            this.resetRoomSpecificFields();
            this.showSummary = false;
        },

        // Load Locations based on City
        async onCityChange() {
            this.location = '';
            this.locations = [];
            this.availableRooms = [];
            this.selectedRoom = '';
            this.branchServiceAvailability = {};
            this.clearSelectedService();
            
            if (!this.city) return;
            
            try {
                const response = await fetch(`/locations?city_id=${this.city}`);
                
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                }
                
                const result = await response.json();
                
                if (!result.success) {
                    throw new Error(result.message || 'Failed to load locations');
                }
                
                this.locations = result.data || [];
                
                // Check if no locations found
                if (result.count === 0) {
                    this.openInfoModal('Tidak ada lokasi tersedia untuk kota ini', 'Lokasi Tidak Ditemukan', 'info');
                }
                
            } catch (error) {
                console.error('❌ Error loading locations:', error);
                this.openInfoModal('Gagal memuat lokasi: ' + error.message, 'Gagal Memuat Lokasi', 'error');
                this.locations = [];
            }
        },

        // Load Available Rooms based on Location and Room Type
        async onLocationChange() {
            this.availableRooms = [];
            this.selectedRoom = '';
            this.availableLunches = [];
            this.selectedLunchOption = '';
            this.lunchQuantity = 1;
            this.lunchTotal = 0;
            
            if (!this.location) {
                this.branchServiceAvailability = {};
                this.clearSelectedService();
                return;
            }

            // 🏬 Muat status ketersediaan layanan untuk cabang ini
            await this.loadBranchServiceAvailability();

            // 🖼️ Muat foto room card sesuai lokasi cabang yang dipilih
            this.loadRoomCardPhotos();

            // Load lunch options untuk location baru
            await this.loadLunchOptions();

            // 🏢 Muat ulang tarif sesuai cabang yang dipilih (prioritas cabang -> global -> default Merr)
            await Promise.all([
                this.fetchEventSpacePrices(),
                this.fetchCoworkingPasses(),
            ]);

            if (this.selectedRoomType === 'Virtual Office') {
                await this.fetchServicePrices();
                this.calculatePrice();
            } else if (['Event Space', 'Coworking Space', 'Meeting Room'].includes(this.selectedRoomType)) {
                this.calculatePrice();
            }
            
            // Only load rooms for Private Office and Meeting Room
            if (!['Private Office', 'Meeting Room', 'Sharing Room'].includes(this.selectedRoomType)) return;
            
            // ✅ PASTIKAN: Hanya load rooms jika tanggal & waktu sudah dipilih
            if (this.bookingDate && this.startTime) {
                await this.loadAvailableRooms();
            } else {
                console.log('⏳ Menunggu input tanggal dan waktu...');
                this.availableRooms = [];
            }
        },
    
        // Cek apakah tanggal, waktu mulai, durasi sewa, dan jumlah sudah lengkap sebelum memilih ruangan
        isRoomSelectionReady() {
            if (!this.location || !this.bookingDate || !this.startTime) {
                return false;
            }
            if (this.selectedRoomType === 'Private Office') {
                return Boolean(this.privateOfficeDuration) && Number(this.quantity) >= 1;
            }
            if (this.selectedRoomType === 'Meeting Room') {
                if (!this.meetingDuration) return false;
                if (this.meetingDuration === 'custom') {
                    return Number(this.customMeetingHours) >= 1;
                }
                if (['daily', 'weekly', 'monthly'].includes(this.meetingDuration)) {
                    return Number(this.quantity) >= 1;
                }
                return true;
            }
            if (this.selectedRoomType === 'Sharing Room') {
                return Boolean(this.sharingRoomDuration) && Number(this.quantity) >= 1;
            }
            return true;
        },

        // ✅ FUNCTION BARU: Load rooms dengan parameter tanggal, waktu & durasi
        loadAvailableRooms() {
            if (!this.isRoomSelectionReady() || !this.selectedRoomType) {
                this.availableRooms = [];
                this.selectedRoom = '';
                this.roomDetails = null;
                this.servicePriceDetails = {};
                return;
            }

            let durationHours = 1;
            const qty = Number(this.quantity) || 1; // jumlah hari/minggu/bulan/tahun

            if (this.selectedRoomType === 'Meeting Room') {
                if (this.meetingDuration === 'custom') {
                    durationHours = Number(this.customMeetingHours) || 1;
                } else if (this.meetingDuration === '1h') {
                    durationHours = 1;
                } else if (this.meetingDuration === '4h') {
                    durationHours = 4;
                } else if (this.meetingDuration === '8h') {
                    durationHours = 8;
                } else if (this.meetingDuration === 'daily') {
                    durationHours = 24 * qty;
                } else if (this.meetingDuration === 'weekly') {
                    durationHours = 24 * 7 * qty;
                } else if (this.meetingDuration === 'monthly') {
                    durationHours = 24 * 30 * qty;
                }
            } else if (this.selectedRoomType === 'Private Office') {
                if (this.privateOfficeDuration === 'hourly') {
                    durationHours = Number(this.quantity) || 1;
                } else if (this.privateOfficeDuration === 'daily') {
                    durationHours = 24 * qty;
                } else if (this.privateOfficeDuration === 'weekly') {
                    durationHours = 24 * 7 * qty;
                } else if (this.privateOfficeDuration === 'monthly') {
                    durationHours = 24 * 30 * qty;
                } else if (this.privateOfficeDuration === 'yearly') {
                    durationHours = 24 * 365 * qty;
                }
            } else if (this.selectedRoomType === 'Sharing Room') {
                if (this.sharingRoomDuration === 'monthly') {
                    durationHours = 24 * 30 * qty;
                } else if (this.sharingRoomDuration === 'yearly') {
                    durationHours = 24 * 365 * qty;
                }
            }

            this.isLoadingRooms = true;

            const url = '/rooms?location_id=' + this.location +
                        '&room_type=' + encodeURIComponent(this.selectedRoomType) +
                        '&booking_date=' + this.bookingDate +
                        '&start_time=' + this.startTime +
                        '&duration_hours=' + durationHours;

            return fetch(url)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('HTTP ' + response.status);
                    }
                    return response.json();
                })
                .then(data => {
                    this.availableRooms = data.data || [];

                    // ✅ FIX STALE/RACE: kalau ruangan yang sedang dipilih sudah tidak
                    // tersedia (booked/occupied) setelah tanggal/waktu berubah, reset pilihan.
                    if (this.selectedRoom) {
                        const stillSelectable = this.availableRooms.some(
                            room => String(room.id) === String(this.selectedRoom) && room.is_selectable
                        );
                        if (!stillSelectable) {
                            this.selectedRoom = '';
                            this.roomDetails = null;
                            this.servicePriceDetails = {};
                        }
                    }
                })
                .catch(() => {
                    this.availableRooms = [];
                })
                .finally(() => {
                    this.isLoadingRooms = false;
                });
        },
        
        getMinStartTime() {
            if (!this.bookingDate) return '';
            
            const today = new Date().toISOString().split('T')[0];
            if (this.bookingDate === today) {
                const now = new Date();
                // Tambah 1 jam dari sekarang untuk beri buffer
                now.setHours(now.getHours() + 1);
                const hours = String(now.getHours()).padStart(2, '0');
                const minutes = String(now.getMinutes()).padStart(2, '0');
                return `${hours}:${minutes}`;
            }
            
            return '00:00';
        },
        
        validateStartTime() {
            this.startTimeError = '';
            
            if (!this.bookingDate || !this.startTime) return;
            
            const today = new Date().toISOString().split('T')[0];
            if (this.bookingDate === today) {
                const now = new Date();
                const selected = new Date(`${today}T${this.startTime}`);
                
                // Beri tolerance 30 menit
                const timeDiff = (selected - now) / (1000 * 60); // difference in minutes
                
                if (timeDiff < -30) { // Jika lebih dari 30 menit yang lalu
                    this.startTimeError = 'Tidak bisa memilih waktu yang sudah lewat';
                    this.startTime = '';
                    return;
                }
            }
            
            this.loadAvailableRooms();
        },
        
        async onLunchOptionChange() {
            if (this.selectedLunchOption) {
                this.lunchQuantity = 1; // Reset quantity to 1
                this.calculateLunchTotal();
            } else {
                this.lunchTotal = 0;
            }
            this.calculatePrice(); // Recalculate overall price
        },
        
        // ✅ LOAD LUNCH OPTIONS
        async loadLunchOptions() {
            if (!this.location) {
                this.availableLunches = [];
                return;
            }
        
            try {
                const response = await fetch(`/lunch-options/location/${this.location}`);
        
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
        
                const result = await response.json();
        
                if (result.success) {
                    this.availableLunches = result.data;
                } else {
                    this.availableLunches = [];
                }
        
            } catch (error) {
                this.availableLunches = [];
        
                try {
                    const fallbackResponse = await fetch('/lunch-options');
                    const fallbackResult = await fallbackResponse.json();
        
                    if (fallbackResult.success) {
                        this.availableLunches = fallbackResult.data;
                    }
                } catch (fallbackError) {
                    this.availableLunches = [];
                }
            }
        },
        
        // ✅ GET SELECTED LUNCH NAME
        getSelectedLunchName() {
            if (!this.selectedLunchOption) return '';
            const lunch = this.availableLunches.find(l => l.id == this.selectedLunchOption);
            return lunch ? lunch.name : '';
        },

        // ✅ GET SELECTED LUNCH PRICE
        getSelectedLunchPrice() {
            if (!this.selectedLunchOption) return 0;
            const lunch = this.availableLunches.find(l => l.id == this.selectedLunchOption);
            return lunch ? lunch.price : 0;
        },

        // ✅ CLEAR LUNCH SELECTION
        clearLunchSelection() {
            this.selectedLunchOption = '';
            this.lunchQuantity = 1;
            this.lunchTotal = 0;
            this.calculatePrice(); // Recalculate overall price
        },

        // ✅ TOGGLE LUNCH SECTION (untuk compatibility)
        toggleLunchOptions() {
            this.showLunchOptions = !this.showLunchOptions;
        },

        // Select Room Type
        selectRoomType(roomType) {
            if (!this.city) {
                this.openInfoModal(
                    'Pilih kota terlebih dahulu sebelum memilih jenis layanan.',
                    'Perhatian',
                    'warning'
                );
                return;
            }
            if (!this.location) {
                this.openInfoModal(
                    'Pilih detail lokasi terlebih dahulu sebelum memilih jenis layanan.',
                    'Perhatian',
                    'warning'
                );
                return;
            }
            if (this.isServiceUnavailable(roomType)) {
                this.openInfoModal(
                    `Mohon maaf untuk sekarang ${roomType} sedang tidak bisa di akses untuk sementara waktu.`,
                    'Layanan Tidak Tersedia',
                    'warning'
                );
                return;
            }
            this.selectedRoomType = roomType;
            this.resetRoomSpecificFields();
            this.showSummary = false;
            
            // 🆕 RESET FILTER STATE UNTUK VIRTUAL OFFICE
            this.selectedCategoryId = null;
            this.filteredServicePrices = [];
            this.highlightCategories = [];
            
            // 🆕 LOAD SERVICE PRICES JIKA VIRTUAL OFFICE
            if (roomType === 'Virtual Office') {
                this.fetchServicePrices(); // ✅ Load semua paket tanpa filter
            }
            
            // Load rooms if applicable
            if (this.location && ['Private Office', 'Meeting Room', 'Sharing Room'].includes(roomType)) {
                this.onLocationChange();
            }
            this.$dispatch('room-type-selected', { roomType: roomType });

            // 🖼️ Muat foto room card dari database (per cabang + tipe ruangan)
            this.loadRoomCardPhotos();
        },

        // 🖼️ Muat foto untuk Room Card dari database berdasarkan
        // lokasi cabang + tipe ruangan (+ room spesifik bila ada).
        // Kirim event ke komponen roomcard. Jika belum ada data di DB,
        // roomcard otomatis memakai gambar default.
        async loadRoomCardPhotos() {
            if (!this.selectedRoomType) return;

            // Lokasi belum dipilih → tampilkan gambar default (kirim kosong)
            if (!this.location) {
                this.$dispatch('room-card-photos', {
                    roomType: this.selectedRoomType,
                    images: []
                });
                return;
            }

            try {
                let url = `/room-photos?location_id=${encodeURIComponent(this.location)}`
                        + `&room_type=${encodeURIComponent(this.selectedRoomType)}`;

                if (this.selectedRoom) {
                    url += `&room_id=${encodeURIComponent(this.selectedRoom)}`;
                }

                const response = await fetch(url);
                const result = await response.json();

                const images = (result && result.success && Array.isArray(result.data))
                    ? result.data
                    : [];

                this.$dispatch('room-card-photos', {
                    roomType: this.selectedRoomType,
                    images: images
                });
            } catch (error) {
                console.error('❌ Error loading room card photos:', error);
                // Fallback ke gambar default
                this.$dispatch('room-card-photos', {
                    roomType: this.selectedRoomType,
                    images: []
                });
            }
        },

        // Get Room Details
        async onRoomChange() {
            if (!this.selectedRoom) {
                this.roomDetails = null;
                this.servicePriceDetails = {};
                // Kembali ke foto level lokasi + tipe (tanpa room spesifik)
                this.loadRoomCardPhotos();
                await this.refreshSummaryIfActive();
                return;
            }
        
            this.isRecalculating = true;
            try {
                const response = await fetch(`/rooms/${this.selectedRoom}`);
        
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                }
        
                const result = await response.json();
        
                if (!result.success) {
                    throw new Error(result.message || 'Failed to load room details');
                }
        
                this.roomDetails = result.data;
                this.validateCapacity();

                // 🖼️ Muat foto room card khusus ruangan yang dipilih (fallback lokasi+tipe)
                this.loadRoomCardPhotos();

                if (this.roomDetails.images && this.roomDetails.images.length > 0) {
                    this.$dispatch('room-images-loaded', { 
                        roomType: this.selectedRoomType,
                        images: this.roomDetails.images,
                        benefits: this.roomDetails.benefits || this.getRoomBenefits()
                    });
                }
        
                if (this.selectedRoomType || this.selectedService) {
                    await this.fetchServicePrice();
                }

                // ✅ Reload harga baru di Ringkasan Pemesanan secara real-time
                await this.refreshSummaryIfActive();
        
            } catch (error) {
                this.openInfoModal('Gagal memuat detail ruangan: ' + error.message, 'Gagal Memuat Data', 'error');
                this.roomDetails = null;
            } finally {
                this.isRecalculating = false;
            }
        },
        
        getRoomDetails() {
            if (!this.roomDetails) return '';
            
            return this.roomDetails.full_description || 
                   `Lantai ${this.roomDetails.floor} - ${this.roomDetails.size_m2}m² - Kapasitas ${this.roomDetails.capacity} orang`;
        },
        
        // ✅ Helper function untuk generate benefits dari room details
        getRoomBenefits() {
            if (!this.roomDetails) return [];
            
            const benefits = [];
            
            if (this.roomDetails.capacity) {
                benefits.push(`Kapasitas hingga ${this.roomDetails.capacity} orang`);
            }
            
            if (this.roomDetails.size_m2) {
                benefits.push(`Luas ruangan ${this.roomDetails.size_m2} m²`);
            }
            
            if (this.roomDetails.floor) {
                benefits.push(`Terletak di lantai ${this.roomDetails.floor}`);
            }
            
            // Tambahkan benefit default
            benefits.push('Fasilitas premium dengan standar internasional');
            
            return benefits;
        },

        // Validate Capacity
        validateCapacity() {
            this.capacityWarning = '';
        
            if (!this.numPeople || !this.roomDetails) return;
        
            const qty = parseInt(this.numPeople);
            const capacity = parseInt(this.roomDetails.capacity);
        
            if (qty > capacity) {
                this.capacityWarning = `⚠️ Jumlah orang melebihi kapasitas ruangan (max: ${capacity} orang)`;
            }
        },
        
        //Helper untuk cek kapan input quantity (hari/minggu/bulan) muncul
        shouldShowPeopleInput() {
            if (this.selectedRoomType === 'Private Office') {
                return ['hourly', 'daily', 'weekly', 'monthly', 'yearly'].includes(this.privateOfficeDuration);
            }
            if (this.selectedRoomType === 'Meeting Room') {
                return ['1h', '4h', '8h', 'custom', 'daily', 'weekly', 'monthly'].includes(this.meetingDuration);
            }
            if (this.selectedRoomType === 'Event Space') {
                return ['4h', '8h', 'daily', 'weekly', 'monthly'].includes(this.eventDuration);
            }
        
            // ✅ Tambahkan Coworking
            if (this.selectedRoomType === 'Coworking Space') {
                return true; // selalu tampil
            }
            
            if (this.selectedRoomType === 'Sharing Room') {
                return ['monthly', 'yearly'].includes(this.sharingRoomDuration);
            }

            return false;
        },
        
        //Helper untuk cek kapan input quantity (hari/minggu/bulan) muncul
        shouldShowQuantityInput() {
            if (this.selectedRoomType === 'Private Office') {
                return ['hourly','daily', 'weekly', 'monthly', 'yearly'].includes(this.privateOfficeDuration);
            }
            if (this.selectedRoomType === 'Meeting Room') {
                return ['daily', 'weekly', 'monthly'].includes(this.meetingDuration);
            }
            if (this.selectedRoomType === 'Event Space') {
                return ['daily', 'weekly', 'monthly'].includes(this.eventDuration);
            }
            if (this.selectedRoomType === 'Sharing Room') {
                return ['monthly', 'yearly'].includes(this.sharingRoomDuration);
            }
            return false;
        },

        // Helper: Get quantity label
        getQuantityLabel() {
            if (this.selectedRoomType === 'Private Office') {
                if (this.privateOfficeDuration === 'hourly') return 'Jumlah Jam';
                if (this.privateOfficeDuration === 'daily') return 'Jumlah Hari';
                if (this.privateOfficeDuration === 'weekly') return 'Jumlah Minggu';
                if (this.privateOfficeDuration === 'monthly') return 'Jumlah Bulan';
                if (this.privateOfficeDuration === 'yearly') return 'Jumlah Tahun';
            }
        
            if (this.selectedRoomType === 'Meeting Room') {
                const durationMap = {
                    daily: 'Jumlah Hari',
                    weekly: 'Jumlah Minggu',
                    monthly: 'Jumlah Bulan'
                };
        
                if (['daily', 'weekly', 'monthly'].includes(this.meetingDuration)) {
                    return durationMap[this.meetingDuration];
                }
                return '';
            }
        
            // 🆕 Tambahkan Event Space
            if (this.selectedRoomType === 'Event Space') {
                const durationMap = {
                    daily: 'Jumlah Hari',
                    weekly: 'Jumlah Minggu',
                    monthly: 'Jumlah Bulan'
                };
        
                if (['daily', 'weekly', 'monthly'].includes(this.eventDuration)) {
                    return durationMap[this.eventDuration];
                }
                return '';
            }
            
            if (this.selectedRoomType === 'Sharing Room') {
                const map = {
                    monthly: 'Jumlah Bulan',
                    yearly: 'Jumlah Tahun'
                };
                return map[this.sharingRoomDuration] || '';
            }
            return 'Jumlah Orang';
        },

        getQuantityPlaceholder() {
            if (this.selectedRoomType === 'Private Office') {
                if (this.privateOfficeDuration === 'hourly') return 'Masukkan jumlah jam';
                if (this.privateOfficeDuration === 'daily') return 'Masukkan jumlah hari';
                if (this.privateOfficeDuration === 'weekly') return 'Masukkan jumlah minggu';
                if (this.privateOfficeDuration === 'monthly') return 'Masukkan jumlah bulan';
                if (this.privateOfficeDuration === 'yearly') return 'Masukkan jumlah tahun';
            }
        
            if (this.selectedRoomType === 'Meeting Room') {
                if (this.meetingDuration === 'daily') return 'Masukkan jumlah hari';
                if (this.meetingDuration === 'weekly') return 'Masukkan jumlah minggu';
                if (this.meetingDuration === 'monthly') return 'Masukkan jumlah bulan';
            }
        
            // 🆕 Tambahkan Event Space
            if (this.selectedRoomType === 'Event Space') {
                if (this.eventDuration === 'daily') return 'Masukkan jumlah hari';
                if (this.eventDuration === 'weekly') return 'Masukkan jumlah minggu';
                if (this.eventDuration === 'monthly') return 'Masukkan jumlah bulan';
            }
            
            if (this.selectedRoomType === 'Sharing Room') {
                return this.sharingRoomDuration === 'monthly'
                    ? 'Masukkan jumlah bulan'
                    : 'Masukkan jumlah tahun';
            }
        
            return 'Masukkan jumlah orang';
        },

        // Helper: Check if needs booking date
        needsBookingDate() {
            return true;
        },

        // Helper: Get today's date
        getTodayDate() {
            return new Date().toISOString().split('T')[0];
        },

        // Reset room-specific fields
        resetRoomSpecificFields() {
            this.selectedRoom = '';
            this.quantity = '';
            this.privateOfficeDuration = '';
            this.virtualOfficePackage = '';
            this.virtualOfficeDuration = ''; 
            this.virtualOfficeMonths = 1;    
            this.virtualOfficeYears = 1;
            this.coworkingPass = '';
            this.eventDuration = '';
            this.eventCoffeeBreak = '';
            this.meetingDuration = '';
            this.meetingCoffeeBreak = '';
            this.capacityWarning = '';
        },

        // Calculate Price
        async calculatePrice() {
            let roomSubtotal = 0; // ✅ Pisahkan subtotal untuk layanan
            let lunchSubtotal = this.lunchTotal; // ✅ Subtotal lunch terpisah
            let details = '';
        
            try {
                // Segarkan bonus meeting eligible sebelum menghitung diskon (semua jalur).
                await this.refreshMeetingBonus();

                switch (this.selectedRoomType) {
                    case 'Virtual Office':
                        roomSubtotal = this.calculateVirtualOfficePrice();
                        details = this.getVirtualOfficeDetails();
                        break;
                    case 'Private Office':
                        roomSubtotal = this.calculatePrivateOfficePrice();
                        details = this.getPrivateOfficeDetails();
                        break;
                    case 'Meeting Room':
                        roomSubtotal = await this.calculateMeetingRoomPrice(); 
                        details = this.getMeetingRoomDetails();
                        break;
                    case 'Event Space':
                        roomSubtotal = this.calculateEventSpacePrice();
                        details = this.getEventSpaceDetails();
                        break;
                    case 'Coworking Space':
                        roomSubtotal = this.calculateCoworkingPrice();
                        details = this.getCoworkingDetails();
                        break;
                    case 'Sharing Room':
                        roomSubtotal = this.calculateSharingRoomPrice();
                        details = this.getSharingRoomDetails();
                        break;
                }
        
                // ✅ TOTAL SUBTOTAL = Room Subtotal + Lunch Subtotal
                const totalSubtotal = roomSubtotal + lunchSubtotal;
                
                // Promo: hitung diskon berdasarkan promo yang sedang aktif
                let promoDiscount = 0;
                if (this.appliedPromo) {
                    if (this.appliedPromo.discount_type === 'percentage') {
                        promoDiscount = totalSubtotal * (this.appliedPromo.discount_value / 100);
                    } else {
                        promoDiscount = Number(this.appliedPromo.discount_value) || 0;
                    }
                    promoDiscount = Math.min(promoDiscount, totalSubtotal);
                }

                // Bonus meeting (voucher VO): diskon = jam_tertutup × harga/jam ruang.
                let bonusDiscount = 0;
                if (this.selectedRoomType === 'Meeting Room' && this.selectedBonusId) {
                    const b = this.eligibleBonuses.find(x => x.bonus_id === this.selectedBonusId);
                    const hours = this.meetingHoursValue();
                    if (b && hours > 0 && roomSubtotal > 0) {
                        const covered = Math.min(Number(b.remaining_this_month) || 0, hours);
                        bonusDiscount = Math.min(roomSubtotal, Math.round(roomSubtotal * covered / hours));
                    }
                }

                // Diskon gabungan (promo + bonus), dibatasi subtotal — mengikuti server.
                const combinedDiscount = Math.min(totalSubtotal, promoDiscount + bonusDiscount);
                const subtotalAfterDiscount = totalSubtotal - combinedDiscount;
                const adminFee = subtotalAfterDiscount * 0.10;
                const deposit = this.calculateDeposit(subtotalAfterDiscount);
                let total = subtotalAfterDiscount + deposit;
                let totalContract = total;
                let remainingAmount = 0;

                // Khusus Private Office Tahunan dengan skema termin (> 1 termin)
                if (this.isPrivateOfficeYearlyInstallment()) {
                    const firstSched = this.privateOfficeSchedule[0];
                    total = firstSched.amount; // Yang ditagihkan saat checkout adalah Termin 1 + Deposit
                    totalContract = subtotalAfterDiscount + deposit;
                    remainingAmount = totalContract - total;
                }

                this.summary = {
                    roomSubtotal,        // ✅ Subtotal untuk layanan saja
                    lunchTotal: lunchSubtotal, // ✅ Subtotal untuk lunch saja
                    subtotal: totalSubtotal,// ✅ Total subtotal (room + lunch)
                    promoDiscount,
                    bonusDiscount,
                    adminFee,
                    deposit,
                    total,
                    totalContract,
                    remainingAmount,
                    details
                };
        
                return true;
            } catch (error) {
                console.error('Error calculating price:', error);
                this.openInfoModal('Terjadi kesalahan dalam perhitungan harga', 'Kesalahan Perhitungan', 'error');
                return false;
            }
        },

        // Init function
        async init() {
            // Gabungkan initForm() ke sini — fix bug dual init
            await this.loadCities();
            await this.fetchServicePrices();
            await this.fetchCoworkingPasses();
            await this.fetchEventSpacePrices();
        
            if (this.location) {
                await this.loadLunchOptions();
                await this.loadBranchServiceAvailability();
            }
        
            // ── Watchers: Field MAJOR → auto recalculate summary ──
            const majorFields = [
                'selectedRoomType',
                'location',
                'city',
                'bookingDate',
                'startTime',
                'privateOfficeDuration',
                'virtualOfficePackage',
                'virtualOfficeDuration',
                'virtualOfficeMonths',
                'virtualOfficeYears',
                'coworkingPass',
                'coworkingHours',
                'coworkingMonths',
                'eventDuration',
                'eventCoffeeBreak',
                'meetingDuration',
                'meetingCoffeeBreak',
                'customMeetingHours',
                'sharingRoomDuration',
                'numPeople',
                'quantity',
                'selectedRoom',
                'selectedLunchOption',
                'lunchQuantity',
                'statusPkp',
                'privateOfficeInstallmentCount',
            ];
        
            majorFields.forEach(field => {
                this.$watch(field, () => {
                    // Hanya recalculate jika summary sedang tampil
                    if (this.showSummary) {
                        this.autoRecalculateSummary();
                    }
                });
            });
        
            // ── Watchers: Room availability ──
            this.$watch('bookingDate', (value) => {
                if (value && this.startTime && this.location &&
                    ['Private Office', 'Meeting Room', 'Sharing Room'].includes(this.selectedRoomType)) {
                    this.debouncedLoadRooms();
                }
            });
        
            this.$watch('startTime', (value) => {
                if (value && this.bookingDate && this.location &&
                    ['Private Office', 'Meeting Room', 'Sharing Room'].includes(this.selectedRoomType)) {
                    this.debouncedLoadRooms();
                }
            });
        
            this.$watch('meetingDuration', () => {
                if (this.selectedRoomType === 'Meeting Room' && this.bookingDate && this.startTime) {
                    clearTimeout(this.debounceTimeout);
                    this.loadAvailableRooms();
                }
            });
        
            this.$watch('customMeetingHours', () => {
                if (this.meetingDuration === 'custom' && this.bookingDate && this.startTime) {
                    if (this.isRoomSelectionReady()) {
                        this.debouncedLoadRooms();
                    } else {
                        clearTimeout(this.debounceTimeout);
                        this.loadAvailableRooms();
                    }
                }
            });
        
            this.$watch('privateOfficeDuration', () => {
                if (this.selectedRoomType === 'Private Office' && this.bookingDate && this.startTime) {
                    clearTimeout(this.debounceTimeout);
                    this.loadAvailableRooms();
                }
            });
        
            this.$watch('quantity', () => {
                if (['Private Office', 'Meeting Room', 'Sharing Room'].includes(this.selectedRoomType)) {
                    if (this.isRoomSelectionReady()) {
                        this.debouncedLoadRooms();
                    } else {
                        clearTimeout(this.debounceTimeout);
                        this.loadAvailableRooms();
                    }
                }
            });
        
            this.$watch('sharingRoomDuration', () => {
                if (this.selectedRoomType === 'Sharing Room' && this.bookingDate && this.startTime) {
                    clearTimeout(this.debounceTimeout);
                    this.loadAvailableRooms();
                }
            });

            // Prefill dari showcase / deep link (?city_id=...&location_id=...&room_type=...) atau resume guest checkout
            try {
                const urlParams = new URLSearchParams(window.location.search);
                const isResumeUrl = urlParams.get('resume_checkout') === '1';
                const hasUrlPrefill = ['city_id', 'location_id', 'room_type'].some((key) => {
                    const val = urlParams.get(key);
                    return val !== null && val.trim() !== '';
                });

                if (!isResumeUrl && hasUrlPrefill) {
                    sessionStorage.removeItem('pending_affiliate_booking');
                    await this.applyUrlPrefill(urlParams);
                } else {
                    const savedAffiliateBooking = sessionStorage.getItem('pending_affiliate_booking');

                    if (savedAffiliateBooking) {
                        const parsedData = JSON.parse(savedAffiliateBooking);
                        if (this.isLoggedIn && (parsedData.resume_checkout || isResumeUrl)) {
                            sessionStorage.removeItem('pending_affiliate_booking');
                            if (parsedData.show_summary) {
                                this.isResumingCheckout = true;
                                await this.restoreFormData(parsedData);

                                const ok = await this.calculatePrice();
                                if (this.promoCode) {
                                    await this.applyPromoCode();
                                }
                                this.showSummary = true;

                                if (ok && this.validateForm(true)) {
                                    await this.submitBooking();
                                } else {
                                    this.isResumingCheckout = false;
                                }
                            } else {
                                // Login sebelum membuka ringkasan/bayar: pulihkan pilihan kota/lokasi/layanan tanpa auto-checkout
                                await this.restoreFormData(parsedData);
                            }
                        } else if (!this.isLoggedIn) {
                            await this.restoreFormData(parsedData);
                            if (parsedData.show_summary) {
                                await this.calculatePrice();
                                this.showSummary = true;
                            }
                        }
                    }
                }
            } catch (e) {
                console.error('Resume checkout error:', e);
                this.isResumingCheckout = false;
            }

            window.addEventListener('open-google-modal', () => {
                try {
                    const formData = this.dumpFormData();
                    sessionStorage.setItem('pending_affiliate_booking', JSON.stringify(formData));
                } catch (e) {}
                window.dispatchEvent(new CustomEvent('sync-checkout-auth-prefill', {
                    detail: { name: this.namaLengkap || '', email: this.email || '' }
                }));
                this.showGoogleAuthModal = true;
            });

            window.addEventListener('persist-checkout-state', () => {
                try {
                    sessionStorage.setItem('pending_affiliate_booking', JSON.stringify(this.dumpFormData()));
                } catch (e) {}
            });
        },

        // Dump semua form data ke object untuk persistensi guest sebelum login
        dumpFormData() {
            return {
                resume_checkout: 1,
                show_summary: this.showSummary ? 1 : 0,
                city: this.city,
                location: this.location,
                selectedRoomType: this.selectedRoomType,
                selectedRoom: this.selectedRoom,
                quantity: this.quantity,
                numPeople: this.numPeople,
                bookingDate: this.bookingDate,
                startTime: this.startTime,
                namaLengkap: this.namaLengkap,
                email: this.email,
                phone: this.phone,
                statusPkp: this.statusPkp,
                nik: this.nik,
                identityType: this.identityType,
                companyName: this.companyName,
                entityType: this.entityType,
                companyCoreName: this.companyCoreName,
                companyAddress: this.companyAddress,
                representativePosition: this.representativePosition,
                npwp: this.npwp,
                businessField: this.businessField,
                contractDate: this.contractDate,
                notes: this.notes,
                privateOfficeDuration: this.privateOfficeDuration,
                privateOfficeInstallmentCount: this.privateOfficeInstallmentCount,
                virtualOfficePackage: this.virtualOfficePackage,
                virtualOfficeDuration: this.virtualOfficeDuration,
                virtualOfficeMonths: this.virtualOfficeMonths,
                virtualOfficeYears: this.virtualOfficeYears,
                coworkingHours: this.coworkingHours,
                coworkingPass: this.coworkingPass,
                eventDuration: this.eventDuration,
                eventCoffeeBreak: this.eventCoffeeBreak,
                meetingDuration: this.meetingDuration,
                meetingCoffeeBreak: this.meetingCoffeeBreak,
                customMeetingHours: this.customMeetingHours,
                sharingRoomDuration: this.sharingRoomDuration,
                coworkingMonths: this.coworkingMonths,
                selectedLunches: this.selectedLunches,
                selectedLunchOption: this.selectedLunchOption,
                lunchQuantity: this.lunchQuantity,
                selectedBonusId: this.selectedBonusId,
                promoCode: this.promoCode,
            };
        },

        // Pulihkan form data setelah kembali dari auth
        async restoreFormData(data) {
            if (!data) return;
            this.city = data.city || '';
            if (this.city) await this.onCityChange();

            this.location = data.location || '';
            if (this.location) await this.onLocationChange();

            this.selectedRoomType = data.selectedRoomType || '';
            this.selectedRoom = data.selectedRoom || '';
            this.quantity = data.quantity || '';
            this.numPeople = data.numPeople || '';
            this.bookingDate = data.bookingDate || '';
            this.startTime = data.startTime || '';
            if (data.namaLengkap) this.namaLengkap = data.namaLengkap;
            if (data.phone) this.phone = data.phone;
            this.statusPkp = data.statusPkp || 'Non PKP';
            this.nik = data.nik || '';
            this.identityType = data.identityType || 'ktp';
            this.companyName = data.companyName || '';
            this.entityType = data.entityType || 'pt';
            this.companyCoreName = data.companyCoreName || '';
            this.companyAddress = data.companyAddress || '';
            this.representativePosition = data.representativePosition ?? '';
            this.npwp = data.npwp || '';
            this.businessField = data.businessField || '';
            this.contractDate = data.contractDate || '';
            this.notes = data.notes || '';
            this.privateOfficeDuration = data.privateOfficeDuration || '';
            this.privateOfficeInstallmentCount = data.privateOfficeInstallmentCount || 1;
            this.virtualOfficePackage = data.virtualOfficePackage || '';
            this.virtualOfficeDuration = data.virtualOfficeDuration || '';
            this.virtualOfficeMonths = data.virtualOfficeMonths || 1;
            this.virtualOfficeYears = data.virtualOfficeYears || 1;
            this.coworkingHours = data.coworkingHours || 1;
            this.coworkingPass = data.coworkingPass || '';
            this.eventDuration = data.eventDuration || '';
            this.eventCoffeeBreak = data.eventCoffeeBreak || '';
            this.meetingDuration = data.meetingDuration || '';
            this.meetingCoffeeBreak = data.meetingCoffeeBreak || '';
            this.customMeetingHours = data.customMeetingHours || '';
            this.sharingRoomDuration = data.sharingRoomDuration || '';
            this.coworkingMonths = data.coworkingMonths || 1;
            this.selectedLunches = Array.isArray(data.selectedLunches) ? data.selectedLunches : [];
            this.selectedLunchOption = data.selectedLunchOption || '';
            this.lunchQuantity = data.lunchQuantity || 1;
            if (this.selectedLunchOption && this.lunchQuantity >= 1) {
                const matchedLunch = this.availableLunches.find(l => String(l.id) === String(this.selectedLunchOption));
                if (matchedLunch) {
                    this.lunchTotal = matchedLunch.price * this.lunchQuantity;
                }
            }
            this.selectedBonusId = data.selectedBonusId || null;
            this.promoCode = data.promoCode || '';

            if (this.selectedRoomType === 'Virtual Office' && this.location) {
                await this.fetchServicePrices();
            }

            if (this.selectedRoomType && this.location) {
                this.$dispatch('room-type-selected', { roomType: this.selectedRoomType });
                this.loadRoomCardPhotos();
            }

            if (['Private Office', 'Meeting Room', 'Sharing Room'].includes(this.selectedRoomType) && this.bookingDate && this.startTime) {
                await this.loadAvailableRooms();
                clearTimeout(this.debounceTimeout);
            }

            // Muat detail ruangan (roomDetails) & tarif (servicePriceDetails) setelah restore,
            // agar calculatePrice() saat resume_checkout=1 tidak menghitung roomSubtotal = 0 (422 subtotal mismatch).
            if (['Private Office', 'Meeting Room', 'Sharing Room'].includes(this.selectedRoomType) && this.selectedRoom) {
                await this.onRoomChange();
            }
        },

        // Prefill kota, lokasi cabang, dan jenis layanan dari parameter URL
        async applyUrlPrefill(urlParams) {
            const rawCityId = urlParams.get('city_id');
            const rawLocationId = urlParams.get('location_id');
            const rawRoomType = urlParams.get('room_type');

            if (rawCityId) {
                const matchedCity = this.cities.find(c => String(c.id) === String(rawCityId).trim());
                if (matchedCity) {
                    this.city = String(matchedCity.id);
                    await this.onCityChange();
                }
            }

            if (rawLocationId && this.city) {
                const matchedLocation = this.locations.find(l => String(l.id) === String(rawLocationId).trim());
                if (matchedLocation) {
                    this.location = String(matchedLocation.id);
                    await this.onLocationChange();
                }
            }

            if (rawRoomType && this.city && this.location) {
                const needle = rawRoomType.trim().toLowerCase();
                const matchedRoomType = this.roomTypes.find(rt => String(rt).toLowerCase() === needle);
                if (matchedRoomType && !this.isServiceUnavailable(matchedRoomType)) {
                    this.selectRoomType(matchedRoomType);
                }
            }
        },

        // ✅ PINDAHKAN KE SINI (di luar init, sejajar dengan function lain)
        debouncedLoadRooms() {
            clearTimeout(this.debounceTimeout);
            this.debounceTimeout = setTimeout(() => {
                this.loadAvailableRooms();
            }, 500);
        },
        
        // 🆕 Fetch data dari API
        async fetchServicePrices(categoryId = null) {
            try {
                let url = '/virtual-office-packages';
                const params = new URLSearchParams();
                if (this.location) {
                    params.append('location_id', this.location);
                }
                if (categoryId !== null) {
                    params.append('category_id', categoryId);
                }
                const qs = params.toString();
                if (qs) {
                    url += `?${qs}`;
                }
                
                const response = await fetch(url);
                if (!response.ok) throw new Error('Failed to fetch');
                
                const result = await response.json();

                // ✅ FIX: endpoint /virtual-office-packages mengembalikan ARRAY biasa
                const list = Array.isArray(result)
                    ? result
                    : (result.data || []);

                this.servicePrices = list;
                this.filteredServicePrices = list;

                // Validasi apakah paket terpilih saat ini masih ada di list paket cabang baru
                if (this.virtualOfficePackage) {
                    const exists = list.some(p => p.value && p.value.toLowerCase() === this.virtualOfficePackage.toLowerCase());
                    if (!exists) {
                        this.virtualOfficePackage = '';
                        this.calculatePrice();
                    }
                }

                // 🆕 AUTO-EXTRACT KATEGORI
                if (categoryId === null) {
                    this.extractCategories();
                }
            } catch (error) {
                console.error('Error fetching service prices:', error);
                this.servicePrices = [];
                this.filteredServicePrices = [];
            }
        },
        
        // 🆕 METHOD BARU: Extract kategori dari service prices
        extractCategories() {
            if (!this.servicePrices.length) return;
            
            // Ambil kategori unik
            const categories = new Map();
            this.servicePrices.forEach(pkg => {
                if (pkg.service_category_id) {
                    categories.set(pkg.service_category_id, {
                        id: pkg.service_category_id,
                        name: pkg.name,
                        has_highlights: Boolean((pkg.highlights && pkg.highlights.length > 0) || pkg.has_highlights)
                    });
                }
            });
            
            // Tambah "Semua" option
            this.highlightCategories = [
                { id: null, name: 'Semua Kategori', has_highlights: false },
                ...Array.from(categories.values())
            ];
        },
        
        // 🆕 METHOD BARU: Filter service prices by category
        filterByCategory(categoryId) {
            this.selectedCategoryId = categoryId;
            
            if (categoryId === null) {
                this.filteredServicePrices = [...this.servicePrices];
            } else {
                this.filteredServicePrices = this.servicePrices.filter(
                    pkg => pkg.service_category_id === categoryId
                );
            }
        },
        
        // 🆕 Helper: Format harga ke Rupiah
        formatPrice(price) {
            return new Intl.NumberFormat('id-ID').format(price);
        },
        
        // Promo: format service_types jadi label enak dibaca
        formatServiceTypes(serviceTypes) {
            if (!serviceTypes || serviceTypes.length === 0 || serviceTypes.includes('all-services')) {
                return 'Semua Layanan';
            }
            return serviceTypes
                .map(slug => slug.split('-').map(w => w.charAt(0).toUpperCase() + w.slice(1)).join(' '))
                .join(', ');
        },
        
        // Promo: format tanggal expired
        formatExpiry(dateStr) {
            if (!dateStr) return '-';
            const date = new Date(dateStr);
            return date.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
        },
        
        // Promo: apply kode promo
        async applyPromoCode() {
            if (!this.promoCode || !this.promoCode.trim()) {
                this.promoMessage = 'Masukkan kode promo terlebih dahulu';
                this.promoError = true;
                return;
            }
        
            if (!this.location || !this.selectedRoomType) {
                this.promoMessage = 'Pilih lokasi dan jenis layanan terlebih dahulu';
                this.promoError = true;
                return;
            }
        
            this.isApplyingPromo = true;
            this.promoMessage = '';
        
            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        
                const response = await fetch('{{ route("promo.check") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        promo_code: this.promoCode.trim().toUpperCase(),
                        location_id: this.location,
                        room_type: this.selectedRoomType,
                        subtotal: this.summary.subtotal || 0
                    })
                });
        
                const result = await response.json();
        
                if (response.ok && result.success) {
                    this.appliedPromo = {
                        code: result.data.promo_code,
                        name: result.data.promo_name,
                        discount_type: result.data.discount_type,
                        discount_value: result.data.discount_value,
                        min_transaction: result.data.min_transaction
                    };
                    this.promoCode = result.data.promo_code;
                    this.promoMessage = result.message || 'Promo berhasil digunakan!';
                    this.promoError = false;
                    await this.calculatePrice();
                } else {
                    this.appliedPromo = null;
                    this.promoMessage = result.message || 'Kode promo tidak valid';
                    this.promoError = true;
                }
            } catch (error) {
                console.error('Error applying promo:', error);
                this.appliedPromo = null;
                this.promoMessage = 'Terjadi kesalahan saat memeriksa kode promo';
                this.promoError = true;
            } finally {
                this.isApplyingPromo = false;
            }
        },
        
        // Promo: hapus kode promo yang sudah dipakai
        removePromoCode() {
            this.promoCode = '';
            this.appliedPromo = null;
            this.promoMessage = '';
            this.promoError = false;
            this.calculatePrice();
        },
        
        // ✅ CALCULATE LUNCH TOTAL
        calculateLunchTotal() {
            if (!this.selectedLunchOption || this.lunchQuantity < 1) {
                this.lunchTotal = 0;
                return;
            }
            
            const lunch = this.availableLunches.find(l => l.id == this.selectedLunchOption);
            if (lunch) {
                this.lunchTotal = lunch.price * this.lunchQuantity;
            }
            
            this.calculatePrice(); // Recalculate overall price
        },
        
        // ✅ Kalkulasi harga Virtual Office (updated)
        calculateVirtualOfficePrice() {
            if (!this.virtualOfficePackage) return 0;
        
            if (!Array.isArray(this.servicePrices) || this.servicePrices.length === 0) return 0;
        
            const selected = this.servicePrices.find(s =>
                s.value && s.value.toLowerCase() === this.virtualOfficePackage.toLowerCase()
            );
        
            if (!selected) return 0;
        
            const basePrice = Number(selected.base_price) || 0;
            const years = Number(this.virtualOfficeYears) || 1;

            // Jika durasi disimpan tahunan di database
            if (selected.duration_type === 'year') {
                return Math.round(basePrice * years);
            }
        
            // Jika durasi disimpan bulanan di database
            let totalMonths = 0;
            if (this.virtualOfficeDuration === 'monthly') {
                totalMonths = Number(this.virtualOfficeMonths) || 1;
            } else if (this.virtualOfficeDuration === 'yearly') {
                totalMonths = years * 12;
            } else {
                totalMonths = 1;
            }
        
            return Math.round(basePrice * totalMonths);
        },
        // ✅ Get details Virtual Office (updated)
        getVirtualOfficeDetails() {
            if (!this.virtualOfficePackage) return '';
        
            const selected = this.servicePrices.find(s =>
                s.value && s.value.toLowerCase() === this.virtualOfficePackage.toLowerCase()
            );
        
            if (!selected) return '';
        
            // ✅ Tentukan detail durasi
            let durationText = '';
            
            if (this.virtualOfficeDuration === 'monthly') {
                const months = Number(this.virtualOfficeMonths) || 1;
                durationText = `${months} bulan`;
            } else if (this.virtualOfficeDuration === 'yearly') {
                const years = Number(this.virtualOfficeYears) || 1;
                const totalMonths = years * 12;
                durationText = `${years} tahun (${totalMonths} bulan)`;
            }
        
            return `Paket ${selected.name} - ${durationText}`;
        },
        // PRIVATE OFFICE PRICING (integrated with calculatePrice)
        calculatePrivateOfficePrice() {
            // ✅ Cek apakah data dari API sudah ada
            if (!this.servicePriceDetails || !this.servicePriceDetails.base_price) {
                console.warn('⚠️ Service price details belum ada dari API');
                return 0;
            }
        
            if (!this.roomDetails || !this.roomDetails.room_number) {
                console.warn('⚠️ Room details tidak ditemukan');
                return 0;
            }
        
            const qty = parseInt(this.quantity) || 1;
            
            // ✅ GANTI HARDCODE dengan data dari API
            // servicePriceDetails sudah berisi: base_price, coffee_break_price, deposit, dll
            let price = this.servicePriceDetails.base_price || 0;
        
            // ✅ Hitung total dengan quantity
            const totalPrice = price * qty;
        
            // Pastikan tidak NaN
            if (isNaN(totalPrice) || totalPrice <= 0) {
                console.warn(`⚠️ Harga tidak valid untuk Room ${this.roomDetails.room_number} (${this.privateOfficeDuration})`);
                return 0;
            }
        
            return totalPrice;
        },

        getPrivateOfficeDetails() {
            // ✅ Mapping untuk display label
            const durationLabels = {
                'hourly': 'per Jam',
                'daily': 'per Hari',
                'weekly': 'per Minggu',
                'monthly': 'per Bulan',
                'yearly': 'per Tahun'
            };
            
            const label = durationLabels[this.privateOfficeDuration] || '';
            const roomNum = this.roomDetails?.room_number || '';
            const qty = parseInt(this.quantity) || 1;
            
            let details = `Ruang ${roomNum} - ${label}`;
            
            // Tambahkan quantity jika lebih dari 1
            if (qty > 1) {
                details = `${qty}x ${details}`;
            }

            if (this.isPrivateOfficeYearlyInstallment()) {
                details += ` (${this.privateOfficeInstallmentCount}x Termin)`;
            }
            
            // ✅ Tambahkan info coffee break jika ada
            if (this.privateOfficeCoffeeBreak && this.privateOfficeCoffeeBreak !== 'none') {
                details += ` + Coffee Break ${this.privateOfficeCoffeeBreak}`;
            }
            
            return details;
        },

        get privateOfficeInstallmentOptions() {
            if (this.selectedRoomType !== 'Private Office') return [];
            
            let totalMonths = 0;
            if (this.privateOfficeDuration === 'yearly') {
                const years = parseInt(this.quantity) || 1;
                totalMonths = years * 12;
            } else if (this.privateOfficeDuration === 'monthly') {
                totalMonths = parseInt(this.quantity) || 1;
            } else {
                return [{ count: 1, label: 'Bayar Penuh (1x)', desc: '100% saat pemesanan' }];
            }

            if (totalMonths >= 12) {
                return [
                    { count: 1, label: 'Bayar Penuh (1x)', desc: '100% di awal' },
                    { count: 2, label: 'Termin 2x (Semesteran)', desc: 'Dibayar tiap 6 bulan' },
                    { count: 4, label: 'Termin 4x (Triwulanan)', desc: 'Dibayar tiap 3 bulan' },
                    { count: 12, label: 'Termin 12x (Bulanan)', desc: 'Dibayar setiap bulan' },
                ];
            } else if (totalMonths >= 6) {
                return [
                    { count: 1, label: 'Bayar Penuh (1x)', desc: '100% di awal' },
                    { count: 2, label: 'Termin 2x (Per 3 Bulan)', desc: 'Dibayar 2 termin' },
                    { count: totalMonths, label: `Termin ${totalMonths}x (Bulanan)`, desc: 'Dibayar setiap bulan' },
                ];
            } else if (totalMonths >= 3) {
                return [
                    { count: 1, label: 'Bayar Penuh (1x)', desc: '100% di awal' },
                    { count: totalMonths, label: `Termin ${totalMonths}x (Bulanan)`, desc: 'Dibayar setiap bulan' },
                ];
            }

            return [{ count: 1, label: 'Bayar Penuh (1x)', desc: '100% saat pemesanan' }];
        },

        get privateOfficeSchedule() {
            if (this.selectedRoomType !== 'Private Office') return [];
            const count = parseInt(this.privateOfficeInstallmentCount) || 1;
            const totalRent = this.calculatePrivateOfficePrice();
            const deposit = this.calculateDeposit(totalRent);
            if (totalRent <= 0) return [];

            let totalMonths = 1;
            if (this.privateOfficeDuration === 'yearly') {
                totalMonths = (parseInt(this.quantity) || 1) * 12;
            } else if (this.privateOfficeDuration === 'monthly') {
                totalMonths = parseInt(this.quantity) || 1;
            }

            const stepMonths = (count > 1 && totalMonths >= count) ? Math.floor(totalMonths / count) : 1;
            const baseAmount = Math.floor(totalRent / count);
            const startDate = this.bookingDate ? new Date(this.bookingDate) : new Date();

            const schedule = [];
            for (let i = 0; i < count; i++) {
                const dueDate = new Date(startDate);
                dueDate.setMonth(dueDate.getMonth() + (i * stepMonths));

                let amount = baseAmount;
                if (i === 0) amount += deposit; // Termin 1 mencakup seluruh deposit
                if (i === count - 1) amount += (totalRent % count); // Sisa pembulatan pada termin terakhir

                const dateStr = !isNaN(dueDate.getTime())
                    ? dueDate.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' })
                    : '-';

                schedule.push({
                    installment: i + 1,
                    amount: amount,
                    rentPart: (i === 0 ? baseAmount : (i === count - 1 ? baseAmount + (totalRent % count) : baseAmount)),
                    depositPart: (i === 0 ? deposit : 0),
                    dueDate: dateStr,
                    isFirst: (i === 0)
                });
            }

            return schedule;
        },
        
        //wrapper function untuk memanggil function fetchServicePrice()
        async getServicePrice(serviceCategoryId = null, duration = null, coffeeBreakOption = null) {
            try {
                console.log('🔄 getServicePrice() called with:', {
                    serviceCategoryId,
                    duration,
                    coffeeBreakOption
                });
        
                // ✅ Set parameter ke state jika ada
                if (duration !== null) {
                    // Temporary override duration untuk fetch
                    const originalDuration = this.meetingDuration;
                    const originalCustomHours = this.customMeetingHours;
                    
                    if (duration === 1 || duration === 4 || duration === 8) {
                        this.meetingDuration = `${duration}h`;
                    } else {
                        this.meetingDuration = 'custom';
                        this.customMeetingHours = duration;
                    }
                    
                    // Set coffee break jika ada
                    if (coffeeBreakOption !== null) {
                        const originalCoffee = this.meetingCoffeeBreak;
                        
                        if (coffeeBreakOption === 0) {
                            this.meetingCoffeeBreak = 'none';
                        } else if (coffeeBreakOption === 1) {
                            this.meetingCoffeeBreak = '1x';
                        } else if (coffeeBreakOption === 2) {
                            this.meetingCoffeeBreak = '2x';
                        }
                        
                        // Fetch dengan parameter baru
                        await this.fetchServicePrice();
                        
                        // Restore original
                        this.meetingCoffeeBreak = originalCoffee;
                    } else {
                        await this.fetchServicePrice();
                    }
                    
                    // Restore original duration
                    this.meetingDuration = originalDuration;
                    this.customMeetingHours = originalCustomHours;
                } else {
                    // Fetch dengan parameter current
                    await this.fetchServicePrice();
                }
        
                // Return data dari state
                return this.servicePriceDetails;
        
            } catch (error) {
                console.error('❌ Error getServicePrice:', error);
                return null;
            }
        },
        
        async fetchMeetingRoomPrice(serviceCategoryId, duration, coffeeBreak = null) {
            try {
                const params = new URLSearchParams({
                    room_type_id: 2,
                    duration_type: 'hour',
                    duration: duration,
                    service_category_id: serviceCategoryId,
                });
                if (this.location) {
                    params.append('location_id', this.location);
                }
         
                // ✅ Kirim coffee_break_option hanya jika ada
                // NULL di DB = tanpa coffee break → jangan kirim parameternya
                // DB menyimpan integer: 1 = 1x CB, 2 = 2x CB (bukan string '1x'/'2x')
                if (coffeeBreak !== null) {
                    const cbInt = coffeeBreak === '1x' ? 1 : coffeeBreak === '2x' ? 2 : null;
                    if (cbInt !== null) {
                        params.append('coffee_break_option', cbInt);
                    }
                }
         
                const response = await fetch(`/get-service-price?${params}`);
         
                if (!response.ok) {
                    console.warn(`⚠️ API tidak menemukan harga: category=${serviceCategoryId}, duration=${duration}, cb=${coffeeBreak}`);
                    return null;
                }
         
                const data = await response.json();
         
                return {
                    base_price: parseFloat(data.base_price) || 0,
                    coffee_break_price: parseFloat(data.coffee_break_price) || 0,
                };
         
            } catch (error) {
                console.error('❌ fetchMeetingRoomPrice error:', error);
                return null;
            }
        },

        // MEETING ROOM PRICING
        async calculateMeetingRoomPrice() {
            try {
                const people       = parseInt(this.numPeople) || 0;
                const isBigMeeting = people > 6;
                const categoryId   = isBigMeeting ? 2 : 1;
                const hasCoffeeBreak = this.meetingCoffeeBreak && this.meetingCoffeeBreak !== 'none';
                const cbParam = hasCoffeeBreak ? this.meetingCoffeeBreak : null;
        
                if (people === 0) return 0;
        
                let jamInput = 0;
        
                switch (this.meetingDuration) {
                    case '1h':      jamInput = 1; break;
                    case '4h':      jamInput = 4; break;
                    case '8h':      jamInput = 8; break;
                    case 'custom':  jamInput = parseInt(this.customMeetingHours) || 0; break;
                    case 'daily':
                    case 'weekly':
                    case 'monthly': jamInput = 8; break;
                    default: return 0;
                }
        
                if (jamInput <= 0 || jamInput > 8) return 0;
        
                const price1h = await this.fetchMeetingRoomPrice(categoryId, 1, null);
                if (!price1h) return 0;
        
                let price4h = null;
                if (jamInput >= 4 && jamInput <= 7) {
                    price4h = await this.fetchMeetingRoomPrice(categoryId, 4, cbParam);
                    if (!price4h) {
                        price4h = await this.fetchMeetingRoomPrice(categoryId, 4, null);
                    }
                }
        
                let price8h = null;
                if (jamInput === 8) {
                    price8h = await this.fetchMeetingRoomPrice(categoryId, 8, cbParam);
                    if (!price8h) {
                        price8h = await this.fetchMeetingRoomPrice(categoryId, 8, null);
                    }
                }
        
                let roomTotal = 0;
        
                if (jamInput === 1) {
                    const cbPerOrang1j = 10000;
                    const cbCount1j    = this.meetingCoffeeBreak === '2x' ? 2
                                       : this.meetingCoffeeBreak === '1x' ? 1 : 0;
                    const cbManual1j   = hasCoffeeBreak ? (cbPerOrang1j * cbCount1j * people) : 0;
                    const harga1j      = price1h.base_price;
        
                    roomTotal = isBigMeeting
                        ? (harga1j * people) + cbManual1j
                        : harga1j + cbManual1j;
        
                } else if (jamInput >= 2 && jamInput <= 3) {
                    const cbPerOrang = 10000;
                    const cbCount    = this.meetingCoffeeBreak === '2x' ? 2
                                     : this.meetingCoffeeBreak === '1x' ? 1 : 0;
                    const cbManual   = hasCoffeeBreak ? (cbPerOrang * cbCount * people) : 0;
                    const harga23j   = price1h.base_price * jamInput;
        
                    roomTotal = isBigMeeting
                        ? (harga23j * people) + cbManual
                        : harga23j + cbManual;
        
                } else if (jamInput >= 4 && jamInput <= 7) {
                    const sisaJam = jamInput - 4;
                    const base4h  = price4h ? price4h.base_price        : (price1h.base_price * 4);
                    const cb4h    = price4h ? price4h.coffee_break_price : 0;
        
                    if (hasCoffeeBreak) {
                        const harga4to7cb = cb4h + (price1h.base_price * sisaJam);
                        roomTotal = isBigMeeting ? harga4to7cb * people : harga4to7cb;
                    } else {
                        const harga4to7 = base4h + (price1h.base_price * sisaJam);
                        roomTotal = isBigMeeting ? harga4to7 * people : harga4to7;
                    }
        
                } else if (jamInput === 8) {
                    const base8h  = price8h ? price8h.base_price        : (price1h.base_price * 8);
                    const cb8h    = price8h ? price8h.coffee_break_price : 0;
                    const harga8j = hasCoffeeBreak ? cb8h : base8h;
        
                    roomTotal = isBigMeeting ? harga8j * people : harga8j;
                }
        
                if (['daily', 'weekly', 'monthly'].includes(this.meetingDuration)) {
                    const qty = parseInt(this.quantity) || 1;
                    let multiplier = qty;
        
                    if (this.meetingDuration === 'weekly')  multiplier = qty * 7;
                    if (this.meetingDuration === 'monthly') multiplier = qty * 30;
        
                    roomTotal = roomTotal * multiplier;
                }
        
                return roomTotal;
        
            } catch (error) {
                return 0;
            }
        },

        getMeetingRoomDetails() {
            const people     = parseInt(this.numPeople) || 0;
            const meetingType = people > 6 ? 'Big Meeting' : 'Small Meeting';
         
            const coffeeLabels = {
                'none': 'Tanpa Coffee Break',
                '1x':   '1x Coffee Break',
                '2x':   '2x Coffee Break',
            };
         
            // ── Label durasi ────────────────────────────────────────
            let durationText = '';
         
            switch (this.meetingDuration) {
                case '1h':     durationText = '1 Jam'; break;
                case '4h':     durationText = '4 Jam'; break;
                case '8h':     durationText = '8 Jam'; break;
                case 'custom':
                    const jam = parseInt(this.customMeetingHours) || 0;
                    durationText = `${jam} Jam (Custom)`;
                    break;
                case 'daily':
                    const hari = parseInt(this.quantity) || 1;
                    durationText = `${hari} Hari`;
                    break;
                case 'weekly':
                    const minggu = parseInt(this.quantity) || 1;
                    durationText = `${minggu} Minggu (${minggu * 7} hari)`;
                    break;
                case 'monthly':
                    const bulan = parseInt(this.quantity) || 1;
                    durationText = `${bulan} Bulan (${bulan * 30} hari)`;
                    break;
                default:
                    durationText = '-';
            }
         
            const cbLabel = coffeeLabels[this.meetingCoffeeBreak] || '';
         
            return `${meetingType} · ${people} orang · ${durationText} · ${cbLabel}`;
        },
        
        // Get price berdasarkan duration dan coffee break
        getEventSpacePrice(duration, coffeeBreak) {
            // Safety check
            if (!this.eventSpacePrices || this.eventSpacePrices.length === 0) {
                console.warn('Event space prices not loaded yet');
                return 0;
            }
            
            // Untuk daily/weekly/monthly, ambil harga dari 8h
            const lookupDuration = ['daily', 'weekly', 'monthly'].includes(duration) ? '8h' : duration;
            
            // Filter berdasarkan duration
            const items = this.eventSpacePrices.filter(p => p.value === lookupDuration);
            
            if (!items || items.length === 0) {
                console.warn(`No prices found for duration: ${lookupDuration}`);
                return 0;
            }
            
            // 🆕 Filter berdasarkan coffee_break_count
            if (coffeeBreak === 'none') {
                // Ambil yang coffee_break_count === null (tanpa coffee break)
                const item = items.find(p => p.coffee_break_count === null || p.coffee_break_count === 0);
                if (item) {
                    return parseFloat(item.base_price || 0);
                }
                // Fallback: ambil item pertama yang punya base_price
                const fallback = items.find(p => p.base_price);
                return fallback ? parseFloat(fallback.base_price) : 0;
            } else if (coffeeBreak === '1x') {
                // Ambil yang coffee_break_count = 1
                const item = items.find(p => p.coffee_break_count === 1);
                return item ? parseFloat(item.coffee_break_price || item.base_price) : 0;
            } else if (coffeeBreak === '2x') {
                // Ambil yang coffee_break_count = 2
                const item = items.find(p => p.coffee_break_count === 2);
                return item ? parseFloat(item.coffee_break_price || item.base_price) : 0;
            }
            
            return 0;
        },
        
        // ✅ Kalkulasi Event Space
        calculateEventSpacePrice() {
            // Safety check
            if (!this.eventSpacePrices || this.eventSpacePrices.length === 0) {
                console.warn('Event space prices not loaded');
                return 0;
            }
            
            const people = parseInt(this.numPeople) || 0;
            const duration = this.eventDuration;
            const coffee = this.eventCoffeeBreak;
            
            if (!duration || !coffee || people === 0) return 0;
            
            // Get price per person dari database
            const pricePerPerson = this.getEventSpacePrice(duration, coffee);
            
            if (pricePerPerson === 0) {
                console.warn('Price per person is 0 for:', { duration, coffee });
                return 0;
            }
            
            // Untuk daily/weekly/monthly, kalikan dengan days multiplier
            if (duration === 'daily') {
                const days = parseInt(this.quantity) || 1;
                return pricePerPerson * people * days;
            } else if (duration === 'weekly') {
                const weeks = parseInt(this.quantity) || 1;
                return pricePerPerson * people * weeks * 7;
            } else if (duration === 'monthly') {
                const months = parseInt(this.quantity) || 1;
                return pricePerPerson * people * months * 30;
            }
            
            // Untuk hourly (1h, 4h, 8h)
            return pricePerPerson * people;
        },
        
        // ✅ Get Event Space details
         getEventSpaceDetails() {
            const people = parseInt(this.numPeople) || 0;
            const duration = this.eventDuration;
            const coffee = this.eventCoffeeBreak;
            
            const durationLabels = {
                '1h': '1 Jam',
                '4h': '4 Jam',
                '8h': '8 Jam',
                'daily': 'Hari',
                'weekly': 'Minggu',
                'monthly': 'Bulan'
            };
            
            const coffeeLabels = { 
                'none': 'Tanpa CB', 
                '1x': '1x CB', 
                '2x': '2x CB' 
            };
            
            let durationText = durationLabels[duration] || duration;
            
            // Untuk daily/weekly/monthly, tambahkan quantity
            if (duration === 'daily') {
                const days = parseInt(this.quantity) || 1;
                durationText = `${days} ${durationText}`;
            } else if (duration === 'weekly') {
                const weeks = parseInt(this.quantity) || 1;
                const totalDays = weeks * 7;
                durationText = `${weeks} ${durationText} (${totalDays} hari)`;
            } else if (duration === 'monthly') {
                const months = parseInt(this.quantity) || 1;
                const totalDays = months * 30;
                durationText = `${months} ${durationText} (${totalDays} hari)`;
            }
            
            return `${people} orang - ${durationText} - ${coffeeLabels[coffee]}`;
        },
        
        // 🆕 Format harga untuk display di radio button
        formatPassPrice(pass) {
            const formattedPrice = this.formatPrice(pass.price);
            if (pass.duration_type === 'month') {
                return `Rp ${formattedPrice}/bulan`;
            }
            return `Rp ${formattedPrice}`;
        },

        // Kalkulasi harga Coworking (tidak hardcode)
        calculateCoworkingPrice() {
            if (!this.coworkingPass) return 0;
                    
            const selectedPass = this.coworkingPasses.find(
                pass => pass.value === this.coworkingPass
            );
            
            if (!selectedPass) return 0;
            
            const basePrice = parseFloat(selectedPass.price);
            
            // Per Jam
            if (selectedPass.value === 'per_jam') {
                const hours = Math.min(this.coworkingHours, 5);
                return basePrice * hours * this.numPeople;
            }
            
            // ✅ Membership Bulanan — hanya tambahkan ini
            if (selectedPass.value === 'membership_bulanan') {
                const months = parseInt(this.coworkingMonths) || 1;
                return basePrice * months * this.numPeople;
            }
            
            // Pass lain (daily pass, student pass, dll) — tidak berubah
            return basePrice * this.numPeople;
        },
        
        //preview membership total
        getCoworkingMembershipTotal() {
            const selectedPass = this.coworkingPasses.find(
                pass => pass.value === 'membership_bulanan'
            );
            if (!selectedPass) return 0;
        
            const basePrice = parseFloat(selectedPass.price);
            const months = parseInt(this.coworkingMonths) || 1;
            const people = parseInt(this.numPeople) || 1;
        
            return basePrice * months * people;
        },


        // Get Coworking details
        getCoworkingDetails() {
            if (!this.coworkingPass) return '';
        
            const pass = this.coworkingPasses.find(p => p.value === this.coworkingPass);
            if (!pass) return '';
        
            if (pass.value === 'per_jam') {
                return `${pass.name} (${this.coworkingHours} jam)`;
            }
        
            if (pass.value === 'membership_bulanan') {
                const months = parseInt(this.coworkingMonths) || 1;
                return `${pass.name} (${months} bulan)`;
            }
        
            return pass.name;
        },
        // Calculate Sharing Room Price
        calculateSharingRoomPrice() {
            if (!this.servicePriceDetails || !this.servicePriceDetails.base_price) {
                console.warn('⚠️ Service price details belum tersedia');
                return 0;
            }
        
            const basePrice = Number(this.servicePriceDetails.base_price) || 0;
            const numPeople = Number(this.numPeople) || 0;
            
            // ✅ Gunakan this.quantity untuk durasi (bulan/tahun)
            const duration = Number(this.quantity) || 1;
            
            // Formula: base_price × jumlah_orang × durasi
            const subtotal = basePrice * numPeople * duration;
            return subtotal;
        },
        // Get Sharing Room Details for Summary
        getSharingRoomDetails() {
            const numPeople = Number(this.numPeople) || 0;
            const duration = Number(this.quantity) || 1;
            
            let durationText = '';
            if (this.sharingRoomDuration === 'monthly') {
                durationText = `${duration} Bulan`;
            } else if (this.sharingRoomDuration === 'yearly') {
                durationText = `${duration} Tahun`;
            }
        
            return `${numPeople} orang - ${durationText}`;
        },
         // Update fetch function dengan better error handling
        async fetchEventSpacePrices() {
            try {
                const url = this.location
                    ? `/event-space-prices?location_id=${encodeURIComponent(this.location)}`
                    : '/event-space-prices';
                const response = await fetch(url);
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                const data = await response.json();
                this.eventSpacePrices = data;
            } catch (error) {
                console.error('❌ Error fetching event space prices:', error);
                this.eventSpacePrices = []; // Set empty array sebagai fallback
            }
        },
        
        // Fetch Coworking Passes
        async fetchCoworkingPasses() {
            try {
                const url = this.location
                    ? `/coworking-passes?location_id=${encodeURIComponent(this.location)}`
                    : '/coworking-passes';
                const response = await fetch(url);
                if (!response.ok) throw new Error('Failed to fetch');
                this.coworkingPasses = await response.json();
            } catch (error) {
                console.error('Error fetching coworking passes:', error);
            }
        },
        // Fungsi untuk ambil detail room
        async fetchServicePrice() {
            try {
                if (!this.roomDetails) {
                    console.warn('⚠️ Room details belum ada');
                    return;
                }
        
                const serviceType = this.selectedRoomType;
        
                if (!serviceType) {
                    console.warn('⚠️ Layanan belum dipilih, skip fetch service price');
                    return;
                }
        
                // Tentukan room_type_id
                let roomTypeId;
                
                if (this.roomDetails.room_type_id === null || 
                    this.roomDetails.room_type_id === 'null' || 
                    !this.roomDetails.room_type_id) {
                    
                    if (serviceType === 'Private Office') {
                        roomTypeId = 1;
                    } else if (serviceType === 'Meeting Room') {
                        roomTypeId = 2;
                    } else if (serviceType === 'Sharing Room') { // ✅ TAMBAHKAN INI
                        roomTypeId = 6;
                    } else {
                        console.warn('⚠️ Unknown service type:', serviceType);
                        return;
                    }
                } else {
                    roomTypeId = this.roomDetails.room_type_id;
                }
        
                // ✅ Mapping duration type dari UI ke database format
                const durationTypeMap = {
                    'hourly': 'hour',
                    'daily': 'day',
                    'weekly': 'week',
                    'monthly': 'month',
                    'yearly': 'year'
                };
        
                // ✅ Hitung durasi DAN duration_type
                let duration = 1;
                let durationType = 'hour'; // Default
                
                if (roomTypeId === 2) { // Meeting Room
                    durationType = 'hour'; // Meeting Room selalu hour
                    if (this.meetingDuration === 'custom') {
                        duration = Number(this.customMeetingHours) || 1;
                    } else {
                        duration = parseInt(this.meetingDuration) || 1;
                    }
                } else if (roomTypeId === 1) { // Private Office
                    // ✅ Ambil dari dropdown dan convert ke format database
                    const selectedDuration = this.privateOfficeDuration;
                    durationType = durationTypeMap[selectedDuration] || 'month'; // Default month
                    
                    // ✅ Duration untuk Private Office fixed 1 (sesuai harga per unit)
                    duration = 1;
                    
                } else if (roomTypeId === 6) { // ✅ TAMBAHKAN INI - Sharing Room
                    const selectedDuration = this.sharingRoomDuration; // 'monthly' atau 'yearly'
                    durationType = durationTypeMap[selectedDuration] || 'month';
                     duration = Number(this.quantity) || 1;
                    // Duration adalah jumlah bulan/tahun yang diinput user
                    if (selectedDuration === 'monthly') {
                        duration = Number(this.sharingRoomMonths) || 1;
                    } else if (selectedDuration === 'yearly') {
                        duration = Number(this.sharingRoomYears) || 1;
                    }
                }
        
                // Coffee break option (hanya untuk meeting room)
                let coffeeOption = 0;
                if (roomTypeId === 2) {
                    if (this.meetingCoffeeBreak === '1x') coffeeOption = 1;
                    else if (this.meetingCoffeeBreak === '2x') coffeeOption = 2;
                }
        
                // Jumlah orang
                const people = Number(this.numPeople) || 0;
        
                // Buat params
                const params = {
                    room_type_id: roomTypeId,
                    room_id: this.selectedRoom,
                    duration: duration,
                    duration_type: durationType, // ✅ Sudah di-convert ke format database
                    coffee_break_option: coffeeOption,
                    people: people
                };
                if (this.location) {
                    params.location_id = this.location;
                }
        
                // Tambahkan service_category_id HANYA jika Meeting Room
                if (roomTypeId === 2) {
                    const serviceCategoryId = people > 6 ? 2 : 1;
                    params.service_category_id = serviceCategoryId;
                }
        
                const url = `/get-service-price?` + new URLSearchParams(params);
        
                const response = await fetch(url);
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                }
                
                const data = await response.json();
        
                if (!data) {
                    throw new Error('Data harga kosong');
                }
        
                this.servicePriceDetails = data;
        
            } catch (error) {
                console.error('❌ Error getServicePrice:', error);
                this.servicePriceDetails = {};
            }
        },

        // Fungsi untuk hitung deposit
        calculateDeposit(subtotal) {
            if (this.selectedRoomType === 'Virtual Office') {
                if (!this.virtualOfficePackage) return 0;
        
                const selectedService = this.servicePrices.find(service =>
                    service.value &&
                    service.value.toLowerCase() === this.virtualOfficePackage.toLowerCase()
                );
        
                return selectedService ? Number(selectedService.deposit) || 0 : 0;
            }
        
            if (this.selectedRoomType === 'Private Office') {
                return Number(this.servicePriceDetails?.deposit) || 0;
            }
        
            // ✅ TAMBAHKAN INI
            if (this.selectedRoomType === 'Sharing Room') {
                return Number(this.servicePriceDetails?.deposit) || 0;
            }
        
            return 0;
        },


        // Format Currency
        formatCurrency(amount) {
            return new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                minimumFractionDigits: 0
            }).format(amount);
        },

        // Handle Checkout (Tampilkan ringkasan harga; login baru diminta sebelum Snap Payment di submitBooking)
        async handleCheckout() {
            if (!this.validateForm()) return;

            const success = await this.calculatePrice(); // fix: await async
            if (!success) return;
            
            this.showSummary = true;
            this.summaryJustUpdated = false;
            
            // Scroll to summary
            setTimeout(() => {
                const summaryEl = document.querySelector('[x-show="showSummary"]');
                if (summaryEl) {
                    summaryEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }, 100);
        },

        // Cancel Checkout
        cancelCheckout() {
            this.showSummary = false;
        },
        
        get selectedBonus() {
            return this.eligibleBonuses.find(b => b.bonus_id === this.selectedBonusId) || null;
        },

        // Pakai bonus tertentu (dipanggil dari modal). Eksplisit → tidak ada ambiguitas nilai.
        applyBonus(id) {
            this.selectedBonusId = id;
            this.bonusManuallyCleared = false;
            this.showBonusModal = false;
            this.autoRecalculateSummary();
        },

        // Lepas bonus. bonusManuallyCleared=true mencegah refreshMeetingBonus memilih ulang.
        clearBonus() {
            this.selectedBonusId = null;
            this.bonusManuallyCleared = true;
            this.showBonusModal = false;
            this.autoRecalculateSummary();
        },

        // Jumlah jam untuk booking meeting (hanya untuk paket per-jam).
        meetingHoursValue() {
            if (this.selectedRoomType !== 'Meeting Room') return 0;
            if (!['1h', '4h', '8h', 'custom'].includes(this.meetingDuration)) return 0;
            if (this.meetingDuration === 'custom') return Number(this.customMeetingHours) || 0;
            return parseInt(this.meetingDuration) || 0;
        },

        // Ambil bonus meeting yang eligible & auto-pilih diskon terbesar (bisa dilepas).
        async refreshMeetingBonus() {
            const hours = this.meetingHoursValue();
            if (this.selectedRoomType !== 'Meeting Room' || hours < 1) {
                this.eligibleBonuses = [];
                if (!this.bonusManuallyCleared) this.selectedBonusId = null;
                return;
            }
            try {
                const res = await fetch(`/api/customer/bonus/eligible/meeting?duration=${hours}`, {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();
                this.eligibleBonuses = data.data || [];
                if (!this.bonusManuallyCleared) {
                    const stillValid = this.eligibleBonuses.find(b => b.bonus_id === this.selectedBonusId);
                    if (!stillValid) this.selectedBonusId = data.best_bonus_id || null;
                }
            } catch (e) {
                this.eligibleBonuses = [];
            }
        },

        // Cek apakah produk yang dipilih adalah Private Office Tahunan dengan opsi termin cicilan (> 1 termin)
        isPrivateOfficeYearlyInstallment() {
            return this.selectedRoomType === 'Private Office' && 
                   this.privateOfficeDuration === 'yearly' && 
                   parseInt(this.privateOfficeInstallmentCount) > 1 && 
                   Array.isArray(this.privateOfficeSchedule) && 
                   this.privateOfficeSchedule.length > 1;
        },

        // Segarkan harga secara instan jika Ringkasan Pemesanan sedang aktif, atau debounce jika belum checkout
        async refreshSummaryIfActive() {
            if (this.showSummary) {
                this.isRecalculating = true;
                try {
                    await this.calculatePrice();
                    this.summaryJustUpdated = true;
                    this.summaryLastUpdated = new Date().toLocaleTimeString('id-ID', {
                        hour: '2-digit',
                        minute: '2-digit',
                        second: '2-digit'
                    });
                    setTimeout(() => {
                        this.summaryJustUpdated = false;
                    }, 3000);
                } catch (error) {
                    console.error('refreshSummaryIfActive error:', error);
                } finally {
                    this.isRecalculating = false;
                }
            } else {
                this.autoRecalculateSummary();
            }
        },

        async autoRecalculateSummary() {
            // Clear timer sebelumnya (debounce)
            if (this.summaryUpdateTimer) {
                clearTimeout(this.summaryUpdateTimer);
            }
        
            // Set recalculating state untuk tampilkan spinner
            this.isRecalculating = true;
        
            this.summaryUpdateTimer = setTimeout(async () => {
                try {
                    // Validasi dulu tanpa alert — silent check
                    const isValid = this.validateForm(true); // ✅ ganti silentValidate()
        
                    if (!isValid) {
                        // Jika tidak valid, tampilkan summary dalam state incomplete
                        this.summary = {
                            ...this.summary,
                            subtotal: 0,
                            adminFee: 0,
                            deposit: 0,
                            total: 0,
                            details: 'Data belum lengkap, mohon periksa kembali'
                        };
                        this.isRecalculating = false;
                        return;
                    }
        
                    // Recalculate (calculatePrice sudah menyegarkan bonus di dalamnya)
                    await this.calculatePrice();
        
                    // Trigger "just updated" indicator
                    this.summaryJustUpdated = true;
                    this.summaryLastUpdated = new Date().toLocaleTimeString('id-ID', {
                        hour: '2-digit',
                        minute: '2-digit',
                        second: '2-digit'
                    });
        
                    // Hilangkan indicator setelah 3 detik
                    setTimeout(() => {
                        this.summaryJustUpdated = false;
                    }, 3000);
        
                } catch (error) {
                    console.error('Auto recalculate error:', error);
                } finally {
                    this.isRecalculating = false;
                }
            }, 400); // debounce 400ms
        },

        // Submit Booking (Midtrans)
        async submitBooking() {
            if (this.isSubmitting) return;

            // ✅ GATE LOGIN SEBELUM SNAP PAYMENT: Tampilkan Modal Auth JIT (Google / Email / Register) jika belum login
            if (!this.isLoggedIn) {
                const formData = this.dumpFormData();
                sessionStorage.setItem('pending_affiliate_booking', JSON.stringify(formData));
                window.dispatchEvent(new CustomEvent('sync-checkout-auth-prefill', {
                    detail: { name: this.namaLengkap || '', email: this.email || '' }
                }));
                this.showGoogleAuthModal = true;
                return;
            }
        
            this.isSubmitting = true;
        
            try {
                const bookingData = this.prepareBookingData();
        
                const csrfToken = document.querySelector('meta[name="csrf-token"]');
                if (!csrfToken) {
                    throw new Error('CSRF token not found');
                }
        
                const response = await fetch('/transactions', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken.getAttribute('content'),
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify(bookingData)
                });
        
                if (!response.ok) {
                    const errorData = await response.json().catch(() => ({}));

                    // ✅ 409 = ruangan sudah dipesan (race condition). Pesan ramah + reload daftar ruangan.
                    if (response.status === 409) {
                        this.openInfoModal(errorData.message || 'Ruangan tidak tersedia pada waktu yang dipilih.', 'Ruangan Tidak Tersedia', 'warning');
                        this.showSummary = false;
                        this.selectedRoom = '';
                        this.loadAvailableRooms();
                        return;
                    }
        
                    if (errorData.errors) {
                        const errorMessages = Object.entries(errorData.errors)
                            .map(([field, messages]) => `${field}: ${messages.join(', ')}`)
                            .join('\n');
                        throw new Error('Validation error:\n' + errorMessages);
                    }
        
                    throw new Error(errorData.message || `HTTP error! status: ${response.status}`);
                }
        
                const result = await response.json();
        
                if (result.success && result.snap_token) {
                    if (typeof snap === 'undefined') {
                        throw new Error('Midtrans Snap tidak tersedia');
                    }
        
                    this.isResumingCheckout = false;
                    snap.pay(result.snap_token, {
                        onSuccess: (response) => {
                            this.openInfoModal('Pembayaran berhasil! Mengarahkan ke halaman invoice...', 'Pembayaran Berhasil', 'success', 'Ke Halaman Invoice', '/dashboard/invoice/');
                            setTimeout(() => { window.location.href = '/dashboard/invoice/'; }, 1500);
                        },
                        onPending: (response) => {
                            this.openInfoModal('Pembayaran pending! Silakan selesaikan pembayaran Anda di halaman invoice.', 'Pembayaran Pending', 'info', 'Ke Halaman Invoice', '/dashboard/invoice/');
                            setTimeout(() => { window.location.href = '/dashboard/invoice/'; }, 2000);
                        },
                        onError: (response) => {
                            this.openInfoModal('Terjadi kesalahan pembayaran! Silakan coba lagi.', 'Kesalahan Pembayaran', 'error', 'Tutup');
                        },
                        onClose: () => {}
                    });
        
                } else if (result.success && result.bonus_full_cover) {
                    this.openInfoModal('Booking meeting berhasil menggunakan bonus. Mengarahkan ke invoice...', 'Booking Berhasil', 'success', 'Ke Halaman Invoice', '/dashboard/invoice/');
                    setTimeout(() => { window.location.href = '/dashboard/invoice/'; }, 1500);
                } else {
                    throw new Error(result.message || 'Gagal generate payment token');
                }

            } catch (error) {
                this.openInfoModal('Terjadi kesalahan: ' + error.message, 'Kesalahan', 'error');
            } finally {
                this.isSubmitting = false;
                this.isResumingCheckout = false;
            }
        },

        // Prepare Booking Data
        prepareBookingData() {
            const data = {
                city_id: this.city || null,
                location_id: this.location || null,
                room_type: this.selectedRoomType || null,
                nama_lengkap: this.namaLengkap || '',
                email: this.email || '',
                phone: this.phone || '',
                booking_date: this.bookingDate || null,
                start_time: this.startTime || null,
                nik: this.nik || null,
                identity_type: this.identityType || 'ktp',
                entity_type: this.entityType || null,
                company_name: this.fullCompanyName || null,
                company_address: this.companyAddress?.trim() || null,
                representative_position: this.representativePosition?.trim() || null,
                npwp: this.npwp?.trim() || null,
                business_field: this.businessField || null,
                contract_date: this.contractDate || null,
                notes: this.notes || null,
                subtotal: Math.round(this.summary?.subtotal || 0),
                admin_fee: Math.round(this.summary?.adminFee || 0),
                deposit: Math.round(this.summary?.deposit || 0),
                total_amount: Math.round(this.summary?.total || 0),
                lunch_total: Math.round(this.lunchTotal || 0),
            };

            if (this.selectedBonusId) {
                data.bonus_id = this.selectedBonusId;
            }

            if (this.selectedRoom) {
                data.room_id = this.selectedRoom;
            }
        
            let selectedCoffeeBreak = null;
            if (this.selectedRoomType === 'Meeting Room') {
                selectedCoffeeBreak = this.meetingCoffeeBreak || null;
            } else if (this.selectedRoomType === 'Event Space') {
                selectedCoffeeBreak = this.eventCoffeeBreak || null;
            }
            if (selectedCoffeeBreak !== null) {
                data.coffee_break = selectedCoffeeBreak;
            }
        
            if (this.numPeople) {
                data.jumlah_orang = parseInt(this.numPeople);
            }
        
            if (this.selectedLunchOption && this.lunchQuantity > 0) {
                data.lunches = [{
                    lunch_option_id: this.selectedLunchOption,
                    quantity: parseInt(this.lunchQuantity)
                }];
            }
        
            switch (this.selectedRoomType) {
                case 'Virtual Office':
                    const voList = Array.isArray(this.servicePrices) ? this.servicePrices : [];
                    const pkg = voList.find(
                        p => p.value && p.value.toLowerCase() === this.virtualOfficePackage.toLowerCase()
                    );
        
                    if (pkg) {
                        data.service_category_id = pkg.service_category_id;
        
                        if (this.virtualOfficeDuration === 'monthly') {
                            data.paket = 'monthly';
                            data.bulan = parseInt(this.virtualOfficeMonths) || 1;
                        } else if (this.virtualOfficeDuration === 'yearly') {
                            data.paket = 'yearly';
                            data.tahun = parseInt(this.virtualOfficeYears) || 1;
                        } else {
                            data.paket = 'monthly';
                            data.bulan = 1;
                        }
                    }
        
                    data.status_pkp = this.statusPkp || null;
                    break;
        
                case 'Private Office':
                    const durationType = this.privateOfficeDuration;
                    const durationValue = parseInt(this.quantity) || 1;
        
                    switch (durationType) {
                        case 'hourly':
                            data.paket = 'hourly';
                            data.jam = durationValue;
                            break;
                        case 'daily':
                            data.paket = 'daily';
                            data.hari = durationValue;
                            break;
                        case 'weekly':
                            data.paket = 'weekly';
                            data.minggu = durationValue;
                            break;
                        case 'monthly':
                            data.paket = 'monthly';
                            data.bulan = durationValue;
                            break;
                        case 'yearly':
                            data.paket = 'yearly';
                            data.tahun = durationValue;
                            break;
                        default:
                            data.paket = 'monthly';
                            data.bulan = 1;
                    }
                    data.installment_count = parseInt(this.privateOfficeInstallmentCount) || 1;
                    data.entity_type = this.entityType || null;
                    data.company_name = this.fullCompanyName || this.namaLengkap;
                    data.company_address = this.companyAddress?.trim() || null;
                    data.representative_position = this.representativePosition?.trim() || null;
                    data.npwp = this.npwp?.trim() || null;
                    data.is_customer_flow = true;
                    break;
        
                case 'Meeting Room':
                    let meetingDuration = 1;
                    if (this.meetingDuration === 'custom') {
                        meetingDuration = Number(this.customMeetingHours) || 1;
                    } else {
                        meetingDuration = parseInt(this.meetingDuration) || 1;
                    }
                    data.paket = 'hourly';
                    data.jam = meetingDuration;
                    break;
        
                case 'Event Space':
                    data.jumlah_orang = parseInt(this.numPeople) || 0;
        
                    switch (this.eventDuration) {
                        case '4h':
                            data.paket = 'hourly';
                            data.jam = 4;
                            break;
                        case '8h':
                            data.paket = 'hourly';
                            data.jam = 8;
                            break;
                        case 'daily':
                            data.paket = 'daily';
                            data.hari = parseInt(this.quantity) || 1;
                            break;
                        case 'weekly':
                            data.paket = 'weekly';
                            data.minggu = parseInt(this.quantity) || 1;
                            break;
                        case 'monthly':
                            data.paket = 'monthly';
                            data.bulan = parseInt(this.quantity) || 1;
                            break;
                        default:
                            data.paket = 'hourly';
                            data.jam = null;
                    }
        
                    if (this.coffeeBreakOption) {
                        data.coffee_break_option = parseInt(this.coffeeBreakOption) || 0;
                    }
                    break;
        
                case 'Coworking Space':
                    const pass = this.coworkingPasses.find(p => p.value === this.coworkingPass);
        
                    if (pass) {
                        data.service_category_id = pass.service_category_id;
                    }
        
                    data.jumlah_orang = parseInt(this.numPeople) || 1;
        
                    switch (this.coworkingPass) {
                        case 'per_jam':
                            data.paket = 'hourly';
                            data.jam = parseInt(this.coworkingHours) || 1;
                            break;
                        case 'daily_pass_6_jam':
                        case 'daily_pass_8_jam':
                        case 'student_pass_6_jam':
                        case 'student_pass_8_jam':
                            data.paket = 'hourly';
                            data.jam = (this.coworkingPass.includes('6')) ? 6 : 8;
                            break;
                        case 'membership_bulanan':
                            data.paket = 'monthly';
                            data.bulan = parseInt(this.coworkingMonths) || 1;
                            break;
                        default:
                            data.paket = 'hourly';
                            data.jam = 1;
                    }
                    break;
        
                case 'Sharing Room':
                    data.jumlah_orang = parseInt(this.numPeople) || 1;
                    const srDur = this.sharingRoomDuration;
                    const srQty = parseInt(this.quantity) || 1;
                    data.paket = srDur;
                    if (srDur === 'monthly') {
                        data.bulan = srQty;
                    } else if (srDur === 'yearly') {
                        data.tahun = srQty;
                    }
                    break;
            }
        
            let expectedTotal = Math.round((this.summary?.subtotal || 0) - (this.summary?.promoDiscount || 0) - (this.summary?.bonusDiscount || 0) + (this.summary?.deposit || 0));

            // Khusus Private Office Tahunan dengan skema termin (> 1 termin), tagihan saat checkout adalah Termin 1 + Deposit
            if (this.isPrivateOfficeYearlyInstallment() && Array.isArray(this.privateOfficeSchedule) && this.privateOfficeSchedule.length > 0) {
                expectedTotal = Math.round(this.privateOfficeSchedule[0].amount || 0);
            }

            const actualTotal = Math.round(this.summary?.total || 0);
            
            if (this.appliedPromo && this.appliedPromo.code) {
                data.promo_code = this.appliedPromo.code;
            }
        
            if (expectedTotal !== actualTotal) {
                console.error('Price calculation mismatch:', { expectedTotal, actualTotal, summary: this.summary, schedule: this.privateOfficeSchedule });
                this.openInfoModal('Terjadi kesalahan perhitungan harga. Silakan refresh halaman.', 'Kesalahan Perhitungan', 'error');
                throw new Error('Price calculation mismatch');
            }
        
            return data;
        },

        // Validate Form
        validateForm(silent = false) {
            
            const fail = (message) => {
                if (!silent) this.openInfoModal(message, 'Perhatian', 'warning');
                return false;
            };
        
            // ── Basic Validation ──
            if (!this.city) 
                return fail('Pilih kota terlebih dahulu!');
            
            if (!this.location) 
                return fail('Pilih detail lokasi terlebih dahulu!');
            
            if (!this.selectedRoomType) 
                return fail('Pilih jenis layanan terlebih dahulu!');

            if (this.isServiceUnavailable(this.selectedRoomType)) {
                return fail(`Mohon maaf untuk sekarang ${this.selectedRoomType} sedang tidak bisa di akses untuk sementara waktu.`);
            }
            
            if (!this.namaLengkap?.trim()) 
                return fail('Nama lengkap wajib diisi!');
            
            // ✅ Email hanya wajib divalidasi jika user sudah login.
            // Sebelum login, email tidak diinput di form dan otomatis mengikuti akun setelah login JIT.
            if (this.isLoggedIn) {
                if (!this.email?.trim())
                    return fail('Email wajib diisi!');

                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailRegex.test(this.email))
                    return fail('Format email tidak valid!');
            }
            
            if (!this.phone?.trim()) 
                return fail('Nomor telepon wajib diisi!');
            
            const phoneRegex = /^(\+62|62|0)[0-9]{9,12}$/;
            if (!phoneRegex.test(this.phone)) 
                return fail('Format nomor telepon tidak valid! (Contoh: 08123456789)');
        
            // ── Room Selection Validation ──
            if (['Private Office', 'Meeting Room', 'Sharing Room'].includes(this.selectedRoomType)) {
                if (!this.selectedRoom) 
                    return fail('Pilih ruangan terlebih dahulu!');

                // ✅ Pastikan ruangan yang dipilih benar-benar tersedia (bukan booked/occupied)
                const chosenRoom = this.availableRooms.find(
                    room => String(room.id) === String(this.selectedRoom)
                );
                if (!chosenRoom || !chosenRoom.is_selectable) {
                    const statusLabel = chosenRoom ? chosenRoom.status : 'tidak tersedia';
                    return fail(`Ruangan yang dipilih sudah ${statusLabel}. Silakan pilih ruangan lain atau ubah tanggal/waktu.`);
                }
            }
        
            // ── Booking Date Validation ──
            if (this.needsBookingDate() && !this.bookingDate) 
                return fail('Tanggal booking wajib diisi!');
            
            if (this.needsBookingDate() && this.bookingDate) {
                const bookingDateObj = new Date(this.bookingDate);
                const today = new Date();
                today.setHours(0, 0, 0, 0);
                
                if (bookingDateObj < today) 
                    return fail('Tanggal booking tidak boleh di masa lalu!');
            }
        
            // ── Room Type Specific Validation ──
            switch (this.selectedRoomType) {
        
                case 'Virtual Office':
                    if (!this.virtualOfficePackage) 
                        return fail('Pilih paket Virtual Office!');
                    
                    if (!this.statusPkp) 
                        return fail('Pilih status PKP!');
                    
                    if (!this.virtualOfficeDuration) 
                        return fail('Pilih durasi Virtual Office!');
                    
                    if (this.virtualOfficeDuration === 'monthly') {
                        if (!this.virtualOfficeMonths || this.virtualOfficeMonths < 1) 
                            return fail('Jumlah bulan minimal 1!');
                    }
                    
                    if (this.virtualOfficeDuration === 'yearly') {
                        if (!this.virtualOfficeYears || this.virtualOfficeYears < 1) 
                            return fail('Jumlah tahun minimal 1!');
                    }

                    if (!this.nik?.trim())
                        return fail(this.identityLabel + ' wajib diisi untuk Virtual Office!');

                    if (this.identityType === 'ktp' && !/^\d{16}$/.test(this.nik.trim()))
                        return fail('NIK (KTP) harus berupa 16 digit angka!');

                    if (!this.entityType) 
                        return fail('Pilih jenis badan usaha terlebih dahulu!');

                    if (!this.companyCoreName?.trim()) 
                        return fail('Nama perusahaan wajib diisi!');

                    if (!this.businessField?.trim()) 
                        return fail('Bidang usaha wajib diisi untuk Virtual Office!');

                    break;
        
                case 'Private Office':
                    if (!this.privateOfficeDuration) 
                        return fail('Pilih durasi sewa!');
                    
                    if (this.shouldShowPeopleInput() && !this.numPeople) 
                        return fail(`${this.getQuantityLabel()} wajib diisi!`);
                    
                    if (this.quantity && parseInt(this.quantity) < 1) 
                        return fail(`${this.getQuantityLabel()} harus minimal 1!`);
                    
                    // Validasi legalitas untuk sewa bulanan & tahunan (kontrak legal)
                    if (['monthly', 'yearly'].includes(this.privateOfficeDuration)) {
                        if (!this.nik?.trim())
                            return fail(this.identityLabel + ' wajib diisi untuk kontrak Private Office!');

                        if (this.identityType === 'ktp' && !/^\d{16}$/.test(this.nik.trim()))
                            return fail('NIK (KTP) harus berupa 16 digit angka!');

                        if (this.entityType && this.entityType !== 'perorangan' && !this.companyCoreName?.trim())
                            return fail('Nama perusahaan wajib diisi jika memilih badan usaha!');
                    }

                    // window.confirm hanya muncul jika tidak silent
                    if (this.capacityWarning) {
                        if (!silent) {
                            const confirmed = window.confirm('Jumlah orang melebihi kapasitas ruangan. Lanjutkan?');
                            if (!confirmed) return false;
                        }
                    }
                    break;
        
                case 'Meeting Room':
                    if (!this.meetingDuration) 
                        return fail('Pilih durasi meeting!');
                    
                    if (!this.meetingCoffeeBreak) 
                        return fail('Pilih opsi coffee break!');
                    
                    if (!this.numPeople) 
                        return fail('Jumlah orang wajib diisi!');
                    
                    if (parseInt(this.numPeople) < 1) 
                        return fail('Jumlah orang untuk Meeting Room minimal 1 orang!');
                    
                    if (['daily', 'weekly', 'monthly'].includes(this.meetingDuration)) {
                        if (!this.quantity) 
                            return fail(`${this.getQuantityLabel()} wajib diisi!`);
                        
                        if (parseInt(this.quantity) < 1) 
                            return fail(`${this.getQuantityLabel()} minimal 1!`);
                    }
                    break;
        
                case 'Event Space':
                    if (!this.eventDuration) 
                        return fail('Pilih durasi event!');
                    
                    if (!this.eventCoffeeBreak) 
                        return fail('Pilih opsi coffee break!');
                    
                    if (!this.numPeople) 
                        return fail('Jumlah orang wajib diisi!');
                    
                    if (parseInt(this.numPeople) < 1) 
                        return fail('Jumlah orang harus minimal 1!');
                    
                    if (['daily', 'weekly', 'monthly'].includes(this.eventDuration)) {
                        if (!this.quantity) 
                            return fail(`Jumlah ${this.getQuantityLabel()} wajib diisi!`);
                        
                        if (parseInt(this.quantity) < 1) 
                            return fail(`Jumlah ${this.getQuantityLabel()} harus minimal 1!`);
                    }
                    break;
        
                case 'Coworking Space':
                    if (!this.coworkingPass) 
                        return fail('Pilih jenis pass Coworking!');
                    
                    if (!this.numPeople || parseInt(this.numPeople) < 1) 
                        return fail('Jumlah orang wajib diisi!');
                    break;
        
                case 'Sharing Room':
                    if (!this.sharingRoomDuration) 
                        return fail('Pilih durasi sewa Sharing Room!');
                    
                    if (!this.numPeople || parseInt(this.numPeople) < 1) 
                        return fail('Jumlah orang wajib diisi!');
                    
                    if (!this.quantity || parseInt(this.quantity) < 1) 
                        return fail(`${this.getQuantityLabel()} wajib diisi!`);
                    break;
            }
        
            return true;
        }
    }
}
</script>

@endsection
